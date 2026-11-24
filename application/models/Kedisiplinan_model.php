<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kedisiplinan_model — Integrated Student Discipline, Achievements & BK Follow-Up
 * Shared by Admin, Waka Kesiswaan, Guru BK, Wali Kelas, Guru, and NOS Parent.
 */
class Kedisiplinan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        // Ensure Kesiswaan & BK groups exist for role-based delegation
        foreach ([
            ['name' => 'kesiswaan', 'description' => 'Waka Kesiswaan'],
            ['name' => 'bk',        'description' => 'Guru Bimbingan Konseling (BK)'],
        ] as $g) {
            if (!$this->db->get_where('groups', ['name' => $g['name']])->row()) {
                $this->db->insert('groups', $g);
            }
        }

        // 1. Master Kategori Pelanggaran & Prestasi
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `disiplin_kategori` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(24) NOT NULL,
                `nama` VARCHAR(160) NOT NULL,
                `jenis` ENUM('pelanggaran','prestasi') NOT NULL DEFAULT 'pelanggaran',
                `tingkat` ENUM('ringan','sedang','berat','penghargaan') NOT NULL DEFAULT 'ringan',
                `poin` INT(11) NOT NULL DEFAULT 5,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_disiplin_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 2. Log Kejadian Pelanggaran & Prestasi
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `disiplin_catatan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `id_kelas` INT(11) DEFAULT NULL,
                `id_tp` INT(11) DEFAULT NULL,
                `id_smt` INT(11) DEFAULT NULL,
                `id_kategori` INT(11) UNSIGNED NOT NULL,
                `jenis` ENUM('pelanggaran','prestasi') NOT NULL DEFAULT 'pelanggaran',
                `poin` INT(11) NOT NULL DEFAULT 0,
                `tanggal` DATE NOT NULL,
                `kronologi` TEXT NULL,
                `pelapor_user_id` INT(10) UNSIGNED NOT NULL,
                `status` ENUM('baru','diproses_wali','diproses_bk','panggilan_ortu','selesai') NOT NULL DEFAULT 'baru',
                `tampil_ke_ortu` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_dc_siswa` (`id_siswa`),
                KEY `idx_dc_tp_smt` (`id_tp`, `id_smt`),
                KEY `idx_dc_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 3. Tindak Lanjut BK / Waka Kesiswaan (Konseling, SP1-3, Panggilan Ortu)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `disiplin_tindak_lanjut` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `catatan_id` INT(11) UNSIGNED DEFAULT NULL,
                `id_siswa` INT(11) NOT NULL,
                `petugas_user_id` INT(10) UNSIGNED NOT NULL,
                `jenis_tindakan` ENUM('konseling_bk','pembinaan_wali','sp1','sp2','sp3','panggilan_ortu','penghargaan') NOT NULL DEFAULT 'konseling_bk',
                `tanggal` DATE NOT NULL,
                `ringkasan` TEXT NOT NULL,
                `jadwal_pertemuan` VARCHAR(100) DEFAULT NULL,
                `tampil_ke_ortu` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_dtl_siswa` (`id_siswa`),
                KEY `idx_dtl_catatan` (`catatan_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 4. Konfigurasi Ambang Batas Poin SP1 / SP2 / SP3 (Dinamis)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `disiplin_config` (
                `cfg_key` VARCHAR(50) NOT NULL,
                `cfg_val` VARCHAR(255) NOT NULL,
                PRIMARY KEY (`cfg_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        foreach (['sp1_poin' => '25', 'sp2_poin' => '50', 'sp3_poin' => '75'] as $k => $v) {
            if (!$this->db->get_where('disiplin_config', ['cfg_key' => $k])->row()) {
                $this->db->insert('disiplin_config', ['cfg_key' => $k, 'cfg_val' => $v]);
            }
        }

        // Seed default categories if table is empty
        if ((int)$this->db->count_all('disiplin_kategori') === 0) {
            $defaults = [
                ['kode' => 'PLG-01', 'nama' => 'Terlambat masuk sekolah / kelas', 'jenis' => 'pelanggaran', 'tingkat' => 'ringan', 'poin' => 5],
                ['kode' => 'PLG-02', 'nama' => 'Atribut / seragam tidak lengkap', 'jenis' => 'pelanggaran', 'tingkat' => 'ringan', 'poin' => 5],
                ['kode' => 'PLG-03', 'nama' => 'Tidak mengerjakan tugas berulang', 'jenis' => 'pelanggaran', 'tingkat' => 'ringan', 'poin' => 10],
                ['kode' => 'PLG-04', 'nama' => 'Membolos pelajaran / meninggalkan sekolah tanpa izin', 'jenis' => 'pelanggaran', 'tingkat' => 'sedang', 'poin' => 20],
                ['kode' => 'PLG-05', 'nama' => 'Mengganggu ketertiban belajar / tidak sopan', 'jenis' => 'pelanggaran', 'tingkat' => 'sedang', 'poin' => 15],
                ['kode' => 'PLG-06', 'nama' => 'Merokok / perkelahian / perundungan (bullying)', 'jenis' => 'pelanggaran', 'tingkat' => 'berat', 'poin' => 50],
                ['kode' => 'PRS-01', 'nama' => 'Juara lomba akademik / non-akademik tingkat sekolah', 'jenis' => 'prestasi', 'tingkat' => 'penghargaan', 'poin' => 15],
                ['kode' => 'PRS-02', 'nama' => 'Juara lomba tingkat kabupaten / provinsi / nasional', 'jenis' => 'prestasi', 'tingkat' => 'penghargaan', 'poin' => 30],
                ['kode' => 'PRS-03', 'nama' => 'Keteladanan sikap, kejujuran, atau kepedulian sosial', 'jenis' => 'prestasi', 'tingkat' => 'penghargaan', 'poin' => 10],
            ];
            $this->db->insert_batch('disiplin_kategori', $defaults);
        }
    }

    public function getKategori($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('aktif', 1);
        }
        return $this->db->order_by('jenis', 'ASC')
            ->order_by('poin', 'ASC')
            ->get('disiplin_kategori')
            ->result();
    }

    public function saveKategori($data)
    {
        return (bool)$this->db->insert('disiplin_kategori', $data);
    }

    public function updateKategori($id, $data)
    {
        return (bool)$this->db->where('id', (int)$id)->update('disiplin_kategori', $data);
    }

    public function deleteKategori($id)
    {
        return (bool)$this->db->where('id', (int)$id)->update('disiplin_kategori', ['aktif' => 0]);
    }

    public function getThresholds()
    {
        $out = ['sp1' => 25, 'sp2' => 50, 'sp3' => 75];
        $rows = $this->db->get('disiplin_config')->result();
        foreach ($rows as $r) {
            if ($r->cfg_key === 'sp1_poin') $out['sp1'] = max(1, (int)$r->cfg_val);
            if ($r->cfg_key === 'sp2_poin') $out['sp2'] = max(1, (int)$r->cfg_val);
            if ($r->cfg_key === 'sp3_poin') $out['sp3'] = max(1, (int)$r->cfg_val);
        }
        return $out;
    }

    public function saveThresholds($sp1, $sp2, $sp3)
    {
        $map = [
            'sp1_poin' => (string)max(1, (int)$sp1),
            'sp2_poin' => (string)max(1, (int)$sp2),
            'sp3_poin' => (string)max(1, (int)$sp3),
        ];
        foreach ($map as $k => $v) {
            $exists = $this->db->get_where('disiplin_config', ['cfg_key' => $k])->row();
            if ($exists) {
                $this->db->where('cfg_key', $k)->update('disiplin_config', ['cfg_val' => $v]);
            } else {
                $this->db->insert('disiplin_config', ['cfg_key' => $k, 'cfg_val' => $v]);
            }
        }
        return true;
    }

    public function createCatatan($data)
    {
        $this->db->insert('disiplin_catatan', $data);
        return (int)$this->db->insert_id();
    }

    public function updateCatatanStatus($id, $status)
    {
        $allowed = ['baru', 'diproses_wali', 'diproses_bk', 'panggilan_ortu', 'selesai'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        return (bool)$this->db->where('id', (int)$id)->update('disiplin_catatan', ['status' => $status]);
    }

    public function deleteCatatan($id)
    {
        $this->db->delete('disiplin_tindak_lanjut', ['catatan_id' => (int)$id]);
        return (bool)$this->db->delete('disiplin_catatan', ['id' => (int)$id]);
    }

    public function createTindakLanjut($data)
    {
        $this->db->insert('disiplin_tindak_lanjut', $data);
        return (int)$this->db->insert_id();
    }

    /**
     * List recent incidents/achievements with student, class, category & reporter info.
     */
    public function getCatatanList($idTp = null, $idSmt = null, $filterJenis = '', $limit = 100)
    {
        $this->db->select('dc.*, dk.kode AS kode_kategori, dk.nama AS nama_kategori, dk.tingkat, ms.nama AS nama_siswa, ms.nis, mk.nama_kelas, u.first_name AS pelapor_nama');
        $this->db->from('disiplin_catatan dc');
        $this->db->join('disiplin_kategori dk', 'dk.id = dc.id_kategori', 'left');
        $this->db->join('master_siswa ms', 'ms.id_siswa = dc.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = dc.id_kelas', 'left');
        $this->db->join('users u', 'u.id = dc.pelapor_user_id', 'left');

        if ($idTp) {
            $this->db->where('dc.id_tp', (int)$idTp);
        }
        if ($idSmt) {
            $this->db->where('dc.id_smt', (int)$idSmt);
        }
        if (in_array($filterJenis, ['pelanggaran', 'prestasi'], true)) {
            $this->db->where('dc.jenis', $filterJenis);
        }

        $this->db->order_by('dc.tanggal', 'DESC');
        $this->db->order_by('dc.id', 'DESC');
        $this->db->limit((int)$limit);

        return $this->db->get()->result();
    }

    /**
     * Radar Siswa: top students by accumulated violation points in active TP/SMT.
     */
    public function getRadarSiswa($idTp = null, $idSmt = null, $limit = 20)
    {
        $this->db->select("
            dc.id_siswa,
            ms.nama AS nama_siswa,
            ms.nis,
            mk.nama_kelas,
            SUM(CASE WHEN dc.jenis = 'pelanggaran' THEN dc.poin ELSE 0 END) AS poin_pelanggaran,
            SUM(CASE WHEN dc.jenis = 'prestasi' THEN dc.poin ELSE 0 END) AS poin_prestasi,
            COUNT(dc.id) AS total_catatan
        ", false);
        $this->db->from('disiplin_catatan dc');
        $this->db->join('master_siswa ms', 'ms.id_siswa = dc.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = dc.id_kelas', 'left');
        if ($idTp) {
            $this->db->where('dc.id_tp', (int)$idTp);
        }
        if ($idSmt) {
            $this->db->where('dc.id_smt', (int)$idSmt);
        }
        $this->db->group_by('dc.id_siswa, ms.nama, ms.nis, mk.nama_kelas');
        $this->db->order_by('poin_pelanggaran', 'DESC');
        $this->db->limit((int)$limit);

        return $this->db->get()->result();
    }

    /**
     * Recent BK / Kesiswaan follow-up logs.
     */
    public function getTindakLanjutList($limit = 50)
    {
        $this->db->select('dtl.*, ms.nama AS nama_siswa, ms.nis, u.first_name AS petugas_nama');
        $this->db->from('disiplin_tindak_lanjut dtl');
        $this->db->join('master_siswa ms', 'ms.id_siswa = dtl.id_siswa', 'inner');
        $this->db->join('users u', 'u.id = dtl.petugas_user_id', 'left');
        $this->db->order_by('dtl.tanggal', 'DESC');
        $this->db->order_by('dtl.id', 'DESC');
        $this->db->limit((int)$limit);

        return $this->db->get()->result();
    }

    /**
     * Summary & timeline for a single child (used by NOS Parent portal — enforces tampil_ke_ortu = 1).
     */
    public function getChildDisciplineSummary($idSiswa, $idTp = null, $idSmt = null)
    {
        $idSiswa = (int)$idSiswa;
        $summary = [
            'poin_pelanggaran' => 0,
            'poin_prestasi'    => 0,
            'catatan'          => [],
            'tindak_lanjut'    => [],
            'catatan_wali'     => [],
        ];

        if ($idSiswa <= 0) {
            return $summary;
        }

        $this->db->select('dc.*, dk.kode AS kode_kategori, dk.nama AS nama_kategori, dk.tingkat, u.first_name AS pelapor_nama');
        $this->db->from('disiplin_catatan dc');
        $this->db->join('disiplin_kategori dk', 'dk.id = dc.id_kategori', 'left');
        $this->db->join('users u', 'u.id = dc.pelapor_user_id', 'left');
        $this->db->where('dc.id_siswa', $idSiswa);
        $this->db->where('dc.tampil_ke_ortu', 1);
        if ($idTp) {
            $this->db->where('dc.id_tp', (int)$idTp);
        }
        if ($idSmt) {
            $this->db->where('dc.id_smt', (int)$idSmt);
        }
        $this->db->order_by('dc.tanggal', 'DESC');
        $this->db->order_by('dc.id', 'DESC');
        $rows = $this->db->get()->result();

        foreach ($rows as $r) {
            if ($r->jenis === 'pelanggaran') {
                $summary['poin_pelanggaran'] += (int)$r->poin;
            } else {
                $summary['poin_prestasi'] += (int)$r->poin;
            }
        }
        $summary['catatan'] = $rows;

        // Only follow-ups explicitly marked visible to parent (protects private BK counseling notes!)
        $summary['tindak_lanjut'] = $this->db->select('dtl.*, u.first_name AS petugas_nama')
            ->from('disiplin_tindak_lanjut dtl')
            ->join('users u', 'u.id = dtl.petugas_user_id', 'left')
            ->where('dtl.id_siswa', $idSiswa)
            ->where('dtl.tampil_ke_ortu', 1)
            ->order_by('dtl.tanggal', 'DESC')
            ->order_by('dtl.id', 'DESC')
            ->limit(30)
            ->get()
            ->result();

        // Also include existing homeroom notes (kelas_catatan_wali)
        if ($this->db->table_exists('kelas_catatan_wali')) {
            $this->db->from('kelas_catatan_wali')
                ->where('id_siswa', $idSiswa);
            if ($idTp) {
                $this->db->where('id_tp', (int)$idTp);
            }
            if ($idSmt) {
                $this->db->where('id_smt', (int)$idSmt);
            }
            $summary['catatan_wali'] = $this->db->order_by('id_catatan', 'DESC')->limit(20)->get()->result();
        }

        return $summary;
    }

    public function getStudentsWithActiveClass($idTp, $idSmt)
    {
        $this->db->select('ms.id_siswa, ms.nis, ms.nama, ks.id_kelas, mk.nama_kelas');
        $this->db->from('master_siswa ms');
        $this->db->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$idTp . ' AND ks.id_smt = ' . (int)$idSmt, 'left');
        $this->db->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        $this->db->order_by('mk.nama_kelas', 'ASC');
        $this->db->order_by('ms.nama', 'ASC');
        return $this->db->get()->result();
    }
}
