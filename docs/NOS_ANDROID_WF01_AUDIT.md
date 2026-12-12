# WF-01 Audit Report — NOS Android App Factory

> **Status:** READ-ONLY audit. Tidak ada perubahan kode, konfigurasi, atau database.
> **Tanggal Audit:** 2026-12-10
> **Auditor:** Kiro Planning Agent (WF-01 Step 1)

---

## 1. Repository Baseline

| Item | Nilai |
|---|---|
| **Branch** | `main` |
| **Commit terakhir** | `118f475` — "docs: STEP-10 final — close P3-01/P3-02, add ADR-024/025, all 10 steps done" |
| **Commit sebelumnya** | `cf5cad7` → `4588fcb` → `70adafc` → `02130c3` |
| **Status working tree** | Bersih (hanya untracked dirs `.agents/tasks/step10-review/`, `.vscode/`, `.worktrees/`, `docs/features/`) |
| **PHP** | 8.1 (CodeIgniter 3) |
| **Frontend** | React 18 + Vite (Typescript) |
| **ADR terakhir** | ADR-025 (Yayasan Rollup) |

[FACT:CODE] `git log --oneline -5` dan `git branch --show-current` dijalankan langsung.

---

## 2. Tenant Provisioning — OBSERVED Findings

### 2.1 State Machine Provisioning

[FACT:CODE] `application/models/Saasowner_model.php::provisionTenant()` — satu method 200+ baris.

**Alur saat ini (synchronous, dalam satu HTTP request):**

```
Validasi input → Cek wildcard TLS → CREATE DATABASE → COPY schema → COPY data referensi
→ Buat setting + admin user → mkdir uploads/ → BEGIN TRANS → INSERT saas_tenants
→ INSERT saas_domains → INSERT audit_log → COMMIT → (opsional) run Tenant_migration_runner
```

**Temuan kritis — potensi tenant ter-mark ready secara salah:**

[FACT:CODE] `Saasowner_model.php` baris ~207–232: Jika `Tenant_migration_runner::migrateDatabase()` melempar exception setelah `COMMIT` metadata tenant berhasil, exception tersebut hanya di-catch oleh blok `try { $runner->migrateDatabase... } catch (Throwable $e) { log_message('error', ...) }`. Artinya:
- Status `saas_tenants.status = 'trial'` sudah ter-commit ke DB.
- Domain sudah terdaftar di `saas_domains`.
- Namun migration steps (RBAC, FCM tokens table, dll.) mungkin belum lengkap.
- **Tidak ada mekanisme rollback atau flag "migration_incomplete"** pada `saas_tenants`.

**Temuan provisionng lain:**
- `wildcardTlsReady()` melakukan curl probe ke random subdomain — ini pemeriksaan **synchronous** yang bisa timeout dan blokir request (3–6 detik curl timeout).
- Tidak ada tabel `saas_android_builds`, `job_queue`, atau mekanisme durable job dispatch apapun. [OBSERVED: tidak ada file/tabel terkait Android build]
- Tidak ada kolom pada `saas_tenants` atau `saas_packages` untuk Android: tidak ada `android_package_id`, `android_app_name`, `android_signing_key_ref`, `apk_download_url`, atau sejenisnya.

### 2.2 Tenant Status Lifecycle

[FACT:CODE] `Saas_backoffice_service::ensureTenantLifecycleStatusSchema()` — status enum: `trial`, `active`, `grace_warning`, `grace_period`, `soft_readonly`, `suspended`, `expired`.

- `soft_readonly`: hanya menulis ditolak (403), baca tetap jalan.
- `suspended` dan `expired`: seluruh akses di-blokir 503 oleh `Saas_bootstrap.php`.

### 2.3 Tidak Ada Durable Job Dispatch

[OBSERVED] Tidak ada file, tabel, atau library yang mengimplementasikan job queue, background worker, atau durable task dispatch di seluruh codebase `application/`. Proses WhatsApp menggunakan tabel `wa_outbox` sebagai antrian sederhana yang di-poll oleh `wa_bridge/server.js` — ini satu-satunya pola queue yang ada. Pola ini **tidak dapat digunakan untuk Android build** (membutuhkan GitHub Actions API call, bukan WA dispatch).

