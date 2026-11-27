<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keuanganinstitusi_model — Keuangan Institusi Sekolah/Madrasah
 * Menangani RKAS / e-RKAM (8 SNP), Buku Kas Umum (Penerimaan BOS/BOP/Hibah & Pengeluaran Operasional),
 * alur approval pengeluaran, serta Payroll / Honorarium GTK.
 */
class Keuanganinstitusi_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_rkas_anggaran` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `tahun_anggaran` INT(4) NOT NULL,
                `standar_snp` VARCHAR(100) NOT NULL,
                `kode_rekening` VARCHAR(40) DEFAULT NULL,
                `uraian_kegiatan` VARCHAR(255) NOT NULL,
                `sumber_dana` ENUM('BOS','BOP','Komite','Yayasan','Hibah','Lainnya') NOT NULL DEFAULT 'BOS',
                `pagu_anggaran` BIGINT NOT NULL DEFAULT 0,
                `status` ENUM('draft','disahkan') DEFAULT 'disahkan',
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_rkas_tahun` (`tahun_anggaran`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_bku_transaksi` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `tahun_anggaran` INT(4) NOT NULL,
                `tanggal` DATE NOT NULL,
                `jenis` ENUM('masuk','keluar') NOT NULL DEFAULT 'keluar',
                `id_rkas` INT(11) DEFAULT NULL,
                `sumber_dana` ENUM('BOS','BOP','Komite','Yayasan','Hibah','Lainnya') NOT NULL DEFAULT 'BOS',
                `kategori_beban` VARCHAR(100) DEFAULT 'Operasional',
                `nomor_bukti` VARCHAR(60) DEFAULT NULL,
                `uraian` VARCHAR(255) NOT NULL,
                `nominal` BIGINT NOT NULL DEFAULT 0,
                `status_approval` ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
                `approved_by` INT(11) DEFAULT NULL,
                `bukti_url` VARCHAR(500) DEFAULT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_bku_tahun_jenis` (`tahun_anggaran`, `jenis`, `status_approval`),
                KEY `idx_bku_rkas` (`id_rkas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_payroll_slip` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `bulan` VARCHAR(7) NOT NULL,
                `id_pegawai` INT(11) NOT NULL,
                `nama_pegawai` VARCHAR(150) NOT NULL,
                `jabatan` VARCHAR(120) DEFAULT NULL,
                `gaji_pokok` BIGINT NOT NULL DEFAULT 0,
                `tunjangan_jabatan` BIGINT NOT NULL DEFAULT 0,
                `honor_mengajar` BIGINT NOT NULL DEFAULT 0,
                `potongan` BIGINT NOT NULL DEFAULT 0,
                `total_bersih` BIGINT NOT NULL DEFAULT 0,
                `status_bayar` ENUM('draft','dibayar') DEFAULT 'draft',
                `tanggal_bayar` DATE DEFAULT NULL,
                `catatan` VARCHAR(255) DEFAULT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_payroll_bulan_peg` (`bulan`, `id_pegawai`),
                KEY `idx_payroll_bulan` (`bulan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getSummary(int $tahun): array
    {
        $pagu = (int)($this->db->select_sum('pagu_anggaran')->where('tahun_anggaran', $tahun)->get('keu_rkas_anggaran')->row()->pagu_anggaran ?? 0);
        $masuk = (int)($this->db->select_sum('nominal')->where(['tahun_anggaran' => $tahun, 'jenis' => 'masuk', 'status_approval' => 'disetujui'])->get('keu_bku_transaksi')->row()->nominal ?? 0);
        $keluar = (int)($this->db->select_sum('nominal')->where(['tahun_anggaran' => $tahun, 'jenis' => 'keluar', 'status_approval' => 'disetujui'])->get('keu_bku_transaksi')->row()->nominal ?? 0);
        $pending = (int)$this->db->where(['tahun_anggaran' => $tahun, 'status_approval' => 'menunggu'])->count_all_results('keu_bku_transaksi');

        $serapanPct = $pagu > 0 ? round(($keluar / $pagu) * 100, 1) : 0;

        return [
            'total_pagu'     => $pagu,
            'total_masuk'    => $masuk,
            'total_keluar'   => $keluar,
            'saldo_kas'      => $masuk - $keluar,
            'serapan_persen' => $serapanPct,
            'pending_count'  => $pending,
        ];
    }

    public function getRkasList(int $tahun): array
    {
        $sql = "
            SELECT r.*,
                   COALESCE((SELECT SUM(b.nominal) FROM keu_bku_transaksi b
                             WHERE b.id_rkas = r.id AND b.jenis = 'keluar' AND b.status_approval = 'disetujui'), 0) AS realisasi
            FROM keu_rkas_anggaran r
            WHERE r.tahun_anggaran = ?
            ORDER BY r.standar_snp ASC, r.kode_rekening ASC, r.id ASC
        ";
        return $this->db->query($sql, [$tahun])->result();
    }

    public function saveRkas(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $validSumber = ['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'];
        $sumber = in_array(($data['sumber_dana'] ?? ''), $validSumber, true) ? $data['sumber_dana'] : 'BOS';

        $payload = [
            'tahun_anggaran'  => (int)($data['tahun_anggaran'] ?: date('Y')),
            'standar_snp'     => trim((string)($data['standar_snp'] ?? 'Standar Proses')),
            'kode_rekening'   => trim((string)($data['kode_rekening'] ?? '')),
            'uraian_kegiatan' => trim((string)($data['uraian_kegiatan'] ?? '')),
            'sumber_dana'     => $sumber,
            'pagu_anggaran'   => max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['pagu_anggaran'] ?? '0'))),
            'status'          => ($data['status'] ?? 'disahkan') === 'draft' ? 'draft' : 'disahkan',
            'created_by'      => isset($data['created_by']) ? (int)$data['created_by'] : null,
        ];

        if ($id > 0) {
            unset($payload['created_by']);
            $this->db->where('id', $id)->update('keu_rkas_anggaran', $payload);
            return $id;
        }
        $this->db->insert('keu_rkas_anggaran', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteRkas(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('keu_rkas_anggaran');
    }

    public function getBkuList(int $tahun, string $jenis = ''): array
    {
        $this->db->select('b.*, r.uraian_kegiatan AS rkas_uraian, r.standar_snp');
        $this->db->from('keu_bku_transaksi b');
        $this->db->join('keu_rkas_anggaran r', 'r.id = b.id_rkas', 'left');
        $this->db->where('b.tahun_anggaran', $tahun);
        if ($jenis !== '' && in_array($jenis, ['masuk', 'keluar'], true)) {
            $this->db->where('b.jenis', $jenis);
        }
        $this->db->order_by('b.tanggal', 'DESC');
        $this->db->order_by('b.id', 'DESC');
        $this->db->limit(200);
        return $this->db->get()->result();
    }

    public function saveBku(array $data): int
    {
        $tgl = !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d');
        $tahun = (int)date('Y', strtotime($tgl));
        $jenis = ($data['jenis'] ?? 'keluar') === 'masuk' ? 'masuk' : 'keluar';
        $validSumber = ['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'];
        $sumber = in_array(($data['sumber_dana'] ?? ''), $validSumber, true) ? $data['sumber_dana'] : 'BOS';

        $payload = [
            'tahun_anggaran'  => $tahun,
            'tanggal'         => $tgl,
            'jenis'           => $jenis,
            'id_rkas'         => !empty($data['id_rkas']) ? (int)$data['id_rkas'] : null,
            'sumber_dana'     => $sumber,
            'kategori_beban'  => trim((string)($data['kategori_beban'] ?? 'Operasional')),
            'nomor_bukti'     => trim((string)($data['nomor_bukti'] ?? ('BKU-' . date('Ymd-His')))),
            'uraian'          => trim((string)($data['uraian'] ?? '')),
            'nominal'         => max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['nominal'] ?? '0'))),
            'status_approval' => !empty($data['auto_approve']) ? 'disetujui' : 'menunggu',
            'approved_by'     => !empty($data['auto_approve']) ? (int)($data['created_by'] ?? 0) : null,
            'bukti_url'       => trim((string)($data['bukti_url'] ?? '')),
            'created_by'      => isset($data['created_by']) ? (int)$data['created_by'] : null,
        ];
        $this->db->insert('keu_bku_transaksi', $payload);
        return (int)$this->db->insert_id();
    }

    public function approveBku(int $id, string $status, int $approverId): bool
    {
        $st = $status === 'disetujui' ? 'disetujui' : 'ditolak';
        return (bool)$this->db->where('id', $id)->update('keu_bku_transaksi', [
            'status_approval' => $st,
            'approved_by'     => $approverId,
        ]);
    }

    public function deleteBku(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('keu_bku_transaksi');
    }

    // ==================== PAYROLL GTK ====================

    public function getPayrollList(string $bulan): array
    {
        return $this->db->where('bulan', $bulan)->order_by('nama_pegawai', 'ASC')->get('keu_payroll_slip')->result();
    }

    public function getPayrollById(int $id)
    {
        return $this->db->get_where('keu_payroll_slip', ['id' => $id])->row();
    }

    public function generatePayrollBulanan(string $bulan, int $userId): int
    {
        $pegawais = [];
        if ($this->db->table_exists('sdm_pegawai_profil')) {
            $pegawais = $this->db->where('status_aktif', 1)->order_by('nama_lengkap', 'ASC')->get('sdm_pegawai_profil')->result();
        }
        if (empty($pegawais)) {
            $gurus = $this->db->select('id_guru, nama_guru')->order_by('nama_guru', 'ASC')->get('master_guru')->result();
            foreach ($gurus as $g) {
                $pegawais[] = (object)[
                    'id'           => (int)$g->id_guru,
                    'nama_lengkap' => (string)$g->nama_guru,
                    'jabatan'      => 'Guru Mata Pelajaran',
                ];
            }
        }

        $created = 0;
        foreach ($pegawais as $p) {
            $pid = (int)$p->id;
            $exists = $this->db->get_where('keu_payroll_slip', ['bulan' => $bulan, 'id_pegawai' => $pid])->row();
            if ($exists) continue;

            $this->db->insert('keu_payroll_slip', [
                'bulan'             => $bulan,
                'id_pegawai'        => $pid,
                'nama_pegawai'      => (string)$p->nama_lengkap,
                'jabatan'           => (string)($p->jabatan ?? 'GTK'),
                'gaji_pokok'        => 0,
                'tunjangan_jabatan' => 0,
                'honor_mengajar'    => 0,
                'potongan'          => 0,
                'total_bersih'      => 0,
                'status_bayar'      => 'draft',
                'created_by'        => $userId,
            ]);
            $created++;
        }
        return $created;
    }

    public function updatePayrollItem(int $id, array $data): bool
    {
        $gp = max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['gaji_pokok'] ?? '0')));
        $tj = max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['tunjangan_jabatan'] ?? '0')));
        $hm = max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['honor_mengajar'] ?? '0')));
        $pt = max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['potongan'] ?? '0')));
        $bersih = max(0, ($gp + $tj + $hm) - $pt);

        return (bool)$this->db->where('id', $id)->update('keu_payroll_slip', [
            'gaji_pokok'        => $gp,
            'tunjangan_jabatan' => $tj,
            'honor_mengajar'    => $hm,
            'potongan'          => $pt,
            'total_bersih'      => $bersih,
            'catatan'           => trim((string)($data['catatan'] ?? '')),
        ]);
    }

    public function markPayrollPaid(int $id, int $userId): bool
    {
        $slip = $this->getPayrollById($id);
        if (!$slip || $slip->status_bayar === 'dibayar') return false;

        $today = date('Y-m-d');
        $this->db->where('id', $id)->update('keu_payroll_slip', [
            'status_bayar'  => 'dibayar',
            'tanggal_bayar' => $today,
        ]);

        // Otomatis catat ke BKU Pengeluaran jika nominal > 0
        if ((int)$slip->total_bersih > 0) {
            $this->saveBku([
                'tanggal'        => $today,
                'jenis'          => 'keluar',
                'sumber_dana'    => 'Yayasan',
                'kategori_beban' => 'Payroll & Honorarium GTK',
                'nomor_bukti'    => 'PAY-' . str_replace('-', '', $slip->bulan) . '-' . $slip->id,
                'uraian'         => 'Pembayaran Gaji/Honor ' . $slip->nama_pegawai . ' (' . $slip->bulan . ')',
                'nominal'        => (int)$slip->total_bersih,
                'auto_approve'   => true,
                'created_by'     => $userId,
            ]);
        }
        return true;
    }
}
