<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Dapodik, EMIS, custom and NOS-template spreadsheet import normalization. */
class Master_smart_import_service
{
    protected $ci;
    protected $reader;
    protected $standards;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Master_siswa_spreadsheet', null, 'spreadsheet');
        $this->ci->load->library('Student_standards_service', null, 'student_standards');
        $this->reader = $this->ci->spreadsheet;
        $this->standards = $this->ci->student_standards;
    }

    protected function aliases(string $entity): array
    {
        if ($entity === 'siswa') {
            return $this->standards->studentImportAliases();
        }
        $common = [
            'nama' => ['nama', 'nama siswa', 'nama peserta didik', 'nama pd', 'nama lengkap'],
            'nis' => ['nipd', 'nis', 'nomor induk peserta didik', 'nomor induk siswa'],
            'nisn' => ['nisn', 'nomor induk sekolah nasional'],
            'nik' => ['nik', 'no ktp', 'nomor induk kependudukan'],
            'jenis_kelamin' => ['jk', 'jenis kelamin', 'gender', 'l/p'],
            'tempat_lahir' => ['tempat lahir', 'tmp lahir'],
            'tanggal_lahir' => ['tanggal lahir', 'tgl lahir', 'tanggal_lahir'],
            'agama' => ['agama'],
            'alamat' => ['alamat', 'alamat jalan', 'alamat lengkap'],
            'hp' => ['hp', 'no hp', 'nomor hp', 'nohp', 'no telepon'],
            'email' => ['email', 'e-mail', 'alamat email'],
            'rombel' => ['rombel saat ini', 'rombel', 'kelas', 'nama rombel', 'nama kelas'],
            'warga_negara' => ['warga negara', 'kewarganegaraan'],
            'nama_ayah' => ['nama ayah', 'nama bapak'],
            'nama_ibu' => ['nama ibu'],
            'nohp_ayah' => ['no hp ayah', 'nohp ayah', 'nomor hp ayah', 'hp ayah'],
            'nohp_ibu' => ['no hp ibu', 'nohp ibu', 'nomor hp ibu', 'hp ibu'],
            'nama_wali' => ['nama wali'],
            'nohp_wali' => ['no hp wali', 'nohp wali', 'nomor hp wali', 'hp wali'],
        ];
        if ($entity === 'guru') {
            return [
                'nama_guru' => ['nama', 'nama ptk', 'nama guru', 'nama lengkap'],
                'nip' => ['nip', 'nomor induk pegawai'],
                'nuptk' => ['nuptk', 'nomor unik pendidik dan tenaga kependidikan'],
                'no_ktp' => ['nik', 'no ktp', 'nomor induk kependudukan'],
                'jenis_kelamin' => $common['jenis_kelamin'],
                'tempat_lahir' => $common['tempat_lahir'],
                'tgl_lahir' => ['tanggal lahir', 'tgl lahir', 'tanggal_lahir'],
                'agama' => $common['agama'],
                'email' => $common['email'],
                'no_hp' => $common['hp'],
                'alamat_jalan' => $common['alamat'],
                'kelurahan' => ['kelurahan', 'desa/kelurahan', 'desa'],
                'kecamatan' => ['kecamatan'],
                'kabupaten' => ['kabupaten', 'kota/kabupaten'],
                'provinsi' => ['provinsi'],
                'kode_pos' => ['kode pos', 'kodepos'],
                'jenis_ptk' => ['jenis ptk', 'jenis tenaga kependidikan'],
                'status_aktif' => ['status aktif', 'status'],
                'tmt' => ['tmt', 'tanggal mulai tugas'],
            ];
        }
        return $common;
    }

    protected function normalizeHeader(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? $value;
        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    protected function detectHeaderIndex(array $rows, string $entity): int
    {
        $aliases = $this->aliases($entity);
        $flat = [];
        foreach ($aliases as $values) foreach ($values as $alias) $flat[] = $alias;
        $best = 0; $bestScore = 0;
        for ($index = 0; $index < min(count($rows), 20); $index++) {
            $score = 0;
            foreach ((array)$rows[$index] as $cell) {
                $normalized = $this->normalizeHeader((string)$cell);
                if (in_array($normalized, $flat, true)) $score++;
            }
            if ($score > $bestScore) { $bestScore = $score; $best = $index; }
        }
        return $best;
    }

    public function previewFile(array $file, string $entity, string $source): array
    {
        [$rows, $headers, $headerIndex] = $this->readFile($file, $entity);
        $mapping = $this->suggestMapping($headers, $entity, $source);
        $samples = [];
        foreach (array_slice($rows, 0, 5) as $row) {
            $samples[] = $this->rowFromHeaders($row, $headers);
        }
        return [
            'entity' => $entity, 'source' => $source, 'header_row' => $headerIndex + 1,
            'headers' => $headers, 'suggested_mapping' => $mapping, 'sample_rows' => $samples,
            'mapping_required' => $source === 'custom', 'total_rows' => count($rows),
        ];
    }

    public function prepareFile(array $file, string $entity, string $source, array $mapping = []): array
    {
        [$rows, $headers, $headerIndex] = $this->readFile($file, $entity);
        $mapping = $mapping ?: $this->suggestMapping($headers, $entity, $source);
        if ($source === 'custom' && !$mapping) throw new InvalidArgumentException('Custom column mapper wajib diisi.');
        $mappedHeaders = array_flip(array_filter(array_values($mapping), static function ($h) { return $h !== ''; }));
        $records = [];
        foreach ($rows as $index => $cells) {
            $raw = $this->rowFromHeaders($cells, $headers);
            $mapped = [];
            foreach ($mapping as $field => $header) {
                if ($header !== '' && array_key_exists($header, $raw)) $mapped[$field] = $raw[$header];
            }
            $unmapped = [];
            foreach ($raw as $header => $val) {
                if (!isset($mappedHeaders[$header]) && trim((string)$val) !== '') {
                    $unmapped[$header] = $this->cleanText($val);
                }
            }
            $records[] = [
                'row' => $index + $headerIndex + 2,
                'raw' => $raw,
                'values' => $this->normalizeRecord($entity, $mapped),
                'unmapped' => $unmapped,
                'warnings' => $this->warnings($mapped),
            ];
        }
        return ['entity' => $entity, 'source' => $source, 'mapping' => $mapping, 'records' => $records];
    }

    protected function readFile(array $file, string $entity): array
    {
        if (empty($file['tmp_name']) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Berkas import wajib diunggah.');
        if ((int)($file['size'] ?? 0) > 5 * 1024 * 1024) throw new InvalidArgumentException('Ukuran berkas import maksimal 5 MB.');
        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx'], true)) throw new InvalidArgumentException('Gunakan berkas CSV atau XLSX.');
        $rows = $this->reader->readRows((string)$file['tmp_name'], $extension);
        if (!$rows) throw new InvalidArgumentException('Berkas import kosong.');
        $headerIndex = $this->detectHeaderIndex($rows, $entity);
        $headers = [];
        foreach ((array)$rows[$headerIndex] as $header) $headers[] = trim((string)$header);
        $dataRows = array_slice($rows, $headerIndex + 1);
        if (count($dataRows) > 1000) throw new InvalidArgumentException('Maksimal 1000 baris per import.');
        return [$dataRows, $headers, $headerIndex];
    }

    public function suggestMapping(array $headers, string $entity, string $source): array
    {
        $normalizedHeaders = [];
        foreach ($headers as $index => $header) $normalizedHeaders[$this->normalizeHeader($header)] = $header;
        $mapping = [];
        foreach ($this->aliases($entity) as $field => $aliases) {
            $mapping[$field] = '';
            foreach ($aliases as $alias) {
                $normalized = $this->normalizeHeader($alias);
                if (isset($normalizedHeaders[$normalized])) { $mapping[$field] = $normalizedHeaders[$normalized]; break; }
            }
        }
        if ($source === 'nos_template') {
            foreach ($headers as $header) if (array_key_exists($header, $mapping)) $mapping[$header] = $header;
        }
        return $mapping;
    }

    protected function rowFromHeaders(array $cells, array $headers): array
    {
        $row = [];
        foreach ($headers as $index => $header) {
            if ($header === '') continue;
            $row[$header] = isset($cells[$index]) ? trim((string)$cells[$index]) : '';
        }
        return $row;
    }

    public function normalizeRecord(string $entity, array $record): array
    {
        $normalized = [];
        foreach ($record as $field => $value) {
            $value = $this->cleanText($value);
            if (in_array($field, ['tanggal_lahir', 'tgl_lahir', 'tmt', 'tanggal_masuk_sekolah', 'tanggal_keluar'], true)) $value = $this->normalizeDate($value);
            elseif (in_array($field, ['tgl_lahir_ayah', 'tgl_lahir_ibu', 'tgl_lahir_wali'], true)) $value = preg_match('/^\d{4}$/', $value) ? $value : $this->normalizeDate($value);
            elseif (in_array($field, ['jenis_kelamin'], true)) $value = $this->normalizeGender($value);
            elseif (in_array($field, ['hp', 'no_hp', 'telepon_rumah', 'nohp_ayah', 'nohp_ibu', 'nohp_wali'], true)) $value = $this->normalizePhone($value);
            elseif (in_array($field, ['nisn', 'nik', 'no_kk', 'nik_ayah', 'nik_ibu', 'nik_wali', 'npsn_sekolah_asal', 'no_ktp', 'nip', 'nuptk'], true)) $value = $this->normalizeIdentifier($value);
            $normalized[$field] = $value;
        }
        if ($entity === 'siswa') {
            $normalized['username'] = $normalized['nis'] ?? '';
            $normalized['warga_negara'] = ($normalized['warga_negara'] ?? '') !== '' ? $normalized['warga_negara'] : 'Indonesia';
            $normalized['kelas_awal'] = 0;
        } else {
            $normalized['status_aktif'] = $normalized['status_aktif'] ?? '1';
        }
        return $normalized;
    }

    protected function warnings(array $record): array
    {
        $warnings = [];
        foreach (['nisn', 'nik', 'no_kk', 'nik_ayah', 'nik_ibu', 'nik_wali', 'no_ktp', 'nip', 'nuptk'] as $field) {
            $value = trim((string)($record[$field] ?? ''));
            if (preg_match('/^\d+(?:\.\d+)?[eE][+-]?\d+$/', $value)) $warnings[$field] = ['Nomor identifier rusak karena notasi ilmiah Excel. Perbaiki sel menjadi Text sebelum import.'];
        }
        foreach (['tanggal_lahir', 'tgl_lahir', 'tmt', 'tanggal_masuk_sekolah', 'tanggal_keluar'] as $field) {
            $value = trim((string)($record[$field] ?? ''));
            if ($value === '') continue;
            $normalized = $this->normalizeDate($value);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $normalized);
            if (!$date || $date->format('Y-m-d') !== $normalized) $warnings[$field] = ['Format tanggal tidak dikenali. Gunakan dd/mm/yyyy, dd-mm-yyyy, yyyy/mm/dd, atau serial Excel.'];
        }
        return $warnings;
    }

    public function cleanText($value): string
    {
        $value = trim((string)$value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return $value;
    }

    public function normalizeDate($value): string
    {
        $value = trim((string)$value);
        if ($value === '') return '';
        if (preg_match('/^\d{5}(?:\.0+)?$/', $value) && (int)$value >= 20000 && (int)$value <= 80000) {
            return date('Y-m-d', (int)round(((float)$value - 25569) * 86400));
        }
        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
            if ($date && $date->format($format) === $value) return $date->format('Y-m-d');
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[ T]/', $value, $match)) return $match[1];
        return $value;
    }

    public function normalizeGender($value): string
    {
        $value = strtolower($this->cleanText($value));
        return in_array($value, ['p', 'perempuan', 'female', 'f'], true) ? 'P' : (in_array($value, ['l', 'laki-laki', 'laki laki', 'male', 'm'], true) ? 'L' : '');
    }

    public function normalizePhone($value): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$value) ?? '';
        if ($digits === '') return '';
        if (strpos($digits, '62') === 0) $digits = '0' . substr($digits, 2);
        elseif (strpos($digits, '8') === 0) $digits = '0' . $digits;
        return $digits;
    }

    public function normalizeIdentifier($value): string
    {
        $value = $this->cleanText($value);
        if (preg_match('/^\d+\.0+$/', $value)) $value = substr($value, 0, -2);
        return preg_replace('/\s+/', '', $value) ?? $value;
    }
}
