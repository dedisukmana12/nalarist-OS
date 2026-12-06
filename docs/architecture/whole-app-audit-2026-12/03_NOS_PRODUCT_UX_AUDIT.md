# 03 — NOS Product & User Experience (UX) Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Scope:** `frontend/src/app/`, `frontend/src/components/ui/`, `frontend/src/features/` (`OBSERVED`)

---

## 1. Information Architecture, Homepage & Navigation

### What Works Well (`OBSERVED`)
- **Task-First Homepage (`HomeLauncherPage.tsx`, 944 lines):** Automatically composes multi-role duties from `boot.user` (`pimpinan`, `mengajar`, `perwalian`, `pembina`, `tu`, `keuangan`, `bk`, `admin`), deduplicates daily tasks, offers duty filter chips when a user holds `> 1` role (`HomeLauncherPage.tsx:73-93, 192-532, 877-900`), and surfaces a collapsible TTS-enabled Morning Briefing + EWS radar + quick studio shortcuts.
- **NotebookLM-Inspired Shell (`AppShell.tsx`, 247 lines):** Sticky 56px (`h-14`) top bar with Home button, Universal Omnibox (`/` or `Ctrl/Cmd+K`), active period pill, `SettingsDropdown`, 9-dot `WaffleLauncher` (with search, max 6 pinned, max 3 recent in `localStorage`, `WaffleLauncher.tsx:35-36, 95-121`), and profile menu.
- **Universal Search (`CommandPalette.tsx`, 171 lines):** Searches both module navigation and 7 `SettingsModal` quick actions with keyboard navigation (`ArrowUp`/`ArrowDown`/`Enter`/`Escape`).

### Where Users Still Hit Friction (`OBSERVED`)
1. **Users Must Understand Internal Org Structure to Navigate Modules:**
   - `navigation.ts:27-83` and `WaffleLauncher.tsx:14-33` expose **19 separate modules** partitioned by internal department/cycle (`Keuangan` vs `Keuangan Institusi`, `Operasional Sekolah`, `Kesiswaan & Talenta`, `Humas & Kemitraan`, `SDM & Presensi GTK`).
   - Users must know internal ownership to find features: e.g., **Tahfidz**, **UKS**, **Kantin**, **Persuratan**, and **Akreditasi** are all buried inside `/operasional` (`navigation.ts:44`), while **Guru Wali** student mentoring routes to `/bk?tab=kedisiplinan` (`HomeLauncherPage.tsx:346`).
2. **Broken Internal Route in Executive Dashboard:**
   - `ExecutiveDashboardPage.tsx:129` hardcodes `/app/rapor` and `/app/sdm` inside `<BrowserRouter basename="/app">` (`main.tsx:19`), producing `/app/app/rapor` on click, while `/keuangan-institusi` on the same line omits `/app`.
3. **Portal Split (`siswa` & `orangtua`):**
   - `AppShell.tsx:102` bypasses the main shell for `siswa` and `orangtua`, which use separate bespoke portals (`SiswaPortal.tsx`, `OrangtuaPortal.tsx`). Public/PPDB (`PublicApp.tsx`) and SaaS Owner (`SaasOwnerPage.tsx`) also have completely separate UIs.
4. **PPDB Admin Management Has No React UI:**
   - `Ppdb.php` admin panel (`kelola`) still renders legacy server-side PHP views (`ppdb/kelola.php`) and has no React feature page in `frontend/src/features/` for the new dynamic committee checklist & assignment flow (`OBSERVED`).

---

## 2. Visual Consistency, Layouts & Component Patterns

- **Two Coexisting Workspace Shells (`OBSERVED`):**
  - `TriPanelWorkspace` (`components/ui/TriPanelWorkspace.tsx`, 212 lines): Adopted by **7 pages** (`HomeLauncherPage`, `RaporPage`, `KeuanganInstitusiPage`, `BkPage`, `KurikulumPage`, `OperasionalPage`, `CbtPage`). Auto-collapses left panel `< 1180px` and right panel `< 1280px` (`L36-43`), with mobile slide-over drawer/sheet (`L68-91, 184-209`).
  - `ModuleHub` (`components/ui/ModuleHub.tsx`, 111 lines): Used by **14 pages** (`DataMasterPage`, `SdmPage`, `ElearningPage`, `PresensiPage`, `KeuanganPage`, `KesiswaanPage`, `SarprasPage`, `HumasPage`, `PerpustakaanPage`, `AiStudioPage`, `WebprofilePage`, `UsersPage`, `SettingsHubPage`, `ExecutiveDashboardPage`).
- **Duplicated UI Primitives (`OBSERVED`):**
  - `selectClass`, `inputClass`, `FormField`, `FormActions`, `QueryError`/`QueryState`, and `formatDate` are copy-pasted across at least 12 feature files (`KeuanganShared.tsx`, `KurikulumShared.tsx`, `ElearningShared.tsx`, `MasterShared.tsx`, `SdmShared.tsx`, `BkPage.tsx`, `PerpustakaanPage.tsx`, and 5 `presensi/*Tab.tsx` files).
  - `SaasOwnerPage.tsx` (3,073 lines) defines its own bespoke dark-theme inputs/tables and uses native `window.confirm` (`L490, 645`, also in `cbt_v2/BankSoalManager.tsx:29`) instead of `ConfirmDialog`.

---

## 3. Forms, Tables, States & Accessibility

| Aspect | Current State (`OBSERVED`) | Gap |
|---|---|---|
| **Forms & Validation** | `react-hook-form` + `zod` adopted in 12+ modern features. | `SettingsModal.tsx:49-66` and `SaasOwnerPage.tsx` still use manual `useState` forms without `zod`. |
| **Tables & Pagination** | Custom `DataTable` (`components/ui/DataTable.tsx`, 124 lines) handles loading skeletons & empty states. `@tanstack/react-table` is in `package.json` but used in **1 file** (`ExecutiveDashboardPage.tsx:4`). | Multiple tabs (`SaasOwnerPage.tsx`, `cbt/ExecutionTab.tsx`, `keuangan/RekapTab.tsx`, `elearning/ScheduleTab.tsx`, `master/ClassTab.tsx`) render raw `<table>` without unified pagination/sorting. |
| **Feedback & States** | `ToastProvider` (`Toast.tsx`, 85 lines) has `aria-live="polite"` and auto-dismiss. `Skeleton` and `EmptyState` exist in `ui.tsx`. | Error-retry UI is not standardized in `components/ui/`, causing per-feature `QueryError` duplication. |
| **Accessibility** | `Dialog` (`ui.tsx:88-115`) and `TriPanelWorkspace` drawers (`L48-63`) implement `Escape` + body scroll-lock + `aria-modal="true"`. | `CommandPalette` and `SettingsModal` handle `Escape`, but **lack body scroll-lock**, and **no modal implements focus trapping (`Tab` cycling)**. |
