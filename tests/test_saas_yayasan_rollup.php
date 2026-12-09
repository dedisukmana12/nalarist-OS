<?php
/**
 * test_saas_yayasan_rollup.php — NOS-P3-02: Yayasan Executive Rollup
 * Pure-CLI unit test, no DB required (uses stubs/mocks).
 */

$fails = 0;
function checkYay(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail ? ' — ' . $detail : '') . "\n";
    if (!$ok) $fails++;
}

if (!defined('BASEPATH')) define('BASEPATH', __DIR__ . '/../system/');
if (!defined('APPPATH')) define('APPPATH', __DIR__ . '/../application/');
if (!defined('ENVIRONMENT')) define('ENVIRONMENT', 'testing');
if (!function_exists('log_message')) {
    function log_message(string $level, string $msg): void {}
}

// Mock Yayasan rollup logic yang bisa ditest tanpa DB
class TestableYayasanService
{
    protected array $tenants = [];
    protected array $yayasanGroups = [];
    protected array $unitDbData = []; // kode_tenant => ['siswa_aktif'=>N, 'tagihan'=>M] atau 'unreachable'

    public function setTenants(array $tenants): void { $this->tenants = $tenants; }
    public function setGroups(array $groups): void { $this->yayasanGroups = $groups; }
    public function setUnitDbData(array $data): void { $this->unitDbData = $data; }

    public function listYayasanGroups(): array
    {
        $rows = [];
        foreach ($this->yayasanGroups as $g) {
            $unitCount = count(array_filter($this->tenants, fn($t) => (int)$t['yayasan_id'] === (int)$g['id']));
            $rows[] = array_merge($g, ['unit_count' => $unitCount]);
        }
        return $rows;
    }

    public function upsertYayasanGroupLogic(array $data, array $existingGroups): int
    {
        $nama = trim((string)($data['nama_yayasan'] ?? ''));
        $kode = trim((string)($data['kode_yayasan'] ?? ''));
        if ($nama === '' || $kode === '') {
            throw new RuntimeException('nama_yayasan dan kode_yayasan wajib diisi.');
        }
        $kode = strtoupper(preg_replace('/[^A-Z0-9_\-]/i', '', $kode));
        if (strlen($kode) < 2) throw new RuntimeException('kode_yayasan tidak valid.');
        $id = (int)($data['id'] ?? 0);
        foreach ($existingGroups as $g) {
            if ($g['kode_yayasan'] === $kode && (int)$g['id'] !== $id) {
                throw new RuntimeException('Kode yayasan sudah digunakan oleh grup lain.');
            }
        }
        return $id > 0 ? $id : (count($existingGroups) + 1);
    }

    public function assignTenantLogic(int $tenantId, int $yayasanId, array $tenants, array $groups): bool
    {
        $tenant = null;
        foreach ($tenants as $t) {
            if ((int)$t['id'] === $tenantId) { $tenant = $t; break; }
        }
        if (!$tenant) throw new RuntimeException('Tenant tidak ditemukan.');
        if ($yayasanId > 0) {
            $group = null;
            foreach ($groups as $g) {
                if ((int)$g['id'] === $yayasanId) { $group = $g; break; }
            }
            if (!$group) throw new RuntimeException('Grup yayasan tidak ditemukan.');
        }
        return true;
    }

    public function getYayasanRollup(int $yayasanId): array
    {
        // Find group
        $group = null;
        foreach ($this->yayasanGroups as $g) {
            if ((int)$g['id'] === $yayasanId) { $group = $g; break; }
        }
        if (!$group) {
            return [
                'yayasan_id' => $yayasanId,
                'nama_yayasan' => '',
                'units' => [],
                'aggregate' => ['total_siswa' => 0, 'total_units' => 0, 'reachable_units' => 0],
            ];
        }
        // Find tenants
        $groupTenants = array_filter($this->tenants, fn($t) => (int)$t['yayasan_id'] === $yayasanId);
        $units = [];
        $totalSiswa = 0;
        $reachable = 0;
        foreach ($groupTenants as $t) {
            $kode = (string)$t['kode_tenant'];
            $dbData = $this->unitDbData[$kode] ?? 'unreachable';
            if ($dbData === 'unreachable') {
                $units[] = [
                    'kode_tenant' => $kode,
                    'nama_sekolah' => (string)($t['nama_sekolah'] ?? $kode),
                    'siswa_aktif' => 0,
                    'tagihan_terbuka' => 0,
                    'status' => 'unreachable',
                ];
            } else {
                $siswa = (int)($dbData['siswa_aktif'] ?? 0);
                $totalSiswa += $siswa;
                $reachable++;
                $units[] = [
                    'kode_tenant' => $kode,
                    'nama_sekolah' => (string)($dbData['nama_sekolah'] ?? $t['nama_sekolah'] ?? $kode),
                    'siswa_aktif' => $siswa,
                    'tagihan_terbuka' => (float)($dbData['tagihan_terbuka'] ?? 0),
                    'status' => 'ok',
                ];
            }
        }
        return [
            'yayasan_id' => $yayasanId,
            'nama_yayasan' => (string)$group['nama_yayasan'],
            'units' => array_values($units),
            'aggregate' => [
                'total_siswa' => $totalSiswa,
                'total_units' => count($units),
                'reachable_units' => $reachable,
            ],
        ];
    }
}

echo "=== test_saas_yayasan_rollup.php ===\n";
$svc = new TestableYayasanService();

