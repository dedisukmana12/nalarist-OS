<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ppdb_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    private function ensureTables()
    {
        // Safety migration if tables not yet created
        $this->db->query("CREATE TABLE IF NOT EXISTS `ppdb_gelombang` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `nama` VARCHAR(100) NOT NULL,
            `id_tp` INT(11) NOT NULL,
            `tgl_mulai` DATE NOT NULL,
            `tgl_selesai` DATE NOT NULL,
            `tgl_pengumuman` DATE NULL,
            `kuota` INT(11) UNSIGNED NOT NULL DEFAULT 100,
            `biaya_daftar` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `keterangan` TEXT NULL,
            `aktif` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `ppdb_jalur` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `kode` VARCHAR(30) NOT NULL UNIQUE,
            `nama` VARCHAR(100) NOT NULL,
            `deskripsi` TEXT NULL,
            `syarat_khusus` TEXT NULL,
            `aktif` TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `ppdb_peserta` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `no_peserta` VARCHAR(40) NOT NULL UNIQUE,
            `gelombang_id` INT(11) UNSIGNED NOT NULL,
            `jalur_id` INT(11) UNSIGNED NOT NULL,
            `nisn` VARCHAR(20) NOT NULL,
            `nik` VARCHAR(30) NULL,
            `nama_lengkap` VARCHAR(150) NOT NULL,
            `jenis_kelamin` ENUM('L','P') NOT NULL DEFAULT 'L',
            `tempat_lahir` VARCHAR(100) NULL,
            `tanggal_lahir` DATE NULL,
            `agama` VARCHAR(20) NULL DEFAULT 'Islam',
            `sekolah_asal` VARCHAR(120) NULL,
            `no_hp` VARCHAR(20) NOT NULL,
            `email` VARCHAR(150) NULL,
            `alamat_lengkap` TEXT NULL,
            `rt` VARCHAR(5) NULL,
            `rw` VARCHAR(5) NULL,
            `kelurahan` VARCHAR(100) NULL,
            `kecamatan` VARCHAR(100) NULL,
            `kabupaten` VARCHAR(100) NULL,
            `provinsi` VARCHAR(100) NULL,
            `nama_ayah` VARCHAR(150) NULL,
            `pekerjaan_ayah` VARCHAR(100) NULL,
            `nohp_ayah` VARCHAR(20) NULL,
            `nama_ibu` VARCHAR(150) NULL,
            `pekerjaan_ibu` VARCHAR(100) NULL,
            `nohp_ibu` VARCHAR(20) NULL,
            `nama_wali` VARCHAR(150) NULL,
            `nohp_wali` VARCHAR(20) NULL,
            `biaya_daftar` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `status_bayar` ENUM('belum_bayar','menunggu_verifikasi','lunas','gratis') NOT NULL DEFAULT 'belum_bayar',
            `bukti_bayar` VARCHAR(255) NULL,
            `metode_bayar_id` INT(11) UNSIGNED NULL,
            `tgl_bayar` DATETIME NULL,
            `status_berkas` ENUM('belum_lengkap','menunggu_verifikasi','lengkap','perlu_revisi') NOT NULL DEFAULT 'belum_lengkap',
            `catatan_berkas` TEXT NULL,
            `nilai_tes` DECIMAL(6,2) NULL,
            `catatan_seleksi` TEXT NULL,
            `status_kelulusan` ENUM('proses','lulus','cadangan','tidak_lulus') NOT NULL DEFAULT 'proses',
            `status_daftar_ulang` ENUM('belum','menunggu_verifikasi','selesai') NOT NULL DEFAULT 'belum',
            `id_siswa_migrasi` INT(11) NULL,
            `id_kelas_diterima` INT(11) NULL,
            `migrated_at` DATETIME NULL,
            `auth_pin` VARCHAR(255) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_gelombang (gelombang_id),
            INDEX idx_jalur (jalur_id),
            INDEX idx_nisn (nisn),
            INDEX idx_status_kelulusan (status_kelulusan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `ppdb_berkas` (
            `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `peserta_id` INT(11) UNSIGNED NOT NULL,
            `jenis_berkas` ENUM('kartu_keluarga','akta_kelahiran','ijazah_skhun','rapor','pas_foto','sertifikat_prestasi','kip_pkh','lainnya') NOT NULL,
            `nama_file` VARCHAR(255) NOT NULL,
            `path_file` VARCHAR(255) NOT NULL,
            `ukuran_kb` INT(11) NOT NULL DEFAULT 0,
            `status_verifikasi` ENUM('menunggu','valid','tidak_valid') NOT NULL DEFAULT 'menunggu',
            `catatan` VARCHAR(255) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_peserta (peserta_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    public function getActiveGelombang()
    {
        $today = date('Y-m-d');
        return $this->db->where('aktif', 1)
            ->where('tgl_mulai <=', $today)
            ->where('tgl_selesai >=', $today)
            ->order_by('id', 'DESC')
            ->get('ppdb_gelombang')
            ->row();
    }

    public function getAllGelombang()
    {
        return $this->db->order_by('id', 'DESC')->get('ppdb_gelombang')->result();
    }

    public function getAllJalur($onlyActive = true)
    {
        if ($onlyActive) $this->db->where('aktif', 1);
        return $this->db->order_by('id', 'ASC')->get('ppdb_jalur')->result();
    }

    public function generateNoPeserta($gelombangId)
    {
        $prefix = 'PPDB-' . date('y') . str_pad($gelombangId, 2, '0', STR_PAD_LEFT) . '-';
        $last = $this->db->select('no_peserta')
            ->like('no_peserta', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('ppdb_peserta')
            ->row();

        $seq = 1;
        if ($last) {
            $num = (int)str_replace($prefix, '', $last->no_peserta);
            $seq = $num + 1;
        }
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    public function registerPeserta($payload)
    {
        $gelombang = $this->db->get_where('ppdb_gelombang', ['id' => (int)$payload['gelombang_id']])->row();
        if (!$gelombang) return ['status' => false, 'message' => 'Gelombang pendaftaran tidak ditemukan.'];

        $noPeserta = $this->generateNoPeserta($gelombang->id);
        $pin = str_pad((string)mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        $data = [
            'no_peserta'    => $noPeserta,
            'gelombang_id'  => (int)$gelombang->id,
            'jalur_id'      => (int)$payload['jalur_id'],
            'nisn'          => trim($payload['nisn']),
            'nik'           => trim($payload['nik'] ?? ''),
            'nama_lengkap'  => trim($payload['nama_lengkap']),
            'jenis_kelamin' => in_array($payload['jenis_kelamin'] ?? 'L', ['L', 'P']) ? $payload['jenis_kelamin'] : 'L',
            'tempat_lahir'  => trim($payload['tempat_lahir'] ?? ''),
            'tanggal_lahir' => !empty($payload['tanggal_lahir']) ? $payload['tanggal_lahir'] : null,
            'agama'         => trim($payload['agama'] ?? 'Islam'),
            'sekolah_asal'  => trim($payload['sekolah_asal'] ?? ''),
            'no_hp'         => trim($payload['no_hp']),
            'email'         => trim($payload['email'] ?? ''),
            'alamat_lengkap'=> trim($payload['alamat_lengkap'] ?? ''),
            'nama_ayah'     => trim($payload['nama_ayah'] ?? ''),
            'nohp_ayah'     => trim($payload['nohp_ayah'] ?? ''),
            'nama_ibu'      => trim($payload['nama_ibu'] ?? ''),
            'nohp_ibu'      => trim($payload['nohp_ibu'] ?? ''),
            'biaya_daftar'  => (float)$gelombang->biaya_daftar,
            'status_bayar'  => ((float)$gelombang->biaya_daftar <= 0) ? 'gratis' : 'belum_bayar',
            'auth_pin'      => $pin,
            'created_at'    => date('Y-m-d H:i:s'),
        ];

        $this->db->insert('ppdb_peserta', $data);
        $insertId = (int)$this->db->insert_id();

        return [
            'status'     => true,
            'peserta_id' => $insertId,
            'no_peserta' => $noPeserta,
            'auth_pin'   => $pin,
            'message'    => 'Pendaftaran awal berhasil disimpan!',
        ];
    }

    public function getPesertaByAuth($noPeserta, $authPin)
    {
        return $this->db->select('p.*, g.nama AS nama_gelombang, g.biaya_daftar AS biaya_gelombang, j.nama AS nama_jalur')
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'inner')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'inner')
            ->where('p.no_peserta', trim($noPeserta))
            ->where('p.auth_pin', trim($authPin))
            ->get()
            ->row();
    }

    public function getPesertaById($id)
    {
        return $this->db->select('p.*, g.nama AS nama_gelombang, j.nama AS nama_jalur, mk.nama_kelas AS kelas_diterima')
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left')
            ->join('master_kelas mk', 'mk.id_kelas = p.id_kelas_diterima', 'left')
            ->where('p.id', (int)$id)
            ->get()
            ->row();
    }

    public function getBerkasPeserta($pesertaId)
    {
        return $this->db->where('peserta_id', (int)$pesertaId)->get('ppdb_berkas')->result();
    }

    public function getSummaryStats($gelombangId = null)
    {
        $this->db->from('ppdb_peserta');
        if ($gelombangId) $this->db->where('gelombang_id', (int)$gelombangId);

        $total = $this->db->count_all_results('', false);
        $lunas = $this->db->where_in('status_bayar', ['lunas', 'gratis'])->count_all_results('', false);
        $lulus = $this->db->where('status_kelulusan', 'lulus')->count_all_results('', false);
        $migrasi = $this->db->where('id_siswa_migrasi IS NOT NULL', null, false)->count_all_results();

        return [
            'total_pendaftar' => $total,
            'lunas_bayar'     => $lunas,
            'lulus_seleksi'   => $lulus,
            'sudah_migrasi'   => $migrasi,
        ];
    }

    /* ---------------- Admin & Panitia PPDB ---------------- */

    public function getAdminPesertaList($filters = [], $limit = 500)
    {
        $hasRef = $this->db->table_exists('ppdb_referrers') && $this->db->field_exists('referrer_id', 'ppdb_peserta');
        $select = 'p.*, g.nama AS nama_gelombang, j.nama AS nama_jalur, mk.nama_kelas AS kelas_diterima,
                   (SELECT COUNT(*) FROM ppdb_berkas b WHERE b.peserta_id = p.id) AS total_berkas';
        if ($hasRef) {
            $select .= ', r.nama AS referrer_nama, r.kode AS referrer_kode';
        }
        $this->db->select($select, false)
            ->from('ppdb_peserta p')
            ->join('ppdb_gelombang g', 'g.id = p.gelombang_id', 'left')
            ->join('ppdb_jalur j', 'j.id = p.jalur_id', 'left')
            ->join('master_kelas mk', 'mk.id_kelas = p.id_kelas_diterima', 'left');
        if ($hasRef) {
            $this->db->join('ppdb_referrers r', 'r.id = p.referrer_id', 'left');
        }

        if (!empty($filters['gelombang_id'])) $this->db->where('p.gelombang_id', (int)$filters['gelombang_id']);
        if (!empty($filters['jalur_id'])) $this->db->where('p.jalur_id', (int)$filters['jalur_id']);
        if (!empty($filters['status_bayar'])) $this->db->where('p.status_bayar', $filters['status_bayar']);
        if (!empty($filters['status_kelulusan'])) $this->db->where('p.status_kelulusan', $filters['status_kelulusan']);
        if (!empty($filters['q'])) {
            $q = trim($filters['q']);
            $this->db->group_start()
                ->like('p.nama_lengkap', $q)
                ->or_like('p.nisn', $q)
                ->or_like('p.no_peserta', $q)
                ->or_like('p.sekolah_asal', $q)
                ->group_end();
        }

        $this->db->order_by('p.id', 'DESC');
        if ($limit > 0) $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    public function verifikasiBayarPeserta($pesertaId, $approve = true)
    {
        $status = $approve ? 'lunas' : 'belum_bayar';
        $this->db->where('id', (int)$pesertaId)->update('ppdb_peserta', [
            'status_bayar' => $status,
        ]);
        return ['status' => true, 'message' => $approve ? 'Pembayaran peserta disahkan (LUNAS).' : 'Pembayaran ditolak / dibatalkan.'];
    }

    public function updateKelulusan($pesertaId, $statusKelulusan, $nilaiTes = null, $catatan = '')
    {
        $payload = ['status_kelulusan' => $statusKelulusan];
        if ($nilaiTes !== null) $payload['nilai_tes'] = (float)$nilaiTes;
        if (!empty($catatan)) $payload['catatan_seleksi'] = trim($catatan);

        $this->db->where('id', (int)$pesertaId)->update('ppdb_peserta', $payload);
        return ['status' => true, 'message' => 'Status seleksi berhasil diperbarui.'];
    }

    /**
     * Promote Peserta Lulus (yang sudah Daftar Ulang) ke Master Siswa via Ppdb_governance_service.
     * Kept for backward compatibility with legacy callers while enforcing all governance invariants.
     */
    public function migrateToMasterSiswa($pesertaId, $idKelasAwal, $idTp, $actorUserId = 0, $confirm = true)
    {
        $this->load->library('Ppdb_governance_service', null, 'ppdb_gov');
        $res = $this->ppdb_gov->promoteToMasterSiswa((int)$pesertaId, (int)$idKelasAwal, (int)$idTp, (int)$actorUserId, [
            'confirm_promotion' => (bool)$confirm,
        ]);
        if (empty($res['ok'])) {
            return ['status' => false, 'code' => $res['code'] ?? 'ERROR', 'message' => $res['message'] ?? 'Promosi gagal.'];
        }
        return [
            'status'   => true,
            'id_siswa' => $res['id_siswa'],
            'nis'      => $res['nis'],
            'username' => $res['username'],
            'message'  => $res['message'],
        ];
    }
}
