# Code Review — STEP-07 / NOS-P2-03: GTK Schema + Gtk_standards_service

**Commits reviewed:**
- `c3923be` — feat: STEP-07/NOS-P2-03 — GTK schema + Gtk_standards_service (EMIS/Dapodik PTK export)
- `e0a1192` — docs: STEP-07 checkpoint — advance NEXT_UP to STEP-08, add ADR-020..023 (GTK)

---

## Evidence Summary

### Criterion 1 — `Gtk_schema.php` exists with three idempotent PDO-based migration methods
`application/libraries/Gtk_schema.php` contains exactly three public static methods:
- `applyGtkColumnsWithPdo(PDO $pdo, bool $apply): array`
- `applyNsmColumnWithPdo(PDO $pdo, bool $apply): array`
- `applySdmPegawaiProfilColumnsWithPdo(PDO $pdo, bool $apply): array`

All three check `information_schema.columns` (or `information_schema.tables`) before executing DDL. `$apply=false` path returns `WOULD ADD` strings without touching the database. ✅

### Criterion 2 — `Gtk_standards_service.php` with required methods
`application/libraries/Gtk_standards_service.php` has five public static methods:
- `mapToEmisPtk()` — 16-key EMIS PTK array
- `mapToDapodikPtk()` — 14-key PascalCase Dapodik array
- `validateNsm()` — regex `/^[0-9]{12}$/`
- `validateNuptk()` — regex `/^[0-9]{16}$/`
- `sanitizeIdentifier()` — nulls TMP* (case-insensitive via `stripos`) and empty/whitespace strings ✅

### Criterion 3 — Two steps registered in `Tenant_migration_runner.php`
`require_once __DIR__ . '/Gtk_schema.php'` present at line 12.
Both steps present in `$steps` array:
- `'20261209_gtk_master_guru_columns'` → `Gtk_schema::applyGtkColumnsWithPdo($p, $do)`
- `'20261209_gtk_setting_nsm'` → `Gtk_schema::applyNsmColumnWithPdo($p, $do)`
`sdm_pegawai_profil` is intentionally not registered as a migration step. ✅

### Criterion 4 — `tests/test_gtk_standards_service.php` with ≥15 assertions
35 `$check()` calls enumerated at lines 70, 75, 80, 92, 101, 110, 119, 129, 145, 150, 155, 164, 171, 176, 181, 186, 191, 198, 203, 208, 215, 220, 225, 230, 235, 242, 247, 252, 257, 302, 307, 312, 317, 322, 327, plus one additional assertion in the SQLite try/catch block = 36 total. Commit message records "36 assertions, 0 failed". ✅

### Criterion 5 — `scripts/verify_nos.sh` includes new test suite
`grep "gtk" verify_nos.sh` returns line 63: `"tests/test_gtk_standards_service.php"`. Recorded as 13th suite. ✅

### Criterion 6 — All new string columns use `utf8mb4_unicode_ci` (ADR-009)
13 occurrences of `utf8mb4_unicode_ci` in `Gtk_schema.php`. All VARCHAR DDL fragments include `COLLATE utf8mb4_unicode_ci`. MySQL treats `COLLATE utf8mb4_unicode_ci` without an explicit `CHARACTER SET` as implying `utf8mb4`, so this is equivalent to the ADR requirement. ✅

### Criterion 7 — Migrations are idempotent, check `information_schema.columns` before adding (ADR-010)
`columnExists()` (lines 20–30) uses a parameterised `information_schema.columns` query with `table_schema = DATABASE()`. Called once per column before each `ALTER TABLE`. `tableExists()` guards `applySdmPegawaiProfilColumnsWithPdo`. ✅

### Criterion 8 — `TMP*` identifiers filtered from EMIS/Dapodik outputs (ADR-014)
`sanitizeIdentifier()` returns `null` when `stripos($trimmed, 'TMP') === 0`. Both `mapToEmisPtk()` and `mapToDapodikPtk()` route `nuptk` and `nik` through `sanitizeIdentifier()`. Tests verify TMP-prefixed and lowercase tmp-prefixed values → null in both export paths. ✅

### Criterion 9 — No `WHERE school_id = ?`, no cross-DB queries, no hardcoded domains/prices
Grep across all three new files (`Gtk_schema.php`, `Gtk_standards_service.php`, `tests/test_gtk_standards_service.php`) returns no matches for `school_id`, cross-DB references, domain literals, or price literals. ✅

### Criterion 10 — Documentation updated
- `docs/EXECUTION_STATE.md`: STEP-07 row shows `✅ **DONE**`, NEXT_UP points to STEP-08.
- `docs/NOS_MASTER_IMPROVEMENT_ASSESSMENT.md` line 158: `P2-03 (`BIZ-07`):** ✅ **Done**`.
- `docs/ARCHITECTURAL_DECISIONS.md`: ADR-020..023 added in the checkpoint commit. ✅

### Verification evidence
Commit `c3923be` body records: "Verification: verify_nos.sh EXIT 0 — 13 suites, 311+ assertions (36 new)". `EXECUTION_STATE.md` baseline confirms 311+ passed, 0 failed across 13 suites.

---

## Security / Correctness Notes (non-blocking)

- DDL fragments in `$columnsToAdd` are hardcoded string literals — `$pdo->exec("ALTER TABLE … {$ddl}")` interpolates only from the fixed array, not from any user or request input. No injection risk.
- `information_schema` queries use parameterised statements; `DATABASE()` resolves to the PDO-connected tenant database, consistent with the DB-per-tenant invariant.
- `applySdmPegawaiProfilColumnsWithPdo` is correctly excluded from the migration runner's `$steps` array; it is documented as a utility method for direct service use.

---

## Verdict

**APPROVED** — All 10 acceptance criteria are satisfied and no blockers were found.
