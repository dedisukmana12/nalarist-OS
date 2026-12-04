# Security & Permission Inventory

| Field | Value |
|---|---|
| Status | Static controls and permission sources mapped; no security test or runtime authorization check performed |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Unknown; no login/session/API access |
| Related IDs | PER-001..; MOD-001..026; API-001..; EVD-005 |

## Authentication and tenant boundaries

- School authentication uses Ion Auth and a CodeIgniter session; `application/config/autoload.php` autoloads database, `ion_auth`, encryption and session libraries.
- The modern API uses session cookies, JSON responses and CSRF tokens (`frontend/src/lib/api-client.ts`, `application/libraries/Api_v1_controller_trait.php`).
- `application/core/MY_Security.php` bridges `X-CSRF-TOKEN` to CodeIgniter and subjects POST/PUT/PATCH/DELETE to CSRF verification. `application/config/config.php` enables CSRF and lists endpoint exclusions.
- SaaS Owner uses a distinct three-role session/backoffice path in `Api_v1_saasowner.php` and `SaasOwnerPage.tsx`.
- `Saas_bootstrap.php` loads `.env` and resolves the host to tenant metadata/database; `.env` contents were not read. The live tenant mapping and isolation are not verified.
- Legacy and modern public routes coexist. Deprecated legacy write endpoints are routed to explicit blocked handlers (`routes.php`).

## Role/permission inventory

| Permission ID | Role or authority | Evidence / boundaries |
|---|---|---|
| PER-001 | School admin | Group `admin`; `Api_v1_policy::can()` grants broad module authority, with module-specific predicates still applied |
| PER-002 | Guru | Group `guru`; module abilities depend on policy and may additionally depend on active jabatan |
| PER-003 | Kesiswaan | Group `kesiswaan`; access to student affairs/attendance and sensitivity rules are separately represented |
| PER-004 | BK | Group `bk` plus `Bk_authorization`; confidential read/write/delete are distinct abilities |
| PER-005 | Bendahara | Group `bendahara`; school finance and institutional finance abilities differ |
| PER-006 | Siswa | Role `siswa`; student portal API derives the student from authenticated user mapping |
| PER-007 | Orang tua | Role `orangtua`; parent-child relationship must be resolved server-side |
| PER-008 | SaaS Owner | Separate role `owner`; backoffice tab/operation permissions |
| PER-009 | SaaS accounting | Separate role `accounting`; finance/partner operations are role-conditioned |
| PER-010 | SaaS staff operations | Separate role `staff_ops`; CRM/helpdesk operations are role-conditioned |
| PER-011 | Jabatan/assignment | Active teacher assignments and leadership roles influence access; `Api_v1_policy.php` aggregates active jabatan IDs |
| PER-012 | Tenant feature flags | Client navigation and server API policy check tenant/package features; server check is required for authorization |

The API policy contains module and ability maps for executive, master, attendance, HR, schedules, e-learning, curriculum, finance, CBT, report cards, BK, student affairs, library, sarpras, humas, AI Studio, operations, webprofile, student/parent, settings and users (`application/libraries/Api_v1_policy.php`). The client has a corresponding permission type (`frontend/src/types/api.ts`) and navigation guards (`frontend/src/app/ProtectedRoute.tsx`). This is not a complete role-by-role entitlement matrix because active jabatan, group combinations, tenant flags and endpoint-specific checks alter decisions.

## PHASE 1B route/control cross-check

- The 20 school navigation declarations statically match 20 route paths; `navigation.ts` filters by `canAccessModule` and tenant feature, while the route elements in `App.tsx` use `ProtectedRoute` (e.g. route declarations beginning near line 75). This is client-side discovery only.
- Student and parent portal routes use the same protected-route wrapper; SaaS Owner and public surfaces are selected by path/role conditions outside the school navigation.
- The 696-row `API_ROUTE_MATRIX.csv` resolves every route target to a controller/method, but route registration itself carries no per-route permission evidence. This review did not prove that every handler enforces the intended server-side policy.
- Element-level permission clues, where detectable in JSX/PHP ancestry, are recorded in `INTERACTIVE_ELEMENTS_STATIC.csv`; absence of a clue is **not** evidence of public access or authorization failure.
- No direct URL, role bypass, tenant boundary, CSRF, session, or backend permission test was executed.

## Security control inventory

| Control | Source evidence | Verification |
|---|---|---|
| Authentication gate | `Api_v1_controller_trait.php::requireAuth()` | Static only; no session/API request |
| Module/ability authorization | `Api_v1_policy.php::can()`, `requirePermission()` | Static only; no role fixture tests executed |
| CSRF | `MY_Security.php`, `config.php`, frontend API client | Configuration/source inspected; token rejection not tested |
| Tenant scoping | `Saas_bootstrap.php`, `NOS_TENANT_DB`, policy/data lookups | Static only; no database or cross-tenant test |
| Student identity binding | `Api_v1_siswa.php::context()` maps authenticated account to student | Static code evidence; no API test |
| Parent scope | `Api_v1_orangtua.php`, `Orangtua_portal_service.php` | Source family located; full query-by-query ownership mapping remains incomplete |
| Public endpoint validation | `Api_v1_public.php` methods require POST for writes, feature checks, service error mapping | Static only; no request made |
| Session cookie options | `application/config/config.php` uses file sessions and HttpOnly; secure flag is request-derived | Static only; live HTTPS/proxy config unknown |
| Output/error handling | API trait returns structured JSON with no-store header; public controllers map exceptions | Static only |
| Audit logging | BK audit model/schema migration and SaaS audit routes | Persistence/coverage not verified |
| Secret/config handling | `.env` is consumed by bootstrap but was not read | Runtime secret management cannot be evaluated |

## Finding requiring owner/security review

`application/config/config.php:45` contains a hard-coded encryption-key assignment in tracked application configuration. The value is intentionally omitted from this report. Source inspection alone does not establish exposure history, key use, environment override behavior, or exploitability; treat as **needs security-owner review**, not as a verified exploit. No key was copied into QA documentation.

The application entrypoint defaults to production mode when `CI_ENV` is unset (`index.php:40`). This reinforces the decision not to issue runtime requests or run tests before environment ownership and isolation are established.

## Sensitive/destructive capabilities not exercised

SaaS Owner API includes tenant provisioning, suspend/lifecycle, impersonation, migrations, backup/cleanup/archive, DB-clear, demo reset, payment/payout, staff payroll and WhatsApp-related actions. Legacy menus also expose database/backup/restore operations. These actions can affect data or external systems and were not called.

## Gaps and limitations

- No credentials/accounts or role fixtures were provided in-repository that could be safely used; no login was attempted.
- No direct URL/API authorization bypass, cross-tenant, CSRF, XSS, injection, session or ownership tests were performed.
- Client-side hidden navigation is not treated as an authorization control; server policy source was inspected, but endpoint-by-endpoint coverage is not complete.
- No active `.env`, database, proxy/TLS, provider secret, or application log contents were read.
- Permission inheritance for combined groups/jabatan and all legacy controller gates remain to be mapped.
