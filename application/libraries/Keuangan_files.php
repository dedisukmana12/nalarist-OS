<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Isolated finance uploads and authorized path resolution. */
class Keuangan_files
{
    const PRIVATE_GUARD = "<?php http_response_code(404); exit; ?>\n";

    protected $ci;
    protected $mimeMap = [
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
    ];

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    public function upload(string $field, string $category, array $extensions = ['png', 'jpg', 'jpeg', 'webp', 'pdf'], bool $private = true): ?string
    {
        if (empty($_FILES[$field]) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        $file = $_FILES[$field];
        if ((int)($file['error'] ?? 0) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new Keuangan_exception('Unggahan bukti gagal atau tidak valid.');
        }
        if ((int)$file['size'] > 2 * 1024 * 1024) throw new Keuangan_exception('Ukuran file maksimal 2 MB.');
        $extension = strtolower((string)pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $extensions, true) || !isset($this->mimeMap[$extension])) {
            throw new Keuangan_exception('Ekstensi file tidak diizinkan.');
        }
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = $finfo ? (string)finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) finfo_close($finfo);
        if ($mime !== '' && !in_array($mime, $this->mimeMap[$extension], true)) {
            throw new Keuangan_exception('Jenis MIME file tidak sesuai dengan ekstensinya.');
        }
        $safeCategory = preg_replace('/[^a-z0-9_-]/', '', strtolower($category));
        if ($safeCategory === '') throw new Keuangan_exception('Kategori ungahan tidak valid.', 500, 'UPLOAD_FAILED');
        
        // GAP-001 fix: Add tenant isolation to prevent cross-tenant file access
        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';
        
        $relativeDir = ($private ? 'application/cache/keuangan_private/' : 'uploads/keuangan/') . $tenant . '/' . $safeCategory;
        $absoluteDir = FCPATH . $relativeDir;
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0775, true)) {
            throw new Keuangan_exception('Folder penyimpanan bukti tidak dapat dibuat.', 500, 'UPLOAD_FAILED');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension . ($private ? '.php' : '');
        $destination = $absoluteDir . '/' . $name;
        if ($private) {
            $contents = self::PRIVATE_GUARD . (string)file_get_contents($file['tmp_name']);
            $saved = @file_put_contents($destination, $contents, LOCK_EX);
        } else {
            $saved = @move_uploaded_file($file['tmp_name'], $destination);
        }
        if (!$saved) throw new Keuangan_exception('Bukti gagal disimpan.', 500, 'UPLOAD_FAILED');
        @chmod($destination, 0640);
        return $relativeDir . '/' . $name;
    }

    /** Resolve only known finance roots; rejects traversal and symlink escapes. */
    public function resolve(?string $relative): string
    {
        $relative = str_replace('\\', '/', trim((string)$relative));
        if ($relative === '' || strpos($relative, "\0") !== false || strpos($relative, '..') !== false || $relative[0] === '/') {
            throw new Keuangan_exception('Path bukti tidak valid.', 404, 'NOT_FOUND');
        }
        
        // GAP-001 fix: Support tenant-isolated paths
        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';
        
        // New tenant-isolated roots (preferred)
        $roots = [
            realpath(FCPATH . 'uploads/keuangan/' . $tenant . '/bukti'),
            realpath(FCPATH . 'uploads/keuangan/' . $tenant . '/qris'),
            realpath(FCPATH . 'uploads/keuangan/' . $tenant . '/kas-kelas'),
            realpath(FCPATH . 'uploads/keuangan/' . $tenant . '/bku'),
            realpath(FCPATH . 'application/cache/keuangan_private/' . $tenant),
        ];
        
        // Legacy roots (backward compatibility during migration)
        // TODO: Remove after all files migrated to tenant subdirectories
        $legacyRoots = [
            realpath(FCPATH . 'uploads/keuangan/bukti'),
            realpath(FCPATH . 'uploads/keuangan/qris'),
            realpath(FCPATH . 'uploads/keuangan/kas-kelas'),
            realpath(FCPATH . 'uploads/keuangan/bku'),
            realpath(FCPATH . 'application/cache/keuangan_private'),
        ];
        
        $absolute = realpath(FCPATH . $relative);
        if ($absolute === false || !is_file($absolute)) throw new Keuangan_exception('Bukti pembayaran tidak ditemukan.', 404, 'NOT_FOUND');
        
        // Check tenant-isolated roots first (security: only allow current tenant's files)
        foreach ($roots as $root) {
            if ($root !== false && strpos($absolute, $root . DIRECTORY_SEPARATOR) === 0) return $absolute;
        }
        
        // Fallback to legacy roots (migration period only)
        // Log warning for audit trail
        foreach ($legacyRoots as $root) {
            if ($root !== false && strpos($absolute, $root . DIRECTORY_SEPARATOR) === 0) {
                log_message('warning', "Keuangan_files: Legacy path accessed: {$relative} (tenant: {$tenant}). Migrate to tenant subdir.");
                return $absolute;
            }
        }
        
        throw new Keuangan_exception('Bukti pembayaran tidak diizinkan.', 403, 'FORBIDDEN');
    }

    protected function guarded(string $path): bool
    {
        $handle = fopen($path, 'rb');
        if (!$handle) return false;
        $prefix = fread($handle, strlen(self::PRIVATE_GUARD));
        fclose($handle);
        return $prefix === self::PRIVATE_GUARD;
    }

    public function mimeType(string $path): string
    {
        $offset = $this->guarded($path) ? strlen(self::PRIVATE_GUARD) : 0;
        $handle = fopen($path, 'rb');
        if (!$handle) return 'application/octet-stream';
        fseek($handle, $offset);
        $sample = fread($handle, 8192);
        fclose($handle);
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_buffer($finfo, $sample) : 'application/octet-stream';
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
        $name = basename($path);
        return $this->guarded($path) ? substr($name, 0, -4) : $name;
    }

    public function remove(?string $relative): void
    {
        if (!$relative) return;
        try { @unlink($this->resolve($relative)); } catch (Keuangan_exception $e) {
            // Missing/already removed files do not invalidate a committed ledger operation.
        }
    }
}
