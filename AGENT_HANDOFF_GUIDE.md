# NOS MODERNIZATION — AGENT HANDOFF & OPERATIONAL INVARIANTS
> **Pembaruan Otoritatif (2026-12-09):** Panduan lintas-IDE terkini, protokol maju bertahap Anti-Stuck, papan progres aktif, dan gerbang verifikasi 1-perintah kini dibakukan di [AGENTS.md](AGENTS.md), [docs/EXECUTION_STATE.md](docs/EXECUTION_STATE.md), [docs/SAAS_MASTER_CONTEXT.md](docs/SAAS_MASTER_CONTEXT.md), dan `bash scripts/verify_nos.sh`. Dokumen ini tetap menjadi referensi lampiran peta modul dan daftar 53 controller legacy terobfuskasi.
>
> **Terakhir diperbarui:** 2026-12-01 — disinkronkan dengan kondisi repo pasca-Batch 18, commit `6502624` dan lintasan regresi `34/34`.

---

## 1. Golden Rules (BATASAN MUTLAK — DILARANG DILANGGAR)

1. **JANGAN PERNAH MENYENTUH GARUDA CBT:**
   - Dilarang membaca, mengubah, atau menulis file di `/var/www/garuda-cbt` atau konfigurasi Nginx `/etc/nginx/sites-available/garuda-cbt`.
2. **DILARANG ME-RESTART DAEMON BERSAMA:**
   - Dilarang menjalankan `systemctl restart nginx`, `systemctl restart php8.1-fpm`, atau `systemctl restart mariadb`. Lingkungan ini adalah shared server multi-tenant.
