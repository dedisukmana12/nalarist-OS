# 13 — Phase 2B Schema Specification (Reviewable DDL)

**Status:** Pending Founder Approval (NO migrations created or executed)  
**Target Database:** Each tenant DB (`nos_t_<kode>` via `NOS_TENANT_DB`)  
**Engine / Charset:** `InnoDB`, `utf8mb4` / `utf8mb4_unicode_ci` (matching `audit_logs` & `ppdb_*`)

---

## 1. Verified Reference Column Types (`nos_t_demo`, `OBSERVED`)

- `users.id`: `INT(10) UNSIGNED NOT NULL`
- `master_tp.id_tp`: `INT(11) NOT NULL` (signed)
- `ppdb_gelombang.id`: `INT(11) UNSIGNED NOT NULL`
- `ppdb_peserta.id`: `INT(11) UNSIGNED NOT NULL`

---

## 2. Exact Proposed DDL (4 Approved Tables)

### Table 1: `ppdb_roles`
Stores the 7 canonical system role templates (`is_system = 1`) and tenant-customizable roles (`is_system = 0`).

```sql
CREATE TABLE IF NOT EXISTS `ppdb_roles` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Table 2: `ppdb_role_permissions`
Maps roles to canonical `ppdb.*` permission keys (from `03_PERMISSION_CATALOG.md`).

```sql
CREATE TABLE IF NOT EXISTS `ppdb_role_permissions` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_id` INT(11) UNSIGNED NOT NULL,
    `permission_key` VARCHAR(80) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_role_permission` (`role_id`, `permission_key`),
    KEY `idx_permission_key` (`permission_key`),
    CONSTRAINT `fk_ppdb_rp_role`
        FOREIGN KEY (`role_id`) REFERENCES `ppdb_roles` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Table 3: `ppdb_committee_assignments`
Scoped user-to-role assignments bound to `id_tp` (PPDB intake period), optional `gelombang_id`, validity window, and revocation audit fields.

```sql
CREATE TABLE IF NOT EXISTS `ppdb_committee_assignments` (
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
    CONSTRAINT `fk_ppdb_assign_role`
        FOREIGN KEY (`role_id`) REFERENCES `ppdb_roles` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

*Design Note on FKs:* `user_id`, `id_tp`, and `gelombang_id` are indexed `INT` columns matching `users.id` (`INT(10) UNSIGNED`), `master_tp.id_tp` (`INT(11)`), and `ppdb_gelombang.id` (`INT(11) UNSIGNED`), avoiding cross-engine/MyISAM issues if any legacy tenant has older `users`/`master_tp` table engines (`INFERRED` safety).

### Table 4: `ppdb_approval_requests`
Maker-checker / dual-approval record used **when** an SoD conflict exists (specifically: same user performed both `payment.verify` and `selection.approve` before matriculation, or payment reversal after `lunas`).

```sql
CREATE TABLE IF NOT EXISTS `ppdb_approval_requests` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 3. Tenant Isolation & Rollback Plan

- **Tenant Isolation:** All 4 tables live strictly inside each tenant's `NOS_TENANT_DB` (`nos_t_<kode>`). No shared cross-tenant rows exist.
- **Rollback DDL (Additive & Non-Destructive):**
  ```sql
  DROP TABLE IF EXISTS `ppdb_approval_requests`;
  DROP TABLE IF EXISTS `ppdb_committee_assignments`;
  DROP TABLE IF EXISTS `ppdb_role_permissions`;
  DROP TABLE IF EXISTS `ppdb_roles`;
  ```
  Dropping these 4 tables does not alter `ppdb_peserta`, `ppdb_gelombang`, `ppdb_jalur`, `ppdb_berkas`, `master_siswa`, or `users`.
