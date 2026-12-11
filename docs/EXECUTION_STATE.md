# NOS — Live Cross-IDE Execution State & Step-by-Step Progress Board

> **Tujuan File Ini:** Menjadi papan estafet tunggal lintas IDE (Antigravity, VS Code Copilot, Kiro, Cursor) agar setiap sesi selalu tahu **langkah mana yang sudah lulus**, **langkah mana yang harus dikerjakan berikutnya (`NEXT_UP`)**, dan **apa yang tidak boleh dicoba di sesi coding biasa (`OPS / FOUNDER-GATED`)**.
>
> **Aturan Wajib:** Ikuti **Protokol 6-Step Anti-Stuck** di [AGENTS.md](../AGENTS.md). Kerjakan **TEPAT 1** langkah per giliran, wajib lulus `bash scripts/verify_nos.sh`, lalu perbarui file ini sebelum selesai.

---

## 1. Pointer Aktif & Baseline Terverifikasi

- **NEXT_UP:** Tidak ada langkah utama berstatus `READY`. **STEP-12 (`NOS-P2-11`) selesai**; item OPS/FOUNDER-GATED tetap tidak boleh dikerjakan tanpa otorisasi.
- **Terakhir Diperbarui:** `2026-12-11` (Copilot — STEP-12 QA Evidence Guardrails)
- **Status Baseline Terverifikasi:**
  - `php -l` (`application/`, `tests/`, `scripts/`): **PASS (0 error)**
  - `node --check wa_bridge/server.js`: **PASS**
  - Semua gate `verify_nos.sh` di snapshot terisolasi (tracked baseline + perubahan guardrail dan file WF-07 yang dibutuhkan suite): **EXIT 0** (752 PHP files linted; 20 pure-CLI suites, termasuk 16 assertion keselamatan DB; frontend build, 12 Vitest tests, ESLint 0 errors/76 warnings)
  - Cakupan gerbang tersebut **tidak mencakup browser E2E maupun integrasi DB**; kedua kategori tetap belum terverifikasi di lingkungan aman.
  - Hardcoded domain sementara & hardcoded pricing fallback: **0 pelanggaran**

---

## 2. Antrean Eksekusi Bertahap (`READY` — 1 Langkah per Sesi)