---

## 3. Modern API `/api/v1/*` — OBSERVED Findings + Gap Analysis

### 3.1 Autentikasi — DUA Mekanisme Berbeda

[FACT:CODE] `application/controllers/Api.php` dan `application/controllers/Api_v1_*.php`:

**Jalur lama (`/api/*` — legacy mobile):**
- `POST /api/login` → mengembalikan **HMAC Bearer token** (custom `base64payload.signature`, TTL 30 hari)
- Semua endpoint `/api/guru/*`, `/api/branding` menggunakan `requireMobileAuth()` yang memverifikasi Bearer token ini
- Rute `/api/siswa/*` dan `/api/orangtua/*` sudah **diblokir 410** (legacyBlocked)

**Jalur modern (`/api/v1/*` — web SPA):**
- Menggunakan **session cookie + CSRF** (Ion Auth)
- `POST /api/v1/bootstrap` mengembalikan info sesi yang sudah login via cookie
- Tidak ada endpoint login/logout di bawah `/api/v1/*` — login masih lewat halaman web CI3
- `POST /api/v1/mobile/device/register` dan `GET /api/v1/mobile/device/guard` menggunakan **Ion Auth session** (bukan Bearer token)

> [OBSERVED] Ini adalah **ketidakkonsistenan autentikasi** yang paling signifikan untuk Android. APK tidak bisa menggunakan session cookie web. Jalur `/api/*` lama yang menggunakan Bearer token sudah ada tapi setengahnya di-block.

### 3.2 Inventaris Endpoint yang Ada

#### 3.2.1 Branding (Sudah Ada — Jalur Lama)
[FACT:CODE] `application/controllers/Api.php::branding()` — `GET /api/branding`

```json
{
  "nama_sekolah": "...",
  "nama_aplikasi": "...",
  "kode_sekolah": "...",
  "npsn": "...",
  "jenjang": 3,
  "logo_url": "...",
  "warna_primer": "#0F5132",  ← HARDCODED
  "warna_aksen": "#059669",   ← HARDCODED
  "tahun_ajaran": "...",
  "id_tp": ...,
  "semester": "...",
  "id_smt": ...,
  "server_time": "...",
  "kiosk_supported": true
}
```

**Gap:** `warna_primer` dan `warna_aksen` di-hardcode di controller — tidak diambil dari DB `setting`. Tidak ada endpoint `/api/v1/` modern yang setara.

#### 3.2.2 Login + Bearer Token (Sudah Ada — Jalur Lama)
[FACT:CODE] `Api.php::login()` — `POST /api/login` → mengembalikan `token`, profil `siswa`/`guru`/`orangtua`.

**Gap:** Tidak ada di bawah `/api/v1/`. APK harus menggunakan `/api/login` yang berbasis bearer token.

#### 3.2.3 FCM Device Registration
- **Lama:** `POST /api/device/register` — langsung ke tabel tanpa session validation yang kuat (hanya `user_id` dari input) [FACT:CODE] `Api.php::device_register()` baris ~292–322
- **Modern:** `POST /api/v1/mobile/device/register` → `Api_v1_mobile::register()` → memvalidasi lewat **Ion Auth session**, bukan Bearer token. Tidak bisa dipakai APK.
- **Gap:** Tidak ada endpoint FCM register yang aman untuk Bearer token auth di bawah `/api/v1/`.

#### 3.2.4 Portal Siswa (Sudah Ada — `/api/v1/siswa/`)
[FACT:CODE] `application/controllers/Api_v1_siswa.php` + routes:

| Endpoint | Status |
|---|---|
| `GET /api/v1/siswa/dashboard` | OBSERVED: Ada |
| `GET /api/v1/siswa/schedule` | OBSERVED: Ada |
| `GET /api/v1/siswa/attendance` | OBSERVED: Ada |
| `GET /api/v1/siswa/announcements` | OBSERVED: Ada |
| `GET /api/v1/siswa/cbt/schedules` | OBSERVED: Ada |
| `POST /api/v1/siswa/cbt/start` | OBSERVED: Ada |
| `POST /api/v1/siswa/cbt/violation` | OBSERVED: Ada (menggantikan `/api/siswa/log_kiosk`) |
| `POST /api/v1/siswa/cbt/finish` | OBSERVED: Ada |

