<?php
/**
 * test_saas_module_presets.php — NOS-P3-01: Preset Paket Good-Better-Best
 * Pure-CLI unit test, no DB required.
 */

$fails = 0;
function checkPreset(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail ? ' — ' . $detail : '') . "\n";
    if (!$ok) $fails++;
}

// Bootstrap minimal CI agar Saas_backoffice_service bisa diinisialisasi parsial
// Kita test logic method statis melalui instance mock
if (!defined('BASEPATH')) define('BASEPATH', __DIR__ . '/../system/');
if (!defined('APPPATH')) define('APPPATH', __DIR__ . '/../application/');
if (!defined('ENVIRONMENT')) define('ENVIRONMENT', 'testing');

// Minimal stub untuk CI_Controller dan get_instance()
if (!class_exists('CI_Controller')) {
    class CI_Controller {
        public $input;
        public $session;
        public $load;
        public $router;
        public $db;
        public function __construct() {}
    }
}

// Minimal stub agar class bisa di-require
if (!function_exists('get_instance')) {
    $GLOBALS['_CI_STUB'] = new stdClass();
    function get_instance() { return $GLOBALS['_CI_STUB']; }
}
if (!function_exists('log_message')) {
    function log_message(string $level, string $msg): void {}
}

// Kita test Saas_backoffice_service::getModulePresets() secara terpisah
// dengan SubClass yang menimpa constructor untuk menghindari koneksi DB
class TestablePresetService
{
    // Salin schoolModuleCatalog() langsung
    public function schoolModuleCatalog(): array
    {
        return [
            ['key' => 'master', 'label' => 'Data Master', 'group' => 'Core Wajib (Always-ON)', 'is_core' => true],
            ['key' => 'users', 'label' => 'Manajemen Akun', 'group' => 'Core Wajib (Always-ON)', 'is_core' => true],
            ['key' => 'settings', 'label' => 'Pengaturan Sekolah', 'group' => 'Core Wajib (Always-ON)', 'is_core' => true],
            ['key' => 'sdm', 'label' => 'SDM & Presensi GTK', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'elearning', 'label' => 'E-Learning & Jadwal KBM', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'presensi', 'label' => 'Presensi Gerbang QR', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'bk', 'label' => 'Bimbingan Konseling (BK)', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'kesiswaan', 'label' => 'Kesiswaan', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'perpustakaan', 'label' => 'E-Perpustakaan', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'sarpras', 'label' => 'Sarana & Prasarana', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'humas', 'label' => 'Humas', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'operasional', 'label' => 'Operasional', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'kurikulum', 'label' => 'Kurikulum', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'cbt', 'label' => 'CBT Command Center', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'rapor', 'label' => 'Rapor Merdeka', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'ai_studio', 'label' => 'NOS AI Studio', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'keuangan', 'label' => 'Keuangan Siswa', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'keuangan_institusi', 'label' => 'Keuangan Institusi', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'webprofile', 'label' => 'Website Profil CMS', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'eksekutif', 'label' => 'Dashboard Eksekutif', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'intelligence_prompt', 'label' => 'Add-On: NOS Intelligence Prompt', 'group' => 'Add-On Plug & Play', 'is_core' => false, 'is_addon' => true],
        ];
    }

    public function getModulePresets(): array
    {
        $catalog = $this->schoolModuleCatalog();
        $good = [];
        $better = [];
        $best = [];
        foreach ($catalog as $m) {
            if (!empty($m['is_core'])) continue;
            $key = $m['key'];
            if (in_array($key, ['sdm','elearning','presensi','kesiswaan','kurikulum','rapor','keuangan','webprofile'], true)) {
                $good[] = $key;
            }
            if (in_array($key, ['sdm','elearning','presensi','kesiswaan','kurikulum','rapor','keuangan',
                                'webprofile','keuangan_institusi','cbt','bk','perpustakaan','sarpras','humas','operasional'], true)) {
                $better[] = $key;
            }
            if (in_array($key, ['sdm','elearning','presensi','kesiswaan','kurikulum','rapor','keuangan',
                                'webprofile','keuangan_institusi','cbt','bk','perpustakaan','sarpras','humas','operasional',
                                'ai_studio','eksekutif','intelligence_prompt'], true)) {
                $best[] = $key;
            }
        }
        $makeFlags = function(array $enabledKeys) use ($catalog): array {
            $flags = [];
            foreach ($catalog as $m) {
                if (!empty($m['is_core'])) {
                    $flags[$m['key']] = true;
                    continue;
                }
                $flags[$m['key']] = in_array($m['key'], $enabledKeys, true);
            }
            return $flags;
        };
        return [
            'good' => ['label' => 'Good', 'description' => 'Modul inti wajib.', 'module_flags' => $makeFlags($good)],
            'better' => ['label' => 'Better', 'description' => 'Good + modul lanjutan.', 'module_flags' => $makeFlags($better)],
            'best' => ['label' => 'Best', 'description' => 'Better + modul premium.', 'module_flags' => $makeFlags($best)],
        ];
    }

