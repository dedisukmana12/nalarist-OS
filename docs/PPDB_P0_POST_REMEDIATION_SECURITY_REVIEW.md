# PPDB Post-Remediation Security Review

**Review Mode:** Read-Only Independent Verification (No Code Changes)  
**Repository:** `/var/www/nos`  
**Reviewed Target:** `application/controllers/Ppdb.php` (against baseline `b0af9ee`)  
**Review Date:** 2026-12-06  

---

## 1. Executive Verdict

**Containment Verdict:** **EFFECTIVE (P0 CLOSED)** (`OBSERVED`).  
All four P0 broken-access-control vulnerabilities in `application/controllers/Ppdb.php` (`kelola`, `verifikasi_bayar`, `putusan_seleksi`, `matrikulasi_siswa`) now enforce fail-closed server-side authentication (`ion_auth`) and role/ability authorization (`Api_v1_policy::can('kesiswaan', 'manage', $user)`) **before** any applicant PII query, financial status update, selection mutation, or student master promotion.

**Phase 2 Readiness:** **READY FOR PHASE 2** (with tracked temporary permission-mapping caveats in Section 5 and live-session testing conditions in Section 7).

---

## 2. Vulnerability-by-Vulnerability Assessment

| ID / Method | Pre-Remediation State (`OBSERVED`) | Post-Remediation State (`OBSERVED`) | Status |
| :--- | :--- | :--- | :--- |
| **PPDB-01 (`Ppdb::kelola`)** | Queried `getAdminPesertaList($filters, 500)` and summary stats **before** `renderAdminView()`, which only checked `logged_in()` with no role check. | Calls `$this->requireAdminAuth(false)` at line 320 **before** any DB query (`dashboard`, `ppdb`, `keu`). Unauthenticated requests redirect to `auth` (`0` body bytes); unauthorized authenticated users receive HTTP `403`. | **CLOSED** (`OBSERVED`) |
| **PPDB-02a (`Ppdb::verifikasi_bayar`)** | Checked `POST` only (405); zero `logged_in()` or role check. | Checks `POST` (405), immediately calls `$this->requireAdminAuth(true)` (`401`/`403` JSON), validates `$pesertaId > 0 && $aksi !== ''` (`400` JSON) before `verifikasiBayarPeserta()`. | **CLOSED** (`OBSERVED`) |
| **PPDB-02b (`Ppdb::putusan_seleksi`)** | Checked `POST` only (405); zero `logged_in()` or role check. | Checks `POST` (405), immediately calls `$this->requireAdminAuth(true)` (`401`/`403` JSON), validates `$pesertaId > 0 && $status !== ''` (`400` JSON) before `updateKelulusan()`. | **CLOSED** (`OBSERVED`) |
| **PPDB-02c (`Ppdb::matrikulasi_siswa`)** | Checked `POST` only (405); zero `logged_in()` or role check. | Checks `POST` (405), immediately calls `$this->requireAdminAuth(true)` (`401`/`403` JSON) before `getTahunActive()` and `migrateToMasterSiswa()`. | **CLOSED** (`OBSERVED`) |

---

## 3. Exact File and Line Evidence

1. **Constructor Initialization (`application/controllers/Ppdb.php` L6–L14, `OBSERVED`):**
   - L12: `$this->load->library('ion_auth');`
   - L13: `$this->load->library('Api_v1_policy', null, 'api_policy');`
   - Both libraries are explicitly loaded on controller instantiation, eliminating reliance on global autoloading.
2. **Central Guard (`application/controllers/Ppdb.php` L272–L294, `OBSERVED`):**
   - L274–L281: Checks `!$this->ion_auth->logged_in()`. Returns `401` JSON (`$json === true`) or `redirect('auth', 'refresh')` (`$json === false`) and `return null`.
   - L283–L291: Resolves `$user = $this->ion_auth->user()->row()` and checks `!$user || !$this->api_policy->can('kesiswaan', 'manage', $user)`. Returns `403` JSON or `show_error(..., 403)` and `return null`.
   - L293: Returns `$user` only when both checks pass.