**Gap autentikasi:** Semua endpoint ini menggunakan `requireAuth()` yang bergantung pada Ion Auth session cookie — tidak bisa diakses langsung dari APK berbasis Bearer token.

#### 3.2.5 Portal Orang Tua (Sudah Ada — `/api/v1/orangtua/`)
[FACT:CODE] `application/controllers/Api_v1_orangtua.php`:

| Endpoint | Status |
|---|---|
| `GET /api/v1/orangtua/children` | OBSERVED: Ada |
| `GET /api/v1/orangtua/dashboard` | OBSERVED: Ada |
| `GET /api/v1/orangtua/attendance` | OBSERVED: Ada |
| `POST /api/v1/orangtua/attendance/leave` | OBSERVED: Ada |
| `GET /api/v1/orangtua/academic` | OBSERVED: Ada |
| `GET /api/v1/orangtua/exams` | OBSERVED: Ada |
| `GET /api/v1/orangtua/finance` | OBSERVED: Ada |
| `GET /api/v1/orangtua/discipline` | OBSERVED: Ada |
| `GET /api/v1/orangtua/announcements` | OBSERVED: Ada |

**Gap autentikasi:** Sama seperti siswa — semua menggunakan Ion Auth session cookie.

#### 3.2.6 Presensi/Guru Piket (Dua Jalur — Lama & Modern)
[FACT:CODE] `application/controllers/Api.php` (lama, Bearer token):
- `POST /api/guru/scan_gerbang` — scan QR gerbang
- `GET /api/guru/radar_kbm/{jam_ke}` — radar KBM
- `POST /api/guru/checkin_kbm` — check-in KBM
- `GET /api/guru/jadwal/{id_guru}` — jadwal mengajar

[FACT:CODE] `application/controllers/Api_v1_presensi.php` (modern, session cookie):
- `POST /api/v1/presensi/gate/scan` — scan gerbang
- `GET /api/v1/presensi/kbm/context` — konteks KBM
- `POST /api/v1/presensi/kbm/checkin` — check-in KBM
- Belum ada: radar KBM di `/api/v1/` untuk tampilkan kelas kosong per jam ke-N
- Belum ada: jadwal mengajar guru di `/api/v1/`

#### 3.2.7 Keuangan Orang Tua
[FACT:CODE] `GET /api/v1/orangtua/finance` — sudah ada di modern API.
[FACT:CODE] `POST /api/v1/orangtua/finance/payment` — pembayaran BYOG sudah ada.

### 3.3 Gap Summary — Endpoint yang Dibutuhkan Android tapi Belum Ada

| Kebutuhan APK | Status | Keterangan |
|---|---|---|
| Login endpoint under `/api/v1/` yang mengembalikan Bearer token | **GAP** | Login hanya via web session. APK harus pakai `/api/login` lama |
| Token refresh (`POST /api/v1/mobile/token/refresh`) | **GAP** | Tidak ada |
| `GET /api/v1/branding` modern | **GAP** | Hanya ada `/api/branding` lama dengan warna hardcoded |
| FCM register dengan Bearer token auth | **GAP** | Endpoint modern butuh session cookie |
| Radar KBM di `/api/v1/presensi/` | **GAP** | Ada di `/api/guru/radar_kbm` lama saja |
| Jadwal mengajar guru di `/api/v1/` | **GAP** | Ada di `/api/guru/jadwal` lama saja |
| Push notification trigger (send to device) | **GAP** | FCM send belum diimplementasikan |
| Offline data sync endpoint | **GAP** | Tidak ada |
| Android build trigger endpoint | **GAP** | Tidak ada apapun |
| Android build status polling endpoint | **GAP** | Tidak ada apapun |
| APK download URL per tenant | **GAP** | Tidak ada apapun |

---

## 4. Branding Schema — OBSERVED Findings + Gap Analysis

