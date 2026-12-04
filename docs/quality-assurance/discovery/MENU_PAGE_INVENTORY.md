# Menu & Page Inventory

| Field | Value |
|---|---|
| Status | Static cross-check performed; runtime-visible pages not verified |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Not established; no browser/runtime request |
| Related IDs | MOD-001..026; MEN-001..020; PAG-001..; UIE-001.. |

## SPA main navigation

The 20 navigation entries below are declared in `frontend/src/app/navigation.ts` (groups `persiapan`, `operasional`, `evaluasi`, `tata-kelola`, `pimpinan`). Static cross-check found corresponding authenticated route cases in `frontend/src/app/App.tsx`. Path labels use the `/app` basename configured in `frontend/src/main.tsx`.

| Menu ID | Label | Group | URL | Module ID | Visibility source |
|---|---|---|---|---|---|
| MEN-001 | Data Master | Persiapan & Master | `/app/master` | MOD-012 | module permission |
| MEN-002 | SDM & Presensi GTK | Persiapan & Master | `/app/sdm` | MOD-022 | permission + feature |
| MEN-003 | E-Learning & Jadwal | Persiapan & Master | `/app/elearning` | MOD-005 | permission + feature |
| MEN-004 | Manajemen Akun | Persiapan & Master | `/app/users` | MOD-025 | module permission |
| MEN-005 | Presensi & Radar KBM | KBM & Operasional Harian | `/app/presensi` | MOD-017 | permission + feature |
| MEN-006 | Bimbingan Konseling | KBM & Operasional Harian | `/app/bk` | MOD-002 | permission + feature |
| MEN-007 | Kesiswaan & Talenta | KBM & Operasional Harian | `/app/kesiswaan` | MOD-008 | permission + feature |
| MEN-008 | E-Perpustakaan | KBM & Operasional Harian | `/app/perpustakaan` | MOD-015 | permission + feature |
| MEN-009 | Sarana & Prasarana | KBM & Operasional Harian | `/app/sarpras` | MOD-021 | permission + feature |
| MEN-010 | Humas & Kemitraan | KBM & Operasional Harian | `/app/humas` | MOD-007 | permission + feature |
| MEN-011 | Operasional Sekolah | KBM & Operasional Harian | `/app/operasional` | MOD-013 | permission + feature |
| MEN-012 | Kurikulum & Perangkat | Evaluasi & Pelaporan | `/app/kurikulum` | MOD-011 | permission + feature |
| MEN-013 | CBT Command Center | Evaluasi & Pelaporan | `/app/cbt` | MOD-003 | permission + feature |
| MEN-014 | Rapor Merdeka & 8DPL | Evaluasi & Pelaporan | `/app/rapor` | MOD-019 | permission + feature |
| MEN-015 | NOS AI Studio | Evaluasi & Pelaporan | `/app/ai-studio` | MOD-001 | permission + feature |
| MEN-016 | Keuangan | Keuangan & Tata Kelola | `/app/keuangan` | MOD-009 | `view` or `kas_kelas` ability |
| MEN-017 | Keuangan Institusi | Keuangan & Tata Kelola | `/app/keuangan-institusi` | MOD-010 | permission + feature |
| MEN-018 | Website Profil CMS | Keuangan & Tata Kelola | `/app/webprofile` | MOD-026 | permission + feature |
| MEN-019 | Dashboard Eksekutif | Pimpinan & Pengaturan | `/app/eksekutif` | MOD-004 | permission + feature |
| MEN-020 | Pengaturan Sekolah | Pimpinan & Pengaturan | `/app/pengaturan` | MOD-023 | module permission |

### Page IDs for top-level SPA menu routes

These are statically matched route/page IDs; route resolution and visibility were not tested in a browser.

| Menu ID | Page ID | Source route |
|---|---|---|
| MEN-001 | PAG-018 | `App.tsx` `master` |
| MEN-002 | PAG-013 | `App.tsx` `sdm` |
| MEN-003 | PAG-014 | `App.tsx` `elearning` |
| MEN-004 | PAG-025 | `App.tsx` `users` |
| MEN-005 | PAG-012 | `App.tsx` `presensi` |
| MEN-006 | PAG-021 | `App.tsx` `bk` |
| MEN-007 | PAG-026 | `App.tsx` `kesiswaan` |
| MEN-008 | PAG-022 | `App.tsx` `perpustakaan` |
| MEN-009 | PAG-023 | `App.tsx` `sarpras` |
| MEN-010 | PAG-024 | `App.tsx` `humas` |
| MEN-011 | PAG-027 | `App.tsx` `operasional` |
| MEN-012 | PAG-017 | `App.tsx` `kurikulum` |
| MEN-013 | PAG-019 | `App.tsx` `cbt` |
| MEN-014 | PAG-020 | `App.tsx` `rapor` |
| MEN-015 | PAG-011 | `App.tsx` `ai-studio` |
| MEN-016 | PAG-015 | `App.tsx` `keuangan` |
| MEN-017 | PAG-016 | `App.tsx` `keuangan-institusi` |
| MEN-018 | PAG-028 | `App.tsx` `webprofile` |
| MEN-019 | PAG-010 | `App.tsx` `eksekutif` |
| MEN-020 | PAG-029 | `App.tsx` `pengaturan` |

`/app` opens the home launcher for school roles. The authenticated route tree also includes student exam/student wildcard, parent wildcard and not-found paths; these are not menu entries.

## Role-specific portal pages

