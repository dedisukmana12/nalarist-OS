---
inclusion: always
---

# Multi-Tenant Security & UU PDP Isolation — NOS Steering (Synced 2026-12-09)

> **PENTING:** NOS menggunakan arsitektur **Database-per-Tenant (`nos_t_*`)**, BUKAN shared-table `WHERE school_id = ?`. Seluruh aturan di bawah ini mencerminkan implementasi aktual NOS.

## 1. Tenant Isolation Principles (DB-per-Tenant)
- **Rule 1 — Server-Resolved Tenant DB (`Saas_bootstrap.php`):**
  Tenant database (`NOS_TENANT_DB`) di-resolve secara eksklusif di server dari `$_SERVER['HTTP_HOST']` melalui `nos_saas_master.saas_domains`. Jangan pernah menerima `tenant_id` atau `db_name` dari request klien untuk memilih database.
- **Rule 2 — Zero Cross-DB Queries:**
  Dilarang menulis query yang menyebut database lain (seperti `rdm_db.e_siswa` atau nama DB tenant hardcoded). Setiap query tenant berjalan strictly pada koneksi `$this->db` tenant aktif; data SaaS pusat berjalan hanya pada koneksi `$this->master` (`nos_saas_master`).
- **Rule 3 — Jangan Mengarang Kolom `school_id`:**
  Tabel tenant standar (`master_siswa`, `rapor`, `keuangan`, `ppdb_peserta`, dll.) diisolasi pada level database (`nos_t_*`), bukan kolom `school_id`. Selalu cek skema aktual sebelum menulis query.
- **Rule 4 — Isolasi File & Session per Tenant:**
  - Session cookie dan direktori sesi dipisahkan per tenant (`nos_sess_{kode}`, `cache/sessions/{kode}/`).
  - Header `X-NOS-Tenant` tidak boleh membocorkan nama database internal (`$tenantDb`).
  - File privat (berkas/bukti PPDB, dokumen keuangan) wajib disimpan terisolasi per tenant (`storage/tenants/{kode}/`) dan dilayani lewat controller terautentikasi (`Api_v1_public::ppdbFile()` + validasi canonical `realpath()` di `Public_security::resolvePpdbPath()`).

## 2. IAM, Authentication & Separation of Duties (UU PDP)
- **Auth Separation:** Autentikasi pengguna sekolah (Ion Auth pada `NOS_TENANT_DB`) terpisah total dari autentikasi SaaS Owner (`saas_owner_users` di `nos_saas_master`) dan Portal Mitra (`nos_saas_partner_id`).
- **SoD Admin TI vs BK/TPPK:** Admin TI **dilarang keras** memiliki grup `bk`/`tppk` (`403 SOD_VIOLATION` di `Api_v1_users.php`) dan ditolak membaca/mengubah catatan rahasia BK/TPPK (`Bk_authorization.php`). Penghapusan permanen data konseling (`bk.delete`) dikunci permanen demi kepatuhan UU PDP.
- **Password Reset & Session Revocation:** `Auth_service::lookupResetChannels()` wajib memakai rate-limit per IP tanpa membocorkan `display_name`; reset/ganti password wajib mencabut sesi aktif & remember-token (`isSessionPasswordFresh()`).
- **Secrets & Cryptography:** Semua secret wajib dibaca dari `.env` (`NOS_APP_ENCRYPTION_KEY`, `NOS_PDP_ENCRYPTION_KEY` via `Pdp_crypto` `enc:v2:`, `NOS_IMPERSONATION_HMAC_SECRET` tenant-scoped KDF, `NOS_WA_BRIDGE_SECRET`). Zero secret hardcoded di `application/config/config.php`.

## 3. OWASP AppSec, Legacy Surface & Public API Safety
- **Legacy Surface Blocked:** Endpoint legacy berbahaya (`/install*`, `/welcome*`, `/cbt_v2*`, write endpoint `/ppdb/*`, `/eksekutif/*`, metode legacy `Api.php`) diblokir `410` case-insensitive di `application/config/routes.php`.
- **XSS & CSP:** Semua `dangerouslySetInnerHTML` di React wajib melalui `DOMPurify` (`frontend/src/lib/sanitize.ts`); `Appspa.php` memasang header CSP & `X-Content-Type-Options: nosniff`.
- **Fail-Closed Sidecar:** `wa_bridge/server.js` wajib fail-closed saat `NOS_WA_BRIDGE_SECRET` kosong dan menerapkan per-tenant rate pacing + exponential backoff.
- **Public Pricing & Partner Safety:** `Saas_backoffice_service::publicCatalog()` / `listPublicPackages()` dilarang membocorkan `promo_code` rahasia atau paket privat (`is_public = 0`) tanpa kode yang cocok.

## 4. Verifikasi Keamanan Wajib
Jalankan `bash /var/www/nos/scripts/verify_nos.sh` dan pastikan seluruh suite keamanan & regresi (`test_nos_rbac.php`, `test_ppdb_authorization.php`, `test_p0_p1_compliance_negative.php`, `test_six_specialist_p0_p1_regression.php`, `test_p0_p1_sprint2_regression.php`) lulus `0 failed`.
