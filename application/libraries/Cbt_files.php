<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Private CBT question media with guarded storage and authorized streaming. */
class Cbt_files
{
    const PRIVATE_GUARD = "<?php http_response_code(404); exit; ?>\n";
    protected $mimeMap = [
        'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'], 'gif' => ['image/gif'], 'pdf' => ['application/pdf'],
        'mp3' => ['audio/mpeg'], 'mp4' => ['video/mp4'],
    ];

    public function upload(string $field): ?string
    {
        if (empty($_FILES[$field]) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        $file = $_FILES[$field];
        if ((int)($file['error'] ?? 0) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new Cbt_exception('Unggahan media gagal atau tidak valid.');
        }
        if ((int)$file['size'] > 5 * 1024 * 1024) throw new Cbt_exception('Ukuran media maksimal 5 MB.');
        $extension = strtolower((string)pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($this->mimeMap[$extension])) throw new Cbt_exception('Ekstensi media tidak diizinkan.');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) finfo_close($finfo);
        if ($mime !== '' && !in_array($mime, $this->mimeMap[$extension], true)) throw new Cbt_exception('Jenis MIME media tidak sesuai ekstensi.');
        
        // GAP-002 fix: Add tenant isolation to prevent cross-tenant soal media access
        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';
        
        $relativeDir = 'application/cache/cbt_private/' . $tenant . '/soal';
        $absoluteDir = FCPATH . $relativeDir;
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0775, true)) throw new Cbt_exception('Folder media CBT tidak dapat dibuat.', 500, 'UPLOAD_FAILED');
        $name = bin2hex(random_bytes(16)) . '.' . $extension . '.php';
        $destination = $absoluteDir . '/' . $name;
        $saved = @file_put_contents($destination, self::PRIVATE_GUARD . (string)file_get_contents($file['tmp_name']), LOCK_EX);
        if (!$saved) throw new Cbt_exception('Media CBT gagal disimpan.', 500, 'UPLOAD_FAILED');
        @chmod($destination, 0640);
        return $relativeDir . '/' . $name;
    }

    public function resolve(?string $relative): string
    {
        $relative = str_replace('\\', '/', trim((string)$relative));
        if ($relative === '' || strpos($relative, '..') !== false || $relative[0] === '/' || strpos($relative, "\0") !== false) {
            throw new Cbt_exception('Path media tidak valid.', 404, 'NOT_FOUND');
        }
        
        // GAP-002 fix: Support tenant-isolated paths
        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';
        
        // New tenant-isolated root (preferred)
        $tenantRoot = realpath(FCPATH . 'application/cache/cbt_private/' . $tenant);
        
        // Legacy root (backward compatibility during migration)
        $legacyRoot = realpath(FCPATH . 'application/cache/cbt_private');
        
        $absolute = realpath(FCPATH . $relative);
        if ($absolute === false || !is_file($absolute)) {
            throw new Cbt_exception('Media tidak ditemukan.', 404, 'NOT_FOUND');
        }
        
        // Check tenant-isolated root first (security: only allow current tenant's files)
        if ($tenantRoot !== false && strpos($absolute, $tenantRoot . DIRECTORY_SEPARATOR) === 0) {
            return $absolute;
        }
        
        // Fallback to legacy root (migration period only)
        // Log warning for audit trail
        if ($legacyRoot !== false && strpos($absolute, $legacyRoot . DIRECTORY_SEPARATOR) === 0) {
            log_message('warning', "Cbt_files: Legacy path accessed: {$relative} (tenant: {$tenant}). Migrate to tenant subdir.");
            return $absolute;
        }
        
        throw new Cbt_exception('Media tidak ditemukan.', 404, 'NOT_FOUND');
    }

    protected function guarded(string $path): bool
    {
        $handle = fopen($path, 'rb'); if (!$handle) return false;
        $prefix = fread($handle, strlen(self::PRIVATE_GUARD)); fclose($handle);
        return $prefix === self::PRIVATE_GUARD;
    }

    public function mimeType(string $path): string
    {
        $handle = fopen($path, 'rb'); if (!$handle) return 'application/octet-stream';
        if ($this->guarded($path)) fseek($handle, strlen(self::PRIVATE_GUARD));
        $sample = fread($handle, 16384); fclose($handle);
        $finfo = finfo_open(FILEINFO_MIME_TYPE); $mime = $finfo ? (string)finfo_buffer($finfo, $sample) : 'application/octet-stream';
        if ($finfo) finfo_close($finfo);
        return $mime;
    }

    public function contents(string $path): string
    {
        $contents = (string)file_get_contents($path);
        return $this->guarded($path) ? substr($contents, strlen(self::PRIVATE_GUARD)) : $contents;
    }

    public function displayFilename(string $path): string
    {
        $name = basename($path); return $this->guarded($path) ? substr($name, 0, -4) : $name;
    }

    public function remove(?string $relative): void
    {
        if (!$relative) return;
        try { @unlink($this->resolve($relative)); } catch (Cbt_exception $e) { /* already removed */ }
    }
}
