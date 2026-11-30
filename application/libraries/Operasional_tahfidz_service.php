<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';
require_once __DIR__ . '/Operasional_authorization.php';

/** Tahfidz/tahsin records and daily character habituation. */
class Operasional_tahfidz_service
{
    protected $ci;
    protected $auth;
    public function __construct() { $this->ci =& get_instance(); $this->auth = $this->ci->operasional_auth; $this->ci->load->model('Tahfidz_model', 'thf'); }

    public function overview($user, int $classId = 0, string $tanggal = ''): array
    {
        $this->auth->assertTahfidz($user); $period = $this->auth->period(); $tanggal = $tanggal !== '' ? $tanggal : date('Y-m-d');
        $allowed = $this->auth->tahfidzClassIds($user);
        if (!$this->auth->manager($user) && $classId > 0) $this->auth->assertClass($user, $classId, $allowed);
        $classQuery = $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']]);
        if (!$this->auth->manager($user)) { if (!$allowed) return ['stats' => ['total_setoran' => 0, 'total_mumtaz' => 0, 'santri_aktif' => 0, 'pemb_hari_ini' => 0], 'setoran_list' => [], 'pembiasaan_list' => [], 'kelas_list' => [], 'siswa_list' => []]; $classQuery->where_in('id_kelas', $allowed); }
        if ($classId > 0) $classQuery->where('id_kelas', $classId);
        $classList = $classQuery->order_by('nama_kelas')->get('master_kelas')->result();
        $this->ci->db->reset_query();
        $setoranQuery = $this->ci->db->select('t.*,s.nama AS nama_siswa,s.nis,g.nama_guru AS nama_penguji')->from('thf_setoran t')
            ->join('master_siswa s', 's.id_siswa=t.id_siswa', 'left')->join('master_guru g', 'g.id_guru=t.id_guru_penguji', 'left')
            ->where(['t.id_tp' => $period['id_tp'], 't.id_smt' => $period['id_smt']]);
        $needsClassJoin = !$this->auth->manager($user) || $classId > 0;
        if ($needsClassJoin) $setoranQuery->join('kelas_siswa ks', 'ks.id_siswa=t.id_siswa AND ks.id_tp=t.id_tp AND ks.id_smt=t.id_smt', 'inner');
        if (!$this->auth->manager($user)) $setoranQuery->where_in('ks.id_kelas', $allowed);
        if ($classId > 0) $setoranQuery->where('ks.id_kelas', $classId);
        $setoran = $setoranQuery->order_by('t.tanggal', 'DESC')->order_by('t.id', 'DESC')->limit(200)->get()->result();
        $this->ci->db->reset_query();
        $pembQuery = $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'tanggal' => $tanggal]);
        if (!$this->auth->manager($user)) $pembQuery->where_in('id_kelas', $allowed);
        if ($classId > 0) $pembQuery->where('id_kelas', $classId);
        $pembiasaan = $pembQuery->order_by('id_siswa')->get('thf_pembiasaan')->result();
        $this->ci->db->reset_query();
        $students = $classId > 0 ? $this->ci->thf->getSiswaKelas($classId, $period['id_tp'], $period['id_smt']) : [];
        return [
            'stats' => [
                'total_setoran' => count($setoran), 'total_mumtaz' => count(array_filter($setoran, static function ($row) { return $row->predikat === 'Mumtaz'; })),
                'santri_aktif' => count(array_unique(array_map(static function ($row) { return (int)$row->id_siswa; }, $setoran))), 'pemb_hari_ini' => count($pembiasaan),
            ],
            'setoran_list' => $setoran, 'pembiasaan_list' => $pembiasaan, 'kelas_list' => $classList, 'siswa_list' => $students, 'tanggal' => $tanggal,
        ];
    }

    protected function authorizeSetoran($user, $row): void
    {
        $class = $this->auth->studentClass((int)$row->id_siswa);
        $this->auth->assertClass($user, (int)$class['id_kelas'], $this->auth->tahfidzClassIds($user));
        if (!$this->auth->manager($user) && (int)$row->id_guru_penguji !== $this->auth->guruId($user)) {
            throw new Operasional_exception('Setoran ini bukan milik Anda.', 403, 'FORBIDDEN');
        }
    }

    public function saveSetoran($user, array $input): array
    {
        $this->auth->assertTahfidz($user);
        $period = $this->auth->period();
        $id = (int)($input['id'] ?? 0);
        if ($id > 0) {
            $existing = $this->ci->db->get_where('thf_setoran', ['id' => $id])->row();
            if (!$existing) throw new Operasional_exception('Setoran tidak ditemukan.', 404, 'NOT_FOUND');
            $this->authorizeSetoran($user, $existing);
        }
        $studentId = (int)($input['id_siswa'] ?? 0);
        $class = $this->auth->studentClass($studentId);
        $this->auth->assertClass($user, (int)$class['id_kelas'], $this->auth->tahfidzClassIds($user));
        $surah = trim(strip_tags((string)($input['surah'] ?? '')));
        if ($surah === '') throw new Operasional_exception('Nama surah wajib diisi.');
        $payload = [
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_siswa' => $studentId,
            'tanggal' => !empty($input['tanggal']) ? $input['tanggal'] : date('Y-m-d'),
            'jenis' => in_array(($input['jenis'] ?? ''), ['ziyadah', 'murojaah', 'tahsin'], true) ? $input['jenis'] : 'ziyadah',
            'juz' => max(1, min(30, (int)($input['juz'] ?? 30))), 'surah' => $surah,
            'ayat_mulai' => max(1, (int)($input['ayat_mulai'] ?? 1)), 'ayat_selesai' => max(1, (int)($input['ayat_selesai'] ?? 1)),
            'predikat' => in_array(($input['predikat'] ?? ''), ['Mumtaz', 'Jayyid Jiddan', 'Jayyid', 'Perlu Pembinaan'], true) ? $input['predikat'] : 'Jayyid Jiddan',
            'catatan_ustadz' => trim((string)($input['catatan_ustadz'] ?? '')),
            'id_guru_penguji' => $this->auth->guruId($user) ?: null,
        ];
        if ($id > 0) {
            $this->ci->db->where('id', $id)->update('thf_setoran', $payload);
        } else {
            $this->ci->db->insert('thf_setoran', $payload);
            $id = (int)$this->ci->db->insert_id();
        }
        return ['id' => $id];
    }

    public function deleteSetoran($user, int $id): array
    {
        $this->auth->assertTahfidz($user);
        $row = $this->ci->db->get_where('thf_setoran', ['id' => $id])->row();
        if (!$row) throw new Operasional_exception('Setoran tidak ditemukan.', 404, 'NOT_FOUND');
        $this->authorizeSetoran($user, $row);
        $this->ci->thf->deleteSetoran($id);
        return ['deleted' => true];
    }

    public function savePembiasaan($user, array $input): array
    {
        $this->auth->assertTahfidz($user); $period = $this->auth->period(); $classId = (int)($input['id_kelas'] ?? 0); $tanggal = (string)($input['tanggal'] ?? date('Y-m-d'));
        $this->auth->assertClass($user, $classId, $this->auth->tahfidzClassIds($user));
        $studentIds = array_values(array_filter(array_map('intval', (array)($input['siswa_ids'] ?? []))));
        if (!$studentIds) throw new Operasional_exception('Daftar siswa wajib dipilih.');
        $this->auth->assertStudentsInClass($classId, $studentIds);
        $saved = $this->ci->thf->savePembiasaanBulk($period['id_tp'], $period['id_smt'], $classId, $tanggal, $studentIds, $input, (int)$user->id);
        return ['saved' => $saved];
    }

    public function deletePembiasaan($user, int $id): array
    {
        $this->auth->assertTahfidz($user);
        $row = $this->ci->db->get_where('thf_pembiasaan', ['id' => $id])->row();
        if (!$row) throw new Operasional_exception('Pembiasaan tidak ditemukan.', 404, 'NOT_FOUND');
        $this->auth->assertClass($user, (int)$row->id_kelas, $this->auth->tahfidzClassIds($user));
        $this->ci->db->where('id', $id)->delete('thf_pembiasaan');
        return ['deleted' => true];
    }
}
