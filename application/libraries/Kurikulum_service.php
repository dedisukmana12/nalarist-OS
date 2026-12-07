<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kurikulum_service
 * Business logic layer untuk Kurikulum Merdeka
 * Provides validation, consistency checks, and cross-module integration
 */
class Kurikulum_service
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->database();
        $this->ci->load->model('Kurikulum_model');
    }

    /**
     * Validate Perangkat Ajar consistency
     * Enforces: PROTA/PROSEM must reference an approved ATP
     * 
     * @param string $jenis - Type: 'atp', 'prota', 'prosem', 'modul_ajar', 'kktp'
     * @param int $idMapel - Mata pelajaran ID
     * @param string $tingkat - Grade level
     * @param int|null $idAtpRujukan - Referenced ATP ID
     * @param int $idTp - Tahun pelajaran ID (for school_id isolation)
     * @return array ['valid' => bool, 'error' => string|null, 'atp' => object|null]
     */
    public function validatePerangkatAjarConsistency(
        string $jenis, 
        int $idMapel, 
        string $tingkat, 
        ?int $idAtpRujukan,
        int $idTp
    ): array {
        // ATP, Modul Ajar, KKTP: no ATP rujukan required
        if (!in_array($jenis, ['prota', 'prosem'])) {
            return ['valid' => true, 'error' => null, 'atp' => null];
        }

        // PROTA/PROSEM: ATP rujukan REQUIRED
        if ($idAtpRujukan === null || $idAtpRujukan <= 0) {
            return [
                'valid' => false,
                'error' => ucfirst($jenis) . ' harus merujuk ke dokumen ATP yang sudah disahkan',
                'atp' => null
            ];
        }

        // Check if kurikulum_perangkat_ajar table exists
        if (!$this->ci->db->table_exists('kurikulum_perangkat_ajar')) {
            return [
                'valid' => false,
                'error' => 'Tabel kurikulum_perangkat_ajar tidak ditemukan',
                'atp' => null
            ];
        }

        // Fetch referenced ATP
        $atp = $this->ci->db
            ->where('id', $idAtpRujukan)
            ->where('jenis', 'atp')
            ->where('id_tp', $idTp) // Multi-tenant isolation via FK
            ->get('kurikulum_perangkat_ajar')
            ->row();

        if (!$atp) {
            return [
                'valid' => false,
                'error' => 'ATP rujukan tidak ditemukan (ID: ' . $idAtpRujukan . ')',
                'atp' => null
            ];
        }

        // Validate ATP belongs to same mapel
        if ((int)$atp->id_mapel !== $idMapel) {
            return [
                'valid' => false,
                'error' => 'ATP rujukan harus untuk mata pelajaran yang sama',
                'atp' => $atp
            ];
        }

        // Validate ATP is for same tingkat
        if ($atp->tingkat !== $tingkat) {
            return [
                'valid' => false,
                'error' => 'ATP rujukan harus untuk tingkat yang sama (' . $tingkat . ')',
                'atp' => $atp
            ];
        }

        // Validate ATP is approved (status='disahkan')
        if ($atp->status_verifikasi !== 'disahkan') {
            return [
                'valid' => false,
                'error' => 'ATP rujukan harus sudah disahkan (status saat ini: ' . $atp->status_verifikasi . ')',
                'atp' => $atp
            ];
        }

        // All checks passed
        return ['valid' => true, 'error' => null, 'atp' => $atp];
    }

    /**
     * Get ATP options for dropdown (approved only)
     * 
     * @param int $idTp - Tahun pelajaran
     * @param int $idSmt - Semester
     * @param int $idMapel - Mata pelajaran
     * @param string $tingkat - Grade level
     * @return array List of ATP documents
     */
    public function getAtpOptions(int $idTp, int $idSmt, int $idMapel, string $tingkat): array
    {
        if (!$this->ci->db->table_exists('kurikulum_perangkat_ajar')) {
            return [];
        }

        $query = $this->ci->db
            ->select('id, kode_dokumen, judul_dokumen, fase, created_at')
            ->where('id_tp', $idTp)
            ->where('id_smt', $idSmt)
            ->where('id_mapel', $idMapel)
            ->where('tingkat', $tingkat)
            ->where('jenis', 'atp')
            ->where('status_verifikasi', 'disahkan')
            ->order_by('updated_at', 'DESC')
            ->get('kurikulum_perangkat_ajar');

        return $query->result();
    }

    /**
     * Get ATP metadata by ID
     * 
     * @param int $idAtp - ATP document ID
     * @param int $idTp - Tahun pelajaran (for multi-tenant isolation)
     * @return object|null ATP document
     */
    public function getAtpById(int $idAtp, int $idTp): ?object
    {
        if (!$this->ci->db->table_exists('kurikulum_perangkat_ajar')) {
            return null;
        }

        $query = $this->ci->db
            ->where('id', $idAtp)
            ->where('id_tp', $idTp) // Multi-tenant isolation
            ->where('jenis', 'atp')
            ->get('kurikulum_perangkat_ajar');

        return $query->row();
    }
}
