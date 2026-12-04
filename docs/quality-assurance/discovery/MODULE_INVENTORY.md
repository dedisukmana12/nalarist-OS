# Module Inventory

| Field | Value |
|---|---|
| Status | Static discovery; implementation-to-runtime verification not performed |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Not established; no runtime access |
| Related documents | `REPOSITORY_MAP.md`, `MENU_PAGE_INVENTORY.md`, `API_BACKEND_INVENTORY.md`, `BUSINESS_LOGIC_WORKFLOW_MAP.md` |

## Discovery basis and counting rule

`MOD-001` through `MOD-026` represent the 26 first-level source feature directories under `frontend/src/features/`. `FTR-001` through `FTR-026` map one-to-one to those module IDs with the same numeric suffix, in the order shown below. This is a reproducible frontend taxonomy; it is not a claim that the system has only 26 business modules. Legacy controllers/views and API namespaces expose additional capabilities and are cross-referenced rather than counted as separate product modules by controller count.

## Modern frontend module inventory

| Module ID | Module / source directory | Route or surface | Source evidence and discovered subareas |
|---|---|---|---|
| MOD-001 | AI Studio | `/app/ai-studio` | `frontend/src/features/ai-studio/`: projects, studio, chat, copilot, knowledge, media, role/video, settings and project dialogs |
| MOD-002 | Bimbingan Konseling | `/app/bk` | `frontend/src/features/bk/BkPage.tsx`; backend authorization and audit sources include `Api_v1.php`, `Bk_authorization.php`, `Bk_audit_model.php` |
| MOD-003 | CBT | `/app/cbt` | `frontend/src/features/cbt/`: question bank/editor, scheduling, setup, execution, results, printing |
| MOD-004 | Eksekutif | `/app/eksekutif` | `ExecutiveDashboardPage.tsx`; KPI/EWS/intervention types in `frontend/src/types/api.ts` |
| MOD-005 | E-Learning | `/app/elearning` | materials, notes, schedule, submissions, grading, recap and generator tabs/dialogs |
| MOD-006 | Home launcher | `/app` (authenticated index) | `HomeLauncherPage.tsx`; available module cards are permission/tenant-feature filtered |
| MOD-007 | Humas | `/app/humas` | `HumasPage.tsx`; partner, publication, guest/PPID areas are also represented by legacy controller routes |
| MOD-008 | Kesiswaan | `/app/kesiswaan` | `KesiswaanPage.tsx`, `PklTab.tsx`; broader OSIM, discipline, services, and student-care areas also have legacy implementations |
| MOD-009 | Keuangan siswa | `/app/keuangan` | cashier, bills, verification, arrears, deposits, class cash, transactions and recaps |
| MOD-010 | Keuangan institusi | `/app/keuangan-institusi` | RKAS, BKU, payroll and supporting dialogs |
| MOD-011 | Kurikulum | `/app/kurikulum` | program work, documents, CP bank, teaching devices, workload, supervision, evaluation and plenary/report tabs |
| MOD-012 | Data Master | `/app/master` | student, teacher, class, academic/curriculum tabs, dialogs, smart import |
| MOD-013 | Operasional | `/app/operasional` | accreditation, diagnostics, services, correspondence, Tahfidz |
| MOD-014 | Portal Orang Tua | `/app/orangtua/*` | overview, academic, exams, finance, services, safety, announcements; child selection is state/query driven |
| MOD-015 | Perpustakaan | `/app/perpustakaan` | `PerpustakaanPage.tsx`; catalog/circulation capabilities cross-reference `Perpustakaan` and `Api_v1.php` |
| MOD-016 | Shared portal UI | used by student/parent/public portals | `frontend/src/features/portal/PortalUi.tsx`, `SafetyPanels.tsx`; shared UI, error/loading, safety panels |
| MOD-017 | Presensi | `/app/presensi` | gate, KBM, radar, recap, cards/config and WhatsApp tabs |
| MOD-018 | Public surfaces | `/app/public/*` and public landing | school portal/posts, PPDB, alumni, surat verification, SaaS landing, partner portal, public layout/forms |
| MOD-019 | Rapor | `/app/rapor` | overview, K13, narrative, values, projek P5, wali-class, print/export |
| MOD-020 | SaaS Owner | `/app/saasowner/*` | single page with local state/tabs; owner/accounting/staff_ops role-conditioned backoffice |
| MOD-021 | Sarpras | `/app/sarpras` | `SarprasPage.tsx`; inventory, maintenance and borrowing are also in legacy module routing |
| MOD-022 | SDM | `/app/sdm` | employee, leave, attendance, recap, substitution and PKG tabs |
| MOD-023 | Settings | `/app/pengaturan` | `SettingsHubPage.tsx`, onboarding and settings types; setup completion is shown conditionally |
| MOD-024 | Portal Siswa | `/app/siswa/*` | dashboard, learning, exams/exam room, profile, safety and announcements |
| MOD-025 | Manajemen Akun | `/app/users` | `UsersPage.tsx`, `UsersDialogs.tsx`; API policy labels this area admin-only |
| MOD-026 | Webprofile CMS | `/app/webprofile` | general settings, posts and sections |

