<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gurukarya_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getKaryaList($idGuru = null, $status = null, $limit = 100)
    {
        $this->db->select('k.*, g.nama_guru, g.nip');
        $this->db->from('guru_karya_ilmiah k');
        $this->db->join('master_guru g', 'k.id_guru = g.id_guru', 'left');
        if ($idGuru) {
            $this->db->where('k.id_guru', (int)$idGuru);
        }
        if ($status) {
            $this->db->where('k.status_review', $status);
        }
        return $this->db->order_by('k.id', 'DESC')->limit((int)$limit)->get()->result();
    }

    public function getKaryaById($id)
    {
        $this->db->select('k.*, g.nama_guru, g.nip');
        $this->db->from('guru_karya_ilmiah k');
        $this->db->join('master_guru g', 'k.id_guru = g.id_guru', 'left');
        $this->db->where('k.id', (int)$id);
        return $this->db->get()->row();
    }

    public function saveKarya($data)
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $payload = [
            'id_guru'               => (int)$data['id_guru'],
            'judul'                 => trim((string)$data['judul']),
            'jenis_karya'           => in_array($data['jenis_karya'] ?? '', ['modul_ajar', 'ptk', 'buku_referensi', 'opini_ilmiah', 'lkpd'], true) ? $data['jenis_karya'] : 'modul_ajar',
            'bidang_studi'          => trim((string)($data['bidang_studi'] ?? '')),
            'target_kelas'          => trim((string)($data['target_kelas'] ?? '')),
            'latar_belakang'        => $data['latar_belakang'] ?? '',
            'metodologi'            => $data['metodologi'] ?? '',
            'konten_draft'          => $data['konten_draft'] ?? '',
            'daftar_pustaka'        => $data['daftar_pustaka'] ?? '',
            'file_gdrive_url'       => trim((string)($data['file_gdrive_url'] ?? '')),
            'cover_gdrive_url'      => trim((string)($data['cover_gdrive_url'] ?? '')),
            'status_review'         => in_array($data['status_review'] ?? '', ['draft', 'diajukan', 'disetujui', 'diterbitkan'], true) ? $data['status_review'] : 'draft',
            'catatan_reviewer'      => $data['catatan_reviewer'] ?? null,
            'is_published_library'  => isset($data['is_published_library']) ? (int)$data['is_published_library'] : 0,
        ];

        if ($payload['is_published_library'] === 1 && empty($data['published_at'])) {
            $payload['published_at'] = date('Y-m-d H:i:s');
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('guru_karya_ilmiah', $payload);
            $karyaId = $id;
        } else {
            $this->db->insert('guru_karya_ilmiah', $payload);
            $karyaId = $this->db->insert_id();
        }

        // Jika diterbitkan ke perpustakaan sekolah, otomatis buat entri di perpustakaan_buku
        if ($payload['is_published_library'] === 1) {
            $this->syncToPerpustakaan($karyaId);
        }

        return $karyaId;
    }

    public function syncToPerpustakaan($karyaId)
    {
        $karya = $this->getKaryaById($karyaId);
        if (!$karya) return;

        $exists = $this->db->get_where('perpustakaan_buku', ['id_karya_guru' => $karya->id])->row();
        $barcode = $exists ? $exists->barcode_buku : ('BK-GURU-' . str_pad($karya->id, 4, '0', STR_PAD_LEFT));

        $bukuPayload = [
            'judul'            => $karya->judul,
            'pengarang'        => $karya->nama_guru,
            'penerbit'         => 'Penerbit Mandiri Madrasah (Karya Guru)',
            'tahun_terbit'     => date('Y', strtotime($karya->published_at ?: date('Y-m-d'))),
            'barcode_buku'     => $barcode,
            'kategori'         => 'Karya Ilmiah Guru',
            'lokasi_rak'       => 'Rak Koleksi Khusus Guru',
            'format_buku'      => 'digital',
            'stok_total'       => 999, // unlimited digital copies
            'stok_tersedia'    => 999,
            'file_gdrive_url'  => $karya->file_gdrive_url,
            'cover_gdrive_url' => $karya->cover_gdrive_url,
            'sinopsis'         => substr(strip_tags($karya->latar_belakang ?: $karya->konten_draft), 0, 300),
            'sumber_karya'     => 'karya_guru_nos',
            'id_karya_guru'    => $karya->id,
            'is_active'        => 1,
        ];

        if ($exists) {
            $this->db->where('id', $exists->id)->update('perpustakaan_buku', $bukuPayload);
        } else {
            $this->db->insert('perpustakaan_buku', $bukuPayload);
        }
    }

    public function deleteKarya($id)
    {
        $this->db->where('id_karya_guru', (int)$id)->delete('perpustakaan_buku');
        return $this->db->where('id', (int)$id)->delete('guru_karya_ilmiah');
    }
}
