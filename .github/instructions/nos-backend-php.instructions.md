---
applyTo: "application/**/*.php"
---

# NOS Backend PHP 8.1 / CodeIgniter 3 Standards

1. **Multi-Tenant DB-per-Tenant:** Setiap sekolah memiliki database terpisah (`NOS_TENANT_DB` dari `Saas_bootstrap.php`); backoffice memakai koneksi master (`nos_saas_master`). Jangan mengarang `WHERE school_id = ?`, jangan terima `db_name`/`tenant_id` dari klien, dan jangan melakukan query lintas-DB.
2. **Controller Modern (`Api_v1_*.php`):** Gunakan `Api_v1_controller_trait` (`getJsonInput()`, `sendSuccess()`, `sendError()`, `requireAuth()`, `requirePermission()`, `requireFeature()`). Daftarkan route eksplisit di `application/config/routes.php`.
3. **Strangler Fig:** Jangan edit 53 controller legacy terobfuskasi `goto`. Blokir route legacy tidak aman di `routes.php` menuju `api_v1_public/legacyBlocked`.
4. **Invarian Domain:**
   - PPDB (`ppdb_peserta`) terpisah dari `master_siswa` sampai promosi terverifikasi via `Ppdb_governance_service` (`FOR UPDATE` + `confirm_promotion=true`).
   - Rapor wajib cek `nilai_dikunci` & `assertMapelClass()`.
   - Presensi KBM mendukung hari 1..6 (Senin–Sabtu).
   - Keuangan hanya menagih siswa aktif (`status = 1`) dengan `periode_type`/`periode_ym` terstruktur.
   - Harga paket/promo/spesial dibaca dinamis dari `saas_packages` via `Saas_backoffice_service::evaluatePackagePricing()` / `publicCatalog()`; jangan hardcode nominal atau menimpa edit Owner saat migrasi.
5. **Keamanan & UU PDP:** Tegakkan SoD Admin TI vs BK/TPPK (`403 SOD_VIOLATION`), gunakan `Pdp_crypto` (`enc:v2:`) untuk PII sensitif, jangan bocorkan `promo_code` rahasia di respons publik/mitra, dan baca semua secret/domain dari `.env`.
6. **Verifikasi Wajib:** Jalankan `php -l` pada file yang diubah dan `bash /var/www/nos/scripts/verify_nos.sh --quick` (serta versi penuh sebelum selesai).
