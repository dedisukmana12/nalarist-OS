# Phase 0 — Repository, Security, Performance & Infrastructure Audit

**Project:** NOS Modernization  
**Date:** 2026-11-28  
**Working Directory:** `/var/www/nos`  
**Protected External Environment:** `/var/www/garuda-cbt`  
**Classification Legend:** `OBSERVED` (verified directly in files/commands), `INFERRED` (strongly indicated by evidence), `UNKNOWN` (not yet measured).

---

## 1. Executive Summary (`OBSERVED`)

NOS adalah aplikasi manajemen sekolah multi-tenant berbasis **CodeIgniter 3.1.13 (PHP 8.1.34)** dengan **94 controllers**, **42 models**, **324 view PHP**, dan **194 tabel database** (MariaDB 10.11.14).

Temuan paling krusial pada audit Phase 0:
1. **Dual-Codebase Reality:** Dari 94 controller, **41 controller bersih** (modul modern NOS seperti `Aistudio`, `Eksekutif`, `Kurikulum`, `Keuangan`, `Presensi`, `Api`) dan **53 controller masih ter-obfuscate** (`goto` + hex string, warisan core GarudaCBT seperti `Auth`, `Cbt*`, `Data*`, `Kelas*`, `Rapor`, `Users*`). Dari 42 model, **30 bersih** dan **12 ter-obfuscate**.
2. **Frontend Hybrid:** Shell menggunakan **AdminLTE 3 (24 MB di `assets/adminlte`)** + **jQuery + 50+ plugin (`assets/plugins` = 45 MB)**, yang tampilannya sudah di-override oleh **NOS Executive Emerald Design System (`assets/app/css/nos` = 128 KB)**.
3. **Infrastruktur & Isolasi Kritis:** Nginx memisahkan vhost `nos` (`/var/www/nos`) dan `garuda-cbt` (`/var/www/garuda-cbt`), namun keduanya **berbagi socket PHP-FPM yang sama** (`/var/run/php/php8.1-fpm.sock` via `www.conf`), **MariaDB**, dan **Nginx service**. Restart layanan tersebut berdampak ke `/var/www/garuda-cbt`.

---

## 2. Environment, Git & Tooling Inventory (`OBSERVED`)

| Komponen | Hasil Observasi |
|---|---|
| **Git Branch** | `main` (memiliki perubahan uncommitted dari pengembangan Studio AI Guru & `wa_bridge/bridge.log`) |
| **OS / Compute** | Linux, 4 vCPU, RAM 7.4 GiB (5.2 GiB tersedia), Disk `/dev/vda2` 118 GB (98 GB free) |
| **Backend Runtime** | PHP 8.1.34 (CLI & FPM), CodeIgniter `3.1.13`, Composer `2.11.2` |
| **Frontend Build Tooling** | Node.js `v22.23.5`, npm `10.9.9` (siap untuk Vite + React + Tailwind v4 tanpa perlu instalasi runtime baru) |
| **Database & Cache** | MariaDB `10.11.14`, Redis aktif (`PONG` pada `redis-cli ping`, belum dipakai CI3 session) |
| **Crontab User** | Tidak ada user crontab aktif (`no user crontab`) |

---

## 3. Infrastructure & Isolation Boundaries (`OBSERVED`)

### Nginx Virtual Hosts (`/etc/nginx/sites-enabled/`)
1. **`nos`** (`/etc/nginx/sites-available/nos`):
   - `server_name nos.mabojongjati.duckdns.org *.nos.mabojongjati.duckdns.org;`
   - `root /var/www/nos;`
   - Memblokir `/docs/`, `uploads/*.php`, dan `.*(ht|git)`.
   - `fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;`
2. **`nos-staging`** (`/etc/nginx/sites-available/nos-staging`):
   - Reverse proxy ke `127.0.0.1:8088` untuk domain `*.staging.nos.local` (Django staging terpisah).
3. **`garuda-cbt`** (`/etc/nginx/sites-available/garuda-cbt` — **PROTECTED**):
   - `server_name mabojongjati.duckdns.org;`
   - `root /var/www/garuda-cbt;`
   - `fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;`

### Batas Keamanan Infrastruktur
- **Dilarang keras** menyentuh direktori `/var/www/garuda-cbt` atau vhost `garuda-cbt`.
- **Shared Services:** `nginx`, `php8.1-fpm` (`pool.d/www.conf`), dan `mariadb` dipakai bersama. Perubahan config Nginx NOS wajib diuji dengan `nginx -t` dan **harus meminta persetujuan** sebelum reload/restart service bersama.

---

## 4. Multi-Tenant & Authentication Audit (`OBSERVED`)

