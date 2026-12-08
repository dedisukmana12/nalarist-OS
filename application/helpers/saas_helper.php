<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('saas_features')) {
    function saas_features()
    {
        static $parsed = null;
        if ($parsed !== null) {
            return $parsed;
        }
        $raw = defined('NOS_TENANT_FEATURES') ? NOS_TENANT_FEATURES : '{}';
        $arr = json_decode($raw, true);
        $parsed = is_array($arr) ? $arr : [];
        $paidAddons = ['intelligence_prompt'];
        foreach ($paidAddons as $addonKey) {
            if (!array_key_exists($addonKey, $parsed)) {
                $parsed[$addonKey] = false;
            } else {
                $parsed[$addonKey] = !empty($parsed[$addonKey]);
            }
        }
        $saasLicensedAddons = [];
        foreach ($paidAddons as $addonKey) {
            $saasLicensedAddons[$addonKey] = !empty($parsed[$addonKey]);
        }
        if (function_exists('get_instance')) {
            $CI =& get_instance();
            if (isset($CI->db) && $CI->db->table_exists('school_feature_overrides')) {
                foreach ($CI->db->get('school_feature_overrides')->result() as $row) {
                    $fk = (string)$row->feature_key;
                    if (in_array($fk, $paidAddons, true) && empty($saasLicensedAddons[$fk])) {
                        $parsed[$fk] = false;
                        continue;
                    }
                    $parsed[$fk] = (bool)$row->enabled;
                }
            }
        }
        return $parsed;
    }
}

if (!function_exists('saas_has_feature')) {
    function saas_has_feature($key)
    {
        if (defined('NOS_IS_OWNER') && NOS_IS_OWNER) {
            return true;
        }
        $f = saas_features();
        // SECURITY FIX (2026-12-04): Fail-closed instead of fail-open
        // Returns TRUE only if key exists AND is enabled
        // Previous bug: !isset($f[$key]) || !empty($f[$key]) → returned TRUE when key missing
        return isset($f[$key]) && !empty($f[$key]);
    }
}

if (!function_exists('saas_require_feature')) {
    function saas_require_feature($key, $label = '')
    {
        if (saas_has_feature($key)) {
            return true;
        }
        $CI =& get_instance();
        $CI->output->set_status_header(403);
        echo $CI->load->view('saas/upgrade_required', ['feature_key' => $key, 'feature_label' => $label ?: ucfirst($key)], true);
        exit;
    }
}

if (!function_exists('saas_max_siswa')) {
    function saas_max_siswa()
    {
        return defined('NOS_TENANT_MAX_SISWA') ? (int)NOS_TENANT_MAX_SISWA : 99999;
    }
}

if (!function_exists('saas_check_student_quota')) {
    function saas_check_student_quota($currentCount)
    {
        return (int)$currentCount < saas_max_siswa();
    }
}

if (!function_exists('saas_can_add_siswa')) {
    function saas_can_add_siswa(int $currentActiveCount, int $adding = 1): array
    {
        $current = max(0, $currentActiveCount);
        $add = max(0, $adding);
        $max = saas_max_siswa();
        $projected = $current + $add;

        if ($max <= 0) {
            return [
                'allowed' => true,
                'soft_warning' => false,
                'current' => $current,
                'max' => $max,
                'hard_limit' => 0,
                'usage_percent' => 0.0,
                'message' => 'Kuota siswa tidak dibatasi.',
            ];
        }

        $softThreshold = (int)ceil($max * 0.9);
        $hardLimit = max($max, (int)floor($max * 1.10));
        $usagePercent = round(($projected / $max) * 100, 2);
        $softWarning = $projected >= $softThreshold;
        $allowed = $projected <= $hardLimit;

        if (!$allowed) {
            $message = "Kuota siswa melampaui batas maksimal paket ({$projected}/{$hardLimit} maks toleransi 110% dari {$max} siswa). Hubungi tim NOS untuk upgrade paket.";
        } elseif ($softWarning) {
            $message = "Peringatan kuota siswa mendekati batas paket ({$projected}/{$max} siswa, {$usagePercent}%).";
        } else {
            $message = 'OK';
        }

        return [
            'allowed' => $allowed,
            'soft_warning' => $softWarning,
            'current' => $current,
            'max' => $max,
            'hard_limit' => $hardLimit,
            'usage_percent' => $usagePercent,
            'message' => $message,
        ];
    }
}

if (!function_exists('saas_tenant_is_soft_readonly')) {
    function saas_tenant_is_soft_readonly(): bool
    {
        return (!defined('NOS_IS_OWNER') || !NOS_IS_OWNER)
            && defined('NOS_TENANT_STATUS')
            && NOS_TENANT_STATUS === 'soft_readonly';
    }
}

if (!function_exists('saas_grace_warning_payload')) {
    function saas_grace_warning_payload($user): array
    {
        $status = defined('NOS_TENANT_STATUS') ? (string)NOS_TENANT_STATUS : '';
        if (!in_array($status, ['grace_warning', 'grace_period'], true) || !is_object($user) || empty($user->id)) {
            return ['show' => false];
        }

        $role = strtolower(trim((string)($user->role ?? '')));
        $allowedGroups = ['admin', 'administrator', 'bendahara', 'kepsek', 'kepala_sekolah'];
        if (in_array($role, $allowedGroups, true)) {
            return ['show' => true, 'message' => 'Tagihan langganan perlu ditindaklanjuti.'];
        }

        $CI =& get_instance();
        if (!isset($CI->ion_auth) || !method_exists($CI->ion_auth, 'in_group')) {
            return ['show' => false];
        }

        $visible = $CI->ion_auth->in_group($allowedGroups, (int)$user->id);
        return $visible
            ? ['show' => true, 'message' => 'Tagihan langganan perlu ditindaklanjuti.']
            : ['show' => false];
    }
}
