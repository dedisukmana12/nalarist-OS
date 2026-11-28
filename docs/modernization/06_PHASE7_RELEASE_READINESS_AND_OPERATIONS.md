# Dokumentasi Fase 7: Release Readiness, Operasional & Akseptasi Modernisasi NOS

Dokumen ini merupakan panduan kesiapan rilis (*Release Readiness*), arsitektur operasional, dan manual *deployment* serta *rollback* pasca penyelesaian seluruh fase modernisasi sistem NOS (Fase 0 hingga Fase 7).

---

## 1. Status Akseptasi Rilis (Release Gate Decision)

Berdasarkan seluruh hasil uji otomatis (*automated testing*), audit integritas data, dan inspeksi visual antarmuka (*Visual QA*), sistem modernisasi frontend NOS dinyatakan **READY FOR PRODUCTION (GO)**.

| Kriteria Evaluasi | Target / Standar | Hasil Aktual | Status |
| :--- | :--- | :--- | :---: |
| **Build Reproducibility** | `npm run build` sukses, zero error/warning blocking | Sukses (2.40s), chunks terisolasi rapi | **PASS** |
| **Automated Regression Suite** | 7 Test Suites (Phase 2 - Phase 6, Web Views, Mobile API) | 160 / 160 Test Passed (0 Failed) | **PASS** |
| **Bandwidth Optimization** | Pengurangan payload HTML/JSON > 80% | **-99.4%** (dari 1,437.8 KB menjadi 8.4 KB) | **PASS** |
| **Data Master Server-Side Pagination** | Response time < 50ms, projection whitelisting | 2.9ms - 4.1ms, zero field leaks | **PASS** |
| **Multi-Tenant Session Isolation** | Cookie tenant terisolasi, cross-tenant rejected | HTTP 401 Unauthorized terverifikasi | **PASS** |
| **Security & CSRF Protection** | Cookie secure on HTTPS, `X-CSRF-TOKEN` bridge | HTTP 403 CSRF_MISMATCH terverifikasi | **PASS** |
| **RBAC Enforcement** | Akun siswa diblokir dari endpoint administratif | HTTP 403 Forbidden terverifikasi | **PASS** |
| **Database Hygiene** | Tidak ada residu data test di database tenant | 0 rows residu di database `nos_t_demo` | **PASS** |
| **Zero Side-Effects Boundary** | Folder & servis `garuda-cbt` tidak tersentuh | 100% untouched, daemon un-restarted | **PASS** |

---

## 2. Inventaris Modul Modern & Endpoint API v1

Sistem modern NOS berjalan secara berdampingan (*co-existence*) menggunakan pola **Strangler Fig Pattern**. Pengguna dapat mengakses modul modern melalui prefix `/app/*`, sementara 57 modul legacy CI3 tetap beroperasi 100% tanpa gangguan.

### A. Modul React SPA (`/app/*`)

| # | Route SPA | Modul | Deskripsi Fitur Utama | Chunk Size (gzip) |
| :-: | :--- | :--- | :--- | :---: |
| 1 | `/app/eksekutif` | **Dashboard Eksekutif** | Radar Early Warning System (EWS), krisis presensi/keuangan, form tindak lanjut realtime. | 121.3 KB (shared shell) |
| 2 | `/app/ai-studio` | **Studio AI Guru** | Generator perangkat ajar BSKAP 046/2025, 8 Dimensi Profil Pelajar, ekspor PPTX & SVG media. | 7.79 KB (lazy) |
| 3 | `/app/presensi` | **Presensi & Radar KBM** | Live monitoring KBM kelas, verifikasi izin/sakit siswa, statistik kehadiran. | 2.98 KB (lazy) |
| 4 | `/app/keuangan` | **Keuangan Siswa** | Rekap tagihan/tunggakan, verifikasi bukti transfer pembayaran realtime. | 2.75 KB (lazy) |
| 5 | `/app/kurikulum` | **Kurikulum & Modul Ajar** | Audit perangkat ajar guru (ATP, Modul Ajar, Modul Projek P5/8DPL). | 2.66 KB (lazy) |
| 6 | `/app/master` | **Data Master Server-Side** | Server-side paginated tables untuk Siswa, Guru, Kelas, dan CRUD Mata Pelajaran. | 3.94 KB (lazy) |
| 7 | `/app/cbt` | **CBT Command Center** | Monitoring jadwal ujian realtime, auto token generator 15-menit, reset status siswa. | 2.79 KB (lazy) |
| 8 | `/app/rapor` | **Rapor Merdeka 8DPL** | Monitoring input nilai mapel guru, progres projek 8DPL, cetak rapor preview. | 2.11 KB (lazy) |