The table gives source-level capability clusters, not an assertion that every tab is enabled for every role, tenant, or runtime state.

## Legacy and cross-cutting capability domains

The 122 PHP controllers and 324 view files are not normalized one-to-one with modern modules. Forty-two first-level view directories are assigned `MOD-L-001..042` in `PAGE_FEATURE_SOURCE_INDEX.csv`; these are source domains, not asserted business modules. The following capability families are evidenced by controller/view names, `routes.php`, and the server-rendered administrator/teacher sidebars:

| Domain | Representative source/controller families |
|---|---|
| Authentication, account, installation | `Auth.php`, `Install.php`, `Useradmin.php`, `Userguru.php`, `Usersiswa.php`, `Userorangtua.php`, `Useralumni.php` |
| Academic master data | `Datatahun.php`, `Datamapel.php`, `Datasiswa.php`, `Dataguru.php`, `Datakelas.php`, `Datajurusan.php`, `Bukuinduk.php` |
| Attendance and teaching | `Presensi.php`, `Kelasjadwal.php`, `Kelasmateri.php`, `Kelasnilai.php`, `Kelasabsensiharian.php`, `Kelasabsensibulanan.php`, `Jadwalgenerator.php` |
| CBT/exams | `Cbt*` controllers, `Hasilujian.php`, API controllers `Api_v1_cbt*.php` |
| Curriculum/reporting | `Kurikulum.php`, `Rapormerdeka.php`, `Rapor.php`, `Rdmexport.php`, `Bukurapor.php` |
| Student/welfare/portals | `Kesiswaan.php`, `Bk.php`, `Kedisiplinan.php`, `Siswa.php`, `Orangtua.php`, `Ppdb.php`, `Alumni.php` |
| Finance/operations | `Keuangan.php`, `Keuanganinstitusi.php`, `Kaskelas.php`, `Persuratan.php`, `Sdmgtk.php`, `Sarpras.php`, `Layananpenunjang.php`, `Tahfidz.php`, `Akreditasi.php` |
| Public and SaaS | `Landing.php`, `Portal.php`, `Webprofile.php`, `Saasowner.php`; API controllers `Api_v1_public.php`, `Api_v1_saas_public.php`, `Api_v1_saasowner.php` |
| Maintenance/admin | `Dbclear.php`, `Dbmanager.php`, `Update.php`, `Compare.php` |

Source references: `application/controllers/`, `application/views/`, `application/views/_templates/dashboard/sidebar.php`, `application/views/members/guru/templates/sidebar.php`, `application/config/routes.php`. Each PHP view file has a `PAG-VIEW-*` source-template ID in `PAGE_FEATURE_SOURCE_INDEX.csv`; this does not assert navigable-page status.

## Hidden, role-dependent, and overlapping implementation

- SPA top-level navigation is filtered by server-provided permissions and tenant feature flags (`frontend/src/app/navigation.ts`, `frontend/src/app/permissions.ts`).
- Student and parent shells bypass the standard `AppShell`; their portal routes are handled within a wildcard route (`frontend/src/app/App.tsx`).
- Legacy sidebar contents vary by admin/teacher, jabatan, group, wali status, CBT mode and conditional `show` flags. A static declaration count is not a runtime-visible menu count.
- Public/owner shell routes and SaaS Owner roles do not appear in the school navigation.
- Many legacy routes redirect to modern SPA routes; others remain server-rendered or are API-only. Reachability was not verified in a browser.

## Traceability status

Each MOD/FTR ID maps to an identified source directory and SPA route when applicable. File-level records are in `PAGE_FEATURE_SOURCE_INDEX.csv`; endpoint/controller targets are in `API_ROUTE_MATRIX.csv`. Finite dynamic API paths in AI Studio, BK, CBT, Humas, Kesiswaan, Keuangan, Master and Sarpras are cross-referenced in `DYNAMIC_API_CALL_TRACE.csv`; 27 of 567 React API-helper callsites remain unresolved. Per-feature endpoint-to-table links remain partial because runtime data and persistence were not inspected.
