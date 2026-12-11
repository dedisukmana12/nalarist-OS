# NOS — Architectural Decisions Record (ADR)

> **Tujuan:** Merekam setiap keputusan arsitektur, bisnis, dan teknis yang sudah final. Agent manapun (Kiro, Antigravity, Copilot, Cursor) **wajib membaca file ini** sebelum membuat keputusan implementasi — dan **dilarang memutuskan ulang** item yang sudah Final tanpa otorisasi eksplisit Founder.
>
> **Format:** `ADR-NNN | Judul | Tanggal | Status: Final / Active / Superseded`
>
> **Cara menggunakan:** Jika implementasi Anda menyentuh area yang ada di sini — ikuti keputusan yang tercatat, jangan improvisasi.

---

## ARSITEKTUR INTI

### ADR-001 — Multi-Tenant: Database-per-Tenant (BUKAN shared `school_id`)
**Tanggal:** 2026-12-08 | **Status: Final**

Setiap sekolah memiliki database terpisah `nos_t_{kode}`. Tenant di-resolve **eksklusif di server** dari `HTTP_HOST` → `Saas_bootstrap.php` → konstanta `NOS_TENANT_DB`.

**Yang dilarang:**
- `WHERE school_id = ?` pada tabel tenant standar.
- Menerima `tenant_id` atau `db_name` dari request klien.
- Query lintas-DB (`rdm_db.e_siswa`, atau nama DB tenant hardcoded).

**Referensi:** `application/core/Saas_bootstrap.php`, `AGENTS.md §1`

---

### ADR-002 — Strangler Fig: 53 Controller Legacy Dilarang Diedit
**Tanggal:** 2026-12-08 | **Status: Final**

53 controller legacy terobfuskasi `goto` tidak boleh disentuh. Semua fitur modern wajib di:
- Controller: `application/controllers/Api_v1_*.php` (dengan `use Api_v1_controller_trait`)
- Logika bisnis: `application/libraries/*_service.php`
- Otorisasi: `application/libraries/*_authorization.php`
- Route eksplisit: `application/config/routes.php`

**Referensi:** `AGENT_HANDOFF_GUIDE.md`, `AGENTS.md §1`

---

### ADR-003 — Domain & Harga 100% dari `.env` dan Database (Zero Hardcode)
**Tanggal:** 2026-12-09 | **Status: Final**

- Semua domain/URL dari `.env`: `NOS_PLATFORM_URL`, `NOS_SAAS_BASE_DOMAIN`, `NOS_LANDING_DOMAIN`, `NOS_DEMO_URL`, `NOS_OWNER_DOMAIN`.
- Semua harga paket, promo, dan paket privat dari `nos_saas_master.saas_packages` via `Saas_backoffice_service::evaluatePackagePricing()` & `publicCatalog()`.
- **Dilarang** hardcode nominal harga, slug paket, atau literal domain di kode/template/dokumen.

**Referensi:** `AGENTS.md §1`, `docs/SAAS_MASTER_CONTEXT.md`

---

## KEAMANAN & OTORISASI

### ADR-004 — Permission Payout Referral PPDB: `keuangan.manage`
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-01/NOS-P2-04

Semua operasi finansial (payout komisi referral, tagihan, mutasi keuangan) berada di bawah permission `keuangan.manage`. Bukan `kesiswaan.manage`.

**Alasan:** Separation of Duties — staf kesiswaan tidak boleh mengeksekusi pembayaran finansial.

**Referensi:** `application/controllers/Api_v1_ppdb.php::referralMarkPaid()`

---

### ADR-005 — Separation of Duties: Admin TI vs BK/TPPK
**Tanggal:** 2026-12-08 | **Status: Final**

Admin TI dilarang keras memiliki grup `bk`/`tppk` dan ditolak membaca/mengubah catatan rahasia BK/TPPK. Response wajib `403 SOD_VIOLATION`.

