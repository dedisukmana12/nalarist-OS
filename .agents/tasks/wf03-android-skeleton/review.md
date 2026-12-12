# Android project skeleton with white-label build pipeline

Two commits constitute this change (`8b38a99` + `f52a484`). The first creates the `android/` multi-module project, the GitHub Actions workflow, and the R2 upload script from scratch. The second fixes six issues caught in a prior review pass: a build-breaking Hilt kapt dependency, APK filename alignment with the spec, CI resilience for the callback step, debug-only HTTP logging, and the deprecated `MasterKeys` API. PHP/frontend baseline was verified at EXIT 0 on both commits; no non-Android files were touched. Watch for: `gradlew` and `gradle/wrapper/` are absent from the repository, which means the CI `./gradlew` invocations will fail on first run; each `AndroidManifest.xml` references `.NosApp` as the Application class, but no `NosApp.kt` exists in any module; and `§8.4` of the spec still names `ANDROID_STORE_PASSWORD` while the workflow uses `ANDROID_KEYSTORE_PASSWORD`, leaving a stale reference a future operator could act on.

**Verdict**: NEEDS_CHANGES

---

## High-level view

The multi-module structure is correct: `settings.gradle.kts` registers `:core`, `:app-siswa`, `:app-guru`, `:app-orangtua`; `TenantConfig` in `buildSrc` is the single source for all runtime-variable values; `applicationId` is dynamic (`id.nos.${tenant.tenantCode}.role`); no production domain is hardcoded. The ADR constraints (minSdk 26, targetSdk 35, Kotlin 2.0.21, AGP 8.7.3, Compose BOM 2024.12.01, Material 3, shared keystore) are all met by the version catalog and build files.

The two blocking build defects — missing `gradlew`/`gradle-wrapper.jar` and missing `NosApp.kt` Application class — mean the workflow cannot produce an APK today. Everything else in the skeleton is wired correctly; these two items are the only things standing between the skeleton and a first successful CI run.

The GitHub Actions workflow correctly uses `workflow_dispatch` with seven inputs, passes `-P` flags per module, signs with secrets, calls the R2 script, and cleans the keystore with `if: always()`. The `continue-on-error: true` on the callback step is intentional and already addressed in the fix commit. One remaining concern is that the curl callback embeds `tenant_code` from user input directly into a hand-assembled JSON string without escaping, which could malform the payload for tenants with unusual code values.

The branding fallback in `BrandingRepository` catches all exceptions from the v1 call and silently retries the legacy endpoint. Any transient server error or network timeout — not just a 404 — triggers the fallback, which could mask real outages during local testing before the v1 endpoint is production-ready.

Scope and documentation are clean: 28 files across `android/`, `.github/`, and `docs/` only; `NOS_ANDROID_MASTER_SPEC.md` updated to v2.1 with §15 GitHub Secrets; `EXECUTION_STATE.md` gains a new §5a Android log. The `NEXT_UP` pointer for the PHP/frontend workstream is unchanged.

---

<details>
<summary>Issues (5)</summary>

1. **Missing `gradlew` and Gradle wrapper** — `android/gradlew`, `android/gradlew.bat`, and `android/gradle/wrapper/gradle-wrapper.{jar,properties}` are absent. The CI workflow invokes `./gradlew` from `working-directory: android`, so every build step will fail with "No such file or directory". Run `gradle wrapper --gradle-version <version>` in the `android/` directory and commit the generated files, or use the `gradle/actions/setup-gradle@v4` wrapper-generation option if the action supports it.

2. **Missing `NosApp` Application class** — All three `AndroidManifest.xml` files declare `android:name=".NosApp"`, but no `NosApp.kt` (or `.java`) exists in any app module. Hilt requires an `@HiltAndroidApp`-annotated `Application` subclass; without it the manifest reference is a compile error and Hilt DI will not initialize. Add a minimal `NosApp.kt` to each app module (or move a shared one to `:core` and reference it by full class name).

3. **Callback JSON injection via `tenant_code`** — The curl `-d` payload is assembled by string interpolation: `"{ \"tenant_code\": \"${{github.event.inputs.tenant_code}}\", ... }"`. A `tenant_code` containing `"` or `}` would malform the JSON. Use `--data-raw` with `jq` to build the payload: `jq -n --arg tc "$TENANT_CODE" --arg vn "$VERSION_NAME" '{tenant_code: $tc, version_name: $vn, status: "ready"}'` piped into curl.

