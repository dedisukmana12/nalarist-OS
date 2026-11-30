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
        if (function_exists('get_instance')) {
            $CI =& get_instance();
            if (isset($CI->db) && $CI->db->table_exists('school_feature_overrides')) {
                foreach ($CI->db->get('school_feature_overrides')->result() as $row) {
                    $parsed[$row->feature_key] = (bool)$row->enabled;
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
        return !isset($f[$key]) || !empty($f[$key]);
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
