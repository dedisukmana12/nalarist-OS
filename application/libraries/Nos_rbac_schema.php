<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Universal NOS Dynamic RBAC Schema.
 *
 * Allows each school (tenant) to configure role permission checklists via UI and appoint
 * any staff member to temporary or scoped roles (e.g. Waka Sarpras + Wali Kelas on an event
 * committee, UKS coordinator, accreditation team) without hardcoding jabatan IDs.
 *
 * Platform Invariants (UU PDP 27/2022 & Permendikdasmen 6/2026) are NEVER toggleable here.
 */
class Nos_rbac_schema
{
    /** Permission keys that are strictly governed by platform compliance invariants and cannot be granted via tenant checklist. */
    const PLATFORM_LOCKED = [
        'bk.delete',
        'bk.read_confidential',
        'kesiswaan.tppk_confidential',
    ];

    /** module.ability => human label (grouped by module in UI checklist) */
    const CATALOG = [
        'eksekutif.view'              => 'Eksekutif: Lihat dashboard pimpinan & EWS',
        'eksekutif.manage'            => 'Eksekutif: Kelola tindak lanjut intervensi',
        'master.view'                 => 'Data Master: Lihat siswa, guru, kelas, mapel',
        'master.view_sensitive'       => 'Data Master: Lihat data sensitif (NIK, kontak)',
        'master.manage'               => 'Data Master: Tambah/ubah/impor data master',
        'presensi.view'               => 'Presensi: Lihat rekap kehadiran & radar KBM',
        'presensi.manage'             => 'Presensi: Kelola gerbang, WA, & konfigurasi',
        'presensi.export'             => 'Presensi: Ekspor laporan kehadiran',
        'sdm.view'                    => 'SDM GTK: Lihat data pegawai & cuti',
        'sdm.manage'                  => 'SDM GTK: Kelola pegawai, cuti, PKG, substitusi',
        'elearning.view'              => 'E-Learning: Lihat jadwal & materi',
        'elearning.manage'            => 'E-Learning: Kelola seluruh jadwal & materi',
        'kurikulum.view'              => 'Kurikulum: Lihat CP/TP, perangkat ajar, proker',
        'kurikulum.manage'            => 'Kurikulum: Kelola & supervisi kurikulum',
        'keuangan.view'               => 'Keuangan Siswa: Lihat tagihan & transaksi',
        'keuangan.manage'             => 'Keuangan Siswa: Kelola tagihan, kasir, verifikasi',
        'keuangan.kas_kelas'          => 'Keuangan Siswa: Kelola kas kelas',
        'keuangan_institusi.view'     => 'Keuangan Institusi: Lihat RKAS, BKU, payroll',
        'keuangan_institusi.input'    => 'Keuangan Institusi: Input transaksi BKU & payroll',
        'keuangan_institusi.approve'  => 'Keuangan Institusi: Setujui RKAS, BKU, payroll',
        'cbt.view'                    => 'CBT: Lihat bank soal & jadwal ujian',
        'cbt.manage'                  => 'CBT: Kelola seluruh jadwal, ruang & nilai CBT',
        'cbt.proktor'                 => 'CBT: Bertugas sebagai proktor ruang ujian',
        'rapor.view'                  => 'Rapor: Lihat nilai & rapor',
        'rapor.manage'                => 'Rapor: Kelola pengaturan bobot & cetak rapor',
        'rapor.unlock_review'         => 'Rapor: Tinjau permintaan buka kunci nilai',
        'rapor.unlock_approve'        => 'Rapor: Setujui buka kunci nilai',
        'kesiswaan.view'              => 'Kesiswaan: Lihat prestasi, OSIS/OSIM, ekskul',
        'kesiswaan.view_sensitive'    => 'Kesiswaan: Lihat layanan & monitor keselamatan',
        'kesiswaan.manage'            => 'Kesiswaan: Kelola program kesiswaan & PKL',
        'perpustakaan.view'           => 'Perpustakaan: Lihat katalog buku',
        'perpustakaan.manage'         => 'Perpustakaan: Kelola katalog & sirkulasi',
        'sarpras.view'                => 'Sarpras: Lihat inventaris & jadwal peminjaman',
        'sarpras.manage'              => 'Sarpras: Kelola aset, peminjaman & perawatan',
        'humas.view'                  => 'Humas: Lihat buku tamu, komite, kemitraan',
        'humas.manage'                => 'Humas: Kelola publikasi & kemitraan',
        'ai_studio.view'              => 'AI Studio: Gunakan asisten & media ajar AI',
        'ai_studio.manage'            => 'AI Studio: Kelola knowledge base & pengaturan AI',
        'operasional.view'            => 'Operasional: Lihat layanan operasional sekolah',
        'operasional.manage'          => 'Operasional: Kelola seluruh layanan operasional',
        'operasional.surat_view'      => 'Persuratan: Lihat surat masuk/keluar',
        'operasional.surat_manage'    => 'Persuratan: Kelola surat, disposisi & TTE QR',
        'operasional.diagnostik'      => 'Operasional: Kelola diagnostik & intervensi belajar',
        'operasional.tahfidz'         => 'Operasional: Kelola setoran & rekap tahfidz',
        'operasional.uks_manage'      => 'Operasional: Kelola layanan UKS',
        'operasional.kantin_manage'   => 'Operasional: Kelola kantin sehat',
        'operasional.akreditasi'      => 'Operasional: Kelola dokumen akreditasi',
        'webprofile.view'             => 'Website Profil: Lihat konten portal publik',
        'webprofile.manage'           => 'Website Profil: Kelola berita & profil sekolah',
        'settings.view'               => 'Pengaturan: Lihat profil & pengaturan sekolah',
        'settings.manage'             => 'Pengaturan: Ubah profil & konfigurasi sekolah',
    ];

