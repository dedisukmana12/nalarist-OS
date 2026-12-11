# NOS Android App Factory — Master Specification

> **Dokumen ini adalah panduan implementasi lengkap untuk Android Studio.**  
> Simpan sebagai `NOS_BACKEND_SPEC.md` di root project Android Studio Anda.  
> **Versi:** 2.2 — Diperbarui dengan WF-08 (R2 pre-signed URL service, SHA-256 checksums, artifact retention).  
> **Tanggal:** 2026-12-11 (diperbarui WF-08)  
>
> **Label status:**
> - `[OBSERVED]` — Terverifikasi dari inspeksi kode aktual
> - `[APPROVED]` — Keputusan final Founder
> - `[PROPOSED]` — Diperlukan secara teknis, belum diimplementasikan
> - `[GAP]` — Endpoint/fitur yang dibutuhkan APK tapi belum ada di backend
> - `[UNKNOWN]` — Belum diputuskan / butuh klarifikasi
> - `[BLOCKED]` — Menunggu prasyarat eksternal (OPS/FOUNDER-GATED)

---

## 1. Ringkasan & Tujuan

**NOS (Nalarist Operating System)** adalah platform SaaS multi-tenant untuk manajemen sekolah dan madrasah. Android App Factory adalah komponen yang memungkinkan setiap sekolah memiliki tiga APK beridentitas eksklusif.

**Target akhir:** Satu kali pendaftaran tenant → Owner Cockpit → tiga APK white-label siap unduh dan instal.

| Komponen | Nilai |
|---|---|
| **Backend** | CodeIgniter 3 (PHP 8.1) + MySQL; multi-tenant DB-per-tenant |
| **Base URL APK** | `{TENANT_BASE_URL}` — di-resolve dari `HTTP_HOST` per tenant; zero hardcode domain |
| **Jumlah APK per tenant** | 3 — Siswa, Guru, Orang Tua [APPROVED] |
| **Package ID** | `id.nos.{kode_sekolah}.{role}` — per-tenant [APPROVED] |
| **Distribusi** | Direct download via Cloudflare R2 pre-signed URL (TTL 15 menit) [APPROVED] |
| **Build trigger** | Manual dari Owner Cockpit — tidak otomatis saat provisioning [APPROVED] |
| **Status Android project** | UI Screens selesai (WF-05), WF-08 storage & security selesai [OBSERVED: `android/` dir tersedia di repo NOS] |

---

## 2. Keputusan Arsitektur (ADR-026 s/d ADR-033)

Semua keputusan berikut dicatat lengkap di `docs/ARCHITECTURAL_DECISIONS.md`. Ringkasan:

| ADR | Judul | Status |
|---|---|---|
| ADR-026 | Android UI: Kotlin + Jetpack Compose + Material 3; minSdk 26 | APPROVED |
| ADR-027 | Build Worker: GitHub Actions, branch terpercaya, permission minimal, signing di GitHub Secrets | APPROVED |
| ADR-028 | Artifact Storage: Cloudflare R2 private bucket, pre-signed URL TTL 15 menit | APPROVED |
| ADR-029 | Package Identity: per-tenant `id.nos.{kode_sekolah}.{role}` | APPROVED |
| ADR-030 | Build Trigger: manual dari Owner Cockpit (tidak otomatis saat provisioning) | APPROVED |
| ADR-031 | Signing: satu shared keystore di GitHub Encrypted Secrets | APPROVED |
| ADR-032 | Offline Support: CBT + presensi (write ke Room DB, sync saat online) | APPROVED |
| ADR-033 | Kiosk CBT: best-effort `startLockTask()` tanpa MDM/Device Owner | APPROVED |

> Jangan memutuskan ulang ADR di atas tanpa otorisasi Founder. Lihat `docs/ARCHITECTURAL_DECISIONS.md` untuk isi lengkap.

---

## 3. Tiga APK White-Label

### 3.1 NOS Siswa (`id.nos.{kode_sekolah}.siswa`) [APPROVED]

**Deskripsi:** APK 2-in-1 — Mode Harian + Mode Kiosk CBT.

| Fitur | Mode | Status Backend |
|---|---|---|
| Dashboard harian (presensi, jadwal, pengumuman) | Harian | [OBSERVED] endpoint ada di `/api/v1/siswa/*` |
| Jadwal CBT | Harian | [OBSERVED] `/api/v1/siswa/cbt/schedules` |
| Mulai ujian CBT + masuk kiosk mode | Kiosk | [OBSERVED] `/api/v1/siswa/cbt/start` |
| Kirim jawaban + keluar kiosk mode | Kiosk | [OBSERVED] `/api/v1/siswa/cbt/finish` |
| Log pelanggaran kiosk | Kiosk | [OBSERVED] `/api/v1/siswa/cbt/violation` |
| Offline CBT (soal + jawaban disimpan lokal) | Harian/Kiosk | [PROPOSED] butuh `POST /api/v1/siswa/offline/sync` |
| Offline presensi (check-in saat jaringan putus) | Harian | [PROPOSED] butuh sync endpoint |

