<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Portal_exception.php';
require_once __DIR__ . '/../libraries/Student_safety_service.php';
require_once __DIR__ . '/../libraries/Portal_security.php';
require_once __DIR__ . '/../libraries/Bk_authorization.php';
require_once __DIR__ . '/../libraries/Pdp_crypto.php';

class Api_v1_safety extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Student_safety_service', null, 'student_safety');
        $this->load->library('Portal_security', null, 'portal_security');
        $this->load->library('Bk_authorization', null, 'bk_auth');
    }

    public function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Portal_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_safety: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan keselamatan gagal diproses.'); }
    }

    public function monitor()
    {
        $user = $this->requireAuth();
        $ctx = $this->api_policy->forUser($user);
        $allowed = !empty($ctx['is_admin']) || in_array('bk',$ctx['groups'],true) || in_array('kesiswaan',$ctx['groups'],true) || in_array('kepsek',$ctx['groups'],true) || in_array('waka',$ctx['groups'],true);
        if (!$allowed) $this->sendError(403,'FORBIDDEN','Anda tidak berwenang memantau keselamatan sekolah.');
        $this->respond(function () {
            $db =& $this->db;
            return [
                'sos' => $this->student_safety->activeSos(),
                'truancy' => $db->where('handling_status','open')->order_by('id','DESC')->limit(100)->get('safety_truancy_alerts')->result(),
                'hold_tickets' => $db->where(['ticket_type'=>'missing_home_hold','status'=>'open'])->order_by('id','DESC')->limit(100)->get('safety_support_tickets')->result(),
            ];
        }, 'Monitor keselamatan berhasil dimuat.');
    }

    public function studentSos()
    {
        $user = $this->requireAuth();
        if ($this->input->method() !== 'post') $this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');
        $ctx = $this->api_policy->forUser($user);
        if ($ctx['role'] !== 'siswa') $this->sendError(403,'FORBIDDEN','SOS siswa hanya untuk akun siswa.');
        $this->respond(function () use ($user) {
            return $this->student_safety->sosStudent($user, $this->getJsonInput());
        }, 'SOS darurat siswa telah aktif.', 201);
    }

    public function staffSos()
    {
        $user = $this->requireAuth();
        if ($this->input->method() !== 'post') $this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');
        $ctx = $this->api_policy->forUser($user);
        $allowed = !empty($ctx['is_admin']) || in_array($ctx['role'], ['guru','kesiswaan','bk'], true);
        if (!$allowed) $this->sendError(403,'FORBIDDEN','SOS lapangan hanya untuk guru/staf berwenang.');
        $this->respond(function () use ($user) {
            return $this->student_safety->sosStaff($user, $this->getJsonInput());
        }, 'SOS darurat lapangan telah aktif.', 201);
    }

    public function locations()
    {
        $user = $this->requireAuth();
        $studentId = (int)$this->input->get('id_siswa');
        if (!$this->student_safety->locationAuthorized($user, $studentId)) $this->sendError(403,'FORBIDDEN','Lokasi anak tidak dapat diakses.');
        $this->respond(function () use ($studentId) {
            return ['items' => $this->student_safety->locationHistory($studentId)];
        }, 'Riwayat lokasi kejadian berhasil dimuat.');
    }

    protected function ensureTppkSchema(): void
    {
        if (!$this->db->table_exists('safety_tppk_reports')) return;
        foreach ([
            'ticket_code' => 'VARCHAR(30) NULL',
            'confidential_note' => 'TEXT NULL',
            'updated_at' => 'DATETIME NULL',
        ] as $col => $def) {
            if (!$this->db->query("SHOW COLUMNS FROM `safety_tppk_reports` LIKE ?", [$col])->row()) {
                $this->db->query("ALTER TABLE `safety_tppk_reports` ADD COLUMN `{$col}` {$def}");
            }
        }
    }

    public function reportTppk()
    {
        $user = $this->requireAuth();
        if ($this->input->method() !== 'post') $this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');
        $ctx = $this->api_policy->forUser($user);
        if (!in_array($ctx['role'], ['siswa','orangtua','guru'], true)) $this->sendError(403,'FORBIDDEN','Kanal pelapor ini hanya untuk siswa, orang tua, atau PTK.');
        $this->ensureTppkSchema();
        $this->respond(function () use ($user, $ctx) {
            $in = $this->getJsonInput();
            $summary = $this->portal_security->text($in['summary'] ?? '', 'Ringkasan laporan', 5000);
            $category = $this->portal_security->enumValue($in['category'] ?? 'perundungan', ['perundungan','fisik','verbal','digital','seksual','intoleransi','ancaman'],'Kategori');
            $isAnonymous = (int)!empty($in['is_anonymous']);
            $evidence = null;
            if (isset($_FILES['evidence']) && (int)($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $evidence = $this->portal_security->upload('evidence','tppk',['jpg','jpeg','png','webp','pdf'],4);
            }
            $student = $ctx['role'] === 'siswa' ? $this->student_safety->studentForUser($user) : null;
            $ticketCode = 'TPPK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $this->db->insert('safety_tppk_reports', [
                'ticket_code' => $ticketCode,
                'reporter_user_id' => (int)$user->id,
                'reporter_student_id' => $student ? (int)$student->id_siswa : null,
                'category' => $category, 'summary' => Pdp_crypto::encrypt($summary), 'is_anonymous' => $isAnonymous,
                'evidence_path' => $evidence['path_file'] ?? null, 'evidence_name' => $evidence['nama_file'] ?? null,
            ]);
            return ['id' => (int)$this->db->insert_id(), 'ticket_code' => $ticketCode, 'status' => 'investigasi'];
        }, 'Laporan TPPK aman telah diterima.', 201);
    }

    public function tppkList()
    {
        $user = $this->requireAuth();
        $auth = $this->bk_auth->forUser($user);
        if (empty($auth['can_read_confidential'])) $this->sendError(403,'FORBIDDEN','Laporan TPPK rahasia hanya dapat diakses Guru BK, Tim TPPK berwenang, atau Admin.');
        $rows = $this->db->order_by('id','DESC')->limit(200)->get('safety_tppk_reports')->result();
        foreach ($rows as $row) {
            if ((int)$row->is_anonymous === 1) unset($row->reporter_user_id, $row->reporter_student_id);
            if (isset($row->summary)) $row->summary = Pdp_crypto::decrypt((string)$row->summary);
            if (isset($row->confidential_note)) $row->confidential_note = Pdp_crypto::decrypt((string)$row->confidential_note);
        }
        $this->sendSuccess(['items' => $rows], 'Daftar laporan TPPK berhasil dimuat.');
    }

    public function tppkUpdate()
    {
        $user = $this->requireAuth();
        $auth = $this->bk_auth->forUser($user);
        if (empty($auth['can_write'])) $this->sendError(403,'FORBIDDEN','Anda tidak berwenang menindaklanjuti laporan TPPK.');
        if ($this->input->method() !== 'post') $this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');
        $this->ensureTppkSchema();
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $status = $this->portal_security->enumValue($in['status'] ?? 'investigasi',['investigasi','pendampingan','selesai'],'Status');
        if (!$this->db->get_where('safety_tppk_reports',['id'=>$id])->row()) $this->sendError(404,'NOT_FOUND','Laporan TPPK tidak ditemukan.');
        $update = ['status'=>$status,'assigned_to_user_id'=>(int)$user->id,'updated_at'=>date('Y-m-d H:i:s')];
        if (array_key_exists('confidential_note', $in)) {
            $cleanNote = mb_substr(trim(strip_tags((string)$in['confidential_note'])), 0, 2000);
            $update['confidential_note'] = Pdp_crypto::encrypt($cleanNote);
        }
        $this->db->where('id',$id)->update('safety_tppk_reports',$update);
        $this->sendSuccess(['id'=>$id,'status'=>$status],'Status laporan TPPK diperbarui.');
    }

    public function ping()
    {
        $user = $this->requireAuth();
        $ctx = $this->api_policy->forUser($user);
        if ($ctx['role'] !== 'orangtua') $this->sendError(403,'FORBIDDEN','Ping lokasi hanya untuk orang tua.');
        $studentId = (int)$this->input->get('id_siswa');
        if (!$this->student_safety->childLinked($user, $studentId)) $this->sendError(403,'FORBIDDEN','Anak tidak terhubung pada akun Anda.');
        $this->respond(function () use ($studentId, $user) {
            $loc = $this->student_safety->recordLocation($studentId,'ping_request',['accuracy'=>null],(int)$user->id);
            return ['ping_id'=>$loc['id'],'status'=>'requested'];
        }, 'Permintaan lokasi aman dikirim.', 201);
    }

    public function pingPending()
    {
        if ($this->input->method() !== 'get') $this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode GET.');
        $user = $this->requireAuth();
        $ctx = $this->api_policy->forUser($user);
        if ($ctx['role'] !== 'siswa') $this->sendError(403,'FORBIDDEN','Daftar permintaan ping hanya untuk akun siswa.');
        $student = $this->student_safety->studentForUser($user);
        if (!$student) $this->sendError(403,'STUDENT_NOT_LINKED','Akun belum terhubung ke data siswa.');
        $this->respond(function () use ($student) {
            $request = $this->student_safety->pendingPing((int)$student->id_siswa);
            return ['ping_id'=>$request?(int)$request->id:null,'requested_at'=>$request?$request->created_at:null];
        }, 'Status permintaan lokasi dimuat.');
    }

    public function pingResponse()
    {
        $user = $this->requireAuth();
        $ctx = $this->api_policy->forUser($user);
        if ($ctx['role'] !== 'siswa') $this->sendError(403,'FORBIDDEN','Respons ping hanya untuk siswa.');
        $student = $this->student_safety->studentForUser($user);
        if (!$student) $this->sendError(403,'STUDENT_NOT_LINKED','Akun belum terhubung ke data siswa.');
        $input = $this->getJsonInput();
        $this->respond(function () use ($student, $user, $input) {
            return $this->student_safety->respondToPing((int)$student->id_siswa,(int)($input['ping_id']??0),$input,(int)$user->id);
        }, 'Lokasi aman siswa dikirim.', 201);
    }

    public function missingReport()
    {
        $user = $this->requireAuth();
        $ctx = $this->api_policy->forUser($user);
        if ($ctx['role'] !== 'orangtua') $this->sendError(403,'FORBIDDEN','Laporan hanya untuk orang tua.');
        $studentId = (int)$this->input->get('id_siswa');
        if (!$this->student_safety->childLinked($user, $studentId)) $this->sendError(403,'FORBIDDEN','Anak tidak terhubung pada akun Anda.');
        if ($this->input->method() !== 'post') $this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');
        $this->respond(function () use ($user, $studentId) {
            $in = $this->getJsonInput();
            $last = trim((string)($in['last_contact_at'] ?? ''));
            $this->db->insert('missing_home_reports',[
                'id_siswa'=>$studentId,'reported_by_user_id'=>(int)$user->id,
                'last_contact_at'=>$last !== '' ? date('Y-m-d H:i:s',strtotime($last)) : null,
                'note'=>mb_substr(trim(strip_tags((string)($in['note']??''))),0,2000),
                'status'=>empty($in['already_home'])?'active':'home',
                'resolved_at'=>!empty($in['already_home'])?date('Y-m-d H:i:s'):null,
            ]);
            return ['id'=>(int)$this->db->insert_id(),'status'=>empty($in['already_home'])?'active':'home'];
        }, 'Status anak berhasil diperbarui.', 201);
    }
}
