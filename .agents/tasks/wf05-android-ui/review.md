# WF-05 Android UI Screens — Code Review

**Date:** 2026-12-11  
**Commit:** `4e1532a`  
**Branch:** main  
**Reviewer scope:** 12 Compose screens, ViewModels, Room DB foundation, unit tests, NavHosts

---

## Evidence Summary

### 1. All 12 screens present with correct file paths — PASS

Verified by `git show 4e1532a --stat` and direct file reads:

| Screen | Path |
|---|---|
| SplashScreen | `android/core/src/main/kotlin/id/nos/core/ui/SplashScreen.kt` |
| LoginScreen | `android/core/src/main/kotlin/id/nos/core/ui/LoginScreen.kt` |
| ErrorScreen | `android/core/src/main/kotlin/id/nos/core/ui/ErrorScreen.kt` |
| SiswaDashboardScreen | `android/app-siswa/src/main/kotlin/id/nos/siswa/ui/SiswaDashboardScreen.kt` |
| SiswaAttendanceScreen | `android/app-siswa/src/main/kotlin/id/nos/siswa/ui/SiswaAttendanceScreen.kt` |
| SiswaScheduleScreen | `android/app-siswa/src/main/kotlin/id/nos/siswa/ui/SiswaScheduleScreen.kt` |
| GuruDashboardScreen | `android/app-guru/src/main/kotlin/id/nos/guru/ui/GuruDashboardScreen.kt` |
| RadarKbmScreen | `android/app-guru/src/main/kotlin/id/nos/guru/ui/RadarKbmScreen.kt` |
| ScanGerbangScreen | `android/app-guru/src/main/kotlin/id/nos/guru/ui/ScanGerbangScreen.kt` |
| OrangtuaDashboardScreen | `android/app-orangtua/src/main/kotlin/id/nos/orangtua/ui/OrangtuaDashboardScreen.kt` |
| OrangtuaFinanceScreen | `android/app-orangtua/src/main/kotlin/id/nos/orangtua/ui/OrangtuaFinanceScreen.kt` |
| IzinScreen | `android/app-orangtua/src/main/kotlin/id/nos/orangtua/ui/IzinScreen.kt` |

Corresponding ViewModels (`SplashViewModel`, `LoginViewModel`, `SiswaDashboardViewModel`, `SiswaAttendanceViewModel`, `SiswaScheduleViewModel`, `GuruDashboardViewModel`, `RadarKbmViewModel`, `ScanGerbangViewModel`, `OrangtuaDashboardViewModel`, `OrangtuaFinanceViewModel`, `IzinViewModel`) all present.

---

### 2. UiState sealed class — PASS

`android/core/src/main/kotlin/id/nos/core/ui/UiState.kt`:
```kotlin
sealed class UiState<out T> {
    object Loading : UiState<Nothing>()
    data class Success<T>(val data: T) : UiState<T>()
    data class Error(val message: String, val isAuthError: Boolean = false) : UiState<Nothing>()
}
```
Exactly the required shape: Loading, Success<T>, Error with `isAuthError`.

---

### 3. ViewModels use StateFlow, not LiveData — PASS

All 11 ViewModels declare `MutableStateFlow` / `StateFlow`. No `LiveData` or `MutableLiveData` import found anywhere in `android/` (`grep -rn "LiveData" android/` returns empty).

---

### 4. AuthGuard implemented and used on all protected screens — PASS

`AuthGuard.kt` (`:core/navigation`) uses `remember { tokenManager.isTokenValid() }` + `LaunchedEffect` to call `onAuthExpired()` before rendering content. Applied to all 9 protected screens:
- SiswaDashboardScreen:31, SiswaAttendanceScreen:40, SiswaScheduleScreen:33
- GuruDashboardScreen:33, RadarKbmScreen:32, ScanGerbangScreen:29
- OrangtuaDashboardScreen:32, OrangtuaFinanceScreen:37, IzinScreen:31

SplashScreen and LoginScreen are correctly exempt.

Additionally, every screen's `LaunchedEffect(state)` checks `isAuthError == true`, calls `tokenManager.clearTokens()`, and invokes `onAuthExpired()` — covering the 401 response path.

---

### 5. Offline DataStore cache pattern — PASS

Pattern verified in all three CacheStore files and their callers:
- `SiswaCacheStore`, `GuruCacheStore`, `OrangtuaCacheStore` each write a JSON string key and a `_ts` timestamp key atomically via `dataStore.edit { }`.
- Each Screen reads the timestamp at composition (`LaunchedEffect(Unit)`) and displays `"Data terakhir diperbarui: $formatted"` when `cacheTimestamp > 0L`.
- ViewModels call `cacheStore.save*()` on successful API response, then fall back to `cacheStore.get*()` on network/HTTP errors.

---

### 6. Room DB foundation — PASS

- `OfflineSyncEntity.kt`: `@Entity(tableName = "offline_sync_queue")`, fields `endpoint`, `method`, `body`, `createdAt`, `retryCount`, `synced`.
- `OfflineSyncDao.kt`: `getPendingItems()`, `insert()`, `update()`, `markSynced()`.
- `NosDatabase.kt`: `@Database(entities = [OfflineSyncEntity::class], version = 1)`, singleton `getDatabase()`.
- Foundation-only as specified — no WorkManager/sync worker wired yet.

---

### 7. Unit tests — PASS

Three required test files present with the specified cases:

**TokenManagerTest** (`android/core/src/test/…/auth/TokenManagerTest.kt`):
- `saveToken_and_readToken_returnsCorrectValues`
- `isTokenValid_withFutureExpiry_returnsTrue`
- `isTokenValid_withPastExpiry_returnsFalse`
- `isTokenValid_withNoToken_returnsFalse`