### 4.1 Tabel `setting` (per-tenant, DB `nos_t_*`)

[FACT:CODE] `assets/app/db/master.sql` baris 1616–1648:

```sql
CREATE TABLE `setting` (
  `id_setting` int NOT NULL,
  `kode_sekolah` varchar(10),
  `sekolah` varchar(50),         -- nama sekolah
  `npsn` varchar(10),
  `nss` varchar(20),
  `jenjang` int,
  `kepsek` varchar(50),
  `nip` varchar(30),
  `alamat` longtext,
  ...
  `nama_aplikasi` varchar(100),  -- nama app white-label
  `logo_kanan` longtext,         -- bisa URL atau base64
  `logo_kiri` longtext,          -- bisa URL atau base64
  `satuan_pendidikan` varchar(1)
);
```

**Kolom yang ada:** nama, npsn, logo, nama_aplikasi, alamat, kota, provinsi, telp, email.

**Kolom yang TIDAK ada (Gap Android):**

| Kolom yang Dibutuhkan | Status |
|---|---|
| `warna_primer` | **TIDAK ADA** — hardcoded `#0F5132` di `Api.php` |
| `warna_aksen` | **TIDAK ADA** — hardcoded `#059669` di `Api.php` |
| `android_package_id` | **TIDAK ADA** — misal: `id.nos.mabojongjati` |
| `android_app_name` | **TIDAK ADA** — nama APK di Play Store/distribusi |
| `android_splash_color` | **TIDAK ADA** |
| `android_build_enabled` | **TIDAK ADA** — flag apakah APK perlu di-build |

### 4.2 Tabel `saas_tenants` (master, DB `nos_saas_master`)

[FACT:CODE] `Saasowner_model.php::provisionTenant()` — kolom yang di-insert:
`kode_tenant`, `nama_sekolah`, `db_name`, `package_id`, `status`, `trial_ends_at`, `expired_at`

[FACT:CODE] `Saas_backoffice_service.php` — kolom tambahan yang di-alter:
`ai_quota_bonus`, `ai_used_this_month`, `ai_quota_reset_ym`, `ai_mode`, `module_overrides_json`

**Kolom yang TIDAK ada untuk Android:**

| Kolom yang Dibutuhkan | Status |
|---|---|
| `android_build_status` | **TIDAK ADA** — `pending`/`building`/`ready`/`failed` |
| `android_apk_url_siswa` | **TIDAK ADA** |
| `android_apk_url_guru` | **TIDAK ADA** |
| `android_apk_url_orangtua` | **TIDAK ADA** |
| `android_build_requested_at` | **TIDAK ADA** |
| `android_build_completed_at` | **TIDAK ADA** |
| `android_keystore_ref` | **TIDAK ADA** — referensi ke signing key (tidak boleh di DB, harus di secret manager) |

### 4.3 Tabel `saas_packages` (master)

[FACT:CODE] `Saas_backoffice_service.php` baris 200–240: Tidak ada kolom terkait Android di definisi `saas_packages`. Flag `include_exambrowser` adalah yang paling dekat namun tidak terkait Android APK.

---

## 5. CI & Build Infrastructure — OBSERVED Findings

### 5.1 File `.github/workflows/ci.yml`

[FACT:CODE] `.github/workflows/ci.yml` — satu workflow dengan dua job:

**Job 1: `php-lint-and-unit-tests`** (ubuntu-latest, PHP 8.1)
- PHP syntax lint pada `application/`, `tests/`, `scripts/`
- Jalankan 10 suite unit/regression CLI PHP

**Job 2: `frontend-and-node`** (ubuntu-latest, Node 22)
- `node --check wa_bridge/server.js`
- `npm ci` + `npm run build` (Vite)
- `npm test` (Vitest)
- `npm run lint` (ESLint)

**Trigger:** `push` dan `pull_request` ke `main` atau `develop`.

**Tidak ada:**
- Android build workflow
- Gradle config atau Android project
- Keystore atau signing configuration
- Cloudflare R2 upload step
- Build artifact storage step

### 5.2 Android Project

