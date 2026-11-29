<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';

/** Tenant-isolated media storage for AI Studio outputs. */
class Ai_media_storage
{
    protected const CATEGORIES = ['slides', 'images', 'docs', 'video'];

    public function tenantSlug(): string
    {
        $tenant = defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default';
        $slug = strtolower(preg_replace('/[^a-z0-9_-]+/i', '-', $tenant));
        return trim($slug, '-') ?: 'default';
    }

    public function baseRelative(): string
    {
        return 'uploads/ai_studio/tenants/' . $this->tenantSlug();
    }

    public function save(string $category, string $filename, string $bytes): string
    {
        if (!in_array($category, self::CATEGORIES, true)) throw new Ai_exception('Kategori media AI tidak valid.');
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($filename));
        $safeName = trim($safeName, '.') ?: 'media';
        $relative = $this->baseRelative() . '/' . $category . '/' . bin2hex(random_bytes(8)) . '_' . $safeName;
        $absolute = FCPATH . $relative;
        if (!is_dir(dirname($absolute)) && !@mkdir(dirname($absolute), 0775, true)) {
            throw new Ai_exception('Folder media AI tidak dapat dibuat.', 500, 'STORAGE_ERROR');
        }
        if (@file_put_contents($absolute, $bytes, LOCK_EX) === false) {
            throw new Ai_exception('Media AI gagal disimpan.', 500, 'STORAGE_ERROR');
        }
        @chmod($absolute, 0644);
        return $relative;
    }

    public function absolute(string $relative): string
    {
        $relative = str_replace('\\', '/', trim($relative));
        $prefix = $this->baseRelative() . '/';
        if (strpos($relative, $prefix) !== 0 || strpos($relative, '..') !== false) {
            throw new Ai_exception('Path media AI tidak valid.', 403, 'FORBIDDEN');
        }
        return FCPATH . $relative;
    }

    public function delete(string $relative): void
    {
        if ($relative === '') return;
        $absolute = $this->absolute($relative);
        if (is_file($absolute)) @unlink($absolute);
    }

    public function mime(string $relative): string
    {
        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        $map = [
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'json' => 'application/json',
            'txt' => 'text/plain; charset=utf-8',
            'zip' => 'application/zip',
        ];
        return $map[$extension] ?? 'application/octet-stream';
    }
}