// Setup data
$svc->setGroups([
    ['id' => 1, 'nama_yayasan' => 'Yayasan Nalarist', 'kode_yayasan' => 'YNL', 'contact_email' => null, 'contact_phone' => null],
    ['id' => 2, 'nama_yayasan' => 'Yayasan Maju Bersama', 'kode_yayasan' => 'YMB', 'contact_email' => null, 'contact_phone' => null],
]);
$svc->setTenants([
    ['id' => 101, 'kode_tenant' => 'sma1nalarist', 'nama_sekolah' => 'SMA 1 Nalarist', 'yayasan_id' => 1],
    ['id' => 102, 'kode_tenant' => 'smk2nalarist', 'nama_sekolah' => 'SMK 2 Nalarist', 'yayasan_id' => 1],
    ['id' => 103, 'kode_tenant' => 'smp3nalarist', 'nama_sekolah' => 'SMP 3 Nalarist', 'yayasan_id' => 1],
    ['id' => 201, 'kode_tenant' => 'sdmaju', 'nama_sekolah' => 'SD Maju', 'yayasan_id' => 2],
]);
$svc->setUnitDbData([
    'sma1nalarist' => ['siswa_aktif' => 300, 'tagihan_terbuka' => 1500000, 'nama_sekolah' => 'SMA 1 Nalarist'],
    'smk2nalarist' => ['siswa_aktif' => 200, 'tagihan_terbuka' => 800000, 'nama_sekolah' => 'SMK 2 Nalarist'],
    'smp3nalarist' => 'unreachable', // DB tidak bisa diakses
    'sdmaju' => ['siswa_aktif' => 150, 'tagihan_terbuka' => 0, 'nama_sekolah' => 'SD Maju'],
]);

// Test 1: getYayasanRollup dengan yayasan_id tidak ada mengembalikan empty units
$emptyRollup = $svc->getYayasanRollup(999);
checkYay('Non-existent yayasan_id returns empty units', count($emptyRollup['units']) === 0);

// Test 2: aggregate total_siswa = 0 untuk yayasan tidak ada
checkYay('Non-existent yayasan total_siswa = 0', $emptyRollup['aggregate']['total_siswa'] === 0);

// Test 3: unit yang tidak bisa dihubungi di-mark unreachable tanpa throw Exception
$rollup = $svc->getYayasanRollup(1);
$unreachableUnits = array_filter($rollup['units'], fn($u) => $u['status'] === 'unreachable');
checkYay('Unreachable unit marked as unreachable (no exception)', count($unreachableUnits) === 1,
    'unreachable count=' . count($unreachableUnits));

// Test 4: aggregate total_siswa = sum dari unit yang reachable saja
$expectedSiswa = 300 + 200; // smp3nalarist unreachable
checkYay('aggregate total_siswa = sum of reachable units only',
    $rollup['aggregate']['total_siswa'] === $expectedSiswa,
    'expected=' . $expectedSiswa . ' got=' . $rollup['aggregate']['total_siswa']);

// Test 5: aggregate reachable_units = 2 (dari 3 unit di yayasan 1)
checkYay('aggregate reachable_units = 2 (of 3)',
    $rollup['aggregate']['reachable_units'] === 2,
    'got=' . $rollup['aggregate']['reachable_units']);

// Test 6: aggregate total_units = 3 (termasuk yang unreachable)
checkYay('aggregate total_units = 3 (including unreachable)',
    $rollup['aggregate']['total_units'] === 3,
    'got=' . $rollup['aggregate']['total_units']);

// Test 7: return structure has required keys (units, aggregate)
checkYay('Rollup return has key: units', array_key_exists('units', $rollup));
checkYay('Rollup return has key: aggregate', array_key_exists('aggregate', $rollup));
checkYay('Rollup return has key: yayasan_id', array_key_exists('yayasan_id', $rollup));
checkYay('Rollup return has key: nama_yayasan', array_key_exists('nama_yayasan', $rollup));

// Test 8: upsertYayasanGroup menolak kode_yayasan duplikat
$dupRejected = false;
try {
    $svc->upsertYayasanGroupLogic(
        ['nama_yayasan' => 'Test', 'kode_yayasan' => 'YNL'], // YNL already id=1
        [['id' => 1, 'kode_yayasan' => 'YNL'], ['id' => 2, 'kode_yayasan' => 'YMB']]
    );
} catch (RuntimeException $e) {
    $dupRejected = strpos($e->getMessage(), 'sudah digunakan') !== false;
}
checkYay('upsertYayasanGroup rejects duplicate kode_yayasan', $dupRejected);

// Test 9: assignTenantToYayasan menolak tenant yang tidak ada
$tenantNotFound = false;
try {
    $svc->assignTenantLogic(9999, 1,
        [['id' => 101, 'kode_tenant' => 'sma1nalarist', 'yayasan_id' => 1]],
        [['id' => 1, 'nama_yayasan' => 'Yayasan Nalarist', 'kode_yayasan' => 'YNL']]
    );
} catch (RuntimeException $e) {
    $tenantNotFound = strpos($e->getMessage(), 'Tenant tidak ditemukan') !== false;
}
checkYay('assignTenantToYayasan rejects non-existent tenant', $tenantNotFound);

// Test 10: listYayasanGroups() includes unit_count
$list = $svc->listYayasanGroups();
$ynl = array_values(array_filter($list, fn($g) => $g['kode_yayasan'] === 'YNL'))[0] ?? null;
checkYay('listYayasanGroups includes unit_count field', isset($ynl['unit_count']));
checkYay('listYayasanGroups unit_count = 3 for YNL', isset($ynl['unit_count']) && $ynl['unit_count'] === 3,
    'got=' . ($ynl['unit_count'] ?? 'null'));

$total = 14; // total assertions above
$passed = $total - $fails;
echo "\n--- Passed: {$passed} | Failed: {$fails} ---\n";
if ($fails > 0) exit(1);
echo "14 passed\n";
