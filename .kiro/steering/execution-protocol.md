---
inclusion: always
---

# NOS — Kiro Execution Protocol, 6-Specialist Lens & Anti-Stuck Standard

> **Otoritas Utama:** File ini menyelaraskan Kiro IDE 100% dengan [AGENTS.md](../../AGENTS.md), [docs/EXECUTION_STATE.md](../../docs/EXECUTION_STATE.md), dan [docs/SAAS_MASTER_CONTEXT.md](../../docs/SAAS_MASTER_CONTEXT.md). Jika ada informasi lama di file steering lain yang bertentangan, **file ini dan `AGENTS.md` yang menang**.

## 1. Invarian Teknis Kritis NOS
- **Arsitektur Multi-Tenant = DB-per-Tenant:** Tenant di-resolve dari `HTTP_HOST` via `application/core/Saas_bootstrap.php` ke `NOS_TENANT_DB` (`nos_t_*`), dan registry pusat di `nos_saas_master`. **DILARANG** mengarang `WHERE school_id = ?` pada tabel tenant standar, **DILARANG** mempercayai `tenant_id`/`db_name` dari klien, dan **DILARANG** query lintas-DB (`rdm_db.e_siswa`).
- **Strangler Fig:** Dilarang mengedit 53 controller legacy terobfuskasi `goto`. Fitur modern hanya di `Api_v1_*.php` + `libraries/*_service.php` + `libraries/*_authorization.php` + route eksplisit di `routes.php`.
- **Harga & Domain 100% Dinamis:** Harga paket, promo terjadwal/kode voucher (`?promo=KODE`), dan paket harga spesial privat (`is_public = 0`) dikelola dari `nos_saas_master.saas_packages` via `Saas_backoffice_service::evaluatePackagePricing()` & `publicCatalog()`. Semua domain/URL hanya dari `.env` (0 literal domain sementara/hardcoded).
- **Keamanan & UU PDP:** SoD Admin TI vs BK/TPPK (`403 SOD_VIOLATION`), `Pdp_crypto` `enc:v2:`, `DOMPurify` pada HTML sink, fail-closed `wa_bridge` & `Api.php`, jangan sentuh `/var/www/garuda-cbt`, jangan restart daemon bersama, jangan mutasi live DB `nos_t_demo`.

## 2. Lensa 6 Spesialis Wajib (Ringkas)
Setiap implementasi wajib lulus pemeriksaan 6 sudut pandang:
1. **Reverse Engineering:** Baca kode, skema, route, dan caller aktual sebelum mengedit (`OBSERVED`, bukan asumsi).
2. **Business Domain:** Jaga pemisahan kanonis `ppdb_peserta` vs `master_siswa`, lock Rapor, jadwal KBM 6 hari, tagihan siswa aktif, dan standar EMIS/Dapodik/RDM.
3. **Inclusive UX (WCAG 2.2):** Validasi Zod inline, `ConfirmDialog` untuk aksi berisiko, target sentuh mobile `>=44px`, navigasi tanpa pogo-sticking.
4. **Security & Governance:** RBAC/SoD server-side, isolasi tenant & file privat (`storage/tenants/`), tanpa kebocoran secret/kode promo, audit trail.
5. **Quality & Regression:** Wajib tambah assertion test CLI + lulus `bash scripts/verify_nos.sh` (`EXIT 0`).
6. **Product & Commercial:** Harga/promo dinamis, nol klaim SLA/marketing yang dikarang.

### 2.1 Gerbang Bukti Pengujian (Wajib)
- `verify_nos.sh` adalah gerbang kode/CLI/frontend, **bukan** bukti browser E2E atau integrasi DB. EXIT 0 hanya berlaku pada tes yang benar-benar dijalankan.
- Istilah E2E hanya untuk alur UI/browser → API → otorisasi/logika bisnis → hasil tersimpan/terlihat kembali di UI. SQL langsung, mock, build, dan unit test tidak boleh dilabeli E2E.
- Laporkan `PASS WITH EVIDENCE`, `FAIL`, `BLOCKED`, dan `NOT RUN` secara terpisah. Satu tes wajib yang dilewati membuat keseluruhan hasil parsial/blocked, bukan “semua lulus”.
- Catat commit, lingkungan nonrahasia, perintah, jumlah tes pass/fail/skip, dan bukti yang dapat ditelusuri. Jangan pernah menyembunyikan skip dalam klaim “0 error”.
- Tes DB hanya dengan `NOS_TEST_DB` eksplisit pada proses, bernama `nos_test_*` atau `nos_ci_*`, melalui `tests/helpers/test_db_helper.php`. Nama DB dari `.env`, database tenant/demo, staging, master, dan database sistem dilarang untuk skrip tes. Tidak ada override.
- Deploy, migrasi, restart layanan, perubahan data, pembayaran, dan notifikasi nyata memerlukan persetujuan eksplisit. Jika keamanan atau cakupan tes tidak dapat dibuktikan, berhenti dan laporkan `BLOCKED`.

## 3. Protokol Maju Bertahap (6-Step Anti-Stuck Loop)
1. **Orient:** Baca `docs/EXECUTION_STATE.md`. Ambil **TEPAT 1** langkah `NEXT_UP` berstatus `READY`. Abaikan antrean `OPS / FOUNDER-GATED`.
2. **Inspect:** Baca file target & test terkait secara read-only sebelum mengedit.
3. **Implement:** Edit minimal, bersih, sesuai invarian, dan tambahkan automated test di `tests/`.
4. **Verify:** Jalankan `bash /var/www/nos/scripts/verify_nos.sh` (`--quick` saat iterasi backend, penuh sebelum selesai), lalu laporkan cakupan sebenarnya; EXIT 0 tidak menyatakan E2E atau kesiapan rilis.
5. **Circuit Breaker (Maksimal 2 Percobaan):** Jika error yang sama gagal setelah 2 percobaan, **BERHENTI** mengulang. Kembalikan perubahan parsial jika test merah, catat detail error & hipotesis di bagian `BLOCKED` pada `docs/EXECUTION_STATE.md`, lalu lanjut ke langkah `READY` berikutnya atau lapor Founder.
6. **Checkpoint:** Setelah `verify_nos.sh` lulus `EXIT 0`, catat di `DONE` pada `docs/EXECUTION_STATE.md`, majukan `NEXT_UP`, dan perbarui status ringkas di `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md`.
