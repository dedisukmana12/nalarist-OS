<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Upload Helper — Tenant-Isolated File Upload Functions
 * Created: 2026-12-04 (Phase 2 — GAP-001 fix)
 * 
 * Provides tenant-isolated upload paths to prevent cross-tenant file access.
 */

if (!function_exists('get_tenant_upload_path')) {
    /**
     * Get tenant-isolated upload path
     * 
     * @param string $subdir Subdirectory (e.g., 'siswa_foto', 'kwitansi')
     * @param bool $create Create directory if not exists (default: true)
     * @return string Absolute path with tenant isolation
     * @throws RuntimeException if tenant context invalid
     */
    function get_tenant_upload_path($subdir = '', $create = true)
    {
        $CI =& get_instance();
        
        // Get tenant code from session or constant
        $kode = null;
        
        // Try session first (normal web request)
        if (isset($CI->session) && method_exists($CI->session, 'userdata')) {
            $kode = $CI->session->userdata('kode_tenant');
        }
        
        // Fallback: constant from bootstrap
        if (empty($kode) && defined('NOS_TENANT_CODE')) {
            $kode = NOS_TENANT_CODE;
        }
        
        // CLI context: allow override via environment
        if (empty($kode) && PHP_SAPI === 'cli' && getenv('NOS_TENANT_CODE')) {
            $kode = getenv('NOS_TENANT_CODE');
        }
        
        if (empty($kode)) {
            log_message('error', 'get_tenant_upload_path: kode_tenant not available in context');
            throw new RuntimeException('Invalid tenant context — cannot determine upload path');
        }
        
        // Validate tenant code (alphanumeric + underscore only)
        if (!preg_match('/^[a-z0-9_]+$/i', $kode)) {
            log_message('error', "get_tenant_upload_path: invalid tenant code format: {$kode}");
            throw new RuntimeException('Invalid tenant code format');
        }
        
        // Base path: /var/www/nos/uploads/tenants/{kode}
        $base = FCPATH . 'uploads/tenants/' . $kode;
        
        // Create tenant root if needed
        if ($create && !is_dir($base)) {
            if (!mkdir($base, 0750, true)) {
                log_message('error', "get_tenant_upload_path: failed to create tenant dir: {$base}");
                throw new RuntimeException('Failed to create tenant upload directory');
            }
            chmod($base, 0750);
            
            // Create index.html to prevent directory listing
            $index_content = '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body><h1>Forbidden</h1></body></html>';
            file_put_contents($base . '/index.html', $index_content);
            chmod($base . '/index.html', 0644);
        }
        
        // If subdir specified, append it
        if (!empty($subdir)) {
            $subdir = trim($subdir, '/');
            
            // Validate subdir (no path traversal)
            if (strpos($subdir, '..') !== false || strpos($subdir, './') !== false) {
                log_message('error', "get_tenant_upload_path: path traversal attempt in subdir: {$subdir}");
                throw new RuntimeException('Invalid subdirectory path');
            }
            
            $full_path = $base . '/' . $subdir;
            
            if ($create && !is_dir($full_path)) {
                if (!mkdir($full_path, 0750, true)) {
                    log_message('error', "get_tenant_upload_path: failed to create subdir: {$full_path}");
                    throw new RuntimeException('Failed to create upload subdirectory');
                }
                chmod($full_path, 0750);
            }
            
            return $full_path;
        }
        
        return $base;
    }
}

if (!function_exists('get_tenant_upload_url')) {
    /**
     * Get tenant-isolated upload URL
     * 
     * @param string $subdir Subdirectory
     * @param string $filename Optional filename to append
     * @return string URL path (relative to site root)
     */
    function get_tenant_upload_url($subdir = '', $filename = '')
    {
        $CI =& get_instance();
        
        // Get tenant code (same logic as get_tenant_upload_path)
        $kode = null;
        if (isset($CI->session) && method_exists($CI->session, 'userdata')) {
            $kode = $CI->session->userdata('kode_tenant');
        }
        if (empty($kode) && defined('NOS_TENANT_CODE')) {
            $kode = NOS_TENANT_CODE;
        }
        
        if (empty($kode)) {
            return base_url('uploads/');
        }
        
        $path = 'uploads/tenants/' . $kode;
        
        if (!empty($subdir)) {
            $path .= '/' . trim($subdir, '/');
        }
        
        if (!empty($filename)) {
            $path .= '/' . trim($filename, '/');
        }
        
        return base_url($path);
    }
}

if (!function_exists('migrate_upload_to_tenant')) {
    /**
     * Migrate a file from legacy uploads/ to tenant-isolated path
     * 
     * @param string $old_path Old path (relative to uploads/, e.g., 'foto_siswa/12345.jpg')
     * @param string $new_subdir New subdirectory (e.g., 'foto_siswa')
     * @param bool $delete_old Delete old file after successful migration (default: false)
     * @return string|false New absolute path on success, false on failure
     */
    function migrate_upload_to_tenant($old_path, $new_subdir, $delete_old = false)
    {
        $old_full_path = FCPATH . 'uploads/' . ltrim($old_path, '/');
        
        // Check if old file exists
        if (!is_file($old_full_path)) {
            return false;
        }
        
        try {
            // Get new tenant path
            $new_dir = get_tenant_upload_path($new_subdir);
            $filename = basename($old_path);
            $new_full_path = $new_dir . '/' . $filename;
            
            // Copy file
            if (!copy($old_full_path, $new_full_path)) {
                log_message('error', "migrate_upload_to_tenant: copy failed from {$old_full_path} to {$new_full_path}");
                return false;
            }
            
            // Set correct permissions
            chmod($new_full_path, 0640);
            
            // Delete old if requested
            if ($delete_old) {
                @unlink($old_full_path);
            }
            
            log_message('info', "migrate_upload_to_tenant: migrated {$old_path} to tenant path");
            
            return $new_full_path;
            
        } catch (Exception $e) {
            log_message('error', "migrate_upload_to_tenant: exception: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('validate_tenant_file_access')) {
    /**
     * Validate that current tenant has access to a file path
     * 
     * @param string $file_path Absolute file path
     * @return bool True if file belongs to current tenant
     */
    function validate_tenant_file_access($file_path)
    {
        $CI =& get_instance();
        
        $kode = null;
        if (isset($CI->session) && method_exists($CI->session, 'userdata')) {
            $kode = $CI->session->userdata('kode_tenant');
        }
        if (empty($kode) && defined('NOS_TENANT_CODE')) {
            $kode = NOS_TENANT_CODE;
        }
        
        if (empty($kode)) {
            return false;
        }
        
        // Check if file is in this tenant's directory
        $tenant_base = FCPATH . 'uploads/tenants/' . $kode;
        $real_path = realpath($file_path);
        $real_tenant_base = realpath($tenant_base);
        
        if ($real_path === false || $real_tenant_base === false) {
            return false;
        }
        
        // File must be within tenant directory (prevent path traversal)
        return strpos($real_path, $real_tenant_base) === 0;
    }
}
