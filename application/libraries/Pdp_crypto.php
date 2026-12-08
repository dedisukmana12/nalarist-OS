<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pdp_crypto
 *
 * UU PDP No. 27/2022 & PP No. 33/2026 helper:
 * - Column-level AES-256-GCM encryption/decryption (transparently handles legacy plaintext).
 * - Automatic PII scrubber before sending text to external LLM gateways.
 */
class Pdp_crypto
{
    private const PREFIX = 'enc:v1:';
    private const PREFIX_V2 = 'enc:v2:';

    protected static function resolvePdpSecret(): string
    {
        $secret = defined('NOS_PDP_ENCRYPTION_KEY') ? trim((string)NOS_PDP_ENCRYPTION_KEY) : '';
        if ($secret === '') {
            $envSecret = getenv('NOS_PDP_ENCRYPTION_KEY');
            $secret = is_string($envSecret) ? trim($envSecret) : '';
        }
        return $secret;
    }

    protected static function resolveDbPassFallback(): string
    {
        $envPass = getenv('NOS_DB_PASS');
        if (is_string($envPass) && $envPass !== '') {
            return $envPass;
        }
        return defined('NOS_DB_PASS') ? (string)NOS_DB_PASS : '';
    }

    protected static function deriveKeyV1WithSecret(string $secret): string
    {
        $tenant = defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default';
        return hash('sha256', 'NOS-PDP-AES256-v1|' . $tenant . '|' . $secret, true);
    }

    protected static function deriveKeyV2(string $secret): string
    {
        $tenant = defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default';
        return hash('sha256', 'NOS-PDP-AES256-v2|' . $tenant . '|' . $secret, true);
    }

    protected static function deriveKey(): string
    {
        $secret = self::resolvePdpSecret();
        if ($secret === '') {
            $secret = self::resolveDbPassFallback();
        }
        return self::deriveKeyV1WithSecret($secret);
    }

    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return $plaintext;
        }
        if (strpos($plaintext, self::PREFIX_V2) === 0 || strpos($plaintext, self::PREFIX) === 0) {
            return $plaintext;
        }

        $pdpSecret = self::resolvePdpSecret();
        if ($pdpSecret !== '') {
            $key = self::deriveKeyV2($pdpSecret);
            $iv = random_bytes(12);
            $tag = '';
            $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'NOS-PDP-COL-v2');
            if ($cipher === false) {
                throw new RuntimeException('AES-256-GCM encryption failed.');
            }
            return self::PREFIX_V2 . base64_encode($iv . $tag . $cipher);
        }

        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
            if (function_exists('log_message')) {
                @log_message('error', 'NOS_PDP_ENCRYPTION_KEY is not configured in production.');
            } else {
                error_log('NOS_PDP_ENCRYPTION_KEY is not configured in production.');
            }
            throw new RuntimeException('NOS_PDP_ENCRYPTION_KEY belum dikonfigurasi.');
        }

        if (function_exists('log_message')) {
            @log_message('debug', 'NOS_PDP_ENCRYPTION_KEY is unset; falling back to v1 key outside production.');
        }
        $key = self::deriveKey();
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'NOS-PDP-COL-v1');
        if ($cipher === false) {
            throw new RuntimeException('AES-256-GCM encryption failed.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        if (strpos($stored, self::PREFIX_V2) === 0) {
            $pdpSecret = self::resolvePdpSecret();
            if ($pdpSecret === '') {
                return '[TERENKRIPSI]';
            }
            $raw = base64_decode(substr($stored, strlen(self::PREFIX_V2)), true);
            if ($raw === false || strlen($raw) < 28) {
                return '[TERENKRIPSI]';
            }
            $iv = substr($raw, 0, 12);
            $tag = substr($raw, 12, 16);
            $cipher = substr($raw, 28);
            $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::deriveKeyV2($pdpSecret), OPENSSL_RAW_DATA, $iv, $tag, 'NOS-PDP-COL-v2');
            return $plain === false ? '[TERENKRIPSI]' : $plain;
        }

        if (strpos($stored, self::PREFIX) === 0) {
            $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
            if ($raw === false || strlen($raw) < 28) {
                return '[TERENKRIPSI]';
            }
            $iv = substr($raw, 0, 12);
            $tag = substr($raw, 12, 16);
            $cipher = substr($raw, 28);
            $candidates = [];
            $pdpSecret = self::resolvePdpSecret();
            if ($pdpSecret !== '') {
                $candidates[] = $pdpSecret;
            }
            $dbPass = self::resolveDbPassFallback();
            if ($dbPass !== '' && !in_array($dbPass, $candidates, true)) {
                $candidates[] = $dbPass;
            }
            if (!$candidates) {
                $candidates[] = '';
            }
            foreach ($candidates as $candidateSecret) {
                $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::deriveKeyV1WithSecret($candidateSecret), OPENSSL_RAW_DATA, $iv, $tag, 'NOS-PDP-COL-v1');
                if ($plain !== false) {
                    return $plain;
                }
            }
            return '[TERENKRIPSI]';
        }

        return $stored; // Backward-compatible read for pre-existing plaintext rows
    }

    /**
     * Anonymize Indonesian PII (NIK 16-digit, NISN 10-digit, phone numbers, emails, explicit names)
     * before dispatching prompts to any external AI/LLM service.
     */
    public static function scrubPii(string $text): string
    {
        $patterns = [
            // 16-digit NIK
            '/\b\d{16}\b/' => '[NIK_DISAMARKAN]',
            // 10-digit NISN
            '/\b\d{10}\b/' => '[NISN_DISAMARKAN]',
            // Indonesian phone numbers (+62 / 62 / 08...)
            '/(?:\+62|62|0)8[1-9][0-9\-\s]{7,12}\b/' => '[TELP_DISAMARKAN]',
            // Email addresses
            '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/' => '[EMAIL_DISAMARKAN]',
            // Explicit name labels (Nama: ..., Siswa: ..., Ananda ...)
            '/\b(Nama|Siswa|Santri|Ananda|Murid)\s*[:\-]\s*[A-Z][a-zA-Z\.\'\-]+(?:\s+[A-Z][a-zA-Z\.\'\-]+){0,3}/u' => '$1: [SISWA_ANONIM]',
        ];
        return (string)preg_replace(array_keys($patterns), array_values($patterns), $text);
    }
}
