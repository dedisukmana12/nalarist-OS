<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Layananpenunjang_model — UKS Rekam Medis Siswa & POS Kantin/Koperasi Cashless
 * Terintegrasi dengan saldo deposit siswa (`keu_saldo_deposit` & `keu_mutasi_saldo`).
 */
class Layananpenunjang_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `uks_rekam_medis` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `golongan_darah` VARCHAR(10) DEFAULT '-',
                `tinggi_cm` DECIMAL(5,1) DEFAULT NULL,
                `berat_kg` DECIMAL(5,1) DEFAULT NULL,
                `riwayat_alergi` VARCHAR(255) DEFAULT NULL,
                `penyakit_kronis` VARCHAR(255) DEFAULT NULL,
                `kontak_darurat` VARCHAR(120) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_uks_siswa` (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `uks_kunjungan` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `tanggal` DATE NOT NULL,
                `keluhan` VARCHAR(255) NOT NULL,
                `tindakan_obat` VARCHAR(255) DEFAULT NULL,
                `status_pulang` ENUM('kembali_kelas','istirahat_uks','dijemput_ortu','rujuk_faskes') DEFAULT 'kembali_kelas',
                `petugas` VARCHAR(120) DEFAULT NULL,
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_uks_kunj_tgl` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `pos_kantin_produk` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `nama_produk` VARCHAR(120) NOT NULL,
                `kategori` ENUM('makanan','minuman','atk_koperasi') DEFAULT 'makanan',
                `harga` BIGINT NOT NULL DEFAULT 0,
                `stok` INT(11) NOT NULL DEFAULT 50,
                `is_active` TINYINT(1) DEFAULT 1,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `pos_kantin_transaksi` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_trx` VARCHAR(40) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `tanggal` DATE NOT NULL,
                `total_belanja` BIGINT NOT NULL DEFAULT 0,
                `ringkasan_item` VARCHAR(255) NOT NULL,
                `metode` ENUM('saldo_deposit','tunai') DEFAULT 'saldo_deposit',
                `kasir_user_id` INT(11) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pos_tgl` (`tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Pastikan tabel saldo deposit tersedia jika modul Keuangan belum dibuka
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_saldo_deposit` (
                `id_siswa` INT(11) NOT NULL,
                `saldo` BIGINT NOT NULL DEFAULT 0,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        if ($this->db->count_all('pos_kantin_produk') === 0) {
            $this->db->insert_batch('pos_kantin_produk', [
                ['nama_produk' => 'Nasi Soto / Menu Sehat', 'kategori' => 'makanan', 'harga' => 10000, 'stok' => 50],
                ['nama_produk' => 'Roti Gandum / Kudapan', 'kategori' => 'makanan', 'harga' => 5000, 'stok' => 50],
                ['nama_produk' => 'Air Mineral 600ml', 'kategori' => 'minuman', 'harga' => 3000, 'stok' => 100],
                ['nama_produk' => 'Susu Kotak UHT', 'kategori' => 'minuman', 'harga' => 6000, 'stok' => 60],
                ['nama_produk' => 'Buku Tulis Koperasi', 'kategori' => 'atk_koperasi', 'harga' => 4500, 'stok' => 100],
            ]);
        }
    }

    public function getStats(): array
    {
        $today = date('Y-m-d');
        $rekam = (int)$this->db->count_all('uks_rekam_medis');
        $kunjToday = (int)$this->db->where('tanggal', $today)->count_all_results('uks_kunjungan');
        $omsetToday = (int)($this->db->select_sum('total_belanja')->where('tanggal', $today)->get('pos_kantin_transaksi')->row()->total_belanja ?? 0);
        $totalSaldo = (int)($this->db->select_sum('saldo')->get('keu_saldo_deposit')->row()->saldo ?? 0);

        return [
            'total_rekam' => $rekam,
            'kunj_today'  => $kunjToday,
            'omset_today' => $omsetToday,
            'total_saldo' => $totalSaldo,
        ];
    }

    public function getRekamMedisList(): array
    {
        return $this->db->select('r.*, s.nama AS nama_siswa, s.nis')
            ->from('uks_rekam_medis r')
            ->join('master_siswa s', 's.id_siswa = r.id_siswa', 'left')
            ->order_by('r.updated_at', 'DESC')->limit(150)->get()->result();
    }

    public function saveRekamMedis(array $data): bool
    {
        $idSiswa = (int)$data['id_siswa'];
        $existing = $this->db->get_where('uks_rekam_medis', ['id_siswa' => $idSiswa])->row();
        $payload = [
            'id_siswa'        => $idSiswa,
            'golongan_darah'  => trim((string)($data['golongan_darah'] ?? '-')),
            'tinggi_cm'       => $data['tinggi_cm'] !== '' ? (float)$data['tinggi_cm'] : null,
            'berat_kg'        => $data['berat_kg'] !== '' ? (float)$data['berat_kg'] : null,
            'riwayat_alergi'  => trim((string)($data['riwayat_alergi'] ?? '')),
            'penyakit_kronis' => trim((string)($data['penyakit_kronis'] ?? '')),
            'kontak_darurat'  => trim((string)($data['kontak_darurat'] ?? '')),
        ];
        if ($existing) {
            return (bool)$this->db->where('id', (int)$existing->id)->update('uks_rekam_medis', $payload);
        }
        return (bool)$this->db->insert('uks_rekam_medis', $payload);
    }

    public function getKunjunganList(): array
    {
        return $this->db->select('k.*, s.nama AS nama_siswa, s.nis')
            ->from('uks_kunjungan k')
            ->join('master_siswa s', 's.id_siswa = k.id_siswa', 'left')
            ->order_by('k.tanggal', 'DESC')->order_by('k.id', 'DESC')->limit(120)->get()->result();
    }

    public function saveKunjungan(array $data): int
    {
        $validStatus = ['kembali_kelas', 'istirahat_uks', 'dijemput_ortu', 'rujuk_faskes'];
        $payload = [
            'id_siswa'      => (int)$data['id_siswa'],
            'tanggal'       => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'keluhan'       => trim((string)($data['keluhan'] ?? '')),
            'tindakan_obat' => trim((string)($data['tindakan_obat'] ?? '')),
            'status_pulang' => in_array(($data['status_pulang'] ?? ''), $validStatus, true) ? $data['status_pulang'] : 'kembali_kelas',
            'petugas'       => trim((string)($data['petugas'] ?? 'Petugas UKS')),
            'created_by'    => isset($data['created_by']) ? (int)$data['created_by'] : null,
        ];
        $this->db->insert('uks_kunjungan', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteKunjungan(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->delete('uks_kunjungan');
    }

    // ==================== POS KANTIN CASHLESS ====================

    public function getProdukList(): array
    {
        return $this->db->where('is_active', 1)->order_by('kategori', 'ASC')->order_by('nama_produk', 'ASC')->get('pos_kantin_produk')->result();
    }

    public function saveProduk(array $data): int
    {
        $payload = [
            'nama_produk' => trim((string)($data['nama_produk'] ?? '')),
            'kategori'    => in_array(($data['kategori'] ?? ''), ['makanan', 'minuman', 'atk_koperasi'], true) ? $data['kategori'] : 'makanan',
            'harga'       => max(0, (int)preg_replace('/[^0-9]/', '', (string)($data['harga'] ?? '0'))),
            'stok'        => max(0, (int)($data['stok'] ?? 50)),
            'is_active'   => 1,
        ];
        $this->db->insert('pos_kantin_produk', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteProduk(int $id): bool
    {
        return (bool)$this->db->where('id', $id)->update('pos_kantin_produk', ['is_active' => 0]);
    }

    public function getSaldoSiswa(int $idSiswa): int
    {
        $r = $this->db->get_where('keu_saldo_deposit', ['id_siswa' => $idSiswa])->row();
        return $r ? (int)$r->saldo : 0;
    }

    public function topupSaldo(int $idSiswa, int $nominal): int
    {
        $cur = $this->getSaldoSiswa($idSiswa);
        $newSaldo = $cur + max(0, $nominal);
        $exists = $this->db->get_where('keu_saldo_deposit', ['id_siswa' => $idSiswa])->row();
        if ($exists) {
            $this->db->where('id_siswa', $idSiswa)->update('keu_saldo_deposit', ['saldo' => $newSaldo]);
        } else {
            $this->db->insert('keu_saldo_deposit', ['id_siswa' => $idSiswa, 'saldo' => $newSaldo]);
        }
        return $newSaldo;
    }

    public function checkoutKantin(int $idSiswa, int $idProduk, int $qty, string $metode, int $kasirId): array
    {
        $produk = $this->db->get_where('pos_kantin_produk', ['id' => $idProduk, 'is_active' => 1])->row();
        if (!$produk) {
            return ['ok' => false, 'message' => 'Produk tidak ditemukan.'];
        }
        $qty = max(1, $qty);
        $total = (int)$produk->harga * $qty;
        $metodeClean = $metode === 'tunai' ? 'tunai' : 'saldo_deposit';

        if ($metodeClean === 'saldo_deposit') {
            $saldo = $this->getSaldoSiswa($idSiswa);
            if ($saldo < $total) {
                return ['ok' => false, 'message' => 'Saldo deposit kartu pelajar tidak mencukupi (Saldo: Rp ' . number_format($saldo, 0, ',', '.') . ').'];
            }
            $this->db->where('id_siswa', $idSiswa)->update('keu_saldo_deposit', ['saldo' => $saldo - $total]);
        }

        if ((int)$produk->stok >= $qty) {
            $this->db->where('id', $idProduk)->update('pos_kantin_produk', ['stok' => (int)$produk->stok - $qty]);
        }

        $kode = 'POS-' . date('Ymd-His') . '-' . rand(10, 99);
        $this->db->insert('pos_kantin_transaksi', [
            'kode_trx'       => $kode,
            'id_siswa'       => $idSiswa,
            'tanggal'        => date('Y-m-d'),
            'total_belanja'  => $total,
            'ringkasan_item' => $produk->nama_produk . ' x' . $qty,
            'metode'         => $metodeClean,
            'kasir_user_id'  => $kasirId,
        ]);

        return ['ok' => true, 'message' => "Transaksi {$kode} berhasil (Rp " . number_format($total, 0, ',', '.') . ")."];
    }

    public function getTransaksiList(): array
    {
        return $this->db->select('t.*, s.nama AS nama_siswa, s.nis')
            ->from('pos_kantin_transaksi t')
            ->join('master_siswa s', 's.id_siswa = t.id_siswa', 'left')
            ->order_by('t.id', 'DESC')->limit(100)->get()->result();
    }
}
