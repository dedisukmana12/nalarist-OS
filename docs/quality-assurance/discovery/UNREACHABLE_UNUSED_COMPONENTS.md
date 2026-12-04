# Unreachable / Unused Source Candidates

| Field | Value |
|---|---|
| Status | Static candidate review; no component declared unused |
| Version | 1.1 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | No runtime routing or component visibility check |
| Related documents | `MENU_PAGE_INVENTORY.md`, `MODULE_INVENTORY.md`, `STATIC_TRACEABILITY_MATRIX.md`, `DISCOVERY_GAPS_AND_BLOCKERS.md` |

## React source import graph

- 200 `.ts`/`.tsx` files under `frontend/src/` were checked for relative static imports and literal dynamic imports.
- All 176 TSX files have at least one resolved local import edge except `frontend/src/main.tsx`, which is the application entrypoint and therefore expected to have no inbound import from within `frontend/src/`.
- No React feature component was identified as a zero-inbound-import candidate by this bounded check.
- This is not proof every imported component is reachable at runtime: route conditions, lazy loading, exports, feature flags, role conditions and parent rendering can still make a component unavailable.

## Legacy PHP view reachability candidates

| Measure | Result |
|---|---:|
| PHP view templates indexed | 324 |
| Distinct literal view-loader path strings found | 658 |
| View templates matched by at least one literal loader reference | 85 |
| Templates with no literal loader reference found | 239 |

The 239 unmatched templates receive `PAG-VIEW-*` IDs in `PAGE_FEATURE_SOURCE_INDEX.csv`, but are **not** classified as unused or unreachable. CodeIgniter view helpers, dynamically selected view names, role conditions, includes and route/controller conventions may load them indirectly. Source method-by-method reachability was not fully resolved.

## Route/page candidates

- All 20 school navigation entries statically match a school route path.
- `App.tsx` and `PublicApp.tsx` have 36 route declarations indexed; the route table includes wrappers, index routes, redirects and fallback elements.
- SaaS Owner and root/landing surfaces are selected by conditions in the top-level app component rather than those nested route declarations.
- The 696 API route records statically resolve to controller/method targets. 484 route keys have exact React API-helper callsites; another 72 finite dynamic candidate route edges are cross-referenced in `DYNAMIC_API_CALL_TRACE.csv`. The remaining route keys may be used by legacy clients, external clients or not at all; no orphan conclusion is made.
- Twenty-seven React helper calls still have no resolved route relationship. These are **UNKNOWN** relationships, not confirmed missing backend routes.

## Follow-up needed

To establish runtime reachability, use an authorized isolated environment and inspect role/tenant-specific menus, route loads, view resolution, lazy components and dynamic request construction. No such runtime step was performed in this phase.
