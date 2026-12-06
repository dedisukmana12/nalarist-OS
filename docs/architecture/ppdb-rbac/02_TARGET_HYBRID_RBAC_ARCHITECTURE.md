# 02 — Target Hybrid RBAC Architecture

**Mode:** Specification (`OBSERVED` existing components + `INFERRED` target design)

---

## 1. Architectural Principles

The target PPDB Hybrid RBAC model combines:
1. **System Role Templates** (canonical, non-deletable definitions of standard PPDB duties).
2. **Tenant-Customizable Roles** (schools can create/clone/tune custom committee roles within tenant DB isolation).
3. **Granular Permission Catalog** (`ppdb.*` capability keys separating PII view, document verification, payment verification, assessment, selection recommendation, selection approval, publication, matriculation, reporting, configuration, and committee admin).
4. **Scoped Multi-Role Committee Assignments** (users can hold multiple PPDB roles scoped to a specific `id_tp` / PPDB period and optionally `gelombang_id`, with `valid_from` / `valid_until` and explicit revocation).
5. **Separation of Duties (SoD) & Dual Approval** enforced server-side in a dedicated `Ppdb_authorization` library.

---

## 2. Component Architecture

```
HTTP Request (Controller / Api_v1_ppdb / Ppdb.php)
   │
   ▼
[1. Tenant Isolation: Saas_bootstrap.php -> NOS_TENANT_DB]
   │
   ▼
[2. Authentication: Ion_auth->logged_in() + active user check]
   │
   ▼
[3. Ppdb_authorization (NEW library, modeled on Bk_authorization & Rapor_authorization)]
   ├── Resolves tenant PPDB roles & active assignments for (user_id, period/id_tp, gelombang_id)
   ├── Applies explicit Admin TI / Superadmin policy & Waka disambiguation (NO bare id_jabatan=2)
   ├── Evaluates granular permission (`ppdb.<domain>.<action>`)
   ├── Evaluates Separation-of-Duties & Dual-Approval rules (when mutating high-risk states)
   └── Returns structured decision (`allow`, `reason_code`, `effective_roles`, `permissions`)
   │
   ▼
[4. Domain Service / Model Execution + Audit_logger::log()]
```

---

## 3. Authorization Evaluation Flow

For any PPDB administrative request `(user, permission, context = {id_tp, gelombang_id, peserta_id})`:

1. **Tenant & Feature Gate (`OBSERVED` pattern in `Api_v1_policy.php`):** Verify active user (`active = 1`) and tenant feature flag (`saas_has_feature('kesiswaan')` or dedicated `ppdb` flag if added).
2. **Resolve Scoped Assignments (`INFERRED`):** Query active, non-revoked committee assignments for `user_id` where:
   - `id_tp` matches target PPDB period (`ppdb_gelombang.id_tp` or active PPDB period),
   - `gelombang_id IS NULL OR gelombang_id = context.gelombang_id`,
   - `NOW()` is within `[valid_from, valid_until]` (if set).
3. **Evaluate Role Permissions (`INFERRED`):** Union permissions granted by all active assigned roles for that user in that scope.
4. **Apply Emergency/Executive Fallback (`INFERRED`):**
   - `admin` (Admin TI / Superadmin) and `kepsek` (`id_jabatan = 1`) retain configurable oversight/administration permissions, subject to SoD/dual-approval rules on financial/selection/matriculation mutations where designated.
   - `id_jabatan = 2` alone grants **ZERO** implicit PPDB permissions.
5. **Enforce SoD & Dual Approval (`INFERRED`):** For `selection.approve`, `matriculation.execute`, and `payment.override`, verify the actor is not the same `user_id` who performed the prerequisite action (e.g., `selection.recommend` or `payment.verify` maker) when dual approval is required.
6. **Audit (`OBSERVED` `Audit_logger`):** Log both authorization denials (security audit) and all PPDB state transitions (`metadata_json` with before/after, `id_tp`, `gelombang_id`, `role_used`).

---

## 4. Reuse vs. Extend vs. New Summary

- **Reused as-is (`OBSERVED`):** `Saas_bootstrap.php`, `Ion_auth`, `Audit_logger`, `master_tp`, `ppdb_gelombang`, `ppdb_jalur`, `ppdb_peserta`, `ppdb_berkas`, `Public_service.php`.
- **Extended (`OBSERVED` targets):** `Api_v1_policy.php` (delegate `ppdb` permissions cleanly and fix `jabatan_id = 2` collision), `Api_v1.php` (`/bootstrap` permissions payload), `Ppdb.php` (replace `kesiswaan.manage` with `Ppdb_authorization`), `frontend/src/types/api.ts` & `permissions.ts`.
- **Genuinely New (`INFERRED`):** `Ppdb_authorization.php` library, `Ppdb_rbac_model.php` (or methods in `Ppdb_model.php`), PPDB RBAC schema tables (roles, permissions, role_permissions, assignments, approvals/decisions).
