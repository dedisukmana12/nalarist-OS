<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rapor_legger_service
 * Auto-aggregation service for Legger Nilai from TP scores
 * Phase 2 HIGH: TP → Legger Nilai Auto-Aggregation
 */
class Rapor_legger_service
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->database();
        $this->ensureLeggerTable();
    }

    /**
     * Ensure rm_legger_nilai table exists
     */
    private function ensureLeggerTable(): void
    {
        $this->ci->db->query("
            CREATE TABLE IF NOT EXISTS `rm_legger_nilai` (
                `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `rata_sumatif` DECIMAL(5,2) NULL,
                `rata_formatif` DECIMAL(5,2) NULL,
                `nilai_akhir` DECIMAL(5,2) NULL,
                `predikat` ENUM('A','B','C','D') NULL,
                `deskripsi_capaian` TEXT NULL,
                `jumlah_tp_dinilai` INT(11) DEFAULT 0,
                `jumlah_tp_tercapai` INT(11) DEFAULT 0,
                `persentase_ketercapaian` DECIMAL(5,2) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_legger` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`, `id_siswa`),
                INDEX `idx_legger_ctx` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /**
     * Generate Legger for specific class and mapel
     * 
     * @param int $idTp - Tahun pelajaran
     * @param int $idSmt - Semester
     * @param int $idKelas - Kelas
     * @param int $idMapel - Mata pelajaran
     * @return array ['success' => bool, 'count' => int, 'errors' => array]
     */
    public function generateLegger(int $idTp, int $idSmt, int $idKelas, int $idMapel): array
    {
        $count = 0;
        $errors = [];

        // Get all students in this class
        $students = $this->ci->db
            ->select('s.id_siswa, s.nama, s.nis')
            ->from('kelas_siswa ks')
            ->join('master_siswa s', 's.id_siswa = ks.id_siswa')
            ->where('ks.id_kelas', $idKelas)
            ->where('ks.id_tp', $idTp)
            ->where('ks.id_smt', $idSmt)
            ->get()
            ->result();

        foreach ($students as $student) {
            try {
                $this->generateLeggerForStudent(
                    $idTp, $idSmt, $idKelas, $idMapel, (int)$student->id_siswa
                );
                $count++;
            } catch (Exception $e) {
                $errors[] = [
                    'student_id' => $student->id_siswa,
                    'student_name' => $student->nama,
                    'error' => $e->getMessage()
                ];
            }
        }

        return [
            'success' => count($errors) === 0,
            'count' => $count,
            'errors' => $errors
        ];
    }

    /**
     * Generate Legger for specific student
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idKelas
     * @param int $idMapel
     * @param int $idSiswa
     * @return bool Success status
     */
    public function generateLeggerForStudent(
        int $idTp, 
        int $idSmt, 
        int $idKelas, 
        int $idMapel, 
        int $idSiswa
    ): bool {
        // Get all TP scores for this student
        $scores = $this->ci->db
            ->select('
                nilai_sumatif,
                nilai_formatif,
                status_kktp,
                id_rm_tp
            ')
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('id_kelas', $idKelas)
            ->where('id_mapel', $idMapel)
            ->where('id_siswa', $idSiswa)
            ->get('rm_nilai_tp')
            ->result();

        // Calculate aggregations
        $sumatif_values = [];
        $formatif_values = [];
        $jumlah_tp_dinilai = 0;
        $jumlah_tp_tercapai = 0;

        foreach ($scores as $score) {
            if ($score->nilai_sumatif !== null) {
                $sumatif_values[] = (float)$score->nilai_sumatif;
                $jumlah_tp_dinilai++;
            }
            if ($score->nilai_formatif !== null) {
                $formatif_values[] = (float)$score->nilai_formatif;
            }
            if ($score->status_kktp === 'tercapai') {
                $jumlah_tp_tercapai++;
            }
        }

        // Calculate averages
        $rata_sumatif = count($sumatif_values) > 0 
            ? array_sum($sumatif_values) / count($sumatif_values) 
            : null;
        
        $rata_formatif = count($formatif_values) > 0 
            ? array_sum($formatif_values) / count($formatif_values) 
            : null;

        // Calculate nilai_akhir (use sumatif as primary, fallback to formatif)
        $nilai_akhir = $rata_sumatif ?? $rata_formatif;

        // Calculate persentase ketercapaian
        $persentase_ketercapaian = $jumlah_tp_dinilai > 0
            ? ($jumlah_tp_tercapai / $jumlah_tp_dinilai) * 100
            : 0;

        // Determine predikat based on nilai_akhir
        $predikat = $this->calculatePredikat($nilai_akhir);

        // Generate deskripsi capaian
        $deskripsi_capaian = $this->generateDeskripsiCapaian(
            $predikat,
            $persentase_ketercapaian,
            $jumlah_tp_tercapai,
            $jumlah_tp_dinilai
        );

        // Prepare data
        $data = [
            'id_tp' => $idTp,
            'id_smt' => $idSmt,
            'id_kelas' => $idKelas,
            'id_mapel' => $idMapel,
            'id_siswa' => $idSiswa,
            'rata_sumatif' => $rata_sumatif,
            'rata_formatif' => $rata_formatif,
            'nilai_akhir' => $nilai_akhir,
            'predikat' => $predikat,
            'deskripsi_capaian' => $deskripsi_capaian,
            'jumlah_tp_dinilai' => $jumlah_tp_dinilai,
            'jumlah_tp_tercapai' => $jumlah_tp_tercapai,
            'persentase_ketercapaian' => $persentase_ketercapaian,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        // Insert or update
        $existing = $this->ci->db
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('id_kelas', $idKelas)
            ->where('id_mapel', $idMapel)
            ->where('id_siswa', $idSiswa)
            ->get('rm_legger_nilai')
            ->row();

        if ($existing) {
            $this->ci->db
                ->where('id', $existing->id)
                ->update('rm_legger_nilai', $data);
        } else {
            $this->ci->db->insert('rm_legger_nilai', $data);
        }

        return true;
    }

    /**
     * Calculate predikat based on nilai_akhir
     * Kurikulum Merdeka standard:
     * - A: > 90
     * - B: 80 - 90
     * - C: 70 - 80
     * - D: < 70
     * 
     * @param float|null $nilaiAkhir
     * @return string|null Predikat (A/B/C/D)
     */
    private function calculatePredikat(?float $nilaiAkhir): ?string
    {
        if ($nilaiAkhir === null) {
            return null;
        }

        if ($nilaiAkhir > 90) {
            return 'A';
        } elseif ($nilaiAkhir >= 80) {
            return 'B';
        } elseif ($nilaiAkhir >= 70) {
            return 'C';
        } else {
            return 'D';
        }
    }

    /**
     * Generate deskripsi capaian narrative
     * 
     * @param string|null $predikat
     * @param float $persentase
     * @param int $tercapai
     * @param int $total
     * @return string Narasi capaian
     */
    private function generateDeskripsiCapaian(
        ?string $predikat,
        float $persentase,
        int $tercapai,
        int $total
    ): string {
        if ($predikat === null || $total === 0) {
            return 'Belum ada penilaian';
        }

        $templates = [
            'A' => 'Menunjukkan penguasaan sangat baik dengan mencapai %d dari %d tujuan pembelajaran (%.1f%%). Peserta didik mampu menguasai seluruh kompetensi dengan sangat baik.',
            'B' => 'Menunjukkan penguasaan baik dengan mencapai %d dari %d tujuan pembelajaran (%.1f%%). Peserta didik mampu menguasai kompetensi sesuai target.',
            'C' => 'Menunjukkan penguasaan cukup dengan mencapai %d dari %d tujuan pembelajaran (%.1f%%). Peserta didik perlu penguatan pada beberapa kompetensi.',
            'D' => 'Perlu bimbingan intensif. Mencapai %d dari %d tujuan pembelajaran (%.1f%%). Peserta didik memerlukan pendampingan lebih lanjut.'
        ];

        $template = $templates[$predikat] ?? $templates['C'];
        return sprintf($template, $tercapai, $total, $persentase);
    }

    /**
     * Get Legger grid for class and mapel
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idKelas
     * @param int $idMapel
     * @return array List of legger records
     */
    public function getLeggerGrid(int $idTp, int $idSmt, int $idKelas, int $idMapel): array
    {
        return $this->ci->db
            ->select('
                lg.*,
                s.nama as nama_siswa,
                s.nis,
                s.nisn
            ')
            ->from('rm_legger_nilai lg')
            ->join('master_siswa s', 's.id_siswa = lg.id_siswa')
            ->where('lg.id_tp', $idTp)
            ->where('lg.id_smt', $idSmt)
            ->where('lg.id_kelas', $idKelas)
            ->where('lg.id_mapel', $idMapel)
            ->order_by('s.nama', 'ASC')
            ->get()
            ->result();
    }

    /**
     * Get Legger for specific student
     * 
     * @param int $idTp
     * @param int $idSmt
     * @param int $idSiswa
     * @return array List of legger records for all mapel
     */
    public function getLeggerBySiswa(int $idTp, int $idSmt, int $idSiswa): array
    {
        return $this->ci->db
            ->select('
                lg.*,
                mm.nama_mapel,
                mm.kode as kode_mapel
            ')
            ->from('rm_legger_nilai lg')
            ->join('master_mapel mm', 'mm.id_mapel = lg.id_mapel')
            ->where('lg.id_tp', $idTp)
            ->where('lg.id_smt', $idSmt)
            ->where('lg.id_siswa', $idSiswa)
            ->order_by('mm.nama_mapel', 'ASC')
            ->get()
            ->result();
    }
}
