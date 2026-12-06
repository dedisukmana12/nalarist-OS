<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sarpras_model
 * Menu Induk Sarana & Prasarana Madrasah (Permendikbudristek 22/2023 & BMN/Yayasan)
 */
class Sarpras_model extends CI_Model
{
    public function getProkerList(int $idTp, ?string $siklus = null): array
    {
        if (!$this->db->table_exists('sarpras_proker')) return [];
        $this->db->from('sarpras_proker')->where('id_tp', $idTp);
        if (!empty($siklus) && in_array($siklus, ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true)) $this->db->where('siklus', $siklus);
        return $this->db->order_by("FIELD(siklus,'tahunan','semester','bulanan','mingguan','harian')", '', false)->order_by('urutan', 'ASC')->get()->result();
    }

    public function getProkerStats(int $idTp): array
    {
        $rows = $this->getProkerList($idTp);
        $total = count($rows); $sum = 0; $selesai = 0;
        foreach ($rows as $r) { $sum += (int)$r->realisasi_persen; if ($r->status === 'selesai') $selesai++; }
        return ['total' => $total, 'selesai' => $selesai, 'avg_persen' => $total > 0 ? round($sum / $total) : 0];
    }

    public function saveProker(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'            => (int)$data['id_tp'],
            'siklus'           => in_array($data['siklus'] ?? '', ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true) ? $data['siklus'] : 'semester',
            'bidang'           => trim((string)($data['bidang'] ?? 'Sarana Prasarana')),
            'nama_program'     => trim((string)($data['nama_program'] ?? '')),
            'indikator_mutu'   => trim((string)($data['indikator_mutu'] ?? '')),
            'regulasi_acuan'   => trim((string)($data['regulasi_acuan'] ?? '')),
            'target_waktu'     => trim((string)($data['target_waktu'] ?? '')),
            'pic_nama'         => trim((string)($data['pic_nama'] ?? 'Wakil Kepala Sarpras')),
            'status'           => in_array($data['status'] ?? '', ['belum', 'berjalan', 'selesai', 'tertunda'], true) ? $data['status'] : 'belum',
            'realisasi_persen' => max(0, min(100, (int)($data['realisasi_persen'] ?? 0))),
            'catatan'          => trim((string)($data['catatan'] ?? '')),
            'urutan'           => max(1, (int)($data['urutan'] ?? 1)),
        ];
        if ($payload['status'] === 'selesai' && $payload['realisasi_persen'] < 100) $payload['realisasi_persen'] = 100;
        if ($id > 0) { $this->db->where('id', $id)->update('sarpras_proker', $payload); return $id; }
        $this->db->insert('sarpras_proker', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteProker(int $id): bool { return (bool)$this->db->where('id', $id)->delete('sarpras_proker'); }

    public function getInventarisList(?string $kategori = null, ?string $kondisi = null): array
    {
        if (!$this->db->table_exists('sarpras_inventaris')) return [];
        $this->db->from('sarpras_inventaris');
        if (!empty($kategori)) $this->db->where('kategori', $kategori);
        if (!empty($kondisi)) $this->db->where('kondisi', $kondisi);
        return $this->db->order_by('lokasi_ruang', 'ASC')->order_by('kode_barang', 'ASC')->get()->result();
    }

    public function saveInventaris(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowedKat = ['ruang_bangunan', 'mebel', 'elektronik_it', 'lab_peraga', 'buku_perpus', 'habis_pakai'];
        $payload = [
            'kode_barang'     => trim((string)($data['kode_barang'] ?? ('INV-' . rand(100, 999)))),
            'nama_barang'     => trim((string)($data['nama_barang'] ?? '')),
            'kategori'        => in_array($data['kategori'] ?? '', $allowedKat, true) ? $data['kategori'] : 'mebel',
            'lokasi_ruang'    => trim((string)($data['lokasi_ruang'] ?? 'Madrasah')),
            'jumlah'          => max(1, (int)($data['jumlah'] ?? 1)),
            'satuan'          => trim((string)($data['satuan'] ?? 'Unit')),
            'tahun_perolehan' => (int)($data['tahun_perolehan'] ?? date('Y')),
            'sumber_dana'     => trim((string)($data['sumber_dana'] ?? 'BOS Madrasah')),
            'nilai_perolehan' => max(0, (int)($data['nilai_perolehan'] ?? 0)),
            'kondisi'         => in_array($data['kondisi'] ?? '', ['baik', 'rusak_ringan', 'rusak_berat'], true) ? $data['kondisi'] : 'baik',
            'keterangan'      => trim((string)($data['keterangan'] ?? '')),
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('sarpras_inventaris', $payload); return $id; }
        $this->db->insert('sarpras_inventaris', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteInventaris(int $id): bool { return (bool)$this->db->where('id', $id)->delete('sarpras_inventaris'); }

    public function getPemeliharaanList(int $idTp, ?string $status = null): array
    {
        if (!$this->db->table_exists('sarpras_pemeliharaan')) return [];
        $this->db->select('p.*, i.kode_barang, i.nama_barang, i.lokasi_ruang')
            ->from('sarpras_pemeliharaan p')
            ->join('sarpras_inventaris i', 'p.id_inventaris = i.id', 'left')
            ->where('p.id_tp', $idTp);
        if (!empty($status)) $this->db->where('p.status', $status);
        return $this->db->order_by('p.tanggal_lapor', 'DESC')->order_by('p.id', 'DESC')->get()->result();
    }

    public function savePemeliharaan(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'                => (int)$data['id_tp'],
            'id_inventaris'        => !empty($data['id_inventaris']) ? (int)$data['id_inventaris'] : null,
            'jenis'                => in_array($data['jenis'] ?? '', ['perbaikan', 'perawatan_berkala', 'inspeksi_7k'], true) ? $data['jenis'] : 'perbaikan',
            'tanggal_lapor'        => !empty($data['tanggal_lapor']) ? $data['tanggal_lapor'] : date('Y-m-d'),
            'pelapor'              => trim((string)($data['pelapor'] ?? '')),
            'uraian'               => trim((string)($data['uraian'] ?? '')),
            'biaya'                => max(0, (int)($data['biaya'] ?? 0)),
            'status'               => in_array($data['status'] ?? '', ['dilaporkan', 'diproses', 'selesai'], true) ? $data['status'] : 'dilaporkan',
            'catatan_penyelesaian' => trim((string)($data['catatan_penyelesaian'] ?? '')),
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('sarpras_pemeliharaan', $payload); return $id; }
        $this->db->insert('sarpras_pemeliharaan', $payload);
        return (int)$this->db->insert_id();
    }

    public function deletePemeliharaan(int $id): bool { return (bool)$this->db->where('id', $id)->delete('sarpras_pemeliharaan'); }

    public function getPeminjamanList(int $idTp, ?string $status = null): array
    {
        if (!$this->db->table_exists('sarpras_peminjaman')) return [];
        $this->db->from('sarpras_peminjaman')->where('id_tp', $idTp);
        if (!empty($status)) $this->db->where('status', $status);
        return $this->db->order_by('tanggal_pinjam', 'DESC')->order_by('id', 'DESC')->get()->result();
    }

    public function savePeminjaman(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $kondisiKembali = trim((string)($data['kondisi_kembali'] ?? ''));
        $payload = [
            'id_tp'           => (int)$data['id_tp'],
            'id_inventaris'   => !empty($data['id_inventaris']) ? (int)$data['id_inventaris'] : null,
            'nama_fasilitas'  => trim((string)($data['nama_fasilitas'] ?? '')),
            'peminjam_nama'   => trim((string)($data['peminjam_nama'] ?? '')),
            'keperluan'       => trim((string)($data['keperluan'] ?? '')),
            'tanggal_pinjam'  => !empty($data['tanggal_pinjam']) ? $data['tanggal_pinjam'] : date('Y-m-d'),
            'tanggal_kembali' => !empty($data['tanggal_kembali']) ? $data['tanggal_kembali'] : null,
            'jumlah'          => max(1, (int)($data['jumlah'] ?? 1)),
            'status'          => in_array($data['status'] ?? '', ['diajukan', 'dipinjam', 'dikembalikan'], true) ? $data['status'] : 'diajukan',
            'catatan'         => trim((string)($data['catatan'] ?? '')),
        ];

        $this->db->trans_start();
        if ($id > 0) {
            $this->db->where('id', $id)->update('sarpras_peminjaman', $payload);
        } else {
            $this->db->insert('sarpras_peminjaman', $payload);
            $id = (int)$this->db->insert_id();
        }

        // Cross-domain bridge: returning a damaged asset automatically logs a maintenance ticket.
        if ($payload['status'] === 'dikembalikan' && in_array($kondisiKembali, ['rusak_ringan', 'rusak_berat'], true)) {
            if (!empty($payload['id_inventaris']) && $this->db->table_exists('sarpras_inventaris')) {
                $this->db->where('id', $payload['id_inventaris'])->update('sarpras_inventaris', ['kondisi' => $kondisiKembali]);
            }
            if ($this->db->table_exists('sarpras_pemeliharaan')) {
                $this->savePemeliharaan([
                    'id_tp'         => $payload['id_tp'],
                    'id_inventaris' => $payload['id_inventaris'],
                    'jenis'         => 'perbaikan',
                    'tanggal_lapor' => $payload['tanggal_kembali'] ?: date('Y-m-d'),
                    'pelapor'       => $payload['peminjam_nama'] ?: 'Pengembalian Sarpras',
                    'uraian'        => "Kerusakan ({$kondisiKembali}) saat pengembalian peminjaman #{$id}: {$payload['nama_fasilitas']}. {$payload['catatan']}",
                    'status'        => 'dilaporkan',
                ]);
            }
        }
        $this->db->trans_complete();
        return $id;
    }

    public function deletePeminjaman(int $id): bool { return (bool)$this->db->where('id', $id)->delete('sarpras_peminjaman'); }

    public function getUsulanList(int $idTp, ?string $jenis = null): array
    {
        if (!$this->db->table_exists('sarpras_usulan')) return [];
        $this->db->from('sarpras_usulan')->where('id_tp', $idTp);
        if (!empty($jenis) && in_array($jenis, ['pengadaan', 'penghapusan'], true)) $this->db->where('jenis', $jenis);
        return $this->db->order_by('tanggal', 'DESC')->order_by('id', 'DESC')->get()->result();
    }

    public function getUsulanById(int $id) { return $this->db->get_where('sarpras_usulan', ['id' => $id])->row(); }

    public function saveUsulan(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'              => (int)$data['id_tp'],
            'jenis'              => ($data['jenis'] ?? '') === 'penghapusan' ? 'penghapusan' : 'pengadaan',
            'nomor_dokumen'      => trim((string)($data['nomor_dokumen'] ?? '')),
            'tanggal'            => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'nama_item'          => trim((string)($data['nama_item'] ?? '')),
            'spesifikasi_alasan' => trim((string)($data['spesifikasi_alasan'] ?? '')),
            'jumlah'             => max(1, (int)($data['jumlah'] ?? 1)),
            'estimasi_nilai'     => max(0, (int)($data['estimasi_nilai'] ?? 0)),
            'prioritas'          => in_array($data['prioritas'] ?? '', ['tinggi', 'sedang', 'rendah'], true) ? $data['prioritas'] : 'sedang',
            'status'             => in_array($data['status'] ?? '', ['diusulkan', 'disetujui', 'terealisasi', 'ditolak'], true) ? $data['status'] : 'diusulkan',
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('sarpras_usulan', $payload); return $id; }
        $this->db->insert('sarpras_usulan', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteUsulan(int $id): bool { return (bool)$this->db->where('id', $id)->delete('sarpras_usulan'); }

    public function getGlobalStats(int $idTp): array
    {
        $inv = $this->getInventarisList();
        $baik = 0; $ringan = 0; $berat = 0; $totalNilai = 0;
        foreach ($inv as $i) {
            $totalNilai += (int)$i->nilai_perolehan;
            if ($i->kondisi === 'baik') $baik++;
            elseif ($i->kondisi === 'rusak_ringan') $ringan++;
            else $berat++;
        }
        return [
            'inv_total'       => count($inv),
            'inv_baik'        => $baik,
            'inv_ringan'      => $ringan,
            'inv_berat'       => $berat,
            'inv_nilai'       => $totalNilai,
            'maint_total'     => $this->db->table_exists('sarpras_pemeliharaan') ? $this->db->where('id_tp', $idTp)->count_all_results('sarpras_pemeliharaan') : 0,
            'maint_selesai'   => $this->db->table_exists('sarpras_pemeliharaan') ? $this->db->where('id_tp', $idTp)->where('status', 'selesai')->count_all_results('sarpras_pemeliharaan') : 0,
            'pinjam_aktif'    => $this->db->table_exists('sarpras_peminjaman') ? $this->db->where('id_tp', $idTp)->where_in('status', ['diajukan', 'dipinjam'])->count_all_results('sarpras_peminjaman') : 0,
            'pinjam_total'    => $this->db->table_exists('sarpras_peminjaman') ? $this->db->where('id_tp', $idTp)->count_all_results('sarpras_peminjaman') : 0,
            'usulan_pengadaan'=> $this->db->table_exists('sarpras_usulan') ? $this->db->where('id_tp', $idTp)->where('jenis', 'pengadaan')->count_all_results('sarpras_usulan') : 0,
            'usulan_hapus'    => $this->db->table_exists('sarpras_usulan') ? $this->db->where('id_tp', $idTp)->where('jenis', 'penghapusan')->count_all_results('sarpras_usulan') : 0,
            'ruang_cbt'       => $this->db->table_exists('cbt_ruang') ? $this->db->count_all('cbt_ruang') : 0,
        ];
    }
}
