<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Rapor_exception.php';
require_once __DIR__ . '/Rapor_authorization.php';

/** Rapor Kurikulum Merdeka, P5/8DPL, settings and transactional score input. */
class Rapor_service
{
    protected $ci;
    protected $auth;
    protected $sanitizer;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->rapor_auth;
        $this->ci->load->model('Rapormerdeka_model', 'rm_model');
        $this->ci->load->library('Elearning_html_sanitizer', null, 'html_sanitizer');
        $this->ci->load->library('Audit_logger', null, 'audit_logger');
        $this->sanitizer = $this->ci->html_sanitizer;
        $this->ensureSchema();
    }

    protected function ensureColumn(string $table, string $column, string $definition): void
    {
        if (!$this->ci->db->query("SHOW COLUMNS FROM `{$table}` LIKE ?", [$column])->row()) {
            $this->ci->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    protected function ensureIndex(string $table, string $name, string $columns): void
    {
        $exists = $this->ci->db->query("SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=? LIMIT 1", [$table, $name])->row();
        if (!$exists) $this->ci->db->query("ALTER TABLE `{$table}` ADD KEY `{$name}` ({$columns})");
    }

    protected function ensureUniqueIndex(string $table, string $name, string $columns): void
    {
        $exists = $this->ci->db->query("SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=? LIMIT 1", [$table, $name])->row();
        if ($exists) return;
        $duplicate = $this->ci->db->query("SELECT COUNT(*) AS cnt FROM (SELECT {$columns} FROM `{$table}` GROUP BY {$columns} HAVING COUNT(*) > 1) AS duplicates")->row();
        if ((int)($duplicate->cnt ?? 0) > 0) return;
        $this->ci->db->query("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$name}` ({$columns})");
    }

    protected function ensureAutoIncrement(string $table, string $column): void
    {
        $row = $this->ci->db->query("SHOW COLUMNS FROM `{$table}` LIKE ?", [$column])->row();
        if ($row && stripos((string)$row->Extra, 'auto_increment') === false) $this->ci->db->query("ALTER TABLE `{$table}` MODIFY `{$column}` INT(11) NOT NULL AUTO_INCREMENT");
    }

    protected function ensureSchema(): void
    {
        $this->ensureColumn('rapor_admin_setting', 'bobot_km_sumatif', 'INT NOT NULL DEFAULT 60');
        $this->ensureColumn('rapor_admin_setting', 'bobot_km_sas', 'INT NOT NULL DEFAULT 40');
        $this->ensureColumn('rapor_admin_setting', 'nilai_dikunci', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('rapor_admin_setting', 'institution_track', "VARCHAR(30) NOT NULL DEFAULT 'auto'");
        $this->ensureColumn('rapor_admin_setting', 'fase_a_narrative_only', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('rapor_admin_setting', 'is_vocational', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('rapor_admin_setting', 'is_boarding', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('rapor_admin_setting', 'kktp_mode', "VARCHAR(30) NOT NULL DEFAULT 'deskripsi_kriteria'");
        $this->ensureColumn('rapor_admin_setting', 'unlock_expires_at', 'DATETIME NULL');
        $this->ensureColumn('rapor_unlock_requests', 'unlock_expires_at', 'DATETIME NULL');
        $this->ensureColumn('rapor_unlock_requests', 'waka_reviewed_by', 'INT NULL');
        $this->ensureColumn('rapor_unlock_requests', 'waka_reviewed_at', 'DATETIME NULL');
        $this->ensureColumn('rapor_kikd', 'id_mapel', 'INT NULL');
        $this->ensureColumn('rapor_kikd', 'id_kelas', 'INT NULL');
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `rapor_unlock_requests` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `id_tp` INT NOT NULL, `id_smt` INT NOT NULL,
            `id_kelas` INT NULL, `id_mapel` INT NULL, `requested_by` INT NOT NULL,
            `requester_name` VARCHAR(120) NULL, `reason` TEXT NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'pending', `reviewed_by` INT NULL,
            `review_note` VARCHAR(255) NULL, `reviewed_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_rapor_unlock_ctx` (`id_tp`,`id_smt`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `rapor_kehadiran` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `id_tp` INT NOT NULL, `id_smt` INT NOT NULL,
            `id_kelas` INT NOT NULL, `id_siswa` INT NOT NULL, `sakit` INT NOT NULL DEFAULT 0,
            `izin` INT NOT NULL DEFAULT 0, `alpa` INT NOT NULL DEFAULT 0, `catatan` TEXT NULL,
            `sumber` VARCHAR(20) NOT NULL DEFAULT 'manual', `updated_by` INT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_rapor_kehadiran` (`id_tp`,`id_smt`,`id_siswa`),
            KEY `idx_rapor_kehadiran_kelas` (`id_tp`,`id_smt`,`id_kelas`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `rapor_input_audit` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `id_tp` INT NOT NULL, `id_smt` INT NOT NULL,
            `entity` VARCHAR(40) NOT NULL, `entity_id` VARCHAR(50) NULL, `id_kelas` INT NULL,
            `aksi` VARCHAR(20) NOT NULL, `detail_json` TEXT NULL, `created_by` INT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_rapor_audit_ctx` (`id_tp`,`id_smt`,`entity`,`id_kelas`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        foreach ([
            ['rm_nilai_tp', 'idx_rm_nilai_tp_mapel', '`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`'],
            ['rm_nilai_akhir', 'idx_rm_nilai_akhir_mapel', '`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`'],
            ['rm_p5_nilai', 'idx_rm_p5_nilai_siswa', '`id_projek`,`id_kelas`,`id_siswa`'],
            ['rapor_nilai_harian', 'idx_rnh_ctx', '`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`'],
            ['rapor_nilai_pts', 'idx_rnp_ctx', '`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`'],
            ['rapor_nilai_akhir', 'idx_rna_ctx', '`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`'],
            ['rapor_catatan_wali', 'idx_rcw_ctx', '`id_tp`,`id_smt`,`id_kelas`,`id_siswa`'],
            ['rapor_prestasi', 'idx_rp_ctx', '`id_tp`,`id_smt`,`id_kelas`,`id_siswa`'],
            ['rapor_nilai_sikap', 'idx_rns_ctx', '`id_tp`,`id_smt`,`id_kelas`,`id_siswa`,`jenis`'],
        ] as [$table, $name, $columns]) $this->ensureIndex($table, $name, $columns);
        $this->ensureAutoIncrement('rapor_naik', 'id_naik');
        foreach ([
            ['rapor_admin_setting', 'uniq_rapor_setting_periode', '`id_tp`,`id_smt`'],
            ['rm_tp', 'uniq_rm_tp_kode', '`id_tp`,`id_smt`,`id_mapel`,`tingkat`,`kode_tp`'],
            ['rapor_nilai_harian', 'uniq_rnh_siswa_mapel', '`id_tp`,`id_smt`,`id_mapel`,`id_siswa`'],
            ['rapor_nilai_pts', 'uniq_rnp_siswa_mapel', '`id_tp`,`id_smt`,`id_mapel`,`id_siswa`'],
            ['rapor_nilai_akhir', 'uniq_rna_siswa_mapel', '`id_tp`,`id_smt`,`id_mapel`,`id_siswa`'],
            ['rapor_catatan_wali', 'uniq_rcw_siswa', '`id_tp`,`id_smt`,`id_siswa`'],
            ['rapor_prestasi', 'uniq_rp_siswa', '`id_tp`,`id_smt`,`id_siswa`'],
            ['rapor_nilai_sikap', 'uniq_rns_siswa_jenis', '`id_tp`,`id_smt`,`id_siswa`,`jenis`'],
            ['rapor_nilai_ekstra', 'uniq_rne_siswa_ekstra', '`id_tp`,`id_smt`,`id_siswa`,`id_ekstra`'],
            ['rapor_naik', 'uniq_naik_siswa', '`id_tp`,`id_smt`,`id_siswa`'],
        ] as [$table, $name, $columns]) $this->ensureUniqueIndex($table, $name, $columns);
    }

    public function upsert(string $table, array $where, array $payload): bool
    {
        $data = array_merge($where, $payload);
        $columns = array_keys($data);
        $quotedColumns = implode(',', array_map(static function ($column) { return '`' . $column . '`'; }, $columns));
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $updates = [];
        foreach (array_keys($payload) as $column) $updates[] = '`' . $column . '`=VALUES(`' . $column . '`)';
        if (!$updates) $updates[] = '`' . $columns[0] . '`=`' . $columns[0] . '`';
        return (bool)$this->ci->db->query("INSERT INTO `{$table}` ({$quotedColumns}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE " . implode(',', $updates), array_values($data));
    }

    protected function settingsLocked(): array
    {
        $period = $this->auth->period();
        $row = $this->ci->db->query('SELECT * FROM rapor_admin_setting WHERE id_tp=? AND id_smt=? LIMIT 1 FOR UPDATE', [$period['id_tp'], $period['id_smt']])->row();
        if (!$row) {
            $this->ci->db->insert('rapor_admin_setting', [
                'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'kkm_tunggal' => 0, 'kkm' => 0,
                'bobot_ph' => 40, 'bobot_pts' => 20, 'bobot_pas' => 40, 'bobot_absen' => 0,
                'bobot_km_sumatif' => 60, 'bobot_km_sas' => 40, 'nilai_dikunci' => 0,
            ]);
            $row = $this->ci->db->query('SELECT * FROM rapor_admin_setting WHERE id_tp=? AND id_smt=? LIMIT 1 FOR UPDATE', [$period['id_tp'], $period['id_smt']])->row();
        }
        return (array)$row;
    }

    public function assertUnlockedLocked(): void
    {
        $settings = $this->settingsLocked();
        if ((int)($settings['nilai_dikunci'] ?? 0) === 1) throw new Rapor_exception('Input nilai sedang dikunci oleh Admin/Kepala/Wakil.', 409, 'LOCKED');
    }

    protected function assertDb(bool $ok, string $message): void
    {
        if (!$ok) throw new Rapor_exception($message, 500, 'TRANSACTION_FAILED');
    }

    protected function transactional(callable $callback)
    {
        $this->ci->db->trans_begin();
        try {
            $result = $callback();
            if (!$this->ci->db->trans_status()) throw new Rapor_exception('Transaksi rapor gagal dibukukan.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Rapor_exception) throw $e;
            log_message('error', 'Rapor transaction: ' . $e->getMessage());
            throw new Rapor_exception('Transaksi rapor gagal dibukukan.', 500, 'TRANSACTION_FAILED');
        }
    }

    protected function positiveInt($value, string $label): int
    {
        $id = (int)$value;
        if ($id <= 0) throw new Rapor_exception($label . ' tidak valid.');
        return $id;
    }

    protected function cleanText($value): string
    {
        return trim(strip_tags((string)$value));
    }

    public function score($value, string $label): ?float
    {
        if ($value === '' || $value === null) return null;
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 100) {
            throw new Rapor_exception($label . ' harus berupa angka 0-100.');
        }
        return round((float)$value, 2);
    }

    protected function audit($user, string $entity, $entityId, int $classId, string $action, array $detail = []): void
    {
        $period = $this->auth->period();
        $this->assertDb((bool)$this->ci->db->insert('rapor_input_audit', [
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'entity' => $entity,
            'entity_id' => $entityId !== null ? (string)$entityId : null, 'id_kelas' => $classId ?: null,
            'aksi' => $action, 'detail_json' => json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_by' => (int)$user->id,
        ]), 'Audit rapor gagal disimpan.');
    }

    public function resolveTrackInfo(string $configured = 'auto'): array
    {
        $track = in_array($configured, ['sekolah_dinas', 'madrasah_kemenag'], true) ? $configured : 'sekolah_dinas';
        if ($configured === 'auto' || $configured === '') {
            $meta = $this->ci->db->table_exists('school_settings_meta')
                ? $this->ci->db->order_by('id_setting')->limit(1)->get('school_settings_meta')->row()
                : null;
            $naungan = strtolower(trim((string)($meta->naungan ?? '')));
            $jenjangCode = strtolower(trim((string)($meta->jenjang_code ?? '')));
            if (strpos($naungan, 'kemenag') !== false || in_array($jenjangCode, ['ra', 'mi', 'mts', 'ma', 'mak'], true)) {
                $track = 'madrasah_kemenag';
            }
        }
        $isMadrasah = $track === 'madrasah_kemenag';
        return [
            'effective_track' => $track,
            'track_labels' => [
                'institution_label' => $isMadrasah ? 'Madrasah (Kemenag / KMA 450/2024)' : 'Sekolah Umum (Kemendikdasmen / Permendikdasmen 13/2025)',
                'projek_label' => $isMadrasah ? 'P5RA (Profil Pelajar Pancasila & Rahmatan Lil Alamin)' : '8 Dimensi Profil Lulusan (8DPL)',
                'rapor_portal_label' => $isMadrasah ? 'RDM Kemenag' : 'e-Rapor Kemendikdasmen',
                'kktp_label' => 'KKTP (Kriteria Ketercapaian Tujuan Pembelajaran)',
                'p5_scale' => $isMadrasah ? ['MB', 'SB', 'BSH', 'SAB'] : ['BB', 'MB', 'BSH', 'SB'],
            ],
        ];
    }

    public function settings(): array
    {
        $period = $this->auth->period();
        $row = $this->ci->db->get_where('rapor_admin_setting', ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        if (!$row) {
            $this->ci->db->insert('rapor_admin_setting', [
                'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'kkm_tunggal' => 0, 'kkm' => 0,
                'bobot_ph' => 40, 'bobot_pts' => 20, 'bobot_pas' => 40, 'bobot_absen' => 0,
                'bobot_km_sumatif' => 60, 'bobot_km_sas' => 40, 'nilai_dikunci' => 0,
                'institution_track' => 'auto', 'fase_a_narrative_only' => 0,
                'is_vocational' => 0, 'is_boarding' => 0, 'kktp_mode' => 'deskripsi_kriteria',
            ]);
            $row = $this->ci->db->get_where('rapor_admin_setting', ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        }
        $data = (array)$row;
        $data['institution_track'] = (string)($data['institution_track'] ?? 'auto');
        $data['fase_a_narrative_only'] = (int)($data['fase_a_narrative_only'] ?? 0);
        $data['is_vocational'] = (int)($data['is_vocational'] ?? 0);
        $data['is_boarding'] = (int)($data['is_boarding'] ?? 0);
        $data['kktp_mode'] = (string)($data['kktp_mode'] ?? 'deskripsi_kriteria');
        return array_merge($data, $this->resolveTrackInfo($data['institution_track']));
    }

    public function saveSettings($user, array $input): array
    {
        if (!$this->auth->globalManager($user)) throw new Rapor_exception('Hanya Admin/Kepala/Wakil yang dapat mengubah pengaturan rapor.', 403, 'FORBIDDEN');
        $weights = [];
        foreach (['bobot_ph', 'bobot_pts', 'bobot_pas', 'bobot_absen', 'bobot_km_sumatif', 'bobot_km_sas'] as $field) {
            $weights[$field] = max(0, min(100, (int)($input[$field] ?? 0)));
        }
        if ($weights['bobot_km_sumatif'] + $weights['bobot_km_sas'] !== 100) throw new Rapor_exception('Bobot KM sumatif + SAS harus berjumlah 100.');
        $track = strtolower(trim((string)($input['institution_track'] ?? 'auto')));
        if (!in_array($track, ['auto', 'sekolah_dinas', 'madrasah_kemenag'], true)) $track = 'auto';
        $kktpMode = strtolower(trim((string)($input['kktp_mode'] ?? 'deskripsi_kriteria')));
        if (!in_array($kktpMode, ['deskripsi_kriteria', 'rubrik', 'interval_nilai'], true)) $kktpMode = 'deskripsi_kriteria';
        $period = $this->auth->period();
        $payload = array_merge($weights, [
            'kkm_tunggal' => 0,
            'kkm' => 0,
            'tgl_rapor_akhir' => $this->cleanText($input['tgl_rapor_akhir'] ?? ''),
            'tgl_rapor_kelas_akhir' => $this->cleanText($input['tgl_rapor_kelas_akhir'] ?? ''),
            'tgl_rapor_pts' => $this->cleanText($input['tgl_rapor_pts'] ?? ''),
            'nip_kepsek' => (int)($input['nip_kepsek'] ?? 0), 'nip_walikelas' => (int)($input['nip_walikelas'] ?? 0),
            'institution_track' => $track,
            'fase_a_narrative_only' => !empty($input['fase_a_narrative_only']) ? 1 : 0,
            'is_vocational' => !empty($input['is_vocational']) ? 1 : 0,
            'is_boarding' => !empty($input['is_boarding']) ? 1 : 0,
            'kktp_mode' => $kktpMode,
        ]);
        $this->transactional(function () use ($payload, $period, $user) {
            $this->assertDb($this->upsert('rapor_admin_setting', ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']], $payload), 'Pengaturan rapor gagal disimpan.');
            $this->audit($user, 'setting', null, 0, 'update', $payload);
        });
        return $this->settings();
    }

    public function unlockRequests($user): array
    {
        $period = $this->auth->period();
        $this->ci->db->select('r.*, mk.nama_kelas, mm.nama_mapel')
            ->from('rapor_unlock_requests r')
            ->join('master_kelas mk', 'mk.id_kelas=r.id_kelas', 'left')
            ->join('master_mapel mm', 'mm.id_mapel=r.id_mapel', 'left')
            ->where(['r.id_tp' => $period['id_tp'], 'r.id_smt' => $period['id_smt']]);
        if (!$this->auth->globalManager($user)) {
            $this->ci->db->where('r.requested_by', (int)$user->id);
        }
        return $this->ci->db->order_by('r.id', 'DESC')->limit(50)->get()->result();
    }

    public function isUnlockExpired(?string $expiresAt): bool
    {
        if (!$expiresAt) return false;
        $ts = strtotime($expiresAt);
        return $ts !== false && $ts < time();
    }

    public function createUnlockRequest($user, array $input): array
    {
        $reason = $this->cleanText($input['reason'] ?? '');
        if (mb_strlen($reason) < 20) {
            throw new Rapor_exception('Alasan permohonan buka kunci minimal 20 karakter untuk audit trail.', 422, 'VALIDATION_ERROR');
        }
        $period = $this->auth->period();
        $classId = (int)($input['id_kelas'] ?? 0) ?: null;
        $mapelId = (int)($input['id_mapel'] ?? 0) ?: null;
        $existing = $this->ci->db->get_where('rapor_unlock_requests', [
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'],
            'requested_by' => (int)$user->id, 'status' => 'pending',
        ])->row();
        if ($existing) throw new Rapor_exception('Anda masih memiliki permohonan buka kunci yang menunggu persetujuan.', 409, 'DUPLICATE_REQUEST');
        $requesterName = trim((string)($user->first_name ?? '') . ' ' . (string)($user->last_name ?? ''));
        if ($requesterName === '') $requesterName = (string)($user->username ?? ('User #' . (int)$user->id));
        return $this->transactional(function () use ($user, $period, $classId, $mapelId, $requesterName, $reason) {
            $payload = [
                'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'],
                'id_kelas' => $classId, 'id_mapel' => $mapelId,
                'requested_by' => (int)$user->id, 'requester_name' => $requesterName,
                'reason' => $reason, 'status' => 'pending',
            ];
            $this->assertDb((bool)$this->ci->db->insert('rapor_unlock_requests', $payload), 'Permohonan buka kunci gagal disimpan.');
            $id = (int)$this->ci->db->insert_id();
            $this->audit($user, 'unlock_request', $id, (int)($classId ?? 0), 'create', ['reason' => $reason]);
            return ['id' => $id, 'status' => 'pending'];
        });
    }

    public function reviewUnlockRequest($user, array $input): array
    {
        $id = $this->positiveInt($input['id'] ?? 0, 'Permohonan');
        $action = strtolower(trim((string)($input['action'] ?? '')));
        if (!in_array($action, ['waka_review', 'approve', 'reject'], true)) {
            throw new Rapor_exception('Aksi review tidak valid (pilih waka_review, approve, atau reject).', 422, 'VALIDATION_ERROR');
        }
        $policy = $this->ci->api_policy ?? null;
        if ($action === 'waka_review') {
            $canReview = $policy ? $policy->can('rapor', 'unlock_review', $user) : $this->auth->globalManager($user);
            if (!$canReview) throw new Rapor_exception('Hanya Waka Kurikulum yang dapat meninjau permohonan buka kunci.', 403, 'FORBIDDEN');
        } else {
            $canApprove = $policy ? $policy->can('rapor', 'unlock_approve', $user) : $this->auth->globalManager($user);
            if (!$canApprove) throw new Rapor_exception('Hanya Kepala Sekolah yang dapat menyetujui/menolak buka kunci nilai.', 403, 'FORBIDDEN');
        }
        $note = $this->cleanText($input['review_note'] ?? '');
        $autoUnlock = !array_key_exists('auto_unlock', $input) || !empty($input['auto_unlock']);
        $period = $this->auth->period();
        $req = $this->ci->db->get_where('rapor_unlock_requests', ['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        if (!$req) throw new Rapor_exception('Permohonan buka kunci tidak ditemukan.', 404, 'NOT_FOUND');
        if (!in_array($req->status, ['pending', 'waka_reviewed'], true)) {
            throw new Rapor_exception('Permohonan ini sudah diproses sebelumnya.', 409, 'ALREADY_REVIEWED');
        }
        $newStatus = $action === 'waka_review' ? 'waka_reviewed' : ($action === 'approve' ? 'approved' : 'rejected');
        $expiresAt = $newStatus === 'approved' ? date('Y-m-d H:i:s', strtotime('+24 hours')) : null;
        $this->transactional(function () use ($user, $id, $newStatus, $note, $autoUnlock, $expiresAt) {
            $update = [
                'status' => $newStatus,
                'review_note' => $note !== '' ? $note : null,
            ];
            if ($newStatus === 'waka_reviewed') {
                $update['waka_reviewed_by'] = (int)$user->id;
                $update['waka_reviewed_at'] = date('Y-m-d H:i:s');
            } else {
                $update['reviewed_by'] = (int)$user->id;
                $update['reviewed_at'] = date('Y-m-d H:i:s');
                $update['unlock_expires_at'] = $expiresAt;
            }
            $this->assertDb((bool)$this->ci->db->where('id', $id)->update('rapor_unlock_requests', $update), 'Status permohonan gagal diperbarui.');
            if ($newStatus === 'approved' && $autoUnlock) {
                $settings = $this->settingsLocked();
                $this->assertDb((bool)$this->ci->db->where('id_setting', $settings['id_setting'])->update('rapor_admin_setting', [
                    'nilai_dikunci' => 0,
                    'unlock_expires_at' => $expiresAt,
                ]), 'Kunci nilai gagal dibuka.');
            }
            $this->audit($user, 'unlock_request', $id, 0, $newStatus, ['review_note' => $note, 'auto_unlock' => $autoUnlock, 'unlock_expires_at' => $expiresAt]);
        });
        return ['id' => $id, 'status' => $newStatus, 'unlock_expires_at' => $expiresAt, 'settings' => $this->settings()];
    }

    public function setLock($user, bool $locked): array
    {
        if (!$this->auth->globalManager($user)) throw new Rapor_exception('Hanya Admin/Kepala/Wakil yang dapat mengunci input nilai.', 403, 'FORBIDDEN');
        $this->transactional(function () use ($user, $locked) {
            $settings = $this->settingsLocked();
            $this->assertDb((bool)$this->ci->db->where('id_setting', $settings['id_setting'])->update('rapor_admin_setting', ['nilai_dikunci' => $locked ? 1 : 0]), 'Status kunci gagal diperbarui.');
            $this->audit($user, 'setting', null, 0, $locked ? 'lock' : 'unlock');
        });
        $userId = is_object($user) ? (int)($user->id ?? 0) : (int)$user;
        $this->ci->audit_logger->log(
            $locked ? 'rapor.lock' : 'rapor.unlock',
            'rapor_setting',
            'nilai_dikunci',
            ['locked' => $locked, 'actor_id' => $userId]
        );
        return $this->settings();
    }

    protected function assertUnlocked(): void
    {
        // Kept for read-side helpers; mutating methods re-check under row lock.
        if ((int)($this->settings()['nilai_dikunci'] ?? 0) === 1) throw new Rapor_exception('Input nilai sedang dikunci oleh Admin/Kepala/Wakil.', 409, 'LOCKED');
    }

    protected function scopeNilaiQuery($user): void
    {
        if ($this->auth->globalManager($user)) return;
        $wali = $this->auth->waliClassIds($user);
        $teaching = $this->auth->allowedClassIds($user);
        $mapel = $this->auth->allowedMapelIds($user);
        $this->ci->db->group_start();
        if ($wali) $this->ci->db->or_where_in('n.id_kelas', $wali);
        if ($teaching && $mapel) $this->ci->db->or_group_start()->where_in('n.id_kelas', $teaching)->where_in('n.id_mapel', $mapel)->group_end();
        $this->ci->db->group_end();
    }

    public function overview($user, int $page, int $perPage, string $search): array
    {
        $period = $this->auth->period();
        $this->ci->db->from('rm_nilai_akhir n')->join('master_mapel mm', 'mm.id_mapel=n.id_mapel', 'left');
        $this->ci->db->where(['n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt']]);
        $this->scopeNilaiQuery($user);
        $avg = (float)$this->ci->db->select_avg('n.nilai_akhir')->get()->row()->nilai_akhir;
        $apply = function () use ($user, $period, $search) {
            $this->ci->db->from('rm_nilai_akhir n')->join('master_siswa s', 's.id_siswa=n.id_siswa', 'left')
                ->join('master_kelas mk', 'mk.id_kelas=n.id_kelas', 'left')->join('master_mapel mm', 'mm.id_mapel=n.id_mapel', 'left')
                ->where(['n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt']]);
            $this->scopeNilaiQuery($user);
            if ($search !== '') $this->ci->db->group_start()->like('s.nama', $search)->or_like('mk.nama_kelas', $search)->or_like('mm.nama_mapel', $search)->group_end();
        };
        $apply(); $total = (int)$this->ci->db->count_all_results();
        $apply(); $rows = $this->ci->db->select('n.id,n.nilai_sumatif_lingkup,n.nilai_sas,n.nilai_akhir,s.nama AS nama_siswa,s.nis,mk.nama_kelas,mm.nama_mapel')
            ->order_by('n.nilai_akhir', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->result();
        $tpStatus = ['tercapai' => 0, 'perlu_bimbingan' => 0];
        $tpRows = $this->ci->db->select('n.status_kktp, COUNT(*) AS cnt')->from('rm_nilai_tp n')
            ->join('rm_tp t', 't.id=n.id_rm_tp', 'left')->where(['n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt']]);
        if (!$this->auth->globalManager($user)) {
            $classes = $this->auth->visibleClassIds($user); $mapel = $this->auth->allowedMapelIds($user);
            $this->ci->db->where_in('n.id_kelas', $classes ?: [0]);
            if ($mapel) $this->ci->db->where_in('n.id_mapel', $mapel);
        }
        foreach ($this->ci->db->group_by('n.status_kktp')->get()->result() as $row) $tpStatus[$row->status_kktp] = (int)$row->cnt;
        $projects = $this->projects($user);
        $settings = $this->settings();
        $unlockList = $this->unlockRequests($user);
        return [
            'period' => $period,
            'stats' => ['rata_nilai' => round($avg, 1), 'tp_tercapai' => $tpStatus['tercapai'], 'tp_bimbingan' => $tpStatus['perlu_bimbingan'], 'total_projek' => count($projects)],
            'nilai_list' => $rows, 'projek_list' => array_slice($projects, 0, 30), 'total' => $total,
            'can_manage' => $this->auth->globalManager($user), 'can_teach' => $this->ci->api_policy->can('rapor', 'teach', $user),
            'can_wali' => $this->auth->isWali($user), 'nilai_dikunci' => (int)$settings['nilai_dikunci'], 'settings' => $settings,
            'unlock_requests' => $unlockList,
        ];
    }

    public function options($user): array
    {
        $period = $this->auth->period();
        $classes = $this->ci->db->select('id_kelas,nama_kelas,kode_kelas,level_id,guru_id')->from('master_kelas')
            ->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->order_by('nama_kelas')->get()->result();
        $mapel = $this->ci->db->select('id_mapel,nama_mapel,kode,kelompok')->from('master_mapel')->where('status', 1)->order_by('nama_mapel')->get()->result();
        if (!$this->auth->globalManager($user)) {
            $classIds = $this->auth->visibleClassIds($user);
            $classes = array_values(array_filter($classes, static function ($row) use ($classIds) { return in_array((int)$row->id_kelas, $classIds, true); }));
            $mapelIds = $this->auth->allowedMapelIds($user);
            if ($mapelIds) $mapel = array_values(array_filter($mapel, static function ($row) use ($mapelIds) { return in_array((int)$row->id_mapel, $mapelIds, true); }));
        }
        $students = $this->ci->db->select('s.id_siswa,s.nama,s.nis,ks.id_kelas')->from('master_siswa s')->join('kelas_siswa ks', 'ks.id_siswa=s.id_siswa', 'inner')->where(['ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']]);
        if (!$this->auth->globalManager($user)) {
            $classIds = $this->auth->visibleClassIds($user);
            $this->ci->db->where_in('ks.id_kelas', $classIds ?: [0]);
        }
        $studentOptions = $this->ci->db->order_by('s.nama')->limit(2000)->get()->result();
        return [
            'period' => $period, 'kelas' => $classes, 'mapel' => $mapel, 'students' => $studentOptions,
            'guru' => $this->auth->globalManager($user) ? $this->ci->db->select('id_guru,nama_guru')->from('master_guru')->where('status_aktif', '1')->order_by('nama_guru')->get()->result() : [],
            'ekstra' => $this->ci->db->select('id_ekstra,nama_ekstra,kode_ekstra')->from('master_ekstra')->order_by('nama_ekstra')->get()->result(),
            'settings' => $this->settings(), 'projects' => $this->projects($user),
        ];
    }

    public function tpList($user, int $mapelId = 0, string $tingkat = ''): array
    {
        $period = $this->auth->period();
        $hasAtpLink = $this->ci->db->table_exists('kurikulum_perangkat_ajar') && $this->ci->db->field_exists('id_perangkat_atp', 'rm_tp');
        $select = 't.*,m.nama_mapel,m.kode' . ($hasAtpLink ? ',atp.judul as atp_judul,atp.file_path as atp_file_path' : '');
        $this->ci->db->select($select)->from('rm_tp t')->join('master_mapel m', 'm.id_mapel=t.id_mapel', 'left');
        if ($hasAtpLink) {
            $this->ci->db->join('kurikulum_perangkat_ajar atp', 'atp.id=t.id_perangkat_atp', 'left');
        }
        $this->ci->db->where(['t.id_tp' => $period['id_tp'], 't.id_smt' => $period['id_smt']]);
        if ($mapelId > 0) $this->ci->db->where('t.id_mapel', $mapelId);
        if ($tingkat !== '') $this->ci->db->where('t.tingkat', $tingkat);
        if (!$this->auth->globalManager($user)) {
            $ids = $this->auth->allowedMapelIds($user);
            $this->ci->db->where_in('t.id_mapel', $ids ?: [0]);
        }
        return $this->ci->db->order_by('m.nama_mapel')->order_by('t.tingkat')->order_by('t.urutan')->get()->result();
    }

    public function saveTp($user, array $input): array
    {
        $period = $this->auth->period(); $id = (int)($input['id'] ?? 0); $mapelId = $this->positiveInt($input['id_mapel'] ?? 0, 'Mapel');
        $tingkat = trim((string)($input['tingkat'] ?? ''));
        if ($tingkat === '' || !$this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row()) throw new Rapor_exception('Mapel atau tingkat tidak valid.', 404, 'NOT_FOUND');
        if ($id > 0) {
            $old = $this->ci->db->get_where('rm_tp', ['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
            if (!$old) throw new Rapor_exception('TP tidak ditemukan.', 404, 'NOT_FOUND');
            $mapelId = (int)$old->id_mapel; $tingkat = (string)$old->tingkat;
        }
        $this->auth->assertMapelTingkat($user, $mapelId, $tingkat);
        $desc = $this->cleanText($input['deskripsi_tp'] ?? '');
        $kodeTp = $this->cleanText($input['kode_tp'] ?? '');
        if ($desc === '' || $kodeTp === '') throw new Rapor_exception('Kode dan deskripsi TP wajib diisi.');
        $duplicate = $this->ci->db->from('rm_tp')->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_mapel' => $mapelId, 'tingkat' => $tingkat, 'kode_tp' => $kodeTp]);
        if ($id > 0) $duplicate->where('id !=', $id);
        if ($duplicate->get()->row()) throw new Rapor_exception('Kode TP sudah digunakan untuk mapel/tingkat ini.', 409, 'DUPLICATE');
        $payload = [
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_mapel' => $mapelId, 'tingkat' => $tingkat,
            'fase' => $this->cleanText($input['fase'] ?? 'D'), 'kode_tp' => $kodeTp,
            'deskripsi_tp' => $desc, 'kktp_nilai' => max(0, min(100, (int)($input['kktp_nilai'] ?? 75))),
            'kktp_deskripsi' => $this->cleanText($input['kktp_deskripsi'] ?? ''), 'urutan' => max(1, (int)($input['urutan'] ?? 1)),
        ];
        if (array_key_exists('id_perangkat_atp', $input) && $this->ci->db->field_exists('id_perangkat_atp', 'rm_tp')) {
            $atpId = (int)$input['id_perangkat_atp'];
            $payload['id_perangkat_atp'] = $atpId > 0 ? $atpId : null;
        }
        return $this->transactional(function () use ($user, $id, $payload, $period) {
            $isNew = $id <= 0;
            if ($id > 0) $this->assertDb((bool)$this->ci->db->where(['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->update('rm_tp', $payload), 'TP gagal diperbarui.');
            else { $payload['created_by'] = (int)$user->id; $this->assertDb((bool)$this->ci->db->insert('rm_tp', $payload), 'TP gagal disimpan.'); $id = (int)$this->ci->db->insert_id(); }
            $this->audit($user, 'rm_tp', $id, 0, $isNew ? 'create' : 'update', $payload);
            return ['id' => $id];
        });
    }

    public function deleteTp($user, int $id): void
    {
        $period = $this->auth->period();
        $row = $this->ci->db->get_where('rm_tp', ['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        if (!$row) throw new Rapor_exception('TP tidak ditemukan.', 404, 'NOT_FOUND');
        $this->auth->assertMapelTingkat($user, (int)$row->id_mapel, (string)$row->tingkat);
        $this->transactional(function () use ($user, $id, $period) {
            $this->ci->db->where(['id_rm_tp' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->delete('rm_nilai_tp');
            $this->assertDb((bool)$this->ci->db->where(['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->delete('rm_tp'), 'TP gagal dihapus.');
            $this->audit($user, 'rm_tp', $id, 0, 'delete');
        });
    }

    protected function classStudents(int $classId, array $period): array
    {
        return $this->ci->db->select('s.id_siswa,s.nama,s.nis,s.nisn')->from('kelas_siswa ks')->join('master_siswa s', 's.id_siswa=ks.id_siswa', 'inner')
            ->where(['ks.id_kelas' => $classId, 'ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']])->order_by('s.nama')->get()->result();
    }

    public function nilaiGrid($user, int $classId, int $mapelId): array
    {
        $this->auth->assertMapelClass($user, $mapelId, $classId);
        $period = $this->auth->period(); $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
        if (!$class) throw new Rapor_exception('Kelas tidak ditemukan.', 404, 'NOT_FOUND');
        $tp = $this->tpList($user, $mapelId, (string)$class->level_id);
        if (!$tp && $this->auth->globalManager($user)) $tp = $this->tpList($user, $mapelId, '');
        $students = $this->classStudents($classId, $period);
        $tpMap = []; $finalMap = [];
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->get('rm_nilai_tp')->result() as $row) $tpMap[(int)$row->id_siswa][(int)$row->id_rm_tp] = $row;
        foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->get('rm_nilai_akhir')->result() as $row) $finalMap[(int)$row->id_siswa] = $row;
        return ['kelas' => $class, 'siswa' => $students, 'tp' => $tp, 'nilai_tp' => $tpMap, 'nilai_akhir' => $finalMap, 'settings' => $this->settings(), 'nilai_dikunci' => (int)$this->settings()['nilai_dikunci']];
    }

    public function saveNilaiBulk($user, array $input): array
    {
        $classId = $this->positiveInt($input['id_kelas'] ?? 0, 'Kelas'); $mapelId = $this->positiveInt($input['id_mapel'] ?? 0, 'Mapel');
        $this->auth->assertMapelClass($user, $mapelId, $classId);
        $period = $this->auth->period(); $students = $this->classStudents($classId, $period); $studentIds = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
        $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
        if (!$class) throw new Rapor_exception('Kelas tidak ditemukan.', 404, 'NOT_FOUND');
        $tpRows = $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_mapel' => $mapelId, 'tingkat' => (string)$class->level_id])->get('rm_tp')->result();
        $tpIds = array_map(static function ($row) { return (int)$row->id; }, $tpRows); $settings = $this->settings();
        $items = (array)($input['items'] ?? []); if (count($items) > 1000) throw new Rapor_exception('Maksimal 1000 siswa per permintaan.');
        $normalized = [];
        foreach ($items as $item) {
            $sid = (int)($item['id_siswa'] ?? 0); if (!in_array($sid, $studentIds, true)) throw new Rapor_exception('Siswa bukan anggota kelas ini.', 403, 'FORBIDDEN');
            $sumatif = (array)($item['sumatif'] ?? []); $formatif = (array)($item['formatif'] ?? []);
            foreach (array_merge(array_keys($sumatif), array_keys($formatif)) as $tpId) if (!in_array((int)$tpId, $tpIds, true)) throw new Rapor_exception('TP tidak valid untuk mapel/tingkat ini.', 422, 'INVALID_TP');
            $normalized[] = ['id_siswa' => $sid, 'sumatif' => $sumatif, 'formatif' => $formatif, 'sas' => $this->score($item['sas'] ?? null, 'Nilai SAS')];
        }
        $saved = $this->transactional(function () use ($user, $normalized, $tpRows, $tpIds, $period, $classId, $mapelId, $settings) {
            $this->assertUnlockedLocked();
            $count = 0; $tpById = []; foreach ($tpRows as $row) $tpById[(int)$row->id] = $row;
            foreach ($normalized as $item) {
                $sid = $item['id_siswa']; $sumScores = []; $fmtScores = []; $highest = null; $lowest = null; $below = [];
                foreach ($tpIds as $tpId) {
                    $hasSum = array_key_exists($tpId, $item['sumatif']); $hasFmt = array_key_exists($tpId, $item['formatif']);
                    if (!$hasSum && !$hasFmt) continue;
                    $sum = $hasSum ? $this->score($item['sumatif'][$tpId], 'Nilai sumatif') : null;
                    $fmt = $hasFmt ? $this->score($item['formatif'][$tpId], 'Nilai formatif') : null;
                    $tpWhere = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_siswa' => $sid, 'id_rm_tp' => $tpId];
                    if ($sum === null && $fmt === null) {
                        $this->ci->db->where($tpWhere)->delete('rm_nilai_tp');
                        continue;
                    }
                    $tp = $tpById[$tpId]; $status = ($sum ?? $fmt) >= (int)$tp->kktp_nilai ? 'tercapai' : 'perlu_bimbingan';
                    $payload = ['id_kelas' => $classId, 'id_mapel' => $mapelId, 'nilai_formatif' => $fmt, 'nilai_sumatif' => $sum, 'status_kktp' => $status, 'updated_by' => (int)$user->id];
                    $this->assertDb($this->upsert('rm_nilai_tp', $tpWhere, $payload), 'Nilai TP gagal disimpan.');
                    
                    // Auto-create remedial record if status is perlu_bimbingan
                    if ($status === 'perlu_bimbingan' && ($sum !== null || $fmt !== null)) {
                        $remedialWhere = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_siswa' => $sid, 'id_rm_tp' => $tpId];
                        $existingRemedial = $this->ci->db->where($remedialWhere)->get('remedial_siswa')->row();
                        
                        if (!$existingRemedial) {
                            $remedialData = [
                                'id_tp' => $period['id_tp'],
                                'id_smt' => $period['id_smt'],
                                'id_kelas' => $classId,
                                'id_mapel' => $mapelId,
                                'id_siswa' => $sid,
                                'id_rm_tp' => $tpId,
                                'nilai_sebelum' => $sum ?? $fmt,
                                'status' => 'menunggu',
                                'created_by' => (int)$user->id
                            ];
                            $this->ci->db->insert('remedial_siswa', $remedialData);
                        }
                    }
                    if ($sum !== null) { $sumScores[] = $sum; if ($highest === null || $sum > $highest['nilai']) $highest = ['nilai' => $sum, 'desc' => $tp->deskripsi_tp]; if ($lowest === null || $sum < $lowest['nilai']) $lowest = ['nilai' => $sum, 'desc' => $tp->deskripsi_tp]; if ($sum < (int)$tp->kktp_nilai) $below[] = $tp->deskripsi_tp; }
                    if ($fmt !== null) $fmtScores[] = $fmt;
                }
                $avgSum = $sumScores ? round(array_sum($sumScores) / count($sumScores), 2) : null;
                $avgFmt = $fmtScores ? round(array_sum($fmtScores) / count($fmtScores), 2) : null;
                $base = $avgSum ?? $avgFmt; $sas = $item['sas']; $final = null;
                if ($base !== null && $sas !== null) $final = round(($base * (int)$settings['bobot_km_sumatif'] + $sas * (int)$settings['bobot_km_sas']) / 100, 2);
                elseif ($base !== null) $final = $base; elseif ($sas !== null) $final = $sas;
                $finalWhere = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_mapel' => $mapelId, 'id_siswa' => $sid];
                if ($final === null) {
                    $this->ci->db->where($finalWhere)->delete('rm_nilai_akhir');
                    $count++;
                    continue;
                }
                $descHigh = $highest ? 'Menunjukkan penguasaan yang sangat baik dalam ' . lcfirst(rtrim($this->cleanText($highest['desc']), '.')) . '.' : 'Menunjukkan penguasaan kompetensi dengan baik pada seluruh lingkup materi.';
                $descLow = $below ? 'Perlu bimbingan lebih lanjut dalam ' . lcfirst(implode('; ', array_map([$this, 'cleanText'], array_slice($below, 0, 2)))) . '.' : ($lowest && $highest && $lowest['desc'] !== $highest['desc'] ? 'Perlu penguatan lebih lanjut dalam ' . lcfirst(rtrim($this->cleanText($lowest['desc']), '.')) . '.' : 'Pertahankan konsistensi belajar dan lanjutkan ke materi pengayaan.');
                $payload = ['id_kelas' => $classId, 'nilai_sumatif_lingkup' => $avgSum, 'nilai_sas' => $sas, 'nilai_akhir' => $final, 'deskripsi_tertinggi' => $descHigh, 'deskripsi_bimbingan' => $descLow, 'updated_by' => (int)$user->id];
                $this->assertDb($this->upsert('rm_nilai_akhir', $finalWhere, $payload), 'Nilai akhir gagal disimpan.');
                $count++;
            }
            $this->audit($user, 'rm_nilai', null, $classId, 'update', ['id_mapel' => $mapelId, 'jumlah_siswa' => $count]);
            return $count;
        });
        return ['saved' => $saved];
    }

    public function saveMatrikulasi($user, array $input): array
    {
        $this->ensureSchema();
        $period = $this->auth->period();
        $studentId = (int)($input['id_siswa'] ?? 0);
        $classId = (int)($input['id_kelas'] ?? 0);
        $asalSekolah = $this->cleanText($input['asal_sekolah'] ?? 'Sekolah Asal');
        $items = is_array($input['items'] ?? null) ? $input['items'] : [];
        if ($studentId <= 0 || $classId <= 0 || !$items) {
            throw new Rapor_exception('Siswa, rombel, dan minimal satu nilai mapel matrikulasi wajib diisi.');
        }
        $students = $this->classStudents($classId, $period);
        $studentIds = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
        if (!in_array($studentId, $studentIds, true)) {
            throw new Rapor_exception('Siswa bukan anggota rombel ini.', 403, 'FORBIDDEN');
        }
        if (!$this->auth->globalManager($user)) {
            foreach ($items as $item) {
                $mapelId = is_array($item) ? (int)($item['id_mapel'] ?? 0) : 0;
                if ($mapelId > 0) {
                    $this->auth->assertMapelClass($user, $mapelId, $classId);
                }
            }
        }
        $saved = $this->transactional(function () use ($user, $period, $studentId, $classId, $asalSekolah, $items) {
            $this->assertUnlockedLocked();
            $count = 0;
            foreach ($items as $item) {
                if (!is_array($item)) continue;
                $mapelId = (int)($item['id_mapel'] ?? 0);
                if ($mapelId <= 0 || !isset($item['nilai_akhir']) || $item['nilai_akhir'] === '') continue;
                $final = max(0, min(100, round((float)$item['nilai_akhir'], 2)));
                $descHigh = $this->cleanText($item['deskripsi_tertinggi'] ?? '');
                if ($descHigh === '') {
                    $descHigh = 'Menunjukkan penguasaan kompetensi dengan baik berdasarkan nilai matrikulasi/transfer dari ' . $asalSekolah . '.';
                }
                $descLow = $this->cleanText($item['deskripsi_bimbingan'] ?? '');
                if ($descLow === '') {
                    $descLow = 'Terus adaptasi dan tingkatkan penguasaan materi pada pembelajaran semester berjalan.';
                }
                $where = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_mapel' => $mapelId, 'id_siswa' => $studentId];
                $payload = [
                    'id_kelas' => $classId,
                    'nilai_sumatif_lingkup' => $final,
                    'nilai_sas' => $final,
                    'nilai_akhir' => $final,
                    'deskripsi_tertinggi' => $descHigh,
                    'deskripsi_bimbingan' => $descLow,
                    'updated_by' => (int)$user->id,
                ];
                $this->assertDb($this->upsert('rm_nilai_akhir', $where, $payload), 'Nilai matrikulasi gagal disimpan.');
                $count++;
            }
            $this->audit($user, 'rm_matrikulasi', null, $studentId, 'update', ['id_kelas' => $classId, 'asal_sekolah' => $asalSekolah, 'jumlah_mapel' => $count]);
            return $count;
        });
        return ['id_siswa' => $studentId, 'id_kelas' => $classId, 'saved' => $saved];
    }

    public function projects($user): array
    {
        $period = $this->auth->period();
        $this->ci->db->select('p.*,g.nama_guru AS nama_koordinator')->from('rm_p5_projek p')->join('master_guru g', 'g.id_guru=p.koordinator_guru_id', 'left')
            ->where(['p.id_tp' => $period['id_tp'], 'p.id_smt' => $period['id_smt']]);
        if (!$this->auth->globalManager($user)) {
            $guruId = $this->auth->guruId($user); $levels = [];
            foreach ($this->auth->waliClassIds($user) as $classId) { $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row(); if ($class) $levels[] = (string)$class->level_id; }
            $this->ci->db->group_start()->where('p.koordinator_guru_id', $guruId);
            if ($levels) $this->ci->db->or_where_in('p.tingkat', $levels);
            $this->ci->db->group_end();
        }
        return $this->ci->db->order_by('p.id', 'DESC')->get()->result();
    }

    public function saveProject($user, array $input): array
    {
        if (!$this->auth->globalManager($user)) throw new Rapor_exception('Hanya Admin/Kepala/Wakil yang dapat mengelola projek P5.', 403, 'FORBIDDEN');
        $period = $this->auth->period(); $id = (int)($input['id'] ?? 0); $title = $this->cleanText($input['judul_projek'] ?? '');
        if ($id > 0 && !$this->ci->db->get_where('rm_p5_projek', ['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row()) throw new Rapor_exception('Projek P5 tidak ditemukan.', 404, 'NOT_FOUND');
        if ($title === '') throw new Rapor_exception('Judul projek wajib diisi.');
        $tingkat = $this->cleanText($input['tingkat'] ?? '');
        if ($tingkat === '') throw new Rapor_exception('Tingkat projek wajib diisi.');
        $facilitatorId = (int)($input['koordinator_guru_id'] ?? 0);
        if ($facilitatorId > 0 && !$this->ci->db->get_where('master_guru', ['id_guru' => $facilitatorId])->row()) throw new Rapor_exception('Fasilitator projek tidak valid.', 404, 'NOT_FOUND');
        $dimensi = array_values(array_filter(array_map([$this, 'cleanText'], (array)($input['dimensi'] ?? []))));
        if (!$dimensi) $dimensi = ['Beriman, Bertakwa kepada Tuhan YME & Berakhlak Mulia', 'Gotong Royong', 'Bernalar Kritis'];
        $payload = ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'fase' => $this->cleanText($input['fase'] ?? 'D'), 'tingkat' => $tingkat, 'tema' => $this->cleanText($input['tema'] ?? 'Gaya Hidup Berkelanjutan'), 'judul_projek' => $title, 'deskripsi_projek' => $this->cleanText($input['deskripsi_projek'] ?? ''), 'dimensi_json' => json_encode($dimensi, JSON_UNESCAPED_UNICODE), 'koordinator_guru_id' => $facilitatorId ?: null, 'status' => in_array($input['status'] ?? '', ['perencanaan', 'berjalan', 'selesai'], true) ? $input['status'] : 'berjalan'];
        return $this->transactional(function () use ($user, $id, $payload, $period) {
            $isNew = $id <= 0;
            if ($id > 0) $this->assertDb((bool)$this->ci->db->where(['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->update('rm_p5_projek', $payload), 'Projek gagal diperbarui.');
            else { $this->assertDb((bool)$this->ci->db->insert('rm_p5_projek', $payload), 'Projek gagal disimpan.'); $id = (int)$this->ci->db->insert_id(); }
            $this->audit($user, 'rm_p5_projek', $id, 0, $isNew ? 'create' : 'update', $payload);
            return ['id' => $id];
        });
    }

    public function deleteProject($user, int $id): void
    {
        if (!$this->auth->globalManager($user)) throw new Rapor_exception('Hanya Admin/Kepala/Wakil yang dapat menghapus projek P5.', 403, 'FORBIDDEN');
        $period = $this->auth->period();
        if (!$this->ci->db->get_where('rm_p5_projek', ['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row()) throw new Rapor_exception('Projek P5 tidak ditemukan.', 404, 'NOT_FOUND');
        $this->transactional(function () use ($user, $id, $period) {
            $this->ci->db->where('id_projek', $id)->delete('rm_p5_nilai'); $this->assertDb((bool)$this->ci->db->where(['id' => $id, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->delete('rm_p5_projek'), 'Projek gagal dihapus.');
            $this->audit($user, 'rm_p5_projek', $id, 0, 'delete');
        });
    }

    public function p5Grid($user, int $projectId, int $classId): array
    {
        $project = $this->auth->assertProjectAccess($user, $projectId, false, $classId); $period = $this->auth->period();
        $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
        if (!$class || (string)$class->level_id !== (string)$project['tingkat']) throw new Rapor_exception('Kelas tidak sesuai tingkat projek.', 422, 'INVALID_CLASS');
        $students = $this->classStudents($classId, $period); $map = [];
        foreach ($this->ci->db->where(['id_projek' => $projectId, 'id_kelas' => $classId])->get('rm_p5_nilai')->result() as $row) $map[(int)$row->id_siswa][$row->dimensi] = $row;
        return ['projek' => $project, 'kelas' => $class, 'siswa' => $students, 'dimensi' => json_decode((string)$project['dimensi_json'], true) ?: [], 'nilai' => $map, 'nilai_dikunci' => (int)$this->settings()['nilai_dikunci']];
    }

    public function saveP5Nilai($user, array $input): array
    {
        $projectId = $this->positiveInt($input['id_projek'] ?? 0, 'Projek'); $classId = $this->positiveInt($input['id_kelas'] ?? 0, 'Kelas');
        $project = $this->auth->assertProjectAccess($user, $projectId, true, $classId); $period = $this->auth->period();
        $students = $this->classStudents($classId, $period); $studentIds = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
        $dimensions = json_decode((string)$project['dimensi_json'], true) ?: []; $items = (array)($input['items'] ?? []);
        foreach ($items as $item) {
            if (!in_array((int)($item['id_siswa'] ?? 0), $studentIds, true)) throw new Rapor_exception('Siswa bukan anggota kelas ini.', 403, 'FORBIDDEN');
            foreach ((array)($item['capaian'] ?? []) as $dimension => $value) {
                if (!in_array($dimension, $dimensions, true) || !in_array(strtoupper((string)$value), ['BB', 'MB', 'BSH', 'SB', 'SAB'], true)) throw new Rapor_exception('Dimensi atau capaian projek tidak valid.');
            }
        }
        $saved = $this->transactional(function () use ($user, $items, $projectId, $classId, $dimensions) {
            $this->assertUnlockedLocked();
            $count = 0;
            foreach ($items as $item) {
                $sid = (int)$item['id_siswa']; $note = $this->cleanText($item['catatan'] ?? '');
                foreach ((array)($item['capaian'] ?? []) as $dimension => $value) {
                    if (!in_array($dimension, $dimensions, true)) continue;
                    $payload = ['id_kelas' => $classId, 'capaian' => strtoupper((string)$value), 'catatan_proses' => $note, 'updated_by' => (int)$user->id];
                    $this->assertDb($this->upsert('rm_p5_nilai', ['id_projek' => $projectId, 'id_siswa' => $sid, 'dimensi' => $dimension], $payload), 'Capaian projek gagal disimpan.');
                }
                $count++;
            }
            $this->audit($user, 'rm_p5_nilai', $projectId, $classId, 'update', ['jumlah_siswa' => $count]);
            return $count;
        });
        return ['saved' => $saved];
    }

    // === Remedial Management ===

    public function remedialList($user, int $kelasId, int $mapelId, string $status = 'menunggu'): array
    {
        $period = $this->auth->period();
        if ($kelasId > 0 && $mapelId > 0) {
            $this->auth->assertMapelClass($user, $mapelId, $kelasId);
        }

        $allowedPairs = null;
        if (!$this->auth->globalManager($user)) {
            $allowedPairs = [];
            foreach ($this->auth->assignments($user) as $row) {
                $cId = (int)($row['id_kelas'] ?? 0);
                $mId = (int)($row['id_mapel'] ?? 0);
                if ($cId > 0 && $mId > 0) {
                    $allowedPairs[$cId . ':' . $mId] = [$cId, $mId];
                }
            }
            if (!$allowedPairs) {
                return ['items' => [], 'total' => 0];
            }
        }

        $statusNormalized = strtolower(trim($status));
        if ($statusNormalized !== '' && $statusNormalized !== 'semua' && !in_array($statusNormalized, ['menunggu', 'selesai', 'batal'], true)) {
            throw new Rapor_exception('Filter status remedial tidak valid.', 422, 'VALIDATION_ERROR');
        }

        $this->ci->db->select('r.*, s.nama as nama_siswa, s.nis, mk.nama_kelas, mm.nama_mapel, tp.kode_tp, tp.deskripsi_tp, tp.kktp_nilai');
        $this->ci->db->from('remedial_siswa r');
        $this->ci->db->join('master_siswa s', 's.id_siswa = r.id_siswa', 'left');
        $this->ci->db->join('master_kelas mk', 'mk.id_kelas = r.id_kelas', 'left');
        $this->ci->db->join('master_mapel mm', 'mm.id_mapel = r.id_mapel', 'left');
        $this->ci->db->join('rm_tp tp', 'tp.id = r.id_rm_tp', 'left');
        $this->ci->db->where('r.id_tp', $period['id_tp']);
        $this->ci->db->where('r.id_smt', $period['id_smt']);

        if ($allowedPairs !== null) {
            $this->ci->db->group_start();
            foreach ($allowedPairs as [$cId, $mId]) {
                $this->ci->db->or_group_start()
                    ->where('r.id_kelas', $cId)
                    ->where('r.id_mapel', $mId)
                    ->group_end();
            }
            $this->ci->db->group_end();
        }

        if ($kelasId > 0) {
            $this->ci->db->where('r.id_kelas', $kelasId);
        }
        if ($mapelId > 0) {
            $this->ci->db->where('r.id_mapel', $mapelId);
        }
        if ($statusNormalized !== '' && $statusNormalized !== 'semua') {
            $this->ci->db->where('r.status', $statusNormalized);
        }

        $this->ci->db->order_by('r.created_at', 'DESC');

        $items = $this->ci->db->get()->result();

        return ['items' => $items, 'total' => count($items)];
    }

    public function saveRemedial($user, array $input): array
    {
        $remedialId = $this->positiveInt($input['id'] ?? 0, 'Remedial');
        $nilaiSesudah = isset($input['nilai_sesudah']) ? $this->score($input['nilai_sesudah'], 'Nilai Sesudah') : null;
        $metode = $this->cleanText($input['metode'] ?? '');
        $catatanGuru = $this->cleanText($input['catatan_guru'] ?? '');
        $status = $input['status'] ?? 'selesai';
        
        if (!in_array($status, ['menunggu', 'selesai', 'batal'], true)) {
            throw new Rapor_exception('Status remedial tidak valid.');
        }
        
        return $this->transactional(function () use ($user, $remedialId, $nilaiSesudah, $metode, $catatanGuru, $status) {
            $this->assertUnlockedLocked();
            $remedial = $this->ci->db->get_where('remedial_siswa', ['id' => $remedialId])->row();
            
            if (!$remedial) {
                throw new Rapor_exception('Data remedial tidak ditemukan.', 404, 'NOT_FOUND');
            }
            $this->auth->assertMapelClass($user, (int)$remedial->id_mapel, (int)$remedial->id_kelas);
            
            $payload = [
                'nilai_sesudah' => $nilaiSesudah,
                'metode' => $metode,
                'catatan_guru' => $catatanGuru,
                'status' => $status,
                'tanggal_remedial' => date('Y-m-d'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $this->ci->db->where('id', $remedialId)->update('remedial_siswa', $payload);
            
            // If status is selesai and nilai_sesudah provided, update rm_nilai_tp
            if ($status === 'selesai' && $nilaiSesudah !== null) {
                $tp = $this->ci->db->get_where('rm_tp', ['id' => $remedial->id_rm_tp])->row();
                $kktp = $tp ? (int)$tp->kktp_nilai : 75;
                $newStatus = $nilaiSesudah >= $kktp ? 'tercapai' : 'perlu_bimbingan';
                
                $this->ci->db->where([
                    'id_tp' => $remedial->id_tp,
                    'id_smt' => $remedial->id_smt,
                    'id_siswa' => $remedial->id_siswa,
                    'id_rm_tp' => $remedial->id_rm_tp
                ])->update('rm_nilai_tp', [
                    'nilai_sumatif' => $nilaiSesudah,
                    'status_kktp' => $newStatus,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

                // Recalculate rm_nilai_akhir so rapor & leger reflect the updated remedial score
                $tpScores = $this->ci->db->where([
                    'id_tp' => $remedial->id_tp,
                    'id_smt' => $remedial->id_smt,
                    'id_mapel' => $remedial->id_mapel,
                    'id_siswa' => $remedial->id_siswa,
                ])->get('rm_nilai_tp')->result();
                $sumVals = [];
                foreach ($tpScores as $row) {
                    if ($row->nilai_sumatif !== null && $row->nilai_sumatif !== '') {
                        $sumVals[] = (float)$row->nilai_sumatif;
                    }
                }
                if ($sumVals) {
                    $avgSum = round(array_sum($sumVals) / count($sumVals), 2);
                    $settings = $this->settings();
                    $finalWhere = [
                        'id_tp' => $remedial->id_tp,
                        'id_smt' => $remedial->id_smt,
                        'id_mapel' => $remedial->id_mapel,
                        'id_siswa' => $remedial->id_siswa,
                    ];
                    $existingAkhir = $this->ci->db->get_where('rm_nilai_akhir', $finalWhere)->row();
                    $sas = ($existingAkhir && $existingAkhir->nilai_sas !== null && $existingAkhir->nilai_sas !== '') ? (float)$existingAkhir->nilai_sas : null;
                    $finalScore = $sas !== null
                        ? round(($avgSum * (int)$settings['bobot_km_sumatif'] + $sas * (int)$settings['bobot_km_sas']) / 100, 2)
                        : $avgSum;
                    $this->upsert('rm_nilai_akhir', $finalWhere, [
                        'id_kelas' => (int)$remedial->id_kelas,
                        'nilai_sumatif_lingkup' => $avgSum,
                        'nilai_sas' => $sas,
                        'nilai_akhir' => $finalScore,
                        'updated_by' => (int)$user->id,
                    ]);
                }
            }
            
            $this->audit($user, 'remedial_siswa', $remedialId, (int)$remedial->id_kelas, 'update', ['status' => $status]);
            
            return ['id' => $remedialId, 'status' => $status];
        });
    }
}