| Step | Backlog ID | Status | Ringkasan Tugas Atomik | File Target Utama | Kriteria Penerimaan (DoD) |
|---|---|---|---|---|---|
| **STEP-01** | `NOS-P2-04` | ✅ **DONE** | Freeze `komisi_nominal_snapshot` pada payout referral PPDB, tambah audit trail, dan pindahkan otorisasi payout ke izin keuangan (`keuangan.manage`) alih-alih `kesiswaan.manage`. | `application/controllers/Api_v1_ppdb.php`, `application/libraries/Ppdb_referral_schema.php`, `application/libraries/Tenant_migration_runner.php`, `tests/test_p0_p1_sprint2_regression.php` | ✅ Lulus — 83 assertions, verify_nos.sh EXIT 0 |
| **STEP-02** | `NOS-P2-02` | ✅ **DONE** | Samakan kolasi `master_siswa.nisn` (`utf8mb4_unicode_ci` vs `utf8mb4_general_ci`) antara `Student_nisn_schema.php` dan `master.sql` agar join/index konsisten. | `application/libraries/Student_nisn_schema.php`, `assets/app/db/master.sql`, `application/libraries/Tenant_migration_runner.php`, `tests/test_nisn_collation_schema.php`, `scripts/verify_nos.sh` | ✅ Lulus — 12 assertion baru (243+ total), verify_nos.sh EXIT 0 |
| **STEP-03** | `NOS-P2-08` | ✅ **DONE** | Hardening cookie `SameSite=Lax` & `sess_regenerate_destroy=TRUE` di `application/config/config.php` serta perluasan cakupan `Audit_logger` pada Auth/IAM/Rapor. | `application/config/config.php`, `application/libraries/Auth_service.php`, `application/libraries/Rapor_service.php`, `application/controllers/Api_v1_users.php`, `tests/test_step03_session_audit_hardening.php` | ✅ Lulus — 22 assertion baru (275+ total), verify_nos.sh EXIT 0 |
| **STEP-04** | `NOS-P2-06` | ✅ **DONE** | Aksesibilitas WCAG 2.2: tambah `useFocusTrap` pada `Dialog`/`CommandPalette`/`SettingsModal`, skip-to-content link di `AppShell`, dan `aria-label` drawer mobile `TriPanelWorkspace`. | `frontend/src/components/ui/`, `frontend/src/app/AppShell.tsx`, `frontend/src/app/CommandPalette.tsx`, `frontend/src/components/layout/TriPanelWorkspace.tsx` | ✅ Lulus — `verify_nos.sh` EXIT 0 (12 suite, 275+ assertion) |
| **STEP-05** | `NOS-P2-09` | ✅ **DONE** | Tambah `vitest` + `@testing-library/react` smoke tests (termasuk test render dinamis promo `SaasLandingPage` & sanitasi `sanitize.ts`) dan ESLint di `frontend/`. | `frontend/package.json`, `frontend/vitest.config.ts`, `frontend/src/**/*.test.tsx`, `scripts/verify_nos.sh`, `.github/workflows/ci.yml` | ✅ Lulus — 12 frontend tests (0 failed), ESLint 0 errors, verify_nos.sh EXIT 0 (7 gates) |
| **STEP-06** | `NOS-P2-01` | ✅ **DONE** | Audit & hapus dead code frontend `frontend/src/features/cbt_v2/` yang tidak terhubung ke router (pertahankan `tests/cbt_v2/Cbt_question_model_test.php` yang masih diuji CI). | `frontend/src/features/cbt_v2/` (7 file dihapus via `git rm`) | ✅ Lulus — 0 import aktif, `npm run build` 0 error, `Cbt_question_model_test.php` tetap ada & lulus, `verify_nos.sh` EXIT 0 |
| **STEP-07** | `NOS-P2-03` | ✅ **DONE** | Upgrade skema GTK/Sekolah (`master_guru`, `setting.nsm`) melalui `Tenant_migration_runner` + bangun `Gtk_standards_service` untuk ekspor EMIS/Dapodik PTK. | `application/libraries/Gtk_schema.php`, `application/libraries/Gtk_standards_service.php`, `application/libraries/Tenant_migration_runner.php`, `tests/test_gtk_standards_service.php`, `scripts/verify_nos.sh` | ✅ Lulus — 36 assertion baru (311+ total), verify_nos.sh EXIT 0 |
| **STEP-08** | `NOS-P2-07` | ✅ **DONE** | Perbaiki drift dokumentasi (`PHASE1_INTEGRATION_IMPLEMENTATION.md` yang salah menyebut `WHERE school_id = ?`) & standarisasi exception handler di `Api_v1_controller_trait.php`. | `PHASE1_INTEGRATION_IMPLEMENTATION.md`, `application/libraries/Api_v1_controller_trait.php`, `tests/test_step08_exception_handler_trait.php`, `scripts/verify_nos.sh` | ✅ Lulus — 15 assertion baru (326+ total, 14 suites), verify_nos.sh EXIT 0 |
| **STEP-09** | `NOS-P1-01` | ⏸ **OPS / FOUNDER-GATED** | Ekstraksi bertahap `ensureTables()` dari jalur HTTP ke `Tenant_migration_runner.php` (kerjakan 2–3 service per sub-langkah agar tetap kecil & aman). Membutuhkan `NOS_TEST_DB` terisolasi — lihat item 4 di bagian OPS/FOUNDER-GATED. | `application/libraries/Tenant_migration_runner.php`, service target per batch | DDL tidak lagi berjalan di request HTTP untuk service yang diekstrak; `verify_nos.sh` lulus. |
| **STEP-10** | `NOS-P3-01` / `P3-02` | ✅ **DONE** | Bangun preset paket Good-Better-Best (`module_flags_json`) di Cockpit & desain/implementasi Yayasan Executive Rollup Portal lintas unit. | `application/libraries/Saas_backoffice_service.php`, `frontend/src/features/saasowner/` | ✅ Lulus — 15+14=29 assertion baru (355+ total, 16 suite), verify_nos.sh EXIT 0 |
| **STEP-11** | `NOS-P2-10` | ✅ **DONE** | Pastikan setiap `npm run build` menetapkan umask aman dan menjalankan hook pasca-build; normalisasi permission seluruh output SPA, bukan hanya `index.html` dan `assets/`. Tambahkan tes regresi dengan fixture ber-umask ketat. | `frontend/package.json`, `.kiro/hooks/post-build.sh`, `tests/test_frontend_post_build_permissions.sh`, `scripts/verify_nos.sh`, `.github/workflows/ci.yml` | ✅ Lulus — tes fixture `umask 077` membuktikan semua file `644`/direktori `755`; `verify_nos.sh` EXIT 0 di salinan terisolasi (18 suite CLI, 12 Vitest, lint tanpa error); output `app/` aktif tidak disentuh. |
| **STEP-12** | `NOS-P2-11` | ✅ **DONE** | Terapkan standar bukti dan keselamatan tes yang berlaku untuk semua agen; label gate kode bukan E2E; lewati tes wajib menghasilkan `BLOCKED`; DB tes harus eksplisit dari environment proses dan memakai prefix terisolasi; tambah regresi. | `AGENTS.md`, `.github/copilot-instructions.md`, `.kiro/steering/`, `scripts/verify_nos.sh`, `tests/cbt_v2/run_all_tests.sh`, `tests/helpers/test_db_helper.php`, `tests/test_test_db_helper_safety.php`, `.github/workflows/ci.yml` | ✅ Lulus — runner tes tanpa `NOS_TEST_DB` menghasilkan `BLOCKED`/exit 77; 16 assertion keselamatan DB lulus; full gate di salinan terisolasi EXIT 0 (20 suite CLI, build, 12 Vitest, ESLint 0 errors). Browser E2E dan integrasi DB tidak dijalankan dan tidak diklaim lulus. |

---