### 3.2 NOS Guru (`id.nos.{kode_sekolah}.guru`) [APPROVED]

**Deskripsi:** APK piket dan KBM — scanner gerbang, check-in jurnal, pantauan kelas.

| Fitur | Status Backend |
|---|---|
| Scanner gerbang presensi QR | [OBSERVED] `/api/guru/scan_gerbang` (jalur lama, Bearer token) |
| Check-in KBM & jurnal mengajar | [OBSERVED] `/api/guru/checkin_kbm` (jalur lama) |
| Radar kelas kosong per jam ke-N | [OBSERVED] `/api/guru/radar_kbm/{jam_ke}` (jalur lama) |
| Jadwal mengajar | [OBSERVED] `/api/guru/jadwal/{id_guru}` (jalur lama) |
| Versi modern radar KBM | [GAP] belum ada di `/api/v1/presensi/` |
| Versi modern jadwal mengajar | [GAP] belum ada di `/api/v1/guru/` |

### 3.3 NOS Orang Tua (`id.nos.{kode_sekolah}.orangtua`) [APPROVED]

**Deskripsi:** APK monitoring — presensi real-time, nilai, keuangan, izin.

| Fitur | Status Backend |
|---|---|
| Daftar anak | [OBSERVED] `/api/v1/orangtua/children` |
| Dashboard | [OBSERVED] `/api/v1/orangtua/dashboard` |
| Log presensi real-time | [OBSERVED] `/api/v1/orangtua/attendance` |
| Pengajuan izin | [OBSERVED] `POST /api/v1/orangtua/attendance/leave` |
| Nilai & CBT | [OBSERVED] `/api/v1/orangtua/academic`, `/api/v1/orangtua/exams` |
| Status SPP & keuangan | [OBSERVED] `/api/v1/orangtua/finance` |
| Pembayaran BYOG | [OBSERVED] `POST /api/v1/orangtua/finance/payment` |
| Data kedisiplinan | [OBSERVED] `/api/v1/orangtua/discipline` |
| Pengumuman | [OBSERVED] `/api/v1/orangtua/announcements` |

---

## 4. Branding & Tenant Configuration

### 4.1 Endpoint Branding

| Endpoint | Status | Keterangan |
|---|---|---|
| `GET {TENANT_BASE_URL}/api/branding` | [OBSERVED: Ada] | Jalur lama; warna hardcoded |
| `GET {TENANT_BASE_URL}/api/v1/branding` | [GAP] | Belum ada; warna harus dari DB |

**APK harus menggunakan `/api/v1/branding`** (endpoint modern) setelah diimplementasikan. Sementara belum ada, gunakan `/api/branding` lama sebagai fallback.

**Response yang diharapkan dari `/api/v1/branding` (setelah diimplementasikan):**
```json
{
  "status": true,
  "code": 200,
  "data": {
    "nama_sekolah": "MA BojongJati",
    "nama_aplikasi": "MA BOJONGJATI",
    "kode_sekolah": "mabojongjati",
    "npsn": "20280225",
    "jenjang": 3,
    "logo_url": "{TENANT_BASE_URL}/uploads/settings/logo_kiri.png",
    "warna_primer": "#0F5132",
    "warna_aksen": "#059669",
    "tahun_ajaran": "2026/2027",
    "semester": "Ganjil",
    "id_smt": 1,
    "server_time": "2026-12-10T07:00:00+07:00"
  }
}
```

### 4.2 Kolom DB yang Ada di Tabel `setting` [OBSERVED]

[FACT:CODE] `assets/app/db/master.sql` — tabel `setting` per-tenant:

| Kolom | Tipe | Ada? |
|---|---|---|
| `kode_sekolah` | `VARCHAR(10)` | ✅ Ada |
| `sekolah` | `VARCHAR(50)` | ✅ Ada |
| `nama_aplikasi` | `VARCHAR(100)` | ✅ Ada |
| `logo_kanan` | `LONGTEXT` | ✅ Ada |
| `logo_kiri` | `LONGTEXT` | ✅ Ada |
| `npsn` | `VARCHAR(10)` | ✅ Ada |
| `jenjang` | `INT` | ✅ Ada |
| **`warna_primer`** | `VARCHAR(7)` | ❌ **Belum ada — butuh migration** |
| **`warna_aksen`** | `VARCHAR(7)` | ❌ **Belum ada — butuh migration** |

**Saat ini:** `warna_primer` (`#0F5132`) dan `warna_aksen` (`#059669`) di-hardcode di `application/controllers/Api.php::branding()` [OBSERVED].

### 4.3 Kolom yang Harus Ditambahkan via Migration [PROPOSED]

```sql
-- Migration step: 20261210_setting_android_branding_colors
-- Konvensi ADR-010: nama snake_case, idempoten
ALTER TABLE `setting`
  ADD COLUMN IF NOT EXISTS `warna_primer` VARCHAR(7) NOT NULL DEFAULT '#0F5132',
  ADD COLUMN IF NOT EXISTS `warna_aksen`  VARCHAR(7) NOT NULL DEFAULT '#059669';
```

Daftarkan sebagai step di `application/libraries/Tenant_migration_runner.php`.

