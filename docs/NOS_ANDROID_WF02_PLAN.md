# Implementation Plan — WF-01 Phase 2: Revisi ANDROID_MASTER_SPEC + ADR-026 s/d ADR-033

> **Dibuat oleh:** Kiro Planning Agent (WF-01 Phase 2 Planner)  
> **Tanggal:** 2026-12-10  
> **Berdasarkan:** `docs/NOS_ANDROID_WF01_AUDIT.md` + Keputusan Final Founder  
> **Mode:** Dokumentasi murni — tidak ada perubahan kode, schema, atau konfigurasi

---

## Implementation Plan

- [ ] 1. Tambahkan ADR-026 s/d ADR-033 ke `docs/ARCHITECTURAL_DECISIONS.md`.

      Sisipkan 8 ADR baru setelah ADR-025 dan sebelum bagian `## CHANGELOG ADR`. Jangan mengubah ADR-001 s/d ADR-025 yang sudah ada. Tambahkan baris ke tabel CHANGELOG untuk setiap ADR baru.

      **Isi tiap ADR (copy verbatim dari brief — tidak ada keputusan baru):**

      **ADR-026 — Android UI: Kotlin + Jetpack Compose + Material 3**
      - Status: APPROVED (Founder)
      - minSdk: 26 (Android 8.0); targetSdk: mengikuti Play Store requirement aktif
      - XML Views tidak digunakan untuk komponen baru (Google Compose First, Mei 2026)
      - Referensi: `docs/NOS_ANDROID_WF01_AUDIT.md §8 ADR-026`

      **ADR-027 — Android Build Worker: GitHub Actions**
      - Status: APPROVED (Founder)
      - Trigger: manual via `POST /repos/{owner}/{repo}/actions/workflows/{id}/dispatches` (GitHub Actions REST API) dipanggil dari backend NOS
      - Branch terpercaya: hanya `main` atau `release/*`
      - Permission workflow: `contents: read`; runner tidak menerima kredensial database tenant
      - Signing key: satu shared keystore disimpan sebagai GitHub Encrypted Secret (base64-encoded)
      - Referensi: `docs/NOS_ANDROID_WF01_AUDIT.md §8 ADR-027`

      **ADR-028 — Android Artifact Storage: Cloudflare R2**
      - Status: APPROVED (Founder)
      - Bucket: private; path `builds/{tenant_code}/{apk_role}/{version}/nos-{role}-{tenant_code}-{version}.apk`
      - Download: pre-signed URL dengan TTL 15 menit
      - Fallback: `storage/android-builds/` di VPS (sementara saja, bukan target jangka panjang)
      - Referensi: `docs/NOS_ANDROID_WF01_AUDIT.md §8 ADR-028`

      **ADR-029 — Android Package Identity: Per-Tenant**
      - Status: APPROVED (Founder — pesan ke-11 original_user_request: "1. per tenant")
      - Format: `id.nos.{kode_sekolah}.{role}` (contoh: `id.nos.mabojongjati.siswa`)
      - Tiga APK per tenant: `.siswa`, `.guru`, `.orangtua`
      - Package ID harus stabil untuk update APK tenant yang sama

      **ADR-030 — Android Build Trigger: Manual dari Owner Cockpit**
      - Status: APPROVED (Founder — pesan ke-11: "3. manual dari cockpit")
      - Build tidak otomatis saat provisioning tenant
      - Owner harus klik eksplisit di cockpit (`POST /api/v1/saasowner/tenants/{id}/android-build`)
      - Alasan: menghindari build untuk tenant trial yang tidak jadi aktif

      **ADR-031 — Android Signing: Shared Keystore di GitHub Secrets**
      - Status: APPROVED (Founder — simplifikasi dari per-tenant; distribusi direct download bukan Play Store)
      - Satu keystore untuk semua APK NOS
      - Disimpan sebagai GitHub Encrypted Secret (base64-encoded); tidak di-commit ke repo; tidak di database
      - Alasan: distribusi direct download (ADR-028) tidak memerlukan keystore terpisah per tenant

      **ADR-032 — Android Offline Support: CBT + Presensi**
      - Status: APPROVED (Founder — pesan ke-11: "6. include cbt, absensi")
      - Scope offline: CBT (soal + jawaban) + presensi (check-in saat jaringan putus)
      - Offline write → Room database lokal → sync saat online
      - Bukan scope offline: nilai rapor, keuangan, pengumuman (read-only cache saja)

      **ADR-033 — Android Kiosk CBT: Best-Effort `startLockTask()`**
      - Status: APPROVED (Founder — pesan ke-12: "ambil yang termudah dan revisi" setelah pertanyaan MDM)
      - Implementasi: `startLockTask()` Android native; tidak membutuhkan Device Owner / MDM enrollment
      - Keterbatasan: user dengan akses developer/accessibility bisa keluar — dicatat sebagai known limitation
      - Pelanggaran kiosk dicatat via `POST /api/v1/siswa/cbt/violation` (endpoint sudah ada di `Api_v1_siswa.php`)

      **File:** `docs/ARCHITECTURAL_DECISIONS.md`

      **Verify:** Buka file dan konfirmasi ADR-026 s/d ADR-033 ada setelah ADR-025, CHANGELOG diperbarui, dan tidak ada ADR-001 s/d ADR-025 yang berubah.

