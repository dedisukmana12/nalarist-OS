# 06 — NOS Identity, Organization & Authorization Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Scope:** `Api_v1_policy.php`, all `*_authorization.php`, `Ppdb_rbac_schema.php`, controllers checking `id_jabatan` / `in_group`, `Auth.php`, `Dashboard.php`, and frontend permission checks (`OBSERVED`).

---

## 1. Identity & Session Resolution (`OBSERVED`)
- **Tenant User Identity:** Managed via `ion_auth` (`Ion_auth_model.php` is **obfuscated**) backed by `users`, `groups`, `users_groups`, plus optional link to `master_guru` (`master_guru.id_user` / `email` / `username`) and `jabatan_guru` (`id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `id_tp`, `id_smt`).
- **SaaS Owner Identity:** Separate session-based 3-role system (`owner`, `accounting`, `staff_ops`) in `Api_v1_saasowner.php:35-155`, decoupled from tenant Ion Auth.
- **Public / Partner Identity:** `Api_v1_saas_public` uses `nos_saas_partner_id` session; PPDB public portal uses `no_peserta` + PIN (`Ppdb_model::getPesertaByAuth`).

---

## 2. Authorization Architecture Map (`OBSERVED`)

NOS currently has **four overlapping authorization layers**:

1. **Central Policy (`Api_v1_policy.php`):**
   - Deny-by-default for 23 modules (`L20-71`), checking `saas_has_feature($feature)` (`L209-211`) and evaluating hardcoded `inGroup(...)` (68 occurrences across 18 group names) + `hasJabatan()` numeric IDs (`[1, 2, 4, 5, 6]`, `L219-379`).
   - **Critical Defect (`L222-225`):** `$isWakaKurikulum`, `$isWakaKesiswaan`, `$isWakaSarpras`, and `$isWakaHumas` all evaluate `$this->hasJabatan($jabatanIds, [2])`. Any user with `id_jabatan = 2` receives **all four Waka privileges** across Kurikulum, Kesiswaan, PPDB (pre-migration), Sarpras, Humas, and Webprofile.
2. **8 Domain Authorization Libraries (`application/libraries/*_authorization.php`):**
   - **Wrap `Api_v1_policy` + add data-scope ownership:** `Cbt_authorization`, `Rapor_authorization`, `Ai_authorization`, `Elearning_authorization`, `Keuangan_authorization`, `Kurikulum_authorization`, `Operasional_authorization` all delegate module-level checks to `Api_v1_policy`, then enforce row/class/subject ownership (`jabatan_guru.id_jabatan = 4` for Wali Kelas, `mapel_kelas`, `koordinator_guru_id`, `cbt_pengawas`).
   - **Standalone Compliance Policy:** `Bk_authorization.php` (`L10-109`) does **not** call `Api_v1_policy`; instead `Api_v1_policy` delegates `bk` to it (`L298-313`). Enforces UU PDP 27/2022 zero-data-access for Admin TI (`is_admin`) and blocks physical deletion (`can_delete = false`).
3. **Direct Controller / Model Checks Bypassing `Api_v1_policy`:**
   - Clean controllers still checking `id_jabatan` directly: `Keuanganinstitusi.php:40` (`[1, 6]`), `Sdmgtk.php:39`, `Presensi.php:47`, `Sarpras.php:39`, `Persuratan.php:47` (`[1, 2, 6]`), `Kesiswaan.php:43`, `Kurikulum.php:727`, `Humas.php:39`, `Api_v1.php:469` (`[1, 2]`), `Profilsiswa.php:75-77` (`1`, `3`, `4`).
   - `Dashboard.php:124` and `Api_v1.php:199` synthesize fake fallback `id_jabatan` values (`2`, `3`, `5`, `6`) when `jabatan_guru` is absent.
   - 53 obfuscated legacy controllers (`Dataguru.php`, `Usersiswa.php`, etc.) gate directly via `$this->ion_auth->is_admin()` / `in_group()`.
4. **New Data-Driven Committee RBAC (`Ppdb_rbac_schema.php` & `Ppdb_authorization.php`, commit `260c78f`):**
   - 18 granular `ppdb.*` permissions, 7 customizable role templates, time-windowed (`valid_from`, `valid_until`) & wave-scoped (`gelombang_id`) committee assignments, SoD conflict detection with audited override, and applicant-level maker-checker dual approval.
   - **Status:** Currently **inactive** (`schemaReady() === false` until `scripts/migrate_ppdb_rbac.php --apply` is run); falls back to `Api_v1_policy::can('kesiswaan', 'manage')`.

---

## 3. Evaluation of `Ppdb_rbac_schema` / `Ppdb_authorization` as Universal Reference (`INFERRED`)

**Should NOS generalize `Ppdb_authorization` directly to all modules as-is?** **Not blindly — refine first:**
- **What IS worth generalizing:**
  1. Separating **System/Module Permissions** (tickable checkboxes per role) from **Organizational Titles** (`jabatan_guru` / `master_jabatan`), so any staff member (e.g., Waka Sarpras + Wali Kelas) can be assigned temporary or cross-functional roles.
  2. Time-windowed assignments (`valid_from`, `valid_until`) with automatic fail-closed expiration and audited revocation.
  3. Configurable SoD warnings with audited override reasons (crucial for small schools with limited staff).
- **What needs adaptation before universalization:**
  1. **Scope model:** `ppdb_committee_assignments` hardcodes `gelombang_id` (`L65`). A universal `nos_user_assignments` needs a generic optional scope (`scope_type`, `scope_id`, e.g., `class`, `subject`, `wave`, `unit`, or `global`) alongside `id_tp`.
  2. **Data-scope vs Action-permission separation:** Universal RBAC must keep the 6 dimensions distinct:
     - *Role-based permissions* (what actions a role enables),
     - *Assignment-based permissions* (who holds which role for which period/event),
     - *Context/Data-scope* (which classes/subjects/students — currently handled well by `Rapor_authorization`, `Cbt_authorization`, `Keuangan_authorization`),
     - *Delegation / Substitution* (temporary acting authority),
     - *Workflow-stage authority* (maker vs checker, e.g., `unlock_request` -> `unlock_review` -> `unlock_approve`),
     - *Compliance invariants* (e.g., Admin TI zero-access to `bk`/`tppk_confidential` must remain a **platform invariant**, not toggleable off by a tenant checkbox).
  3. **Staging validation first:** PPDB RBAC has not yet been migrated (`nos_t_demo`) or paired with a React admin UI. Validate it in PPDB before generalizing.