### B. RESTful API v1 Endpoints (`/api/v1/*`)

Seluruh endpoint di bawah ini mengembalikan payload JSON terstandardisasi `{ success: bool, data: [...], message?: string }` dengan penanganan otentikasi session tenant, RBAC, dan validasi CSRF:

1. **Bootstrap & Autentikasi:**
   - `GET /api/v1/bootstrap` — Mengambil metadata tenant aktif, profil user, dan token CSRF.
2. **Dashboard Eksekutif:**
   - `GET /api/v1/eksekutif/summary` — Agregasi statistik sekolah dan radar krisis EWS.
   - `POST /api/v1/eksekutif/intervensi` — Rekam aksi tindak lanjut EWS (Membutuhkan CSRF).
   - `POST /api/v1/eksekutif/intervensi/status` — Pembaruan status intervensi.
3. **Studio AI Guru:**
   - `GET /api/v1/ai-studio/overview` — Daftar proyek modul ajar & media terbit.
   - `POST /api/v1/ai-studio/proyek` — Simpan draft/finalisasi proyek modul ajar.
   - `POST /api/v1/ai-studio/proyek/derive-tp` — Ekstraksi Alur Tujuan Pembelajaran.
   - `POST /api/v1/ai-studio/slide` — Generate presentasi slide interaktif (.pptx).
   - `POST /api/v1/ai-studio/gambar` — Generate ilustrasi diagram instruksional (.svg).
   - `POST /api/v1/ai-studio/media/publish` — Publikasi materi ke kelas siswa.
   - `POST /api/v1/ai-studio/media/delete` & `proyek/delete` — Penghapusan aset guru.
4. **Presensi:**
   - `GET /api/v1/presensi/overview` — Live feed presensi gerbang & radar KBM.
   - `POST /api/v1/presensi/izin/review` — Persetujuan/penolakan surat izin sakit.
5. **Keuangan:**
   - `GET /api/v1/keuangan/overview` — Rekapitulasi kas dan daftar konfirmasi transfer.
   - `POST /api/v1/keuangan/verifikasi` — Approval pembayaran SPP/administrasi.
6. **Kurikulum:**
   - `GET /api/v1/kurikulum/overview` — Rekap perangkat ajar per jenjang/guru.
   - `POST /api/v1/kurikulum/perangkat/verify` — Validasi kelayakan dokumen pengajaran.
7. **Data Master:**
   - `GET /api/v1/master/stats` — Agregat jumlah data master.
   - `GET /api/v1/master/{siswa,guru,kelas,mapel}` — Query dengan parameter `page`, `per_page`, `search`, `sort_by`, `sort_dir`.
   - `POST /api/v1/master/mapel/save` — Create/Update mata pelajaran.
   - `POST /api/v1/master/mapel/delete` — Soft/Hard delete mata pelajaran.
8. **CBT & Rapor:**
   - `GET /api/v1/cbt/overview` — Status aktif jadwal ujian dan token valid saat ini.
   - `POST /api/v1/cbt/token/generate` — Generate manual token ujian baru.
   - `POST /api/v1/cbt/reset-peserta` — Buka kunci ujian siswa yang terputus.
   - `GET /api/v1/rapor/overview` — Kelengkapan nilai guru & status projek 8DPL.

---

## 3. Hasil Pengujian Regresi Lengkap (Full Regression Results)

Pengujian dilakukan pada lingkungan staging/demo terisolasi dengan hasil 100% hijau:

