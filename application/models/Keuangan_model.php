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

        // Fase C2: group several bills paid with one proof into a single verification batch
        if (!$this->db->field_exists('batch_ref', 'keu_transaksi')) {
            $this->db->query("ALTER TABLE `keu_transaksi` ADD COLUMN `batch_ref` VARCHAR(40) DEFAULT NULL AFTER `gateway_status`, ADD KEY `idx_ktx_batch` (`batch_ref`)");
        }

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

    /* ======================================================================
       FASE B: Generator Tagihan, Loket Kasir, Cicilan, Deposit, Void & Kwitansi
       ====================================================================== */

    /**
     * Resolve effective discount amount for a student on a specific item.
     */
    public function calculateStudentDiscount($idSiswa, $itemId, $idTp, $baseNominal)
    {
        $rows = $this->db->from('keu_keringanan')
            ->where('id_siswa', (int)$idSiswa)
            ->where('aktif', 1)
            ->group_start()
                ->where('item_id', (int)$itemId)
                ->or_where('item_id IS NULL', null, false)
            ->group_end()
            ->group_start()
                ->where('id_tp', (int)$idTp)
                ->or_where('id_tp IS NULL', null, false)
            ->group_end()
            ->order_by('item_id', 'DESC')
            ->get()
            ->result();

        if (empty($rows)) {
            return 0.0;
        }

        // Apply best matching rule (item-specific prioritized over global)
        $rule = $rows[0];
        if ($rule->tipe_potongan === 'persen') {
            $disc = round($baseNominal * ((float)$rule->nilai / 100.0), 2);
        } else {
            $disc = (float)$rule->nilai;
        }
        return min($baseNominal, max(0.0, $disc));
    }

    /**
     * Bulk generate invoices for active students (all classes or specific class).
     * Strictly skips items with sifat_tagihan = 'sukarela' (no arrears for voluntary items!).
     */
    public function generateTagihanBulk($itemId, $idTp, $idSmt, $periodeKey, $periodeLabel, $jatuhTempo = null, $idKelas = null)
    {
        $item = $this->db->get_where('keu_pos_item', ['id' => (int)$itemId, 'aktif' => 1])->row();
        if (!$item) {
            return ['status' => false, 'message' => 'Item pembayaran tidak ditemukan atau nonaktif.'];
        }
        if ($item->sifat_tagihan === 'sukarela') {
            return ['status' => false, 'message' => 'Item bersifat Sukarela/Partisipatif tidak dibuatkan tagihan tunggakan. Pembayaran langsung dicatat di Loket Kasir.'];
        }

        $tarifMap = $this->getTarifKelasMap($item->id);

        $this->db->select('ks.id_siswa, ks.id_kelas, ms.nis, ms.nama');
        $this->db->from('kelas_siswa ks');
        $this->db->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner');
        $this->db->where('ks.id_tp', (int)$idTp);
        $this->db->where('ks.id_smt', (int)$idSmt);
        if ($idKelas && (int)$idKelas > 0) {
            $this->db->where('ks.id_kelas', (int)$idKelas);
        }
        $students = $this->db->get()->result();

        if (empty($students)) {
            return ['status' => false, 'message' => 'Tidak ada siswa aktif pada kelas/tahun pelajaran yang dipilih.'];
        }

        $created = 0;
        $skipped = 0;
        foreach ($students as $st) {
            $exists = $this->db->get_where('keu_tagihan', [
                'id_siswa'    => (int)$st->id_siswa,
                'item_id'     => (int)$item->id,
                'periode_key' => $periodeKey,
            ])->row();
            if ($exists) {
                $skipped++;
                continue;
            }

            $base = isset($tarifMap[(int)$st->id_kelas]) ? (float)$tarifMap[(int)$st->id_kelas] : (float)$item->nominal_default;
            $pot  = $this->calculateStudentDiscount($st->id_siswa, $item->id, $idTp, $base);
            $net  = max(0.0, $base - $pot);
            $stStatus = ($net <= 0.0) ? 'bebas' : 'belum_bayar';
            $kode = 'INV-' . date('ym') . '-' . $item->id . '-' . $st->id_siswa . '-' . substr(md5($periodeKey), 0, 4);

            $this->db->insert('keu_tagihan', [
                'kode_tagihan'   => strtoupper($kode),
                'id_siswa'       => (int)$st->id_siswa,
                'id_kelas'       => (int)$st->id_kelas,
                'id_tp'          => (int)$idTp,
                'id_smt'         => (int)$idSmt,
                'item_id'        => (int)$item->id,
                'periode_key'    => $periodeKey,
                'periode_label'  => $periodeLabel,
                'nominal_awal'   => $base,
                'potongan'       => $pot,
                'nominal_netto'  => $net,
                'total_terbayar' => 0.00,
                'jatuh_tempo'    => $jatuhTempo ?: null,
                'status'         => $stStatus,
            ]);
            $created++;
        }

        return [
            'status'  => true,
            'created' => $created,
            'skipped' => $skipped,
            'message' => "Generate tagihan selesai: {$created} tagihan baru dibuat, {$skipped} sudah ada sebelumnya.",
        ];
    }

    public function getTagihanList($idTp, $idSmt, $filters = [], $limit = 150)
    {
        $this->db->select('kt.*, kpi.nama AS nama_item, kpi.kode AS kode_item, kpi.jenis_periode, ms.nama AS nama_siswa, ms.nis, mk.nama_kelas');
        $this->db->from('keu_tagihan kt');
        $this->db->join('keu_pos_item kpi', 'kpi.id = kt.item_id', 'inner');
        $this->db->join('master_siswa ms', 'ms.id_siswa = kt.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = kt.id_kelas', 'left');
        if ($idTp) {
            $this->db->where('kt.id_tp', (int)$idTp);
        }
        if (!empty($filters['id_kelas'])) {
            $this->db->where('kt.id_kelas', (int)$filters['id_kelas']);
        }
        if (!empty($filters['item_id'])) {
            $this->db->where('kt.item_id', (int)$filters['item_id']);
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['belum_bayar', 'cicil', 'lunas', 'bebas'], true)) {
            $this->db->where('kt.status', $filters['status']);
        }
        if (!empty($filters['id_siswa'])) {
            $this->db->where('kt.id_siswa', (int)$filters['id_siswa']);
        }
        $this->db->order_by("FIELD(kt.status, 'belum_bayar', 'cicil', 'lunas', 'bebas')", '', false);
        $this->db->order_by('kt.id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    public function getStudentDeposit($idSiswa)
    {
        $row = $this->db->get_where('keu_saldo_deposit', ['id_siswa' => (int)$idSiswa])->row();
        return $row ? (float)$row->saldo : 0.0;
    }

    public function adjustStudentDeposit($idSiswa, $delta, $tipe, $transaksiId, $keterangan, $userId)
    {
        $idSiswa = (int)$idSiswa;
        $cur = $this->getStudentDeposit($idSiswa);
        $newSaldo = max(0.0, round($cur + (float)$delta, 2));

        $exists = $this->db->get_where('keu_saldo_deposit', ['id_siswa' => $idSiswa])->row();
        if ($exists) {
            $this->db->where('id_siswa', $idSiswa)->update('keu_saldo_deposit', ['saldo' => $newSaldo]);
        } else {
            $this->db->insert('keu_saldo_deposit', ['id_siswa' => $idSiswa, 'saldo' => $newSaldo]);
        }

        $this->db->insert('keu_mutasi_saldo', [
            'id_siswa'     => $idSiswa,
            'transaksi_id' => $transaksiId ? (int)$transaksiId : null,
            'tipe'         => $tipe,
            'nominal'      => abs((float)$delta),
            'keterangan'   => $keterangan,
            'created_by'   => (int)$userId,
        ]);
        return $newSaldo;
    }

    public function getStudentTransactions($idSiswa, $limit = 40)
    {
        return $this->db->select('tx.*, kpi.nama AS nama_item, kt.periode_label, km.nama AS nama_metode, u.first_name AS kasir_nama')
            ->from('keu_transaksi tx')
            ->join('keu_pos_item kpi', 'kpi.id = tx.item_id', 'left')
            ->join('keu_tagihan kt', 'kt.id = tx.tagihan_id', 'left')
            ->join('keu_metode_bayar km', 'km.id = tx.metode_id', 'left')
            ->join('users u', 'u.id = tx.created_by', 'left')
            ->where('tx.id_siswa', (int)$idSiswa)
            ->order_by('tx.id', 'DESC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }

    public function getRecentTransactions($limit = 30)
    {
        return $this->db->select('tx.*, kpi.nama AS nama_item, kt.periode_label, km.nama AS nama_metode, ms.nama AS nama_siswa, ms.nis, u.first_name AS kasir_nama')
            ->from('keu_transaksi tx')
            ->join('keu_pos_item kpi', 'kpi.id = tx.item_id', 'left')
            ->join('keu_tagihan kt', 'kt.id = tx.tagihan_id', 'left')
            ->join('keu_metode_bayar km', 'km.id = tx.metode_id', 'left')
            ->join('master_siswa ms', 'ms.id_siswa = tx.id_siswa', 'inner')
            ->join('users u', 'u.id = tx.created_by', 'left')
            ->order_by('tx.id', 'DESC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }

    public function generateNoKwitansi()
    {
        $cfg = $this->getConfig();
        $prefix = $cfg['kwitansi_prefix'] ?: 'KWT-NOS';
        return $prefix . '-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    /**
     * Record a cashier payment (full, cicilan, using deposit, overpayment -> deposit, OR voluntary sukarela).
     */
    public function recordCashierPayment($params)
    {
        $idSiswa    = (int)($params['id_siswa'] ?? 0);
        $tagihanId  = (int)($params['tagihan_id'] ?? 0);
        $itemId     = (int)($params['item_id'] ?? 0);
        $metodeId   = (int)($params['metode_id'] ?? 0);
        $nominalIn  = max(0.0, (float)($params['nominal_bayar'] ?? 0));
        $useDeposit = !empty($params['pakai_deposit']);
        $catatan    = trim((string)($params['catatan'] ?? ''));
        $userId     = (int)($params['user_id'] ?? 0);
        $idTp       = (int)($params['id_tp'] ?? 0);
        $idSmt      = (int)($params['id_smt'] ?? 0);

        if ($idSiswa <= 0 || $metodeId <= 0) {
            return ['status' => false, 'message' => 'Siswa dan metode pembayaran wajib dipilih.'];
        }

        $tagihan = null;
        if ($tagihanId > 0) {
            $tagihan = $this->db->get_where('keu_tagihan', ['id' => $tagihanId, 'id_siswa' => $idSiswa])->row();
            if (!$tagihan) {
                return ['status' => false, 'message' => 'Tagihan tidak ditemukan.'];
            }
            if ($tagihan->status === 'lunas' || $tagihan->status === 'bebas') {
                return ['status' => false, 'message' => 'Tagihan ini sudah lunas / bebas biaya.'];
            }
            $itemId = (int)$tagihan->item_id;
        } else {
            // Direct sukarela / event payment without invoice
            $item = $this->db->get_where('keu_pos_item', ['id' => $itemId, 'aktif' => 1])->row();
            if (!$item) {
                return ['status' => false, 'message' => 'Item pembayaran tidak ditemukan.'];
            }
            if ($nominalIn <= 0) {
                return ['status' => false, 'message' => 'Nominal pembayaran harus lebih dari 0.'];
            }
        }

        $this->db->trans_start();

        $pakaiDep   = 0.0;
        $diterapkan = $nominalIn;
        $kelebihan  = 0.0;

        if ($tagihan) {
            $sisa = max(0.0, round((float)$tagihan->nominal_netto - (float)$tagihan->total_terbayar, 2));
            if ($useDeposit) {
                $availDep = $this->getStudentDeposit($idSiswa);
                $pakaiDep = min($availDep, $sisa);
            }
            $totalDana = round($nominalIn + $pakaiDep, 2);
            if ($totalDana <= 0) {
                $this->db->trans_rollback();
                return ['status' => false, 'message' => 'Total pembayaran harus lebih dari 0.'];
            }

            if ($totalDana > $sisa) {
                $diterapkan = $sisa;
                $kelebihan  = round($totalDana - $sisa, 2);
            } else {
                $diterapkan = $totalDana;
                $kelebihan  = 0.0;
            }
        }

        $noKwt = $this->generateNoKwitansi();
        $this->db->insert('keu_transaksi', [
            'no_kwitansi'        => $noKwt,
            'tagihan_id'         => $tagihan ? (int)$tagihan->id : null,
            'item_id'            => $itemId,
            'id_siswa'           => $idSiswa,
            'id_tp'              => $idTp ?: null,
            'id_smt'             => $idSmt ?: null,
            'metode_id'          => $metodeId,
            'tanggal_bayar'      => date('Y-m-d H:i:s'),
            'nominal_bayar'      => $nominalIn,
            'nominal_diterapkan' => $diterapkan,
            'nominal_kelebihan'  => $kelebihan,
            'pakai_deposit'      => $pakaiDep,
            'sumber'             => 'loket',
            'status'             => 'sah',
            'catatan'            => $catatan,
            'created_by'         => $userId,
            'verified_by'        => $userId,
            'verified_at'        => date('Y-m-d H:i:s'),
        ]);
        $txId = (int)$this->db->insert_id();

        if ($tagihan) {
            $newPaid = round((float)$tagihan->total_terbayar + $diterapkan, 2);
            $newStatus = ($newPaid >= (float)$tagihan->nominal_netto) ? 'lunas' : 'cicil';
            $this->db->where('id', (int)$tagihan->id)->update('keu_tagihan', [
                'total_terbayar' => $newPaid,
                'status'         => $newStatus,
            ]);
        }

        if ($pakaiDep > 0) {
            $this->adjustStudentDeposit($idSiswa, -$pakaiDep, 'debit_pakai', $txId, 'Pemotongan saldo deposit untuk ' . $noKwt, $userId);
        }
        if ($kelebihan > 0) {
            $this->adjustStudentDeposit($idSiswa, $kelebihan, 'kredit_kelebihan', $txId, 'Kelebihan bayar dari ' . $noKwt, $userId);
        }

        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return ['status' => false, 'message' => 'Gagal membukukan pembayaran.'];
        }

        $msg = 'Pembayaran berhasil dibukukan (' . $noKwt . ').';
        if ($kelebihan > 0) {
            $msg .= ' Kelebihan Rp ' . number_format($kelebihan, 0, ',', '.') . ' otomatis masuk Saldo Deposit siswa.';
        }

        return [
            'status'       => true,
            'transaksi_id' => $txId,
            'no_kwitansi'  => $noKwt,
            'message'      => $msg,
        ];
    }

    /**
     * Immutable Audit Void — reverses payment & deposit adjustments without deleting DB row.
     */
    public function voidTransaction($txId, $reason, $userId)
    {
        $tx = $this->db->get_where('keu_transaksi', ['id' => (int)$txId])->row();
        if (!$tx || $tx->status !== 'sah') {
            return ['status' => false, 'message' => 'Transaksi tidak ditemukan atau sudah dibatalkan.'];
        }
        if (trim($reason) === '') {
            return ['status' => false, 'message' => 'Alasan pembatalan (Void) wajib diisi untuk jejak audit.'];
        }

        $this->db->trans_start();

        $this->db->where('id', (int)$tx->id)->update('keu_transaksi', [
            'status'      => 'void',
            'void_reason' => substr(trim($reason), 0, 255),
            'void_by'     => (int)$userId,
            'void_at'     => date('Y-m-d H:i:s'),
        ]);

        if (!empty($tx->tagihan_id)) {
            $t = $this->db->get_where('keu_tagihan', ['id' => (int)$tx->tagihan_id])->row();
            if ($t) {
                $newPaid = max(0.0, round((float)$t->total_terbayar - (float)$tx->nominal_diterapkan, 2));
                $newStatus = ($newPaid <= 0) ? 'belum_bayar' : (($newPaid >= (float)$t->nominal_netto) ? 'lunas' : 'cicil');
                $this->db->where('id', (int)$t->id)->update('keu_tagihan', [
                    'total_terbayar' => $newPaid,
                    'status'         => $newStatus,
                ]);
            }
        }

        if ((float)$tx->pakai_deposit > 0) {
            $this->adjustStudentDeposit($tx->id_siswa, (float)$tx->pakai_deposit, 'koreksi_void', $tx->id, 'Pengembalian deposit akibat Void ' . $tx->no_kwitansi, $userId);
        }
        if ((float)$tx->nominal_kelebihan > 0) {
            $this->adjustStudentDeposit($tx->id_siswa, -(float)$tx->nominal_kelebihan, 'koreksi_void', $tx->id, 'Pembatalan kelebihan bayar akibat Void ' . $tx->no_kwitansi, $userId);
        }

        $this->db->trans_complete();
        return ['status' => (bool)$this->db->trans_status(), 'message' => 'Transaksi dibatalkan (Void) dan saldo/tagihan telah dikembalikan.'];
    }

    public function getReceiptById($txId)
    {
        return $this->db->select('tx.*, kpi.nama AS nama_item, kpi.kode AS kode_item, kt.kode_tagihan, kt.periode_label, kt.nominal_netto, kt.total_terbayar, kt.status AS status_tagihan, km.nama AS nama_metode, ms.nama AS nama_siswa, ms.nis, mk.nama_kelas, u.first_name AS kasir_nama')
            ->from('keu_transaksi tx')
            ->join('keu_pos_item kpi', 'kpi.id = tx.item_id', 'left')
            ->join('keu_tagihan kt', 'kt.id = tx.tagihan_id', 'left')
            ->join('keu_metode_bayar km', 'km.id = tx.metode_id', 'left')
            ->join('master_siswa ms', 'ms.id_siswa = tx.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = kt.id_kelas', 'left')
            ->join('users u', 'u.id = tx.created_by', 'left')
            ->where('tx.id', (int)$txId)
            ->get()
            ->row();
    }

    /* ======================================================================
       RING-FENCED KAS KELAS LEDGER (Strictly separated from school tuition)
       ====================================================================== */
    public function getKasKelasSummary($idKelas, $idTp, $idSmt)
    {
        $row = $this->db->select("
            SUM(CASE WHEN tipe IN ('masuk_iuran','masuk_lain') THEN nominal ELSE 0 END) AS total_masuk,
            SUM(CASE WHEN tipe = 'keluar' THEN nominal ELSE 0 END) AS total_keluar
        ", false)
            ->from('keu_kas_kelas_mutasi')
            ->where('id_kelas', (int)$idKelas)
            ->where('id_tp', (int)$idTp)
            ->where('id_smt', (int)$idSmt)
            ->get()
            ->row();

        $masuk  = $row ? (float)$row->total_masuk : 0.0;
        $keluar = $row ? (float)$row->total_keluar : 0.0;
        return [
            'total_masuk'  => $masuk,
            'total_keluar' => $keluar,
            'saldo'        => round($masuk - $keluar, 2),
        ];
    }

    public function getKasKelasMutasi($idKelas, $idTp, $idSmt, $limit = 100)
    {
        return $this->db->select('kkm.*, ms.nama AS nama_siswa, u.first_name AS pencatat_nama')
            ->from('keu_kas_kelas_mutasi kkm')
            ->join('master_siswa ms', 'ms.id_siswa = kkm.id_siswa', 'left')
            ->join('users u', 'u.id = kkm.created_by', 'left')
            ->where('kkm.id_kelas', (int)$idKelas)
            ->where('kkm.id_tp', (int)$idTp)
            ->where('kkm.id_smt', (int)$idSmt)
            ->order_by('kkm.tanggal', 'DESC')
            ->order_by('kkm.id', 'DESC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }

    public function getStudentsByClass($idKelas, $idTp, $idSmt)
    {
        return $this->db->select('ms.id_siswa, ms.nis, ms.nama')
            ->from('kelas_siswa ks')
            ->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner')
            ->where('ks.id_kelas', (int)$idKelas)
            ->where('ks.id_tp', (int)$idTp)
            ->where('ks.id_smt', (int)$idSmt)
            ->order_by('ms.nama', 'ASC')
            ->get()
            ->result();
    }

    public function getAllClassesKasOverview($idTp, $idSmt)
    {
        return $this->db->select("
            mk.id_kelas, mk.nama_kelas,
            COALESCE(SUM(CASE WHEN kkm.tipe IN ('masuk_iuran','masuk_lain') THEN kkm.nominal ELSE 0 END), 0) AS total_masuk,
            COALESCE(SUM(CASE WHEN kkm.tipe = 'keluar' THEN kkm.nominal ELSE 0 END), 0) AS total_keluar
        ", false)
            ->from('master_kelas mk')
            ->join('keu_kas_kelas_mutasi kkm', 'kkm.id_kelas = mk.id_kelas AND kkm.id_tp = ' . (int)$idTp . ' AND kkm.id_smt = ' . (int)$idSmt, 'left')
            ->where('mk.id_tp', (int)$idTp)
            ->where('mk.id_smt', (int)$idSmt)
            ->group_by('mk.id_kelas, mk.nama_kelas')
            ->order_by('mk.nama_kelas', 'ASC')
            ->get()
            ->result();
    }

    /* ======================================================================
       FASE C: Parent Payment Proof Submission, Bendahara Verification & AI Context
       ====================================================================== */

    /**
     * Parent submits payment proof (QRIS / DANA / Bank Transfer) -> enters 'menunggu_verifikasi' queue.
     */
    public function submitParentPayment($params)
    {
        $idSiswa   = (int)($params['id_siswa'] ?? 0);
        $tagihanId = (int)($params['tagihan_id'] ?? 0);
        $itemId    = (int)($params['item_id'] ?? 0);
        $metodeId  = (int)($params['metode_id'] ?? 0);
        $nominalIn = max(0.0, (float)($params['nominal_bayar'] ?? 0));
        $buktiFile = $params['bukti_file'] ?? null;
        $catatan   = trim((string)($params['catatan'] ?? ''));
        $userId    = (int)($params['user_id'] ?? 0);
        $idTp      = (int)($params['id_tp'] ?? 0);
        $idSmt     = (int)($params['id_smt'] ?? 0);

        if ($idSiswa <= 0 || $metodeId <= 0 || $nominalIn <= 0) {
            return ['status' => false, 'message' => 'Pilih metode pembayaran dan masukkan nominal (>0).'];
        }
        if (empty($buktiFile)) {
            return ['status' => false, 'message' => 'Unggah foto/tangkapan layar bukti pembayaran terlebih dahulu.'];
        }

        if ($tagihanId > 0) {
            $tagihan = $this->db->get_where('keu_tagihan', ['id' => $tagihanId, 'id_siswa' => $idSiswa])->row();
            if (!$tagihan) {
                return ['status' => false, 'message' => 'Tagihan siswa tidak ditemukan.'];
            }
            if ($tagihan->status === 'lunas' || $tagihan->status === 'bebas') {
                return ['status' => false, 'message' => 'Tagihan ini sudah lunas.'];
            }
            $itemId = (int)$tagihan->item_id;
        } else {
            $item = $this->db->get_where('keu_pos_item', ['id' => $itemId, 'aktif' => 1])->row();
            if (!$item) {
                return ['status' => false, 'message' => 'Pilih item pembayaran yang valid.'];
            }
        }

        $noKwt = $this->generateNoKwitansi();
        $ok = (bool)$this->db->insert('keu_transaksi', [
            'no_kwitansi'        => $noKwt,
            'tagihan_id'         => $tagihanId > 0 ? $tagihanId : null,
            'item_id'            => $itemId,
            'id_siswa'           => $idSiswa,
            'id_tp'              => $idTp ?: null,
            'id_smt'             => $idSmt ?: null,
            'metode_id'          => $metodeId,
            'tanggal_bayar'      => date('Y-m-d H:i:s'),
            'nominal_bayar'      => $nominalIn,
            'nominal_diterapkan' => 0.00,
            'nominal_kelebihan'  => 0.00,
            'pakai_deposit'      => 0.00,
            'sumber'             => 'orangtua',
            'bukti_file'         => $buktiFile,
            'status'             => 'menunggu_verifikasi',
            'catatan'            => $catatan,
            'created_by'         => $userId,
        ]);

        return [
            'status'      => $ok,
            'no_kwitansi' => $noKwt,
            'transaksi_id' => $ok ? (int)$this->db->insert_id() : 0,
            'message'     => $ok ? 'Bukti pembayaran berhasil dikirim (' . $noKwt . '). Menunggu verifikasi Bendahara Sekolah.' : 'Gagal mengirim bukti pembayaran.',
        ];
    }

    /* ======================================================================
       FASE C2: Fast-Response Notices (template based) & Multi-Bill Checklist Payment
       NOTE: AI never validates payments. Only Admin/Bendahara can mark a payment SAH.
       ====================================================================== */

    private function notifyParentThread($parentUserId, $idSiswa, $text)
    {
        $parentUserId = (int)$parentUserId;
        if ($parentUserId <= 0 || trim((string)$text) === '') {
            return;
        }
        try {
            $CI =& get_instance();
            $CI->load->model('Komunikasi_model', 'komunikasi');
            $thread = $CI->komunikasi->getOrCreateAiThread($parentUserId, ((int)$idSiswa > 0) ? (int)$idSiswa : null);
            $CI->komunikasi->addMessage($thread->id, 'ai_cs', null, $text);
        } catch (Throwable $e) {
            log_message('error', 'notifyParentThread: ' . $e->getMessage());
        }
    }

    public function getTxRowsForNotice($txId, $batchRef = '')
    {
        $txId     = (int)$txId;
        $batchRef = trim((string)$batchRef);
        if ($txId <= 0 && $batchRef === '') {
            return [];
        }

        $this->db->select('tx.id, tx.no_kwitansi, tx.batch_ref, tx.id_siswa, tx.nominal_bayar, tx.created_by, tx.sumber, kpi.nama AS nama_item, kt.periode_label, km.nama AS nama_metode');
        $this->db->from('keu_transaksi tx');
        $this->db->join('keu_pos_item kpi', 'kpi.id = tx.item_id', 'left');
        $this->db->join('keu_tagihan kt', 'kt.id = tx.tagihan_id', 'left');
        $this->db->join('keu_metode_bayar km', 'km.id = tx.metode_id', 'left');
        $this->db->where('tx.status', 'menunggu_verifikasi');
        if ($batchRef !== '') {
            $this->db->where('tx.batch_ref', $batchRef);
        } else {
            $this->db->where('tx.id', $txId);
        }
        return $this->db->order_by('tx.id', 'ASC')->get()->result();
    }

    private function composeNotice($rows, $kind, $note = '')
    {
        if (empty($rows)) {
            return '';
        }
        $total = 0.0;
        $lines = [];
        foreach ($rows as $r) {
            $nom    = (float)$r->nominal_bayar;
            $total += $nom;
            $label  = trim((string)$r->nama_item) . (!empty($r->periode_label) ? ' (' . $r->periode_label . ')' : ' (partisipasi sukarela)');
            $lines[] = '- ' . $label . ': Rp ' . number_format($nom, 0, ',', '.');
        }
        $list     = implode("\n", $lines);
        $totalStr = 'Rp ' . number_format($total, 0, ',', '.');
        $metode   = $rows[0]->nama_metode ?: '-';
        $ref      = !empty($rows[0]->batch_ref) ? $rows[0]->batch_ref : $rows[0]->no_kwitansi;

        if ($kind === 'received') {
            return "Terima kasih Bapak/Ibu atas pembayarannya.\n\nBukti pembayaran telah kami terima:\n{$list}\n\nTotal: {$totalStr} via {$metode}\nReferensi: {$ref}\n\nSaat ini bukti Anda sedang diperiksa oleh Bendahara Sekolah. Kami akan memberi kabar di sini setelah pembayaran disahkan.";
        }
        if ($kind === 'approved') {
            return "Pembayaran Anda telah diverifikasi dan disahkan oleh Bendahara Sekolah. Terima kasih.\n\n{$list}\n\nTotal: {$totalStr}\nReferensi: {$ref}\n\nKwitansi digital dapat dilihat di menu Keuangan > Riwayat & Kwitansi.";
        }
        return "Mohon maaf, bukti pembayaran Anda (Referensi {$ref}) belum dapat kami verifikasi.\n\n{$list}\n\nTotal: {$totalStr}\nAlasan: {$note}\n\nSilakan kirim ulang bukti pembayaran yang jelas, atau hubungi Bendahara melalui tombol \"Sambungkan ke Petugas Sekolah\".";
    }

    /**
     * Single-bill upload + instant thank-you notice in the parent's NOS Care chat.
     */
    public function submitParentPaymentNotify($params)
    {
        $res = $this->submitParentPayment($params);
        if (!empty($res['status']) && !empty($res['transaksi_id'])) {
            $rows = $this->getTxRowsForNotice((int)$res['transaksi_id'], '');
            if (!empty($rows)) {
                $this->notifyParentThread($params['user_id'] ?? 0, $params['id_siswa'] ?? 0, $this->composeNotice($rows, 'received'));
            }
        }
        return $res;
    }

    /**
     * Parent checks several bills (and/or voluntary items) and pays them with ONE proof.
     * Amounts of bills are always recomputed from the database, never trusted from the browser.
     */
    public function submitParentPaymentBatch($params)
    {
        $idSiswa    = (int)($params['id_siswa'] ?? 0);
        $metodeId   = (int)($params['metode_id'] ?? 0);
        $buktiFile  = $params['bukti_file'] ?? null;
        $catatan    = trim((string)($params['catatan'] ?? ''));
        $userId     = (int)($params['user_id'] ?? 0);
        $idTp       = (int)($params['id_tp'] ?? 0);
        $idSmt      = (int)($params['id_smt'] ?? 0);
        $tagihanIds = array_values(array_unique(array_filter(array_map('intval', (array)($params['tagihan_ids'] ?? [])))));
        $sukarela   = (array)($params['sukarela'] ?? []);

        if ($idSiswa <= 0 || $metodeId <= 0) {
            return ['status' => false, 'message' => 'Pilih metode pembayaran terlebih dahulu.'];
        }
        if (empty($buktiFile)) {
            return ['status' => false, 'message' => 'Unggah foto/tangkapan layar bukti pembayaran terlebih dahulu.'];
        }
        if (!$this->db->get_where('keu_metode_bayar', ['id' => $metodeId, 'aktif' => 1])->row()) {
            return ['status' => false, 'message' => 'Metode pembayaran tidak valid.'];
        }

        $lines   = [];
        $skipped = 0;

        foreach ($tagihanIds as $tid) {
            $t = $this->db->select('id, item_id, nominal_netto, total_terbayar, status')
                ->from('keu_tagihan')
                ->where('id', $tid)
                ->where('id_siswa', $idSiswa)
                ->get()
                ->row();
            if (!$t || in_array($t->status, ['lunas', 'bebas'], true)) {
                $skipped++;
                continue;
            }
            $pending = (int)$this->db->where('tagihan_id', $tid)->where('status', 'menunggu_verifikasi')->count_all_results('keu_transaksi');
            if ($pending > 0) {
                $skipped++;
                continue;
            }
            $sisa = max(0.0, round((float)$t->nominal_netto - (float)$t->total_terbayar, 2));
            if ($sisa <= 0) {
                $skipped++;
                continue;
            }
            $lines[] = ['tagihan_id' => $tid, 'item_id' => (int)$t->item_id, 'nominal' => $sisa];
        }

        foreach ($sukarela as $iid => $nom) {
            $iid = (int)$iid;
            $nom = (float)$nom;
            if ($iid <= 0 || $nom <= 0) {
                continue;
            }
            $item = $this->db->get_where('keu_pos_item', ['id' => $iid, 'aktif' => 1, 'sifat_tagihan' => 'sukarela'])->row();
            if (!$item) {
                $skipped++;
                continue;
            }
            $lines[] = ['tagihan_id' => null, 'item_id' => $iid, 'nominal' => $nom];
        }

        if (empty($lines)) {
            return ['status' => false, 'message' => 'Tidak ada item yang valid untuk dibayar (mungkin sudah lunas atau bukti sebelumnya masih menunggu verifikasi).'];
        }

        $batchRef = 'BP' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
        $total    = 0.0;

        $this->db->trans_start();
        foreach ($lines as $i => $ln) {
            $total += (float)$ln['nominal'];
            $this->db->insert('keu_transaksi', [
                'no_kwitansi'        => $this->generateNoKwitansi() . '-' . ($i + 1),
                'tagihan_id'         => $ln['tagihan_id'],
                'item_id'            => $ln['item_id'],
                'id_siswa'           => $idSiswa,
                'id_tp'              => $idTp ?: null,
                'id_smt'             => $idSmt ?: null,
                'metode_id'          => $metodeId,
                'tanggal_bayar'      => date('Y-m-d H:i:s'),
                'nominal_bayar'      => $ln['nominal'],
                'nominal_diterapkan' => 0.00,
                'nominal_kelebihan'  => 0.00,
                'pakai_deposit'      => 0.00,
                'sumber'             => 'orangtua',
                'bukti_file'         => $buktiFile,
                'batch_ref'          => $batchRef,
                'status'             => 'menunggu_verifikasi',
                'catatan'            => $catatan,
                'created_by'         => $userId,
            ]);
        }
        $this->db->trans_complete();

        if (!$this->db->trans_status()) {
            return ['status' => false, 'message' => 'Gagal mengirim bukti pembayaran.'];
        }

        $rows = $this->getTxRowsForNotice(0, $batchRef);
        $this->notifyParentThread($userId, $idSiswa, $this->composeNotice($rows, 'received'));

        return [
            'status'    => true,
            'batch_ref' => $batchRef,
            'total'     => $total,
            'count'     => count($lines),
            'message'   => 'Bukti pembayaran untuk ' . count($lines) . ' item (Total Rp ' . number_format($total, 0, ',', '.') . ') berhasil dikirim. Ucapan terima kasih dan status verifikasi tersedia di menu NOS Care.',
        ];
    }

    /**
     * Single verification + notice back to the parent's NOS Care chat.
     */
    public function verifyAndNotify($txId, $approve, $adminUserId, $rejectNote = '')
    {
        $rows = $this->getTxRowsForNotice((int)$txId, '');
        $res  = $this->verifyParentPayment($txId, $approve, $adminUserId, $rejectNote);
        if (!empty($res['status']) && !empty($rows) && $rows[0]->sumber === 'orangtua') {
            $note = trim((string)$rejectNote) ?: 'Bukti pembayaran tidak sesuai / belum masuk rekening.';
            $this->notifyParentThread($rows[0]->created_by, $rows[0]->id_siswa, $this->composeNotice($rows, $approve ? 'approved' : 'rejected', $note));
        }
        return $res;
    }

    /**
     * Verify every item that was paid with one proof in a single decision.
     */
    public function verifyBatch($batchRef, $approve, $adminUserId, $rejectNote = '')
    {
        $rows = $this->getTxRowsForNotice(0, $batchRef);
        if (empty($rows)) {
            return ['status' => false, 'message' => 'Batch pembayaran tidak ditemukan atau sudah diverifikasi.'];
        }

        $okCount = 0;
        foreach ($rows as $r) {
            $res = $this->verifyParentPayment((int)$r->id, $approve, $adminUserId, $rejectNote);
            if (!empty($res['status'])) {
                $okCount++;
            }
        }

        if ($okCount > 0 && $rows[0]->sumber === 'orangtua') {
            $note = trim((string)$rejectNote) ?: 'Bukti pembayaran tidak sesuai / belum masuk rekening.';
            $this->notifyParentThread($rows[0]->created_by, $rows[0]->id_siswa, $this->composeNotice($rows, $approve ? 'approved' : 'rejected', $note));
        }

        return [
            'status'  => $okCount > 0,
            'message' => $okCount > 0
                ? ($approve ? $okCount . ' item pembayaran disetujui (SAH) dan orang tua sudah diberi kabar.' : $okCount . ' item pembayaran ditolak dan orang tua sudah diberi kabar.')
                : 'Gagal memproses batch pembayaran.',
        ];
    }

    public function getPendingVerifications($limit = 80)
    {
        return $this->db->select('tx.*, kpi.nama AS nama_item, kt.periode_label, kt.nominal_netto, kt.total_terbayar, km.nama AS nama_metode, ms.nama AS nama_siswa, ms.nis, mk.nama_kelas, u.first_name AS pengirim_nama, u.phone AS pengirim_hp')
            ->from('keu_transaksi tx')
            ->join('keu_pos_item kpi', 'kpi.id = tx.item_id', 'left')
            ->join('keu_tagihan kt', 'kt.id = tx.tagihan_id', 'left')
            ->join('keu_metode_bayar km', 'km.id = tx.metode_id', 'left')
            ->join('master_siswa ms', 'ms.id_siswa = tx.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = kt.id_kelas', 'left')
            ->join('users u', 'u.id = tx.created_by', 'left')
            ->where('tx.status', 'menunggu_verifikasi')
            ->order_by('tx.id', 'ASC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }

    /**
     * Bendahara approves or rejects parent-submitted payment proof atomically.
     */
    public function verifyParentPayment($txId, $approve, $adminUserId, $rejectNote = '')
    {
        $tx = $this->db->get_where('keu_transaksi', ['id' => (int)$txId])->row();
        if (!$tx || $tx->status !== 'menunggu_verifikasi') {
            return ['status' => false, 'message' => 'Transaksi tidak ditemukan atau sudah diverifikasi.'];
        }

        if (!$approve) {
            $this->db->where('id', (int)$tx->id)->update('keu_transaksi', [
                'status'      => 'ditolak',
                'void_reason' => substr(trim($rejectNote) ?: 'Bukti pembayaran tidak sesuai / belum masuk rekening.', 0, 255),
                'verified_by' => (int)$adminUserId,
                'verified_at' => date('Y-m-d H:i:s'),
            ]);
            return ['status' => true, 'message' => 'Bukti pembayaran ditolak dan pemberitahuan tercatat.'];
        }

        $this->db->trans_start();

        $nominalIn  = (float)$tx->nominal_bayar;
        $diterapkan = $nominalIn;
        $kelebihan  = 0.0;

        if (!empty($tx->tagihan_id)) {
            $tagihan = $this->db->get_where('keu_tagihan', ['id' => (int)$tx->tagihan_id])->row();
            if ($tagihan) {
                $sisa = max(0.0, round((float)$tagihan->nominal_netto - (float)$tagihan->total_terbayar, 2));
                if ($nominalIn > $sisa) {
                    $diterapkan = $sisa;
                    $kelebihan  = round($nominalIn - $sisa, 2);
                } else {
                    $diterapkan = $nominalIn;
                    $kelebihan  = 0.0;
                }
                $newPaid   = round((float)$tagihan->total_terbayar + $diterapkan, 2);
                $newStatus = ($newPaid >= (float)$tagihan->nominal_netto) ? 'lunas' : 'cicil';
                $this->db->where('id', (int)$tagihan->id)->update('keu_tagihan', [
                    'total_terbayar' => $newPaid,
                    'status'         => $newStatus,
                ]);
            }
        }

        $this->db->where('id', (int)$tx->id)->update('keu_transaksi', [
            'nominal_diterapkan' => $diterapkan,
            'nominal_kelebihan'  => $kelebihan,
            'status'             => 'sah',
            'verified_by'        => (int)$adminUserId,
            'verified_at'        => date('Y-m-d H:i:s'),
        ]);

        if ($kelebihan > 0) {
            $this->adjustStudentDeposit($tx->id_siswa, $kelebihan, 'kredit_kelebihan', $tx->id, 'Kelebihan bayar dari verifikasi ' . $tx->no_kwitansi, $adminUserId);
        }

        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return ['status' => false, 'message' => 'Gagal memverifikasi pembayaran.'];
        }

        $msg = 'Pembayaran ' . $tx->no_kwitansi . ' disetujui (SAH) dan kwitansi digital aktif di Portal Orang Tua.';
        if ($kelebihan > 0) {
            $msg .= ' Kelebihan Rp ' . number_format($kelebihan, 0, ',', '.') . ' masuk Saldo Deposit siswa.';
        }
        return ['status' => true, 'message' => $msg];
    }

    /**
     * Compact student finance summary for NOS Parent portal & NOS Care AI CS prompt context.
     */
    public function getParentFinanceSummary($idSiswa, $idTp, $idSmt)
    {
        $idSiswa = (int)$idSiswa;
        $tagihan = $this->getTagihanList($idTp, $idSmt, ['id_siswa' => $idSiswa], 100);
        $totalTunggakan = 0.0;
        $openList = [];
        $lunasCount = 0;

        foreach ($tagihan as $t) {
            if ($t->status === 'lunas' || $t->status === 'bebas') {
                $lunasCount++;
            } else {
                $sisa = max(0.0, (float)$t->nominal_netto - (float)$t->total_terbayar);
                $totalTunggakan += $sisa;
                $openList[] = $t->nama_item . ' (' . $t->periode_label . '): sisa Rp ' . number_format($sisa, 0, ',', '.');
            }
        }

        return [
            'total_tunggakan' => round($totalTunggakan, 2),
            'saldo_deposit'   => $this->getStudentDeposit($idSiswa),
            'open_count'      => count($openList),
            'lunas_count'     => $lunasCount,
            'open_labels'     => $openList,
            'tagihan'         => $tagihan,
        ];
    }

    /* ---------------- FASE D: Laporan Tunggakan, Rekapitulasi & Buku Kas ---------------- */

    /**
     * Get students with active arrears (tunggakan), grouped by student with breakdown of overdue items.
     * Filterable by id_kelas, item_id, search (nama/nis).
     */
    public function getLaporanTunggakan($idTp, $idSmt, $filters = [])
    {
        $this->db->select('kt.id AS tagihan_id, kt.id_siswa, kt.id_kelas, kt.item_id, kt.nominal_netto, kt.total_terbayar, kt.status, kt.periode_label, kt.jatuh_tempo,
                           ms.nama AS nama_siswa, ms.nis, ms.nisn, mk.nama_kelas, kpi.nama AS nama_item, kpi.jenis_periode AS tipe_item')
            ->from('keu_tagihan kt')
            ->join('master_siswa ms', 'ms.id_siswa = kt.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = kt.id_kelas', 'left')
            ->join('keu_pos_item kpi', 'kpi.id = kt.item_id', 'inner')
            ->where_in('kt.status', ['belum_bayar', 'cicil']);

        if (!empty($idTp)) {
            $this->db->where('kt.id_tp', (int)$idTp);
        }
        if (!empty($idSmt)) {
            $this->db->where('kt.id_smt', (int)$idSmt);
        }
        if (!empty($filters['id_kelas'])) {
            $this->db->where('kt.id_kelas', (int)$filters['id_kelas']);
        }
        if (!empty($filters['item_id'])) {
            $this->db->where('kt.item_id', (int)$filters['item_id']);
        }
        if (!empty($filters['q'])) {
            $q = trim($filters['q']);
            $this->db->group_start()
                ->like('ms.nama', $q)
                ->or_like('ms.nis', $q)
                ->group_end();
        }

        $rows = $this->db->order_by('mk.nama_kelas', 'ASC')
            ->order_by('ms.nama', 'ASC')
            ->order_by('kt.id', 'ASC')
            ->get()
            ->result();

        // Group rows per student
        $students = [];
        $totalNominalTunggakan = 0.0;
        $totalItemCount = 0;

        foreach ($rows as $r) {
            $sisa = max(0.0, round((float)$r->nominal_netto - (float)$r->total_terbayar, 2));
            if ($sisa <= 0) continue;

            $sid = (int)$r->id_siswa;
            if (!isset($students[$sid])) {
                // Get linked parent count / names
                $parents = $this->db->select('u.id, u.first_name, u.phone')
                    ->from('parent_student ps')
                    ->join('users u', 'u.id = ps.parent_user_id', 'inner')
                    ->where('ps.id_siswa', $sid)
                    ->get()
                    ->result();

                $students[$sid] = [
                    'id_siswa'       => $sid,
                    'nama_siswa'     => $r->nama_siswa,
                    'nis'            => $r->nis,
                    'nisn'           => $r->nisn,
                    'nama_kelas'     => $r->nama_kelas ?: '-',
                    'parents'        => $parents,
                    'parent_count'   => count($parents),
                    'total_sisa'     => 0.0,
                    'items'          => [],
                ];
            }

            $students[$sid]['total_sisa'] += $sisa;
            $students[$sid]['items'][] = [
                'tagihan_id'    => (int)$r->tagihan_id,
                'nama_item'     => $r->nama_item,
                'periode_label' => $r->periode_label,
                'jatuh_tempo'   => $r->jatuh_tempo,
                'nominal_netto' => (float)$r->nominal_netto,
                'total_terbayar'=> (float)$r->total_terbayar,
                'sisa'          => $sisa,
                'status'        => $r->status,
            ];

            $totalNominalTunggakan += $sisa;
            $totalItemCount++;
        }

        return [
            'students'         => array_values($students),
            'total_students'   => count($students),
            'total_items'      => $totalItemCount,
            'total_tunggakan'  => $totalNominalTunggakan,
        ];
    }

    /**
     * Send 1-click reminders to parents of students with arrears.
     * Can target a single student ($targetSiswaId > 0) or all students matching the current filtered list.
     */
    public function blastTunggakanReminder($idTp, $idSmt, $filters = [], $senderUserId = 1, $customNote = '')
    {
        $report = $this->getLaporanTunggakan($idTp, $idSmt, $filters);
        $countSent = 0;
        $this->load->model('Komunikasi_model', 'kom');

        foreach ($report['students'] as $st) {
            $sid = (int)$st['id_siswa'];
            $namaSiswa = $st['nama_siswa'];
            $namaKelas = $st['nama_kelas'];
            $totalSisa = 'Rp ' . number_format($st['total_sisa'], 0, ',', '.');

            // Format items list
            $itemLines = [];
            foreach ($st['items'] as $it) {
                $itemLines[] = "- {$it['nama_item']} ({$it['periode_label']}): Rp " . number_format($it['sisa'], 0, ',', '.');
            }
            $itemsText = implode("\n", $itemLines);

            $judul = "Pengingat Administrasi & SPP - Ananda {$namaSiswa} ({$namaKelas})";
            $pesan = "Yth. Bapak/Ibu Orang Tua/Wali Ananda {$namaSiswa},\n\n" .
                     "Kami dari pihak sekolah ingin menyampaikan informasi rekapitulasi administrasi/tagihan pendidikan ananda yang saat ini masih terbuka:\n\n" .
                     "{$itemsText}\n\n" .
                     "Total Tagihan Terbuka: {$totalSisa}\n\n" .
                     (!empty($customNote) ? "Catatan Sekolah:\n{$customNote}\n\n" : "") .
                     "Pembayaran dapat dilakukan melalui loket sekolah atau ditransfer melalui rekening/QRIS resmi sekolah yang tertera pada menu Keuangan di aplikasi ini. Jika sudah melakukan transfer, silakan kirimkan bukti bayar melalui menu Keuangan.\n\n" .
                     "Terima kasih atas perhatian dan kerja sama Bapak/Ibu.";

            // 1. Create parent_blast targeting this student
            $this->kom->createBlast($senderUserId, $judul, $pesan, 'siswa', $sid);

            // 2. Also inject directly into 2-way parent threads if exists
            $parents = $st['parents'];
            foreach ($parents as $p) {
                $thread = $this->db->get_where('parent_threads', [
                    'parent_user_id' => (int)$p->id,
                    'id_siswa'       => $sid,
                ])->row();

                if ($thread) {
                    $this->db->insert('parent_messages', [
                        'thread_id'       => (int)$thread->id,
                        'sender_type'     => 'admin',
                        'sender_user_id'  => (int)$senderUserId,
                        'pesan'           => $pesan,
                        'is_ai_generated' => 0,
                        'created_at'      => date('Y-m-d H:i:s'),
                    ]);
                    $this->db->where('id', (int)$thread->id)->update('parent_threads', [
                        'last_message_at' => date('Y-m-d H:i:s'),
                        'last_message_by' => 'admin',
                        'status'          => 'open',
                    ]);
                }
            }

            $countSent++;
        }

        return [
            'status'     => true,
            'count_sent' => $countSent,
            'message'    => "Pesan pengingat berhasil dikirimkan kepada {$countSent} siswa/orang tua.",
        ];
    }

    /**
     * Get financial transaction recap (Rekapitulasi Pembayaran)
     * Filterable by date range, payment method (metode_id), item pos (item_id), class (id_kelas), status ('sah', etc.)
     */
    public function getRekapTransaksi($filters = [], $limit = 500, $offset = 0)
    {
        $this->db->select('tx.*, kpi.nama AS nama_item, kt.periode_label, km.nama AS nama_metode, km.tipe AS tipe_metode,
                           ms.nama AS nama_siswa, ms.nis, mk.nama_kelas, u.first_name AS nama_kasir')
            ->from('keu_transaksi tx')
            ->join('keu_pos_item kpi', 'kpi.id = tx.item_id', 'left')
            ->join('keu_tagihan kt', 'kt.id = tx.tagihan_id', 'left')
            ->join('keu_metode_bayar km', 'km.id = tx.metode_id', 'left')
            ->join('master_siswa ms', 'ms.id_siswa = tx.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = kt.id_kelas', 'left')
            ->join('users u', 'u.id = tx.created_by', 'left');

        if (!empty($filters['tgl_mulai'])) {
            $this->db->where('DATE(tx.tanggal_bayar) >=', $filters['tgl_mulai']);
        }
        if (!empty($filters['tgl_akhir'])) {
            $this->db->where('DATE(tx.tanggal_bayar) <=', $filters['tgl_akhir']);
        }
        if (!empty($filters['metode_id'])) {
            $this->db->where('tx.metode_id', (int)$filters['metode_id']);
        }
        if (!empty($filters['item_id'])) {
            $this->db->where('tx.item_id', (int)$filters['item_id']);
        }
        if (!empty($filters['id_kelas'])) {
            $this->db->where('kt.id_kelas', (int)$filters['id_kelas']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('tx.status', $filters['status']);
        } else {
            $this->db->where('tx.status', 'sah'); // default only valid transactions
        }
        if (!empty($filters['q'])) {
            $q = trim($filters['q']);
            $this->db->group_start()
                ->like('ms.nama', $q)
                ->or_like('ms.nis', $q)
                ->or_like('tx.no_kwitansi', $q)
                ->group_end();
        }

        $this->db->order_by('tx.tanggal_bayar', 'DESC')->order_by('tx.id', 'DESC');
        if ($limit > 0) {
            $this->db->limit((int)$limit, (int)$offset);
        }

        return $this->db->get()->result();
    }

    /**
     * Get aggregate cashbook summary per payment method (Buku Kas per Metode: Cash, QRIS, Transfer, DANA)
     */
    public function getBukuKasSummary($tglMulai = null, $tglAkhir = null)
    {
        $this->db->select('km.id AS metode_id, km.nama AS nama_metode, km.tipe AS tipe_metode,
                           COUNT(tx.id) AS total_transaksi,
                           COALESCE(SUM(tx.nominal_bayar), 0) AS total_masuk,
                           COALESCE(SUM(tx.nominal_diterapkan), 0) AS total_diterapkan,
                           COALESCE(SUM(tx.nominal_kelebihan), 0) AS total_kelebihan')
            ->from('keu_metode_bayar km')
            ->join('keu_transaksi tx', 'tx.metode_id = km.id AND tx.status = "sah"', 'left');

        if (!empty($tglMulai)) {
            $this->db->where('DATE(tx.tanggal_bayar) >=', $tglMulai);
        }
        if (!empty($tglAkhir)) {
            $this->db->where('DATE(tx.tanggal_bayar) <=', $tglAkhir);
        }

        $res = $this->db->group_by('km.id')->order_by('km.tipe', 'ASC')->order_by('km.id', 'ASC')->get()->result();

        $grandTotal = 0.0;
        $grandTx = 0;
        foreach ($res as $r) {
            $grandTotal += (float)$r->total_masuk;
            $grandTx += (int)$r->total_transaksi;
        }

        return [
            'methods'     => $res,
            'grand_total' => $grandTotal,
            'grand_tx'    => $grandTx,
        ];
    }

    /**
     * Get Overpayment Deposit Report (Laporan Saldo Kelebihan Bayar / Deposit Siswa)
     */
    public function getLaporanDeposit($limit = 100)
    {
        return $this->db->select('kd.*, ms.nama AS nama_siswa, ms.nis, ms.nisn, mk.nama_kelas')
            ->from('keu_saldo_deposit kd')
            ->join('master_siswa ms', 'ms.id_siswa = kd.id_siswa', 'inner')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa', 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where('kd.saldo >', 0)
            ->order_by('kd.saldo', 'DESC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }
}