    /** Seeded starter role templates (admins can edit checklists or create custom roles anytime). */
    const ROLE_TEMPLATES = [
        'waka_kurikulum' => ['Waka Kurikulum', 'Pengelola kurikulum, jadwal, CBT, dan rapor.', [
            'eksekutif.view', 'kurikulum.view', 'kurikulum.manage', 'elearning.view', 'elearning.manage',
            'cbt.view', 'cbt.manage', 'rapor.view', 'rapor.manage', 'rapor.unlock_review', 'ai_studio.view',
        ]],
        'waka_kesiswaan' => ['Waka Kesiswaan', 'Pengelola kesiswaan, presensi, dan layanan siswa.', [
            'eksekutif.view', 'kesiswaan.view', 'kesiswaan.view_sensitive', 'kesiswaan.manage',
            'presensi.view', 'presensi.manage', 'operasional.uks_manage',
        ]],
        'waka_sarpras' => ['Waka Sarpras', 'Pengelola sarana, prasarana, peminjaman, dan perawatan.', [
            'eksekutif.view', 'sarpras.view', 'sarpras.manage',
        ]],
        'waka_humas' => ['Waka Humas', 'Pengelola humas, kemitraan, dan portal website sekolah.', [
            'eksekutif.view', 'humas.view', 'humas.manage', 'webprofile.view', 'webprofile.manage',
        ]],
        'tim_akreditasi' => ['Tim Akreditasi Sekolah', 'Tim ad-hoc lintas jabatan untuk persiapan akreditasi.', [
            'operasional.view', 'operasional.akreditasi', 'kurikulum.view', 'sarpras.view', 'sdm.view',
        ]],
        'koordinator_uks' => ['Koordinator UKS & Layanan', 'Penugasan layanan kesehatan & operasional siswa.', [
            'operasional.view', 'operasional.uks_manage', 'kesiswaan.view',
        ]],
    ];

    public static function tables(): array
    {
        return ['nos_roles', 'nos_role_permissions', 'nos_user_assignments'];
    }

    public static function upStatements(): array
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return [
            "CREATE TABLE IF NOT EXISTS `nos_roles` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(60) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `description` VARCHAR(255) NULL,
                `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_by` INT(10) UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_nos_roles_code` (`code`),
                KEY `idx_nos_roles_active` (`is_active`, `is_system`)
            ) $opt",
            "CREATE TABLE IF NOT EXISTS `nos_role_permissions` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `role_id` INT(11) UNSIGNED NOT NULL,
                `permission_key` VARCHAR(80) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_nos_role_perm` (`role_id`, `permission_key`),
                KEY `idx_nos_perm_key` (`permission_key`),
                CONSTRAINT `fk_nos_rp_role` FOREIGN KEY (`role_id`) REFERENCES `nos_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) $opt",
            "CREATE TABLE IF NOT EXISTS `nos_user_assignments` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT(10) UNSIGNED NOT NULL,
                `role_id` INT(11) UNSIGNED NOT NULL,
                `id_tp` INT(11) NOT NULL DEFAULT 0,
                `scope_type` VARCHAR(32) NOT NULL DEFAULT 'global',
                `scope_id` INT(11) UNSIGNED NULL,
                `valid_from` DATETIME NULL,
                `valid_until` DATETIME NULL,
                `status` ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
                `assigned_by` INT(10) UNSIGNED NOT NULL,
                `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `revoked_by` INT(10) UNSIGNED NULL,
                `revoked_at` DATETIME NULL,
                `revocation_reason` VARCHAR(255) NULL,
                PRIMARY KEY (`id`),
                KEY `idx_nos_assign_user` (`user_id`, `status`),
                KEY `idx_nos_assign_tp` (`id_tp`, `status`),
                KEY `idx_nos_assign_scope` (`scope_type`, `scope_id`),
                KEY `idx_nos_assign_validity` (`valid_from`, `valid_until`),
                CONSTRAINT `fk_nos_assign_role` FOREIGN KEY (`role_id`) REFERENCES `nos_roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) $opt",
        ];
    }

    public static function downStatements(): array
    {
        return [
            'DROP TABLE IF EXISTS `nos_user_assignments`',
            'DROP TABLE IF EXISTS `nos_role_permissions`',
            'DROP TABLE IF EXISTS `nos_roles`',
        ];
    }

    public static function seedStatements(): array
    {
        $out = [];
        foreach (self::ROLE_TEMPLATES as $code => $tpl) {
            $out[] = ['INSERT IGNORE INTO nos_roles (code, name, description, is_system, is_active) VALUES (?, ?, ?, 1, 1)', [$code, $tpl[0], $tpl[1]]];
        }
        return $out;
    }

    public static function seedPermissionStatementsFor(string $roleCode): array
    {
        $out = [];
        foreach (self::ROLE_TEMPLATES[$roleCode][2] ?? [] as $perm) {
            $out[] = ['INSERT IGNORE INTO nos_role_permissions (role_id, permission_key) SELECT id, ? FROM nos_roles WHERE code = ?', [$perm, $roleCode]];
        }
        return $out;
    }
}
