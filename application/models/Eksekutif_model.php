<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Eksekutif_model — Executive Decision Dashboard Kepala Sekolah & Early Warning System (EWS)
 * Mengagregasi KPI lintas modul secara defensif (cek keberadaan tabel terlebih dahulu)
 * serta mendeteksi siswa berisiko akademik/karakter/keuangan untuk intervensi dini.
 */
class Eksekutif_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `ews_tindak_lanjut` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `level_risiko` ENUM('kritis','sedang','pantau') DEFAULT 'sedang',
                `ringkasan_sinyal` VARCHAR(255) DEFAULT NULL,
                `rencana_intervensi` TEXT NOT NULL,
                `penanggung_jawab` VARCHAR(120) DEFAULT 'Wali Kelas & BK',
                `status` ENUM('terjadwal','berjalan','selesai') DEFAULT 'berjalan',
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_ews_siswa` (`id_siswa`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getExecutiveKpis(int $idTp, int $idSmt): array
    {
        $today = date('Y-m-d');
        $tahun = (int)date('Y');

        $totalSiswa = $this->db->table_exists('master_siswa') ? (int)$this->db->count_all('master_siswa') : 0;
        $totalGuru = $this->db->table_exists('master_guru') ? (int)$this->db->count_all('master_guru') : 0;
        $totalTendik = $this->db->table_exists('sdm_pegawai_profil')
            ? (int)$this->db->where(['jenis_ptk' => 'tendik', 'status_aktif' => 1])->count_all_results('sdm_pegawai_profil')
            : 0;
        $gtkHadirHariIni = $this->db->table_exists('sdm_presensi_harian')
            ? (int)$this->db->where('tanggal', $today)->where_in('status', ['hadir', 'terlambat'])->count_all_results('sdm_presensi_harian')
            : 0;

        $rataNilaiRm = 0;
        $siswaPerluBimbingan = 0;
        if ($this->db->table_exists('rm_nilai_akhir')) {
            $r = $this->db->select_avg('nilai_akhir')->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->get('rm_nilai_akhir')->row();
            $rataNilaiRm = $r && $r->nilai_akhir !== null ? round((float)$r->nilai_akhir, 1) : 0;
        }
        if ($this->db->table_exists('rm_nilai_tp')) {
            $siswaPerluBimbingan = (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'status_kktp' => 'perlu_bimbingan'])->count_all_results('rm_nilai_tp');
        }

        $projekP5 = $this->db->table_exists('rm_p5_projek')
            ? (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->count_all_results('rm_p5_projek')
            : 0;

        $disposisiAktif = $this->db->table_exists('tu_disposisi')
            ? (int)$this->db->where('status_tindak_lanjut !=', 'selesai')->count_all_results('tu_disposisi')
            : 0;

        $saldoInstitusi = 0;
        $serapanRkas = 0;
        if ($this->db->table_exists('keu_bku_transaksi') && $this->db->table_exists('keu_rkas_anggaran')) {
            $pagu = (int)($this->db->select_sum('pagu_anggaran')->where('tahun_anggaran', $tahun)->get('keu_rkas_anggaran')->row()->pagu_anggaran ?? 0);
            $masuk = (int)($this->db->select_sum('nominal')->where(['tahun_anggaran' => $tahun, 'jenis' => 'masuk', 'status_approval' => 'disetujui'])->get('keu_bku_transaksi')->row()->nominal ?? 0);
            $keluar = (int)($this->db->select_sum('nominal')->where(['tahun_anggaran' => $tahun, 'jenis' => 'keluar', 'status_approval' => 'disetujui'])->get('keu_bku_transaksi')->row()->nominal ?? 0);
            $saldoInstitusi = $masuk - $keluar;
            $serapanRkas = $pagu > 0 ? round(($keluar / $pagu) * 100, 1) : 0;
        }

        $bkAktif = $this->db->table_exists('bk_konseling')
            ? (int)$this->db->where_in('status_kasus', ['dalam_proses', 'pantau_lanjutan'])->count_all_results('bk_konseling')
            : 0;

        $remedialAktif = $this->db->table_exists('ib_remedial_pengayaan')
            ? (int)$this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'jenis' => 'remedial', 'status !=' => 'tuntas'])->count_all_results('ib_remedial_pengayaan')
            : 0;

        return [
            'total_siswa'           => $totalSiswa,
            'total_guru'            => $totalGuru,
            'total_tendik'          => $totalTendik,
            'gtk_hadir_hari_ini'    => $gtkHadirHariIni,
            'rata_nilai_rm'         => $rataNilaiRm,
            'tp_perlu_bimbingan'    => $siswaPerluBimbingan,
            'projek_p5'             => $projekP5,
            'disposisi_aktif'       => $disposisiAktif,
            'saldo_institusi'       => $saldoInstitusi,
            'serapan_rkas'          => $serapanRkas,
            'bk_aktif'              => $bkAktif,
            'remedial_aktif'        => $remedialAktif,
        ];
    }

    /**
     * Radar Early Warning System (EWS) Lintas Modul:
     * Menggabungkan sinyal nilai di bawah KKTP, kasus BK aktif, dan tunggakan SPP berat.
     */
    public function getEwsRadar(int $idTp, int $idSmt, int $limit = 30): array
    {
        $signals = [];

        // Sinyal 1: TP belum tercapai (Kurikulum Merdeka)
        if ($this->db->table_exists('rm_nilai_tp')) {
            $rows = $this->db->select('id_siswa, COUNT(*) AS cnt')
                ->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'status_kktp' => 'perlu_bimbingan'])
                ->group_by('id_siswa')->get('rm_nilai_tp')->result();
            foreach ($rows as $r) {
                $sid = (int)$r->id_siswa;
                $signals[$sid]['akademik'] = (int)$r->cnt;
            }
        }

        // Sinyal 2: Kasus Konseling BK aktif / urgensi tinggi
        if ($this->db->table_exists('bk_konseling')) {
            $rows = $this->db->select('id_siswa, COUNT(*) AS cnt')
                ->where_in('status_kasus', ['dalam_proses', 'pantau_lanjutan', 'alih_tangan_ahli'])
                ->group_by('id_siswa')->get('bk_konseling')->result();
            foreach ($rows as $r) {
                $sid = (int)$r->id_siswa;
                $signals[$sid]['bk'] = (int)$r->cnt;
            }
        }

        // Sinyal 3: Tunggakan SPP / Tagihan belum lunas >= 2 tagihan
        if ($this->db->table_exists('keu_tagihan')) {
            $rows = $this->db->select('id_siswa, COUNT(*) AS cnt')
                ->where_in('status', ['belum_bayar', 'sebagian'])
                ->group_by('id_siswa')
                ->having('COUNT(*) >=', 2)
                ->get('keu_tagihan')->result();
            foreach ($rows as $r) {
                $sid = (int)$r->id_siswa;
                $signals[$sid]['keuangan'] = (int)$r->cnt;
            }
        }

        if (empty($signals)) {
            return [];
        }

        $siswaIds = array_keys($signals);
        $siswaRows = $this->db->select('s.id_siswa, s.nama, s.nis, mk.nama_kelas')
            ->from('master_siswa s')
            ->join('kelas_siswa ks', 'ks.id_siswa = s.id_siswa AND ks.id_tp = ' . (int)$idTp . ' AND ks.id_smt = ' . (int)$idSmt, 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where_in('s.id_siswa', $siswaIds)
            ->get()->result();

        $result = [];
        foreach ($siswaRows as $s) {
            $sid = (int)$s->id_siswa;
            $sig = $signals[$sid] ?? [];
            $ak = (int)($sig['akademik'] ?? 0);
            $bk = (int)($sig['bk'] ?? 0);
            $keu = (int)($sig['keuangan'] ?? 0);

            $skor = ($ak * 20) + ($bk * 30) + ($keu * 15);
            $level = $skor >= 60 ? 'kritis' : ($skor >= 30 ? 'sedang' : 'pantau');

            $descParts = [];
            if ($ak > 0) $descParts[] = "{$ak} TP di bawah KKTP";
            if ($bk > 0) $descParts[] = "{$bk} kasus BK aktif";
            if ($keu > 0) $descParts[] = "{$keu} tagihan tertunggak";

            $result[] = (object)[
                'id_siswa'     => $sid,
                'nama_siswa'   => $s->nama,
                'nis'          => $s->nis,
                'nama_kelas'   => $s->nama_kelas ?: '-',
                'skor_risiko'  => min(100, $skor),
                'level_risiko' => $level,
                'sinyal_text'  => implode(' • ', $descParts),
            ];
        }

        usort($result, function ($a, $b) {
            return $b->skor_risiko <=> $a->skor_risiko;
        });

        return array_slice($result, 0, $limit);
    }

    public function getIntervensiList(int $limit = 50): array
    {
        $this->db->select('e.*, s.nama AS nama_siswa, s.nis');
        $this->db->from('ews_tindak_lanjut e');
        $this->db->join('master_siswa s', 's.id_siswa = e.id_siswa', 'left');
        $this->db->order_by('e.id', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result();
    }

    public function saveIntervensi(array $data): int
    {
        $payload = [
            'id_siswa'           => (int)$data['id_siswa'],
            'level_risiko'       => in_array(($data['level_risiko'] ?? ''), ['kritis', 'sedang', 'pantau'], true) ? $data['level_risiko'] : 'sedang',
            'ringkasan_sinyal'   => trim((string)($data['ringkasan_sinyal'] ?? '')),
            'rencana_intervensi' => trim((string)($data['rencana_intervensi'] ?? '')),
            'penanggung_jawab'   => trim((string)($data['penanggung_jawab'] ?? 'Wali Kelas & BK')),
            'status'             => 'berjalan',
            'created_by'         => isset($data['created_by']) ? (int)$data['created_by'] : null,
        ];
        $this->db->insert('ews_tindak_lanjut', $payload);
        return (int)$this->db->insert_id();
    }

    public function updateIntervensiStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['terjadwal', 'berjalan', 'selesai'], true)) $status = 'selesai';
        return (bool)$this->db->where('id', $id)->update('ews_tindak_lanjut', ['status' => $status]);
    }
}
