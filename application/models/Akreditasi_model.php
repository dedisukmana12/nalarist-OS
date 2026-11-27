<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Akreditasi_model — Repositori Akreditasi BAN-PDM & Perencanaan Berbasis Data (PBD)
 * Mengagregasi otomatis bukti nyata lintas modul NOS dan mengelola bukti fisik siap visitasi.
 */
class Akreditasi_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `akr_butir_dokumen` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_butir` VARCHAR(20) NOT NULL,
                `komponen` VARCHAR(120) NOT NULL,
                `indikator` VARCHAR(255) NOT NULL,
                `modul_sumber` VARCHAR(80) DEFAULT NULL,
                `tabel_sumber` VARCHAR(80) DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_akr_kode` (`kode_butir`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `akr_bukti_fisik` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_butir` INT(11) NOT NULL,
                `tahun` INT(4) NOT NULL,
                `judul_dokumen` VARCHAR(200) NOT NULL,
                `tautan_url` VARCHAR(500) DEFAULT NULL,
                `status_verifikasi` ENUM('draft','siap_visitasi','terverifikasi') DEFAULT 'siap_visitasi',
                `catatan` VARCHAR(255) DEFAULT NULL,
                `uploaded_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_akr_butir` (`id_butir`, `tahun`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        if ($this->db->count_all('akr_butir_dokumen') === 0) {
            $this->db->insert_batch('akr_butir_dokumen', [
                ['kode_butir' => 'K1.1', 'komponen' => '1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran', 'indikator' => 'Perencanaan Tujuan Pembelajaran (TP/KKTP) & Perangkat Ajar Kurikulum Merdeka', 'modul_sumber' => 'rapormerdeka', 'tabel_sumber' => 'rm_tp'],
                ['kode_butir' => 'K1.2', 'komponen' => '1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran', 'indikator' => 'Pelaksanaan Asesmen Diagnostik, Pembelajaran Diferensiasi & Remedial', 'modul_sumber' => 'intervensibelajar', 'tabel_sumber' => 'ib_diagnostik'],
                ['kode_butir' => 'K1.3', 'komponen' => '1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran', 'indikator' => 'Pelaksanaan Projek Penguatan Profil Pelajar Pancasila (P5 / P5RA)', 'modul_sumber' => 'rapormerdeka', 'tabel_sumber' => 'rm_p5_projek'],
                ['kode_butir' => 'K2.1', 'komponen' => '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'indikator' => 'Dokumen Kurikulum Satuan Pendidikan (KURMA / KSP) & Kalender Akademik', 'modul_sumber' => 'kurikulum', 'tabel_sumber' => 'kurikulum_dokumen'],
                ['kode_butir' => 'K2.2', 'komponen' => '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'indikator' => 'Perencanaan Anggaran Berbasis Data (RKAS / e-RKAM) & Transparansi BKU', 'modul_sumber' => 'keuanganinstitusi', 'tabel_sumber' => 'keu_rkas_anggaran'],
                ['kode_butir' => 'K2.3', 'komponen' => '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'indikator' => 'Pengembangan Kompetensi GTK (PKG/SKP, Diklat PKB, & Disiplin Kehadiran)', 'modul_sumber' => 'sdmgtk', 'tabel_sumber' => 'sdm_pkg_diklat'],
                ['kode_butir' => 'K2.4', 'komponen' => '2. Kepemimpinan Kepala Satuan Pendidikan (PBD)', 'indikator' => 'Tata Kelola Administrasi Persuratan & Disposisi Digital (E-Office)', 'modul_sumber' => 'persuratan', 'tabel_sumber' => 'tu_surat'],
                ['kode_butir' => 'K3.1', 'komponen' => '3. Iklim Lingkungan Belajar & Keamanan Sekolah', 'indikator' => 'Layanan Bimbingan Konseling Rahasia, TPPK & Apresiasi Prestasi Siswa', 'modul_sumber' => 'bk', 'tabel_sumber' => 'bk_konseling'],
                ['kode_butir' => 'K3.2', 'komponen' => '3. Iklim Lingkungan Belajar & Keamanan Sekolah', 'indikator' => 'Ketersediaan Layanan Kesehatan UKS & Rekam Medis Peserta Didik', 'modul_sumber' => 'layananpenunjang', 'tabel_sumber' => 'uks_rekam_medis'],
                ['kode_butir' => 'K3.3', 'komponen' => '3. Iklim Lingkungan Belajar & Keamanan Sekolah', 'indikator' => 'Pembiasaan Karakter, Ibadah Harian & Budaya Literasi/Tahfidz', 'modul_sumber' => 'tahfidz', 'tabel_sumber' => 'thf_setoran'],
            ]);
        }
    }

    public function getAuditKesiapan(int $tahun): array
    {
        $butirs = $this->db->order_by('kode_butir', 'ASC')->get('akr_butir_dokumen')->result();
        $buktiRows = $this->db->where('tahun', $tahun)->order_by('id', 'DESC')->get('akr_bukti_fisik')->result();

        $buktiByButir = [];
        foreach ($buktiRows as $b) {
            $buktiByButir[(int)$b->id_butir][] = $b;
        }

        $siapCount = 0;
        $list = [];
        foreach ($butirs as $bt) {
            $autoCount = 0;
            if (!empty($bt->tabel_sumber) && $this->db->table_exists($bt->tabel_sumber)) {
                $autoCount = (int)$this->db->count_all($bt->tabel_sumber);
            }
            $manualBukti = $buktiByButir[(int)$bt->id] ?? [];
            $isReady = ($autoCount > 0 || !empty($manualBukti));
            if ($isReady) $siapCount++;

            $list[] = (object)[
                'butir'        => $bt,
                'auto_records' => $autoCount,
                'bukti_list'   => $manualBukti,
                'is_ready'     => $isReady,
            ];
        }

        $total = count($butirs);
        $skor = $total > 0 ? round(($siapCount / $total) * 100, 1) : 0;

        return [
            'total_butir' => $total,
            'siap_butir'  => $siapCount,
            'skor_siap'   => $skor,
            'items'       => $list,
        ];
    }

    public function saveBukti(array $data): int
    {
        $payload = [
            'id_butir'          => (int)$data['id_butir'],
            'tahun'             => (int)($data['tahun'] ?: date('Y')),
            'judul_dokumen'     => trim((string)($data['judul_dokumen'] ?? '')),
            'tautan_url'        => trim((string)($data['tautan_url'] ?? '')),
            'status_verifikasi' => 'siap_visitasi',
            'catatan'           => trim((string)($data['catatan'] ?? '')),
            'uploaded_by'       => isset($data['uploaded_by']) ? (int)$data['uploaded_by'] : null,
        ];
        $this->db->insert('akr_bukti_fisik', $payload);
        return (int)$this->db->insert_id();
    }

    public function verifikasiBukti(int $id, string $status): bool
    {
        if (!in_array($status, ['draft', 'siap_visitasi', 'terverifikasi'], true)) $status = 'terverifikasi';
        return (bool)$this->db->where('id', $id)->update('akr_bukti_fisik', ['status_verifikasi' => $status]);
    }

    public function deleteBukti(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('akr_bukti_fisik');
    }
}
