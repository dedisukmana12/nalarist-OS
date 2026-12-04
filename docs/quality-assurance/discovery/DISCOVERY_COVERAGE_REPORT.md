# Discovery Coverage Report

| Field | Value |
|---|---|
| Status | PARTIAL — static discovery and cross-checks recorded; runtime discovery blocked |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Unknown; deployment safety not established |
| Related documents | All documents in this `discovery/` directory |

## PHASE 1B authoritative update

The earlier Phase 0/1 pattern-search estimates below are superseded where they differ from the expanded census. Current indexed totals are 3,833 React JSX control candidates, 5,334 PHP HTML/control candidates, 567 React API-helper callsites and 696 API route records. Definitions, exact file/line evidence, and traceability percentages are in [`STATIC_TRACEABILITY_MATRIX.md`](./STATIC_TRACEABILITY_MATRIX.md) and its linked CSV files.

The 567 helper callsites split into 525 exact-path matches, 15 additional finite dynamic/parameterized source traces, and 27 unresolved callsites. The 15 resolved callsites expand to 72 route candidates. This is source-level coverage only; actual rendered instances, API behavior and data persistence remain unverified.

## Discovery statistics and denominator definitions

Counts below describe source-level artifacts only. They do not prove unique visible runtime objects or functional behavior.

| Inventory category | Observed count | Denominator / definition |
|---|---:|---|
| Frontend feature directories | 26 | First-level `frontend/src/features/*` source directories |
| SPA top-level school navigation | 20 | `navigationGroups` item declarations |
| Legacy admin sidebar links | 118 | Literal `link` declarations in administrator sidebar |
| Legacy teacher sidebar links | 99 | Literal `link` declarations in teacher sidebar |
| Legacy menu label declarations | 133 admin; 112 teacher | Literal `name` declarations including parent/group/conditional labels; overlapping definitions |
| Authenticated app route JSX declarations | 26 | `<Route` occurrences in `App.tsx`, includes wrappers/index/fallback, not 26 unique pages |
| Public route JSX declarations | 10 | `<Route` occurrences in `PublicApp.tsx`, includes layout/index/wildcard |
| PHP controllers | 122 | Tracked first-party controller PHP files |
| API controller files | 28 | Files matching `Api*.php` |
| API v1 route keys | 674 | 656 literal `/api/v1/` keys plus 18 keys from the `masterResource` and `cbtMaster` loops |
| Legacy API route keys | 22 | Non-v1 `/api/` route keys |
| PHP models | 43 | First-party model PHP files |
| First-party libraries/services | 90 | First-party PHP library files |
| PHP view files | 324 | `application/views/**/*.php`; includes partials/templates |
| First-level PHP view directories | 42 | Directories beneath `application/views/` |
| Static schema tables / declared columns | 71 / 778 | Top-level table descriptors/column descriptors in `assets/app/db/database.json` |
| Tracked database migrations | 1 | First-party migration files in `application/migrations/` |
| PHP test files discovered | 40 | Tracked `tests/*.php`; execution not included in Phase 0/1 |
| TSX files parsed | 176 | All current `frontend/src/**/*.tsx` files; no rendered instance count |
| React JSX control candidates | 3,833 | Native/custom/event/role/focus/navigation source templates; not runtime instances |
| React event-prop occurrences | 2,178 | Attribute occurrences, not unique callbacks |
| PHP interactive/control candidates | 5,334 | All 324 view files; includes role/event markup and lifecycle-event candidates |
| PHP inline event attributes | 565 | `on*` attributes; some are non-user lifecycle events |
| Legacy JS binding patterns | 493 | 75 non-minified scripts under `assets/app/js/`; eight minified scripts excluded |
| React API-helper callsites | 567 | AST calls in TSX; 540 mapped to exact or finite route candidates, 27 unresolved |
| API route matrix rows | 696 | 656 literal v1 + 18 generated v1 + 22 legacy API keys |

## Coverage dimensions

