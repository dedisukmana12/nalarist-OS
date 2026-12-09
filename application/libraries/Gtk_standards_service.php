<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Gtk_standards_service — Maps master_guru rows to EMIS PTK and Dapodik PTK export formats.
 *
 * Pure PHP — no CodeIgniter dependency. Instantiable standalone (or via require_once in tests).
 *
 * Key invariants:
 *  - TMP-prefixed identifiers (ADR-014 extended to PTK) are nulled out before export.
 *  - Empty / whitespace-only strings are normalised to null.
 *  - NSM must be exactly 12 digits; NUPTK must be exactly 16 digits.
 */
class Gtk_standards_service
{
    /**
     * Maps a master_guru row (after Gtk_schema columns are present) to the EMIS PTK format.
     *
     * Column name notes (from actual master_guru schema):
     *   - Guru name: `nama_guru`
     *   - Birth date: `tgl_lahir` (base) or `tanggal_lahir` (GTK migration adds this alias)
     *   - Birth place: `tempat_lahir`
     *   - Gender: `jenis_kelamin`
     *   - Phone: `no_hp`
     *   - Email: `email`
     *
     * @param array $guru A single master_guru row (all columns, including GTK migration columns).
     * @return array EMIS PTK format array.
     */
    public static function mapToEmisPtk(array $guru): array
    {
        return [
            'nuptk'                   => self::sanitizeIdentifier((string)($guru['nuptk'] ?? '')),
            'nik'                     => self::sanitizeIdentifier((string)($guru['nik'] ?? '')),
            'nama'                    => self::sanitizeString((string)($guru['nama_guru'] ?? '')),
            'gelar_depan'             => self::sanitizeString((string)($guru['gelar_depan'] ?? '')),
            'gelar_belakang'          => self::sanitizeString((string)($guru['gelar_belakang'] ?? '')),
            'jenis_ptk'               => self::sanitizeString((string)($guru['jenis_ptk'] ?? '')),
            'status_kepegawaian'      => self::sanitizeString((string)($guru['status_kepegawaian'] ?? '')),
            'bidang_studi_sertifikasi'=> self::sanitizeString((string)($guru['bidang_studi_sertifikasi'] ?? '')),
            'no_sk_terakhir'          => self::sanitizeString((string)($guru['no_sk_terakhir'] ?? '')),
            'tmt_sk'                  => self::sanitizeString((string)($guru['tmt_sk'] ?? '')),
            'tanggal_lahir'           => self::sanitizeString((string)($guru['tanggal_lahir'] ?? (string)($guru['tgl_lahir'] ?? ''))),
            'tempat_lahir'            => self::sanitizeString((string)($guru['tempat_lahir'] ?? '')),
            'jenis_kelamin'           => self::sanitizeString((string)($guru['jenis_kelamin'] ?? '')),
            'pendidikan_terakhir'     => self::sanitizeString((string)($guru['pendidikan_terakhir'] ?? '')),
            'email'                   => self::sanitizeString((string)($guru['email'] ?? '')),
            'no_hp'                   => self::sanitizeString((string)($guru['no_hp'] ?? '')),
        ];
    }

    /**
     * Maps a master_guru row to the Dapodik PTK format.
     * Output keys match the Dapodik PTK field naming convention (PascalCase).
     *
     * @param array $guru A single master_guru row.
     * @return array Dapodik PTK format array.
     */
    public static function mapToDapodikPtk(array $guru): array
    {
        return [
            'NamaPTK'              => self::sanitizeString((string)($guru['nama_guru'] ?? '')),
            'NIK'                  => self::sanitizeIdentifier((string)($guru['nik'] ?? '')),
            'NUPTK'                => self::sanitizeIdentifier((string)($guru['nuptk'] ?? '')),
            'JenisPTK'             => self::sanitizeString((string)($guru['jenis_ptk'] ?? '')),
            'StatusKepegawaian'    => self::sanitizeString((string)($guru['status_kepegawaian'] ?? '')),
            'PendidikanTerakhir'   => self::sanitizeString((string)($guru['pendidikan_terakhir'] ?? '')),
            'BidangStudiSertifikasi' => self::sanitizeString((string)($guru['bidang_studi_sertifikasi'] ?? '')),
            'NoSKTerakhir'         => self::sanitizeString((string)($guru['no_sk_terakhir'] ?? '')),
            'TglMulaiTugas'        => self::sanitizeString((string)($guru['tmt_sk'] ?? '')),
            'TglLahir'             => self::sanitizeString((string)($guru['tanggal_lahir'] ?? (string)($guru['tgl_lahir'] ?? ''))),
            'TempatLahir'          => self::sanitizeString((string)($guru['tempat_lahir'] ?? '')),
            'JenisKelamin'         => self::sanitizeString((string)($guru['jenis_kelamin'] ?? '')),
            'Email'                => self::sanitizeString((string)($guru['email'] ?? '')),
            'NoHP'                 => self::sanitizeString((string)($guru['no_hp'] ?? '')),
        ];
    }

    /**
     * Validates NSM (Nomor Statistik Madrasah) format: exactly 12 digits.
     *
     * @param string $nsm The NSM value to validate.
     * @return bool True if valid (exactly 12 digits), false otherwise.
     */
    public static function validateNsm(string $nsm): bool
    {
        return (bool)preg_match('/^[0-9]{12}$/', $nsm);
    }

    /**
     * Validates NUPTK (Nomor Unik Pendidik dan Tenaga Kependidikan) format: exactly 16 digits.
     *
     * @param string $nuptk The NUPTK value to validate.
     * @return bool True if valid (exactly 16 digits), false otherwise.
     */
    public static function validateNuptk(string $nuptk): bool
    {
        return (bool)preg_match('/^[0-9]{16}$/', $nuptk);
    }

    /**
     * Sanitizes an identifier field for EMIS/Dapodik export.
     *
     * Returns null if the value is empty string or starts with 'TMP' (case-insensitive).
     * This implements ADR-014 extended to PTK identifiers: synthetic TMP* identifiers
     * must not appear in official exports.
     *
     * @param string $value The raw identifier value.
     * @return string|null Trimmed identifier or null.
     */
    public static function sanitizeIdentifier(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        if (stripos($trimmed, 'TMP') === 0) {
            return null;
        }
        return $trimmed;
    }

    /**
     * Sanitizes a plain string field: trims whitespace and returns null for empty strings.
     *
     * @param string $value The raw string value.
     * @return string|null Trimmed string or null.
     */
    private static function sanitizeString(string $value): ?string
    {
        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }
}