| Page ID | Surface | Discovered sections / paths | Evidence |
|---|---|---|---|
| PAG-001 | Student portal | `/app/siswa` (home), `/app/siswa/jadwal`, `/app/siswa/tugas`, `/app/siswa/ujian`, `/app/siswa/profil`, `/app/siswa/keselamatan`; code also handles `pengumuman`, and `/app/siswa/ujian/:idJadwal` opens exam room | `frontend/src/features/siswa/SiswaPortal.tsx`; `frontend/src/app/App.tsx` |
| PAG-002 | Parent portal | `/app/orangtua`, `/app/orangtua/akademik`, `/app/orangtua/ujian`, `/app/orangtua/keuangan`, `/app/orangtua/layanan`, `/app/orangtua/pengumuman`, `/app/orangtua/keselamatan`; child selection is query-state driven | `frontend/src/features/orangtua/OrangtuaPortal.tsx` |
| PAG-003 | Public school portal | `/app/public/portal`, `/app/public/portal/read/:slug` | `frontend/src/features/public/PublicApp.tsx` |
| PAG-004 | PPDB | `/app/public/ppdb` with public overview, applicant login/status, registration and document/payment upload states | `PublicApp.tsx`, `PpdbPage.tsx`, `PpdbRegisterForm.tsx`, `PpdbDashboard.tsx` |
| PAG-005 | Alumni | `/app/public/alumni`; OTP login, forum and RSVP surfaces | `PublicApp.tsx`, `AlumniPage.tsx`, `AlumniAuth.tsx`, `AlumniForum.tsx`, `AlumniRsvpDialog.tsx` |
| PAG-006 | Surat verification | `/app/public/surat/:token` | `PublicApp.tsx`, `SuratVerificationPage.tsx` |
| PAG-007 | SaaS landing | `/app/public/landing` and non-`/app` landing entry | `PublicApp.tsx`, `frontend/src/app/App.tsx`, `SaasLandingPage.tsx` |
| PAG-008 | Partner portal | `/app/public/mitra` | `PublicApp.tsx`, `PartnerPortalPage.tsx` |
| PAG-009 | SaaS Owner | `/app/saasowner/*`; single SPA page with local tab/view state, not separately addressable React routes in the source checked | `SaasOwnerPage.tsx`, `App.tsx` |
| PAG-030 | Home launcher | `/app` authenticated index; redirects student/parent roles to their portal | `frontend/src/app/App.tsx` |
| PAG-031 | Not-found fallback | Unmatched authenticated `/app/*` path | `frontend/src/app/App.tsx`; fallback only, not a business page |
| PAG-034 | Public portal post detail | `/app/public/portal/read/:slug` | `frontend/src/features/public/PublicApp.tsx`, `PortalPostPage.tsx` |

Page accounting: 32 React page implementation surfaces are assigned IDs, including the not-found fallback; 31 are functional page surfaces. The 36 literal `<Route>` declarations across `App.tsx` (26) and `PublicApp.tsx` (10) also include wrappers, index redirects and fallbacks. They are not a count of 36 distinct pages.

## Legacy menu/page surfaces

- Administrator menu source: `application/views/_templates/dashboard/sidebar.php`. Static source contains **118 `link` declarations** and **133 `name` declarations**; these counts include labels for parent groups and conditional entries and must not be interpreted as unique, simultaneously visible pages.
- Teacher menu source: `application/views/members/guru/templates/sidebar.php`. Static source contains **99 `link` declarations** and **112 `name` declarations**, also including parent/conditional labels.
- Legacy menu areas include main dashboard/EWS; attendance/KBM; general master data; curriculum and teacher work; e-learning; CBT setup/execution; announcements; student affairs; library/sarpras; public relations; alumni/operations/SDM; student/institution finance; AI studio; report cards; CMS/settings; account and database maintenance. Full declarations and role conditions are in the two sidebar files above.
- 42 first-level directories and 324 PHP views were found under `application/views/`. Every file has a `PAG-VIEW-*` template ID in `PAGE_FEATURE_SOURCE_INDEX.csv`; these are templates/partials, not 324 distinct navigable pages.
- `application/config/routes.php` maps legacy controller names to `Appspa::legacyModuleRedirect` for modern modules, while explicit public shortcuts and authentication routes remain separate. `Appspa.php` also redirects owner, student, parent, and public paths.
- `application/views/members/orangtua/dashboard.php` shows legacy parent dashboard actions (history and leave request) that overlap the modern parent portal.

## Cross-check results

| Comparison | Result |
|---|---|
| 20 SPA nav entries ↔ authenticated route paths | 20/20 matched statically by module/path; not tested in browser |
| React route declarations ↔ page/redirect/fallback implementation | 26 app-shell and 10 public route declarations indexed; runtime resolution not tested |
| Student/parent navigation ↔ portal section dispatch | Matches primary section keys; student announcements are handled in code but are not a nav item |
| Public React paths ↔ `Appspa` / `routes.php` redirects | Broad path families align; no HTTP resolution performed |
| Dynamic feature API paths ↔ registered API routes | 15 parameterized/wrapper helper callsites expand to 72 finite route candidates; source-level only, with 27 API helper callsites still unresolved |
| Legacy sidebar links ↔ legacy redirect table and controllers | Partial: many links map through controller names, nested path conditions and server-rendered controllers; no exhaustive path-by-path validation |
| Role-dependent menus ↔ server/client policy | Conditions discovered; actual menus for each account/jabatan/tenant remain unknown without safe test identities/runtime |

## Limitations

This inventory reports source definitions, including hidden/unlinked routes and role-dependent surfaces, but cannot state which pages render successfully or what is visible for a real account. Interactive dialogs/tabs are catalogued as feature components, not counted as standalone URL pages. The full route/source file crosswalk and line numbers are in `PAGE_FEATURE_SOURCE_INDEX.csv`.
