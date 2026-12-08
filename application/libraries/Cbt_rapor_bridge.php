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
        if (!$this->ci->db->field_exists('id_rm_tp', 'cbt_bank_soal') || !isset($bank->id_rm_tp) || (int)$bank->id_rm_tp <= 0) {
            // Not an error - just means this bank wasn't linked to TP
            log_message('info', "CBT bank {$bank->id_bank} tidak memiliki mapping ke TP. Auto-transfer dilewati.");
            return ['transferred' => 0, 'jadwal_id' => $scheduleId, 'skipped' => true, 'reason' => 'no_tp_mapping'];
        }

        $tpId = (int)$bank->id_rm_tp;

        // 3. Verify TP exists in Rapor Merdeka
        $tp = $this->ci->db->get_where('rm_tp', ['id' => $tpId])->row();
        
        if (!$tp) {
            throw new Exception("TP tidak ditemukan di Rapor Merdeka: id_rm_tp = {$tpId}");
        }
        
        // 4. Determine if formatif or sumatif based on cbt_jenis
        $jenis = $this->ci->db->get_where('cbt_jenis', ['id_jenis' => $schedule->id_jenis])->row();
        $isFormatif = $jenis && (stripos((string)$jenis->kode_jenis, 'formatif') !== false || stripos((string)$jenis->nama_jenis, 'formatif') !== false);
        
        // 5. Load all scores from cbt_rekap_nilai
        $scores = $this->ci->db->where('id_jadwal', $scheduleId)->get('cbt_rekap_nilai')->result();
        
        if (!$scores) {
            log_message('info', "Tidak ada nilai untuk jadwal {$scheduleId}. Transfer dilewati.");
            return ['transferred' => 0, 'jadwal_id' => $scheduleId, 'skipped' => true, 'reason' => 'no_scores'];
        }

        $setting = $this->ci->db->get_where('rapor_admin_setting', [
            'id_tp' => (int)$schedule->id_tp,
            'id_smt' => (int)$schedule->id_smt,
        ])->row();
        $bobotSumatif = $setting ? (int)($setting->bobot_km_sumatif ?? 60) : 60;
        $bobotSas = $setting ? (int)($setting->bobot_km_sas ?? 40) : 40;
        $hasRemedialTable = $this->ci->db->table_exists('remedial_siswa');
        $hasNilaiAkhirTable = $this->ci->db->table_exists('rm_nilai_akhir');
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        
        $transferred = 0;
        
        foreach ($scores as $score) {
            // 6. Calculate final score (pg_nilai + essai_nilai weighted)
            $nilai_pg = (float)($score->nilai_pg ?? 0);
            $nilai_esai = (float)($score->nilai_esai ?? 0);
            $bobot_pg = (int)($score->bobot_pg ?? $bank->bobot_pg ?? 100);
            $bobot_esai = (int)($score->bobot_esai ?? $bank->bobot_esai ?? 0);
            
            // Weighted average
            $finalScore = 0.0;
            if ($bobot_pg > 0 && $bobot_esai > 0) {
                $finalScore = ($nilai_pg * $bobot_pg / 100) + ($nilai_esai * $bobot_esai / 100);
            } elseif ($bobot_pg > 0) {
                $finalScore = $nilai_pg;
            } elseif ($bobot_esai > 0) {
                $finalScore = $nilai_esai;
            }
            $finalScore = round(max(0, min(100, $finalScore)), 2);

            $studentId = (int)$score->id_siswa;
            $classId = (int)$score->id_kelas;
            $mapelId = (int)$bank->bank_mapel_id;
            $tpPeriod = (int)$schedule->id_tp;
            $smtPeriod = (int)$schedule->id_smt;
            
            // 7. Check if rm_nilai_tp record exists for this student+TP
            $tpWhere = [
                'id_tp' => $tpPeriod,
                'id_smt' => $smtPeriod,
                'id_siswa' => $studentId,
                'id_rm_tp' => $tpId,
            ];
            $existing = $this->ci->db->where($tpWhere)->get('rm_nilai_tp')->row();
            
            // 8. Prepare data for insert/update
            $data = [
                'id_tp' => $tpPeriod,
                'id_smt' => $smtPeriod,
                'id_kelas' => $classId,
                'id_mapel' => $mapelId,
                'id_siswa' => $studentId,
                'id_rm_tp' => $tpId,
                'updated_at' => $now,
            ];
            
            // Set nilai_formatif or nilai_sumatif based on exam type
            if ($isFormatif) {
                $data['nilai_formatif'] = $finalScore;
            } else {
                $data['nilai_sumatif'] = $finalScore;
            }
            
            // 9. Check KKTP threshold
            $kktp_nilai = (float)($tp->kktp_nilai ?? 75); // Default KKTP 75 if not set
            $statusKktp = ($finalScore >= $kktp_nilai) ? 'tercapai' : 'perlu_bimbingan';
            $data['status_kktp'] = $statusKktp;
            
            // 10. Insert or update rm_nilai_tp
            if ($existing) {
                $this->ci->db->where('id', $existing->id)->update('rm_nilai_tp', $data);
            } else {
                $this->ci->db->insert('rm_nilai_tp', $data);
            }

            // 11. Idempotent remedial_siswa handling (uniq_remedial: id_tp, id_smt, id_siswa, id_rm_tp)
            if ($hasRemedialTable) {
                $existingRemedial = $this->ci->db->where($tpWhere)->get('remedial_siswa')->row();
                if ($statusKktp === 'perlu_bimbingan') {
                    if (!$existingRemedial) {
                        $this->ci->db->insert('remedial_siswa', array_merge($tpWhere, [
                            'id_kelas' => $classId,
                            'id_mapel' => $mapelId,
                            'nilai_sebelum' => $finalScore,
                            'status' => 'menunggu',
                            'created_by' => ((int)($bank->bank_guru_id ?? 0)) ?: null,
                        ]));
                    } elseif ($existingRemedial->status === 'menunggu') {
                        $this->ci->db->where('id', $existingRemedial->id)->update('remedial_siswa', [
                            'id_kelas' => $classId,
                            'id_mapel' => $mapelId,
                            'nilai_sebelum' => $finalScore,
                            'updated_at' => $now,
                        ]);
                    }
                } elseif ($statusKktp === 'tercapai' && $existingRemedial && $existingRemedial->status === 'menunggu') {
                    $this->ci->db->where('id', $existingRemedial->id)->update('remedial_siswa', [
                        'status' => 'selesai',
                        'nilai_sesudah' => $finalScore,
                        'tanggal_remedial' => $today,
                        'updated_at' => $now,
                    ]);
                }
            }

            // 12. Recalculate & upsert rm_nilai_akhir so Rapor & Leger reflect CBT score
            if ($hasNilaiAkhirTable) {
                $this->recalculateNilaiAkhir($tpPeriod, $smtPeriod, $classId, $mapelId, $studentId, $bobotSumatif, $bobotSas, $now);
            }
            
            $transferred++;
        }
        
        log_message('info', "CBT→Rapor auto-transfer: {$transferred} students for jadwal {$scheduleId} to TP {$tpId}");
        
        return [
            'transferred' => $transferred,
            'jadwal_id' => $scheduleId,
            'id_rm_tp' => $tpId,
            'is_formatif' => $isFormatif,
            'skipped' => false
        ];
    }

    /**
     * Recalculate and upsert rm_nilai_akhir for a student+mapel in a period
     */
    protected function recalculateNilaiAkhir(
        int $idTp,
        int $idSmt,
        int $idKelas,
        int $idMapel,
        int $idSiswa,
        int $bobotSumatif,
        int $bobotSas,
        string $now
    ): void {
        $tpScores = $this->ci->db->select('n.nilai_formatif, n.nilai_sumatif, t.deskripsi_tp, t.kktp_nilai')
            ->from('rm_nilai_tp n')
            ->join('rm_tp t', 't.id = n.id_rm_tp', 'left')
            ->where([
                'n.id_tp' => $idTp,
                'n.id_smt' => $idSmt,
                'n.id_mapel' => $idMapel,
                'n.id_siswa' => $idSiswa,
            ])->get()->result();

        $sumScores = [];
        $fmtScores = [];
        $highest = null;
        $lowest = null;
        $below = [];

        foreach ($tpScores as $row) {
            $desc = trim(strip_tags((string)($row->deskripsi_tp ?? '')));
            $kktp = (float)($row->kktp_nilai ?? 75);
            if ($row->nilai_sumatif !== null && $row->nilai_sumatif !== '') {
                $val = (float)$row->nilai_sumatif;
                $sumScores[] = $val;
                if ($desc !== '') {
                    if ($highest === null || $val > $highest['nilai']) {
                        $highest = ['nilai' => $val, 'desc' => $desc];
                    }
                    if ($lowest === null || $val < $lowest['nilai']) {
                        $lowest = ['nilai' => $val, 'desc' => $desc];
                    }
                    if ($val < $kktp) {
                        $below[] = $desc;
                    }
                }
            }
            if ($row->nilai_formatif !== null && $row->nilai_formatif !== '') {
                $fmtScores[] = (float)$row->nilai_formatif;
            }
        }

        $avgSum = $sumScores ? round(array_sum($sumScores) / count($sumScores), 2) : null;
        $avgFmt = $fmtScores ? round(array_sum($fmtScores) / count($fmtScores), 2) : null;
        $base = $avgSum ?? $avgFmt;

        $finalWhere = [
            'id_tp' => $idTp,
            'id_smt' => $idSmt,
            'id_mapel' => $idMapel,
            'id_siswa' => $idSiswa,
        ];
        $existingAkhir = $this->ci->db->get_where('rm_nilai_akhir', $finalWhere)->row();
        $sas = ($existingAkhir && $existingAkhir->nilai_sas !== null && $existingAkhir->nilai_sas !== '')
            ? (float)$existingAkhir->nilai_sas
            : null;

        $finalAkhir = null;
        if ($base !== null && $sas !== null) {
            $finalAkhir = round(($base * $bobotSumatif + $sas * $bobotSas) / 100, 2);
        } elseif ($base !== null) {
            $finalAkhir = $base;
        } elseif ($sas !== null) {
            $finalAkhir = $sas;
        }

        if ($finalAkhir === null) {
            return;
        }

        $descHigh = $highest
            ? 'Menunjukkan penguasaan yang sangat baik dalam ' . lcfirst(rtrim($highest['desc'], '.')) . '.'
            : ($existingAkhir && !empty($existingAkhir->deskripsi_tertinggi)
                ? (string)$existingAkhir->deskripsi_tertinggi
                : 'Menunjukkan penguasaan kompetensi dengan baik pada seluruh lingkup materi.');
        $descLow = $below
            ? 'Perlu bimbingan lebih lanjut dalam ' . lcfirst(implode('; ', array_slice($below, 0, 2))) . '.'
            : ($lowest && $highest && $lowest['desc'] !== $highest['desc']
                ? 'Perlu penguatan lebih lanjut dalam ' . lcfirst(rtrim($lowest['desc'], '.')) . '.'
                : ($existingAkhir && !empty($existingAkhir->deskripsi_bimbingan)
                    ? (string)$existingAkhir->deskripsi_bimbingan
                    : 'Pertahankan konsistensi belajar dan lanjutkan ke materi pengayaan.'));

        $payload = [
            'id_kelas' => $idKelas,
            'nilai_sumatif_lingkup' => $avgSum,
            'nilai_sas' => $sas,
            'nilai_akhir' => $finalAkhir,
            'deskripsi_tertinggi' => $descHigh,
            'deskripsi_bimbingan' => $descLow,
            'updated_at' => $now,
        ];

        if ($existingAkhir) {
            $this->ci->db->where('id', $existingAkhir->id)->update('rm_nilai_akhir', $payload);
        } else {
            $this->ci->db->insert('rm_nilai_akhir', array_merge($finalWhere, $payload));
        }
    }
    
    /**
     * Get list of TPs for dropdown in CBT Bank Soal form
     * 
     * @param int $id_tp Tahun Pelajaran
     * @param int $id_smt Semester
     * @param int $id_mapel Mata Pelajaran (0 = semua mapel)
     * @return array List of TP objects
     */
    public function getTpOptions(int $id_tp, int $id_smt, int $id_mapel = 0): array
    {
        if (!$this->ci->db->table_exists('rm_tp')) {
            return [];
        }

        $hasAtpLink = $this->ci->db->table_exists('kurikulum_perangkat_ajar')
            && $this->ci->db->field_exists('id_perangkat_atp', 'rm_tp');

        $select = 't.id, t.id_mapel, t.tingkat, t.fase, t.kode_tp, t.deskripsi_tp, t.kktp_nilai';
        $select .= $hasAtpLink ? ', p.judul AS judul_atp' : ', NULL AS judul_atp';

        $this->ci->db->select($select, false);
        $this->ci->db->from('rm_tp t');
        if ($hasAtpLink) {
            $this->ci->db->join('kurikulum_perangkat_ajar p', 'p.id = t.id_perangkat_atp', 'left');
        }
        $this->ci->db->where('t.id_tp', $id_tp);
        $this->ci->db->where('t.id_smt', $id_smt);
        if ($id_mapel > 0) {
            $this->ci->db->where('t.id_mapel', $id_mapel);
        }
        $this->ci->db->order_by('t.tingkat', 'ASC');
        $this->ci->db->order_by('t.urutan', 'ASC');
        $this->ci->db->order_by('t.kode_tp', 'ASC');
        
        return $this->ci->db->get()->result();
    }
}