Penghapusan permanen data konseling (`bk.delete`) dikunci permanen — kepatuhan UU PDP No. 27/2022.

**Referensi:** `application/libraries/Bk_authorization.php`, `application/controllers/Api_v1_users.php`

---

### ADR-006 — Kriptografi: `Pdp_crypto enc:v2:` untuk Data Sensitif Siswa
**Tanggal:** 2026-12-08 | **Status: Final**

Data sensitif siswa (data BK, data kesehatan, data keuangan personal) dienkripsi menggunakan `Pdp_crypto` dengan prefix `enc:v2:`. Key dari `NOS_PDP_ENCRYPTION_KEY` di `.env` — tidak pernah hardcoded.

**Referensi:** `application/libraries/Pdp_crypto.php`

---

### ADR-007 — Session Hardening: `sess_regenerate_destroy = TRUE`
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-03/NOS-P2-08

Session ID di-regenerate dan session lama dihapus saat login berhasil. Cookie menggunakan `SameSite=Lax`.

**Referensi:** `application/config/config.php`

---

### ADR-008 — Audit Trail: Wajib untuk Event Auth/IAM/Rapor/Keuangan
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-03/NOS-P2-08

Event berikut wajib dicatat ke audit trail via `Audit_logger`:
- Auth: `auth.login`, `auth.login_failed`, `auth.password_reset`, `auth.logout`
- IAM: `iam.user_created`, `iam.user_updated`, `iam.role_changed`
- Rapor: `rapor.lock`, `rapor.unlock`
- Keuangan: `ppdb_referral_payout` (dan event finansial lain)

**Larangan:** Audit log **dilarang** mencatat password, token, atau secret dalam bentuk apapun.

**Referensi:** `application/libraries/Auth_service.php::auditEvent()`, `application/libraries/Audit_logger.php`

---

## DATABASE & SKEMA

### ADR-009 — Kolasi Database: `utf8mb4_unicode_ci`
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-02/NOS-P2-02

Semua kolom string pada tabel tenant baru atau yang dimodifikasi menggunakan `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`.

**Alasan:** Lebih akurat untuk bahasa Indonesia dan Arab (madrasah), konsisten untuk JOIN dan index.

**Referensi:** `assets/app/db/master.sql`, `application/libraries/Student_nisn_schema.php`

---

### ADR-010 — Naming Convention Migrasi: `YYYYMMDD_deskripsi_snake_case`
**Tanggal:** 2026-12-09 | **Status: Final**

Semua step migrasi di `Tenant_migration_runner` menggunakan format `YYYYMMDD_deskripsi_snake_case`.

Contoh yang sudah ada:
- `20261209_ppdb_referral_snapshot`
- `20261209_master_siswa_nisn_collation`

Migrasi wajib **idempoten** — aman dijalankan berulang tanpa error.

**Referensi:** `application/libraries/Tenant_migration_runner.php`

---

### ADR-011 — Snapshot Komisi Referral: Freeze saat Payout Pertama
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-01/NOS-P2-04

`komisi_nominal_snapshot` di-freeze dari tarif `ppdb_referrers` pada saat payout pertama dibuat. Nilai tidak dihitung ulang dari tarif aktif setiap kali payout ditampilkan atau diproses.

**Alasan:** Perubahan tarif di masa depan tidak boleh mengubah nilai payout yang sudah terjadi.

**Referensi:** `application/controllers/Api_v1_ppdb.php::referralMarkPaid()`

---

## DOMAIN PENDIDIKAN

### ADR-012 — PPDB Governance: `ppdb_peserta` Tidak Boleh Langsung Jadi `master_siswa`
**Tanggal:** 2026-12-08 | **Status: Final**

Record `master_siswa` hanya boleh dibuat setelah promosi terverifikasi melalui `Ppdb_governance_service` dengan semua kondisi terpenuhi: `lulus`, `lunas/gratis`, `daftar_ulang=selesai`, `confirm_promotion=true`, dan query menggunakan `FOR UPDATE`.

