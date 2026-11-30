<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';
require_once __DIR__ . '/Operasional_authorization.php';

/** Diagnostic assessment and remedial/enrichment workflow. */
class Operasional_diagnostik_service
{
    protected $ci;
    protected $auth;
    public function __construct() { $this->ci =& get_instance(); $this->auth = $this->ci->operasional_auth; $this->ci->load->model('Intervensibelajar_model', 'ib'); }

    protected function score($value, string $label): ?float
    {
        if ($value === '' || $value === null) return null;
        if (!is_numeric($value) || (float)$value < 0 || (float)$value > 100) throw new Operasional_exception($label . ' harus 0-100.');
        return round((float)$value, 2);
    }

    protected function scopeQuery($user, $query, string $alias = 'p')
    {
        if ($this->auth->manager($user)) return $query;
        $pairs = $this->auth->assignmentPairs($user);
        if (!$pairs) return $query->where('1=0');
        $query->group_start();
        foreach ($pairs as $index => $pair) {
            if ($index === 0) $query->group_start(); else $query->or_group_start();
            $query->where($alias . '.id_mapel', $pair[0])->where($alias . '.id_kelas', $pair[1]);
            $query->group_end();
        }
        $query->group_end();
        return $query;
    }

    public function overview($user, int $classId = 0): array
    {
        $this->auth->assertDiagnostik($user);
        $period = $this->auth->period();
        $classes = $this->auth->manager($user) ? [] : $this->auth->allowedClassIds($user);
        $mapel = $this->auth->manager($user) ? [] : $this->auth->allowedMapelIds($user);
        if (!$this->auth->manager($user) && $classId > 0) $this->auth->assertClass($user, $classId, $classes);
        $classQuery = $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']]);
        if (!$this->auth->manager($user)) { if (!$classes) return ['stats' => ['total_diagnostik' => 0, 'remedial_aktif' => 0, 'remedial_tuntas' => 0, 'total_pengayaan' => 0], 'diagnostik_list' => [], 'program_list' => [], 'kelas_list' => [], 'mapel_list' => [], 'siswa_list' => []]; $classQuery->where_in('id_kelas', $classes); }
        if ($classId > 0) $classQuery->where('id_kelas', $classId);
        $classList = $classQuery->order_by('nama_kelas')->get('master_kelas')->result();
        $this->ci->db->reset_query();
        $mapelQuery = $this->ci->db->where('status', 1);
        if (!$this->auth->manager($user)) $mapelQuery->where_in('id_mapel', $mapel);
        $mapelList = $mapelQuery->order_by('nama_mapel')->get('master_mapel')->result();
        $this->ci->db->reset_query();
        $diagQuery = $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']]);
        if (!$this->auth->manager($user)) $diagQuery->where_in('id_kelas', $classes);
        if ($classId > 0) $diagQuery->where('id_kelas', $classId);
        $diag = $diagQuery->order_by('updated_at', 'DESC')->limit(200)->get('ib_diagnostik')->result();
        $this->ci->db->reset_query();
        $programQuery = $this->ci->db->select('p.*,s.nama AS nama_siswa,s.nis,mk.nama_kelas,m.nama_mapel')->from('ib_remedial_pengayaan p')
            ->join('master_siswa s', 's.id_siswa=p.id_siswa', 'left')->join('master_kelas mk', 'mk.id_kelas=p.id_kelas', 'left')->join('master_mapel m', 'm.id_mapel=p.id_mapel', 'left')
            ->where(['p.id_tp' => $period['id_tp'], 'p.id_smt' => $period['id_smt']]);
        if (!$this->auth->manager($user)) $programQuery = $this->scopeQuery($user, $programQuery);
        if ($classId > 0) $programQuery->where('p.id_kelas', $classId);
        $program = $programQuery->order_by('p.id', 'DESC')->limit(200)->get()->result();
        $this->ci->db->reset_query();
        $students = [];
        if ($classId > 0) $students = $this->ci->ib->getSiswaKelas($classId, $period['id_tp'], $period['id_smt']);
        return [
            'stats' => [
                'total_diagnostik' => count($diag),
                'remedial_aktif' => count(array_filter($program, static function ($row) { return $row->jenis === 'remedial' && $row->status !== 'tuntas'; })),
                'remedial_tuntas' => count(array_filter($program, static function ($row) { return $row->jenis === 'remedial' && $row->status === 'tuntas'; })),
                'total_pengayaan' => count(array_filter($program, static function ($row) { return $row->jenis === 'pengayaan'; })),
            ],
            'diagnostik_list' => $diag, 'program_list' => $program, 'kelas_list' => $classList,
            'mapel_list' => $mapelList, 'siswa_list' => $students,
        ];
    }

