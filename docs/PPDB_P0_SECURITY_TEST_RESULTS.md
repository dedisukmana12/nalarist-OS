# PPDB P0 Security & Regression Test Results

**Target:** `/var/www/nos/application/controllers/Ppdb.php` (post-final edit)  
**Test Environment:** Local NGINX + PHP-FPM (`Host: demo.nalarist-os.duckdns.org` on `https://127.0.0.1`) and PHP CLI (`php -l`, `php -r`).  
**Safety Constraint:** Zero mutations performed against production/tenant PPDB or master student tables.

---

## 1. Syntax & Permission Verification

| Check | Command | Result | Classification |
| :--- | :--- | :--- | :--- |
| File permissions | `chmod 644 application/controllers/Ppdb.php` | Exit `0` | `OBSERVED` |
| PHP syntax lint | `php -l application/controllers/Ppdb.php` | `No syntax errors detected in application/controllers/Ppdb.php` | `OBSERVED` |

---

## 2. Live HTTP Unauthenticated & Direct-Request Tests (`demo.nalarist-os.duckdns.org`)

| # | Test Case | Request | Observed HTTP / Body | Classification |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Unauthenticated `kelola` | `GET /ppdb/kelola` | `HTTP/2 200`, `refresh: 0;url=https://demo.nalarist-os.duckdns.org/auth`, `BODY_BYTES=0` (zero PII returned, auth checked before DB queries) | `OBSERVED` |
| 2 | Method guard on `verifikasi_bayar` | `GET /ppdb/verifikasi_bayar` | `HTTP_CODE=405`, `{"status":false,"message":"Metode tidak diizinkan."}` | `OBSERVED` |
| 3 | Direct unauthenticated POST (no CSRF) | `POST /ppdb/verifikasi_bayar`, `putusan_seleksi`, `matrikulasi_siswa` | `HTTP_CODE=403` (CodeIgniter CSRF layer blocks request before controller) | `OBSERVED` |
| 4 | Direct unauthenticated POST (valid CSRF cookie+token) | `POST /ppdb/verifikasi_bayar` | `HTTP_CODE=401`, `{"status":false,"message":"Autentikasi diperlukan."}` (no DB mutation) | `OBSERVED` |
| 5 | Direct unauthenticated POST (valid CSRF cookie+token) | `POST /ppdb/putusan_seleksi` | `HTTP_CODE=401`, `{"status":false,"message":"Autentikasi diperlukan."}` (no DB mutation) | `OBSERVED` |
| 6 | Direct unauthenticated POST (valid CSRF cookie+token) | `POST /ppdb/matrikulasi_siswa` | `HTTP_CODE=401`, `{"status":false,"message":"Autentikasi diperlukan."}` (no DB mutation) | `OBSERVED` |

---

## 3. Authorization Role Matrix Verification (`Api_v1_policy::can('kesiswaan', 'manage', $user)`)

Executed via PHP CLI with mock CodeIgniter `ion_auth`, `db`, and `dashboard` objects (zero production DB reads/writes) to verify exact behavior of `$this->api_policy->can('kesiswaan', 'manage', $user)` used by `Ppdb::requireAdminAuth()`:

| Role / Profile | Expected | Actual | Status | Classification |
| :--- | :--- | :--- | :--- | :--- |
| Unauthenticated (`null`) | `DENY` | `DENY` | `PASS` | `OBSERVED` (mocked CI) |
| Ordinary student (`siswa`) | `DENY` | `DENY` | `PASS` | `OBSERVED` (mocked CI) |
| Parent account (`orangtua`) | `DENY` | `DENY` | `PASS` | `OBSERVED` (mocked CI) |
| Ordinary teacher (`guru`, `id_jabatan=5`) | `DENY` | `DENY` | `PASS` | `OBSERVED` (mocked CI) |
| Non-PPDB staff (`guru`, `tu`) | `DENY` | `DENY` | `PASS` | `OBSERVED` (mocked CI) |
| Authorized Kesiswaan (`kesiswaan` group) | `ALLOW` | `ALLOW` | `PASS` | `OBSERVED` (mocked CI) |
| Authorized Admin (`admin` group) | `ALLOW` | `ALLOW` | `PASS` | `OBSERVED` (mocked CI) |
| Authorized Kepsek (`guru`, `id_jabatan=1`) | `ALLOW` | `ALLOW` | `PASS` | `OBSERVED` (mocked CI) |
| Authorized Waka Kesiswaan (`guru`, `id_jabatan=2`) | `ALLOW` | `ALLOW` | `PASS` | `OBSERVED` (mocked CI) |

---

## 4. Public PPDB Regression Tests (`demo.nalarist-os.duckdns.org`)

| # | Test Case | Request | Observed HTTP / Body | Classification |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Public PPDB overview API | `GET /api/v1/public/ppdb/overview` | `HTTP_CODE=200`, `{"success":true,"message":"Informasi PPDB.",...}` | `OBSERVED` |
| 2 | Public PPDB landing redirect | `GET /ppdb` | `HTTP_CODE=302`, `https://demo.nalarist-os.duckdns.org/app/public/ppdb` | `OBSERVED` |
| 3 | Public PPDB registration redirect | `GET /ppdb/daftar` | `HTTP_CODE=302`, `https://demo.nalarist-os.duckdns.org/app/public/ppdb?mode=daftar` | `OBSERVED` |
| 4 | Public PPDB portal redirect | `GET /ppdb/portal` | `HTTP_CODE=302`, `https://demo.nalarist-os.duckdns.org/app/public/ppdb?mode=portal` | `OBSERVED` |

---

## 5. Blocked / Non-Executed Live Session Tests

| Test Requirement | Status | Reason |
| :--- | :--- | :--- |
| Live HTTP authenticated requests as student, parent, ordinary teacher, and authorized PPDB admin against tenant DB, plus live POST mutation verification | `BLOCKED` | No isolated test accounts/credentials or disposable test applicant records were provisioned in the live tenant DB, and the execution order forbids mutating real applicant/financial/student records in production. Role-decision logic is instead verified via the `Api_v1_policy` PHP CLI matrix above (`OBSERVED` with mocked CI). |
| Public registration & file upload E2E POST | `BLOCKED` (not executed) | Excluded to avoid creating fake applicant rows or uploading files into live tenant storage; `Public_service.php` and `routes.php` were not modified (`OBSERVED`). |
