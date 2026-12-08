<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!class_exists('Pdp_crypto', false)) {
    require_once APPPATH . 'libraries/Pdp_crypto.php';
}

/**
 * Bk_model — Bimbingan Konseling (BK), Apresiasi Prestasi Siswa & Radar Deteksi Dini
 * Menangani rekam konseling psikopedagogik, portofolio prestasi santri/siswa,
 * notifikasi WhatsApp apresiasi ke orang tua, dan early-warning radar.
 */
class Bk_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        // 1. Kategori Prestasi
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `bk_kategori_prestasi` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `nama_kategori` VARCHAR(100) NOT NULL,
                `tingkat` ENUM('madrasah','kecamatan','kabupaten','provinsi','nasional','internasional') DEFAULT 'madrasah',
                `poin_penghargaan` INT(11) DEFAULT 10,
                `keterangan` VARCHAR(255) DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 2. Prestasi Siswa
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `bk_prestasi_siswa` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `id_kategori` INT(11) DEFAULT NULL,
                `nama_prestasi` VARCHAR(255) NOT NULL,
                `bidang` ENUM('keagamaan_tahfidz','akademik_sains','seni_sastra','olahraga','kepemimpinan_organisasi','akhlak_teladan') DEFAULT 'akademik_sains',
                `tingkat` VARCHAR(50) DEFAULT 'Kabupaten',
                `peringkat` VARCHAR(50) DEFAULT 'Juara 1',
                `poin_prestasi` INT(11) DEFAULT 20,
                `tanggal_perolehan` DATE NOT NULL,
                `penyelenggara` VARCHAR(150) DEFAULT NULL,
                `bukti_sertifikat_gdrive` VARCHAR(500) DEFAULT NULL,
                `foto_penghargaan_gdrive` VARCHAR(500) DEFAULT NULL,
                `id_guru_pencatat` INT(11) DEFAULT NULL,
                `catatan_apresiasi` TEXT DEFAULT NULL,
                `is_tampil_web` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_bk_prestasi_siswa` (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 3. Konseling BK
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `bk_konseling` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) NOT NULL,
                `id_guru_bk` INT(11) NOT NULL,
                `tanggal_konseling` DATE NOT NULL,
                `jenis_layanan` ENUM('bimbingan_karir_kuliah','konseling_pribadi','bimbingan_belajar','konseling_sosial','penjuruan_timteng_ptn','pemanggilan_ortu') DEFAULT 'bimbingan_karir_kuliah',
                `topik_bahasan` VARCHAR(255) NOT NULL,
                `gejala_masalah` TEXT DEFAULT NULL,
                `analisis_latar_belakang` TEXT DEFAULT NULL,
                `tindakan_solusi` TEXT DEFAULT NULL,
                `rencana_tindak_lanjut` TEXT DEFAULT NULL,
                `status_kasus` ENUM('dalam_proses','tuntas_selesai','alih_tangan_ahli','pantau_lanjutan') DEFAULT 'tuntas_selesai',
                `tingkat_urgensi` ENUM('rendah','sedang','tinggi_kritis') DEFAULT 'sedang',
                `is_rahasia` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_bk_konseling_siswa` (`id_siswa`),
                KEY `idx_bk_konseling_guru` (`id_guru_bk`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Ensure soft_archive columns exist on bk_konseling (UU PDP No. 27/2022)
        foreach ([
            'archived_at' => 'DATETIME NULL DEFAULT NULL',
            'archived_by' => 'INT(11) NULL DEFAULT NULL',
            'archive_reason' => 'VARCHAR(500) NULL DEFAULT NULL',
        ] as $col => $def) {
            if (!$this->db->query("SHOW COLUMNS FROM `bk_konseling` LIKE ?", [$col])->row()) {
                $this->db->query("ALTER TABLE `bk_konseling` ADD COLUMN `{$col}` {$def}");
            }
        }

        // Seed default kategori prestasi jika masih kosong
        if ($this->db->count_all('bk_kategori_prestasi') == 0) {
            $defaults = [
                ['nama_kategori' => 'Tahfidz Al-Qur\'an (Per Juz)', 'tingkat' => 'madrasah', 'poin_penghargaan' => 25, 'keterangan' => 'Hafalan Al-Qur\'an mutqin bersanad/tasmi\''],
                ['nama_kategori' => 'Olimpiade Sains & Riset (Madrasah/KSM)', 'tingkat' => 'kabupaten', 'poin_penghargaan' => 40, 'keterangan' => 'Kompetisi Sains Madrasah / OSN'],
                ['nama_kategori' => 'Pidato Bahasa Arab / Inggris', 'tingkat' => 'kabupaten', 'poin_penghargaan' => 30, 'keterangan' => 'Public speaking bilingual'],
                ['nama_kategori' => 'Karya Ilmiah / Robotika / Inovasi Santri', 'tingkat' => 'provinsi', 'poin_penghargaan' => 50, 'keterangan' => 'MYRES atau kompetisi teknologi inovatif'],
                ['nama_kategori' => 'Adab & Keteladanan Akhlakul Karimah', 'tingkat' => 'madrasah', 'poin_penghargaan' => 30, 'keterangan' => 'Penghargaan santri teladan bulan ini'],
            ];
            $this->db->insert_batch('bk_kategori_prestasi', $defaults);
        }
    }

    public function getKategoriPrestasi()
    {
        return $this->db->order_by('poin_penghargaan', 'DESC')->get('bk_kategori_prestasi')->result();
    }

    public function getPrestasiList($idSiswa = null, $limit = 100)
    {
        $this->db->select('p.*, s.nama AS nama_siswa, s.nis, s.nohp_ayah, s.nohp_ibu, g.nama_guru AS nama_pencatat');
        $this->db->from('bk_prestasi_siswa p');
        $this->db->join('master_siswa s', 's.id_siswa = p.id_siswa', 'left');
        $this->db->join('master_guru g', 'g.id_guru = p.id_guru_pencatat', 'left');
        if (!empty($idSiswa)) {
            $this->db->where('p.id_siswa', (int)$idSiswa);
        }
        $this->db->order_by('p.tanggal_perolehan', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    public function getPrestasiById($id)
    {
        $this->db->select('p.*, s.nama AS nama_siswa, s.nis, s.nohp_ayah, s.nohp_ibu, g.nama_guru AS nama_pencatat');
        $this->db->from('bk_prestasi_siswa p');
        $this->db->join('master_siswa s', 's.id_siswa = p.id_siswa', 'left');
        $this->db->join('master_guru g', 'g.id_guru = p.id_guru_pencatat', 'left');
        $this->db->where('p.id', (int)$id);
        return $this->db->get()->row();
    }

    public function savePrestasi($data)
    {
        if (!empty($data['id'])) {
            $id = $data['id'];
            unset($data['id']);
            $this->db->where('id', $id)->update('bk_prestasi_siswa', $data);
            return $id;
        } else {
            $this->db->insert('bk_prestasi_siswa', $data);
            $insertedId = $this->db->insert_id();

            // Trigger WhatsApp apresiasi otomatis ke Orang Tua siswa jika nomor tersedia
            $this->kirimWaApresiasi($insertedId);
            return $insertedId;
        }
    }

    public function deletePrestasi($id)
    {
        // Capture before state for audit trail
        $before = $this->db->where('id', (int)$id)->get('bk_prestasi_siswa')->row_array();
        
        $result = $this->db->where('id', (int)$id)->delete('bk_prestasi_siswa');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'bk_prestasi_siswa',
                (int)$id,
                [
                    'before' => $before,
                    'table' => 'bk_prestasi_siswa',
                    'operation' => 'hard_delete',
                    'module' => 'bk',
                    'student_id' => $before['id_siswa'] ?? null,
                    'achievement' => $before['nama_prestasi'] ?? null
                ]
            );
        }
        
        return $result;
    }

    protected function decryptLegacyBkV1(string $value): string
    {
        if (strpos($value, 'enc:v1:') !== 0 || !function_exists('openssl_decrypt')) {
            return '[TERENKRIPSI]';
        }
        $raw = base64_decode(substr($value, 7), true);
        if ($raw === false || strlen($raw) < 28) {
            return '[TERENKRIPSI]';
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);

        $candidates = [];
        $prevKey = defined('NOS_APP_PREVIOUS_ENCRYPTION_KEY')
            ? trim((string)NOS_APP_PREVIOUS_ENCRYPTION_KEY)
            : trim((string)getenv('NOS_APP_PREVIOUS_ENCRYPTION_KEY'));
        if ($prevKey !== '') {
            $candidates[] = $prevKey;
        }
        if (isset($this->config)) {
            $cfgKey = trim((string)$this->config->item('encryption_key'));
            if ($cfgKey !== '' && !in_array($cfgKey, $candidates, true)) {
                $candidates[] = $cfgKey;
            }
        }
        $legacyEnv = defined('NOS_ENCRYPTION_KEY')
            ? trim((string)NOS_ENCRYPTION_KEY)
            : trim((string)getenv('NOS_ENCRYPTION_KEY'));
        if ($legacyEnv !== '' && !in_array($legacyEnv, $candidates, true)) {
            $candidates[] = $legacyEnv;
        }
        if (!in_array('nos-bk-pdp-key-v1', $candidates, true)) {
            $candidates[] = 'nos-bk-pdp-key-v1';
        }

        foreach ($candidates as $candidateRaw) {
            $key = hash('sha256', 'NOS-BK-PDP-v1|' . $candidateRaw, true);
            $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'NOS-BK-v1');
            if ($plain !== false) {
                return $plain;
            }
        }
        return '[TERENKRIPSI]';
    }

    protected function decryptKonselingRow($row)
    {
        if (!$row || !is_object($row)) return $row;
        foreach (['gejala_masalah', 'analisis_latar_belakang', 'tindakan_solusi', 'rencana_tindak_lanjut', 'catatan_konseling', 'tindak_lanjut', 'isi_konseling', 'hasil_konseling'] as $col) {
            if (property_exists($row, $col) && is_string($row->{$col})) {
                $stored = $row->{$col};
                $decrypted = Pdp_crypto::decrypt($stored);
                if ($decrypted === '[TERENKRIPSI]' && strpos($stored, 'enc:v1:') === 0) {
                    $decrypted = $this->decryptLegacyBkV1($stored);
                }
                $row->{$col} = $decrypted;
            }
        }
        return $row;
    }

    public function encryptKonselingPayload(array $data): array
    {
        foreach (['gejala_masalah', 'analisis_latar_belakang', 'tindakan_solusi', 'rencana_tindak_lanjut'] as $col) {
            if (isset($data[$col]) && is_string($data[$col]) && $data[$col] !== '') {
                $data[$col] = Pdp_crypto::encrypt($data[$col]);
            }
        }
        return $data;
    }

    public function softArchiveKonseling(int $id, int $archivedBy, string $reason): bool
    {
        $this->db->where('id', $id);
        return (bool)$this->db->update('bk_konseling', [
            'status_kasus' => 'tuntas_selesai',
            'archived_at' => date('Y-m-d H:i:s'),
            'archived_by' => $archivedBy,
            'archive_reason' => mb_substr(trim($reason), 0, 500),
        ]);
    }

    public function getKonselingList($idGuruBk = null, $idSiswa = null, $canViewConfidential = false, $limit = 100)
    {
        $this->db->select('k.*, s.nama AS nama_siswa, s.nis, g.nama_guru AS nama_guru_bk');
        $this->db->from('bk_konseling k');
        $this->db->join('master_siswa s', 's.id_siswa = k.id_siswa', 'left');
        $this->db->join('master_guru g', 'g.id_guru = k.id_guru_bk', 'left');

        if (!empty($idSiswa)) {
            $this->db->where('k.id_siswa', (int)$idSiswa);
        }
        if (!empty($idGuruBk)) {
            $this->db->where('k.id_guru_bk', (int)$idGuruBk);
        }
        if (!$canViewConfidential) {
            $this->db->where('k.is_rahasia', 0);
        }

        $this->db->order_by('k.tanggal_konseling', 'DESC');
        $this->db->limit((int)$limit);
        return array_map([$this, 'decryptKonselingRow'], $this->db->get()->result());
    }

    public function getKonselingListForApi($canViewConfidential = false, $limit = 100)
    {
        $select = $canViewConfidential
            ? 'k.*, s.nama AS nama_siswa, s.nis, g.nama_guru AS nama_guru_bk'
            : 'k.id, k.id_siswa, k.id_guru_bk, k.tanggal_konseling, k.jenis_layanan, k.topik_bahasan, k.status_kasus, k.tingkat_urgensi, k.is_rahasia, k.created_at, k.updated_at, s.nama AS nama_siswa, s.nis, g.nama_guru AS nama_guru_bk';
        $this->db->select($select);
        $this->db->from('bk_konseling k');
        $this->db->join('master_siswa s', 's.id_siswa = k.id_siswa', 'left');
        $this->db->join('master_guru g', 'g.id_guru = k.id_guru_bk', 'left');
        if (!$canViewConfidential) {
            $this->db->where('k.is_rahasia', 0);
        }
        $this->db->order_by('k.tanggal_konseling', 'DESC');
        $this->db->order_by('k.id', 'DESC');
        $this->db->limit((int)$limit);
        return array_map([$this, 'decryptKonselingRow'], $this->db->get()->result());
    }

    public function getKonselingById($id)
    {
        $this->db->select('k.*, s.nama AS nama_siswa, s.nis, g.nama_guru AS nama_guru_bk');
        $this->db->from('bk_konseling k');
        $this->db->join('master_siswa s', 's.id_siswa = k.id_siswa', 'left');
        $this->db->join('master_guru g', 'g.id_guru = k.id_guru_bk', 'left');
        $this->db->where('k.id', (int)$id);
        return $this->decryptKonselingRow($this->db->get()->row());
    }

    public function lockKonselingById($id)
    {
        return $this->decryptKonselingRow($this->db->query("SELECT k.*, s.nama AS nama_siswa, s.nis, g.nama_guru AS nama_guru_bk
            FROM bk_konseling k
            LEFT JOIN master_siswa s ON s.id_siswa = k.id_siswa
            LEFT JOIN master_guru g ON g.id_guru = k.id_guru_bk
            WHERE k.id = ? LIMIT 1 FOR UPDATE", [(int)$id])->row());
    }

    public function saveKonseling($data)
    {
        if (!empty($data['is_rahasia'])) {
            $data = $this->encryptKonselingPayload($data);
        }
        if (!empty($data['id'])) {
            $id = $data['id'];
            unset($data['id']);
            $ok = $this->db->where('id', $id)->update('bk_konseling', $data);
            return $ok ? $id : 0;
        } else {
            if (!$this->db->insert('bk_konseling', $data)) return 0;
            return (int)$this->db->insert_id();
        }
    }

    public function deleteKonseling($id)
    {
        // Capture before state for audit trail (SENSITIVE DATA - BK counseling)
        $before = $this->db->where('id', (int)$id)->get('bk_konseling')->row_array();
        
        $ok = $this->db->where('id', (int)$id)->delete('bk_konseling');
        $result = $ok && $this->db->affected_rows() > 0;
        
        // Log deletion for compliance and security audit
        // NOTE: Do NOT log decrypted counseling content - only metadata
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            
            // Sanitize sensitive fields before logging
            $safe_before = $before;
            $sensitive_fields = ['gejala_masalah', 'analisis_latar_belakang', 'tindakan_solusi', 'rencana_tindak_lanjut'];
            foreach ($sensitive_fields as $field) {
                if (isset($safe_before[$field])) {
                    $safe_before[$field] = '[REDACTED - Counseling Content]';
                }
            }
            
            $CI->audit_logger->log(
                'delete',
                'bk_konseling',
                (int)$id,
                [
                    'before' => $safe_before,
                    'table' => 'bk_konseling',
                    'operation' => 'hard_delete',
                    'module' => 'bk',
                    'student_id' => $before['id_siswa'] ?? null,
                    'counselor_id' => $before['id_guru_bk'] ?? null,
                    'case_status' => $before['status_kasus'] ?? null,
                    'is_confidential' => ($before['is_rahasia'] ?? 0) == 1,
                    'warning' => 'Sensitive counseling data deleted - requires investigation'
                ]
            );
        }
        
        return $result;
    }

    public function getBkStats()
    {
        $totalPrestasi = $this->db->count_all('bk_prestasi_siswa');
        $totalKonseling = $this->db->count_all('bk_konseling');
        $totalTuntas = $this->db->where('status_kasus', 'tuntas_selesai')->count_all_results('bk_konseling');
        $totalPoinPrestasi = $this->db->select_sum('poin_prestasi')->get('bk_prestasi_siswa')->row()->poin_prestasi ?? 0;

        return [
            'total_prestasi' => (int)$totalPrestasi,
            'total_konseling' => (int)$totalKonseling,
            'total_tuntas' => (int)$totalTuntas,
            'total_poin_prestasi' => (int)$totalPoinPrestasi,
        ];
    }

    public function getBkStatsForApi($canViewConfidential = true)
    {
        $this->db->select("
            COUNT(*) AS total_konseling,
            SUM(CASE WHEN status_kasus = 'tuntas_selesai' THEN 1 ELSE 0 END) AS total_tuntas,
            SUM(CASE WHEN status_kasus IN ('dalam_proses', 'pantau_lanjutan') THEN 1 ELSE 0 END) AS kasus_aktif,
            SUM(CASE WHEN tingkat_urgensi = 'tinggi_kritis' THEN 1 ELSE 0 END) AS urgensi_tinggi
        ", false);
        $this->db->from('bk_konseling');
        if (!$canViewConfidential) {
            $this->db->where('is_rahasia', 0);
        }
        $row = $this->db->get()->row();
        $totalPrestasi = (int)$this->db->count_all('bk_prestasi_siswa');
        $poin = $this->db->select_sum('poin_prestasi')->get('bk_prestasi_siswa')->row();

        return [
            'total_konseling' => (int)($row->total_konseling ?? 0),
            'total_tuntas' => (int)($row->total_tuntas ?? 0),
            'kasus_aktif' => (int)($row->kasus_aktif ?? 0),
            'urgensi_tinggi' => (int)($row->urgensi_tinggi ?? 0),
            'total_prestasi' => $totalPrestasi,
            'total_poin_prestasi' => (int)($poin->poin_prestasi ?? 0),
        ];
    }

    /**
     * Radar Deteksi Dini & Kerentanan Siswa:
     * Menggabungkan catatan kedisiplinan (pelanggaran), kasus BK terbuka,
     * serta siswa dengan urgensi tinggi agar guru BK dapat proaktif intervensi.
     */
    public function getRadarKerentanan($limit = 15)
    {
        // 1. Siswa dengan konseling status terbuka / pantau lanjutan / urgensi tinggi
        $bkAttention = $this->db->select('k.id_siswa, s.nama, s.nis, COUNT(k.id) as total_sesi, MAX(k.tingkat_urgensi) as max_urgensi, MAX(k.tanggal_konseling) as tgl_terakhir')
            ->from('bk_konseling k')
            ->join('master_siswa s', 's.id_siswa = k.id_siswa', 'inner')
            ->where_in('k.status_kasus', ['dalam_proses', 'pantau_lanjutan'])
            ->group_by('k.id_siswa, s.nama, s.nis')
            ->order_by('k.tingkat_urgensi', 'DESC')
            ->limit($limit)
            ->get()->result();

        // 2. Hubungkan dengan akumulasi poin disiplin jika tabel disiplin_catatan tersedia
        $radarData = [];
        foreach ($bkAttention as $item) {
            $poinPlg = 0;
            if ($this->db->table_exists('disiplin_catatan')) {
                $q = $this->db->select('SUM(poin) as total_poin')
                    ->from('disiplin_catatan')
                    ->where('id_siswa', $item->id_siswa)
                    ->where('jenis', 'pelanggaran')
                    ->get()->row();
                $poinPlg = (int)($q->total_poin ?? 0);
            }

            $radarData[] = (object)[
                'id_siswa' => $item->id_siswa,
                'nama' => $item->nama,
                'nis' => $item->nis,
                'total_sesi_bk' => (int)$item->total_sesi,
                'urgensi' => $item->max_urgensi,
                'poin_pelanggaran' => $poinPlg,
                'status_warning' => ($item->max_urgensi === 'tinggi_kritis' || $poinPlg >= 30) ? 'Perhatian Mendesak' : 'Pendampingan Rutin',
            ];
        }

        return $radarData;
    }

    private function kirimWaApresiasi($prestasiId)
    {
        $p = $this->getPrestasiById($prestasiId);
        if (!$p) return;

        $targetPhone = !empty($p->nohp_ayah) ? $p->nohp_ayah : (!empty($p->nohp_ibu) ? $p->nohp_ibu : null);
        if (empty($targetPhone)) return;

        $msg = "🌟 *APRESIASI PRESTASI SANTRI / SISWA* 🌟\n\n"
             . "Assalamu'alaikum Wr. Wb.\n"
             . "Kabar membanggakan dari MA Bojongjati! Ananda tercinta:\n"
             . "👤 *Nama:* {$p->nama_siswa} (NIS: {$p->nis})\n"
             . "🏆 *Prestasi:* {$p->nama_prestasi}\n"
             . "🎯 *Bidang:* " . ucwords(str_replace('_', ' ', $p->bidang)) . "\n"
             . "🥇 *Peringkat & Tingkat:* {$p->peringkat} - Tingkat {$p->tingkat}\n"
             . "⭐ *Poin Apresiasi:* +{$p->poin_prestasi} Poin Karakter\n\n"
             . (!empty($p->catatan_apresiasi) ? "📝 *Catatan Madrasah:* \"{$p->catatan_apresiasi}\"\n\n" : "")
             . "Semoga prestasi ini membawa keberkahan dan memicu semangat ananda untuk terus berakhlak mulia dan berprestasi tinggi.\n\n"
             . "Hormat Kami,\n*Tim Kesiswaan & BK MA Bojongjati*";

        if (class_exists('CI_Controller')) {
            $CI =& get_instance();
            if (isset($CI->wa_gateway)) {
                $CI->wa_gateway->sendDirect($targetPhone, $msg);
            }
        }
    }
}
