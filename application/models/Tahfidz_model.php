<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tahfidz_model — Mutaba'ah Tahfidz/Tahsin Al-Qur'an & Jurnal Pembiasaan Karakter Harian
 */
class Tahfidz_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `thf_setoran` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `tanggal` DATE NOT NULL,
                `jenis` ENUM('ziyadah','murojaah','tahsin') NOT NULL DEFAULT 'ziyadah',
                `juz` INT(2) NOT NULL DEFAULT 30,
                `surah` VARCHAR(100) NOT NULL,
                `ayat_mulai` INT(4) NOT NULL DEFAULT 1,
                `ayat_selesai` INT(4) NOT NULL DEFAULT 10,
                `predikat` ENUM('Mumtaz','Jayyid Jiddan','Jayyid','Perlu Pembinaan') DEFAULT 'Jayyid Jiddan',
                `catatan_ustadz` VARCHAR(255) DEFAULT NULL,
                `id_guru_penguji` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_thf_setoran_siswa` (`id_siswa`, `id_tp`, `id_smt`),
                KEY `idx_thf_setoran_tgl` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `thf_pembiasaan` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_tp` INT(11) NOT NULL,
                `id_smt` INT(11) NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `tanggal` DATE NOT NULL,
                `sholat_dhuha` TINYINT(1) DEFAULT 0,
                `sholat_berjamaah` TINYINT(1) DEFAULT 0,
                `tadarus_literasi` TINYINT(1) DEFAULT 0,
                `infaq_peduli` TINYINT(1) DEFAULT 0,
                `adab_disiplin` TINYINT(1) DEFAULT 1,
                `catatan` VARCHAR(255) DEFAULT NULL,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_thf_pembiasaan` (`id_siswa`, `tanggal`),
                KEY `idx_thf_pemb_kelas` (`id_kelas`, `tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getStats(int $idTp, int $idSmt, string $tanggal): array
    {
        $totalSetoran = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->count_all_results('thf_setoran');
        $mumtaz = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'predikat' => 'Mumtaz'])->count_all_results('thf_setoran');
        $santriAktif = (int)$this->db->select('COUNT(DISTINCT id_siswa) AS c')->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->get('thf_setoran')->row()->c;
        $pembHariIni = (int)$this->db->where('tanggal', $tanggal)->count_all_results('thf_pembiasaan');

        return [
            'total_setoran' => $totalSetoran,
            'total_mumtaz'  => $mumtaz,
            'santri_aktif'  => $santriAktif,
            'pemb_hari_ini' => $pembHariIni,
        ];
    }

    public function getSetoranList(int $idTp, int $idSmt, int $idSiswa = 0, int $limit = 150): array
    {
        $this->db->select('t.*, s.nama AS nama_siswa, s.nis, g.nama_guru AS nama_penguji');
        $this->db->from('thf_setoran t');
        $this->db->join('master_siswa s', 's.id_siswa = t.id_siswa', 'left');
        $this->db->join('master_guru g', 'g.id_guru = t.id_guru_penguji', 'left');
        $this->db->where(['t.id_tp' => $idTp, 't.id_smt' => $idSmt]);
        if ($idSiswa > 0) {
            $this->db->where('t.id_siswa', $idSiswa);
        }
        $this->db->order_by('t.tanggal', 'DESC');
        $this->db->order_by('t.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function saveSetoran(array $data): int
    {
        $validJenis = ['ziyadah', 'murojaah', 'tahsin'];
        $validPred = ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Perlu Pembinaan'];

        $payload = [
            'id_tp'           => (int)$data['id_tp'],
            'id_smt'          => (int)$data['id_smt'],
            'id_siswa'        => (int)$data['id_siswa'],
            'tanggal'         => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'jenis'           => in_array(($data['jenis'] ?? ''), $validJenis, true) ? $data['jenis'] : 'ziyadah',
            'juz'             => max(1, min(30, (int)($data['juz'] ?? 30))),
            'surah'           => trim((string)($data['surah'] ?? '')),
            'ayat_mulai'      => max(1, (int)($data['ayat_mulai'] ?? 1)),
            'ayat_selesai'    => max(1, (int)($data['ayat_selesai'] ?? 1)),
            'predikat'        => in_array(($data['predikat'] ?? ''), $validPred, true) ? $data['predikat'] : 'Jayyid Jiddan',
            'catatan_ustadz'  => trim((string)($data['catatan_ustadz'] ?? '')),
            'id_guru_penguji' => !empty($data['id_guru_penguji']) ? (int)$data['id_guru_penguji'] : null,
        ];
        $this->db->insert('thf_setoran', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteSetoran(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('thf_setoran');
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

    public function getPembiasaanMap(int $idKelas, string $tanggal): array
    {
        $rows = $this->db->where(['id_kelas' => $idKelas, 'tanggal' => $tanggal])->get('thf_pembiasaan')->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_siswa] = $r;
        }
        return $map;
    }

    public function savePembiasaanBulk(int $idTp, int $idSmt, int $idKelas, string $tanggal, array $siswaIds, array $post, int $userId): int
    {
        $saved = 0;
        foreach ($siswaIds as $rawSid) {
            $sid = (int)$rawSid;
            if ($sid <= 0) continue;

            $existing = $this->db->get_where('thf_pembiasaan', ['id_siswa' => $sid, 'tanggal' => $tanggal])->row();
            $payload = [
                'id_tp'            => $idTp,
                'id_smt'           => $idSmt,
                'id_kelas'         => $idKelas,
                'id_siswa'         => $sid,
                'tanggal'          => $tanggal,
                'sholat_dhuha'     => !empty($post['dhuha'][$sid]) ? 1 : 0,
                'sholat_berjamaah' => !empty($post['jamaah'][$sid]) ? 1 : 0,
                'tadarus_literasi' => !empty($post['tadarus'][$sid]) ? 1 : 0,
                'infaq_peduli'     => !empty($post['infaq'][$sid]) ? 1 : 0,
                'adab_disiplin'    => !empty($post['adab'][$sid]) ? 1 : 0,
                'catatan'          => trim((string)($post['catatan'][$sid] ?? '')),
                'updated_by'       => $userId,
            ];
            if ($existing) {
                $this->db->where('id', (int)$existing->id)->update('thf_pembiasaan', $payload);
            } else {
                $this->db->insert('thf_pembiasaan', $payload);
            }
            $saved++;
        }
        return $saved;
    }

    public function getRekapPembiasaanSiswa(int $idSiswa, int $idTp, int $idSmt): array
    {
        $sql = "
            SELECT COUNT(*) AS total_hari,
                   SUM(sholat_dhuha) AS dhuha,
                   SUM(sholat_berjamaah) AS jamaah,
                   SUM(tadarus_literasi) AS tadarus,
                   SUM(infaq_peduli) AS infaq,
                   SUM(adab_disiplin) AS adab
            FROM thf_pembiasaan
            WHERE id_siswa = ? AND id_tp = ? AND id_smt = ?
        ";
        $row = $this->db->query($sql, [$idSiswa, $idTp, $idSmt])->row();
        return [
            'total_hari' => (int)($row->total_hari ?? 0),
            'dhuha'      => (int)($row->dhuha ?? 0),
            'jamaah'     => (int)($row->jamaah ?? 0),
            'tadarus'    => (int)($row->tadarus ?? 0),
            'infaq'      => (int)($row->infaq ?? 0),
            'adab'       => (int)($row->adab ?? 0),
        ];
    }
}
