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

    protected static function deriveKey(): string
    {
        $secret = getenv('NOS_PDP_ENCRYPTION_KEY');
        if (!is_string($secret) || trim($secret) === '') {
            $secret = getenv('NOS_DB_PASS') ?: (defined('NOS_DB_PASS') ? (string)NOS_DB_PASS : '');
        }
        $tenant = defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default';
        return hash('sha256', 'NOS-PDP-AES256-v1|' . $tenant . '|' . $secret, true);
    }

    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') {
            return $plaintext;
        }
        if (strpos($plaintext, self::PREFIX) === 0) {
            return $plaintext;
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
        if (strpos($stored, self::PREFIX) !== 0) {
            return $stored; // Backward-compatible read for pre-existing plaintext rows
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 28) {
            return '[TERENKRIPSI]';
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::deriveKey(), OPENSSL_RAW_DATA, $iv, $tag, 'NOS-PDP-COL-v1');
        return $plain === false ? '[TERENKRIPSI]' : $plain;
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
