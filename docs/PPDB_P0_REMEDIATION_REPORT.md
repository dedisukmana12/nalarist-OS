# PPDB P0 Emergency Security Remediation Report

**Status:** COMPLETED (Code remediated, linted, HTTP unauthenticated & public regression tests executed, `Api_v1_policy` role matrix verified via PHP CLI)  
**Target Repository:** `/var/www/nos`  
**Baseline Commit:** `b0af9ee` (`main...origin/main` — `feat(home): implement composable multi-role dashboard with duty filter chips`)  
**Working Tree at Baseline:** Clean (`OBSERVED`; 3 unrelated `storage/` subdirectories returned `Permission denied` during `git status -sb`).  
**Database Schema Changes:** None (`OBSERVED`).  
**Public Service / `/var/www/garuda-cbt` Changes:** None (`OBSERVED`).

---

## 1. Files Changed & Exact Reasons

| File | Change Summary | Reason |
| :--- | :--- | :--- |
| `application/controllers/Ppdb.php` | Added `ion_auth` & `Api_v1_policy` (`api_policy`) loading in `__construct()`, added fail-closed `requireAdminAuth($json = true)`, gated `kelola()`, `renderAdminView()`, `verifikasi_bayar()`, `putusan_seleksi()`, and `matrikulasi_siswa()`, plus input validation on `peserta_id`, `aksi`, and `status_kelulusan`. | Close 4 P0 broken-access-control vulnerabilities without modifying DB schema, `Public_service.php`, or introducing new auth frameworks (`OBSERVED`). |
| `docs/PPDB_P0_REMEDIATION_REPORT.md` | Created remediation evidence report. | Execution order deliverable (`OBSERVED`). |
| `docs/PPDB_P0_SECURITY_TEST_RESULTS.md` | Created security & regression test results report. | Execution order deliverable (`OBSERVED`). |

---

## 2. Authorization Mechanism Used

Existing CodeIgniter libraries already present in `/var/www/nos` (`OBSERVED`):
1. **Authentication:** `$this->ion_auth->logged_in()` and `$this->ion_auth->user()->row()`.
2. **Authorization:** `$this->api_policy->can('kesiswaan', 'manage', $user)` from `application/libraries/Api_v1_policy.php`.

Per `Api_v1_policy.php` (`OBSERVED`):
- `can('kesiswaan', 'manage', $user)` is deny-by-default (`false` when `$user` is null or inactive).
- Access is granted only when `$user` holds verified administrative/kesiswaan authority:
  - `admin` IonAuth group (`is_admin`), OR
  - `kesiswaan` IonAuth group, OR
  - Kepala Sekolah (`jabatan_id === 1` in active `master_guru` + `jabatan_guru`), OR
  - Waka Kesiswaan (`waka_kesiswaan` group or `jabatan_id === 2`).
- Ordinary students (`siswa`), parents (`orangtua`), ordinary teachers (`guru`), and unrelated staff (`tu`, etc.) are denied (`OBSERVED`).
- No new role IDs, group IDs, or permission tables were invented (`OBSERVED`).

---

## 3. Before / After Behavior

### A. `Ppdb::kelola()` (HTML Admin Panel)
- **Before (`OBSERVED`):** Queried `$this->ppdb->getAdminPesertaList($filters, 500)`, `getAllGelombang()`, `getAllJalur(false)`, `getActiveClasses()`, and `getSummaryStats()` **before** calling `renderAdminView()`, and `renderAdminView()` only checked `$this->ion_auth->logged_in()` with zero role/group check. Any authenticated user (student, parent, teacher) could access applicant PII.
- **After (`OBSERVED`):** Calls `$this->requireAdminAuth(false)` as the first statement in `kelola()` (before any `dashboard`, `ppdb`, or `keu` DB query) and again in `renderAdminView()` as defense-in-depth. Unauthenticated requests redirect to `auth` (`Refresh: 0;url=.../auth`, `0` body bytes); authenticated non-PPDB users receive HTTP `403` (`show_error(..., 403)`).

### B. `Ppdb::verifikasi_bayar()` (JSON POST Endpoint)
- **Before (`OBSERVED`):** Checked only `$this->input->method() !== 'post'` (405). Had **no** `logged_in()` check and **no** role check; any unauthenticated or low-privilege POST could call `$this->ppdb->verifikasiBayarPeserta($pesertaId, $approve)`.
- **After (`OBSERVED`):** Requires `POST` (405 otherwise), then immediately calls `$this->requireAdminAuth(true)` (returns `401` JSON if unauthenticated, `403` JSON if unauthorized) before reading mutation parameters or calling `verifikasiBayarPeserta()`. Validates `$pesertaId > 0 && $aksi !== ''` (returns `400` JSON if invalid).

### C. `Ppdb::putusan_seleksi()` (JSON POST Endpoint)
- **Before (`OBSERVED`):** Checked only `POST` (405). Had **no** `logged_in()` check and **no** role check; any unauthenticated or low-privilege POST could call `$this->ppdb->updateKelulusan(...)`.
- **After (`OBSERVED`):** Requires `POST` (405 otherwise), then immediately calls `$this->requireAdminAuth(true)` (`401`/`403` JSON) before calling `updateKelulusan()`. Validates `$pesertaId > 0 && $status !== ''` (`400` JSON if invalid).

### D. `Ppdb::matrikulasi_siswa()` (JSON POST Endpoint)
- **Before (`OBSERVED`):** Checked only `POST` (405). Had **no** `logged_in()` check and **no** role check; any unauthenticated or low-privilege POST could promote an applicant via `$this->ppdb->migrateToMasterSiswa(...)`.
- **After (`OBSERVED`):** Requires `POST` (405 otherwise), then immediately calls `$this->requireAdminAuth(true)` (`401`/`403` JSON) before querying `getTahunActive()` or calling `migrateToMasterSiswa()`.

---

## 4. Remaining Risks & Operational Impact

- **Operational Impact (`INFERRED`):** Users who previously accessed `/ppdb/kelola` or its POST endpoints without being in `admin`, `kesiswaan`, `waka_kesiswaan`, Kepsek (`id_jabatan = 1`), or Waka Kesiswaan (`id_jabatan = 2`) will now be denied (`403`). Legitimate PPDB panitia members must hold one of those existing `Api_v1_policy` roles/jabatans.
- **CSRF Protection (`OBSERVED`):** Global CodeIgniter CSRF protection remains active (`csrf_token` + `nos_csrf_cookie`) and rejects POST requests lacking a valid CSRF token with HTTP `403` before reaching the controller.
- **Scope Boundary (`OBSERVED`):** Public PPDB routes (`/ppdb`, `/ppdb/daftar`, `/ppdb/portal`, `/api/v1/public/ppdb/*`) and `Public_service.php` were not modified. Legacy public POST endpoints (`ppdb/proses_daftar`, etc.) remain blocked via `routes.php` (`api_v1_public/legacyBlocked`).

---

## 5. Rollback Instructions

To revert `application/controllers/Ppdb.php` to baseline commit `b0af9ee`:

```bash
cd /var/www/nos
git checkout b0af9ee -- application/controllers/Ppdb.php
chmod 644 application/controllers/Ppdb.php
php -l application/controllers/Ppdb.php
```
