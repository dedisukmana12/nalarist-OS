<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Tenant_migration_runner.php';
require_once __DIR__ . '/../libraries/Ppdb_authorization.php';
require_once __DIR__ . '/../libraries/Ppdb_governance_service.php';

/**
 * Api_v1_ppdb — Modern REST API for PPDB/SPMB Admission Governance & Student Promotion.
 *
 * All endpoints enforce Ion Auth session + Ppdb_authorization dynamic committee RBAC
 * (falling back cleanly to legacy kesiswaan.manage before RBAC tables exist).
 */
class Api_v1_ppdb extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    private const ENTRY_PERMS = [
        'ppdb.applicant.view_summary',
        'ppdb.applicant.view_pii',
        'ppdb.payment.view',
        'ppdb.report.view',
        'ppdb.committee.manage',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Ppdb_model', 'ppdb');
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->model('Keuangan_model', 'keu');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Ppdb_authorization', null, 'ppdb_auth');
        $this->load->library('Ppdb_governance_service', null, 'ppdb_gov');
    }

    protected function periode(): array
    {
        $p = $this->periode_akademik->getPeriodeAktif();
        return [
            'id_tp' => $p['id_tp'],
            'tahun' => $p['tahun'] ?: date('Y'),
            'id_smt' => $p['id_smt'] ?: 1,
        ];
    }

    protected function requirePpdbPerm($permissions = null, int $pesertaId = 0)
    {
        $user = $this->requireAuth();
        $perms = $permissions === null ? self::ENTRY_PERMS : (array)$permissions;
        $p = $this->periode();
        $idTp = $p['id_tp'];
        $gelombangId = null;
        $allowed = false;

        if ($pesertaId > 0) {
            $row = $this->ppdb->getPesertaById($pesertaId);
            $gelombangId = $row ? (int)$row->gelombang_id : null;
            foreach ($perms as $perm) {
                if ($this->ppdb_auth->can($user, $perm, $idTp, $gelombangId)) {
                    $allowed = true;
                    break;
                }
            }
        } else {
            foreach ($perms as $perm) {
                if ($this->ppdb_auth->canAnyWave($user, $perm, $idTp)) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (!$allowed) {
            $this->ppdb_auth->audit('ppdb_access_denied', 'ppdb_peserta', $pesertaId, [
                'permission_key' => implode('|', $perms),
                'id_tp' => $idTp,
                'gelombang_id' => $gelombangId,
                'user_id' => (int)$user->id,
            ]);
            $this->sendError(403, 'FORBIDDEN', 'Akses ditolak: Anda tidak memiliki izin panitia PPDB untuk aksi ini.');
        }

        return $user;
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
    }

    /**
     * GET /api/v1/ppdb/applicants
     * Lists applicants with 6-stage lifecycle tags, summary counts, waves, paths, and target classes.
     */
    public function applicants()
    {
        $user = $this->requirePpdbPerm();
        $p = $this->periode();
        $gelombangId = (int)$this->input->get('gelombang_id');
        $stageFilter = trim((string)$this->input->get('stage', true));

        $filters = [
            'gelombang_id' => $gelombangId,
            'jalur_id' => (int)$this->input->get('jalur_id'),
            'status_bayar' => trim((string)$this->input->get('status_bayar', true)),
            'status_kelulusan' => trim((string)$this->input->get('status_kelulusan', true)),
            'q' => trim((string)$this->input->get('q', true)),
        ];

        $canViewPii = $this->ppdb_auth->canAnyWave($user, 'ppdb.applicant.view_pii', $p['id_tp']);
        $rows = $canViewPii ? $this->ppdb->getAdminPesertaList($filters, 500) : [];

        $items = [];
        foreach ($rows as $row) {
            $stage = $this->ppdb_gov->computeStage($row);
            if ($stageFilter !== '' && $stageFilter !== 'all') {
                if ($stageFilter === 'diterima') {
                    if ($row->status_kelulusan !== 'lulus' || !empty($row->id_siswa_migrasi)) continue;
                } elseif ($stage !== $stageFilter) {
                    continue;
                }
            }
            $row->id = (int)$row->id;
            $row->gelombang_id = (int)$row->gelombang_id;
            $row->jalur_id = (int)$row->jalur_id;
            $row->id_siswa_migrasi = $row->id_siswa_migrasi ? (int)$row->id_siswa_migrasi : null;
            $row->id_kelas_diterima = $row->id_kelas_diterima ? (int)$row->id_kelas_diterima : null;
            $row->stage = $stage;
            $row->stage_label = $this->ppdb_gov->stageLabel($stage);
            unset($row->auth_pin);
            $items[] = $row;
        }

        $targetTpId = (int)$this->input->get('target_tp_id');
        if ($targetTpId <= 0) $targetTpId = (int)$p['id_tp'];
        $targetSmtId = (int)$this->input->get('target_smt_id');
        if ($targetSmtId <= 0) $targetSmtId = (int)$p['id_smt'];

        $tpList = $this->db->select('id_tp, tahun, active')->order_by('id_tp', 'DESC')->get('master_tp')->result();
        foreach ($tpList as $tp) { $tp->id_tp = (int)$tp->id_tp; $tp->active = (int)$tp->active; }
        $smtList = $this->db->select('id_smt, smt, nama_smt, active')->order_by('id_smt', 'ASC')->get('master_smt')->result();
        foreach ($smtList as $sm) { $sm->id_smt = (int)$sm->id_smt; $sm->active = (int)$sm->active; }

        $this->sendSuccess([
            'items' => $items,
            'summary' => $this->ppdb_gov->stageSummary($gelombangId ?: null),
            'gelombang' => $this->ppdb->getAllGelombang(),
            'jalur' => $this->ppdb->getAllJalur(false),
            'classes' => $this->ppdb_gov->getPlacementClasses($targetTpId, $targetSmtId),
            'rombel_capacity' => $this->ppdb_gov->rombelCapacityRule(),
            'periods' => [
                'tp' => $tpList,
                'smt' => $smtList,
                'active_tp_id' => (int)$p['id_tp'],
                'active_smt_id' => (int)$p['id_smt'],
                'selected_tp_id' => $targetTpId,
                'selected_smt_id' => $targetSmtId,
            ],
            'permissions' => $this->ppdb_auth->allPermissionsFor($user, $p['id_tp']),
            'can_view_pii' => $canViewPii,
        ], 'Data penerimaan peserta didik berhasil dimuat.');
    }

    /**
     * GET /api/v1/ppdb/applicants/detail?id=<peserta_id>
     */
    public function applicantDetail()
    {
        $pesertaId = (int)$this->input->get('id');
        if ($pesertaId <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID pendaftar tidak valid.');
        }
        $user = $this->requirePpdbPerm('ppdb.applicant.view_pii', $pesertaId);
        $preview = $this->ppdb_gov->promotionPreview($pesertaId, (int)$user->id);
        if (!$preview['ok']) {
            $this->sendError($preview['http'], $preview['code'], $preview['message']);
        }
        unset($preview['peserta']->auth_pin);
        $this->sendSuccess([
            'peserta' => $preview['peserta'],
            'stage' => $preview['stage'],
            'stage_label' => $preview['stage_label'],
            'berkas' => $this->ppdb->getBerkasPeserta($pesertaId),
            'duplicate_check' => $preview['duplicate_check'],
            'promotion_checks' => $preview['checks'],
            'promotion_eligible' => $preview['eligible'],
            'needs_dual_approval' => $preview['needs_dual_approval'],
            'history' => $this->ppdb_gov->historyForApplicant($pesertaId),
        ], 'Detail calon pendaftar dimuat.');
    }

    /**
     * POST /api/v1/ppdb/payment/verify
     */
    public function verifyPayment()
    {
        $this->requirePost();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        $aksi = trim((string)($in['aksi'] ?? ''));
        $user = $this->requirePpdbPerm('ppdb.payment.verify', $pesertaId);

        if ($pesertaId <= 0 || !in_array($aksi, ['setuju', 'tolak'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Parameter verifikasi pembayaran tidak valid.');
        }
        $before = $this->ppdb->getPesertaById($pesertaId);
        if (!$before) {
            $this->sendError(404, 'NOT_FOUND', 'Calon pendaftar tidak ditemukan.');
        }
        if (!empty($before->id_siswa_migrasi)) {
            $this->sendError(409, 'ALREADY_PROMOTED', 'Pendaftar sudah resmi menjadi peserta didik; status pembayaran tidak dapat diubah.');
        }
        $approve = $aksi === 'setuju';
        $res = $this->ppdb->verifikasiBayarPeserta($pesertaId, $approve);
        $this->ppdb_auth->audit('ppdb_payment_verify', 'ppdb_peserta', $pesertaId, [
            'id_tp' => $this->periode()['id_tp'],
            'gelombang_id' => (int)$before->gelombang_id,
            'permission_key' => 'ppdb.payment.verify',
            'before' => $before->status_bayar,
            'after' => $approve ? 'lunas' : 'belum_bayar',
            'actor_user_id' => (int)$user->id,
        ]);
        $this->sendSuccess(['peserta_id' => $pesertaId, 'status_bayar' => $approve ? 'lunas' : 'belum_bayar'], $res['message']);
    }

    /**
     * POST /api/v1/ppdb/document/verify
     */
    public function verifyDocument()
    {
        $this->requirePost();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        $berkasId = (int)($in['berkas_id'] ?? 0);
        $status = trim((string)($in['status_verifikasi'] ?? ''));
        $catatan = trim((string)($in['catatan'] ?? ''));
        $user = $this->requirePpdbPerm('ppdb.document.verify', $pesertaId);

        $res = $this->ppdb_gov->verifyDocument($pesertaId, $berkasId, $status, $catatan, (int)$user->id);
        if (!$res['ok']) {
            $this->sendError($res['http'], $res['code'], $res['message']);
        }
        $this->sendSuccess(['peserta_id' => $pesertaId, 'status_berkas' => $res['status_berkas']], $res['message']);
    }

    /**
     * POST /api/v1/ppdb/selection/decide
     * Approving selection (`lulus`) NEVER creates a master_siswa record.
     */
    public function decideSelection()
    {
        $this->requirePost();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        $status = trim((string)($in['status_kelulusan'] ?? ''));
        $catatan = trim((string)($in['catatan_seleksi'] ?? ''));
        $user = $this->requirePpdbPerm('ppdb.selection.approve', $pesertaId);

        if ($pesertaId <= 0 || !in_array($status, ['proses', 'lulus', 'cadangan', 'tidak_lulus'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Status kelulusan tidak valid.');
        }
        $before = $this->ppdb->getPesertaById($pesertaId);
        if (!$before) {
            $this->sendError(404, 'NOT_FOUND', 'Calon pendaftar tidak ditemukan.');
        }
        if (!empty($before->id_siswa_migrasi)) {
            $this->sendError(409, 'ALREADY_PROMOTED', 'Pendaftar sudah resmi menjadi peserta didik; status seleksi tidak dapat diubah.');
        }

        $p = $this->periode();
        $nilaiTes = null;
        if (array_key_exists('nilai_tes', $in) && $in['nilai_tes'] !== '' && $in['nilai_tes'] !== null) {
            if ($this->ppdb_auth->can($user, 'ppdb.assessment.score', $p['id_tp'], (int)$before->gelombang_id)) {
                $nilaiTes = (float)$in['nilai_tes'];
            }
        }

        $res = $this->ppdb->updateKelulusan($pesertaId, $status, $nilaiTes, $catatan);
        $this->ppdb_auth->audit('ppdb_selection_approve', 'ppdb_peserta', $pesertaId, [
            'id_tp' => $p['id_tp'],
            'gelombang_id' => (int)$before->gelombang_id,
            'permission_key' => 'ppdb.selection.approve',
            'before' => $before->status_kelulusan,
            'after' => $status,
            'actor_user_id' => (int)$user->id,
        ]);
        try {
            $this->load->library('Parent_notification_service', null, 'parent_notif');
            if ($status === 'lulus') {
                $this->parent_notif->dispatchAdmissionEvent('accepted', $pesertaId, (int)$user->id, ['dedupe_key' => 'sel_lulus']);
                $this->parent_notif->dispatchAdmissionEvent('awaiting_reregistration', $pesertaId, (int)$user->id, ['dedupe_key' => 'await_du']);
            } elseif ($status === 'tidak_lulus') {
                $this->parent_notif->dispatchAdmissionEvent('rejected', $pesertaId, (int)$user->id, ['dedupe_key' => 'sel_tidak_lulus']);
            } elseif ($status === 'cadangan') {
                $this->parent_notif->dispatchAdmissionEvent('selection_result_announced', $pesertaId, (int)$user->id, ['dedupe_key' => 'sel_cadangan']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'PPDB multi-channel decideSelection trigger failed: ' . $e->getMessage());
        }
        $updated = $this->ppdb->getPesertaById($pesertaId);
        $stage = $this->ppdb_gov->computeStage($updated);
        $this->sendSuccess([
            'peserta_id' => $pesertaId,
            'status_kelulusan' => $status,
            'stage' => $stage,
            'stage_label' => $this->ppdb_gov->stageLabel($stage),
        ], $res['message']);
    }

    /**
     * POST /api/v1/ppdb/daftar-ulang/verify
     */
    public function verifyDaftarUlang()
    {
        $this->requirePost();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        $status = trim((string)($in['status_daftar_ulang'] ?? 'selesai'));
        $note = trim((string)($in['catatan'] ?? ''));
        $user = $this->requirePpdbPerm(['ppdb.document.verify', 'ppdb.matriculation.execute'], $pesertaId);

        $res = $this->ppdb_gov->verifyDaftarUlang($pesertaId, $status, $note, (int)$user->id);
        if (!$res['ok']) {
            $this->sendError($res['http'], $res['code'], $res['message']);
        }
        $this->sendSuccess($res, $res['message']);
    }

    /**
     * GET /api/v1/ppdb/promotion/preview?peserta_id=<id>
     */
    public function promotionPreview()
    {
        $pesertaId = (int)$this->input->get('peserta_id');
        if ($pesertaId <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID pendaftar wajib diisi.');
        }
        $user = $this->requirePpdbPerm('ppdb.matriculation.execute', $pesertaId);
        $preview = $this->ppdb_gov->promotionPreview($pesertaId, (int)$user->id);
        if (!$preview['ok']) {
            $this->sendError($preview['http'], $preview['code'], $preview['message']);
        }
        unset($preview['peserta']->auth_pin);
        $this->sendSuccess($preview, 'Pratinjau promosi peserta didik siap diperiksa.');
    }

    /**
     * POST /api/v1/ppdb/promotion/execute
     * Authorized, transactional, duplicate-safe promotion requiring explicit confirmation.
     */
    public function promotionExecute()
    {
        $this->requirePost();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        $idKelas = (int)($in['id_kelas'] ?? 0);
        $confirm = !empty($in['confirm_promotion']) && in_array(strtolower((string)$in['confirm_promotion']), ['1', 'true', 'yes'], true);
        $note = trim((string)($in['catatan'] ?? ''));

        $user = $this->requirePpdbPerm('ppdb.matriculation.execute', $pesertaId);
        $p = $this->periode();

        $needsApproval = false;
        if ($this->ppdb_auth->schemaReady() && $this->ppdb_auth->matriculationNeedsApproval($pesertaId)) {
            if (!$this->ppdb_auth->hasApprovedDualApproval($pesertaId, (int)$user->id)) {
                $this->sendError(409, 'DUAL_APPROVAL_REQUIRED', 'Verifikasi pembayaran dan pengesahan seleksi dilakukan orang yang sama. Ajukan persetujuan orang kedua terlebih dahulu.');
            }
            $needsApproval = true;
        }

        $res = $this->ppdb_gov->promoteToMasterSiswa($pesertaId, $idKelas, $p['id_tp'], (int)$user->id, [
            'confirm_promotion' => $confirm,
            'note' => $note,
            'id_smt' => $p['id_smt'],
            'tahun_masuk' => $p['tahun'],
        ]);

        if (!$res['ok']) {
            $this->sendError($res['http'], $res['code'], $res['message'], isset($res['duplicate_check']) ? ['duplicate_check' => $res['duplicate_check']] : []);
        }

        if ($needsApproval) {
            $this->ppdb_auth->consumeDualApproval($pesertaId);
        }

        $this->sendSuccess($res, $res['message'], [], 201);
    }

    /**
     * POST /api/v1/ppdb/promotion/batch
     * Batch class placement & official promotion (single target class or gender/quota-balanced across multiple classes).
     */
    public function promotionBatch()
    {
        $this->requirePost();
        $in = $this->getJsonInput();
        $pesertaIds = is_array($in['peserta_ids'] ?? null) ? $in['peserta_ids'] : [];
        $classIds = is_array($in['class_ids'] ?? null) ? $in['class_ids'] : [];
        $mode = trim((string)($in['mode'] ?? 'single'));
        $confirm = !empty($in['confirm_promotion']) && in_array(strtolower((string)$in['confirm_promotion']), ['1', 'true', 'yes'], true);
        $note = trim((string)($in['catatan'] ?? ''));

        $user = $this->requirePpdbPerm('ppdb.matriculation.execute');
        $p = $this->periode();
        $res = $this->ppdb_gov->batchPromote($pesertaIds, $classIds, $mode, (int)$user->id, [
            'confirm_promotion' => $confirm,
            'note' => $note,
            'id_tp' => $p['id_tp'],
            'actor_user' => $user,
        ]);

        if (empty($res['ok'])) {
            $this->sendError($res['http'] ?? 409, $res['code'] ?? 'BATCH_PROMOTION_FAILED', $res['message'] ?? 'Promosi massal gagal.', [
                'failed' => $res['failed'] ?? [],
            ]);
        }
        $this->sendSuccess($res, $res['message'], [], 201);
    }

    /* ==================== Konfigurasi PPDB (Gelombang & Jalur) ==================== */

    public function bootstrapSchema()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $runner = new Tenant_migration_runner();
        $res = $runner->migrateCurrentTenant();
        if (empty($res['ok'])) {
            $this->sendError(500, 'MIGRATION_FAILED', $res['error'] ?? 'Gagal mengaktifkan skema modul.');
        }
        $this->sendSuccess($res, 'Seluruh skema modul sekolah berhasil diaktifkan.');
    }

    public function config()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requirePermission('kesiswaan', 'manage');
        $waves = $this->db->select('g.*, (SELECT COUNT(*) FROM ppdb_peserta p WHERE p.gelombang_id = g.id) AS total_pendaftar', false)
            ->from('ppdb_gelombang g')->order_by('g.id', 'DESC')->get()->result();
        foreach ($waves as $w) {
            $w->id = (int)$w->id;
            $w->id_tp = (int)$w->id_tp;
            $w->kuota = (int)$w->kuota;
            $w->biaya_daftar = (float)$w->biaya_daftar;
            $w->aktif = (int)$w->aktif;
            $w->total_pendaftar = (int)$w->total_pendaftar;
        }
        $paths = $this->db->select('j.*, (SELECT COUNT(*) FROM ppdb_peserta p WHERE p.jalur_id = j.id) AS total_pendaftar', false)
            ->from('ppdb_jalur j')->order_by('j.id', 'ASC')->get()->result();
        foreach ($paths as $j) {
            $j->id = (int)$j->id;
            $j->aktif = (int)$j->aktif;
            $j->total_pendaftar = (int)$j->total_pendaftar;
        }
        $this->sendSuccess([
            'period' => $this->periode(),
            'gelombang' => $waves,
            'jalur' => $paths,
        ], 'Konfigurasi PPDB berhasil dimuat.');
    }

    public function gelombangSave()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $nama = trim((string)($in['nama'] ?? ''));
        $tglMulai = trim((string)($in['tgl_mulai'] ?? ''));
        $tglSelesai = trim((string)($in['tgl_selesai'] ?? ''));
        $tglPengumuman = trim((string)($in['tgl_pengumuman'] ?? ''));
        $kuota = max(1, (int)($in['kuota'] ?? 100));
        $biaya = max(0, (float)($in['biaya_daftar'] ?? 0));
        $keterangan = trim((string)($in['keterangan'] ?? ''));
        $aktif = isset($in['aktif']) ? (!empty($in['aktif']) ? 1 : 0) : 1;

        $errors = [];
        if (mb_strlen($nama) < 2) $errors['nama'] = ['Nama gelombang minimal 2 karakter.'];
        if (!DateTime::createFromFormat('Y-m-d', $tglMulai)) $errors['tgl_mulai'] = ['Tanggal mulai tidak valid (YYYY-MM-DD).'];
        if (!DateTime::createFromFormat('Y-m-d', $tglSelesai)) $errors['tgl_selesai'] = ['Tanggal selesai tidak valid (YYYY-MM-DD).'];
        if (!$errors && $tglSelesai < $tglMulai) $errors['tgl_selesai'] = ['Tanggal selesai harus setelah tanggal mulai.'];
        if ($tglPengumuman !== '' && !DateTime::createFromFormat('Y-m-d', $tglPengumuman)) $errors['tgl_pengumuman'] = ['Tanggal pengumuman tidak valid (YYYY-MM-DD).'];
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data gelombang PPDB tidak valid.', $errors);

        if ($id > 0 && !$this->db->where('id', $id)->count_all_results('ppdb_gelombang')) {
            $this->sendError(404, 'NOT_FOUND', 'Gelombang PPDB tidak ditemukan.');
        }

        $p = $this->periode();
        $data = [
            'nama' => mb_substr($nama, 0, 100),
            'id_tp' => (int)($in['id_tp'] ?? ($p['id_tp'] ?: 1)),
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'tgl_pengumuman' => $tglPengumuman !== '' ? $tglPengumuman : null,
            'kuota' => $kuota,
            'biaya_daftar' => $biaya,
            'keterangan' => $keterangan !== '' ? $keterangan : null,
            'aktif' => $aktif,
        ];

        $isUpdate = $id > 0;
        if ($isUpdate) $this->db->where('id', $id)->update('ppdb_gelombang', $data);
        else { $this->db->insert('ppdb_gelombang', $data); $id = (int)$this->db->insert_id(); }

        $this->sendSuccess(['id' => $id], $isUpdate ? 'Gelombang PPDB diperbarui.' : 'Gelombang PPDB berhasil ditambahkan.', [], $isUpdate ? 200 : 201);
    }

    public function gelombangToggle()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $row = $id > 0 ? $this->db->get_where('ppdb_gelombang', ['id' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Gelombang PPDB tidak ditemukan.');
        $aktif = array_key_exists('aktif', $in) ? (!empty($in['aktif']) ? 1 : 0) : ((int)$row->aktif === 1 ? 0 : 1);
        $this->db->where('id', $id)->update('ppdb_gelombang', ['aktif' => $aktif]);
        $this->sendSuccess(['id' => $id, 'aktif' => $aktif], $aktif ? 'Gelombang PPDB diaktifkan.' : 'Gelombang PPDB dinonaktifkan.');
    }

    public function gelombangDelete()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('ppdb_gelombang')) {
            $this->sendError(404, 'NOT_FOUND', 'Gelombang PPDB tidak ditemukan.');
        }
        if ($this->db->where('gelombang_id', $id)->count_all_results('ppdb_peserta') > 0) {
            $this->sendError(409, 'IN_USE', 'Gelombang sudah memiliki pendaftar. Nonaktifkan gelombang sebagai gantinya.');
        }
        $this->db->where('id', $id)->delete('ppdb_gelombang');
        $this->sendSuccess(['id' => $id], 'Gelombang PPDB berhasil dihapus.');
    }

    public function jalurSave()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($in['kode'] ?? ''))));
        $nama = trim((string)($in['nama'] ?? ''));
        $deskripsi = trim((string)($in['deskripsi'] ?? ''));
        $syarat = trim((string)($in['syarat_khusus'] ?? ''));
        $aktif = isset($in['aktif']) ? (!empty($in['aktif']) ? 1 : 0) : 1;

        $errors = [];
        if (strlen($kode) < 2) $errors['kode'] = ['Kode jalur minimal 2 karakter.'];
        if (mb_strlen($nama) < 2) $errors['nama'] = ['Nama jalur minimal 2 karakter.'];
        if (!$errors && $this->db->where('kode', $kode)->where($id > 0 ? 'id <>' : '1', $id > 0 ? $id : 1)->count_all_results('ppdb_jalur') > 0) {
            $errors['kode'] = ['Kode jalur sudah digunakan.'];
        }
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data jalur PPDB tidak valid.', $errors);
        if ($id > 0 && !$this->db->where('id', $id)->count_all_results('ppdb_jalur')) {
            $this->sendError(404, 'NOT_FOUND', 'Jalur PPDB tidak ditemukan.');
        }

        $data = [
            'kode' => mb_substr($kode, 0, 30),
            'nama' => mb_substr($nama, 0, 100),
            'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
            'syarat_khusus' => $syarat !== '' ? $syarat : null,
            'aktif' => $aktif,
        ];
        $isUpdate = $id > 0;
        if ($isUpdate) $this->db->where('id', $id)->update('ppdb_jalur', $data);
        else { $this->db->insert('ppdb_jalur', $data); $id = (int)$this->db->insert_id(); }

        $this->sendSuccess(['id' => $id], $isUpdate ? 'Jalur PPDB diperbarui.' : 'Jalur PPDB berhasil ditambahkan.', [], $isUpdate ? 200 : 201);
    }

    public function jalurToggle()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $row = $id > 0 ? $this->db->get_where('ppdb_jalur', ['id' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Jalur PPDB tidak ditemukan.');
        $aktif = array_key_exists('aktif', $in) ? (!empty($in['aktif']) ? 1 : 0) : ((int)$row->aktif === 1 ? 0 : 1);
        $this->db->where('id', $id)->update('ppdb_jalur', ['aktif' => $aktif]);
        $this->sendSuccess(['id' => $id, 'aktif' => $aktif], $aktif ? 'Jalur PPDB diaktifkan.' : 'Jalur PPDB dinonaktifkan.');
    }

    public function jalurDelete()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('ppdb_jalur')) {
            $this->sendError(404, 'NOT_FOUND', 'Jalur PPDB tidak ditemukan.');
        }
        if ($this->db->where('jalur_id', $id)->count_all_results('ppdb_peserta') > 0) {
            $this->sendError(409, 'IN_USE', 'Jalur sudah digunakan pendaftar. Nonaktifkan jalur sebagai gantinya.');
        }
        $this->db->where('id', $id)->delete('ppdb_jalur');
        $this->sendSuccess(['id' => $id], 'Jalur PPDB berhasil dihapus.');
    }

    /* ==================== Referral / Affiliate Marketing PPDB ==================== */

    protected function ensureReferralTable(): void
    {
        if (!$this->db->table_exists('ppdb_referrers') || !$this->db->field_exists('referrer_id', 'ppdb_peserta')) {
            $runner = new Tenant_migration_runner();
            $runner->migrateCurrentTenant();
        }
    }

    public function referrals()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requirePermission('kesiswaan', 'manage');
        $this->ensureReferralTable();

        $rows = $this->db->select(
            "r.*, u.username AS linked_username,
             (SELECT COUNT(*) FROM ppdb_peserta p WHERE p.referrer_id = r.id) AS total_daftar,
             (SELECT COUNT(*) FROM ppdb_peserta p WHERE p.referrer_id = r.id AND p.status_kelulusan = 'lulus') AS total_lulus,
             (SELECT COUNT(*) FROM ppdb_peserta p WHERE p.referrer_id = r.id AND p.id_siswa_migrasi IS NOT NULL) AS total_resmi,
             (SELECT COUNT(*) FROM ppdb_peserta p WHERE p.referrer_id = r.id AND p.id_siswa_migrasi IS NOT NULL AND p.komisi_status = 'dibayar') AS total_dibayar",
            false
        )->from('ppdb_referrers r')->join('users u', 'u.id = r.id_user', 'left')->order_by('r.id', 'DESC')->get()->result();

        $sumDaftar = 0;
        $sumResmi = 0;
        $sumKomisi = 0.0;
        $sumDibayar = 0.0;
        foreach ($rows as $row) {
            $row->id = (int)$row->id;
            $row->id_user = !empty($row->id_user) ? (int)$row->id_user : null;
            $row->aktif = (int)$row->aktif;
            $row->komisi_nominal = (float)$row->komisi_nominal;
            $row->total_daftar = (int)$row->total_daftar;
            $row->total_lulus = (int)$row->total_lulus;
            $row->total_resmi = (int)$row->total_resmi;
            $row->total_dibayar = (int)$row->total_dibayar;
            $row->estimasi_komisi = $row->total_resmi * $row->komisi_nominal;
            $row->komisi_dibayar = $row->total_dibayar * $row->komisi_nominal;
            $row->komisi_belum_dibayar = max(0, $row->estimasi_komisi - $row->komisi_dibayar);
            $sumDaftar += $row->total_daftar;
            $sumResmi += $row->total_resmi;
            $sumKomisi += $row->estimasi_komisi;
            $sumDibayar += $row->komisi_dibayar;
        }

        $staffUsers = $this->db->select('u.id, u.username, u.first_name, u.last_name, u.phone')
            ->from('users u')
            ->where('u.active', 1)
            ->where("EXISTS (SELECT 1 FROM users_groups ug JOIN groups g ON g.id = ug.group_id WHERE ug.user_id = u.id AND g.name IN ('admin','guru','kesiswaan','bk','bendahara'))", null, false)
            ->order_by('u.first_name', 'ASC')->limit(300)->get()->result();
        foreach ($staffUsers as $su) {
            $su->id = (int)$su->id;
            $su->nama = trim((string)($su->first_name ?? '') . ' ' . (string)($su->last_name ?? '')) ?: (string)$su->username;
        }

        $this->sendSuccess([
            'summary' => [
                'total_referrer' => count($rows),
                'total_daftar' => $sumDaftar,
                'total_resmi' => $sumResmi,
                'total_estimasi_komisi' => $sumKomisi,
                'total_komisi_dibayar' => $sumDibayar,
            ],
            'items' => $rows,
            'user_options' => $staffUsers,
        ], 'Data referral marketing PPDB berhasil dimuat.');
    }

    public function referralSave()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->ensureReferralTable();
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($in['kode'] ?? ''))) ?? '');
        $nama = trim((string)($in['nama'] ?? ''));
        $tipe = strtolower(trim((string)($in['tipe'] ?? 'marketing')));
        if (!in_array($tipe, ['marketing', 'guru', 'alumni', 'mitra', 'orangtua'], true)) $tipe = 'marketing';
        $noHp = trim((string)($in['no_hp'] ?? ''));
        $komisi = max(0, (float)($in['komisi_nominal'] ?? 0));
        $catatan = trim((string)($in['catatan'] ?? ''));
        $aktif = isset($in['aktif']) ? (!empty($in['aktif']) ? 1 : 0) : 1;

        $errors = [];
        if (strlen($kode) < 3) $errors['kode'] = ['Kode referral minimal 3 karakter (huruf/angka/-/_).'];
        if (mb_strlen($nama) < 2) $errors['nama'] = ['Nama referrer minimal 2 karakter.'];
        if (!$errors && $this->db->where('kode', $kode)->where($id > 0 ? 'id <>' : '1', $id > 0 ? $id : 1)->count_all_results('ppdb_referrers') > 0) {
            $errors['kode'] = ['Kode referral sudah digunakan.'];
        }
        $idUser = !empty($in['id_user']) ? (int)$in['id_user'] : null;
        if ($idUser !== null && !$this->db->where('id', $idUser)->count_all_results('users')) {
            $errors['id_user'] = ['Akun pengguna tidak ditemukan.'];
        }
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data referral tidak valid.', $errors);
        if ($id > 0 && !$this->db->where('id', $id)->count_all_results('ppdb_referrers')) {
            $this->sendError(404, 'NOT_FOUND', 'Data referral tidak ditemukan.');
        }

        $data = [
            'id_user' => $idUser,
            'kode' => mb_substr($kode, 0, 30),
            'nama' => mb_substr($nama, 0, 120),
            'tipe' => $tipe,
            'no_hp' => $noHp !== '' ? mb_substr($noHp, 0, 30) : null,
            'komisi_nominal' => $komisi,
            'catatan' => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
            'aktif' => $aktif,
        ];
        $isUpdate = $id > 0;
        if ($isUpdate) $this->db->where('id', $id)->update('ppdb_referrers', $data);
        else { $this->db->insert('ppdb_referrers', $data); $id = (int)$this->db->insert_id(); }

        $this->sendSuccess(['id' => $id, 'kode' => $data['kode']], $isUpdate ? 'Data referral diperbarui.' : 'Referrer marketing berhasil ditambahkan.', [], $isUpdate ? 200 : 201);
    }

    public function referralToggle()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->ensureReferralTable();
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $row = $id > 0 ? $this->db->get_where('ppdb_referrers', ['id' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Data referral tidak ditemukan.');
        $aktif = array_key_exists('aktif', $in) ? (!empty($in['aktif']) ? 1 : 0) : ((int)$row->aktif === 1 ? 0 : 1);
        $this->db->where('id', $id)->update('ppdb_referrers', ['aktif' => $aktif]);
        $this->sendSuccess(['id' => $id, 'aktif' => $aktif], $aktif ? 'Referral diaktifkan.' : 'Referral dinonaktifkan.');
    }

    public function referralDelete()
    {
        $this->requirePostPermission('kesiswaan', 'manage');
        $this->ensureReferralTable();
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->where('id', $id)->count_all_results('ppdb_referrers')) {
            $this->sendError(404, 'NOT_FOUND', 'Data referral tidak ditemukan.');
        }
        if ($this->db->where('referrer_id', $id)->count_all_results('ppdb_peserta') > 0) {
            $this->sendError(409, 'IN_USE', 'Referrer sudah memiliki pendaftar terkait. Nonaktifkan sebagai gantinya.');
        }
        $this->db->where('id', $id)->delete('ppdb_referrers');
        $this->sendSuccess(['id' => $id], 'Data referral berhasil dihapus.');
    }

    public function referralProspects()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requirePermission('kesiswaan', 'manage');
        $this->ensureReferralTable();
        $refId = (int)$this->input->get('referrer_id');
        if ($refId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID referrer wajib diisi.');
        $ref = $this->db->get_where('ppdb_referrers', ['id' => $refId])->row();
        if (!$ref) $this->sendError(404, 'NOT_FOUND', 'Referrer tidak ditemukan.');

        $rows = $this->db->select('p.id, p.no_peserta, p.nama_lengkap, p.sekolah_asal, p.created_at, p.status_bayar, p.status_kelulusan, p.id_siswa_migrasi, p.komisi_status')
            ->from('ppdb_peserta p')
            ->where('p.referrer_id', $refId)
            ->order_by('p.id', 'DESC')->limit(200)->get()->result();
        foreach ($rows as $r) {
            $r->id = (int)$r->id;
            $r->is_resmi = !empty($r->id_siswa_migrasi);
            $r->komisi_nominal = $r->is_resmi ? (float)$ref->komisi_nominal : 0.0;
        }
        $this->sendSuccess(['referrer' => $ref, 'items' => $rows], 'Daftar prospek referral dimuat.');
    }

    public function referralMarkPaid()
    {
        $this->requirePostPermission('keuangan', 'manage');
        $this->ensureReferralTable();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        $status = (string)($in['komisi_status'] ?? 'dibayar');
        if (!in_array($status, ['layak', 'dibayar'], true)) $status = 'dibayar';
        $row = $pesertaId > 0 ? $this->db->get_where('ppdb_peserta', ['id' => $pesertaId])->row() : null;
        if (!$row || empty($row->referrer_id)) $this->sendError(404, 'NOT_FOUND', 'Prospek referral tidak ditemukan.');
        if (empty($row->id_siswa_migrasi)) {
            $this->sendError(409, 'NOT_PROMOTED', 'Komisi hanya dapat dicairkan setelah calon siswa resmi dipromosikan menjadi siswa.');
        }

        // Freeze komisi_nominal_snapshot: gunakan snapshot yang sudah ada,
        // atau ambil dari ppdb_referrers dan bekukan sekarang.
        $snapshotNominal = null;
        $dbHasSnapshot = $this->db->field_exists('komisi_nominal_snapshot', 'ppdb_peserta');
        if ($dbHasSnapshot) {
            $snapshotNominal = isset($row->komisi_nominal_snapshot) && $row->komisi_nominal_snapshot !== null
                ? (float)$row->komisi_nominal_snapshot
                : null;
            if ($snapshotNominal === null) {
                // Freeze saat payout pertama
                $referrer = $this->db->get_where('ppdb_referrers', ['id' => (int)$row->referrer_id])->row();
                $snapshotNominal = $referrer ? (float)$referrer->komisi_nominal : 0.0;
            }
        }

        $updateData = ['komisi_status' => $status];
        if ($dbHasSnapshot && $snapshotNominal !== null) {
            $updateData['komisi_nominal_snapshot'] = $snapshotNominal;
        }
        $this->db->where('id', $pesertaId)->update('ppdb_peserta', $updateData);

        // Audit trail
        $user = isset($this->authUser) ? $this->authUser : $this->requireAuth();
        if (isset($this->ppdb_auth) && method_exists($this->ppdb_auth, 'audit')) {
            $this->ppdb_auth->audit('ppdb_referral_payout', 'ppdb_peserta', $pesertaId, [
                'komisi_status' => $status,
                'komisi_nominal_snapshot' => $snapshotNominal,
                'referrer_id' => (int)$row->referrer_id,
                'actor_user_id' => (int)$user->id,
                'permission_key' => 'keuangan.manage',
            ]);
        }

        $this->sendSuccess(
            ['peserta_id' => $pesertaId, 'komisi_status' => $status, 'komisi_nominal_snapshot' => $snapshotNominal],
            $status === 'dibayar' ? 'Komisi ditandai sudah dibayar.' : 'Status komisi dikembalikan ke layak cair.'
        );
    }

    /**
     * Self-service referral & commission dashboard for logged-in internal staff/teachers.
     */
    public function myReferral()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $user = $this->requireAuth();
        $this->ensureReferralTable();

        $uid = (int)$user->id;
        $phoneDigits = preg_replace('/[^0-9]/', '', (string)($user->phone ?? ''));
        $phoneNorm = strpos($phoneDigits, '62') === 0 ? '0' . substr($phoneDigits, 2) : $phoneDigits;
        $phoneVariants = strlen($phoneNorm) >= 9 ? array_values(array_unique([$phoneNorm, '62' . ltrim($phoneNorm, '0'), (string)$user->phone])) : [];

        $this->db->from('ppdb_referrers')->group_start()->where('id_user', $uid);
        if ($phoneVariants) $this->db->or_where_in('no_hp', $phoneVariants);
        $this->db->group_end();
        $referrers = $this->db->order_by('id', 'ASC')->get()->result();

        if (!$referrers) {
            $this->sendSuccess([
                'has_referral' => false,
                'referrers' => [],
                'summary' => ['total_daftar' => 0, 'total_lulus' => 0, 'total_resmi' => 0, 'estimasi_komisi' => 0],
                'prospects' => [],
            ], 'Akun Anda belum terhubung dengan kode referral marketing PPDB.');
            return;
        }

        $refIds = array_map(static function ($r) { return (int)$r->id; }, $referrers);
        $refMap = [];
        foreach ($referrers as $r) {
            $r->id = (int)$r->id;
            $r->aktif = (int)$r->aktif;
            $r->komisi_nominal = (float)$r->komisi_nominal;
            $refMap[$r->id] = $r;
        }

        $prospects = $this->db->select('p.id, p.no_peserta, p.nama_lengkap, p.sekolah_asal, p.created_at, p.status_bayar, p.status_kelulusan, p.status_daftar_ulang, p.id_siswa_migrasi, p.referrer_id, p.referral_code, p.komisi_status, g.nama AS nama_gelombang, j.nama AS nama_jalur')
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left')
            ->where_in('p.referrer_id', $refIds)
            ->order_by('p.id', 'DESC')
            ->limit(200)->get()->result();

        $totalDaftar = count($prospects);
        $totalLulus = 0;
        $totalResmi = 0;
        $estimasiKomisi = 0.0;
        foreach ($prospects as $p) {
            $p->id = (int)$p->id;
            $p->is_resmi = !empty($p->id_siswa_migrasi);
            if ($p->status_kelulusan === 'lulus') $totalLulus++;
            if ($p->is_resmi) {
                $totalResmi++;
                $refObj = $refMap[(int)$p->referrer_id] ?? null;
                if ($refObj) $estimasiKomisi += $refObj->komisi_nominal;
            }
            unset($p->id_siswa_migrasi);
        }

        $this->sendSuccess([
            'has_referral' => true,
            'referrers' => $referrers,
            'summary' => [
                'total_daftar' => $totalDaftar,
                'total_lulus' => $totalLulus,
                'total_resmi' => $totalResmi,
                'estimasi_komisi' => $estimasiKomisi,
            ],
            'prospects' => $prospects,
        ], 'Dashboard referral marketing Anda berhasil dimuat.');
    }
}
