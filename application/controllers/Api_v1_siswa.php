<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Portal_exception.php';
require_once __DIR__ . '/../libraries/Portal_security.php';
require_once __DIR__ . '/../libraries/Siswa_portal_service.php';
require_once __DIR__ . '/../libraries/Cbt_siswa_service.php';

/** Modular student portal. Student identity is always resolved from the logged-in account. */
class Api_v1_siswa extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;
    protected $cbtLoaded = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Sekolah_profile_model', 'sekolah_profile');
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Portal_security', null, 'portal_security');
        $this->load->library('Siswa_portal_service', null, 'siswa_portal');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Portal_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_siswa: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan portal siswa gagal diproses.'); }
    }

    protected function context(): array
    {
        $user = $this->requireAuth();
        $this->requirePermission('siswa', 'view');
        $student = $this->db->select('id_siswa, nisn, nis, nama, username, jenis_kelamin, foto')->where('username', $user->username)->get('master_siswa')->row();
        if (!$student) $this->sendError(403, 'STUDENT_NOT_LINKED', 'Akun ini belum terhubung dengan data siswa.');
        $tp = $this->periode_akademik->getTahunActive();
        $smt = $this->periode_akademik->getSemesterActive();
        $period = [
            'id_tp' => $tp ? (int)$tp->id_tp : 0, 'tahun' => $tp ? $tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0, 'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
        $class = $this->db->select('ks.id_kelas, mk.nama_kelas, mk.kode_kelas')->from('kelas_siswa ks')->join('master_kelas mk', 'mk.id_kelas=ks.id_kelas', 'left')
            ->where(['ks.id_siswa' => (int)$student->id_siswa, 'ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']])->get()->row();
        return ['user' => $user, 'student' => $student, 'class' => $class, 'period' => $period];
    }

    protected function ensureCbtLoaded(): void
    {
        if ($this->cbtLoaded) return;
        $this->load->library('Cbt_authorization', null, 'cbt_auth');
        $this->load->library('Cbt_files', null, 'cbt_files');
        $this->load->library('Cbt_service', null, 'cbt_service');
        $this->load->library('Cbt_siswa_service', null, 'cbt_siswa');
        $this->cbtLoaded = true;
    }

    protected function cbtContext(): array
    {
        $ctx = $this->context();
        $this->requireFeature('cbt', 'CBT');
        $this->ensureCbtLoaded();
        return $ctx;
    }

    public function legacyBlocked()
    {
        $this->sendError(410, 'LEGACY_ENDPOINT_DISABLED', 'Endpoint siswa lama telah dinonaktifkan. Gunakan Portal Siswa modern.');
    }

    public function dashboard()
    {
        $this->respond(function () {
            $ctx = $this->context();
            $tasks = $this->siswa_portal->materials($ctx, 2);
            $activeTasks = array_values(array_filter($tasks, static function ($row) { return empty($row->finish_time); }));
            $exams = [];
            if (!function_exists('saas_has_feature') || saas_has_feature('cbt')) {
                $this->ensureCbtLoaded();
                $exams = $this->cbt_siswa->schedules((int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), $ctx['period']['id_tp'], $ctx['period']['id_smt']);
            }
            return [
                'profile' => $this->siswa_portal->profile($ctx),
                'period' => $ctx['period'],
                'jadwal_hari_ini' => $this->siswa_portal->schedule($ctx, true),
                'pengumuman' => $this->siswa_portal->announcements(8),
                'tugas_aktif' => array_slice($activeTasks, 0, 8),
                'kehadiran' => $this->siswa_portal->attendance($ctx),
                'ujian' => $exams,
            ];
        }, 'Beranda siswa berhasil dimuat.');
    }

    public function schedule()
    {
        $this->respond(function () { $ctx = $this->context(); return ['items' => $this->siswa_portal->schedule($ctx)]; });
    }

    public function materials()
    {
        $this->respond(function () {
            $ctx = $this->context();
            $type = $this->input->get('jenis');
            $type = in_array($type, ['1', '2', 1, 2], true) ? (int)$type : null;
            return ['items' => $this->siswa_portal->materials($ctx, $type)];
        });
    }

    public function materialDetail()
    {
        $this->respond(function () {
            $ctx = $this->context();
            return $this->siswa_portal->materialDetail($ctx, (string)$this->input->get('id_kjm'));
        });
    }

    public function materialRead()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->context();
            $in = $this->getJsonInput();
            return $this->siswa_portal->recordMaterial($ctx, (string)($in['id_kjm'] ?? ''));
        }, 'Materi tercatat dibaca.');
    }

    public function tasks()
    {
        $this->respond(function () { return ['items' => $this->siswa_portal->materials($this->context(), 2)]; });
    }

    public function taskSubmit()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->context();
            $in = $this->getJsonInput();
            $file = null;
            if (isset($_FILES['file']) && (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $file = $this->portal_security->upload('file', 'elearning/jawaban', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'zip'], 20);
            }
            try {
                return $this->siswa_portal->submitTask($ctx, (string)($in['id_kjm'] ?? ''), (string)($in['text'] ?? ''), $file['path_file'] ?? null);
            } catch (Throwable $e) {
                if ($file) @unlink(FCPATH . $file['path_file']);
                throw $e;
            }
        }, 'Tugas berhasil dikumpulkan.', 201);
    }

    public function attendance()
    {
        $this->respond(function () { return $this->siswa_portal->attendance($this->context()); });
    }

    public function notes()
    {
        $this->respond(function () { return $this->siswa_portal->notes($this->context()); });
    }

    public function portfolio()
    {
        $this->respond(function () { return $this->siswa_portal->portfolio($this->context()); });
    }

    public function announcements()
    {
        $this->respond(function () { return $this->siswa_portal->announcements(30); });
    }

    public function cbtSchedules()
    {
        $this->respond(function () {
            $ctx = $this->cbtContext();
            return ['items' => $this->cbt_siswa->schedules((int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), $ctx['period']['id_tp'], $ctx['period']['id_smt'])];
        });
    }

    public function cbtStart()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->cbtContext();
            $in = $this->getJsonInput();
            $state = $this->cbt_siswa->start(
                (int)$ctx['student']->id_siswa,
                (int)($ctx['class']->id_kelas ?? 0),
                (int)($in['id_jadwal'] ?? 0),
                (string)($in['token'] ?? ''),
                (int)$ctx['user']->id,
                (string)($in['exam_browser_proof'] ?? ''),
                (string)($in['exam_browser_ts'] ?? ''),
                (string)($in['exam_browser_nonce'] ?? ''),
                (string)$this->input->ip_address(),
                (string)$this->input->user_agent()
            );
            return array_merge($state, ['paket' => $this->cbt_siswa->package((int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), (int)$in['id_jadwal'])]);
        }, 'Ujian dimulai dan paket soal dimuat.');
    }

    public function cbtPackage()
    {
        $this->respond(function () {
            $ctx = $this->cbtContext();
            return $this->cbt_siswa->package((int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), (int)$this->input->get('id_jadwal'));
        });
    }

    public function cbtAutosave()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->cbtContext();
            $in = $this->getJsonInput();
            return $this->cbt_siswa->autosave((int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), (int)($in['id_jadwal'] ?? 0), (array)($in['answers'] ?? []));
        }, 'Jawaban tersimpan.');
    }

    public function cbtViolation()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->cbtContext();
            $in = $this->getJsonInput();
            $this->cbt_siswa->violation(
                (int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), (int)($in['id_jadwal'] ?? 0),
                (string)($in['event'] ?? 'focus_lost'), (string)($in['detail'] ?? ''),
                (string)$this->input->ip_address(), (string)$this->input->user_agent()
            );
            return ['logged' => true];
        }, 'Pelanggaran tercatat.');
    }

    public function cbtFinish()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->cbtContext();
            $in = $this->getJsonInput();
            return $this->cbt_siswa->finish((int)$ctx['student']->id_siswa, (int)($ctx['class']->id_kelas ?? 0), (int)($in['id_jadwal'] ?? 0), (array)($in['answers'] ?? []));
        }, 'Ujian selesai.');
    }

    public function cbtResults()
    {
        $this->respond(function () { $ctx = $this->cbtContext(); return ['items' => $this->cbt_siswa->results((int)$ctx['student']->id_siswa)]; });
    }

    public function cbtExplain()
    {
        $this->requirePost();
        $this->respond(function () {
            $ctx = $this->context();
            $this->requirePermission('siswa','view');
            $in = $this->getJsonInput();
            $scheduleId = (int)($in['id_jadwal'] ?? 0);
            $studentId = (int)$ctx['student']->id_siswa;
            $classId = (int)($ctx['class']->id_kelas ?? 0);
            $schedule = $this->db->get_where('cbt_jadwal',['id_jadwal'=>$scheduleId])->row();
            if (!$schedule) $this->sendError(404,'NOT_FOUND','Jadwal CBT tidak ditemukan.');
            $duration = $this->db->get_where('cbt_durasi_siswa',['id_jadwal'=>$scheduleId,'id_siswa'=>$studentId])->row();
            if ((int)$schedule->hasil_tampil !== 1 || !$duration || (int)$duration->status !== 2) {
                $this->sendError(403,'FORBIDDEN','Pembahasan AI hanya tersedia setelah ujian selesai dan hasil dapat ditampilkan.');
            }
            $itemId=(int)($in['id_soal']??$in['id_soal_siswa']??0);
            $query=$this->db->select('ss.*,q.soal,q.opsi_a,q.opsi_b,q.opsi_c,q.opsi_d,q.opsi_e,q.jawaban')
                ->from('cbt_soal_siswa ss')->join('cbt_soal q','q.id_soal=ss.id_soal','left')
                ->where(['ss.id_jadwal'=>$scheduleId,'ss.id_siswa'=>$studentId]);
            if($itemId>0)$query=$query->group_start()->where('ss.id_soal',$itemId)->or_where('ss.id_soal_siswa',$itemId)->group_end();
            $row=$query->limit(1)->get()->row();
            if (!$row) $this->sendError(404,'NOT_FOUND','Butir soal tidak ditemukan pada ujian siswa.');
            $text='Pembahasan soal: '.mb_substr(trim(strip_tags((string)$row->soal)),0,3000);
            $text.="\nJawaban siswa: ".trim((string)($row->jawaban_siswa??'-'));
            $text.="\nBerikan pembahasan langkah demi langkah, tunjukkan rumus jika perlu (KaTeX), dan jelaskan jawaban benar secara edukatif.";
            $this->load->library('Ai_chat_service',null,'ai_chat');
            $this->load->library('Ai_authorization',null,'ai_auth');
            $this->load->library('Saas_ai_service',null,'saas_ai');
            $reservation=$this->saas_ai->reserveActionCredit($studentId,'text_chat_soal',1,'flash');
            try{
                $scope=$this->aiknowledgeengine?$this->aiknowledgeengine->detectDefaultScope($this->sekolah_profile->getSetting()):'dinas';
            }catch(Throwable $e){$scope='dinas';}
            $rag=['sources'=>[],'context_block'=>''];
            if(isset($this->aiknowledgeengine))$rag=$this->aiknowledgeengine->retrieve($text,$scope,null,3);
            $reply=$this->ai_client->chat([
                ['role'=>'system','content'=>'Anda tutor CBT yang aman. temperature=0.15. Gunakan KaTeX untuk rumus. Gunakan hanya konteks soal dan sumber relevan. '.$rag['context_block']],
                ['role'=>'user','content'=>$text],
            ],['temperature'=>0.15,'max_tokens'=>1800,'skip_credit_reservation'=>true]);
            if(empty($reply['ok'])){
                $this->saas_ai->refund_credit($reservation['reservation_id'],1);
                $this->sendError(502,'AI_INFERENCE_FAILED','Pembahasan AI gagal diproses.');
            }
            return [
                'id_jadwal'=>$scheduleId,'id_soal'=>$itemId,'status'=>'selesai','hasil_tampil'=>true,
                'explanation'=>trim((string)($reply['content']??$reply['reply']??'')),
                'sources'=>$rag['sources'],
            ];
        },'Pembahasan soal CBT berhasil dibuat.');
    }
}