Setelah `id_siswa_migrasi IS NOT NULL`, mutasi seleksi/bayar/berkas harus diblokir.

**Referensi:** `application/libraries/Ppdb_governance_service.php`, `AGENTS.md §1`

---

### ADR-013 — Rapor: Nilai Terkunci Tidak Bisa Diubah
**Tanggal:** 2026-12-08 | **Status: Final**

Ketika `nilai_dikunci = true` pada suatu rapor, semua mutasi nilai diblokir. Controller wajib memanggil `assertMapelClass()` sebelum menerima input nilai.

**Referensi:** `application/libraries/Rapor_service.php`, `AGENTS.md §1`

---

### ADR-014 — NISN Sintetis `TMP*` Tidak Boleh Bocor ke Ekspor Resmi
**Tanggal:** 2026-12-08 | **Status: Final**

NISN dengan prefix `TMP` adalah NISN sementara internal. Dilarang muncul di ekspor Dapodik, EMIS, atau RDM resmi.

**Referensi:** `application/libraries/Rdmexport.php`, ekspor EMIS-related services

---

## FRONTEND

### ADR-015 — Semua HTML Sink Wajib Melalui `DOMPurify`
**Tanggal:** 2026-12-08 | **Status: Final**

Setiap penggunaan `dangerouslySetInnerHTML` di React wajib melalui `DOMPurify` via `frontend/src/lib/sanitize.ts`. Tidak ada pengecualian.

**Referensi:** `frontend/src/lib/sanitize.ts`

---

### ADR-016 — Frontend: Edit Hanya di `frontend/src/`, Bukan `app/`
**Tanggal:** 2026-12-08 | **Status: Final**

Direktori `app/` adalah hasil build Vite — tidak boleh diedit manual. Semua perubahan hanya di `frontend/src/`, lalu rebuild via `npm --prefix /var/www/nos/frontend run build`.

**Referensi:** `AGENTS.md §1`, `scripts/verify_nos.sh`

---

### ADR-017 — Aksesibilitas: Target Sentuh Minimum 44×44px
**Tanggal:** 2026-12-09 | **Status: Implemented** | **Implementasi:** STEP-04/NOS-P2-06

Semua tombol dan link interaktif di mobile wajib memiliki area sentuh minimum 44×44px sesuai WCAG 2.2 SC 2.5.8.

**File yang diimplementasikan:**
- `frontend/src/hooks/useFocusTrap.ts` — hook baru; menjebak fokus keyboard di modal/drawer
- `frontend/src/app/AppShell.tsx` — skip-to-content link
- `frontend/src/app/CommandPalette.tsx` — `useFocusTrap` aktif
- `frontend/src/components/ui/Dialog.tsx` — `useFocusTrap` aktif
- `frontend/src/features/settings/SettingsModal.tsx` — `useFocusTrap` aktif
- `frontend/src/components/ui/TriPanelWorkspace.tsx` — `aria-label` drawer, `useFocusTrap` drawer kiri/kanan, close button `44×44px`

**Referensi:** `inclusive-ux-workflow-intelligence.md`, WCAG 2.2

---

## OPERASIONAL & INFRASTRUKTUR

### ADR-018 — Daemon Bersama: Tidak Boleh Di-restart Tanpa Otorisasi Founder
**Tanggal:** 2026-12-08 | **Status: Final**

`nginx`, `php8.1-fpm`, `mariadb` adalah daemon bersama dengan `garuda-cbt`. Restart tanpa otorisasi eksplisit Founder dapat mengganggu sistem produksi lain.

**Referensi:** `AGENTS.md §1`

---

### ADR-019 — `nos_t_demo`, `nos_staging`, `nos_saas_master`: Read-Only untuk Sesi Coding
**Tanggal:** 2026-12-08 | **Status: Final**

Database live tidak boleh dimutasi oleh skrip uji atau sesi coding biasa. Test E2E DB hanya dijalankan bila `NOS_TEST_DB` terisolasi tersedia.

