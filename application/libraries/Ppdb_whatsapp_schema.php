<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive schema for NOS PPDB WhatsApp Automation & Autoblast.
 * Reuses existing `wa_config` and `ppdb_peserta` tables without destructive changes.
 */
class Ppdb_whatsapp_schema
{
    public const EVENT_TEMPLATES = [
        'registration_success' => [
            'Pendaftaran Berhasil',
            "Assalamu'alaikum {{nama_orang_tua}},\nPendaftaran calon peserta didik *{{nama_siswa}}* (No. {{nomor_pendaftaran}}) di *{{nama_sekolah}}* gelombang *{{gelombang}}* telah *BERHASIL* diterima.\nSilakan pantau status & unggah berkas melalui: {{link_informasi}}",
        ],
        'doc_incomplete' => [
            'Dokumen Belum Lengkap',
            "Assalamu'alaikum {{nama_orang_tua}},\nBerkas pendaftaran *{{nama_siswa}}* ({{nomor_pendaftaran}}) di *{{nama_sekolah}}* saat ini berstatus *Belum Lengkap*.\nMohon segera melengkapi berkas melalui: {{link_informasi}}",
        ],
        'doc_verifying' => [
            'Dokumen Sedang Diverifikasi',
            "Assalamu'alaikum {{nama_orang_tua}},\nBerkas pendaftaran *{{nama_siswa}}* ({{nomor_pendaftaran}}) di *{{nama_sekolah}}* telah kami terima dan sedang dalam tahap *Verifikasi Panitia*.\nInfo status: {{link_informasi}}",
        ],
        'doc_revision_needed' => [
            'Dokumen Perlu Diperbaiki',
            "Assalamu'alaikum {{nama_orang_tua}},\nBeberapa berkas pendaftaran *{{nama_siswa}}* ({{nomor_pendaftaran}}) di *{{nama_sekolah}}* *Perlu Diperbaiki*.\nMohon cek catatan verifikator dan unggah ulang melalui: {{link_informasi}}",
        ],
        'doc_complete' => [
            'Dokumen Dinyatakan Lengkap',
            "Assalamu'alaikum {{nama_orang_tua}},\nAlhamdulillah, berkas pendaftaran *{{nama_siswa}}* ({{nomor_pendaftaran}}) di *{{nama_sekolah}}* telah dinyatakan *LENGKAP & VALID*.\nPantau tahap seleksi di: {{link_informasi}}",
        ],
        'selection_schedule_available' => [
            'Jadwal Seleksi Tersedia',
            "Assalamu'alaikum {{nama_orang_tua}},\nJadwal seleksi PPDB *{{nama_sekolah}}* ({{gelombang}}) untuk *{{nama_siswa}}* ({{nomor_pendaftaran}}) telah tersedia:\nJadwal: *{{jadwal_seleksi}}*\nDetail lengkap: {{link_informasi}}",
        ],
        'selection_result_announced' => [
            'Hasil Seleksi Diumumkan',
            "Assalamu'alaikum {{nama_orang_tua}},\nHasil seleksi PPDB *{{nama_sekolah}}* gelombang *{{gelombang}}* untuk *{{nama_siswa}}* ({{nomor_pendaftaran}}) telah diumumkan.\nStatus: *{{status_pendaftaran}}*\nLihat detail di: {{link_informasi}}",
        ],
        'accepted' => [
            'Dinyatakan Diterima',
            "Assalamu'alaikum {{nama_orang_tua}},\nSelamat! *{{nama_siswa}}* ({{nomor_pendaftaran}}) dinyatakan *DITERIMA* pada PPDB *{{nama_sekolah}}* gelombang *{{gelombang}}*.\nMohon segera melakukan Daftar Ulang sebelum *{{batas_daftar_ulang}}*. Info: {{link_informasi}}",
        ],
        'rejected' => [
            'Dinyatakan Tidak Diterima',
            "Assalamu'alaikum {{nama_orang_tua}},\nMohon maaf, berdasarkan hasil seleksi PPDB *{{nama_sekolah}}* ({{gelombang}}), *{{nama_siswa}}* ({{nomor_pendaftaran}}) belum dapat diterima pada tahap ini.\nTerima kasih atas partisipasinya. Info: {{link_informasi}}",
        ],
        'awaiting_reregistration' => [
            'Menunggu Daftar Ulang',
            "Assalamu'alaikum {{nama_orang_tua}},\n*{{nama_siswa}}* ({{nomor_pendaftaran}}) saat ini berada pada tahap *Menunggu Daftar Ulang* di *{{nama_sekolah}}*.\nBatas akhir daftar ulang: *{{batas_daftar_ulang}}*. Panduan: {{link_informasi}}",
        ],
        'reregistration_deadline_reminder' => [
            'Pengingat Batas Akhir Daftar Ulang',
            "Assalamu'alaikum {{nama_orang_tua}},\nPengingat: batas akhir daftar ulang *{{nama_siswa}}* ({{nomor_pendaftaran}}) di *{{nama_sekolah}}* adalah *{{batas_daftar_ulang}}*.\nMohon segera menyelesaikan daftar ulang agar status penerimaan tetap berlaku. Info: {{link_informasi}}",
        ],
        'reregistration_completed' => [
            'Daftar Ulang Selesai',
            "Assalamu'alaikum {{nama_orang_tua}},\nAlhamdulillah, proses *Daftar Ulang* untuk *{{nama_siswa}}* ({{nomor_pendaftaran}}) di *{{nama_sekolah}}* telah *SELESAI & TERVERIFIKASI*.\nTerima kasih, info selanjutnya akan disampaikan melalui: {{link_informasi}}",
        ],
    ];