[OBSERVED] Tidak ada direktori `android/`, `mobile/`, `app/android/`, atau file `.gradle`, `build.gradle`, `AndroidManifest.xml`, `settings.gradle` di seluruh repo.

[OBSERVED] Tidak ada Kotlin source file (`.kt`), resource XML Android, atau Jetpack Compose dependency di repo.

**Conclusion:** Android project belum pernah dibuat. Repo adalah greenfield Android.

### 5.3 Keystore & Signing

[OBSERVED] Tidak ada referensi ke Android keystore, signing key, atau GitHub Secrets untuk Android di `.github/workflows/ci.yml` atau di seluruh codebase.

---

## 6. NOS_ANDROID_MASTER_SPEC.md — Gap vs Kondisi Aktual

[FACT:DOC] `docs/NOS_ANDROID_MASTER_SPEC.md` — spesifikasi lama yang ditulis sebelum audit ini.

### 6.1 Endpoint dalam Spesifikasi Lama vs Kondisi Aktual

| Endpoint di Spec Lama | Kondisi Aktual | Status |
|---|---|---|
| `GET /api/branding` | Ada di `Api.php` | OBSERVED: Ada, tapi warna hardcoded |
| `POST /api/login` | Ada di `Api.php` | OBSERVED: Ada, Bearer token |
| `POST /api/device/register` | Ada di `Api.php` | OBSERVED: Ada, tapi validasi lemah |
| `GET /api/siswa/dashboard/{id}` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `GET /api/siswa/ujian/{id}` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `POST /api/siswa/log_kiosk` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `POST /api/guru/scan_gerbang` | Ada di `Api.php` | OBSERVED: Ada, Bearer token |
| `GET /api/guru/radar_kbm/{jam_ke}` | Ada di `Api.php` | OBSERVED: Ada, Bearer token |
| `POST /api/guru/checkin_kbm` | Ada di `Api.php` | OBSERVED: Ada, Bearer token |
| `GET /api/guru/jadwal/{id_guru}` | Ada di `Api.php` | OBSERVED: Ada, Bearer token |
| `GET /api/orangtua/anak/{user_id}` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `GET /api/orangtua/kehadiran/{id}` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `GET /api/orangtua/nilai/{id}` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `GET /api/orangtua/keuangan/{id}` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |
| `POST /api/orangtua/izin` | **Route diblokir 410** | [FACT:CODE] routes.php: `legacyBlocked` |

### 6.2 Masalah Desain di Spesifikasi Lama

1. **Client-supplied identity (`{id_siswa}`, `{user_id}` di path):** Semua endpoint lama untuk siswa dan orang tua menerima identity dari URL/body klien — ini yang menjadi alasan utama di-block (IDOR risk). Desain baru harus resolusi identity dari session/token, bukan dari input klien.

2. **Domain hardcoded:** Spesifikasi lama mencantumkan `https://nos.mabojongjati.duckdns.org` — melanggar ADR-003 (zero hardcode domain).

3. **Warna hardcoded:** `warna_primer: "#0F5132"` dan `warna_aksen: "#059669"` di-hardcode di controller, bukan dari DB `setting`.

4. **Bug kiosk violation log:** [FACT:CODE] `application/logs/log-2026-11-28.php` — 5+ error `Column 'device' cannot be null` saat `POST /api/siswa/log_kiosk` dipanggil. Bug ini ada di endpoint lama yang sekarang sudah diblokir. Endpoint modern `POST /api/v1/siswa/cbt/violation` menggantikannya.

5. **APK sebagai single APK universal:** Spec lama tidak mendefinisikan white-label build pipeline. Setiap APK seharusnya dikompilasi dengan branding masing-masing sekolah — bukan runtime white-label saja.

### 6.3 Bagian Spec yang Masih Valid

- Konsep 3 APK (Siswa, Guru, Orang Tua) — masih valid
- Konsep Bearer token untuk mobile auth — masih valid (jalur `/api/*`)
- FCM device registration — arsitektur masih valid, implementasi perlu diperbaiki
- Kiosk lockdown concept via `startLockTask()` — valid, sudah ada basis `cbtViolation` di modern API