4. **Branding fallback masks all v1 errors, not just 404** — `BrandingRepository.fetchBranding()` catches every exception from `getBrandingV1()` and falls back to the legacy endpoint. A 500 from the server, a network timeout, or a JSON parse failure all silently retry the legacy path. This is acceptable during early development when v1 is not yet deployed, but it should be tightened to catch only `HttpException(404)` once the v1 endpoint is in production.

5. **Stale `ANDROID_STORE_PASSWORD` in §8.4** — The spec's `§8.4` still lists `ANDROID_STORE_PASSWORD` while the workflow and the new `§15` use `ANDROID_KEYSTORE_PASSWORD`. The `§15` note acknowledges this but leaves the old table intact. An operator reading only §8.4 when setting up secrets will create the wrong secret name. Update the §8.4 table to replace `ANDROID_STORE_PASSWORD` with `ANDROID_KEYSTORE_PASSWORD`.

</details>

---

<details>
<summary>Details</summary>

### Missing Gradle wrapper — CI will fail before any build step

The CI workflow sets `working-directory: android` and runs `./gradlew :app-siswa:assembleRelease`. `gradlew` does not exist in `android/`; nor does `android/gradle/wrapper/`. The `gradle/actions/setup-gradle@v4` action caches the Gradle distribution and daemon but does not generate the wrapper — it still expects `gradlew` to be present in the checkout. Every one of the three build steps will exit with a "command not found" error before touching any Kotlin source. The fix is to run `gradle wrapper --gradle-version <matching-version>` locally in `android/` and commit the four generated files (`gradlew`, `gradlew.bat`, `gradle/wrapper/gradle-wrapper.properties`, `gradle/wrapper/gradle-wrapper.jar`). This is a confirmed blocking gap.

### Missing `NosApp` Application class — Hilt DI will not initialize

Each `AndroidManifest.xml` declares `android:name=".NosApp"`. Hilt's code generation requires an `@HiltAndroidApp`-annotated class that extends `Application`; it also generates `Hilt_NosApp` which the manifest-referenced class must extend. With no `NosApp.kt` present, the app will not compile and, if somehow linked, will crash on startup because the Hilt component tree is never created. The `@AndroidEntryPoint`-annotated `MainActivity` classes across all three app modules depend on this initialization. A minimal stub:

```kotlin
@HiltAndroidApp
class NosApp : Application()
```

needs to live in each app module's source tree. Since the class is identical across all three apps, it could also be placed in `:core` and referenced by full package name in the manifests, though that couples the core module to Hilt's application-level component, which may be undesirable.

### Callback JSON construction — injection via tenant_code

The "Notify NOS Backend" step constructs the request body by bash string interpolation rather than using a JSON serializer:

```yaml
-d "{ \"tenant_code\": \"${{github.event.inputs.tenant_code}}\", \"version_name\": \"${{github.event.inputs.version_name}}\", \"status\": \"ready\" }"
```

`tenant_code` and `version_name` are user-supplied workflow inputs. A value like `demo", "injected": "true` would produce syntactically broken JSON that could be misinterpreted by the receiving backend or trigger unexpected behavior. The step already has `continue-on-error: true`, so a failure here does not block APK delivery, but the malformed payload could corrupt the backend's build-status record. Building the JSON through `jq` eliminates the risk:

```bash
PAYLOAD=$(jq -n \
  --arg tc "${{ github.event.inputs.tenant_code }}" \
  --arg vn "${{ github.event.inputs.version_name }}" \
  '{tenant_code: $tc, version_name: $vn, status: "ready"}')
curl -X POST "$NOS_CALLBACK_URL" \
  -H "Content-Type: application/json" \
  -H "X-NOS-Build-Secret: $NOS_CALLBACK_SECRET" \
  --data-raw "$PAYLOAD"
```

### Branding fallback scope — all exceptions, not just 404

`BrandingRepository.fetchBranding()` falls back to the legacy `/api/branding` endpoint whenever `getBrandingV1()` throws any exception. This includes transient network errors, server 500s, and malformed JSON responses — not only the 404 that would indicate the v1 endpoint is not yet deployed. During development this is a reasonable pragmatic choice. Once the v1 endpoint is in production, this should be tightened to something like:

```kotlin
try {
    brandingService.getBrandingV1().data
} catch (e: retrofit2.HttpException) {
    if (e.code() == 404) brandingService.getBrandingLegacy().data else throw e
}
```

This is a possible concern for now (the v1 endpoint is confirmed deployed per `EXECUTION_STATE.md`) but becomes more material once real tenants are using the app.

### Stale secret name in §8.4

`§8.4` still lists `ANDROID_STORE_PASSWORD`. The workflow uses `ANDROID_KEYSTORE_PASSWORD`. The `§15` note acknowledges the rename, but the §8.4 table is the authoritative reference an operator encounters first when setting up signing secrets. It needs to be updated to avoid the wrong secret name being configured.

</details>

---

<details>
<summary>File map</summary>

| File | Change |
|---|---|
| `android/settings.gradle.kts` | New — registers four Gradle subprojects |
| `android/build.gradle.kts` | New — root build file, plugin declarations only |
| `android/gradle.properties` | New — JVM flags, AndroidX opt-in, dev-placeholder tenant defaults |
| `android/gradle/libs.versions.toml` | New — version catalog; `hilt-compiler` added in fix commit |
| `android/buildSrc/src/main/kotlin/TenantConfig.kt` | New — Gradle project-property reader, zero hardcoded values |
| `android/core/build.gradle.kts` | New — library module config; `kapt(hilt.compiler)` fixed |
| `android/core/src/main/AndroidManifest.xml` | New — minimal library manifest |
| `android/core/src/main/kotlin/id/nos/core/auth/TokenManager.kt` | New — EncryptedSharedPreferences token store; `MasterKey.Builder` API in fix commit |
| `android/core/src/main/kotlin/id/nos/core/auth/AuthRepository.kt` | New — login/refresh/logout against `api/v1/auth/*` |
| `android/core/src/main/kotlin/id/nos/core/network/ApiClient.kt` | New — Retrofit factory; debug-gated logging added in fix commit |
| `android/core/src/main/kotlin/id/nos/core/network/AuthInterceptor.kt` | New — Bearer token injection interceptor |
| `android/core/src/main/kotlin/id/nos/core/branding/BrandingModel.kt` | New — `BrandingData` / `BrandingResponse` data classes |
| `android/core/src/main/kotlin/id/nos/core/branding/BrandingRepository.kt` | New — v1 → legacy fallback branding fetch |
| `android/core/src/main/kotlin/id/nos/core/theme/Color.kt` | New — default fallback colors |
| `android/core/src/main/kotlin/id/nos/core/theme/NosTheme.kt` | New — Material 3 theme driven by branding API colors |
| `android/app-siswa/build.gradle.kts` | New — tenant-driven app config, release signing |
| `android/app-siswa/src/main/AndroidManifest.xml` | New — INTERNET permission, NosApp, MainActivity |
| `android/app-siswa/src/main/kotlin/id/nos/siswa/MainActivity.kt` | New — branding-aware Compose entry point |
| `android/app-guru/build.gradle.kts` | New — same as siswa, CAMERA permission added |
| `android/app-guru/src/main/AndroidManifest.xml` | New — adds CAMERA permission |
| `android/app-guru/src/main/kotlin/id/nos/guru/MainActivity.kt` | New |
| `android/app-orangtua/build.gradle.kts` | New |
| `android/app-orangtua/src/main/AndroidManifest.xml` | New |
| `android/app-orangtua/src/main/kotlin/id/nos/orangtua/MainActivity.kt` | New |
| `.github/workflows/android-build.yml` | New — `workflow_dispatch` with 7 inputs, 3 Gradle build steps, R2 upload, callback, keystore cleanup |
| `.github/scripts/upload_apk_to_r2.py` | New — boto3 R2 upload; spec-compliant filename `nos-{role}-{tenant}-{version}.apk` |
| `docs/NOS_ANDROID_MASTER_SPEC.md` | Updated — v2.1, status updated, §15 GitHub Secrets added |
| `docs/EXECUTION_STATE.md` | Updated — §5a Android workstream log added with both commit entries |

Full diff: `git -C /var/www/nos diff 8b38a99~1..f52a484`

</details>
