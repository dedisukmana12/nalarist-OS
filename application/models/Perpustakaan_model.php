<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Perpustakaan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    protected function ensureTables(): void
    {
        if ($this->db->table_exists('perpustakaan_sirkulasi')
            && !$this->db->field_exists('kondisi_kembali', 'perpustakaan_sirkulasi')) {
            $this->db->query("ALTER TABLE `perpustakaan_sirkulasi`
                ADD `kondisi_kembali` ENUM('baik','rusak_ringan','rusak_berat','hilang') NULL DEFAULT NULL
                AFTER `tanggal_kembali`");
        }
        if (!$this->db->table_exists('wa_outbox')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `wa_outbox` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tujuan` VARCHAR(30) NOT NULL,
                `nama_penerima` VARCHAR(120) NULL,
                `pesan` TEXT NOT NULL,
                `jenis` VARCHAR(40) NOT NULL DEFAULT 'umum',
                `id_siswa` INT NULL,
                `id_guru` INT NULL,
                `ref_id` BIGINT UNSIGNED NULL,
                `status` ENUM('antri','diproses','terkirim','gagal','dilewati_mode_off') NOT NULL DEFAULT 'antri',
                `mode_kirim` VARCHAR(32) NULL,
                `percobaan` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `jadwal_kirim` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `terkirim_at` DATETIME NULL,
                `error` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_status_jadwal` (`status`,`jadwal_kirim`),
                KEY `idx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function getBukuList($limit = 100, $offset = 0, $kategori = null, $format = null, $search = null)
    {
        if ($kategori) {
            $this->db->where('kategori', $kategori);
        }
        if ($format) {
            $this->db->where('format_buku', $format);
        }
        if ($search) {
            $this->db->group_start();
            $this->db->like('judul', $search);
            $this->db->or_like('pengarang', $search);
            $this->db->or_like('barcode_buku', $search);
            $this->db->or_like('isbn', $search);
            $this->db->group_end();
        }
        return $this->db->order_by('id', 'DESC')->limit((int)$limit, (int)$offset)->get('perpustakaan_buku')->result();
    }

    public function getBukuById($id)
    {
        return $this->db->get_where('perpustakaan_buku', ['id' => (int)$id])->row();
    }

    public function getBukuByBarcode($barcode)
    {
        return $this->db->get_where('perpustakaan_buku', ['barcode_buku' => trim((string)$barcode)])->row();
    }

    public function saveBuku($data)
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $barcode = !empty($data['barcode_buku']) ? trim((string)$data['barcode_buku']) : 'BK-' . date('Y') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

        $payload = [
            'judul'            => trim((string)$data['judul']),
            'pengarang'        => trim((string)$data['pengarang']),
            'penerbit'         => trim((string)($data['penerbit'] ?? '')),
            'tahun_terbit'     => !empty($data['tahun_terbit']) ? (int)$data['tahun_terbit'] : date('Y'),
            'isbn'             => trim((string)($data['isbn'] ?? '')),
            'barcode_buku'     => $barcode,
            'kategori'         => trim((string)($data['kategori'] ?? 'Umum')),
            'lokasi_rak'       => trim((string)($data['lokasi_rak'] ?? '')),
            'format_buku'      => in_array($data['format_buku'] ?? '', ['fisik', 'digital', 'hybrid'], true) ? $data['format_buku'] : 'fisik',
            'stok_total'       => max(0, (int)($data['stok_total'] ?? 1)),
            'stok_tersedia'    => max(0, (int)($data['stok_tersedia'] ?? 1)),
            'file_gdrive_url'  => trim((string)($data['file_gdrive_url'] ?? '')),
            'cover_gdrive_url' => trim((string)($data['cover_gdrive_url'] ?? '')),
            'sinopsis'         => trim((string)($data['sinopsis'] ?? '')),
            'sumber_karya'     => in_array($data['sumber_karya'] ?? '', ['penerbit_luar', 'karya_guru_nos'], true) ? $data['sumber_karya'] : 'penerbit_luar',
            'id_karya_guru'    => !empty($data['id_karya_guru']) ? (int)$data['id_karya_guru'] : null,
            'is_active'        => isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ];

        if ($id > 0) {
            $this->db->where('id', $id)->update('perpustakaan_buku', $payload);
            return $id;
        } else {
            $this->db->insert('perpustakaan_buku', $payload);
            return $this->db->insert_id();
        }
    }

    public function deleteBuku($id)
    {
        return $this->db->where('id', (int)$id)->delete('perpustakaan_buku');
    }

    public function getSirkulasiList($status = null, $limit = 100)
    {
        $this->db->select('s.*, b.judul, b.barcode_buku, b.pengarang, sw.nama as nama_siswa, sw.nisn, sw.nis');
        $this->db->from('perpustakaan_sirkulasi s');
        $this->db->join('perpustakaan_buku b', 's.id_buku = b.id', 'left');
        $this->db->join('master_siswa sw', 's.id_siswa = sw.id_siswa', 'left');
        if ($status) {
            $this->db->where('s.status', $status);
        }
        return $this->db->order_by('s.id', 'DESC')->limit((int)$limit)->get()->result();
    }

    public function pinjamBuku($barcodeBuku, $idSiswa, $durasiHari = 7, $catatan = '')
    {
        $this->db->trans_begin();
        $buku = $this->db->query('SELECT * FROM perpustakaan_buku WHERE barcode_buku = ? LIMIT 1 FOR UPDATE', [trim((string)$barcodeBuku)])->row();
        if (!$buku) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Buku dengan barcode ' . $barcodeBuku . ' tidak ditemukan.'];
        }
        if ((int)$buku->stok_tersedia < 1) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Stok buku "' . $buku->judul . '" sedang habis.'];
        }

        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => (int)$idSiswa])->row();
        if (!$siswa) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Data santri/siswa tidak ditemukan.'];
        }
        $alreadyBorrowed = $this->db->get_where('perpustakaan_sirkulasi', [
            'id_buku' => $buku->id,
            'id_siswa' => $siswa->id_siswa,
            'status' => 'dipinjam',
        ])->num_rows();
        if ($alreadyBorrowed > 0) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => $siswa->nama . ' masih meminjam buku ini dan belum mengembalikannya.'];
        }

        $tglPinjam = date('Y-m-d');
        $batasKembali = date('Y-m-d', strtotime('+' . max(1, (int)$durasiHari) . ' days'));
        $kodeTrx = 'TRX-' . date('ymd') . '-' . mt_rand(1000, 9999);
        $payload = [
            'kode_transaksi' => $kodeTrx,
            'id_buku' => $buku->id,
            'id_siswa' => $siswa->id_siswa,
            'tanggal_pinjam' => $tglPinjam,
            'batas_kembali' => $batasKembali,
            'status' => 'dipinjam',
            'catatan' => $catatan,
        ];
        $inserted = $this->db->insert('perpustakaan_sirkulasi', $payload);
        $sirkulasiId = $inserted ? (int)$this->db->insert_id() : 0;
        $stockUpdated = $inserted && $this->db->where('id', $buku->id)
            ->set('stok_tersedia', 'stok_tersedia - 1', false)->update('perpustakaan_buku');
        if ($this->db->trans_status() === false || $sirkulasiId <= 0 || !$stockUpdated) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Peminjaman gagal diproses.'];
        }
        $this->db->trans_commit();

        $phone = $siswa->hp ?: ($siswa->nohp_ayah ?: ($siswa->nohp_ibu ?: null));
        $message = "Informasi Peminjaman Perpustakaan\n\n"
            . "Santri/siswa *{$siswa->nama}* telah meminjam buku:\n"
            . "Judul: *{$buku->judul}*\nBarcode: {$buku->barcode_buku}\n"
            . "Batas pengembalian: *{$batasKembali}*\n\nMohon dijaga dengan baik dan dikembalikan tepat waktu.";
        $waId = $phone ? $this->enqueueWa($phone, $siswa->nama, $message, 'perpustakaan_pinjam', (int)$siswa->id_siswa, $sirkulasiId) : 0;

        return [
            'ok' => true,
            'sirkulasi_id' => $sirkulasiId,
            'kode_transaksi' => $kodeTrx,
            'judul' => $buku->judul,
            'nama_siswa' => $siswa->nama,
            'batas_kembali' => $batasKembali,
            'wa_outbox_id' => $waId,
        ];
    }

    public function kembalikanBuku($sirkulasiId, $kondisi = 'baik')
    {
        if (!in_array($kondisi, ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'], true)) {
            return ['ok' => false, 'error' => 'Kondisi pengembalian tidak valid.'];
        }
        $this->db->trans_begin();
        $sirkulasi = $this->db->query('SELECT * FROM perpustakaan_sirkulasi WHERE id = ? LIMIT 1 FOR UPDATE', [(int)$sirkulasiId])->row();
        if (!$sirkulasi || $sirkulasi->status === 'kembali') {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Transaksi tidak valid atau sudah dikembalikan.'];
        }

        $tglKembali = date('Y-m-d');
        $terlambatHari = max(0, (int)((strtotime($tglKembali) - strtotime($sirkulasi->batas_kembali)) / 86400));
        $tarifDendaPerHari = 500;
        $totalDenda = $terlambatHari * $tarifDendaPerHari;
        $buku = $this->db->query('SELECT id, stok_total, stok_tersedia FROM perpustakaan_buku WHERE id = ? LIMIT 1 FOR UPDATE', [(int)$sirkulasi->id_buku])->row();
        if (!$buku) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Buku pada transaksi tidak ditemukan.'];
        }
        $updated = $this->db->where('id', $sirkulasi->id)->update('perpustakaan_sirkulasi', [
            'tanggal_kembali' => $tglKembali,
            'kondisi_kembali' => $kondisi,
            'status' => 'kembali',
            'denda' => $totalDenda,
            'catatan' => $sirkulasi->catatan . " [Kembali: {$tglKembali}, Kondisi: {$kondisi}]",
        ]);
        if ($kondisi === 'hilang') {
            $stockUpdated = $updated && $this->db->where('id', $sirkulasi->id_buku)
                ->set('stok_total', 'GREATEST(stok_tersedia, stok_total - 1)', false)
                ->update('perpustakaan_buku');
        } else {
            $stockUpdated = $updated && $this->db->where('id', $sirkulasi->id_buku)
                ->set('stok_tersedia', 'LEAST(stok_total, stok_tersedia + 1)', false)
                ->update('perpustakaan_buku');
        }
        if ($this->db->trans_status() === false || !$updated || !$stockUpdated) {
            $this->db->trans_rollback();
            return ['ok' => false, 'error' => 'Pengembalian gagal diproses.'];
        }
        $this->db->trans_commit();

        $buku = $this->getBukuById($sirkulasi->id_buku);
        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $sirkulasi->id_siswa])->row();
        $phone = $siswa ? ($siswa->hp ?: ($siswa->nohp_ayah ?: ($siswa->nohp_ibu ?: null))) : null;
        $message = $siswa && $buku
            ? "Informasi Pengembalian Perpustakaan\n\nBuku *{$buku->judul}* telah dikembalikan oleh *{$siswa->nama}*.\n"
                . "Tanggal kembali: {$tglKembali}\nKondisi: {$kondisi}\nTerlambat: {$terlambatHari} hari\nDenda: Rp {$totalDenda}"
            : '';
        $waId = $phone && $message !== ''
            ? $this->enqueueWa($phone, $siswa->nama, $message, 'perpustakaan_kembali', (int)$siswa->id_siswa, (int)$sirkulasi->id)
            : 0;

        return [
            'ok' => true,
            'terlambat_hari' => $terlambatHari,
            'denda' => $totalDenda,
            'kondisi_kembali' => $kondisi,
            'wa_outbox_id' => $waId,
        ];
    }

    public function getWaOutboxList($limit = 50)
    {
        return $this->db->where_in('jenis', ['perpustakaan_pinjam', 'perpustakaan_kembali'])
            ->order_by('id', 'DESC')->limit((int)$limit)->get('wa_outbox')->result();
    }

    public function getLibraryStats()
    {
        $totalJudul    = $this->db->count_all_results('perpustakaan_buku');
        $totalFisik    = $this->db->select_sum('stok_total')->get('perpustakaan_buku')->row()->stok_total ?? 0;
        $totalDigital  = $this->db->where_in('format_buku', ['digital', 'hybrid'])->count_all_results('perpustakaan_buku');
        $karyaGuru     = $this->db->where('sumber_karya', 'karya_guru_nos')->count_all_results('perpustakaan_buku');
        $sedangDipinjam= $this->db->where('status', 'dipinjam')->count_all_results('perpustakaan_sirkulasi');

        return [
            'total_judul'     => (int)$totalJudul,
            'total_fisik'     => (int)$totalFisik,
            'total_digital'   => (int)$totalDigital,
            'total_karya_guru'=> (int)$karyaGuru,
            'sedang_dipinjam' => (int)$sedangDipinjam,
        ];
    }

    protected function enqueueWa($phone, $namaPenerima, $pesan, $jenis, $idSiswa, $refId)
    {
        if (empty($phone)) return 0;
        $cfg = $this->db->table_exists('wa_config') ? $this->db->get_where('wa_config', ['id' => 1])->row() : null;
        $mode = $cfg ? $cfg->mode : 'app_only';
        $minD = $cfg ? max(1, (int)$cfg->jeda_min_detik) : 3;
        $maxD = $cfg ? max($minD, (int)$cfg->jeda_maks_detik) : 6;
        $lastRow = $this->db->select_max('jadwal_kirim', 'max_jk')->where('status', 'antri')->get('wa_outbox')->row();
        $lastTs = $lastRow && !empty($lastRow->max_jk) ? strtotime($lastRow->max_jk) : 0;
        $nowTs = time();
        $scheduled = $lastTs >= $nowTs ? $lastTs + random_int($minD, $maxD) : $nowTs;
        $inserted = $this->db->insert('wa_outbox', [
            'tujuan' => $phone,
            'nama_penerima' => $namaPenerima,
            'pesan' => $pesan,
            'jenis' => $jenis,
            'id_siswa' => $idSiswa,
            'ref_id' => $refId,
            'status' => $mode === 'app_only' ? 'dilewati_mode_off' : 'antri',
            'mode_kirim' => $mode,
            'jadwal_kirim' => date('Y-m-d H:i:s', $scheduled),
        ]);
        $id = $inserted ? (int)$this->db->insert_id() : 0;
        if ($id > 0 && $mode !== 'app_only') {
            $lock = '/tmp/nos_wa_worker.lock';
            if (!is_file($lock) || (time() - @filemtime($lock)) >= 45) {
                @exec('nohup /usr/bin/php ' . escapeshellarg(FCPATH . 'index.php') . ' presensi cron_wa > /dev/null 2>&1 &');
            }
        }
        return $id;
    }
}