---

## 7. ADR yang Sudah Ada (Tidak Boleh Ditimpa)

[FACT:DOC] `docs/ARCHITECTURAL_DECISIONS.md` — ADR-001 sampai ADR-025, semua Status: Final.

ADR yang paling relevan untuk Android App Factory:

| ADR | Judul | Relevansi Android |
|---|---|---|
| ADR-001 | DB-per-Tenant | APK tidak boleh menerima `tenant_id`/`db_name` dari input |
| ADR-002 | Strangler Fig | Endpoint Android harus di `Api_v1_*.php`, bukan memperluas `Api.php` lama |
| ADR-003 | Zero Hardcode Domain/Harga | Base URL APK harus dari dynamic config, bukan hardcoded |
| ADR-007 | Session Hardening | Mobile auth menggunakan Bearer token (terpisah dari web session) |
| ADR-008 | Audit Trail | Login/logout mobile wajib dicatat ke audit trail |
| ADR-016 | Frontend edit di `frontend/src/` saja | Berlaku untuk web, tidak untuk Android |

---

## 8. ADR Baru yang Diusulkan

### ADR-026 — Android UI: Kotlin + Jetpack Compose + Material 3
**Status: APPROVED** (Founder approval, pesan ke-10 di original_user_request)

Semua APK NOS Android menggunakan Kotlin + Jetpack Compose + Material 3 sebagai baseline.
XML Views tidak digunakan untuk komponen baru — Google telah menetapkan Compose First sejak Mei 2026.

**Implikasi:** Android project wajib menggunakan `minSdk 26+` (Android 8.0) untuk Compose baseline yang wajar. Target SDK mengikuti Play Store requirement aktif.

---

### ADR-027 — Android Build Worker: GitHub Actions (Branch Terpercaya, Permission Minimal)
**Status: APPROVED** (Founder approval, pesan ke-10 di original_user_request)

Build APK dijalankan oleh GitHub Actions pada branch terpercaya.

**Constraint yang harus diimplementasikan:**
- Workflow hanya boleh di-trigger dari branch `main` atau `release/*` yang terpercaya.
- Workflow runner tidak menerima kredensial database tenant (NOS_DB_HOST, NOS_DB_PASS, dsb.).
- Android signing key disimpan di **GitHub Encrypted Secrets**, bukan di repository atau database.
- Permission workflow: `contents: read`, tidak ada `write` kecuali upload artifact.
- Build di-trigger via **GitHub Actions API** (REST `POST /repos/{owner}/{repo}/actions/workflows/{id}/dispatches`) dari backend NOS, bukan dari DB tenant.

---

### ADR-028 — Android Artifact Storage: Cloudflare R2 (Private Bucket)
**Status: APPROVED** (Founder approval, pesan ke-10 di original_user_request)

APK yang telah dikompilasi disimpan di Cloudflare R2 private bucket.
`storage/android-builds/` di VPS hanya fallback sementara jika integrasi R2 belum tersedia.

**Implikasi arsitektur:**
- Backend NOS membuat pre-signed URL dari R2 untuk download per-tenant.
- URL tidak boleh permanen/publik — gunakan signed URL dengan TTL pendek (misal 15 menit).
- Bucket path: `builds/{tenant_code}/{apk_role}/{version}/nos-{role}-{tenant_code}-{version}.apk`

---

### ADR-029 — Mobile Authentication: Bearer Token via `/api/v1/auth/`
**Status: PROPOSED** (diperlukan untuk arsitektur, belum dikonfirmasi Founder)

Semua APK Android menggunakan Bearer token HMAC (pola yang sudah ada di `Api.php`) namun dipindahkan ke namespace `/api/v1/auth/`:

- `POST /api/v1/auth/login` → mengembalikan `access_token` + `refresh_token`
- `POST /api/v1/auth/refresh` → perbarui access token dari refresh token
- `POST /api/v1/auth/logout` → invalidasi token + hapus FCM device token

Token harus tenant-scoped (ADR-001), time-bounded, dan signing secret dari `NOS_APP_ENCRYPTION_KEY` (ADR tidak boleh hardcode).