---

## 5. Autentikasi Mobile

### 5.1 Situasi Saat Ini [OBSERVED]

Ada dua mekanisme autentikasi yang tidak konsisten:

| Jalur | Mekanisme | Status |
|---|---|---|
| `POST /api/login` (jalur lama, `Api.php`) | Bearer token HMAC custom; TTL 30 hari | [OBSERVED: Ada] |
| `POST /api/v1/*` (jalur modern) | Ion Auth session cookie | [OBSERVED: Ada; tidak bisa dipakai APK] |

**APK tidak bisa menggunakan session cookie.** Semua endpoint modern `/api/v1/siswa/*` dan `/api/v1/orangtua/*` saat ini hanya mendukung session cookie — ini adalah gap autentikasi utama.

### 5.2 Target: Bearer Token di `/api/v1/auth/` [PROPOSED]

Endpoint auth baru yang harus dibuat di `application/controllers/Api_v1_auth.php`:

```
POST {TENANT_BASE_URL}/api/v1/auth/login
POST {TENANT_BASE_URL}/api/v1/auth/refresh
POST {TENANT_BASE_URL}/api/v1/auth/logout
```

**Token lifecycle:**

```
APK → POST /api/v1/auth/login (username, password)
    ← { access_token, refresh_token, expires_in, role, profil }

APK → (kirim Bearer token di setiap request: Authorization: Bearer {access_token})

APK → POST /api/v1/auth/refresh (refresh_token)
    ← { access_token, expires_in }

APK → POST /api/v1/auth/logout (refresh_token)
    ← 200 OK (token + FCM device token diinvalidasi)
```

**Ketentuan implementasi:**
- Token harus tenant-scoped (ADR-001): tidak boleh dipakai lintas tenant
- Signing secret dari `NOS_APP_ENCRYPTION_KEY` di `.env` (ADR-003)
- Login dan logout wajib dicatat ke audit trail (ADR-008): `auth.login`, `auth.logout`
- Token `access_token` short-lived (rekomendasi: 1–8 jam); `refresh_token` long-lived (rekomendasi: 30 hari)

### 5.3 Strategi Transisi

Sampai `/api/v1/auth/login` diimplementasikan, APK menggunakan `/api/login` lama (jalur `Api.php`):
- **APK Guru:** `/api/login` → gunakan endpoint guru lama (`/api/guru/*`) yang sudah Bearer token
- **APK Siswa & Orang Tua:** `/api/login` lama tersedia, tapi endpoint siswa/orang tua di `/api/v1/` belum bisa diakses dengan Bearer token — butuh implementasi WF-04

---

## 6. API Contract — Endpoint yang Sudah Ada [OBSERVED]

> Semua klaim `[OBSERVED]` diverifikasi dari inspeksi kode di `docs/NOS_ANDROID_WF01_AUDIT.md §3`.

### 6.1 Jalur Lama (`Api.php`) — Bearer Token

Endpoint ini menggunakan HMAC Bearer token dari `POST /api/login`. Dapat langsung dipakai APK.

```
POST   {TENANT_BASE_URL}/api/login                    — Login unified (siswa/guru/orangtua)
GET    {TENANT_BASE_URL}/api/branding                 — Branding (warna hardcoded)
POST   {TENANT_BASE_URL}/api/device/register          — FCM token register (validasi lemah)
POST   {TENANT_BASE_URL}/api/guru/scan_gerbang        — Scan QR gerbang presensi
GET    {TENANT_BASE_URL}/api/guru/radar_kbm/{jam_ke}  — Radar kelas kosong
POST   {TENANT_BASE_URL}/api/guru/checkin_kbm         — Check-in KBM
GET    {TENANT_BASE_URL}/api/guru/jadwal/{id_guru}    — Jadwal mengajar guru
```

**Endpoint yang diblokir 410 (JANGAN gunakan):**
```
/api/siswa/*      — semua diblokir via routes.php
/api/orangtua/*   — semua diblokir via routes.php
```

### 6.2 Jalur Modern (`Api_v1_*.php`) — Saat Ini: Session Cookie

Endpoint ini menggunakan Ion Auth session cookie. **Belum bisa diakses APK sampai WF-04 selesai.**  
Setelah WF-04 (Bearer token di `/api/v1/auth/`), semua endpoint berikut akan bisa diakses APK.

**Portal Siswa** (`Api_v1_siswa.php`):
```
GET    {TENANT_BASE_URL}/api/v1/siswa/dashboard         — Dashboard harian
GET    {TENANT_BASE_URL}/api/v1/siswa/schedule          — Jadwal
GET    {TENANT_BASE_URL}/api/v1/siswa/attendance        — Presensi
GET    {TENANT_BASE_URL}/api/v1/siswa/announcements     — Pengumuman
GET    {TENANT_BASE_URL}/api/v1/siswa/cbt/schedules     — Jadwal CBT
POST   {TENANT_BASE_URL}/api/v1/siswa/cbt/start         — Mulai CBT
POST   {TENANT_BASE_URL}/api/v1/siswa/cbt/finish        — Selesai CBT
POST   {TENANT_BASE_URL}/api/v1/siswa/cbt/violation     — Log pelanggaran kiosk
```

