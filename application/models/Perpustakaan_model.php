<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Perpustakaan_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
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
        $buku = $this->getBukuByBarcode($barcodeBuku);
        if (!$buku) {
            return ['ok' => false, 'error' => 'Buku dengan barcode ' . $barcodeBuku . ' tidak ditemukan.'];
        }
        if ($buku->stok_tersedia < 1) {
            return ['ok' => false, 'error' => 'Stok buku "' . $buku->judul . '" sedang habis.'];
        }

        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => (int)$idSiswa])->row();
        if (!$siswa) {
            return ['ok' => false, 'error' => 'Data santri/siswa tidak ditemukan.'];
        }

        // Cek apakah siswa sedang meminjam buku yang sama dan belum dikembalikan
        $alreadyBorrowed = $this->db->get_where('perpustakaan_sirkulasi', [
            'id_buku'  => $buku->id,
            'id_siswa' => $siswa->id_siswa,
            'status'   => 'dipinjam'
        ])->num_rows();

        if ($alreadyBorrowed > 0) {
            return ['ok' => false, 'error' => $siswa->nama . ' masih meminjam buku ini dan belum mengembalikannya.'];
        }

        $tglPinjam = date('Y-m-d');
        $batasKembali = date('Y-m-d', strtotime("+{$durasiHari} days"));
        $kodeTrx = 'TRX-' . date('ymd') . '-' . mt_rand(1000, 9999);

        $payload = [
            'kode_transaksi' => $kodeTrx,
            'id_buku'        => $buku->id,
            'id_siswa'       => $siswa->id_siswa,
            'tanggal_pinjam' => $tglPinjam,
            'batas_kembali'  => $batasKembali,
            'status'         => 'dipinjam',
            'catatan'        => $catatan,
        ];

        $this->db->insert('perpustakaan_sirkulasi', $payload);
        $sirkulasiId = $this->db->insert_id();

        // Kurangi stok buku
        $this->db->where('id', $buku->id)->set('stok_tersedia', 'stok_tersedia - 1', false)->update('perpustakaan_buku');

        // Trigger Notifikasi WhatsApp ke Wali / Siswa jika ada nomor HP
        $this->sendWaNotifPinjam($siswa, $buku, $batasKembali);

        return [
            'ok'             => true,
            'sirkulasi_id'   => $sirkulasiId,
            'kode_transaksi' => $kodeTrx,
            'judul'          => $buku->judul,
            'nama_siswa'     => $siswa->nama,
            'batas_kembali'  => $batasKembali,
        ];
    }

    public function kembalikanBuku($sirkulasiId, $kondisi = 'baik')
    {
        $sirkulasi = $this->db->get_where('perpustakaan_sirkulasi', ['id' => (int)$sirkulasiId])->row();
        if (!$sirkulasi || $sirkulasi->status === 'kembali') {
            return ['ok' => false, 'error' => 'Transaksi tidak valid atau sudah dikembalikan.'];
        }

        $tglKembali = date('Y-m-d');
        $terlambatHari = max(0, (int)((strtotime($tglKembali) - strtotime($sirkulasi->batas_kembali)) / 86400));
        $tarifDendaPerHari = 500; // Rp 500/hari
        $totalDenda = $terlambatHari * $tarifDendaPerHari;

        $status = ($terlambatHari > 0) ? 'terlambat' : 'kembali';

        $this->db->where('id', $sirkulasi->id)->update('perpustakaan_sirkulasi', [
            'tanggal_kembali' => $tglKembali,
            'status'          => 'kembali',
            'denda'           => $totalDenda,
            'catatan'         => $sirkulasi->catatan . " [Kembali: {$tglKembali}, Kondisi: {$kondisi}]",
        ]);

        // Tambah stok kembali
        $this->db->where('id', $sirkulasi->id_buku)->set('stok_tersedia', 'stok_tersedia + 1', false)->update('perpustakaan_buku');

        return [
            'ok'             => true,
            'terlambat_hari' => $terlambatHari,
            'denda'          => $totalDenda,
        ];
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

    private function sendWaNotifPinjam($siswa, $buku, $batasKembali)
    {
        $noHp = $siswa->hp ?: ($siswa->nohp_ayah ?: $siswa->nohp_ibu);
        if (empty($noHp)) return;

        $msg = "📚 *Informasi Peminjaman Perpustakaan*\n\n"
             . "Assalamu'alaikum Wr. Wb.\n"
             . "Diberitahukan bahwa santri/siswa atas nama *{$siswa->nama}* telah meminjam buku perpustakaan:\n\n"
             . "📖 Judul: *{$buku->judul}*\n"
             . "🏷 Barcode: {$buku->barcode_buku}\n"
             . "📅 Batas Pengembalian: *" . date('d F Y', strtotime($batasKembali)) . "*\n\n"
             . "Mohon dijaga dengan baik dan dikembalikan tepat waktu. Terima kasih.\n"
             . "_Perpustakaan Digital MA Bojongjati_";

        if (class_exists('CI_Controller')) {
            $CI =& get_instance();
            if (isset($CI->wa_gateway)) {
                $CI->wa_gateway->sendDirect($noHp, $msg);
            }
        }
    }
}
