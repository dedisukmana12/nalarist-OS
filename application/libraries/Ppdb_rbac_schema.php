<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * PPDB dynamic RBAC: permission catalog, role templates and DDL.
 *
 * Nothing here is executed automatically. Tables are created per tenant only by
 * scripts/migrate_ppdb_rbac.php (explicit, dry-run by default).
 */
class Ppdb_rbac_schema
{
    /** permission key => human label (shown as checklist in the admin UI) */
    const CATALOG = [
        'ppdb.applicant.view_summary' => 'Lihat ringkasan/statistik pendaftar (tanpa data pribadi)',
        'ppdb.applicant.view_pii'     => 'Lihat data pribadi pendaftar (NIK, NISN, alamat, kontak)',
        'ppdb.applicant.export'       => 'Ekspor daftar pendaftar',
        'ppdb.document.view'          => 'Lihat berkas pendaftar',
        'ppdb.document.verify'        => 'Verifikasi berkas pendaftar',
        'ppdb.payment.view'           => 'Lihat status & bukti pembayaran',
        'ppdb.payment.verify'         => 'Setujui/tolak pembayaran pendaftaran',
        'ppdb.payment.export'         => 'Ekspor rekap pembayaran',
        'ppdb.assessment.view'        => 'Lihat nilai tes/wawancara',
        'ppdb.assessment.score'       => 'Input nilai tes/wawancara',
        'ppdb.selection.recommend'    => 'Mengusulkan hasil seleksi',
        'ppdb.selection.approve'      => 'Mengesahkan hasil seleksi (lulus/cadangan/tidak lulus)',
        'ppdb.selection.publish'      => 'Mempublikasikan hasil seleksi',
        'ppdb.matriculation.execute'  => 'Matrikulasi: jadikan peserta lulus sebagai siswa',
        'ppdb.report.view'            => 'Lihat laporan PPDB',
        'ppdb.config.manage'          => 'Kelola gelombang, jalur, kuota, biaya',
        'ppdb.committee.manage'       => 'Tunjuk/cabut panitia & atur centang izin peran',
        'ppdb.audit.view'             => 'Lihat jejak audit PPDB',
        'ppdb.wa.view'                => 'Lihat dashboard & riwayat pengiriman WhatsApp PPDB',
        'ppdb.wa.manage'              => 'Kelola template & konfigurasi WhatsApp PPDB',
        'ppdb.wa.blast'               => 'Kirim pesan massal (Bulk Blast) WhatsApp PPDB',
    ];

    /** role code => [name, description, permissions]. Seeded with INSERT IGNORE: edits by admins are never overwritten. */
    const ROLE_TEMPLATES = [
        'ppdb_ketua' => ['Ketua Panitia PPDB', 'Pimpinan panitia (ditunjuk, bukan otomatis dari jabatan).', [
            'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.applicant.export', 'ppdb.document.view',
            'ppdb.payment.view', 'ppdb.payment.export', 'ppdb.assessment.view', 'ppdb.selection.recommend',
            'ppdb.selection.publish', 'ppdb.report.view', 'ppdb.config.manage', 'ppdb.committee.manage', 'ppdb.audit.view',
        ]],
        'ppdb_sekretaris' => ['Sekretaris / Operator PPDB', 'Mengelola administrasi pendaftar dan matrikulasi.', [
            'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.applicant.export', 'ppdb.document.view',
            'ppdb.assessment.view', 'ppdb.selection.publish', 'ppdb.matriculation.execute', 'ppdb.report.view', 'ppdb.config.manage',
        ]],
        'ppdb_verifikator_berkas' => ['Verifikator Berkas', 'Memeriksa kelengkapan & keabsahan berkas.', [
            'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.document.view', 'ppdb.document.verify',
        ]],
        'ppdb_bendahara' => ['Bendahara PPDB', 'Memverifikasi bukti pembayaran pendaftaran.', [
            'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.payment.view', 'ppdb.payment.verify',
            'ppdb.payment.export', 'ppdb.report.view',
        ]],
        'ppdb_asesor' => ['Tim Asesor / Penguji', 'Menguji/mewawancarai dan mencatat nilai.', [
            'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.document.view', 'ppdb.assessment.view',
            'ppdb.assessment.score', 'ppdb.selection.recommend',
        ]],
        'ppdb_penentu_kelulusan' => ['Pengesah Kelulusan', 'Mengesahkan keputusan seleksi akhir.', [
            'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.applicant.export', 'ppdb.document.view',
            'ppdb.payment.view', 'ppdb.payment.export', 'ppdb.assessment.view', 'ppdb.selection.approve',
            'ppdb.selection.publish', 'ppdb.report.view', 'ppdb.config.manage', 'ppdb.committee.manage', 'ppdb.audit.view',
        ]],
        'ppdb_pengawas' => ['Pengawas / Auditor Internal', 'Hanya-baca untuk pengawasan.', [
            'ppdb.applicant.view_summary', 'ppdb.payment.export', 'ppdb.report.view', 'ppdb.audit.view',
        ]],
    ];

