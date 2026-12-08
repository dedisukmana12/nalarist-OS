<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard_model — Clean, rewritten compatibility model replacing the legacy obfuscated version.
 *
 * Delegates academic period queries to Periode_akademik_model and school/user profile queries
 * to Sekolah_profile_model, while preserving all 30 legacy public method signatures with clear
 * SQL queries and explicit JOINs for backward compatibility with legacy controllers.
 */
class Dashboard_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->model('Sekolah_profile_model', 'sekolah_profile');
    }

    /* ==================== School Settings & Running Text ==================== */

    public function getSetting()
    {
        return $this->sekolah_profile->getSetting();
    }

    public function getRunningText()
    {
        if (!$this->db->table_exists('running_text')) return [];
        return $this->db->order_by('id_text', 'ASC')->get('running_text')->result();
    }

    /* ==================== Generic Table Helpers ==================== */

    public function total($table, $where = null)
    {
        if ($where !== null) {
            $this->db->where($where);
        }
        return (int)$this->db->count_all_results($table);
    }

    public function hapus($table, $data, $pk)
    {
        $this->db->where_in($pk, (array)$data);
        return $this->db->delete($table);
    }

    public function get_where($table, $pk, $id, $join = null, $order = null)
    {
        $this->db->select('*')->from($table);
        if (is_array($join)) {
            foreach ($join as $joinTable => $condition) {
                $this->db->join($joinTable, $condition, 'left');
            }
        }
        if (is_array($order)) {
            foreach ($order as $col => $dir) {
                $this->db->order_by($col, $dir);
            }
        } elseif (is_string($order) && $order !== '') {
            $this->db->order_by($order);
        }
        return $this->db->where($pk, $id)->get();
    }

    public function create($table, $data)
    {
        return $this->db->insert($table, $data);
    }

    public function update($table, $data, $pk, $id = null, $batch = false)
    {
        if ($batch) {
            return $this->db->update_batch($table, $data, $pk);
        }
        return $this->db->update($table, $data, [$pk => $id]);
    }

    /* ==================== Admin, Guru & Siswa Profiles ==================== */

    public function getProfileAdmin($id_user)
    {
        return $this->sekolah_profile->getProfileAdmin((int)$id_user);
    }

    public function getDataGuruByUserId($id_user, $id_tp, $id_smt)
    {
        return $this->sekolah_profile->getDataGuruByUserId((int)$id_user, (int)$id_tp, (int)$id_smt);
    }

    public function getDataGuruById($id_guru, $id_tp, $id_smt)
    {
        return $this->sekolah_profile->getDataGuruById((int)$id_guru, (int)$id_tp, (int)$id_smt);
    }

    public function getListGuruByUserId($id_tp, $id_smt)
    {
        return $this->sekolah_profile->getListGuruByUserId((int)$id_tp, (int)$id_smt);
    }

    public function getDetailGuruByUserId($id_user, $id_tp, $id_smt)
    {
        return $this->sekolah_profile->getDataGuruByUserId((int)$id_user, (int)$id_tp, (int)$id_smt);
    }

    public function getDataSiswa($username, $id_tp, $id_smt)
    {
        return $this->sekolah_profile->getDataSiswa((string)$username, (int)$id_tp, (int)$id_smt);
    }

    /* ==================== Academic Period (TP & Semester) ==================== */

    public function getDataTahun()
    {
        $this->load->library('datatables');
        $this->datatables->select('id_tp, tahun, active');
        $this->datatables->from('master_tp');
        return $this->datatables->generate();
    }

    public function getTahun()
    {
        return $this->periode_akademik->getAllTahun();
    }

    public function getTahunById($id)
    {
        return $this->periode_akademik->getTahunById((int)$id);
    }

    public function getTahunByTahun($tahun)
    {
        return $this->periode_akademik->getTahunByTahun((string)$tahun);
    }

    public function getTahunActive()
    {
        return $this->periode_akademik->getTahunActive();
    }

    public function getSemester()
    {
        return $this->periode_akademik->getAllSemester();
    }

    public function getSemesterById($id)
    {
        return $this->periode_akademik->getSemesterById((int)$id);
    }

    public function getSemesterByNama($nama_smt)
    {
        return $this->periode_akademik->getSemesterByNama((string)$nama_smt);
    }

    public function getSemesterActive()
    {
        return $this->periode_akademik->getSemesterActive();
    }

    /* ==================== Dashboard Counters & Aggregates ==================== */

    public function totalWaliKelas($id_tp, $id_smt)
    {
        return (int)$this->db->where([
            'id_jabatan' => 4,
            'id_tp' => (int)$id_tp,
            'id_smt' => (int)$id_smt,
        ])->count_all_results('jabatan_guru');
    }

    public function totalSiswaKelas($id_kelas, $id_tp, $id_smt)
    {
        return (int)$this->db->where([
            'id_kelas' => (int)$id_kelas,
            'id_tp' => (int)$id_tp,
            'id_smt' => (int)$id_smt,
        ])->count_all_results('kelas_siswa');
    }

    public function totalPengawas()
    {
        if (!$this->db->table_exists('cbt_pengawas')) return 0;
        $p = $this->periode_akademik->getPeriodeAktif();
        if ($p['id_tp'] > 0 && $p['id_smt'] > 0) {
            return (int)$this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('cbt_pengawas');
        }
        return (int)$this->db->count_all('cbt_pengawas');
    }

    public function totalJadwal()
    {
        if (!$this->db->table_exists('cbt_jadwal')) return 0;
        $p = $this->periode_akademik->getPeriodeAktif();
        if ($p['id_tp'] > 0 && $p['id_smt'] > 0) {
            return (int)$this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('cbt_jadwal');
        }
        return (int)$this->db->count_all('cbt_jadwal');
    }

    /* ==================== Classes, Announcements & Schedules ==================== */

    public function getKelasByMapel($id_mapel = null)
    {
        $p = $this->periode_akademik->getPeriodeAktif();
        $this->db->select('mk.id_kelas, mk.nama_kelas, mk.kode_kelas, mk.level_id')
            ->from('master_kelas mk')
            ->where(['mk.id_tp' => $p['id_tp'], 'mk.id_smt' => $p['id_smt']]);
        if ($id_mapel !== null && (int)$id_mapel > 0 && $this->db->table_exists('kelas_jadwal_mapel')) {
            $this->db->join(
                'kelas_jadwal_mapel kjm',
                'kjm.id_kelas = mk.id_kelas AND kjm.id_tp = mk.id_tp AND kjm.id_smt = mk.id_smt',
                'inner'
            )->where('kjm.id_mapel', (int)$id_mapel)->group_by('mk.id_kelas');
        }
        return $this->db->order_by('mk.level_id', 'ASC')->order_by('mk.nama_kelas', 'ASC')->get()->result();
    }

    public function loadPengumuman($id_for)
    {
        if (!$this->db->table_exists('post')) return [];
        $this->db->select('p.*, mg.nama_guru, mg.foto')
            ->from('post p')
            ->join('master_guru mg', 'mg.id_guru = p.dari', 'left');
        if ($id_for !== null && $id_for !== '') {
            $this->db->group_start()
                ->where('p.kepada', (string)$id_for)
                ->or_where('p.kepada', 'semua')
                ->or_where('p.kepada', '0')
                ->group_end();
        }
        return $this->db->order_by('p.tanggal', 'DESC')->limit(20)->get()->result();
    }

    public function loadJadwalHariIni($id_tp, $id_smt, $id_kelas = null, $id_hari = null)
    {
        if (!$this->db->table_exists('kelas_jadwal_mapel')) return [];
        $this->db->select('kjm.*, mm.nama_mapel, mm.kode, mk.nama_kelas')
            ->from('kelas_jadwal_mapel kjm')
            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
            ->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'left')
            ->where(['kjm.id_tp' => (int)$id_tp, 'kjm.id_smt' => (int)$id_smt]);
        if ($id_kelas !== null) $this->db->where('kjm.id_kelas', (int)$id_kelas);
        if ($id_hari !== null) $this->db->where('kjm.id_hari', (int)$id_hari);
        return $this->db->order_by('kjm.jam_ke', 'ASC')->get()->result();
    }

    public function getJadwalKbm($id_tp, $id_smt, $id_kelas = null)
    {
        if (!$this->db->table_exists('kelas_jadwal_kbm')) return null;
        $this->db->where(['id_tp' => (int)$id_tp, 'id_smt' => (int)$id_smt]);
        if ($id_kelas !== null) {
            return $this->db->where('id_kelas', (int)$id_kelas)->get('kelas_jadwal_kbm')->row();
        }
        return $this->db->get('kelas_jadwal_kbm')->result();
    }
}