## 3. Daftar `BLOCKED` (Circuit Breaker Anti-Stuck)

*(Kosong saat ini. Jika sebuah langkah gagal 2 kali berturut-turut, catat di sini dengan format: `STEP | Error Aktual | File Dicoba | Hipotesis | Keputusan yang Dibutuhkan`, lalu lanjut ke langkah `READY` berikutnya.)*

---

## 4. Antrean `OPS / FOUNDER-GATED` (JANGAN Dieksekusi di Sesi Coding Biasa)

Item berikut membutuhkan akses server produksi, domain komersial, kredensial eksternal, atau provisioning DB khusus:
1. **Cutover Domain Komersial & Migrasi VPS (`NOS-P0-11`):** Pengadaan domain resmi, update `.env` (`NOS_PLATFORM_URL`, `NOS_DEMO_URL`, `NOS_PLATFORM_HOSTS`, `NOS_SAAS_BASE_DOMAIN`, `NOS_LANDING_DOMAIN`), serta setup Nginx/DNS/SSL pada VPS baru.
2. **Rollout Migrasi DB Tenant Produksi:** Jalankan `php scripts/migrate_all_tenants.php` pada DB tenant aktual (`id_rm_tp`, `nisn` nullable, `auth_pin VARCHAR(255)`), dan pastikan migrasi kolom promo `saas_packages` berjalan saat akses pertama `/saasowner`.
3. **Konfigurasi Merchant & Cron Produksi (`NOS-P1-15`, `NOS-P1-16`):** Isi merchant key Midtrans/Duitku sekolah di `keu_byog_config`, dan jadwalkan `scripts/run_saas_billing_cron.php` di system crontab.
4. **Provisioning `NOS_TEST_DB` (`NOS-P1-14`) & De-obfuskasi Core Models (`NOS-P1-02`):** Sediakan DB uji MySQL terisolasi untuk membuka `Integration_test.php`, `Performance_test.php`, serta refactor aman 11 core model `goto`-obfuscated (`Ion_auth_model.php`, `Cbt_model.php`, dll.).
5. **NOS_CALLBACK_SECRET & NOS_CALLBACK_URL (WF-07):** Generate `NOS_CALLBACK_SECRET` via `openssl rand -hex 32` dan set di `.env` server VPS. Tambahkan ke GitHub Secrets sebagai `NOS_CALLBACK_SECRET`. Tambahkan `NOS_CALLBACK_URL=https://{NOS_OWNER_DOMAIN}/api/v1/public/android/build-callback` ke GitHub Secrets.

---

## 5. Log Langkah Selesai (`DONE`)

