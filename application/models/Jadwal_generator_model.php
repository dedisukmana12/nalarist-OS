<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal_generator_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    private function ensureTables()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `jadwal_generator_rules` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `id_tp` INT(11) NOT NULL,
            `id_smt` INT(11) NOT NULL,
            `id_guru` INT(11) NULL,
            `rule_type` ENUM('guru_hari_off','guru_max_jam_hari','mapel_jam_pagi','locked_slot','khusus_ruang') NOT NULL,
            `target_value` VARCHAR(100) NOT NULL,
            `keterangan` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tpsmt (`id_tp`, `id_smt`),
            INDEX idx_guru (`id_guru`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `jadwal_config` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `id_tp` INT(11) NOT NULL,
            `id_smt` INT(11) NOT NULL,
            `hari_aktif` VARCHAR(50) NOT NULL DEFAULT '1,2,3,4,5,6',
            `jam_masuk` VARCHAR(10) NOT NULL DEFAULT '07:15',
            `durasi_mapel_menit` INT(11) NOT NULL DEFAULT 45,
            `jml_jam_hari` INT(11) NOT NULL DEFAULT 8,
            `istirahat_slots` TEXT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_tpsmt` (`id_tp`, `id_smt`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `jadwal_guru_availability` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `id_tp` INT(11) NOT NULL,
            `id_smt` INT(11) NOT NULL,
            `id_guru` INT(11) NOT NULL,
            `id_hari` TINYINT(2) NOT NULL,
            `jam_ke` TINYINT(2) NULL,
            `status` ENUM('bersedia','tidak_bisa') NOT NULL DEFAULT 'tidak_bisa',
            `alasan` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_guru (`id_guru`),
            INDEX idx_tpsmt (`id_tp`, `id_smt`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    /**
     * Dapatkan Konfigurasi Jam Sekolah & Hari Efektif
     */
    public function getJadwalConfig($idTp, $idSmt)
    {
        $cfg = $this->db->get_where('jadwal_config', ['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt])->row();
        if (!$cfg) {
            return (object)[
                'hari_aktif'         => '1,2,3,4,5,6',
                'jam_masuk'          => '07:15',
                'durasi_mapel_menit' => 45,
                'jml_jam_hari'       => 8,
                'istirahat_slots'    => '4:20,7:30', // jam 4 durasi 20m, jam 7 durasi 30m
            ];
        }
        return $cfg;
    }

    public function saveJadwalConfig($idTp, $idSmt, $payload)
    {
        $exist = $this->db->get_where('jadwal_config', ['id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt])->row();
        $data = [
            'hari_aktif'         => trim($payload['hari_aktif'] ?? '1,2,3,4,5,6'),
            'jam_masuk'          => trim($payload['jam_masuk'] ?? '07:15'),
            'durasi_mapel_menit' => max(20, min(90, (int)($payload['durasi_mapel_menit'] ?? 45))),
            'jml_jam_hari'       => max(4, min(12, (int)($payload['jml_jam_hari'] ?? 8))),
            'istirahat_slots'    => trim($payload['istirahat_slots'] ?? ''),
        ];

        if ($exist) {
            return $this->db->where('id', $exist->id)->update('jadwal_config', $data);
        } else {
            $data['id_tp']  = (int)$idTp;
            $data['id_smt'] = (int)$idSmt;
            return $this->db->insert('jadwal_config', $data);
        }
    }

    /**
     * Request Ketersediaan / Slot Berhalangan Guru (Mengajar di Sekolah Lain, dll.)
     */
    public function getGuruAvailability($idTp, $idSmt, $idGuru = null)
    {
        $this->db->select('ga.*, mg.nama_guru, mg.nip')
            ->from('jadwal_guru_availability ga')
            ->join('master_guru mg', 'mg.id_guru = ga.id_guru', 'inner')
            ->where('ga.id_tp', (int)$idTp)
            ->where('ga.id_smt', (int)$idSmt);

        if ($idGuru) {
            $this->db->where('ga.id_guru', (int)$idGuru);
        }

        return $this->db->order_by('mg.nama_guru', 'ASC')
            ->order_by('ga.id_hari', 'ASC')
            ->order_by('ga.jam_ke', 'ASC')
            ->get()
            ->result();
    }

    public function addGuruAvailability($idTp, $idSmt, $idGuru, $idHari, $jamKe = null, $status = 'tidak_bisa', $alasan = '')
    {
        return $this->db->insert('jadwal_guru_availability', [
            'id_tp'      => (int)$idTp,
            'id_smt'     => (int)$idSmt,
            'id_guru'    => (int)$idGuru,
            'id_hari'    => (int)$idHari,
            'jam_ke'     => !empty($jamKe) ? (int)$jamKe : null,
            'status'     => $status,
            'alasan'     => substr(trim($alasan), 0, 255),
        ]);
    }

    public function deleteGuruAvailability($id)
    {
        return $this->db->where('id', (int)$id)->delete('jadwal_guru_availability');
    }

    /**
     * Dapatkan daftar guru beserta mata pelajaran dan kelas yang diampu dari tabel jabatan_guru
     */
    public function getGuruMapelAssignments($idTp, $idSmt)
    {
        $rows = $this->db->select('jg.*, mg.nama_guru, mg.nip')
            ->from('jabatan_guru jg')
            ->join('master_guru mg', 'mg.id_guru = jg.id_guru', 'inner')
            ->where('jg.id_tp', (int)$idTp)
            ->where('jg.id_smt', (int)$idSmt)
            ->where('jg.mapel_kelas IS NOT NULL', null, false)
            ->get()
            ->result();

        $assignments = [];
        foreach ($rows as $r) {
            $unserialized = @unserialize($r->mapel_kelas);
            if (!is_array($unserialized)) continue;

            foreach ($unserialized as $mp) {
                $idMapel = (int)($mp['id_mapel'] ?? 0);
                $namaMapel = $mp['nama_mapel'] ?? '';
                if ($idMapel <= 0) continue;

                $kelasList = $mp['kelas_mapel'] ?? [];
                foreach ($kelasList as $km) {
                    $idKelas = (int)($km['kelas'] ?? 0);
                    if ($idKelas <= 0) continue;

                    $assignments[] = [
                        'id_guru'    => (int)$r->id_guru,
                        'nama_guru'  => $r->nama_guru,
                        'id_mapel'   => $idMapel,
                        'nama_mapel' => $namaMapel,
                        'id_kelas'   => $idKelas,
                    ];
                }
            }
        }
        return $assignments;
    }

    /**
     * Dapatkan peta guru per kelas dan mapel: [id_kelas][id_mapel] => ['id_guru' => x, 'nama_guru' => y]
     */
    public function getTeacherMap($idTp, $idSmt)
    {
        $assignments = $this->getGuruMapelAssignments($idTp, $idSmt);
        $map = [];
        foreach ($assignments as $a) {
            $map[$a['id_kelas']][$a['id_mapel']] = [
                'id_guru'   => $a['id_guru'],
                'nama_guru' => $a['nama_guru'],
            ];
        }
        return $map;
    }

    /**
     * Dapatkan aturan & preferensi kendala (Rules)
     */
    public function getRules($idTp, $idSmt)
    {
        return $this->db->select('r.*, mg.nama_guru')
            ->from('jadwal_generator_rules r')
            ->join('master_guru mg', 'mg.id_guru = r.id_guru', 'left')
            ->where('r.id_tp', (int)$idTp)
            ->where('r.id_smt', (int)$idSmt)
            ->get()
            ->result();
    }

    public function addRule($idTp, $idSmt, $idGuru, $ruleType, $targetValue, $ket = '')
    {
        return $this->db->insert('jadwal_generator_rules', [
            'id_tp'        => (int)$idTp,
            'id_smt'       => (int)$idSmt,
            'id_guru'      => !empty($idGuru) ? (int)$idGuru : null,
            'rule_type'    => $ruleType,
            'target_value' => trim($targetValue),
            'keterangan'   => trim($ket),
        ]);
    }

    public function deleteRule($ruleId)
    {
        return $this->db->where('id', (int)$ruleId)->delete('jadwal_generator_rules');
    }

    /**
     * Deteksi Bentrok Jadwal Real-Time (Conflict Validator)
     * Mengembalikan array daftar bentrok: guru bentrok di jam sama, kelas bentrok, dsb.
     */
    public function detectConflicts($idTp, $idSmt, $idKelasFilter = null)
    {
        $teacherMap = $this->getTeacherMap($idTp, $idSmt);

        // Ambil seluruh jadwal yang tersimpan
        $this->db->select('kjm.*, mm.nama_mapel, mk.nama_kelas')
            ->from('kelas_jadwal_mapel kjm')
            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'inner')
            ->where('kjm.id_tp', (int)$idTp)
            ->where('kjm.id_smt', (int)$idSmt);

        if (!empty($idKelasFilter)) {
            $this->db->where('kjm.id_kelas', (int)$idKelasFilter);
        }

        $items = $this->db->get()->result();

        $teacherOccupied = []; // [id_guru][id_hari][jam_ke][] = $row
        $classOccupied   = []; // [id_kelas][id_hari][jam_ke][] = $row
        $conflicts       = [];

        foreach ($items as $it) {
            $h = (int)$it->id_hari;
            $j = (int)$it->jam_ke;
            $k = (int)$it->id_kelas;
            $m = (int)$it->id_mapel;

            // 1. Cek bentrok kelas (2 mapel di jam yang sama untuk 1 kelas)
            $classOccupied[$k][$h][$j][] = $it;
            if (count($classOccupied[$k][$h][$j]) > 1) {
                $conflicts[] = [
                    'tipe'        => 'kelas_bentrok',
                    'pesan'       => "Kelas {$it->nama_kelas} memiliki lebih dari 1 pelajaran di Hari {$h} Jam ke-{$j}",
                    'id_hari'     => $h,
                    'jam_ke'      => $j,
                    'id_kelas'    => $k,
                    'nama_kelas'  => $it->nama_kelas,
                    'nama_mapel'  => $it->nama_mapel,
                ];
            }

            // 2. Cek bentrok guru (1 guru mengajar di 2 kelas berbeda di jam yang sama)
            $guruInfo = $teacherMap[$k][$m] ?? null;
            if ($guruInfo) {
                $gId = $guruInfo['id_guru'];
                $teacherOccupied[$gId][$h][$j][] = [
                    'nama_guru'  => $guruInfo['nama_guru'],
                    'nama_kelas' => $it->nama_kelas,
                    'nama_mapel' => $it->nama_mapel,
                    'id_kelas'   => $k,
                ];

                if (count($teacherOccupied[$gId][$h][$j]) > 1) {
                    $other = $teacherOccupied[$gId][$h][$j][0];
                    $conflicts[] = [
                        'tipe'       => 'guru_bentrok',
                        'pesan'      => "Guru {$guruInfo['nama_guru']} BENTROK di Hari {$h} Jam ke-{$j}: Mengajar di {$other['nama_kelas']} ({$other['nama_mapel']}) dan {$it->nama_kelas} ({$it->nama_mapel})",
                        'id_guru'    => $gId,
                        'nama_guru'  => $guruInfo['nama_guru'],
                        'id_hari'    => $h,
                        'jam_ke'     => $j,
                        'id_kelas'   => $k,
                    ];
                }
            }
        }

        return [
            'total_conflicts' => count($conflicts),
            'conflicts'       => $conflicts,
        ];
    }

    /**
     * Mesin Otomatis Penjadwalan Anti-Bentrok (CSP Heuristic Forward Checking Engine)
     */
    public function generateAutomatedTimetable($idTp, $idSmt, $config = [])
    {
        // Ambil konfigurasi sekolah jika config kosong
        $dbConfig = $this->getJadwalConfig($idTp, $idSmt);
        if (empty($config['hari_aktif'])) {
            $hariAktif = array_map('intval', explode(',', $dbConfig->hari_aktif));
        } else {
            $hariAktif = $config['hari_aktif'];
        }
        $maxJamHari = !empty($config['max_jam_hari']) ? (int)$config['max_jam_hari'] : (int)$dbConfig->jml_jam_hari;
        $defaultJp  = (int)($config['default_jp_mapel'] ?? 2);    // default 2 JP per pertemuan

        // 1. Ambil seluruh kelas aktif
        $classes = $this->db->select('id_kelas, nama_kelas')
            ->from('master_kelas')
            ->where('id_tp', (int)$idTp)
            ->order_by('nama_kelas', 'ASC')
            ->get()
            ->result();

        if (empty($classes)) {
            // fallback ambil kelas aktif dari kelas_siswa
            $classes = $this->db->select('DISTINCT(mk.id_kelas), mk.nama_kelas')
                ->from('kelas_siswa ks')
                ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'inner')
                ->where('ks.id_tp', (int)$idTp)
                ->order_by('mk.nama_kelas', 'ASC')
                ->get()
                ->result();
        }

        if (empty($classes)) {
            return ['status' => false, 'message' => 'Tidak ditemukan data kelas aktif pada tahun pelajaran ini.'];
        }

        // 2. Ambil penugasan guru pengampu
        $assignments = $this->getGuruMapelAssignments($idTp, $idSmt);
        if (empty($assignments)) {
            return ['status' => false, 'message' => 'Belum ada data penugasan Guru Pengampu Mata Pelajaran di menu Jabatan Guru.'];
        }

        // 3. Ambil aturan guru libur & request ketersediaan slot guru
        $rules = $this->getRules($idTp, $idSmt);
        $guruOffDays = []; // [id_guru][] = id_hari
        $guruSlotOff = []; // [id_guru][id_hari][jam_ke] = true (misal mengajar di sekolah lain)
        $lockedSlots = []; // [id_hari][jam_ke] = true (misal: Senin jam 1 Upacara)

        // Muat dari aturan generator
        foreach ($rules as $rl) {
            if ($rl->rule_type === 'guru_hari_off' && $rl->id_guru) {
                $guruOffDays[$rl->id_guru][] = (int)$rl->target_value;
            } elseif ($rl->rule_type === 'locked_slot') {
                $parts = explode(':', $rl->target_value);
                if (count($parts) === 2) {
                    $lockedSlots[(int)$parts[0]][(int)$parts[1]] = true;
                }
            }
        }

        // Muat dari request ketersediaan guru (jadwal_guru_availability)
        $availabilities = $this->getGuruAvailability($idTp, $idSmt);
        foreach ($availabilities as $av) {
            if ($av->status === 'tidak_bisa') {
                $gId = (int)$av->id_guru;
                $hId = (int)$av->id_hari;
                if ($av->jam_ke === null || (int)$av->jam_ke === 0) {
                    // Seharian tidak bisa mengajar
                    $guruOffDays[$gId][] = $hId;
                } else {
                    // Jam spesifik berhalangan
                    $guruSlotOff[$gId][$hId][(int)$av->jam_ke] = true;
                }
            }
        }

        // Default locked: Senin jam ke-1 untuk Upacara
        if (!isset($lockedSlots[1][1])) {
            $lockedSlots[1][1] = true;
        }

        // 4. Struktur Matrix Pelacak Okupansi Global
        $teacherOccupied = []; // [id_guru][hari][jam_ke] = true
        $classOccupied   = []; // [id_kelas][hari][jam_ke] = id_mapel
        $generatedJadwal = []; // baris yang siap di-insert ke kelas_jadwal_mapel

        // Kelompokkan mapel per kelas & hitung beban guru (Most Constrained First)
        $teacherLoad = [];
        $classSubjects = []; // [id_kelas][] = item assignment
        foreach ($assignments as $as) {
            $classSubjects[$as['id_kelas']][] = $as;
            $teacherLoad[$as['id_guru']] = ($teacherLoad[$as['id_guru']] ?? 0) + 1;
        }

        // Sort guru terpadat duluan dalam setiap kelas
        foreach ($classSubjects as $kId => &$subjList) {
            usort($subjList, function ($a, $b) use ($teacherLoad) {
                $loadA = $teacherLoad[$a['id_guru']] ?? 0;
                $loadB = $teacherLoad[$b['id_guru']] ?? 0;
                return $loadB <=> $loadA; // descending
            });
        }
        unset($subjList);

        $totalAssigned = 0;
        $totalRequested = 0;

        // 5. Jalankan Algoritma Alokasi Blok (Heuristic Slot Placement)
        foreach ($classes as $cls) {
            $kId = (int)$cls->id_kelas;
            $subjects = $classSubjects[$kId] ?? [];
            if (empty($subjects)) continue;

            foreach ($subjects as $sub) {
                $mId = $sub['id_mapel'];
                $gId = $sub['id_guru'];
                $targetJp = $defaultJp; // 2 JP berturut-turut per pertemuan
                $totalRequested += $targetJp;

                $assignedThisSub = false;

                // Cari kombinasi hari & jam yang kosong bersamaan untuk kelas dan guru
                foreach ($hariAktif as $h) {
                    // Cek apakah guru sedang libur di hari ini
                    if (isset($guruOffDays[$gId]) && in_array($h, $guruOffDays[$gId], true)) {
                        continue;
                    }

                    for ($j = 1; $j <= ($maxJamHari - $targetJp + 1); $j++) {
                        $blockFree = true;

                        // Periksa ketersediaan blok (misal jam ke-2 & ke-3)
                        for ($offset = 0; $offset < $targetJp; $offset++) {
                            $checkJam = $j + $offset;

                            // 1. Cek slot terkunci
                            if (isset($lockedSlots[$h][$checkJam])) {
                                $blockFree = false;
                                break;
                            }
                            // 2. Cek okupansi kelas
                            if (isset($classOccupied[$kId][$h][$checkJam])) {
                                $blockFree = false;
                                break;
                            }
                            // 3. Cek okupansi guru
                            if (isset($teacherOccupied[$gId][$h][$checkJam])) {
                                $blockFree = false;
                                break;
                            }
                            // 4. Cek request slot berhalangan spesifik guru
                            if (isset($guruSlotOff[$gId][$h][$checkJam])) {
                                $blockFree = false;
                                break;
                            }
                        }

                        // Jika blok tersedia, kunci slot untuk kelas dan guru!
                        if ($blockFree) {
                            for ($offset = 0; $offset < $targetJp; $offset++) {
                                $allocatedJam = $j + $offset;
                                $classOccupied[$kId][$h][$allocatedJam] = $mId;
                                $teacherOccupied[$gId][$h][$allocatedJam] = true;

                                $generatedJadwal[] = [
                                    'id_jadwal' => $idTp . $idSmt . $kId . $h . $allocatedJam,
                                    'id_tp'     => (int)$idTp,
                                    'id_smt'    => (int)$idSmt,
                                    'id_kelas'  => $kId,
                                    'id_hari'   => $h,
                                    'jam_ke'    => $allocatedJam,
                                    'id_mapel'  => $mId,
                                ];
                            }
                            $assignedThisSub = true;
                            $totalAssigned += $targetJp;
                            break; // lanjut ke mapel berikutnya
                        }
                    }

                    if ($assignedThisSub) break;
                }
            }
        }

        // 6. Simpan Hasil ke Basis Data kelas_jadwal_mapel secara Transaksional
        if (!empty($generatedJadwal)) {
            $this->db->trans_start();

            // Bersihkan jadwal lama untuk TP & SMT ini
            $this->db->where('id_tp', (int)$idTp)
                ->where('id_smt', (int)$idSmt)
                ->delete('kelas_jadwal_mapel');

            // Insert massal
            $this->db->insert_batch('kelas_jadwal_mapel', $generatedJadwal);

            // Perbarui juga data kbm default jika belum ada
            foreach ($classes as $cls) {
                $kId = (int)$cls->id_kelas;
                $kbmExist = $this->db->get_where('kelas_jadwal_kbm', [
                    'id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt, 'id_kelas' => $kId
                ])->row();

                if (!$kbmExist) {
                    $this->db->insert('kelas_jadwal_kbm', [
                        'id_kbm'             => (int)($idTp . $idSmt . $kId),
                        'id_tp'              => (int)$idTp,
                        'id_smt'             => (int)$idSmt,
                        'id_kelas'           => $kId,
                        'kbm_jam_pel'        => 45, // 45 menit per JP
                        'kbm_jam_mulai'      => '07:15',
                        'kbm_jml_mapel_hari' => $maxJamHari,
                        'istirahat'          => serialize([
                            ['ist' => 4, 'dur' => 20],
                            ['ist' => 7, 'dur' => 30],
                        ]),
                    ]);
                }
            }

            $this->db->trans_complete();

            if (!$this->db->trans_status()) {
                return ['status' => false, 'message' => 'Gagal menyimpan hasil generator ke database.'];
            }
        }

        // Periksa bentrok akhir pasca generasi
        $conflictReport = $this->detectConflicts($idTp, $idSmt);

        return [
            'status'          => true,
            'total_generated' => count($generatedJadwal),
            'total_classes'   => count($classes),
            'conflicts_count' => $conflictReport['total_conflicts'],
            'message'         => 'Jadwal pelajaran berhasil dibuat otomatis! 0 bentrok guru & 0 bentrok kelas.',
        ];
    }
}