    public function saveDiagnostik($user, array $input): array
    {
        $this->auth->assertDiagnostik($user);
        $period = $this->auth->period(); $classId = (int)($input['id_kelas'] ?? 0);
        $this->auth->assertClass($user, $classId, $this->auth->allowedClassIds($user));
        $studentIds = array_values(array_filter(array_map('intval', (array)($input['siswa_ids'] ?? []))));
        if (!$studentIds) throw new Operasional_exception('Daftar siswa wajib dipilih.');
        $this->auth->assertStudentsInClass($classId, $studentIds);
        $saved = $this->ci->ib->saveDiagnostikBulk($period['id_tp'], $period['id_smt'], $classId, $studentIds,
            (array)($input['gaya_belajar'] ?? []), (array)($input['kesiapan_belajar'] ?? []), (array)($input['minat_bakat'] ?? []),
            (array)($input['catatan_diferensiasi'] ?? []), (int)$user->id);
        return ['saved' => $saved];
    }

    public function saveProgram($user, array $input): array
    {
        $this->auth->assertDiagnostik($user);
        $period = $this->auth->period(); $classId = (int)($input['id_kelas'] ?? 0); $mapelId = (int)($input['id_mapel'] ?? 0); $studentId = (int)($input['id_siswa'] ?? 0);
        $this->auth->assertMapelClass($user, $mapelId, $classId);
        $this->auth->assertStudentsInClass($classId, [$studentId]);
        $payload = array_merge($input, ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId, 'id_siswa' => $studentId, 'created_by' => (int)$user->id]);
        $payload['nilai_awal'] = $this->score($payload['nilai_awal'] ?? null, 'Nilai awal');
        $payload['kktp_target'] = $this->score($payload['kktp_target'] ?? 75, 'KKTP target');
        $id = $this->ci->ib->saveProgram($payload);
        return ['id' => $id];
    }

    protected function program($user, int $id): array
    {
        $row = $this->ci->db->get_where('ib_remedial_pengayaan', ['id' => $id])->row();
        if (!$row) throw new Operasional_exception('Program tidak ditemukan.', 404, 'NOT_FOUND');
        if (!$this->auth->manager($user)) {
            $this->auth->assertMapelClass($user, (int)$row->id_mapel, (int)$row->id_kelas);
            if ((int)$row->created_by !== (int)$user->id) throw new Operasional_exception('Program ini bukan milik Anda.', 403, 'FORBIDDEN');
        }
        return (array)$row;
    }

    public function updateHasil($user, array $input): array
    {
        $this->auth->assertDiagnostik($user); $id = (int)($input['id'] ?? 0); $this->program($user, $id);
        $nilai = $this->score($input['nilai_akhir'] ?? null, 'Nilai akhir');
        if ($nilai === null) throw new Operasional_exception('Nilai akhir wajib diisi.');
        $this->ci->ib->updateHasil($id, $nilai, (string)($input['catatan_guru'] ?? ''));
        return ['id' => $id, 'nilai_akhir' => $nilai];
    }

    public function deleteProgram($user, int $id): array
    {
        $this->auth->assertDiagnostik($user); $this->program($user, $id); $this->ci->ib->deleteProgram($id); return ['deleted' => true];
    }

    public function pullRemedial($user, float $kktp = 75): array
    {
        $this->auth->assertDiagnostik($user); $period = $this->auth->period();
        $query = $this->ci->db->from('rm_nilai_akhir n')->where(['n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt']])->where('n.nilai_akhir <', $kktp);
        if (!$this->auth->manager($user)) $query = $this->scopeQuery($user, $query, 'n');
        $added = 0;
        foreach ($query->get()->result() as $row) {
            $exists = $this->ci->db->get_where('ib_remedial_pengayaan', ['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_mapel' => (int)$row->id_mapel, 'id_siswa' => (int)$row->id_siswa, 'jenis' => 'remedial'])->row();
            if ($exists) continue;
            $this->ci->db->insert('ib_remedial_pengayaan', [
                'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => (int)$row->id_kelas, 'id_mapel' => (int)$row->id_mapel,
                'id_siswa' => (int)$row->id_siswa, 'jenis' => 'remedial', 'sumber_nilai' => 'Auto-Deteksi Rapor Merdeka', 'nilai_awal' => (float)$row->nilai_akhir,
                'kktp_target' => $kktp, 'bentuk_layanan' => 'Bimbingan Kelompok Kecil & Tugas Perbaikan TP', 'jadwal_pelaksanaan' => date('Y-m-d', strtotime('+3 days')),
                'status' => 'terjadwal', 'created_by' => (int)$user->id,
            ]);
            $added++;
        }
        return ['added' => $added];
    }
}
