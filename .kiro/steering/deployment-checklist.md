---
inclusion: always
---

# NOS Deployment Checklist Steering (Synced 2026-12-09)

> **Catatan:** Item operasional server (DNS, SSL, restart service, migrasi produksi) termasuk antrean `OPS / FOUNDER-GATED` di `docs/EXECUTION_STATE.md` dan hanya dijalankan dengan otorisasi eksplisit Founder.

## 1. Pre-Deployment Verification Gate (1 Perintah)
- [ ] Jalankan `bash /var/www/nos/scripts/verify_nos.sh` — harus lulus **EXIT 0**:
  - PHP syntax lint bersih pada `application/`, `tests/`, `scripts/`
  - `node --check wa_bridge/server.js` bersih
  - Zero literal domain sementara di kode/template/steering
  - Seluruh 20 suite pure-CLI unit & regression test lulus `0 failed`
  - `npm --prefix frontend run build` (typecheck, Vite, lalu lifecycle `postbuild`) lulus & bundle `app/` sinkron
- [ ] Lifecycle `postbuild` memastikan seluruh file `app/` berizin `644` dan seluruh direktori `755`.
- [ ] Jangan anggap gate di atas sebagai E2E atau persetujuan rilis. E2E browser dan integrasi DB harus dilaporkan terpisah dengan bukti; yang dilewati berstatus `BLOCKED`.
- [ ] Tes DB hanya memakai `NOS_TEST_DB` eksplisit dengan prefix `nos_test_`/`nos_ci_` lewat `tests/helpers/test_db_helper.php`; database demo/tenant, staging, master, dan database sistem tidak boleh disentuh skrip tes.

## 2. Environment & Domain Cutover (`.env` — Zero Hardcode)
- [ ] Pastikan seluruh secret di `.env` terisi unik (non-default): `NOS_APP_ENCRYPTION_KEY`, `NOS_PDP_ENCRYPTION_KEY`, `NOS_IMPERSONATION_HMAC_SECRET`, `NOS_WA_BRIDGE_SECRET`.
- [ ] Konfigurasikan variabel domain komersial di `.env`: `NOS_PLATFORM_URL`, `NOS_SAAS_BASE_DOMAIN`, `NOS_LANDING_DOMAIN`, `NOS_PLATFORM_HOSTS`, `NOS_OWNER_DOMAIN`, `NOS_DEMO_URL`, `NOS_DEMO_HOST`.
- [ ] Aktifkan `NOS_TENANT_WILDCARD_READY=true` hanya setelah wildcard DNS & sertifikat TLS wildcard terverifikasi.

## 3. Database & Cron Rollout (Otorisasi Founder)
- [ ] Backup seluruh database (`scripts/backup_all_tenants.sh`) dan uji restore sebelum migrasi.
- [ ] Jalankan migrasi idempoten seluruh tenant (`php scripts/migrate_all_tenants.php`).
- [ ] Pastikan migrasi `saas_packages` (termasuk kolom promo & `is_public`) berjalan bersih di `nos_saas_master`.
- [ ] Jadwalkan `php /var/www/nos/scripts/run_saas_billing_cron.php` di system crontab (uji dulu dengan `--dry-run`).
- [ ] Isi kredensial merchant Midtrans/Duitku sekolah yang mengaktifkan BYOG SPP pada `keu_byog_config`.

## 4. Smoke Test Pasca-Deploy (Gunakan Variabel Domain dari `.env`)
```bash
# Muat domain dari .env lalu uji endpoint publik, owner cockpit, dan aset SPA
curl -sk -I -H "Host: ${NOS_LANDING_DOMAIN}" https://localhost/app/public/landing
curl -sk -I -H "Host: ${NOS_OWNER_DOMAIN}" https://localhost/app/saasowner
curl -sk -I -H "Host: ${NOS_DEMO_HOST}" https://localhost/auth
```
- [ ] Unknown `Host` mengembalikan `404`; gangguan registry/DB tenant fail-closed `503`.
- [ ] Endpoint legacy (`/install`, `/welcome`, `/api/siswa_*`) mengembalikan `410`.
- [ ] Tidak ada error 500 pada `/var/log/nginx/error.log` maupun log PHP-FPM.
- [ ] Provisioning tenant baru diuji pada 1 tenant uji disposable sebelum pelanggan nyata.
