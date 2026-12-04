# Interactive Elements Inventory

| Field | Value |
|---|---|
| Status | Static element-source census indexed; runtime instance enumeration remains unknown |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | No runtime/browser inspection |
| Related IDs | UIE-001..; MOD-001..026; API-001.. |

## Counting method and scope (PHASE 1B)

The earlier literal-pattern estimates in version 1.0 are superseded by this AST/source-tag census. IDs refer to source declarations, not rendered browser instances. React conditions, loops, shared component calls, PHP branches, and dynamically assembled HTML can change what is actually rendered.

| Static source denominator | Census result |
|---|---:|
| TSX files scanned | 176 / 176 under `frontend/src/` |
| JSX opening/self-closing element declarations examined | 11,879 |
| Interactive/control JSX source templates indexed | 3,833 |
| Of those: native lowercase HTML controls | 1,500 |
| Of those: recognized custom/shared control components | 2,017 |
| Other event/role/focus/navigation JSX candidates | 316 |
| React event-prop occurrences | 2,178 (not unique callback functions) |
| PHP view files scanned | 324 / 324 under `application/views/` |
| PHP interactive/control HTML candidates indexed | 5,334 |
| PHP inline `on*` attribute occurrences | 565 (includes lifecycle attributes such as `onload`/`onerror`) |
| Non-minified legacy JS files scanned | 75 of 83 under `assets/app/js/`; eight minified files excluded |
| Legacy JS event-binding source occurrences | 493 (not unique rendered controls) |
| Combined source records in `INTERACTIVE_ELEMENTS_STATIC.csv` | 9,167 |

These are source-census denominators only. In particular, PHP candidates can include dynamically emitted or non-user-event markup, and shared/custom components may render multiple controls internally. Runtime instance totals remain **UNKNOWN**.

## Element-level static traceability

The machine-readable row for each source candidate is in [`INTERACTIVE_ELEMENTS_STATIC.csv`](./INTERACTIVE_ELEMENTS_STATIC.csv). Each record has a unique `UIE-TSX-*` or `UIE-PHP-*` ID, module/feature/page IDs where statically assignable, source file and line, component/tag, available label evidence, render/instance caveat, handler candidates, API path/route ID, backend target, permission clue, traceability status and confidence.

For React callback resolution, identifier references inside the element expression are used to find local declarations and API-helper calls. This is a **static candidate edge**, not a proven runtime call graph. A row is not a PASS and does not establish that the event runs or persists data. Exact route/controller paths are cross-referenced to [`API_ROUTE_MATRIX.csv`](./API_ROUTE_MATRIX.csv).

Legacy script binding candidates, kept separate from rendered elements, are in [`LEGACY_SCRIPT_EVENT_BINDINGS.csv`](./LEGACY_SCRIPT_EVENT_BINDINGS.csv). The index records event API, source line and selector when derivable; it does not claim that every binding selector matched a rendered view. Finite dynamic API paths and wrapper callsites are expanded in [`DYNAMIC_API_CALL_TRACE.csv`](./DYNAMIC_API_CALL_TRACE.csv); the eight formerly unresolved UIE endpoint rows now have candidate route ID sets.

## Source-indexed interactive control groups

The following IDs identify concrete source families/instances for traceability. Callback-level inspection of every control in the listed feature files is not complete.

