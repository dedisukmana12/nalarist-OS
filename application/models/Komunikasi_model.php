<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Komunikasi_model — NOS Care AI CS (FAQ), Two-Way Parent-School Chat, and Targeted Chat Blast
 */
class Komunikasi_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        // 1. Dynamic School FAQ / SOP Knowledge Base for NOS Care AI CS
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `parent_cs_faq` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kategori` VARCHAR(60) NOT NULL DEFAULT 'Umum',
                `pertanyaan` VARCHAR(255) NOT NULL,
                `jawaban` TEXT NOT NULL,
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 2. Parent <-> School Chat Threads (starts as AI Triage, escalates to School Staff)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `parent_threads` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_user_id` INT(10) UNSIGNED NOT NULL,
                `id_siswa` INT(11) DEFAULT NULL,
                `tujuan` ENUM('ai_cs','wali_kelas','bk','kesiswaan','admin') NOT NULL DEFAULT 'ai_cs',
                `kategori` ENUM('akademik','kedisiplinan','izin','administrasi','umum') NOT NULL DEFAULT 'umum',
                `subjek` VARCHAR(200) NOT NULL,
                `ai_summary` TEXT NULL,
                `status` ENUM('ai_triage','menunggu_sekolah','dibalas','selesai') NOT NULL DEFAULT 'ai_triage',
                `assigned_user_id` INT(10) UNSIGNED DEFAULT NULL,
                `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pt_parent` (`parent_user_id`),
                KEY `idx_pt_status` (`status`),
                KEY `idx_pt_tujuan` (`tujuan`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 3. Messages inside Threads
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `parent_messages` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `thread_id` INT(11) UNSIGNED NOT NULL,
                `sender_type` ENUM('parent','ai_cs','school') NOT NULL DEFAULT 'parent',
                `sender_user_id` INT(10) UNSIGNED DEFAULT NULL,
                `message` TEXT NOT NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pm_thread` (`thread_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 4. School -> Parent Targeted Chat Blast
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `parent_blasts` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `sender_user_id` INT(10) UNSIGNED NOT NULL,
                `judul` VARCHAR(200) NOT NULL,
                `pesan` TEXT NOT NULL,
                `target_type` ENUM('semua','kelas','siswa') NOT NULL DEFAULT 'semua',
                `target_id` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_pb_target` (`target_type`, `target_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // 5. Blast Read Receipts
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `parent_blast_reads` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `blast_id` INT(11) UNSIGNED NOT NULL,
                `parent_user_id` INT(10) UNSIGNED NOT NULL,
                `read_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_blast_read` (`blast_id`, `parent_user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed starter FAQs if empty (editable/deletable by Admin)
        if ((int)$this->db->count_all('parent_cs_faq') === 0) {
            $this->db->insert_batch('parent_cs_faq', [
                [
                    'kategori'   => 'Izin & Kehadiran',
                    'pertanyaan' => 'Bagaimana prosedur izin tidak masuk sekolah karena sakit atau keperluan keluarga?',
                    'jawaban'    => 'Orang tua dapat mengirimkan pemberitahuan izin melalui menu Chat Sekolah dengan tujuan Wali Kelas sebelum jam masuk pelajaran, disertai keterangan alasan atau surat dokter jika sakit lebih dari 2 hari.',
                ],
                [
                    'kategori'   => 'Ujian & Akademik',
                    'pertanyaan' => 'Di mana saya bisa melihat jadwal ujian CBT dan nilai anak saya?',
                    'jawaban'    => 'Jadwal ujian CBT aktif, riwayat nilai CBT, dan nilai rapor PTS/Akhir dapat dipantau langsung melalui menu Ujian & Nilai pada Portal Orang Tua (NOS Parent).',
                ],
                [
                    'kategori'   => 'Kedisiplinan & BK',
                    'pertanyaan' => 'Bagaimana sistem poin kedisiplinan dan layanan konseling BK?',
                    'jawaban'    => 'Poin pelanggaran, poin prestasi, serta informasi pembinaan atau undangan dari BK/Waka Kesiswaan dapat dilihat di menu Kedisiplinan. Untuk konsultasi khusus, silakan sambungkan percakapan ini ke Guru BK.',
                ],
                [
                    'kategori'   => 'Layanan Tata Usaha',
                    'pertanyaan' => 'Jam operasional layanan Tata Usaha dan perubahan data siswa/orang tua?',
                    'jawaban'    => 'Layanan Tata Usaha dibuka pada hari kerja pukul 07.30 - 14.00 WIB. Untuk pembaruan nomor HP atau data siswa, silakan hubungi Admin / Tata Usaha melalui fitur Chat Sekolah.',
                ],
            ]);
        }
    }

    /* ---------------- FAQ CRUD ---------------- */
    public function getFaqs($onlyActive = true)
    {
        if ($onlyActive) {
            $this->db->where('aktif', 1);
        }
        return $this->db->order_by('kategori', 'ASC')->order_by('id', 'ASC')->get('parent_cs_faq')->result();
    }

    public function saveFaq($data)
    {
        return (bool)$this->db->insert('parent_cs_faq', $data);
    }

    public function updateFaq($id, $data)
    {
        return (bool)$this->db->where('id', (int)$id)->update('parent_cs_faq', $data);
    }

    public function deleteFaq($id)
    {
        return (bool)$this->db->delete('parent_cs_faq', ['id' => (int)$id]);
    }

    /* ---------------- Threads & Messages ---------------- */
    public function getOrCreateAiThread($parentUserId, $idSiswa = null)
    {
        $row = $this->db->where('parent_user_id', (int)$parentUserId)
            ->where('status', 'ai_triage')
            ->order_by('id', 'DESC')
            ->get('parent_threads')
            ->row();
        if ($row) {
            return $row;
        }

        $this->db->insert('parent_threads', [
            'parent_user_id'  => (int)$parentUserId,
            'id_siswa'        => $idSiswa ? (int)$idSiswa : null,
            'tujuan'          => 'ai_cs',
            'kategori'        => 'umum',
            'subjek'          => 'Layanan NOS Care AI',
            'status'          => 'ai_triage',
            'last_message_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int)$this->db->insert_id();
        return $this->db->get_where('parent_threads', ['id' => $id])->row();
    }

    public function addMessage($threadId, $senderType, $senderUserId, $message)
    {
        $this->db->insert('parent_messages', [
            'thread_id'      => (int)$threadId,
            'sender_type'    => $senderType,
            'sender_user_id' => $senderUserId ? (int)$senderUserId : null,
            'message'        => $message,
            'is_read'        => 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $msgId = (int)$this->db->insert_id();
        $this->db->where('id', (int)$threadId)->update('parent_threads', [
            'last_message_at' => date('Y-m-d H:i:s'),
        ]);
        return $msgId;
    }

    public function getMessages($threadId, $limit = 60)
    {
        return $this->db->select('pm.*, u.first_name AS sender_name')
            ->from('parent_messages pm')
            ->join('users u', 'u.id = pm.sender_user_id', 'left')
            ->where('pm.thread_id', (int)$threadId)
            ->order_by('pm.id', 'ASC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }

    public function escalateThread($threadId, $parentUserId, $tujuan, $kategori, $subjek, $aiSummary)
    {
        $allowedTujuan = ['wali_kelas', 'bk', 'kesiswaan', 'admin'];
        if (!in_array($tujuan, $allowedTujuan, true)) {
            $tujuan = 'admin';
        }
        $allowedKat = ['akademik', 'kedisiplinan', 'izin', 'administrasi', 'umum'];
        if (!in_array($kategori, $allowedKat, true)) {
            $kategori = 'umum';
        }

        return (bool)$this->db->where('id', (int)$threadId)
            ->where('parent_user_id', (int)$parentUserId)
            ->update('parent_threads', [
                'tujuan'          => $tujuan,
                'kategori'        => $kategori,
                'subjek'          => substr(trim($subjek) ?: 'Pertanyaan Orang Tua', 0, 200),
                'ai_summary'      => $aiSummary,
                'status'          => 'menunggu_sekolah',
                'last_message_at' => date('Y-m-d H:i:s'),
            ]);
    }

    public function getParentSchoolThreads($parentUserId)
    {
        return $this->db->select('pt.*, ms.nama AS nama_siswa')
            ->from('parent_threads pt')
            ->join('master_siswa ms', 'ms.id_siswa = pt.id_siswa', 'left')
            ->where('pt.parent_user_id', (int)$parentUserId)
            ->where('pt.status !=', 'ai_triage')
            ->order_by('pt.last_message_at', 'DESC')
            ->limit(40)
            ->get()
            ->result();
    }

    public function getSchoolInboxThreads($tujuanFilter = '', $statusFilter = '')
    {
        $this->db->select('pt.*, u.first_name AS parent_name, u.phone AS parent_phone, ms.nama AS nama_siswa, ms.nis');
        $this->db->from('parent_threads pt');
        $this->db->join('users u', 'u.id = pt.parent_user_id', 'inner');
        $this->db->join('master_siswa ms', 'ms.id_siswa = pt.id_siswa', 'left');
        $this->db->where('pt.status !=', 'ai_triage');

        if ($tujuanFilter !== '' && in_array($tujuanFilter, ['wali_kelas', 'bk', 'kesiswaan', 'admin'], true)) {
            $this->db->where('pt.tujuan', $tujuanFilter);
        }
        if ($statusFilter !== '' && in_array($statusFilter, ['menunggu_sekolah', 'dibalas', 'selesai'], true)) {
            $this->db->where('pt.status', $statusFilter);
        }

        $this->db->order_by("FIELD(pt.status, 'menunggu_sekolah', 'dibalas', 'selesai')", '', false);
        $this->db->order_by('pt.last_message_at', 'DESC');
        $this->db->limit(80);

        return $this->db->get()->result();
    }

    public function getThreadById($threadId)
    {
        return $this->db->select('pt.*, u.first_name AS parent_name, u.phone AS parent_phone, ms.nama AS nama_siswa, ms.nis')
            ->from('parent_threads pt')
            ->join('users u', 'u.id = pt.parent_user_id', 'inner')
            ->join('master_siswa ms', 'ms.id_siswa = pt.id_siswa', 'left')
            ->where('pt.id', (int)$threadId)
            ->get()
            ->row();
    }

    public function updateThreadStatus($threadId, $status)
    {
        if (!in_array($status, ['menunggu_sekolah', 'dibalas', 'selesai'], true)) {
            return false;
        }
        return (bool)$this->db->where('id', (int)$threadId)->update('parent_threads', ['status' => $status]);
    }

    /* ---------------- Chat Blast ---------------- */
    public function createBlast($senderUserId, $judul, $pesan, $targetType, $targetId = null)
    {
        if (!in_array($targetType, ['semua', 'kelas', 'siswa'], true)) {
            $targetType = 'semua';
        }
        $this->db->insert('parent_blasts', [
            'sender_user_id' => (int)$senderUserId,
            'judul'          => substr(trim($judul), 0, 200),
            'pesan'          => trim($pesan),
            'target_type'    => $targetType,
            'target_id'      => ($targetType === 'semua') ? null : ((int)$targetId ?: null),
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return (int)$this->db->insert_id();
    }

    public function getSchoolBlastsWithStats($limit = 40)
    {
        $this->db->select('pb.*, u.first_name AS sender_name, mk.nama_kelas, ms.nama AS nama_siswa, (SELECT COUNT(*) FROM parent_blast_reads pbr WHERE pbr.blast_id = pb.id) AS read_count', false);
        $this->db->from('parent_blasts pb');
        $this->db->join('users u', 'u.id = pb.sender_user_id', 'left');
        $this->db->join('master_kelas mk', "pb.target_type = 'kelas' AND mk.id_kelas = pb.target_id", 'left');
        $this->db->join('master_siswa ms', "pb.target_type = 'siswa' AND ms.id_siswa = pb.target_id", 'left');
        $this->db->order_by('pb.id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }

    public function getBlastsForParent($parentUserId, $childIds = [], $classIds = [])
    {
        $parentUserId = (int)$parentUserId;
        $this->db->select('pb.*, u.first_name AS sender_name, pbr.read_at');
        $this->db->from('parent_blasts pb');
        $this->db->join('users u', 'u.id = pb.sender_user_id', 'left');
        $this->db->join('parent_blast_reads pbr', 'pbr.blast_id = pb.id AND pbr.parent_user_id = ' . $parentUserId, 'left');

        $this->db->group_start();
        $this->db->where('pb.target_type', 'semua');
        if (!empty($classIds)) {
            $this->db->or_group_start()
                ->where('pb.target_type', 'kelas')
                ->where_in('pb.target_id', array_map('intval', $classIds))
                ->group_end();
        }
        if (!empty($childIds)) {
            $this->db->or_group_start()
                ->where('pb.target_type', 'siswa')
                ->where_in('pb.target_id', array_map('intval', $childIds))
                ->group_end();
        }
        $this->db->group_end();

        $this->db->order_by('pb.id', 'DESC');
        $this->db->limit(40);
        return $this->db->get()->result();
    }

    public function markBlastRead($blastId, $parentUserId)
    {
        $exists = $this->db->get_where('parent_blast_reads', [
            'blast_id'       => (int)$blastId,
            'parent_user_id' => (int)$parentUserId,
        ])->row();
        if (!$exists) {
            $this->db->insert('parent_blast_reads', [
                'blast_id'       => (int)$blastId,
                'parent_user_id' => (int)$parentUserId,
                'read_at'        => date('Y-m-d H:i:s'),
            ]);
        }
        return true;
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
}
