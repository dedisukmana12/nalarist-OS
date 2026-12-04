# Static Traceability Matrix

| Field | Value |
|---|---|
| Status | Static source traceability; runtime and behavior verification not performed |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Not established; no runtime request or database access |
| Related documents | `MODULE_INVENTORY.md`, `MENU_PAGE_INVENTORY.md`, `INTERACTIVE_ELEMENTS_INVENTORY.md`, `API_BACKEND_INVENTORY.md`, `DATABASE_DATA_MAP.md`, `SECURITY_PERMISSION_INVENTORY.md`, `BUSINESS_LOGIC_WORKFLOW_MAP.md` |

## ID and evidence scheme

| Prefix | Scope |
|---|---|
| `FTR-001..026` | One-to-one with modern `MOD-001..026` feature directories |
| `MOD-L-001..042` | First-level PHP view source domains; not asserted business modules |
| `PAG-001..034` | React page surfaces, including portals, module pages and fallback |
| `PAG-VIEW-0001..0324` | PHP view source templates; not proof of navigability |
| `UIE-TSX-*`, `UIE-PHP-*` | Interactive/control source candidates with file and line |
| `API-ROUTE-0001..0696` | API route key and controller/method record |
| `JSB-LEG-0001..0493` | Legacy JS event-binding source occurrence |
| `WFL-001..008` | Reconstructed workflow families |

Machine-readable evidence:

- [`INTERACTIVE_ELEMENTS_STATIC.csv`](./INTERACTIVE_ELEMENTS_STATIC.csv) — 9,167 UI/control source records.
- [`API_ROUTE_MATRIX.csv`](./API_ROUTE_MATRIX.csv) — 696 API route records and direct exact-path frontend helper callsites.
- [`DYNAMIC_API_CALL_TRACE.csv`](./DYNAMIC_API_CALL_TRACE.csv) — 15 parameterized/dynamic helper callsites expanded to 72 finite candidate route edges.
- [`PAGE_FEATURE_SOURCE_INDEX.csv`](./PAGE_FEATURE_SOURCE_INDEX.csv) — page surfaces, route declarations, TSX files and PHP views (568 records).
- [`LEGACY_SCRIPT_EVENT_BINDINGS.csv`](./LEGACY_SCRIPT_EVENT_BINDINGS.csv) — 493 legacy JS binding source occurrences.

Each CSV row carries the repository snapshot commit and generation date. The exact source path and line are included where applicable. CSV callback-to-API edges are static candidates and must not be interpreted as runtime execution evidence.

## Discovery denominators and results

| Source / relationship | Denominator | Result | Interpretation |
|---|---:|---:|---|
| Modern feature folders | 26 | 26 assigned `MOD` and `FTR` IDs | Source taxonomy only; not a canonical count of business modules |
| React page surfaces | 32 | 32 assigned `PAG` IDs, including not-found fallback | 31 functional surfaces plus one fallback; runtime rendering unknown |
| App / public route declarations | 36 | `App.tsx` 26; `PublicApp.tsx` 10 | Includes wrappers, index routes, redirects and fallback |
| School SPA navigation | 20 | 20 matched to route paths | Static comparison of `navigation.ts` and `App.tsx` |
| PHP view templates | 324 | 324 assigned `PAG-VIEW` IDs across 42 source domains | A template can be a partial or dynamically loaded view |
| TSX source | 176 | 176 parsed; 11,879 JSX element declarations visited | Includes local worktree files; no runtime rendering |
| JSX control candidates | 3,833 | Indexed with `UIE-TSX-*` IDs | 1,500 lowercase native controls, 2,017 recognized custom controls, 316 other event/role/focus/navigation candidates |
| React event-prop occurrences | 2,178 | Found in JSX attributes | Occurrences, not unique handlers or completed actions |
| PHP HTML/control candidates | 5,334 | Indexed with `UIE-PHP-*` IDs | Includes native controls, role/focus/inline-event markup and some lifecycle-event candidates |
| PHP inline event attributes | 565 | Source attributes indexed | Includes non-user lifecycle events such as load/error |
| Legacy JS event bindings | 493 | 75 non-minified files scanned under `assets/app/js/` | Eight minified files excluded; selector match to rendered controls is not proven |
| API route keys | 696 | 656 literal v1 + 12 master-loop-generated + 6 CBT-loop-generated + 22 legacy API | All statically resolve to a controller/method target |
| React API-helper callsites | 567 | 540 associated with route candidates; 27 unresolved | 525 exact-path callsites plus 15 finite dynamic/parameterized callsites |
| Normalized API path patterns | 496 | 484 exact patterns + 12 finite dynamic patterns map to route candidates | Queries removed; 27 other helper calls remain unresolved |
| React API route keys with callers | 696 | 484 exact-path route keys + 72 finite dynamic candidate route keys = 556; 140 have no mapped React caller | Candidate edges are static, not requests; unmatched routes are not declared unused |
| Literal PHP view references | 324 views | 85 views have a literal loader reference; 239 do not | The remaining views may be reached through dynamic loaders or framework conventions |

