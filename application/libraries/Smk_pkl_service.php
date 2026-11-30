<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

/** SMK/MAK industry internship placement and grading. */
class Smk_pkl_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Portal_security', null, 'portal_security');
        $this->ensureSchema();
    }

    protected function ensureSchema(): void
    {
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `smk_pkl_placement` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_siswa` INT NOT NULL,
            `id_tp` INT NOT NULL,
            `id_smt` INT NOT NULL,
            `id_kelas` INT NULL,
            `perusahaan` VARCHAR(150) NOT NULL,
            `lokasi` VARCHAR(255) NULL,
            `bidang` VARCHAR(100) NULL,
            `pembimbing_sekolah` VARCHAR(100) NULL,
            `pembimbing_industri` VARCHAR(100) NULL,
            `tanggal_mulai` DATE NULL,
            `tanggal_selesai` DATE NULL,
            `status` ENUM('direncanakan','berlangsung','selesai','dibatalkan') NOT NULL DEFAULT 'direncanakan',
            `catatan` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_pkl_siswa_period` (`id_siswa`,`id_tp`,`id_smt`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `smk_pkl_grade` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `placement_id` INT NOT NULL,
            `aspek` VARCHAR(80) NOT NULL,
            `nilai` DECIMAL(5,2) NOT NULL DEFAULT 0,
            `deskripsi` TEXT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_pkl_grade` (`placement_id`,`aspek`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function period(): array
    {
        $tp = $this->ci->dashboard->getTahunActive();
        $smt = $this->ci->dashboard->getSemesterActive();
        return ['id_tp' => $tp ? (int)$tp->id_tp : 0, 'id_smt' => $smt ? (int)$smt->id_smt : 0];
    }

    public function overview(): array
    {
        $p = $this->period();
        $rows = $this->ci->db->select('p.*, s.nama, s.nis, k.nama_kelas')
            ->from('smk_pkl_placement p')->join('master_siswa s', 's.id_siswa = p.id_siswa', 'inner')
            ->join('master_kelas k', 'k.id_kelas = p.id_kelas', 'left')
            ->where('p.id_tp', $p['id_tp'])->where('p.id_smt', $p['id_smt'])->order_by('s.nama')->get()->result();
        foreach ($rows as &$row) {
            $row->grades = $this->ci->db->where('placement_id', (int)$row->id)->order_by('aspek')->get('smk_pkl_grade')->result();
            $row->rata_rata = count($row->grades) ? round(array_sum(array_map(static function ($grade) { return (float)$grade->nilai; }, $row->grades)) / count($row->grades), 2) : null;
        }
        unset($row);
        return ['items' => $rows, 'period' => $p];
    }

    public function save($user, array $input): object
    {
        $p = $this->period();
        $id = (int)($input['id'] ?? 0);
        $studentId = (int)($input['id_siswa'] ?? 0);
        $student = $this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if (!$student) throw new Portal_exception('Siswa tidak ditemukan.');
        $placement = $this->ci->db->select('ks.id_kelas')->from('kelas_siswa ks')
            ->where('ks.id_siswa', $studentId)->where('ks.id_tp', $p['id_tp'])->where('ks.id_smt', $p['id_smt'])->get()->row();
        $perusahaan = $this->ci->portal_security->text($input['perusahaan'] ?? '', 'Nama perusahaan / DU/DI', 150);
        $status = (string)($input['status'] ?? 'direncanakan');
        if (!in_array($status, ['direncanakan', 'berlangsung', 'selesai', 'dibatalkan'], true)) throw new Portal_exception('Status PKL tidak valid.');
        $payload = [
            'id_siswa' => $studentId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_kelas' => (int)($placement->id_kelas ?? 0),
            'perusahaan' => $perusahaan, 'lokasi' => $this->ci->portal_security->optionalText($input['lokasi'] ?? '', 255),
            'bidang' => $this->ci->portal_security->optionalText($input['bidang'] ?? '', 100),
            'pembimbing_sekolah' => $this->ci->portal_security->optionalText($input['pembimbing_sekolah'] ?? '', 100),
            'pembimbing_industri' => $this->ci->portal_security->optionalText($input['pembimbing_industri'] ?? '', 100),
            'tanggal_mulai' => $this->ci->portal_security->dateValue($input['tanggal_mulai'] ?? '', 'Tanggal mulai', false) ?: null,
            'tanggal_selesai' => $this->ci->portal_security->dateValue($input['tanggal_selesai'] ?? '', 'Tanggal selesai', false) ?: null,
            'status' => $status, 'catatan' => $this->ci->portal_security->optionalText($input['catatan'] ?? '', 5000),
        ];
        $grades = [];
        foreach ((array)($input['grades'] ?? []) as $grade) {
            $aspek = $this->ci->portal_security->text($grade['aspek'] ?? '', 'Aspek penilaian', 80);
            $nilai = (float)($grade['nilai'] ?? 0);
            if ($nilai < 0 || $nilai > 100) throw new Portal_exception('Nilai PKL harus 0-100.');
            $grades[] = ['aspek' => $aspek, 'nilai' => $nilai, 'deskripsi' => $this->ci->portal_security->optionalText($grade['deskripsi'] ?? '', 5000)];
        }
        $this->ci->db->trans_begin();
        if ($id > 0) {
            $existing = $this->ci->db->get_where('smk_pkl_placement', ['id' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
            if (!$existing) { $this->ci->db->trans_rollback(); throw new Portal_exception('Data PKL tidak ditemukan.', 404, 'NOT_FOUND'); }
            $this->ci->db->where('id', $id)->update('smk_pkl_placement', $payload);
        } else { $this->ci->db->insert('smk_pkl_placement', $payload); $id = (int)$this->ci->db->insert_id(); }
        foreach ($grades as $grade) {
            $grade['placement_id'] = $id;
            $this->ci->db->replace('smk_pkl_grade', $grade);
        }
        if ($this->ci->db->trans_status() === false) { $this->ci->db->trans_rollback(); throw new Portal_exception('Data PKL gagal disimpan.', 500, 'SAVE_FAILED'); }
        $this->ci->db->trans_commit();
        return $this->detail($id);
    }

    public function detail(int $id): object
    {
        $row = $this->ci->db->select('p.*, s.nama, s.nis, k.nama_kelas')->from('smk_pkl_placement p')
            ->join('master_siswa s', 's.id_siswa = p.id_siswa', 'inner')->join('master_kelas k', 'k.id_kelas = p.id_kelas', 'left')
            ->where('p.id', $id)->get()->row();
        if (!$row) throw new Portal_exception('Data PKL tidak ditemukan.', 404, 'NOT_FOUND');
        $row->grades = $this->ci->db->where('placement_id', $id)->order_by('aspek')->get('smk_pkl_grade')->result();
        return $row;
    }

    public function delete(int $id): array
    {
        $this->ci->db->trans_begin();
        $this->ci->db->where('placement_id', $id)->delete('smk_pkl_grade');
        $this->ci->db->delete('smk_pkl_placement', ['id' => $id]);
        if ($this->ci->db->trans_status() === false) { $this->ci->db->trans_rollback(); throw new Portal_exception('Data PKL gagal dihapus.', 500, 'DELETE_FAILED'); }
        $this->ci->db->trans_commit();
        return ['deleted' => true];
    }
}
