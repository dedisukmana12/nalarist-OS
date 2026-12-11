# NOS (Nalarist OS) — Universal Cross-IDE Agent Constitution (`AGENTS.md`)

> **Berlaku untuk seluruh AI Agent & IDE:** Antigravity, VS Code GitHub Copilot, Kiro, Cursor, Claude Code, Codex.
> **Single Source of Truth:** Baca file ini + `docs/EXECUTION_STATE.md` + `docs/SAAS_MASTER_CONTEXT.md` + `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md` sebelum menulis kode.
> **Fokus Utama:** *Working software* yang aman, teruji, dan maju bertahap—bukan produksi dokumen panjang.

---

## 1. Golden Rules & Invarian Mutlak (Dilarang Dilanggar)

1. **Lingkungan & Infrastruktur Bersama:**
   - **DILARANG** membaca/mengubah `/var/www/garuda-cbt` atau Nginx host lain.
   - **DILARANG** me-restart daemon bersama (`nginx`, `php8.1-fpm`, `mariadb`) tanpa otorisasi eksplisit Founder.
   - **DILARANG** memutasi DB live/demo (`nos_t_demo`, `nos_staging`, `nos_saas_master`) lewat skrip uji; test E2E DB hanya dijalankan bila `NOS_TEST_DB` terisolasi tersedia.
2. **Isolasi Multi-Tenant (DB-per-Tenant — BUKAN `WHERE school_id`):**
   - Arsitektur NOS adalah **1 codebase, 1 database per sekolah (`nos_t_*`)** yang di-resolve otomatis dari `HTTP_HOST` oleh `application/core/Saas_bootstrap.php` ke konstanta `NOS_TENANT_DB` (dan `nos_saas_master` untuk backoffice/owner).
   - **DILARANG** mengarang kolom `WHERE school_id = ?` pada tabel tenant standar (`master_siswa`, `rapor`, `keuangan`, dll.) — cek skema aktual terlebih dulu.
   - **DILARANG** mempercayai `tenant_id` atau `db_name` dari input klien, dan **DILARANG** query lintas-DB (seperti `rdm_db.e_siswa`).
   - File privat (PPDB/keuangan) wajib disimpan & dilayani melalui jalur terisolasi per tenant (`storage/tenants/`, `Public_security::resolvePpdbPath()`, `Api_v1_public::ppdbFile()`).
3. **Strangler Fig Pattern (Backend CI3 + PHP 8.1):**
   - **DILARANG** mengedit 53 controller legacy terobfuskasi `goto` (daftar di `AGENT_HANDOFF_GUIDE.md`). Matikan permukaan legacy melalui `application/config/routes.php` → `api_v1_public/legacyBlocked`.
   - Semua fitur modern wajib ditaruh di `application/controllers/Api_v1_*.php` (`use Api_v1_controller_trait;`), logika bisnis di `application/libraries/*_service.php`, otorisasi di `application/libraries/*_authorization.php`, dan didaftarkan eksplisit di `application/config/routes.php`.
4. **Invarian Domain Pendidikan & Komersial:**
   - **PPDB vs Master Siswa:** Pendaftaran (`ppdb_peserta`) **tidak boleh** membuat record `master_siswa` sebelum promosi terverifikasi lewat `Ppdb_governance_service` (`lulus`, `lunas/gratis`, `daftar_ulang=selesai`, `confirm_promotion=true`, `FOR UPDATE`). Setelah `id_siswa_migrasi IS NOT NULL`, mutasi seleksi/bayar/berkas harus diblokir.
   - **Akademik & Keuangan:** Rapor wajib mematuhi kunci (`nilai_dikunci`) & `assertMapelClass()`; Presensi KBM mendukung 6 hari sekolah (Senin–Sabtu); tagihan SPP hanya untuk siswa aktif (`status = 1`) dengan `periode_type`/`periode_ym` terstruktur; NISN sintetis `TMP*` tidak boleh bocor ke ekspor resmi Dapodik/EMIS.
   - **Harga 100% Dinamis (Zero Hardcode):** Semua harga paket, promo publik/voucher (`?promo=KODE`, `promo_start_at`–`promo_end_at`), dan paket spesial privat (`is_public = 0`) dikelola dari `nos_saas_master.saas_packages` via `Saas_backoffice_service::evaluatePackagePricing()` & `publicCatalog()`. **DILARANG** meng-hardcode nominal paket atau slug paket di view/SPA, dan **DILARANG** menimpa perubahan harga Owner saat migrasi skema.
   - **Domain 100% dari `.env`:** Gunakan `NOS_PLATFORM_URL`, `NOS_SAAS_BASE_DOMAIN`, `NOS_LANDING_DOMAIN`, `NOS_DEMO_URL`, `NOS_OWNER_DOMAIN`. **DILARANG** menuliskan literal domain sementara di kode/template/dokumen.