3. **Protected Methods Execution Order (`application/controllers/Ppdb.php`, `OBSERVED`):**
   - `renderAdminView()` (L296–L301): Calls `$this->requireAdminAuth(false)` before loading `getProfileAdmin($user->id)` and dashboard views.
   - `kelola()` (L318–L355): Calls `$this->requireAdminAuth(false)` at L320 before `getTahunActive()` (L324), `getAdminPesertaList()` (L337), `getAllGelombang()` (L338), `getAllJalur()` (L339), `getActiveClasses()` (L340), and `getSummaryStats()` (L341).
   - `verifikasi_bayar()` (L360–L380): `method() !== 'post'` (L362) -> `requireAdminAuth(true)` (L366) -> `$pesertaId <= 0 || $aksi === ''` (L372) -> `verifikasiBayarPeserta()` (L378).
   - `putusan_seleksi()` (L385–L406): `method() !== 'post'` (L387) -> `requireAdminAuth(true)` (L391) -> `$pesertaId <= 0 || $status === ''` (L397) -> `updateKelulusan()` (L404).
   - `matrikulasi_siswa()` (L411–L433): `method() !== 'post'` (L413) -> `requireAdminAuth(true)` (L417) -> `getTahunActive()` (L421) -> `$pesertaId <= 0 || $idKelas <= 0` (L426) -> `migrateToMasterSiswa()` (L431).
4. **Policy Definition (`application/libraries/Api_v1_policy.php` L200–L226 & L315–L328, `OBSERVED`):**
   - L204–L211: Fails closed if `$context['active']` is empty, module/ability is unknown, or `saas_has_feature($feature)` is false.
   - L326–L328: `case 'kesiswaan': if ($ability === 'manage') return $isAdmin || $inGroup('kesiswaan') || $isKepsek || $isWakaKesiswaan;`

---

## 4. Authorization Flow Analysis

- **Fail-Closed Guarantee (`OBSERVED`):** Both `requireAdminAuth()` and `Api_v1_policy::can()` default to deny (`null` / `false`) if session is missing, user row is missing/inactive, or `kesiswaan.manage` evaluates false.
- **Double Check in `kelola()` + `renderAdminView()` (`OBSERVED`):** `kelola()` calls `requireAdminAuth(false)` at L320, and `renderAdminView()` calls `requireAdminAuth(false)` again at L298. Both invoke the exact same check and produce identical outcomes, so there is **no authorization inconsistency**. It adds one redundant `get_users_groups` + `resolveGuru` lookup per `kelola()` page load (`INFERRED` negligible overhead) while acting as defense-in-depth if any future method calls `renderAdminView()`.
- **HTTP Status & Response Format (`OBSERVED`):**
  - JSON endpoints return `405` (wrong HTTP method), `401` (unauthenticated), `403` (unauthorized), and `400` (invalid required parameters; note `matrikulasi_siswa` invalid-param branch at L427 retains its pre-existing `200` status code).
  - HTML endpoint (`kelola`) returns `Refresh: 0;url=.../auth` with `0` body bytes when unauthenticated, and `show_error(..., 403)` when authenticated without authority.

---

## 5. Temporary Permission Mapping Risk

Inspecting `Api_v1_policy.php` L219–L225 and L326–L328 reveals two **over-broad / coarse-grained** temporary permission mappings (`OBSERVED`):

1. **Shared `jabatan_id = 2` Across All Vice Principals (`OBSERVED`):**
   - `Api_v1_policy.php` L222–L225 maps `$isWakaKurikulum`, `$isWakaKesiswaan`, `$isWakaSarpras`, and `$isWakaHumas` all to `$this->hasJabatan($jabatanIds, [2])`.
   - Consequently, **any** active guru with `jabatan_guru.id_jabatan = 2` (including Waka Kurikulum, Waka Sarpras, or Waka Humas) satisfies `$isWakaKesiswaan === true` and is granted `kesiswaan.manage`, giving them full access to all 4 PPDB admin operations (`kelola`, `verifikasi_bayar`, `putusan_seleksi`, `matrikulasi_siswa`).
2. **Coarse-Grained Financial vs. Academic/Admission Authority (`OBSERVED`):**
   - `kesiswaan.manage` grants `verifikasi_bayar()` (payment approval/rejection) to `kesiswaan` and `waka_kesiswaan` (`id_jabatan = 2`), while `bendahara` (treasurer) is **excluded** from `kesiswaan.manage`.
   - For P0 emergency containment, this is an acceptable temporary trade-off using existing `Api_v1_policy` infrastructure without inventing new roles, but it violates least-privilege separation of duties for long-term operation.

---

## 6. Remaining Attack Surface

- **Alternate Routes & Entry Points (`OBSERVED`):**
  - `grep` across `application/controllers/` and `application/config/routes.php` confirms `verifikasiBayarPeserta`, `updateKelulusan`, `migrateToMasterSiswa`, and `getAdminPesertaList` are called **only** inside `application/controllers/Ppdb.php`.
  - No `routes.php` aliases point to `ppdb/kelola`, `ppdb/verifikasi_bayar`, `ppdb/putusan_seleksi`, or `ppdb/matrikulasi_siswa`.
  - Legacy public POST methods in `Ppdb.php` (`proses_daftar`, `login_portal`, `upload_berkas`, `upload_bukti_bayar`) remain overridden in `routes.php` (L156–L159) to `api_v1_public/legacyBlocked`.
