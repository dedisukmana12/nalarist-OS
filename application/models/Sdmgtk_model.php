<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sdmgtk_model — Presensi Harian & Manajemen SDM/GTK (Guru & Tenaga Kependidikan)
 * Menangani direktori Guru + Tendik, Presensi Harian GTK, Cuti/Izin/Dinas Luar,
 * Piket Substitusi (Guru Pengganti), serta PKG/SKP & Rekam Diklat (PKB).
 */
class Sdmgtk_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `sdm_pegawai_profil` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `jenis_ptk` ENUM('guru','tendik') NOT NULL DEFAULT 'guru',
                `id_guru` INT(11) DEFAULT NULL,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `nip` VARCHAR(50) DEFAULT NULL,
                `nuptk_pegid` VARCHAR(50) DEFAULT NULL,
                `jabatan` VARCHAR(120) DEFAULT 'Guru Mata Pelajaran',
                `unit_kerja` VARCHAR(100) DEFAULT 'Akademik',
                `status_kepegawaian` ENUM('PNS','PPPK','GTY','GTT','PTY','PTT') DEFAULT 'GTY',
                `pangkat_golongan` VARCHAR(50) DEFAULT NULL,
                `pendidikan_terakhir` VARCHAR(50) DEFAULT 'S1',
                `sertifikasi` ENUM('sudah','belum') DEFAULT 'belum',
                `tmt_kerja` DATE DEFAULT NULL,
                `no_hp` VARCHAR(30) DEFAULT NULL,
                `email` VARCHAR(120) DEFAULT NULL,
                `status_aktif` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_sdm_id_guru` (`id_guru`),
                KEY `idx_sdm_jenis` (`jenis_ptk`, `status_aktif`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        foreach (['beban_jtm_manual' => 'INT(11) DEFAULT NULL', 'tugas_tambahan_jtm' => 'INT(11) NOT NULL DEFAULT 0'] as $col => $def) {
            if (!$this->db->query("SHOW COLUMNS FROM `sdm_pegawai_profil` LIKE ?", [$col])->row()) {
                $this->db->query("ALTER TABLE `sdm_pegawai_profil` ADD COLUMN `{$col}` {$def}");
            }
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `sdm_presensi_harian` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_pegawai` INT(11) NOT NULL,
                `tanggal` DATE NOT NULL,
                `jam_masuk` TIME DEFAULT NULL,
                `jam_pulang` TIME DEFAULT NULL,
                `status` ENUM('hadir','terlambat','izin','sakit','cuti','dinas_luar','alpha') NOT NULL DEFAULT 'hadir',
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `dicatat_oleh` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_sdm_presensi` (`id_pegawai`, `tanggal`),
                KEY `idx_sdm_presensi_tgl` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `sdm_izin_cuti` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_pegawai` INT(11) NOT NULL,
                `jenis` ENUM('izin','sakit','cuti_tahunan','cuti_melahirkan','dinas_luar') NOT NULL DEFAULT 'izin',
                `tanggal_mulai` DATE NOT NULL,
                `tanggal_selesai` DATE NOT NULL,
                `alasan` TEXT NOT NULL,
                `bukti_url` VARCHAR(500) DEFAULT NULL,
                `status` ENUM('menunggu','disetujui','ditolak') DEFAULT 'menunggu',
                `approved_by` INT(11) DEFAULT NULL,
                `catatan_approval` VARCHAR(255) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_sdm_cuti_peg` (`id_pegawai`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `sdm_substitusi_piket` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) DEFAULT NULL,
                `id_smt` INT(11) DEFAULT NULL,
                `tanggal` DATE NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `jam_ke` VARCHAR(30) DEFAULT '1-2',
                `id_guru_berhalangan` INT(11) NOT NULL,
                `id_guru_pengganti` INT(11) NOT NULL,
                `alasan` VARCHAR(200) DEFAULT NULL,
                `materi_penugasan` TEXT DEFAULT NULL,
                `status` ENUM('terjadwal','terlaksana','batal') DEFAULT 'terjadwal',
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_sdm_sub_tgl` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `sdm_pkg_diklat` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_pegawai` INT(11) NOT NULL,
                `kategori` ENUM('pkg_skp','diklat_pkb') NOT NULL DEFAULT 'pkg_skp',
                `tahun` INT(4) NOT NULL,
                `judul` VARCHAR(200) NOT NULL,
                `penyelenggara` VARCHAR(150) DEFAULT NULL,
                `jp_diklat` INT(11) DEFAULT 0,
                `skor_pkg` DECIMAL(5,2) DEFAULT NULL,
                `predikat` VARCHAR(50) DEFAULT NULL,
                `bukti_url` VARCHAR(500) DEFAULT NULL,
                `catatan` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_sdm_pkg_peg` (`id_pegawai`, `kategori`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function syncFromMasterGuru(): int
    {
        $gurus = $this->db->select('id_guru, id_user, nama_guru, nip, nuptk, no_hp, email, status_aktif')->get('master_guru')->result();
        $hasIdUser = $this->db->field_exists('id_user', 'sdm_pegawai_profil');
        $inserted = 0;
        foreach ($gurus as $g) {
            $exists = $this->db->get_where('sdm_pegawai_profil', ['id_guru' => (int)$g->id_guru])->row();
            $activeInt = in_array(strtolower(trim((string)($g->status_aktif ?? '1'))), ['1', 'true', 'aktif', 'ya', 'yes'], true) ? 1 : 0;
            if (!$exists) {
                $row = [
                    'jenis_ptk'    => 'guru',
                    'id_guru'      => (int)$g->id_guru,
                    'nama_lengkap' => (string)$g->nama_guru,
                    'nip'          => (string)($g->nip ?? ''),
                    'nuptk_pegid'  => (string)($g->nuptk ?? ''),
                    'jabatan'      => 'Guru Mata Pelajaran',
                    'unit_kerja'   => 'Pendidik',
                    'no_hp'        => (string)($g->no_hp ?? ''),
                    'email'        => (string)($g->email ?? ''),
                    'status_aktif' => $activeInt,
                ];
                if ($hasIdUser) $row['id_user'] = !empty($g->id_user) ? (int)$g->id_user : null;
                $this->db->insert('sdm_pegawai_profil', $row);
                $inserted++;
            } elseif ($hasIdUser && empty($exists->id_user) && !empty($g->id_user)) {
                $this->db->where('id', (int)$exists->id)->update('sdm_pegawai_profil', ['id_user' => (int)$g->id_user]);
            }
        }
        return $inserted;
    }

    public function getStats(string $tanggal): array
    {
        $totalGuru = (int)$this->db->where(['jenis_ptk' => 'guru', 'status_aktif' => 1])->count_all_results('sdm_pegawai_profil');
        $totalTendik = (int)$this->db->where(['jenis_ptk' => 'tendik', 'status_aktif' => 1])->count_all_results('sdm_pegawai_profil');
        $hadirHariIni = (int)$this->db->where('tanggal', $tanggal)->where_in('status', ['hadir', 'terlambat'])->count_all_results('sdm_presensi_harian');
        $cutiMenunggu = (int)$this->db->where('status', 'menunggu')->count_all_results('sdm_izin_cuti');
        $subHariIni = (int)$this->db->where('tanggal', $tanggal)->count_all_results('sdm_substitusi_piket');

        return [
            'total_guru'     => $totalGuru,
            'total_tendik'   => $totalTendik,
            'hadir_hari_ini' => $hadirHariIni,
            'cuti_menunggu'  => $cutiMenunggu,
            'sub_hari_ini'   => $subHariIni,
        ];
    }

    public function getPegawaiList(string $jenis = ''): array
    {
        $hasIdUser = $this->db->field_exists('id_user', 'sdm_pegawai_profil');
        $userJoin = $hasIdUser
            ? 'u.id = COALESCE(sp.id_user, mg.id_user)'
            : 'u.id = mg.id_user';
        $this->db->select(
            "sp.*,
             COALESCE(NULLIF(mg.nama_guru, ''), sp.nama_lengkap) AS nama_lengkap,
             COALESCE(NULLIF(mg.nip, ''), sp.nip) AS nip,
             COALESCE(NULLIF(mg.nuptk, ''), sp.nuptk_pegid) AS nuptk_pegid,
             COALESCE(NULLIF(mg.no_hp, ''), sp.no_hp) AS no_hp,
             COALESCE(NULLIF(mg.email, ''), sp.email) AS email,
             CASE
               WHEN mg.id_guru IS NOT NULL AND mg.status_aktif IS NOT NULL
                 THEN IF(LOWER(TRIM(mg.status_aktif)) IN ('1','true','aktif','ya','yes'), 1, 0)
               ELSE sp.status_aktif
             END AS status_aktif,
             mg.kode_guru, mg.foto,
             COALESCE(u.username, mg.username) AS username,
             u.id AS linked_user_id, u.active AS user_active",
            false
        )
            ->from('sdm_pegawai_profil sp')
            ->join('master_guru mg', 'mg.id_guru = sp.id_guru', 'left')
            ->join('users u', $userJoin, 'left');
        if ($jenis !== '' && in_array($jenis, ['guru', 'tendik'], true)) {
            $this->db->where('sp.jenis_ptk', $jenis);
        }
        $this->db->order_by('sp.jenis_ptk', 'ASC');
        $this->db->order_by("COALESCE(NULLIF(mg.nama_guru, ''), sp.nama_lengkap)", 'ASC', false);
        $rows = $this->db->get()->result();
        foreach ($rows as $row) {
            $row->id = (int)$row->id;
            $row->id_guru = !empty($row->id_guru) ? (int)$row->id_guru : null;
            $row->status_aktif = (int)($row->status_aktif ?? 1);
            $row->linked_user_id = !empty($row->linked_user_id) ? (int)$row->linked_user_id : null;
            $row->has_account = $row->linked_user_id !== null;
            $row->user_active = $row->user_active !== null ? (int)$row->user_active : null;
        }
        return $rows;
    }

    public function getPegawaiByGuruId(int $idGuru)
    {
        if ($idGuru <= 0) return null;
        return $this->db->select(
            "sp.*,
             COALESCE(NULLIF(mg.nama_guru, ''), sp.nama_lengkap) AS nama_lengkap,
             COALESCE(NULLIF(mg.nip, ''), sp.nip) AS nip,
             COALESCE(NULLIF(mg.nuptk, ''), sp.nuptk_pegid) AS nuptk_pegid,
             COALESCE(NULLIF(mg.no_hp, ''), sp.no_hp) AS no_hp,
             COALESCE(NULLIF(mg.email, ''), sp.email) AS email",
            false
        )
            ->from('sdm_pegawai_profil sp')
            ->join('master_guru mg', 'mg.id_guru = sp.id_guru', 'left')
            ->where('sp.id_guru', $idGuru)
            ->get()->row();
    }

    public function savePegawai(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'jenis_ptk'           => ($data['jenis_ptk'] ?? 'guru') === 'tendik' ? 'tendik' : 'guru',
            'nama_lengkap'        => trim((string)($data['nama_lengkap'] ?? '')),
            'nip'                 => trim((string)($data['nip'] ?? '')),
            'nuptk_pegid'         => trim((string)($data['nuptk_pegid'] ?? '')),
            'jabatan'             => trim((string)($data['jabatan'] ?? 'Staf')),
            'unit_kerja'          => trim((string)($data['unit_kerja'] ?? 'Tata Usaha')),
            'status_kepegawaian'  => in_array(($data['status_kepegawaian'] ?? ''), ['PNS', 'PPPK', 'GTY', 'GTT', 'PTY', 'PTT'], true) ? $data['status_kepegawaian'] : 'GTY',
            'pangkat_golongan'    => trim((string)($data['pangkat_golongan'] ?? '')),
            'pendidikan_terakhir' => trim((string)($data['pendidikan_terakhir'] ?? 'S1')),
            'sertifikasi'         => ($data['sertifikasi'] ?? 'belum') === 'sudah' ? 'sudah' : 'belum',
            'tmt_kerja'           => !empty($data['tmt_kerja']) ? $data['tmt_kerja'] : null,
            'no_hp'               => trim((string)($data['no_hp'] ?? '')),
            'email'               => trim((string)($data['email'] ?? '')),
            'status_aktif'        => isset($data['status_aktif']) ? (int)$data['status_aktif'] : 1,
        ];
        if ($id > 0) {
            $this->db->where('id', $id)->update('sdm_pegawai_profil', $payload);
            return $id;
        }
        $this->db->insert('sdm_pegawai_profil', $payload);
        return (int)$this->db->insert_id();
    }

    public function deletePegawai(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('sdm_pegawai_profil');
    }

    public function getPresensiByDate(string $tanggal): array
    {
        $rows = $this->db->where('tanggal', $tanggal)->get('sdm_presensi_harian')->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_pegawai] = $r;
        }
        return $map;
    }

    public function savePresensi(int $idPegawai, string $tanggal, string $status, ?string $jamMasuk, ?string $jamPulang, string $ket, int $userId): bool
    {
        $valid = ['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'dinas_luar', 'alpha'];
        if (!in_array($status, $valid, true)) $status = 'hadir';

        $existing = $this->db->get_where('sdm_presensi_harian', [
            'id_pegawai' => $idPegawai,
            'tanggal'    => $tanggal,
        ])->row();

        $payload = [
            'id_pegawai'   => $idPegawai,
            'tanggal'      => $tanggal,
            'jam_masuk'    => $jamMasuk ?: null,
            'jam_pulang'   => $jamPulang ?: null,
            'status'       => $status,
            'keterangan'   => trim($ket),
            'dicatat_oleh' => $userId,
        ];

        if ($existing) {
            return (bool)$this->db->where('id', (int)$existing->id)->update('sdm_presensi_harian', $payload);
        }
        return (bool)$this->db->insert('sdm_presensi_harian', $payload);
    }

    public function getRekapBulanan(string $bulanYm): array
    {
        $start = $bulanYm . '-01';
        $end = date('Y-m-t', strtotime($start));
        $sql = "
            SELECT p.id, COALESCE(NULLIF(mg.nama_guru, ''), p.nama_lengkap) AS nama_lengkap, p.jenis_ptk, p.jabatan, p.status_kepegawaian,
                   SUM(CASE WHEN h.status = 'hadir' THEN 1 ELSE 0 END) AS jml_hadir,
                   SUM(CASE WHEN h.status = 'terlambat' THEN 1 ELSE 0 END) AS jml_terlambat,
                   SUM(CASE WHEN h.status = 'izin' THEN 1 ELSE 0 END) AS jml_izin,
                   SUM(CASE WHEN h.status = 'sakit' THEN 1 ELSE 0 END) AS jml_sakit,
                   SUM(CASE WHEN h.status = 'cuti' THEN 1 ELSE 0 END) AS jml_cuti,
                   SUM(CASE WHEN h.status = 'dinas_luar' THEN 1 ELSE 0 END) AS jml_dinas,
                   SUM(CASE WHEN h.status = 'alpha' THEN 1 ELSE 0 END) AS jml_alpha
            FROM sdm_pegawai_profil p
            LEFT JOIN master_guru mg ON mg.id_guru = p.id_guru
            LEFT JOIN sdm_presensi_harian h ON h.id_pegawai = p.id AND h.tanggal BETWEEN ? AND ?
            WHERE p.status_aktif = 1
            GROUP BY p.id
            ORDER BY p.jenis_ptk ASC, COALESCE(NULLIF(mg.nama_guru, ''), p.nama_lengkap) ASC
        ";
        return $this->db->query($sql, [$start, $end])->result();
    }

    public function getIzinCutiList(int $limit = 100): array
    {
        $this->db->select("c.*, COALESCE(NULLIF(mg.nama_guru, ''), p.nama_lengkap) AS nama_lengkap, p.jabatan, p.jenis_ptk", false);
        $this->db->from('sdm_izin_cuti c');
        $this->db->join('sdm_pegawai_profil p', 'p.id = c.id_pegawai', 'inner');
        $this->db->join('master_guru mg', 'mg.id_guru = p.id_guru', 'left');
        $this->db->order_by('c.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function saveIzinCuti(array $data): int
    {
        $payload = [
            'id_pegawai'      => (int)$data['id_pegawai'],
            'jenis'           => in_array(($data['jenis'] ?? ''), ['izin', 'sakit', 'cuti_tahunan', 'cuti_melahirkan', 'dinas_luar'], true) ? $data['jenis'] : 'izin',
            'tanggal_mulai'   => $data['tanggal_mulai'] ?: date('Y-m-d'),
            'tanggal_selesai' => $data['tanggal_selesai'] ?: date('Y-m-d'),
            'alasan'          => trim((string)($data['alasan'] ?? '')),
            'bukti_url'       => trim((string)($data['bukti_url'] ?? '')),
            'status'          => 'menunggu',
        ];
        $this->db->insert('sdm_izin_cuti', $payload);
        return (int)$this->db->insert_id();
    }

    public function prosesIzinCuti(int $id, string $status, string $catatan, int $approverId): bool
    {
        $row = $this->db->get_where('sdm_izin_cuti', ['id' => $id])->row();
        if (!$row) return false;
        $statusClean = $status === 'disetujui' ? 'disetujui' : 'ditolak';

        $this->db->where('id', $id)->update('sdm_izin_cuti', [
            'status'           => $statusClean,
            'approved_by'      => $approverId,
            'catatan_approval' => trim($catatan),
        ]);

        // Otomatis isi presensi harian ketika disetujui
        if ($statusClean === 'disetujui') {
            $mapStatus = [
                'izin'            => 'izin',
                'sakit'           => 'sakit',
                'cuti_tahunan'    => 'cuti',
                'cuti_melahirkan' => 'cuti',
                'dinas_luar'      => 'dinas_luar',
            ];
            $presStatus = $mapStatus[$row->jenis] ?? 'izin';
            $cur = strtotime((string)$row->tanggal_mulai);
            $end = strtotime((string)$row->tanggal_selesai);
            $guard = 0;
            while ($cur !== false && $end !== false && $cur <= $end && $guard < 60) {
                $this->savePresensi((int)$row->id_pegawai, date('Y-m-d', $cur), $presStatus, null, null, 'Disetujui: ' . $row->alasan, $approverId);
                $cur = strtotime('+1 day', $cur);
                $guard++;
            }
        }
        return true;
    }

    public function getSubstitusiList(int $limit = 100): array
    {
        $this->db->select('s.*, mk.nama_kelas, m.nama_mapel, g1.nama_guru AS guru_berhalangan, g2.nama_guru AS guru_pengganti');
        $this->db->from('sdm_substitusi_piket s');
        $this->db->join('master_kelas mk', 'mk.id_kelas = s.id_kelas', 'left');
        $this->db->join('master_mapel m', 'm.id_mapel = s.id_mapel', 'left');
        $this->db->join('master_guru g1', 'g1.id_guru = s.id_guru_berhalangan', 'left');
        $this->db->join('master_guru g2', 'g2.id_guru = s.id_guru_pengganti', 'left');
        $this->db->order_by('s.tanggal', 'DESC');
        $this->db->order_by('s.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function saveSubstitusi(array $data): int
    {
        $payload = [
            'id_tp'               => !empty($data['id_tp']) ? (int)$data['id_tp'] : null,
            'id_smt'              => !empty($data['id_smt']) ? (int)$data['id_smt'] : null,
            'tanggal'             => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'id_kelas'            => (int)$data['id_kelas'],
            'id_mapel'            => (int)$data['id_mapel'],
            'jam_ke'              => trim((string)($data['jam_ke'] ?? '1-2')),
            'id_guru_berhalangan' => (int)$data['id_guru_berhalangan'],
            'id_guru_pengganti'   => (int)$data['id_guru_pengganti'],
            'alasan'              => trim((string)($data['alasan'] ?? '')),
            'materi_penugasan'    => trim((string)($data['materi_penugasan'] ?? '')),
            'status'              => 'terjadwal',
            'created_by'          => !empty($data['created_by']) ? (int)$data['created_by'] : null,
        ];
        $this->db->insert('sdm_substitusi_piket', $payload);
        return (int)$this->db->insert_id();
    }

    public function updateSubstitusiStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['terjadwal', 'terlaksana', 'batal'], true)) $status = 'terlaksana';
        return (bool)$this->db->where('id', $id)->update('sdm_substitusi_piket', ['status' => $status]);
    }

    public function deleteSubstitusi(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('sdm_substitusi_piket');
    }

    public function getPkgDiklatList(int $limit = 100): array
    {
        $this->db->select("d.*, COALESCE(NULLIF(mg.nama_guru, ''), p.nama_lengkap) AS nama_lengkap, p.jabatan, p.jenis_ptk", false);
        $this->db->from('sdm_pkg_diklat d');
        $this->db->join('sdm_pegawai_profil p', 'p.id = d.id_pegawai', 'inner');
        $this->db->join('master_guru mg', 'mg.id_guru = p.id_guru', 'left');
        $this->db->order_by('d.tahun', 'DESC');
        $this->db->order_by('d.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function savePkgDiklat(array $data): int
    {
        $skor = isset($data['skor_pkg']) && $data['skor_pkg'] !== '' ? (float)$data['skor_pkg'] : null;
        $predikat = trim((string)($data['predikat'] ?? ''));
        if ($predikat === '' && $skor !== null) {
            $predikat = $skor >= 91 ? 'Amat Baik' : ($skor >= 76 ? 'Baik' : ($skor >= 61 ? 'Cukup' : 'Perlu Pembinaan'));
        }
        $payload = [
            'id_pegawai'    => (int)$data['id_pegawai'],
            'kategori'      => ($data['kategori'] ?? 'pkg_skp') === 'diklat_pkb' ? 'diklat_pkb' : 'pkg_skp',
            'tahun'         => (int)($data['tahun'] ?: date('Y')),
            'judul'         => trim((string)($data['judul'] ?? '')),
            'penyelenggara' => trim((string)($data['penyelenggara'] ?? '')),
            'jp_diklat'     => (int)($data['jp_diklat'] ?? 0),
            'skor_pkg'      => $skor,
            'predikat'      => $predikat,
            'bukti_url'     => trim((string)($data['bukti_url'] ?? '')),
            'catatan'       => trim((string)($data['catatan'] ?? '')),
        ];
        $this->db->insert('sdm_pkg_diklat', $payload);
        return (int)$this->db->insert_id();
    }

    public function deletePkgDiklat(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('sdm_pkg_diklat');
    }
}
