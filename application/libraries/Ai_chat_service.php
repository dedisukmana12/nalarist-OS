<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';
require_once __DIR__ . '/AiDocxExporter.php';
require_once __DIR__ . '/Nos_ai_branding.php';

/** Role-scoped AI chat, KBA retrieval, session history and DOCX export. */
class Ai_chat_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ci->load->model('Aichat_model', 'aichat');
        $this->ci->load->model('Aiknowledge_model', 'aiknowledge');
    }

    protected function period(): array { return $this->auth->period(); }

    protected function sessionPayload($session)
    {
        if (!$session) return $session;
        $payload = (array)$session;
        $config = $this->ci->ai_client->getActiveConfig();
        $payload['model'] = Nos_ai_branding::modelLabel($config['provider'], $payload['model'] ?? '');
        return $payload;
    }

    protected function messagePayload($message)
    {
        if (!$message) return $message;
        $payload = (array)$message;
        $config = $this->ci->ai_client->getActiveConfig();
        $payload['model'] = Nos_ai_branding::modelLabel($config['provider'], $payload['model'] ?? '');
        return $payload;
    }

    protected function defaultScope(): string
    {
        return $this->ci->aiknowledgeengine->detectDefaultScope($this->ci->dashboard->getSetting());
    }

    protected function scope($value): string
    {
        $scope = trim((string)$value);
        return $scope === 'dinas' ? 'dinas' : 'kemenag';
    }

    protected function resolveSkill(string $code, string $scope)
    {
        $legacy = [
            'umum' => 'asisten_umum', 'rpp' => $scope === 'dinas' ? 'modul_ajar_dinas' : 'modul_ajar_kbc',
            'kisi_kisi' => 'kisi_kisi_hots', 'ringkasan' => 'ringkasan_materi', 'rubrik' => 'rubrik_kktp', 'koreksi' => 'koreksi_esai',
        ];
        if (isset($legacy[$code])) $code = $legacy[$code];
        $skill = $this->ci->aiknowledge->getSkillByCode($code);
        if ($skill && (int)$skill->is_active === 1 && in_array($skill->scope, ['umum', $scope], true)) return $skill;
        return $this->ci->aiknowledge->getSkillByCode('asisten_umum');
    }

    protected function autoTitle(string $seed): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($seed)));
        return mb_substr($clean !== '' ? $clean : 'Percakapan Baru', 0, 90);
    }

    public function context($user): array
    {
        return $this->auth->buildContext($user, 'chat');
    }

    public function skills($user, string $scope): array
    {
        $this->auth->assertCanUse($user);
        $scope = $this->scope($scope !== '' ? $scope : $this->defaultScope());
        return [
            'scope' => $scope,
            'default_scope' => $this->defaultScope(),
            'skills' => array_map(static function ($row) {
                return [
                    'code' => $row->skill_code, 'label' => $row->name, 'short' => $row->short_label,
                    'scope' => $row->scope, 'category' => $row->category, 'description' => $row->description,
                    'starter' => $row->starter_prompt,
                ];
            }, $this->ci->aiknowledge->getActiveSkillsForScope($scope)),
        ];
    }

    public function sessions($user, bool $archived = false): array
    {
        $this->auth->assertCanUse($user);
        $config = $this->ci->ai_client->getActiveConfig();
        return [
            'engine_label' => Nos_ai_branding::engineLabel(),
            'provider' => Nos_ai_branding::publicProvider($config['provider']),
            'sessions' => array_map([$this, 'sessionPayload'], $this->ci->aichat->getSessionsByUser((int)$user->id, 60, $archived)),
            'archived' => $archived,
            'model' => Nos_ai_branding::modelLabel($config['provider'], $config['model']),
            'ai_configured' => $config['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($config['api_key']),
        ];
    }

    public function messages($user, int $sessionId): array
    {
        $this->auth->assertCanUse($user);
        $session = $this->auth->session($user, $sessionId);
        return ['session' => $this->sessionPayload($session), 'messages' => array_map([$this, 'messagePayload'], $this->ci->aichat->getMessages($sessionId))];
    }

    public function sessionAction($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $action = strtolower(trim((string)($input['action'] ?? 'create')));
        $sessionId = (int)($input['session_id'] ?? 0);
        if ($action === 'clear') {
            $this->ci->aichat->clearAllSessions((int)$user->id);
            return ['cleared' => true];
        }
        if ($action === 'create') {
            $scope = $this->scope($input['scope'] ?? $this->defaultScope());
            $skillCode = trim((string)($input['skill'] ?? ($input['preset'] ?? 'asisten_umum')));
            $skill = $this->resolveSkill($skillCode, $scope);
            $title = $this->autoTitle((string)($input['title'] ?? 'Percakapan Baru'));
            $id = $this->ci->aichat->createSession((int)$user->id, $this->auth->globalManager($user) ? 'admin' : 'guru', $title, $skill->skill_code ?? 'asisten_umum', $this->ci->ai_client->getActiveConfig()['model'], $scope);
            return ['session' => $this->sessionPayload($this->ci->aichat->getSession($id, (int)$user->id))];
        }
        $this->auth->session($user, $sessionId);
        if ($action === 'rename') {
            $this->ci->aichat->updateSessionTitle($sessionId, (int)$user->id, $this->autoTitle((string)($input['title'] ?? '')));
        } elseif ($action === 'pin') {
            $this->ci->aichat->setSessionPinned($sessionId, (int)$user->id, !empty($input['pinned']));
        } elseif ($action === 'archive') {
            $this->ci->aichat->setSessionArchived($sessionId, (int)$user->id, !empty($input['archived']));
        } elseif ($action === 'delete') {
            $this->ci->aichat->deleteSession($sessionId, (int)$user->id);
            return ['deleted' => true];
        } else throw new Ai_exception('Aksi sesi tidak valid.');
        return ['session' => $this->sessionPayload($this->ci->aichat->getSession($sessionId, (int)$user->id))];
    }

    public function send($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $message = trim((string)($input['message'] ?? ''));
        $attachment = null;
        if (!empty($_FILES['attachment']) && (int)($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $attachment = $this->ci->aiattachmentextractor->extractFromUpload($_FILES['attachment'], 24000);
        }
        if ($message === '' && !$attachment) throw new Ai_exception('Pesan atau lampiran wajib diisi.');
        if (mb_strlen($message) > 12000) throw new Ai_exception('Pesan terlalu panjang (maksimal 12.000 karakter).');
        if ($message === '' && $attachment) $message = 'Tolong analisis dan rangkum poin utama dokumen terlampir.';

        $scope = $this->scope($input['scope'] ?? $this->defaultScope());
        $skill = $this->resolveSkill((string)($input['skill'] ?? ($input['preset'] ?? 'asisten_umum')), $scope);
        $sessionId = (int)($input['session_id'] ?? 0);
        if ($sessionId > 0) {
            $session = $this->auth->session($user, $sessionId);
            if ($session['preset'] !== ($skill->skill_code ?? 'asisten_umum') || $session['scope'] !== $scope) {
                $this->ci->aichat->updateSessionMeta($sessionId, (int)$user->id, $skill->skill_code ?? 'asisten_umum', $scope);
            }
        } else {
            $seed = $attachment ? ($attachment['filename'] . ' — ' . $message) : $message;
            $sessionId = $this->ci->aichat->createSession((int)$user->id, $this->auth->globalManager($user) ? 'admin' : 'guru', $this->autoTitle($seed), $skill->skill_code ?? 'asisten_umum', $this->ci->ai_client->getActiveConfig()['model'], $scope);
        }

        $savedUserMessage = $attachment ? "[Lampiran: {$attachment['filename']}]\n{$message}" : $message;
        $llmUserMessage = $message;
        if ($attachment) {
            $llmUserMessage .= "\n\n=== ISI LAMPIRAN: {$attachment['filename']} ===\n{$attachment['text']}\n=== AKHIR LAMPIRAN ===";
        }

        $policyContext = $this->auth->buildContext($user, 'chat');
        $ragQuery = $attachment ? ($message . ' ' . $attachment['filename'] . ' ' . mb_substr($attachment['text'], 0, 300)) : $message;
        $rag = $this->ci->aiknowledgeengine->retrieve($ragQuery, $scope, $skill, 4);
        $scopeGuard = $scope === 'dinas'
            ? 'Fokus regulasi Kemendikdasmen. Jangan mencampur regulasi Kemenag/KBC tanpa permintaan eksplisit.'
            : 'Selaraskan jawaban dengan KBC/Kemenag dan standar nasional serta 8DPL.';
        $privacyGuard = "ATURAN PRIVASI MUTLAK: Jangan pernah meminta, mengungkap, atau menyimpulkan data gaji/payroll, slip gaji, keuangan pribadi siswa, atau isi konseling BK rahasia. Gunakan hanya konteks terfilter yang disediakan. Jika pengguna meminta data tersebut, tolak dengan santun dan arahkan ke kanal resmi.";
        $system = implode("\n\n", array_filter([
            $skill->system_prompt ?? 'Anda Asisten AI Pendidikan Indonesia yang akurat, terstruktur, dan santun.',
            $scopeGuard,
            $privacyGuard,
            $policyContext['context_block'],
            $rag['context_block'],
        ]));
        $apiMessages = [['role' => 'system', 'content' => $system]];
        foreach ($this->ci->aichat->getRecentMessagesForContext($sessionId, 16) as $history) {
            $apiMessages[] = ['role' => $history->role, 'content' => (string)$history->content];
        }
        $apiMessages[] = ['role' => 'user', 'content' => $llmUserMessage];
        try {
            $result = $this->ci->ai_client->chat($apiMessages, [
                'temperature' => $skill && isset($skill->temperature) ? (float)$skill->temperature : 0.65,
                'max_tokens' => 2800,
            ]);
        } catch (Exception $e) {
            if ((int)$e->getCode() === 402) throw new Ai_exception($e->getMessage(), 402, 'AI_QUOTA_EXCEEDED');
            throw $e;
        }
        if (empty($result['ok'])) throw new Ai_exception($result['error'] ?? 'AI tidak dapat memproses permintaan.', 402, 'AI_QUOTA_EXCEEDED');
        $reply = trim((string)($result['content'] ?? $result['reply'] ?? ''));
        if ($reply === '') throw new Ai_exception('AI mengembalikan jawaban kosong.', 502, 'AI_EMPTY_RESPONSE');

        $userMessageId = $this->ci->aichat->addMessage($sessionId, 'user', $savedUserMessage);
        $assistantMessageId = $this->ci->aichat->addMessage($sessionId, 'assistant', $reply, $result['model'] ?? null, $result['latency_ms'] ?? null, $rag['sources']);
        $this->ci->aichat->touchSession($sessionId, $result['model'] ?? null);
        return [
            'session' => $this->sessionPayload($this->ci->aichat->getSession($sessionId, (int)$user->id)),
            'reply' => $reply, 'content' => $reply, 'assistant_message_id' => $assistantMessageId,
            'cited_sources' => $rag['sources'],
            'attachment' => $attachment ? ['filename' => $attachment['filename'], 'size_label' => $attachment['size_label'], 'char_count' => $attachment['char_count'], 'truncated' => $attachment['truncated']] : null,
            'user_message_id' => $userMessageId,
        ];
    }

    public function exportMessage($user, int $messageId): array
    {
        $this->auth->assertCanUse($user);
        $message = $this->ci->aichat->getMessageOwnedByUser($messageId, (int)$user->id);
        if (!$message) throw new Ai_exception('Pesan tidak ditemukan.', 404, 'NOT_FOUND');
        $setting = $this->ci->dashboard->getSetting();
        $sources = !empty($message->cited_sources) ? (json_decode($message->cited_sources, true) ?: []) : [];
        $temp = $this->ci->ai_docx->generateTempDocx((string)($message->session_title ?: 'Dokumen AI'), (string)$message->content, [
            'school' => $setting->sekolah ?? 'NOS', 'address' => $setting->alamat ?? '',
            'author' => trim((string)($user->first_name ?? '') . ' ' . (string)($user->last_name ?? '')),
            'scope_label' => $message->scope === 'dinas' ? 'Dinas / Kemendikdasmen' : 'Kemenag / Madrasah (KBC)',
            'sources' => $sources,
        ]);
        $bytes = (string)file_get_contents($temp);
        @unlink($temp);
        return ['bytes' => $bytes, 'filename' => 'AI_Chat_' . $messageId . '.docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    }
}