| Tanggal | IDE / Agent | Ringkasan Pencapaian | Verifikasi |
|---|---|---|---|
| `2026-12-08` | Antigravity (Phase 5) | 16 perbaikan P0/P1 awal (blokir `/install`, hardening `Api.php`, hapus `rdm_db.e_siswa`, perbaikan `Rapor_service`, SoD BK/TPPK, `Pdp_crypto`, strip `X-NOS-Tenant`, Presensi Sabtu, filter siswa aktif Keuangan, CBT `ConfirmDialog`, PPDB Zod errors, Portal Siswa/Ortu). | `96/96` assertions PASS + `app/` build PASS |
| `2026-12-08` | Antigravity (`/teamwork` M1–M8 + Gate 2) | Seluruh backlog P0 & executable P1 (`NOS-P0-01`, `P0-03`, `P0-06`, `P0-10`, `P0-11` `.env` domains, `P1-01..P1-18` executable): secrets `.env`, `DOMPurify` + CSP, CBT→Rapor & Remedial UI, PPDB kuota & immutability, BYOG Midtrans/Duitku, AI token/COGS, `wa_bridge` fail-closed + pacing, `.github/workflows/ci.yml`, `run_saas_billing_cron.php`. | `245/245` assertions PASS + Gate 2 `5/5` PASS |
| `2026-12-09` | Antigravity | **Dynamic Pricing, Promo & Special Price Engine (Zero Hardcode):** kolom promo & `is_public` di `saas_packages`, hapus overwrite paksa di `migratePackagesSchema()`, `evaluatePackagePricing()` + `publicCatalog(?promo=)`, zero hardcode harga/slug di `landing.php` & `SaasLandingPage.tsx`, input kode promo + harga coret + salin link promo di Cockpit, preservasi query string di `Appspa::publicRedirect()`, `saas_leads.promo_code`. | `253/253` assertions PASS + `app/` build PASS |
| `2026-12-09` | Antigravity | **Cross-IDE Engineering Standard & Anti-Stuck Kit:** `AGENTS.md`, `scripts/verify_nos.sh`, `docs/EXECUTION_STATE.md`, `.github/copilot-instructions.md`, `.github/instructions/nos-{backend-php,frontend-spa}.instructions.md`, `.kiro/steering/execution-protocol.md`, serta perbaikan steering Kiro yang usang. | `bash scripts/verify_nos.sh` EXIT 0 |
| `2026-12-09` | Kiro | **NOS-P2-02 Samakan Kolasi master_siswa.nisn:** `assets/app/db/master.sql` tambah `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` eksplisit pada kolom `nisn`; `Student_nisn_schema.php` tambah `applyCollationWithPdo()` idempoten; `Tenant_migration_runner.php` daftarkan `20261209_master_siswa_nisn_collation`; buat `tests/test_nisn_collation_schema.php` (12 assertion pure-CLI baru); tambahkan suite ke `scripts/verify_nos.sh` (11 suite total). | `bash scripts/verify_nos.sh` EXIT 0 (11 suite, 243+ assertion) |
| `2026-12-09` | Kiro | **NOS-P2-08 Session Hardening & Audit Event Coverage:** `config.php` set `sess_regenerate_destroy = TRUE`; `Auth_service` tambah `auditEvent()` helper + emit `auth.login`, `auth.login_failed`, `auth.password_reset` tanpa mencatat password/token; `Api_v1_users` load `Audit_logger` di constructor + emit `iam.user_created` & `iam.user_updated` pada create/update; `Rapor_service` load `Audit_logger` + emit `rapor.lock`/`rapor.unlock` di `setLock()` (internal `rapor_input_audit` tetap terjaga); buat `tests/test_step03_session_audit_hardening.php` (22 assertion pure-CLI); tambah suite ke `scripts/verify_nos.sh` (12 suite total). **`auth.logout` ditambahkan di 4 callsite:** `Auth.php::logout()`, `Api_v1.php::enforceImpersonationExpiry()`, `Appspa.php`, `Api_v1_public.php`. | `bash scripts/verify_nos.sh` EXIT 0 (12 suite, 275+ assertion) |
| `2026-12-09` | Kiro | **NOS-P2-04 Referral Payout Snapshot & Governance:** `Ppdb_referral_schema` tambah `komisi_nominal_snapshot DECIMAL(14,2)` di `ppdb_peserta`; `Tenant_migration_runner` daftarkan `20261209_ppdb_referral_snapshot`; `Api_v1_ppdb::referralMarkPaid` ubah permission ke `keuangan.manage`, freeze snapshot dari `ppdb_referrers` saat payout pertama, tambah `ppdb_auth->audit('ppdb_referral_payout')`; 5 assertion baru di `test_p0_p1_sprint2_regression.php` (83 total, naik dari 78). | `bash scripts/verify_nos.sh` EXIT 0 |
| `2026-12-09` | Kiro | **NOS-P2-06 Aksesibilitas WCAG 2.2:** Buat hook `frontend/src/hooks/useFocusTrap.ts`; pasang skip-to-content link di `AppShell.tsx`; tambah `aria-label` drawer mobile + `useFocusTrap` di `TriPanelWorkspace.tsx`, `Dialog.tsx`, `CommandPalette.tsx`, `SettingsModal.tsx`; perbaiki review finding B-01 (drawer kiri/kanan `TriPanelWorkspace`, close button `44×44px`). | `bash scripts/verify_nos.sh` EXIT 0 (12 suite, 275+ assertion) |
| `2026-12-09` | Kiro | **NOS-P2-09 Vitest + ESLint Frontend:** Tambah `vitest@2.1.9`, `@testing-library/react@16`, `@testing-library/jest-dom@6.6.3`, `jsdom@25`, `eslint@9.14`, `@typescript-eslint` plugin/parser `@8.14`, `eslint-plugin-react-hooks@5`, `eslint-plugin-react-refresh@0.4.14` ke `devDependencies`; buat `vitest.config.ts`, `tsconfig.test.json`, `src/test-setup.ts`, `eslint.config.js`; tulis 3 test file: `sanitize.test.ts` (5 assertion), `Button.test.tsx` (4 assertion), `SaasLandingPage.test.tsx` (3 assertion); tambah gate `[6/7]` vitest dan `[7/7]` ESLint ke `scripts/verify_nos.sh`; perbarui `.github/workflows/ci.yml` dengan 2 step baru. | `bash scripts/verify_nos.sh` EXIT 0 (7 gates, 12 frontend tests, 0 ESLint errors) |
| `2026-12-09` | Kiro | **NOS-P2-01 Hapus Dead Code Frontend cbt_v2:** Investigasi read-only membuktikan tidak ada import aktif ke `frontend/src/features/cbt_v2/` dari `App.tsx`, router, atau komponen lain. Hapus 7 file via `git rm -r frontend/src/features/cbt_v2/` (`BankSoalManager.tsx`, `CbtV2Page.tsx`, `QuestionEditorV2.tsx`, `api-client.ts`, `hooks.ts`, `index.ts`, `types.ts`). `tests/cbt_v2/Cbt_question_model_test.php` tetap ada dan lulus. | `npm run build` EXIT 0 (1852 modul, 0 error); `verify_nos.sh` EXIT 0 (7 gates, 12 PHP suites, 12 frontend tests) |
| `2026-12-09` | Kiro | **NOS-P2-03 Upgrade Skema GTK + Gtk_standards_service:** Buat `Gtk_schema.php` dengan 3 metode idempoten: `applyGtkColumnsWithPdo` (tambah 9 kolom EMIS/Dapodik ke `master_guru` — nik, gelar_depan, gelar_belakang, status_kepegawaian, bidang_studi_sertifikasi, no_sk_terakhir, tmt_sk, tanggal_lahir, pendidikan_terakhir), `applyNsmColumnWithPdo` (tambah `nsm VARCHAR(12)` ke `setting`), `applySdmPegawaiProfilColumnsWithPdo` (tidak di-register sbg step). Buat `Gtk_standards_service.php` dengan `mapToEmisPtk`, `mapToDapodikPtk`, `validateNsm`, `validateNuptk`, `sanitizeIdentifier` (filter TMP* per ADR-014). Daftarkan 2 step di `Tenant_migration_runner`: `20261209_gtk_master_guru_columns`, `20261209_gtk_setting_nsm`. Tambah `tests/test_gtk_standards_service.php` (36 assertion pure-CLI). Tambah suite ke `verify_nos.sh` (13 suite total). | `bash scripts/verify_nos.sh` EXIT 0 (13 suite, 311+ assertion) |
| `2026-12-09` | Kiro | **NOS-P2-07 Drift Dokumentasi + Exception Handler:** Hapus semua klaim `WHERE school_id = ?` yang salah dari `PHASE1_INTEGRATION_IMPLEMENTATION.md` — ganti dengan penjelasan arsitektur DB-per-Tenant yang benar (NOS_TENANT_DB, Saas_bootstrap.php). Tambah `handleException()` ke `Api_v1_controller_trait.php`: duck-types domain exceptions via `httpStatus()+errorCode()`, log 500 via `log_message()`, tidak mengubah signature `sendSuccess`/`sendError`. Buat `tests/test_step08_exception_handler_trait.php` (15 assertion pure-CLI). Daftarkan suite ke `verify_nos.sh` (14 suite total). | `bash scripts/verify_nos.sh` EXIT 0 (14 suite, 326+ assertion) |
| `2026-12-09` | Kiro (wf-coder STEP-10) | **NOS-P3-01 Preset Modul Good/Better/Best + NOS-P3-02 Yayasan Executive Rollup:** A) `Saas_backoffice_service`: tambah `getModulePresets()` (3 tier dari `schoolModuleCatalog()` tanpa hardcode harga), `applyModulePreset()` (merge preset ke existing flags, tidak sentuh kolom harga). `Api_v1_saasowner`: endpoint `modulePresets`, `applyModulePreset`. Routes: `GET module-presets`, `POST packages/{id}/apply-preset`. Frontend: `ModulePresetSelector` dengan `ConfirmDialog`, warning harga tidak berubah, min-h-44px ARIA, di atas `ModuleFlagsEditor`. B) `Saas_backoffice_service`: `ensureYayasanGroupSchema()` (schema v15: kolom `yayasan_id` + tabel `saas_yayasan_groups`), `listYayasanGroups()`, `upsertYayasanGroup()`, `assignTenantToYayasan()`, `getYayasanRollup()` (query unit per unit via PDO terpisah, unreachable→skip). `Api_v1_saasowner`: 4 endpoint yayasan, all owner-only. Routes 4 route. Frontend: tab `YayasanRollupPanel` (owner-only), daftar grup, assign dropdown dengan ConfirmDialog, rollup table dengan unreachable badge, aggregate tfoot. 2 test file baru: `test_saas_module_presets.php` (15 assertion), `test_saas_yayasan_rollup.php` (14 assertion). `verify_nos.sh` diperluas ke 16 suite. | `bash scripts/verify_nos.sh` EXIT 0 (16 suite, 355+ assertion, tsc clean, vite build PASS, 0 lint errors) |
| `2026-12-10` | Kiro (wf-docs STEP-10) | **Review APPROVED + Dokumentasi Final STEP-10:** Review `APPROVED` tanpa temuan. Tidak ada perubahan kode. Update `EXECUTION_STATE.md` (STEP-10 final, semua 10 step selesai, NEXT_UP kosong). Update `NOS_MASTER_IMPROVEMENT_ASSESSMENT.md` (NOS-P3-01 & P3-02 → ✅ Done). Update `ARCHITECTURAL_DECISIONS.md` (tambah ADR-024 preset modul Good/Better/Best, ADR-025 Yayasan Rollup query strategy). **Semua 10 step selesai. Baseline terverifikasi.** | `bash scripts/verify_nos.sh` EXIT 0 (16 suite, 355+ assertion) |
| `2026-12-11` | Copilot | **STEP-12 / NOS-P2-11 QA Evidence Guardrails:** Selaraskan instruksi lintas agen; bedakan gerbang kode dari E2E; runner menandai tes DB yang dilewati sebagai `BLOCKED` (exit 77); helper menolak target DB tanpa prefix terisolasi dan tidak mengambil nama DB dari `.env`; tambah regresi keselamatan DB (16 assertion). | Semua gate `verify_nos.sh` pada snapshot terisolasi (tracked baseline + perubahan guardrail dan file WF-07 yang dibutuhkan suite) EXIT 0: 752 file PHP lint, 20 suite CLI lulus, 12 Vitest lulus, build Vite dan ESLint (0 error; 76 warning). Browser E2E/integrasi DB tidak termasuk dan tetap belum dijalankan. |