---

### ADR-030 — Android White-Label: Branding dari `setting` + Kolom Baru untuk Warna
**Status: PROPOSED** (diperlukan, belum dikonfirmasi Founder)

Kolom `warna_primer` dan `warna_aksen` wajib ditambahkan ke tabel `setting` per-tenant melalui migration step baru di `Tenant_migration_runner`. Nilai default: `#0F5132` dan `#059669` (sama dengan yang saat ini hardcoded).

Endpoint `GET /api/v1/branding` modern harus mengembalikan warna dari DB, bukan hardcoded.

---

## 9. Keputusan yang Masih UNKNOWN/BLOCKED (Butuh Founder Approval)

| # | Topik | Status | Pertanyaan untuk Founder |
|---|---|---|---|
| 1 | **Package Identity Android** | UNKNOWN | `applicationId` APK tiap sekolah: satu ID universal (`id.nos.app`) dengan runtime config, atau per-tenant ID (`id.nos.mabojongjati`)? Implikasi: ID per-tenant membutuhkan build terpisah per sekolah (ribuan build potensial). |
| 2 | **Distribusi APK** | UNKNOWN | APK didistribusikan via Google Play Store (membutuhkan Play Developer account per tenant/satu account), direct download (R2 signed URL), atau keduanya? |
| 3 | **Build Trigger Policy** | UNKNOWN | Kapan build APK di-trigger? (a) Saat tenant baru diprovision otomatis, (b) Manual oleh Owner dari cockpit, (c) Saat ada perubahan branding sekolah. |
| 4 | **Signing Key per Tenant vs Shared** | BLOCKED | Jika `applicationId` unik per tenant, signing key harus unik per tenant juga (untuk Play Store). Ini membutuhkan key management yang kompleks. Jika shared satu key, semua APK bisa di-sign oleh satu keystore. Founder harus memutuskan. |
| 5 | **APK Guru: One App or Separate Role APK** | UNKNOWN | APK Guru saat ini di spec adalah app terpisah dari APK Siswa. Konfirmasi apakah APK Guru juga dikompilasi per-tenant (white-label) atau satu APK universal untuk semua sekolah. |
| 6 | **Offline Support Scope** | UNKNOWN | Seberapa luas offline support yang diperlukan? Hanya read cache (jadwal, materi), atau juga write (presensi offline, CBT offline)? CBT offline membutuhkan local storage ekstra yang kompleks. |
| 7 | **Cloudflare R2 Credentials** | BLOCKED (OPS/FOUNDER-GATED) | Akun Cloudflare R2, bucket name, access key ID, dan secret access key belum tersedia. Ini prerequisite sebelum build pipeline bisa diimplementasikan. |
| 8 | **GitHub Actions Access Token** | BLOCKED (OPS/FOUNDER-GATED) | PAT atau GitHub App credential untuk dispatch workflow dari backend NOS belum tersedia. |
| 9 | **Android minSdk** | UNKNOWN | Target Android minimum? `minSdk 24` (Android 7.0, ~6% market) atau `minSdk 26` (Android 8.0, Compose recommendation)? |
| 10 | **CBT Kiosk Mode di Android** | UNKNOWN | `startLockTask()` di Android membutuhkan device owner policy (MDM) atau Device Policy Controller. Apakah sekolah menggunakan MDM, atau kiosk mode cukup "best effort" tanpa Device Owner? |

---

## 10. Rekomendasi Revisi NOS_ANDROID_MASTER_SPEC.md

> **PERHATIAN:** Revisi spesifikasi belum diotorisasi. Bagian ini hanya berisi rekomendasi untuk dikonfirmasi Founder sebelum revisi dilakukan.

### 10.1 Bagian yang Harus Dihapus/Diganti

1. **Hapus semua endpoint `/api/siswa/*` dan `/api/orangtua/*`** — sudah diblokir 410, harus diganti dengan `/api/v1/siswa/*` dan `/api/v1/orangtua/*`.

2. **Hapus domain hardcoded** `https://nos.mabojongjati.duckdns.org` — melanggar ADR-003. Ganti dengan placeholder `{TENANT_BASE_URL}` yang di-resolve dari konfigurasi runtime APK.