3. **STRANGLER FIG PATTERN — JANGAN UBAH 53 CONTROLLER OBFUSCATED:**
   - 53 controller legacy di `application/controllers/` terobfuskasi (`goto` + string hex/oktal). Dilarang mengeditnya! Daftar lengkap ada di [Lampiran A](#lampiran-a--daftar-53-controller-obfuscated).
   - Untuk menambah atau memigrasikan fitur, **SELALU** buat endpoint baru di controller modern `application/controllers/Api_v1_<domain>.php` (atau `Api_v1.php` untuk domain yang sudah ada di sana) beserta service/authorization bersih di `application/libraries/`, tanpa menyentuh controller lama.
   - Endpoint publik legacy yang tidak aman dimatikan **lewat `routes.php`** (diarahkan ke `api_v1_public/legacyBlocked`), bukan dengan mengedit controller legacy.
4. **MULTI-TENANT DB ISOLATION:**
   - Jangan pernah menerima parameter `tenant_id` atau `db_name` dari payload frontend/client.
   - Semua koneksi DB tenant harus otomatis mengandalkan konstanta `NOS_TENANT_DB` yang di-resolve oleh `application/core/Saas_bootstrap.php` dari `HTTP_HOST` (`saas_domains → saas_tenants → saas_packages` di DB `nos_saas_master`).
   - Fitur per paket harus dicek lewat `NOS_TENANT_FEATURES` (`requireFeature()` di trait API).
5. **ZERO LEFTOVER TEST DATA:**
   - Setiap automated test yang dibuat atau dijalankan wajib membersihkan kembali baris data uji (*0 rows leftover* di `nos_t_demo`) **dan** file fisik uji di `uploads/`.
6. **ZERO NGINX TOUCH (DEPLOYMENT OPTION A):**
   - Routing SPA `/app/*` ditangani oleh fallback route CI3 di `application/config/routes.php` (`app`, `app/public`, `app/public/(:any)`, `app/(:any)` → `appspa/index`).
   - Aset statis dilayani otomatis oleh Nginx via `try_files $uri` ke direktori `/var/www/nos/app/assets/*`.
7. **JANGAN COMMIT RAHASIA:**
   - `.env`, `application/config/database.php`, `application/config/ai_config.php`, dan `backups/` sudah di-`.gitignore`. Untuk konfigurasi baru gunakan file `*.example`.

---

## 2. Peta Arsitektur Singkat

```
Browser ─► Nginx ─┬─► /app/assets/*  (static, hasil build Vite di /var/www/nos/app)
                  └─► index.php (CodeIgniter 3, PHP 8.1)
                         └─► core/Saas_bootstrap.php  (resolve tenant → NOS_TENANT_DB)
                               └─► config/routes.php
                                     ├─ /app/*      → Appspa.php → app/index.html (React SPA)
                                     ├─ /api/v1/*   → Api_v1_*.php → libraries/*_service.php → models
                                     └─ legacy URL  → controller lama + views AdminLTE 3
```

| Path | Isi |
|---|---|
| `application/controllers/Api_v1*.php` | Controller REST modern (±30 file, 526 route `api/v1/*`) |
| `application/libraries/` | Service (`*_service.php`), otorisasi (`*_authorization.php`), exception per domain, exporter DOCX/PPTX/XLSX, `Api_v1_controller_trait.php` |
| `application/models/` | Model CI3 per domain |
| `application/core/` | `Saas_bootstrap.php`, `MY_Security.php` |
| `application/migrations/` | Migration CI3 (saat ini baru `create_bk_audit_log`) |
| `frontend/` | **Source** SPA (jangan edit `app/` secara manual) |
| `app/` | **Output build** SPA (di-generate ulang setiap build, `emptyOutDir: true`) |
| `tests/` | Skrip E2E PHP (`test_modern_*`) + `tests/helpers/` |
| `wa_bridge/` | Bridge WhatsApp (Node.js, `server.js`) |
| `scripts/` | Backup/restore per tenant, seeder demo, setup server Ubuntu |
| `docs/`, `dokumen/` | Dokumentasi spesifikasi & audit (lihat §7) |

---

## 3. Konvensi Backend API v1

- **Controller:** `class Api_v1_<domain> extends CI_Controller` dan `use Api_v1_controller_trait;`.
- **Helper trait (`application/libraries/Api_v1_controller_trait.php`):**
  - `getJsonInput()`: baca body JSON.
  - `sendSuccess($data, $message, $meta, $code)` / `sendError($code, $errorCode, $message, $errors)`: envelope standar `{ success, data|code, message, errors?, meta: { csrf_token, ... } }`.
  - `requireAuth()`, `requirePermission($module, $ability)`, `requirePostPermission(...)`, `requireAdmin()`, `requireFeature($feature, $label)`.
  - `paginationParams()` / `paginationMeta()`: paginasi server-side.
- **Routing:** setiap endpoint baru **wajib** didaftarkan eksplisit di `application/config/routes.php` (`$route['api/v1/<domain>/<aksi>'] = 'api_v1_<domain>/<method>';`).
- **Auth:** session cookie Ion Auth + CSRF (`X-CSRF-TOKEN`, cookie `nos_csrf_cookie`), same-origin.
- **Logika bisnis** ditaruh di `libraries/<Domain>_service.php`, bukan di controller. Aturan akses ditaruh di `libraries/<Domain>_authorization.php`.

---

## 4. Arsitektur Frontend & Alur Kerja Build

- **Direktori kode sumber:** `/var/www/nos/frontend/`
- **Stack:** React 18 + TypeScript 5 + Vite 5 + Tailwind CSS v4 + Lucide React + TanStack Query/Table + React Hook Form + Zod + KaTeX + React Router 6. Tidak memakai Radix UI; primitif UI ditulis sendiri di `components/ui/`.
- **Direktori output build:** `/var/www/nos/app/` (Vite `base: '/app/'`, `outDir: '../app'`).
- **Perintah build** (menjalankan `tsc --noEmit` lalu `vite build`):
  ```bash
  cd /var/www/nos/frontend
  npm run build        # atau: npm run typecheck
  ```
- **Struktur `frontend/src/`:**
  - `app/App.tsx`: router utama `/app/*`. Semua halaman di-load secara *lazy* (`React.lazy`) dan dibungkus `ProtectedRoute` (cek permission modul).
  - `app/AppShell.tsx`: layout utama (sidebar, topbar, tenant branding, dark/light mode).
  - `app/navigation.ts`: menu & mapping modul ke path. `app/CommandPalette.tsx`: pencarian cepat.
  - `lib/api-client.ts`: `apiFetch`, `apiUpload`, `apiDownload`, `publicApiFetch` (prefix `/api/v1`, CSRF otomatis, redirect ke `/auth` saat 401).
  - `lib/permissions.ts`: cek akses modul. `lib/terminology.ts`: istilah multi-jenjang (PAUD/SD/SMP/SMA/MA/SMK).
  - `components/ui/`: `DataTable`, `Toast`, `ConfirmDialog`, dan primitif `ui.tsx`.
  - `features/<modul>/`: satu subfolder mandiri per modul.
  - `types/api.ts`: tipe envelope & payload bootstrap.

---

## 5. Modul SPA yang Sudah Selesai (22 modul di `/app/*`)

### 5.1 Modul staf/admin (di dalam `AppShell`)

| # | Route SPA | Folder `features/` | Prefix API | Controller API |
|---|---|---|---|---|
| 1 | `/app/eksekutif` | `eksekutif` | `/api/v1/eksekutif/*` | `Api_v1` |
| 2 | `/app/ai-studio` | `ai-studio` | `/api/v1/ai-studio/*`, `/api/v1/ai/*` | `Api_v1_ai`, `Api_v1_ai_knowledge` |
| 3 | `/app/presensi` | `presensi` | `/api/v1/presensi/*` | `Api_v1_presensi` |
| 4 | `/app/sdm` | `sdm` | `/api/v1/sdm/*` | `Api_v1_sdm` |
| 5 | `/app/elearning` | `elearning` | `/api/v1/elearning/*`, `/api/v1/jadwal/*` | `Api_v1_elearning`, `Api_v1_jadwal` |
| 6 | `/app/keuangan` | `keuangan` | `/api/v1/keuangan/*` | `Api_v1_keuangan` |
| 7 | `/app/keuangan-institusi` | `keuangan-institusi` | `/api/v1/keuangan/institusi/*` | `Api_v1_keuangan_institusi` |
| 8 | `/app/kurikulum` | `kurikulum` | `/api/v1/kurikulum/*` | `Api_v1_kurikulum`, `Api_v1_batch14` |
| 9 | `/app/master` | `master` (termasuk Buku Induk, Smart Import Dapodik/EMIS) | `/api/v1/master/*` | `Api_v1_master` |
| 10 | `/app/cbt` | `cbt` | `/api/v1/cbt/*` | `Api_v1_cbt`, `Api_v1_cbt_pelaksanaan` |
| 11 | `/app/rapor` | `rapor` (KM, K2013, P5 8DPL, narasi PAUD, cetak RDM) | `/api/v1/rapor/*` | `Api_v1_rapor`, `Api_v1_rapor_cetak`, `Api_v1_batch14` |
| 12 | `/app/bk` | `bk` (BK & kedisiplinan + audit log) | `/api/v1/bk/*` | `Api_v1` |
| 13 | `/app/perpustakaan` | `perpustakaan` | `/api/v1/perpustakaan/*` | `Api_v1` |
| 14 | `/app/sarpras` | `sarpras` | `/api/v1/sarpras/*` | `Api_v1` |
| 15 | `/app/humas` | `humas` | `/api/v1/humas/*` | `Api_v1` |
| 16 | `/app/users` | `users` | `/api/v1/users/*` | `Api_v1_users` |
| 17 | `/app/kesiswaan` | `kesiswaan` (talenta, OSIM, PKL SMK) | `/api/v1/kesiswaan/*` | `Api_v1`, `Api_v1_batch14` |
| 18 | `/app/operasional` | `operasional` (surat, layanan, tahfidz, akreditasi, diagnostik) | `/api/v1/operasional/*` | `Api_v1_operasional` |
| 19 | `/app/webprofile` | `webprofile` (CMS website sekolah) | `/api/v1/webprofile/*` | `Api_v1_webprofile` |
| 20 | `/app/pengaturan` | `settings` (Settings Hub, onboarding, whitelabel) | `/api/v1/settings/*` | `Api_v1_settings` |

### 5.2 Portal peran & publik

| # | Route SPA | Folder `features/` | Prefix API | Controller API |
|---|---|---|---|---|
| 21a | `/app/siswa/*`, `/app/siswa/ujian/:idJadwal` | `siswa` (portal + ruang ujian CBT, HMAC ExamBrowser) | `/api/v1/siswa/*`, `/api/v1/safety/*` | `Api_v1_siswa`, `Api_v1_safety` |
| 21b | `/app/orangtua/*` | `orangtua` (PWA orang tua) | `/api/v1/orangtua/*`, `/api/v1/safety/*` | `Api_v1_orangtua`, `Api_v1_safety` |
| 22 | `/app/public/*` | `public` (portal sekolah, PPDB, alumni, verifikasi surat, landing SaaS) | `/api/v1/public/*` | `Api_v1_public`, `Api_v1_saas_public` |
| 23 | `/app/saasowner` | `saasowner` (cockpit perusahaan 3 role, CRM, accounting, legal, maintenance) | `/api/v1/saasowner/*` | `Api_v1_saasowner` |

- `features/portal/` berisi komponen bersama portal siswa/orang tua (`PortalUi`, `SafetyPanels`: SOS GPS, laporan TPPK, dll.).
- `/app/saasowner` adalah cockpit operasional internal SaaS, standalone di luar layout global `AppShell.tsx` milik sekolah. Session/role internal `owner`, `accounting`, dan `staff_ops` disimpan terpisah dari sesi sekolah.
- URL legacy `/siswa`, `/orangtua`, `/portal`, `/ppdb`, `/alumni`, `/landing`, dan `/persuratan/verifikasi/*` sudah di-redirect ke SPA lewat `routes.php` (`appspa/*Redirect`).
- Endpoint bootstrap SPA: `GET /api/v1/bootstrap`.

---

## 6. Modul Legacy yang Belum Punya Padanan SPA Penuh (Kandidat Migrasi Berikutnya)

Modul berikut masih dilayani AdminLTE 3 / CI3 legacy. Cakupannya belum diverifikasi penuh, jadi **cek dulu sebelum mulai migrasi**:
- **Portofolio karya:** `/gurukarya`, `/siswakarya`
- **Buku Rapor legacy:** `/bukurapor` (cetak rapor modern sudah ada di `/app/rapor`)
- **Persuratan legacy (admin):** `/persuratan` (fitur surat modern ada di `/app/operasional`)
- **Ekstrakurikuler legacy:** `/dataekstra`
- **Komunikasi & intervensi belajar:** `/komunikasi`, `/intervensibelajar`
- **Panel SaaS owner & utilitas DB:** `/saasowner`, `/dbmanager`, `/dbclear`
- **Modul kelas/wali legacy (obfuscated):** `/kelas*`, `/wali*`, `/guruview`, `/hasilujian`
- **Modul CBT legacy (obfuscated):** `/cbt*` (sudah ada Command Center modern di `/app/cbt`)

---

## 7. Standar Verifikasi Wajib (Verification Gate)

> Test E2E memanggil endpoint lewat HTTPS ke host tenant demo (default `demo.nos.mabojongjati.duckdns.org`, di-resolve ke `127.0.0.1`; bisa di-override dengan env `NOS_TEST_HOST`). Artinya Nginx dan PHP-FPM harus sedang berjalan, dan **tetap jangan di-restart**.

### 7.1 Regression core (WAJIB, harus PASS 100%)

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

### 7.2 Test per batch/modul (WAJIB untuk area yang diubah)

| Area | Test |
|---|---|
| Auth policy & AI response | `test_modern_batch1a_e2e.php`, `test_modern_batch1a_ai_response.php` |
| Users | `test_modern_batch1b_users_e2e.php`, `test_modern_users_e2e.php` |
| Master | `test_modern_batch2_master_e2e.php` |
| Presensi & SDM | `test_modern_batch3_presensi_sdm_e2e.php` |
| E-learning & jadwal | `test_modern_batch4_elearning_e2e.php` |
| Kurikulum | `test_modern_batch5_kurikulum_e2e.php` |
| Keuangan | `test_modern_batch6_keuangan_e2e.php` |
| CBT | `test_modern_batch7_cbt_e2e.php` |
| Rapor | `test_modern_batch8_rapor_e2e.php` |
| AI Suite | `test_modern_batch9_ai_e2e.php`, `test_aistudio_e2e.php` |
| Operasional | `test_modern_batch10_operasional_e2e.php` |
| Publik / PPDB / Alumni / SaaS | `test_modern_batch11_public_e2e.php` |
| Portal siswa & orang tua | `test_modern_batch12_student_parent_e2e.php` |
| Settings / whitelabel | `test_modern_batch13_ux_settings_whitelabel_e2e.php` |
| Multi-jenjang & smart import | `test_modern_batch14_multijenjang_smartimport_e2e.php` |
| Student safety | `test_modern_batch15_student_safety_e2e.php` |
| BK | `test_modern_bk_e2e.php`, `test_modern_bk_authorization_e2e.php` |
| Kesiswaan | `test_modern_kesiswaan_e2e.php` |
| Perpustakaan | `test_modern_perpustakaan_e2e.php` |
| Sarpras & Humas | `test_modern_sarpras_humas_e2e.php` |

Jika frontend diubah, `cd frontend && npm run build` juga wajib sukses (typecheck + build).

### 7.3 Cek residu data uji

```bash
php -r '
$env = parse_ini_file(".env");
$pdo = new PDO("mysql:host=localhost;dbname=nos_t_demo", $env["NOS_DB_USER"] ?? "nos_app", $env["NOS_DB_PASS"] ?? "");
$count = $pdo->query("SELECT COUNT(*) FROM ews_tindak_lanjut")->fetchColumn();
echo "Residual ews rows: $count\n";
'
```
Tambahkan juga pengecekan tabel lain yang disentuh oleh test baru.

---

## 8. Konvensi Commit

- Format yang dipakai: `feat: complete batch N (ringkasan fitur)`, `feat(modernization): ...`, `fix(<modul>): ...`, `docs: ...`.
- Satu batch = satu commit berisi kode backend, frontend source, hasil build `app/`, test E2E, dan route baru.

---

## 9. Lokasi Dokumentasi Lengkap

- [01_REPOSITORY_AND_INFRA_AUDIT.md](file:///var/www/nos/docs/modernization/01_REPOSITORY_AND_INFRA_AUDIT.md): struktur repo & database.
- [02_TARGET_ARCHITECTURE_AND_ADRS.md](file:///var/www/nos/docs/modernization/02_TARGET_ARCHITECTURE_AND_ADRS.md): keputusan arsitektur (ADR).
- [03_MIGRATION_ROADMAP_AND_RISKS.md](file:///var/www/nos/docs/modernization/03_MIGRATION_ROADMAP_AND_RISKS.md): roadmap migrasi & risiko.
- [04_PHASE1_TECHNICAL_SPECIFICATION.md](file:///var/www/nos/docs/modernization/04_PHASE1_TECHNICAL_SPECIFICATION.md): spesifikasi teknis backend & frontend.
- [05_PILOT1_VERIFICATION_AND_RELEASE_GATE.md](file:///var/www/nos/docs/modernization/05_PILOT1_VERIFICATION_AND_RELEASE_GATE.md): gate verifikasi pilot.
- [06_PHASE7_RELEASE_READINESS_AND_OPERATIONS.md](file:///var/www/nos/docs/modernization/06_PHASE7_RELEASE_READINESS_AND_OPERATIONS.md): manual rilis, build, dan rollback.
- [NOS_MASTER_CONTEXT.md](file:///var/www/nos/docs/NOS_MASTER_CONTEXT.md) dan [SAAS_MASTER_CONTEXT.md](file:///var/www/nos/docs/SAAS_MASTER_CONTEXT.md): konteks produk & SaaS.
- [NOS_COMPREHENSIVE_SYSTEM_ENCYCLOPEDIA.md](file:///var/www/nos/dokumen/NOS_COMPREHENSIVE_SYSTEM_ENCYCLOPEDIA.md): ensiklopedia sistem (hanya ada di `dokumen/`).

> **Catatan:** `docs/` dan `dokumen/` berisi beberapa file dengan nama yang sama (master context, landing page, android spec, AI studio spec, dll.). Sebelum mengandalkan salah satunya, bandingkan dulu isinya.

---

## Lampiran A — Daftar 53 Controller Obfuscated

`Auth`, `Bukuinduk`, `Bukurapor`, `Cbtalokasi`, `Cbtanalisis`, `Cbtbanksoal`, `Cbtcetak`, `Cbtjadwal`, `Cbtjenis`, `Cbtnilai`, `Cbtnomorpeserta`, `Cbtpengawas`, `Cbtrekap`, `Cbtruang`, `Cbtsesi`, `Cbtsesisiswa`, `Cbtstatus`, `Cbttoken`, `Compare`, `Dashboard`, `Dataalumni`, `Dataekstra`, `Dataguru`, `Datajurusan`, `Datakelas`, `Datamapel`, `Datasiswa`, `Datatahun`, `Dbmanager`, `Guruview`, `Hasilujian`, `Install`, `Jurusanmapel`, `Kelasabsensibulanan`, `Kelasabsensiharian`, `Kelascatatan`, `Kelasjadwal`, `Kelasmaterijadwal`, `Kelasmateri`, `Kelasnilai`, `Kelasstatus`, `Pengumuman`, `Rapor`, `Settings`, `Siswa`, `Update`, `Useradmin`, `Userguru`, `Usersiswa`, `Users`, `Walicatatan`, `Walisiswa`, `Walistruktur`

> Controller legacy lain yang **tidak** diobfuskasi (mis. `Bk`, `Aistudio`, `Siswakarya`, `Keuangan`, `Kurikulum`) secara teknis bisa diedit. Meski begitu, utamakan menambah fitur lewat API v1 + SPA, dan hanya ubah controller legacy jika memang diperlukan untuk kompatibilitas.
