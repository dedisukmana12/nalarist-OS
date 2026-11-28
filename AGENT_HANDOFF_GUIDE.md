# NOS MODERNIZATION — AGENT HANDOFF & OPERATIONAL INVARIANTS
> **File ini dibuat khusus sebagai panduan wajib bagi AI Agent (Qoder IDE, Antigravity, Claude, Cursor, dll.) agar konsisten, tidak melanggar batasan sistem, dan tidak merusak arsitektur yang sudah berjalan.**

---

## 1. Golden Rules (BATASAN MUTLAK — DILARANG DILANGGAR)

1. **JANGAN PERNAH MENYENTUH GARUDA CBT:**
   - Dilarang membaca, mengubah, atau menulis file di `/var/www/garuda-cbt` atau konfigurasi Nginx `/etc/nginx/sites-available/garuda-cbt`.
2. **DILARANG ME-RESTART DAEMON BERSAMA:**
   - Dilarang menjalankan `systemctl restart nginx`, `systemctl restart php8.1-fpm`, atau `systemctl restart mariadb`. Lingkungan ini adalah shared server multi-tenant.
3. **STRANGLER FIG PATTERN — JANGAN UBAH 53 CONTROLLER OBFUSCATED:**
   - 53 controller legacy di `application/controllers/` terenkripsi/obfuskasi (`goto` + hex). Dilarang mengeditnya!
   - Untuk menambahkan atau memigrasikan fitur, **SELALU** buat endpoint baru di `application/controllers/Api_v1.php` atau model pendukung bersih, tanpa menyentuh controller lama.
4. **MULTI-TENANT DB ISOLATION:**
   - Jangan pernah menerima parameter `tenant_id` atau `db_name` dari payload frontend/client.
   - Semua koneksi DB tenant harus otomatis mengandalkan konstanta `NOS_TENANT_DB` dari session CI3 yang sudah di-bootstrap oleh `Saas_bootstrap.php`.
5. **ZERO LEFTOVER TEST DATA:**
   - Setiap automated test yang dibuat atau dijalankan wajib membersihkan kembali baris data uji (*0 rows leftover* di `nos_t_demo`).
6. **ZERO NGINX TOUCH (DEPLOYMENT OPTION A):**
   - Routing SPA `/app/*` ditangani oleh fallback route CI3 di `application/config/routes.php` (`$route['app'] = 'appspa/index'; $route['app/(:any)'] = 'appspa/index';`).
   - Aset statis dilayani otomatis oleh Nginx via `try_files $uri` ke direktori `/var/www/nos/app/assets/*`.

---

## 2. Arsitektur Frontend & Alur Kerja Build

- **Direktori Kode Sumber:** `/var/www/nos/frontend/`
- **Stack:** React 18 + TypeScript + Vite + Tailwind CSS v4 + Lucide React + TanStack Query/Table + Radix UI
- **Direktori Output Build:** `/var/www/nos/app/`
- **Perintah Build:**
  ```bash
  cd /var/www/nos/frontend
  npm run build
  ```
- **Struktur Halaman SPA (`/var/www/nos/frontend/src/`):**
  - `components/layout/ModernShell.tsx` — Layout utama (Sidebar, Topbar, Tenant Branding, Dark/Light mode).
  - `features/` — Setiap modul modern dibuat sebagai subfolder fitur mandiri dan di-load secara *lazy* (`React.lazy`).
  - `App.tsx` — Router utama yang memetakan URL `/app/*`.

---

## 3. Modul yang Sudah Selesai (8 Modul di `/app/*`)

1. `/app/eksekutif` — Dashboard Eksekutif & Radar EWS (`/api/v1/eksekutif/*`)
2. `/app/ai-studio` — Studio AI Guru BSKAP 046/2025 (`/api/v1/ai-studio/*`)
3. `/app/presensi` — Presensi & Radar KBM Live (`/api/v1/presensi/*`)
4. `/app/keuangan` — Keuangan Siswa & Verifikasi Transfer (`/api/v1/keuangan/*`)
5. `/app/kurikulum` — Kurikulum & Audit Perangkat Ajar (`/api/v1/kurikulum/*`)
6. `/app/master` — Data Master Server-Side Paginated (`/api/v1/master/*`)
7. `/app/cbt` — CBT Command Center & Token Generator (`/api/v1/cbt/*`)
8. `/app/rapor` — Rapor Merdeka 8DPL (`/api/v1/rapor/*`)

---

## 4. Modul yang Belum Dimigrasikan (Tersedia untuk Wave 2)

Modul-modul ini masih berada di AdminLTE 3 / CodeIgniter 3 legacy:
- **Kesiswaan & BK:** `/bk`, `/kedisiplinan`, `/dataekstra`, `/kesiswaan`, `/tahfidz`
- **Manajemen User:** `/userguru`, `/usersiswa`, `/userorangtua`, `/useralumni`
- **Perpustakaan & Portofolio:** `/perpustakaan`, `/gurukarya`, `/siswakarya`
- **Sarpras & Humas:** `/sarpras`, `/humas`, `/alumni`
- **Buku Induk & Cetak:** `/bukuinduk`, `/bukurapor`, `/persuratan`, `/ppdb`

---

## 5. Standar Verifikasi Wajib (Verification Gate)

Sebelum agent menyelesaikan pekerjaan atau membuat commit, **WAJIB** menjalankan 7 rangkaian uji regresi berikut dan seluruhnya harus **PASS 100%**:

```bash
cd /var/www/nos
php tests/test_modern_phase2_pilot1_e2e.php && \
php tests/test_modern_pilot2_aistudio_e2e.php && \
php tests/test_modern_phase4_e2e.php && \
php tests/test_modern_phase5_master_e2e.php && \
php tests/test_modern_phase6_cbt_rapor_e2e.php && \
php tests/test_web_views_audit.php && \
php tests/test_mobile_api_e2e.php
```

Pastikan juga data uji di `nos_t_demo` bersih:
```bash
php -r '
$env = parse_ini_file(".env");
$pdo = new PDO("mysql:host=localhost;dbname=nos_t_demo", $env["NOS_DB_USER"] ?? "nos_app", $env["NOS_DB_PASS"] ?? "");
$count = $pdo->query("SELECT COUNT(*) FROM ews_tindak_lanjut")->fetchColumn();
echo "Residual ews rows: $count\n";
'
```

---

## 6. Lokasi Dokumentasi Lengkap

- [01_REPOSITORY_AND_INFRA_AUDIT.md](file:///var/www/nos/docs/modernization/01_REPOSITORY_AND_INFRA_AUDIT.md) — Struktur repo & database.
- [02_TARGET_ARCHITECTURE_AND_ADRS.md](file:///var/www/nos/docs/modernization/02_TARGET_ARCHITECTURE_AND_ADRS.md) — Keputusan arsitektur (ADR).
- [04_PHASE1_TECHNICAL_SPECIFICATION.md](file:///var/www/nos/docs/modernization/04_PHASE1_TECHNICAL_SPECIFICATION.md) — Spesifikasi teknis backend & frontend.
- [06_PHASE7_RELEASE_READINESS_AND_OPERATIONS.md](file:///var/www/nos/docs/modernization/06_PHASE7_RELEASE_READINESS_AND_OPERATIONS.md) — Manual rilis, build, dan rollback.