**Portal Orang Tua** (`Api_v1_orangtua.php`):
```
GET    {TENANT_BASE_URL}/api/v1/orangtua/children             — Daftar anak
GET    {TENANT_BASE_URL}/api/v1/orangtua/dashboard            — Dashboard
GET    {TENANT_BASE_URL}/api/v1/orangtua/attendance           — Kehadiran
POST   {TENANT_BASE_URL}/api/v1/orangtua/attendance/leave     — Pengajuan izin
GET    {TENANT_BASE_URL}/api/v1/orangtua/academic             — Nilai akademik
GET    {TENANT_BASE_URL}/api/v1/orangtua/exams                — Hasil CBT
GET    {TENANT_BASE_URL}/api/v1/orangtua/finance              — Keuangan/SPP
POST   {TENANT_BASE_URL}/api/v1/orangtua/finance/payment      — Pembayaran BYOG
GET    {TENANT_BASE_URL}/api/v1/orangtua/discipline           — Kedisiplinan
GET    {TENANT_BASE_URL}/api/v1/orangtua/announcements        — Pengumuman
```

**Presensi** (`Api_v1_presensi.php`):
```
POST   {TENANT_BASE_URL}/api/v1/presensi/gate/scan      — Scan gerbang (modern)
GET    {TENANT_BASE_URL}/api/v1/presensi/kbm/context    — Konteks KBM
POST   {TENANT_BASE_URL}/api/v1/presensi/kbm/checkin    — Check-in KBM (modern)
```

---

## 7. API Contract — Endpoint yang Belum Ada [GAP]

Endpoint berikut harus dibuat di backend sebelum APK bisa berfungsi penuh.

| Endpoint | Prioritas | Workstream | Keterangan |
|---|---|---|---|
| `POST /api/v1/auth/login` | P0 | WF-04 | ✅ **DONE** — `Api_v1_auth.php` + `Mobile_auth_service.php`; Bearer token HMAC-SHA256; tenant-scoped |
| `POST /api/v1/auth/refresh` | P0 | WF-04 | ✅ **DONE** — `/api/v1/auth/refresh` |
| `POST /api/v1/auth/logout` | P0 | WF-04 | ✅ **DONE** — `/api/v1/auth/logout` |
| `GET /api/v1/branding` | P0 | WF-03 | ✅ **DONE** — `Api_v1_public::brandingV1()`; warna dari DB, fallback ke defaults |
| `POST /api/v1/mobile/fcm/register` | P1 | WF-04 | FCM register dengan Bearer token auth |
| `GET /api/v1/presensi/radar/{jam_ke}` | P1 | WF-05 | Radar KBM modern (ada di lama: `/api/guru/radar_kbm/{jam_ke}`) |
| `GET /api/v1/guru/jadwal` | P1 | WF-05 | Jadwal mengajar modern (ada di lama: `/api/guru/jadwal/{id_guru}`) |
| `POST /api/v1/saasowner/tenants/{kode_tenant}/android-build` | P1 | WF-06 | ✅ **DONE** — `triggerAndroidBuild` in `Api_v1_saasowner.php`; owner auth, 409 guard, GH Actions dispatch via `NOS_GH_PAT_ANDROID_BUILD`, audit log [OBSERVED] |
| `GET /api/v1/saasowner/tenants/{kode_tenant}/android-build/status` | P1 | WF-06 | ✅ **DONE** — `androidBuildStatus` in `Api_v1_saasowner.php`; owner auth, pre-signed R2 URL TTL 900s [OBSERVED] |
| `GET /api/v1/saasowner/tenants/{id}/android-download` | P1 | WF-05 | Generate signed URL download APK per role |
| `POST /api/v1/siswa/offline/sync` | P2 | WF-08 | Batch upload jawaban CBT + presensi offline |
| Push notification (FCM send) | P2 | WF-08 | FCM send ke device; perlu evaluasi Firebase Admin SDK [UNKNOWN] |

---

## 8. Android Build Pipeline

### 8.1 Trigger dari Owner Cockpit [APPROVED ADR-030]

```
Owner klik "Build APK" di /app/saasowner
  │
  ▼
POST /api/v1/saasowner/tenants/{id}/android-build [OBSERVED]
  │  Body: { "roles": ["siswa", "guru", "orangtua"] }
  │
  ▼
Backend NOS:
  1. Set saas_tenants.android_build_status = 'pending'
  2. Set saas_tenants.android_build_requested_at = NOW()
  3. Panggil GitHub Actions REST API:
     POST https://api.github.com/repos/{owner}/{repo}/actions/workflows/android-build.yml/dispatches
     Authorization: Bearer {GITHUB_PAT}  [BLOCKED: PAT belum tersedia]
     Body: { "ref": "main", "inputs": { "tenant_code": "...", "package_id_prefix": "id.nos.mabojongjati" } }
  │
  ▼
GitHub Actions runner [APPROVED ADR-027]:
  1. Checkout repo
  2. Setup JDK 17
  3. Ambil signing key dari GitHub Secrets (ANDROID_KEYSTORE_BASE64)
  4. Gradle build untuk 3 APK (siswa, guru, orangtua)
  5. Sign APK dengan shared keystore [APPROVED ADR-031]
  6. Upload ke Cloudflare R2:
     builds/{tenant_code}/{apk_role}/{version}/nos-{role}-{tenant_code}-{version}.apk
     [BLOCKED: R2 credentials belum tersedia]
  7. Callback ke NOS: set android_build_status = 'ready', android_apk_url_* = R2 path
  │
  ▼
Owner polling GET /api/v1/saasowner/tenants/{id}/android-status [OBSERVED]
  ← { "build_status": "ready", "completed_at": "...", "apk_urls": { "siswa": "...", "guru": "...", "orangtua": "..." } }
```