---

- [ ] 2. Tulis ulang `docs/NOS_ANDROID_MASTER_SPEC.md` sepenuhnya.

      Hapus seluruh konten lama dan ganti dengan spesifikasi baru sesuai struktur di bawah. Gunakan label `[OBSERVED]`, `[PROPOSED]`, `[APPROVED]`, `[UNKNOWN]`, `[BLOCKED]` untuk setiap klaim. Jangan hardcode domain — gunakan `{TENANT_BASE_URL}` sebagai placeholder. Jangan duplikasi ADR-001 s/d ADR-025.

      **Struktur dan isi wajib (sesuai brief — semua section harus ada):**

      **Section 1 — Ringkasan & Tujuan**
      - Platform NOS menghasilkan 3 APK white-label per tenant (Siswa, Guru, Orang Tua)
      - Tujuan: satu kali registrasi tenant → tiga APK siap unduh dan instal
      - Distribusi: direct download via Cloudflare R2 signed URL [APPROVED]
      - Semua keputusan arsitektur dicatat sebagai ADR-026 s/d ADR-033

      **Section 2 — Keputusan Arsitektur (ADR-026 s/d ADR-033)**
      - Referensi singkat ke setiap ADR (judul + status + satu kalimat ringkasan)
      - Tidak menduplikasi isi lengkap ADR — cukup link ke `docs/ARCHITECTURAL_DECISIONS.md`

      **Section 3 — Tiga APK White-Label**
      - **NOS Siswa (`id.nos.{kode_sekolah}.siswa`):** Mode harian + Mode Kiosk CBT [APPROVED]
      - **NOS Guru (`id.nos.{kode_sekolah}.guru`):** Scanner gerbang presensi QR, check-in KBM, radar kelas kosong, jadwal mengajar; white-label per sekolah [APPROVED]
      - **NOS Orang Tua (`id.nos.{kode_sekolah}.orangtua`):** Log presensi real-time, nilai/CBT, status SPP/tagihan, pengajuan izin [APPROVED]

      **Section 4 — Branding & Tenant Configuration**
      - Branding bersumber dari `GET {TENANT_BASE_URL}/api/v1/branding` [PROPOSED — endpoint belum ada]
      - Kolom yang sudah ada di tabel `setting`: `nama_sekolah`, `nama_aplikasi`, `logo_kanan`, `logo_kiri`, `npsn`, `jenjang`
      - Kolom yang BELUM ada (butuh migration step):
        - `warna_primer VARCHAR(7)` — default `#0F5132` [PROPOSED]
        - `warna_aksen VARCHAR(7)` — default `#059669` [PROPOSED]
      - Saat ini `warna_primer` dan `warna_aksen` di-hardcode di `Api.php::branding()` [OBSERVED: `Api.php` baris terkait]
      - Endpoint `/api/branding` lama (jalur `Api.php`) tetap ada tapi warna hardcoded [OBSERVED]
      - Endpoint `/api/v1/branding` modern belum ada [GAP — butuh dibuat]

      **Section 5 — Autentikasi Mobile**
      - Flow: `POST {TENANT_BASE_URL}/api/v1/auth/login` → `access_token` + `refresh_token` [PROPOSED — belum ada]
      - Refresh: `POST {TENANT_BASE_URL}/api/v1/auth/refresh` [PROPOSED — belum ada]
      - Logout: `POST {TENANT_BASE_URL}/api/v1/auth/logout` → invalidasi token + hapus FCM device token [PROPOSED — belum ada]
      - Bearer token HMAC (pola yang sudah ada di `Api.php::login()` — jalur lama `/api/login`) [OBSERVED]
      - Token harus tenant-scoped (ADR-001), time-bounded, signing secret dari `NOS_APP_ENCRYPTION_KEY`
      - Login/logout wajib dicatat ke audit trail (ADR-008)
      - Endpoint auth lama: `POST /api/login` di `Api.php` [OBSERVED: Ada, Bearer token, TTL 30 hari]
      - **Strategi transisi:** APK menggunakan `/api/login` lama sampai `/api/v1/auth/login` diimplementasikan [PROPOSED]

      **Section 6 — API Contract: Endpoint yang Sudah Ada [OBSERVED]**

      Daftar dari audit `docs/NOS_ANDROID_WF01_AUDIT.md §3.2`:

      *Auth & Branding (jalur lama — `Api.php`, Bearer token):*
      - `POST /api/login` — login unified, mengembalikan Bearer token
      - `GET /api/branding` — branding data (warna hardcoded)
      - `POST /api/device/register` — FCM token (validasi lemah)
      - `POST /api/guru/scan_gerbang` — scan QR gerbang
      - `GET /api/guru/radar_kbm/{jam_ke}` — radar kelas kosong
      - `POST /api/guru/checkin_kbm` — check-in KBM
      - `GET /api/guru/jadwal/{id_guru}` — jadwal mengajar

      *Portal Siswa (jalur modern — `Api_v1_siswa.php`, session cookie):*
      - `GET /api/v1/siswa/dashboard`
      - `GET /api/v1/siswa/schedule`
      - `GET /api/v1/siswa/attendance`
      - `GET /api/v1/siswa/announcements`
      - `GET /api/v1/siswa/cbt/schedules`
      - `POST /api/v1/siswa/cbt/start`
      - `POST /api/v1/siswa/cbt/violation`
      - `POST /api/v1/siswa/cbt/finish`

      *Portal Orang Tua (jalur modern — `Api_v1_orangtua.php`, session cookie):*
      - `GET /api/v1/orangtua/children`
      - `GET /api/v1/orangtua/dashboard`
      - `GET /api/v1/orangtua/attendance`
      - `POST /api/v1/orangtua/attendance/leave`
      - `GET /api/v1/orangtua/academic`
      - `GET /api/v1/orangtua/exams`
      - `GET /api/v1/orangtua/finance`
      - `GET /api/v1/orangtua/discipline`
      - `GET /api/v1/orangtua/announcements`
      - `POST /api/v1/orangtua/finance/payment`

      *Presensi modern (jalur modern — `Api_v1_presensi.php`, session cookie):*
      - `POST /api/v1/presensi/gate/scan`
      - `GET /api/v1/presensi/kbm/context`
      - `POST /api/v1/presensi/kbm/checkin`

      **Catatan autentikasi:** Semua endpoint `/api/v1/*` di atas menggunakan Ion Auth session cookie — tidak bisa diakses langsung dari APK berbasis Bearer token [OBSERVED: ketidakkonsistenan autentikasi]. Endpoint lama `/api/guru/*` menggunakan Bearer token [OBSERVED].

      **Endpoint yang diblokir 410 (tidak boleh digunakan):**
      - `/api/siswa/*` (semua) — diblokir di `routes.php`
      - `/api/orangtua/*` (semua) — diblokir di `routes.php`

      **Section 7 — API Contract: Endpoint yang Belum Ada [GAP]**

      Dari audit `docs/NOS_ANDROID_WF01_AUDIT.md §3.3`:

      | Endpoint | Prioritas | Keterangan |
      |---|---|---|
      | `POST /api/v1/auth/login` | P0 | Bearer token untuk APK; saat ini hanya `/api/login` lama |
      | `POST /api/v1/auth/refresh` | P0 | Refresh access token |
      | `POST /api/v1/auth/logout` | P0 | Invalidasi token + FCM device token |
      | `GET /api/v1/branding` | P0 | Branding modern; warna dari DB, bukan hardcoded |
      | `POST /api/v1/mobile/fcm/register` | P1 | FCM register dengan Bearer token auth |
      | `GET /api/v1/presensi/radar/{jam_ke}` | P1 | Radar KBM modern (ada di lama: `/api/guru/radar_kbm/{jam_ke}`) |
      | `GET /api/v1/guru/jadwal` | P1 | Jadwal mengajar modern (ada di lama: `/api/guru/jadwal/{id_guru}`) |
      | `POST /api/v1/saasowner/tenants/{id}/android-build` | P1 | Trigger build APK dari cockpit [APPROVED ADR-030] |
      | `GET /api/v1/saasowner/tenants/{id}/android-status` | P1 | Polling status build |
      | `GET /api/v1/saasowner/tenants/{id}/android-download` | P1 | Generate signed URL download APK |
      | `POST /api/v1/siswa/offline/sync` | P2 | Sync offline CBT + presensi |
      | Push notification send | P2 | FCM send belum diimplementasikan [BLOCKED: perlu FCM server key] |

      **Section 8 — Android Build Pipeline**

      *Trigger dari Owner Cockpit [APPROVED ADR-030]:*
      1. Owner klik "Build APK" di cockpit untuk tenant tertentu
      2. Frontend memanggil `POST /api/v1/saasowner/tenants/{id}/android-build` [PROPOSED]
      3. Backend NOS memanggil GitHub Actions REST API: `POST /repos/{owner}/{repo}/actions/workflows/android-build.yml/dispatches` dengan input `tenant_code`, `kode_sekolah`, `package_id`
      4. Backend mencatat `android_build_status = 'building'` di `saas_tenants` [PROPOSED — kolom belum ada]
      5. Owner dapat polling `GET /api/v1/saasowner/tenants/{id}/android-status` [PROPOSED]

      *GitHub Actions Workflow (`android-build.yml`) [APPROVED ADR-027]:*
      - Trigger: `workflow_dispatch` dengan input `tenant_code`, `kode_sekolah`, `package_id_siswa`, `package_id_guru`, `package_id_orangtua`
      - Branch: hanya `main` atau `release/*`
      - Permission: `contents: read`
      - Steps: checkout → setup JDK 17 → Gradle build → sign (keystore dari GitHub Secrets) → upload ke R2

      *Signing [APPROVED ADR-031]:*
      - Satu shared keystore disimpan sebagai `ANDROID_KEYSTORE_BASE64` di GitHub Encrypted Secrets
      - `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`, `ANDROID_STORE_PASSWORD` sebagai Secrets terpisah
      - Tidak di-commit ke repo; tidak di database

      *Upload ke R2 [APPROVED ADR-028]:*
      - Path: `builds/{tenant_code}/{apk_role}/{version}/nos-{role}-{tenant_code}-{version}.apk`
      - Setelah upload, GitHub Actions callback ke NOS via webhook atau NOS polling GitHub API
      - Backend update `android_apk_url_{role}` dan `android_build_status = 'ready'` di `saas_tenants` [PROPOSED]

      *Download via Signed URL:*
      - `GET /api/v1/saasowner/tenants/{id}/android-download?role=siswa` → generate R2 pre-signed URL TTL 15 menit [PROPOSED]
      - URL tidak permanen; tidak dipublikasikan langsung

      *Cloudflare R2 Credentials [BLOCKED: OPS/FOUNDER-GATED]:*
      - Bucket name, `CF_R2_ACCESS_KEY_ID`, `CF_R2_SECRET_ACCESS_KEY`, `CF_ACCOUNT_ID` belum tersedia
      - Prerequisite sebelum build pipeline bisa diimplementasikan

      **Section 9 — Schema Changes yang Dibutuhkan**

      *Tabel `setting` (per-tenant, DB `nos_t_*`) — kolom baru via migration:*
      ```sql
      ALTER TABLE setting
        ADD COLUMN warna_primer VARCHAR(7) NOT NULL DEFAULT '#0F5132',
        ADD COLUMN warna_aksen  VARCHAR(7) NOT NULL DEFAULT '#059669';
      ```
      Migration step name (konvensi ADR-010): `20261210_setting_android_branding_colors`

      *Tabel `saas_tenants` (master, DB `nos_saas_master`) — kolom baru:*
      ```sql
      ALTER TABLE saas_tenants
        ADD COLUMN android_build_status     ENUM('none','pending','building','ready','failed') DEFAULT 'none',
        ADD COLUMN android_build_requested_at DATETIME NULL,
        ADD COLUMN android_build_completed_at DATETIME NULL,
        ADD COLUMN android_apk_url_siswa    VARCHAR(500) NULL,
        ADD COLUMN android_apk_url_guru     VARCHAR(500) NULL,
        ADD COLUMN android_apk_url_orangtua VARCHAR(500) NULL;
      ```
      Tidak ada kolom `android_keystore_ref` di DB — keystore hanya di GitHub Secrets (ADR-031).

      **Section 10 — Offline Support [APPROVED ADR-032]**

      *Scope:*
      - **Offline write:** CBT (soal di-cache, jawaban disimpan ke Room DB lokal saat offline) + Presensi (check-in gerbang/KBM saat jaringan putus)
      - **Read-only cache (bukan offline write):** Jadwal, nilai rapor, pengumuman, keuangan
      - **Bukan scope offline:** Proses keuangan, pembuatan akun, provisioning

      *Implementasi Android:*
      - Room database lokal dengan tabel: `cbt_offline_answers`, `attendance_offline_queue`
      - WorkManager untuk background sync saat jaringan kembali
      - Conflict resolution: last-write-wins untuk presensi; server-wins untuk CBT (jawaban dikunci setelah dikirim)

      *Endpoint backend yang dibutuhkan:*
      - `POST /api/v1/siswa/offline/sync` — batch upload jawaban CBT + presensi offline [PROPOSED]

      **Section 11 — CBT Kiosk Mode [APPROVED ADR-033]**

      *Flow `startLockTask()`:*
      1. Siswa buka APK → pilih jadwal CBT aktif
      2. APK memanggil `POST /api/v1/siswa/cbt/start` → server mengembalikan `session_token` CBT
      3. APK memanggil `Activity.startLockTask()` — perangkat masuk kiosk mode
      4. Jika user mencoba keluar: APK deteksi dan kirim `POST /api/v1/siswa/cbt/violation` [OBSERVED: endpoint sudah ada]
      5. Setelah selesai: APK kirim `POST /api/v1/siswa/cbt/finish` → `Activity.stopLockTask()`

      *Keterbatasan yang diketahui:*
      - User dengan akses developer options atau accessibility bisa bypass `startLockTask()` tanpa Device Owner
      - Pelanggaran dicatat tapi tidak bisa dicegah secara teknis tanpa MDM
      - Ini adalah best-effort sesuai keputusan Founder (pesan ke-12: "ambil yang termudah")

      **Section 12 — Workstream Implementation Plan (WF-02 s/d WF-10)**

      | Workstream | Deskripsi | Prasyarat |
      |---|---|---|
      | WF-02 | Migration: kolom `warna_primer`/`warna_aksen` di `setting` + kolom Android di `saas_tenants` | — |
      | WF-03 | Backend: `GET /api/v1/branding` modern (auth-free, warna dari DB) | WF-02 |
      | WF-04 | Backend: `POST /api/v1/auth/login` + `/refresh` + `/logout` di `Api_v1_auth.php` baru | WF-02 |
      | WF-05 | Backend: endpoint build trigger, status polling, download URL di `Api_v1_saasowner.php` | WF-02 |
      | WF-06 | Infrastructure: GitHub Actions `android-build.yml` + R2 integration [BLOCKED: OPS/FOUNDER-GATED] | Cloudflare R2 credentials, GitHub Secrets |
      | WF-07 | Android project: setup Kotlin + Jetpack Compose + Material 3, struktur multi-APK | WF-03, WF-04 |
      | WF-08 | Android: fitur Siswa (dashboard, jadwal, CBT + kiosk) | WF-07 |
      | WF-09 | Android: fitur Guru (scanner gerbang, check-in KBM, radar, jadwal) | WF-07 |
      | WF-10 | Android: fitur Orang Tua (presensi, nilai, keuangan, izin) | WF-07 |

      **Section 13 — Known Gaps & Open Items**

      | # | Item | Status | Keterangan |
      |---|---|---|---|
      | G-01 | Cloudflare R2 credentials | BLOCKED (OPS/FOUNDER-GATED) | Prerequisite WF-06 |
      | G-02 | GitHub Actions PAT/App credential untuk dispatch dari backend NOS | BLOCKED (OPS/FOUNDER-GATED) | Prerequisite WF-05/WF-06 |
      | G-03 | Autentikasi APK siswa/orangtua (semua endpoint `/api/v1/siswa/*` dan `/api/v1/orangtua/*` butuh Bearer token, saat ini session cookie) | GAP | WF-04 menyelesaikan ini |
      | G-04 | FCM send (push notification keluar ke device) | UNKNOWN | Belum ada server key FCM; perlu evaluasi Firebase Admin SDK |
      | G-05 | Offline sync endpoint | PROPOSED | WF-07/08 |
      | G-06 | Android repo structure (mono-repo NOS vs repo terpisah) | UNKNOWN | Belum diputuskan; repo NOS saat ini tidak mengandung Android project |

      **Section 14 — Acceptance Criteria**

      1. [APPROVED] 3 APK dapat diunduh via Owner Cockpit per tenant dengan package ID `id.nos.{kode_sekolah}.{role}`
      2. [APPROVED] Setiap APK menampilkan nama sekolah, logo, dan warna tema yang diambil dari DB (bukan hardcoded)
      3. [APPROVED] Trigger build bersifat manual dari Owner Cockpit — tidak otomatis saat provisioning
      4. [APPROVED] APK siswa dapat menjalankan CBT dalam kiosk mode via `startLockTask()` dan mencatat pelanggaran
      5. [APPROVED] APK siswa dan guru dapat mencatat presensi saat offline dan sync saat online
      6. [PROPOSED] Semua endpoint APK menggunakan Bearer token di bawah `/api/v1/`
      7. [BLOCKED] Build pipeline menggunakan GitHub Actions + Cloudflare R2 (menunggu credentials OPS)

      **File:** `docs/NOS_ANDROID_MASTER_SPEC.md`

      **Verify:** Buka file dan konfirmasi:
      - Semua 14 section ada
      - Tidak ada domain literal (hanya `{TENANT_BASE_URL}`)
      - Tidak ada harga hardcoded
      - Semua klaim berlabel `[OBSERVED]`/`[PROPOSED]`/`[APPROVED]`/`[GAP]`/`[BLOCKED]`/`[UNKNOWN]`
      - Tidak ada duplikasi ADR-001 s/d ADR-025

