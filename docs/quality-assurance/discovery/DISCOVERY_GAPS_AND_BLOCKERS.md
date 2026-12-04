# Discovery Gaps and Blockers

| Field | Value |
|---|---|
| Status | Open; discovery remains PARTIAL |
| Version | 1.1 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Not established; no application request was made |
| Related documents | `REPOSITORY_MAP.md`, `DISCOVERY_COVERAGE_REPORT.md`, `STATIC_TRACEABILITY_MATRIX.md`, `API_BACKEND_INVENTORY.md`, `SECURITY_PERMISSION_INVENTORY.md` |

## Safety and runtime blockers

1. Runtime environment is not established. The application entrypoint defaults to production when `CI_ENV` is unset, and relevant web/database processes were active. No application was launched, no HTTP request was made, and no browser or API session was opened.
2. No isolated test database, staging URL, authorized test accounts, or external-service sandbox was established. No database query, test, build, login, write action, message, upload, export, payment or maintenance operation was performed.
3. `.env`, credentials, database contents, logs, backups and uploaded user data were not read. `storage/dbclear/`, `storage/maintenance/` and `storage/archives/` were inaccessible to the current process and were not inspected.
4. The worktree was already dirty before QA work. The original source state was preserved; PHASE 1B changes are limited to documentation under this discovery directory.

## Static traceability gaps

| Gap | Evidence / denominator | Consequence |
|---|---|---|
| Dynamically composed API paths | 567 React helper calls; 525 exact-path calls and 15 additional finite dynamic/parameterized callsites map to route candidates; 27 remain unresolved. | Keep unresolved relationships UNKNOWN; do not call them missing endpoints or defects. |
| UI callback edges | 3,833 JSX candidates; 376 UIE rows have endpoint candidates, and all 376 now have finite route ID candidates. Callback linking uses local identifier/declaration analysis. | Static relation is a candidate; runtime call graph and action completion are not proven. |
| Legacy JS → rendered control/API | 493 event-binding occurrences across 75 non-minified `assets/app/js/` files. Eight minified app scripts are excluded. | Some selectors and handlers cannot be joined to a specific PHP view/control or backend request. |
| Legacy PHP view reachability | 324 templates; 85 match a literal view-loader reference in scanned application PHP, 239 have no literal reference found. | Dynamic loaders, framework conventions, role conditions and controller indirection may explain candidates; none is declared unused. |
| Legacy request endpoints | Static patterns were found for jQuery/AJAX and fetch in `assets/app/js/` and PHP views, but a complete request URL → route → controller mapping was not established. | Legacy callers are not fully represented by React helper route coverage. |
| Backend authorization | All 696 API route targets resolve statically to controller/method names. Per-route permission checks, ownership and tenant scoping were not exhaustively mapped. | Route resolution is not an authorization finding or security PASS. |
| Database effects | Static schema descriptor has 71 tables/778 column descriptors; no handler-to-table mapping is complete. | Live schema, persistence, transaction and integrity behavior remain unknown. |
| Business requirements | Eight workflow families are reconstructed. Many tab-level validation, approval, reversal, arithmetic and error rules are not explicit in source. | Unstated rules remain NEEDS BUSINESS OWNER CONFIRMATION. |

## Source areas not exhaustively examined

- `assets/plugins/` and other vendored third-party assets: not reviewed as application-owned interaction logic.
- Eight minified files in `assets/app/js/`: excluded from event-binding parsing; generated/minified contents are not a reliable primary source.
- The remaining JavaScript files under `assets/` outside `assets/app/js/`: not exhaustively indexed. The tree includes bundled libraries and vendor code.
- `system/` CodeIgniter framework internals: framework behavior was not audited line-by-line.
- `wa_bridge/` runtime and its local dependencies: no bridge request or full source audit was performed.
- `application/controllers/`, `application/libraries/` and models: file/domain inventories and route targets were cross-checked, but every method/call graph/query was not exhaustively mapped.
- `application/views/` scripts and dynamic view expressions: HTML candidates were indexed, but all view-to-controller and view-to-JS relationships were not resolved.
- Runtime role/tenant variants, feature flags, generated controls, browser DOM, and conditional API responses are unobservable without a safe runtime.

## Required conditions to close these gaps

- Establish a separately authorized non-production environment with a verified isolated database and external-service sandbox before any runtime check.
- Obtain safe test identities for each role/tenant condition without using production accounts or personal data.
- Resolve dynamic API URL builders and legacy request handlers from the actual source callsite/route/controller chain.
- Reconcile the 239 PHP view-template candidates and dynamic view-loader conventions.
- Map endpoint methods to server-side authorization, data ownership, service effects and database tables.
- Obtain business-owner confirmation for rules not present in the repository.

No source fix or test-execution phase was started.