| UIE ID | Parent module / page | Source instances and evidenced control types | Known linkage/status |
|---|---|---|---|
| UIE-001 | Authenticated shell | `AppShell.tsx`: home/back links, search palette trigger, Ctrl+K keyboard handler, theme toggle, logout link | Search opens `CommandPalette`; theme stored in browser local storage; logout is URL navigation. Not runtime tested. |
| UIE-002 | Home launcher | `HomeLauncherPage.tsx`: quick-search button and module links | Links generated from `availableNavigation()` after permission/feature filters. |
| UIE-003 | SPA module pages | `frontend/src/features/{ai-studio,bk,cbt,eksekutif,elearning,humas,kesiswaan,keuangan,keuangan-institusi,kurikulum,master,operasional,perpustakaan,presensi,rapor,sarpras,sdm,settings,users,webprofile}/` | Feature forms/tabs/dialogs/table actions and their API callbacks are in the source files named by `MODULE_INVENTORY.md`; an exhaustive per-callback register is pending. |
| UIE-004 | Shared widgets | `frontend/src/components/ui/{ConfirmDialog,DataTable,ModuleHub,Toast,ui}.tsx` | Shared confirmation, data table, action/form primitives, and feedback components. Instances can be repeated across modules. |
| UIE-005 | Student portal | `SiswaPortal.tsx`, `SiswaLearning.tsx`, `SiswaExams.tsx`, `SiswaExamRoom.tsx`, `SiswaProfile.tsx` | Section navigation, theme/logout, dashboard navigation, learning/exam/profile/safety controls; exam behavior is an especially sensitive workflow and was not executed. |
| UIE-006 | Parent portal | `OrangtuaPortal.tsx` and `Parent*.tsx` | Child selector, portal navigation, PWA install, theme/logout, finance/services/safety controls. API submission behavior was not executed. |
| UIE-007 | Public/PPDB/alumni | `frontend/src/features/public/` | Public navigation, PPDB registration/login/status, file upload, alumni OTP/forum/RSVP, article and partner links, lead forms, verification page. No external message or payment action was invoked. |
| UIE-008 | SaaS Owner | `SaasOwnerPage.tsx` | Internal login/password visibility/reset OTP controls and role-conditioned backoffice tabs/actions, including provisioning/finance/maintenance operations. No action was triggered. |
| UIE-009 | Legacy admin shell | `application/views/_templates/dashboard/sidebar.php` | Server-rendered tree menus and links; includes sensitive maintenance/admin navigation and CBT-dependent conditions. |
| UIE-010 | Legacy teacher shell | `application/views/members/guru/templates/sidebar.php` | Role/jabatan/group/wali-specific links, menu trees and CBT mode conditions. |
| UIE-011 | Legacy student shell | `application/views/members/siswa/templates/` and `application/views/members/siswa/` | Server-rendered portal navigation/pages in addition to the modern student portal. |
| UIE-012 | Legacy parent shell | `application/views/members/orangtua/` | Dashboard and links to attendance, leave request, academic, exams, finance, services/communication. |

## Cross-cutting interactive categories found in source

- Navigation: React Router links, `NavLink`, anchor links, redirects, legacy sidebar treeview.
- Forms and input: React form handlers, controlled fields, select/input widgets, file upload flows.
- Data interactions: shared `DataTable`, search/filter/pagination/sort patterns, row actions, imports/exports/downloads.
- Dialogs/feedback: shared confirm dialog, tab/dialog modules, toast feedback.
- Keyboard/browser interaction: Ctrl+K search shortcut, PWA `beforeinstallprompt`, theme/local-storage toggle.
- External effects: payment webhooks, WhatsApp/OTP workflows, push/device registration, AI/provider operations, account/tenant maintenance. These were discovered by source reference only and not invoked.

## Verification state

For every UIE source record, runtime status is **NOT RUN**. The static census does not prove event completion, backend persistence, authorization enforcement, feedback quality, or a control's actual visible/enabled state. Tests and runtime requests were intentionally not run in PHASE 1B.

## Known gaps

1. The source index covers 176 TSX files and 324 PHP views, but it cannot count rendered instances, fully resolve controls hidden inside every shared/custom component, or prove that a page is reachable at runtime.
2. No browser session, test account or safe staging URL was established; conditional menus, permissions and data-driven controls could not be enumerated at runtime.
3. Twenty-seven of 567 React API-helper callsites still have unresolved route relationships; see `API_BACKEND_INVENTORY.md` and `DYNAMIC_API_CALL_TRACE.csv`.
4. Legacy event bindings and PHP views are not completely joined to one another; dynamic view loaders and selectors remain uncertain.
5. No click, form submit, upload, download, print, import/export, destructive or external-message action was executed.