---

## Digest

### File yang Disentuh

| File | Block yang Diubah | Test yang Mencakup | Perintah Verifikasi |
|---|---|---|---|
| `docs/ARCHITECTURAL_DECISIONS.md` | Bagian baru "ANDROID APP FACTORY" setelah ADR-025 + baris CHANGELOG | Tidak ada automated test — verifikasi manual | Buka file, cek ADR-026 s/d ADR-033 ada; `grep -c "ADR-" docs/ARCHITECTURAL_DECISIONS.md` harus ≥ 33 |
| `docs/NOS_ANDROID_MASTER_SPEC.md` | Seluruh isi file (tulis ulang) | Tidak ada automated test — verifikasi manual | Buka file, cek 14 section ada; `grep "{TENANT_BASE_URL}" docs/NOS_ANDROID_MASTER_SPEC.md` mengembalikan baris; `grep "mabojongjati.duckdns.org" docs/NOS_ANDROID_MASTER_SPEC.md` harus 0 hasil |

### Perintah Verifikasi Akhir

Setelah kedua file dimodifikasi, jalankan:
```bash
bash /var/www/nos/scripts/verify_nos.sh
```
Harus EXIT 0. Perubahan dokumentasi tidak menyentuh kode PHP, frontend, atau test — gate verify_nos.sh (PHP lint, frontend build, 16 suite test) tidak akan terpengaruh.