## Cross-check results

1. **Navigation → routes:** all 20 top-level school menu declarations have matching route paths. Student, parent, public, SaaS Owner and fallback surfaces are separate from that menu.
2. **Routes → page/source implementation:** 26 `App.tsx` and 10 `PublicApp.tsx` route declarations are indexed. SaaS Owner and root/landing dispatches are conditional branches outside those route trees. No runtime page load was attempted.
3. **Routes → controller methods:** 696 API route records resolve statically to controller files and method names, including 12 `masterResource` routes at `application/config/routes.php:784` and six `cbtMaster` routes at lines 817-818.
4. **UI → handler:** 2,178 React event-prop occurrences and 565 PHP inline event attributes are recorded. The JSX callback resolution is a source candidate; external legacy bindings are listed separately.
5. **Handler/API → route:** 525/567 helper calls map by exact normalized path. Twelve finite selector/type path patterns and three parameterized/wrapper callsites map to another 72 route candidates in `DYNAMIC_API_CALL_TRACE.csv`, for 540/567 callsites with a route candidate. Twenty-seven callsites remain unresolved. All eight previously unresolved UIE endpoint rows now carry finite route ID sets.
6. **Route → backend → database:** route targets are mapped to handlers, but every handler has not been exhaustively mapped to all model/table reads and writes. The 71-table JSON descriptor is not a verified live schema.
7. **Frontend permissions → backend authorization:** the SPA uses permission/feature filters and protected route wrappers. Per-endpoint backend authorization is not exhaustively reconciled; route registration does not itself prove access control.
8. **Legacy views/components:** 239 PHP view templates have no literal loader reference found in the scanned PHP sources. These are candidates for reachability review, not proven unused pages.

## Coverage interpretation

- **Static source scan:** all 176 TSX files and all 324 PHP view files in the scoped source trees were parsed/scanned. The semantic classifier is heuristic and cannot reveal dynamic DOM or runtime state.
- **Static route/page cross-check:** 20/20 top-level navigation paths match; all 36 React route declarations and 32 page surfaces are indexed.
- **Static API callsite traceability:** 540/567 helper callsites (95.2%) map to exact or finite candidate route keys. The remaining 27 (4.8%) are unresolved; no failure is inferred.
- **Route-key caller coverage:** 556/696 route keys (79.9%) have a direct or finite dynamic React caller candidate. Another 140 have no mapped React caller; this is not proof of unreachability.
- **Legacy PHP reachability:** 85/324 (26.2%) templates have literal view-loader references. This is not a route coverage percentage because dynamic loaders and framework conventions were not resolved.
- **Runtime discovery and AI test execution:** no pages, controls, APIs or data were exercised. Runtime counts and behavior coverage are **UNKNOWN / NOT RUN**.
- **Human verification:** **NOT STARTED**.

## Decision

Discovery remains **PARTIAL**. Static source and route cross-checks are materially expanded, but runtime-rendered instances, 27 unresolved helper paths, 239 PHP view references, endpoint-level authorization/data mapping, live schema and business-owner-approved rules remain unresolved.
