<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Humas_model
 * Menu Induk Humas & Kemitraan Madrasah (PMA 16/2020 & UU 14/2008 PPID)
 */
class Humas_model extends CI_Model
{
    public function getProkerList(int $idTp, ?string $siklus = null): array
    {
        if (!$this->db->table_exists('humas_proker')) return [];
        $this->db->from('humas_proker')->where('id_tp', $idTp);
        if (!empty($siklus) && in_array($siklus, ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true)) {
            $this->db->where('siklus', $siklus);
        }
        return $this->db->order_by("FIELD(siklus,'tahunan','semester','bulanan','mingguan','harian')", '', false)
            ->order_by('urutan', 'ASC')->order_by('id', 'ASC')->get()->result();
    }

    public function getProkerStats(int $idTp): array
    {
        $rows = $this->getProkerList($idTp);
        $total = count($rows);
        $sum = 0; $selesai = 0;
        $bySiklus = ['tahunan' => 0, 'semester' => 0, 'bulanan' => 0, 'mingguan' => 0, 'harian' => 0];
        foreach ($rows as $r) {
            $sum += (int)$r->realisasi_persen;
            if ($r->status === 'selesai') $selesai++;
            if (isset($bySiklus[$r->siklus])) $bySiklus[$r->siklus]++;
        }
        return ['total' => $total, 'selesai' => $selesai, 'avg_persen' => $total > 0 ? round($sum / $total) : 0, 'by_siklus' => $bySiklus];
    }

    public function saveProker(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'            => (int)$data['id_tp'],
            'siklus'           => in_array($data['siklus'] ?? '', ['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'], true) ? $data['siklus'] : 'semester',
            'bidang'           => trim((string)($data['bidang'] ?? 'Kehumasan')),
            'nama_program'     => trim((string)($data['nama_program'] ?? '')),
            'indikator_mutu'   => trim((string)($data['indikator_mutu'] ?? '')),
            'regulasi_acuan'   => trim((string)($data['regulasi_acuan'] ?? '')),
            'target_waktu'     => trim((string)($data['target_waktu'] ?? '')),
            'pic_nama'         => trim((string)($data['pic_nama'] ?? 'Wakil Kepala Humas')),
            'status'           => in_array($data['status'] ?? '', ['belum', 'berjalan', 'selesai', 'tertunda'], true) ? $data['status'] : 'belum',
            'realisasi_persen' => max(0, min(100, (int)($data['realisasi_persen'] ?? 0))),
            'catatan'          => trim((string)($data['catatan'] ?? '')),
            'urutan'           => max(1, (int)($data['urutan'] ?? 1)),
        ];
        if ($payload['status'] === 'selesai' && $payload['realisasi_persen'] < 100) $payload['realisasi_persen'] = 100;
        if ($id > 0) { $this->db->where('id', $id)->update('humas_proker', $payload); return $id; }
        $this->db->insert('humas_proker', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteProker(int $id): bool {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('humas_proker')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('humas_proker');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'humas_proker',
                $id,
                [
                    'before' => $before,
                    'table' => 'humas_proker',
                    'operation' => 'hard_delete',
                    'module' => 'humas'
                ]
            );
        }
        