### 8.2 Download via Signed URL [APPROVED ADR-028]

```
Owner klik "Download APK Siswa"
  │
  ▼
GET /api/v1/saasowner/tenants/{id}/android-download?role=siswa [OBSERVED]
  │
  ▼
Backend:
  1. Verifikasi android_build_status = 'ready'
  2. Generate Cloudflare R2 pre-signed URL dengan TTL 15 menit
  3. Return URL ke Owner
  │
  ▼
Owner browser atau Owner download tool → fetch signed URL → APK terunduh
```

**Penting:** URL download tidak boleh permanen atau publik. TTL 15 menit setelah generate.

### 8.3 GitHub Actions Workflow (`android-build.yml`) [APPROVED ADR-027]

Workflow belum ada. Harus dibuat di `.github/workflows/android-build.yml` dengan struktur:

```yaml
name: Android Build
on:
  workflow_dispatch:
    inputs:
      tenant_code:
        required: true
      package_id_prefix:
        required: true

permissions:
  contents: read

jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-java@v4
        with: { java-version: '17', distribution: 'temurin' }
      - name: Decode keystore
        run: echo "${{ secrets.ANDROID_KEYSTORE_BASE64 }}" | base64 -d > keystore.jks
      - name: Build APKs
        run: ./gradlew assembleSiswaRelease assembleGuruRelease assembleOrangtuaRelease
        env:
          KEY_ALIAS: ${{ secrets.ANDROID_KEY_ALIAS }}
          KEY_PASSWORD: ${{ secrets.ANDROID_KEY_PASSWORD }}
          STORE_PASSWORD: ${{ secrets.ANDROID_KEYSTORE_PASSWORD }}
          TENANT_CODE: ${{ inputs.tenant_code }}
          PACKAGE_ID_PREFIX: ${{ inputs.package_id_prefix }}
      - name: Upload to R2
        # menggunakan rclone atau AWS CLI dengan R2 endpoint
        # [BLOCKED: CF_R2_ACCESS_KEY_ID, CF_R2_SECRET_ACCESS_KEY, CF_ACCOUNT_ID belum tersedia]
```

### 8.4 Signing Key GitHub Secrets yang Dibutuhkan [APPROVED ADR-031]

| Secret Name | Isi |
|---|---|
| `ANDROID_KEYSTORE_BASE64` | Keystore file dikodekan base64 |
| `ANDROID_KEY_ALIAS` | Alias key di dalam keystore |
| `ANDROID_KEY_PASSWORD` | Password key |
| `ANDROID_KEYSTORE_PASSWORD` | Password keystore |
| `CF_R2_ACCESS_KEY_ID` | Cloudflare R2 access key [BLOCKED] |
| `CF_R2_SECRET_ACCESS_KEY` | Cloudflare R2 secret key [BLOCKED] |
| `CF_ACCOUNT_ID` | Cloudflare account ID [BLOCKED] |
| `NOS_GITHUB_PAT` | PAT untuk dispatch workflow dari backend NOS [BLOCKED] |

---

## 9. Schema Changes yang Dibutuhkan

### 9.1 Tabel `setting` (per-tenant, DB `nos_t_*`) [PROPOSED]

Kolom baru via `Tenant_migration_runner` (konvensi ADR-010):

```sql
-- Step: 20261210_setting_android_branding_colors
ALTER TABLE `setting`
  ADD COLUMN IF NOT EXISTS `warna_primer` VARCHAR(7) NOT NULL DEFAULT '#0F5132' COMMENT 'Warna tema primer APK Android (hex)',
  ADD COLUMN IF NOT EXISTS `warna_aksen`  VARCHAR(7) NOT NULL DEFAULT '#059669' COMMENT 'Warna tema aksen APK Android (hex)';
```

### 9.2 Tabel `saas_tenants` (master, DB `nos_saas_master`) [PROPOSED]

```sql
ALTER TABLE `saas_tenants`
  ADD COLUMN IF NOT EXISTS `android_build_status`       ENUM('none','pending','building','ready','failed') NOT NULL DEFAULT 'none',
  ADD COLUMN IF NOT EXISTS `android_build_requested_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `android_build_completed_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `android_apk_url_siswa`      VARCHAR(500) NULL COMMENT 'R2 object path (bukan URL publik)',
  ADD COLUMN IF NOT EXISTS `android_apk_url_guru`       VARCHAR(500) NULL,
  ADD COLUMN IF NOT EXISTS `android_apk_url_orangtua`   VARCHAR(500) NULL;
```

