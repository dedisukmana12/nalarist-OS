<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rapor_ekstra_service
 * Ekstrakurikuler integration for Kurikulum Merdeka
 * Phase 2 HIGH: Ekstrakurikuler di Rapor Merdeka
 */
class Rapor_ekstra_service
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->database();
        $this->ensureEkstraTable();
    }

    /**
     * Ensure rm_ekstra_nilai table exists
     */
    private function ensureEkstraTable(): void
    {
        $this->ci->db->query("
            CREATE TABLE IF NOT EXISTS `rm_ekstra_nilai` (
                `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `id_ekstra` INT(11) NOT NULL,
                `predikat` ENUM('Sangat Baik','Baik','Cukup') NOT NULL DEFAULT 'Baik',
                `deskripsi` TEXT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_ekstra_siswa` (`id_tp`, `id_smt`, `id_siswa`, `id_ekstra`),
                INDEX `idx_ekstra_ctx` (`id_tp`, `id_smt`, `id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /**
     * Get list of active ekstrakurikuler
     * 
     * @param int $idTp - Tahun pelajaran
     * @param int $idSmt - Semester
     * @return array List of ekstra
     */
    public function getEkstraList(int $idTp, int $idSmt): array
    {
        // Check if master_ekstra table exists
        if (!$this->ci->db->table_exists('master_ekstra')) {
            return [];
        }

        return $this->ci->db
            ->select('id, nama_ekstra, pembina, jadwal')
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('status', 'aktif')
            ->order_by('nama_ekstra', 'ASC')
            ->get('master_ekstra')
            ->result();
    }

    /**
     * Get student's ekstrakurikuler enrollments with scores
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idSiswa
     * @return array List of ekstra with scores
     */
    public function getSiswaEkstraList(int $idTp, int $idSmt, int $idSiswa): array
    {
        if (!$this->ci->db->table_exists('master_ekstra') || 
            !$this->ci->db->table_exists('ekstra_siswa')) {
            return [];
        }

        // Get enrollments
        $enrollments = $this->ci->db
            ->select('
                es.id_ekstra,
                me.nama_ekstra,
                me.pembina,
                me.jadwal,
                en.predikat,
                en.deskripsi,
                en.updated_at
            ')
            ->from('ekstra_siswa es')
            ->join('master_ekstra me', 'me.id = es.id_ekstra')
            ->join('rm_ekstra_nilai en', 
                'en.id_ekstra = es.id_ekstra AND en.id_siswa = es.id_siswa AND en.id_tp = es.id_tp AND en.id_smt = es.id_smt', 
                'left')
            ->where('es.id_tp', $idTp)
            ->where('es.id_smt', $idSmt)
            ->where('es.id_siswa', $idSiswa)
            ->order_by('me.nama_ekstra', 'ASC')
            ->get()
            ->result();

        return $enrollments;
    }

    /**
     * Save ekstrakurikuler nilai
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idSiswa
     * @param int $idEkstra
     * @param string $predikat - 'Sangat Baik', 'Baik', or 'Cukup'
     * @param string|null $deskripsi - Narrative description
     * @param int|null $createdBy - User ID
     * @return bool Success status
     */
    public function saveEkstraNilai(
        int $idTp,
        int $idSmt,
        int $idSiswa,
        int $idEkstra,
        string $predikat,
        ?string $deskripsi,
        ?int $createdBy = null
    ): bool {
        // Validate predikat
        if (!in_array($predikat, ['Sangat Baik', 'Baik', 'Cukup'], true)) {
            throw new Exception('Predikat tidak valid. Harus: Sangat Baik, Baik, atau Cukup');
        }

        // Check if student is enrolled in this ekstra
        if ($this->ci->db->table_exists('ekstra_siswa')) {
            $enrolled = $this->ci->db
                ->where('id_tp', $idTp)
                ->where('id_smt', $idSmt)
                ->where('id_siswa', $idSiswa)
                ->where('id_ekstra', $idEkstra)
                ->count_all_results('ekstra_siswa');

            if ($enrolled === 0) {
                throw new Exception('Siswa tidak terdaftar dalam ekstrakurikuler ini');
            }
        }

        // Prepare data
        $data = [
            'id_tp' => $idTp,
            'id_smt' => $idSmt,
            'id_siswa' => $idSiswa,
            'id_ekstra' => $idEkstra,
            'predikat' => $predikat,
            'deskripsi' => $deskripsi,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        if ($createdBy !== null) {
            $data['created_by'] = $createdBy;
        }

        // Insert or update
        $existing = $this->ci->db
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('id_siswa', $idSiswa)
            ->where('id_ekstra', $idEkstra)
            ->get('rm_ekstra_nilai')
            ->row();

        if ($existing) {
            $this->ci->db
                ->where('id', $existing->id)
                ->update('rm_ekstra_nilai', $data);
        } else {
            $this->ci->db->insert('rm_ekstra_nilai', $data);
        }

        return true;
    }

    /**
     * Get ekstrakurikuler nilai grid for pembina
     * Returns all students enrolled in specific ekstra
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idEkstra
     * @return array Grid of students with their scores
     */
    public function getEkstraNilaiGrid(int $idTp, int $idSmt, int $idEkstra): array
    {
        if (!$this->ci->db->table_exists('ekstra_siswa')) {
            return [];
        }

        return $this->ci->db
            ->select('
                es.id_siswa,
                s.nama as nama_siswa,
                s.nis,
                s.nisn,
                k.nama_kelas,
                en.predikat,
                en.deskripsi,
                en.updated_at
            ')
            ->from('ekstra_siswa es')
            ->join('master_siswa s', 's.id_siswa = es.id_siswa')
            ->join('kelas_siswa ks', 
                'ks.id_siswa = es.id_siswa AND ks.id_tp = es.id_tp AND ks.id_smt = es.id_smt', 
                'left')
            ->join('master_kelas k', 'k.id_kelas = ks.id_kelas', 'left')
            ->join('rm_ekstra_nilai en', 
                'en.id_ekstra = es.id_ekstra AND en.id_siswa = es.id_siswa AND en.id_tp = es.id_tp AND en.id_smt = es.id_smt', 
                'left')
            ->where('es.id_tp', $idTp)
            ->where('es.id_smt', $idSmt)
            ->where('es.id_ekstra', $idEkstra)
            ->order_by('s.nama', 'ASC')
            ->get()
            ->result();
    }

    /**
     * Get ekstrakurikuler nilai for class (wali kelas view)
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idKelas
     * @return array Grid of students with all their ekstra scores
     */
    public function getEkstraNilaiByKelas(int $idTp, int $idSmt, int $idKelas): array
    {
        if (!$this->ci->db->table_exists('ekstra_siswa')) {
            return [];
        }

        // Get all students in class
        $students = $this->ci->db
            ->select('s.id_siswa, s.nama, s.nis')
            ->from('kelas_siswa ks')
            ->join('master_siswa s', 's.id_siswa = ks.id_siswa')
            ->where('ks.id_kelas', $idKelas)
            ->where('ks.id_tp', $idTp)
            ->where('ks.id_smt', $idSmt)
            ->order_by('s.nama', 'ASC')
            ->get()
            ->result();

        $result = [];
        foreach ($students as $student) {
            $ekstraList = $this->getSiswaEkstraList($idTp, $idSmt, (int)$student->id_siswa);
            $result[] = [
                'id_siswa' => $student->id_siswa,
                'nama' => $student->nama,
                'nis' => $student->nis,
                'ekstra_list' => $ekstraList
            ];
        }

        return $result;
    }

    /**
     * Delete ekstrakurikuler nilai
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idSiswa
     * @param int $idEkstra
     * @return bool Success status
     */
    public function deleteEkstraNilai(int $idTp, int $idSmt, int $idSiswa, int $idEkstra): bool
    {
        $this->ci->db
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('id_siswa', $idSiswa)
            ->where('id_ekstra', $idEkstra)
            ->delete('rm_ekstra_nilai');

        return $this->ci->db->affected_rows() > 0;
    }
}
