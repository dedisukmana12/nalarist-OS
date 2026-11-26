# Master Context & Keputusan Arsitektur SaaS NOS

Dokumen ini menyimpan keputusan bisnis, arsitektur teknis Multi-Tenant, strategi Managed AI, serta strategi integrasi **RDM (Rapor Digital Madrasah)** agar tetap konsisten lintas sesi pengembangan maupun saat migrasi VPS.

---

## 1. Arsitektur Multi-Tenant SaaS (Sudah Terimplementasi)
- **Model:** *Single Codebase, Database-per-Tenant*.
- **Konfigurasi Lingkungan:** `/var/www/nos/.env` (`NOS_SAAS_ENABLED=true`, `NOS_MASTER_DB=nos_saas_master`, `NOS_DEFAULT_DB=nos_staging`).
- **Router Tenant:** `application/core/Saas_bootstrap.php` (dimuat di `index.php`), memetakan `$_SERVER['HTTP_HOST']` via `nos_saas_master.saas_domains` ke database tenant (`nos_staging` untuk pilot `mabojongjati`, `nos_t_{kode}` untuk sekolah baru), mengisolasi `sess_cookie_name` (`nos_sess_{kode}`), `cache/sessions/{kode}/`, dan `uploads/tenants/{kode}/`.
- **Nginx Wildcard & Dual-Domain:** `/etc/nginx/sites-available/nos` menggunakan `server_name nos.mabojongjati.duckdns.org *.nos.mabojongjati.duckdns.org;`. Custom domain klien diarahkan via **CNAME** ke domain induk agar pindah VPS cukup ubah 1 IP DNS.
- **Panel SaaS Owner:** `/saasowner/login` (`Saasowner.php`, `Saasowner_model.php`) dengan *1-Click Provisioning* sekolah baru + *Billing Gate* (`suspended`/`expired` -> HTTP 503).
- **Multi-Tenant WA Bridge:** `wa_bridge/server.js` + `WhatsappGateway.php` menyimpan sesi QR per tenant di `wa_bridge/auth_info/{kode_tenant}/`.
- **Portabilitas Pindah VPS:** `scripts/backup_all_tenants.sh` & `scripts/restore_all_tenants.sh`.

---

## 2. Keputusan Final Paket, Harga & Managed NOS AI (Sudah Terimplementasi)
1. **NOS AI masuk ke semua paket** (*Starter*, *Pro*, *Unggulan*) sebagai daya dongkrak utama.
2. **Managed AI Terpusat (`Saas_ai_service.php` + `MantaAiClient.php`):** Sekolah tidak mengurus API key; konfigurasi provider & API key pusat dikelola SaaS Owner di `/saasowner` (`nos_saas_master.saas_ai_config`).
3. **Kuota Bulanan & Tanpa Unlimited:**
   - **Starter:** Rp 249.000/bln — 100 kredit AI/bulan.
   - **Pro:** Rp 449.000/bln — 300 kredit AI/bulan.
   - **Unggulan:** Rp 799.000/bln — 800 kredit AI/bulan.
4. **Kredit Tambahan:** Dijual terpisah (tombol *Top-Up Kredit AI* di `/saasowner`).
5. **BYOK (*Bring Your Own Key*):** Hanya untuk pelanggan institusi/*Enterprise* atau sekolah pilot (`mabojongjati`). Untuk tenant `managed`, `/aigenerator` menampilkan status sisa kuota (`setting/ai_managed_quota.php`) dan mengunci perubahan API key.

---

## 3. Strategi Integrasi & Skala RDM (Rapor Digital Madrasah) — Rencana Lanjutan
1. **Posisi Produk:** NOS tidak menggantikan RDM Kemenag, melainkan menjadi sumber nilai CBT & harian yang siap disetor ke RDM.
2. **Baseline Semua Paket (0 Beban Server):** Fitur **1-Click Export Excel Template Resmi RDM** dari nilai CBT & harian NOS (aman dari update versi RDM).
3. **Add-On Berbayar (*RDM Cloud Hosting + Sync*):**
   - RDM bersifat *Single-Tenant* (1 instalasi = 1 NSM + 1 token Kemenag + 1 DB).
   - Untuk madrasah yang ingin RDM Online, ditawarkan sebagai **Add-On berbayar** (misal +Rp 100rb–150rb/bln) dengan PHP-FPM/IonCube terpisah agar tidak bentrok dengan PHP 8.1 milik NOS.
   - **Aturan Skala (> 10–15 Madrasah):** Pisahkan **VPS 1 (NOS SaaS)** dan **VPS 2 (Container/Docker RDM per madrasah)** agar lonjakan akses rapor akhir semester tidak memperlambat ujian CBT NOS. Sinkronisasi antar-VPS dihubungkan via **API Bridge bertoken**.