### 5a. Android Workstream Log

> **Catatan Penomoran:** Workstream Android menggunakan ID `WF-0x` yang merujuk ke `NOS_ANDROID_MASTER_SPEC.md`. Perhatikan bahwa di tabel WF-02 NEXT_UP (Bagian 7 dokumen ini), "WF-03" mengacu pada backend step "build trigger, status polling, download URL". Langkah Android skeleton di bawah disebut "WF-03" sesuai instruksi workflow step yang menjalankannya — agar tidak membingungkan agent berikutnya, langkah backend tetap disebut **WF-02-S2 (Backend: build trigger)** di tabel NEXT_UP Bagian 7, sedangkan skeleton ini adalah **Android Skeleton Step (WF-03)** di log ini.

| Tanggal | Workstream | Ringkasan Pencapaian | Verifikasi |
|---|---|---|---|
| `2026-12-10` | WF-03 / Android Skeleton (Kiro wf-coder) | **Android Project Skeleton + Branding Pipeline:** Buat `android/` multi-module dari nol: `settings.gradle.kts`, `build.gradle.kts` root, `gradle.properties`, `gradle/libs.versions.toml`, `buildSrc/src/main/kotlin/TenantConfig.kt` (zero hardcode domain/tenant), `:core` module (ApiClient, AuthInterceptor, TokenManager, AuthRepository, BrandingModel, BrandingRepository, NosTheme, Color), 3 app modules (`:app-siswa`, `:app-guru`, `:app-orangtua`) masing-masing dengan build.gradle.kts tenant-driven + AndroidManifest.xml + MainActivity.kt branding-aware. Buat `.github/workflows/android-build.yml` (manual dispatch, 7 input, 3 Gradle build steps, R2 upload, NOS callback, keystore cleanup). Buat `.github/scripts/upload_apk_to_r2.py` (boto3 S3 → R2). Update `docs/NOS_ANDROID_MASTER_SPEC.md` (versi 2.1, status skeleton selesai, tambah §15 GitHub Secrets). Gradle build TIDAK dijalankan — tidak ada Android SDK di server ini. File berubah: 24 file baru di `android/`, 2 file baru di `.github/`, update 2 `docs/`. | `bash scripts/verify_nos.sh` EXIT 0 (7 gates, 16 PHP suites, 12 frontend tests, 355+ assertion) — PHP/frontend baseline tetap hijau |
| `2026-12-10` | WF-03 Review Fixes (Kiro wf-coder) | **Perbaikan 6 temuan review:** (1) Tambah `hilt-compiler` ke `libs.versions.toml`, ganti `kapt(libs.hilt.android)` → `kapt(libs.hilt.compiler)` di 4 modul (build-breaking fix). (2) Ganti nama APK di upload script dari `app-{role}-release.apk` ke `nos-{role}-{tenant_code}-{version}.apk` sesuai spec §8.1. (3) Tambah `continue-on-error: true` ke step `Notify NOS Backend` di workflow. (4) Gate `HttpLoggingInterceptor` pada parameter `debug: Boolean` (default `false`) — release builds default ke `Level.NONE`. (5) Ganti `MasterKeys.getOrCreate()` yang deprecated dengan `MasterKey.Builder(context).setKeyScheme(AES256_GCM).build()` + `EncryptedSharedPreferences.Builder` API. (6) Tambah catatan penomoran WF di §5a untuk mencegah konflik agent. | `bash scripts/verify_nos.sh` EXIT 0 — PHP/frontend baseline tetap hijau (Gradle TIDAK dijalankan — tidak ada Android SDK) |
| `2026-12-10` | WF-05 / Android UI Screens (Kiro wf-coder) | **Android UI Screens — SplashScreen, LoginScreen, ErrorScreen + 3 app NavHosts + Room DB Foundation + Unit Tests:** Tambah deps ke `libs.versions.toml` (navigation-compose, lifecycle-viewmodel-compose, datastore-preferences, mockk, coroutines-test) + update `core/build.gradle.kts` (room-compiler kapt, test deps). Buat `:core` shared UI: `UiState.kt`, `SplashViewModel.kt`, `SplashScreen.kt`, `LoginViewModel.kt`, `LoginScreen.kt`, `ErrorScreen.kt`. Buat `:core` navigation: `NavRoutes.kt`, `AuthGuard.kt`. Buat `:core` DB: `OfflineSyncEntity.kt`, `OfflineSyncDao.kt`, `NosDatabase.kt`. Update `TokenManager.kt` (tambah `saveToken`, `isTokenValid`, `getRole`, `getExpiresAt`, `clearTokens` lengkap). Update `AuthRepository.kt` (pakai `saveToken` baru). App-siswa screens: `SiswaCacheStore.kt`, `SiswaDashboardViewModel.kt`, `SiswaDashboardScreen.kt`, `SiswaAttendanceViewModel.kt`, `SiswaAttendanceScreen.kt`, `SiswaScheduleViewModel.kt`, `SiswaScheduleScreen.kt`, `SiswaNavHost.kt`. App-guru screens: `GuruCacheStore.kt`, `GuruDashboardViewModel.kt`, `GuruDashboardScreen.kt`, `RadarKbmViewModel.kt`, `RadarKbmScreen.kt`, `ScanGerbangViewModel.kt`, `ScanGerbangScreen.kt`, `GuruNavHost.kt`. App-orangtua screens: `OrangtuaCacheStore.kt`, `OrangtuaDashboardViewModel.kt`, `OrangtuaDashboardScreen.kt`, `OrangtuaFinanceViewModel.kt`, `OrangtuaFinanceScreen.kt`, `IzinViewModel.kt`, `IzinScreen.kt`, `OrangtuaNavHost.kt`. Unit tests: `TokenManagerTest.kt` (4 cases), `BrandingRepositoryTest.kt` (3 cases), `LoginViewModelTest.kt` (3 cases). Gradle TIDAK dijalankan — tidak ada Android SDK di server ini. | `bash scripts/verify_nos.sh` EXIT 0 — PHP/frontend baseline tetap hijau |
| `2026-12-10` | WF-06 / Android Branding (Kiro wf-coder) | **WF-06 Tenant Branding & Package Generation:** Created `Android_tenant_config_service.php` with `normalizePackageSegment`, `generateApplicationId`, `validateTenantBrandingForBuild`, `getBuildConfig`. Added `triggerAndroidBuild` (POST, owner auth, 409 guard, GH Actions trigger via NOS_GH_PAT_ANDROID_BUILD, audit log) and `androidBuildStatus` (GET, owner auth, pre-signed R2 URL TTL 900s) to `Api_v1_saasowner.php`. Added `androidBuildCallback` (HMAC-SHA256 `NOS_CALLBACK_SECRET`) to `Api_v1_public.php`. Added `applicationId(role)` to `TenantConfig.kt` and wired to 3 `build.gradle.kts`. Dynamic `resValue app_name` with per-role defaults. Updated `upload_apk_to_r2.py` (correct R2 path, stdout URL lines, exit 1 on failure). `tests/test_android_wf06_tenant_config.php` with ≥20 assertions. | `bash scripts/verify_nos.sh` EXIT 0 |
| `2026-12-11` | WF-08 / Android Storage & Security (Kiro wf-coder) | **WF-08 Signing, Artifact Storage & Download Security (DONE):** Created `R2_storage_service.php` (AWS SigV4 pre-signed URL generation, `validateObjectKey` strict regex preventing path traversal, `getDownloadUrls` for all 3 roles, `isConfigured` env check). Updated `androidBuildStatus` in `Api_v1_saasowner.php` to use `R2_storage_service` with `download_expires_at` timestamp; removed inline `generateR2PresignedUrl` private method from controller. Added `listExpiredBuilds(retentionDays=90)` and `markArtifactDeleted(kodeTenant, versionName)` to `Android_build_job_service.php`. Added `artifact_deleted` to ENUM definition. Updated `upload_apk_to_r2.py` with SHA-256 checksum computation + `APK_SHA256_{ROLE}=` stdout output, `head_object` post-upload verification, and retry with exponential backoff (3 attempts). Updated `androidBuildCallback` in `Api_v1_public.php` to extract and validate `apk_sha256_*` fields (64 lowercase hex chars) and store them. Added `apk_sha256_siswa/guru/orangtua VARCHAR(64) NULL` columns to `Android_build_schema.php`. Bumped `ensureAndroidBuildSchema` to schema v17. Created `tests/test_android_wf08_storage.php` (40 assertions). | `bash scripts/verify_nos.sh` EXIT 0 (22 suites, 40 WF-08 assertions, 776 PHP files lint, 12 Vitest tests, ESLint 0 errors/76 warnings). Browser E2E and DB integration not run. |

