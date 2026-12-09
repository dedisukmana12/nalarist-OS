<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';

/**
 * Api_v1 — Modern Web REST API (session cookie + CSRF, same-origin).
 * Consumed by the React SPA served at /app/*.
 */
class Api_v1 extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->enforceImpersonationExpiry();
        $this->load->model('Sekolah_profile_model', 'sekolah_profile');
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->library('Bk_authorization', null, 'bk_auth');
        $this->load->model('Bk_audit_model', 'bk_audit');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Settings_service', null, 'settings_service');
    }

    protected function enforceImpersonationExpiry(): void
    {
        $ownerId=(int)$this->session->userdata('nos_saas_impersonation_owner_id');
        $expiresAt=(int)$this->session->userdata('nos_saas_impersonation_expires_at');
        if($ownerId<=0||$expiresAt<=0||$expiresAt>time())return;
        $userId=(int)$this->session->userdata('user_id');
        $this->load->library('Auth_service', null, 'auth_service');
        $this->auth_service->logoutAudit($userId > 0 ? $userId : 0);
        $this->ion_auth->logout();
        $this->session->sess_destroy();
        $this->output->set_status_header(401)->set_content_type('application/json')
            ->set_output(json_encode(['success'=>false,'code'=>'IMPERSONATION_EXPIRED','message'=>'Sesi impersonasi telah berakhir.']))
            ->_display();
        exit;
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    protected function requireAdminOrGuru(string $module = 'cbt'): void
    {
        $this->requirePermission($module, 'view');
    }

    protected static function extractAiAdvisorReply(array $response): string
    {
        return trim((string)($response['reply'] ?? $response['content'] ?? ''));
    }

    protected function periode(): array
    {
        $tp  = $this->periode_akademik->getTahunActive();
        $smt = $this->periode_akademik->getSemesterActive();
        return [
            'id_tp'    => $tp ? (int)$tp->id_tp : 0,
            'tahun'    => $tp ? $tp->tahun : null,
            'id_smt'   => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    // ------------------------------------------------------------------
    // GET /api/v1/bootstrap
    // ------------------------------------------------------------------
    public function impersonate_consume()
    {
        if($this->input->method()!=='get')$this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode GET.');
        $token=trim((string)$this->input->get('token'));
        if($token===''||strlen($token)>4096)$this->sendError(401,'HANDOFF_INVALID','Token handoff tidak valid.');
        $parts=explode('.',$token);
        if(count($parts)!==2)$this->sendError(401,'HANDOFF_INVALID','Token handoff tidak valid.');

        $secret = defined('NOS_IMPERSONATION_HMAC_SECRET') ? trim((string)NOS_IMPERSONATION_HMAC_SECRET) : '';
        if ($secret === '') {
            $envSecret = getenv('NOS_IMPERSONATION_HMAC_SECRET');
            $secret = is_string($envSecret) ? trim($envSecret) : '';
        }
        if(strlen($secret)<32)$this->sendError(503,'HANDOFF_UNAVAILABLE','Kunci HMAC impersonasi belum dikonfigurasi.');
        $dbName=(string)$this->db->database;
        $key=hash_hmac('sha256','saas-owner-impersonation-v1'.($dbName!==''?'|'.$dbName:''),$secret,true);
        $signature=base64_decode(strtr($parts[1],'-_','+/').str_repeat('=',(4-strlen($parts[1])%4)%4),true);
        $expected=hash_hmac('sha256',$parts[0],$key,true);
        if($signature===false||!hash_equals($expected,$signature))$this->sendError(401,'HANDOFF_INVALID','Token handoff tidak valid.');
        $payloadJson=base64_decode(strtr($parts[0],'-_','+/').str_repeat('=',(4-strlen($parts[0])%4)%4),true);
        $payload=$payloadJson===false?null:json_decode($payloadJson,true);
        if(!is_array($payload)
            ||(int)($payload['tenant_id']??0)<=0
            ||(int)($payload['owner_id']??0)<=0
            ||!preg_match('/^[a-f0-9]{32}$/',(string)($payload['jti']??''))
            ||!preg_match('/^[A-Za-z0-9_]+$/',(string)($payload['db_name']??''))
            ||!is_numeric($payload['iat']??null)
            ||!is_numeric($payload['exp']??null)
            ||(int)$payload['iat']>time()
            ||(int)$payload['exp']<=time()
            ||(int)$payload['exp']>(int)$payload['iat']+1800){
            $this->sendError(401,'HANDOFF_EXPIRED','Token handoff tidak valid atau telah kedaluwarsa.');
        }
        if((string)$this->db->database!==(string)$payload['db_name'])$this->sendError(401,'HANDOFF_TENANT_MISMATCH','Token handoff bukan untuk tenant ini.');

        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';
        $user=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';
        $pass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';
        $db=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        $master=$this->load->database(['dsn'=>'','hostname'=>$host,'username'=>$user,'password'=>$pass,'database'=>$db,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'],true);
        if(!$this->handoffHostMatchesTenant($master,(int)$payload['tenant_id']))$this->sendError(401,'HANDOFF_TENANT_MISMATCH','Token handoff tidak berlaku pada domain tenant ini.');
        $masterQuery=$master->query('SELECT * FROM saas_impersonation_handoffs WHERE token_hash = ? LIMIT 1',[hash('sha256',$token)]);
        if(!$masterQuery)$this->sendError(401,'HANDOFF_INVALID','Token handoff tidak dikenal.');
        $record=$masterQuery->row();
        if(!$record)$this->sendError(401,'HANDOFF_INVALID','Token handoff tidak dikenal.');
        if($record->used_at!==null)$this->sendError(403,'HANDOFF_REUSED','Token handoff sudah digunakan.');
        if(strtotime((string)$record->expires_at)<=time())$this->sendError(401,'HANDOFF_EXPIRED','Token handoff telah kedaluwarsa.');
        if((int)$record->tenant_id!==(int)$payload['tenant_id']
            ||(int)$record->owner_id!==(int)$payload['owner_id']
            ||(string)$record->db_name!==(string)$payload['db_name']){
            $this->sendError(401,'HANDOFF_INVALID','Data token handoff tidak sesuai.');
        }

        $users=$this->ion_auth->users()->result();
        $admin=null;
        foreach($users as$candidate){
            if((int)($candidate->active??0)===1&&$this->ion_auth->in_group('admin',(int)$candidate->id)){
                $admin=$candidate;
                break;
            }
        }
        if(!$admin)$this->sendError(403,'ADMIN_UNAVAILABLE','Akun Admin tenant yang aktif tidak ditemukan.');

        if(!$master->trans_begin())$this->sendError(503,'HANDOFF_UNAVAILABLE','Penyimpanan token handoff tidak tersedia.');
        $locked=$master->query('SELECT used_at,expires_at FROM saas_impersonation_handoffs WHERE token_hash = ? LIMIT 1 FOR UPDATE',[hash('sha256',$token)]);
        $lockedRow=$locked?$locked->row():null;
        if(!$lockedRow||$lockedRow->used_at!==null||strtotime((string)$lockedRow->expires_at)<=time()){
            $master->trans_rollback();
            $this->sendError($lockedRow&&$lockedRow->used_at!==null?403:401,$lockedRow&&$lockedRow->used_at!==null?'HANDOFF_REUSED':'HANDOFF_EXPIRED','Token handoff tidak valid, kedaluwarsa, atau sudah digunakan.');
        }
        $master->where('token_hash',hash('sha256',$token))->where('used_at IS NULL',null,false)
            ->update('saas_impersonation_handoffs',['used_at'=>date('Y-m-d H:i:s')]);
        if($master->affected_rows()!==1||!$master->trans_status()){
            $master->trans_rollback();
            $this->sendError(403,'HANDOFF_REUSED','Token handoff sudah digunakan.');
        }
        if(!$master->trans_commit())$this->sendError(503,'HANDOFF_UNAVAILABLE','Token handoff gagal dikonsumsi.');

        $this->session->sess_regenerate(true);
        $this->load->model('ion_auth_model');
        $this->ion_auth_model->set_session($admin);
        $resetSeq = 0;
        if ($this->db->table_exists('auth_password_resets')) {
            $resetSeq = (int)$this->db->where('user_id', (int)$admin->id)
                ->where('used_at IS NOT NULL', null, false)
                ->where('used_at >', '1970-01-03 00:00:00')
                ->count_all_results('auth_password_resets');
        }
        $this->session->set_userdata([
            'nos_saas_impersonation_owner_id'=>(int)$payload['owner_id'],
            'nos_saas_impersonation_tenant_id'=>(int)$payload['tenant_id'],
            'nos_saas_impersonation_expires_at'=>(int)$payload['exp'],
            'auth_password_ts'=>time(),
            'auth_reset_seq'=>$resetSeq,
        ]);
        $this->config->set_item('sess_expiration',1800);
        $this->output->set_status_header(302)->set_header('Location: '.base_url('app/'))
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate')
            ->set_output('')->_display();
        exit;
    }

    protected function handoffHostMatchesTenant($master,int $tenantId): bool
    {
        if(!$master->table_exists('saas_domains'))return false;
        $fields=$master->list_fields('saas_domains');
        $domainColumn=null;$primaryColumn=null;$activeColumn=null;
        foreach(['domain','hostname','domain_name','fqdn']as$field)if(in_array($field,$fields,true)){$domainColumn=$field;break;}
        foreach(['is_primary','is_primary_domain','primary']as$field)if(in_array($field,$fields,true)){$primaryColumn=$field;break;}
        foreach(['status','ssl_status','is_active','active','is_verified','verified']as$field)if(in_array($field,$fields,true)){$activeColumn=$field;break;}
        if(!$domainColumn||!$primaryColumn||!$activeColumn||!in_array('tenant_id',$fields,true))return false;
        $rawHost=(string)($_SERVER['HTTP_HOST']??'');
        $host=strtolower((string)parse_url('https://'.$rawHost,PHP_URL_HOST));
        if($host==='')return false;
        $isStatusColumn=in_array($activeColumn,['status','ssl_status'],true);
        $domainColumn=$master->protect_identifiers($domainColumn);
        $primaryColumn=$master->protect_identifiers($primaryColumn);
        $activeColumn=$master->protect_identifiers($activeColumn);
        $activeCondition=$isStatusColumn?"{$activeColumn} = 'active'":"{$activeColumn} = 1";
        $query=$master->query("SELECT 1 FROM saas_domains WHERE tenant_id = ? AND {$domainColumn} = ? AND {$primaryColumn} = 1 AND {$activeCondition} LIMIT 1",[$tenantId,$host]);
        return $query&&$query->num_rows()>0;
    }

    public function bootstrap()
    {
        $user = $this->requireAuth();
        $periode = $this->periode();
        $context = $this->api_policy->forUser($user);
        $role = $context['role'];
        $groups = $context['groups'];
        $guru = $context['guru'];

        $labels = [1 => 'Kepala Sekolah', 2 => 'Wakil Kepala Sekolah', 3 => 'Guru BK', 4 => 'Wali Kelas', 5 => 'Guru Mata Pelajaran', 6 => 'Kepala TU'];
        $profile = ['nama' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->username ?? 'Pengguna')];
        $jabatan = null;

        if ($role === 'admin') {
            $p = $this->sekolah_profile->getProfileAdmin($user->id);
            if ($p && !empty($p->nama_lengkap)) {
                $profile['nama'] = $p->nama_lengkap;
            }
            $jabatan = ['id' => 0, 'label' => 'Administrator', 'ids' => [], 'is_kepsek' => false, 'is_waka' => false, 'is_wali' => false];
        } elseif ($guru) {
            $jid = (int)($guru->id_jabatan ?? 5);
            $jabatanIds = array_values(array_map('intval', $context['jabatan_ids'] ?? []));
            if (!empty($guru->nama_guru)) {
                $profile['nama'] = $guru->nama_guru;
            }
            $jabatan = [
                'id'           => $jid,
                'ids'          => $jabatanIds,
                'label'        => $labels[$jid] ?? 'Guru Mata Pelajaran',
                'is_kepsek'    => in_array(1, $jabatanIds, true),
                'is_waka'      => in_array(2, $jabatanIds, true),
                'is_wali'      => in_array(4, $jabatanIds, true),
                // Permendikdasmen 11/2025: Guru Wali is strictly distinct from Wali Kelas.
                'is_guru_wali' => in_array('guru_wali', $groups, true) || in_array(7, $jabatanIds, true),
                'is_ktu'       => in_array('ktu', $groups, true) || in_array('tu', $groups, true) || in_array(6, $jabatanIds, true),
                'waka_bidang'  => array_values(array_intersect(['waka_kurikulum', 'waka_kesiswaan', 'waka_sarpras', 'waka_humas'], $groups)),
            ];
        }

        $s = $this->sekolah_profile->getSetting();
        $schoolProfile = $this->settings_service->schoolProfile();
        $features = defined('NOS_TENANT_FEATURES') ? json_decode(NOS_TENANT_FEATURES, true) : [];
        $features = $this->settings_service->effectiveFeatures(is_array($features) ? $features : []);

        $this->sendSuccess([
            'user' => [
                'id'       => (int)$user->id,
                'username' => $user->username ?? '',
                'nama'     => $profile['nama'],
                'groups'   => $groups,
                'role'     => $role,
                'jabatan'  => $jabatan,
                'permissions' => $this->api_policy->permissions($user),
            ],
            'school' => [
                'nama'          => $s->sekolah ?? '',
                'nama_aplikasi' => $s->nama_aplikasi ?? 'NOS',
                'logo'          => !empty($s->logo_kiri) ? base_url($s->logo_kiri) : null,
                'jenjang'       => $schoolProfile['jenjang_code'],
                'network_preset' => $schoolProfile['network_preset'],
                'terminology'   => $schoolProfile['terminology'],
                'suggested_features' => $schoolProfile['suggested_features'],
            ],
            'tenant' => [
                'code'     => defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default',
                'name'     => defined('NOS_TENANT_NAME') ? NOS_TENANT_NAME : '',
                'features' => is_array($features) ? $features : [],
            ],
            'period'   => $periode,
            'base_url' => base_url(),
        ], 'Bootstrap berhasil dimuat');
    }

    // ------------------------------------------------------------------
    // GET /api/v1/eksekutif/summary
    // ------------------------------------------------------------------
    public function eksekutif_summary()
    {
        $this->requireAuth();
        $this->requirePermission('eksekutif', 'view');
        $this->load->model('Eksekutif_model', 'eks');

        $p = $this->periode();
        $this->sendSuccess([
            'period'          => $p,
            'kpis'            => $this->eks->getExecutiveKpis($p['id_tp'], $p['id_smt']),
            'ews_radar'       => $this->eks->getEwsRadar($p['id_tp'], $p['id_smt'], 50),
            'intervensi_list' => $this->eks->getIntervensiList(50),
        ], 'Data Dashboard Eksekutif berhasil dimuat');
    }

    // ------------------------------------------------------------------
    // POST /api/v1/eksekutif/intervensi
    // ------------------------------------------------------------------
    public function eksekutif_save_intervensi()
    {
        $user = $this->requireAuth();
        $this->requirePermission('eksekutif', 'manage');
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Eksekutif_model', 'eks');

        $in = $this->getJsonInput();
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $rencana = trim((string)($in['rencana_intervensi'] ?? ''));
        $errors = [];
        if ($idSiswa <= 0) {
            $errors['id_siswa'] = ['Siswa wajib dipilih.'];
        }
        if (mb_strlen($rencana) < 3) {
            $errors['rencana_intervensi'] = ['Rencana intervensi wajib diisi (min. 3 karakter).'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa dan rencana intervensi wajib diisi.', $errors);
        }

        if ($this->db->table_exists('master_siswa') && $this->db->count_all('master_siswa') > 0
            && $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan pada tenant ini.', ['id_siswa' => ['ID siswa tidak terdaftar.']]);
        }

        $id = $this->eks->saveIntervensi([
            'id_siswa'           => $idSiswa,
            'level_risiko'       => $in['level_risiko'] ?? 'sedang',
            'ringkasan_sinyal'   => $in['ringkasan_sinyal'] ?? '',
            'rencana_intervensi' => $rencana,
            'penanggung_jawab'   => $in['penanggung_jawab'] ?? 'Wali Kelas & Guru BK',
            'created_by'         => (int)$user->id,
        ]);
        $this->sendSuccess(['id' => $id], 'Rencana intervensi EWS berhasil dicatat.', [], 201);
    }

    // ------------------------------------------------------------------
    // POST /api/v1/eksekutif/intervensi/status
    // ------------------------------------------------------------------
    public function eksekutif_update_intervensi()
    {
        $this->requireAuth();
        $this->requirePermission('eksekutif', 'manage');
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Eksekutif_model', 'eks');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $status = (string)($in['status'] ?? '');
        if ($id <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID intervensi tidak valid.', ['id' => ['ID wajib diisi.']]);
        }
        if (!in_array($status, ['terjadwal', 'berjalan', 'selesai'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Status tidak valid.', ['status' => ['Status harus terjadwal, berjalan, atau selesai.']]);
        }
        if ($this->db->where('id', $id)->count_all_results('ews_tindak_lanjut') === 0) {
            $this->sendError(404, 'NOT_FOUND', 'Data intervensi tidak ditemukan.');
        }
        $this->eks->updateIntervensiStatus($id, $status);
        $this->sendSuccess(['id' => $id, 'status' => $status], 'Status tindak lanjut EWS diperbarui.');
    }

    // ------------------------------------------------------------------
    // FASE 4B: KEUANGAN SISWA (/api/v1/keuangan/*)
    // ------------------------------------------------------------------
    protected function requireKeuanganRole(string $ability = 'view'): void
    {
        $this->requirePermission('keuangan', $ability);
    }

    public function keuangan_overview()
    {
        $this->requireAuth();
        $this->requireKeuanganRole('view');
        $this->load->model('Keuangan_model', 'keu');

        $p = $this->periode();
        $filters = [
            'id_kelas' => (int)$this->input->get('id_kelas'),
            'status'   => trim((string)$this->input->get('status', true)),
        ];

        $this->sendSuccess([
            'period'             => $p,
            'buku_kas'           => $this->keu->getBukuKasSummary(),
            'pending_verifikasi' => $this->keu->getPendingVerifications(50),
            'tagihan'            => $this->keu->getTagihanList($p['id_tp'], $p['id_smt'], $filters, 100),
            'tunggakan'          => $this->keu->getLaporanTunggakan($p['id_tp'], $p['id_smt']),
            'items'              => $this->keu->getItems(true),
            'classes'            => $this->keu->getActiveClasses($p['id_tp'], $p['id_smt']),
        ], 'Data Keuangan Siswa berhasil dimuat.');
    }

    public function keuangan_verifikasi()
    {
        $user = $this->requireAuth();
        $this->requireKeuanganRole('manage');
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Keuangan_model', 'keu');

        $in      = $this->getJsonInput();
        $txId    = (int)($in['id'] ?? 0);
        $approve = !empty($in['approve']);
        $catatan = trim((string)($in['catatan'] ?? ''));
        if ($txId <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID transaksi tidak valid.');
        }
        $res = $this->keu->verifyAndNotify($txId, $approve, (int)$user->id, $catatan);
        if (empty($res['status'])) {
            $this->sendError(404, 'NOT_FOUND', $res['message'] ?? 'Transaksi tidak ditemukan.');
        }
        $this->sendSuccess(['id' => $txId, 'approved' => $approve], $res['message'] ?? 'Verifikasi pembayaran berhasil.');
    }

    // ------------------------------------------------------------------
    // FASE 4C: KURIKULUM & PERANGKAT AJAR (/api/v1/kurikulum/*)
    // ------------------------------------------------------------------
    protected function requireKurikulumRole(string $ability = 'view'): void
    {
        $this->requirePermission('kurikulum', $ability);
    }

    public function kurikulum_overview()
    {
        $user = $this->requireAuth();
        $this->requireKurikulumRole('view');
        $this->load->model('Kurikulum_model', 'kurikulum');

        $p       = $this->periode();
        $setting = $this->sekolah_profile->getSetting();
        $dokumen = $this->kurikulum->getOrCreateDokumen($p['id_tp'], $p['id_smt'], $setting);
        $disc    = json_decode((string)$dokumen->discovery_json, true);
        if (!is_array($disc)) $disc = $this->kurikulum->getEmptyDiscoveryStructure();

        $canManage = $this->api_policy->can('kurikulum', 'manage', $user);
        $userContext = $this->api_policy->forUser($user);
        $guruId = $canManage ? null : (int)($userContext['guru']->id_guru ?? 0);
        if (!$canManage && $guruId <= 0) {
            $this->sendError(403, 'FORBIDDEN', 'Profil guru belum terhubung dengan akun ini.');
        }

        $perangkatList = $this->kurikulum->getPerangkatList($p['id_tp'], $p['id_smt'], $guruId ? ['id_guru' => $guruId] : []);
        $perangkatStats = ['total' => count($perangkatList), 'disahkan' => 0, 'diajukan' => 0, 'revisi' => 0, 'draft' => 0, 'dl_count' => 0, 'kbc_count' => 0];
        foreach ($perangkatList as $perangkat) {
            $status = (string)($perangkat->status_verifikasi ?? 'draft');
            if (isset($perangkatStats[$status])) {
                $perangkatStats[$status]++;
            }
            if (!empty($perangkat->pendekatan_dl)) {
                $perangkatStats['dl_count']++;
            }
            if (!empty($perangkat->insersi_kbc)) {
                $perangkatStats['kbc_count']++;
            }
        }

        $this->sendSuccess([
            'period'          => $p,
            'dokumen'         => [
                'id'           => (int)$dokumen->id,
                'judul'        => $dokumen->judul_dokumen ?? 'KURMA / KSP',
                'mode_naungan' => $dokumen->mode_naungan ?? 'kemenag',
                'status'       => $dokumen->status ?? 'draft',
                'updated_at'   => $dokumen->updated_at ?? null,
            ],
            'progress'        => $this->kurikulum->getProgressSummary((int)$dokumen->id, $disc),
            'babs'            => $canManage ? $this->kurikulum->getBabList((int)$dokumen->id) : [],
            'proker_stats'    => $canManage ? $this->kurikulum->getProkerStats($p['id_tp']) : ['total' => 0, 'selesai' => 0, 'avg_persen' => 0],
            'proker_list'     => $canManage ? $this->kurikulum->getProkerList($p['id_tp']) : [],
            'perangkat_stats' => $perangkatStats,
            'perangkat_list'  => $perangkatList,
            'cp_bank_count'   => count($this->kurikulum->getCpBankList()),
        ], 'Data Kurikulum & Perangkat Ajar berhasil dimuat.');
    }

    public function kurikulum_verify_perangkat()
    {
        $user = $this->requireAuth();
        $this->requireKurikulumRole('manage');
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Kurikulum_model', 'kurikulum');

        // Hanya Admin / Kepsek / Waka yang boleh memverifikasi perangkat ajar
        $canVerify = $this->ion_auth->is_admin();
        if (!$canVerify) {
            $p = $this->periode();
            $g = $this->sekolah_profile->getDataGuruByUserId($user->id, $p['id_tp'] ?: 1, $p['id_smt'] ?: 1);
            $canVerify = $g && in_array((int)($g->id_jabatan ?? 0), [1, 2], true);
        }
        if (!$canVerify) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya Admin / Kepala Sekolah / Wakil Kepala yang dapat memverifikasi perangkat ajar.');
        }

        $in      = $this->getJsonInput();
        $id      = (int)($in['id'] ?? 0);
        $status  = trim((string)($in['status_verifikasi'] ?? ''));
        $catatan = trim((string)($in['catatan_wakamad'] ?? ''));
        if ($id <= 0 || !in_array($status, ['diajukan', 'revisi', 'disahkan'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID dan status verifikasi (diajukan/revisi/disahkan) wajib valid.');
        }
        if ($this->db->where('id', $id)->count_all_results('kurikulum_perangkat_ajar') === 0) {
            $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        }
        $this->kurikulum->verifyPerangkat($id, $status, $catatan, (int)$user->id);
        $this->sendSuccess(['id' => $id, 'status_verifikasi' => $status], 'Status verifikasi perangkat ajar diperbarui.');
    }

    // ------------------------------------------------------------------
    // BK & KEDISIPLINAN (/api/v1/bk/*)
    // ------------------------------------------------------------------
    protected function requireBkAccess($user): array
    {
        if (!$this->api_policy->can('bk', 'view', $user)) {
            $this->sendError(403, 'FORBIDDEN', 'Akses Bimbingan Konseling ditolak.');
        }
        $access = $this->bk_auth->forUser($user);
        if (!$access['can_access']) {
            $this->sendError(403, 'FORBIDDEN', 'Akses Bimbingan Konseling ditolak.');
        }
        return $access;
    }

    protected function requireBkWriter($user, string $route = 'bk/catatan/save'): array
    {
        $access = $this->bk_auth->forUser($user);
        if (!$this->api_policy->can('bk', 'manage', $user) || !$access['can_write']) {
            $this->bk_audit->record('write_denied', null, 'api_v1', [
                'reason_code' => 'BK_WRITE_FORBIDDEN',
                'http_status' => 403,
                'route' => $route,
                'method' => 'POST',
                'jabatan_id' => $access['jabatan_id'],
            ]);
            $this->sendError(403, 'FORBIDDEN', 'Hanya Administrator / Guru BK yang dapat menyimpan data Bimbingan Konseling.');
        }
        return $access;
    }

    protected function requireBkDeleter($user, string $route): array
    {
        $access = $this->bk_auth->forUser($user);
        if (!$this->api_policy->can('bk', 'delete', $user) || !$access['can_delete']) {
            $this->bk_audit->record('delete_denied', null, 'api_v1', [
                'reason_code' => 'BK_DELETE_FORBIDDEN',
                'http_status' => 403,
                'route' => $route,
                'method' => 'POST',
                'jabatan_id' => $access['jabatan_id'],
            ]);
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak berwenang menghapus data Bimbingan Konseling.');
        }
        return $access;
    }

    public function bk_overview()
    {
        $user = $this->requireAuth();
        $access = $this->requireBkAccess($user);
        $this->load->model('Bk_model', 'bk');
        $this->load->model('Kedisiplinan_model', 'disiplin');

        $p = $this->periode();
        $konseling = $this->bk->getKonselingListForApi($access['can_read_confidential'], 100);
        foreach ($konseling as $row) {
            if ((int)($row->id_guru_bk ?? 0) === 0) {
                $row->nama_guru_bk = 'Administrator';
            }
        }

        $rekap = $this->disiplin->getRadarSiswa($p['id_tp'], $p['id_smt'], 50);
        $thresholds = $this->disiplin->getThresholds();
        $totalPoinPelanggaran = 0;
        $totalPoinPrestasi = 0;
        foreach ($rekap as &$row) {
            $row->id_siswa = (int)$row->id_siswa;
            $row->poin_pelanggaran = (int)$row->poin_pelanggaran;
            $row->poin_prestasi = (int)$row->poin_prestasi;
            $row->total_catatan = (int)$row->total_catatan;
            if ($row->poin_pelanggaran >= $thresholds['sp3']) {
                $row->status_sanksi = 'SP3';
            } elseif ($row->poin_pelanggaran >= $thresholds['sp2']) {
                $row->status_sanksi = 'SP2';
            } elseif ($row->poin_pelanggaran >= $thresholds['sp1']) {
                $row->status_sanksi = 'SP1';
            } else {
                $row->status_sanksi = 'Pembinaan';
            }
        }
        unset($row);

        $poinQuery = $this->db->select("SUM(CASE WHEN jenis = 'pelanggaran' THEN poin ELSE 0 END) AS poin_pelanggaran, SUM(CASE WHEN jenis = 'prestasi' THEN poin ELSE 0 END) AS poin_prestasi", false);
        if ($p['id_tp'] > 0) $poinQuery->where('id_tp', $p['id_tp']);
        if ($p['id_smt'] > 0) $poinQuery->where('id_smt', $p['id_smt']);
        $poinAktif = $poinQuery->get('disiplin_catatan')->row();
        $totalPoinPelanggaran = (int)($poinAktif->poin_pelanggaran ?? 0);
        $totalPoinPrestasi = (int)($poinAktif->poin_prestasi ?? 0);

        $stats = array_merge($this->bk->getBkStatsForApi($access['can_read_confidential']), [
            'total_poin_pelanggaran' => $totalPoinPelanggaran,
            'total_poin_prestasi'    => $totalPoinPrestasi,
        ]);
        $prestasi = $this->bk->getPrestasiList(null, 100);
        foreach ($prestasi as &$item) {
            unset($item->nohp_ayah, $item->nohp_ibu);
        }
        unset($item);

        $this->sendSuccess([
            'period'               => $p,
            'stats'                => $stats,
            'catatan_konseling'    => $konseling,
            'prestasi_list'        => $prestasi,
            'kategori_prestasi'    => $this->bk->getKategoriPrestasi(),
            'rekap_kedisiplinan'   => $rekap,
            'thresholds'           => $thresholds,
            'siswa_options'        => array_slice($this->disiplin->getStudentsWithActiveClass($p['id_tp'], $p['id_smt']), 0, 500),
            'guru_options'         => $this->db->select('id_guru, nama_guru')->order_by('nama_guru', 'ASC')->limit(200)->get('master_guru')->result(),
            'permissions'          => [
                'can_read_confidential' => $access['can_read_confidential'],
                'can_write' => $access['can_write'],
                'can_delete' => $access['can_delete'],
                'ai_available' => function_exists('saas_has_feature') ? (bool)saas_has_feature('ai') : false,
            ],
        ], 'Data Bimbingan Konseling & Kedisiplinan berhasil dimuat.');
    }

    public function bk_save_catatan()
    {
        $user = $this->requireAuth();
        $access = $this->requireBkWriter($user);
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Bk_model', 'bk');

        $in = $this->getJsonInput();
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $tanggal = trim((string)($in['tanggal_konseling'] ?? '')) ?: date('Y-m-d');
        $jenisLayanan = (string)($in['jenis_layanan'] ?? 'konseling_pribadi');
        $topik = trim((string)($in['topik_bahasan'] ?? ''));
        $statusKasus = (string)($in['status_kasus'] ?? 'dalam_proses');
        $urgensi = (string)($in['tingkat_urgensi'] ?? 'sedang');
        $isRahasia = filter_var($in['is_rahasia'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $errors = [];
        if ($idSiswa <= 0) {
            $errors['id_siswa'] = ['Siswa wajib dipilih.'];
        } elseif ($this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $errors['id_siswa'] = ['Siswa tidak ditemukan pada tenant ini.'];
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$date || $date->format('Y-m-d') !== $tanggal) {
            $errors['tanggal_konseling'] = ['Tanggal konseling harus menggunakan format Y-m-d.'];
        }
        if (!in_array($jenisLayanan, ['bimbingan_karir_kuliah', 'konseling_pribadi', 'bimbingan_belajar', 'konseling_sosial', 'penjuruan_timteng_ptn', 'pemanggilan_ortu'], true)) {
            $errors['jenis_layanan'] = ['Jenis layanan tidak valid.'];
        }
        if (mb_strlen($topik) < 3) {
            $errors['topik_bahasan'] = ['Topik bahasan wajib diisi (min. 3 karakter).'];
        } elseif (mb_strlen($topik) > 255) {
            $errors['topik_bahasan'] = ['Topik bahasan maksimal 255 karakter.'];
        }
        if (!in_array($statusKasus, ['dalam_proses', 'tuntas_selesai', 'alih_tangan_ahli', 'pantau_lanjutan'], true)) {
            $errors['status_kasus'] = ['Status kasus tidak valid.'];
        }
        if (!in_array($urgensi, ['rendah', 'sedang', 'tinggi_kritis'], true)) {
            $errors['tingkat_urgensi'] = ['Tingkat urgensi tidak valid.'];
        }
        if ($isRahasia === null) {
            $errors['is_rahasia'] = ['Penanda kerahasiaan tidak valid.'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data catatan konseling tidak valid.', $errors);
        }

        $p = $this->periode();
        $guru = null;
        if ($this->ion_auth->is_admin()) {
            $idGuruBk = (int)($in['id_guru_bk'] ?? 0);
            if ($idGuruBk > 0) {
                $guru = $this->db->where('id_guru', $idGuruBk)->get('master_guru')->row();
                if (!$guru) {
                    $this->sendError(422, 'VALIDATION_ERROR', 'Guru BK tidak ditemukan pada tenant ini.', ['id_guru_bk' => ['ID guru tidak terdaftar.']]);
                }
            }
        } else {
            $guru = $this->sekolah_profile->getDataGuruByUserId((int)$user->id, $p['id_tp'] ?: 1, $p['id_smt'] ?: 1)
                ?: $this->db->where('username', $user->username)->get('master_guru')->row();
            if (!$guru) {
                $this->sendError(422, 'VALIDATION_ERROR', 'Profil Guru BK belum terhubung dengan akun ini.', ['id_guru_bk' => ['Hubungkan akun dengan data master guru.']]);
            }
        }

        $payload = [
            'id_siswa'                => $idSiswa,
            'id_guru_bk'              => $guru ? (int)$guru->id_guru : 0,
            'tanggal_konseling'       => $tanggal,
            'jenis_layanan'           => $jenisLayanan,
            'topik_bahasan'           => $topik,
            'gejala_masalah'          => trim((string)($in['gejala_masalah'] ?? '')),
            'analisis_latar_belakang' => trim((string)($in['analisis_latar_belakang'] ?? '')),
            'tindakan_solusi'         => trim((string)($in['tindakan_solusi'] ?? '')),
            'rencana_tindak_lanjut'   => trim((string)($in['rencana_tindak_lanjut'] ?? '')),
            'status_kasus'            => $statusKasus,
            'tingkat_urgensi'         => $urgensi,
            'is_rahasia'              => $isRahasia ? 1 : 0,
        ];

        $this->db->trans_begin();
        $id = (int)$this->bk->saveKonseling($payload);
        $auditId = $id > 0 ? $this->bk_audit->record('create', $id, 'api_v1', [
            'route' => 'bk/catatan/save',
            'method' => 'POST',
            'jabatan_id' => $access['jabatan_id'],
        ], [
            'changed_fields' => array_keys($payload),
            'is_confidential' => $isRahasia,
        ]) : 0;
        if ($id <= 0 || $auditId <= 0) {
            $this->db->trans_rollback();
            $this->sendError(500, 'SAVE_FAILED', 'Catatan konseling gagal disimpan atau audit tidak tersedia.');
        }
        $this->db->trans_commit();

        $this->sendSuccess([
            'id'         => $id,
            'id_siswa'   => $idSiswa,
            'id_guru_bk' => $guru ? (int)$guru->id_guru : 0,
        ], 'Catatan konseling berhasil disimpan.', [], 201);
    }

    public function bk_save_prestasi()
    {
        $user = $this->requirePostPermission('bk', 'manage');
        $access = $this->requireBkWriter($user, 'bk/prestasi/save');
        $this->load->model('Bk_model', 'bk');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $idKategori = (int)($in['id_kategori'] ?? 0);
        $nama = trim((string)($in['nama_prestasi'] ?? ''));
        $tanggal = trim((string)($in['tanggal_perolehan'] ?? '')) ?: date('Y-m-d');
        $bidang = (string)($in['bidang'] ?? 'akademik_sains');
        $poin = (int)($in['poin_prestasi'] ?? 0);
        $tampilWeb = filter_var($in['is_tampil_web'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $errors = [];
        if ($id > 0 && !$this->bk->getPrestasiById($id)) {
            $this->sendError(404, 'NOT_FOUND', 'Prestasi siswa tidak ditemukan.');
        }
        if ($idSiswa <= 0 || $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $errors['id_siswa'] = ['Siswa tidak ditemukan pada tenant ini.'];
        }
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 255) {
            $errors['nama_prestasi'] = ['Nama prestasi harus berisi 3-255 karakter.'];
        }
        if (!in_array($bidang, ['keagamaan_tahfidz', 'akademik_sains', 'seni_sastra', 'olahraga', 'kepemimpinan_organisasi', 'akhlak_teladan'], true)) {
            $errors['bidang'] = ['Bidang prestasi tidak valid.'];
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$date || $date->format('Y-m-d') !== $tanggal) {
            $errors['tanggal_perolehan'] = ['Tanggal perolehan harus menggunakan format Y-m-d.'];
        }
        if ($tampilWeb === null) {
            $errors['is_tampil_web'] = ['Penanda tampil web tidak valid.'];
        }
        $kategori = null;
        if ($idKategori > 0) {
            $kategori = $this->db->get_where('bk_kategori_prestasi', ['id' => $idKategori])->row();
            if (!$kategori) {
                $errors['id_kategori'] = ['Kategori prestasi tidak ditemukan.'];
            } elseif ($poin <= 0) {
                $poin = (int)$kategori->poin_penghargaan;
            }
        }
        if ($poin < 0 || $poin > 1000) {
            $errors['poin_prestasi'] = ['Poin prestasi harus antara 0 sampai 1000.'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data prestasi siswa tidak valid.', $errors);
        }

        $p = $this->periode();
        $guru = $this->sekolah_profile->getDataGuruByUserId((int)$user->id, $p['id_tp'] ?: 1, $p['id_smt'] ?: 1)
            ?: $this->db->where('username', $user->username)->get('master_guru')->row();
        $payload = [
            'id_siswa' => $idSiswa,
            'id_kategori' => $kategori ? (int)$kategori->id : null,
            'nama_prestasi' => $nama,
            'bidang' => $bidang,
            'tingkat' => mb_substr(trim((string)($in['tingkat'] ?? 'Kabupaten')), 0, 50) ?: 'Kabupaten',
            'peringkat' => mb_substr(trim((string)($in['peringkat'] ?? 'Juara 1')), 0, 50) ?: 'Juara 1',
            'poin_prestasi' => $poin > 0 ? $poin : 20,
            'tanggal_perolehan' => $tanggal,
            'penyelenggara' => mb_substr(trim((string)($in['penyelenggara'] ?? '')), 0, 150),
            'bukti_sertifikat_gdrive' => trim((string)($in['bukti_sertifikat_gdrive'] ?? '')),
            'foto_penghargaan_gdrive' => trim((string)($in['foto_penghargaan_gdrive'] ?? '')),
            'id_guru_pencatat' => $guru ? (int)$guru->id_guru : null,
            'catatan_apresiasi' => trim((string)($in['catatan_apresiasi'] ?? '')),
            'is_tampil_web' => $tampilWeb ? 1 : 0,
        ];
        if ($id > 0) {
            $payload['id'] = $id;
        }
        $savedId = (int)$this->bk->savePrestasi($payload);
        if ($savedId <= 0) {
            $this->sendError(500, 'SAVE_FAILED', 'Prestasi siswa gagal disimpan.');
        }
        $this->sendSuccess(
            $this->bk->getPrestasiById($savedId),
            $id > 0 ? 'Prestasi siswa berhasil diperbarui.' : 'Prestasi siswa berhasil ditambahkan.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function bk_delete_prestasi()
    {
        $user = $this->requirePostPermission('bk', 'delete');
        $this->requireBkDeleter($user, 'bk/prestasi/delete');
        $this->load->model('Bk_model', 'bk');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->bk->getPrestasiById($id)) {
            $this->sendError(404, 'NOT_FOUND', 'Prestasi siswa tidak ditemukan.');
        }
        if (!$this->bk->deletePrestasi($id)) {
            $this->sendError(500, 'DELETE_FAILED', 'Prestasi siswa gagal dihapus.');
        }
        $this->sendSuccess(['id' => $id], 'Prestasi siswa berhasil dihapus.');
    }

    public function bk_delete_catatan()
    {
        $user = $this->requirePostPermission('bk', 'delete');
        $access = $this->requireBkDeleter($user, 'bk/catatan/delete');
        $this->load->model('Bk_model', 'bk');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);

        $this->db->trans_begin();
        $row = $id > 0 ? $this->bk->lockKonselingById($id) : null;
        if (!$row) {
            $this->db->trans_rollback();
            $this->sendError(404, 'NOT_FOUND', 'Catatan konseling tidak ditemukan.');
        }
        $deleted = (bool)$this->bk->deleteKonseling($id);
        $auditId = $deleted ? $this->bk_audit->record('delete', $id, 'api_v1', [
            'route' => 'bk/catatan/delete',
            'method' => 'POST',
            'jabatan_id' => $access['jabatan_id'],
        ], ['was_confidential' => (bool)$row->is_rahasia]) : 0;
        if (!$deleted || $auditId <= 0) {
            $this->db->trans_rollback();
            $this->sendError(500, 'DELETE_FAILED', 'Catatan gagal dihapus atau audit tidak tersedia.');
        }
        $this->db->trans_commit();
        $this->sendSuccess(['id' => $id], 'Catatan konseling berhasil dihapus.');
    }

    public function bk_ai_advisor()
    {
        $user = $this->requireAuth();
        $this->requireBkAccess($user);
        $this->requireFeature('ai', 'AI Advisor BK');
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $in = $this->getJsonInput();
        $kasus = trim((string)($in['kasus'] ?? ''));
        $kategori = (string)($in['kategori'] ?? 'pribadi');
        if (mb_strlen($kasus) < 10 || mb_strlen($kasus) > 4000) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Deskripsi kasus harus berisi 10-4000 karakter.', ['kasus' => ['Deskripsi kasus tidak valid.']]);
        }
        if (!in_array($kategori, ['pribadi', 'karir', 'belajar', 'sosial', 'anti_perundungan'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Kategori advisor tidak valid.', ['kategori' => ['Kategori tidak valid.']]);
        }

        require_once APPPATH . 'libraries/Pdp_crypto.php';
        $scrubbedKasus = Pdp_crypto::scrubPii($kasus);

        $this->load->library('MantaAiClient', null, 'manta_ai');
        $system = 'Anda adalah konselor BK madrasah yang membantu tenaga pendidik menyusun pendekatan psikopedagogik. '
            . 'Jangan mendiagnosis klinis, jangan meminta data identitas, dan tegakkan kerahasiaan serta pendekatan humanis-religius. '
            . 'Berikan langkah praktis: membangun rapport, eksplorasi masalah, rencana tindak lanjut, dan kapan harus merujuk kepada ahli.';
        try {
            $res = $this->manta_ai->chat([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => 'Kategori: ' . $kategori . "\n\nSituasi (teranonimisasi):\n" . $scrubbedKasus],
            ], ['temperature' => 0.4, 'max_tokens' => 1200]);
        } catch (Throwable $e) {
            $this->sendError(502, 'AI_PROVIDER_ERROR', 'AI Advisor BK belum dapat memproses permintaan. Periksa konfigurasi provider AI.');
        }
        if ((isset($res['ok']) && empty($res['ok'])) || !empty($res['error'])) {
            $this->sendError(502, 'AI_PROVIDER_ERROR', (string)($res['error'] ?? 'AI Advisor BK mengembalikan respons tidak valid.'));
        }
        $reply = self::extractAiAdvisorReply($res);
        if ($reply === '') {
            $this->sendError(502, 'AI_PROVIDER_ERROR', 'AI Advisor BK mengembalikan jawaban kosong.');
        }
        $this->sendSuccess([
            'advisor_result' => $reply,
            'model' => (string)($res['model'] ?? ''),
        ], 'Rekomendasi AI Advisor BK berhasil dibuat.');
    }

    // ------------------------------------------------------------------
    // FASE 6A: CBT COMMAND CENTER (/api/v1/cbt/*)
    // ------------------------------------------------------------------
    public function cbt_overview()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru('cbt');
        $p   = $this->periode();
        $pag = $this->paginationParams();

        $totalBank = $this->db->table_exists('cbt_bank_soal') ? (int)$this->db->count_all('cbt_bank_soal') : 0;
        $totalSoal = $this->db->table_exists('cbt_soal') ? (int)$this->db->count_all('cbt_soal') : 0;
        $jadwalAktif = $this->db->table_exists('cbt_jadwal')
            ? (int)$this->db->where('status', 1)->count_all_results('cbt_jadwal')
            : 0;
        $tokenRow = $this->db->table_exists('cbt_token')
            ? $this->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row()
            : null;

        $bankItems = [];
        $bankTotal = 0;
        if ($this->db->table_exists('cbt_bank_soal')) {
            $applyBank = function () use ($pag) {
                $this->db->from('cbt_bank_soal b')
                    ->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')
                    ->join('master_guru mg', 'mg.id_guru = b.bank_guru_id', 'left');
                if ($pag['search'] !== '') {
                    $this->db->group_start()
                        ->like('b.bank_kode', $pag['search'])
                        ->or_like('b.bank_nama', $pag['search'])
                        ->or_like('mm.nama_mapel', $pag['search'])
                        ->group_end();
                }
            };
            $applyBank();
            $bankTotal = (int)$this->db->count_all_results();
            $applyBank();
            $bankItems = $this->db
                ->select('b.id_bank, b.bank_kode, b.bank_nama, b.bank_level, b.jml_soal, b.jml_esai, b.status, b.status_soal, mm.nama_mapel, mg.nama_guru')
                ->order_by('b.id_bank', 'DESC')
                ->limit($pag['per_page'], $pag['offset'])
                ->get()->result();
        }

        $jadwalItems = [];
        if ($this->db->table_exists('cbt_jadwal')) {
            $jadwalItems = $this->db
                ->select('j.id_jadwal, j.tgl_mulai, j.tgl_selesai, j.durasi_ujian, j.status, j.token, b.bank_kode, b.bank_nama, mm.nama_mapel')
                ->from('cbt_jadwal j')
                ->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'left')
                ->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')
                ->order_by('j.id_jadwal', 'DESC')
                ->limit(50)
                ->get()->result();
        }

        $this->sendSuccess([
            'period' => $p,
            'stats'  => [
                'total_bank'   => $totalBank,
                'total_soal'   => $totalSoal,
                'jadwal_aktif' => $jadwalAktif,
                'token_aktif'  => $tokenRow ? $tokenRow->token : '-',
                'token_updated'=> $tokenRow ? $tokenRow->updated : null,
            ],
            'bank_list'   => $bankItems,
            'jadwal_list' => $jadwalItems,
        ], 'Data CBT Command Center berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $bankTotal,
            'total_pages' => max(1, (int)ceil($bankTotal / $pag['per_page'])),
        ]);
    }

    public function cbt_refresh_token()
    {
        $this->requireAuth();
        $this->requirePermission('cbt', 'view');
        $this->requireAdmin();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        if (!$this->db->table_exists('cbt_token')) {
            $this->sendError(500, 'TABLE_MISSING', 'Tabel cbt_token tidak tersedia.');
        }
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';
        for ($i = 0; $i < 6; $i++) {
            $token .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $now = date('Y-m-d H:i:s');
        $row = $this->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        if ($row) {
            $this->db->where('id_token', $row->id_token)->update('cbt_token', ['token' => $token, 'updated' => $now]);
        } else {
            $this->db->insert('cbt_token', ['token' => $token, 'auto' => 0, 'jarak' => 1, 'updated' => $now]);
        }
        $this->sendSuccess(['token' => $token, 'updated' => $now], 'Token ujian CBT berhasil diperbarui.');
    }

    // ------------------------------------------------------------------
    // FASE 6B: RAPOR MERDEKA & 8DPL (/api/v1/rapor/*)
    // ------------------------------------------------------------------
    public function rapor_overview()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru('rapor');
        $p   = $this->periode();
        $pag = $this->paginationParams();

        $rataNilai   = 0.0;
        $tpTercapai  = 0;
        $tpBimbingan = 0;
        $nilaiItems  = [];
        $nilaiTotal  = 0;
        $projekItems = [];

        if ($this->db->table_exists('rm_nilai_akhir')) {
            $avg = $this->db->select_avg('nilai_akhir')->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get('rm_nilai_akhir')->row();
            $rataNilai = $avg && $avg->nilai_akhir !== null ? round((float)$avg->nilai_akhir, 1) : 0.0;

            $applyNilai = function () use ($p, $pag) {
                $this->db->from('rm_nilai_akhir n')
                    ->join('master_siswa s', 's.id_siswa = n.id_siswa', 'left')
                    ->join('master_kelas mk', 'mk.id_kelas = n.id_kelas', 'left')
                    ->join('master_mapel mm', 'mm.id_mapel = n.id_mapel', 'left')
                    ->where(['n.id_tp' => $p['id_tp'], 'n.id_smt' => $p['id_smt']]);
                if ($pag['search'] !== '') {
                    $this->db->group_start()
                        ->like('s.nama', $pag['search'])
                        ->or_like('mk.nama_kelas', $pag['search'])
                        ->or_like('mm.nama_mapel', $pag['search'])
                        ->group_end();
                }
            };
            $applyNilai();
            $nilaiTotal = (int)$this->db->count_all_results();
            $applyNilai();
            $nilaiItems = $this->db
                ->select('n.id, n.nilai_sumatif_lingkup, n.nilai_sas, n.nilai_akhir, s.nama AS nama_siswa, s.nis, mk.nama_kelas, mm.nama_mapel')
                ->order_by('n.nilai_akhir', 'DESC')
                ->limit($pag['per_page'], $pag['offset'])
                ->get()->result();
        }

        if ($this->db->table_exists('rm_nilai_tp')) {
            $tpTercapai  = (int)$this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'status_kktp' => 'tercapai'])->count_all_results('rm_nilai_tp');
            $tpBimbingan = (int)$this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'status_kktp' => 'perlu_bimbingan'])->count_all_results('rm_nilai_tp');
        }

        if ($this->db->table_exists('rm_p5_projek')) {
            $projekItems = $this->db
                ->select('id, fase, tingkat, tema, judul_projek, status, created_at')
                ->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])
                ->order_by('id', 'DESC')
                ->limit(30)
                ->get('rm_p5_projek')->result();
        }

        $this->sendSuccess([
            'period' => $p,
            'stats'  => [
                'rata_nilai'   => $rataNilai,
                'tp_tercapai'  => $tpTercapai,
                'tp_bimbingan' => $tpBimbingan,
                'total_projek' => count($projekItems),
            ],
            'nilai_list'  => $nilaiItems,
            'projek_list' => $projekItems,
        ], 'Data Rapor Merdeka & 8DPL berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $nilaiTotal,
            'total_pages' => max(1, (int)ceil($nilaiTotal / $pag['per_page'])),
        ]);
    }

    // ------------------------------------------------------------------
    // WAVE 2: E-PERPUSTAKAAN & SIRKULASI (/api/v1/perpustakaan/*)
    // ------------------------------------------------------------------
    protected function requirePerpusAccess(): void
    {
        $this->requirePermission('perpustakaan', 'view');
    }

    protected function canManagePerpus(): bool
    {
        return $this->api_policy->can('perpustakaan', 'manage', $this->requireAuth());
    }

    public function perpustakaan_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requirePerpusAccess();
        $this->load->model('Perpustakaan_model', 'perpus');

        $pag    = $this->paginationParams();
        $format = trim((string)$this->input->get('format', true));
        if (!in_array($format, ['fisik', 'digital', 'hybrid'], true)) {
            $format = '';
        }

        $applyBukuFilter = function () use ($pag, $format) {
            $this->db->from('perpustakaan_buku');
            if ($format !== '') {
                $this->db->where('format_buku', $format);
            }
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('judul', $pag['search'])
                    ->or_like('pengarang', $pag['search'])
                    ->or_like('barcode_buku', $pag['search'])
                    ->or_like('isbn', $pag['search'])
                    ->or_like('kategori', $pag['search'])
                    ->group_end();
            }
        };

        $applyBukuFilter();
        $total = (int)$this->db->count_all_results();

        $applyBukuFilter();
        $bukuList = $this->db
            ->select('id, judul, pengarang, penerbit, tahun_terbit, isbn, barcode_buku, kategori, lokasi_rak, format_buku, stok_total, stok_tersedia, file_gdrive_url, cover_gdrive_url, sinopsis, sumber_karya, is_active')
            ->order_by('id', 'DESC')
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $sirkulasiList = $this->perpus->getSirkulasiList(null, 50);
        $stats         = $this->perpus->getLibraryStats();
        $siswaOptions  = $this->db->select('id_siswa, nama, nis')->order_by('nama', 'ASC')->limit(200)->get('master_siswa')->result();
        $canManage     = $this->canManagePerpus();

        $this->sendSuccess([
            'stats'          => $stats,
            'buku_list'      => $bukuList,
            'sirkulasi_list' => $sirkulasiList,
            'wa_outbox_list' => $canManage ? $this->perpus->getWaOutboxList(50) : [],
            'siswa_options'  => $siswaOptions,
            'can_manage'     => $canManage,
        ], 'Data E-Perpustakaan berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function perpustakaan_save_buku()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya Administrator / Guru / Kesiswaan yang dapat mengelola katalog buku.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in        = $this->getJsonInput();
        $id        = (int)($in['id'] ?? 0);
        $judul     = trim((string)($in['judul'] ?? ''));
        $pengarang = trim((string)($in['pengarang'] ?? ''));
        $format    = trim((string)($in['format_buku'] ?? 'fisik'));
        $stokTotal = isset($in['stok_total']) ? (int)$in['stok_total'] : 1;
        $stokSedia = isset($in['stok_tersedia']) ? (int)$in['stok_tersedia'] : $stokTotal;

        $errors = [];
        if (mb_strlen($judul) < 2) {
            $errors['judul'] = ['Judul buku minimal 2 karakter.'];
        }
        if (mb_strlen($pengarang) < 2) {
            $errors['pengarang'] = ['Nama pengarang minimal 2 karakter.'];
        }
        if (!in_array($format, ['fisik', 'digital', 'hybrid'], true)) {
            $errors['format_buku'] = ['Format buku tidak valid.'];
        }
        if ($stokTotal < 0 || $stokSedia < 0) {
            $errors['stok_total'] = ['Stok tidak boleh bernilai negatif.'];
        }
        if ($stokSedia > $stokTotal) {
            $errors['stok_tersedia'] = ['Stok tersedia tidak boleh melebihi stok total.'];
        }
        if ($id > 0 && !$this->perpus->getBukuById($id)) {
            $this->sendError(404, 'NOT_FOUND', 'Buku tidak ditemukan.');
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data buku tidak valid.', $errors);
        }

        $savedId = (int)$this->perpus->saveBuku([
            'id'            => $id,
            'judul'         => $judul,
            'pengarang'     => $pengarang,
            'penerbit'      => trim((string)($in['penerbit'] ?? '')),
            'tahun_terbit'  => !empty($in['tahun_terbit']) ? (int)$in['tahun_terbit'] : (int)date('Y'),
            'isbn'          => trim((string)($in['isbn'] ?? '')),
            'barcode_buku'  => trim((string)($in['barcode_buku'] ?? '')),
            'kategori'      => trim((string)($in['kategori'] ?? 'Umum')) ?: 'Umum',
            'lokasi_rak'    => trim((string)($in['lokasi_rak'] ?? '')),
            'format_buku'   => $format,
            'stok_total'    => $stokTotal,
            'stok_tersedia' => $stokSedia,
            'file_gdrive_url' => trim((string)($in['file_gdrive_url'] ?? '')),
            'cover_gdrive_url' => trim((string)($in['cover_gdrive_url'] ?? '')),
            'sinopsis'      => trim((string)($in['sinopsis'] ?? '')),
            'sumber_karya'  => trim((string)($in['sumber_karya'] ?? 'penerbit_luar')),
        ]);

        $buku = $this->perpus->getBukuById($savedId);
        $this->sendSuccess(
            $buku,
            $id > 0 ? 'Katalog buku diperbarui.' : 'Buku baru ditambahkan ke katalog.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function perpustakaan_delete_buku()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya Administrator / Guru / Kesiswaan yang dapat menghapus buku.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->perpus->getBukuById($id)) {
            $this->sendError(404, 'NOT_FOUND', 'Buku tidak ditemukan.');
        }

        $hasHistory = (int)$this->db->where('id_buku', $id)->count_all_results('perpustakaan_sirkulasi');
        if ($hasHistory > 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Buku memiliki riwayat sirkulasi atau denda dan tidak dapat dihapus. Nonaktifkan atau arsipkan buku agar riwayat tetap terjaga.');
        }

        $this->perpus->deleteBuku($id);
        $this->sendSuccess(['id' => $id], 'Buku berhasil dihapus dari katalog.');
    }

    public function perpustakaan_pinjam()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya petugas perpustakaan / guru / admin yang dapat mencatat peminjaman.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in          = $this->getJsonInput();
        $barcodeBuku = trim((string)($in['barcode_buku'] ?? ''));
        $idSiswa     = (int)($in['id_siswa'] ?? 0);
        $durasi      = (int)($in['durasi'] ?? 7);
        $catatan     = trim((string)($in['catatan'] ?? ''));

        if ($barcodeBuku === '' || $idSiswa <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Barcode buku dan siswa peminjam wajib diisi.');
        }
        if ($durasi < 1 || $durasi > 60) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Durasi peminjaman harus antara 1 sampai 60 hari.');
        }

        $res = $this->perpus->pinjamBuku($barcodeBuku, $idSiswa, $durasi, $catatan);
        if (empty($res['ok'])) {
            $this->sendError(422, 'VALIDATION_ERROR', $res['error'] ?? 'Peminjaman gagal diproses.');
        }
        $this->sendSuccess($res, 'Peminjaman buku berhasil dicatat.', [], 201);
    }

    public function perpustakaan_kembali()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya petugas perpustakaan / guru / admin yang dapat mencatat pengembalian.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in          = $this->getJsonInput();
        $sirkulasiId = (int)($in['sirkulasi_id'] ?? 0);
        $kondisi     = trim((string)($in['kondisi'] ?? 'baik'));

        if ($sirkulasiId <= 0) {
            $this->sendError(404, 'NOT_FOUND', 'Transaksi sirkulasi tidak ditemukan.');
        }
        $trx = $this->db->get_where('perpustakaan_sirkulasi', ['id' => $sirkulasiId])->row();
        if (!$trx) {
            $this->sendError(404, 'NOT_FOUND', 'Transaksi sirkulasi tidak ditemukan.');
        }
        if (!in_array($kondisi, ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Kondisi pengembalian tidak valid.');
        }

        $res = $this->perpus->kembalikanBuku($sirkulasiId, $kondisi);
        if (empty($res['ok'])) {
            $this->sendError(422, 'VALIDATION_ERROR', $res['error'] ?? 'Pengembalian gagal diproses.');
        }
        $this->sendSuccess($res, 'Pengembalian buku berhasil dicatat.');
    }

    // ------------------------------------------------------------------
    // WAVE 2A: SARANA & PRASARANA (/api/v1/sarpras/*)
    // ------------------------------------------------------------------
    protected function requireSarprasHumasAccess(string $module = 'sarpras', string $ability = 'view'): void
    {
        $this->requirePermission($module, $ability);
    }

    protected function canManageSarpras(): bool
    {
        return $this->api_policy->can('sarpras', 'manage', $this->requireAuth());
    }

    protected function canManageHumas(): bool
    {
        return $this->api_policy->can('humas', 'manage', $this->requireAuth());
    }

    protected function ensureSarprasSharingSchema(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `sarpras_resource_sharing` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `mitra_nama` VARCHAR(150) NOT NULL,
            `jenis_fasilitas` VARCHAR(120) NOT NULL,
            `nomor_mou` VARCHAR(80) NULL,
            `tanggal_mulai` DATE NULL,
            `tanggal_selesai` DATE NULL,
            `status` VARCHAR(30) NOT NULL DEFAULT 'aktif',
            `catatan` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function sarpras_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireSarprasHumasAccess('sarpras', 'view');
        $this->load->model('Sarpras_model', 'sarpras');
        $this->ensureSarprasSharingSchema();

        $p    = $this->periode();
        $idTp = (int)$p['id_tp'];
        $sharingList = $this->db->order_by('id', 'DESC')->limit(100)->get('sarpras_resource_sharing')->result();

        $this->sendSuccess([
            'period'                 => $p,
            'stats'                  => $this->sarpras->getGlobalStats($idTp),
            'proker_stats'           => $this->sarpras->getProkerStats($idTp),
            'proker_list'            => $this->sarpras->getProkerList($idTp),
            'inventaris_list'        => $this->sarpras->getInventarisList(),
            'pemeliharaan_list'      => $this->sarpras->getPemeliharaanList($idTp),
            'peminjaman_list'        => $this->sarpras->getPeminjamanList($idTp),
            'usulan_list'            => $this->sarpras->getUsulanList($idTp),
            'resource_sharing_list'  => $sharingList,
            'can_manage'             => $this->canManageSarpras(),
        ], 'Data Sarana & Prasarana berhasil dimuat.');
    }

    public function sarpras_save_sharing()
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        $this->requireAuth();
        if (!$this->canManageSarpras()) $this->sendError(403, 'FORBIDDEN', 'Akses kelola MoU sarpras ditolak.');
        $this->ensureSarprasSharingSchema();
        $in = $this->getJsonInput();
        $mitra = trim((string)($in['mitra_nama'] ?? ''));
        $fasilitas = trim((string)($in['jenis_fasilitas'] ?? ''));
        if (mb_strlen($mitra) < 2 || mb_strlen($fasilitas) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama mitra dan jenis fasilitas wajib diisi.');
        }
        $payload = [
            'mitra_nama' => mb_substr($mitra, 0, 150),
            'jenis_fasilitas' => mb_substr($fasilitas, 0, 120),
            'nomor_mou' => mb_substr(trim((string)($in['nomor_mou'] ?? '')), 0, 80) ?: null,
            'tanggal_mulai' => trim((string)($in['tanggal_mulai'] ?? '')) ?: null,
            'tanggal_selesai' => trim((string)($in['tanggal_selesai'] ?? '')) ?: null,
            'status' => in_array($in['status'] ?? 'aktif', ['aktif', 'selesai', 'draft'], true) ? $in['status'] : 'aktif',
            'catatan' => trim((string)($in['catatan'] ?? '')) ?: null,
        ];
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->db->where('id', $id)->update('sarpras_resource_sharing', $payload);
        else { $this->db->insert('sarpras_resource_sharing', $payload); $id = (int)$this->db->insert_id(); }
        $this->sendSuccess($this->db->get_where('sarpras_resource_sharing', ['id' => $id])->row(), 'MoU Berbagi Sumber Daya Sarpras disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function sarpras_delete_sharing()
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        $this->requireAuth();
        if (!$this->canManageSarpras()) $this->sendError(403, 'FORBIDDEN', 'Akses kelola MoU sarpras ditolak.');
        $this->ensureSarprasSharingSchema();
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID MoU tidak valid.');
        $this->db->where('id', $id)->delete('sarpras_resource_sharing');
        $this->sendSuccess(['id' => $id], 'MoU Berbagi Sumber Daya dihapus.');
    }

    public function sarpras_save_proker()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola program kerja sarpras ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in          = $this->getJsonInput();
        $namaProgram = trim((string)($in['nama_program'] ?? ''));
        if (mb_strlen($namaProgram) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama program kerja minimal 3 karakter.', [
                'nama_program' => ['Nama program wajib diisi.'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->sarpras->saveProker(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('sarpras_proker', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Program kerja sarpras berhasil disimpan.', [], !empty($in['id']) ? 200 : 201);
    }

    public function sarpras_delete_proker()
    {
        $this->requirePostPermission('sarpras', 'manage');
        $this->load->model('Sarpras_model', 'sarpras');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('sarpras_proker', $id, (int)$this->periode()['id_tp'], 'Program kerja sarpras');
        $this->sarpras->deleteProker($id);
        $this->sendSuccess(['id' => $id], 'Program kerja sarpras berhasil dihapus.');
    }

    public function sarpras_save_inventaris()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola inventaris ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in         = $this->getJsonInput();
        $id         = (int)($in['id'] ?? 0);
        $namaBarang = trim((string)($in['nama_barang'] ?? ''));
        $jumlah     = (int)($in['jumlah'] ?? 1);
        $nilai      = (int)($in['nilai_perolehan'] ?? 0);

        $errors = [];
        if (mb_strlen($namaBarang) < 2) {
            $errors['nama_barang'] = ['Nama barang minimal 2 karakter.'];
        }
        if ($jumlah < 1) {
            $errors['jumlah'] = ['Jumlah barang minimal 1.'];
        }
        if ($nilai < 0) {
            $errors['nilai_perolehan'] = ['Nilai perolehan tidak boleh negatif.'];
        }
        if ($id > 0 && !$this->db->get_where('sarpras_inventaris', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data inventaris tidak ditemukan.');
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data inventaris tidak valid.', $errors);
        }

        $savedId = $this->sarpras->saveInventaris($in);
        $row     = $this->db->get_where('sarpras_inventaris', ['id' => $savedId])->row();
        $this->sendSuccess(
            $row,
            $id > 0 ? 'Data inventaris diperbarui.' : 'Aset inventaris baru ditambahkan.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function sarpras_delete_inventaris()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses hapus inventaris ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('sarpras_inventaris', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data inventaris tidak ditemukan.');
        }

        $hasActiveMaintenance = $this->db->table_exists('sarpras_pemeliharaan')
            && (int)$this->db->where('id_inventaris', $id)
                ->where_not_in('status', ['selesai', 'dibatalkan', 'ditolak'])
                ->count_all_results('sarpras_pemeliharaan') > 0;
        $hasActiveBorrowing = $this->db->table_exists('sarpras_peminjaman')
            && (int)$this->db->where('id_inventaris', $id)
                ->where_not_in('status', ['dikembalikan', 'selesai', 'dibatalkan', 'ditolak'])
                ->count_all_results('sarpras_peminjaman') > 0;
        if ($hasActiveMaintenance || $hasActiveBorrowing) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Aset masih memiliki tiket pemeliharaan atau peminjaman aktif. Selesaikan atau batalkan transaksi terkait sebelum menghapus aset.');
        }

        $this->sarpras->deleteInventaris($id);
        $this->sendSuccess(['id' => $id], 'Data inventaris berhasil dihapus.');
    }

    public function sarpras_save_pemeliharaan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses pemeliharaan ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in     = $this->getJsonInput();
        $uraian = trim((string)($in['uraian'] ?? ''));
        if (mb_strlen($uraian) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Uraian pemeliharaan/kerusakan minimal 3 karakter.', [
                'uraian' => ['Uraian wajib diisi (min. 3 karakter).'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->sarpras->savePemeliharaan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('sarpras_pemeliharaan', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Tiket pemeliharaan berhasil disimpan.', [], !empty($in['id']) ? 200 : 201);
    }

    public function sarpras_delete_pemeliharaan()
    {
        $this->requirePostPermission('sarpras', 'manage');
        $this->load->model('Sarpras_model', 'sarpras');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('sarpras_pemeliharaan', $id, (int)$this->periode()['id_tp'], 'Tiket pemeliharaan');
        $this->sarpras->deletePemeliharaan($id);
        $this->sendSuccess(['id' => $id], 'Tiket pemeliharaan berhasil dihapus.');
    }

    public function sarpras_print_kir()
    {
        $this->requirePermission('sarpras', 'view');
        $this->load->model('Sarpras_model', 'sarpras');
        $this->sendSuccess(['items' => $this->sarpras->getInventarisList()], 'Data cetak KIR berhasil dimuat.');
    }

    public function sarpras_print_ba_hapus()
    {
        $this->requirePermission('sarpras', 'view');
        $this->load->model('Sarpras_model', 'sarpras');
        $id = (int)$this->input->get('id');
        $row = $this->findPeriodRecord('sarpras_usulan', $id, (int)$this->periode()['id_tp'], 'Usulan sarpras');
        if (($row->jenis ?? '') !== 'penghapusan') $this->sendError(404, 'NOT_FOUND', 'Usulan penghapusan tidak ditemukan.');
        $this->sendSuccess(['item' => $row], 'Berita acara penghapusan berhasil dimuat.');
    }

    public function sarpras_print_laporan()
    {
        $this->requirePermission('sarpras', 'view');
        $this->load->model('Sarpras_model', 'sarpras');
        $idTp = (int)$this->periode()['id_tp'];
        $this->sendSuccess([
            'stats' => $this->sarpras->getGlobalStats($idTp),
            'proker_stats' => $this->sarpras->getProkerStats($idTp),
            'inventaris' => $this->sarpras->getInventarisList(),
            'usulan' => $this->sarpras->getUsulanList($idTp),
        ], 'Data laporan sarpras berhasil dimuat.');
    }

    public function sarpras_save_peminjaman()
    {
        $this->requirePostPermission('sarpras', 'manage');
        $this->load->model('Sarpras_model', 'sarpras');
        $in = $this->getJsonInput();
        $namaFasilitas = trim((string)($in['nama_fasilitas'] ?? ''));
        $peminjam = trim((string)($in['peminjam_nama'] ?? ''));
        $keperluan = trim((string)($in['keperluan'] ?? ''));
        $errors = [];
        if (mb_strlen($namaFasilitas) < 2) $errors['nama_fasilitas'] = ['Nama fasilitas wajib diisi.'];
        if (mb_strlen($peminjam) < 2) $errors['peminjam_nama'] = ['Nama peminjam wajib diisi.'];
        if (mb_strlen($keperluan) < 3) $errors['keperluan'] = ['Keperluan wajib diisi.'];
        if ((int)($in['jumlah'] ?? 1) < 1) $errors['jumlah'] = ['Jumlah minimal 1.'];
        if (!empty($in['id_inventaris']) && !$this->db->get_where('sarpras_inventaris', ['id' => (int)$in['id_inventaris']])->row()) {
            $errors['id_inventaris'] = ['Aset inventaris tidak ditemukan.'];
        }
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data peminjaman fasilitas tidak valid.', $errors);
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->findPeriodRecord('sarpras_peminjaman', $id, (int)$p['id_tp'], 'Peminjaman fasilitas');
        $savedId = $this->sarpras->savePeminjaman(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $this->sendSuccess($this->db->get_where('sarpras_peminjaman', ['id' => $savedId])->row(), 'Peminjaman fasilitas berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function sarpras_delete_peminjaman()
    {
        $this->requirePostPermission('sarpras', 'manage');
        $this->load->model('Sarpras_model', 'sarpras');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('sarpras_peminjaman', $id, (int)$this->periode()['id_tp'], 'Peminjaman fasilitas');
        $this->sarpras->deletePeminjaman($id);
        $this->sendSuccess(['id' => $id], 'Peminjaman fasilitas berhasil dihapus.');
    }

    public function sarpras_save_usulan()
    {
        $this->requirePostPermission('sarpras', 'manage');
        $this->load->model('Sarpras_model', 'sarpras');
        $in = $this->getJsonInput();
        $namaItem = trim((string)($in['nama_item'] ?? ''));
        $errors = [];
        if (mb_strlen($namaItem) < 2) $errors['nama_item'] = ['Nama item wajib diisi.'];
        if ((int)($in['jumlah'] ?? 1) < 1) $errors['jumlah'] = ['Jumlah minimal 1.'];
        if ((int)($in['estimasi_nilai'] ?? 0) < 0) $errors['estimasi_nilai'] = ['Estimasi nilai tidak boleh negatif.'];
        if (!in_array($in['jenis'] ?? 'pengadaan', ['pengadaan', 'penghapusan'], true)) $errors['jenis'] = ['Jenis usulan tidak valid.'];
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data usulan sarpras tidak valid.', $errors);
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->findPeriodRecord('sarpras_usulan', $id, (int)$p['id_tp'], 'Usulan sarpras');
        $savedId = $this->sarpras->saveUsulan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $this->sendSuccess($this->db->get_where('sarpras_usulan', ['id' => $savedId])->row(), 'Usulan sarpras berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function sarpras_delete_usulan()
    {
        $this->requirePostPermission('sarpras', 'manage');
        $this->load->model('Sarpras_model', 'sarpras');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('sarpras_usulan', $id, (int)$this->periode()['id_tp'], 'Usulan sarpras');
        $this->sarpras->deleteUsulan($id);
        $this->sendSuccess(['id' => $id], 'Usulan sarpras berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // WAVE 2B: HUMAS & KEMITRAAN (/api/v1/humas/*)
    // ------------------------------------------------------------------
    public function humas_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireSarprasHumasAccess('humas', 'view');
        $this->load->model('Humas_model', 'humas');

        $p    = $this->periode();
        $idTp = (int)$p['id_tp'];
        $tamu = $this->humas->getTamuPpidList($idTp, 'buku_tamu');
        $ppid = $this->humas->getTamuPpidList($idTp, 'ppid');

        $this->sendSuccess([
            'period'         => $p,
            'stats'          => $this->humas->getGlobalStats($idTp),
            'proker_stats'   => $this->humas->getProkerStats($idTp),
            'proker_list'    => $this->humas->getProkerList($idTp),
            'kemitraan_list' => $this->humas->getKemitraanList($idTp),
            'komite_list'    => $this->humas->getKomiteList($idTp),
            'publikasi_list' => $this->humas->getPublikasiList($idTp),
            'tamu_ppid_list' => array_merge($tamu, $ppid),
            'can_manage'     => $this->canManageHumas(),
        ], 'Data Humas & Kemitraan berhasil dimuat.');
    }

    public function humas_save_kemitraan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola kemitraan ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in        = $this->getJsonInput();
        $id        = (int)($in['id'] ?? 0);
        $namaMitra = trim((string)($in['nama_mitra'] ?? ''));
        if (mb_strlen($namaMitra) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama instansi mitra minimal 2 karakter.', [
                'nama_mitra' => ['Nama mitra wajib diisi.'],
            ]);
        }
        $p       = $this->periode();
        if ($id > 0) $this->findPeriodRecord('humas_kemitraan', $id, (int)$p['id_tp'], 'Data kemitraan');
        $savedId = $this->humas->saveKemitraan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('humas_kemitraan', ['id' => $savedId])->row();
        $this->sendSuccess(
            $row,
            $id > 0 ? 'Data kemitraan/MoU diperbarui.' : 'Mitra kerja sama baru ditambahkan.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function humas_delete_kemitraan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses hapus kemitraan ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $this->findPeriodRecord('humas_kemitraan', $id, (int)$this->periode()['id_tp'], 'Data kemitraan');
        $this->humas->deleteKemitraan($id);
        $this->sendSuccess(['id' => $id], 'Data kemitraan/MoU berhasil dihapus.');
    }

    public function humas_save_tamu()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses buku tamu & PPID ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in   = $this->getJsonInput();
        $nama = trim((string)($in['nama_tamu_pemohon'] ?? ''));
        if (mb_strlen($nama) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama tamu/pemohon minimal 2 karakter.', [
                'nama_tamu_pemohon' => ['Nama tamu/pemohon wajib diisi.'],
            ]);
        }

        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->findPeriodRecord('humas_tamu_ppid', $id, (int)$p['id_tp'], 'Catatan tamu/PPID');
        $savedId = $this->humas->saveTamuPpid(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('humas_tamu_ppid', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Catatan buku tamu / PPID berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function humas_delete_tamu()
    {
        $this->requirePostPermission('humas', 'manage');
        $this->load->model('Humas_model', 'humas');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('humas_tamu_ppid', $id, (int)$this->periode()['id_tp'], 'Catatan tamu/PPID');
        $this->humas->deleteTamuPpid($id);
        $this->sendSuccess(['id' => $id], 'Catatan tamu/PPID berhasil dihapus.');
    }

    public function humas_save_komite()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses komite & aspirasi ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in     = $this->getJsonInput();
        $agenda = trim((string)($in['nama_atau_agenda'] ?? ''));
        if (mb_strlen($agenda) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama pengurus / agenda / aspirasi minimal 2 karakter.', [
                'nama_atau_agenda' => ['Nama / agenda wajib diisi.'],
            ]);
        }

        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->findPeriodRecord('humas_komite', $id, (int)$p['id_tp'], 'Data komite');
        $savedId = $this->humas->saveKomite(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('humas_komite', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data komite / aspirasi berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function humas_delete_komite()
    {
        $this->requirePostPermission('humas', 'manage');
        $this->load->model('Humas_model', 'humas');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('humas_komite', $id, (int)$this->periode()['id_tp'], 'Data komite');
        $this->humas->deleteKomite($id);
        $this->sendSuccess(['id' => $id], 'Data komite berhasil dihapus.');
    }

    public function humas_save_proker()
    {
        $this->requirePostPermission('humas', 'manage');
        $this->load->model('Humas_model', 'humas');
        $in = $this->getJsonInput();
        $nama = trim((string)($in['nama_program'] ?? ''));
        if (mb_strlen($nama) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama program kerja minimal 3 karakter.', ['nama_program' => ['Nama program wajib diisi.']]);
        }
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->findPeriodRecord('humas_proker', $id, (int)$p['id_tp'], 'Program kerja humas');
        $savedId = $this->humas->saveProker(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $this->sendSuccess($this->db->get_where('humas_proker', ['id' => $savedId])->row(), 'Program kerja humas berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function humas_delete_proker()
    {
        $this->requirePostPermission('humas', 'manage');
        $this->load->model('Humas_model', 'humas');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('humas_proker', $id, (int)$this->periode()['id_tp'], 'Program kerja humas');
        $this->humas->deleteProker($id);
        $this->sendSuccess(['id' => $id], 'Program kerja humas berhasil dihapus.');
    }

    public function humas_save_publikasi()
    {
        $this->requirePostPermission('humas', 'manage');
        $this->load->model('Humas_model', 'humas');
        $in = $this->getJsonInput();
        $judul = trim((string)($in['judul_konten'] ?? ''));
        $tautan = trim((string)($in['tautan_url'] ?? ''));
        if (mb_strlen($judul) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Judul konten minimal 3 karakter.', ['judul_konten' => ['Judul konten wajib diisi.']]);
        }
        if ($tautan !== '' && (!filter_var($tautan, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $tautan))) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Tautan publikasi harus menggunakan URL http atau https.', ['tautan_url' => ['URL tidak valid.']]);
        }
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->findPeriodRecord('humas_publikasi', $id, (int)$p['id_tp'], 'Publikasi humas');
        $savedId = $this->humas->savePublikasi(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $this->sendSuccess($this->db->get_where('humas_publikasi', ['id' => $savedId])->row(), 'Publikasi humas berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function humas_delete_publikasi()
    {
        $this->requirePostPermission('humas', 'manage');
        $this->load->model('Humas_model', 'humas');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('humas_publikasi', $id, (int)$this->periode()['id_tp'], 'Publikasi humas');
        $this->humas->deletePublikasi($id);
        $this->sendSuccess(['id' => $id], 'Publikasi humas berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // WAVE 2D: KESISWAAN (/api/v1/kesiswaan/*) — WAKIL KEPALA KESISWAAN
    // ------------------------------------------------------------------
    protected function canManageKesiswaan(): bool
    {
        return $this->api_policy->can('kesiswaan', 'manage', $this->requireAuth());
    }

    public function kesiswaan_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireSarprasHumasAccess('kesiswaan', 'view');
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $p     = $this->periode();
        $idTp  = (int)$p['id_tp'];
        $idSmt = (int)$p['id_smt'];

        $osimPengurus = $this->kesiswaan->getOsimList($idTp, 'pengurus');
        $osimKegiatan = $this->kesiswaan->getOsimList($idTp, 'kegiatan');
        $siswaOptions = $this->db->select('id_siswa, nama, nis')->order_by('nama', 'ASC')->limit(200)->get('master_siswa')->result();
        $canViewSensitive = $this->api_policy->can('kesiswaan', 'view_sensitive', $this->requireAuth());

        $this->sendSuccess([
            'period'        => $p,
            'safety' => [
                'sos' => $this->db->where('status','active')->order_by('id','DESC')->limit(100)->get('safety_sos_events')->result(),
                'truancy' => $this->db->where('handling_status','open')->order_by('id','DESC')->limit(100)->get('safety_truancy_alerts')->result(),
                'hold_tickets' => $this->db->where(['ticket_type'=>'missing_home_hold','status'=>'open'])->order_by('id','DESC')->limit(100)->get('safety_support_tickets')->result(),
            ],
            'stats'         => $this->kesiswaan->getGlobalKesiswaanStats($idTp, $idSmt),
            'proker_stats'  => $this->kesiswaan->getProkerStats($idTp),
            'prestasi_list' => $this->kesiswaan->getPrestasiList($idTp),
            'osim_list'     => array_merge($osimPengurus, $osimKegiatan),
            'layanan_list'  => $this->kesiswaan->getLayananList($idTp),
            'proker_list'   => $this->kesiswaan->getProkerList($idTp),
            'matsama_list'  => $this->kesiswaan->getMatsamaList($idTp),
            'jurnal_list'   => $this->kesiswaan->getEkskulJurnalList($idTp),
            'tppk_list'     => $canViewSensitive ? $this->kesiswaan->getTppkList($idTp) : [],
            'ekstra_options' => $this->db->table_exists('master_ekstra')
                ? $this->db->select('id_ekstra, nama_ekstra, kode_ekstra')->order_by('nama_ekstra', 'ASC')->get('master_ekstra')->result()
                : [],
            'siswa_options' => $siswaOptions,
            'can_manage'    => $this->canManageKesiswaan(),
            'can_view_sensitive' => $canViewSensitive,
        ], 'Data Kesiswaan berhasil dimuat.');
    }

    public function kesiswaan_print_proker()
    {
        $this->requirePermission('kesiswaan', 'view');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $idTp = (int)$this->periode()['id_tp'];
        $this->sendSuccess([
            'items' => $this->kesiswaan->getProkerList($idTp),
            'stats' => $this->kesiswaan->getProkerStats($idTp),
        ], 'Data cetak program kerja kesiswaan berhasil dimuat.');
    }

    public function kesiswaan_print_osim()
    {
        $this->requirePermission('kesiswaan', 'view');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $idTp = (int)$this->periode()['id_tp'];
        $items = $this->kesiswaan->getOsimList($idTp, 'pengurus');
        $ekstra = $this->db->table_exists('master_ekstra')
            ? $this->db->select('id_ekstra, nama_ekstra, kode_ekstra')->order_by('nama_ekstra', 'ASC')->get('master_ekstra')->result()
            : [];
        $this->sendSuccess(['items' => $items, 'ekstra' => $ekstra], 'Data cetak SK OSIM berhasil dimuat.');
    }

    public function kesiswaan_print_mutasi()
    {
        $this->requirePermission('kesiswaan', 'view');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)$this->input->get('id');
        $row = $this->kesiswaan->getLayananById($id);
        if (!$row || (int)$row->id_tp !== (int)$this->periode()['id_tp'] || !in_array($row->jenis_layanan, ['mutasi_masuk', 'mutasi_keluar'], true)) {
            $this->sendError(404, 'NOT_FOUND', 'Data mutasi tidak ditemukan pada periode aktif.');
        }
        $this->sendSuccess(['item' => $row], 'Data cetak mutasi berhasil dimuat.');
    }

    public function kesiswaan_print_laporan()
    {
        $this->requirePermission('kesiswaan', 'view');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $p = $this->periode();
        $this->sendSuccess([
            'stats' => $this->kesiswaan->getGlobalKesiswaanStats((int)$p['id_tp'], (int)$p['id_smt']),
            'proker_stats' => $this->kesiswaan->getProkerStats((int)$p['id_tp']),
            'prestasi' => $this->kesiswaan->getPrestasiList((int)$p['id_tp']),
            'kegiatan_osim' => $this->kesiswaan->getOsimList((int)$p['id_tp'], 'kegiatan'),
        ], 'Data laporan kesiswaan berhasil dimuat.');
    }

    public function kesiswaan_save_prestasi()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola prestasi kesiswaan ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in        = $this->getJsonInput();
        $idSiswa   = (int)($in['id_siswa'] ?? 0);
        $namaLomba = trim((string)($in['nama_lomba'] ?? ''));

        $errors = [];
        if ($idSiswa <= 0 || $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $errors['id_siswa'] = ['Siswa peserta wajib dipilih.'];
        }
        if (mb_strlen($namaLomba) < 3) {
            $errors['nama_lomba'] = ['Nama lomba/kompetisi minimal 3 karakter.'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data prestasi tidak valid.', $errors);
        }

        $p       = $this->periode();
        $id      = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_prestasi', $id, (int)$p['id_tp'], 'Prestasi');
        }
        $savedId = $this->kesiswaan->savePrestasi(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('kesiswaan_prestasi', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data talenta & prestasi siswa berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function kesiswaan_delete_prestasi()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_prestasi', $id, (int)$this->periode()['id_tp'], 'Prestasi');
        $this->kesiswaan->deletePrestasi($id);
        $this->sendSuccess(['id' => $id], 'Data prestasi siswa berhasil dihapus.');
    }

    public function kesiswaan_delete_osim()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_osim', $id, (int)$this->periode()['id_tp'], 'Data OSIM');
        $this->kesiswaan->deleteOsim($id);
        $this->sendSuccess(['id' => $id], 'Data OSIM berhasil dihapus.');
    }

    public function kesiswaan_delete_layanan()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_layanan', $id, (int)$this->periode()['id_tp'], 'Layanan siswa');
        $this->kesiswaan->deleteLayanan($id);
        $this->sendSuccess(['id' => $id], 'Data layanan siswa berhasil dihapus.');
    }

    public function kesiswaan_delete_proker()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_proker', $id, (int)$this->periode()['id_tp'], 'Program kerja');
        $this->kesiswaan->deleteProker($id);
        $this->sendSuccess(['id' => $id], 'Program kerja kesiswaan berhasil dihapus.');
    }

    public function kesiswaan_save_matsama()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $in = $this->getJsonInput();
        $materi = trim((string)($in['materi'] ?? ''));
        if (mb_strlen($materi) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Materi MATSAMA minimal 3 karakter.', ['materi' => ['Materi wajib diisi.']]);
        }
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_matsama', $id, (int)$p['id_tp'], 'Agenda MATSAMA');
        }
        $savedId = $this->kesiswaan->saveMatsama(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $this->sendSuccess($this->db->get_where('kesiswaan_matsama', ['id' => $savedId])->row(), 'Agenda MATSAMA berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function kesiswaan_delete_matsama()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_matsama', $id, (int)$this->periode()['id_tp'], 'Agenda MATSAMA');
        $this->kesiswaan->deleteMatsama($id);
        $this->sendSuccess(['id' => $id], 'Agenda MATSAMA berhasil dihapus.');
    }

    public function kesiswaan_save_jurnal()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $in = $this->getJsonInput();
        $idEkstra = (int)($in['id_ekstra'] ?? 0);
        $materi = trim((string)($in['materi_latihan'] ?? ''));
        if ($idEkstra <= 0 || $this->db->where('id_ekstra', $idEkstra)->count_all_results('master_ekstra') === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Cabang ekstrakurikuler tidak valid.', ['id_ekstra' => ['Pilih ekstrakurikuler yang terdaftar.']]);
        }
        if (mb_strlen($materi) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Materi latihan minimal 3 karakter.', ['materi_latihan' => ['Materi wajib diisi.']]);
        }
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_ekskul_jurnal', $id, (int)$p['id_tp'], 'Jurnal ekskul');
        }
        $savedId = $this->kesiswaan->saveEkskulJurnal(array_merge($in, [
            'id_tp' => (int)$p['id_tp'],
            'id_smt' => (int)$p['id_smt'],
        ]));
        $this->sendSuccess($this->db->get_where('kesiswaan_ekskul_jurnal', ['id' => $savedId])->row(), 'Jurnal ekstrakurikuler berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function kesiswaan_delete_jurnal()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_ekskul_jurnal', $id, (int)$this->periode()['id_tp'], 'Jurnal ekskul');
        $this->kesiswaan->deleteEkskulJurnal($id);
        $this->sendSuccess(['id' => $id], 'Jurnal ekstrakurikuler berhasil dihapus.');
    }

    public function kesiswaan_save_tppk()
    {
        $this->requirePostPermission('kesiswaan', 'view_sensitive');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $in = $this->getJsonInput();
        $ringkasan = trim((string)($in['ringkasan_rahasia'] ?? ''));
        if (mb_strlen($ringkasan) < 5) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Ringkasan rahasia minimal 5 karakter.', ['ringkasan_rahasia' => ['Ringkasan wajib diisi.']]);
        }
        $idSiswa = (int)($in['id_siswa_terlapor'] ?? 0);
        if ($idSiswa > 0 && $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan pada tenant ini.');
        }
        $p = $this->periode();
        $id = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_tppk', $id, (int)$p['id_tp'], 'Kasus TPPK');
        }
        $savedId = $this->kesiswaan->saveTppk(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $this->sendSuccess($this->db->get_where('kesiswaan_tppk', ['id' => $savedId])->row(), 'Catatan kasus TPPK berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function kesiswaan_delete_tppk()
    {
        $this->requirePostPermission('kesiswaan', 'view_sensitive');
        $this->load->model('Kesiswaan_model', 'kesiswaan');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->findPeriodRecord('kesiswaan_tppk', $id, (int)$this->periode()['id_tp'], 'Kasus TPPK');
        $this->kesiswaan->deleteTppk($id);
        $this->sendSuccess(['id' => $id], 'Catatan kasus TPPK berhasil dihapus.');
    }

    public function kesiswaan_save_osim()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola OSIM ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in           = $this->getJsonInput();
        $namaKegiatan = trim((string)($in['nama_kegiatan'] ?? ''));
        $jabatan      = trim((string)($in['jabatan_sekbid'] ?? ''));
        if (mb_strlen($namaKegiatan) < 2 && mb_strlen($jabatan) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Jabatan atau nama kegiatan OSIM wajib diisi.', [
                'nama_kegiatan' => ['Isi jabatan sekbid atau nama kegiatan OSIM.'],
            ]);
        }

        $p       = $this->periode();
        $id      = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_osim', $id, (int)$p['id_tp'], 'Data OSIM');
        }
        if (!empty($in['id_siswa']) && $this->db->where('id_siswa', (int)$in['id_siswa'])->count_all_results('master_siswa') === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan pada tenant ini.');
        }
        $savedId = $this->kesiswaan->saveOsim(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('kesiswaan_osim', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data OSIM / kegiatan kesiswaan berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function kesiswaan_save_layanan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses layanan kesiswaan ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in      = $this->getJsonInput();
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $judul   = trim((string)($in['judul_keterangan'] ?? ''));
        if ($idSiswa <= 0 || $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan pada tenant ini.');
        }
        if (mb_strlen($judul) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa dan judul keterangan layanan wajib diisi.');
        }

        $p       = $this->periode();
        $id      = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_layanan', $id, (int)$p['id_tp'], 'Layanan siswa');
        }
        $savedId = $this->kesiswaan->saveLayanan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('kesiswaan_layanan', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data layanan kesiswaan (PIP/Beasiswa/UKS/Mutasi) berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function kesiswaan_save_proker()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola program kerja kesiswaan ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in          = $this->getJsonInput();
        $namaProgram = trim((string)($in['nama_program'] ?? ''));
        if (mb_strlen($namaProgram) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama program kerja minimal 3 karakter.');
        }

        $p       = $this->periode();
        $id      = (int)($in['id'] ?? 0);
        if ($id > 0) {
            $this->findPeriodRecord('kesiswaan_proker', $id, (int)$p['id_tp'], 'Program kerja');
        }
        $savedId = $this->kesiswaan->saveProker(array_merge($in, [
            'id_tp'  => (int)$p['id_tp'],
            'id_smt' => (int)$p['id_smt'],
        ]));
        $row = $this->db->get_where('kesiswaan_proker', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Program kerja kesiswaan berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }
}
