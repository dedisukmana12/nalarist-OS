<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sekolah_profile_model — Clean, standalone model replacing legacy obfuscated Dashboard_model
 * for school settings (`setting`), admin profile (`users_profile`), and teacher profile + active assignment
 * (`master_guru` + `jabatan_guru`).
 */
class Sekolah_profile_model extends CI_Model
{
    protected $cachedSetting = false;

    public function clearCache(): void
    {
        $this->cachedSetting = false;
    }

    public function getSetting()
    {
        if ($this->cachedSetting === false) {
            $this->cachedSetting = $this->db->table_exists('setting')
                ? $this->db->get_where('setting', ['id_setting' => 1])->row()
                : null;
        }
        return $this->cachedSetting;
    }

    public function getProfileAdmin(int $userId)
    {
        if ($userId <= 0 || !$this->db->table_exists('users_profile')) return null;
        return $this->db->get_where('users_profile', ['id_user' => $userId])->row();
    }

    public function getDataGuruByUserId(int $userId, int $idTp = 0, int $idSmt = 0)
    {
        if ($userId <= 0 || !$this->db->table_exists('master_guru')) return null;

        $this->db->select('mg.*, jg.id_jabatan_guru, jg.id_jabatan, jg.id_kelas, jg.mapel_kelas, jg.ekstra_kelas, mk.nama_kelas')
            ->from('master_guru mg');

        if ($this->db->table_exists('jabatan_guru') && $idTp > 0 && $idSmt > 0) {
            $this->db->join(
                'jabatan_guru jg',
                'jg.id_guru = mg.id_guru AND jg.id_tp = ' . (int)$idTp . ' AND jg.id_smt = ' . (int)$idSmt,
                'left'
            );
            $this->db->join('master_kelas mk', 'mk.id_kelas = jg.id_kelas', 'left');
        } else {
            $this->db->select('NULL AS id_jabatan_guru, NULL AS id_jabatan, NULL AS id_kelas, NULL AS mapel_kelas, NULL AS ekstra_kelas, NULL AS nama_kelas', false);
        }

        if ($this->db->table_exists('level_guru') && $this->db->table_exists('jabatan_guru') && $idTp > 0 && $idSmt > 0) {
            $this->db->select('lg.level');
            $this->db->join('level_guru lg', 'lg.id_level = jg.id_jabatan', 'left');
        }

        $rows = $this->db->where('mg.id_user', $userId)->get()->result();
        if (!$rows) return null;

        // If guru holds multiple assignments in the active period, return the highest-authority one
        // (1=Kepsek, 2=Waka, 3=BK, 4=Wali Kelas, 6=Ka TU, 5=Guru Mapel)
        $priority = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 6 => 4, 5 => 5];
        $best = $rows[0];
        foreach ($rows as $row) {
            $rank = $priority[(int)($row->id_jabatan ?? 0)] ?? 99;
            $bestRank = $priority[(int)($best->id_jabatan ?? 0)] ?? 99;
            if ($rank < $bestRank) $best = $row;
        }
        return $best;
    }

    public function getDataGuruById(int $idGuru, int $idTp = 0, int $idSmt = 0)
    {
        if ($idGuru <= 0 || !$this->db->table_exists('master_guru')) return null;

        $this->db->select('mg.*, jg.id_jabatan_guru, jg.id_jabatan, jg.id_kelas, jg.mapel_kelas, jg.ekstra_kelas, mk.nama_kelas')
            ->from('master_guru mg');

        if ($this->db->table_exists('jabatan_guru') && $idTp > 0 && $idSmt > 0) {
            $this->db->join(
                'jabatan_guru jg',
                'jg.id_guru = mg.id_guru AND jg.id_tp = ' . (int)$idTp . ' AND jg.id_smt = ' . (int)$idSmt,
                'left'
            );
            $this->db->join('master_kelas mk', 'mk.id_kelas = jg.id_kelas', 'left');
            if ($this->db->table_exists('level_guru')) {
                $this->db->select('lg.level');
                $this->db->join('level_guru lg', 'lg.id_level = jg.id_jabatan', 'left');
            }
        }

        return $this->db->where('mg.id_guru', $idGuru)->limit(1)->get()->row();
    }

    public function getListGuruByUserId(int $idTp, int $idSmt): array
    {
        if (!$this->db->table_exists('master_guru')) return [];
        $this->db->select('mg.*, jg.id_jabatan_guru, jg.id_jabatan, jg.id_kelas, jg.mapel_kelas, jg.ekstra_kelas, mk.nama_kelas, lg.level')
            ->from('master_guru mg')
            ->join('jabatan_guru jg', 'jg.id_guru = mg.id_guru AND jg.id_tp = ' . (int)$idTp . ' AND jg.id_smt = ' . (int)$idSmt, 'left')
            ->join('level_guru lg', 'lg.id_level = jg.id_jabatan', 'left')
            ->join('master_kelas mk', 'mk.id_kelas = jg.id_kelas', 'left');
        $rows = $this->db->get()->result();
        $indexed = [];
        foreach ($rows as $row) {
            if (!empty($row->id_user) && !isset($indexed[$row->id_user])) {
                $indexed[$row->id_user] = $row;
            }
        }
        return $indexed;
    }

    public function getDataSiswa(string $username, int $idTp, int $idSmt)
    {
        $username = trim($username);
        if ($username === '' || !$this->db->table_exists('master_siswa')) return null;

        return $this->db->select('ms.*, ks.id_kelas_siswa, ks.id_kelas, ks.id_tp, ks.id_smt, mk.nama_kelas, mk.kode_kelas, mk.level_id, mk.jurusan_id, mj.nama_jurusan, mj.kode_jurusan, bi.status AS status_siswa')
            ->from('master_siswa ms')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)$idTp . ' AND ks.id_smt = ' . (int)$idSmt, 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('master_jurusan mj', 'mj.id_jurusan = mk.jurusan_id', 'left')
            ->join('buku_induk bi', 'bi.id_siswa = ms.id_siswa', 'left')
            ->where('ms.username', $username)
            ->limit(1)
            ->get()->row();
    }
}
