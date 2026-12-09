<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Identity_sync_service.php';

/**
 * PPDB Admission & Student Promotion Governance Service.
 *
 * Enforces strict separation between Applicant (`ppdb_peserta`) and Official Student (`master_siswa`):
 * - Registration NEVER creates a `master_siswa` record.
 * - Approval (`status_kelulusan = 'lulus'`) NEVER creates a `master_siswa` record.
 * - Promotion ONLY happens after Daftar Ulang (`status_daftar_ulang = 'selesai'`) is verified,
 *   duplicate identity checks pass, and an authorized officer gives explicit final confirmation.
 * - Transactional with `SELECT ... FOR UPDATE` row lock to eliminate race-condition duplicates.
 * - Preserves full traceability (`ppdb_peserta.id_siswa_migrasi`, `master_siswa_profil_standar.ppdb_peserta_id`,
 *   `ppdb_promotion_history`, and `audit_logs`) and transfers all verified fields without re-entry.
 */
class Ppdb_governance_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Ppdb_model', 'ppdb');
        $this->ci->load->library('Ppdb_authorization', null, 'ppdb_auth');
        $this->ci->load->library('Student_standards_service', null, 'student_standards');
    }

    /**
     * Derive canonical admission lifecycle stage for an applicant row.
     */
    public function computeStage($row): string
    {
        if (!empty($row->id_siswa_migrasi)) {
            return 'siswa_resmi';
        }
        $kelulusan = (string)($row->status_kelulusan ?? 'proses');
        if ($kelulusan === 'tidak_lulus') {
            return 'tidak_lulus';
        }
        if ($kelulusan === 'cadangan') {
            return 'cadangan';
        }
        if ($kelulusan === 'lulus') {
            $du = (string)($row->status_daftar_ulang ?? 'belum');
            $bayar = (string)($row->status_bayar ?? 'belum_bayar');
            if ($du === 'selesai' && in_array($bayar, ['lunas', 'gratis'], true)) {
                return 'siap_promosi';
            }
            return 'menunggu_daftar_ulang';
        }
        // status_kelulusan === 'proses'
        $bayar = (string)($row->status_bayar ?? 'belum_bayar');
        $berkas = (string)($row->status_berkas ?? 'belum_lengkap');
        if ($bayar !== 'belum_bayar' || $berkas !== 'belum_lengkap' || ($row->nilai_tes !== null && $row->nilai_tes !== '')) {
            return 'diproses';
        }
        return 'calon_pendaftar';
    }

    public function stageLabel(string $stage): string
    {
        $map = [
            'calon_pendaftar' => 'Calon Pendaftar',
            'diproses' => 'Sedang Diproses',
            'menunggu_daftar_ulang' => 'Diterima — Menunggu Daftar Ulang',
            'siap_promosi' => 'Siap Dikonversi Menjadi Siswa',
            'siswa_resmi' => 'Peserta Didik Resmi',
            'cadangan' => 'Cadangan',
            'tidak_lulus' => 'Tidak Lulus',
        ];
        return $map[$stage] ?? $stage;
    }

    /**
     * Stage summary counts for operator dashboard.
     */
    public function stageSummary(?int $gelombangId = null): array
    {
        $this->ci->db->select('id, status_bayar, status_berkas, nilai_tes, status_kelulusan, status_daftar_ulang, id_siswa_migrasi')
            ->from('ppdb_peserta');
        if ($gelombangId && $gelombangId > 0) {
            $this->ci->db->where('gelombang_id', $gelombangId);
        }
        $rows = $this->ci->db->get()->result();

        $counts = [
            'total' => count($rows),
            'calon_pendaftar' => 0,
            'diproses' => 0,
            'diterima' => 0,
            'menunggu_daftar_ulang' => 0,
            'siap_promosi' => 0,
            'siswa_resmi' => 0,
            'cadangan' => 0,
            'tidak_lulus' => 0,
        ];
        foreach ($rows as $r) {
            $stage = $this->computeStage($r);
            if (isset($counts[$stage])) {
                $counts[$stage]++;
            }
            if ((string)$r->status_kelulusan === 'lulus' && empty($r->id_siswa_migrasi)) {
                $counts['diterima']++;
            }
        }
        return $counts;
    }

    /**
     * Check potential or blocking duplicate students in `master_siswa` for an applicant.
     *
     * Blocking duplicates:
     * - Exact 10-digit NISN match
     * - Exact 16-digit (or non-empty) NIK match
     *
     * Advisory / potential matches (require operator review):
     * - Normalized full name + tanggal_lahir match
     */
    public function checkDuplicateCandidates($peserta): array
    {
        $db = $this->ci->db;
        $blocking = [];
        $potential = [];

        $rawNisn = trim((string)($peserta->nisn ?? ''));
        $isSyntheticNisn = ($rawNisn === '' || stripos($rawNisn, 'TMP') === 0 || preg_match('/^09\d{8}$/', $rawNisn));
        $nisnDigits = $isSyntheticNisn ? '' : (preg_replace('/\D/', '', $rawNisn) ?? '');
        if ($nisnDigits !== '' && ltrim($nisnDigits, '0') !== '') {
            $padded = str_pad(substr($nisnDigits, 0, 10), 10, '0', STR_PAD_LEFT);
            $trimmed = ltrim($nisnDigits, '0');
            $rows = $db->select('id_siswa, nis, nisn, nik, nama, tanggal_lahir')
                ->from('master_siswa')
                ->group_start()
                    ->where('nisn', $padded)
                    ->or_where('nisn', $trimmed)
                ->group_end()
                ->limit(5)->get()->result_array();
            foreach ($rows as $r) {
                $blocking[] = ['reason' => 'NISN sama persis di Master Siswa', 'field' => 'nisn', 'student' => $r];
            }
        }

        $nikDigits = preg_replace('/\D/', '', (string)($peserta->nik ?? ''));
        if ($nikDigits !== '' && strlen($nikDigits) >= 8) {
            $rows = $db->select('id_siswa, nis, nisn, nik, nama, tanggal_lahir')
                ->from('master_siswa')
                ->where('nik', $nikDigits)
                ->limit(5)->get()->result_array();
            foreach ($rows as $r) {
                if (!$this->containsStudentId($blocking, (int)$r['id_siswa'])) {
                    $blocking[] = ['reason' => 'NIK sama persis di Master Siswa', 'field' => 'nik', 'student' => $r];
                }
            }
        }

        $nama = trim((string)($peserta->nama_lengkap ?? ''));
        $tgl = trim((string)($peserta->tanggal_lahir ?? ''));
        if ($nama !== '' && $tgl !== '') {
            $rows = $db->select('id_siswa, nis, nisn, nik, nama, tanggal_lahir')
                ->from('master_siswa')
                ->where('LOWER(TRIM(nama))', strtolower($nama))
                ->where('tanggal_lahir', $tgl)
                ->limit(5)->get()->result_array();
            foreach ($rows as $r) {
                if (!$this->containsStudentId($blocking, (int)$r['id_siswa'])) {
                    $potential[] = ['reason' => 'Nama lengkap dan tanggal lahir sama', 'field' => 'nama_tanggal_lahir', 'student' => $r];
                }
            }
        }

        return [
            'has_blocking_duplicate' => !empty($blocking),
            'has_potential_duplicate' => !empty($potential),
            'blocking_matches' => $blocking,
            'potential_matches' => $potential,
        ];
    }

    protected function containsStudentId(array $matches, int $idSiswa): bool
    {
        foreach ($matches as $m) {
            if ((int)($m['student']['id_siswa'] ?? 0) === $idSiswa) return true;
        }
        return false;
    }

    /**
     * Pre-promotion eligibility & verification preview (no state mutation).
     */
    public function promotionPreview(int $pesertaId, int $actorUserId = 0): array
    {
        $peserta = $this->ci->ppdb->getPesertaById($pesertaId);
        if (!$peserta) {
            return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Data calon pendaftar tidak ditemukan.'];
        }

        $stage = $this->computeStage($peserta);
        $dup = $this->checkDuplicateCandidates($peserta);
        $berkas = $this->ci->ppdb->getBerkasPeserta($pesertaId);

        $checks = [
            'not_already_promoted' => [
                'passed' => empty($peserta->id_siswa_migrasi),
                'label' => 'Belum pernah dipromosikan ke Master Siswa',
            ],
            'selection_approved' => [
                'passed' => $peserta->status_kelulusan === 'lulus',
                'label' => 'Status seleksi Diterima (LULUS)',
            ],
            'payment_verified' => [
                'passed' => in_array($peserta->status_bayar, ['lunas', 'gratis'], true),
                'label' => 'Pembayaran pendaftaran Lunas / Gratis',
            ],
            'daftar_ulang_verified' => [
                'passed' => $peserta->status_daftar_ulang === 'selesai',
                'label' => 'Persyaratan Daftar Ulang telah diverifikasi & selesai',
            ],
            'no_blocking_duplicate' => [
                'passed' => !$dup['has_blocking_duplicate'],
                'label' => 'Tidak ada duplikasi NISN / NIK di Master Siswa',
            ],
        ];

        $needsDualApproval = false;
        $dualApprovalGranted = true;
        if ($this->ci->ppdb_auth->schemaReady() && $this->ci->ppdb_auth->matriculationNeedsApproval($pesertaId)) {
            $needsDualApproval = true;
            $dualApprovalGranted = $actorUserId > 0 && $this->ci->ppdb_auth->hasApprovedDualApproval($pesertaId, $actorUserId);
            $checks['dual_approval'] = [
                'passed' => $dualApprovalGranted,
                'label' => 'Persetujuan orang kedua (SoD: verifikator bayar & pengesah seleksi sama)',
            ];
        }

        $eligible = true;
        foreach ($checks as $c) {
            if (!$c['passed']) {
                $eligible = false;
                break;
            }
        }

        return [
            'ok' => true,
            'http' => 200,
            'peserta' => $peserta,
            'stage' => $stage,
            'stage_label' => $this->stageLabel($stage),
            'berkas_count' => count($berkas),
            'duplicate_check' => $dup,
            'checks' => $checks,
            'needs_dual_approval' => $needsDualApproval,
            'eligible' => $eligible,
        ];
    }

    /**
     * Verify applicant document (`ppdb_berkas`) and update aggregate `ppdb_peserta.status_berkas`.
     */
    public function verifyDocument(int $pesertaId, int $berkasId, string $statusVerifikasi, string $catatan, int $actorUserId): array
    {
        if (!in_array($statusVerifikasi, ['valid', 'tidak_valid', 'menunggu'], true)) {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Status verifikasi berkas tidak valid.'];
        }
        $peserta = $this->ci->ppdb->getPesertaById($pesertaId);
        if (!$peserta) {
            return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Calon pendaftar tidak ditemukan.'];
        }
        if (!empty($peserta->id_siswa_migrasi)) {
            return ['ok' => false, 'http' => 409, 'code' => 'ALREADY_PROMOTED', 'message' => 'Pendaftar sudah resmi menjadi peserta didik; berkas tidak dapat diubah.'];
        }
        if ($berkasId > 0) {
            $berkas = $this->ci->db->get_where('ppdb_berkas', ['id' => $berkasId, 'peserta_id' => $pesertaId])->row();
            if (!$berkas) {
                return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Berkas tidak ditemukan.'];
            }
            $this->ci->db->where('id', $berkasId)->update('ppdb_berkas', [
                'status_verifikasi' => $statusVerifikasi,
                'catatan' => $catatan !== '' ? substr($catatan, 0, 255) : null,
            ]);
        }

        // Recompute aggregate status_berkas
        $all = $this->ci->db->get_where('ppdb_berkas', ['peserta_id' => $pesertaId])->result();
        $agg = 'belum_lengkap';
        if ($all) {
            $hasInvalid = false;
            $hasPending = false;
            foreach ($all as $b) {
                if ($b->status_verifikasi === 'tidak_valid') $hasInvalid = true;
                elseif ($b->status_verifikasi === 'menunggu') $hasPending = true;
            }
            $agg = $hasInvalid ? 'perlu_revisi' : ($hasPending ? 'menunggu_verifikasi' : 'lengkap');
        } elseif ($statusVerifikasi === 'valid') {
            $agg = 'lengkap';
        } elseif ($statusVerifikasi === 'tidak_valid') {
            $agg = 'perlu_revisi';
        }

        $this->ci->db->where('id', $pesertaId)->update('ppdb_peserta', [
            'status_berkas' => $agg,
            'catatan_berkas' => $catatan !== '' ? $catatan : $peserta->catatan_berkas,
        ]);

        $this->ci->ppdb_auth->audit('ppdb_document_verify', 'ppdb_peserta', $pesertaId, [
            'berkas_id' => $berkasId, 'status_verifikasi' => $statusVerifikasi,
            'aggregate_status_berkas' => $agg, 'actor_user_id' => $actorUserId,
        ]);

        try {
            $this->ci->load->library('Parent_notification_service', null, 'parent_notif');
            $evtMap = [
                'lengkap' => 'doc_complete',
                'perlu_revisi' => 'doc_revision_needed',
                'menunggu_verifikasi' => 'doc_verifying',
                'belum_lengkap' => 'doc_incomplete',
            ];
            if (isset($evtMap[$agg])) {
                $this->ci->parent_notif->dispatchAdmissionEvent($evtMap[$agg], $pesertaId, $actorUserId, ['dedupe_key' => 'doc_' . $agg . '_' . date('YmdH')]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'PPDB multi-channel verifyDocument trigger failed: ' . $e->getMessage());
        }

        return ['ok' => true, 'http' => 200, 'status_berkas' => $agg, 'message' => 'Status berkas berhasil diperbarui.'];
    }

    /**
     * Record / verify Daftar Ulang (re-registration) BEFORE promotion is allowed.
     */
    public function verifyDaftarUlang(int $pesertaId, string $status, string $note, int $actorUserId): array
    {
        if (!in_array($status, ['belum', 'menunggu_verifikasi', 'selesai'], true)) {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Status daftar ulang harus belum, menunggu_verifikasi, atau selesai.'];
        }

        $peserta = $this->ci->ppdb->getPesertaById($pesertaId);
        if (!$peserta) {
            return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Data calon pendaftar tidak ditemukan.'];
        }
        if (!empty($peserta->id_siswa_migrasi)) {
            return ['ok' => false, 'http' => 409, 'code' => 'ALREADY_PROMOTED', 'message' => 'Pendaftar sudah menjadi peserta didik resmi.'];
        }
        if ($peserta->status_kelulusan !== 'lulus') {
            return ['ok' => false, 'http' => 409, 'code' => 'NOT_ACCEPTED', 'message' => 'Daftar ulang hanya dapat diverifikasi untuk pendaftar yang berstatus Diterima (LULUS).'];
        }
        if ($status === 'selesai' && !in_array($peserta->status_bayar, ['lunas', 'gratis'], true)) {
            return ['ok' => false, 'http' => 409, 'code' => 'PAYMENT_UNVERIFIED', 'message' => 'Pembayaran pendaftaran harus Lunas/Gratis sebelum daftar ulang diselesaikan.'];
        }

        $fromStage = $this->computeStage($peserta);
        $update = ['status_daftar_ulang' => $status];
        if ($this->ci->db->field_exists('daftar_ulang_verified_by', 'ppdb_peserta')) {
            $update['daftar_ulang_verified_by'] = $status === 'selesai' ? $actorUserId : null;
            $update['daftar_ulang_verified_at'] = $status === 'selesai' ? date('Y-m-d H:i:s') : null;
            $update['daftar_ulang_note'] = $note !== '' ? substr($note, 0, 255) : null;
        }
        $this->ci->db->where('id', $pesertaId)->update('ppdb_peserta', $update);

        $updated = $this->ci->ppdb->getPesertaById($pesertaId);
        $toStage = $this->computeStage($updated);

        $this->recordHistory($pesertaId, null, 'daftar_ulang_verify', $fromStage, $toStage, $actorUserId, null, $note !== '' ? $note : "Status daftar ulang diubah menjadi {$status}");
        $this->ci->ppdb_auth->audit('ppdb_daftar_ulang_verify', 'ppdb_peserta', $pesertaId, [
            'before' => $peserta->status_daftar_ulang,
            'after' => $status,
            'from_stage' => $fromStage,
            'to_stage' => $toStage,
            'note' => $note,
            'actor_user_id' => $actorUserId,
        ]);

        if ($status === 'selesai') {
            try {
                $this->ci->load->library('Parent_notification_service', null, 'parent_notif');
                $this->ci->parent_notif->dispatchAdmissionEvent('reregistration_completed', $pesertaId, $actorUserId, ['dedupe_key' => 'du_done']);
            } catch (\Throwable $e) {
                log_message('error', 'PPDB multi-channel reregistration_completed trigger failed: ' . $e->getMessage());
            }
        }

        return [
            'ok' => true,
            'http' => 200,
            'status_daftar_ulang' => $status,
            'stage' => $toStage,
            'stage_label' => $this->stageLabel($toStage),
            'message' => $status === 'selesai'
                ? 'Daftar ulang terverifikasi. Pendaftar kini siap dikonversi menjadi Peserta Didik Resmi.'
                : 'Status daftar ulang diperbarui.',
        ];
    }

    /**
     * Transactional, duplicate-safe, authorized promotion from Applicant (`ppdb_peserta`) to Master Student (`master_siswa`).
     *
     * @param int   $pesertaId
     * @param int   $idKelasAwal
     * @param int   $idTp
     * @param int   $actorUserId
     * @param array $options ['confirm_promotion' => bool, 'note' => string, 'id_smt' => int, 'tahun_masuk' => string]
     */
    public function promoteToMasterSiswa(int $pesertaId, int $idKelasAwal, int $idTp, int $actorUserId, array $options = []): array
    {
        if (empty($options['confirm_promotion'])) {
            return [
                'ok' => false, 'http' => 422, 'code' => 'CONFIRMATION_REQUIRED',
                'message' => 'Konfirmasi eksplisit petugas diperlukan sebelum mempromosikan calon pendaftar menjadi peserta didik resmi.',
            ];
        }
        if ($pesertaId <= 0 || $idKelasAwal <= 0) {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Peserta dan kelas tujuan wajib dipilih.'];
        }

        $db = $this->ci->db;
        $note = trim((string)($options['note'] ?? ''));

        // Verify target class exists & resolve its authoritative academic period (TP & Semester)
        $kelas = $db->get_where('master_kelas', ['id_kelas' => $idKelasAwal])->row();
        if (!$kelas) {
            return ['ok' => false, 'http' => 404, 'code' => 'CLASS_NOT_FOUND', 'message' => 'Rombel tujuan tidak ditemukan.'];
        }
        $targetTp = (int)($kelas->id_tp ?: $idTp);
        $targetSmt = (int)($kelas->id_smt ?: ($options['id_smt'] ?? 1));
        $tpRow = $targetTp > 0 ? $db->get_where('master_tp', ['id_tp' => $targetTp])->row() : null;
        $resolvedTahunMasuk = trim((string)($tpRow->tahun ?? ($options['tahun_masuk'] ?? date('Y'))));

        // Start explicit transaction with row-level lock to prevent double promotion
        $db->trans_begin();
        try {
            $peserta = $db->query('SELECT * FROM `ppdb_peserta` WHERE `id` = ? FOR UPDATE', [$pesertaId])->row();
            if (!$peserta) {
                $db->trans_rollback();
                return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Data calon pendaftar tidak ditemukan.'];
            }

            $fromStage = $this->computeStage($peserta);

            if (!empty($peserta->id_siswa_migrasi)) {
                $db->trans_rollback();
                $this->recordHistory($pesertaId, (int)$peserta->id_siswa_migrasi, 'promotion_blocked', $fromStage, $fromStage, $actorUserId, null, 'Sudah pernah dipromosikan sebelumnya');
                return ['ok' => false, 'http' => 409, 'code' => 'ALREADY_PROMOTED', 'message' => 'Pendaftar ini sudah pernah dipromosikan menjadi peserta didik resmi (ID Siswa: ' . $peserta->id_siswa_migrasi . ').'];
            }
            if ($peserta->status_kelulusan !== 'lulus') {
                $db->trans_rollback();
                return ['ok' => false, 'http' => 409, 'code' => 'NOT_ACCEPTED', 'message' => 'Hanya pendaftar dengan status Diterima (LULUS) yang dapat dipromosikan.'];
            }
            if (!in_array($peserta->status_bayar, ['lunas', 'gratis'], true)) {
                $db->trans_rollback();
                return ['ok' => false, 'http' => 409, 'code' => 'PAYMENT_UNVERIFIED', 'message' => 'Pembayaran pendaftaran belum diverifikasi (Lunas/Gratis).'];
            }
            if ($peserta->status_daftar_ulang !== 'selesai') {
                $db->trans_rollback();
                $this->recordHistory($pesertaId, null, 'promotion_blocked', $fromStage, $fromStage, $actorUserId, null, 'Daftar ulang belum selesai/terverifikasi');
                return [
                    'ok' => false, 'http' => 409, 'code' => 'DAFTAR_ULANG_REQUIRED',
                    'message' => 'Promosi ditolak: persyaratan Daftar Ulang belum dipenuhi dan diverifikasi oleh petugas.',
                ];
            }

            // Duplicate identity check inside transaction
            $dup = $this->checkDuplicateCandidates($peserta);
            if ($dup['has_blocking_duplicate']) {
                $db->trans_rollback();
                $this->recordHistory($pesertaId, null, 'promotion_blocked', $fromStage, $fromStage, $actorUserId, $dup, 'Terdeteksi duplikasi identitas di Master Siswa');
                $this->ci->ppdb_auth->audit('ppdb_promotion_blocked_duplicate', 'ppdb_peserta', $pesertaId, [
                    'actor_user_id' => $actorUserId, 'duplicate_check' => $dup,
                ]);
                return [
                    'ok' => false, 'http' => 409, 'code' => 'DUPLICATE_STUDENT',
                    'message' => 'Promosi dibatalkan: terdeteksi duplikasi NISN atau NIK di Master Siswa.',
                    'duplicate_check' => $dup,
                ];
            }

            // Enforce SaaS tenant student quota cap before creating master_siswa
            if (function_exists('saas_can_add_siswa')) {
                $quota = saas_can_add_siswa($this->activeStudentCount($db), 1);
                if (empty($quota['allowed'])) {
                    $db->trans_rollback();
                    return [
                        'ok' => false, 'http' => 403, 'code' => 'TENANT_QUOTA_EXCEEDED',
                        'message' => $quota['message'] ?? 'Kuota maksimal siswa paket sekolah telah tercapai.',
                    ];
                }
            }

            // Generate unique NIS, username, secure initial password; never emit synthetic 09xxxxxxxx/TMP NISNs
            $rawNisn = trim((string)($peserta->nisn ?? ''));
            $isSyntheticNisn = ($rawNisn === '' || stripos($rawNisn, 'TMP') === 0 || preg_match('/^09\d{8}$/', $rawNisn));
            $nisnDigits = $isSyntheticNisn ? '' : (preg_replace('/\D/', '', $rawNisn) ?? '');
            $hasValidNisn = ($nisnDigits !== '' && ltrim($nisnDigits, '0') !== '' && strlen($nisnDigits) <= 10);
            $nisnVal = $hasValidNisn ? str_pad($nisnDigits, 10, '0', STR_PAD_LEFT) : null;
            $identityVerified = ($nisnVal !== null && strlen($nisnVal) === 10 && !empty($peserta->nik)) ? 1 : 0;
            $identityNote = $identityVerified ? null : 'Dipromosikan dari PPDB; lengkapi verifikasi NISN/NIK di Master Siswa';

            $nis = $this->generateUniqueNis($db, $pesertaId);
            $username = $this->generateUniqueUsername($db, $nisnVal ?? $nis, $nis);
            $passRaw = bin2hex(random_bytes(8));
            $password = password_hash($passRaw, PASSWORD_BCRYPT);
            $uid = 'nos-ppdb-' . bin2hex(random_bytes(10));
            $tahunMasuk = $resolvedTahunMasuk !== '' ? $resolvedTahunMasuk : date('Y');
            $now = date('Y-m-d H:i:s');

            // Copy ALL verified applicant fields into master_siswa (zero re-entry)
            $siswaData = [
                'nisn' => $nisnVal,
                'nis' => $nis,
                'nama' => mb_substr((string)$peserta->nama_lengkap, 0, 150),
                'jenis_kelamin' => in_array($peserta->jenis_kelamin, ['L', 'P'], true) ? $peserta->jenis_kelamin : 'L',
                'username' => $username,
                'password' => $password,
                'kelas_awal' => (int)($kelas->level_id ?? $idKelasAwal),
                'tahun_masuk' => $tahunMasuk,
                'sekolah_asal' => $peserta->sekolah_asal,
                'tempat_lahir' => $peserta->tempat_lahir,
                'tanggal_lahir' => $peserta->tanggal_lahir,
                'agama' => $peserta->agama ?: 'Islam',
                'hp' => mb_substr((string)$peserta->no_hp, 0, 25),
                'email' => $peserta->email,
                'foto' => 'siswa.png',
                'alamat' => $peserta->alamat_lengkap,
                'rt' => $peserta->rt,
                'rw' => $peserta->rw,
                'kelurahan' => $peserta->kelurahan,
                'kecamatan' => $peserta->kecamatan,
                'kabupaten' => $peserta->kabupaten,
                'provinsi' => $peserta->provinsi,
                'kode_pos' => isset($peserta->kode_pos) && is_numeric($peserta->kode_pos) ? (int)$peserta->kode_pos : null,
                'nama_ayah' => $peserta->nama_ayah,
                'pekerjaan_ayah' => $peserta->pekerjaan_ayah,
                'nohp_ayah' => $peserta->nohp_ayah,
                'nama_ibu' => mb_substr((string)($peserta->nama_ibu ?? ''), 0, 150) ?: null,
                'pekerjaan_ibu' => $peserta->pekerjaan_ibu,
                'nohp_ibu' => $peserta->nohp_ibu,
                'nama_wali' => $peserta->nama_wali,
                'nohp_wali' => $peserta->nohp_wali,
                'nik' => (string)($peserta->nik ?? ''),
                'warga_negara' => 'Indonesia',
                'uid' => $uid,
            ];
            if ($db->field_exists('identity_verified', 'master_siswa')) {
                $siswaData['identity_verified'] = $identityVerified;
                $siswaData['identity_note'] = $identityNote;
            }
            $db->insert('master_siswa', $siswaData);
            $idSiswa = (int)$db->insert_id();
            if ($idSiswa <= 0) {
                throw new RuntimeException('Gagal membuat record master_siswa.');
            }

            // Create buku_induk archive record
            $db->insert('buku_induk', [
                'id_siswa' => $idSiswa,
                'uid' => $uid,
                'rombel_awal' => $kelas->nama_kelas ?? null,
                'status' => 1,
            ]);

            // Create master_siswa_profil_standar with PPDB traceability & standard fields
            if ($db->table_exists('master_siswa_profil_standar')) {
                $db->insert('master_siswa_profil_standar', [
                    'id_siswa' => $idSiswa,
                    'no_kk' => $peserta->no_kk ?? null,
                    'dusun' => $peserta->dusun ?? null,
                    'npsn_sekolah_asal' => $peserta->npsn_sekolah_asal ?? null,
                    'jenis_pendaftaran' => 'Siswa Baru',
                    'tanggal_masuk_sekolah' => date('Y-m-d'),
                    'ppdb_peserta_id' => $pesertaId,
                    'ppdb_no_peserta' => $peserta->no_peserta,
                    'promoted_at' => $now,
                    'promoted_by' => $actorUserId,
                    'standard_source' => 'ppdb',
                ]);
            }

            // Place in kelas_siswa safely using the target class's authoritative TP & Semester (id_kelas_siswa is NOT AUTO_INCREMENT)
            $maxKs = (int)$db->select('COALESCE(MAX(id_kelas_siswa), 0) AS max_id')->get('kelas_siswa')->row()->max_id;
            $db->insert('kelas_siswa', [
                'id_kelas_siswa' => $maxKs + 1,
                'id_tp' => $targetTp,
                'id_smt' => $targetSmt,
                'id_siswa' => $idSiswa,
                'id_kelas' => $idKelasAwal,
            ]);

            // Refresh master_kelas.jumlah_siswa counter for this class's period
            $classCount = (int)$db->where(['id_kelas' => $idKelasAwal, 'id_tp' => $targetTp, 'id_smt' => $targetSmt])->count_all_results('kelas_siswa');
            $db->where('id_kelas', $idKelasAwal)->update('master_kelas', ['jumlah_siswa' => (string)$classCount]);

            // Update ppdb_peserta link, promotion metadata, and referral commission eligibility
            $ppdbUpdate = [
                'id_siswa_migrasi' => $idSiswa,
                'id_kelas_diterima' => $idKelasAwal,
                'migrated_at' => $now,
            ];
            if ($db->field_exists('promoted_by', 'ppdb_peserta')) {
                $ppdbUpdate['promoted_by'] = $actorUserId;
                $ppdbUpdate['promoted_note'] = $note !== '' ? substr($note, 0, 255) : null;
            }
            if ($db->field_exists('komisi_status', 'ppdb_peserta') && !empty($peserta->referrer_id) && ($peserta->komisi_status ?? 'belum') === 'belum') {
                $ppdbUpdate['komisi_status'] = 'layak';
            }
            $db->where('id', $pesertaId)->update('ppdb_peserta', $ppdbUpdate);

            // Record immutable promotion history inside transaction
            $this->recordHistory($pesertaId, $idSiswa, 'promotion_executed', $fromStage, 'siswa_resmi', $actorUserId, $dup, $note !== '' ? $note : "Dipromosikan ke kelas {$kelas->nama_kelas} (NIS: {$nis})");

            if ($db->trans_status() === false) {
                throw new RuntimeException('Transaksi promosi database gagal.');
            }
            $db->trans_commit();
        } catch (\Throwable $e) {
            $db->trans_rollback();
            log_message('error', 'Ppdb_governance_service::promoteToMasterSiswa: ' . $e->getMessage());
            return ['ok' => false, 'http' => 500, 'code' => 'PROMOTION_FAILED', 'message' => 'Promosi gagal diproses secara transaksional.'];
        }

        // Auto-create Student & Parent Ion Auth accounts via unified Identity_sync_service
        $autoAccounts = !array_key_exists('auto_create_accounts', $options) || !empty($options['auto_create_accounts']);
        $accounts = ['student' => null, 'parents' => []];
        if ($autoAccounts) {
            try {
                if (!isset($this->ci->identity_sync)) {
                    $this->ci->load->library('Identity_sync_service', null, 'identity_sync');
                }
                $accounts['student'] = $this->ci->identity_sync->generateStudent($idSiswa);
                $accounts['parents'] = $this->ci->identity_sync->generateParents($idSiswa);
                if (!empty($accounts['student']['ok']) && !empty($accounts['student']['username'])) {
                    $username = (string)$accounts['student']['username'];
                }
            } catch (\Throwable $e) {
                log_message('error', 'Ppdb_governance_service auto-account warning: ' . $e->getMessage());
            }
        }

        // Write audit trail after commit
        $this->ci->ppdb_auth->audit('ppdb_matriculation', 'ppdb_peserta', $pesertaId, [
            'id_tp' => $targetTp,
            'id_smt' => $targetSmt,
            'id_kelas' => $idKelasAwal,
            'id_siswa' => $idSiswa,
            'nis' => $nis,
            'ppdb_no_peserta' => $peserta->no_peserta,
            'permission_key' => 'ppdb.matriculation.execute',
            'actor_user_id' => $actorUserId,
            'note' => $note,
        ]);

        return [
            'ok' => true,
            'http' => 201,
            'status' => true,
            'id_siswa' => $idSiswa,
            'id_kelas' => $idKelasAwal,
            'nama_kelas' => (string)($kelas->nama_kelas ?? ''),
            'id_tp' => $targetTp,
            'id_smt' => $targetSmt,
            'nis' => $nis,
            'username' => $username,
            'accounts' => $accounts,
            'stage' => 'siswa_resmi',
            'stage_label' => $this->stageLabel('siswa_resmi'),
            'message' => "Ananda {$peserta->nama_lengkap} resmi dipromosikan menjadi Peserta Didik (NIS: {$nis}, Kelas: {$kelas->nama_kelas}).",
        ];
    }

    /**
     * Ideal class capacity rule per Permendikdasmen No. 26/2025.
     */
    public function rombelCapacityRule(): array
    {
        $max = 36;
        $label = 'SMA/MA/SMK';
        $db = $this->ci->db;
        if ($db->table_exists('school_settings_meta')) {
            $meta = $db->order_by('id_setting')->limit(1)->get('school_settings_meta')->row();
            $code = strtolower(trim((string)($meta->jenjang_code ?? '')));
            if (in_array($code, ['paud', 'tk', 'ra'], true)) { $max = 15; $label = 'PAUD/TK/RA'; }
            elseif (in_array($code, ['sd', 'mi'], true)) { $max = 28; $label = 'SD/MI'; }
            elseif (in_array($code, ['smp', 'mts'], true)) { $max = 32; $label = 'SMP/MTs'; }
            elseif (in_array($code, ['sma', 'ma', 'smk', 'mak'], true)) { $max = 36; $label = 'SMA/MA/SMK'; }
        }
        return [
            'max_capacity' => $max,
            'jenjang_label' => $label,
            'regulasi' => 'Permendikdasmen No. 26/2025 (Batas Maksimal Rombel)',
        ];
    }

    /**
     * List classes for PPDB placement with live occupancy, remaining quota, and period metadata.
     */
    public function getPlacementClasses(?int $idTp = null, ?int $idSmt = null): array
    {
        $db = $this->ci->db;
        $cap = $this->rombelCapacityRule();
        $db->select('mk.id_kelas, mk.nama_kelas, mk.kode_kelas, mk.level_id, mk.jurusan_id, mk.id_tp, mk.id_smt, mt.tahun, ms.nama_smt, mj.nama_jurusan, (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.id_kelas = mk.id_kelas AND ks.id_tp = mk.id_tp AND ks.id_smt = mk.id_smt) AS total_siswa', false)
            ->from('master_kelas mk')
            ->join('master_tp mt', 'mt.id_tp = mk.id_tp', 'left')
            ->join('master_smt ms', 'ms.id_smt = mk.id_smt', 'left')
            ->join('master_jurusan mj', 'mj.id_jurusan = mk.jurusan_id', 'left');
        if ($idTp !== null && $idTp > 0) $db->where('mk.id_tp', $idTp);
        if ($idSmt !== null && $idSmt > 0) $db->where('mk.id_smt', $idSmt);
        $rows = $db->order_by('mk.level_id', 'ASC')->order_by('mk.nama_kelas', 'ASC')->get()->result();

        foreach ($rows as $r) {
            $r->id_kelas = (int)$r->id_kelas;
            $r->level_id = (int)$r->level_id;
            $r->jurusan_id = (int)$r->jurusan_id;
            $r->id_tp = (int)$r->id_tp;
            $r->id_smt = (int)$r->id_smt;
            $r->total_siswa = (int)$r->total_siswa;
            $r->max_capacity = $cap['max_capacity'];
            $r->remaining_capacity = max(0, $cap['max_capacity'] - $r->total_siswa);
            $r->over_capacity = $r->total_siswa > $cap['max_capacity'];
        }
        return $rows;
    }

    /**
     * Batch class placement & official promotion for multiple eligible PPDB applicants.
     * Supports 'single' (all into 1 class) and 'balanced' (gender-interleaved, fewest-students-first distribution).
     */
    public function batchPromote(array $pesertaIds, array $classIds, string $mode, int $actorUserId, array $options = []): array
    {
        if (empty($options['confirm_promotion'])) {
            return [
                'ok' => false, 'http' => 422, 'code' => 'CONFIRMATION_REQUIRED',
                'message' => 'Konfirmasi eksplisit petugas diperlukan sebelum mempromosikan calon pendaftar secara massal.',
            ];
        }
        $pesertaIds = array_values(array_unique(array_filter(array_map('intval', $pesertaIds), static function ($v) { return $v > 0; })));
        $classIds = array_values(array_unique(array_filter(array_map('intval', $classIds), static function ($v) { return $v > 0; })));
        if (!$pesertaIds) {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Pilih minimal satu pendaftar siap promosi.'];
        }
        if (!$classIds) {
            return ['ok' => false, 'http' => 422, 'code' => 'VALIDATION_ERROR', 'message' => 'Pilih minimal satu rombel/kelas tujuan.'];
        }
        $mode = in_array($mode, ['single', 'balanced'], true) ? $mode : 'single';
        if ($mode === 'single') {
            $classIds = [$classIds[0]];
        }

        $db = $this->ci->db;
        $classRows = $db->where_in('id_kelas', $classIds)->get('master_kelas')->result();
        $classState = [];
        foreach ($classRows as $c) {
            $cid = (int)$c->id_kelas;
            $cnt = (int)$db->where(['id_kelas' => $cid, 'id_tp' => (int)$c->id_tp, 'id_smt' => (int)$c->id_smt])->count_all_results('kelas_siswa');
            $classState[$cid] = [
                'id_kelas' => $cid,
                'nama_kelas' => (string)$c->nama_kelas,
                'id_tp' => (int)$c->id_tp,
                'id_smt' => (int)$c->id_smt,
                'count' => $cnt,
            ];
        }
        // Keep requested order of valid classes
        $orderedClassIds = array_values(array_filter($classIds, static function ($cid) use ($classState) { return isset($classState[$cid]); }));
        if (!$orderedClassIds) {
            return ['ok' => false, 'http' => 404, 'code' => 'CLASS_NOT_FOUND', 'message' => 'Rombel tujuan tidak ditemukan.'];
        }

        // Load applicants; for 'balanced' mode group L then P so fewest-total + fewest-gender distributes L & P evenly across any N classes
        $applicants = $db->where_in('id', $pesertaIds)->order_by('nama_lengkap', 'ASC')->get('ppdb_peserta')->result();
        $byId = [];
        $males = [];
        $females = [];
        foreach ($applicants as $a) {
            $byId[(int)$a->id] = $a;
            if (($a->jenis_kelamin ?? 'L') === 'P') $females[] = $a;
            else $males[] = $a;
        }
        $orderedApplicants = $mode === 'balanced' ? array_merge($males, $females) : $applicants;

        $promoted = [];
        $failed = [];
        foreach ($pesertaIds as $pid) {
            if (!isset($byId[$pid])) {
                $failed[] = ['peserta_id' => $pid, 'nama_lengkap' => '#' . $pid, 'code' => 'NOT_FOUND', 'message' => 'Data pendaftar tidak ditemukan.'];
            }
        }

        $actorUser = $options['actor_user'] ?? $db->get_where('users', ['id' => $actorUserId])->row();
        if (!$actorUser) {
            return [
                'ok' => false,
                'http' => 403,
                'code' => 'FORBIDDEN',
                'message' => 'Aktor tidak teridentifikasi untuk verifikasi izin promosi.',
            ];
        }
        $authTp = (int)($options['id_tp'] ?? $classState[$orderedClassIds[0]]['id_tp']);
        $capRule = $this->rombelCapacityRule();
        $maxCap = (int)$capRule['max_capacity'];
        $currentActiveStudents = function_exists('saas_can_add_siswa') ? $this->activeStudentCount($db) : 0;

        foreach ($orderedApplicants as $a) {
            $pid = (int)$a->id;

            // Per-wave RBAC verification for each applicant
            if (!$actorUser || !$this->ci->ppdb_auth->can($actorUser, 'ppdb.matriculation.execute', $authTp, (int)$a->gelombang_id)) {
                $failed[] = [
                    'peserta_id' => $pid,
                    'nama_lengkap' => (string)$a->nama_lengkap,
                    'code' => 'FORBIDDEN',
                    'message' => 'Anda tidak memiliki izin promosi untuk gelombang pendaftaran ini.',
                ];
                continue;
            }

            // Tenant student quota cap check
            if (function_exists('saas_can_add_siswa')) {
                $quota = saas_can_add_siswa($currentActiveStudents + count($promoted), 1);
                if (empty($quota['allowed'])) {
                    $failed[] = [
                        'peserta_id' => $pid,
                        'nama_lengkap' => (string)$a->nama_lengkap,
                        'code' => 'TENANT_QUOTA_EXCEEDED',
                        'message' => $quota['message'] ?? 'Kuota maksimal siswa paket sekolah telah tercapai.',
                    ];
                    continue;
                }
            }

            $needsApproval = false;
            if ($this->ci->ppdb_auth->schemaReady() && $this->ci->ppdb_auth->matriculationNeedsApproval($pid)) {
                if (!$this->ci->ppdb_auth->hasApprovedDualApproval($pid, $actorUserId)) {
                    $failed[] = [
                        'peserta_id' => $pid,
                        'nama_lengkap' => (string)$a->nama_lengkap,
                        'code' => 'DUAL_APPROVAL_REQUIRED',
                        'message' => 'Memerlukan persetujuan orang kedua (SoD: verifikator bayar & pengesah seleksi sama).',
                    ];
                    continue;
                }
                $needsApproval = true;
            }

            // Enforce rombel capacity rule before assigning to a target class
            $availableClassIds = array_values(array_filter($orderedClassIds, static function ($cid) use ($classState, $maxCap) {
                return $classState[$cid]['count'] < $maxCap;
            }));
            if (!$availableClassIds) {
                $failed[] = [
                    'peserta_id' => $pid,
                    'nama_lengkap' => (string)$a->nama_lengkap,
                    'code' => 'CLASS_CAPACITY_FULL',
                    'message' => "Seluruh rombel tujuan telah mencapai kapasitas maksimal ({$maxCap} siswa).",
                ];
                continue;
            }

            // Pick target class: single or fewest-students-first
            $chosenClassId = $availableClassIds[0];
            if ($mode === 'balanced' && count($availableClassIds) > 1) {
                $minCount = PHP_INT_MAX;
                foreach ($availableClassIds as $cid) {
                    if ($classState[$cid]['count'] < $minCount) {
                        $minCount = $classState[$cid]['count'];
                        $chosenClassId = $cid;
                    }
                }
            }

            $res = $this->promoteToMasterSiswa(
                $pid,
                $chosenClassId,
                $classState[$chosenClassId]['id_tp'],
                $actorUserId,
                [
                    'confirm_promotion' => true,
                    'note' => trim((string)($options['note'] ?? '')) ?: ($mode === 'balanced' ? 'Penempatan kelas & promosi massal (bagi rata)' : 'Penempatan kelas & promosi massal'),
                    'id_smt' => $classState[$chosenClassId]['id_smt'],
                ]
            );

            if (!empty($res['ok'])) {
                if ($needsApproval) {
                    $this->ci->ppdb_auth->consumeDualApproval($pid);
                }
                $classState[$chosenClassId]['count']++;
                $promoted[] = [
                    'peserta_id' => $pid,
                    'nama_lengkap' => (string)$a->nama_lengkap,
                    'jenis_kelamin' => (string)($a->jenis_kelamin ?? 'L'),
                    'id_siswa' => $res['id_siswa'],
                    'nis' => $res['nis'],
                    'id_kelas' => $chosenClassId,
                    'nama_kelas' => $classState[$chosenClassId]['nama_kelas'],
                    'username' => $res['username'],
                    'accounts' => $res['accounts'] ?? null,
                ];
            } else {
                $failed[] = [
                    'peserta_id' => $pid,
                    'nama_lengkap' => (string)$a->nama_lengkap,
                    'code' => $res['code'] ?? 'ERROR',
                    'message' => $res['message'] ?? 'Promosi gagal.',
                ];
            }
        }

        $pCount = count($promoted);
        $fCount = count($failed);
        $failHttp = 409;
        $failCode = 'BATCH_PROMOTION_FAILED';
        if ($pCount === 0 && $fCount > 0) {
            $codes = array_values(array_unique(array_column($failed, 'code')));
            if (count($codes) === 1 && in_array($codes[0], ['FORBIDDEN', 'TENANT_QUOTA_EXCEEDED'], true)) {
                $failHttp = 403;
                $failCode = $codes[0];
            }
        }
        $msg = $pCount > 0
            ? ($fCount > 0
                ? "{$pCount} pendaftar berhasil ditempatkan & dipromosikan, {$fCount} dilewati."
                : "{$pCount} pendaftar berhasil ditempatkan ke rombel & dipromosikan menjadi Peserta Didik Resmi.")
            : 'Tidak ada pendaftar yang berhasil dipromosikan.';

        return [
            'ok' => $pCount > 0,
            'http' => $pCount > 0 ? 201 : $failHttp,
            'code' => $pCount > 0 ? 'OK' : $failCode,
            'mode' => $mode,
            'promoted_count' => $pCount,
            'failed_count' => $fCount,
            'promoted' => $promoted,
            'failed' => $failed,
            'message' => $msg,
        ];
    }

    protected function activeStudentCount($db): int
    {
        $row = $db->query(
            'SELECT COUNT(*) AS cnt FROM `master_siswa` ms LEFT JOIN `buku_induk` bi ON bi.id_siswa = ms.id_siswa WHERE COALESCE(bi.status, 1) = 1'
        )->row();
        return $row ? (int)$row->cnt : 0;
    }

    public function historyForApplicant(int $pesertaId): array
    {
        if (!$this->ci->db->table_exists('ppdb_promotion_history')) {
            return [];
        }
        $rows = $this->ci->db->select('h.*, u.username AS actor_username, u.first_name AS actor_first_name, u.last_name AS actor_last_name')
            ->from('ppdb_promotion_history h')
            ->join('users u', 'u.id = h.actor_user_id', 'left')
            ->where('h.peserta_id', $pesertaId)
            ->order_by('h.id', 'DESC')
            ->limit(50)
            ->get()->result_array();
        foreach ($rows as &$r) {
            $r['duplicate_check'] = !empty($r['duplicate_check_json']) ? json_decode($r['duplicate_check_json'], true) : null;
            unset($r['duplicate_check_json']);
        }
        unset($r);
        return $rows;
    }

    protected function recordHistory(int $pesertaId, ?int $idSiswa, string $action, ?string $fromStage, ?string $toStage, int $actorUserId, ?array $dupCheck, ?string $note): void
    {
        if (!$this->ci->db->table_exists('ppdb_promotion_history')) {
            return;
        }
        $this->ci->db->insert('ppdb_promotion_history', [
            'peserta_id' => $pesertaId,
            'id_siswa' => $idSiswa,
            'action' => substr($action, 0, 50),
            'from_stage' => $fromStage,
            'to_stage' => $toStage,
            'actor_user_id' => $actorUserId,
            'duplicate_check_json' => $dupCheck ? json_encode($dupCheck, JSON_UNESCAPED_UNICODE) : null,
            'note' => $note ? substr($note, 0, 255) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function generateUniqueNis($db, int $pesertaId): string
    {
        $base = date('y') . str_pad((string)$pesertaId, 4, '0', STR_PAD_LEFT);
        $candidate = $base;
        $suffix = 1;
        while ($db->where('nis', $candidate)->count_all_results('master_siswa') > 0) {
            $candidate = $base . '-' . $suffix++;
        }
        return substr($candidate, 0, 20);
    }

    protected function generateUniqueUsername($db, string $preferred, string $fallback): string
    {
        if (!isset($this->ci->identity_sync)) {
            $this->ci->load->library('Identity_sync_service', null, 'identity_sync');
        }
        $base = preg_replace('/[^a-zA-Z0-9._-]/', '', $preferred) ?: $fallback;
        return $this->ci->identity_sync->uniqueUsername($base);
    }
}