**Tidak ada kolom `android_keystore_ref`** — signing key hanya di GitHub Secrets (ADR-031). Tidak disimpan di database.

---

## 10. Offline Support [APPROVED ADR-032]

### 10.1 Scope

| Fitur | Mode Offline | Keterangan |
|---|---|---|
| CBT — soal | Cache read | Download soal saat online, cache di Room DB |
| CBT — jawaban | Write offline | Simpan ke `cbt_offline_answers`, sync saat online |
| Presensi — check-in gerbang | Write offline | Simpan ke `attendance_offline_queue`, sync saat online |
| Presensi — check-in KBM guru | Write offline | Sama seperti gerbang |
| Jadwal, pengumuman | Cache read only | Tidak ada offline write |
| Nilai rapor | Cache read only | Tidak ada offline write |
| Keuangan / SPP | Cache read only | Tidak ada offline write |
| Administrasi / provisioning | Tidak didukung offline | — |

### 10.2 Implementasi Android

**Room DB entities (contoh):**
```kotlin
@Entity(tableName = "cbt_offline_answers")
data class CbtOfflineAnswer(
    @PrimaryKey(autoGenerate = true) val id: Long = 0,
    val sessionId: String,
    val soalId: Int,
    val jawaban: String,
    val createdAt: Long,
    val synced: Boolean = false
)

@Entity(tableName = "attendance_offline_queue")
data class AttendanceOfflineEntry(
    @PrimaryKey(autoGenerate = true) val id: Long = 0,
    val type: String,          // "gate" | "kbm"
    val payload: String,       // JSON payload
    val createdAt: Long,
    val synced: Boolean = false
)
```

**Sync strategy:**
- WorkManager `PeriodicWorkRequest` atau `OneTimeWorkRequest` triggered oleh `NetworkCallback`
- CBT: conflict resolution = server-wins (jawaban dikunci setelah dikirim, tidak bisa diubah)
- Presensi: last-write-wins (timestamp dari device saat check-in offline)
- Endpoint sync: `POST /api/v1/siswa/offline/sync` [GAP — belum ada di backend]

---

## 11. CBT Kiosk Mode [APPROVED ADR-033]

### 11.1 Flow `startLockTask()`

```
Siswa pilih jadwal CBT
  │
  ▼
APK: POST /api/v1/siswa/cbt/start
  ← { session_token, soal[], durasi_menit, lock_required: true }
  │
  ▼
APK: activity.startLockTask()  ← perangkat masuk kiosk mode
  │
  ├─ User mencoba keluar ──▶ APK deteksi ──▶ POST /api/v1/siswa/cbt/violation
  │                                          { event: "kiosk_exit_attempt", detail: "..." }
  │
  ▼
Siswa submit semua jawaban
  │
  ▼
APK: POST /api/v1/siswa/cbt/finish
  ← { status: "submitted" }
  │
  ▼
APK: activity.stopLockTask()  ← perangkat keluar kiosk mode
```

### 11.2 Keterbatasan yang Diketahui

| Keterbatasan | Dampak | Mitigasi |
|---|---|---|
| User dengan developer options aktif bisa bypass | Bisa keluar kiosk | Pelanggaran dicatat via `/api/v1/siswa/cbt/violation`; pengawas memeriksa log |
| Accessibility services bisa mengontrol layar | Risiko kecurangan | Rekomendasikan disable aksesibilitas sebelum ujian (bisa diarahkan APK) |
| Tidak ada Device Owner → tidak bisa blokir hard restart | User bisa restart device | Waktu ujian tercatat; pengawas menerima alert via violation log |

**Ini adalah best-effort sesuai keputusan Founder (ADR-033).** Keterbatasan ini bukan bug — diterima secara eksplisit.

---

## 12. Workstream Implementation Plan (WF-02 s/d WF-10)

| Workstream | Deskripsi | Prasyarat | Status |
|---|---|---|---|
| **WF-02** | Migration: `warna_primer`/`warna_aksen` di `setting` + kolom Android di `saas_tenants` | — | ✅ **DONE** (2026-12-10) |
| **WF-03** | Backend: `GET /api/v1/branding` modern; warna dari DB; auth-free | WF-02 | ✅ **DONE** (2026-12-10) |
| **WF-04** | Backend: `POST /api/v1/auth/login` + `/refresh` + `/logout` di `Api_v1_auth.php` baru; FCM register dengan Bearer token | WF-02 | ✅ **DONE** (2026-12-10) |
| **WF-05** | Backend: build trigger, status polling, download URL di `Api_v1_saasowner.php`; endpoint presensi/jadwal guru modern | WF-02, WF-04 | ✅ **DONE** (Android UI Screens: Splash, Login, Error, Dashboard/Attendance/Schedule Siswa, Dashboard/RadarKBM/ScanGerbang Guru, Dashboard/Finance/Izin OrangTua; NavHosts; Room DB Foundation; UiState; AuthGuard; unit tests) |
| **WF-06** | Infrastructure: GitHub Actions `android-build.yml` + Cloudflare R2 integration | WF-02, R2 creds, GitHub PAT | ✅ **DONE** (2026-12-10) |
| **WF-07** | Build Worker & Job Orchestration: state machine, retry endpoint, CI validation | WF-06 | ✅ **DONE** (2026-12-11) |
| **WF-08** | Android: fitur APK Siswa (dashboard, jadwal, CBT + kiosk + offline) | WF-07 | PROPOSED |
| **WF-09** | Android: fitur APK Guru (scanner gerbang, check-in KBM, radar, jadwal) | WF-07 | PROPOSED |
| **WF-10** | Android: fitur APK Orang Tua (presensi, nilai, keuangan, izin) | WF-07 | PROPOSED |

