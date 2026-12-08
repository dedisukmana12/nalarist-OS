<?php
/**
 * NOS Multi-Tenant SaaS Bootstrapper
 * Loads .env, resolves HTTP_HOST to tenant database & isolated storage/session.
 */
(function () {
    $root = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) : dirname(__DIR__, 2);
    $envFile = $root . '/.env';
    if (is_file($envFile)) {
        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                list($k, $v) = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v, " \t\n\r\0\x0B\"'");
                if ($k !== '' && !defined($k)) {
                    define($k, $v);
                }
            }
        }
    }

    $dbHost    = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
    $dbUser    = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
    $dbPass    = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
    $masterDb  = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';
    $defaultDb = defined('NOS_DEFAULT_DB') ? NOS_DEFAULT_DB : 'nos_staging';
    $saasOn    = defined('NOS_SAAS_ENABLED') && NOS_SAAS_ENABLED === 'true';

    $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim(explode(':', $_SERVER['HTTP_HOST'])[0])) : '';
    $isOwnerHost = defined('NOS_OWNER_DOMAIN') && $host !== '' && $host === strtolower(NOS_OWNER_DOMAIN);
    $rawPlatformHosts = defined('NOS_PLATFORM_HOSTS') && trim((string)NOS_PLATFORM_HOSTS) !== ''
        ? (string)NOS_PLATFORM_HOSTS
        : (defined('NOS_LANDING_DOMAIN') ? (string)NOS_LANDING_DOMAIN : '');
    $platformHosts = array_values(array_filter(array_map('strtolower', array_map('trim', explode(',', $rawPlatformHosts)))));

    $tenantCode   = defined('NOS_FALLBACK_TENANT_CODE') ? NOS_FALLBACK_TENANT_CODE : 'mabojongjati';
    $tenantDb     = $defaultDb;
    $tenantStatus = 'active';
    $tenantName   = defined('NOS_FALLBACK_TENANT_NAME') ? NOS_FALLBACK_TENANT_NAME : 'MA Bojongjati';
    $featuresJson = '{"akademik":true,"elearning":true,"cbt":true,"rapor":true,"presensi":true,"orangtua":true,"keuangan":true,"wakamad":true,"ai":true,"intelligence_prompt":false}';
    $maxSiswa     = 99999;

    if ($isOwnerHost) {
        $tenantCode = 'owner';
        $tenantDb   = $masterDb;
        $tenantName = 'NOS SaaS Owner';
    } elseif (in_array($host, $platformHosts, true)) {
        $tenantCode = 'platform';
        $tenantDb   = $masterDb;
        $tenantName = 'Nalarist OS Platform';
    } elseif ($saasOn && $host !== '' && PHP_SAPI !== 'cli') {
        $domainCacheDir = $root . '/application/cache/domains';
        $cacheFile = $domainCacheDir . '/' . hash('sha256', $host) . '.json';
        $cacheTtl = 60;
        $cacheHit = false;

        if (is_file($cacheFile)) {
            $mtime = @filemtime($cacheFile);
            if ($mtime !== false && (time() - $mtime) < $cacheTtl) {
                $rawCache = @file_get_contents($cacheFile);
                $cached = is_string($rawCache) ? json_decode($rawCache, true) : null;
                if (
                    is_array($cached)
                    && !empty($cached['tenant_code'])
                    && !empty($cached['tenant_db'])
                    && !empty($cached['features_json'])
                    && isset($cached['cached_at'])
                    && (time() - (int)$cached['cached_at']) < $cacheTtl
                    && !in_array((string)($cached['tenant_status'] ?? ''), ['suspended', 'expired', 'soft_readonly'], true)
                ) {
                    $tenantCode   = (string)$cached['tenant_code'];
                    $tenantName   = (string)($cached['tenant_name'] ?? $tenantName);
                    $tenantDb     = (string)$cached['tenant_db'];
                    $tenantStatus = (string)($cached['tenant_status'] ?? 'active');
                    $maxSiswa     = (int)($cached['max_siswa'] ?? $maxSiswa);
                    $featuresJson = (string)$cached['features_json'];
                    $cacheHit     = true;
                }
            }
        }

        if (!$cacheHit) {
            if (!function_exists('mysqli_connect')) {
                http_response_code(503);
                echo 'Layanan tenant sementara tidak tersedia.';
                exit;
            }
            $mysqli = @mysqli_connect($dbHost, $dbUser, $dbPass, $masterDb);
            if (!$mysqli) {
                http_response_code(503);
                echo 'Layanan tenant sementara tidak tersedia.';
                exit;
            }
            $stmt = mysqli_prepare($mysqli, "SELECT t.kode_tenant, t.nama_sekolah, t.db_name, t.status, t.max_siswa_override, p.max_siswa, p.features_json, p.module_flags_json, t.module_overrides_json
                FROM saas_domains d
                JOIN saas_tenants t ON t.id = d.tenant_id
                LEFT JOIN saas_packages p ON p.id = t.package_id
                WHERE d.domain = ? LIMIT 1");
            if (!$stmt) {
                mysqli_close($mysqli);
                http_response_code(503);
                echo 'Layanan tenant sementara tidak tersedia.';
                exit;
            }
            mysqli_stmt_bind_param($stmt, 's', $host);
            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                mysqli_close($mysqli);
                http_response_code(503);
                echo 'Layanan tenant sementara tidak tersedia.';
                exit;
            }
            mysqli_stmt_bind_result($stmt, $cKode, $cNama, $cDb, $cStatus, $cMaxOv, $cMaxPkg, $cFeat, $cPkgModFlags, $cTenantModOv);
            if (mysqli_stmt_fetch($stmt)) {
                $tenantCode   = $cKode;
                $tenantName   = $cNama;
                $tenantDb     = $cDb;
                $tenantStatus = $cStatus;
                $maxSiswa     = $cMaxOv ? (int)$cMaxOv : (int)$cMaxPkg;

                $allModKeys = ['master','users','settings','sdm','elearning','presensi','bk','kesiswaan','perpustakaan','sarpras','humas','operasional','kurikulum','cbt','rapor','ai_studio','keuangan','keuangan_institusi','webprofile','eksekutif','intelligence_prompt'];
                $mergedMods = array_fill_keys($allModKeys, true);
                // Plug & Play Add-Ons default to OFF unless explicitly enabled in package or tenant overrides
                $mergedMods['intelligence_prompt'] = false;
                $pkgModDec = is_string($cPkgModFlags) && $cPkgModFlags !== '' ? json_decode($cPkgModFlags, true) : null;
                if (is_array($pkgModDec)) {
                    foreach ($pkgModDec as $mk => $mv) {
                        if (array_key_exists($mk, $mergedMods)) $mergedMods[$mk] = !empty($mv);
                    }
                }
                $tenOvDec = is_string($cTenantModOv) && $cTenantModOv !== '' ? json_decode($cTenantModOv, true) : null;
                if (is_array($tenOvDec)) {
                    foreach ($tenOvDec as $mk => $mv) {
                        if (array_key_exists($mk, $mergedMods)) $mergedMods[$mk] = !empty($mv);
                    }
                }
                // Core Always-ON
                $mergedMods['master'] = true;
                $mergedMods['users'] = true;
                $mergedMods['settings'] = true;
                // Legacy feature aliases for Api_v1 controllers
                $mergedMods['ai'] = $mergedMods['ai_studio'];
                $mergedMods['osis'] = $mergedMods['kesiswaan'];
                $mergedMods['wakamad'] = $mergedMods['webprofile'];
                $mergedMods['akademik'] = ($mergedMods['kurikulum'] || $mergedMods['operasional'] || $mergedMods['master']);
                $featuresJson = json_encode($mergedMods, JSON_UNESCAPED_UNICODE) ?: ($cFeat ?: $featuresJson);

                if (!in_array($tenantStatus, ['suspended', 'expired', 'soft_readonly'], true)) {
                    if (!is_dir($domainCacheDir)) {
                        @mkdir($domainCacheDir, 0775, true);
                    }
                    if (is_dir($domainCacheDir) && is_writable($domainCacheDir)) {
                        $cachePayload = json_encode([
                            'host'          => $host,
                            'tenant_code'   => $tenantCode,
                            'tenant_name'   => $tenantName,
                            'tenant_db'     => $tenantDb,
                            'tenant_status' => $tenantStatus,
                            'max_siswa'     => $maxSiswa,
                            'features_json' => $featuresJson,
                            'cached_at'     => time(),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        if (is_string($cachePayload)) {
                            $tmpCacheFile = $cacheFile . '.' . getmypid() . '.tmp';
                            if (@file_put_contents($tmpCacheFile, $cachePayload, LOCK_EX) !== false) {
                                @chmod($tmpCacheFile, 0640);
                                @rename($tmpCacheFile, $cacheFile);
                            }
                        }
                    }
                } elseif (is_file($cacheFile)) {
                    @unlink($cacheFile);
                }
            } else {
                mysqli_stmt_close($stmt);
                mysqli_close($mysqli);
                http_response_code(404);
                echo 'Domain sekolah belum terdaftar.';
                exit;
            }
            mysqli_stmt_close($stmt);
            mysqli_close($mysqli);
        }
    } elseif ($saasOn && PHP_SAPI !== 'cli') {
        http_response_code(404);
        echo 'Domain layanan tidak dikenal.';
        exit;
    }

    if (!defined('NOS_IS_OWNER'))       define('NOS_IS_OWNER', $isOwnerHost);
    if (!defined('NOS_TENANT_CODE'))    define('NOS_TENANT_CODE', $tenantCode);
    if (!defined('NOS_TENANT_NAME'))    define('NOS_TENANT_NAME', $tenantName);
    if (!defined('NOS_TENANT_DB'))      define('NOS_TENANT_DB', $tenantDb);
    if (!defined('NOS_TENANT_STATUS'))  define('NOS_TENANT_STATUS', $tenantStatus);
    if (!defined('NOS_TENANT_FEATURES')) define('NOS_TENANT_FEATURES', $featuresJson);
    if (!defined('NOS_TENANT_MAX_SISWA')) define('NOS_TENANT_MAX_SISWA', $maxSiswa);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        header('X-NOS-Tenant: ' . $tenantCode);
    }

    if (!$isOwnerHost && PHP_SAPI !== 'cli' && in_array($tenantStatus, ['suspended', 'expired'], true)) {
        http_response_code(503);
        $message = $tenantStatus === 'expired'
            ? 'Masa aktif langganan SaaS sekolah Anda telah berakhir.'
            : 'Akses operasional sekolah ditangguhkan sampai pembayaran langganan dilunasi.';
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Layanan Ditangguhkan</title><style>body{font-family:Arial,sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px}.box{max-width:460px;background:#fff;border-radius:12px;padding:28px;text-align:center;box-shadow:0 10px 25px rgba(15,23,42,.08)}.b{display:inline-block;background:#fee2e2;color:#991b1b;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;margin-bottom:12px}</style></head><body><div class="box"><div class="b">LANGGANAN ' . strtoupper($tenantStatus) . '</div><h2>Portal ' . htmlspecialchars($tenantName, ENT_QUOTES, 'UTF-8') . ' Sedang Ditangguhkan</h2><p style="color:#475569;font-size:14px;line-height:1.6">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . ' Silakan hubungi tim SaaS Owner.</p></div></body></html>';
        exit;
    }

    if (!$isOwnerHost && PHP_SAPI !== 'cli' && $tenantStatus === 'soft_readonly') {
        $requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $requestPath = rtrim(strtolower($requestPath), '/');
        $requestMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $isWrite = in_array($requestMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $isLoginOrLogout = (bool)preg_match('~(?:^|/)(?:auth/)?(?:login|logout|cek_login)$~', $requestPath);

        if ($isWrite && !$isLoginOrLogout) {
            http_response_code(403);
            if (strpos($requestPath, '/api/') === 0) {
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode([
                    'success' => false,
                    'code' => 'TENANT_READONLY',
                    'message' => 'Tenant sedang dalam mode baca-saja; operasi tulis ditolak.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                echo 'Tenant sedang dalam mode baca-saja. Operasi tulis ditolak.';
            }
            exit;
        }
    }

    // Ensure isolated session directory exists
    $sessDir = $root . '/application/cache/sessions/' . $tenantCode;
    if (!is_dir($sessDir)) {
        @mkdir($sessDir, 0775, true);
    }
    // Ensure isolated tenant upload directory exists (skip for pilot 'mabojongjati' which uses root uploads/)
    if ($tenantCode !== 'mabojongjati' && $tenantCode !== 'owner') {
        $upDir = $root . '/uploads/tenants/' . $tenantCode;
        if (!is_dir($upDir)) {
            @mkdir($upDir, 0775, true);
        }
    }
})();