        return $result;
    }

    public function getKomiteList(int $idTp, ?string $jenis = null): array
    {
        if (!$this->db->table_exists('humas_komite')) return [];
        $this->db->from('humas_komite')->where('id_tp', $idTp);
        if (!empty($jenis) && in_array($jenis, ['pengurus', 'rapat', 'aspirasi'], true)) $this->db->where('jenis', $jenis);
        return $this->db->order_by('tanggal', 'DESC')->order_by('id', 'DESC')->get()->result();
    }

    public function saveKomite(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'                 => (int)$data['id_tp'],
            'jenis'                 => in_array($data['jenis'] ?? '', ['pengurus', 'rapat', 'aspirasi'], true) ? $data['jenis'] : 'pengurus',
            'nama_atau_agenda'      => trim((string)($data['nama_atau_agenda'] ?? '')),
            'jabatan_atau_pengirim' => trim((string)($data['jabatan_atau_pengirim'] ?? '')),
            'tanggal'               => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'uraian'                => trim((string)($data['uraian'] ?? '')),
            'tindak_lanjut'         => trim((string)($data['tindak_lanjut'] ?? '')),
            'status'                => in_array($data['status'] ?? '', ['aktif', 'diproses', 'selesai'], true) ? $data['status'] : 'aktif',
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('humas_komite', $payload); return $id; }
        $this->db->insert('humas_komite', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteKomite(int $id): bool {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('humas_komite')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('humas_komite');
        
        // Log deletion for compliance and security audit  
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'humas_komite',
                $id,
                [
                    'before' => $before,
                    'table' => 'humas_komite',
                    'operation' => 'hard_delete',
                    'module' => 'humas'
                ]
            );
        }
        
        return $result;
    }

    public function getKemitraanList(int $idTp, ?string $kategori = null): array
    {
        if (!$this->db->table_exists('humas_kemitraan')) return [];
        $this->db->from('humas_kemitraan')->where('id_tp', $idTp);
        if (!empty($kategori)) $this->db->where('kategori', $kategori);
        return $this->db->order_by('tanggal_mulai', 'DESC')->get()->result();
    }

    public function saveKemitraan(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowed = ['kemenag_pemerintah', 'kesehatan', 'perguruan_tinggi', 'pesantren', 'dudi', 'lembaga_sosial'];
        $payload = [
            'id_tp'            => (int)$data['id_tp'],
            'nama_mitra'       => trim((string)($data['nama_mitra'] ?? '')),
            'kategori'         => in_array($data['kategori'] ?? '', $allowed, true) ? $data['kategori'] : 'kemenag_pemerintah',
            'nomor_mou'        => trim((string)($data['nomor_mou'] ?? '')),
            'ruang_lingkup'    => trim((string)($data['ruang_lingkup'] ?? '')),
            'tanggal_mulai'    => !empty($data['tanggal_mulai']) ? $data['tanggal_mulai'] : date('Y-m-d'),
            'tanggal_berakhir' => !empty($data['tanggal_berakhir']) ? $data['tanggal_berakhir'] : null,
            'pic_mitra'        => trim((string)($data['pic_mitra'] ?? '')),
            'status'           => in_array($data['status'] ?? '', ['aktif', 'segera_berakhir', 'selesai'], true) ? $data['status'] : 'aktif',
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('humas_kemitraan', $payload); return $id; }
        $this->db->insert('humas_kemitraan', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteKemitraan(int $id): bool {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('humas_kemitraan')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('humas_kemitraan');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'humas_kemitraan',
                $id,
                [
                    'before' => $before,
                    'table' => 'humas_kemitraan',
                    'operation' => 'hard_delete',
                    'module' => 'humas',
                    'mou_partner' => $before['nama_mitra'] ?? null
                ]
            );
        }
        
        return $result;
    }

    public function getPublikasiList(int $idTp, ?string $kanal = null): array
    {
        if (!$this->db->table_exists('humas_publikasi')) return [];
        $this->db->from('humas_publikasi')->where('id_tp', $idTp);
        if (!empty($kanal)) $this->db->where('kanal', $kanal);
        return $this->db->order_by('tanggal', 'DESC')->get()->result();
    }

    public function savePublikasi(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $allowed = ['website', 'instagram', 'youtube', 'portal_kemenag', 'media_lokal', 'buletin'];
        $payload = [
            'id_tp'        => (int)$data['id_tp'],
            'tanggal'      => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'kanal'        => in_array($data['kanal'] ?? '', $allowed, true) ? $data['kanal'] : 'website',
            'judul_konten' => trim((string)($data['judul_konten'] ?? '')),
            'tautan_url'   => trim((string)($data['tautan_url'] ?? '')),
            'penulis'      => trim((string)($data['penulis'] ?? 'Tim Humas Madrasah')),
            'status'       => in_array($data['status'] ?? '', ['draft', 'terbit'], true) ? $data['status'] : 'terbit',
            'catatan'      => trim((string)($data['catatan'] ?? '')),
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('humas_publikasi', $payload); return $id; }
        $this->db->insert('humas_publikasi', $payload);
        return (int)$this->db->insert_id();
    }

    public function deletePublikasi(int $id): bool {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('humas_publikasi')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('humas_publikasi');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'humas_publikasi',
                $id,
                [
                    'before' => $before,
                    'table' => 'humas_publikasi',
                    'operation' => 'hard_delete',
                    'module' => 'humas',
                    'publication_title' => $before['judul'] ?? null
                ]
            );
        }
        
        return $result;
    }

    public function getTamuPpidList(int $idTp, string $jenis = 'buku_tamu'): array
    {
        if (!$this->db->table_exists('humas_tamu_ppid')) return [];
        return $this->db->from('humas_tamu_ppid')->where('id_tp', $idTp)->where('jenis', $jenis)
            ->order_by('tanggal', 'DESC')->order_by('id', 'DESC')->get()->result();
    }

    public function saveTamuPpid(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $payload = [
            'id_tp'               => (int)$data['id_tp'],
            'jenis'               => ($data['jenis'] ?? '') === 'ppid' ? 'ppid' : 'buku_tamu',
            'tanggal'             => !empty($data['tanggal']) ? $data['tanggal'] : date('Y-m-d'),
            'nama_tamu_pemohon'   => trim((string)($data['nama_tamu_pemohon'] ?? '')),
            'instansi'            => trim((string)($data['instansi'] ?? '')),
            'keperluan_informasi' => trim((string)($data['keperluan_informasi'] ?? '')),
            'penerima_petugas'    => trim((string)($data['penerima_petugas'] ?? 'Wakil Kepala Humas / Piket')),
            'status'              => in_array($data['status'] ?? '', ['tercatat', 'diproses', 'selesai'], true) ? $data['status'] : 'selesai',
            'catatan'             => trim((string)($data['catatan'] ?? '')),
        ];
        if ($id > 0) { $this->db->where('id', $id)->update('humas_tamu_ppid', $payload); return $id; }
        $this->db->insert('humas_tamu_ppid', $payload);
        return (int)$this->db->insert_id();
    }

    public function deleteTamuPpid(int $id): bool {
        // Capture before state for audit trail
        $before = $this->db->where('id', $id)->get('humas_tamu_ppid')->row_array();
        
        $result = (bool)$this->db->where('id', $id)->delete('humas_tamu_ppid');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'humas_tamu_ppid',
                $id,
                [
                    'before' => $before,
                    'table' => 'humas_tamu_ppid',
                    'operation' => 'hard_delete',
                    'module' => 'humas',
                    'guest_name' => $before['nama_tamu_pemohon'] ?? null
                ]
            );
        }
        
        return $result;
    }

    public function getGlobalStats(int $idTp): array
    {
        return [
            'komite_pengurus' => $this->db->table_exists('humas_komite') ? $this->db->where('id_tp', $idTp)->where('jenis', 'pengurus')->count_all_results('humas_komite') : 0,
            'komite_rapat'    => $this->db->table_exists('humas_komite') ? $this->db->where('id_tp', $idTp)->where('jenis', 'rapat')->count_all_results('humas_komite') : 0,
            'komite_aspirasi' => $this->db->table_exists('humas_komite') ? $this->db->where('id_tp', $idTp)->where('jenis', 'aspirasi')->count_all_results('humas_komite') : 0,
            'mou_aktif'       => $this->db->table_exists('humas_kemitraan') ? $this->db->where('id_tp', $idTp)->where('status', 'aktif')->count_all_results('humas_kemitraan') : 0,
            'mou_total'       => $this->db->table_exists('humas_kemitraan') ? $this->db->where('id_tp', $idTp)->count_all_results('humas_kemitraan') : 0,
            'pub_terbit'      => $this->db->table_exists('humas_publikasi') ? $this->db->where('id_tp', $idTp)->where('status', 'terbit')->count_all_results('humas_publikasi') : 0,
            'pub_total'       => $this->db->table_exists('humas_publikasi') ? $this->db->where('id_tp', $idTp)->count_all_results('humas_publikasi') : 0,
            'tamu_total'      => $this->db->table_exists('humas_tamu_ppid') ? $this->db->where('id_tp', $idTp)->where('jenis', 'buku_tamu')->count_all_results('humas_tamu_ppid') : 0,
            'ppid_total'      => $this->db->table_exists('humas_tamu_ppid') ? $this->db->where('id_tp', $idTp)->where('jenis', 'ppid')->count_all_results('humas_tamu_ppid') : 0,
            'post_total'      => $this->db->table_exists('post') ? $this->db->count_all('post') : 0,
            'ortu_threads'    => $this->db->table_exists('parent_threads') ? $this->db->count_all('parent_threads') : 0,
        ];
    }
}
