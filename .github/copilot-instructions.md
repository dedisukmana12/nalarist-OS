# GitHub Copilot Repository Instructions — NOS (Nalarist OS)

Ikuti seluruh aturan otoritatif di [AGENTS.md](../AGENTS.md), [docs/EXECUTION_STATE.md](../docs/EXECUTION_STATE.md), dan [docs/SAAS_MASTER_CONTEXT.md](../docs/SAAS_MASTER_CONTEXT.md).

## 1. Arsitektur & Invarian Wajib
- **Stack:** Backend PHP 8.1 / CodeIgniter 3 (`application/`), Frontend SPA React 18 + TypeScript + Vite 5 + Tailwind v4 (`frontend/src/` -> build ke `app/`), WhatsApp sidecar (`wa_bridge/server.js`).
- **Multi-Tenant = DB-per-Tenant (`NOS_TENANT_DB`):** Tenant di-resolve dari `HTTP_HOST` oleh `application/core/Saas_bootstrap.php` (`nos_saas_master.saas_domains` -> `nos_t_*`). **JANGAN** menambahkan `WHERE school_id = ?` pada tabel tenant standar, **JANGAN** mempercayai `tenant_id`/`db_name` dari input klien, dan **JANGAN** query lintas-DB (mis. `rdm_db.e_siswa`).
- **Strangler Fig:** **DILARANG** mengedit 53 controller legacy terobfuskasi `goto` (lihat `AGENT_HANDOFF_GUIDE.md`). Buat endpoint baru hanya di `application/controllers/Api_v1_*.php` (`use Api_v1_controller_trait;`), logika bisnis di `application/libraries/*_service.php`, otorisasi di `application/libraries/*_authorization.php`, dan daftarkan route eksplisit di `application/config/routes.php`.
- **Keamanan & UU PDP:** Admin TI dilarang mengakses catatan rahasia BK/TPPK (`403 SOD_VIOLATION`); seluruh secret hanya dari `.env` (`NOS_APP_ENCRYPTION_KEY`, `NOS_PDP_ENCRYPTION_KEY`, `NOS_IMPERSONATION_HMAC_SECRET`, `NOS_WA_BRIDGE_SECRET`); semua `dangerouslySetInnerHTML` wajib melalui `frontend/src/lib/sanitize.ts` (`DOMPurify`).
- **Zero Hardcode Harga & Domain:** Harga paket, promo terjadwal/voucher (`?promo=KODE`), dan paket spesial privat (`is_public = 0`) 100% dari `nos_saas_master.saas_packages` via `Saas_backoffice_service::evaluatePackagePricing()` & `publicCatalog()`. Semua URL/domain wajib dibaca dari `.env` (0 literal domain sementara/hardcoded).
- **Batas Sistem:** Jangan sentuh `/var/www/garuda-cbt`, jangan restart `nginx`/`php8.1-fpm`/`mariadb`, dan jangan mutasi DB live `nos_t_demo`.

## Gerbang Bukti Pengujian (Wajib)
- Ikuti bagian **Gerbang Bukti & Keselamatan Pengujian** di `AGENTS.md`; aturan yang sama berlaku untuk semua agen.
- `EXIT 0`, build, lint, tes unit, dan `verify_nos.sh` hanya membuktikan pemeriksaan yang tercantum. Itu bukan bukti browser E2E.
- Klaim E2E `PASS` memerlukan alur UI/browser → API/logika bisnis → hasil tersimpan/terlihat kembali, dengan bukti aktual. SQL langsung, mock, atau source inspection bukan E2E.
- Bila ada prasyarat atau tes yang dilewati, tandai `BLOCKED`; jangan meringkasnya sebagai “0 error” atau “semua lulus”.
- Tes penulisan DB hanya di `NOS_TEST_DB` eksplisit dengan prefix `nos_test_`/`nos_ci_`, melalui `tests/helpers/test_db_helper.php`. Nama DB dari `.env` tidak diterima; DB demo/tenant/staging/master tidak boleh menjadi target skrip tes.
- Deploy, migrasi, restart, perubahan data klien, notifikasi, dan transaksi nyata tidak boleh dilakukan tanpa persetujuan eksplisit.

## 2. Protokol Eksekusi Maju Bertahap (Anti-Stuck)
1. **Kerjakan TEPAT 1 langkah `NEXT_UP`** dari `docs/EXECUTION_STATE.md` per sesi (jangan kerjakan antrean `OPS / FOUNDER-GATED`).
2. **Inspeksi kode & skema aktual terlebih dahulu** sebelum mengedit; jangan mengandalkan asumsi.
3. **Edit minimal & tambahkan test regresi** di `tests/`. Jangan pernah mengedit `/var/www/nos/app/` secara manual—edit `frontend/src/` lalu build.
4. **Wajib jalankan gerbang verifikasi sebelum selesai:**
   ```bash
   bash /var/www/nos/scripts/verify_nos.sh
   ```
   (Gunakan `--quick` saat iterasi cepat backend, lalu jalankan penuh tanpa `--quick` sebelum menutup langkah.)
5. **Circuit Breaker Maksimal 2 Percobaan:** Jika error yang sama gagal diperbaiki setelah 2 percobaan, hentikan loop. Kembalikan perubahan parsial bila test masih merah, catat detail error di bagian `BLOCKED` pada `docs/EXECUTION_STATE.md`, lalu lanjut ke item `READY` berikutnya atau laporkan ke Founder.
6. **Checkpoint:** Setelah `verify_nos.sh` keluar `EXIT 0`, perbarui `docs/EXECUTION_STATE.md` (catat di `DONE` dan majukan `NEXT_UP`) serta status ringkas di `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md`.
