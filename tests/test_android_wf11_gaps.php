<?php
/**
 * WF-11 Android Gap Fixes — Pure CLI regression assertions
 * Tests (no live DB, no network):
 *   1. androidBuildDownload method exists in Api_v1_saasowner.php
 *   2. Download route is registered before the bare /android-build route
 *   3. AndroidBuildCard.tsx polls /android-build/status (not bare /android-build)
 *   4. Env var fallback pattern exists in Api_v1_saasowner.php
 *   5. Role validation for androidBuildDownload covers siswa/guru/orangtua
 */

$passed = 0;
$failed = 0;

function pass(string $msg): void {
    global $passed;
    $passed++;
    echo "  PASS: {$msg}\n";
}

function fail(string $msg): void {
    global $failed;
    $failed++;
    echo "  FAIL: {$msg}\n";
}

echo "\n=== WF-11 Android Gap Fixes — Regression Suite ===\n\n";

// --- ASSERTION 1: androidBuildDownload method exists ---
$controllerFile = __DIR__ . '/../application/controllers/Api_v1_saasowner.php';
$controllerSrc  = file_get_contents($controllerFile);

if (str_contains($controllerSrc, 'public function androidBuildDownload(')) {
    pass('androidBuildDownload method exists in Api_v1_saasowner.php');
} else {
    fail('androidBuildDownload method MISSING from Api_v1_saasowner.php');
}

// --- ASSERTION 2: Download route is registered before the bare /android-build route ---
$routesFile = __DIR__ . '/../application/config/routes.php';
$routesSrc  = file_get_contents($routesFile);

$posDownload = strpos($routesSrc, 'android-build/download');
$posBare     = strpos($routesSrc, "'api/v1/saasowner/tenants/(:any)/android-build'");

if ($posDownload === false) {
    fail('Download route missing from routes.php');
} elseif ($posBare === false) {
    fail('Bare android-build route missing from routes.php — cannot compare order');
} elseif ($posDownload < $posBare) {
    pass('Download route is registered before the bare /android-build catch-all route');
} else {
    fail('Download route appears AFTER the bare /android-build route — routing will never reach download handler');
}

// --- ASSERTION 3: AndroidBuildCard.tsx polls /android-build/status ---
$cardFile = __DIR__ . '/../frontend/src/features/saasowner/AndroidBuildCard.tsx';
$cardSrc  = file_get_contents($cardFile);

// Should contain /android-build/status in the queryFn
if (str_contains($cardSrc, '/android-build/status')) {
    pass('AndroidBuildCard.tsx contains /android-build/status URL');
} else {
    fail('AndroidBuildCard.tsx does NOT contain /android-build/status — still polling bare /android-build');
}

// Find the statusQuery queryFn — locate the lines around 'queryFn' in the statusQuery block
$statusQueryPos = strpos($cardSrc, 'const statusQuery = useQuery(');
if ($statusQueryPos !== false) {
    // Extract ~400 chars from that point to find the queryFn
    $block = substr($cardSrc, $statusQueryPos, 400);
    if (str_contains($block, '/android-build/status')) {
        pass('statusQuery queryFn explicitly uses /android-build/status suffix');
    } else {
        fail('statusQuery queryFn does not use /android-build/status suffix');
    }
} else {
    fail('Could not locate statusQuery definition in AndroidBuildCard.tsx');
}

// --- ASSERTION 4: Env var fallback pattern for GITHUB_REPO_OWNER ---
if (str_contains($controllerSrc, "getenv('NOS_GH_OWNER') ?: getenv('GITHUB_REPO_OWNER')")) {
    pass("triggerAndroidBuild uses NOS_GH_OWNER fallback to GITHUB_REPO_OWNER");
} else {
    fail("triggerAndroidBuild missing NOS_GH_OWNER → GITHUB_REPO_OWNER fallback");
}

if (str_contains($controllerSrc, "getenv('NOS_GH_REPO')") && str_contains($controllerSrc, "getenv('GITHUB_REPO_NAME')")) {
    pass("retryAndroidBuild/triggerAndroidBuild uses NOS_GH_REPO fallback to GITHUB_REPO_NAME");
} else {
    fail("NOS_GH_REPO → GITHUB_REPO_NAME fallback missing");
}

// Assert the fallback appears in both triggerAndroidBuild and retryAndroidBuild
$fallbackCount = substr_count($controllerSrc, "getenv('NOS_GH_OWNER') ?: getenv('GITHUB_REPO_OWNER')");
if ($fallbackCount >= 2) {
    pass("GITHUB_REPO_OWNER fallback applied in both triggerAndroidBuild and retryAndroidBuild (count={$fallbackCount})");
} else {
    fail("GITHUB_REPO_OWNER fallback only applied {$fallbackCount} time(s) — expected ≥2 (triggerAndroidBuild + retryAndroidBuild)");
}

// --- ASSERTION 5: Role validation covers siswa, guru, orangtua ---
// Find the androidBuildDownload method body
if (preg_match('/public function androidBuildDownload.*?(?=public function )/s', $controllerSrc, $methodMatch)) {
    $methodBody = $methodMatch[0];
    $roles = ['siswa', 'guru', 'orangtua'];
    $allPresent = true;
    foreach ($roles as $r) {
        if (!str_contains($methodBody, "'$r'")) {
            $allPresent = false;
            fail("Role '{$r}' missing from androidBuildDownload validation");
        }
    }
    if ($allPresent) {
        pass('androidBuildDownload role validation covers all three roles: siswa, guru, orangtua');
    }
    // Also check INVALID_ROLE error code is used
    if (str_contains($methodBody, 'INVALID_ROLE')) {
        pass('androidBuildDownload returns INVALID_ROLE on bad role input');
    } else {
        fail('androidBuildDownload missing INVALID_ROLE error code');
    }
    // Check BUILD_NOT_READY guard
    if (str_contains($methodBody, 'BUILD_NOT_READY')) {
        pass('androidBuildDownload returns BUILD_NOT_READY when build not ready');
    } else {
        fail('androidBuildDownload missing BUILD_NOT_READY guard');
    }
} else {
    fail('Could not locate androidBuildDownload method body for role validation check');
}

// --- Summary ---
$total = $passed + $failed;
echo "\n--- WF-11 Summary: {$passed}/{$total} passed";
if ($failed > 0) {
    echo ", {$failed} FAILED";
}
echo " ---\n\n";

exit($failed > 0 ? 1 : 0);
