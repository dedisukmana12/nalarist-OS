# Business Logic & Workflow Map

| Field | Value |
|---|---|
| Status | Source-level workflow reconstruction; business acceptance and runtime behavior are unverified |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | No runtime actions or data inspection |
| Related IDs | WFL-001..; MOD-001..026; API-001..; DB-001..071; PER-001.. |

## Workflow traceability

### WFL-001 — School user session and application bootstrap

`User opens /app`  
→ `frontend/src/app/App.tsx` requests `/api/v1/bootstrap`  
→ `Api_v1::bootstrap()` builds user/school/tenant/period context  
→ `Api_v1_policy` resolves groups, active teacher/jabatan assignments, module permissions and feature flags  
→ `navigation.ts` filters links; `ProtectedRoute` guards route render  
→ module page receives bootstrap data.

**Initial conditions:** active session and account; tenant resolves; bootstrap endpoint succeeds.  
**State/data:** reads account/group/tenant/school/academic period data.  
**Failure path seen in source:** shell shows load error/retry; API returns authentication/permission errors; unauthenticated API client redirects to `/auth`.  
**Unknown:** business owner-approved role/tenant expectations; actual behavior under this deployment.

### WFL-002 — Student portal and exam access

`Student navigates to portal/exam`  
→ `SiswaPortal.tsx` dispatches dashboard/learning/exam sections  
→ `/api/v1/siswa/*` controller family  
→ `Api_v1_siswa::context()` requires authenticated student permission and maps account username to `master_siswa`  
→ active period/class determines learning and schedule data  
→ CBT services handle exam schedule/session/answer workflows  
→ student UI renders portal or exam room.

**State/data:** `master_siswa`, `kelas_siswa`, active period, learning and `cbt_*` entities.  
**Permission/feature:** student role and CBT feature for CBT actions.  
**Safety:** exam writes and submissions were not exercised.

### WFL-003 — Parent portal and child-scoped views

`Parent chooses child/section`  
→ `OrangtuaPortal.tsx` loads linked children and query-string child ID  
→ `/api/v1/orangtua/*` APIs and `Orangtua_portal_service`  
→ server must constrain child records to the authenticated parent relationship  
→ academic, exams, finance, services, announcements and safety views render.

**State/data:** parent-child mapping and child data across attendance, academic, finance and safety areas.  
**Unknown:** exact ownership query coverage, business rules for each request and actual linked-account behavior; no runtime scope test.

### WFL-004 — PPDB public registration and applicant portal

`Applicant opens public PPDB`  
→ public UI reads overview  
→ registration/login/status endpoints under public API  
→ `Public_service` validates and processes the applicant; document/payment uploads use dedicated paths  
→ portal reflects status and file state.

**State/data:** applicant/PPDB records and uploaded documents/payment evidence.  
**External/data risks:** file processing and applicant PII; no registration, upload, or payment interaction was run. Legacy write URLs are blocked by route mappings.

### WFL-005 — Alumni OTP, forum and RSVP

`Alumni requests/validates OTP`  
→ public API and `Public_service` establish alumni session  
→ authenticated alumni can interact with forum/comment/like/RSVP actions  
→ external WhatsApp gateway may be involved in OTP delivery.

**State/data:** alumni identities, community posts/comments and event RSVP records.  
**External/data risks:** real message delivery and personal information; neither was triggered.

### WFL-006 — SaaS tenant resolution and school request

`HTTP host arrives`  
→ `Saas_bootstrap.php` loads environment constants and queries SaaS master mapping when enabled  
→ tenant code/name/database/features/status are selected  
→ school request runs on the resolved tenant database; suspended/expired or soft-read-only states alter request handling.

**State/data:** SaaS master domain/tenant/package records and isolated tenant database/session/upload paths.  
**Unknown:** active host mapping, real flags, which processes belong to this checkout and tenant-isolation behavior under deployment.

### WFL-007 — SaaS Owner backoffice lifecycle