**Referensi:** `AGENTS.md §1`, `multi-tenant-security.md`

---

## GTK & INTEROPERABILITAS PENDIDIKAN

### ADR-020 — NSM Validation: Exactly 12 Digits
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-07/NOS-P2-03

NSM (Nomor Statistik Madrasah) dinyatakan valid jika dan hanya jika berisi tepat 12 digit numerik (`[0-9]{12}`). Validasi dilakukan oleh `Gtk_standards_service::validateNsm()`.

**Referensi:** `application/libraries/Gtk_standards_service.php::validateNsm()`

---

### ADR-021 — NUPTK Validation: Exactly 16 Digits
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-07/NOS-P2-03

NUPTK (Nomor Unik Pendidik dan Tenaga Kependidikan) dinyatakan valid jika dan hanya jika berisi tepat 16 digit numerik (`[0-9]{16}`). Validasi dilakukan oleh `Gtk_standards_service::validateNuptk()`.

**Referensi:** `application/libraries/Gtk_standards_service.php::validateNuptk()`

---

### ADR-022 — TMP* Identifier Filter: Extended to PTK Exports (ADR-014 Extension)
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-07/NOS-P2-03

ADR-014 (NISN sintetis `TMP*` tidak boleh bocor ke ekspor resmi) diperluas ke seluruh identifier PTK (NUPTK, NIK). `Gtk_standards_service::sanitizeIdentifier()` mengembalikan `null` untuk nilai apa pun yang dimulai dengan `TMP` (case-insensitive) atau string kosong/spasi saja.

**Larangan:** Identifier `TMP*` **dilarang** muncul dalam output `mapToEmisPtk()` atau `mapToDapodikPtk()`.

**Referensi:** `application/libraries/Gtk_standards_service.php::sanitizeIdentifier()`

---

### ADR-023 — GTK Schema: applySdmPegawaiProfilColumnsWithPdo Bukan Migration Step
**Tanggal:** 2026-12-09 | **Status: Final** | **Implementasi:** STEP-07/NOS-P2-03

`Gtk_schema::applySdmPegawaiProfilColumnsWithPdo()` tidak di-daftarkan sebagai step di `Tenant_migration_runner` karena tabel `sdm_pegawai_profil` mungkin belum ada pada semua tenant (diprovisioning oleh migrasi lain). Method ini dipanggil langsung oleh `Gtk_standards_service` ketika tabel tersebut ada. Jika tabel tidak ada, method mengembalikan pesan SKIP — tidak error.

**Referensi:** `application/libraries/Gtk_schema.php::applySdmPegawaiProfilColumnsWithPdo()`

---

## SAAS COCKPIT & YAYASAN

### ADR-024 — Preset Modul Good/Better/Best: Hanya Update `module_flags_json`, Tidak Menyentuh Harga
**Tanggal:** 2026-12-10 | **Status: Final** | **Implementasi:** STEP-10/NOS-P3-02

`applyModulePreset()` di `Saas_backoffice_service` hanya mengupdate kolom `module_flags_json` pada `saas_packages`. Kolom harga (`price_monthly`, `price_annual`, `setup_fee`, dll.) **dilarang** disentuh oleh operasi preset.

**Alasan:** Preset modul adalah konfigurasi fitur, bukan keputusan harga. Harga ditetapkan Owner secara terpisah (ADR-003). Mencampur keduanya dalam satu operasi akan menimpa perubahan harga yang sudah dilakukan Owner.

**Implementasi:**
- `getModulePresets()` mengembalikan 3 tier (good/better/best) yang diturunkan dari `schoolModuleCatalog()` — hanya berisi konfigurasi flag modul, tanpa nilai harga apapun.
- `applyModulePreset()` melakukan `UPDATE saas_packages SET module_flags_json = ? WHERE id = ?` — tidak ada kolom harga dalam UPDATE ini.
- `ModulePresetSelector` menampilkan `ConfirmDialog` dengan pesan eksplisit: *"Harga paket tidak akan berubah. Hanya flag modul yang diperbarui."*

