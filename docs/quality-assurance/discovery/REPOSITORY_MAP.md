# Repository Map

| Field | Value |
|---|---|
| Status | PHASE 0/1B source discovery; runtime remains unverified |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository | `/var/www/nos` |
| Branch / commit | `main` / `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Not established; repository and process metadata only |
| Related IDs | EVD-001..008; MOD-001..026; API-001..; DB-001..071; PER-001.. |

## PHASE 0 — Context and safety

- Current working directory and repository root are `/var/www/nos`.
- Branch is `main`; the commit above is the checked-out revision.
- The worktree was already dirty before QA documentation was created: 15 modified, 81 deleted, and 87 untracked paths (183 status entries). Changes include frontend/backend files, built assets, and uploaded files. No such content was reverted, overwritten, or inspected for user data.
- At the start of PHASE 1B, the recorded baseline remained 183 entries. The current short status shows 184 entries because the new QA directory is an additional untracked path in collapsed status output. Application source was not edited during PHASE 1B.
- `.env` exists but was not read. Runtime database values, credentials, tenant configuration, and any production data were not examined.
- Process listing showed Nginx, PHP-FPM, MariaDB, two PostgreSQL instances, and the WhatsApp bridge. Their relationship to this repository and their environment (development/staging/production) is unknown.
- `index.php` defaults `ENVIRONMENT` to `production` when `CI_ENV` is unset (`index.php:40`). No request was sent to the running service, no database connection was made, and no tests or build were run.
- Git reported permission-denied warnings for `storage/archives/`, `storage/maintenance/`, and `storage/dbclear/`; these locations were not inspected.
- Backup archive names and sizes were observed, but archive contents were deliberately not read because they may contain production data or personal information.

## Stack and architecture

| Layer | Evidence-based discovery |
|---|---|
| Backend framework | CodeIgniter 3.1.13 (`system/core/CodeIgniter.php:59`), PHP application entry at `index.php` |
| Server-rendered app | CodeIgniter controllers, models, services/libraries, and PHP views under `application/` |
| SPA | React 18 + TypeScript + React Router 6; `frontend/src/main.tsx` mounts the app and chooses `/app` basename when hosted under `/app` |
| SPA build | Vite; `frontend/vite.config.ts` writes to `../app` with `emptyOutDir: true`. Build was not run because it would replace/delete files in the already-dirty `app/` output directory. |
| Data access | CodeIgniter database library; `application/config/database.example.php` shows the MySQLi driver. Actual runtime configuration was not read. |
| API | Explicit CodeIgniter routes for `/api/v1/*` and legacy `/api/*`; shared response/auth helpers in `application/libraries/Api_v1_controller_trait.php` |
| Tenant selection | `index.php:152-153` includes `application/core/Saas_bootstrap.php`, which resolves host to tenant metadata/database and defines `NOS_TENANT_DB`; actual tenant behavior was not runtime-tested. |
| External integrations discovered by source names | AI client/services, WhatsApp gateway/Node bridge, FCM push, payment/webhook service, and document/media exporters. See `API_BACKEND_INVENTORY.md`. |
| Tests | 40 tracked PHP test files under `tests/`; none were run in this discovery phase. |

## Repository structure

```text
application/
  config/          CodeIgniter config and route table
  controllers/    Legacy controllers, SPA shell, and API controllers
  core/           Tenant bootstrap and security extension
  hooks/          Framework hooks
  libraries/      Domain services, authorization, integrations, exporters
  migrations/     One tracked migration
  models/         43 first-party model PHP files
  views/           324 PHP view files and partials
frontend/
  src/app/        SPA routing, navigation, shell, client permission guards
  src/features/   26 feature directories (modern modules/portals)
  src/lib/        API client, permissions, printing, terminology
  package.json    Vite/React/TypeScript dependency manifest
app/              Built SPA output; already has local modifications/deletions
assets/           Legacy static assets and bundled libraries
system/           CodeIgniter framework source
tests/            40 PHP test files; execution deferred
docs/             Existing project docs; QA directory was absent at start
backups/          Archives present; content intentionally not examined
uploads/          User/application uploads; content intentionally not examined
wa_bridge/        Node.js WhatsApp bridge and local dependencies
scripts/          Backup, restore, setup, and demo-data scripts
```

### First-party inventory counts

Counts are filesystem/source-file counts, not counts of runtime pages or product capabilities:

| Source set | Count | Notes |
|---|---:|---|
| `frontend/src/features/*/` | 26 directories | Includes shared portal UI and home/public/owner/role-specific areas |
| PHP controllers | 122 | Includes API and legacy controllers; not equivalent to unique modules |
| API controller files matching `Api*.php` | 28 | Includes mobile, school API, public, and SaaS owner API classes |
| PHP model files | 43 | Not a complete schema inventory |
| First-party libraries/services | 90 | Includes authorization, domain services, integration clients, exporters |
| PHP views | 324 | Includes partials/templates; not unique pages |
| First-level view directories | 42 | Includes role-specific and shared view domains |
| Tracked migrations | 1 | Not evidence that only one live schema migration exists |
| PHP test files | 40 | Not executed |

## PHASE 1B source census

The expanded static census indexes 176 TSX files and 324 PHP view files. JSX element templates are distinguished from runtime-rendered instances; no browser, HTTP, database, or test action was performed.

| Inventory | Count and evidence |
|---|---|
| Modern feature folders | 26 (`frontend/src/features/*`); `FTR-001..026` map one-to-one to `MOD-001..026` |
| React page surfaces | 32 identified, including the not-found fallback; see `PAGE_FEATURE_SOURCE_INDEX.csv` |
| React route declarations | 26 in `App.tsx`, 10 in `PublicApp.tsx`; wrappers, redirects and fallback declarations are included |
| Interactive source records | 3,833 JSX templates + 5,334 PHP HTML/control candidates; `INTERACTIVE_ELEMENTS_STATIC.csv` |
| React event-prop occurrences | 2,178 across the JSX census; this is not a unique callback-function count |
| PHP inline event attributes | 565 across PHP view tags; lifecycle handlers may be included |
| Legacy JS event-binding patterns | 493 in 75 non-minified files under `assets/app/js`; eight minified files were excluded |
| API route rows | 696: 656 literal v1 keys, 12 master-resource loop keys, six CBT master loop keys, and 22 legacy API keys |
| API helper callsites | 567 in TSX; 540 map to 556 route keys by exact or finite candidate traces, 27 remain unresolved |
| View/component/source index | 568 rows in `PAGE_FEATURE_SOURCE_INDEX.csv`, including page surfaces, route declarations, TSX files and PHP views |

Machine-readable evidence:

- `INTERACTIVE_ELEMENTS_STATIC.csv` — source ID, module/page, tag, label evidence, line, handler candidates, endpoint/route mapping, permission clue and confidence.
- `API_ROUTE_MATRIX.csv` — literal and loop-generated API route keys with controller/method targets and discovered React helper callers.
- `DYNAMIC_API_CALL_TRACE.csv` — 15 dynamic/parameterized helper callsites expanded to 72 finite route candidates.
- `PAGE_FEATURE_SOURCE_INDEX.csv` — page IDs, feature/module IDs, route declarations, TSX source files and PHP view-template IDs.
- `LEGACY_SCRIPT_EVENT_BINDINGS.csv` — first-party legacy JS event-binding source locations and selectors where statically derivable.

## Evidence register

| ID | Evidence |
|---|---|
| EVD-001 | `git status --short --branch`, `git rev-parse HEAD`, and top-level tracked paths captured before adding QA docs |
| EVD-002 | `composer.json`, `frontend/package.json`, `frontend/vite.config.ts`, `system/core/CodeIgniter.php:59` |
| EVD-003 | `frontend/src/main.tsx`, `frontend/src/app/App.tsx`, `frontend/src/app/navigation.ts` |
| EVD-004 | `application/config/routes.php`, `application/controllers/Appspa.php`, API controller files |
| EVD-005 | `application/core/Saas_bootstrap.php`, `application/config/config.php`, `application/libraries/Api_v1_policy.php`, `application/libraries/Api_v1_controller_trait.php` |
| EVD-006 | `assets/app/db/database.json`, `application/migrations/20261128000000_create_bk_audit_log.php`; database/backups not opened |
| EVD-007 | `tests/*.php` file inventory; no command or test case execution |
| EVD-008 | Process metadata and permission warnings from read-only filesystem inspection; no runtime requests |

## Known limitations

- This is a source inventory of the current worktree, not a clean-commit or release build assessment.
- Runtime discovery, browser inspection, data integrity checks, and endpoint response verification are blocked until an explicitly safe, isolated environment is identified.
- The application has multiple UI generations and a large legacy route surface. Counts distinguish source declarations from unique runtime instances.
- A static schema JSON is available, but it does not establish the live schema or its completeness.
- No line-by-line inventory of every legacy view conditional, every generated component instance, or every dynamic API URL is asserted complete. See `DISCOVERY_COVERAGE_REPORT.md`.