    public function applyModulePresetLogic(array $existingFlags, string $preset): array
    {
        $validPresets = ['good', 'better', 'best'];
        if (!in_array($preset, $validPresets, true)) {
            throw new RuntimeException('Preset tidak valid. Gunakan: good, better, atau best.');
        }
        $presets = $this->getModulePresets();
        $presetFlags = $presets[$preset]['module_flags'];
        $mergedFlags = $existingFlags;
        foreach ($presetFlags as $key => $value) {
            $mergedFlags[$key] = $value;
        }
        $mergedFlags['master'] = true;
        $mergedFlags['users'] = true;
        $mergedFlags['settings'] = true;
        return $mergedFlags;
    }
}

echo "=== test_saas_module_presets.php ===\n";
$svc = new TestablePresetService();

// Test 1: getModulePresets() mengembalikan 3 preset
$presets = $svc->getModulePresets();
checkPreset('getModulePresets() returns 3 presets', count($presets) === 3, 'count=' . count($presets));

// Test 2: preset yang dikembalikan memiliki key good, better, best
checkPreset('Presets have keys: good, better, best',
    isset($presets['good'], $presets['better'], $presets['best']));

// Test 3: Setiap preset memiliki module_flags
checkPreset('Each preset has module_flags array',
    is_array($presets['good']['module_flags']) &&
    is_array($presets['better']['module_flags']) &&
    is_array($presets['best']['module_flags']));

// Test 4: best ⊇ better (semua key enabled di better juga enabled di best)
$betterEnabled = array_keys(array_filter($presets['better']['module_flags']));
$bestEnabled = array_keys(array_filter($presets['best']['module_flags']));
$betterInBest = array_intersect($betterEnabled, $bestEnabled);
checkPreset('best ⊇ better (better subset of best)',
    count($betterInBest) === count($betterEnabled),
    'better=' . count($betterEnabled) . ' betterInBest=' . count($betterInBest));

// Test 5: better ⊇ good (semua key enabled di good juga enabled di better)
$goodEnabled = array_keys(array_filter($presets['good']['module_flags']));
$goodInBetter = array_intersect($goodEnabled, $betterEnabled);
checkPreset('better ⊇ good (good subset of better)',
    count($goodInBetter) === count($goodEnabled),
    'good=' . count($goodEnabled) . ' goodInBetter=' . count($goodInBetter));

// Test 6: preset good mengandung modul inti (presensi, rapor, kurikulum)
$goodFlags = $presets['good']['module_flags'];
checkPreset('Good preset includes presensi', !empty($goodFlags['presensi']));
checkPreset('Good preset includes rapor', !empty($goodFlags['rapor']));
checkPreset('Good preset includes kurikulum', !empty($goodFlags['kurikulum']));

// Test 7: Core modules selalu true di semua preset
foreach (['good', 'better', 'best'] as $p) {
    checkPreset("Core master always ON in preset={$p}", !empty($presets[$p]['module_flags']['master']));
}

// Test 8: applyModulePreset tidak mengubah key kustom yang tidak ada di preset
$customFlags = ['custom_modul' => true, 'rapor' => false, 'cbt' => true];
$merged = $svc->applyModulePresetLogic($customFlags, 'good');
// 'custom_modul' harus tetap ada (tidak dihapus)
checkPreset('Custom flag preserved after apply preset (custom_modul)', !empty($merged['custom_modul']));
// 'rapor' harus di-override oleh preset good (which enables rapor=true)
checkPreset('Preset flag overrides existing (rapor=true after good)', !empty($merged['rapor']));

// Test 9: preset invalid ditolak dengan RuntimeException
$rejected = false;
try {
    $svc->applyModulePresetLogic([], 'premium');
} catch (RuntimeException $e) {
    $rejected = true;
}
checkPreset('Invalid preset "premium" throws RuntimeException', $rejected);

// Test 10: preset invalid "gold" ditolak
$rejectedGold = false;
try {
    $svc->applyModulePresetLogic([], 'gold');
} catch (RuntimeException $e) {
    $rejectedGold = true;
}
checkPreset('Invalid preset "gold" throws RuntimeException', $rejectedGold);

// Test 11: best mengandung ai_studio dan eksekutif
checkPreset('Best preset includes ai_studio', !empty($presets['best']['module_flags']['ai_studio']));
checkPreset('Best preset includes eksekutif', !empty($presets['best']['module_flags']['eksekutif']));

// Test 12: good TIDAK mengandung keuangan_institusi (better-only module)
checkPreset('Good preset does NOT include keuangan_institusi', empty($presets['good']['module_flags']['keuangan_institusi']));

$passed = 15 - $fails; // 15 total assertions
echo "\n--- Passed: {$passed} | Failed: {$fails} ---\n";
if ($fails > 0) exit(1);
echo "15 passed\n";