5. **Keamanan & Kepatuhan UU PDP:**
   - **Separation of Duties (SoD):** Admin TI dilarang mengakses catatan rahasia BK/TPPK (`403 SOD_VIOLATION` di `Bk_authorization.php` & `Api_v1_users.php`).
   - **Secrets & Kriptografi:** Semua key hanya dari `.env` (`NOS_APP_ENCRYPTION_KEY`, `NOS_PDP_ENCRYPTION_KEY` via `Pdp_crypto` `enc:v2:`, `NOS_IMPERSONATION_HMAC_SECRET`, `NOS_WA_BRIDGE_SECRET`). Jangan commit `.env`.
   - **XSS & Auth:** Setiap HTML sink di React wajib disanitasi via `frontend/src/lib/sanitize.ts` (`DOMPurify`); `wa_bridge/server.js` dan `Api.php` wajib fail-closed.
6. **Frontend SPA (`frontend/` → `app/`):**
   - Jangan edit `/var/www/nos/app/` secara manual—edit hanya di `/var/www/nos/frontend/src/`, lalu rebuild lewat `npm --prefix /var/www/nos/frontend run build`.

---

## 2. Lensa 6 Spesialis (Standar Kualitas Wajib di Setiap Tugas)

Sebelum dan sesudah mengedit kode, evaluasi perubahan melalui 6 lensa berikut:
1. **Reverse Engineering & Dampak:** Baca kode, skema, route, dan caller aktual sebelum mengubah; pisahkan fakta `OBSERVED` dari asumsi; petakan blast radius.
2. **Domain & Proses Bisnis:** Pastikan aturan bisnis, transisi status, edge case, concurrency (`FOR UPDATE`), dan kepatuhan EMIS/Dapodik/RDM tidak terlanggar.
3. **UX Inklusif & WCAG 2.2:** Alur ringkas, validasi inline Zod jelas, `ConfirmDialog` untuk aksi destruktif/final, target sentuh mobile `>=44px`, label/kontras/aksesibilitas keyboard rapi.
4. **Keamanan SaaS & UU PDP:** Enforcement RBAC/SoD di sisi server, validasi input ketat, isolasi tenant 100%, tidak membocorkan data privat/kode promo rahasia di API publik/mitra, audit log tercatat.
5. **Kualitas & Regresi:** Tambahkan atau perbarui automated test untuk setiap perubahan; **dilarang** menyatakan `PASS` tanpa menjalankan gerbang verifikasi aktual.
6. **Produk & Komersial:** Semua harga/promo/paket fleksibel dari DB, nol klaim SLA/marketing yang dikarang, selaras dengan keputusan Founder di `docs/SAAS_MASTER_CONTEXT.md`.

## 2.1 Gerbang Bukti & Keselamatan Pengujian (WAJIB SEMUA AGEN)

Aturan ini berlaku untuk seluruh agen dan IDE. Instruksi khusus agen tidak boleh melemahkan aturan ini.

1. **Status tes harus tepat:**
   - `PASS WITH EVIDENCE`: tes benar-benar dijalankan dan hasil aktual sesuai ekspektasi.
   - `FAIL`: tes dijalankan dan gagal.
   - `BLOCKED`: prasyarat tidak tersedia atau tes dilewati.
   - `NOT RUN`: tes belum dijalankan.
   - Jika ada tes wajib yang `BLOCKED`, hasil keseluruhan **bukan** `PASS` dan tidak boleh disebut siap rilis.
2. **Jangan menyamakan exit code dengan cakupan:** `EXIT 0`, build hijau, lint, tes unit, atau `verify_nos.sh` hanya membuktikan pemeriksaan yang benar-benar tercantum dan dijalankan. `verify_nos.sh` bukan browser E2E atau tes integrasi DB.
3. **Definisi E2E:** Klaim browser E2E hanya boleh dibuat setelah alur aktual pengguna dijalankan melalui UI/browser hingga API, otorisasi/logika bisnis, penyimpanan atau hasil eksternal yang sesuai, lalu hasilnya terlihat kembali di UI. Tes unit, mock, inspeksi kode, atau manipulasi SQL langsung bukan E2E.
4. **Bukti wajib untuk setiap laporan tes:** catat commit, lingkungan (tanpa secret), perintah, tes yang dijalankan, jumlah lulus/gagal/dilewati, serta log/screenshot yang relevan. Tes yang dilewati wajib disebut `BLOCKED`; jangan menyembunyikannya dalam ringkasan “0 error”.
5. **DB dan efek samping:** tes yang menulis data hanya boleh memakai `NOS_TEST_DB` yang diberikan eksplisit pada proses dan bernama dengan prefix `nos_test_` atau `nos_ci_`, melalui `tests/helpers/test_db_helper.php`. Nama DB dari `.env` tidak boleh menjadi target tes. DB `nos_t_*`, `nos_staging`, `nos_saas_master`, dan DB sistem selalu terlarang. **Tidak ada flag override** untuk pengecualian ini. Jika isolasi tidak terbukti, hentikan tes dan laporkan `BLOCKED`.
6. **Aksi nyata wajib persetujuan:** deploy, migrasi/DDL, perubahan data klien, restart layanan, pembayaran, pesan/notifikasi, dan penghapusan data memerlukan persetujuan eksplisit serta lingkungan aman yang sesuai. Jangan pernah meminta kredensial pengguna melalui chat; pengguna memasukkannya langsung pada UI yang berwenang.
7. **Keputusan rilis:** jangan menyatakan `READY` hanya dari gerbang kode. Laporkan sisa risiko, bukti E2E dan human acceptance secara terpisah; tindakan produksi tetap menunggu persetujuan pemilik yang berwenang.