    public static function tables(): array
    {
        return ['ppdb_wa_templates', 'ppdb_wa_campaigns', 'ppdb_wa_messages'];
    }

    public static function createTableStatements(): array
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return [
            "CREATE TABLE IF NOT EXISTS `ppdb_wa_templates` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_key` VARCHAR(60) NULL COMMENT 'Matches PPDB lifecycle event; NULL for custom blast templates',
                `name` VARCHAR(120) NOT NULL,
                `category` ENUM('auto_status','bulk_blast') NOT NULL DEFAULT 'auto_status',
                `body` TEXT NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_by` INT(10) UNSIGNED NULL,
                `updated_by` INT(10) UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_ppdb_wa_tpl_event` (`event_key`),
                KEY `idx_ppdb_wa_tpl_active` (`category`, `is_active`)
            ) $opt",

            "CREATE TABLE IF NOT EXISTS `ppdb_wa_campaigns` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(150) NOT NULL,
                `template_id` INT(11) UNSIGNED NULL,
                `message_body` TEXT NOT NULL,
                `filters_json` TEXT NULL,
                `recipient_count` INT(11) UNSIGNED NOT NULL DEFAULT 0,
                `queued_count` INT(11) UNSIGNED NOT NULL DEFAULT 0,
                `skipped_count` INT(11) UNSIGNED NOT NULL DEFAULT 0,
                `status` ENUM('draft','queued','processing','completed','cancelled') NOT NULL DEFAULT 'queued',
                `idempotency_key` VARCHAR(100) NOT NULL,
                `created_by` INT(10) UNSIGNED NOT NULL,
                `confirmed_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_ppdb_wa_campaign_idem` (`idempotency_key`),
                KEY `idx_ppdb_wa_campaign_status` (`status`, `created_at`)
            ) $opt",

            "CREATE TABLE IF NOT EXISTS `ppdb_wa_messages` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `idempotency_key` VARCHAR(120) NOT NULL,
                `peserta_id` INT(11) UNSIGNED NOT NULL,
                `campaign_id` BIGINT(20) UNSIGNED NULL,
                `template_id` INT(11) UNSIGNED NULL,
                `event_key` VARCHAR(60) NOT NULL DEFAULT 'bulk_blast',
                `recipient_name` VARCHAR(150) NULL,
                `recipient_role` VARCHAR(30) NOT NULL DEFAULT 'orang_tua',
                `phone` VARCHAR(30) NOT NULL,
                `message_body` TEXT NOT NULL,
                `delivery_status` ENUM('queued','processing','sent','delivered','read','failed','dead_letter','skipped_opt_out') NOT NULL DEFAULT 'queued',
                `provider_mode` VARCHAR(40) NULL,
                `provider_message_id` VARCHAR(120) NULL,
                `attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
                `max_attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 3,
                `next_retry_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `sent_at` DATETIME NULL,
                `delivered_at` DATETIME NULL,
                `read_at` DATETIME NULL,
                `failed_reason` VARCHAR(255) NULL,
                `created_by` INT(10) UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_ppdb_wa_msg_idem` (`idempotency_key`),
                KEY `idx_ppdb_wa_msg_queue` (`delivery_status`, `next_retry_at`, `id`),
                KEY `idx_ppdb_wa_msg_peserta` (`peserta_id`, `created_at`),
                KEY `idx_ppdb_wa_msg_campaign` (`campaign_id`),
                KEY `idx_ppdb_wa_msg_provider` (`provider_message_id`)
            ) $opt",
        ];
    }

    public static function applyWithPdo(\PDO $pdo, bool $apply = true): array
    {
        $log = [];
        foreach (self::createTableStatements() as $sql) {
            $log[] = preg_replace('/\s+/', ' ', substr($sql, 0, 95)) . '...';
            if ($apply) $pdo->exec($sql);
        }

        // Additive columns on wa_config (Meta Cloud API + Sandbox + Webhook + Rate Limit)
        $hasWaCfg = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'wa_config'")->fetchColumn();
        if ($hasWaCfg === 1) {
            $cols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'wa_config'")->fetchAll(\PDO::FETCH_COLUMN);
            // Widen provider enum to include meta_cloud_api & sandbox
            $provType = (string)$pdo->query("SELECT column_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'wa_config' AND column_name = 'provider'")->fetchColumn();
            if ($provType !== '' && strpos($provType, 'meta_cloud_api') === false) {
                $sql = "ALTER TABLE `wa_config` MODIFY `provider` ENUM('fonnte','wablas','woowa','custom_http','meta_cloud_api','sandbox') NOT NULL DEFAULT 'fonnte'";
                $log[] = $sql;
                if ($apply) $pdo->exec($sql);
            }
            $modeType = (string)$pdo->query("SELECT column_type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'wa_config' AND column_name = 'mode'")->fetchColumn();
            if ($modeType !== '' && strpos($modeType, 'sandbox') === false) {
                $sql = "ALTER TABLE `wa_config` MODIFY `mode` ENUM('app_only','self_hosted_bridge','cloud_api','sandbox') NOT NULL DEFAULT 'app_only'";
                $log[] = $sql;
                if ($apply) $pdo->exec($sql);
            }
            $waAdd = [
                'phone_number_id' => 'VARCHAR(64) NULL AFTER `sender_number`',
                'webhook_verify_token' => 'VARCHAR(128) NULL AFTER `phone_number_id`',
                'webhook_secret' => 'VARCHAR(128) NULL AFTER `webhook_verify_token`',
                'rate_limit_per_minute' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER `maks_percobaan`',
            ];
            foreach ($waAdd as $col => $def) {
                if (!in_array($col, $cols, true)) {
                    $sql = "ALTER TABLE `wa_config` ADD COLUMN `$col` $def";
                    $log[] = $sql;
                    if ($apply) $pdo->exec($sql);
                }
            }
        }

        // Additive consent & opt-out columns on ppdb_peserta
        $hasPeserta = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchColumn();
        if ($hasPeserta === 1) {
            $cols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchAll(\PDO::FETCH_COLUMN);
            $pAdd = [
                'wa_consent' => 'TINYINT(1) NOT NULL DEFAULT 1',
                'wa_consent_at' => 'DATETIME NULL',
                'wa_opt_out' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'wa_opt_out_at' => 'DATETIME NULL',
                'wa_opt_out_reason' => 'VARCHAR(190) NULL',
            ];
            foreach ($pAdd as $col => $def) {
                if (!in_array($col, $cols, true)) {
                    $sql = "ALTER TABLE `ppdb_peserta` ADD COLUMN `$col` $def";
                    $log[] = $sql;
                    if ($apply) $pdo->exec($sql);
                }
            }
        }

        // Additive schedule/deadline columns on ppdb_gelombang
        $hasGel = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ppdb_gelombang'")->fetchColumn();
        if ($hasGel === 1) {
            $cols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ppdb_gelombang'")->fetchAll(\PDO::FETCH_COLUMN);
            $gAdd = [
                'jadwal_seleksi' => 'VARCHAR(150) NULL AFTER `tgl_pengumuman`',
                'batas_daftar_ulang' => 'DATE NULL AFTER `jadwal_seleksi`',
            ];
            foreach ($gAdd as $col => $def) {
                if (!in_array($col, $cols, true)) {
                    $sql = "ALTER TABLE `ppdb_gelombang` ADD COLUMN `$col` $def";
                    $log[] = $sql;
                    if ($apply) $pdo->exec($sql);
                }
            }
        }

        // Seed 12 default event templates idempotently (never overwrites admin edits)
        $log[] = 'SEED 12 default ppdb_wa_templates (INSERT IGNORE)';
        if ($apply) {
            $stmt = $pdo->prepare('INSERT IGNORE INTO `ppdb_wa_templates` (`event_key`, `name`, `category`, `body`, `is_active`) VALUES (?, ?, ?, ?, 1)');
            foreach (self::EVENT_TEMPLATES as $key => [$name, $body]) {
                $stmt->execute([$key, $name, 'auto_status', $body]);
            }
        }

        return $log;
    }
}
