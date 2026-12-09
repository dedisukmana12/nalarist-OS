<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Public_exception.php';

/** Shared validation, sanitization, upload, masking, and anti-abuse helpers for public endpoints. */
class Public_security
{
    const PRIVATE_GUARD = "<?php http_response_code(404); exit; ?>\n";

    public function text($value, string $label, int $max = 255, bool $required = true): string
    {
        $raw = is_scalar($value) ? (string)$value : '';
        $clean = trim(strip_tags($raw));
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $clean) ?? '';
        if ($required && $clean === '') throw new Public_exception($label . ' wajib diisi.');
        return mb_substr($clean, 0, $max);
    }

    public function optionalText($value, int $max = 255): string
    {
        return $this->text($value, '', $max, false);
    }

    public function email($value, bool $required = false): string
    {
        $email = mb_strtolower($this->optionalText($value, 150));
        if ($email === '' && !$required) return '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Public_exception('Alamat email tidak valid.');
        return $email;
    }

    public function phone($value, string $label = 'Nomor WhatsApp'): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$value) ?? '';
        if (strpos($digits, '0') === 0) $digits = '62' . substr($digits, 1);
        if (!preg_match('/^62[0-9]{8,12}$/', $digits)) throw new Public_exception($label . ' tidak valid.');
        return $digits;
    }

    public function dateValue($value, string $label, bool $required = false): ?string
    {
        $value = trim((string)$value);
        if ($value === '') {
            if ($required) throw new Public_exception($label . ' wajib diisi.');
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new Public_exception($label . ' tidak valid.');
        return $value;
    }

    public function enumValue($value, array $allowed, string $label, string $default = ''): string
    {
        $value = (string)$value;
        if ($value === '' && $default !== '') return $default;
        if (!in_array($value, $allowed, true)) throw new Public_exception($label . ' tidak valid.');
        return $value;
    }

    public function intValue($value, string $label, int $min = 1, int $max = 2147483647): int
    {
        if (!is_numeric($value)) throw new Public_exception($label . ' tidak valid.');
        $int = (int)$value;
        if ($int < $min || $int > $max) throw new Public_exception($label . ' harus antara ' . $min . ' dan ' . $max . '.');
        return $int;
    }

    public function safeUrl($value): string
    {
        $url = trim((string)$value);
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)) return '';
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if ($scheme === '') return strpos($url, '//') === 0 ? '' : $url;
        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $url : '';
    }

    public function cleanHtml($value): string
    {
        $html = is_scalar($value) ? (string)$value : '';
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="nos-public-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $dom->getElementById('nos-public-root');
        if (!$root) return '';
        $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span', 'div'];
        $allowedAttrs = [
            'a' => ['href', 'title'], 'img' => ['src', 'alt', 'title'],
            'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        ];
        $walk = null;
        $walk = static function ($node) use (&$walk, $allowedTags, $allowedAttrs): void {
            if (!($node instanceof DOMElement)) return;
            $tag = strtolower($node->tagName);
            if (!in_array($tag, $allowedTags, true)) {
                if ($node->parentNode) $node->parentNode->removeChild($node);
                return;
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                if (!in_array($name, $allowedAttrs[$tag] ?? [], true)) {
                    $node->removeAttribute($attribute->name);
                    continue;
                }
                if (in_array($name, ['href', 'src'], true)) {
                    $url = trim((string)$attribute->value);
                    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
                    $safe = $url !== '' && !preg_match('/[\x00-\x20\x7f]/', $url)
                        && ($scheme === '' ? strpos($url, '//') !== 0 : in_array($scheme, ['http', 'https', 'mailto', 'tel'], true));
                    if (!$safe) $node->removeAttribute($attribute->name);
                }
            }
            foreach (iterator_to_array($node->childNodes) as $child) $walk($child);
        };
        $walk($root);
        $inner = '';
        foreach ($root->childNodes as $child) $inner .= $dom->saveHTML($child);
        return $inner;
    }

    public function maskPhone($value): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$value) ?? '';
        if (strlen($digits) < 4) return '••••';
        return '+62 •••-•••-' . substr($digits, -4);
    }

    public function maskNik($value): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$value) ?? '';
        if ($digits === '') return '';
        return substr($digits, 0, 4) . str_repeat('•', max(4, strlen($digits) - 8)) . substr($digits, -4);
    }

    public function maskDate($value): string
    {
        return $value ? '**/**/****' : '';
    }

    public function maskEmail($value): string
    {
        $email = (string)$value;
        $at = strpos($email, '@');
        if ($at === false) return '';
        $name = substr($email, 0, $at);
        return substr($name, 0, 1) . str_repeat('•', max(2, strlen($name) - 1)) . substr($email, $at);
    }

    public function assertHoneypot(array $input): void
    {
        if ($this->optionalText($input['website'] ?? '', 255) !== '') {
            throw new Public_exception('Permintaan tidak dapat diproses.', 422, 'SPAM_DETECTED');
        }
    }

    public function ensureRateTable($db, string $table = 'public_rate_limit'): void
    {
        if (!in_array($table, ['public_rate_limit', 'saas_public_rate_limit'], true)) {
            throw new Public_exception('Konfigurasi rate limit tidak valid.', 500, 'INTERNAL_ERROR');
        }
        $db->query('CREATE TABLE IF NOT EXISTS `' . $table . '` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `rate_key` CHAR(64) NOT NULL,
            `scope` VARCHAR(60) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_rate_key_created` (`rate_key`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function rateLimit($db, string $table, string $scope, string $identity, int $max = 5, int $windowSeconds = 900): void
    {
        $this->ensureRateTable($db, $table);
        $key = hash('sha256', strtolower($scope . '|' . $identity));
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
        $count = (int)$db->where('rate_key', $key)->where('created_at >=', $cutoff)->count_all_results($table);
        if ($count >= $max) {
            throw new Public_exception('Terlalu banyak permintaan. Silakan coba lagi beberapa saat lagi.', 429, 'RATE_LIMITED');
        }
        $db->insert($table, ['rate_key' => $key, 'scope' => mb_substr($scope, 0, 60)]);
    }

    public function upload(string $field, string $subdir, int $maxMb = 4): array
    {
        if (!isset($_FILES[$field]) || (int)($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Public_exception('Berkas ' . $field . ' wajib diunggah.');
        }
        $file = $_FILES[$field];
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > ($maxMb * 1024 * 1024)) {
            throw new Public_exception('Ukuran berkas harus antara 1 byte dan ' . $maxMb . ' MB.');
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) throw new Public_exception('Unggahan berkas tidak valid.');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmp);
        $map = [
            'application/pdf' => ['pdf', 'pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png', 'png'],
        ];
        if (!isset($map[$mime])) throw new Public_exception('Jenis berkas harus PDF, JPG, atau PNG.');
        $extensions = $map[$mime];
        $extension = $extensions[0];
        if ($mime === 'image/jpeg' || $mime === 'image/png') {
            if (@getimagesize($tmp) === false) throw new Public_exception('Berkas gambar tidak valid.');
        } elseif (@file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
            throw new Public_exception('Berkas PDF tidak valid.');
        }
        $root = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;
        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';
        $safeSubdir = trim(str_replace(['\\', '..'], ['/', ''], $subdir), '/');
        $safeSubdir = preg_replace('/[^a-zA-Z0-9_\/-]/', '', $safeSubdir) ?? 'misc';
        $safeSubdir = trim($safeSubdir, '/') ?: 'misc';

        $privateBase = $root . 'application/cache/ppdb_private';
        if (!is_dir($privateBase) && @mkdir($privateBase, 0775, true)) {
            @file_put_contents($privateBase . '/.htaccess', "<IfModule authz_core_module>\n    Require all denied\n</IfModule>\n<IfModule !authz_core_module>\n    Deny from all\n</IfModule>\n");
        }

        $relativeDir = 'application/cache/ppdb_private/' . $tenant . '/' . $safeSubdir . '/' . date('Ym');
        $absoluteDir = $root . $relativeDir;
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new Public_exception('Folder penyimpanan berkas tidak tersedia.', 500, 'UPLOAD_FAILED');
        }
        $name = bin2hex(random_bytes(20)) . '.' . $extension . '.php';
        $destination = $absoluteDir . '/' . $name;
        $rawContents = @file_get_contents($tmp);
        if ($rawContents === false || @file_put_contents($destination, self::PRIVATE_GUARD . $rawContents, LOCK_EX) === false) {
            throw new Public_exception('Berkas gagal disimpan.', 500, 'UPLOAD_FAILED');
        }
        @chmod($destination, 0640);
        return [
            'path_file' => $relativeDir . '/' . $name,
            'nama_file' => mb_substr(trim(strip_tags(basename((string)($file['name'] ?? 'berkas')))), 0, 255),
            'ukuran_kb' => max(1, (int)ceil($size / 1024)),
            'mime' => $mime,
        ];
    }

    /** Resolve PPDB private or legacy uploads path with strict tenant isolation. */
    public function resolvePpdbPath(?string $relative): string
    {
        $relative = str_replace('\\', '/', trim((string)$relative));
        if ($relative === '' || strpos($relative, "\0") !== false || strpos($relative, '..') !== false || $relative[0] === '/') {
            throw new Public_exception('Path berkas tidak valid.', 404, 'NOT_FOUND');
        }

        $root = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;
        $tenant = defined('NOS_TENANT_CODE') ? preg_replace('/[^a-zA-Z0-9_-]/', '', NOS_TENANT_CODE) : 'default';
        $tenant = $tenant ?: 'default';

        $absolute = realpath($root . $relative);
        if ($absolute === false || !is_file($absolute)) {
            throw new Public_exception('Berkas tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $tenantRoots = [
            realpath($root . 'application/cache/ppdb_private/' . $tenant),
            realpath($root . 'storage/tenants/' . $tenant . '/ppdb'),
            realpath($root . 'uploads/tenants/' . $tenant),
            realpath($root . 'uploads/ppdb/tenants/' . $tenant),
        ];
        foreach ($tenantRoots as $allowedRoot) {
            if ($allowedRoot !== false && strpos($absolute, $allowedRoot . DIRECTORY_SEPARATOR) === 0) {
                return $absolute;
            }
        }

        // Legacy non-tenant-prefixed uploads/ppdb/* compatibility (never allow cross-tenant uploads/ppdb/tenants/<other>)
        $legacyPpdbRoot = realpath($root . 'uploads/ppdb');
        if ($legacyPpdbRoot !== false && strpos($absolute, $legacyPpdbRoot . DIRECTORY_SEPARATOR) === 0) {
            $legacyTenantsDir = $legacyPpdbRoot . DIRECTORY_SEPARATOR . 'tenants';
            $legacyTenantsReal = realpath($legacyTenantsDir);
            if (
                $absolute === $legacyTenantsDir
                || strpos($absolute, $legacyTenantsDir . DIRECTORY_SEPARATOR) === 0
                || ($legacyTenantsReal !== false && ($absolute === $legacyTenantsReal || strpos($absolute, $legacyTenantsReal . DIRECTORY_SEPARATOR) === 0))
            ) {
                throw new Public_exception('Akses berkas ditolak.', 403, 'FORBIDDEN');
            }
            return $absolute;
        }

        throw new Public_exception('Akses berkas ditolak.', 403, 'FORBIDDEN');
    }

    public function isGuardedFile(string $absolutePath): bool
    {
        $handle = @fopen($absolutePath, 'rb');
        if (!$handle) return false;
        $prefix = fread($handle, strlen(self::PRIVATE_GUARD));
        fclose($handle);
        return $prefix === self::PRIVATE_GUARD;
    }

    public function detectMimeType(string $absolutePath): string
    {
        $offset = $this->isGuardedFile($absolutePath) ? strlen(self::PRIVATE_GUARD) : 0;
        $handle = @fopen($absolutePath, 'rb');
        if (!$handle) return 'application/octet-stream';
        if ($offset > 0) fseek($handle, $offset);
        $sample = fread($handle, 8192);
        fclose($handle);
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = $finfo && is_string($sample) ? (string)finfo_buffer($finfo, $sample) : 'application/octet-stream';
        if ($finfo) finfo_close($finfo);
        return $mime !== '' ? $mime : 'application/octet-stream';
    }

    public function readGuardedFile(string $absolutePath): string
    {
        $contents = (string)file_get_contents($absolutePath);
        return $this->isGuardedFile($absolutePath) ? substr($contents, strlen(self::PRIVATE_GUARD)) : $contents;
    }

    public function displayFilename(string $absolutePath): string
    {
        $name = basename($absolutePath);
        if ($this->isGuardedFile($absolutePath) && substr($name, -4) === '.php') {
            return substr($name, 0, -4);
        }
        return $name;
    }
}
