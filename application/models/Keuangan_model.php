<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keuangan_model — Core Data Layer for NOS Finance (Pembayaran Siswa & Kas Kelas Terpisah)
 * Principles:
 *  - 100% dynamic school-configurable items, tariffs per class, payment methods & discounts
 *  - Supports wajib (targeted) vs sukarela (participatory, zero arrears) items
 *  - Supports partial payments (cicil), overpayment deposit ledger, immutable void audit trail
 *  - Ring-fenced Kas Kelas ledger strictly separated from school tuition ledger
 */
class Keuangan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        // Ensure 'bendahara' group exists
        if (!$this->db->get_where('groups', ['name' => 'bendahara'])->row()) {
            $this->db->insert('groups', [
                'name'        => 'bendahara',
                'description' => 'Bendahara Sekolah',
            ]);
        }

        // 1. Dynamic School Finance Policy Config (Toggles & Receipt Prefix)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_config` (
                `cfg_key` VARCHAR(60) NOT NULL,
                `cfg_val` VARCHAR(255) NOT NULL,
                PRIMARY KEY (`cfg_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $defaultCfg = [
            'walikelas_lihat_tagihan' => '0',
            'kas_kelas_aktif'         => '1',
            'ortu_lihat_kas_kelas'    => '1',
            'kwitansi_prefix'         => 'KWT-NOS',
            'auto_apply_deposit'      => '0',
        ];
        foreach ($defaultCfg as $k => $v) {
            if (!$this->db->get_where('keu_config', ['cfg_key' => $k])->row()) {
                $this->db->insert('keu_config', ['cfg_key' => $k, 'cfg_val' => $v]);
            }
        }

        // 2. Master Item Pembayaran (5 periods + wajib/sukarela)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_pos_item` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(30) NOT NULL,
                `nama` VARCHAR(160) NOT NULL,
                `jenis_periode` ENUM('mingguan','bulanan','tahunan','sekali_bayar','bebas') NOT NULL DEFAULT 'bulanan',
                `sifat_tagihan` ENUM('wajib','sukarela') NOT NULL DEFAULT 'wajib',
                `nominal_default` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `jatuh_tempo_hari` TINYINT(2) UNSIGNED NOT NULL DEFAULT 10,
                `boleh_cicil` TINYINT(1) NOT NULL DEFAULT 1,
                `keterangan` TEXT NULL,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_keu_item_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 3. Optional Tariff Override per Class (e.g., Grade X vs XII or different majors)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_pos_tarif_kelas` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `item_id` INT(11) UNSIGNED NOT NULL,
                `id_kelas` INT(11) NOT NULL,
                `nominal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_item_kelas` (`item_id`, `id_kelas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 4. Master Metode Pembayaran (Cash, Transfer Bank, QRIS, DANA/E-Wallet, etc.)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_metode_bayar` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode` VARCHAR(30) NOT NULL,
                `nama` VARCHAR(100) NOT NULL,
                `tipe` ENUM('tunai','transfer','qris','ewallet','gateway') NOT NULL DEFAULT 'tunai',
                `nomor_tujuan` VARCHAR(100) DEFAULT NULL,
                `atas_nama` VARCHAR(120) DEFAULT NULL,
                `qris_image` VARCHAR(255) DEFAULT NULL,
                `instruksi` TEXT NULL,
                `tampil_di_ortu` TINYINT(1) NOT NULL DEFAULT 1,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_keu_metode_kode` (`kode`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 5. Keringanan / Beasiswa / Potongan per Siswa
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_keringanan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `item_id` INT(11) UNSIGNED DEFAULT NULL,
                `id_tp` INT(11) DEFAULT NULL,
                `tipe_potongan` ENUM('persen','nominal') NOT NULL DEFAULT 'persen',
                `nilai` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `alasan` VARCHAR(180) NOT NULL,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kk_siswa` (`id_siswa`),
                KEY `idx_kk_item` (`item_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 6. Tagihan / Invoice per Siswa (with snapshotted amounts!)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_tagihan` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_tagihan` VARCHAR(40) NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `id_kelas` INT(11) DEFAULT NULL,
                `id_tp` INT(11) DEFAULT NULL,
                `id_smt` INT(11) DEFAULT NULL,
                `item_id` INT(11) UNSIGNED NOT NULL,
                `periode_key` VARCHAR(40) NOT NULL,
                `periode_label` VARCHAR(80) NOT NULL,
                `nominal_awal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `potongan` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `nominal_netto` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `total_terbayar` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `jatuh_tempo` DATE DEFAULT NULL,
                `status` ENUM('belum_bayar','cicil','lunas','bebas') NOT NULL DEFAULT 'belum_bayar',
                `catatan` VARCHAR(255) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_tagihan_siswa_item_periode` (`id_siswa`, `item_id`, `periode_key`),
                KEY `idx_kt_status` (`status`),
                KEY `idx_kt_tp_smt` (`id_tp`, `id_smt`),
                KEY `idx_kt_kelas` (`id_kelas`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 7. Transaksi Pembayaran (Cicilan, Sukarela, Upload Bukti Ortu, Gateway-Ready, Immutable Void Audit)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_transaksi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_kwitansi` VARCHAR(50) NOT NULL,
                `tagihan_id` INT(11) UNSIGNED DEFAULT NULL,
                `item_id` INT(11) UNSIGNED NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `id_tp` INT(11) DEFAULT NULL,
                `id_smt` INT(11) DEFAULT NULL,
                `metode_id` INT(11) UNSIGNED NOT NULL,
                `tanggal_bayar` DATETIME NOT NULL,
                `nominal_bayar` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `nominal_diterapkan` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `nominal_kelebihan` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `pakai_deposit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `sumber` ENUM('loket','orangtua','gateway') NOT NULL DEFAULT 'loket',
                `bukti_file` VARCHAR(255) DEFAULT NULL,
                `gateway_ref` VARCHAR(120) DEFAULT NULL,
                `gateway_status` VARCHAR(40) DEFAULT NULL,
                `status` ENUM('menunggu_verifikasi','sah','ditolak','void') NOT NULL DEFAULT 'sah',
                `catatan` TEXT NULL,
                `void_reason` VARCHAR(255) DEFAULT NULL,
                `void_by` INT(10) UNSIGNED DEFAULT NULL,
                `void_at` DATETIME DEFAULT NULL,
                `created_by` INT(10) UNSIGNED NOT NULL,
                `verified_by` INT(10) UNSIGNED DEFAULT NULL,
                `verified_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_no_kwitansi` (`no_kwitansi`),
                KEY `idx_ktx_siswa` (`id_siswa`),
                KEY `idx_ktx_tagihan` (`tagihan_id`),
                KEY `idx_ktx_status` (`status`),
                KEY `idx_ktx_tgl` (`tanggal_bayar`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 8. Saldo Deposit / Kelebihan Bayar Siswa + Mutasi Audit
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_saldo_deposit` (
                `id_siswa` INT(11) NOT NULL,
                `saldo` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_mutasi_saldo` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `transaksi_id` INT(11) UNSIGNED DEFAULT NULL,
                `tipe` ENUM('kredit_kelebihan','debit_pakai','debit_refund','koreksi_void') NOT NULL,
                `nominal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `keterangan` VARCHAR(255) DEFAULT NULL,
                `created_by` INT(10) UNSIGNED NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kms_siswa` (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 9. Ring-Fenced Kas Kelas Ledger (100% separated from school tuition ledger!)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `keu_kas_kelas_mutasi` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_kelas` INT(11) NOT NULL,
                `id_tp` INT(11) DEFAULT NULL,
                `id_smt` INT(11) DEFAULT NULL,
                `tipe` ENUM('masuk_iuran','masuk_lain','keluar') NOT NULL DEFAULT 'masuk_iuran',
                `id_siswa` INT(11) DEFAULT NULL,
                `tanggal` DATE NOT NULL,
                `nominal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `keterangan` VARCHAR(255) NOT NULL,
                `bukti_file` VARCHAR(255) DEFAULT NULL,
                `created_by` INT(10) UNSIGNED NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_kkm_kelas` (`id_kelas`, `id_tp`, `id_smt`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed starter Payment Methods if empty (100% editable/deletable by Admin)
        if ((int)$this->db->count_all('keu_metode_bayar') === 0) {
            $this->db->insert_batch('keu_metode_bayar', [
                [
                    'kode'           => 'TUNAI',
                    'nama'           => 'Tunai (Loket Bendahara)',
                    'tipe'           => 'tunai',
                    'nomor_tujuan'   => 'Loket Tata Usaha / Bendahara Sekolah',
                    'atas_nama'      => 'Bendahara Sekolah',
                    'instruksi'      => 'Pembayaran langsung secara tunai di ruang Tata Usaha / Bendahara pada jam kerja sekolah.',
                    'tampil_di_ortu' => 1,
                    'aktif'          => 1,
                ],
                [
                    'kode'           => 'QRIS',
                    'nama'           => 'QRIS Sekolah',
                    'tipe'           => 'qris',
                    'nomor_tujuan'   => 'Scan QRIS Sekolah',
                    'atas_nama'      => 'Bendahara Sekolah',
                    'instruksi'      => 'Scan kode QRIS melalui aplikasi m-Banking atau E-Wallet (DANA/OVO/GoPay/ShopeePay), lalu unggah bukti pembayaran di Portal Orang Tua.',
                    'tampil_di_ortu' => 1,
                    'aktif'          => 1,
                ],
                [
                    'kode'           => 'DANA',
                    'nama'           => 'DANA (E-Wallet)',
                    'tipe'           => 'ewallet',
                    'nomor_tujuan'   => '',
                    'atas_nama'      => 'Bendahara Sekolah',
                    'instruksi'      => 'Transfer ke nomor DANA resmi sekolah lalu unggah tangkapan layar bukti transfer untuk verifikasi Bendahara.',
                    'tampil_di_ortu' => 1,
                    'aktif'          => 1,
                ],
                [
                    'kode'           => 'TRANSFER',
                    'nama'           => 'Transfer Bank',
                    'tipe'           => 'transfer',
                    'nomor_tujuan'   => '',
                    'atas_nama'      => 'Bendahara Sekolah',
                    'instruksi'      => 'Lakukan transfer ke rekening resmi sekolah dengan mencantumkan Nama Siswa & Kelas pada berita transfer, lalu unggah bukti bayar.',
                    'tampil_di_ortu' => 1,
                    'aktif'          => 1,
                ],
            ]);
        }
    }

    /* ---------------- Config / Policy ---------------- */
    public function getConfig()
    {
        $cfg = [
            'walikelas_lihat_tagihan' => '0',
            'kas_kelas_aktif'         => '1',
            'ortu_lihat_kas_kelas'    => '1',
            'kwitansi_prefix'         => 'KWT-NOS',
            'auto_apply_deposit'      => '0',
        ];
        foreach ($this->db->get('keu_config')->result() as $r) {
            $cfg[$r->cfg_key] = $r->cfg_val;
        }
        return $cfg;
    }

    public function saveConfig($pairs)
    {
        foreach ($pairs as $k => $v) {
            $exists = $this->db->get_where('keu_config', ['cfg_key' => $k])->row();
            if ($exists) {
                $this->db->where('cfg_key', $k)->update('keu_config', ['cfg_val' => (string)$v]);
            } else {
                $this->db->insert('keu_config', ['cfg_key' => $k, 'cfg_val' => (string)$v]);
            }
        }
        return true;
    }

    /* ---------------- Master Item Pembayaran ---------------- */
    public function getItems($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('aktif', 1);
        }
        $items = $this->db->order_by('sifat_tagihan', 'ASC')
            ->order_by('jenis_periode', 'ASC')
            ->order_by('nama', 'ASC')
            ->get('keu_pos_item')
            ->result();

        // Attach class tariff override count
        $overrides = $this->db->select('item_id, COUNT(*) AS cnt')
            ->from('keu_pos_tarif_kelas')
            ->group_by('item_id')
            ->get()
            ->result();
        $map = [];
        foreach ($overrides as $o) {
            $map[(int)$o->item_id] = (int)$o->cnt;
        }
        foreach ($items as $it) {
            $it->tarif_kelas_count = $map[(int)$it->id] ?? 0;
        }
        return $items;
    }

    public function getTarifKelasMap($itemId)
    {
        $rows = $this->db->get_where('keu_pos_tarif_kelas', ['item_id' => (int)$itemId])->result();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_kelas] = (float)$r->nominal;
        }
        return $map;
    }

    public function saveTarifKelas($itemId, $classNominals)
    {
        $itemId = (int)$itemId;
        $this->db->delete('keu_pos_tarif_kelas', ['item_id' => $itemId]);
        foreach ($classNominals as $idKelas => $nom) {
            $idKelas = (int)$idKelas;
            $val = (float)preg_replace('/[^0-9.]/', '', (string)$nom);
            if ($idKelas > 0 && $val > 0) {
                $this->db->insert('keu_pos_tarif_kelas', [
                    'item_id'  => $itemId,
                    'id_kelas' => $idKelas,
                    'nominal'  => $val,
                ]);
            }
        }
        return true;
    }

    /* ---------------- Master Metode Bayar ---------------- */
    public function getMetode($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('aktif', 1);
        }
        return $this->db->order_by('id', 'ASC')->get('keu_metode_bayar')->result();
    }

    /* ---------------- Keringanan / Beasiswa ---------------- */
    public function getKeringananList($idTp = null)
    {
        $this->db->select('kk.*, ms.nama AS nama_siswa, ms.nis, kpi.nama AS nama_item');
        $this->db->from('keu_keringanan kk');
        $this->db->join('master_siswa ms', 'ms.id_siswa = kk.id_siswa', 'inner');
        $this->db->join('keu_pos_item kpi', 'kpi.id = kk.item_id', 'left');
        $this->db->where('kk.aktif', 1);
        if ($idTp) {
            $this->db->group_start()
                ->where('kk.id_tp', (int)$idTp)
                ->or_where('kk.id_tp IS NULL', null, false)
                ->group_end();
        }
        $this->db->order_by('kk.id', 'DESC');
        return $this->db->get()->result();
    }

    public function getActiveClasses($idTp, $idSmt)
    {
        return $this->db->select('id_kelas, nama_kelas')
            ->from('master_kelas')
            ->where('id_tp', (int)$idTp)
            ->where('id_smt', (int)$idSmt)
            ->order_by('nama_kelas', 'ASC')
            ->get()
            ->result();
    }

    public function getStudentsWithClass($idTp, $idSmt)
    {
        return $this->db->select('ms.id_siswa, ms.nis, ms.nama, ks.id_kelas, mk.nama_kelas')
            ->from('master_siswa ms')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$idTp . ' AND ks.id_smt = ' . (int)$idSmt, 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->order_by('mk.nama_kelas', 'ASC')
            ->order_by('ms.nama', 'ASC')
            ->get()
            ->result();
    }
}