- **CSRF Protection (`OBSERVED`):** Global CodeIgniter CSRF (`csrf_token` + `nos_csrf_cookie`) remains active and blocks CSRF-less POSTs with HTTP `403` before `Ppdb.php` executes.
- **Minor Pre-Existing Input Edge Case (`OBSERVED`):** In `putusan_seleksi()` L401, if `nilai_tes` POST field is omitted (`null`), `$this->input->post('nilai_tes') !== ''` evaluates `true` (`null !== ''`), casting `null` to `(float)0.0`. Not a security bypass, but a pre-existing data-handling quirk.

---

## 7. Test Coverage and Blocked Tests

- **Verified (`OBSERVED`):**
  - `php -l application/controllers/Ppdb.php` syntax check passed.
  - Live `curl -sk` tests on `demo.nalarist-os.duckdns.org` confirmed unauthenticated `GET /ppdb/kelola` redirects with `0` body bytes, `GET /ppdb/verifikasi_bayar` returns `405`, and unauthenticated `POST` (with valid CSRF cookie/token) to all 3 mutation endpoints returns `401` JSON.
  - Mocked PHP CLI matrix verified `Api_v1_policy::can('kesiswaan', 'manage', $user)` denies `null`, `siswa`, `orangtua`, ordinary `guru`, and `tu`, and allows `kesiswaan`, `admin`, `id_jabatan=1`, and `id_jabatan=2`.
  - Public regression `curl -sk` confirmed `/api/v1/public/ppdb/overview` (`200`) and `/ppdb`, `/ppdb/daftar`, `/ppdb/portal` (`302`) remain operational.
- **Blocked (`BLOCKED`):**
  - Live HTTP authenticated tests using real tenant student, parent, ordinary teacher, and PPDB admin accounts were not executed because no isolated test accounts/disposable applicant records were provisioned in the live tenant DB.
  - Live `POST` mutation tests against real applicant/master student rows remain blocked under production safety rules.
- **Report Consistency (`OBSERVED`):** Both `docs/PPDB_P0_REMEDIATION_REPORT.md` and `docs/PPDB_P0_SECURITY_TEST_RESULTS.md` accurately reflect the actual code in `Ppdb.php` and the exact observed/blocked test evidence.

---

## 8. Regression Risks

- **Public Portal (`OBSERVED`):** Zero regression risk from `Ppdb.php` edits to modern public APIs (`/api/v1/public/ppdb/*` via `Api_v1_public` / `Public_service.php`) or public SPA redirects (`/ppdb`, `/ppdb/daftar`, `/ppdb/portal`).
- **Authorized Staff Workflow (`INFERRED`):** Any staff member who previously accessed `/ppdb/kelola` as a generic `guru` or `tu` without `kesiswaan`, `admin`, or `id_jabatan` `1`/`2` will now receive `403`. Legitimate PPDB committee members must be assigned to the `kesiswaan` group (or hold Kepsek/Waka authority) until Phase 2 Hybrid RBAC introduces dedicated PPDB committee permissions.

---

## 9. Recommended Corrective Actions (For Phase 2)

1. **Split Granular PPDB Permissions in Phase 2 Hybrid RBAC:** Replace the temporary `kesiswaan.manage` gate with dedicated PPDB abilities (e.g., `ppdb.view`, `ppdb.verify_payment`, `ppdb.select`, `ppdb.matriculate`) so `bendahara` can be scoped to `verifikasi_bayar` without granting payment approval to non-finance roles.
2. **Disambiguate `jabatan_id = 2`:** Separate Waka Kesiswaan from Waka Kurikulum/Sarpras/Humas in the Hybrid RBAC mapping so non-kesiswaan vice principals do not inherit `kesiswaan.manage` or PPDB admin access.
3. **Execute Authenticated Integration Tests in Staging:** Run full authenticated HTTP tests (student, parent, ordinary teacher, Waka Kurikulum, Bendahara, Kesiswaan, Admin) against a disposable staging/test database.
4. **Fix `nilai_tes` Null Check:** Change L401 in `Ppdb.php` during Phase 2 to check `$this->input->post('nilai_tes') !== null && $this->input->post('nilai_tes') !== ''` so omitted test scores remain `null` rather than `0.0`.

---

## 10. Explicit Decision

**DECISION: READY FOR PHASE 2**

The P0 emergency containment cleanly closes all four unauthenticated and horizontal/vertical privilege-escalation paths in `Ppdb.php` using fail-closed existing infrastructure (`ion_auth` + `Api_v1_policy`), with public PPDB routes intact and zero schema changes. Phase 2 (Hybrid RBAC) may proceed to replace the coarse `kesiswaan.manage` temporary mapping with granular PPDB permissions and staging integration tests.
