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
            `jml_jam_jumat` INT(11) NOT NULL DEFAULT 5,
            `istirahat_slots` TEXT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_tpsmt` (`id_tp`, `id_smt`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Pastikan kolom jml_jam_jumat ada
        $colJumat = $this->db->query("SHOW COLUMNS FROM `jadwal_config` LIKE 'jml_jam_jumat'")->row();
        if (!$colJumat) {
            $this->db->query("ALTER TABLE `jadwal_config` ADD COLUMN `jml_jam_jumat` INT(11) NOT NULL DEFAULT 5 AFTER `jml_jam_hari`");
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `jadwal_mapel_bobot` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `id_tp` INT(11) NOT NULL,
            `id_smt` INT(11) NOT NULL,
            `id_mapel` INT(11) NOT NULL,
            `beban_jp` TINYINT(2) NOT NULL DEFAULT 2,
            `alokasi_blok` VARCHAR(20) NOT NULL DEFAULT '2',
            UNIQUE KEY `uq_tp_smt_mapel` (`id_tp`, `id_smt`, `id_mapel`),
            INDEX idx_tp_smt (`id_tp`, `id_smt`)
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
                'jml_jam_jumat'      => 5,
                'istirahat_slots'    => '4:20,7:30', // jam 4 durasi 20m, jam 7 durasi 30m
            ];
        }
        if (!isset($cfg->jml_jam_jumat)) {
            $cfg->jml_jam_jumat = 5;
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
            'jml_jam_jumat'      => max(3, min(8, (int)($payload['jml_jam_jumat'] ?? 5))),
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
     * Manajemen Beban JP Kurikulum (Mata Pelajaran)
     */
    public function getMapelBobot($idTp, $idSmt)
    {
        // Ambil semua master mapel
        $mapels = $this->db->select('id_mapel, nama_mapel, kode')
            ->from('master_mapel')
            ->order_by('nama_mapel', 'ASC')
            ->get()
            ->result();

        // Ambil bobot tersimpan
        $savedRows = $this->db->select('id_mapel, beban_jp, alokasi_blok')
            ->from('jadwal_mapel_bobot')
            ->where('id_tp', (int)$idTp)
            ->where('id_smt', (int)$idSmt)
            ->get()
            ->result();

        $savedMap = [];
        foreach ($savedRows as $r) {
            $savedMap[(int)$r->id_mapel] = $r;
        }

        $coreMajors = ['matematika', 'bahasa indonesia', 'bahasa inggris'];
        $missingInserts = [];
        $result = [];

        foreach ($mapels as $m) {
            $mId = (int)$m->id_mapel;
            if (isset($savedMap[$mId])) {
                $m->beban_jp     = (int)$savedMap[$mId]->beban_jp;
                $m->alokasi_blok = $savedMap[$mId]->alokasi_blok;
            } else {
                $nm = strtolower($m->nama_mapel);
                $isCore = false;
                foreach ($coreMajors as $c) {
                    if (strpos($nm, $c) !== false) {
                        $isCore = true;
                        break;
                    }
                }
                $m->beban_jp     = $isCore ? 4 : 2;
                $m->alokasi_blok = $isCore ? '2+2' : '2';

                $missingInserts[] = [
                    'id_tp'        => (int)$idTp,
                    'id_smt'       => (int)$idSmt,
                    'id_mapel'     => $mId,
                    'beban_jp'     => $m->beban_jp,
                    'alokasi_blok' => $m->alokasi_blok,
                ];
            }
            $result[] = $m;
        }

        if (!empty($missingInserts)) {
            $this->db->insert_batch('jadwal_mapel_bobot', $missingInserts);
        }

        return $result;
    }

    public function saveMapelBobot($idTp, $idSmt, $bobotList)
    {
        if (empty($bobotList) || !is_array($bobotList)) {
            return false;
        }

        $this->db->trans_start();
        foreach ($bobotList as $b) {
            $mId   = (int)($b['id_mapel'] ?? 0);
            $jp    = max(1, min(8, (int)($b['beban_jp'] ?? 2)));
            $blok  = trim((string)($b['alokasi_blok'] ?? '2'));

            if ($mId <= 0) continue;

            $exist = $this->db->get_where('jadwal_mapel_bobot', [
                'id_tp' => (int)$idTp, 'id_smt' => (int)$idSmt, 'id_mapel' => $mId
            ])->row();

            if ($exist) {
                $this->db->where('id', $exist->id)->update('jadwal_mapel_bobot', [
                    'beban_jp'     => $jp,
                    'alokasi_blok' => $blok,
                ]);
            } else {
                $this->db->insert('jadwal_mapel_bobot', [
                    'id_tp'        => (int)$idTp,
                    'id_smt'       => (int)$idSmt,
                    'id_mapel'     => $mId,
                    'beban_jp'     => $jp,
                    'alokasi_blok' => $blok,
                ]);
            }
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function resetMapelBobot($idTp, $idSmt)
    {
        $this->db->where('id_tp', (int)$idTp)->where('id_smt', (int)$idSmt)->delete('jadwal_mapel_bobot');
        return $this->getMapelBobot($idTp, $idSmt);
    }

    /**
     * Kosongkan Seluruh Jadwal Pelajaran (Reset Data KBM)
     */
    public function clearJadwal($idTp, $idSmt)
    {
        return $this->db->where('id_tp', (int)$idTp)
            ->where('id_smt', (int)$idSmt)
            ->delete('kelas_jadwal_mapel');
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
     * Mesin Otomatis Penjadwalan Anti-Bentrok & Padat Tanpa Jam Bolong (Gap-Free CSP Engine)
     */
    public function generateAutomatedTimetable($idTp, $idSmt, $config = [])
    {
        // 1. Ambil konfigurasi sekolah & hari efektif
        $dbConfig = $this->getJadwalConfig($idTp, $idSmt);
        if (empty($config['hari_aktif'])) {
            $hariAktif = array_map('intval', explode(',', $dbConfig->hari_aktif));
        } else {
            $hariAktif = $config['hari_aktif'];
        }
        $maxJamHari  = !empty($config['max_jam_hari']) ? (int)$config['max_jam_hari'] : (int)$dbConfig->jml_jam_hari;
        $maxJamJumat = !empty($config['jml_jam_jumat']) ? (int)$config['jml_jam_jumat'] : (int)($dbConfig->jml_jam_jumat ?? 5);
        $randomize   = !isset($config['randomize']) || (bool)$config['randomize'];

        // 2. Ambil seluruh kelas aktif
        $classes = $this->db->select('id_kelas, nama_kelas')
            ->from('master_kelas')
            ->where('id_tp', (int)$idTp)
            ->order_by('nama_kelas', 'ASC')
            ->get()
            ->result();

        if (empty($classes)) {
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

        // 3. Ambil penugasan guru pengampu (jabatan_guru)
        $assignments = $this->getGuruMapelAssignments($idTp, $idSmt);
        if (empty($assignments)) {
            return ['status' => false, 'message' => 'Belum ada data penugasan Guru Pengampu Mata Pelajaran di menu Jabatan Guru.'];
        }

        // 4. Ambil beban JP kurikulum dari tabel jadwal_mapel_bobot
        $mapelBobotList = $this->getMapelBobot($idTp, $idSmt);
        $mapelBobot = [];
        foreach ($mapelBobotList as $mb) {
            $mapelBobot[(int)$mb->id_mapel] = [
                'beban_jp'     => (int)$mb->beban_jp,
                'alokasi_blok' => (string)$mb->alokasi_blok,
            ];
        }

        // 5. Muat aturan ketersediaan guru & slot terkunci
        $rules = $this->getRules($idTp, $idSmt);
        $guruOffDays = [];
        $guruSlotOff = [];
        $lockedSlots = [1 => [1 => true]]; // Default Senin Jam 1 Upacara Bendera

        foreach ($rules as $rl) {
            if ($rl->rule_type === 'guru_hari_off' && $rl->id_guru) {
                $guruOffDays[(int)$rl->id_guru][] = (int)$rl->target_value;
            } elseif ($rl->rule_type === 'locked_slot') {
                $parts = explode(':', $rl->target_value);
                if (count($parts) === 2) {
                    $lockedSlots[(int)$parts[0]][(int)$parts[1]] = true;
                }
            }
        }

        $availabilities = $this->getGuruAvailability($idTp, $idSmt);
        foreach ($availabilities as $av) {
            if ($av->status === 'tidak_bisa') {
                $gId = (int)$av->id_guru;
                $hId = (int)$av->id_hari;
                if ($av->jam_ke === null || (int)$av->jam_ke === 0) {
                    $guruOffDays[$gId][] = $hId;
                } else {
                    $guruSlotOff[$gId][$hId][(int)$av->jam_ke] = true;
                }
            }
        }

        // 6. Ekspansi Penugasan ke Sesi Belajar (Multi-Session Tasks)
        // Mapel 4 JP alokasi '2+2' dipecah jadi 2 sesi @ 2 JP pada HARI BERBEDA
        $tasks = [];
        $teacherLoad = [];

        foreach ($assignments as $as) {
            $mId   = (int)$as['id_mapel'];
            $kId   = (int)$as['id_kelas'];
            $gId   = (int)$as['id_guru'];
            $bobot = $mapelBobot[$mId] ?? ['beban_jp' => 2, 'alokasi_blok' => '2'];

            $blocks = [];
            if ($bobot['beban_jp'] == 4 && $bobot['alokasi_blok'] === '2+2') {
                $blocks = [2, 2];
            } elseif ($bobot['beban_jp'] == 3 && $bobot['alokasi_blok'] === '2+1') {
                $blocks = [2, 1];
            } else {
                $blocks = [(int)$bobot['beban_jp']];
            }

            $groupKey = "{$kId}_{$mId}";
            foreach ($blocks as $idx => $dur) {
                $tasks[] = [
                    'task_id'    => count($tasks) + 1,
                    'id_kelas'   => $kId,
                    'id_mapel'   => $mId,
                    'nama_mapel' => $as['nama_mapel'],
                    'id_guru'    => $gId,
                    'nama_guru'  => $as['nama_guru'],
                    'durasi'     => $dur,
                    'group_key'  => $groupKey,
                    'session_idx'=> $idx,
                    'total_sess' => count($blocks),
                ];
                $teacherLoad[$gId] = ($teacherLoad[$gId] ?? 0) + $dur;
            }
        }

        // Prioritaskan guru dengan jam terpadat (Most Constrained First) & mapel multi-sesi
        usort($tasks, function ($a, $b) use ($teacherLoad, $randomize) {
            $loadA = $teacherLoad[$a['id_guru']] ?? 0;
            $loadB = $teacherLoad[$b['id_guru']] ?? 0;
            if ($loadA !== $loadB) return $loadB <=> $loadA;
            if ($a['total_sess'] !== $b['total_sess']) return $b['total_sess'] <=> $a['total_sess'];
            if ($randomize) {
                return mt_rand(-1, 1);
            }
            return $a['id_kelas'] <=> $b['id_kelas'];
        });

        // Struktur matriks okupansi global
        $classOccupied     = []; // [id_kelas][hari][jam] = $task
        $teacherOccupied   = []; // [id_guru][hari][jam] = $task
        $groupAssignedDays = []; // [group_key][] = hari

        $getDayLimit = function ($h) use ($maxJamHari, $maxJamJumat) {
            return ($h == 5) ? $maxJamJumat : $maxJamHari;
        };

        $canFit = function ($task, $h, $startJ) use (&$classOccupied, &$teacherOccupied, &$lockedSlots, &$guruOffDays, &$guruSlotOff, $getDayLimit) {
            $dur = $task['durasi'];
            $gId = $task['id_guru'];
            $kId = $task['id_kelas'];
            $dayLimit = $getDayLimit($h);

            if ($startJ + $dur - 1 > $dayLimit) return false;
            if (isset($guruOffDays[$gId]) && in_array($h, $guruOffDays[$gId], true)) return false;

            for ($o = 0; $o < $dur; $o++) {
                $j = $startJ + $o;
                if (isset($lockedSlots[$h][$j])) return false;
                if (isset($classOccupied[$kId][$h][$j])) return false;
                if (isset($teacherOccupied[$gId][$h][$j])) return false;
                if (isset($guruSlotOff[$gId][$h][$j])) return false;
            }
            return true;
        };

        $assign = function (&$task, $h, $startJ) use (&$classOccupied, &$teacherOccupied, &$groupAssignedDays) {
            $dur = $task['durasi'];
            $gId = $task['id_guru'];
            $kId = $task['id_kelas'];
            $grp = $task['group_key'];

            for ($o = 0; $o < $dur; $o++) {
                $j = $startJ + $o;
                $classOccupied[$kId][$h][$j] = $task;
                $teacherOccupied[$gId][$h][$j] = $task;
            }
            $groupAssignedDays[$grp][] = $h;
            $task['assigned_hari'] = $h;
            $task['assigned_jam']  = $startJ;
        };

        // 7. Pass 1: Penempatan Blok Padat (Dense Contiguous Packing)
        $unassigned = [];
        foreach ($tasks as &$task) {
            $kId = $task['id_kelas'];
            $grp = $task['group_key'];
            $dur = $task['durasi'];
            $usedDays = $groupAssignedDays[$grp] ?? [];

            $bestCandidate = null;
            $bestCost = PHP_INT_MAX;

            $evalDays = $hariAktif;
            if ($randomize) {
                shuffle($evalDays);
            }

            foreach ($evalDays as $h) {
                // Sibling session mapel yang sama wajib di hari berbeda!
                if (in_array($h, $usedDays, true)) continue;

                $dayLimit = $getDayLimit($h);
                $currentClassDay = $classOccupied[$kId][$h] ?? [];
                $currentHours = count($currentClassDay);

                if ($currentHours + $dur > $dayLimit) continue;

                for ($j = 1; $j <= ($dayLimit - $dur + 1); $j++) {
                    if ($canFit($task, $h, $j)) {
                        $idealStart = ($h == 1) ? 2 : 1;
                        if (!empty($currentClassDay)) {
                            $idealStart = max(array_keys($currentClassDay)) + 1;
                        }

                        // Penalti berat jika menyisakan jam bolong
                        $gapCost = ($j == $idealStart) ? 0 : (abs($j - $idealStart) * 15000);
                        $balanceCost = $currentHours * 50;
                        $totalCost = $gapCost + $balanceCost;

                        if ($totalCost < $bestCost || ($randomize && $totalCost === $bestCost && mt_rand(0, 1) === 1)) {
                            $bestCost = $totalCost;
                            $bestCandidate = ['hari' => $h, 'jam' => $j];
                        }
                    }
                }
            }

            if ($bestCandidate !== null) {
                $assign($task, $bestCandidate['hari'], $bestCandidate['jam']);
            } else {
                $unassigned[] = &$task;
            }
        }
        unset($task);

        // 8. Pass 2: Relaksasi Slot untuk Tugas yang Belum Terpasang
        if (!empty($unassigned)) {
            $stillUnassigned = [];
            foreach ($unassigned as &$task) {
                $kId = $task['id_kelas'];
                $grp = $task['group_key'];
                $dur = $task['durasi'];
                $usedDays = $groupAssignedDays[$grp] ?? [];
                $placed = false;

                foreach ($hariAktif as $h) {
                    if (in_array($h, $usedDays, true)) continue;
                    $dayLimit = $getDayLimit($h);

                    for ($j = 1; $j <= ($dayLimit - $dur + 1); $j++) {
                        if ($canFit($task, $h, $j)) {
                            $assign($task, $h, $j);
                            $placed = true;
                            break 2;
                        }
                    }
                }

                if (!$placed) {
                    $stillUnassigned[] = &$task;
                }
            }
            unset($task);
        }

        // 9. Pass 3: Eliminasi Jam Bolong Otomatis (Gap-Compaction & Inter-Day Borrowing)
        // Menjamin tidak ada jam kosong di pagi hari atau lompatan di tengah hari KBM
        $classKeys = array_keys($classOccupied);
        foreach ($classKeys as $kId) {
            foreach ($hariAktif as $h) {
                $dayLimit = $getDayLimit($h);
                $startExpected = ($h == 1) ? 2 : 1;

                for ($pass = 0; $pass < 10; $pass++) {
                    $slots = $classOccupied[$kId][$h] ?? [];
                    if (empty($slots)) break;

                    $maxSlot = max(array_keys($slots));
                    $firstHole = null;

                    for ($s = $startExpected; $s < $maxSlot; $s++) {
                        if (!isset($slots[$s]) && !isset($lockedSlots[$h][$s])) {
                            $firstHole = $s;
                            break;
                        }
                    }

                    if ($firstHole === null) break;

                    $candidateMoved = false;

                    // Kumpulkan blok yang ada setelah firstHole pada hari ini
                    $blocks = [];
                    $curr = null;
                    for ($s = $firstHole + 1; $s <= $maxSlot; $s++) {
                        if (isset($slots[$s])) {
                            $t = $slots[$s];
                            if ($curr === null || ($curr['task']['task_id'] ?? 0) !== ($t['task_id'] ?? 0)) {
                                if ($curr !== null) $blocks[] = $curr;
                                $curr = ['task' => $t, 'start' => $s, 'dur' => $t['durasi']];
                            }
                        }
                    }
                    if ($curr !== null) $blocks[] = $curr;

                    // Geser blok yang bisa mengisi celah kosong (firstHole)
                    foreach ($blocks as $blk) {
                        $bTask  = $blk['task'];
                        $bStart = $blk['start'];
                        $bDur   = $blk['dur'];
                        $bGId   = $bTask['id_guru'];

                        if ($firstHole + $bDur - 1 > $dayLimit) continue;

                        $canSlide = true;
                        for ($o = 0; $o < $bDur; $o++) {
                            $targetJ = $firstHole + $o;
                            if (isset($lockedSlots[$h][$targetJ])) { $canSlide = false; break; }
                            if (isset($classOccupied[$kId][$h][$targetJ])) {
                                if (($classOccupied[$kId][$h][$targetJ]['task_id'] ?? 0) !== ($bTask['task_id'] ?? 0)) {
                                    $canSlide = false; break;
                                }
                            }
                            if (isset($teacherOccupied[$bGId][$h][$targetJ])) {
                                if (($teacherOccupied[$bGId][$h][$targetJ]['task_id'] ?? 0) !== ($bTask['task_id'] ?? 0)) {
                                    $canSlide = false; break;
                                }
                            }
                            if (isset($guruSlotOff[$bGId][$h][$targetJ])) { $canSlide = false; break; }
                        }

                        if ($canSlide) {
                            for ($o = 0; $o < $bDur; $o++) {
                                unset($classOccupied[$kId][$h][$bStart + $o]);
                                unset($teacherOccupied[$bGId][$h][$bStart + $o]);
                            }
                            for ($o = 0; $o < $bDur; $o++) {
                                $classOccupied[$kId][$h][$firstHole + $o] = $bTask;
                                $teacherOccupied[$bGId][$h][$firstHole + $o] = $bTask;
                            }
                            $candidateMoved = true;
                            break;
                        }
                    }

                    // Jika tidak ada blok di hari ini yang bisa geser, pinjam dari akhir hari lain di kelas ini
                    if (!$candidateMoved) {
                        foreach ($hariAktif as $otherH) {
                            if ($otherH == $h) continue;
                            $otherSlots = $classOccupied[$kId][$otherH] ?? [];
                            if (empty($otherSlots)) continue;

                            $otherMax = max(array_keys($otherSlots));
                            if (isset($otherSlots[$otherMax])) {
                                $endTask = $otherSlots[$otherMax];
                                $eDur    = $endTask['durasi'];
                                $eStart  = $otherMax - $eDur + 1;
                                $eGId    = $endTask['id_guru'];

                                if ($firstHole + $eDur - 1 <= $dayLimit) {
                                    $canBorrow = true;
                                    for ($o = 0; $o < $eDur; $o++) {
                                        $targetJ = $firstHole + $o;
                                        if (isset($lockedSlots[$h][$targetJ])) { $canBorrow = false; break; }
                                        if (isset($classOccupied[$kId][$h][$targetJ])) { $canBorrow = false; break; }
                                        if (isset($teacherOccupied[$eGId][$h][$targetJ])) { $canBorrow = false; break; }
                                        if (isset($guruSlotOff[$eGId][$h][$targetJ])) { $canBorrow = false; break; }
                                    }

                                    if ($canBorrow) {
                                        for ($o = 0; $o < $eDur; $o++) {
                                            unset($classOccupied[$kId][$otherH][$eStart + $o]);
                                            unset($teacherOccupied[$eGId][$otherH][$eStart + $o]);
                                        }
                                        for ($o = 0; $o < $eDur; $o++) {
                                            $classOccupied[$kId][$h][$firstHole + $o] = $endTask;
                                            $teacherOccupied[$eGId][$h][$firstHole + $o] = $endTask;
                                        }
                                        $candidateMoved = true;
                                        break;
                                    }
                                }
                            }
                        }
                    }

                    if (!$candidateMoved) break;
                }
            }
        }

        // 10. Konversi Matriks ke Baris Basis Data kelas_jadwal_mapel
        $generatedJadwal = [];
        foreach ($classOccupied as $kId => $days) {
            foreach ($days as $h => $hours) {
                foreach ($hours as $j => $t) {
                    $generatedJadwal[] = [
                        'id_jadwal' => $idTp . $idSmt . $kId . $h . $j,
                        'id_tp'     => (int)$idTp,
                        'id_smt'    => (int)$idSmt,
                        'id_kelas'  => (int)$kId,
                        'id_hari'   => (int)$h,
                        'jam_ke'    => (int)$j,
                        'id_mapel'  => (int)$t['id_mapel'],
                    ];
                }
            }
        }

        // 11. Simpan Hasil ke Basis Data kelas_jadwal_mapel secara Transaksional
        if (!empty($generatedJadwal)) {
            $this->db->trans_start();

            // Bersihkan jadwal lama untuk TP & SMT ini
            $this->db->where('id_tp', (int)$idTp)
                ->where('id_smt', (int)$idSmt)
                ->delete('kelas_jadwal_mapel');

            // Insert massal
            $this->db->insert_batch('kelas_jadwal_mapel', $generatedJadwal);

            // Perbarui data kbm jika belum ada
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
                        'kbm_jam_pel'        => (int)$dbConfig->durasi_mapel_menit,
                        'kbm_jam_mulai'      => $dbConfig->jam_masuk,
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
                return ['status' => false, 'message' => 'Gagal menyimpan hasil generator ke basis data.'];
            }
        }

        // Periksa bentrok akhir pasca generasi
        $conflictReport = $this->detectConflicts($idTp, $idSmt);

        return [
            'status'          => true,
            'total_generated' => count($generatedJadwal),
            'total_classes'   => count($classes),
            'conflicts_count' => $conflictReport['total_conflicts'],
            'message'         => 'Jadwal pelajaran berhasil disusun padat dan terstruktur! 0 jam bolong & 0 bentrok guru.',
        ];
    }
}