### Yang Sudah Diverifikasi (Baseline Audit)

- ADR terakhir sebelum plan ini: **ADR-025** (`docs/ARCHITECTURAL_DECISIONS.md`)
- Semua keputusan Founder dalam plan ini diambil verbatim dari `original_user_request` pesan ke-11 dan ke-12 dan dari `docs/NOS_ANDROID_WF01_AUDIT.md §8`
- Endpoint yang dicantumkan sebagai `[OBSERVED]` diverifikasi dari `docs/NOS_ANDROID_WF01_AUDIT.md §3.2` yang didasarkan pada inspeksi kode aktual
- `docs/NOS_ANDROID_WF01_AUDIT.md` sudah ada dan lengkap — tidak perlu ditulis ulang
- `bash /var/www/nos/scripts/verify_nos.sh` baseline: EXIT 0, 355+ assertions, 16 suites (dicatat di `docs/EXECUTION_STATE.md`)

### Keputusan Desain

**ADR-029 (Package Identity):** Founder memilih per-tenant (`id.nos.{kode_sekolah}`) di pesan ke-11. Ini berarti setiap tenant membutuhkan build tersendiri — hal ini konsisten dengan ADR-030 (manual trigger) dan ADR-031 (shared keystore cukup karena distribusi direct download, bukan Play Store).

**ADR-033 (Kiosk):** Founder memilih "termudah" (pesan ke-12) setelah pertanyaan MDM. `startLockTask()` tanpa Device Owner adalah best-effort — dicatat sebagai known limitation, bukan bug.

**Urutan item 1 → 2:** Item 1 (ADR) harus selesai dulu karena item 2 (Spec) mengacu ke ADR-026 s/d ADR-033 by number.
