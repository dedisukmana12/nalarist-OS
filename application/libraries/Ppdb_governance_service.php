<?php
defined('BASEPATH') OR exit('No direct script access allowed');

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

        $nisnDigits = preg_replace('/\D/', '', (string)($peserta->nisn ?? ''));
        if ($nisnDigits !== '' && (int)$nisnDigits > 0) {
            $padded = str_pad($nisnDigits, 10, '0', STR_PAD_LEFT);
            $rows = $db->select('id_siswa, nis, nisn, nik, nama, tanggal_lahir')
                ->from('master_siswa')
                ->group_start()
                    ->where('nisn', $padded)
                    ->or_where('nisn', (int)$nisnDigits)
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

        // Verify target class exists
        $kelas = $db->get_where('master_kelas', ['id_kelas' => $idKelasAwal])->row();
        if (!$kelas) {
            return ['ok' => false, 'http' => 404, 'code' => 'CLASS_NOT_FOUND', 'message' => 'Rombel tujuan tidak ditemukan.'];
        }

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

            // Generate unique NIS, username, secure initial password, and valid numeric NISN
            $nisnDigits = preg_replace('/\D/', '', (string)($peserta->nisn ?? ''));
            $nisnVal = ($nisnDigits !== '' && (int)$nisnDigits > 0)
                ? str_pad(substr($nisnDigits, 0, 10), 10, '0', STR_PAD_LEFT)
                : str_pad((string)random_int(900000000, 999999999), 10, '0', STR_PAD_LEFT);
            $identityVerified = ($nisnDigits !== '' && strlen($nisnDigits) === 10 && !empty($peserta->nik)) ? 1 : 0;
            $identityNote = $identityVerified ? null : 'Dipromosikan dari PPDB; lengkapi verifikasi NISN/NIK di Master Siswa';

            $nis = $this->generateUniqueNis($db, $pesertaId);
            $username = $this->generateUniqueUsername($db, $nisnDigits !== '' ? $nisnDigits : $nis, $nis);
            $passRaw = bin2hex(random_bytes(8));
            $password = password_hash($passRaw, PASSWORD_BCRYPT);
            $uid = 'nos-ppdb-' . bin2hex(random_bytes(10));
            $tahunMasuk = trim((string)($options['tahun_masuk'] ?? date('Y')));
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

            // Place in kelas_siswa safely (id_kelas_siswa is NOT AUTO_INCREMENT)
            $idSmt = (int)($options['id_smt'] ?? 1);
            $maxKs = (int)$db->select('COALESCE(MAX(id_kelas_siswa), 0) AS max_id')->get('kelas_siswa')->row()->max_id;
            $db->insert('kelas_siswa', [
                'id_kelas_siswa' => $maxKs + 1,
                'id_tp' => $idTp,
                'id_smt' => $idSmt,
                'id_siswa' => $idSiswa,
                'id_kelas' => $idKelasAwal,
            ]);

            // Update ppdb_peserta link & promotion metadata
            $ppdbUpdate = [
                'id_siswa_migrasi' => $idSiswa,
                'id_kelas_diterima' => $idKelasAwal,
                'migrated_at' => $now,
            ];
            if ($db->field_exists('promoted_by', 'ppdb_peserta')) {
                $ppdbUpdate['promoted_by'] = $actorUserId;
                $ppdbUpdate['promoted_note'] = $note !== '' ? substr($note, 0, 255) : null;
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

        // Write audit trail after commit
        $this->ci->ppdb_auth->audit('ppdb_matriculation', 'ppdb_peserta', $pesertaId, [
            'id_tp' => $idTp,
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
            'nis' => $nis,
            'username' => $username,
            'stage' => 'siswa_resmi',
            'stage_label' => $this->stageLabel('siswa_resmi'),
            'message' => "Ananda {$peserta->nama_lengkap} resmi dipromosikan menjadi Peserta Didik (NIS: {$nis}).",
        ];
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
        $base = preg_replace('/[^a-zA-Z0-9._-]/', '', $preferred) ?: $fallback;
        $candidate = substr($base, 0, 45);
        $suffix = 1;
        while ($db->where('username', $candidate)->count_all_results('master_siswa') > 0) {
            $candidate = substr($base, 0, 40) . '_' . $suffix++;
        }
        return $candidate;
    }
}
