<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Aistudio_model
 * Model data untuk Studio AI Guru & Media Ajar Terpadu (NOS CBT).
 */
class Aistudio_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTablesExist();
    }

    /**
     * Pastikan tabel ai_studio_proyek dan ai_studio_media ada di database aktif
     */
    public function ensureTablesExist(): void
    {
        if (!$this->db->table_exists('ai_studio_proyek')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `ai_studio_proyek` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `id_tp` INT NOT NULL,
                  `id_smt` INT NOT NULL,
                  `id_guru` INT NOT NULL,
                  `id_mapel` INT NOT NULL,
                  `fase` VARCHAR(5) NOT NULL DEFAULT 'E',
                  `tingkat` VARCHAR(10) NOT NULL DEFAULT 'X',
                  `judul_proyek` VARCHAR(255) NOT NULL,
                  `id_cp` INT NULL,
                  `data_tp_json` LONGTEXT NULL,
                  `data_prota_json` LONGTEXT NULL,
                  `data_promes_json` LONGTEXT NULL,
                  `data_modul_json` LONGTEXT NULL,
                  `data_kisi_json` LONGTEXT NULL,
                  `status_tahap` ENUM('draft', 'tp_done', 'prota_done', 'modul_done', 'complete') DEFAULT 'draft',
                  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  KEY `idx_guru_mapel` (`id_guru`, `id_mapel`),
                  KEY `idx_tp_smt` (`id_tp`, `id_smt`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        }

        if (!$this->db->table_exists('ai_studio_media')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `ai_studio_media` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `id_proyek` INT NULL,
                  `id_guru` INT NOT NULL,
                  `jenis_media` ENUM('slide_pptx', 'gambar_diagram', 'audio_tts', 'video_storyboard', 'lkpd_docx') NOT NULL,
                  `judul_media` VARCHAR(255) NOT NULL,
                  `file_path` VARCHAR(255) NOT NULL,
                  `file_size` INT DEFAULT 0,
                  `meta_json` LONGTEXT NULL,
                  `prompt_digunakan` TEXT NULL,
                  `terbit_ke_materi` TINYINT(1) DEFAULT 0,
                  `id_materi_terkait` INT NULL,
                  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                  KEY `idx_guru_media` (`id_guru`, `jenis_media`),
                  KEY `idx_proyek` (`id_proyek`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        }
    }

    /**
     * Ambil daftar proyek ajar guru
     */
    public function getProyekList(?int $idGuru, int $idTp, int $idSmt, array $filters = []): array
    {
        $this->db->select('p.*, mm.nama_mapel, mm.kode as kode_mapel, mg.nama_guru')
            ->from('ai_studio_proyek p')
            ->join('master_mapel mm', 'p.id_mapel = mm.id_mapel', 'left')
            ->join('master_guru mg', 'p.id_guru = mg.id_guru', 'left')
            ->where('p.id_tp', $idTp)
            ->where('p.id_smt', $idSmt);

        if (!empty($idGuru)) {
            $this->db->where('p.id_guru', $idGuru);
        }

        if (!empty($filters['id_mapel'])) {
            $this->db->where('p.id_mapel', (int)$filters['id_mapel']);
        }

        if (!empty($filters['fase'])) {
            $this->db->where('p.fase', $filters['fase']);
        }

        if (!empty($filters['status_tahap'])) {
            $this->db->where('p.status_tahap', $filters['status_tahap']);
        }

        return $this->db->order_by('p.updated_at', 'DESC')->get()->result();
    }

    /**
     * Ambil 1 proyek by ID
     */
    public function getProyekById(int $id, ?int $idGuru = null): ?object
    {
        $this->db->select('p.*, mm.nama_mapel, mm.kode as kode_mapel, mg.nama_guru')
            ->from('ai_studio_proyek p')
            ->join('master_mapel mm', 'p.id_mapel = mm.id_mapel', 'left')
            ->join('master_guru mg', 'p.id_guru = mg.id_guru', 'left')
            ->where('p.id', $id);

        if (!empty($idGuru)) {
            $this->db->where('p.id_guru', $idGuru);
        }

        $res = $this->db->get()->row();
        return $res ?: null;
    }

    /**
     * Simpan / update proyek ajar
     */
    public function saveProyek(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        if ($id > 0) {
            $payload = [];
            foreach (['id_tp', 'id_smt', 'id_guru', 'id_mapel'] as $intField) {
                if (isset($data[$intField])) {
                    $payload[$intField] = (int)$data[$intField];
                }
            }
            if (isset($data['fase']) && in_array($data['fase'], ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
                $payload['fase'] = $data['fase'];
            }
            if (isset($data['tingkat'])) {
                $payload['tingkat'] = trim((string)$data['tingkat']);
            }
            if (isset($data['judul_proyek']) && trim((string)$data['judul_proyek']) !== '') {
                $payload['judul_proyek'] = trim((string)$data['judul_proyek']);
            }
            if (array_key_exists('id_cp', $data)) {
                $payload['id_cp'] = !empty($data['id_cp']) ? (int)$data['id_cp'] : null;
            }
        } else {
            $payload = [
                'id_tp'        => (int)$data['id_tp'],
                'id_smt'       => (int)$data['id_smt'],
                'id_guru'      => (int)$data['id_guru'],
                'id_mapel'     => (int)$data['id_mapel'],
                'fase'         => in_array($data['fase'] ?? '', ['A', 'B', 'C', 'D', 'E', 'F'], true) ? $data['fase'] : 'E',
                'tingkat'      => trim((string)($data['tingkat'] ?? 'X')),
                'judul_proyek' => trim((string)($data['judul_proyek'] ?? 'Proyek Pembelajaran')),
                'id_cp'        => !empty($data['id_cp']) ? (int)$data['id_cp'] : null,
            ];
        }

        if (isset($data['data_tp_json'])) {
            $payload['data_tp_json'] = is_array($data['data_tp_json']) ? json_encode($data['data_tp_json'], JSON_UNESCAPED_UNICODE) : $data['data_tp_json'];
        }
        if (isset($data['data_prota_json'])) {
            $payload['data_prota_json'] = is_array($data['data_prota_json']) ? json_encode($data['data_prota_json'], JSON_UNESCAPED_UNICODE) : $data['data_prota_json'];
        }
        if (isset($data['data_promes_json'])) {
            $payload['data_promes_json'] = is_array($data['data_promes_json']) ? json_encode($data['data_promes_json'], JSON_UNESCAPED_UNICODE) : $data['data_promes_json'];
        }
        if (isset($data['data_modul_json'])) {
            $payload['data_modul_json'] = is_array($data['data_modul_json']) ? json_encode($data['data_modul_json'], JSON_UNESCAPED_UNICODE) : $data['data_modul_json'];
        }
        if (isset($data['data_kisi_json'])) {
            $payload['data_kisi_json'] = is_array($data['data_kisi_json']) ? json_encode($data['data_kisi_json'], JSON_UNESCAPED_UNICODE) : $data['data_kisi_json'];
        }
        if (!empty($data['status_tahap'])) {
            $payload['status_tahap'] = $data['status_tahap'];
        }

        if ($id > 0) {
            $this->db->where('id', $id)->update('ai_studio_proyek', $payload);
            return $id;
        }

        $this->db->insert('ai_studio_proyek', $payload);
        return (int)$this->db->insert_id();
    }

    /**
     * Hapus proyek ajar
     */
    public function deleteProyek(int $id, ?int $idGuru = null): bool
    {
        // Ownership check first (so another teacher cannot cascade-delete media)
        $this->db->where('id', $id);
        if (!empty($idGuru)) {
            $this->db->where('id_guru', $idGuru);
        }
        if (!$this->db->get('ai_studio_proyek')->row()) {
            return false;
        }

        // Cascade: remove media files + rows belonging to this project
        $medias = $this->db->get_where('ai_studio_media', ['id_proyek' => $id])->result();
        foreach ($medias as $m) {
            if (!empty($m->file_path) && file_exists(FCPATH . $m->file_path)) {
                @unlink(FCPATH . $m->file_path);
            }
        }
        $this->db->where('id_proyek', $id)->delete('ai_studio_media');

        $this->db->where('id', $id);
        return (bool)$this->db->delete('ai_studio_proyek');
    }

    /**
     * Ambil daftar media ajar
     */
    public function getMediaList(?int $idGuru, array $filters = []): array
    {
        $this->db->select('m.*, p.judul_proyek, mg.nama_guru')
            ->from('ai_studio_media m')
            ->join('ai_studio_proyek p', 'm.id_proyek = p.id', 'left')
            ->join('master_guru mg', 'm.id_guru = mg.id_guru', 'left');

        if (!empty($idGuru)) {
            $this->db->where('m.id_guru', $idGuru);
        }

        if (!empty($filters['jenis_media'])) {
            $this->db->where('m.jenis_media', $filters['jenis_media']);
        }

        if (!empty($filters['id_proyek'])) {
            $this->db->where('m.id_proyek', (int)$filters['id_proyek']);
        }

        return $this->db->order_by('m.created_at', 'DESC')->get()->result();
    }

    /**
     * Simpan media ajar baru
     */
    public function saveMedia(array $data): int
    {
        $payload = [
            'id_proyek'        => !empty($data['id_proyek']) ? (int)$data['id_proyek'] : null,
            'id_guru'          => (int)$data['id_guru'],
            'jenis_media'      => $data['jenis_media'],
            'judul_media'      => trim((string)$data['judul_media']),
            'file_path'        => trim((string)$data['file_path']),
            'file_size'        => (int)($data['file_size'] ?? 0),
            'meta_json'        => !empty($data['meta_json']) ? (is_array($data['meta_json']) ? json_encode($data['meta_json'], JSON_UNESCAPED_UNICODE) : $data['meta_json']) : null,
            'prompt_digunakan' => $data['prompt_digunakan'] ?? null,
            'terbit_ke_materi' => !empty($data['terbit_ke_materi']) ? 1 : 0,
            'id_materi_terkait'=> !empty($data['id_materi_terkait']) ? (int)$data['id_materi_terkait'] : null,
        ];

        $this->db->insert('ai_studio_media', $payload);
        return (int)$this->db->insert_id();
    }

    /**
     * Hapus media
     */
    public function deleteMedia(int $id, ?int $idGuru = null): bool
    {
        $this->db->where('id', $id);
        if (!empty($idGuru)) {
            $this->db->where('id_guru', $idGuru);
        }
        $row = $this->db->get('ai_studio_media')->row();
        if ($row && !empty($row->file_path) && file_exists(FCPATH . $row->file_path)) {
            @unlink(FCPATH . $row->file_path);
        }

        $this->db->where('id', $id);
        if (!empty($idGuru)) {
            $this->db->where('id_guru', $idGuru);
        }
        return (bool)$this->db->delete('ai_studio_media');
    }

    /**
     * Ambil media berdasarkan ID Proyek
     */
    public function getMediaByProyek(int $idProyek): array
    {
        return $this->db->select('*')
            ->from('ai_studio_media')
            ->where('id_proyek', $idProyek)
            ->order_by('id', 'ASC')
            ->get()
            ->result();
    }

    /**
     * Rekap Statistik Studio AI untuk Dashboard
     */
    public function getStatsSummary(?int $idGuru, int $idTp, int $idSmt): array
    {
        $proyekList = $this->getProyekList($idGuru, $idTp, $idSmt);
        $mediaList  = $this->getMediaList($idGuru);

        $stats = [
            'total_proyek'    => count($proyekList),
            'total_media'     => count($mediaList),
            'total_slide'     => 0,
            'total_gambar'    => 0,
            'total_modul'     => 0,
            'total_terbit'    => 0,
            'proyek_lengkap'  => 0,
            'proyek_berjalan' => 0,
        ];

        foreach ($proyekList as $p) {
            if ($p->status_tahap === 'complete') {
                $stats['proyek_lengkap']++;
            } else {
                $stats['proyek_berjalan']++;
            }
        }

        foreach ($mediaList as $m) {
            if ($m->jenis_media === 'slide_pptx') $stats['total_slide']++;
            elseif ($m->jenis_media === 'gambar_diagram') $stats['total_gambar']++;
            elseif ($m->jenis_media === 'lkpd_docx') $stats['total_modul']++;
            if (!empty($m->terbit_ke_materi)) $stats['total_terbit']++;
        }

        return $stats;
    }
}
