# Code Review: STEP-05 / NOS-P2-09 — Vitest + ESLint Frontend

**Commit:** `486be89`  
**Branch:** `main`  
**Reviewer:** Kiro Code Reviewer  
**Date:** 2026-12-09

---

## Verification Evidence (from commit `486be89`)

| Gate | Evidence | Result |
|---|---|---|
| Test count | Commit records "12 assertions total — 3 suites: sanitize (5), Button (4), SaasLandingPage (3), 0 failed" | ✅ |
| Lint clean | Commit records "0 ESLint errors (94 warnings — baseline)" | ✅ |
| Full verify gate | Commit records "`bash scripts/verify_nos.sh` EXIT 0, all 7 gates passed" | ✅ |
| Frontend build intact | Commit records "Frontend build synced to /var/www/nos/app/" | ✅ |

---

## Criteria Evaluation

**1. No hardcoded prices or domains in test files**  
`grep "Rp"` on test files returns only a test *description string* (`it('does not render hardcoded price literals (Rp 50.000, Rp 100.000, etc.)')`) and a code *comment* — not a literal price rendered to DOM. The assertion asserts absence. No domain literals present. ✅

**2. SaasLandingPage test wraps in QueryClientProvider + MemoryRouter + mocks publicApiFetch**  
`SaasLandingPage.test.tsx` defines a `wrapper` function wrapping `<QueryClientProvider client={createTestQueryClient()}><MemoryRouter>`. `vi.mock('../lib/api-client', ...)` mocks `publicApiFetch` to return a resolved value with no packages. ✅

**3. sanitize.test.ts verifies `<script>` stripped and safe content passes**  
Assertions: strips `<script>`, returns `''` for empty input, allows `<p>` and `<b>`, strips `<iframe>`, strips `onerror` attribute. All five cases cover the requirement. ✅

**4. Button test verifies rendering and variant behavior**  
Four assertions: renders children by role, `outline` variant gets `border` class, disabled state, `danger` variant gets `bg-red-600` class. ✅

**5. verify_nos.sh gates 6 and 7 only in FULL mode (not `--quick`)**  
Both `[6/7]` vitest and `[7/7]` ESLint are inside the `else` branch of `if [[ "$QUICK_MODE" -eq 1 ]]`. Quick mode skips from gate 5 (`fi` at line 86). ✅

**6. ci.yml `frontend-and-node` job has npm test + npm run lint steps**  
Two new steps added after `npm run build`: "Run frontend unit tests (vitest)" → `npm test`, "Lint frontend (ESLint)" → `npm run lint`. Order is correct (build → test → lint). ✅

**7. vitest.config.ts is separate from vite.config.ts**  
Both files exist independently (`vite.config.ts` unchanged, new `vitest.config.ts`). `vitest.config.ts` uses `defineConfig` from `vitest/config`, not from `vite`, keeping production build config uncontaminated. ✅

**8. package.json — devDependencies only, no changes to dependencies**  
Diff shows all additions (`vitest`, `@testing-library/*`, `eslint`, `jsdom`, `@typescript-eslint/*`, `@vitest/coverage-v8`) under `"devDependencies"` block. The `"dependencies"` block is unchanged. ✅

**9. No edits to `app/` directory**  
`git diff HEAD~1..HEAD --name-only` lists no `app/` paths. ✅

**10. EXECUTION_STATE.md updated — STEP-05 → DONE, NEXT_UP → STEP-06**  
`NEXT_UP` changed to `STEP-06 (NOS-P2-01)`. STEP-05 row updated from `READY` to `✅ DONE` with verification note "12 frontend tests (0 failed), ESLint 0 errors, verify_nos.sh EXIT 0 (7 gates)". Completed Log entry added. ✅

**11. NOS_MASTER_IMPROVEMENT_ASSESSMENT.md — NOS-P2-09 → ✅ Done**  
P2-09 line updated to "✅ **Done** — Tambah `vitest@2.1.9` + `@testing-library/react@16` + `eslint@9.14` di `frontend/`; 3 test suites (12 assertions: `sanitize.test.ts`, `Button.test.tsx`, `SaasLandingPage.test.tsx`); `verify_nos.sh` diperluas ke 7 gates; CI diperluas dengan step lint & test." ✅

---

## Notes (non-blocking observations)

- **ESLint `--ext` flag with ESLint 9:** The lint script is `eslint src --ext .ts,.tsx`. ESLint 9.x retains `--ext` as a recognized flag (confirmed by `eslint --help` showing `--ext [String]` on v9.39.5). The flat config's `files: ['src/**/*.{ts,tsx}']` already restricts processing to those extensions, so the CLI flag is redundant but harmless. The commit records 0 errors.

- **tsconfig.test.json `include: ["src"]` overrides base exclude:** The base `tsconfig.json` excludes `src/__tests__` and `src/test-setup.ts`, but `tsconfig.test.json` sets `include: ["src"]` which re-includes the test directory. This is intentional — the test tsconfig is used only by vitest's typecheck, not by the production build. The production tsconfig's exclude stands for the Vite build path.

---

## Verdict

No blockers found. All 15 required criteria are satisfied. Verification evidence is complete in the commit message.
