<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rapormerdeka_model — Rapor Kurikulum Merdeka (TP/KKTP) & Rapor Projek P5/P5RA
 * Menyediakan pengolahan asesmen formatif, sumatif per TP, SAS, generator deskripsi otomatis,
 * serta penilaian projek P5/P5RA berbasis rubrik (BB, MB, BSH, SB).
 */
class Rapormerdeka_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `rm_tp` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `tingkat` VARCHAR(10) NOT NULL DEFAULT '7',
                `fase` VARCHAR(5) NOT NULL DEFAULT 'D',
                `kode_tp` VARCHAR(30) NOT NULL,
                `deskripsi_tp` TEXT NOT NULL,
                `kktp_nilai` INT(11) NOT NULL DEFAULT 75,
                `kktp_deskripsi` VARCHAR(255) DEFAULT NULL,
                `id_perangkat_atp` INT(11) NULL COMMENT 'FK to kurikulum_perangkat_ajar for ATP source',
                `urutan` INT(11) NOT NULL DEFAULT 1,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_rm_tp_ctx` (`id_tp`, `id_smt`, `id_mapel`, `tingkat`),
                KEY `idx_perangkat_atp` (`id_perangkat_atp`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        if ($this->db->table_exists('rm_tp') && !$this->db->field_exists('id_perangkat_atp', 'rm_tp')) {
            $this->db->query("ALTER TABLE `rm_tp` ADD COLUMN `id_perangkat_atp` INT(11) NULL COMMENT 'FK to kurikulum_perangkat_ajar for ATP source' AFTER `kktp_deskripsi`, ADD KEY `idx_perangkat_atp` (`id_perangkat_atp`)");
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `rm_nilai_tp` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `id_rm_tp` INT(11) NOT NULL,
                `nilai_formatif` DECIMAL(5,2) DEFAULT NULL,
                `nilai_sumatif` DECIMAL(5,2) DEFAULT NULL,
                `status_kktp` ENUM('tercapai','perlu_bimbingan') DEFAULT 'tercapai',
                `catatan` VARCHAR(255) DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_rm_nilai_tp` (`id_tp`, `id_smt`, `id_siswa`, `id_rm_tp`),
                KEY `idx_rm_nilai_kelas` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `rm_nilai_akhir` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `nilai_sumatif_lingkup` DECIMAL(5,2) DEFAULT NULL,
                `nilai_sas` DECIMAL(5,2) DEFAULT NULL,
                `nilai_akhir` DECIMAL(5,2) DEFAULT NULL,
                `deskripsi_tertinggi` TEXT DEFAULT NULL,
                `deskripsi_bimbingan` TEXT DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_rm_nilai_akhir` (`id_tp`, `id_smt`, `id_mapel`, `id_siswa`),
                KEY `idx_rm_akhir_kelas` (`id_tp`, `id_smt`, `id_kelas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `rm_p5_projek` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `fase` VARCHAR(5) NOT NULL DEFAULT 'D',
                `tingkat` VARCHAR(10) NOT NULL DEFAULT '7',
                `tema` VARCHAR(120) NOT NULL,
                `judul_projek` VARCHAR(255) NOT NULL,
                `deskripsi_projek` TEXT DEFAULT NULL,
                `dimensi_json` TEXT DEFAULT NULL,
                `koordinator_guru_id` INT(11) DEFAULT NULL,
                `status` ENUM('perencanaan','berjalan','selesai') DEFAULT 'berjalan',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_rm_p5_ctx` (`id_tp`, `id_smt`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `rm_p5_nilai` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_projek` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `dimensi` VARCHAR(150) NOT NULL,
                `elemen` VARCHAR(150) DEFAULT NULL,
                `sub_elemen` VARCHAR(200) DEFAULT NULL,
                `capaian` ENUM('BB','MB','BSH','SB') NOT NULL DEFAULT 'BSH',
                `catatan_proses` TEXT DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_rm_p5_nilai` (`id_projek`, `id_siswa`, `dimensi`),
                KEY `idx_rm_p5_kelas` (`id_projek`, `id_kelas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `remedial_siswa` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `id_rm_tp` INT(11) NOT NULL COMMENT 'TP yang perlu remedial',
                `nilai_sebelum` DECIMAL(5,2) NOT NULL COMMENT 'Nilai awal di bawah KKTP',
                `tanggal_remedial` DATE NULL,
                `metode` VARCHAR(100) NULL COMMENT 'Tugas tambahan, ujian ulang, dll',
                `nilai_sesudah` DECIMAL(5,2) NULL COMMENT 'Nilai setelah remedial',
                `status` ENUM('menunggu','selesai','batal') DEFAULT 'menunggu',
                `catatan_guru` TEXT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_remedial` (`id_tp`, `id_smt`, `id_siswa`, `id_rm_tp`),
                KEY `idx_remedial_ctx` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getStats(int $idTp, int $idSmt): array
    {
        $totalTp = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->count_all_results('rm_tp');
        $totalNilai = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->count_all_results('rm_nilai_akhir');
        $totalProjek = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->count_all_results('rm_p5_projek');
        $totalP5Nilai = (int)$this->db->from('rm_p5_nilai n')
            ->join('rm_p5_projek p', 'p.id = n.id_projek', 'inner')
            ->where(['p.id_tp' => $idTp, 'p.id_smt' => $idSmt])
            ->count_all_results();

        return [
            'total_tp'       => $totalTp,
            'total_nilai'    => $totalNilai,
            'total_projek'   => $totalProjek,
            'total_p5_nilai' => $totalP5Nilai,
        ];
    }

    public function getTpList(int $idTp, int $idSmt, int $idMapel = 0, string $tingkat = ''): array
    {
        $hasAtpLink = $this->db->table_exists('kurikulum_perangkat_ajar') && $this->db->field_exists('id_perangkat_atp', 'rm_tp');
        $atpJoin = $hasAtpLink ? ', atp.judul as atp_judul, atp.file_path as atp_file_path' : '';

        $this->db->select('t.*, m.nama_mapel, m.kode' . $atpJoin);
        $this->db->from('rm_tp t');
        $this->db->join('master_mapel m', 'm.id_mapel = t.id_mapel', 'left');

        if ($hasAtpLink) {
            $this->db->join('kurikulum_perangkat_ajar atp', 'atp.id = t.id_perangkat_atp', 'left');
        }
        
        $this->db->where(['t.id_tp' => $idTp, 't.id_smt' => $idSmt]);
        if ($idMapel > 0) {
            $this->db->where('t.id_mapel', $idMapel);
        }
        if ($tingkat !== '') {
            $this->db->where('t.tingkat', $tingkat);
        }
        $this->db->order_by('m.nama_mapel', 'ASC');
        $this->db->order_by('t.tingkat', 'ASC');
        $this->db->order_by('t.urutan', 'ASC');
        return $this->db->get()->result();
    }

    public function saveTp(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'              => (int)$data['id_tp'],
            'id_smt'             => (int)$data['id_smt'],
            'id_mapel'           => (int)$data['id_mapel'],
            'tingkat'            => trim((string)($data['tingkat'] ?? '7')),
            'fase'               => trim((string)($data['fase'] ?? 'D')),
            'kode_tp'            => trim((string)($data['kode_tp'] ?? 'TP-1')),
            'deskripsi_tp'       => trim((string)($data['deskripsi_tp'] ?? '')),
            'kktp_nilai'         => max(0, min(100, (int)($data['kktp_nilai'] ?? 75))),
            'kktp_deskripsi'     => trim((string)($data['kktp_deskripsi'] ?? '')),
            'id_perangkat_atp'   => isset($data['id_perangkat_atp']) && (int)$data['id_perangkat_atp'] > 0 ? (int)$data['id_perangkat_atp'] : null,
            'urutan'             => max(1, (int)($data['urutan'] ?? 1)),
            'created_by'         => isset($data['created_by']) ? (int)$data['created_by'] : null,
        ];
        if ($id > 0) {
            unset($payload['created_by']);
            $this->db->where('id', $id)->update('rm_tp', $payload);
            return $id;
        }
        $this->db->insert('rm_tp', $payload);
        return (int)$this->db->insert_id();
    }

    /**
     * Get ATP options for TP form dropdown
     * Scoped by active tenant DB and period (id_tp, id_smt)
     */
    public function getAtpOptions(int $idTp, int $idSmt, int $idMapel = 0, string $levelId = ''): array
    {
        if (!$this->db->table_exists('kurikulum_perangkat_ajar')) {
            return [];
        }

        $this->db->select('pa.id, pa.judul, pa.tingkat, pa.fase, mm.nama_mapel')
            ->from('kurikulum_perangkat_ajar pa')
            ->join('master_mapel mm', 'pa.id_mapel = mm.id_mapel', 'left')
            ->where('pa.jenis', 'atp')
            ->where('pa.id_tp', $idTp)
            ->where('pa.id_smt', $idSmt)
            ->where('pa.status_verifikasi !=', 'draft');

        if ($idMapel > 0) {
            $this->db->where('pa.id_mapel', $idMapel);
        }
        if ($levelId !== '') {
            $this->db->where('pa.tingkat', $levelId);
        }

        return $this->db->order_by('mm.nama_mapel', 'ASC')
            ->order_by('pa.tingkat', 'ASC')
            ->order_by('pa.judul', 'ASC')
            ->get()
            ->result();
    }

    public function deleteTp(int $id): bool
    {
        $this->db->where('id_rm_tp', $id)->delete('rm_nilai_tp');
        return (bool)$this->db->where('id', $id)->delete('rm_tp');
    }

    public function getSiswaKelas(int $idKelas, int $idTp, int $idSmt): array
    {
        if ($idKelas <= 0) return [];
        $this->db->select('s.id_siswa, s.nama, s.nis, s.nisn');
        $this->db->from('kelas_siswa ks');
        $this->db->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner');
        $this->db->where([
            'ks.id_kelas' => $idKelas,
            'ks.id_tp'    => $idTp,
            'ks.id_smt'   => $idSmt,
        ]);
        $this->db->order_by('s.nama', 'ASC');
        return $this->db->get()->result();
    }

    public function getNilaiTpMap(int $idTp, int $idSmt, int $idKelas, int $idMapel): array
    {
        $rows = $this->db->where([
            'id_tp'    => $idTp,
            'id_smt'   => $idSmt,
            'id_kelas' => $idKelas,
            'id_mapel' => $idMapel,
        ])->get('rm_nilai_tp')->result();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_siswa][(int)$r->id_rm_tp] = $r;
        }
        return $map;
    }

    public function getNilaiAkhirMap(int $idTp, int $idSmt, int $idKelas, int $idMapel): array
    {
        $rows = $this->db->where([
            'id_tp'    => $idTp,
            'id_smt'   => $idSmt,
            'id_kelas' => $idKelas,
            'id_mapel' => $idMapel,
        ])->get('rm_nilai_akhir')->result();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_siswa] = $r;
        }
        return $map;
    }

    /**
     * Simpan nilai per TP + SAS + generate deskripsi capaian otomatis (TP tertinggi & terendah).
     */
    public function saveNilaiBulk(
        int $idTp,
        int $idSmt,
        int $idKelas,
        int $idMapel,
        array $siswaIds,
        array $tpList,
        array $sumatifInput,
        array $formatifInput,
        array $sasInput,
        int $userId
    ): int {
        $saved = 0;
        $tpById = [];
        foreach ($tpList as $tpRow) {
            $tpById[(int)$tpRow->id] = $tpRow;
        }

        foreach ($siswaIds as $rawSid) {
            $sid = (int)$rawSid;
            if ($sid <= 0) continue;

            $sumatifScores = [];
            $highestScore = -1;
            $highestTpDesc = '';
            $lowestScore = 101;
            $lowestTpDesc = '';
            $belowKktpDescs = [];

            foreach ($tpById as $tpId => $tpRow) {
                $valSum = isset($sumatifInput[$sid][$tpId]) && $sumatifInput[$sid][$tpId] !== ''
                    ? max(0, min(100, (float)$sumatifInput[$sid][$tpId]))
                    : null;
                $valFmt = isset($formatifInput[$sid][$tpId]) && $formatifInput[$sid][$tpId] !== ''
                    ? max(0, min(100, (float)$formatifInput[$sid][$tpId]))
                    : null;

                if ($valSum === null && $valFmt === null) {
                    continue;
                }

                $scoreForKktp = $valSum !== null ? $valSum : $valFmt;
                $kktp = (int)$tpRow->kktp_nilai;
                $statusKktp = ($scoreForKktp >= $kktp) ? 'tercapai' : 'perlu_bimbingan';

                $existing = $this->db->get_where('rm_nilai_tp', [
                    'id_tp'    => $idTp,
                    'id_smt'   => $idSmt,
                    'id_siswa' => $sid,
                    'id_rm_tp' => $tpId,
                ])->row();

                $tpPayload = [
                    'id_tp'          => $idTp,
                    'id_smt'         => $idSmt,
                    'id_kelas'       => $idKelas,
                    'id_mapel'       => $idMapel,
                    'id_siswa'       => $sid,
                    'id_rm_tp'       => $tpId,
                    'nilai_formatif' => $valFmt,
                    'nilai_sumatif'  => $valSum,
                    'status_kktp'    => $statusKktp,
                    'updated_by'     => $userId,
                ];

                if ($existing) {
                    $this->db->where('id', (int)$existing->id)->update('rm_nilai_tp', $tpPayload);
                } else {
                    $this->db->insert('rm_nilai_tp', $tpPayload);
                }

                if ($valSum !== null) {
                    $sumatifScores[] = $valSum;
                    $descClean = rtrim(trim((string)$tpRow->deskripsi_tp), '.');
                    if ($valSum > $highestScore) {
                        $highestScore = $valSum;
                        $highestTpDesc = $descClean;
                    }
                    if ($valSum < $lowestScore) {
                        $lowestScore = $valSum;
                        $lowestTpDesc = $descClean;
                    }
                    if ($valSum < $kktp) {
                        $belowKktpDescs[] = $descClean;
                    }
                }
            }

            $avgLingkup = !empty($sumatifScores) ? round(array_sum($sumatifScores) / count($sumatifScores), 2) : null;
            $valSas = isset($sasInput[$sid]) && $sasInput[$sid] !== ''
                ? max(0, min(100, (float)$sasInput[$sid]))
                : null;

            $nilaiAkhir = null;
            if ($avgLingkup !== null && $valSas !== null) {
                // Formula standar Kurikulum Merdeka: 60% Sumatif Lingkup Materi + 40% SAS
                $nilaiAkhir = round(($avgLingkup * 0.6) + ($valSas * 0.4), 2);
            } elseif ($avgLingkup !== null) {
                $nilaiAkhir = $avgLingkup;
            } elseif ($valSas !== null) {
                $nilaiAkhir = $valSas;
            }

            if ($nilaiAkhir === null) continue;

            $descTinggi = $highestTpDesc !== ''
                ? 'Menunjukkan penguasaan yang sangat baik dalam ' . lcfirst($highestTpDesc) . '.'
                : 'Menunjukkan penguasaan kompetensi dengan baik pada seluruh lingkup materi.';

            if (!empty($belowKktpDescs)) {
                $descBimbing = 'Perlu bimbingan lebih lanjut dalam ' . lcfirst(implode('; ', array_slice($belowKktpDescs, 0, 2))) . '.';
            } elseif ($lowestTpDesc !== '' && $lowestTpDesc !== $highestTpDesc) {
                $descBimbing = 'Perlu penguatan lebih lanjut dalam ' . lcfirst($lowestTpDesc) . '.';
            } else {
                $descBimbing = 'Pertahankan konsistensi belajar dan lanjutkan ke materi pengayaan.';
            }

            $existingAkhir = $this->db->get_where('rm_nilai_akhir', [
                'id_tp'    => $idTp,
                'id_smt'   => $idSmt,
                'id_mapel' => $idMapel,
                'id_siswa' => $sid,
            ])->row();

            $akhirPayload = [
                'id_tp'                 => $idTp,
                'id_smt'                => $idSmt,
                'id_kelas'              => $idKelas,
                'id_mapel'              => $idMapel,
                'id_siswa'              => $sid,
                'nilai_sumatif_lingkup' => $avgLingkup,
                'nilai_sas'             => $valSas,
                'nilai_akhir'           => $nilaiAkhir,
                'deskripsi_tertinggi'   => $descTinggi,
                'deskripsi_bimbingan'   => $descBimbing,
                'updated_by'            => $userId,
            ];

            if ($existingAkhir) {
                $this->db->where('id', (int)$existingAkhir->id)->update('rm_nilai_akhir', $akhirPayload);
            } else {
                $this->db->insert('rm_nilai_akhir', $akhirPayload);
            }
            $saved++;
        }

        return $saved;
    }

    // ==================== P5 / P5RA ====================

    public function getProjekList(int $idTp, int $idSmt): array
    {
        $this->db->select('p.*, g.nama_guru AS nama_koordinator');
        $this->db->from('rm_p5_projek p');
        $this->db->join('master_guru g', 'g.id_guru = p.koordinator_guru_id', 'left');
        $this->db->where(['p.id_tp' => $idTp, 'p.id_smt' => $idSmt]);
        $this->db->order_by('p.id', 'DESC');
        return $this->db->get()->result();
    }

    public function saveProjek(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $dimensiArr = [];
        if (!empty($data['dimensi']) && is_array($data['dimensi'])) {
            $dimensiArr = array_values(array_filter(array_map('trim', $data['dimensi'])));
        } elseif (!empty($data['dimensi_json'])) {
            $decoded = json_decode((string)$data['dimensi_json'], true);
            if (is_array($decoded)) $dimensiArr = $decoded;
        }
        if (empty($dimensiArr)) {
            $dimensiArr = ['Beriman, Bertakwa kepada Tuhan YME & Berakhlak Mulia', 'Gotong Royong', 'Bernalar Kritis'];
        }

        $payload = [
            'id_tp'               => (int)$data['id_tp'],
            'id_smt'              => (int)$data['id_smt'],
            'fase'                => trim((string)($data['fase'] ?? 'D')),
            'tingkat'             => trim((string)($data['tingkat'] ?? '7')),
            'tema'                => trim((string)($data['tema'] ?? 'Gaya Hidup Berkelanjutan')),
            'judul_projek'        => trim((string)($data['judul_projek'] ?? '')),
            'deskripsi_projek'    => trim((string)($data['deskripsi_projek'] ?? '')),
            'dimensi_json'        => json_encode($dimensiArr, JSON_UNESCAPED_UNICODE),
            'koordinator_guru_id' => !empty($data['koordinator_guru_id']) ? (int)$data['koordinator_guru_id'] : null,
            'status'              => in_array(($data['status'] ?? ''), ['perencanaan', 'berjalan', 'selesai'], true) ? $data['status'] : 'berjalan',
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('rm_p5_projek', $payload);
            return $id;
        }
        $this->db->insert('rm_p5_projek', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteProjek(int $id): bool
    {
        $this->db->where('id_projek', $id)->delete('rm_p5_nilai');
        return (bool)$this->db->where('id', $id)->delete('rm_p5_projek');
    }

    public function getP5NilaiMap(int $idProjek, int $idKelas): array
    {
        $rows = $this->db->where(['id_projek' => $idProjek, 'id_kelas' => $idKelas])->get('rm_p5_nilai')->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_siswa][(string)$r->dimensi] = $r;
        }
        return $map;
    }

    public function saveP5NilaiBulk(int $idProjek, int $idKelas, array $siswaIds, array $capaianInput, array $catatanInput, int $userId): int
    {
        $saved = 0;
        $validCapaian = ['BB', 'MB', 'BSH', 'SB'];

        foreach ($siswaIds as $rawSid) {
            $sid = (int)$rawSid;
            if ($sid <= 0 || empty($capaianInput[$sid]) || !is_array($capaianInput[$sid])) continue;

            $catatan = trim((string)($catatanInput[$sid] ?? ''));
            foreach ($capaianInput[$sid] as $dimensi => $cap) {
                $dimensiClean = trim((string)$dimensi);
                $capClean = strtoupper(trim((string)$cap));
                if ($dimensiClean === '' || !in_array($capClean, $validCapaian, true)) continue;

                $existing = $this->db->get_where('rm_p5_nilai', [
                    'id_projek' => $idProjek,
                    'id_siswa'  => $sid,
                    'dimensi'   => $dimensiClean,
                ])->row();

                $payload = [
                    'id_projek'      => $idProjek,
                    'id_kelas'       => $idKelas,
                    'id_siswa'       => $sid,
                    'dimensi'        => $dimensiClean,
                    'capaian'        => $capClean,
                    'catatan_proses' => $catatan,
                    'updated_by'     => $userId,
                ];

                if ($existing) {
                    $this->db->where('id', (int)$existing->id)->update('rm_p5_nilai', $payload);
                } else {
                    $this->db->insert('rm_p5_nilai', $payload);
                }
            }
            $saved++;
        }
        return $saved;
    }

    public function getRaporIntrakurikulerSiswa(int $idSiswa, int $idTp, int $idSmt): array
    {
        $this->db->select('na.*, m.nama_mapel, m.kode, m.kelompok');
        $this->db->from('rm_nilai_akhir na');
        $this->db->join('master_mapel m', 'm.id_mapel = na.id_mapel', 'left');
        $this->db->where([
            'na.id_siswa' => $idSiswa,
            'na.id_tp'    => $idTp,
            'na.id_smt'   => $idSmt,
        ]);
        $this->db->order_by('m.kelompok', 'ASC');
        $this->db->order_by('m.nama_mapel', 'ASC');
        return $this->db->get()->result();
    }

    public function getRaporP5Siswa(int $idSiswa, int $idTp, int $idSmt): array
    {
        $this->db->select('n.*, p.tema, p.judul_projek, p.deskripsi_projek, p.fase');
        $this->db->from('rm_p5_nilai n');
        $this->db->join('rm_p5_projek p', 'p.id = n.id_projek', 'inner');
        $this->db->where([
            'n.id_siswa' => $idSiswa,
            'p.id_tp'    => $idTp,
            'p.id_smt'   => $idSmt,
        ]);
        $this->db->order_by('p.id', 'ASC');
        $this->db->order_by('n.id', 'ASC');
        $rows = $this->db->get()->result();

        $grouped = [];
        foreach ($rows as $r) {
            $pid = (int)$r->id_projek;
            if (!isset($grouped[$pid])) {
                $grouped[$pid] = [
                    'projek'  => $r,
                    'dimensi' => [],
                    'catatan' => $r->catatan_proses,
                ];
            }
            $grouped[$pid]['dimensi'][] = $r;
            if (!empty($r->catatan_proses)) {
                $grouped[$pid]['catatan'] = $r->catatan_proses;
            }
        }
        return array_values($grouped);
    }
}
