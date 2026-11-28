<?php
/**
 * Measured Before-vs-After Performance Benchmark:
 * Legacy CI3 Full HTML Navigation vs Modern React SPA + /api/v1/* JSON
 * Run: php tests/benchmark_modern_vs_legacy.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$cookieFile = sys_get_temp_dir() . '/nos_bench_' . getmypid() . '.txt';
@unlink($cookieFile);

function benchReq(string $method, string $path, array $form = []): array {
    global $domain, $cookieFile;
    $ch = curl_init("https://$domain$path");
    $opts = [
        CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
    ];
    if ($form) $opts[CURLOPT_POSTFIELDS] = http_build_query($form);
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return [
        'code'  => (int)$info['http_code'],
        'ms'    => round($info['total_time'] * 1000, 1),
        'bytes' => strlen((string)$body),
        'wire'  => (int)$info['size_download'],
    ];
}

// Login once
$auth = benchReq('GET', '/auth');
$ch = curl_init("https://$domain/auth");
curl_setopt_array($ch, [CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile]);
$html = curl_exec($ch);
curl_close($ch);
preg_match('/csrf_token[^>]*value="([^"]+)"/', $html, $m);
benchReq('POST', '/auth/cek_login', ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']);

$pairs = [
    ['Eksekutif', '/eksekutif', '/api/v1/eksekutif/summary'],
    ['Studio AI', '/aistudio', '/api/v1/ai-studio/overview'],
    ['Presensi', '/presensi/gerbang', '/api/v1/presensi/overview'],
    ['Keuangan', '/keuangan/tagihan', '/api/v1/keuangan/overview'],
    ['Kurikulum', '/kurikulum', '/api/v1/kurikulum/overview'],
    ['Data Master', '/datasiswa', '/api/v1/master/siswa?page=1&per_page=20'],
    ['CBT', '/cbtbanksoal', '/api/v1/cbt/overview?page=1&per_page=20'],
    ['Rapor', '/rapormerdeka', '/api/v1/rapor/overview?page=1&per_page=20'],
];

echo "========================================================================================\n";
echo " NOS PERFORMANCE BENCHMARK (OBSERVED: Legacy CI3 HTML vs Modern SPA /api/v1/* JSON)\n";
echo "========================================================================================\n";
printf("%-13s | %-22s | %-22s | %-18s\n", 'Module', 'Legacy HTML (Size/ms)', 'Modern JSON (Size/ms)', 'Payload Reduction');
echo str_repeat('-', 88) . "\n";

$totLegacy = 0; $totModern = 0;
foreach ($pairs as [$name, $legacyPath, $modernPath]) {
    $l = benchReq('GET', $legacyPath);
    $n = benchReq('GET', $modernPath);
    $totLegacy += $l['bytes'];
    $totModern += $n['bytes'];
    $pct = $l['bytes'] > 0 ? round((1 - ($n['bytes'] / $l['bytes'])) * 100, 1) : 0;
    printf(
        "%-13s | %7.1f KB (%5.1f ms) | %7.1f KB (%5.1f ms) | -%5.1f%%\n",
        $name,
        $l['bytes'] / 1024, $l['ms'],
        $n['bytes'] / 1024, $n['ms'],
        $pct
    );
}
echo str_repeat('-', 88) . "\n";
$totPct = $totLegacy > 0 ? round((1 - ($totModern / $totLegacy)) * 100, 1) : 0;
printf(
    "TOTAL (8 nav) | %7.1f KB            | %7.1f KB            | -%5.1f%% bandwidth\n",
    $totLegacy / 1024, $totModern / 1024, $totPct
);
@unlink($cookieFile);
