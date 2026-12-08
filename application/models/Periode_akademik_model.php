<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Periode_akademik_model — Clean, standalone model for Tahun Pelajaran (master_tp)
 * and Semester (master_smt), replacing legacy obfuscated Dashboard_model period calls.
 *
 * Includes per-request memoization and transactional active-period switching.
 */
class Periode_akademik_model extends CI_Model
{
    protected $cachedTp = false;
    protected $cachedSmt = false;

    public function clearCache(): void
    {
        $this->cachedTp = false;
        $this->cachedSmt = false;
    }

    public function getTahunActive()
    {
        if ($this->cachedTp === false) {
            $this->cachedTp = $this->db->table_exists('master_tp')
                ? $this->db->where('active', 1)->order_by('id_tp', 'DESC')->limit(1)->get('master_tp')->row()
                : null;
        }
        return $this->cachedTp;
    }

    public function getSemesterActive()
    {
        if ($this->cachedSmt === false) {
            $this->cachedSmt = $this->db->table_exists('master_smt')
                ? $this->db->where('active', 1)->order_by('id_smt', 'DESC')->limit(1)->get('master_smt')->row()
                : null;
        }
        return $this->cachedSmt;
    }

    public function getPeriodeAktif(): array
    {
        $tp = $this->getTahunActive();
        $smt = $this->getSemesterActive();
        return [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'tahun' => $tp ? (string)$tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? (string)($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    public function getAllTahun(): array
    {
        if (!$this->db->table_exists('master_tp')) return [];
        return $this->db->order_by('tahun', 'DESC')->get('master_tp')->result();
    }

    public function getAllSemester(): array
    {
        if (!$this->db->table_exists('master_smt')) return [];
        return $this->db->order_by('id_smt', 'ASC')->get('master_smt')->result();
    }

    public function getTahunById(int $id)
    {
        if ($id <= 0 || !$this->db->table_exists('master_tp')) return null;
        return $this->db->get_where('master_tp', ['id_tp' => $id])->row();
    }

    public function getTahunByTahun(string $tahun)
    {
        $tahun = trim($tahun);
        if ($tahun === '' || !$this->db->table_exists('master_tp')) return null;
        return $this->db->get_where('master_tp', ['tahun' => $tahun])->row();
    }

    public function getSemesterById(int $id)
    {
        if ($id <= 0 || !$this->db->table_exists('master_smt')) return null;
        return $this->db->get_where('master_smt', ['id_smt' => $id])->row();
    }

    public function getSemesterByNama(string $nama)
    {
        $nama = trim($nama);
        if ($nama === '' || !$this->db->table_exists('master_smt')) return null;
        return $this->db->group_start()
            ->where('nama_smt', $nama)
            ->or_where('smt', $nama)
            ->group_end()
            ->limit(1)->get('master_smt')->row();
    }

    public function setTahunActive(int $idTp): bool
    {
        if ($idTp <= 0 || !$this->db->where('id_tp', $idTp)->count_all_results('master_tp')) return false;
        $this->db->trans_begin();
        $this->db->update('master_tp', ['active' => 0]);
        $this->db->where('id_tp', $idTp)->update('master_tp', ['active' => 1]);
        $activeRow = $this->db->get_where('master_tp', ['id_tp' => $idTp])->row();
        if (!$activeRow || (int)$activeRow->active !== 1 || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        $this->db->trans_commit();
        $this->clearCache();
        return true;
    }

    public function setSemesterActive(int $idSmt): bool
    {
        if ($idSmt <= 0 || !$this->db->where('id_smt', $idSmt)->count_all_results('master_smt')) return false;
        $this->db->trans_begin();
        $this->db->update('master_smt', ['active' => 0]);
        $this->db->where('id_smt', $idSmt)->update('master_smt', ['active' => 1]);
        $activeRow = $this->db->get_where('master_smt', ['id_smt' => $idSmt])->row();
        if (!$activeRow || (int)$activeRow->active !== 1 || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        $this->db->trans_commit();
        $this->clearCache();
        return true;
    }
}