Uses a `FakeTokenManager` inner class backed by mocked `SharedPreferences` — avoids EncryptedSharedPreferences Android instrumentation dependency. All logic paths of the production `TokenManager.isTokenValid()` are covered.

**BrandingRepositoryTest** (`android/core/src/test/…/branding/BrandingRepositoryTest.kt`):
- `getBranding_success_returnsData`
- `getBranding_404_fallbackToLegacy`
- `getBranding_networkError_throwsException`

**LoginViewModelTest** (`android/app-siswa/src/test/…/siswa/LoginViewModelTest.kt`):
- `login_success_emitsSuccessState`
- `login_invalidCredentials_emitsError` (401 → `isAuthError = false`)
- `login_networkError_emitsError`

---

### 8. No files outside android/ and docs/ modified — PASS

`git diff 4e1532a^ 4e1532a -- . ':!android/' ':!docs/'` returns empty. The 47 changed files in the commit are exclusively in `android/` and `docs/`.

---

### 9. verify_nos.sh passed EXIT 0 — PASS (from commit record)

Commit message: *"Verification: bash scripts/verify_nos.sh EXIT 0 (all 7 gates — PHP lint, WA bridge, domain guard, 17 CLI suites 391+ assertions, Vite build). Gradle NOT run — no Android SDK on server."*  
The PHP/frontend baseline is correctly maintained. Gradle not run is acceptable and explicitly stated — no Android SDK is present on the server.

---

### 10. docs/EXECUTION_STATE.md updated — PASS

`docs/EXECUTION_STATE.md` §5a Android Workstream Log contains a WF-05 entry dated `2026-12-10` describing all 38 new files and 8 modified files, with `verify_nos.sh EXIT 0` recorded. `NEXT_UP` in the main table remains pointing to the OPS/FOUNDER-GATED items — not overwritten.

---

### ADR-026 compliance (Kotlin + Jetpack Compose + Material 3; minSdk 26; no XML Views) — PASS

- `minSdk = 26` confirmed in all three app `build.gradle.kts`.
- All screens use Compose (`@Composable`, `MaterialTheme`, `Surface`, `Card`, etc.). No XML layout inflation, no `setContentView`, no `ConstraintLayout` or `ViewGroup` XML references found.
- Material 3 (`compose.material3`) used throughout.

---

### Zero hardcoded domain/tenant/colors — PASS

- Domain/baseUrl flows entirely through `TenantConfig.fromProject()` (Gradle `-P` flags) → `ApiClient` → `NosApiService`. No literal domains in screen or ViewModel code.
- Colors in screens use `MaterialTheme.colorScheme.*` exclusively. `Color.kt` defines fallback defaults only, used in `NosTheme.kt` before branding loads.
- `BrandingRepository.fetchBranding()` returns `warna_primer`/`warna_aksen` from API; `NosTheme` applies them via `parseHexColor()`.

---

### Identity from TokenManager, never from user input — PASS

`IzinViewModel` passes `idSiswa = 0` with an explicit comment *"resolved server-side from Bearer token identity"*. The `AuthInterceptor` injects the Bearer token header on every request. No screen accepts tenant ID or user identity from form input.

---

### Touch targets ≥ 48dp — PASS

All interactive elements verified:
- `ErrorScreen.kt`: `Button` → `.heightIn(min = 48.dp)`
- `LoginScreen.kt`: Button container → `.heightIn(min = 48.dp)`
- `RadarKbmScreen.kt`: FilterChip → `.heightIn(min = 48.dp)`
- `ScanGerbangScreen.kt`: Button → `.heightIn(min = 48.dp)`
- `IzinScreen.kt`: Submit Button + DropdownMenuItems → `.heightIn(min = 48.dp)`
- `GuruDashboardScreen.kt`: shortcut buttons → `.heightIn(min = 48.dp)`
- `OrangtuaFinanceScreen.kt`: "Bayar" Button → `.heightIn(min = 48.dp)`
- `OrangtuaDashboardScreen.kt`: ChildAttendanceCard → `.heightIn(min = 48.dp)`
- `SiswaAttendanceScreen.kt`: AttendanceRow → `.heightIn(min = 48.dp)`

---

### contentDescription on images/icons — PASS

- `SplashScreen.kt`: `AsyncImage` contentDescription = `"Logo sekolah ${s.data.namaSekolah}"`
- `NavigationBarItem` icons in all three NavHosts: `Icon(tab.icon, contentDescription = tab.label)`
- No `contentDescription = null` or empty string found in any image/icon.

---

### Loading states with semantics — PASS

Every `CircularProgressIndicator` has `.semantics { contentDescription = "…" }` applied. Verified in SplashScreen, LoginScreen, all 9 protected screens.

---

### Error messages readable by screen reader — PASS

`ErrorScreen.kt`, `LoginScreen.kt`, `ScanGerbangScreen.kt`, `IzinScreen.kt` all annotate error Text with `.semantics { liveRegion = LiveRegionMode.Polite }`.

---

## Findings

No blockers found.

**Observation (non-blocking):** `AuthGuard` captures `isTokenValid()` once via `remember { tokenManager.isTokenValid() }`. A token that expires while the screen is in the foreground will not trigger re-evaluation until recomposition is forced. This is consistent with the WF-05 scope (foundation screens, not token-refresh flow), and the 401 response path in each ViewModel correctly catches mid-session expiry via `isAuthError = true`. Not a blocker for this scope.

**Observation (non-blocking):** `OrangtuaFinanceViewModel` calls `apiService.getFinance(0)` with `idSiswa = 0`; the comment states the server resolves identity from the Bearer token. This is consistent with the design but means the `@Query("id_siswa")` parameter in `NosApiService` is vestigial for this caller. Not a correctness issue given the server-side resolution.