**Yang dilarang:**
- Meng-hardcode harga di dalam definisi preset Good/Better/Best.
- Operasi `applyModulePreset` menyentuh kolom `price_monthly`, `price_annual`, `setup_fee`, atau kolom harga lain.

**Referensi:** `application/libraries/Saas_backoffice_service.php::getModulePresets()`, `::applyModulePreset()`, `frontend/src/features/saasowner/SaasOwnerPage.tsx` (ModulePresetSelector)

---

### ADR-025 — Yayasan Rollup: Query Per Unit via Koneksi PDO Terpisah, Skip-on-Error, Owner-Only
**Tanggal:** 2026-12-10 | **Status: Final** | **Implementasi:** STEP-10/NOS-P3-01

`getYayasanRollup()` di `Saas_backoffice_service` mengambil data agregat lintas unit Yayasan dengan cara:
1. Iterasi `foreach` per tenant yang tergabung di Yayasan.
2. Setiap unit dibuka koneksi PDO **terpisah dan baru** ke database `nos_t_{kode}` miliknya.
3. Jika koneksi atau query gagal (`catch (Throwable $e)`), unit tersebut ditandai `status = 'unreachable'` dan di-log — tidak melempar exception ke atas.
4. Agregat total dihitung dari unit yang berhasil di-query saja.

**Alasan:** ADR-001 melarang query lintas-DB (JOIN atau subquery antar database). Pola satu koneksi per unit adalah satu-satunya cara mematuhi ADR-001 sekaligus mendukung rollup lintas unit Yayasan. Skip-on-error memastikan satu unit yang tidak tersedia tidak memblokir laporan unit lain.

**Pembatasan akses:**
- Seluruh endpoint Yayasan (`listYayasan`, `createYayasan`, `assignTenantYayasan`, `yayasanRollup`) hanya dapat diakses oleh role `owner`.
- `YayasanRollupPanel` di frontend hanya di-render ketika `actor.role === 'owner'`.

**Yang dilarang:**
- Cross-DB JOIN atau subquery yang merujuk `nos_t_{kode}.*` dari koneksi tenant lain.
- Menerima `db_name` dari request klien untuk memilih unit (ADR-001).
- Mengekspos endpoint Yayasan ke role selain `owner`.

**Referensi:** `application/libraries/Saas_backoffice_service.php::getYayasanRollup()`, `application/controllers/Api_v1_saasowner.php` (yayasan endpoints), `frontend/src/features/saasowner/SaasOwnerPage.tsx` (YayasanRollupPanel)

---

## ANDROID APP FACTORY

### ADR-026 — Android UI: Kotlin + Jetpack Compose + Material 3
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

Semua APK NOS Android menggunakan Kotlin + Jetpack Compose + Material 3 sebagai baseline. XML Views tidak digunakan untuk komponen baru — Google telah menetapkan Compose First sejak Mei 2026.

