# 06 — Tenant, Period & Waka Disambiguation Security Model

**Mode:** Analysis & Specification (`OBSERVED` + `INFERRED`)

---

## 1. Tenant Isolation Model

- **Database-Per-Tenant (`Saas_bootstrap.php` L57–L138, `OBSERVED`):**
  - Every HTTP request resolves `HTTP_HOST` -> `NOS_TENANT_DB` (`nos_t_<kode>`).
  - All PPDB tables (`ppdb_gelombang`, `ppdb_jalur`, `ppdb_peserta`, `ppdb_berkas`) and proposed PPDB RBAC tables reside **inside** the tenant DB.
  - Cross-tenant privilege escalation is prevented at the DB connection boundary, provided `Ppdb_authorization` never caches user/role state across tenants in shared memory or static cross-request stores (`INFERRED`).
- **Audit Tenant Tagging (`Audit_logger.php` L72–L87, `OBSERVED`):**
  - `Audit_logger` populates `school_id` from session or `NOS_TENANT_CODE` lookup in `nos_saas_master.schools`.

---

## 2. PPDB Period vs. Academic Semester (`master_tp` vs `master_smt`)

- **Observed Fact (`Ppdb_model.php` L18, `OBSERVED`):**
  - `ppdb_gelombang` has `id_tp INT(11) NOT NULL` and **no** `id_smt` column.
  - PPDB admissions for intake year `2026/2027` often run while the school's active academic semester is `2025/2026 Semester Genap` (`master_smt.id_smt = 2`).
- **Security Rule (`INFERRED`):**
  - PPDB committee assignments **MUST NOT** be scoped by `master_smt` (`id_smt`), nor rely on `jabatan_guru` (which is `(id_tp, id_smt)`-scoped).
  - Assignments must be scoped to the **PPDB Intake Period (`id_tp`)** matching `ppdb_gelombang.id_tp`, with optional narrowing to `gelombang_id`.
  - When a user operates on a specific `peserta_id` or `gelombang_id`, `Ppdb_authorization` must derive `target_id_tp` from `ppdb_gelombang.id_tp` of that record—**not** blindly from `dashboard->getTahunActive()`—so an admin assigned only to `2025/2026` cannot mutate `2026/2027` waves.

---

## 3. Resolving the Waka Role Collision (`jabatan_id = 2`)

- **Observed Root Cause (`OBSERVED`):**
  - `nos_t_demo.level_guru` has only `id_level = 2` ("Wakil Kepala Sekolah") for all vice-principals (`Api_v1_master.php`, `Kurikulum_model.php` L1411).
  - `Api_v1.php` L214 already distinguishes Waka fields via IonAuth groups:
    `waka_bidang = array_intersect(['waka_kurikulum', 'waka_kesiswaan', 'waka_sarpras', 'waka_humas'], $groups)`.
  - `Api_v1_policy.php` L222–L225 breaks this by ORing `$this->hasJabatan($jabatanIds, [2])` into all four Waka flags.
- **Target Resolution (`INFERRED`):**
  1. **Immediate PPDB Rule:** `Ppdb_authorization` **never** grants any PPDB permission based on `id_jabatan = 2`.
  2. **Explicit Assignment:** Waka Kesiswaan receives PPDB authority (`ppdb_ketua`) via an explicit `ppdb_committee_assignments` record (or explicitly verified `kesiswaan` / `waka_kesiswaan` group during Phase 2B migration).
  3. **Policy Cleanup:** Remove `|| $this->hasJabatan($jabatanIds, [2])` from `$isWakaKurikulum`, `$isWakaKesiswaan`, `$isWakaSarpras`, and `$isWakaHumas` in `Api_v1_policy.php` (keeping generic `$leadership` only for truly shared leadership views like `eksekutif`).