## 6. Dokumen Referensi Wajib Sebelum Mengerjakan Apapun

Setiap agent di IDE manapun **wajib membaca ketiga dokumen ini** sebelum mulai:

| Dokumen | Tujuan |
|---|---|
| `docs/EXECUTION_STATE.md` (file ini) | Posisi `NEXT_UP` saat ini & baseline terverifikasi |
| `docs/ARCHITECTURAL_DECISIONS.md` | Keputusan final yang **tidak boleh diubah** tanpa otorisasi Founder |
| `.kiro/steering/skill-activation-protocol.md` | Skill wajib per fase & tipe pekerjaan |

> **Urutan baca:** `EXECUTION_STATE.md` → `ARCHITECTURAL_DECISIONS.md` → aktivasi skill sesuai tipe step → baru mulai.

---

## 7. Prompt Estafet Siap Pakai (Copy-Paste saat Ganti IDE)

### Untuk VS Code GitHub Copilot (Agent Mode)
```text
Baca AGENTS.md, docs/EXECUTION_STATE.md, docs/ARCHITECTURAL_DECISIONS.md, dan docs/SAAS_MASTER_CONTEXT.md terlebih dahulu.
Kerjakan TEPAT SATU langkah NEXT_UP di docs/EXECUTION_STATE.md (jangan mengerjakan item OPS/FOUNDER-GATED).
Aktifkan skill yang sesuai tipe step dari .kiro/steering/skill-activation-protocol.md sebelum mulai.
Ikuti semua invarian DB-per-tenant (NOS_TENANT_DB, BUKAN WHERE school_id), RBAC/SoD UU PDP, dan zero hardcoded pricing/domain.
Tambahkan regression test untuk perubahanmu, jalankan `bash scripts/verify_nos.sh` sampai EXIT 0 (maksimal 2 percobaan per error; jika masih buntu catat di bagian BLOCKED lalu berhenti bersih), kemudian perbarui docs/EXECUTION_STATE.md dan docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md.
```