---

## 12a. WF-06 Status

> **Diimplementasikan:** 2026-12-10 oleh Kiro wf-coder.

| Komponen | Status |
|---|---|
| `Android_tenant_config_service.php` (`normalizePackageSegment`, `generateApplicationId`, `validateTenantBrandingForBuild`, `getBuildConfig`) | [OBSERVED] |
| Build trigger endpoint `POST /api/v1/saasowner/tenants/{kode_tenant}/android-build` (owner auth, 409 guard, GH Actions dispatch via `NOS_GH_PAT_ANDROID_BUILD`, audit log) | [OBSERVED] |
| Build status endpoint `GET /api/v1/saasowner/tenants/{kode_tenant}/android-build/status` (owner auth, pre-signed R2 URL TTL 900s) | [OBSERVED] |
| Build callback endpoint `POST /api/v1/public/android/build-callback` (HMAC-SHA256 `NOS_CALLBACK_SECRET`) | [OBSERVED] |
| Per-tenant `applicationId(role)` in `TenantConfig.kt`, wired to 3 `build.gradle.kts` | [OBSERVED] |
| Dynamic `resValue app_name` with per-role defaults | [OBSERVED] |
| `upload_apk_to_r2.py` updated (correct R2 path, stdout URL lines, exit 1 on failure) | [OBSERVED] |
| `tests/test_android_wf06_tenant_config.php` with ≥20 assertions | [OBSERVED] |

---

## 12b. WF-07 Status

> **Diimplementasikan:** 2026-12-11 oleh Kiro wf-coder.

| Komponen | Status |
|---|---|
| `Android_build_job_service.php` (state machine NONE→pending→building→ready/failed, PDO master connection, `getBuildStatus`, `markBuilding`, `markReady`, `markFailed`, `resetForRetry`, `isActiveBuild`) | [OBSERVED] |
| Retry endpoint `POST /api/v1/saasowner/tenants/{kode}/android-build/retry` (owner-only, resets failed build, re-triggers GH Actions, audit event `android.build_retry`) | [OBSERVED] |
| `validate` job + `needs: validate` in `android-build.yml` (input validation before build) | [OBSERVED] |
| `Verify APK outputs` step in `android-build.yml` (checks APK existence and size) | [OBSERVED] |
| `Notify NOS Backend on failure` step (if: failure(), continue-on-error, curl POST to NOS_CALLBACK_URL) | [OBSERVED] |
| ProGuard rules for all 3 app modules (`proguard-rules.pro` with Retrofit, Hilt, data class keep rules) | [OBSERVED] |
| Route `api/v1/saasowner/tenants/(:any)/android-build/retry` | [OBSERVED] |
| `NOS_CALLBACK_SECRET` & `NOS_CALLBACK_URL` as OPS-GATED item in `docs/EXECUTION_STATE.md` | [OBSERVED] |
| `tests/test_android_wf07_build_worker.php` (32 assertions: state machine logic, routes, ProGuard, workflow changes) | [OBSERVED] |

---



| ID | Item | Status | Keterangan |
|---|---|---|---|
| G-01 | Cloudflare R2 credentials (bucket, access key, secret, account ID) | BLOCKED (OPS/FOUNDER-GATED) | Prerequisite WF-06 |
| G-02 | GitHub Actions PAT atau GitHub App credential untuk dispatch dari backend NOS | BLOCKED (OPS/FOUNDER-GATED) | Prerequisite WF-05/06 |
| G-03 | Autentikasi APK Siswa & Orang Tua ke endpoint `/api/v1/*` (saat ini session cookie) | GAP | WF-04 menyelesaikan ini |
| G-04 | FCM send (push notification dari server ke device) | UNKNOWN | Belum ada Firebase Admin SDK; perlu evaluasi |
| G-05 | Android project belum ada di repo NOS | GAP | WF-07 memulai ini |
| G-06 | Radar KBM dan jadwal guru belum ada di `/api/v1/` | GAP | WF-05 |
| G-07 | Offline sync endpoint (`POST /api/v1/siswa/offline/sync`) belum ada | GAP | WF-05/08 |
| G-08 | Callback dari GitHub Actions ke backend NOS setelah build selesai | UNKNOWN | Webhook atau NOS polling GitHub API — perlu dipilih satu pola |
| G-09 | Repo Android: mono-repo (di dalam repo NOS) atau repo terpisah | UNKNOWN | Belum diputuskan; implikasi pada path `android-build.yml` |

