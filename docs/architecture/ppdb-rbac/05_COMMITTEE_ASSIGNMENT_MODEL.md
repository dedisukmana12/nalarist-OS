# 05 — Committee Assignment Model & Lifecycle

**Mode:** Specification (`INFERRED` lifecycle & schema analysis; no DB changes executed)

---

## 1. Assignment Capabilities Required

Per canonical design decisions:
- Multiple PPDB roles per `user_id` (e.g., a teacher may be both `ppdb_verifikator_berkas` and `ppdb_asesor`, unless blocked by SoD).
- Scoped to PPDB period (`id_tp`) and optionally a specific admission wave (`gelombang_id`).
- Explicit validity window (`valid_from`, `valid_until`) and explicit revocation (`revoked_at`, `revoked_by`, `revocation_reason`).

---

## 2. Existing Infrastructure Assessment

- **Can `jabatan_guru` be reused as-is? NO (`OBSERVED`):**
  - `jabatan_guru` (`Api_v1_master.php` L652–L682) is bound to `master_guru.id_guru` (excludes non-guru TU/Bendahara/Admin accounts that only exist in `users`), uses `(id_tp, id_smt)` instead of PPDB period + `gelombang_id`, lacks `valid_from`/`valid_until`/revocation metadata, and maps to `level_guru` (6 fixed rows with `id_level=2` collision).
- **Can `users_groups` (Ion Auth) be reused as-is? NO (`OBSERVED`):**
  - `users_groups` is global per tenant DB with no `id_tp`, no `gelombang_id`, no validity dates, no revocation trail, and no SoD metadata.

---

## 3. Proposed Schema Entities (Requires Founder Approval Before Phase 2B)

| Proposed Table | Purpose | Reuse vs. New | Isolation & Migration Notes |
| :--- | :--- | :--- | :--- |
| `ppdb_roles` | Stores system role templates (`is_system=1`) and tenant-customizable roles (`is_system=0`, `code`, `name`, `is_active`). | **New** (no equivalent in `nos_t_*`) | Lives inside each tenant DB (`nos_t_<kode>`), so tenant isolation is automatic. Reversible via `DROP TABLE` if rolled back before cutover. |
| `ppdb_permissions` | Canonical catalog of `ppdb.*` permission keys (`code`, `module`, `description`). | **New** (or seeded constant table) | Tenant DB or static PHP registry in `Ppdb_authorization`. Static PHP registry avoids migration drift; DB table aids UI discovery. |
| `ppdb_role_permissions` | Many-to-many `(role_id, permission_code)` mapping. | **New** | Tenant DB. Seeded idempotently from role templates. |
| `ppdb_committee_assignments` | Scoped assignments: `(id, user_id, role_id, id_tp, gelombang_id NULL, valid_from NULL, valid_until NULL, status ENUM('active','revoked','expired'), assigned_by, assigned_at, revoked_by, revoked_at, reason)`. | **New** | Tenant DB; indexed on `(user_id, id_tp, status)` and `(gelombang_id)`. No FK break to `users.id`. |
| `ppdb_approval_requests` (or `ppdb_action_approvals`) | Dual-approval maker-checker log: `(id, action_type, target_type, target_id, id_tp, requested_by, requested_at, payload_json, status ENUM('pending','approved','rejected'), decided_by, decided_at, decision_note)`. | **New** (modeled on `rapor` unlock approval pattern) | Tenant DB; enforces `decided_by <> requested_by`. |

---

## 4. Assignment Lifecycle

1. **Draft / Assign:** Actor with `ppdb.committee.manage` assigns `(user_id, role_id, id_tp, gelombang_id?, valid_from?, valid_until?)`. Server checks SoD incompatibility against existing active assignments for that `user_id` in `(id_tp, gelombang_id)` before inserting.
2. **Active Evaluation:** Assignment is effective iff `status = 'active'`, `valid_from IS NULL OR valid_from <= NOW()`, and `valid_until IS NULL OR valid_until >= NOW()`.
3. **Expiration:** Past `valid_until` automatically evaluates as inactive at runtime (fail-closed) without requiring a cron job.
4. **Revocation:** Sets `status = 'revoked'`, `revoked_by`, `revoked_at`, `reason`, and writes an `Audit_logger` event (`action = 'ppdb_role_revoked'`).
