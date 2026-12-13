---
inclusion: always
---

# NOS Nalarist Operating System — Project Context (Synced 2026-12-09)

> **Single Source of Truth:** Lihat juga `AGENTS.md`, `docs/SAAS_MASTER_CONTEXT.md`, dan `docs/EXECUTION_STATE.md`.

## Project Overview
**Nalarist OS (NOS)** adalah platform SaaS multi-tenant untuk manajemen sekolah dan madrasah dengan Managed AI terintegrasi.

### Key Characteristics
- **Multi-Tenant = DB-per-Tenant:** Setiap sekolah memiliki database terpisah (`nos_t_{kode}` / `nos_staging`) yang di-resolve dari `HTTP_HOST` oleh `application/core/Saas_bootstrap.php` ke konstanta `NOS_TENANT_DB`. Registry tenant, paket, dan cockpit berada di `nos_saas_master`.
- **Multi-Jenjang:** Mendukung PAUD, SD/MI, SMP/MTs, SMA/MA, SMK, Pesantren, dan Yayasan multi-unit.
- **Dynamic Pricing & Promo Engine:** Katalog harga paket, promo terjadwal/kode voucher (`?promo=KODE`), dan paket harga spesial privat (`is_public = 0`) dikelola 100% dari `nos_saas_master.saas_packages` (zero hardcode).
- **Managed AI & Interoperabilitas:** Managed NOS AI dengan kuota/COGS tracking + ekspor RDM & Dapodik/EMIS.

### Architecture
```text
Browser ─► Nginx ─┬─► /app/assets/*  (static Vite bundle di /var/www/nos/app)
                  └─► index.php (CodeIgniter 3, PHP 8.1)
                         └─► core/Saas_bootstrap.php (resolve HTTP_HOST → NOS_TENANT_DB)
                               └─► config/routes.php
                                     ├─ /app/*          → Appspa.php (React 18 SPA)
                                     ├─ /api/v1/*       → Api_v1_*.php (School API, session + CSRF)
                                     ├─ /api/v1/public/*→ Api_v1_public.php / Api_v1_saas_public.php
                                     └─ /api/v1/saasowner/* → Api_v1_saasowner.php (Owner Cockpit 3-role)
```

## Application Domains (100% dari `.env` — Zero Hardcode)
Seluruh host dan URL dibaca dari `.env` (jangan pernah meng-hardcode domain sementara di kode/template/dokumen):
- `NOS_PLATFORM_URL`, `NOS_LANDING_DOMAIN`, `NOS_PLATFORM_HOSTS` — SaaS Landing Page publik (`/app/public/landing`).
- `NOS_OWNER_DOMAIN` — SaaS Owner Cockpit 3-role (`/app/saasowner`), terhubung ke `nos_saas_master`.
- `NOS_DEMO_URL`, `NOS_DEMO_HOST` — Tenant demo (`nos_t_demo`).
- `NOS_SAAS_BASE_DOMAIN` — Base domain wildcard subdomain sekolah baru (`NOS_TENANT_WILDCARD_READY=true` hanya setelah wildcard DNS & TLS siap).

## Key Files
- **Backend:** `application/core/Saas_bootstrap.php`, `application/config/routes.php`, `application/controllers/Appspa.php`, `application/controllers/Api_v1*.php`, `application/libraries/*_service.php`, `application/libraries/*_authorization.php`.
- **Frontend:** `frontend/src/app/App.tsx`, `frontend/src/features/saasowner/SaasOwnerPage.tsx`, `frontend/src/features/public/SaasLandingPage.tsx`, `frontend/src/features/{siswa,orangtua}/*.tsx`.
- **Verification Gate:** `bash /var/www/nos/scripts/verify_nos.sh` (gerbang kode/CLI/frontend, bukan browser E2E atau DB integration; ikuti aturan bukti lintas agen di `AGENTS.md`).

## Development Guidelines
- **Backend API baru:** Buat di `application/controllers/Api_v1_<domain>.php` (`use Api_v1_controller_trait;`), logika bisnis di `libraries/<Domain>_service.php`, otorisasi di `libraries/<Domain>_authorization.php`, dan daftarkan route eksplisit di `application/config/routes.php`. **Jangan edit 53 controller legacy terobfuskasi `goto`.**
- **Query DB Tenant:** Gunakan `$this->db` (yang sudah otomatis terikat ke `NOS_TENANT_DB`). **DILARANG** mengarang `WHERE school_id = ?` pada tabel tenant standar dan **DILARANG** query lintas-DB (mis. `rdm_db.e_siswa`).
- **Frontend SPA:** Edit hanya di `frontend/src/`, sanitasi HTML dengan `frontend/src/lib/sanitize.ts`, dan selalu rebuild ke `app/` lewat `npm --prefix /var/www/nos/frontend run build`.
- **Verifikasi Wajib:** Jalankan `bash /var/www/nos/scripts/verify_nos.sh` sebelum menyatakan tugas selesai.