---

## 14. Acceptance Criteria

| # | Kriteria | Status |
|---|---|---|
| AC-01 | 3 APK per tenant dapat diunduh dari Owner Cockpit dengan package ID `id.nos.{kode_sekolah}.{role}` | [APPROVED] |
| AC-02 | Setiap APK menampilkan nama sekolah, logo, dan warna tema yang diambil dari DB (bukan hardcoded) | [APPROVED] |
| AC-03 | Trigger build bersifat manual dari Owner Cockpit — tidak otomatis saat provisioning | [APPROVED] |
| AC-04 | APK Siswa dapat menjalankan CBT dalam kiosk mode via `startLockTask()` dan mencatat pelanggaran ke backend | [APPROVED] |
| AC-05 | APK Siswa dan Guru dapat mencatat presensi saat offline dan sync otomatis saat online | [APPROVED] |
| AC-06 | Semua endpoint APK menggunakan Bearer token di bawah `/api/v1/` | [PROPOSED] menunggu WF-04 |
| AC-07 | Build pipeline menggunakan GitHub Actions + Cloudflare R2 | [BLOCKED] menunggu G-01, G-02 |
| AC-08 | Tidak ada domain literal yang hardcoded di APK — base URL dari konfigurasi runtime | [APPROVED] |
| AC-09 | Semua request APK mematuhi ADR-001 (tidak menerima tenant_id dari input) dan ADR-003 (tidak ada hardcode domain/harga) | [APPROVED] |

---

## 15. GitHub Secrets yang Dibutuhkan

Secrets berikut harus dikonfigurasi di GitHub repository sebelum workflow `android-build.yml` dapat berjalan.  
**Semua item ini berstatus `OPS/FOUNDER-GATED, belum ada`** — tidak boleh dikerjakan di sesi coding biasa.

| Secret Name | Isi | Status |
|---|---|---|
| `ANDROID_KEYSTORE_BASE64` | Keystore file dikodekan base64 | OPS/FOUNDER-GATED, belum ada |
| `ANDROID_KEYSTORE_PASSWORD` | Password keystore | OPS/FOUNDER-GATED, belum ada |
| `ANDROID_KEY_ALIAS` | Alias key di dalam keystore | OPS/FOUNDER-GATED, belum ada |
| `ANDROID_KEY_PASSWORD` | Password key | OPS/FOUNDER-GATED, belum ada |
| `R2_ACCOUNT_ID` | Cloudflare account ID | OPS/FOUNDER-GATED, belum ada |
| `R2_ACCESS_KEY_ID` | Cloudflare R2 access key | OPS/FOUNDER-GATED, belum ada |
| `R2_SECRET_ACCESS_KEY` | Cloudflare R2 secret key | OPS/FOUNDER-GATED, belum ada |
| `R2_BUCKET_NAME` | Nama bucket R2 untuk menyimpan APK | OPS/FOUNDER-GATED, belum ada |
| `NOS_CALLBACK_URL` | URL webhook callback ke backend NOS setelah build selesai | OPS/FOUNDER-GATED, belum ada |
| `NOS_CALLBACK_SECRET` | Secret header `X-NOS-Build-Secret` untuk verifikasi callback | OPS/FOUNDER-GATED, belum ada |

> **Catatan:** Secret `ANDROID_STORE_PASSWORD` yang ada di spec lama (§8.4) telah diganti dengan `ANDROID_KEYSTORE_PASSWORD` agar konsisten dengan nama parameter Gradle (`KEYSTORE_PASSWORD`) di `android-build.yml`.

---

## Appendix: Referensi Kode Backend Utama

| File | Relevansi |
|---|---|
| `application/core/Saas_bootstrap.php` | Tenant resolution dari HTTP_HOST → NOS_TENANT_DB |
| `application/controllers/Api.php` | Legacy mobile API — `POST /api/login`, `GET /api/branding`, `POST /api/guru/*` |
| `application/controllers/Api_v1_siswa.php` | Portal siswa modern |
| `application/controllers/Api_v1_orangtua.php` | Portal orang tua modern |
| `application/controllers/Api_v1_presensi.php` | Presensi modern |
| `application/controllers/Api_v1_saasowner.php` | Owner Cockpit API (target endpoint build trigger) |
| `application/config/routes.php` | Semua routing — termasuk blokir 410 endpoint lama |
| `application/libraries/Tenant_migration_runner.php` | Schema migration steps |
| `docs/ARCHITECTURAL_DECISIONS.md` | ADR-001 s/d ADR-033 — wajib dibaca sebelum implementasi |
| `docs/NOS_ANDROID_WF01_AUDIT.md` | Audit lengkap dengan inventaris endpoint dan gap analysis |

---

*Dokumen ini ditulis berdasarkan inspeksi read-only dan keputusan Founder. Tidak ada perubahan kode, schema, atau konfigurasi yang dilakukan saat penulisan ini.*
