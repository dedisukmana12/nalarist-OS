<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Multi-jenjang terminology and module preset definitions. */
class School_terminology
{
    public static function jenjangOptions(): array
    {
        return [
            'paud' => 'PAUD/TK/RA',
            'sd' => 'SD',
            'mi' => 'MI',
            'smp' => 'SMP',
            'mts' => 'MTs',
            'sma' => 'SMA',
            'ma' => 'MA',
            'smk' => 'SMK',
            'bimbel' => 'Bimbel',
        ];
    }

    public static function networkOptions(): array
    {
        return [
            'umum' => 'Umum / Pemerintah',
            'kemenag' => 'Kemenag',
            'jsit' => 'JSIT',
            'jsan' => 'JSAN / Sekolah Alam',
            'yayasan' => 'Yayasan / Mandiri',
        ];
    }

    public static function normalizeJenjang($value): string
    {
        $value = strtolower(trim((string)$value));
        $aliases = [
            'paud/tk/ra' => 'paud', 'paud' => 'paud', 'tk' => 'paud', 'ra' => 'paud',
            'sd' => 'sd', 'sd/mi' => 'sd', 'mi' => 'mi',
            'smp' => 'smp', 'smp/mts' => 'smp', 'mts' => 'mts',
            'sma' => 'sma', 'sma/ma' => 'sma', 'ma' => 'ma',
            'smk' => 'smk', 'smk/mak' => 'smk', 'mak' => 'smk',
            'bimbel' => 'bimbel',
        ];
        return $aliases[$value] ?? 'sd';
    }

    public static function normalizeNetwork($value): string
    {
        $value = strtolower(trim((string)$value));
        $aliases = ['kemendikdasmen' => 'umum', 'pemerintah' => 'umum', 'kemenag' => 'kemenag', 'jsit' => 'jsit', 'jsan' => 'jsan', 'yayasan' => 'yayasan', 'mandiri' => 'yayasan'];
        return $aliases[$value] ?? 'umum';
    }

    public static function isMadrasah(string $jenjang): bool
    {
        return in_array($jenjang, ['mi', 'mts', 'ma', 'smk'], true);
    }

    public static function labels(string $jenjang, string $network = 'umum'): array
    {
        $jenjang = self::normalizeJenjang($jenjang);
        $network = self::normalizeNetwork($network);
        $madrasah = self::isMadrasah($jenjang);
        $bimbel = $jenjang === 'bimbel';
        $organization = in_array($jenjang, ['paud', 'sd', 'bimbel'], true) ? 'Kegiatan Siswa' : ($madrasah ? 'OSIM' : 'OSIS');
        $orientation = $bimbel ? 'Orientasi Peserta' : ($madrasah ? 'MATSAMA' : 'MPLS');
        $report = $bimbel ? 'Laporan Tryout & Progress' : ($madrasah ? 'RDM' : 'e-Rapor / Dapodik');
        $curriculum = $bimbel ? 'Silabus Program' : ($madrasah ? 'KURMA / KSP Madrasah' : 'KSP / Kurikulum Satuan');
        return [
            'jenjang_label' => self::jenjangOptions()[$jenjang] ?? $jenjang,
            'network_label' => self::networkOptions()[$network] ?? $network,
            'student_organization' => $organization,
            'orientation' => $orientation,
            'report_export' => $report,
            'curriculum_document' => $curriculum,
            'supervision' => $madrasah ? 'PKKM' : 'PKKS',
            'school_identifier' => $madrasah ? 'NPSN / NSM' : 'NPSN',
            'educator' => $bimbel ? 'Tentor / Pengajar' : 'Guru',
            'student' => $bimbel ? 'Peserta' : 'Siswa',
            'class' => $bimbel ? 'Kelas Program' : 'Rombel',
            'industry_internship' => $jenjang === 'smk' ? 'PKL / Prakerin' : null,
            'narrative_report' => in_array($jenjang, ['paud'], true) || $network === 'jsan' ? 'Rapor Narasi Perkembangan Anak' : null,
        ];
    }

    public static function featurePreset(string $jenjang, string $network = 'umum'): array
    {
        $jenjang = self::normalizeJenjang($jenjang);
        $network = self::normalizeNetwork($network);
        $features = [
            'akademik' => true, 'elearning' => true, 'rapor' => true, 'presensi' => true,
            'keuangan' => true, 'wakamad' => true, 'ai' => true, 'cbt' => true,
            'jurusan' => false, 'osis' => false, 'pkl' => false, 'tryout' => false,
            'paket' => false, 'tentor' => false, 'narasi' => false,
        ];
        if ($jenjang === 'paud') {
            $features['cbt'] = false; $features['jurusan'] = false; $features['osis'] = false; $features['narasi'] = true;
        } elseif (in_array($jenjang, ['sd', 'mi', 'smp', 'mts'], true)) {
            $features['jurusan'] = false;
        } elseif ($jenjang === 'smk') {
            $features['jurusan'] = true; $features['pkl'] = true;
        } elseif ($jenjang === 'bimbel') {
            $features['cbt'] = true; $features['tryout'] = true; $features['paket'] = true; $features['tentor'] = true;
            $features['presensi'] = false; $features['jurusan'] = false; $features['osis'] = false;
        }
        if ($network === 'jsan') $features['narasi'] = true;
        if ($network === 'jsit') $features['ai'] = true;
        return $features;
    }
}