```text
================================================================================
TEST RUNNER SUMMARY: NOS MODERNIZATION TEST MATRIX
================================================================================
1. test_modern_phase2_pilot1_e2e.php      : 25 / 25 PASSED  (0 Failed)
2. test_modern_pilot2_aistudio_e2e.php    : 16 / 16 PASSED  (0 Failed)
3. test_modern_phase4_e2e.php             : 21 / 21 PASSED  (0 Failed)
4. test_modern_phase5_master_e2e.php      : 13 / 13 PASSED  (0 Failed)
5. test_modern_phase6_cbt_rapor_e2e.php   : 12 / 12 PASSED  (0 Failed)
6. test_web_views_audit.php (Legacy CI3)  : 57 / 57 PASSED  (0 Failed)
7. test_mobile_api_e2e.php (Mobile App)   : 16 / 16 PASSED  (0 Failed)
--------------------------------------------------------------------------------
TOTAL SUITES PASSED                       : 160 / 160 (100% Success Rate)
================================================================================
```

---

## 4. Prosedur Build & Deployment Produksi (Zero Nginx Touch)

Modernisasi ini menggunakan **Deployment Option A (Zero-Nginx-Change)**:
- Nginx melayani berkas statis secara langsung via `try_files $uri` yang mengarah ke `/var/www/nos/app/assets/*`.
- SPA routing ditangani secara otomatis melalui fallback route CodeIgniter 3 di `application/config/routes.php`:
  ```php
  $route['app'] = 'appspa/index';
  $route['app/(:any)'] = 'appspa/index';
  ```

### Panduan Kompilasi Build Produksi

Apabila terdapat perubahan pada frontend di masa depan:

1. Masuk ke direktori frontend:
   ```bash
   cd /var/www/nos/frontend
   ```
2. Jalankan build:
   ```bash
   npm run build
   ```
3. Vite akan mengkompilasi aset TypeScript & Tailwind v4 ke dalam direktori `/var/www/nos/app/`:
   - `/var/www/nos/app/index.html` (Entry point SPA)
   - `/var/www/nos/app/assets/*` (Bundled JS & CSS)
4. Pastikan kepemilikan berkas tetap rapi:
   ```bash
   chown -R ubuntu:ubuntu /var/www/nos/app /var/www/nos/frontend/dist
   ```

Tidak ada kebutuhan untuk me-restart Nginx, PHP-FPM, atau MariaDB.

---

## 5. Prosedur Rollback Cepat (Emergency Rollback Playbook)

Apabila terjadi kendala tak terduga pada antarmuka modern di lingkungan produksi, rollback dapat dilakukan seketika dalam hitungan detik tanpa *downtime*:

### Opsi 1: Nonaktifkan Route SPA (Instant Soft-Rollback, ~5 detik)
Edit berkas `application/config/routes.php`:
```php
// Nonaktifkan route SPA sementara
// $route['app'] = 'appspa/index';
// $route['app/(:any)'] = 'appspa/index';
```
Pengguna yang mengakses `/app/*` akan menerima 404, dan navigasi aplikasi otomatis menggunakan rute legacy AdminLTE 3 (`/dashboard`, `/datasiswa`, `/cbtjadwal`, dll.) yang tetap utuh.

### Opsi 2: Git Rollback Tag/Commit (~15 detik)
Kembalikan commit ke versi sebelumnya:
```bash
cd /var/www/nos
git revert HEAD --no-edit
cd frontend && npm run build
```

---

## 6. Batasan & Prinsip Keamanan Lingkungan Bersama (Shared Environment)

1. **Garuda CBT Isolation:**
   - Jalur direktori `/var/www/garuda-cbt` dan konfigurasi `/etc/nginx/sites-available/garuda-cbt` tidak pernah disentuh dan tidak boleh dimodifikasi oleh proses deployment NOS.
2. **Shared Daemons Stability:**
   - Daemon `nginx`, `php8.1-fpm`, dan `mariadb` dipakai bersama oleh multi-tenant dan aplikasi CBT. Segala bentuk perintah `systemctl restart` dilarang keras kecuali saat *maintenance window* terjadwal.
3. **Multi-Tenant Database Safety:**
   - Setiap mutasi skema database wajib diuji coba terlebih dahulu pada tenant staging/demo (`nos_t_demo`) sebelum disebarkan ke database tenant produksi (`nos_t_*`).
   - Seluruh automated test wajib membersihkan seluruh artefak data uji (*zero leftover test rows*).