| Dimension | Status | Evidence / interpretation |
|---|---|---|
| Repository structure | **Source-mapped** | Root, stack manifests, backend/frontend/tests/docs structure, tracked file counts mapped. Several storage directories denied access. |
| Module discovery | **Broad static map** | 26 frontend feature directories plus legacy controller/view domains. Unique product-module denominator is not canonical. |
| Menu/page discovery | **Partial static cross-check** | 20 SPA menu items matched to route cases; role-specific portals/public/owner/legacy sources found. Runtime visibility and exhaustive legacy link resolution remain unverified. |
| Interactive element discovery | **Static source census indexed; runtime partial** | 9,167 React/PHP source records have IDs, source line and available handler/API/permission clues. Legacy JS bindings are separately indexed; rendered instances and all external handler joins remain unknown. |
| Backend/API mapping | **Static route-to-method census** | 696 API route keys resolve to controller/method targets. 540/567 React helper callsites map to route candidates; 27 path relationships remain unresolved. HTTP methods, authorization enforcement and data effects are not proven. |
| Database/data map | **Static schema subset** | 71-table JSON descriptor plus models/migration mapped. Live schema, full SaaS master schema, relations and data state unknown. |
| Security/permissions | **Static controls identified** | Auth, client and server permission policy, tenant, CSRF and special roles found. No permission matrix executed. |
| Business workflows | **Core flows reconstructed from source** | Eight workflow families documented. No business-owner-confirmed expected outcomes or runtime evidence. |
| Source traceability | **Measured by bounded denominator; overall incomplete** | 20/20 SPA navigation paths match route paths; 540/567 React helper calls map to route candidates (95.2%); 556/696 API routes have direct/dynamic caller candidates; 85/324 PHP views have a literal loader reference. No total UI-to-database percentage is defensible. |
| Runtime discovery | **0 verified pages / environment not safe to probe** | No browser request, login or application action. This is not “0 pages exist”; runtime denominator is unknown. |
| AI test execution | **0 executed in this phase** | 40 existing test files discovered; none run because task is Phase 0/1 and safety/environment are unresolved. |
| Human verification | **NOT STARTED** | No human run or result exists. |

## Cross-check evidence

1. **SPA navigation ↔ app route tree:** 20 main navigation declarations correspond to the 20 school module route cases in `App.tsx`; home, student, parent, public, owner and fallback cases are additional route surfaces.
2. **Public portal ↔ redirects/API:** public React routes and `Appspa` redirects align by path family; legacy PPDB/alumni/lead writes route to blocked handlers.
3. **Legacy navigation ↔ routes/controllers:** admin and teacher menus contain 118/99 link declarations; `routes.php` has controller-to-module redirect mappings and 122 controller files. Full one-to-one linkage is not established.
4. **API clients ↔ backend routes:** AST analysis found 567 React helper callsites; 525 map by exact normalized path and 15 additional dynamic/parameterized callsites map to 72 finite candidate route edges. 27 helper callsites remain unresolved. Route/controller evidence is in `API_ROUTE_MATRIX.csv` and `DYNAMIC_API_CALL_TRACE.csv`.
5. **API policy ↔ UI permission model:** frontend permission types/filters and server `Api_v1_policy` both cover module/ability concepts. Server-side checks remain the security boundary; per-endpoint enforcement was not fully counted.
6. **Backend ↔ database:** 43 model files and domain services coexist with the 71-table static JSON schema and one tracked migration. The descriptor is not proven comprehensive or current.
7. **Build output ↔ source:** Vite outputs to `app/` with `emptyOutDir: true`, while generated bundle files and `app/index.html` are already locally modified/deleted/untracked. Build intentionally not run.

## Blockers and investigation limitations

- Environment is unconfirmed; `index.php` defaults to production mode. Nginx/PHP-FPM and database services are active, so runtime requests could target live data.
- `.env` exists but was not read; no approved test database, staging URL, test accounts, or sandbox integrations were established.
- Repository was already dirty across 183 paths before these docs. Uploads and backup files may contain personal/production data and were not opened.
- Storage directories are partly inaccessible to the current process.
- No runtime page enumeration, role/tenant menu rendering, API request trace, database schema inspection, data integrity verification, or behavior validation was done.
- Static source parser/search counts do not fully enumerate runtime-generated controls, runtime conditional features, the 27 unresolved React API helper callsites, or every legacy AJAX/API action. 239 PHP view templates lack a literal loader reference and are not classified as unused.
- Product requirements/business rules are not fully present in code; unverified rules remain UNKNOWN/NEEDS BUSINESS OWNER CONFIRMATION.

## Next actions (for a later, separately authorized phase)

1. Establish an isolated non-production environment, confirm its database and external-service sandbox, and identify safe test accounts.
2. Reconcile this source inventory with runtime-rendered menus/routes for each role and tenant configuration.
3. Resolve dynamic API method/controller mappings and create per-control traceability for UIE entries.
4. Verify the actual schema/relationships using a read-only test database snapshot that contains no production personal data.
5. Only then plan test execution; do not run the discovered tests until their fixtures and side effects have been inspected.

Discovery remains **PARTIAL**, not complete. The static source cross-checks are recorded, but runtime discovery and fine-grained interactive traceability are open.
