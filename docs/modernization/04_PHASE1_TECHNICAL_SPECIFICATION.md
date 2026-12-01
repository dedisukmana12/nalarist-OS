# Phase 1 — Technical Specification & Verification Report

**Project:** NOS Modernization  
**Date:** 2026-11-28  
**Status:** Phase 1 Complete — Ready for Founder Review Before Phase 2 Implementation  
**Scope:** Verification of Conditional Founder Decisions (`cookie_secure`, CSRF/Session, Nginx `/app/` routing) + Complete Technical Specification for Foundation & Pilot 1 (**Dashboard Eksekutif**).

---

## 1. Verification of Conditional Decision #2: HTTPS, Session, Cookie & CSRF (`OBSERVED`)

### 1.1 Tenant Domain & SSL Certificate Audit
- **Database `nos_saas_master.saas_domains` (`OBSERVED`):**
  1. `nos.mabojongjati.duckdns.org` (Tenant 1: `mabojongjati` $\rightarrow$ `nos_staging`, Primary)
  2. `demo.nos.mabojongjati.duckdns.org` (Tenant 3: `demo` $\rightarrow$ `nos_t_demo`, Primary)
  3. `127.0.0.1` & `localhost` (Tenant 1: digunakan untuk local loopback / CLI / E2E test harness)
  4. `mabojongjati.duckdns.org` (Terdaftar di tabel, namun pada Nginx vhost diarahkan ke `/var/www/garuda-cbt`)
