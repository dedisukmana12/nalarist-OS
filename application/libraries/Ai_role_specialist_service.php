<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';

class Ai_role_specialist_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ensureTables();
    }

    protected function ensureTables(): void
    {
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS ai_role_skills (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            role_code VARCHAR(40) NOT NULL,
            memory_text TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_role_user (user_id,role_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function roles($user): array
    {
        $this->auth->assertCanUse($user);
        $ctx = $this->ci->api_policy->forUser($user);
        $groups = array_map('strtolower', (array)($ctx['groups'] ?? []));
        $roles = [];
        if ($this->auth->guruId($user) > 0) $roles[] = 'guru_mapel';
        if (!empty($this->auth->waliClassIds($user))) $roles[] = 'wali_kelas';
        if (in_array('kesiswaan', $groups, true)) $roles[] = 'waka_kesiswaan';
        if (in_array('kesiswaan', $groups, true)) $roles[] = 'sarpras';
        if (in_array('humas', $groups, true)) $roles[] = 'humas';
        if (in_array('bk', $groups, true) || $this->ci->bk_auth && method_exists($this->ci->bk_auth, 'forUser') && $this->ci->bk_auth->forUser($user)['is_guru_bk']) $roles[] = 'bk';
        if (!empty($ctx['is_admin']) || in_array('kepsek', $groups, true) || in_array('waka', $groups, true)) $roles[] = 'kepsek';
        if (!empty($ctx['is_admin']) || in_array('bendahara', $groups, true) || in_array('tu', $groups, true)) $roles[] = 'tu_bendahara';
        if (!empty($ctx['is_admin']) || in_array('waka', $groups, true)) $roles[] = 'waka_kurikulum';
        return ['roles' => array_values(array_unique($roles)), 'active_role' => $roles[0] ?? null];
    }

    protected function dna(): array
    {
        $profile = $this->ci->dashboard->getSetting();
        $profileClass = $this->ci->settings_service ? null : null;
        $network = '';
        $jenjang = '';
        if ($profile) {
            $jenjang = strtolower((string)($profile->jenjang_code ?? $profile->jenjang ?? ''));
            $network = strtolower((string)($profile->network_preset ?? ''));
        }
        $islamic = in_array($network,['kemenag','jsit'],true) || in_array($jenjang,['ma','mts','mi','paud','ra','smk_kemenag'],true);
        return [
            'greeting' => $islamic ? 'Assalamu’alaikum warahmatullahi wabarakatuh.' : 'Selamat pagi.',
            'style' => $islamic ? 'Gaya madrasah/KBC, santun, Islami, dan beretika.' : 'Gaya umum, profesional, dan komunikatif.',
        ];
    }

    protected function grounded(string $query, string $scope): array
    {
        $rag = $this->ci->aiknowledgeengine->retrieve($query, $scope, null, 4);
        $chunks = (array)($rag['chunks'] ?? []);
        $sources = (array)($rag['sources'] ?? []);
        $strong = false;
        foreach ($chunks as $chunk) {
            if ((float)($chunk->rag_score ?? 0) >= 3.5) { $strong = true; break; }
        }
        return ['strong' => $strong && count($sources) > 0, 'sources' => $sources, 'context' => $rag['context_block'] ?? ''];
    }

    public function generate($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $role = trim((string)($input['role'] ?? ''));
        $allowed = $this->roles($user)['roles'];
        if (!in_array($role,$allowed,true)) throw new Ai_exception('Topi jabatan dipilih tidak dimiliki atau tidak berwenang.',403,'FORBIDDEN');
        $prompt = mb_substr(trim(strip_tags((string)($input['prompt'] ?? ''))),0,4000);
        if ($prompt === '') throw new Ai_exception('Perintah AI wajib diisi.');
        $scope = $this->ci->aiknowledgeengine->detectDefaultScope($this->ci->dashboard->getSetting());
        $ground = $this->grounded($prompt,$scope);
        if (!$ground['strong']) {
            return [
                'status' => 'grounding_required',
                'role' => $role,
                'temperature' => 0.15,
                'answer' => 'Saya belum dapat menyimpulkan asumsi bebas karena tidak ditemukan rujukan regulasi/dokumen yang relevan dengan ambang keyakinan. Silakan lampirkan dokumen sumber atau pilih pertanyaan yang menyebut topik regulasi yang tersedia.',
                'sources' => [],
            ];
        }

        $dna = $this->dna();
        $policy = $this->auth->buildContext($user, 'role_specialist');
        $taskClass = preg_match('/kurikulum|narasi|analisis|butir|sk|supervisi|kepsek|briefing/i',$prompt) ? 'pro' : 'flash';
        $system = implode("\n\n",[
            $dna['greeting'].' '.$dna['style'],
            'Anda AI role specialist sekolah. Gunakan strict grounded RAG. temperature=0.15.',
            'Jangan mengungkap payroll/gaji, keuangan pribadi siswa, atau BK rahasia bila role tidak berwenang.',
            'Sertakan kutipan sumber berbasis doc_code dan tampilkan output actionable/JSON bila diminta.',
            $policy['context_block'],
            $ground['context'],
        ]);
        $apiMessages = [['role'=>'system','content'=>$system],['role'=>'user','content'=>'Role: '.$role."\nPerintah: ".$prompt]];
        $reservation = null;
        try {
            $reservation = $this->ci->saas_ai->reserveActionCredit((int)$user->id,'text_chat_soal',1,$taskClass);
            $result = $this->ci->ai_client->chat($apiMessages,['temperature'=>0.15,'max_tokens'=>$taskClass==='pro'?3500:1800,'skip_credit_reservation'=>true]);
        } catch (Throwable $e) {
            if ($reservation) $this->ci->saas_ai->refund_credit($reservation['reservation_id'],1);
            if ($e instanceof Exception && (int)$e->getCode()===402) throw new Ai_exception($e->getMessage(),402,'AI_QUOTA_EXCEEDED');
            throw new Ai_exception('Inferensi AI gagal diproses.',502,'AI_INFERENCE_FAILED');
        }
        if (empty($result['ok'])) {
            if ($reservation) $this->ci->saas_ai->refund_credit($reservation['reservation_id'],1);
            throw new Ai_exception($result['error'] ?? 'Jawaban AI kosong.',502,'AI_INFERENCE_FAILED');
        }
        return [
            'status'=>'ok','role'=>$role,'temperature'=>0.15,'model_tier'=>$taskClass,
            'answer'=>trim((string)($result['content']??$result['reply']??'')),
            'sources'=>$ground['sources'],
        ];
    }
}
