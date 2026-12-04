<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Alumni_model — Induk Alumni & Komunitas Platform
 * Mendukung autentikasi No HP -> OTP WhatsApp (untuk alumni lama & baru),
 * Struktur Pengurus Umum & Angkatan, Agenda Reuni & RSVP,
 * serta Forum Komunikasi & Silaturahmi (Feed Komunitas Ala Facebook).
 */
class Alumni_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        // 1. Profil Alumni (Terkoneksi ke master_siswa jika ada, atau mandiri via HP)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_profil` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_siswa` INT(11) DEFAULT NULL,
                `nama_lengkap` VARCHAR(150) NOT NULL,
                `no_hp` VARCHAR(25) NOT NULL,
                `tahun_lulus` VARCHAR(10) NOT NULL,
                `status_kegiatan` ENUM('kuliah','kerja','wirausaha','mencari_kerja','lainnya') DEFAULT 'kuliah',
                `instansi_kampus` VARCHAR(200) DEFAULT NULL,
                `jabatan_jurusan` VARCHAR(150) DEFAULT NULL,
                `kota_domisili` VARCHAR(100) DEFAULT NULL,
                `negara_domisili` VARCHAR(100) DEFAULT 'Indonesia',
                `foto_profil_gdrive` VARCHAR(500) DEFAULT NULL,
                `link_linkedin` VARCHAR(255) DEFAULT NULL,
                `bio_singkat` TEXT DEFAULT NULL,
                `is_verified` TINYINT(1) DEFAULT 1,
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_alumni_hp` (`no_hp`),
                KEY `idx_alumni_angkatan` (`tahun_lulus`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 2. Token OTP WhatsApp Masuk / Daftar
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_otp` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `no_hp` VARCHAR(25) NOT NULL,
                `otp_code` VARCHAR(8) NOT NULL,
                `expired_at` DATETIME NOT NULL,
                `is_used` TINYINT(1) DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_otp_hp` (`no_hp`, `otp_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 3. Struktur Organisasi Kepengurusan (Umum & Angkatan)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_organisasi` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `level_organisasi` ENUM('umum','angkatan') NOT NULL DEFAULT 'umum',
                `tahun_angkatan` VARCHAR(10) DEFAULT NULL,
                `nama_organisasi` VARCHAR(150) NOT NULL,
                `periode_bakti` VARCHAR(50) NOT NULL,
                `visi_misi` TEXT DEFAULT NULL,
                `kontak_resmi` VARCHAR(100) DEFAULT NULL,
                `sk_kepengurusan_gdrive` VARCHAR(500) DEFAULT NULL,
                `is_aktif` TINYINT(1) DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 4. Pengurus Individu
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_pengurus` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_organisasi` INT(11) NOT NULL,
                `id_alumni` INT(11) DEFAULT NULL,
                `nama_pejabat` VARCHAR(150) NOT NULL,
                `jabatan` VARCHAR(100) NOT NULL,
                `departemen` VARCHAR(100) DEFAULT 'Pengurus Harian',
                `no_hp` VARCHAR(25) DEFAULT NULL,
                `urutan` INT(11) DEFAULT 1,
                PRIMARY KEY (`id`),
                KEY `idx_ap_organisasi` (`id_organisasi`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 5. Agenda Reuni & Silaturahmi
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_reuni` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `judul_reuni` VARCHAR(255) NOT NULL,
                `skala` ENUM('akbar_semua','per_angkatan') NOT NULL DEFAULT 'akbar_semua',
                `target_angkatan` VARCHAR(100) DEFAULT 'Semua Angkatan',
                `tanggal_acara` DATE NOT NULL,
                `waktu_acara` VARCHAR(50) DEFAULT '08:00 - Selesai WIB',
                `lokasi_tempat` VARCHAR(255) NOT NULL,
                `link_maps` VARCHAR(500) DEFAULT NULL,
                `biaya_kontribusi` INT(11) DEFAULT 0,
                `deskripsi_acara` TEXT DEFAULT NULL,
                `link_rundown_gdrive` VARCHAR(500) DEFAULT NULL,
                `status_acara` ENUM('dibuka','berlangsung','selesai') DEFAULT 'dibuka',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 6. Konfirmasi Kehadiran / RSVP Reuni
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_reuni_rsvp` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_reuni` INT(11) NOT NULL,
                `id_alumni` INT(11) DEFAULT NULL,
                `nama_peserta` VARCHAR(150) NOT NULL,
                `tahun_angkatan` VARCHAR(10) NOT NULL,
                `no_hp` VARCHAR(25) NOT NULL,
                `status_kehadiran` ENUM('hadir','tidak_hadir','ragu') DEFAULT 'hadir',
                `jumlah_orang` INT(11) DEFAULT 1,
                `pesan_kesan` TEXT DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_rsvp_reuni` (`id_reuni`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 7. Forum Komunikasi & Feed Komunitas (Ala Facebook)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_forum_post` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_alumni` INT(11) DEFAULT NULL,
                `nama_penulis` VARCHAR(150) NOT NULL,
                `tahun_angkatan` VARCHAR(10) NOT NULL,
                `kategori` ENUM('loker_karir','kabar_alumni','diskusi_santai','baksos_donasi') DEFAULT 'kabar_alumni',
                `judul` VARCHAR(255) NOT NULL,
                `isi_konten` TEXT NOT NULL,
                `link_lampiran_gdrive` VARCHAR(500) DEFAULT NULL,
                `kontak_wa_peluang` VARCHAR(25) DEFAULT NULL,
                `total_suka` INT(11) DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_post_kategori` (`kategori`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 8. Komentar Forum
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `alumni_forum_komentar` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `id_post` INT(11) NOT NULL,
                `id_alumni` INT(11) DEFAULT NULL,
                `nama_komentator` VARCHAR(150) NOT NULL,
                `tahun_angkatan` VARCHAR(10) NOT NULL,
                `isi_komentar` TEXT NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_komentar_post` (`id_post`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed data inisial Pengurus Umum jika kosong
        if ($this->db->count_all('alumni_organisasi') == 0) {
            $this->db->insert('alumni_organisasi', [
                'level_organisasi' => 'umum',
                'nama_organisasi'  => 'Ikatan Alumni MA Bojongjati (IKAMA)',
                'periode_bakti'    => '2024 - 2027',
                'visi_misi'        => 'Menjalin silaturahmi ukhuwah islamiyah, saling menopang karir dan usaha, serta berkontribusi nyata bagi kemajuan almamater tercinta.',
                'kontak_resmi'     => '081234567890',
                'is_aktif'         => 1,
            ]);
            $orgId = $this->db->insert_id();

            $defaultPengurus = [
                ['id_organisasi' => $orgId, 'nama_pejabat' => 'H. Ahmad Fauzi, S.E.', 'jabatan' => 'Ketua Umum', 'departemen' => 'Badan Pengurus Harian', 'urutan' => 1],
                ['id_organisasi' => $orgId, 'nama_pejabat' => 'Ust. Muhammad Wildan, Lc.', 'jabatan' => 'Wakil Ketua Umum', 'departemen' => 'Badan Pengurus Harian', 'urutan' => 2],
                ['id_organisasi' => $orgId, 'nama_pejabat' => 'Siti Fatimah, S.Kom.', 'jabatan' => 'Sekretaris Jenderal', 'departemen' => 'Badan Pengurus Harian', 'urutan' => 3],
                ['id_organisasi' => $orgId, 'nama_pejabat' => 'Nurul Hidayah, S.Ak.', 'jabatan' => 'Bendahara Umum', 'departemen' => 'Badan Pengurus Harian', 'urutan' => 4],
                ['id_organisasi' => $orgId, 'nama_pejabat' => 'Reza Pratama, S.T.', 'jabatan' => 'Ketua Dept. Karir, Usaha & Loker', 'departemen' => 'Dept. Pengembangan Karir', 'urutan' => 5],
            ];
            $this->db->insert_batch('alumni_pengurus', $defaultPengurus);
        }

        // Seed agenda reuni perdana jika kosong
        if ($this->db->count_all('alumni_reuni') == 0) {
            $this->db->insert('alumni_reuni', [
                'judul_reuni'       => 'Reuni Akbar Lintas Angkatan & Temu Kangen Alumni',
                'skala'             => 'akbar_semua',
                'target_angkatan'   => 'Seluruh Angkatan Alumni',
                'tanggal_acara'     => date('Y-m-d', strtotime('+30 days')),
                'waktu_acara'       => '08:00 - 13:00 WIB',
                'lokasi_tempat'     => 'Aula Utama MA Bojongjati',
                'biaya_kontribusi'  => 50000,
                'deskripsi_acara'   => 'Silaturahmi akbar mempererat persaudaraan antar generasi, ramah tamah dewan guru sepuh, dan penyerahan donasi beasiswa santri.',
                'status_acara'      => 'dibuka'
            ]);
        }

        // Seed postingan forum pembuka jika kosong
        if ($this->db->count_all('alumni_forum_post') == 0) {
            $this->db->insert('alumni_forum_post', [
                'nama_penulis'      => 'Pengurus Pusat IKAMA',
                'tahun_angkatan'    => '2015',
                'kategori'          => 'kabar_alumni',
                'judul'             => 'Ahlan wa Sahlan di Portal Resmi Induk Alumni & Komunitas!',
                'isi_konten'        => "Alhamdulillah, ruang digital resmi ini hadir untuk menghubungkan seluruh alumni lintas generasi. Silakan perbarui profil, bagikan peluang kerja, dan jalin silaturahmi demi saling membantu sesama kawan alumni dan almamater tercinta.",
                'total_suka'        => 12
            ]);
        }
    }

    // ==========================================
    // 1. MANAJEMEN OTP WHATSAPP LOGIN / DAFTAR
    // ==========================================

    public function requestOtp($noHp, $nama = '', $tahunLulus = '')
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $noHp);
        if (substr($cleanPhone, 0, 1) === '0') {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        $otpCode = (string)rand(100000, 999999);
        $expiredAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        // Simpan token OTP ke database
        $this->db->insert('alumni_otp', [
            'no_hp'      => $cleanPhone,
            'otp_code'   => $otpCode,
            'expired_at' => $expiredAt,
            'is_used'    => 0
        ]);

        // Kirim via WhatsApp Gateway
        $msg = "🔐 *KODE VERIFIKASI OTP INDUK ALUMNI*\n\n"
             . "Assalamu'alaikum Wr. Wb.\n"
             . "Kode verifikasi masuk Anda adalah: *{$otpCode}*\n\n"
             . "Berlaku selama 5 menit. Jangan berikan kode ini kepada siapa pun demi keamanan akun Anda.\n\n"
             . "_Portal Komunitas Alumni MA Bojongjati_";

        $waSent = false;
        if (class_exists('CI_Controller')) {
            $CI =& get_instance();
            if (isset($CI->wa_gateway)) {
                $res = $CI->wa_gateway->sendDirect($cleanPhone, $msg);
                $waSent = ($res['ok'] ?? false);
            }
        }

        return [
            'clean_phone' => $cleanPhone,
            'otp_debug'   => $otpCode, // Tersedia jika gateway offline/mode testing
            'wa_sent'     => $waSent
        ];
    }

    public function verifyOtp($noHp, $otpCode, $nama = '', $tahunLulus = '')
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $noHp);
        if (substr($cleanPhone, 0, 1) === '0') {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        // Cari OTP yang valid & belum kadaluarsa
        $otp = $this->db->where('no_hp', $cleanPhone)
                        ->where('otp_code', $otpCode)
                        ->where('is_used', 0)
                        ->where('expired_at >=', date('Y-m-d H:i:s'))
                        ->order_by('id', 'DESC')
                        ->get('alumni_otp')
                        ->row();

        if (!$otp) {
            return false;
        }

        // Tandai sudah dipakai
        $this->db->where('id', $otp->id)->update('alumni_otp', ['is_used' => 1]);

        // Cek apakah profil alumni sudah ada
        $profil = $this->db->get_where('alumni_profil', ['no_hp' => $cleanPhone])->row();
        if ($profil && isset($profil->is_active) && (int)$profil->is_active === 0) {
            return 'BLOCKED';
        }
        if (!$profil) {
            $newProfile = [
                'nama_lengkap'    => !empty($nama) ? trim($nama) : 'Alumni Baru',
                'no_hp'           => $cleanPhone,
                'tahun_lulus'     => !empty($tahunLulus) ? trim($tahunLulus) : date('Y'),
                'status_kegiatan' => 'kuliah',
                'is_verified'     => 1,
                'is_active'       => 1
            ];
            $this->db->insert('alumni_profil', $newProfile);
            $newId = $this->db->insert_id();
            return $this->db->get_where('alumni_profil', ['id' => $newId])->row();
        }

        return $profil;
    }

    // ==========================================
    // 2. STRUKTUR PENGURUS UMUM & ANGKATAN
    // ==========================================

    public function getOrganisasiList($level = null)
    {
        if ($level) {
            $this->db->where('level_organisasi', $level);
        }
        return $this->db->order_by('is_aktif DESC, tahun_angkatan DESC')->get('alumni_organisasi')->result();
    }

    public function getPengurusByOrganisasi($idOrganisasi)
    {
        return $this->db->where('id_organisasi', (int)$idOrganisasi)
                        ->order_by('urutan ASC, id ASC')
                        ->get('alumni_pengurus')
                        ->result();
    }

    public function saveOrganisasi($data)
    {
        if (!empty($data['id'])) {
            $id = $data['id']; unset($data['id']);
            $this->db->where('id', $id)->update('alumni_organisasi', $data);
            return $id;
        }
        $this->db->insert('alumni_organisasi', $data);
        return $this->db->insert_id();
    }

    public function savePengurus($data)
    {
        if (!empty($data['id'])) {
            $id = $data['id']; unset($data['id']);
            $this->db->where('id', $id)->update('alumni_pengurus', $data);
            return $id;
        }
        $this->db->insert('alumni_pengurus', $data);
        return $this->db->insert_id();
    }

    public function deletePengurus($id)
    {
        // Capture before state for audit trail
        $before = $this->db->where('id', (int)$id)->get('alumni_pengurus')->row_array();
        
        $result = $this->db->where('id', (int)$id)->delete('alumni_pengurus');
        
        // Log deletion for compliance and security audit
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            $CI->audit_logger->log(
                'delete',
                'alumni_pengurus',
                (int)$id,
                [
                    'before' => $before,
                    'table' => 'alumni_pengurus',
                    'operation' => 'hard_delete',
                    'module' => 'alumni',
                    'pengurus_name' => $before['nama'] ?? null,
                    'position' => $before['jabatan'] ?? null
                ]
            );
        }
        
        return $result;
    }

    // ==========================================
    // 3. AGENDA REUNI & RSVP SILATURAHMI
    // ==========================================

    public function getReuniList($limit = 50)
    {
        return $this->db->order_by('tanggal_acara DESC')->limit($limit)->get('alumni_reuni')->result();
    }

    public function saveReuni($data)
    {
        if (!empty($data['id'])) {
            $id = $data['id']; unset($data['id']);
            $this->db->where('id', $id)->update('alumni_reuni', $data);
            return $id;
        }
        $this->db->insert('alumni_reuni', $data);
        return $this->db->insert_id();
    }

    public function getRsvpByReuni($idReuni)
    {
        return $this->db->where('id_reuni', (int)$idReuni)
                        ->order_by('created_at DESC')
                        ->get('alumni_reuni_rsvp')
                        ->result();
    }

    public function saveRsvp($data)
    {
        $this->db->insert('alumni_reuni_rsvp', $data);
        return $this->db->insert_id();
    }

    // ==========================================
    // 4. FORUM KOMUNITAS (FEED ALA FACEBOOK)
    // ==========================================

    public function getForumFeed($kategori = null, $limit = 40)
    {
        if ($kategori) {
            $this->db->where('kategori', $kategori);
        }
        $posts = $this->db->order_by('created_at DESC')->limit($limit)->get('alumni_forum_post')->result();

        // Lampirkan komentar
        foreach ($posts as &$post) {
            $post->komentar_list = $this->db->where('id_post', $post->id)
                                            ->order_by('created_at ASC')
                                            ->get('alumni_forum_komentar')
                                            ->result();
            $post->total_komentar = count($post->komentar_list);
        }

        return $posts;
    }

    public function saveForumPost($data)
    {
        $this->db->insert('alumni_forum_post', $data);
        return $this->db->insert_id();
    }

    public function saveKomentar($data)
    {
        $this->db->insert('alumni_forum_komentar', $data);
        return $this->db->insert_id();
    }

    public function likePost($idPost)
    {
        $this->db->set('total_suka', 'total_suka + 1', FALSE)
                 ->where('id', (int)$idPost)
                 ->update('alumni_forum_post');
        $row = $this->db->select('total_suka')->where('id', (int)$idPost)->get('alumni_forum_post')->row();
        return $row ? (int)$row->total_suka : 0;
    }

    // ==========================================
    // 5. METRIK DAN DIREKTORI ANGKATAN
    // ==========================================

    public function getAlumniStats()
    {
        $totalAlumni = $this->db->count_all('alumni_profil');
        $totalReuni  = $this->db->count_all('alumni_reuni');
        $totalPost   = $this->db->count_all('alumni_forum_post');
        $totalLoker  = $this->db->where('kategori', 'loker_karir')->count_all_results('alumni_forum_post');

        return [
            'total_alumni' => $totalAlumni,
            'total_reuni'  => $totalReuni,
            'total_post'   => $totalPost,
            'total_loker'  => $totalLoker,
        ];
    }

    public function getDirektoriAngkatan($tahun = null)
    {
        if ($tahun) {
            $this->db->where('tahun_lulus', $tahun);
        }
        return $this->db->order_by('nama_lengkap ASC')->limit(150)->get('alumni_profil')->result();
    }

    // ==========================================
    // 6. USER MANAGEMENT ALUMNI (ADMINISTRATOR)
    // ==========================================

    public function getAlumniUserMetrics()
    {
        $totalAlumni   = $this->db->count_all('alumni_profil');
        $totalVerified = $this->db->where('is_verified', 1)->count_all_results('alumni_profil');
        $totalActive   = $this->db->where('is_active', 1)->count_all_results('alumni_profil');
        $totalBlocked  = $this->db->where('is_active', 0)->count_all_results('alumni_profil');
        $totalLinked   = $this->db->where('id_siswa IS NOT NULL', null, false)->count_all_results('alumni_profil');

        return [
            'total_alumni'   => $totalAlumni,
            'total_verified' => $totalVerified,
            'total_active'   => $totalActive,
            'total_blocked'  => $totalBlocked,
            'total_linked'   => $totalLinked,
        ];
    }

    public function getAllAlumniUsers($keyword = null, $angkatan = null, $statusVerif = null)
    {
        $this->db->select('a.*, s.nama as nama_siswa, s.nis, s.nisn')
                 ->from('alumni_profil a')
                 ->join('master_siswa s', 's.id_siswa = a.id_siswa', 'left');

        if (!empty($keyword)) {
            $this->db->group_start()
                     ->like('a.nama_lengkap', $keyword)
                     ->or_like('a.no_hp', $keyword)
                     ->or_like('a.instansi_kampus', $keyword)
                     ->or_like('a.kota_domisili', $keyword)
                     ->group_end();
        }

        if (!empty($angkatan)) {
            $this->db->where('a.tahun_lulus', $angkatan);
        }

        if ($statusVerif !== null && $statusVerif !== '') {
            $this->db->where('a.is_verified', (int)$statusVerif);
        }

        $this->db->order_by('a.id', 'DESC');
        return $this->db->get()->result();
    }

    public function getDistinctAngkatanList()
    {
        $rows = $this->db->distinct()->select('tahun_lulus')->order_by('tahun_lulus', 'DESC')->get('alumni_profil')->result();
        $res = [];
        foreach ($rows as $r) {
            if (!empty($r->tahun_lulus)) {
                $res[] = $r->tahun_lulus;
            }
        }
        return $res;
    }

    public function toggleVerification($id)
    {
        $alumni = $this->db->get_where('alumni_profil', ['id' => $id])->row();
        if (!$alumni) return false;

        $newVal = (int)($alumni->is_verified ?? 0) === 1 ? 0 : 1;
        $this->db->where('id', $id)->update('alumni_profil', ['is_verified' => $newVal]);
        return $newVal;
    }

    public function toggleStatus($id)
    {
        $alumni = $this->db->get_where('alumni_profil', ['id' => $id])->row();
        if (!$alumni) return false;

        $newVal = (int)($alumni->is_active ?? 1) === 1 ? 0 : 1;
        $this->db->where('id', $id)->update('alumni_profil', ['is_active' => $newVal]);
        return $newVal;
    }

    public function linkSiswa($idAlumni, $idSiswa)
    {
        $this->db->where('id', $idAlumni)->update('alumni_profil', [
            'id_siswa' => $idSiswa ? (int)$idSiswa : null
        ]);
        return true;
    }

    public function deleteAlumniUser($id)
    {
        // Capture before state for audit trail (PII data)
        $before = $this->db->where('id', $id)->get('alumni_profil')->row_array();
        
        // Bersihkan forum post dan komentar terkait jika ada
        $forum_posts = $this->db->where('id_alumni', $id)->get('alumni_forum_post')->result_array();
        $this->db->where('id_alumni', $id)->delete('alumni_forum_post');
        
        $result = $this->db->where('id', $id)->delete('alumni_profil');
        
        // Log deletion for compliance and security audit (GDPR/UU PDP)
        if ($result && $before) {
            $CI =& get_instance();
            $CI->load->library('Audit_logger');
            
            // Redact PII before logging
            $safe_before = $before;
            $pii_fields = ['password', 'otp_code', 'nomor_hp', 'email', 'alamat_lengkap'];
            foreach ($pii_fields as $field) {
                if (isset($safe_before[$field]) && $safe_before[$field]) {
                    $safe_before[$field] = '[REDACTED - PII]';
                }
            }
            
            $CI->audit_logger->log(
                'delete',
                'alumni_profil',
                (int)$id,
                [
                    'before' => $safe_before,
                    'table' => 'alumni_profil',
                    'operation' => 'hard_delete_with_cascade',
                    'module' => 'alumni',
                    'alumni_name' => $before['nama'] ?? null,
                    'graduation_year' => $before['tahun_lulus'] ?? null,
                    'forum_posts_deleted' => count($forum_posts),
                    'gdpr_compliance' => 'Right to erasure (Art. 17 GDPR / UU PDP 27/2022)',
                    'warning' => 'PII permanently deleted - cannot be recovered'
                ]
            );
        }
        
        return $result;
    }

    public function saveAlumniUser($data)
    {
        if (isset($data['id']) && !empty($data['id'])) {
            $id = $data['id'];
            unset($data['id']);
            $this->db->where('id', $id)->update('alumni_profil', $data);
            return $id;
        } else {
            $this->db->insert('alumni_profil', $data);
            return $this->db->insert_id();
        }
    }

    public function getCandidateStudents()
    {
        // Ambil data siswa untuk modal tautkan ke buku induk
        return $this->db->select('id_siswa, nama, nis, nisn, kelas_awal')
                        ->from('master_siswa')
                        ->order_by('nama', 'ASC')
                        ->limit(200)
                        ->get()
                        ->result();
    }
}