    /**
     * Pairs that one person should not hold together (separation of duties).
     * Not a hard block: an authorised committee manager may override with a written reason, which is audited.
     */
    const CONFLICTS = [
        ['ppdb.payment.verify', 'ppdb.selection.approve'],
        ['ppdb.payment.verify', 'ppdb.matriculation.execute'],
        ['ppdb.assessment.score', 'ppdb.selection.approve'],
    ];

    public static function tables(): array
    {
        return ['ppdb_roles', 'ppdb_role_permissions', 'ppdb_committee_assignments', 'ppdb_approval_requests'];
    }

    public static function upStatements(): array
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $stmts = [];
        $stmts[] = "CREATE TABLE IF NOT EXISTS `ppdb_roles` (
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
            UNIQUE KEY `uq_ppdb_roles_code` (`code`),
            KEY `idx_ppdb_roles_active` (`is_active`, `is_system`)
        ) $opt";
        $stmts[] = "CREATE TABLE IF NOT EXISTS `ppdb_role_permissions` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `role_id` INT(11) UNSIGNED NOT NULL,
            `permission_key` VARCHAR(80) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_role_permission` (`role_id`, `permission_key`),
            KEY `idx_permission_key` (`permission_key`),
            CONSTRAINT `fk_ppdb_rp_role` FOREIGN KEY (`role_id`) REFERENCES `ppdb_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
        ) $opt";
        $stmts[] = "CREATE TABLE IF NOT EXISTS `ppdb_committee_assignments` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT(10) UNSIGNED NOT NULL,
            `role_id` INT(11) UNSIGNED NOT NULL,
            `id_tp` INT(11) NOT NULL,
            `gelombang_id` INT(11) UNSIGNED NULL,
            `valid_from` DATETIME NULL,
            `valid_until` DATETIME NULL,
            `status` ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
            `assigned_by` INT(10) UNSIGNED NOT NULL,
            `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `revoked_by` INT(10) UNSIGNED NULL,
            `revoked_at` DATETIME NULL,
            `revocation_reason` VARCHAR(255) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_ppdb_assign_lookup` (`user_id`, `id_tp`, `status`),
            KEY `idx_ppdb_assign_wave` (`gelombang_id`, `status`),
            KEY `idx_ppdb_assign_role` (`role_id`, `status`),
            KEY `idx_ppdb_assign_validity` (`valid_from`, `valid_until`),
            CONSTRAINT `fk_ppdb_assign_role` FOREIGN KEY (`role_id`) REFERENCES `ppdb_roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
        ) $opt";
        $stmts[] = "CREATE TABLE IF NOT EXISTS `ppdb_approval_requests` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `action_type` VARCHAR(60) NOT NULL COMMENT 'matriculation_dual_approve, payment_reversal, selection_override',
            `peserta_id` INT(11) UNSIGNED NOT NULL,
            `id_tp` INT(11) NOT NULL,
            `gelombang_id` INT(11) UNSIGNED NOT NULL,
            `conflict_reason` VARCHAR(120) NULL,
            `requested_by` INT(10) UNSIGNED NOT NULL,
            `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `payload_json` TEXT NULL,
            `status` ENUM('pending', 'approved', 'rejected', 'consumed', 'cancelled') NOT NULL DEFAULT 'pending',
            `decided_by` INT(10) UNSIGNED NULL,
            `decided_at` DATETIME NULL,
            `decision_note` VARCHAR(255) NULL,
            PRIMARY KEY (`id`),
            KEY `idx_ppdb_appr_target` (`peserta_id`, `action_type`, `status`),
            KEY `idx_ppdb_appr_tp` (`id_tp`, `status`),
            KEY `idx_ppdb_appr_req_by` (`requested_by`, `status`)
        ) $opt";
        return $stmts;
    }

    public static function downStatements(): array
    {
        return [
            'DROP TABLE IF EXISTS `ppdb_approval_requests`',
            'DROP TABLE IF EXISTS `ppdb_committee_assignments`',
            'DROP TABLE IF EXISTS `ppdb_role_permissions`',
            'DROP TABLE IF EXISTS `ppdb_roles`',
        ];
    }

    /**
     * Idempotent seed statements (PDO-quoted by caller). Existing roles/permissions are never modified,
     * so checklist edits made by school admins survive re-runs.
     * @return array<int, array{0:string,1:array}> [sql, binds]
     */
    public static function seedStatements(): array
    {
        $out = [];
        foreach (self::ROLE_TEMPLATES as $code => $tpl) {
            $out[] = ['INSERT IGNORE INTO ppdb_roles (code, name, description, is_system, is_active) VALUES (?, ?, ?, 1, 1)', [$code, $tpl[0], $tpl[1]]];
        }
        return $out;
    }

    /**
     * Permission seed for ONE newly created role (caller decides "newly created" by checking existing codes first,
     * so roles already customised by an admin keep their checklist).
     * @return array<int, array{0:string,1:array}>
     */
    public static function seedPermissionStatementsFor(string $roleCode): array
    {
        $out = [];
        foreach (self::ROLE_TEMPLATES[$roleCode][2] ?? [] as $perm) {
            $out[] = ['INSERT IGNORE INTO ppdb_role_permissions (role_id, permission_key) SELECT id, ? FROM ppdb_roles WHERE code = ?', [$perm, $roleCode]];
        }
        return $out;
    }
}
