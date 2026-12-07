<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * CBT Rapor Bridge Service
 * Handles automatic transfer of CBT finalized scores to Rapor Merdeka (rm_nilai_tp)
 * 
 * @package NOS
 * @category Integration
 * @version 1.0
 */
class Cbt_rapor_bridge
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->database();
    }

    /**
     * Transfer CBT scores to Rapor Merdeka rm_nilai_tp table
     * 
     * @param int $scheduleId CBT jadwal ID
     * @return array Transfer result with count
     * @throws Exception if bank has no TP mapping or other errors
     */
    public function transferScoresToRapor(int $scheduleId): array
    {
        // 1. Load schedule + bank
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        
        if (!$schedule) {
            throw new Exception('Jadwal CBT tidak ditemukan: ' . $scheduleId);
        }
        
        $bank = $this->ci->db->get_where('cbt_bank_soal', ['id_bank' => $schedule->id_bank])->row();
        
        if (!$bank) {
            throw new Exception('Bank soal tidak ditemukan untuk jadwal: ' . $scheduleId);
        }
        
        // 2. Check if bank has TP mapping (column may not exist yet)
        if (!isset($bank->id_rm_tp) || !$bank->id_rm_tp) {
            // Not an error - just means this bank wasn't linked to TP
            log_message('info', "CBT bank {$bank->id_bank} tidak memiliki mapping ke TP. Auto-transfer dilewati.");
            return ['transferred' => 0, 'jadwal_id' => $scheduleId, 'skipped' => true, 'reason' => 'no_tp_mapping'];
        }
        
        // 3. Verify TP exists in Rapor Merdeka
        $tp = $this->ci->db->get_where('rm_tp', ['id' => $bank->id_rm_tp])->row();
        
        if (!$tp) {
            throw new Exception("TP tidak ditemukan di Rapor Merdeka: id_rm_tp = {$bank->id_rm_tp}");
        }
        
        // 4. Determine if formatif or sumatif based on cbt_jenis
        $jenis = $this->ci->db->get_where('cbt_jenis', ['id_jenis' => $schedule->id_jenis])->row();
        $isFormatif = $jenis && (stripos($jenis->kode_jenis, 'formatif') !== false || stripos($jenis->nama_jenis, 'formatif') !== false);
        
        // 5. Load all scores from cbt_rekap_nilai
        $scores = $this->ci->db->where('id_jadwal', $scheduleId)->get('cbt_rekap_nilai')->result();
        
        if (!$scores) {
            log_message('info', "Tidak ada nilai untuk jadwal {$scheduleId}. Transfer dilewati.");
            return ['transferred' => 0, 'jadwal_id' => $scheduleId, 'skipped' => true, 'reason' => 'no_scores'];
        }
        
        $transferred = 0;
        
        foreach ($scores as $score) {
            // 6. Calculate final score (pg_nilai + essai_nilai weighted)
            $nilai_pg = (float)($score->nilai_pg ?? 0);
            $nilai_esai = (float)($score->nilai_esai ?? 0);
            $bobot_pg = (int)($score->bobot_pg ?? $bank->bobot_pg ?? 100);
            $bobot_esai = (int)($score->bobot_esai ?? $bank->bobot_esai ?? 0);
            
            // Weighted average
            $finalScore = 0;
            if ($bobot_pg > 0 && $bobot_esai > 0) {
                $finalScore = ($nilai_pg * $bobot_pg / 100) + ($nilai_esai * $bobot_esai / 100);
            } elseif ($bobot_pg > 0) {
                $finalScore = $nilai_pg;
            } elseif ($bobot_esai > 0) {
                $finalScore = $nilai_esai;
            }
            
            // 7. Check if rm_nilai_tp record exists for this student+TP
            $existing = $this->ci->db->where([
                'id_tp' => $schedule->id_tp,
                'id_smt' => $schedule->id_smt,
                'id_siswa' => $score->id_siswa,
                'id_rm_tp' => $bank->id_rm_tp
            ])->get('rm_nilai_tp')->row();
            
            // 8. Prepare data for insert/update
            $data = [
                'id_tp' => $schedule->id_tp,
                'id_smt' => $schedule->id_smt,
                'id_kelas' => $score->id_kelas,
                'id_mapel' => $bank->bank_mapel_id,
                'id_siswa' => $score->id_siswa,
                'id_rm_tp' => $bank->id_rm_tp,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Set nilai_formatif or nilai_sumatif based on exam type
            if ($isFormatif) {
                $data['nilai_formatif'] = $finalScore;
            } else {
                $data['nilai_sumatif'] = $finalScore;
            }
            
            // 9. Check KKTP threshold
            $kktp_nilai = (float)($tp->kktp_nilai ?? 75); // Default KKTP 75 if not set
            $data['status_kktp'] = ($finalScore >= $kktp_nilai) ? 'tercapai' : 'perlu_bimbingan';
            
            // 10. Insert or update
            if ($existing) {
                // Update existing record
                $this->ci->db->where('id', $existing->id)->update('rm_nilai_tp', $data);
            } else {
                // Insert new record
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->ci->db->insert('rm_nilai_tp', $data);
            }
            
            $transferred++;
        }
        
        log_message('info', "CBT→Rapor auto-transfer: {$transferred} students for jadwal {$scheduleId} to TP {$bank->id_rm_tp}");
        
        return [
            'transferred' => $transferred,
            'jadwal_id' => $scheduleId,
            'id_rm_tp' => $bank->id_rm_tp,
            'is_formatif' => $isFormatif,
            'skipped' => false
        ];
    }
    
    /**
     * Get list of TPs for dropdown in CBT Bank Soal form
     * 
     * @param int $id_tp Tahun Pelajaran
     * @param int $id_smt Semester
     * @param int $id_mapel Mata Pelajaran
     * @return array List of TP objects
     */
    public function getTpOptions(int $id_tp, int $id_smt, int $id_mapel): array
    {
        $this->ci->db->select('rm_tp.*, rm_cp.kode_cp, rm_cp.deskripsi_cp');
        $this->ci->db->from('rm_tp');
        $this->ci->db->join('rm_cp', 'rm_cp.id = rm_tp.id_rm_cp', 'left');
        $this->ci->db->where('rm_tp.id_tp', $id_tp);
        $this->ci->db->where('rm_tp.id_smt', $id_smt);
        $this->ci->db->where('rm_tp.id_mapel', $id_mapel);
        $this->ci->db->order_by('rm_tp.kode_tp', 'ASC');
        
        return $this->ci->db->get()->result();
    }
}
