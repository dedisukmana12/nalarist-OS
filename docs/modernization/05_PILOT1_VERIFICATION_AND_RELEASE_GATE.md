# Pilot 1 Verification Gate, Build/Deployment Strategy & Rollback Plan

**Date:** 2026-11-28  
**Module:** Pilot 1 — Executive Dashboard & Radar EWS (`/app/eksekutif`) + Backend `/api/v1/*` Foundation  
**Protected External Environment:** `/var/www/garuda-cbt` (`0` files touched, `0` shared service restarts)

---

## 1. Visual QA Evidence (`OBSERVED` via Real Chromium 1255)

Visual & interactive verification executed against live PHP 8.1 + MariaDB (`demo.nos.mabojongjati.duckdns.org`) using Chromium (`chrome-linux64/chrome`):
- **Desktop Layout (`1280x800`):** `scrollWidth === innerWidth (1280px)`, zero horizontal overflow, crisp typography (`Plus Jakarta Sans`), 8 KPI cards rendered accurately.
- **Dark / Light Theme:** Toggling `[aria-label="Ganti tema"]` updates `document.documentElement[data-theme="dark"]` and syncs `localStorage.getItem('nos.theme')` with legacy CI3 pages. Fixed contrast defects discovered during visual inspection on inactive sidebar links (`dark:text-slate-200`) and header tenant pill (`dark:text-teal-300`).
- **Mobile Layout (`375x812`):** Sidebar defaults off-screen (`asideRightEdge: 0`), single-column KPI stack with zero horizontal overflow, slide-over drawer opens smoothly with dark backdrop overlay and explicit close (`X`) button.
- **Zero-Reload SPA Mutations:** Verified via live `window.__spaMarker` preservation across:
  1. Manual "Muat Ulang" live query refetch (`RefreshCw` spinner).
  2. Risk-level filter tabs (`Semua`, `Kritis`, `Sedang`, `Pantau` with live counts) and instant client-side search (`TanStack Table`).
  3. Modal Zod validation (`Minimal 5 karakter` on empty submit), `POST /api/v1/eksekutif/intervensi` (`201 Created`), and 1-click `Tuntas` (`POST /api/v1/eksekutif/intervensi/status` $\rightarrow$ `Selesai` badge).
- **Runtime Health:** `0` console errors, `0` uncaught page exceptions, `0` unexpected `4xx/5xx` network responses.

---

## 2. Security Verification (`OBSERVED`)

All 26 assertions in `tests/test_modern_phase2_pilot1_e2e.php` are strict, real assertions (zero `|| true`):
1. **Authentication:** Unauthenticated `GET /app/eksekutif` redirects `302` to `/auth`; unauthenticated `/api/v1/*` returns `401 UNAUTHENTICATED` JSON.
2. **Cookie Hardening:** Dynamic HTTPS check in `config.php` sets `Secure; HttpOnly; SameSite=Lax` on `nos_sess_<tenant>` and `Secure; SameSite=Strict` on `nos_csrf_cookie`.
3. **Cross-Tenant Isolation:** Session cookie issued on `demo.nos.mabojongjati.duckdns.org` (`nos_sess_demo`) is rejected with `401 UNAUTHENTICATED` on `nos.mabojongjati.duckdns.org` (`nos_sess_mabojongjati`).
4. **Role-Based Authorization (RBAC):** Authenticated `siswa` account gets `200` on `/api/v1/bootstrap` (`role: "siswa"`) and is blocked with `403 FORBIDDEN` on both `GET /api/v1/eksekutif/summary` and `POST /api/v1/eksekutif/intervensi`.
5. **CSRF Enforcement:** Narrowed `csrf_exclude_uris` from `api/(.*)` to `api/(?!v1/)(.*)` so legacy Android Bearer endpoints remain compatible (`16/16` pass) while `/api/v1/*` enforces CSRF on `POST`, `PUT`, `PATCH`, and `DELETE` via `MY_Security.php` (`403 CSRF_MISMATCH` JSON).

---

## 3. Data Integrity Audit (`OBSERVED`)

- Fixed `Aistudio::ajax_delete_media` (`id` / `id_media` parameter compatibility) and `Aistudio_model::deleteProyek` (cascade cleanup of project media files & DB rows).
- Updated `tests/test_aistudio_e2e.php` and `tests/test_modern_phase2_pilot1_e2e.php` to clean up 100% of created rows and files.
- Verified post-regression row counts on `nos_t_demo`: `0` leftover test rows across `ews_tindak_lanjut`, `ai_studio_proyek`, `ai_studio_media`, `cbt_bank_soal`, `cbt_soal`, `kelas_materi`, `kurikulum_perangkat_ajar`, `master_siswa`, and `bk_konseling`.

---

## 4. Build, Deployment & Rollback Strategy for `app/`

### Build & Artifact Strategy
- Source code resides in `/var/www/nos/frontend/` (`node_modules/` excluded via `.gitignore`).
- Production bundle (`npm run build` $\rightarrow$ `/var/www/nos/app/index.html` + `/var/www/nos/app/assets/*`, ~124 KB gzipped total) is **committed atomically in Git** alongside `frontend/`.
- **Rationale:** Committing `/var/www/nos/app/` guarantees zero-downtime atomic deployments (`git pull` / `git checkout`) and instant rollback on the VPS without requiring Node/npm compilation during an incident, and requires zero Nginx config changes.

### Rollback Plan (< 10 Seconds, Zero Shared-Service Restart)
1. **Disable/Revert Pilot 1 & Modernization Foundation only (keep Studio AI intact):**
   ```bash
   cd /var/www/nos
   git revert --no-edit HEAD
   ```
   *(Reverts `Api_v1.php`, `Appspa.php`, `MY_Security.php`, `routes.php`, `config.php`, `frontend/`, and `app/` cleanly while preserving Commit 1 Studio AI Guru).*
2. **Emergency Single-Switch Fallback to Classic View:**
   Classic `/eksekutif` (`Eksekutif.php`) remains 100% active at `/eksekutif` at all times.