### Untuk Kiro IDE
```text
Baca docs/EXECUTION_STATE.md, docs/ARCHITECTURAL_DECISIONS.md, dan AGENTS.md.
Ambil TEPAT SATU langkah NEXT_UP dari docs/EXECUTION_STATE.md.
Aktifkan skill yang sesuai tipe step dari .kiro/steering/skill-activation-protocol.md sebelum mulai.
Implementasikan secara atomik, tambahkan unit/regression test CLI, jalankan `bash scripts/verify_nos.sh` sampai semua gate PASS (EXIT 0), lalu update docs/EXECUTION_STATE.md (pindahkan ke DONE dan majukan NEXT_UP) serta status backlog di docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md dan docs/ARCHITECTURAL_DECISIONS.md jika ada keputusan baru.
```

### Untuk Antigravity / Cursor / Claude Code
```text
Baca docs/EXECUTION_STATE.md, docs/ARCHITECTURAL_DECISIONS.md, AGENTS.md, dan docs/SAAS_MASTER_CONTEXT.md.
Kerjakan TEPAT SATU langkah NEXT_UP. Aktifkan skill dari .kiro/steering/skill-activation-protocol.md sesuai tipe step.
Jangan ubah keputusan yang sudah tercatat di docs/ARCHITECTURAL_DECISIONS.md tanpa otorisasi Founder.
Jalankan `bash scripts/verify_nos.sh` sampai EXIT 0, lalu perbarui docs/EXECUTION_STATE.md, docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md, dan docs/ARCHITECTURAL_DECISIONS.md (jika ada ADR baru).
```

