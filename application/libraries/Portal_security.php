<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

/** Validation and tenant-isolated uploads for student/parent portal endpoints. */
class Portal_security
{
    public function text($value, string $label, int $max = 255, bool $required = true): string
    {
        $clean = trim(strip_tags((string)$value));
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $clean) ?? '';
        if ($required && $clean === '') throw new Portal_exception($label . ' wajib diisi.');
        return mb_substr($clean, 0, $max);
    }

    public function optionalText($value, int $max = 255): string
    {
        return $this->text($value, '', $max, false);
    }

    public function positiveInt($value, string $label, int $max = 2147483647): int
    {
        if (!is_numeric($value)) throw new Portal_exception($label . ' tidak valid.');
        $int = (int)$value;
        if ($int < 1 || $int > $max) throw new Portal_exception($label . ' tidak valid.');
        return $int;
    }

    public function dateValue($value, string $label, bool $required = true): string
    {
        $value = trim((string)$value);
        if ($value === '' && !$required) return '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new Portal_exception($label . ' tidak valid.');
        return $value;
    }

    public function enumValue($value, array $allowed, string $label, string $default = ''): string
    {
        $value = (string)$value;
        if ($value === '' && $default !== '') return $default;
        if (!in_array($value, $allowed, true)) throw new Portal_exception($label . ' tidak valid.');
        return $value;
    }

    public function safeUrl($value): string
    {
        $url = trim((string)$value);
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) return '';
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($scheme === '') return strpos($url, '//') === 0 ? '' : $url;
        return in_array($scheme, ['http', 'https'], true) ? $url : '';
    }

    public function upload(string $field, string $subdir, array $extensions, int $maxMb = 4): array
    {
        if (!isset($_FILES[$field]) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Portal_exception('Berkas ' . $field . ' wajib diunggah.');
        }
        $file = $_FILES[$field];
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > ($maxMb * 1024 * 1024)) {
            throw new Portal_exception('Ukuran berkas harus antara 1 byte dan ' . $maxMb . ' MB.');
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) throw new Portal_exception('Unggahan berkas tidak valid.');

        $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $map = [
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
            'application/msword' => ['doc'],
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
            'application/vnd.ms-powerpoint' => ['ppt'],
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx'],
            'application/vnd.ms-excel' => ['xls'],
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
            'text/plain' => ['txt'],
            'application/zip' => ['zip'],
        ];
        $allowedByMime = $map[$mime] ?? [];
        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!$allowedByMime || !in_array($extension, $allowedByMime, true) || !in_array($extension, $extensions, true)) {
            throw new Portal_exception('Jenis atau ekstensi berkas tidak diizinkan.');
        }
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && @getimagesize($tmp) === false) {
            throw new Portal_exception('Berkas gambar tidak valid.');
        }
        if ($mime === 'application/pdf' && @file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
            throw new Portal_exception('Berkas PDF tidak valid.');
        }

        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';
        $tenantRoot = FCPATH . 'uploads/tenants';
        $uploadBase = is_dir($tenantRoot) && is_writable($tenantRoot) ? 'uploads/tenants/' . $tenant : 'uploads/portal/tenants/' . $tenant;
        $relativeDir = $uploadBase . '/' . trim($subdir, '/') . '/' . date('Ym');
        $absoluteDir = FCPATH . $relativeDir;
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new Portal_exception('Folder penyimpanan berkas tidak tersedia.', 500, 'UPLOAD_FAILED');
        }
        @chmod($absoluteDir, 0775);
        $name = bin2hex(random_bytes(20)) . '.' . $extension;
        if (!@move_uploaded_file($tmp, $absoluteDir . '/' . $name)) {
            throw new Portal_exception('Berkas gagal disimpan.', 500, 'UPLOAD_FAILED');
        }
        @chmod($absoluteDir . '/' . $name, 0644);
        return [
            'path_file' => $relativeDir . '/' . $name,
            'nama_file' => mb_substr(trim(strip_tags(basename((string)($file['name'] ?? 'berkas')))), 0, 255),
            'ukuran_kb' => max(1, (int)ceil($size / 1024)),
            'mime' => $mime,
        ];
    }
}
