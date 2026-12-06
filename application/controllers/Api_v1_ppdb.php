<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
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
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Keuangan_model', 'keu');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Ppdb_authorization', null, 'ppdb_auth');
        $this->load->library('Ppdb_governance_service', null, 'ppdb_gov');
    }

    protected function periode(): array
    {
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        return [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'tahun' => $tp ? (string)$tp->tahun : date('Y'),
            'id_smt' => $smt ? (int)$smt->id_smt : 1,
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

        $this->sendSuccess([
            'items' => $items,
            'summary' => $this->ppdb_gov->stageSummary($gelombangId ?: null),
            'gelombang' => $this->ppdb->getAllGelombang(),
            'jalur' => $this->ppdb->getAllJalur(false),
            'classes' => $this->keu->getActiveClasses($p['id_tp'], $p['id_smt']),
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
}
