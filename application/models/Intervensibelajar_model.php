<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Intervensibelajar_model — Asesmen Diagnostik (Diferensiasi), Remedial & Pengayaan
 */
class Intervensibelajar_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `ib_diagnostik` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `gaya_belajar` ENUM('Visual','Auditori','Kinestetik','Campuran') DEFAULT 'Visual',
                `kesiapan_belajar` ENUM('Perlu Bimbingan','Cukup Siap','Sangat Siap') DEFAULT 'Cukup Siap',
                `minat_bakat` VARCHAR(200) DEFAULT NULL,
                `catatan_diferensiasi` VARCHAR(255) DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_ib_diag_siswa` (`id_tp`, `id_smt`, `id_siswa`),
                KEY `idx_ib_diag_kelas` (`id_tp`, `id_smt`, `id_kelas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `ib_remedial_pengayaan` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_mapel` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `jenis` ENUM('remedial','pengayaan') NOT NULL DEFAULT 'remedial',
                `sumber_nilai` VARCHAR(100) DEFAULT 'Sumatif / CBT',
                `nilai_awal` DECIMAL(5,2) DEFAULT NULL,
                `kktp_target` DECIMAL(5,2) DEFAULT 75.00,
                `bentuk_layanan` VARCHAR(150) DEFAULT 'Bimbingan Perorangan & Tugas Ulang',
                `jadwal_pelaksanaan` DATE DEFAULT NULL,
                `nilai_akhir` DECIMAL(5,2) DEFAULT NULL,
                `status` ENUM('terjadwal','proses','tuntas') DEFAULT 'terjadwal',
                `catatan_guru` TEXT DEFAULT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_ib_rem_ctx` (`id_tp`, `id_smt`, `jenis`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getStats(int $idTp, int $idSmt): array
    {
        $diag = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->count_all_results('ib_diagnostik');
        $remAktif = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'jenis' => 'remedial', 'status !=' => 'tuntas'])->count_all_results('ib_remedial_pengayaan');
        $remTuntas = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'jenis' => 'remedial', 'status' => 'tuntas'])->count_all_results('ib_remedial_pengayaan');
        $pengayaan = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'jenis' => 'pengayaan'])->count_all_results('ib_remedial_pengayaan');

        return [
            'total_diagnostik' => $diag,
            'remedial_aktif'   => $remAktif,
            'remedial_tuntas'  => $remTuntas,
            'total_pengayaan'  => $pengayaan,
        ];
    }

    public function getSiswaKelas(int $idKelas, int $idTp, int $idSmt): array
    {
        if ($idKelas <= 0) return [];
        return $this->db->select('s.id_siswa, s.nama, s.nis')
            ->from('kelas_siswa ks')
            ->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner')
            ->where(['ks.id_kelas' => $idKelas, 'ks.id_tp' => $idTp, 'ks.id_smt' => $idSmt])
            ->order_by('s.nama', 'ASC')->get()->result();
    }

    public function getDiagnostikMap(int $idTp, int $idSmt, int $idKelas): array
    {
        $rows = $this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'id_kelas' => $idKelas])->get('ib_diagnostik')->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_siswa] = $r;
        }
        return $map;
    }

    public function saveDiagnostikBulk(int $idTp, int $idSmt, int $idKelas, array $siswaIds, array $gaya, array $kesiapan, array $minat, array $catatan, int $userId): int
    {
        $validGaya = ['Visual', 'Auditori', 'Kinestetik', 'Campuran'];
        $validSiap = ['Perlu Bimbingan', 'Cukup Siap', 'Sangat Siap'];
        $saved = 0;

        foreach ($siswaIds as $rawSid) {
            $sid = (int)$rawSid;
            if ($sid <= 0) continue;

            $g = in_array(($gaya[$sid] ?? ''), $validGaya, true) ? $gaya[$sid] : 'Visual';
            $k = in_array(($kesiapan[$sid] ?? ''), $validSiap, true) ? $kesiapan[$sid] : 'Cukup Siap';
            $m = trim((string)($minat[$sid] ?? ''));
            $c = trim((string)($catatan[$sid] ?? ''));

            $existing = $this->db->get_where('ib_diagnostik', ['id_tp' => $idTp, 'id_smt' => $idSmt, 'id_siswa' => $sid])->row();
            $payload = [
                'id_tp'                => $idTp,
                'id_smt'               => $idSmt,
                'id_kelas'             => $idKelas,
                'id_siswa'             => $sid,
                'gaya_belajar'         => $g,
                'kesiapan_belajar'     => $k,
                'minat_bakat'          => $m,
                'catatan_diferensiasi' => $c,
                'updated_by'           => $userId,
            ];
            if ($existing) {
                $this->db->where('id', (int)$existing->id)->update('ib_diagnostik', $payload);
            } else {
                $this->db->insert('ib_diagnostik', $payload);
            }
            $saved++;
        }
        return $saved;
    }

    public function getProgramList(int $idTp, int $idSmt, string $jenis = '', int $idKelas = 0): array
    {
        $this->db->select('p.*, s.nama AS nama_siswa, s.nis, mk.nama_kelas, m.nama_mapel');
        $this->db->from('ib_remedial_pengayaan p');
        $this->db->join('master_siswa s', 's.id_siswa = p.id_siswa', 'left');
        $this->db->join('master_kelas mk', 'mk.id_kelas = p.id_kelas', 'left');
        $this->db->join('master_mapel m', 'm.id_mapel = p.id_mapel', 'left');
        $this->db->where(['p.id_tp' => $idTp, 'p.id_smt' => $idSmt]);
        if ($jenis !== '' && in_array($jenis, ['remedial', 'pengayaan'], true)) {
            $this->db->where('p.jenis', $jenis);
        }
        if ($idKelas > 0) {
            $this->db->where('p.id_kelas', $idKelas);
        }
        $this->db->order_by('p.id', 'DESC');
        $this->db->limit(150);
        return $this->db->get()->result();
    }

    /**
     * Auto-deteksi siswa dengan nilai di bawah KKTP dari tabel Rapor Merdeka (`rm_nilai_akhir`)
     * dan masukkan ke daftar program remedial secara otomatis.
     */
    public function pullRemedialFromRaporMerdeka(int $idTp, int $idSmt, float $kktpDefault, int $userId): int
    {
        if (!$this->db->table_exists('rm_nilai_akhir')) {
            return 0;
        }
        $rows = $this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])
            ->where('nilai_akhir <', $kktpDefault)
            ->get('rm_nilai_akhir')->result();

        $added = 0;
        foreach ($rows as $r) {
            $exists = $this->db->get_where('ib_remedial_pengayaan', [
                'id_tp'    => $idTp,
                'id_smt'   => $idSmt,
                'id_mapel' => (int)$r->id_mapel,
                'id_siswa' => (int)$r->id_siswa,
                'jenis'    => 'remedial',
            ])->row();
            if ($exists) continue;

            $this->db->insert('ib_remedial_pengayaan', [
                'id_tp'              => $idTp,
                'id_smt'             => $idSmt,
                'id_kelas'           => (int)$r->id_kelas,
                'id_mapel'           => (int)$r->id_mapel,
                'id_siswa'           => (int)$r->id_siswa,
                'jenis'              => 'remedial',
                'sumber_nilai'       => 'Auto-Deteksi Rapor Merdeka',
                'nilai_awal'         => (float)$r->nilai_akhir,
                'kktp_target'        => $kktpDefault,
                'bentuk_layanan'     => 'Bimbingan Kelompok Kecil & Tugas Perbaikan TP',
                'jadwal_pelaksanaan' => date('Y-m-d', strtotime('+3 days')),
                'status'             => 'terjadwal',
                'created_by'         => $userId,
            ]);
            $added++;
        }
        return $added;
    }

    public function saveProgram(array $data): int
    {
        $payload = [
            'id_tp'              => (int)$data['id_tp'],
            'id_smt'             => (int)$data['id_smt'],
            'id_kelas'           => (int)$data['id_kelas'],
            'id_mapel'           => (int)$data['id_mapel'],
            'id_siswa'           => (int)$data['id_siswa'],
            'jenis'              => ($data['jenis'] ?? 'remedial') === 'pengayaan' ? 'pengayaan' : 'remedial',
            'sumber_nilai'       => trim((string)($data['sumber_nilai'] ?? 'Sumatif / CBT')),
            'nilai_awal'         => isset($data['nilai_awal']) && $data['nilai_awal'] !== '' ? (float)$data['nilai_awal'] : null,
            'kktp_target'        => isset($data['kktp_target']) && $data['kktp_target'] !== '' ? (float)$data['kktp_target'] : 75.0,
            'bentuk_layanan'     => trim((string)($data['bentuk_layanan'] ?? 'Bimbingan Perorangan')),
            'jadwal_pelaksanaan' => !empty($data['jadwal_pelaksanaan']) ? $data['jadwal_pelaksanaan'] : date('Y-m-d'),
            'status'             => 'terjadwal',
            'catatan_guru'       => trim((string)($data['catatan_guru'] ?? '')),
            'created_by'         => isset($data['created_by']) ? (int)$data['created_by'] : null,
        ];
        $this->db->insert('ib_remedial_pengayaan', $payload);
        return (int)$this->db->insert_id();
    }

    public function updateHasil(int $id, float $nilaiAkhir, string $catatan = ''): bool
    {
        $row = $this->db->get_where('ib_remedial_pengayaan', ['id' => $id])->row();
        if (!$row) return false;
        $status = ($nilaiAkhir >= (float)$row->kktp_target) ? 'tuntas' : 'proses';
        return (bool)$this->db->where('id', $id)->update('ib_remedial_pengayaan', [
            'nilai_akhir'  => max(0, min(100, $nilaiAkhir)),
            'status'       => $status,
            'catatan_guru' => trim($catatan),
        ]);
    }

    public function deleteProgram(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('ib_remedial_pengayaan');
    }
}
