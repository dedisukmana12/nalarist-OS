<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Siswakarya_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getProyekList($idSiswa = null, $status = null, $limit = 100)
    {
        $this->db->select('p.*, s.nama as nama_siswa, s.nis, s.nisn, g.nama_guru as nama_pembimbing');
        $this->db->from('siswa_proyek_portofolio p');
        $this->db->join('master_siswa s', 'p.id_siswa = s.id_siswa', 'left');
        $this->db->join('master_guru g', 'p.id_guru_pembimbing = g.id_guru', 'left');
        if ($idSiswa) {
            $this->db->where('p.id_siswa', (int)$idSiswa);
        }
        if ($status) {
            $this->db->where('p.status_kurasi', $status);
        }
        return $this->db->order_by('p.id', 'DESC')->limit((int)$limit)->get()->result();
    }

    public function getProyekById($id)
    {
        $this->db->select('p.*, s.nama as nama_siswa, s.nis, s.nisn, g.nama_guru as nama_pembimbing');
        $this->db->from('siswa_proyek_portofolio p');
        $this->db->join('master_siswa s', 'p.id_siswa = s.id_siswa', 'left');
        $this->db->join('master_guru g', 'p.id_guru_pembimbing = g.id_guru', 'left');
        $this->db->where('p.id', (int)$id);
        return $this->db->get()->row();
    }

    public function saveProyek($data)
    {
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $payload = [
            'id_siswa'            => (int)$data['id_siswa'],
            'id_guru_pembimbing'  => !empty($data['id_guru_pembimbing']) ? (int)$data['id_guru_pembimbing'] : null,
            'id_kelas'            => !empty($data['id_kelas']) ? (int)$data['id_kelas'] : null,
            'judul'               => trim((string)$data['judul']),
            'tipe_karya'          => in_array($data['tipe_karya'] ?? '', ['pbl_proyek', 'p5_ppra', 'karya_tulis_ilmiah', 'karya_seni_sastra', 'inovasi_teknologi', 'portofolio_kejuruan'], true) ? $data['tipe_karya'] : 'pbl_proyek',
            'mata_pelajaran'      => trim((string)($data['mata_pelajaran'] ?? '')),
            'tema_p5'             => trim((string)($data['tema_p5'] ?? '')),
            'deskripsi_masalah'   => $data['deskripsi_masalah'] ?? '',
            'solusi_inovasi'      => $data['solusi_inovasi'] ?? '',
            'hasil_refleksi'      => $data['hasil_refleksi'] ?? '',
            'anggota_kelompok'    => $data['anggota_kelompok'] ?? '',
            'file_gdrive_url'     => trim((string)($data['file_gdrive_url'] ?? '')),
            'cover_gdrive_url'    => trim((string)($data['cover_gdrive_url'] ?? '')),
            'video_youtube_url'   => trim((string)($data['video_youtube_url'] ?? '')),
            'status_kurasi'       => in_array($data['status_kurasi'] ?? '', ['draf', 'diajukan', 'perbaikan', 'disetujui', 'diterbitkan_perpus'], true) ? $data['status_kurasi'] : 'draf',
            'is_published_portal' => isset($data['is_published_portal']) ? (int)$data['is_published_portal'] : 0,
        ];

        if (isset($data['nilai_angka'])) {
            $payload['nilai_angka'] = (float)$data['nilai_angka'];
        }
        if (isset($data['catatan_guru'])) {
            $payload['catatan_guru'] = $data['catatan_guru'];
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('siswa_proyek_portofolio', $payload);
            $proyekId = $id;
        } else {
            $this->db->insert('siswa_proyek_portofolio', $payload);
            $proyekId = $this->db->insert_id();
        }

        // Jika diterbitkan ke perpustakaan sekolah, sinkronkan ke katalog e-perpustakaan
        if ($payload['status_kurasi'] === 'diterbitkan_perpus') {
            $this->syncToPerpustakaan($proyekId);
        }

        return $proyekId;
    }

    public function syncToPerpustakaan($proyekId)
    {
        $proyek = $this->getProyekById($proyekId);
        if (!$proyek) return;

        $barcode = 'BK-SISWA-' . str_pad($proyek->id, 4, '0', STR_PAD_LEFT);
        $exists = $this->db->get_where('perpustakaan_buku', ['barcode_buku' => $barcode])->row();

        $bukuPayload = [
            'judul'            => '[Karya Santri] ' . $proyek->judul,
            'pengarang'        => $proyek->nama_siswa . ($proyek->anggota_kelompok ? ', dkk' : ''),
            'penerbit'         => 'Studio Proyek & Inovasi Santri NOS',
            'tahun_terbit'     => date('Y', strtotime($proyek->updated_at ?: date('Y-m-d'))),
            'barcode_buku'     => $barcode,
            'kategori'         => 'Proyek Siswa & P5/PPRA',
            'lokasi_rak'       => 'Rak Inovasi & Portofolio Siswa',
            'format_buku'      => 'digital',
            'stok_total'       => 999,
            'stok_tersedia'    => 999,
            'file_gdrive_url'  => $proyek->file_gdrive_url,
            'cover_gdrive_url' => $proyek->cover_gdrive_url,
            'sinopsis'         => substr(strip_tags($proyek->deskripsi_masalah . ' ' . $proyek->solusi_inovasi), 0, 300),
            'sumber_karya'     => 'karya_guru_nos',
            'is_active'        => 1,
        ];

        if ($exists) {
            $this->db->where('id', $exists->id)->update('perpustakaan_buku', $bukuPayload);
        } else {
            $this->db->insert('perpustakaan_buku', $bukuPayload);
        }
    }

    public function deleteProyek($id)
    {
        $barcode = 'BK-SISWA-' . str_pad((int)$id, 4, '0', STR_PAD_LEFT);
        $this->db->where('barcode_buku', $barcode)->delete('perpustakaan_buku');
        return $this->db->where('id', (int)$id)->delete('siswa_proyek_portofolio');
    }
}