3. **Perbaiki branding response** — hapus nilai hardcoded `warna_primer` dan `warna_aksen`, ganti dengan nilai dari DB yang bisa dikonfigurasi per-tenant.

4. **Tambahkan autentikasi section** — Spec lama tidak menjelaskan flow login → token → refresh → logout secara eksplisit.

### 10.2 Bagian yang Harus Ditambahkan

1. **Android Build Pipeline section** — menjelaskan:
   - Trigger endpoint dari cockpit Owner
   - GitHub Actions workflow structure (dispatch → build → sign → upload R2)
   - Build status polling endpoint
   - APK download endpoint dengan pre-signed URL

2. **ADR-026, ADR-027, ADR-028** — harus dicantumkan sebagai keputusan final.

3. **ADR-029 (Mobile Auth), ADR-030 (Branding DB)** — perlu dicantumkan setelah konfirmasi Founder.

4. **Known gaps section** — daftar 10 unknown/blocked di atas (Section 9).

5. **Data Security & Privacy section** — kiosk CBT di Android membutuhkan pertimbangan keamanan khusus:
   - Jawaban CBT tidak boleh disimpan di local storage Android yang bisa diakses user
   - Token mobile harus short-lived untuk mengurangi risiko jika device hilang
   - `Fcm_push_service::guardToken()` sudah ada untuk validasi kepemilikan token

### 10.3 Prioritas Revisi

Urutan pekerjaan yang direkomendasikan (setelah konfirmasi Founder atas Section 9):

1. **Tambah migration step** untuk kolom `warna_primer`/`warna_aksen` di tabel `setting`.
2. **Buat `GET /api/v1/branding`** (endpoint modern, auth-free) sebagai pengganti `/api/branding`.
3. **Buat `POST /api/v1/auth/login`** dan `POST /api/v1/auth/refresh` di namespace modern.
4. **Tambah kolom Android di `saas_tenants`** (`android_build_status`, `android_apk_url_*`).
5. **Buat Android project** di subdirektori `android/` dengan struktur Kotlin + Jetpack Compose + Material 3.
6. **Buat GitHub Actions workflow** `android-build.yml` untuk build + sign + upload ke R2.
7. **Buat endpoint build trigger** di Owner Cockpit (`POST /api/v1/saasowner/tenants/{id}/android-build`).

---

## Appendix A: File yang Dibaca dalam Audit Ini

| File | Relevansi |
|---|---|
| `application/core/Saas_bootstrap.php` | Tenant resolution dari HTTP_HOST |
| `application/models/Saasowner_model.php` | Provisioning flow + schema saas_tenants |
| `application/controllers/Api_v1_saasowner.php` | Endpoint provisioning + migration |
| `application/controllers/Api.php` | Legacy mobile API + Bearer token auth |
| `application/controllers/Api_v1_siswa.php` | Modern student portal API |
| `application/controllers/Api_v1_orangtua.php` | Modern parent portal API |
| `application/controllers/Api_v1_mobile.php` | FCM device registration (session-based) |
| `application/config/routes.php` | Seluruh route mapping (legacy + modern) |
| `application/libraries/Tenant_migration_runner.php` | Schema migration steps |
| `application/libraries/Fcm_push_service.php` | FCM device token management |
| `application/libraries/Saas_backoffice_service.php` | saas_packages + saas_tenants schema |
| `application/models/Sekolah_profile_model.php` | Model setting/branding per-tenant |
| `assets/app/db/master.sql` | Struktur tabel `setting` (tenant) |
| `.github/workflows/ci.yml` | CI pipeline yang ada |
| `docs/ARCHITECTURAL_DECISIONS.md` | ADR-001 s/d ADR-025 |
| `docs/NOS_ANDROID_MASTER_SPEC.md` | Spesifikasi lama |
| `application/logs/log-2026-11-28.php` | Bug kiosk violation log |

---

*Laporan ini dihasilkan dari inspeksi read-only. Tidak ada perubahan kode, konfigurasi, atau database dilakukan.*