`Owner/accounting/staff_ops authenticates`  
→ separate SaaS Owner API session/bootstrap  
→ role-conditioned data and action tabs in `SaasOwnerPage.tsx`  
→ actions may update packages, leads, partners, invoices/receipts, payroll, AI credits, tenant provisioning/suspension, migrations, backup/maintenance, or impersonation
→ audit/report outputs.

**Safety:** operations include destructive/data-sensitive or financial effects. No action was submitted.

### WFL-008 — School module CRUD and integrations (family)

`Authorized staff uses module form/table`  
→ React handler in a module directory  
→ `apiFetch`/upload/download helper  
→ matching `/api/v1/<domain>/*` controller and service/model  
→ school database and API response  
→ query state/table/toast/dialog refresh.

Domains identified include master data, attendance, e-learning, curriculum, CBT, report cards, student finance/institutional finance, SDM, safety, library, sarpras, humas, public website and AI Studio.

Exact field validations, approval/state transitions, arithmetic rules, transaction boundaries, callback-to-endpoint matching and error behavior are not fully reconstructed for every feature. Where repository evidence is insufficient, business requirements remain **UNKNOWN / NEEDS BUSINESS OWNER CONFIRMATION** rather than inferred.

## Cross-cutting rules visible in source

- Tenant and feature gates are evaluated server-side for API policy and also used to filter client navigation.
- The school API uses a shared JSON success/error envelope and pagination bounds in `Api_v1_controller_trait.php`.
- State-changing school API calls use CSRF support; the session-based API client attaches CSRF headers for non-GET operations.
- Student identity is derived from the logged-in user, rather than accepted as an arbitrary student identifier in the student API context.
- Active academic period and class relationships are used in student portal and authorization-related data paths.
- Public writes have explicit method/feature checks and service exception handling in `Api_v1_public.php`.
- Tenant soft-read-only handling rejects write verbs except login/logout routes in bootstrap/common API policy code.

These statements describe source behavior only. They are not observed outcomes or approvals of business correctness.

## PHASE 1B traceability expansion

- The eight `WFL-*` entries above remain workflow families reconstructed from source; they are not an exhaustive catalogue of every tab-level or legacy workflow.
- `INTERACTIVE_ELEMENTS_STATIC.csv` assigns source-level UIE IDs and records callback candidates, endpoint paths, route IDs, backend controller/method targets and permission clues where extractable.
- `API_ROUTE_MATRIX.csv` contains 696 API route records. Static checks found the target controller and method for all rows, including 12 routes expanded from the master-resource loop and six from the CBT master loop.
- React contains 567 API-helper callsites. 525 callsites match exact paths; 15 additional dynamic/parameterized callsites map to 72 finite candidate route keys in `DYNAMIC_API_CALL_TRACE.csv`. Twenty-seven helper callsites remain **UNKNOWN**, not defects.
- Eight source UIE rows that previously had endpoint candidates without route IDs now carry finite route-ID sets. Other UIE events do not prove an API call; they may update local state, navigate, open dialogs, invoke shared callbacks, or depend on a runtime condition.
- Server-side validation, authorization, database writes, external effects, response feedback and rollback behavior have not been independently observed. Where business requirements are not stated in source, retain **NEEDS BUSINESS OWNER CONFIRMATION**.

## Evidence references

- `frontend/src/app/App.tsx`, `frontend/src/lib/api-client.ts`, `frontend/src/app/navigation.ts`
- `application/controllers/Api_v1.php`, `application/controllers/Api_v1_siswa.php`, `application/controllers/Api_v1_orangtua.php`
- `application/controllers/Api_v1_public.php`, `application/libraries/Public_service.php`
- `application/core/Saas_bootstrap.php`, `application/libraries/Api_v1_policy.php`
- `application/controllers/Api_v1_saasowner.php`, `application/libraries/Saas_backoffice_service.php`
- `application/config/routes.php`, `assets/app/db/database.json`

## Limitations

No real records, schemas, API responses, logs, network traces, test accounts, or product requirements were used. The workflows are implementation-derived, not approved business specifications. No flow is marked runtime PASS.