- **Current owner domain:** `NOS_OWNER_DOMAIN=owner.nalarist-os.duckdns.org` (configured in the active `.env`; TLS certificate must include this hostname).
- **TLS Certificate (`OBSERVED` via `openssl s_client` pada `127.0.0.1:443`):**
  - **Subject:** `CN = nos.mabojongjati.duckdns.org` (Let's Encrypt `CN = YE2`, valid s/d `Feb 24 2027`).
  - **Subject Alternative Names (SANs):** `DNS:demo.nos.mabojongjati.duckdns.org`, `DNS:nos.mabojongjati.duckdns.org`.
  - *(Catatan: Jika subdomain tenant baru ditambahkan di masa depan, sertifikat wildcard atau ekspansi SAN Let's Encrypt perlu dijalankan).*

### 1.2 CodeIgniter 3 Internal Cookie & CSRF Behavior (`OBSERVED`)
Hasil pemeriksaan langsung pada `system/libraries/Session/Session.php` dan `system/core/Security.php`:
1. **Perilaku `cookie_secure` pada `Security.php` (Baris 271–274):**
   ```php
   if ($secure_cookie && ! is_https()) {
       return FALSE;
   }
   ```
   Jika `$config['cookie_secure'] = TRUE;` ditulis secara statis, maka request lokal non-HTTPS (seperti `http://127.0.0.1` atau CLI test runner tanpa flag HTTPS) akan gagal membuat cookie CSRF.
   - **Solusi Spesifikasi Phase 1:** Gunakan deteksi HTTPS dinamis di `application/config/config.php`:
     ```php
     $is_https_req = (isset($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) === 'on')
         || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
         || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
     $config['cookie_secure'] = $is_https_req;
     ```
2. **Perilaku `cookie_httponly` pada Session vs CSRF (`Session.php` Baris 168 & `Security.php` Baris 286):**
   - `Session.php` **selalu memaksa `'httponly' => TRUE`** untuk cookie session (`nos_sess_<tenant>`), tidak peduli nilai `$config['cookie_httponly']`.
   - Sebaliknya, `Security.php` memakai `config_item('cookie_httponly')` untuk `nos_csrf_cookie` dengan `'samesite' => 'Strict'`.
   - **Keputusan Teknis:** Biarkan `$config['cookie_httponly'] = FALSE;` agar `nos_sess_<tenant>` tetap **HttpOnly (aman dari XSS)** sedangkan `nos_csrf_cookie` tetap dapat dibaca atau disinkronkan oleh klien same-origin.
3. **Temuan Kritis pada `CI_Security::csrf_verify()` (`Security.php` Baris 231):**
   - Secara bawaan, CI3 hanya memeriksa `$_POST['csrf_token']` terhadap `$_COOKIE['nos_csrf_cookie']`. CI3 **tidak** membaca header `X-CSRF-TOKEN` atau payload `application/json`.
   - **Solusi Arsitektur (`application/core/MY_Security.php`):**
     Membuat ekstensi `MY_Security extends CI_Security` yang pada saat request `POST/PUT/PATCH/DELETE` menuju `/api/v1/*`:
     1. Jika header `HTTP_X_CSRF_TOKEN` tersedia dan `$_POST['csrf_token']` kosong, menyalin nilai header tersebut ke `$_POST[$this->_csrf_token_name]` sebelum memanggil `parent::csrf_verify()`.
     2. Jika CSRF gagal pada URI `/api/v1/*`, mengembalikan respons JSON standar HTTP `403` (`{"success":false,"code":"CSRF_MISMATCH","message":"Sesi keamanan kedaluwarsa, silakan muat ulang."}`) alih-alih halaman HTML `show_error()`.

---

## 2. Verification of Conditional Decision #4: Nginx `/app/` Routing, Backup & Rollback Plan (`OBSERVED`)

### 2.1 Analisis Konfigurasi Aktual `/etc/nginx/sites-available/nos`
Saat ini vhost `nos` melayani `/var/www/nos` dengan:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```
- **Fakta Menarik (`OBSERVED`):** Karena `try_files $uri` mengecek keberadaan file fisik terlebih dahulu sebelum melempar ke `/index.php`, maka:
  1. Seluruh file statis hasil build Vite di `/var/www/nos/app/assets/*.js` dan `*.css` **otomatis dilayani langsung oleh Nginx** menggunakan aturan cache `location ~* ...` tanpa perlu mengubah konfigurasi Nginx!
  2. Ketika pengguna mengakses `/app/eksekutif` (sub-route React Router), file fisik `/var/www/nos/app/eksekutif` tidak ada, sehingga Nginx meneruskannya ke `/index.php` (CodeIgniter 3).

### 2.2 Dua Opsi Implementasi Routing `/app/` (Zero-Downtime)

* **Opsi A — Zero-Nginx-Change (Melalui CI3 Route Fallback di `application/config/routes.php`):**
  - Menambahkan route di `routes.php`:
    ```php
    $route['app'] = 'appspa/index';
    $route['app/(:any)'] = 'appspa/index';
    ```
  - Controller ringan `Appspa.php` menyajikan `/var/www/nos/app/index.html` (dengan `Cache-Control: no-cache`), sedangkan seluruh bundle JS/CSS `/app/assets/*` dilayani langsung oleh Nginx (`try_files $uri`).
  - **Keunggulan:** **0% perubahan pada `/etc/nginx/`** dan **0% reload service Nginx** (sama sekali tidak menyentuh proses yang dipakai bersama `/var/www/garuda-cbt`).

* **Opsi B — Native Nginx Location Block di `/etc/nginx/sites-available/nos`:**
  - Menambahkan blok sebelum `location /`:
    ```nginx
    location ^~ /app/assets/ {
        expires 1y;
        add_header Cache-Control "public, max-age=31536000, immutable";
        access_log off;
        try_files $uri =404;
    }

    location ^~ /app {
        try_files $uri $uri/ /app/index.html;
    }
    ```
  - **Prosedur Backup & Rollback (Jika Opsi B dipilih):**
    1. Backup: `sudo cp /etc/nginx/sites-available/nos /var/www/nos/backups/nginx_nos.conf.bak.$(date +%Y%m%d_%H%M%S)`
    2. Validasi sintaks: `sudo nginx -t` (wajib `syntax is ok` & `test is successful`).
    3. Graceful reload (tanpa memutus koneksi aktif): `sudo nginx -s reload`.
    4. Rollback instan (< 5 detik jika gagal): `sudo cp /var/www/nos/backups/nginx_nos.conf.bak.* /etc/nginx/sites-available/nos && sudo nginx -t && sudo nginx -s reload`.

> **Rekomendasi Tim Engineering:** Gunakan **Opsi A (Zero-Nginx-Change)** terlebih dahulu untuk Phase 2–4 karena 100% bebas risiko terhadap shared Nginx daemon, sambil tetap melayani `/app/assets/*` secara native lewat Nginx.

---

## 3. Backend API v1 Foundation Specification (Phase 2/3 Blueprint)

### 3.1 Base API Controller (`application/core/MY_Controller.php` atau `application/libraries/ApiV1Responder.php`)
Seluruh endpoint `/api/v1/*` berada di `application/controllers/api_v1/` dan mewarisi `Api_v1_Controller`:
- **Tenant Context:** Membaca `NOS_TENANT_CODE`, `NOS_TENANT_NAME`, `NOS_TENANT_DB`, `NOS_TENANT_FEATURES` yang sudah di-resolve oleh `Saas_bootstrap.php`.
- **Session Auth Check:** Memeriksa `$this->ion_auth->logged_in()`. Jika belum login, langsung mengembalikan HTTP `401` JSON (`code: "UNAUTHENTICATED"`, `redirect: "/auth"`).
- **RBAC Helper:** `requireRole(['admin', 'guru'])` atau pemeriksaan jabatan (`id_jabatan` Kepsek/Waka). Jika ditolak, mengembalikan HTTP `403` JSON (`code: "FORBIDDEN"`).
- **CSRF Token Refresh:** Setiap respons JSON menyertakan `meta.csrf_token` terbaru (`$this->security->get_csrf_hash()`) dan `meta.tenant` (`NOS_TENANT_CODE`).

### 3.2 Core Foundation Endpoints (`/api/v1/*`)
1. **`GET /api/v1/bootstrap`**
   - Mengembalikan profil user yang sedang login, role/group (`admin`, `guru`, `siswa`, `orangtua`), jabatan guru (`is_kepsek`, `is_waka`, `is_wali`), informasi sekolah (`setting`), Tahun Pelajaran & Semester aktif (`tp_active`, `smt_active`), fitur tenant (`NOS_TENANT_FEATURES`), daftar menu navigasi sesuai hak akses, serta `csrf_token`.

---

## 4. Pilot 1 Specification — Dashboard Eksekutif & Radar EWS (`/app/eksekutif`)

Berdasarkan audit terhadap [Eksekutif.php](file:///var/www/nos/application/controllers/Eksekutif.php), [Eksekutif_model.php](file:///var/www/nos/application/models/Eksekutif_model.php), dan [views/eksekutif/index.php](file:///var/www/nos/application/views/eksekutif/index.php):

### 4.1 Aturan Bisnis & Otorisasi (`OBSERVED`)
- **Akses:** Hanya `admin` dan `guru` (di sidebar guru ditampilkan untuk Kepala Sekolah `id_jabatan === 1` dan Wakil Kepala Sekolah `id_jabatan === 2`).
- **Konteks Data:** Bergantung pada Tahun Pelajaran aktif (`id_tp`) dan Semester aktif (`id_smt`) pada database tenant (`nos_staging` / `nos_t_demo`).

### 4.2 Kontrak Endpoint REST API Pilot 1 (`application/controllers/api_v1/Eksekutif_api.php`)

#### A. `GET /api/v1/eksekutif/summary`
Mengambil seluruh KPI lintas bidang, radar EWS, dan daftar intervensi dalam 1 request terstruktur (atau difilter berdasarkan `limit` / `level_risiko`).
- **Response `200 OK`:**
```json
{
  "success": true,
  "message": "Data Dashboard Eksekutif berhasil dimuat",
  "data": {
    "period": { "id_tp": 7, "tahun": "2026/2027", "id_smt": 1, "semester": "Ganjil" },
    "kpis": {
      "total_siswa": 120,
      "total_guru": 18,
      "total_tendik": 5,
      "gtk_hadir_hari_ini": 21,
      "rata_nilai_rm": 84.5,
      "tp_perlu_bimbingan": 4,
      "projek_p5": 3,
      "disposisi_aktif": 2,
      "saldo_institusi": 45000000,
      "serapan_rkas": 62.4,
      "bk_aktif": 2,
      "remedial_aktif": 5
    },
    "ews_radar": [
      {
        "id_siswa": 14,
        "nama_siswa": "Ahmad Fauzi",
        "nis": "2026014",
        "nama_kelas": "X-A",
        "skor_risiko": 65,
        "level_risiko": "kritis",
        "sinyal_text": "1 TP di bawah KKTP • 1 kasus BK aktif • 1 tagihan tertunggak"
      }
    ],
    "intervensi_list": [
      {
        "id": 1,
        "id_siswa": 14,
        "nama_siswa": "Ahmad Fauzi",
        "nis": "2026014",
        "level_risiko": "kritis",
        "ringkasan_sinyal": "1 TP di bawah KKTP • 1 kasus BK aktif",
        "rencana_intervensi": "Home visit orang tua & pendampingan BK",
        "penanggung_jawab": "Wali Kelas & Guru BK",
        "status": "berjalan",
        "created_at": "2026-11-28 08:00:00"
      }
    ]
  },
  "meta": {
    "tenant": "demo",
    "csrf_token": "..."
  }
}
```

#### B. `POST /api/v1/eksekutif/intervensi`
Menyimpan rencana tindak lanjut intervensi siswa berisiko EWS (`Eksekutif_model::saveIntervensi`).
- **Request Body (JSON + Zod Validated):**
  - `id_siswa` (`number`, positif, wajib)
  - `level_risiko` (`"kritis" | "sedang" | "pantau"`)
  - `ringkasan_sinyal` (`string`)
  - `penanggung_jawab` (`string`, min 3 karakter, default `"Wali Kelas & Guru BK"`)
  - `rencana_intervensi` (`string`, min 5 karakter, wajib)
- **Response `201 Created`:** `{ "success": true, "message": "Rencana intervensi EWS berhasil dicatat.", "data": { "id": 2 } }`

#### C. `POST /api/v1/eksekutif/intervensi/status` (atau `PATCH /api/v1/eksekutif/intervensi/:id/status`)
Memperbarui status tindak lanjut EWS menjadi `selesai`, `berjalan`, atau `terjadwal` (`Eksekutif_model::updateIntervensiStatus`).
- **Request Body:** `{ "id": 2, "status": "selesai" }`
- **Response `200 OK`:** `{ "success": true, "message": "Status tindak lanjut EWS diperbarui." }`

---

## 5. Frontend Architecture Specification (`/var/www/nos/frontend/`)

### 5.1 Directory Structure
```text
/var/www/nos/frontend/
├── package.json
├── tsconfig.json
├── vite.config.ts          # base: '/app/', build.outDir: '../app'
├── index.html
└── src/
    ├── main.tsx
    ├── app/
    │   ├── App.tsx
    │   ├── router.tsx      # React Router v7 (/app/eksekutif, /app/ai-studio, ...)
    │   ├── providers.tsx   # QueryClientProvider + ThemeProvider
    │   └── layouts/
    │       └── AppShell.tsx # NOS Executive Emerald Sidebar + Topbar + Tenant Badge
    ├── components/
    │   ├── ui/             # shadcn/ui (Button, Card, Badge, Dialog, Table, Input, Tabs, Skeleton)
    │   └── feedback/       # ErrorBoundary, EmptyState, Toast/Sonner
    ├── features/
    │   ├── eksekutif/      # Pilot 1: ExecutiveKpiGrid, EwsRadarTable, IntervensiLogTable, IntervensiDialog
    │   └── ai-studio/      # Pilot 2 (setelah Pilot 1 lulus): Cascading Proyek, Slide, Visual, Media
    ├── lib/
    │   ├── api-client.ts   # Fetch wrapper: credentials 'include', X-CSRF-TOKEN, error normalizer
    │   └── utils.ts        # cn(), formatRupiah(), formatDate()
    └── types/
        └── api.ts          # Shared TypeScript interfaces & Zod schemas
```

### 5.2 UX Improvements pada Pilot 1 dibanding View Lama
1. **Zero Page Reload (Optimistic / Instant Query Invalidation):** Saat Kepala Sekolah menyimpan rencana intervensi atau menandai status "Tuntas", tabel Log Tindak Lanjut langsung ter-update via `TanStack Query` tanpa `window.location.reload()` (yang sebelumnya memuat ulang 180 KB HTML).
2. **Filter & Pencarian Instan pada Radar EWS:** Filter level risiko (`Semua`, `Kritis`, `Sedang`, `Pantau`) dan pencarian nama/kelas siswa secara instan menggunakan `TanStack Table`.
3. **Navigasi Hybrid Mulus:** Menu sidebar di `/app/` menampilkan modul React dengan transisi SPA instan, sementara menu yang belum dimigrasi tetap mengarah ke URL CI3 klasik dengan mulus.

---

## 6. Pilot 2 Preview — Studio AI Guru (`/app/ai-studio`)
Setelah Fondasi (Phase 2 & 3) dan Pilot 1 (**Dashboard Eksekutif**) lulus seluruh Quality Gates:
- **Pilot 2** akan memindahkan 5 sub-halaman Studio AI (`/aistudio`, `/aistudio/proyek`, `/aistudio/slide`, `/aistudio/gambar`, `/aistudio/media`) ke React `/app/ai-studio/*` dengan memanfaatkan 13 endpoint JSON yang sudah teruji 100% di `tests/test_aistudio_e2e.php`.

---

## 7. Checklist Approval untuk Memulai Phase 2 & Phase 3 (Implementasi)

Seluruh kondisi prasyarat dari Founder telah diverifikasi secara *read-only* tanpa mengubah kode produksi. Untuk memulai **Phase 2 (Frontend Foundation)**, **Phase 3 (Backend API v1 Foundation)**, dan **Pilot 1 (Dashboard Eksekutif)**, mohon persetujuan Founder atas 3 poin eksekusi berikut:

1. **Strategi Routing `/app/`:** Menyetujui penggunaan **Opsi A (Zero-Nginx-Change via CI3 Route Fallback `routes.php` + `Appspa.php`)** agar 100% tidak perlu me-reload shared Nginx service yang dipakai `/var/www/garuda-cbt`?
2. **CSRF & Cookie Hardening:** Menyetujui penerapan `$config['cookie_secure'] = $is_https_req;` (aktif otomatis di HTTPS) di `config.php` serta pembuatan `application/core/MY_Security.php` agar CI3 menerima header `X-CSRF-TOKEN` dari React JSON client?
3. **Eksekusi Pembangunan Fondasi & Pilot 1:** Menyetujui inisialisasi `/var/www/nos/frontend/` (Vite + React + TS + Tailwind v4 + `shadcn/ui`), pembuatan endpoint `/api/v1/bootstrap` & `/api/v1/eksekutif/*`, dan implementasi **Pilot 1: Dashboard Eksekutif** di `/app/eksekutif`?
