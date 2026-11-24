<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Orangtua_model — Data & Relationship Layer for NOS Parent Portal
 */
class Orangtua_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables()
    {
        // Ensure 'orangtua' group exists in Ion_auth groups table
        $grp = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
        if (!$grp) {
            $this->db->insert('groups', [
                'name'        => 'orangtua',
                'description' => 'Orang Tua / Wali Siswa',
            ]);
        }

        // Ensure parent_siswa pivot table exists (supports 1 parent -> N children)
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `parent_siswa` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT(10) UNSIGNED NOT NULL,
                `id_siswa` INT(11) NOT NULL,
                `hubungan` ENUM('ayah','ibu','wali') NOT NULL DEFAULT 'wali',
                `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_parent_siswa` (`user_id`, `id_siswa`),
                KEY `idx_parent_user` (`user_id`),
                KEY `idx_parent_siswa` (`id_siswa`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function getOrangtuaGroupId()
    {
        $grp = $this->db->get_where('groups', ['name' => 'orangtua'])->row();
        return $grp ? (int)$grp->id : 4;
    }

    /**
     * Normalize Indonesian phone numbers to canonical 08... digits-only format.
     */
    public function normalizePhone($phone)
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$phone);
        if ($digits === '') {
            return '';
        }
        if (strpos($digits, '62') === 0) {
            $digits = '0' . substr($digits, 2);
        } elseif (strpos($digits, '8') === 0) {
            $digits = '0' . $digits;
        }
        return $digits;
    }

    public function getSetting()
    {
        return $this->db->get('setting')->row();
    }

    public function getActiveTp()
    {
        return $this->db->get_where('master_tp', ['active' => '1'])->row();
    }

    public function getActiveSmt()
    {
        return $this->db->get_where('master_smt', ['active' => '1'])->row();
    }

    /**
     * Return all students linked to a parent user_id, enriched with active class info.
     */
    public function getChildrenByUserId($userId, $idTp = null, $idSmt = null)
    {
        $userId = (int)$userId;
        if ($userId <= 0) {
            return [];
        }

        $this->db->select('ps.id AS link_id, ps.hubungan, ps.is_primary, ms.id_siswa, ms.nis, ms.nisn, ms.nama, ms.jenis_kelamin, ms.foto, ms.tanggal_lahir, ks.id_kelas, mk.nama_kelas, mk.kode_kelas');
        $this->db->from('parent_siswa ps');
        $this->db->join('master_siswa ms', 'ms.id_siswa = ps.id_siswa', 'inner');

        $joinCond = 'ks.id_siswa = ms.id_siswa';
        if ($idTp !== null) {
            $joinCond .= ' AND ks.id_tp = ' . (int)$idTp;
        }
        if ($idSmt !== null) {
            $joinCond .= ' AND ks.id_smt = ' . (int)$idSmt;
        }
        $this->db->join('kelas_siswa ks', $joinCond, 'left');
        $this->db->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        $this->db->where('ps.user_id', $userId);
        $this->db->order_by('ps.is_primary', 'DESC');
        $this->db->order_by('ms.nama', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Summary KPIs for a single student on the Parent Dashboard.
     */
    public function getChildSummaryStats($idSiswa, $idKelas, $idTp, $idSmt)
    {
        $idSiswa = (int)$idSiswa;
        $idKelas = (int)$idKelas;
        $idTp    = (int)$idTp;
        $idSmt   = (int)$idSmt;

        $stats = [
            'kehadiran_log'   => 0,
            'tugas_selesai'   => 0,
            'ujian_selesai'   => 0,
            'rata_nilai_cbt'  => null,
            'catatan_count'   => 0,
        ];

        if ($idSiswa <= 0) {
            return $stats;
        }

        // Activity / attendance logs in log_materi
        if ($this->db->table_exists('log_materi')) {
            $stats['kehadiran_log'] = (int)$this->db
                ->where('id_siswa', $idSiswa)
                ->count_all_results('log_materi');

            $stats['tugas_selesai'] = (int)$this->db
                ->where('id_siswa', $idSiswa)
                ->where('finish_time IS NOT NULL', null, false)
                ->where('finish_time !=', '')
                ->count_all_results('log_materi');
        }

        // CBT exam results
        if ($this->db->table_exists('cbt_nilai')) {
            $cbtRow = $this->db->select(
                'COUNT(*) AS cnt, AVG(COALESCE(pg_nilai, 0) + COALESCE(kompleks_nilai, 0) + COALESCE(jodohkan_nilai, 0) + COALESCE(isian_nilai, 0) + COALESCE(essai_nilai, 0)) AS avg_score',
                false
            )
                ->from('cbt_nilai')
                ->where('id_siswa', $idSiswa)
                ->get()
                ->row();
            if ($cbtRow) {
                $stats['ujian_selesai'] = (int)$cbtRow->cnt;
                if ((int)$cbtRow->cnt > 0 && $cbtRow->avg_score !== null) {
                    $stats['rata_nilai_cbt'] = round((float)$cbtRow->avg_score, 1);
                }
            }
        }

        // Teacher & homeroom notes
        $catatan = 0;
        if ($this->db->table_exists('kelas_catatan_wali')) {
            $catatan += (int)$this->db
                ->where('id_siswa', $idSiswa)
                ->where('id_tp', $idTp)
                ->where('id_smt', $idSmt)
                ->count_all_results('kelas_catatan_wali');
        }
        if ($this->db->table_exists('kelas_catatan_mapel')) {
            $catatan += (int)$this->db
                ->where('id_siswa', $idSiswa)
                ->where('id_tp', $idTp)
                ->where('id_smt', $idSmt)
                ->count_all_results('kelas_catatan_mapel');
        }
        $stats['catatan_count'] = $catatan;

        return $stats;
    }

    /**
     * Today's class schedule for the selected child.
     */
    public function getTodaySchedule($idKelas, $idTp, $idSmt)
    {
        $idKelas = (int)$idKelas;
        if ($idKelas <= 0 || !$this->db->table_exists('kelas_jadwal_mapel')) {
            return [];
        }

        // PHP date('N'): 1 (Mon) .. 7 (Sun)
        $dayId = (int)date('N');
        $this->db->select('kjm.jam_ke, mm.nama_mapel, mm.kode');
        $this->db->from('kelas_jadwal_mapel kjm');
        $this->db->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left');
        $this->db->where('kjm.id_tp', (int)$idTp);
        $this->db->where('kjm.id_smt', (int)$idSmt);
        $this->db->where('kjm.id_kelas', $idKelas);
        $this->db->where('kjm.id_hari', $dayId);
        $this->db->order_by('kjm.jam_ke', 'ASC');

        return $this->db->get()->result();
    }

    /**
     * Recent CBT results for the selected child (for Dashboard preview).
     */
    public function getRecentCbtResults($idSiswa, $limit = 5)
    {
        $idSiswa = (int)$idSiswa;
        if ($idSiswa <= 0 || !$this->db->table_exists('cbt_nilai')) {
            return [];
        }

        $this->db->select('cn.id_nilai, cn.pg_nilai, cn.kompleks_nilai, cn.jodohkan_nilai, cn.isian_nilai, cn.essai_nilai, cn.dikoreksi, cn.id_jadwal, cj.tgl_mulai, cj.hasil_tampil, mm.nama_mapel, cj_jenis.nama_jenis');
        $this->db->from('cbt_nilai cn');
        $this->db->join('cbt_jadwal cj', 'cj.id_jadwal = cn.id_jadwal', 'left');
        $this->db->join('cbt_bank_soal cbs', 'cbs.id_bank = cj.id_bank', 'left');
        $this->db->join('master_mapel mm', 'mm.id_mapel = cbs.bank_mapel_id', 'left');
        $this->db->join('cbt_jenis cj_jenis', 'cj_jenis.id_jenis = cj.id_jenis', 'left');
        $this->db->where('cn.id_siswa', $idSiswa);
        $this->db->order_by('cn.id_nilai', 'DESC');
        $this->db->limit((int)$limit);

        return $this->db->get()->result();
    }

    /**
     * Full Materi & Tugas list for the selected child's class, joined with student's log_materi progress.
     */
    public function getChildMateriTugas($idSiswa, $idKelas, $idTp, $idSmt, $jenis = null)
    {
        $idSiswa = (int)$idSiswa;
        $idKelas = (int)$idKelas;
        if ($idSiswa <= 0 || $idKelas <= 0 || !$this->db->table_exists('kelas_jadwal_materi')) {
            return [];
        }

        $this->db->select('kjm.id_kjm, kjm.jadwal_materi, kjm.jenis, km.judul_materi, km.kode_materi, mm.nama_mapel, mg.nama_guru, lm.log_time, lm.finish_time, lm.nilai, lm.catatan');
        $this->db->from('kelas_jadwal_materi kjm');
        $this->db->join('kelas_materi km', 'km.id_materi = kjm.id_materi', 'left');
        $this->db->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left');
        $this->db->join('master_guru mg', 'mg.id_guru = km.id_guru', 'left');
        $this->db->join('log_materi lm', 'lm.id_materi = kjm.id_kjm AND lm.id_siswa = ' . $idSiswa, 'left');
        $this->db->where('kjm.id_tp', (int)$idTp);
        $this->db->where('kjm.id_smt', (int)$idSmt);
        $this->db->where('kjm.id_kelas', $idKelas);
        if ($jenis !== null) {
            $this->db->where('kjm.jenis', (string)$jenis);
        }
        $this->db->order_by('kjm.jadwal_materi', 'DESC');
        $this->db->order_by('kjm.id_kjm', 'DESC');
        $this->db->limit(100);

        return $this->db->get()->result();
    }

    /**
     * Attendance & learning activity timeline from log_materi.
     */
    public function getChildAttendanceLogs($idSiswa, $limit = 60)
    {
        $idSiswa = (int)$idSiswa;
        if ($idSiswa <= 0 || !$this->db->table_exists('log_materi')) {
            return [];
        }

        $this->db->select('lm.id_log, lm.log_time, lm.finish_time, lm.jam_ke, lm.log_type, lm.log_desc, lm.nilai, mm.nama_mapel');
        $this->db->from('log_materi lm');
        $this->db->join('master_mapel mm', 'mm.id_mapel = lm.id_mapel', 'left');
        $this->db->where('lm.id_siswa', $idSiswa);
        $this->db->order_by('lm.log_time', 'DESC');
        $this->db->limit((int)$limit);

        return $this->db->get()->result();
    }

    /**
     * Upcoming / active CBT exam schedules for the active TP/SMT filtered for child's class.
     */
    public function getChildUpcomingExams($idKelas, $idTp, $idSmt)
    {
        $idKelas = (int)$idKelas;
        if ($idKelas <= 0 || !$this->db->table_exists('cbt_jadwal')) {
            return [];
        }

        $this->db->select('cj.id_jadwal, cj.tgl_mulai, cj.tgl_selesai, cj.durasi_ujian, cj.status, cbs.bank_kode, cbs.bank_kelas, mm.nama_mapel, cj_jenis.nama_jenis');
        $this->db->from('cbt_jadwal cj');
        $this->db->join('cbt_bank_soal cbs', 'cbs.id_bank = cj.id_bank', 'left');
        $this->db->join('master_mapel mm', 'mm.id_mapel = cbs.bank_mapel_id', 'left');
        $this->db->join('cbt_jenis cj_jenis', 'cj_jenis.id_jenis = cj.id_jenis', 'left');
        $this->db->where('cj.id_tp', (int)$idTp);
        $this->db->where('cj.id_smt', (int)$idSmt);
        $this->db->where('cj.status', '1');
        $this->db->order_by('cj.tgl_mulai', 'DESC');
        $this->db->limit(50);

        $rows = $this->db->get()->result();
        $filtered = [];
        foreach ($rows as $r) {
            $raw = (string)($r->bank_kelas ?? '');
            if ($raw === '') {
                $filtered[] = $r;
                continue;
            }
            $arr = @unserialize($raw);
            if (!is_array($arr)) {
                $arr = json_decode($raw, true);
            }
            if (is_array($arr)) {
                foreach ($arr as $item) {
                    $kid = is_array($item) ? (int)($item['kelas_id'] ?? 0) : (int)$item;
                    if ($kid === $idKelas) {
                        $filtered[] = $r;
                        break;
                    }
                }
            } else {
                $filtered[] = $r;
            }
        }

        return $filtered;
    }

    /**
     * Rapor scores (PTS and Nilai Akhir) for the selected child in active TP/SMT.
     */
    public function getChildRaporScores($idSiswa, $idTp, $idSmt)
    {
        $idSiswa = (int)$idSiswa;
        $out = ['pts' => [], 'akhir' => []];
        if ($idSiswa <= 0) {
            return $out;
        }

        if ($this->db->table_exists('rapor_nilai_pts')) {
            $out['pts'] = $this->db->select('rp.nilai, rp.predikat, mm.nama_mapel')
                ->from('rapor_nilai_pts rp')
                ->join('master_mapel mm', 'mm.id_mapel = rp.id_mapel', 'left')
                ->where('rp.id_siswa', $idSiswa)
                ->where('rp.id_tp', (int)$idTp)
                ->where('rp.id_smt', (int)$idSmt)
                ->order_by('mm.nama_mapel', 'ASC')
                ->get()
                ->result();
        }

        if ($this->db->table_exists('rapor_nilai_akhir')) {
            $out['akhir'] = $this->db->select('ra.nilai, ra.akhir, ra.predikat, mm.nama_mapel')
                ->from('rapor_nilai_akhir ra')
                ->join('master_mapel mm', 'mm.id_mapel = ra.id_mapel', 'left')
                ->where('ra.id_siswa', $idSiswa)
                ->where('ra.id_tp', (int)$idTp)
                ->where('ra.id_smt', (int)$idSmt)
                ->order_by('mm.nama_mapel', 'ASC')
                ->get()
                ->result();
        }

        return $out;
    }

    /**
     * Recent school announcements from `post` table.
     */
    public function getRecentAnnouncements($limit = 5)
    {
        if (!$this->db->table_exists('post')) {
            return [];
        }

        $this->db->select('p.id_post, p.text, p.tanggal, u.first_name, u.last_name');
        $this->db->from('post p');
        $this->db->join('users u', 'u.id = p.dari', 'left');
        $this->db->order_by('p.id_post', 'DESC');
        $this->db->limit((int)$limit);

        return $this->db->get()->result();
    }

    /**
     * Find all students in master_siswa whose nohp_ayah / nohp_ibu / nohp_wali matches the normalized phone.
     */
    public function findStudentsByParentPhone($phone)
    {
        $norm = $this->normalizePhone($phone);
        if (strlen($norm) < 9) {
            return [];
        }

        $rows = $this->db->select('id_siswa, nis, nisn, nama, tanggal_lahir, nama_ayah, nohp_ayah, nama_ibu, nohp_ibu, nama_wali, nohp_wali')
            ->from('master_siswa')
            ->where("(nohp_ayah != '' OR nohp_ibu != '' OR nohp_wali != '')", null, false)
            ->get()
            ->result();

        $matches = [];
        foreach ($rows as $s) {
            $rel = null;
            $parentName = '';
            if ($this->normalizePhone($s->nohp_ayah) === $norm) {
                $rel = 'ayah';
                $parentName = trim((string)$s->nama_ayah);
            } elseif ($this->normalizePhone($s->nohp_ibu) === $norm) {
                $rel = 'ibu';
                $parentName = trim((string)$s->nama_ibu);
            } elseif ($this->normalizePhone($s->nohp_wali) === $norm) {
                $rel = 'wali';
                $parentName = trim((string)$s->nama_wali);
            }

            if ($rel !== null) {
                $s->matched_hubungan = $rel;
                $s->matched_parent_name = $parentName;
                $matches[] = $s;
            }
        }

        return $matches;
    }

    public function linkParentToStudent($userId, $idSiswa, $hubungan = 'wali', $isPrimary = 0)
    {
        $userId  = (int)$userId;
        $idSiswa = (int)$idSiswa;
        if (!in_array($hubungan, ['ayah', 'ibu', 'wali'], true)) {
            $hubungan = 'wali';
        }

        $exists = $this->db->get_where('parent_siswa', [
            'user_id'  => $userId,
            'id_siswa' => $idSiswa,
        ])->row();

        if ($exists) {
            $this->db->where('id', $exists->id)->update('parent_siswa', [
                'hubungan'   => $hubungan,
                'is_primary' => (int)$isPrimary,
            ]);
            return true;
        }

        return (bool)$this->db->insert('parent_siswa', [
            'user_id'    => $userId,
            'id_siswa'   => $idSiswa,
            'hubungan'   => $hubungan,
            'is_primary' => (int)$isPrimary,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function unlinkParentStudent($userId, $idSiswa)
    {
        return (bool)$this->db->delete('parent_siswa', [
            'user_id'  => (int)$userId,
            'id_siswa' => (int)$idSiswa,
        ]);
    }

    /**
     * Admin listing: all parent accounts + their linked children.
     */
    public function getAllParentsWithChildren()
    {
        $groupId = $this->getOrangtuaGroupId();

        $this->db->select('u.id, u.username, u.first_name, u.last_name, u.phone, u.email, u.active, u.last_login');
        $this->db->from('users u');
        $this->db->join('users_groups ug', 'ug.user_id = u.id', 'inner');
        $this->db->where('ug.group_id', $groupId);
        $this->db->order_by('u.id', 'DESC');
        $parents = $this->db->get()->result();

        if (empty($parents)) {
            return [];
        }

        $userIds = array_map(function ($p) { return (int)$p->id; }, $parents);
        $this->db->select('ps.user_id, ps.id_siswa, ps.hubungan, ms.nama, ms.nis');
        $this->db->from('parent_siswa ps');
        $this->db->join('master_siswa ms', 'ms.id_siswa = ps.id_siswa', 'inner');
        $this->db->where_in('ps.user_id', $userIds);
        $links = $this->db->get()->result();

        $byUser = [];
        foreach ($links as $l) {
            $byUser[(int)$l->user_id][] = $l;
        }

        foreach ($parents as $p) {
            $p->children = $byUser[(int)$p->id] ?? [];
        }

        return $parents;
    }

    public function getAllStudentsSimple()
    {
        return $this->db->select('id_siswa, nis, nisn, nama, nohp_ayah, nohp_ibu, nohp_wali')
            ->from('master_siswa')
            ->order_by('nama', 'ASC')
            ->get()
            ->result();
    }
}
