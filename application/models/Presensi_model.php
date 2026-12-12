<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Presensi_model — Presensi Gerbang, KBM Kelas, Izin Ortu & WhatsApp Outbox
 */
class Presensi_model extends CI_Model
{
    const QR_SECRET = 'nos_mabojongjati_qr_2026';

    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `safety_truancy_alerts` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_siswa` INT NOT NULL, `id_kelas` INT NOT NULL, `id_mapel` INT NULL, `id_guru` INT NULL,
            `jam_ke` TINYINT UNSIGNED NULL, `tanggal` DATE NOT NULL, `detected_at` DATETIME NOT NULL,
            `status_kbm` VARCHAR(30) NOT NULL, `handling_status` ENUM('open','investigating','resolved') NOT NULL DEFAULT 'open',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_siswa_tanggal` (`id_siswa`,`tanggal`), KEY `idx_handling` (`handling_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `missing_home_reports` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `id_siswa` INT NOT NULL,
            `reported_by_user_id` INT UNSIGNED NOT NULL, `last_contact_at` DATETIME NULL, `note` TEXT NULL,
            `status` ENUM('active','home','resolved') NOT NULL DEFAULT 'active',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `resolved_at` DATETIME NULL,
            PRIMARY KEY (`id`), KEY `idx_siswa_status` (`id_siswa`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `safety_location_events` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `id_siswa` INT NOT NULL,
            `event_type` ENUM('gate_in','gate_out','sos','ping_request','ping_response') NOT NULL,
            `latitude` DECIMAL(10,7) NULL, `longitude` DECIMAL(10,7) NULL, `accuracy` DECIMAL(10,2) NULL,
            `maps_url` VARCHAR(255) NULL, `source_ref_id` BIGINT UNSIGNED NULL,
            `created_by_user_id` INT UNSIGNED NULL, `responded_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_siswa_event` (`id_siswa`,`event_type`,`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$this->db->field_exists('responded_at', 'safety_location_events')) {
            $this->db->query('ALTER TABLE safety_location_events ADD COLUMN responded_at DATETIME NULL AFTER created_by_user_id');
        }
        $this->db->query("CREATE TABLE IF NOT EXISTS `safety_support_tickets` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `id_siswa` INT NOT NULL,
            `ticket_type` VARCHAR(40) NOT NULL, `source_ref_id` BIGINT UNSIGNED NULL,
            `assigned_to_user_id` INT UNSIGNED NULL, `status` ENUM('open','pending','resolved') NOT NULL DEFAULT 'open',
            `note` TEXT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `resolved_at` DATETIME NULL,
            PRIMARY KEY (`id`), KEY `idx_siswa_status` (`id_siswa`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `safety_sos_events` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `id_siswa` INT NULL, `reported_by_user_id` INT UNSIGNED NOT NULL,
            `source` ENUM('student','staff') NOT NULL, `latitude` DECIMAL(10,7) NULL, `longitude` DECIMAL(10,7) NULL,
            `accuracy` DECIMAL(10,2) NULL, `maps_url` VARCHAR(255) NULL, `note` VARCHAR(255) NULL,
            `status` ENUM('active','resolved','cancelled') NOT NULL DEFAULT 'active',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `resolved_at` DATETIME NULL,
            PRIMARY KEY (`id`), KEY `idx_status_source` (`status`,`source`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `safety_tppk_reports` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, `id_tp` INT NULL,
            `reporter_user_id` INT UNSIGNED NULL, `reporter_student_id` INT NULL,
            `category` VARCHAR(30) NOT NULL, `summary` TEXT NOT NULL, `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
            `evidence_path` VARCHAR(255) NULL, `evidence_name` VARCHAR(255) NULL,
            `status` ENUM('investigasi','pendampingan','selesai') NOT NULL DEFAULT 'investigasi',
            `assigned_to_user_id` INT UNSIGNED NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_status_created` (`status`,`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `presensi_config` (
            `hari_ke` TINYINT UNSIGNED NOT NULL,
            `nama_hari` VARCHAR(16) NOT NULL,
            `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
            `jam_mulai_masuk` TIME NOT NULL DEFAULT '06:00:00',
            `batas_tepat_waktu` TIME NOT NULL DEFAULT '07:00:00',
            `batas_cutoff_pagi` TIME NOT NULL DEFAULT '08:30:00',
            `jam_mulai_pulang` TIME NOT NULL DEFAULT '14:00:00',
            `jam_batas_pulang` TIME NOT NULL DEFAULT '16:30:00',
            `wajib_scan_pulang` TINYINT(1) NOT NULL DEFAULT 1,
            `cooldown_menit` INT NOT NULL DEFAULT 30,
            `ambang_kelas_kosong_menit` INT NOT NULL DEFAULT 15,
            `double_lock_pengurus` TINYINT(1) NOT NULL DEFAULT 1,
            `auto_poin_terlambat` TINYINT(1) NOT NULL DEFAULT 1,
            `auto_poin_bolos` TINYINT(1) NOT NULL DEFAULT 1,
            `notif_ortu_masuk` TINYINT(1) NOT NULL DEFAULT 1,
            `notif_ortu_pulang` TINYINT(1) NOT NULL DEFAULT 1,
            `notif_ortu_izin_pulang` TINYINT(1) NOT NULL DEFAULT 1,
            `notif_ortu_bolos` TINYINT(1) NOT NULL DEFAULT 1,
            `notif_guru_kelas_kosong` TINYINT(1) NOT NULL DEFAULT 1,
            `mode_tujuan_ortu` ENUM('prioritas_satu','semua_aktif') NOT NULL DEFAULT 'prioritas_satu',
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`hari_ke`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `presensi_token_kelas` (
            `id_kelas` INT(11) NOT NULL,
            `token` VARCHAR(32) NOT NULL,
            `aktif` TINYINT(1) NOT NULL DEFAULT 1,
            `regenerated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `regenerated_by` INT(11) DEFAULT NULL,
            PRIMARY KEY (`id_kelas`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `presensi_gerbang` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_tp` INT NULL, `id_smt` INT NULL,
            `id_siswa` INT NOT NULL,
            `id_kelas` INT NULL,
            `tanggal` DATE NOT NULL,
            `jenis` ENUM('masuk','izin_pulang','pulang','alfa_cutoff') NOT NULL DEFAULT 'masuk',
            `waktu` DATETIME NOT NULL,
            `status` ENUM('tepat_waktu','terlambat','izin_sakit','izin_keluarga','dispensasi','pulang_resmi','manual','tanpa_keterangan') NOT NULL DEFAULT 'tepat_waktu',
            `menit_telat` INT NOT NULL DEFAULT 0,
            `metode` ENUM('qr_scan','barcode_scan','manual_piket','izin_ortu') NOT NULL DEFAULT 'qr_scan',
            `alasan` VARCHAR(255) NULL,
            `penjemput` VARCHAR(120) NULL,
            `petugas_user_id` INT UNSIGNED NULL,
            `device` VARCHAR(120) NULL,
            `disiplin_catatan_id` INT UNSIGNED NULL,
            `wa_queued` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tgl_siswa_jenis` (`tanggal`,`id_siswa`,`jenis`),
            KEY `idx_siswa` (`id_siswa`),
            KEY `idx_kelas_tgl` (`id_kelas`,`tanggal`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `presensi_izin_ortu` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_tp` INT NULL, `id_smt` INT NULL,
            `id_siswa` INT NOT NULL,
            `id_kelas` INT NULL,
            `tanggal_mulai` DATE NOT NULL,
            `tanggal_selesai` DATE NOT NULL,
            `jenis_izin` ENUM('sakit','izin_keluarga','dispensasi') NOT NULL DEFAULT 'sakit',
            `keterangan` TEXT NULL,
            `lampiran_foto` VARCHAR(255) NULL,
            `diajukan_oleh_user_id` INT UNSIGNED NULL,
            `status_persetujuan` ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
            `disetujui_oleh_user_id` INT UNSIGNED NULL,
            `disetujui_at` DATETIME NULL,
            `catatan_petugas` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_izin_range` (`tanggal_mulai`,`tanggal_selesai`,`id_siswa`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `presensi_kbm_jurnal` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_tp` INT NULL, `id_smt` INT NULL,
            `tanggal` DATE NOT NULL,
            `id_hari` TINYINT UNSIGNED NULL,
            `id_kelas` INT NOT NULL,
            `id_mapel` INT NULL,
            `id_guru` INT NOT NULL,
            `jam_ke` TINYINT UNSIGNED NOT NULL,
            `jam_selesai_ke` TINYINT UNSIGNED NULL,
            `jadwal_mulai` TIME NULL,
            `waktu_checkin` DATETIME NULL,
            `menit_telat_guru` INT NOT NULL DEFAULT 0,
            `metode_validasi` ENUM('double_lock','qr_kelas','piket_tugas') NOT NULL DEFAULT 'double_lock',
            `verifier_siswa_id` INT NULL,
            `verifier_jabatan` VARCHAR(40) NULL,
            `topik` VARCHAR(255) NULL,
            `catatan_kbm` TEXT NULL,
            `id_perangkat_modul` INT(11) NULL COMMENT 'FK to kurikulum_perangkat_ajar for Modul Ajar reference',
            `status` ENUM('hadir','terlambat','kosong','izin','tugas') NOT NULL DEFAULT 'hadir',
            `wa_reminder_sent` TINYINT(1) NOT NULL DEFAULT 0,
            `created_by` INT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tgl_kelas_jam` (`tanggal`,`id_kelas`,`jam_ke`),
            KEY `idx_guru_tgl` (`id_guru`,`tanggal`),
            KEY `idx_perangkat_modul` (`id_perangkat_modul`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if ($this->db->table_exists('presensi_kbm_jurnal') && !$this->db->field_exists('id_perangkat_modul', 'presensi_kbm_jurnal')) {
            $this->db->query("ALTER TABLE `presensi_kbm_jurnal` ADD COLUMN `id_perangkat_modul` INT(11) NULL COMMENT 'FK to kurikulum_perangkat_ajar for Modul Ajar reference' AFTER `catatan_kbm`, ADD KEY `idx_perangkat_modul` (`id_perangkat_modul`)");
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `presensi_kbm_siswa` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_jurnal` INT UNSIGNED NOT NULL,
            `tanggal` DATE NOT NULL,
            `id_siswa` INT NOT NULL,
            `id_kelas` INT NOT NULL,
            `status` ENUM('hadir','sakit','izin','alfa','bolos','dispen') NOT NULL DEFAULT 'hadir',
            `verifikasi_piket` ENUM('tidak_perlu','menunggu_piket','terkonfirmasi_kabur','bukan_kabur') NOT NULL DEFAULT 'tidak_perlu',
            `verified_by` INT UNSIGNED NULL,
            `verified_at` DATETIME NULL,
            `disiplin_catatan_id` INT UNSIGNED NULL,
            `catatan` VARCHAR(255) NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_jurnal_siswa` (`id_jurnal`,`id_siswa`),
            KEY `idx_tgl_verif` (`tanggal`,`verifikasi_piket`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `wa_config` (
            `id` TINYINT UNSIGNED NOT NULL,
            `mode` ENUM('app_only','self_hosted_bridge','cloud_api') NOT NULL DEFAULT 'app_only',
            `provider` ENUM('fonnte','wablas','woowa','custom_http') NOT NULL DEFAULT 'fonnte',
            `api_url` VARCHAR(255) NOT NULL DEFAULT 'https://api.fonnte.com/send',
            `api_token` TEXT NULL,
            `sender_number` VARCHAR(30) NULL,
            `bridge_host` VARCHAR(100) NOT NULL DEFAULT '127.0.0.1',
            `bridge_port` INT NOT NULL DEFAULT 3105,
            `bridge_secret` VARCHAR(64) NOT NULL,
            `jeda_min_detik` INT NOT NULL DEFAULT 3,
            `jeda_maks_detik` INT NOT NULL DEFAULT 6,
            `maks_percobaan` INT NOT NULL DEFAULT 3,
            `tpl_masuk_tepat` TEXT NULL,
            `tpl_masuk_telat` TEXT NULL,
            `tpl_izin_pulang` TEXT NULL,
            `tpl_pulang` TEXT NULL,
            `tpl_cutoff_alfa` TEXT NULL,
            `tpl_bolos_kbm` TEXT NULL,
            `tpl_guru_kosong` TEXT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `wa_outbox` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `tujuan` VARCHAR(30) NOT NULL,
            `nama_penerima` VARCHAR(120) NULL,
            `pesan` TEXT NOT NULL,
            `jenis` VARCHAR(40) NOT NULL DEFAULT 'umum',
            `id_siswa` INT NULL,
            `id_guru` INT NULL,
            `ref_id` BIGINT UNSIGNED NULL,
            `status` ENUM('antri','diproses','terkirim','gagal','dilewati_mode_off') NOT NULL DEFAULT 'antri',
            `mode_kirim` VARCHAR(32) NULL,
            `percobaan` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `jadwal_kirim` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `terkirim_at` DATETIME NULL,
            `error` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_status_jadwal` (`status`,`jadwal_kirim`),
            KEY `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->seedDefaults();
    }

    private function seedDefaults()
    {
        if ((int)$this->db->count_all('presensi_config') === 0) {
            $hari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => "Jumat", 6 => 'Sabtu', 7 => 'Minggu'];
            foreach ($hari as $k => $nama) {
                $this->db->insert('presensi_config', [
                    'hari_ke'          => $k,
                    'nama_hari'        => $nama,
                    'is_aktif'         => $k <= 5 ? 1 : 0,
                    'jam_mulai_pulang' => $k === 5 ? '11:15:00' : '14:00:00',
                ]);
            }
        }

        if ((int)$this->db->count_all('wa_config') === 0) {
            $this->db->insert('wa_config', [
                'id'              => 1,
                'bridge_secret'   => bin2hex(random_bytes(16)),
                'tpl_masuk_tepat' => "Assalamu'alaikum Bapak/Ibu, menginformasikan bahwa ananda *{nama}* ({kelas}) telah tiba di {sekolah} pada {hari_tanggal} pukul *{jam} WIB* (Tepat Waktu). Terima kasih.",
                'tpl_masuk_telat' => "Assalamu'alaikum Bapak/Ibu, ananda *{nama}* ({kelas}) telah tiba di {sekolah} pada {hari_tanggal} pukul *{jam} WIB* dengan catatan *Terlambat {menit} menit*. Mohon kerja sama Bapak/Ibu untuk mengingatkan keberangkatan lebih awal.",
                'tpl_izin_pulang' => "Informasi {sekolah}: ananda *{nama}* ({kelas}) diizinkan pulang lebih awal pada {hari_tanggal} pukul *{jam} WIB* dengan alasan *{alasan}* atas sepengetahuan Guru Piket.",
                'tpl_pulang'      => "Alhamdulillah, ananda *{nama}* ({kelas}) telah selesai mengikuti KBM dan melakukan presensi pulang pukul *{jam} WIB*. Hati-hati di jalan.",
                'tpl_cutoff_alfa' => "Assalamu'alaikum Bapak/Ibu, hingga pukul *{jam} WIB* ananda *{nama}* ({kelas}) tercatat belum melakukan presensi kehadiran di {sekolah}. Mohon konfirmasi kepada Wali Kelas/TU apabila ananda berhalangan hadir (Sakit/Izin).",
                'tpl_bolos_kbm'   => "Assalamu'alaikum Bapak/Ibu, ananda *{nama}* ({kelas}) pagi tadi tercatat hadir, namun sejak pukul *{jam} WIB* tercatat meninggalkan kelas/madrasah tanpa izin Guru Piket. Mohon Bapak/Ibu mengecek keberadaan ananda atau menghubungi pihak madrasah.",
                'tpl_guru_kosong' => "Pengingat KBM: jadwal mengajar Bapak/Ibu {nama} di Kelas {kelas} (Jam ke-{jam_ke}) telah berjalan {menit} menit dan belum tercatat check-in di kelas.",
            ]);
        }
    }

    // ---------------------------------------------------------------- CONFIG

    public function getConfigAll()
    {
        return $this->db->order_by('hari_ke', 'ASC')->get('presensi_config')->result();
    }

    public function getGlobalPolicy()
    {
        return $this->db->get_where('presensi_config', ['hari_ke' => 1])->row();
    }

    public function saveConfig(array $daysData, array $policyData)
    {
        $dayFields = ['jam_mulai_masuk', 'batas_tepat_waktu', 'batas_cutoff_pagi', 'jam_mulai_pulang', 'jam_batas_pulang'];
        $policyInts = ['cooldown_menit', 'ambang_kelas_kosong_menit'];
        $policyBools = ['double_lock_pengurus', 'auto_poin_terlambat', 'auto_poin_bolos', 'notif_ortu_masuk', 'notif_ortu_pulang', 'notif_ortu_izin_pulang', 'notif_ortu_bolos', 'notif_guru_kelas_kosong'];

        $policy = [];
        foreach ($policyInts as $f) {
            $policy[$f] = max(0, (int)($policyData[$f] ?? 0));
        }
        foreach ($policyBools as $f) {
            $policy[$f] = !empty($policyData[$f]) ? 1 : 0;
        }
        $policy['mode_tujuan_ortu'] = (($policyData['mode_tujuan_ortu'] ?? '') === 'semua_aktif') ? 'semua_aktif' : 'prioritas_satu';

        $this->db->trans_start();
        for ($h = 1; $h <= 7; $h++) {
            $row = $daysData[$h] ?? [];
            $upd = [
                'is_aktif'          => !empty($row['is_aktif']) ? 1 : 0,
                'wajib_scan_pulang' => !empty($row['wajib_scan_pulang']) ? 1 : 0,
            ];
            foreach ($dayFields as $f) {
                $v = trim((string)($row[$f] ?? ''));
                if (preg_match('/^\d{2}:\d{2}$/', $v)) {
                    $v .= ':00';
                }
                if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $v)) {
                    $upd[$f] = $v;
                }
            }
            $this->db->where('hari_ke', $h)->update('presensi_config', array_merge($upd, $policy));
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    // ------------------------------------------------------------- QR PAYLOAD

    public function studentSignature($idSiswa, $nis)
    {
        return strtoupper(substr(hash_hmac('sha256', 'nos_std:' . (int)$idSiswa . ':' . trim((string)$nis), self::QR_SECRET), 0, 6));
    }

    public function buildStudentQrPayload($idSiswa, $nis)
    {
        return 'NOS-S|' . trim((string)$nis) . '|' . $this->studentSignature($idSiswa, $nis);
    }

    public function buildClassQrPayload($idKelas, $token)
    {
        return 'NOS-K|' . (int)$idKelas . '|' . $token;
    }

    public function resolveStudentFromScan($rawCode, $idTp, $idSmt)
    {
        $raw = trim((string)$rawCode);
        if ($raw === '') {
            return null;
        }

        $nis = null;
        $requireSig = null;
        if (stripos($raw, 'NOS-S|') === 0) {
            $parts = explode('|', $raw);
            if (count($parts) !== 3) {
                return null;
            }
            $nis = trim($parts[1]);
            $requireSig = strtoupper(trim($parts[2]));
        }

        $this->db->select('ms.id_siswa, ms.nis, ms.nisn, ms.nama, ms.foto, ms.nohp_ayah, ms.nohp_ibu, ms.nohp_wali, ks.id_kelas, mk.nama_kelas');
        $this->db->from('master_siswa ms');
        $this->db->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$idTp . ' AND ks.id_smt = ' . (int)$idSmt, 'left');
        $this->db->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        if ($nis !== null) {
            $this->db->where('ms.nis', $nis);
        } else {
            $this->db->group_start()
                ->where('ms.nis', $raw)
                ->or_where('CAST(ms.nisn AS UNSIGNED) =', ctype_digit($raw) ? (int)$raw : -1, false)
                ->or_where('ms.uid', $raw)
                ->group_end();
        }
        $row = $this->db->limit(1)->get()->row();
        if (!$row) {
            return null;
        }
        if ($requireSig !== null && !hash_equals($this->studentSignature($row->id_siswa, $row->nis), $requireSig)) {
            return null;
        }
        return $row;
    }

    // ---------------------------------------------------------- CLASS TOKENS

    private function newToken()
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $t = '';
        for ($i = 0; $i < 10; $i++) {
            $t .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $t;
    }

    public function ensureClassTokens($idTp, $idSmt)
    {
        $kelas = $this->db->select('id_kelas')->get_where('master_kelas', ['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt])->result();
        foreach ($kelas as $k) {
            $exists = $this->db->get_where('presensi_token_kelas', ['id_kelas' => (int)$k->id_kelas])->row();
            if (!$exists) {
                $this->db->insert('presensi_token_kelas', ['id_kelas' => (int)$k->id_kelas, 'token' => $this->newToken()]);
            }
        }
    }

    public function regenerateClassToken($idKelas, $idTp, $idSmt, $userId)
    {
        $this->ensureClassTokens($idTp, $idSmt);
        if ($idKelas) {
            $this->db->where('id_kelas', (int)$idKelas);
            $this->db->update('presensi_token_kelas', ['token' => $this->newToken(), 'regenerated_at' => date('Y-m-d H:i:s'), 'regenerated_by' => (int)$userId]);
            return 1;
        }
        $kelas = $this->db->select('id_kelas')->get_where('master_kelas', ['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt])->result();
        foreach ($kelas as $k) {
            $this->db->where('id_kelas', (int)$k->id_kelas)->update('presensi_token_kelas', ['token' => $this->newToken(), 'regenerated_at' => date('Y-m-d H:i:s'), 'regenerated_by' => (int)$userId]);
        }
        return count($kelas);
    }

    private function studentNameMap(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $map = [];
        foreach ($this->db->select('id_siswa, nama')->where_in('id_siswa', $ids)->get('master_siswa')->result() as $r) {
            $map[(int)$r->id_siswa] = $r->nama;
        }
        return $map;
    }

    public function getActiveClassesWithTokensAndOfficers($idTp, $idSmt)
    {
        $this->ensureClassTokens($idTp, $idSmt);

        $this->db->select('mk.id_kelas, mk.nama_kelas, mk.kode_kelas, t.token, t.regenerated_at');
        $this->db->from('master_kelas mk');
        $this->db->join('presensi_token_kelas t', 't.id_kelas = mk.id_kelas', 'left');
        $this->db->where('mk.id_tp', (int)$idTp)->where('mk.id_smt', (int)$idSmt);
        $this->db->order_by('mk.nama_kelas', 'ASC');
        $classes = $this->db->get()->result();

        $counts = [];
        foreach ($this->db->select('id_kelas, COUNT(*) AS n')->where(['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt])->group_by('id_kelas')->get('kelas_siswa')->result() as $r) {
            $counts[(int)$r->id_kelas] = (int)$r->n;
        }

        $wali = [];
        $q = $this->db->select('mk.id_kelas, mg.nama_guru')
            ->from('master_kelas mk')
            ->join('master_guru mg', 'mg.id_guru = mk.guru_id', 'inner')
            ->where(['mk.id_tp' => (int)$idTp, 'mk.id_smt' => (int)$idSmt])
            ->get()->result();
        foreach ($q as $r) {
            $wali[(int)$r->id_kelas] = $r->nama_guru;
        }

        $struktur = [];
        $allIds = [];
        foreach ($this->db->get('kelas_struktur')->result() as $s) {
            $struktur[(int)$s->id_kelas] = $s;
            foreach (['ketua', 'wakil_ketua', 'sekretaris_1', 'sekretaris_2', 'sie_ketertiban'] as $f) {
                $allIds[] = (int)$s->$f;
            }
        }
        $names = $this->studentNameMap($allIds);

        foreach ($classes as $c) {
            $c->jumlah_siswa = $counts[(int)$c->id_kelas] ?? 0;
            $c->wali_kelas   = $wali[(int)$c->id_kelas] ?? null;
            $c->qr_payload   = $this->buildClassQrPayload($c->id_kelas, $c->token);
            $off = [];
            $s = $struktur[(int)$c->id_kelas] ?? null;
            if ($s) {
                foreach (['ketua' => 'Ketua', 'wakil_ketua' => 'Wakil', 'sekretaris_1' => 'Sekretaris 1', 'sekretaris_2' => 'Sekretaris 2', 'sie_ketertiban' => 'Ketertiban'] as $f => $label) {
                    $sid = (int)$s->$f;
                    if ($sid > 0 && isset($names[$sid])) {
                        $off[] = ['jabatan' => $label, 'id_siswa' => $sid, 'nama' => $names[$sid]];
                    }
                }
            }
            $c->pengurus = $off;
        }
        return $classes;
    }

    // ----------------------------------------------------------------- CARDS

    public function normalizeWa($phone)
    {
        $d = preg_replace('/[^0-9]/', '', (string)$phone);
        if ($d === '') {
            return '';
        }
        if (strpos($d, '62') === 0) {
            return $d;
        }
        if (strpos($d, '0') === 0) {
            return '62' . substr($d, 1);
        }
        if (strpos($d, '8') === 0) {
            return '62' . $d;
        }
        return $d;
    }

    public function getStudentsForCards($idTp, $idSmt, $idKelas = null, $idSiswa = null, $search = '')
    {
        $this->db->select('ms.id_siswa, ms.nis, ms.nisn, ms.nama, ms.foto, ms.tempat_lahir, ms.tanggal_lahir, ms.nohp_ayah, ms.nohp_ibu, ms.nohp_wali, ks.id_kelas, mk.nama_kelas');
        $this->db->from('kelas_siswa ks');
        $this->db->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        $this->db->where('ks.id_tp', (int)$idTp)->where('ks.id_smt', (int)$idSmt);
        if ($idKelas) {
            $this->db->where('ks.id_kelas', (int)$idKelas);
        }
        if ($idSiswa) {
            $this->db->where('ms.id_siswa', (int)$idSiswa);
        }
        if ($search !== '') {
            $this->db->group_start()->like('ms.nama', $search)->or_like('ms.nis', $search)->group_end();
        }
        $this->db->order_by('mk.nama_kelas', 'ASC')->order_by('ms.nama', 'ASC');
        $rows = $this->db->get()->result();

        foreach ($rows as $r) {
            $r->qr_payload    = $this->buildStudentQrPayload($r->id_siswa, $r->nis);
            $r->barcode_value = $r->nis !== '' ? $r->nis : ((int)$r->nisn > 0 ? (string)(int)$r->nisn : (string)$r->id_siswa);
            $wa = [];
            foreach (['nohp_ayah', 'nohp_ibu', 'nohp_wali'] as $f) {
                $n = $this->normalizeWa($r->$f);
                if (strlen($n) >= 10) {
                    $wa[] = $n;
                }
            }
            $r->wa_ortu = $wa;
        }
        if ($rows) {
            $ids = array_map(function ($r) { return (int)$r->id_siswa; }, $rows);
            $linked = $this->db->select('ps.id_siswa, u.phone')->from('parent_siswa ps')->join('users u', 'u.id = ps.user_id', 'inner')->where_in('ps.id_siswa', $ids)->order_by('ps.is_primary', 'DESC')->get()->result();
            $byStudent = [];
            foreach ($linked as $l) {
                $n = $this->normalizeWa($l->phone);
                if (strlen($n) >= 10) {
                    $byStudent[(int)$l->id_siswa][] = $n;
                }
            }
            foreach ($rows as $r) {
                if (!empty($byStudent[(int)$r->id_siswa])) {
                    $r->wa_ortu = array_values(array_unique(array_merge($byStudent[(int)$r->id_siswa], $r->wa_ortu)));
                }
            }
        }
        return $rows;
    }

    public function getCardStats($idTp, $idSmt)
    {
        $students = $this->getStudentsForCards($idTp, $idSmt);
        $withWa = 0;
        foreach ($students as $s) {
            if (!empty($s->wa_ortu)) {
                $withWa++;
            }
        }
        $classes = $this->getActiveClassesWithTokensAndOfficers($idTp, $idSmt);
        $ready = 0;
        foreach ($classes as $c) {
            if (count($c->pengurus) > 0) {
                $ready++;
            }
        }
        return [
            'total_siswa'    => count($students),
            'siswa_wa'       => $withWa,
            'total_kelas'    => count($classes),
            'kelas_pengurus' => $ready,
        ];
    }

    // ======================================================== FASE 2 — HELPERS

    private static $HARI_ID = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    private static $BULAN_ID = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

    public function formatHariTanggal($ts)
    {
        return self::$HARI_ID[(int)date('N', $ts)] . ', ' . (int)date('j', $ts) . ' ' . self::$BULAN_ID[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }

    public function getDayConfig($tanggal)
    {
        $h = (int)date('N', strtotime($tanggal));
        $row = $this->db->get_where('presensi_config', ['hari_ke' => $h])->row();
        return $row ?: $this->getGlobalPolicy();
    }

    public function getWaConfig()
    {
        return $this->db->get_where('wa_config', ['id' => 1])->row();
    }

    /** Parent contacts (linked parent accounts first, then master_siswa phones). */
    public function getStudentWaRecipients($idSiswa, $modeTujuan = null)
    {
        $idSiswa = (int)$idSiswa;
        if ($modeTujuan === null) {
            $p = $this->getGlobalPolicy();
            $modeTujuan = $p ? $p->mode_tujuan_ortu : 'prioritas_satu';
        }
        $list = [];
        $add = function ($phone, $name) use (&$list) {
            $n = $this->normalizeWa($phone);
            if (strlen($n) >= 10 && !isset($list[$n])) {
                $list[$n] = ['phone' => $n, 'name' => $name ?: 'Orang Tua/Wali'];
            }
        };
        $linked = $this->db->select('u.phone, u.first_name')
            ->from('parent_siswa ps')->join('users u', 'u.id = ps.user_id', 'inner')
            ->where('ps.id_siswa', $idSiswa)->order_by('ps.is_primary', 'DESC')->get()->result();
        foreach ($linked as $l) {
            $add($l->phone, $l->first_name);
        }
        $ms = $this->db->select('nohp_ayah, nama_ayah, nohp_ibu, nama_ibu, nohp_wali, nama_wali')->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
        if ($ms) {
            $add($ms->nohp_ayah, $ms->nama_ayah);
            $add($ms->nohp_ibu, $ms->nama_ibu);
            $add($ms->nohp_wali, $ms->nama_wali);
        }
        $list = array_values($list);
        if ($modeTujuan !== 'semua_aktif') {
            $list = array_slice($list, 0, 1);
        }
        return $list;
    }

    public function enqueueWa($tujuan, $namaPenerima, $pesan, $jenis, $idSiswa = null, $idGuru = null, $refId = null)
    {
        $cfg  = $this->getWaConfig();
        $mode = $cfg ? $cfg->mode : 'app_only';
        $minD = $cfg ? max(1, (int)$cfg->jeda_min_detik) : 3;
        $maxD = $cfg ? max($minD, (int)$cfg->jeda_maks_detik) : 6;

        $nowTs  = time();
        $lastRow = $this->db->select_max('jadwal_kirim', 'max_jk')->where('status', 'antri')->get('wa_outbox')->row();
        $lastTs = ($lastRow && !empty($lastRow->max_jk)) ? strtotime($lastRow->max_jk) : 0;
        $schedTs = ($lastTs >= $nowTs) ? ($lastTs + random_int($minD, $maxD)) : $nowTs;

        $this->db->insert('wa_outbox', [
            'tujuan'        => $tujuan,
            'nama_penerima' => $namaPenerima,
            'pesan'         => $pesan,
            'jenis'         => $jenis,
            'id_siswa'      => $idSiswa,
            'id_guru'       => $idGuru,
            'ref_id'        => $refId,
            'status'        => $mode === 'app_only' ? 'dilewati_mode_off' : 'antri',
            'mode_kirim'    => $mode,
            'jadwal_kirim'  => date('Y-m-d H:i:s', $schedTs),
        ]);
        $id = (int)$this->db->insert_id();
        if ($mode !== 'app_only') {
            $this->triggerBackgroundWaWorker();
        }
        return $id;
    }

    public function enqueueStudentEventWa($student, $event, array $vars = [], $refId = null)
    {
        $policy = $this->getGlobalPolicy();
        $toggle = [
            'masuk_tepat' => 'notif_ortu_masuk', 'masuk_telat' => 'notif_ortu_masuk',
            'izin_pulang' => 'notif_ortu_izin_pulang', 'pulang' => 'notif_ortu_pulang',
            'bolos_kbm' => 'notif_ortu_bolos', 'cutoff_alfa' => null,
        ];
        $tplField = [
            'masuk_tepat' => 'tpl_masuk_tepat', 'masuk_telat' => 'tpl_masuk_telat', 'izin_pulang' => 'tpl_izin_pulang',
            'pulang' => 'tpl_pulang', 'cutoff_alfa' => 'tpl_cutoff_alfa', 'bolos_kbm' => 'tpl_bolos_kbm',
        ];
        if (!isset($tplField[$event])) {
            return 0;
        }
        if (!empty($toggle[$event]) && $policy && (int)$policy->{$toggle[$event]} !== 1) {
            return 0;
        }
        $setting = $this->db->get('setting')->row();
        $ts = isset($vars['ts']) ? (int)$vars['ts'] : time();

        // ---- FCM push ke orang tua (non-fatal, orthogonal terhadap WA template) ----
        // Dipanggil sebelum guard WA template agar FCM tetap berjalan meski template WA kosong.
        $this->dispatchPresensiEventFcm($student, $event, $toggle, $policy, $setting, $ts, $vars);

        $cfg = $this->getWaConfig();
        $tpl = $cfg ? (string)$cfg->{$tplField[$event]} : '';
        if ($tpl === '') {
            return 0;
        }
        $map = [
            '{nama}' => $student->nama, '{nis}' => $student->nis, '{kelas}' => $student->nama_kelas ?: '-',
            '{sekolah}' => $setting && $setting->sekolah ? $setting->sekolah : 'madrasah',
            '{hari_tanggal}' => $this->formatHariTanggal($ts), '{jam}' => date('H:i', $ts),
            '{menit}' => (string)($vars['menit'] ?? 0), '{alasan}' => (string)($vars['alasan'] ?? '-'),
            '{penjemput}' => (string)($vars['penjemput'] ?? '-'),
        ];
        $pesan = strtr($tpl, $map);
        $n = 0;
        foreach ($this->getStudentWaRecipients($student->id_siswa) as $r) {
            $this->enqueueWa($r['phone'], $r['name'], $pesan, 'presensi_' . $event, $student->id_siswa, null, $refId);
            $n++;
        }

        return $n;
    }

    /**
     * Kirim FCM push notification ke orang tua untuk event presensi.
     * Fail-graceful: error log saja, tidak gagalkan pencatatan presensi.
     */
    private function dispatchPresensiEventFcm($student, string $event, array $toggle, $policy, $setting, int $ts, array $vars): void
    {
        try {
            $CI = get_instance();
            if ($CI === null) {
                return;
            }
            $CI->load->library('fcm_push_service');

            $namaSekolah = ($setting && !empty($setting->sekolah)) ? $setting->sekolah : 'Sekolah';
            $nama        = $student->nama;
            $jam         = date('H:i', $ts);
            $menit       = (string)($vars['menit'] ?? 0);
            $mapel       = (string)($vars['mapel'] ?? '-');

            $fcmBodies = [
                'masuk_tepat'  => "Ananda {$nama} telah tiba di sekolah pukul {$jam} WIB \xe2\x9c\x93",
                'masuk_telat'  => "Ananda {$nama} terlambat {$menit} menit (tiba pukul {$jam} WIB)",
                'pulang'       => "Ananda {$nama} telah meninggalkan sekolah pukul {$jam} WIB",
                'izin_pulang'  => "Ananda {$nama} izin pulang lebih awal pukul {$jam} WIB",
                'cutoff_alfa'  => "Ananda {$nama} belum tercatat hadir hingga pukul {$jam} WIB",
                'bolos_kbm'    => "Ananda {$nama} tidak hadir di jam pelajaran {$mapel}",
            ];

            if (!isset($fcmBodies[$event])) {
                return;
            }

            // Ikuti toggle yang sama dengan WA; cutoff_alfa tidak punya toggle (selalu kirim jika ada token)
            if (!empty($toggle[$event]) && $policy && (int)$policy->{$toggle[$event]} !== 1) {
                return;
            }

            $fcmBody = $fcmBodies[$event];
            $fcmData = [
                'type'      => 'presensi',
                'event'     => $event,
                'id_siswa'  => (string)(int)$student->id_siswa,
            ];

            // Ambil user_id orang tua dari parent_siswa
            $parentRows = $this->db->select('ps.user_id')
                ->from('parent_siswa ps')
                ->where('ps.id_siswa', (int)$student->id_siswa)
                ->order_by('ps.is_primary', 'DESC')
                ->get()->result();

            foreach ($parentRows as $p) {
                $userId = (int)$p->user_id;
                if ($userId <= 0) {
                    continue;
                }
                $tokens = $CI->fcm_push_service->getTokensForUser($userId, 'orangtua');
                if (empty($tokens)) {
                    continue;
                }
                $CI->fcm_push_service->send($tokens, $namaSekolah, $fcmBody, $fcmData);
            }
        } catch (\Throwable $e) {
            error_log('Presensi_model::dispatchPresensiEventFcm warning: ' . $e->getMessage());
        }
    }

    /**
     * Kirim FCM push notification ke wali kelas saat kelas kosong.
     * Fail-graceful: error log saja, tidak gagalkan operasi.
     */
    public function dispatchGuruKelasKosongFcm($idGuru, string $namaKelas, string $jam, $policy, $setting): void
    {
        try {
            if ($policy && (int)$policy->notif_guru_kelas_kosong !== 1) {
                return;
            }
            $CI = get_instance();
            if ($CI === null) {
                return;
            }
            $CI->load->library('fcm_push_service');

            $namaSekolah = ($setting && !empty($setting->sekolah)) ? $setting->sekolah : 'Sekolah';

            // Ambil id_user guru dari master_guru
            $guruRow = $this->db->select('id_user')->get_where('master_guru', ['id_guru' => (int)$idGuru])->row();
            if (!$guruRow || (int)$guruRow->id_user <= 0) {
                return;
            }
            $guruUserId = (int)$guruRow->id_user;
            $tokens = $CI->fcm_push_service->getTokensForUser($guruUserId, 'guru');
            if (empty($tokens)) {
                return;
            }
            $body = "Kelas {$namaKelas} kosong pada jam {$jam}";
            $CI->fcm_push_service->send($tokens, $namaSekolah, $body, [
                'type'       => 'kelas_kosong',
                'id_guru'    => (string)(int)$idGuru,
                'nama_kelas' => $namaKelas,
            ]);
        } catch (\Throwable $e) {
            error_log('Presensi_model::dispatchGuruKelasKosongFcm warning: ' . $e->getMessage());
        }
    }

    // ================================================== FASE 2 — GATE ENGINE

    public function processGateScan(array $in)
    {
        $idTp  = (int)($in['id_tp'] ?? 0);
        $idSmt = (int)($in['id_smt'] ?? 0);
        $jenis = in_array(($in['jenis'] ?? 'masuk'), ['masuk', 'izin_pulang', 'pulang'], true) ? $in['jenis'] : 'masuk';
        $now   = !empty($in['override_time']) ? $in['override_time'] : date('Y-m-d H:i:s');
        $ts    = strtotime($now);
        $tanggal = date('Y-m-d', $ts);
        $jamNow  = date('H:i:s', $ts);

        $student = null;
        if (!empty($in['id_siswa'])) {
            $rows = $this->getStudentsForCards($idTp, $idSmt, null, (int)$in['id_siswa']);
            $student = $rows ? $rows[0] : null;
        } elseif (!empty($in['raw_code'])) {
            $student = $this->resolveStudentFromScan($in['raw_code'], $idTp, $idSmt);
        }
        if (!$student) {
            return ['status' => false, 'code' => 'not_found', 'message' => 'Kartu / data siswa tidak dikenali.'];
        }

        $missing = $this->db->where(['id_siswa' => (int)$student->id_siswa, 'status' => 'active'])->order_by('id','DESC')->limit(1)->get('missing_home_reports')->row();
        $holdAlert = null;
        if ($missing) {
            $holdAlert = [
                'security_hold_alert' => true,
                'message' => 'PERHATIAN KHUSUS: SISWA DILAPORKAN BELUM PULANG KE RUMAH — TAHAN DI POS PIKET & HUBUNGI GURU BK',
                'report_id' => (int)$missing->id,
            ];
            $this->db->insert('safety_support_tickets', [
                'id_siswa' => (int)$student->id_siswa, 'ticket_type' => 'missing_home_hold',
                'source_ref_id' => (int)$missing->id, 'status' => 'open',
                'note' => 'Siswa tiba di gerbang saat laporan belum pulang aktif.',
            ]);
            $parents = $this->db->select('u.phone,u.first_name,u.last_name')->from('parent_siswa ps')->join('users u','u.id=ps.user_id','inner')->where('ps.id_siswa',(int)$student->id_siswa)->get()->result();
            foreach ($parents as $p) {
                if (!empty($p->phone)) $this->db->insert('wa_outbox', [
                    'tujuan'=>$p->phone,'nama_penerima'=>trim(($p->first_name??'').' '.($p->last_name??'')),
                    'pesan'=>"Anak {$student->nama} baru saja tiba di gerbang sekolah dan sedang didampingi petugas piket & Guru BK.",
                    'jenis'=>'hold_alert_prioritas','id_siswa'=>(int)$student->id_siswa,'ref_id'=>(int)$missing->id,'status'=>'antri',
                    'jadwal_kirim'=>$now,
                ]);
            }
        }

        $this->db->insert('safety_location_events', [
            'id_siswa' => (int)$student->id_siswa,
            'event_type' => $jenis === 'pulang' ? 'gate_out' : 'gate_in',
            'created_by_user_id' => !empty($in['petugas_user_id']) ? (int)$in['petugas_user_id'] : null,
        ]);

        $dayCfg = $this->getDayConfig($tanggal);
        $cooldown = (int)$dayCfg->cooldown_menit;
        $existing = $this->db->where(['id_siswa' => $student->id_siswa, 'tanggal' => $tanggal, 'jenis' => $jenis])->order_by('id', 'DESC')->limit(1)->get('presensi_gerbang')->row();
        if ($existing) {
            $dup = false;
            if ($jenis === 'masuk' || $jenis === 'pulang') {
                $dup = true;
            } elseif ($jenis === 'izin_pulang' && ($ts - strtotime($existing->waktu)) < $cooldown * 60) {
                $dup = true;
            }
            if ($dup) {
                return [
                    'status' => true, 'code' => 'duplicate', 'student' => $student, 'jenis' => $jenis,
                    'row_status' => $existing->status, 'waktu_hm' => date('H:i', strtotime($existing->waktu)),
                    'message' => 'Siswa sudah presensi ' . str_replace('_', ' ', $jenis) . ' pukul ' . date('H:i', strtotime($existing->waktu)) . ' WIB.',
                    'security_hold_alert' => $missing ? true : false,
                    'security_hold_message' => $holdAlert['message'] ?? null,
                ];
            }
        }

        $menitTelat = 0;
        $rowStatus = 'tepat_waktu';
        $event = 'masuk_tepat';
        $disiplinId = null;
        $statusIzin = $in['status_izin'] ?? 'izin_sakit';
        if ($jenis === 'masuk') {
            if ($jamNow <= $dayCfg->batas_tepat_waktu) {
                $rowStatus = 'tepat_waktu';
            } else {
                $rowStatus = 'terlambat';
                $event = 'masuk_telat';
                $menitTelat = max(1, (int)floor((strtotime($tanggal . ' ' . $jamNow) - strtotime($tanggal . ' ' . $dayCfg->batas_tepat_waktu)) / 60));
                if ((int)$dayCfg->auto_poin_terlambat === 1) {
                    $disiplinId = $this->recordDisiplin($student, $tanggal, $idTp, $idSmt, 'PLG-01', 'Terlambat presensi gerbang pukul ' . substr($jamNow, 0, 5) . " WIB (terlambat {$menitTelat} menit).", (int)($in['petugas_user_id'] ?? 0));
                }
            }
        } elseif ($jenis === 'izin_pulang') {
            $rowStatus = in_array($statusIzin, ['izin_sakit', 'izin_keluarga', 'dispensasi'], true) ? $statusIzin : 'izin_sakit';
            $event = 'izin_pulang';
        } else {
            $rowStatus = 'pulang_resmi';
            $event = 'pulang';
        }

        $metode = in_array(($in['metode'] ?? 'qr_scan'), ['qr_scan', 'barcode_scan', 'manual_piket'], true) ? $in['metode'] : 'qr_scan';
        $this->db->insert('presensi_gerbang', [
            'id_tp' => $idTp, 'id_smt' => $idSmt, 'id_siswa' => $student->id_siswa, 'id_kelas' => $student->id_kelas ?: null,
            'tanggal' => $tanggal, 'jenis' => $jenis, 'waktu' => $now, 'status' => $rowStatus, 'menit_telat' => $menitTelat,
            'metode' => $metode, 'alasan' => $in['alasan'] ?? null, 'penjemput' => $in['penjemput'] ?? null,
            'petugas_user_id' => !empty($in['petugas_user_id']) ? (int)$in['petugas_user_id'] : null,
            'device' => isset($in['device']) ? substr($in['device'], 0, 120) : null, 'disiplin_catatan_id' => $disiplinId,
        ]);
        $idLog = (int)$this->db->insert_id();

        $queued = $this->enqueueStudentEventWa($student, $event, ['menit' => $menitTelat, 'alasan' => $in['alasan'] ?? '-', 'penjemput' => $in['penjemput'] ?? '-', 'ts' => $ts], $idLog);
        if ($queued > 0) {
            $this->db->where('id', $idLog)->update('presensi_gerbang', ['wa_queued' => 1]);
        }

        $label = ['tepat_waktu' => 'Tepat Waktu', 'terlambat' => "Terlambat {$menitTelat} menit", 'pulang_resmi' => 'Pulang', 'izin_sakit' => 'Izin Pulang (Sakit)', 'izin_keluarga' => 'Izin Pulang (Keluarga)', 'dispensasi' => 'Izin Pulang (Dispensasi)'];
        return [
            'status' => true, 'code' => 'recorded', 'id_log' => $idLog, 'student' => $student, 'jenis' => $jenis,
            'row_status' => $rowStatus, 'waktu_hm' => date('H:i', $ts), 'menit_telat' => $menitTelat,
            'disiplin_recorded' => $disiplinId ? true : false, 'wa_queued_count' => $queued,
            'message' => ($label[$rowStatus] ?? $rowStatus) . ' — ' . date('H:i', $ts) . ' WIB',
            'security_hold_alert' => $missing ? true : false,
            'security_hold_message' => $holdAlert['message'] ?? null,
        ];
    }

    private function recordDisiplin($student, $tanggal, $idTp, $idSmt, $kode, $kronologi, $userId)
    {
        $kat = $this->db->get_where('disiplin_kategori', ['kode' => $kode, 'aktif' => 1])->row();
        if (!$kat) {
            return null;
        }
        $dup = $this->db->get_where('disiplin_catatan', ['id_siswa' => $student->id_siswa, 'tanggal' => $tanggal, 'id_kategori' => $kat->id])->row();
        if ($dup) {
            return null;
        }
        $this->db->insert('disiplin_catatan', [
            'id_siswa' => $student->id_siswa, 'id_kelas' => $student->id_kelas ?: null, 'id_tp' => $idTp, 'id_smt' => $idSmt,
            'id_kategori' => $kat->id, 'jenis' => 'pelanggaran', 'poin' => (int)$kat->poin, 'tanggal' => $tanggal,
            'kronologi' => $kronologi, 'pelapor_user_id' => $userId ?: 1, 'status' => 'baru', 'tampil_ke_ortu' => 1,
        ]);
        return (int)$this->db->insert_id();
    }

    public function getDefaultScanModeNow()
    {
        $cfg = $this->getDayConfig(date('Y-m-d'));
        return date('H:i:s') >= $cfg->jam_mulai_pulang ? 'pulang' : 'masuk';
    }

    public function getTodayGateStats($idTp, $idSmt, $tanggal)
    {
        $tanggal = $this->db->escape($tanggal);
        $total = (int)$this->db->where(['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt])->count_all_results('kelas_siswa');
        $q = $this->db->query("SELECT
            SUM(jenis='masuk' AND status='tepat_waktu') AS hadir_tepat,
            SUM(jenis='masuk' AND status='terlambat') AS hadir_telat,
            SUM(jenis='masuk' AND status IN ('izin_sakit','izin_keluarga','dispensasi')) AS izin_sakit,
            SUM(jenis='izin_pulang') AS izin_pulang,
            SUM(jenis='pulang') AS sudah_pulang,
            SUM(jenis='alfa_cutoff') AS tanpa_keterangan
            FROM presensi_gerbang WHERE tanggal = {$tanggal}")->row_array();
        $scanned = (int)$this->db->query("SELECT COUNT(DISTINCT id_siswa) c FROM presensi_gerbang WHERE tanggal = {$tanggal} AND jenis IN ('masuk','alfa_cutoff')")->row()->c;
        $out = ['total_siswa' => $total];
        foreach (['hadir_tepat', 'hadir_telat', 'izin_sakit', 'izin_pulang', 'sudah_pulang', 'tanpa_keterangan'] as $k) {
            $out[$k] = (int)($q[$k] ?? 0);
        }
        $out['belum_scan'] = max(0, $total - $scanned);
        return $out;
    }

    public function getRecentGateLogs($tanggal, $limit = 50, $idKelas = null)
    {
        $this->db->select('g.*, ms.nama, ms.nis, mk.nama_kelas');
        $this->db->from('presensi_gerbang g');
        $this->db->join('master_siswa ms', 'ms.id_siswa = g.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = g.id_kelas', 'left');
        $this->db->where('g.tanggal', $tanggal);
        if ($idKelas) {
            $this->db->where('g.id_kelas', (int)$idKelas);
        }
        return $this->db->order_by('g.waktu', 'DESC')->order_by('g.id', 'DESC')->limit((int)$limit)->get()->result();
    }

    public function getUnscannedStudents($idTp, $idSmt, $tanggal, $idKelas = null)
    {
        $this->db->select('ms.id_siswa, ms.nis, ms.nama, ks.id_kelas, mk.nama_kelas');
        $this->db->from('kelas_siswa ks');
        $this->db->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        $this->db->where('ks.id_tp', (int)$idTp)->where('ks.id_smt', (int)$idSmt);
        $this->db->where("NOT EXISTS (SELECT 1 FROM presensi_gerbang g WHERE g.id_siswa = ks.id_siswa AND g.tanggal = " . $this->db->escape($tanggal) . " AND g.jenis IN ('masuk','alfa_cutoff'))", null, false);
        if ($idKelas) {
            $this->db->where('ks.id_kelas', (int)$idKelas);
        }
        $rows = $this->db->order_by('mk.nama_kelas', 'ASC')->order_by('ms.nama', 'ASC')->get()->result();

        $izin = [];
        foreach ($this->db->where('tanggal_mulai <=', $tanggal)->where('tanggal_selesai >=', $tanggal)->where_in('status_persetujuan', ['menunggu', 'disetujui'])->get('presensi_izin_ortu')->result() as $z) {
            $izin[(int)$z->id_siswa] = $z;
        }
        foreach ($rows as $r) {
            $r->izin_ortu = $izin[(int)$r->id_siswa] ?? null;
            $r->punya_wa = count($this->getStudentWaRecipients($r->id_siswa)) > 0;
        }
        return $rows;
    }

    public function confirmCutOffAlfa(array $siswaIds, $idTp, $idSmt, $petugasUserId, $queueWa = true)
    {
        $tanggal = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $n = 0; $wa = 0;
        foreach (array_unique(array_map('intval', $siswaIds)) as $id) {
            if ($id <= 0) continue;
            $dup = $this->db->where(['id_siswa' => $id, 'tanggal' => $tanggal])->where_in('jenis', ['masuk', 'alfa_cutoff'])->count_all_results('presensi_gerbang');
            if ($dup) continue;
            $rows = $this->getStudentsForCards($idTp, $idSmt, null, $id);
            if (!$rows) continue;
            $st = $rows[0];
            $this->db->insert('presensi_gerbang', [
                'id_tp' => $idTp, 'id_smt' => $idSmt, 'id_siswa' => $id, 'id_kelas' => $st->id_kelas ?: null, 'tanggal' => $tanggal,
                'jenis' => 'alfa_cutoff', 'waktu' => $now, 'status' => 'tanpa_keterangan', 'metode' => 'manual_piket',
                'alasan' => 'Belum presensi sampai batas cut-off', 'petugas_user_id' => $petugasUserId ?: null,
            ]);
            $logId = (int)$this->db->insert_id();
            $n++;
            if ($queueWa) {
                $q = $this->enqueueStudentEventWa($st, 'cutoff_alfa', ['ts' => time()], $logId);
                if ($q > 0) {
                    $wa += $q;
                    $this->db->where('id', $logId)->update('presensi_gerbang', ['wa_queued' => 1]);
                }
            }
        }
        return ['marked' => $n, 'wa_queued' => $wa];
    }

    public function recordManualStatusPiket($idSiswa, $statusIzin, $alasan, $idTp, $idSmt, $petugasUserId, $tanggal)
    {
        $statusIzin = in_array($statusIzin, ['izin_sakit', 'izin_keluarga', 'dispensasi'], true) ? $statusIzin : 'izin_sakit';
        $dup = $this->db->where(['id_siswa' => (int)$idSiswa, 'tanggal' => $tanggal, 'jenis' => 'masuk'])->count_all_results('presensi_gerbang');
        if ($dup) return false;
        $rows = $this->getStudentsForCards($idTp, $idSmt, null, (int)$idSiswa);
        if (!$rows) return false;
        $this->db->insert('presensi_gerbang', [
            'id_tp' => $idTp, 'id_smt' => $idSmt, 'id_siswa' => (int)$idSiswa, 'id_kelas' => $rows[0]->id_kelas ?: null, 'tanggal' => $tanggal,
            'jenis' => 'masuk', 'waktu' => $tanggal . ' ' . date('H:i:s'), 'status' => $statusIzin, 'metode' => 'manual_piket',
            'alasan' => $alasan, 'petugas_user_id' => $petugasUserId ?: null,
        ]);
        return true;
    }

    public function getGateLogDetail($id)
    {
        return $this->db->select('g.*, ms.nama, ms.nis, ms.nisn, mk.nama_kelas, u.first_name AS petugas_nama')
            ->from('presensi_gerbang g')
            ->join('master_siswa ms', 'ms.id_siswa = g.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = g.id_kelas', 'left')
            ->join('users u', 'u.id = g.petugas_user_id', 'left')
            ->where('g.id', (int)$id)->get()->row();
    }

    // ============================================ FASE 2 — IZIN ORANG TUA

    public function submitIzinOrtu(array $d)
    {
        $auto = !empty($d['auto_approve']);
        $this->db->insert('presensi_izin_ortu', [
            'id_tp' => $d['id_tp'] ?? null, 'id_smt' => $d['id_smt'] ?? null, 'id_siswa' => (int)$d['id_siswa'], 'id_kelas' => $d['id_kelas'] ?? null,
            'tanggal_mulai' => $d['tanggal_mulai'], 'tanggal_selesai' => $d['tanggal_selesai'],
            'jenis_izin' => in_array(($d['jenis_izin'] ?? 'sakit'), ['sakit', 'izin_keluarga', 'dispensasi'], true) ? $d['jenis_izin'] : 'sakit',
            'keterangan' => $d['keterangan'] ?? null, 'lampiran_foto' => $d['lampiran_foto'] ?? null,
            'diajukan_oleh_user_id' => $d['diajukan_oleh_user_id'] ?? null,
            'status_persetujuan' => $auto ? 'disetujui' : 'menunggu',
            'disetujui_oleh_user_id' => $auto ? ($d['diajukan_oleh_user_id'] ?? null) : null,
            'disetujui_at' => $auto ? date('Y-m-d H:i:s') : null,
        ]);
        $id = (int)$this->db->insert_id();
        if ($auto) {
            $this->syncIzinToGate($this->db->get_where('presensi_izin_ortu', ['id' => $id])->row());
        }
        return $id;
    }

    public function getIzinOrtuList($idTp, $idSmt, $status = null, $idKelas = null, $idSiswa = null)
    {
        $this->db->select('z.*, ms.nama, ms.nis, mk.nama_kelas, u.first_name AS pengaju_nama');
        $this->db->from('presensi_izin_ortu z');
        $this->db->join('master_siswa ms', 'ms.id_siswa = z.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = z.id_kelas', 'left');
        $this->db->join('users u', 'u.id = z.diajukan_oleh_user_id', 'left');
        if ($status) $this->db->where('z.status_persetujuan', $status);
        if ($idKelas) $this->db->where('z.id_kelas', (int)$idKelas);
        if ($idSiswa) $this->db->where('z.id_siswa', (int)$idSiswa);
        return $this->db->order_by('z.id', 'DESC')->limit(200)->get()->result();
    }

    public function reviewIzinOrtu($id, $keputusan, $catatan, $userId)
    {
        $izin = $this->db->get_where('presensi_izin_ortu', ['id' => (int)$id])->row();
        if (!$izin || !in_array($keputusan, ['disetujui', 'ditolak'], true)) return false;
        $this->db->where('id', (int)$id)->update('presensi_izin_ortu', [
            'status_persetujuan' => $keputusan, 'disetujui_oleh_user_id' => $userId, 'disetujui_at' => date('Y-m-d H:i:s'), 'catatan_petugas' => $catatan,
        ]);
        if ($keputusan === 'disetujui') {
            $this->syncIzinToGate($izin);
        }
        return true;
    }

    private function syncIzinToGate($izin)
    {
        if (!$izin) return 0;
        $map = ['sakit' => 'izin_sakit', 'izin_keluarga' => 'izin_keluarga', 'dispensasi' => 'dispensasi'];
        $n = 0;
        $start = strtotime($izin->tanggal_mulai);
        $end = strtotime($izin->tanggal_selesai);
        for ($d = $start, $i = 0; $d <= $end && $i < 14; $d = strtotime('+1 day', $d), $i++) {
            $tgl = date('Y-m-d', $d);
            $cfg = $this->db->get_where('presensi_config', ['hari_ke' => (int)date('N', $d)])->row();
            if (!$cfg || !(int)$cfg->is_aktif) continue;
            $dup = $this->db->where(['id_siswa' => (int)$izin->id_siswa, 'tanggal' => $tgl])->where_in('jenis', ['masuk'])->count_all_results('presensi_gerbang');
            if ($dup) continue;
            $this->db->insert('presensi_gerbang', [
                'id_tp' => $izin->id_tp, 'id_smt' => $izin->id_smt, 'id_siswa' => $izin->id_siswa, 'id_kelas' => $izin->id_kelas,
                'tanggal' => $tgl, 'jenis' => 'masuk', 'waktu' => $tgl . ' 00:00:00', 'status' => $map[$izin->jenis_izin] ?? 'izin_sakit',
                'metode' => 'izin_ortu', 'alasan' => $izin->keterangan,
            ]);
            $n++;
        }
        return $n;
    }

    // ============================================ FASE 2 — NOS PARENT QUERIES

    public function getChildTodayGateStatus($idSiswa, $tanggal = null)
    {
        $tanggal = $tanggal ?: date('Y-m-d');
        $get = function ($jenis) use ($idSiswa, $tanggal) {
            return $this->db->where(['id_siswa' => (int)$idSiswa, 'tanggal' => $tanggal, 'jenis' => $jenis])->order_by('id', 'DESC')->limit(1)->get('presensi_gerbang')->row();
        };
        $masuk = $get('masuk'); $izinPulang = $get('izin_pulang'); $pulang = $get('pulang'); $alfa = $get('alfa_cutoff');
        $izin = $this->db->where('id_siswa', (int)$idSiswa)->where('tanggal_mulai <=', $tanggal)->where('tanggal_selesai >=', $tanggal)->where_in('status_persetujuan', ['menunggu', 'disetujui'])->order_by('id', 'DESC')->limit(1)->get('presensi_izin_ortu')->row();

        $bolosKbm = $this->db->select('ks.*, j.jam_ke, mm.nama_mapel')
            ->from('presensi_kbm_siswa ks')
            ->join('presensi_kbm_jurnal j', 'j.id = ks.id_jurnal', 'inner')
            ->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->where(['ks.id_siswa' => (int)$idSiswa, 'ks.tanggal' => $tanggal, 'ks.status' => 'bolos', 'ks.verifikasi_piket' => 'terkonfirmasi_kabur'])
            ->order_by('ks.id', 'DESC')->limit(1)->get()->row();

        $headline = 'Belum Tercatat Scan'; $badge = 'secondary'; $sub = 'Belum ada presensi gerbang hari ini.';
        if ($bolosKbm) {
            $headline = 'Peringatan: Meninggalkan KBM Tanpa Izin';
            $badge = 'danger';
            $sub = 'Tercatat tidak berada di kelas pada Jam ke-' . (int)$bolosKbm->jam_ke . ($bolosKbm->nama_mapel ? ' (' . $bolosKbm->nama_mapel . ')' : '') . ' tanpa izin Guru Piket.';
        } elseif ($pulang) {
            $headline = 'Sudah Pulang'; $badge = 'primary'; $sub = 'Presensi pulang pukul ' . date('H:i', strtotime($pulang->waktu)) . ' WIB.';
        } elseif ($izinPulang) {
            $headline = 'Izin Pulang Cepat'; $badge = 'info'; $sub = 'Pulang pukul ' . date('H:i', strtotime($izinPulang->waktu)) . ' WIB' . ($izinPulang->alasan ? ' — ' . $izinPulang->alasan : '') . '.';
        } elseif ($masuk && $masuk->status === 'tepat_waktu') {
            $headline = 'Hadir Tepat Waktu'; $badge = 'success'; $sub = 'Tiba di madrasah pukul ' . date('H:i', strtotime($masuk->waktu)) . ' WIB.';
        } elseif ($masuk && $masuk->status === 'terlambat') {
            $headline = 'Hadir Terlambat'; $badge = 'warning'; $sub = 'Tiba pukul ' . date('H:i', strtotime($masuk->waktu)) . ' WIB (terlambat ' . (int)$masuk->menit_telat . ' menit).';
        } elseif ($masuk) {
            $headline = $masuk->status === 'izin_sakit' ? 'Izin / Sakit' : 'Izin'; $badge = 'info'; $sub = $masuk->alasan ?: 'Izin tercatat.';
        } elseif ($alfa) {
            $headline = 'Belum Hadir (Tanpa Keterangan)'; $badge = 'danger'; $sub = 'Belum ada presensi hingga batas cut-off. Hubungi Wali Kelas bila berhalangan.';
        } elseif ($izin) {
            $headline = $izin->status_persetujuan === 'menunggu' ? 'Izin Menunggu Persetujuan' : 'Izin Disetujui'; $badge = 'info'; $sub = 'Pengajuan izin untuk hari ini.';
        }
        return ['tanggal' => $tanggal, 'masuk' => $masuk, 'izin_pulang' => $izinPulang, 'pulang' => $pulang, 'alfa' => $alfa, 'izin_ortu' => $izin, 'headline' => $headline, 'badge_class' => $badge, 'subtext' => $sub];
    }

    public function getChildGateHistory($idSiswa, $limit = 60)
    {
        return $this->db->where('id_siswa', (int)$idSiswa)->order_by('tanggal', 'DESC')->order_by('waktu', 'DESC')->limit((int)$limit)->get('presensi_gerbang')->result();
    }

    public function getChildMonthlyGateSummary($idSiswa, $ym = null)
    {
        $ym = $ym ?: date('Y-m');
        $row = $this->db->query("SELECT
            SUM(jenis='masuk' AND status='tepat_waktu') AS tepat_waktu,
            SUM(jenis='masuk' AND status='terlambat') AS terlambat,
            SUM(jenis='masuk' AND status IN ('izin_sakit','izin_keluarga','dispensasi')) AS izin_sakit,
            SUM(jenis='izin_pulang') AS izin_pulang,
            SUM(jenis='alfa_cutoff') AS tanpa_keterangan
            FROM presensi_gerbang WHERE id_siswa = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?", [(int)$idSiswa, $ym])->row_array();
        $out = [];
        foreach (['tepat_waktu', 'terlambat', 'izin_sakit', 'izin_pulang', 'tanpa_keterangan'] as $k) {
            $out[$k] = (int)($row[$k] ?? 0);
        }
        return $out;
    }

    // =========================================== FASE 3 — SCHEDULE & TEACHERS

    public function getAllTeachers()
    {
        return $this->db->select('id_guru, id_user, nip, nama_guru, kode_guru, no_hp')
            ->from('master_guru')
            ->order_by('nama_guru', 'ASC')
            ->get()->result();
    }

    public function getTeacherMapelKelasMatrix($idTp, $idSmt)
    {
        $rows = $this->db->select('jg.id_guru, jg.mapel_kelas, mg.nama_guru, mg.no_hp')
            ->from('jabatan_guru jg')
            ->join('master_guru mg', 'mg.id_guru = jg.id_guru', 'inner')
            ->where(['jg.id_tp' => (int)$idTp, 'jg.id_smt' => (int)$idSmt])
            ->get()->result();

        $matrix = [];
        foreach ($rows as $r) {
            if (empty($r->mapel_kelas)) continue;
            $arr = @unserialize($r->mapel_kelas);
            if (!is_array($arr)) continue;
            foreach ($arr as $m) {
                $idMapel = (int)($m['id_mapel'] ?? 0);
                if ($idMapel <= 0 || empty($m['kelas_mapel']) || !is_array($m['kelas_mapel'])) continue;
                foreach ($m['kelas_mapel'] as $km) {
                    $idKelas = (int)($km['kelas'] ?? 0);
                    if ($idKelas > 0) {
                        $matrix[$idKelas . '_' . $idMapel] = [
                            'id_guru'   => (int)$r->id_guru,
                            'nama_guru' => $r->nama_guru,
                            'no_hp'     => $r->no_hp,
                        ];
                    }
                }
            }
        }
        return $matrix;
    }

    public function getClassKbmTimeSlots($idTp, $idSmt, $idKelas = null)
    {
        $this->db->where(['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt]);
        if ($idKelas) {
            $this->db->where('id_kelas', (int)$idKelas);
        }
        $kbm = $this->db->limit(1)->get('kelas_jadwal_kbm')->row();
        $jamMulai = ($kbm && !empty($kbm->kbm_jam_mulai)) ? $kbm->kbm_jam_mulai : '07:15';
        $durasi   = ($kbm && (int)$kbm->kbm_jam_pel > 0) ? (int)$kbm->kbm_jam_pel : 45;
        $jmlJam   = ($kbm && (int)$kbm->kbm_jml_mapel_hari > 0) ? (int)$kbm->kbm_jml_mapel_hari : 8;
        $breaks   = [];
        if ($kbm && !empty($kbm->istirahat)) {
            $ist = @unserialize($kbm->istirahat);
            if (is_array($ist)) {
                foreach ($ist as $b) {
                    $afterJam = (int)($b['ist'] ?? 0);
                    $durBreak = (int)($b['dur'] ?? 0);
                    if ($afterJam > 0 && $durBreak > 0) {
                        $breaks[$afterJam] = $durBreak;
                    }
                }
            }
        }

        $slots = [];
        $cursor = strtotime('2026-01-01 ' . $jamMulai . ':00');
        for ($j = 1; $j <= $jmlJam; $j++) {
            if (isset($breaks[$j])) {
                $cursor += $breaks[$j] * 60;
            }
            $startStr = date('H:i', $cursor);
            $cursor  += $durasi * 60;
            $endStr   = date('H:i', $cursor);
            $slots[$j] = [
                'jam_ke'  => $j,
                'mulai'   => $startStr,
                'selesai' => $endStr,
                'label'   => "Jam ke-{$j} ({$startStr} - {$endStr})",
            ];
        }
        return $slots;
    }

    public function getCurrentJamKeNow($idTp, $idSmt)
    {
        $slots = $this->getClassKbmTimeSlots($idTp, $idSmt);
        $nowHm = date('H:i');
        foreach ($slots as $j => $s) {
            if ($nowHm >= $s['mulai'] && $nowHm <= $s['selesai']) {
                return (int)$j;
            }
        }
        if (!empty($slots)) {
            $first = reset($slots);
            $last  = end($slots);
            if ($nowHm < $first['mulai']) return 1;
            if ($nowHm > $last['selesai']) return 2; // default jam ke-2 untuk demo/sore
        }
        return 1;
    }

    public function getSchedulesForDay($idTp, $idSmt, $idHari, $idKelas = null, $idGuru = null)
    {
        $matrix = $this->getTeacherMapelKelasMatrix($idTp, $idSmt);
        $slots  = $this->getClassKbmTimeSlots($idTp, $idSmt, $idKelas);

        $this->db->select('kjm.id_jadwal, kjm.id_kelas, kjm.id_hari, kjm.jam_ke, kjm.id_mapel, mk.nama_kelas, mm.nama_mapel, mm.kode AS kode_mapel');
        $this->db->from('kelas_jadwal_mapel kjm');
        $this->db->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'inner');
        $this->db->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left');
        $this->db->where(['kjm.id_tp' => (int)$idTp, 'kjm.id_smt' => (int)$idSmt, 'kjm.id_hari' => (int)$idHari]);
        $this->db->where('kjm.id_mapel >', 0);
        if ($idKelas) {
            $this->db->where('kjm.id_kelas', (int)$idKelas);
        }
        $this->db->order_by('mk.nama_kelas', 'ASC')->order_by('kjm.jam_ke', 'ASC');
        $rows = $this->db->get()->result();

        $out = [];
        foreach ($rows as $r) {
            $key = (int)$r->id_kelas . '_' . (int)$r->id_mapel;
            $g   = $matrix[$key] ?? ['id_guru' => 0, 'nama_guru' => 'Belum Ditentukan', 'no_hp' => ''];
            if ($idGuru && (int)$g['id_guru'] !== (int)$idGuru) {
                continue;
            }
            $sl = $slots[(int)$r->jam_ke] ?? ['mulai' => '07:15', 'selesai' => '08:00', 'label' => 'Jam ke-' . $r->jam_ke];
            $r->id_guru        = (int)$g['id_guru'];
            $r->nama_guru      = $g['nama_guru'];
            $r->no_hp_guru     = $g['no_hp'];
            $r->jadwal_mulai   = $sl['mulai'];
            $r->jadwal_selesai = $sl['selesai'];
            $out[] = $r;
        }
        return $out;
    }

    // ===================================== FASE 3 — DOUBLE-LOCK CLASS CHECKIN

    public function resolveClassQrScan($rawQr, $idTp, $idSmt)
    {
        $this->ensureClassTokens($idTp, $idSmt);
        $raw = trim((string)$rawQr);
        if ($raw === '') return null;

        $idKelas = null;
        $token   = null;
        if (stripos($raw, 'NOS-K|') === 0) {
            $p = explode('|', $raw);
            if (count($p) !== 3) return null;
            $idKelas = (int)$p[1];
            $token   = strtoupper(trim($p[2]));
        } else {
            $token = strtoupper($raw);
        }

        $this->db->select('t.id_kelas, t.token, mk.nama_kelas');
        $this->db->from('presensi_token_kelas t');
        $this->db->join('master_kelas mk', 'mk.id_kelas = t.id_kelas', 'inner');
        $this->db->where('t.token', $token)->where('t.aktif', 1);
        if ($idKelas) {
            $this->db->where('t.id_kelas', $idKelas);
        }
        return $this->db->limit(1)->get()->row();
    }

    public function validateClassOfficerCard($idKelas, $rawStudentCode, $idTp, $idSmt)
    {
        $student = $this->resolveStudentFromScan($rawStudentCode, $idTp, $idSmt);
        if (!$student) {
            return ['ok' => false, 'message' => 'Kartu pelajar pengurus kelas tidak dikenali.'];
        }
        if ((int)$student->id_kelas !== (int)$idKelas) {
            return ['ok' => false, 'message' => "Kartu ini milik {$student->nama} ({$student->nama_kelas}), bukan siswa kelas yang dipilih."];
        }

        $s = $this->db->get_where('kelas_struktur', ['id_kelas' => (int)$idKelas])->row();
        $roles = [
            'ketua'          => 'Ketua Kelas',
            'wakil_ketua'    => 'Wakil Ketua Kelas',
            'sekretaris_1'   => 'Sekretaris 1',
            'sekretaris_2'   => 'Sekretaris 2',
            'sie_ketertiban' => 'Sie Ketertiban',
            'sie_keamanan'   => 'Sie Keamanan',
        ];
        $hasConfiguredOfficers = false;
        if ($s) {
            foreach ($roles as $col => $label) {
                $sid = (int)($s->$col ?? 0);
                if ($sid > 0) {
                    $hasConfiguredOfficers = true;
                    if ($sid === (int)$student->id_siswa) {
                        return ['ok' => true, 'student' => $student, 'jabatan' => $label];
                    }
                }
            }
        }
        if ($hasConfiguredOfficers) {
            return ['ok' => false, 'message' => "{$student->nama} bukan pengurus validator kelas (Ketua/Wakil/Sekretaris/Ketertiban) di kelas ini."];
        }
        return ['ok' => true, 'student' => $student, 'jabatan' => 'Perwakilan Siswa Kelas'];
    }

    public function checkInKbmKelas(array $in)
    {
        $idTp    = (int)($in['id_tp'] ?? 0);
        $idSmt   = (int)($in['id_smt'] ?? 0);
        $tanggal = !empty($in['tanggal']) ? $in['tanggal'] : date('Y-m-d');
        $now     = !empty($in['override_time']) ? $in['override_time'] : date('Y-m-d H:i:s');
        $idHari  = (int)date('N', strtotime($tanggal));
        $jamKe   = max(1, (int)($in['jam_ke'] ?? 1));
        $metode  = in_array(($in['metode_validasi'] ?? 'double_lock'), ['double_lock', 'qr_kelas', 'piket_tugas'], true) ? $in['metode_validasi'] : 'double_lock';
        $policy  = $this->getGlobalPolicy();

        $idKelas = (int)($in['id_kelas'] ?? 0);
        if ($metode !== 'piket_tugas') {
            $cls = $this->resolveClassQrScan($in['qr_kelas'] ?? '', $idTp, $idSmt);
            if (!$cls) {
                return ['status' => false, 'message' => 'QR Dinding Kelas tidak valid atau sudah diacak ulang.'];
            }
            if ($idKelas > 0 && (int)$cls->id_kelas !== $idKelas) {
                return ['status' => false, 'message' => "QR yang dipindai adalah milik Kelas {$cls->nama_kelas}, tidak sesuai kelas jadwal."];
            }
            $idKelas = (int)$cls->id_kelas;
        }
        if ($idKelas <= 0) {
            return ['status' => false, 'message' => 'Pilih ruang kelas terlebih dahulu.'];
        }

        $verifierId  = null;
        $verifierJab = null;
        $needOfficer = ($metode === 'double_lock') && (!$policy || (int)$policy->double_lock_pengurus === 1);
        if ($needOfficer) {
            $v = $this->validateClassOfficerCard($idKelas, $in['qr_pengurus'] ?? '', $idTp, $idSmt);
            if (!$v['ok']) {
                return ['status' => false, 'message' => $v['message']];
            }
            $verifierId  = (int)$v['student']->id_siswa;
            $verifierJab = $v['jabatan'];
        }

        // Resolve mapel & guru from schedule if not explicitly passed
        $idMapel = (int)($in['id_mapel'] ?? 0);
        $idGuru  = (int)($in['id_guru'] ?? 0);
        $scheds  = $this->getSchedulesForDay($idTp, $idSmt, $idHari, $idKelas);
        foreach ($scheds as $sc) {
            if ((int)$sc->jam_ke === $jamKe) {
                if ($idMapel <= 0) $idMapel = (int)$sc->id_mapel;
                if ($idGuru <= 0)  $idGuru  = (int)$sc->id_guru;
                break;
            }
        }
        if ($idGuru <= 0) {
            $firstGuru = $this->db->select('id_guru')->order_by('id_guru', 'ASC')->limit(1)->get('master_guru')->row();
            $idGuru = $firstGuru ? (int)$firstGuru->id_guru : 1;
        }

        $slots       = $this->getClassKbmTimeSlots($idTp, $idSmt, $idKelas);
        $jadwalMulai = isset($slots[$jamKe]) ? $slots[$jamKe]['mulai'] . ':00' : '07:15:00';
        $jamCheckin  = date('H:i:s', strtotime($now));
        $menitTelat  = 0;
        if ($jamCheckin > $jadwalMulai) {
            $menitTelat = max(0, (int)floor((strtotime($tanggal . ' ' . $jamCheckin) - strtotime($tanggal . ' ' . $jadwalMulai)) / 60));
        }
        $ambang = $policy ? (int)$policy->ambang_kelas_kosong_menit : 15;
        $statusKbm = 'hadir';
        if ($metode === 'piket_tugas') {
            $statusKbm = in_array(($in['status_kbm'] ?? 'tugas'), ['izin', 'tugas'], true) ? $in['status_kbm'] : 'tugas';
            $menitTelat = 0;
        } elseif ($menitTelat >= $ambang) {
            $statusKbm = 'terlambat';
        }

        $existing = $this->db->get_where('presensi_kbm_jurnal', [
            'tanggal'  => $tanggal,
            'id_kelas' => $idKelas,
            'jam_ke'   => $jamKe,
        ])->row();

        if ($existing) {
            $idJurnal = (int)$existing->id;
            $this->db->where('id', $idJurnal)->update('presensi_kbm_jurnal', [
                'id_mapel'          => $idMapel ?: $existing->id_mapel,
                'id_guru'           => $idGuru ?: $existing->id_guru,
                'waktu_checkin'     => $existing->waktu_checkin ?: $now,
                'menit_telat_guru'  => $existing->waktu_checkin ? $existing->menit_telat_guru : $menitTelat,
                'metode_validasi'   => $metode,
                'verifier_siswa_id' => $verifierId ?: $existing->verifier_siswa_id,
                'verifier_jabatan'  => $verifierJab ?: $existing->verifier_jabatan,
                'topik'             => !empty($in['topik']) ? $in['topik'] : $existing->topik,
                'status'            => $statusKbm,
            ]);
        } else {
            $this->db->insert('presensi_kbm_jurnal', [
                'id_tp'             => $idTp,
                'id_smt'            => $idSmt,
                'tanggal'           => $tanggal,
                'id_hari'           => $idHari,
                'id_kelas'          => $idKelas,
                'id_mapel'          => $idMapel ?: null,
                'id_guru'           => $idGuru,
                'jam_ke'            => $jamKe,
                'jam_selesai_ke'    => !empty($in['jam_selesai_ke']) ? (int)$in['jam_selesai_ke'] : $jamKe,
                'jadwal_mulai'      => $jadwalMulai,
                'waktu_checkin'     => $now,
                'menit_telat_guru'  => $menitTelat,
                'metode_validasi'   => $metode,
                'verifier_siswa_id' => $verifierId,
                'verifier_jabatan'  => $verifierJab,
                'topik'             => $in['topik'] ?? null,
                'catatan_kbm'       => $in['catatan_kbm'] ?? null,
                'status'            => $statusKbm,
                'created_by'        => !empty($in['user_id']) ? (int)$in['user_id'] : null,
            ]);
            $idJurnal = (int)$this->db->insert_id();
        }

        $this->prefillKbmSiswaFromGerbang($idJurnal, $idKelas, $tanggal, $idTp, $idSmt);
        return [
            'status'    => true,
            'id_jurnal' => $idJurnal,
            'message'   => 'Check-in kelas berhasil dibuka. Kehadiran siswa telah diisi otomatis dari data gerbang pagi.',
        ];
    }

    public function prefillKbmSiswaFromGerbang($idJurnal, $idKelas, $tanggal, $idTp, $idSmt)
    {
        $students = $this->getStudentsForCards($idTp, $idSmt, $idKelas);
        if (!$students) return;

        $gateRows = $this->db->where(['tanggal' => $tanggal])->get('presensi_gerbang')->result();
        $gateBySiswa = [];
        foreach ($gateRows as $g) {
            $gateBySiswa[(int)$g->id_siswa][$g->jenis] = $g;
        }

        foreach ($students as $s) {
            $sid = (int)$s->id_siswa;
            $dup = $this->db->get_where('presensi_kbm_siswa', ['id_jurnal' => (int)$idJurnal, 'id_siswa' => $sid])->row();
            if ($dup) continue;

            $g = $gateBySiswa[$sid] ?? [];
            $status  = 'alfa';
            $catatan = null;
            if (!empty($g['izin_pulang'])) {
                $status  = 'izin';
                $catatan = 'Izin pulang cepat pukul ' . date('H:i', strtotime($g['izin_pulang']->waktu)) . ' (' . ($g['izin_pulang']->alasan ?: 'Piket') . ')';
            } elseif (!empty($g['masuk'])) {
                $stMasuk = $g['masuk']->status;
                if ($stMasuk === 'izin_sakit') {
                    $status = 'sakit'; $catatan = $g['masuk']->alasan;
                } elseif ($stMasuk === 'izin_keluarga') {
                    $status = 'izin'; $catatan = $g['masuk']->alasan;
                } elseif ($stMasuk === 'dispensasi') {
                    $status = 'dispen'; $catatan = $g['masuk']->alasan;
                } else {
                    $status = 'hadir';
                }
            }

            $this->db->insert('presensi_kbm_siswa', [
                'id_jurnal'        => (int)$idJurnal,
                'tanggal'          => $tanggal,
                'id_siswa'         => $sid,
                'id_kelas'         => (int)$idKelas,
                'status'           => $status,
                'verifikasi_piket' => 'tidak_perlu',
                'catatan'          => $catatan,
            ]);
        }
    }

    public function getKbmJurnalDetail($idJurnal)
    {
        $hasModulLink = $this->db->table_exists('kurikulum_perangkat_ajar') && $this->db->field_exists('id_perangkat_modul', 'presensi_kbm_jurnal');
        $modulJoin = $hasModulLink ? ', modul.judul as modul_judul, modul.file_path as modul_file_path' : '';

        $jurnal = $this->db->select('j.*, mk.nama_kelas, mm.nama_mapel, mg.nama_guru, vs.nama AS verifier_nama' . $modulJoin)
            ->from('presensi_kbm_jurnal j')
            ->join('master_kelas mk', 'mk.id_kelas = j.id_kelas', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = j.id_guru', 'left')
            ->join('master_siswa vs', 'vs.id_siswa = j.verifier_siswa_id', 'left');

        if ($hasModulLink) {
            $jurnal = $jurnal->join('kurikulum_perangkat_ajar modul', 'modul.id = j.id_perangkat_modul', 'left');
        }
        
        $jurnal = $jurnal->where('j.id', (int)$idJurnal)
            ->get()->row();
            
        if (!$jurnal) return null;

        $siswaRows = $this->db->select('ks.*, ms.nama, ms.nis')
            ->from('presensi_kbm_siswa ks')
            ->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner')
            ->where('ks.id_jurnal', (int)$idJurnal)
            ->order_by('ms.nama', 'ASC')
            ->get()->result();

        $gateRows = $this->db->where(['tanggal' => $jurnal->tanggal, 'id_kelas' => (int)$jurnal->id_kelas])->get('presensi_gerbang')->result();
        $gateMap = [];
        foreach ($gateRows as $g) {
            $gateMap[(int)$g->id_siswa][$g->jenis] = $g;
        }
        foreach ($siswaRows as $r) {
            $gm = $gateMap[(int)$r->id_siswa]['masuk'] ?? null;
            $gp = $gateMap[(int)$r->id_siswa]['izin_pulang'] ?? null;
            $r->gate_masuk  = $gm;
            $r->gate_pulang_cepat = $gp;
        }
        $jurnal->siswa_list = $siswaRows;
        return $jurnal;
    }

    /**
     * Get Modul Ajar options for Jurnal KBM form dropdown
     * Scoped by active tenant DB and period (id_tp, id_smt)
     */
    public function getModulAjarOptions(int $idTp, int $idSmt, int $idMapel = 0, string $levelId = ''): array
    {
        if (!$this->db->table_exists('kurikulum_perangkat_ajar')) {
            return [];
        }

        $this->db->select('pa.id, pa.judul, pa.tingkat, pa.fase, mm.nama_mapel')
            ->from('kurikulum_perangkat_ajar pa')
            ->join('master_mapel mm', 'pa.id_mapel = mm.id_mapel', 'left')
            ->where('pa.jenis', 'modul_ajar')
            ->where('pa.id_tp', $idTp)
            ->where('pa.id_smt', $idSmt)
            ->where('pa.status_verifikasi !=', 'draft');

        if ($idMapel > 0) {
            $this->db->where('pa.id_mapel', $idMapel);
        }
        if ($levelId !== '') {
            $this->db->where('pa.tingkat', $levelId);
        }

        return $this->db->order_by('mm.nama_mapel', 'ASC')
            ->order_by('pa.tingkat', 'ASC')
            ->order_by('pa.judul', 'ASC')
            ->get()
            ->result();
    }

    public function saveKbmJurnalAndAbsensi($idJurnal, $topik, $catatanKbm, array $statuses, array $catatanSiswa = [], $idPerangkatModul = null)
    {
        $jurnal = $this->db->get_where('presensi_kbm_jurnal', ['id' => (int)$idJurnal])->row();
        if (!$jurnal) return ['status' => false, 'message' => 'Jurnal tidak ditemukan.'];

        $updateData = [
            'topik'       => $topik,
            'catatan_kbm' => $catatanKbm,
        ];

        // Add Modul Ajar link if provided and column exists
        if ($idPerangkatModul !== null && $this->db->field_exists('id_perangkat_modul', 'presensi_kbm_jurnal')) {
            $updateData['id_perangkat_modul'] = (int)$idPerangkatModul > 0 ? (int)$idPerangkatModul : null;
        }

        $this->db->where('id', (int)$idJurnal)->update('presensi_kbm_jurnal', $updateData);

        $bolosCount = 0;
        $validStatuses = ['hadir', 'sakit', 'izin', 'alfa', 'bolos', 'dispen'];
        foreach ($statuses as $idSiswa => $st) {
            $idSiswa = (int)$idSiswa;
            $st = in_array($st, $validStatuses, true) ? $st : 'hadir';
            $cur = $this->db->get_where('presensi_kbm_siswa', ['id_jurnal' => (int)$idJurnal, 'id_siswa' => $idSiswa])->row();
            if (!$cur) continue;

            $verif = $cur->verifikasi_piket;
            if ($st === 'bolos') {
                $bolosCount++;
                if ($verif === 'tidak_perlu' || $verif === 'bukan_kabur') {
                    $verif = 'menunggu_piket';
                }
            } else {
                $verif = 'tidak_perlu';
            }

            $this->db->where('id', (int)$cur->id)->update('presensi_kbm_siswa', [
                'status'           => $st,
                'verifikasi_piket' => $verif,
                'catatan'          => isset($catatanSiswa[$idSiswa]) ? trim((string)$catatanSiswa[$idSiswa]) : $cur->catatan,
            ]);

            if (in_array($st, ['alfa','bolos'], true)) {
                $gateEntry = $this->db->where(['id_siswa'=>$idSiswa,'tanggal'=>$jurnal->tanggal])
                    ->where_in('jenis',['masuk','alfa_cutoff'])->order_by('id','DESC')->limit(1)->get('presensi_gerbang')->row();
                if ($gateEntry) {
                    $gateStatus = (string)$gateEntry->status;
                    if (in_array($gateStatus,['tepat_waktu','terlambat','dispensasi','izin_sakit','izin_keluarga'],true)) {
                        $exists = $this->db->get_where('safety_truancy_alerts',[
                            'id_siswa'=>$idSiswa,'tanggal'=>$jurnal->tanggal,'id_kelas'=>(int)$jurnal->id_kelas,
                            'id_mapel'=>(int)$jurnal->id_mapel,'jam_ke'=>(int)$jurnal->jam_ke,
                       ])->row();
                        if (!$exists) {
                            $this->db->insert('safety_truancy_alerts',[
                                'id_siswa'=>$idSiswa,'id_kelas'=>(int)$jurnal->id_kelas,
                                'id_mapel'=>(int)$jurnal->id_mapel,'id_guru'=>(int)$jurnal->id_guru,
                                'jam_ke'=>(int)$jurnal->jam_ke,'tanggal'=>$jurnal->tanggal,
                                'detected_at'=>date('Y-m-d H:i:s'),'status_kbm'=>$st,
                            ]);
                            $student = $this->db->get_where('master_siswa',['id_siswa'=>$idSiswa])->row();
                            $mapel = $this->db->get_where('master_mapel',['id_mapel'=>(int)$jurnal->id_mapel])->row();
                            $message = "PERINGATAN BOLOS: {$student->nama} tercatat hadir/terlambat di gerbang, tetapi berstatus ".strtoupper($st)." pada jam ke-{$jurnal->jam_ke} ".($mapel->nama_mapel??'KBM')." pada ".$jurnal->tanggal.". Segera tindak lanjuti.";
                            $parents = $this->db->select('u.phone,u.first_name,u.last_name')->from('parent_siswa ps')->join('users u','u.id=ps.user_id','inner')->where('ps.id_siswa',$idSiswa)->get()->result();
                            foreach ($parents as $p) if (!empty($p->phone)) $this->db->insert('wa_outbox',[
                                'tujuan'=>$p->phone,'nama_penerima'=>trim(($p->first_name??'').' '.($p->last_name??'')),
                                'pesan'=>$message,'jenis'=>'bolos_double_gate_prioritas','id_siswa'=>$idSiswa,'status'=>'antri','jadwal_kirim'=>date('Y-m-d H:i:s'),
                            ]);
                            $officers = $this->db->select('u.phone,u.first_name,u.last_name')->from('users u')->join('users_groups ug','ug.user_id=u.id','inner')->join('groups g','g.id=ug.group_id','inner')->where_in('g.name',['kesiswaan','bk'])->where('u.active',1)->get()->result();
                            foreach ($officers as $officer) if (!empty($officer->phone)) $this->db->insert('wa_outbox',[
                                'tujuan'=>$officer->phone,'nama_penerima'=>trim(($officer->first_name??'').' '.($officer->last_name??'')),
                                'pesan'=>$message,'jenis'=>'bolos_double_gate_prioritas','id_siswa'=>$idSiswa,'status'=>'antri','jadwal_kirim'=>date('Y-m-d H:i:s'),
                            ]);
                        }
                    }
                }
            }
        }

        return [
            'status'      => true,
            'bolos_count' => $bolosCount,
            'message'     => $bolosCount > 0
                ? "Jurnal disimpan. {$bolosCount} siswa yang tidak berada di kelas telah dikirim ke antrean verifikasi Guru Piket."
                : 'Jurnal mengajar dan kehadiran siswa berhasil disimpan.',
        ];
    }

    // ================================ FASE 3 — TRUANCY VERIFICATION (LAPIS 1)

    public function getPendingBolosList($tanggal = null)
    {
        $tanggal = $tanggal ?: date('Y-m-d');
        return $this->db->select('ks.*, ms.nama, ms.nis, mk.nama_kelas, j.jam_ke, j.id_mapel, mm.nama_mapel, mg.nama_guru')
            ->from('presensi_kbm_siswa ks')
            ->join('presensi_kbm_jurnal j', 'j.id = ks.id_jurnal', 'inner')
            ->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = j.id_guru', 'left')
            ->where('ks.tanggal', $tanggal)
            ->where('ks.status', 'bolos')
            ->order_by('ks.id', 'DESC')
            ->get()->result();
    }

    public function verifyBolosPiket($idKbmSiswa, $keputusan, $userId, $idTp, $idSmt)
    {
        $row = $this->db->select('ks.*, j.jam_ke, mm.nama_mapel, mg.nama_guru')
            ->from('presensi_kbm_siswa ks')
            ->join('presensi_kbm_jurnal j', 'j.id = ks.id_jurnal', 'inner')
            ->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = j.id_guru', 'left')
            ->where('ks.id', (int)$idKbmSiswa)
            ->get()->row();
        if (!$row) {
            return ['status' => false, 'message' => 'Data laporan bolos tidak ditemukan.'];
        }

        if ($keputusan === 'bukan_kabur') {
            $this->db->where('id', (int)$idKbmSiswa)->update('presensi_kbm_siswa', [
                'status'           => 'izin',
                'verifikasi_piket' => 'bukan_kabur',
                'verified_by'      => (int)$userId,
                'verified_at'      => date('Y-m-d H:i:s'),
                'catatan'          => 'Diverifikasi Guru Piket: berada di UKS/BK/Izin resmi',
            ]);
            return ['status' => true, 'message' => 'Status siswa dikoreksi menjadi Izin (bukan kabur).'];
        }

        $stList = $this->getStudentsForCards($idTp, $idSmt, null, (int)$row->id_siswa);
        $student = $stList ? $stList[0] : null;
        $policy  = $this->getGlobalPolicy();
        $disiplinId = null;

        if ($student && (!$policy || (int)$policy->auto_poin_bolos === 1)) {
            $mapelLabel = $row->nama_mapel ?: 'KBM';
            $kronologi  = "Meninggalkan kelas tanpa izin (Kabur KBM) pada Jam ke-{$row->jam_ke} ({$mapelLabel}) — dilaporkan {$row->nama_guru} & dikonfirmasi Guru Piket.";
            $disiplinId = $this->recordDisiplin($student, $row->tanggal, $idTp, $idSmt, 'PLG-04', $kronologi, (int)$userId);
        }

        $this->db->where('id', (int)$idKbmSiswa)->update('presensi_kbm_siswa', [
            'status'              => 'bolos',
            'verifikasi_piket'    => 'terkonfirmasi_kabur',
            'verified_by'         => (int)$userId,
            'verified_at'         => date('Y-m-d H:i:s'),
            'disiplin_catatan_id' => $disiplinId,
            'catatan'             => 'Terkonfirmasi meninggalkan KBM tanpa izin Guru Piket',
        ]);

        $waCount = 0;
        if ($student) {
            $waCount = $this->enqueueStudentEventWa($student, 'bolos_kbm', ['ts' => time()], (int)$idKbmSiswa);
        }

        return [
            'status'            => true,
            'disiplin_recorded' => $disiplinId ? true : false,
            'wa_queued'         => $waCount,
            'message'           => 'Siswa dikonfirmasi meninggalkan KBM tanpa izin. Poin PLG-04 & notifikasi WA Orang Tua telah dijadwalkan.',
        ];
    }

    // =========================================== FASE 3 — RADAR KBM LIVE

    public function getRadarKbmLive($idTp, $idSmt, $tanggal, $jamKe)
    {
        $idHari  = (int)date('N', strtotime($tanggal));
        if ($idHari > 5) $idHari = 1; // fallback Senin bila dibuka akhir pekan
        $classes = $this->getActiveClassesWithTokensAndOfficers($idTp, $idSmt);
        $scheds  = $this->getSchedulesForDay($idTp, $idSmt, $idHari);
        $schedByClass = [];
        foreach ($scheds as $sc) {
            if ((int)$sc->jam_ke === (int)$jamKe) {
                $schedByClass[(int)$sc->id_kelas] = $sc;
            }
        }

        $jurnals = $this->db->select('j.*, mm.nama_mapel, mg.nama_guru, mg.no_hp AS no_hp_guru, vs.nama AS verifier_nama')
            ->from('presensi_kbm_jurnal j')
            ->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = j.id_guru', 'left')
            ->join('master_siswa vs', 'vs.id_siswa = j.verifier_siswa_id', 'left')
            ->where(['j.tanggal' => $tanggal, 'j.jam_ke' => (int)$jamKe])
            ->get()->result();
        $jurnalByClass = [];
        foreach ($jurnals as $j) {
            $jurnalByClass[(int)$j->id_kelas] = $j;
        }

        $counts = ['aktif_hadir' => 0, 'aktif_telat' => 0, 'izin_tugas' => 0, 'kelas_kosong' => 0];
        $cards  = [];

        foreach ($classes as $c) {
            $idk = (int)$c->id_kelas;
            $sc  = $schedByClass[$idk] ?? null;
            $jr  = $jurnalByClass[$idk] ?? null;

            $state = 'kelas_kosong';
            $badge = 'danger';
            $label = 'BELUM CHECK-IN (KELAS KOSONG)';

            if ($jr) {
                if (in_array($jr->status, ['izin', 'tugas'], true)) {
                    $state = 'izin_tugas'; $badge = 'info'; $label = strtoupper($jr->status) . ' MANDIRI';
                    $counts['izin_tugas']++;
                } elseif ($jr->status === 'terlambat' || (int)$jr->menit_telat_guru > 0) {
                    $state = 'aktif_telat'; $badge = 'warning'; $label = 'AKTIF (TELAT ' . (int)$jr->menit_telat_guru . ' MNT)';
                    $counts['aktif_telat']++;
                } else {
                    $state = 'aktif_hadir'; $badge = 'success'; $label = 'AKTIF KBM (TEPAT WAKTU)';
                    $counts['aktif_hadir']++;
                }
            } else {
                $counts['kelas_kosong']++;
            }

            $cards[] = (object)[
                'id_kelas'       => $idk,
                'nama_kelas'     => $c->nama_kelas,
                'jumlah_siswa'   => $c->jumlah_siswa,
                'state'          => $state,
                'badge'          => $badge,
                'label'          => $label,
                'id_mapel'       => $jr ? $jr->id_mapel : ($sc ? $sc->id_mapel : 0),
                'nama_mapel'     => $jr && $jr->nama_mapel ? $jr->nama_mapel : ($sc ? $sc->nama_mapel : 'Jadwal Umum'),
                'id_guru'        => $jr ? $jr->id_guru : ($sc ? $sc->id_guru : 0),
                'nama_guru'      => $jr && $jr->nama_guru ? $jr->nama_guru : ($sc ? $sc->nama_guru : 'Guru Mapel'),
                'no_hp_guru'     => $jr && $jr->no_hp_guru ? $jr->no_hp_guru : ($sc ? $sc->no_hp_guru : ''),
                'jadwal_mulai'   => $sc ? $sc->jadwal_mulai : '07:15',
                'jadwal_selesai' => $sc ? $sc->jadwal_selesai : '08:00',
                'jurnal'         => $jr,
            ];
        }

        return ['counts' => $counts, 'cards' => $cards];
    }

    public function sendTeacherEmptyClassReminder($idKelas, $jamKe, $idTp, $idSmt, $tanggal)
    {
        $radar = $this->getRadarKbmLive($idTp, $idSmt, $tanggal, $jamKe);
        $target = null;
        foreach ($radar['cards'] as $c) {
            if ((int)$c->id_kelas === (int)$idKelas) {
                $target = $c;
                break;
            }
        }
        if (!$target) {
            return ['status' => false, 'message' => 'Kelas tidak ditemukan.'];
        }
        $cfg = $this->getWaConfig();
        $policy = $this->getGlobalPolicy();
        $ambang = $policy ? (int)$policy->ambang_kelas_kosong_menit : 15;
        $tpl = $cfg && !empty($cfg->tpl_guru_kosong)
            ? $cfg->tpl_guru_kosong
            : 'Pengingat KBM: jadwal mengajar Bapak/Ibu {nama} di Kelas {kelas} (Jam ke-{jam_ke}) telah berjalan {menit} menit dan belum tercatat check-in di kelas.';
        $pesan = strtr($tpl, [
            '{nama}'   => $target->nama_guru,
            '{kelas}'  => $target->nama_kelas,
            '{jam_ke}' => (string)$jamKe,
            '{menit}'  => (string)$ambang,
        ]);
        $phone = $this->normalizeWa($target->no_hp_guru);
        if (strlen($phone) < 10) {
            $phone = '6281200000000'; // fallback log target bila nomor HP guru belum diisi di master_guru
        }
        $idWa = $this->enqueueWa($phone, $target->nama_guru, $pesan, 'pengingat_guru_kosong', null, (int)$target->id_guru, (int)$idKelas);

        // ---- FCM push ke guru (non-fatal, ikuti toggle notif_guru_kelas_kosong) ----
        $setting = $this->db->get('setting')->row();
        $this->dispatchGuruKelasKosongFcm(
            (int)$target->id_guru,
            (string)$target->nama_kelas,
            (string)$jamKe,
            $policy,
            $setting
        );

        return [
            'status'  => true,
            'id_wa'   => $idWa,
            'message' => "Pengingat WA untuk {$target->nama_guru} (Kelas {$target->nama_kelas} Jam ke-{$jamKe}) telah dimasukkan ke antrean WA.",
        ];
    }

    // ========================================= FASE 3 — REKAP & LAPIS 2 SORE

    public function getRekapSiswaKelas($idTp, $idSmt, $idKelas, $ym, $start = null, $end = null, $idSiswa = null)
    {
        $students = $this->getStudentsForCards($idTp, $idSmt, $idKelas ?: null);
        if ($idSiswa) $students = array_values(array_filter($students, static function ($row) use ($idSiswa) { return (int)$row->id_siswa === (int)$idSiswa; }));
        $filterSql = "DATE_FORMAT(tanggal, '%Y-%m') = ?";
        $binds = [$ym];
        if ($start && $end) { $filterSql = 'tanggal BETWEEN ? AND ?'; $binds = [$start, $end]; }
        if ($idSiswa) { $filterSql .= ' AND id_siswa = ?'; $binds[] = (int)$idSiswa; }
        $gateAgg = [];
        $qGate = $this->db->query("SELECT id_siswa,
            SUM(jenis='masuk' AND status='tepat_waktu') AS tepat_waktu,
            SUM(jenis='masuk' AND status='terlambat') AS terlambat,
            SUM(menit_telat) AS total_menit_telat,
            SUM(jenis='masuk' AND status IN ('izin_sakit','izin_keluarga','dispensasi')) AS izin_sakit,
            SUM(jenis='izin_pulang') AS izin_pulang,
            SUM(jenis='pulang') AS sudah_pulang,
            SUM(jenis='alfa_cutoff') AS alfa
            FROM presensi_gerbang WHERE " . $filterSql . ' GROUP BY id_siswa', $binds)->result();
        foreach ($qGate as $g) {
            $gateAgg[(int)$g->id_siswa] = $g;
        }

        $bolosAgg = [];
        $qBolos = $this->db->query("SELECT id_siswa, COUNT(*) AS cnt FROM presensi_kbm_siswa WHERE status='bolos' AND verifikasi_piket='terkonfirmasi_kabur' AND " . $filterSql . ' GROUP BY id_siswa', $binds)->result();
        foreach ($qBolos as $b) {
            $bolosAgg[(int)$b->id_siswa] = (int)$b->cnt;
        }

        foreach ($students as $s) {
            $sid = (int)$s->id_siswa;
            $g   = $gateAgg[$sid] ?? null;
            $s->rekap_tepat       = $g ? (int)$g->tepat_waktu : 0;
            $s->rekap_telat       = $g ? (int)$g->terlambat : 0;
            $s->rekap_menit_telat = $g ? (int)$g->total_menit_telat : 0;
            $s->rekap_izin        = $g ? (int)$g->izin_sakit : 0;
            $s->rekap_pulang_cepat = $g ? (int)$g->izin_pulang : 0;
            $s->rekap_pulang      = $g ? (int)$g->sudah_pulang : 0;
            $s->rekap_alfa        = $g ? (int)$g->alfa : 0;
            $s->rekap_bolos_kbm   = $bolosAgg[$sid] ?? 0;
        }
        return $students;
    }

    public function getRekonsiliasiSoreLapis2($idTp, $idSmt, $tanggal, $idKelas = null)
    {
        $sql = "SELECT g.id, g.id_siswa, g.id_kelas, g.waktu AS waktu_masuk, g.status AS status_masuk, ms.nama, ms.nis, mk.nama_kelas
                FROM presensi_gerbang g
                JOIN master_siswa ms ON ms.id_siswa = g.id_siswa
                LEFT JOIN master_kelas mk ON mk.id_kelas = g.id_kelas
                WHERE g.tanggal = ? AND g.jenis = 'masuk' AND g.status IN ('tepat_waktu','terlambat')
                AND NOT EXISTS (SELECT 1 FROM presensi_gerbang p WHERE p.id_siswa = g.id_siswa AND p.tanggal = g.tanggal AND p.jenis IN ('pulang','izin_pulang'))";
        $binds = [$tanggal];
        if ($idKelas) {
            $sql .= " AND g.id_kelas = ?";
            $binds[] = (int)$idKelas;
        }
        $sql .= " ORDER BY mk.nama_kelas ASC, ms.nama ASC";
        return $this->db->query($sql, $binds)->result();
    }

    public function getRekapKetertibanGuru($idTp, $idSmt, $ym)
    {
        $teachers = $this->getAllTeachers();
        $agg = [];
        $q = $this->db->query("SELECT id_guru,
            COUNT(*) AS total_sesi,
            SUM(status='hadir') AS hadir_tepat,
            SUM(status='terlambat') AS hadir_telat,
            AVG(CASE WHEN menit_telat_guru > 0 THEN menit_telat_guru ELSE NULL END) AS rata_menit_telat,
            SUM(status IN ('izin','tugas')) AS izin_tugas,
            SUM(status='kosong') AS kelas_kosong,
            SUM(metode_validasi='double_lock') AS double_lock_count
            FROM presensi_kbm_jurnal WHERE DATE_FORMAT(tanggal, '%Y-%m') = ? GROUP BY id_guru", [$ym])->result();
        foreach ($q as $r) {
            $agg[(int)$r->id_guru] = $r;
        }

        foreach ($teachers as $t) {
            $a = $agg[(int)$t->id_guru] ?? null;
            $t->total_sesi        = $a ? (int)$a->total_sesi : 0;
            $t->hadir_tepat       = $a ? (int)$a->hadir_tepat : 0;
            $t->hadir_telat       = $a ? (int)$a->hadir_telat : 0;
            $t->rata_menit_telat  = ($a && $a->rata_menit_telat !== null) ? round((float)$a->rata_menit_telat, 1) : 0;
            $t->izin_tugas        = $a ? (int)$a->izin_tugas : 0;
            $t->kelas_kosong      = $a ? (int)$a->kelas_kosong : 0;
            $t->double_lock_count = $a ? (int)$a->double_lock_count : 0;
            $t->persen_ketertiban = $t->total_sesi > 0 ? round((($t->hadir_tepat + $t->hadir_telat) / $t->total_sesi) * 100, 1) : 0;
        }
        return $teachers;
    }

    // ========================================= FASE 4 — WHATSAPP CENTER & QUEUE

    public function saveWaConfig(array $in)
    {
        $modes = ['app_only', 'self_hosted_bridge', 'cloud_api'];
        $provs = ['fonnte', 'wablas', 'woowa', 'custom_http'];
        $mode  = in_array(($in['mode'] ?? 'app_only'), $modes, true) ? $in['mode'] : 'app_only';
        $prov  = in_array(($in['provider'] ?? 'fonnte'), $provs, true) ? $in['provider'] : 'fonnte';
        $minD  = max(1, min(60, (int)($in['jeda_min_detik'] ?? 3)));
        $maxD  = max($minD, min(120, (int)($in['jeda_maks_detik'] ?? 6)));

        $existing = $this->getWaConfig();
        $apiToken = trim((string)($in['api_token'] ?? ''));
        if ($apiToken === '' || $apiToken === '********') $apiToken = (string)($existing->api_token ?? '');
        $bridgeSecret = trim((string)($in['bridge_secret'] ?? ''));
        if ($bridgeSecret === '' || $bridgeSecret === '********') $bridgeSecret = (string)($existing->bridge_secret ?? '');
        $upd = [
            'mode'           => $mode,
            'provider'       => $prov,
            'api_url'        => trim((string)($in['api_url'] ?? ($existing->api_url ?? 'https://api.fonnte.com/send'))),
            'api_token'      => $apiToken,
            'sender_number'  => trim((string)($in['sender_number'] ?? ($existing->sender_number ?? ''))),
            'bridge_host'    => trim((string)($in['bridge_host'] ?? ($existing->bridge_host ?? '127.0.0.1'))),
            'bridge_port'    => max(1, min(65535, (int)($in['bridge_port'] ?? ($existing->bridge_port ?? 3105)))),
            'bridge_secret'  => $bridgeSecret,
            'jeda_min_detik' => $minD,
            'jeda_maks_detik' => $maxD,
            'maks_percobaan' => max(1, min(10, (int)($in['maks_percobaan'] ?? ($existing->maks_percobaan ?? 3)))),
        ];
        foreach (['tpl_masuk_tepat', 'tpl_masuk_telat', 'tpl_izin_pulang', 'tpl_pulang', 'tpl_cutoff_alfa', 'tpl_bolos_kbm', 'tpl_guru_kosong'] as $tf) {
            if (isset($in[$tf]) && trim((string)$in[$tf]) !== '') {
                $upd[$tf] = trim((string)$in[$tf]);
            }
        }
        return $this->db->where('id', 1)->update('wa_config', $upd);
    }

    public function getWaOutboxStats()
    {
        $row = $this->db->query("SELECT
            COUNT(*) AS total,
            SUM(status='antri' OR status='diproses') AS antri,
            SUM(status='terkirim') AS terkirim,
            SUM(status='gagal') AS gagal,
            SUM(status='dilewati_mode_off') AS dilewati
            FROM wa_outbox")->row_array();
        $out = [];
        foreach (['total', 'antri', 'terkirim', 'gagal', 'dilewati'] as $k) {
            $out[$k] = (int)($row[$k] ?? 0);
        }
        return $out;
    }

    public function getWaOutboxList($status = null, $limit = 100)
    {
        if ($status) {
            $this->db->where('status', $status);
        }
        return $this->db->order_by('id', 'DESC')->limit((int)$limit)->get('wa_outbox')->result();
    }

    public function retryWaOutbox($id = null, $includeModeOff = false)
    {
        $cfg   = $this->getWaConfig();
        $minD  = $cfg ? max(1, (int)$cfg->jeda_min_detik) : 3;
        $maxD  = $cfg ? max($minD, (int)$cfg->jeda_maks_detik) : 6;

        if ($id) {
            $this->db->where('id', (int)$id);
        } else {
            $statuses = ['gagal', 'antri'];
            if ($includeModeOff) {
                $statuses[] = 'dilewati_mode_off';
            }
            $this->db->where_in('status', $statuses);
        }
        $rows = $this->db->order_by('id', 'ASC')->get('wa_outbox')->result();
        $cursor = time();
        foreach ($rows as $idx => $r) {
            if ($idx > 0) {
                $cursor += random_int($minD, $maxD);
            }
            $this->db->where('id', (int)$r->id)->update('wa_outbox', [
                'status'       => 'antri',
                'percobaan'    => 0,
                'jadwal_kirim' => date('Y-m-d H:i:s', $cursor),
                'error'        => null,
            ]);
        }
        return count($rows);
    }

    public function triggerBackgroundWaWorker()
    {
        $cfg = $this->getWaConfig();
        if (!$cfg || $cfg->mode === 'app_only') {
            return;
        }
        $lock = '/tmp/nos_wa_worker.lock';
        if (is_file($lock) && (time() - @filemtime($lock)) < 45) {
            return;
        }
        $cmd = 'nohup /usr/bin/php ' . escapeshellarg(FCPATH . 'index.php') . ' presensi cron_wa > /dev/null 2>&1 &';
        @exec($cmd);
    }
}
