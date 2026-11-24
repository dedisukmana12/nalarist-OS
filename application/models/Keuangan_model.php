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
            'message'     => $ok ? 'Bukti pembayaran berhasil dikirim (' . $noKwt . '). Menunggu verifikasi Bendahara Sekolah.' : 'Gagal mengirim bukti pembayaran.',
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
}
