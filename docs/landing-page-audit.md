# Stage 1 — Repository & Product Audit (NOS Landing Page)

**Date:** 26 November 2026  
**Repository:** `/var/www/nos`  
**Status:** `OBSERVED` (Zero source code modified in Stage 1)

## 1. Technical Stack (`OBSERVED`)
- **Backend:** CodeIgniter 3 (PHP 8.1.34, MySQL/MariaDB).
- **Multi-Tenant Architecture:** Single Codebase + Database-per-Tenant (`nos_saas_master`, `application/core/Saas_bootstrap.php`, `.env`, Nginx wildcard).
- **Frontend Assets:** Self-hosted `Plus Jakarta Sans` (`/assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css`), Bootstrap 4 / AdminLTE 3, FontAwesome Free, inline Lucide SVG helper (`application/views/_templates/nos_icons.php`), and **NOS Executive Emerald Design Tokens** (`/assets/app/css/nos/tokens.css`).
- **Brand Assets:** `/assets/img/brand-mark.svg`, `/assets/img/favicon.png`.

## 2. Existing Landing Page & Form Backend (`OBSERVED`)
- **Controller:** `application/controllers/Landing.php` (`/landing`, public route, connects to `nos_saas_master`).
- **View:** `application/views/saas/landing.php` (initial v1 draft; needs upgrade to full 17-section competitive B2B SaaS architecture with strict Evidence Governance — removing unverified comparative savings claims & adding Role/Institution tabs, Dashboard Showcase, Implementation Lifecycle, FAQ, and expanded Lead Qualification Form).
- **Lead Storage:** `nos_saas_master.saas_leads` (live MySQL table with CSRF-protected POST submission at `/landing/submit_trial`).

## 3. Verified Product Capabilities (`OBSERVED` in `/var/www/nos`)
| Capability | Status | Evidence in Codebase |
| :--- | :---: | :--- |
| Academic, E-Learning & Rapor | `OBSERVED` | `Kelasjadwal.php`, `Rapor.php`, `Bukurapor.php` |
| CBT (Online Examination) | `OBSERVED` | `Cbt*.php` (bank soal, jadwal, token, pengawas, analisis) |
| Presensi QR Gerbang + Double-Lock Kelas + Radar KBM | `OBSERVED` | `Presensi.php`, `Presensi_model.php` |
| NOS Parent (PWA) & WhatsApp Multi-Mode | `OBSERVED` | `Orangtua.php`, `manifest-parent.json`, `WhatsappGateway.php`, `wa_bridge/server.js` |
| Keuangan Siswa & Kas Kelas | `OBSERVED` | `Keuangan.php` |
| 4 Menu Wakamad (Kurikulum, Kesiswaan, Sarpras, Humas) | `OBSERVED` | `Kurikulum.php`, `Kesiswaan.php`, `Sarpras.php`, `Humas.php` |
| Managed NOS AI & Monthly Quota Metering | `OBSERVED` | `Saas_ai_service.php`, `MantaAiClient.php`, `Aigenerator.php` |
| 1-Click Export Excel RDM & e-Rapor (`.xlsx`) | `OBSERVED` | `Rdmexport.php`, `SimpleXlsxWriter.php` |
| Multi-Tenant SaaS & Owner Provisioning | `OBSERVED` | `Saasowner.php`, `Saas_bootstrap.php` |
| RDM Cloud Hosting + Direct API Sync | `PLANNED` | Not yet implemented — must NOT be marketed as live |
