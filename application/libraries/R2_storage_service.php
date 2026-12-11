<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * R2_storage_service — Cloudflare R2 pre-signed URL generation for APK downloads.
 *
 * Uses AWS Signature v4 (R2 is S3-compatible) to produce time-limited GET URLs.
 * All credentials are read exclusively from environment variables — never hardcoded.
 *
 * Required .env keys:
 *   R2_ACCOUNT_ID          — Cloudflare account ID
 *   R2_ACCESS_KEY_ID       — R2 API access key ID
 *   R2_SECRET_ACCESS_KEY   — R2 API secret access key
 *   R2_BUCKET_NAME         — Bucket name
 *   R2_ENDPOINT            — Endpoint base URL (e.g. https://<account_id>.r2.cloudflarestorage.com)
 *
 * Object key format:
 *   builds/{tenant_code}/{role}/{version}/nos-{role}-{tenant_code}-{version}.apk
 *
 * @see ADR-028 — Artifact Storage: Cloudflare R2 private bucket, pre-signed URL TTL 15 minutes
 */
class R2_storage_service
{
    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Generate a pre-signed GET URL for an R2 object.
     *
     * @param string $objectKey  R2 object key (must pass validateObjectKey).
     * @param int    $ttlSeconds URL validity in seconds (default 900 = 15 min).
     * @return string            Full pre-signed URL.
     * @throws InvalidArgumentException If object key is invalid.
     * @throws RuntimeException         If R2 credentials are missing.
     */
    public function generatePresignedUrl(string $objectKey, int $ttlSeconds = 900): string
    {
        if (!$this->validateObjectKey($objectKey)) {
            throw new InvalidArgumentException("Invalid R2 object key: {$objectKey}");
        }

        $endpoint  = (string)getenv('R2_ENDPOINT');
        $accessKey = (string)getenv('R2_ACCESS_KEY_ID');
        $secret    = (string)getenv('R2_SECRET_ACCESS_KEY');
        $bucket    = (string)getenv('R2_BUCKET_NAME');

        if ($endpoint === '' || $accessKey === '' || $secret === '' || $bucket === '') {
            throw new RuntimeException('R2 credentials are not fully configured in .env');
        }

        return $this->buildPresignedUrl($endpoint, $accessKey, $secret, $bucket, $objectKey, $ttlSeconds);
    }

    /**
     * Validate that an object key follows the expected APK path format and contains
     * no path traversal sequences.
     *
     * Valid format:
     *   builds/{tenant_code}/{role}/{version}/nos-{role}-{tenant_code}-{version}.apk
     *
     * - tenant_code: lowercase alphanumeric + underscore ([a-z0-9_]+)
     * - role: siswa | guru | orangtua
     * - version: semver-style digits (N.N.N)
     *
     * @param string $objectKey Object key to validate.
     * @return bool
     */
    public function validateObjectKey(string $objectKey): bool
    {
        if ($objectKey === '') {
            return false;
        }

        // Reject path traversal patterns before regex check
        if (strpos($objectKey, '..') !== false) {
            return false;
        }
        if (strpos($objectKey, '//') !== false) {
            return false;
        }
        if ($objectKey[0] === '/') {
            return false;
        }

        // Strict regex: only lowercase tenant codes
        $pattern = '/^builds\/[a-z0-9_]+\/(siswa|guru|orangtua)\/[0-9]+\.[0-9]+\.[0-9]+\/nos-(siswa|guru|orangtua)-[a-z0-9_]+-[0-9]+\.[0-9]+\.[0-9]+\.apk$/';
        if (!preg_match($pattern, $objectKey)) {
            return false;
        }

        return true;
    }

    /**
     * Generate pre-signed download URLs for all three APKs belonging to a tenant version.
     *
     * @param string $tenantCode  Tenant code (lowercase alphanumeric + underscore).
     * @param string $versionName Version string (e.g. "1.0.0").
     * @return array<string,string>  Keys: siswa, guru, orangtua — values: pre-signed URLs.
     * @throws InvalidArgumentException If any generated key fails validation.
     * @throws RuntimeException         If R2 credentials are missing.
     */
    public function getDownloadUrls(string $tenantCode, string $versionName): array
    {
        $roles = ['siswa', 'guru', 'orangtua'];
        $urls  = [];

        foreach ($roles as $role) {
            $key        = "builds/{$tenantCode}/{$role}/{$versionName}/nos-{$role}-{$tenantCode}-{$versionName}.apk";
            $urls[$role] = $this->generatePresignedUrl($key, 900);
        }

        return $urls;
    }

    /**
     * Return true only if all required R2 environment variables are non-empty.
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        $required = ['R2_ACCOUNT_ID', 'R2_ACCESS_KEY_ID', 'R2_SECRET_ACCESS_KEY', 'R2_BUCKET_NAME', 'R2_ENDPOINT'];
        foreach ($required as $key) {
            if ((string)getenv($key) === '') {
                return false;
            }
        }
        return true;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Build an AWS Signature v4 pre-signed URL for Cloudflare R2 (region: auto).
     *
     * Signed headers: host only (R2 supports unsigned payload for pre-signed URLs).
     *
     * @param string $endpoint   R2 endpoint base URL.
     * @param string $accessKey  AWS access key ID.
     * @param string $secret     AWS secret access key.
     * @param string $bucket     Bucket name.
     * @param string $objectKey  Object key (must not start with /).
     * @param int    $ttl        Validity period in seconds.
     * @return string            Complete pre-signed URL.
     */
    private function buildPresignedUrl(
        string $endpoint,
        string $accessKey,
        string $secret,
        string $bucket,
        string $objectKey,
        int $ttl
    ): string {
        $objectKey = ltrim($objectKey, '/');
        $host      = parse_url(rtrim($endpoint, '/'), PHP_URL_HOST) ?: $endpoint;
        $region    = 'auto';
        $service   = 's3';
        $now       = time();
        $date      = gmdate('Ymd', $now);
        $datetime  = gmdate('Ymd\THis\Z', $now);

        $credentialScope = "{$date}/{$region}/{$service}/aws4_request";
        $credential      = "{$accessKey}/{$credentialScope}";

        // Canonical URI: /{bucket}/{object_key} with per-segment percent-encoding
        $canonicalUri = '/' . rawurlencode($bucket) . '/' . implode(
            '/',
            array_map('rawurlencode', explode('/', $objectKey))
        );

        $canonicalHeaders = "host:{$host}\n";
        $signedHeaders    = 'host';

        $queryParams = [
            'X-Amz-Algorithm'     => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential'    => $credential,
            'X-Amz-Date'          => $datetime,
            'X-Amz-Expires'       => (string)$ttl,
            'X-Amz-SignedHeaders' => $signedHeaders,
        ];
        ksort($queryParams);
        $canonicalQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);

        $canonicalRequest = implode("\n", [
            'GET',
            $canonicalUri,
            $canonicalQuery,
            $canonicalHeaders,
            $signedHeaders,
            'UNSIGNED-PAYLOAD',
        ]);

        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $datetime,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        // Signing key derivation: HMAC chain kDate → kRegion → kService → kSigning
        $kDate    = hash_hmac('sha256', $date,          'AWS4' . $secret, true);
        $kRegion  = hash_hmac('sha256', $region,         $kDate,          true);
        $kService = hash_hmac('sha256', $service,        $kRegion,        true);
        $kSigning = hash_hmac('sha256', 'aws4_request',  $kService,       true);

        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $queryParams['X-Amz-Signature'] = $signature;
        ksort($queryParams);

        return rtrim($endpoint, '/') . '/' . $bucket . '/' . $objectKey
            . '?' . http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);
    }
}