### Multi-Tenant Resolution (`application/core/Saas_bootstrap.php` & `config/database.php`)
- `index.php` memuat `Saas_bootstrap.php` sebelum CodeIgniter boot.
- Resolusi tenant berbasis `HTTP_HOST` terhadap database master `nos_saas_master` (`saas_domains` $\rightarrow$ `saas_tenants` $\rightarrow$ `saas_packages`).
- Database yang terdeteksi di server: `nos_saas_master`, `nos_staging` (default), `nos_t_demo` (`demo.nos.mabojongjati.duckdns.org`).
- Menetapkan konstanta `NOS_TENANT_CODE`, `NOS_TENANT_DB`, `NOS_TENANT_STATUS`, `NOS_TENANT_FEATURES`, dan header `X-NOS-Tenant`.
- Isolasi session per tenant: `application/cache/sessions/<tenant_code>` dan upload di `uploads/tenants/<tenant_code>`.

### Authentication & Security (`application/config/config.php` & `Api.php`)
- **Web Auth:** Menggunakan **Ion Auth** (`sess_driver = 'files'`, cookie dinamis `nos_sess_<tenant_code>`).
- **CSRF Protection:** Aktif (`csrf_protection = TRUE`, `csrf_token_name = 'csrf_token'`, `csrf_cookie_name = 'nos_csrf_cookie'`, `csrf_regenerate = FALSE`), dengan pengecualian `api` dan `api/(.*)`.
- **Temuan Keamanan (`OBSERVED`):**
  1. Di `config.php`: `$config['cookie_secure'] = FALSE;` dan `$config['cookie_httponly'] = FALSE;`. Di bawah HTTPS, cookie session wajib diarahkan ke `Secure` (dan `SameSite=Lax`/`Strict` sesuai kebutuhan).
  2. Di `Api.php` (Mobile API): Menggunakan `Access-Control-Allow-Origin: *` dan token HMAC-SHA256 (`verifyToken()`). Token HMAC ini tidak memiliki pengecekan expiry wajib di `verifyToken()` (perlu audit lanjutan sebelum dipakai web).
  3. Di `index.php`: Jika database tidak ditemukan, fallback me-redirect ke `installer` — pastikan endpoint `Install.php` terkunci di produksi.

---

## 5. Module & Dependency Inventory (`OBSERVED`)

### Backend Controllers (94 Total)
- **Clean Controllers (41):** `Aichat`, `Aigenerator`, `Aiknowledge`, `Aistudio`, `Akreditasi`, `Alumni`, `Api`, `Bk`, `Dbclear`, `Eksekutif`, `Gurukarya`, `Humas`, `Intervensibelajar`, `Jadwalgenerator`, `Kaskelas`, `Kedisiplinan`, `Kesiswaan`, `Keuangan`, `Keuanganinstitusi`, `Komunikasi`, `Kurikulum`, `Landing`, `Layananpenunjang`, `Orangtua`, `Perpustakaan`, `Persuratan`, `Portal`, `Ppdb`, `Presensi`, `Profilsiswa`, `Rapormerdeka`, `Rdmexport`, `Saasowner`, `Sarpras`, `Sdmgtk`, `Siswakarya`, `Tahfidz`, `Useralumni`, `Userorangtua`, `Webprofile`, `Welcome`.
- **Obfuscated Legacy Controllers (53):** `Auth`, `Dashboard`, `Cbt*` (13 controller), `Data*` (8 controller), `Kelas*` (8 controller), `User*` (4 controller), `Wali*` (3 controller), `Rapor`, `Bukuinduk`, `Bukurapor`, `Hasilujian`, `Siswa`, `Settings`, `Pengumuman`, `Guruview`, `Jurusanmapel`, `Dbmanager`, `Compare`, `Install`, `Update`.

### Composer & Frontend Assets
- **PHP Composer (`composer.json`):** `phpoffice/phpspreadsheet`, `phpoffice/phpword`, `alhimik1986/php-excel-templator`, `dompdf/dompdf`. (Library kustom `AiPptxExporter`, `AiDocxExporter`, `SimpleXlsxWriter` juga tersedia).
- **Frontend Plugins (`assets/plugins` = 45 MB, 58 direktori):** DataTables BS4, Select2, SweetAlert2, Summernote (+ math/audio/gallery), KaTeX, JExcel, Dropify, DualSelectList, Chart.js, OverlayScrollbars, Pace, QRBarcode.

---

## 6. Performance Baseline (`OBSERVED` & `UNKNOWN`)

- **HTML Payload per Halaman (`OBSERVED` dari `tests/test_web_views_audit.php` & `test_aistudio_e2e.php`):**
  - Ukuran HTML tiap halaman dashboard/modul berkisar **162 KB – 243 KB** per request (karena seluruh sidebar + layout + script inline dikirim ulang setiap navigasi penuh).
  - `/portal` berukuran ~16 KB.
- **Asset Footprint (`OBSERVED`):** `assets/adminlte` (24 MB) + `assets/plugins` (45 MB) + `assets/app/js` (3.6 MB).
- **Metrics Belum Diukur (`UNKNOWN` — diukur di Phase 1/3):** TTFB rata-rata per endpoint, jumlah query SQL per request (N+1 check), dan `slow_query_log` MariaDB.