---

## 3. Protokol Maju Bertahap & Anti-Stuck (6-Step Loop)

Agar setiap sesi di IDE mana pun selalu menghasilkan progres nyata tanpa berputar-putar atau meninggalkan kode rusak:

1. **Orient (maks 2 menit):** Baca `docs/EXECUTION_STATE.md`. Ambil **TEPAT 1** langkah `NEXT_UP` berstatus `READY` (jangan campur beberapa item backlog sekaligus dalam 1 giliran).
2. **Inspeksi Read-Only:** Baca file target + test terkait terlebih dahulu untuk memastikan kondisi aktual.
3. **Implementasi Atomik:** Tulis perubahan kode seminimal dan sebersih mungkin + tambahkan assertion test baru di `tests/`.
4. **Verifikasi Gerbang Tunggal:** Jalankan:
   - Iterasi cepat backend: `bash /var/www/nos/scripts/verify_nos.sh --quick`
   - Sebelum menyelesaikan langkah (WAJIB): `bash /var/www/nos/scripts/verify_nos.sh`
5. **Circuit Breaker Anti-Stuck (WAJIB DIPATUHI):**
   - **Aturan Maksimal 2 Percobaan:** Jika error yang sama gagal diperbaiki setelah **2 kali percobaan**, **BERHENTI** menebak/mengulang cara yang sama. Catat pesan error aktual, file yang sudah dicek, dan hipotesis akar masalah pada bagian `BLOCKED` di `docs/EXECUTION_STATE.md`. Jika working tree masih gagal test, kembalikan perubahan parsial agar repo tetap hijau, lalu lanjut ke langkah `READY` berikutnya atau eskalasi ke Founder.
   - **1 Langkah = 1 Checkpoint Hijau:** Jangan pernah memulai langkah baru sebelum langkah saat ini lulus `verify_nos.sh` dan dicatat di `docs/EXECUTION_STATE.md`.
   - **Pisahkan Pekerjaan Ops/Founder:** Jangan mencoba menjalankan item berstatus `OPS / FOUNDER-GATED` (DNS/VPS/migrasi produksi/kredensial merchant) pada sesi coding biasa.
6. **Checkpoint & Handover:** Perbarui `docs/EXECUTION_STATE.md` (pindahkan langkah ke `Completed Log` beserta file berubah & jumlah assertion, lalu naikkan `NEXT_UP` ke langkah `READY` berikutnya) dan perbarui status ringkas di `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md`.

---

## 4. Perintah Verifikasi & Peta File Kunci

| Kebutuhan | Path / Perintah |
|---|---|
| Gerbang kode (Lint + JS + Domain Guard + CLI Suites + Vite + Frontend Tests; bukan E2E) | `bash /var/www/nos/scripts/verify_nos.sh` |
| Verifikasi cepat backend saja (tanpa Vite build) | `bash /var/www/nos/scripts/verify_nos.sh --quick` |
| Papan progres & antrean langkah (`NEXT_UP`) | `docs/EXECUTION_STATE.md` |
| Keputusan arsitektur & bisnis Founder | `docs/SAAS_MASTER_CONTEXT.md` |
| Backlog master & status P0–P3 | `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md` |
| Lampiran daftar 53 controller legacy terobfuskasi | `AGENT_HANDOFF_GUIDE.md` |

---

## 5. Prompt Estafet Standar (Saat Pindah ke VS Code Copilot / Kiro)

```text
Baca `AGENTS.md`, `docs/EXECUTION_STATE.md`, dan `docs/SAAS_MASTER_CONTEXT.md`.
Kerjakan TEPAT SATU langkah `NEXT_UP` di `docs/EXECUTION_STATE.md` sesuai protokol 6-step Anti-Stuck.
Ikuti semua invarian DB-per-tenant, RBAC/SoD UU PDP, zero hardcoded pricing/domain, dan tambahkan test regresi.
Setelah selesai, jalankan `bash /var/www/nos/scripts/verify_nos.sh`, laporkan cakupan dan tes yang `BLOCKED` secara eksplisit (EXIT 0 bukan bukti E2E), lalu perbarui `docs/EXECUTION_STATE.md` dan status backlog terkait di `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md`.
```