**Ketentuan:**
- `minSdk`: 26 (Android 8.0)
- `targetSdk`: mengikuti Play Store requirement aktif
- Komponen baru wajib menggunakan Jetpack Compose; XML Views hanya boleh dipertahankan jika mewarisi komponen pihak ketiga yang belum mendukung Compose

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §8 ADR-026`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-027 — Android Build Worker: GitHub Actions (Branch Terpercaya, Permission Minimal)
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

Build APK dijalankan oleh GitHub Actions pada branch terpercaya, di-trigger secara manual dari backend NOS via GitHub Actions REST API.

**Ketentuan:**
- Trigger: `POST /repos/{owner}/{repo}/actions/workflows/{id}/dispatches` dipanggil dari backend NOS (bukan dari klien/APK)
- Branch terpercaya: hanya `main` atau `release/*`
- Permission workflow: `contents: read`; runner tidak menerima kredensial database tenant (NOS_DB_HOST, NOS_DB_PASS, dsb.)
- Signing key: satu shared keystore disimpan sebagai GitHub Encrypted Secret (base64-encoded)

**Yang dilarang:**
- Menerima `tenant_id` atau `db_name` dari input workflow dispatch (ADR-001)
- Menyimpan signing key di repository atau di database

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §8 ADR-027`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-028 — Android Artifact Storage: Cloudflare R2 (Private Bucket)
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

APK yang telah dikompilasi disimpan di Cloudflare R2 private bucket. `storage/android-builds/` di VPS hanya fallback sementara jika integrasi R2 belum tersedia — bukan target arsitektur jangka panjang.

**Ketentuan:**
- Bucket: private; path `builds/{tenant_code}/{apk_role}/{version}/nos-{role}-{tenant_code}-{version}.apk`
- Download: pre-signed URL dengan TTL 15 menit; URL tidak permanen/publik
- Cloudflare R2 credentials (bucket name, access key, secret key, account ID) hanya dari `.env` atau GitHub Secrets — tidak di-commit ke repo

**Yang dilarang:**
- URL APK permanen atau publik
- Menyimpan APK di direktori webroot yang bisa diakses tanpa autentikasi

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §8 ADR-028`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-029 — Android Package Identity: Per-Tenant
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

Setiap tenant memiliki `applicationId` APK yang unik dan stabil.

**Ketentuan:**
- Format: `id.nos.{kode_sekolah}.{role}` — contoh: `id.nos.mabojongjati.siswa`
- Tiga APK per tenant: `.siswa`, `.guru`, `.orangtua`
- `applicationId` harus stabil untuk memungkinkan update APK tenant yang sama via install langsung
- `{kode_sekolah}` diambil dari `saas_tenants.kode_tenant` di `nos_saas_master`

**Yang dilarang:**
- Satu APK universal dengan runtime white-label (bertentangan dengan per-tenant package identity)
- Mengubah `applicationId` APK yang sudah didistribusikan ke tenant aktif

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §9 item 1`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-030 — Android Build Trigger: Manual dari Owner Cockpit
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

Build APK tidak otomatis saat provisioning tenant baru. Owner harus memulai build secara eksplisit dari Owner Cockpit.

**Ketentuan:**
- Trigger endpoint: `POST /api/v1/saasowner/tenants/{id}/android-build` di `Api_v1_saasowner.php` (belum ada — perlu dibuat)
- Hanya role `owner` yang dapat memulai build
- Status build dicatat di `saas_tenants.android_build_status`: `none` → `pending` → `building` → `ready` / `failed`

**Alasan:** Menghindari build otomatis untuk tenant trial yang mungkin tidak jadi aktif; menghemat GitHub Actions quota.

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §9 item 3`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-031 — Android Signing: Shared Keystore di GitHub Secrets
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

Satu shared keystore digunakan untuk menandatangani semua APK NOS, disimpan sebagai GitHub Encrypted Secret.

**Ketentuan:**
- Satu keystore untuk semua APK NOS (semua tenant, semua role)
- Disimpan sebagai `ANDROID_KEYSTORE_BASE64` di GitHub Encrypted Secrets (base64-encoded)
- `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`, `ANDROID_STORE_PASSWORD` sebagai Secrets terpisah
- Tidak di-commit ke repo; tidak disimpan di database; tidak diekspos via API

**Alasan:** Distribusi APK menggunakan direct download (ADR-028, bukan Play Store) — satu shared keystore cukup untuk memastikan integritas dan autentisitas APK tanpa kompleksitas key management per-tenant.

**Yang dilarang:**
- Menyimpan keystore di database atau filesystem yang bisa diakses via web
- Menyimpan signing key sebagai kolom di `saas_tenants` atau tabel lainnya

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §9 item 4`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-032 — Android Offline Support: CBT + Presensi
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

APK mendukung mode offline terbatas untuk CBT dan presensi.

**Scope offline (write diizinkan):**
- CBT: soal di-cache di Room DB lokal, jawaban disimpan lokal saat jaringan putus, di-sync saat online
- Presensi: check-in gerbang dan KBM saat jaringan putus, disimpan ke antrian Room DB lokal, di-sync saat online

**Bukan scope offline:**
- Nilai rapor, keuangan, pengumuman, data master siswa — read-only cache saja, tidak ada offline write
- Pembuatan akun, provisioning, administrasi

**Implementasi Android:**
- Room database lokal dengan tabel `cbt_offline_answers` dan `attendance_offline_queue`
- WorkManager untuk background sync saat koneksi kembali
- Conflict resolution: server-wins untuk CBT (jawaban dikunci setelah dikirim); last-write-wins untuk presensi

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §9 item 6`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

### ADR-033 — Android Kiosk CBT: Best-Effort `startLockTask()`
**Tanggal:** 2026-12-10 | **Status: APPROVED (Founder)**

Kiosk mode CBT diimplementasikan menggunakan `startLockTask()` Android native tanpa MDM/Device Owner enrollment.

**Ketentuan:**
- Implementasi: `Activity.startLockTask()` dipanggil saat sesi CBT dimulai; `Activity.stopLockTask()` saat selesai
- Tidak membutuhkan Device Owner Policy Controller atau MDM enrollment
- Pelanggaran kiosk dicatat via `POST /api/v1/siswa/cbt/violation` (endpoint sudah ada di `Api_v1_siswa.php`)

**Keterbatasan yang diketahui (bukan bug — accepted by Founder):**
- User dengan developer options aktif atau aksesibilitas tinggi dapat bypass `startLockTask()` tanpa Device Owner
- Pelanggaran dapat dicatat tapi tidak dapat dicegah sepenuhnya secara teknis tanpa MDM

**Alasan:** Simplifikasi dari MDM/Device Owner yang memerlukan enrollment per perangkat; best-effort dinilai cukup untuk konteks sekolah dengan pengawasan fisik pengawas ujian.

**Referensi:** `docs/NOS_ANDROID_WF01_AUDIT.md §9 item 10`, `docs/NOS_ANDROID_MASTER_SPEC.md`

---

## CHANGELOG ADR

| Tanggal | ADR | Perubahan | Oleh |
|---|---|---|---|
| 2026-12-08 | ADR-001 s/d ADR-003 | Initial — dari AGENTS.md | Antigravity |
| 2026-12-08 | ADR-004 s/d ADR-008 | Keamanan & otorisasi | Antigravity |
| 2026-12-08 | ADR-009 s/d ADR-019 | DB, domain, frontend, ops | Antigravity |
| 2026-12-09 | ADR-004, ADR-007, ADR-008, ADR-009, ADR-010, ADR-011 | Diperbarui dengan implementasi aktual STEP-01/02/03 | Kiro |
| 2026-12-09 | ADR-017 | Status `Active` → `Implemented`; tambah referensi file STEP-04/NOS-P2-06 | Kiro |
| 2026-12-09 | ADR-020, ADR-021, ADR-022, ADR-023 | GTK schema: NSM/NUPTK validation, TMP* filter extension, sdm_pegawai_profil non-step | Kiro |
| 2026-12-10 | ADR-024, ADR-025 | STEP-10 NOS-P3-02: Preset modul Good/Better/Best hanya update module_flags_json (tidak sentuh harga); STEP-10 NOS-P3-01: Yayasan Rollup query per unit via PDO terpisah, skip-on-error, owner-only | Kiro |
| 2026-12-10 | ADR-026 s/d ADR-033 | WF-01 Phase 2: Android App Factory — UI (Kotlin+Compose+M3), Build Worker (GitHub Actions), Artifact Storage (Cloudflare R2), Package Identity (per-tenant), Build Trigger (manual dari cockpit), Signing (shared keystore di GitHub Secrets), Offline Support (CBT+presensi), Kiosk CBT (best-effort startLockTask) | Kiro |