---

## 7. Android Workstream (WF-02) — Separate Stream

> **Workstream ini dipisahkan dari 10 step utama di atas.** WF-02 adalah workstream Android App Factory
> yang berjalan paralel. Jangan campur dengan antrean NEXT_UP utama di bagian 2.

### WF-02 Status

| Step | Workstream ID | Status | Ringkasan | File Diubah | Verifikasi |
|---|---|---|---|---|---|
| **WF-02-S1** | Android Backend Foundation | ✅ **DONE** | Migrasi branding (`Android_branding_schema`) + build tracking (`Android_build_schema`) + auth token (`Mobile_auth_schema`) di tenant & master DB; endpoint `GET /api/v1/public/branding`; controller `Api_v1_auth` + `Mobile_auth_service`; 36 assertion baru (17 suite total). | `application/libraries/Android_branding_schema.php`, `application/libraries/Android_build_schema.php`, `application/libraries/Mobile_auth_schema.php`, `application/libraries/Mobile_auth_service.php`, `application/controllers/Api_v1_auth.php`, `application/controllers/Api_v1_public.php` (+brandingV1), `application/libraries/Tenant_migration_runner.php`, `application/libraries/Saas_backoffice_service.php`, `application/config/routes.php`, `tests/test_android_wf02_backend.php`, `scripts/verify_nos.sh` | ✅ `bash scripts/verify_nos.sh` EXIT 0 (17 suite, 391+ assertions) |

### WF-02 NEXT_UP

| Step | Status | Prasyarat |
|---|---|---|
| **WF-03** (Android Skeleton + CI Pipeline) | ✅ **DONE** | WF-02-S1 |
| **WF-04** (Mobile API Contract — FCM, Bearer auth, guru jadwal, radar KBM) | ✅ **DONE** | WF-03 |
| **WF-05** (Android UI Screens — login, dashboard per role) | ✅ **DONE** | WF-04 |
| **WF-06** (Tenant Branding & Package Generation) | ✅ DONE | WF-05 |
| **WF-07** (Build Worker & Job Orchestration) | ✅ DONE | WF-06 |
| **WF-08** (Signing & Artifact Storage) | ✅ DONE | WF-07 |
| **WF-09** (Owner Cockpit Integration) | PROPOSED | WF-08 |
| **WF-10** (End-to-End Verification) | PROPOSED | WF-09 |
| **WF-05** (Android project setup: Kotlin + Compose + Material 3) | PROPOSED | WF-02-S1 selesai ✅ |
| **WF-06** (CI: GitHub Actions `android-build.yml`) | BLOCKED (OPS/FOUNDER-GATED) | R2 creds + GitHub PAT |
