<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

/** Student-owned academic, attendance, portfolio, and e-learning operations. */
class Siswa_portal_service
{
    protected $ci;
    protected $sanitizer;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Elearning_html_sanitizer', null, 'html_sanitizer');
        $this->sanitizer = $this->ci->html_sanitizer;
    }

    public function profile(array $ctx): array
    {
        $s = $ctx['student'];
        $class = $ctx['class'];
        return [
            'id_siswa' => (int)$s->id_siswa,
            'nis' => (string)$s->nis,
            'nisn' => (string)$s->nisn,
            'nama' => (string)$s->nama,
            'jenis_kelamin' => $s->jenis_kelamin ?? null,
            'foto_url' => !empty($s->foto) ? base_url('uploads/foto_siswa/' . $s->foto) : null,
            'id_kelas' => $class ? (int)$class->id_kelas : null,
            'nama_kelas' => $class->nama_kelas ?? null,
            'kode_kelas' => $class->kode_kelas ?? null,
        ];
    }

    public function schedule(array $ctx, bool $todayOnly = false): array
    {
        $class = $ctx['class'];
        if (!$class) return [];
        $this->ci->db->select('j.id_jadwal, j.id_hari, j.jam_ke, j.id_mapel, m.nama_mapel, m.kode')
            ->from('kelas_jadwal_mapel j')
            ->join('master_mapel m', 'm.id_mapel = j.id_mapel', 'left')
            ->where('j.id_tp', (int)$ctx['period']['id_tp'])
            ->where('j.id_smt', (int)$ctx['period']['id_smt'])
            ->where('j.id_kelas', (int)$class->id_kelas);
        if ($todayOnly) $this->ci->db->where('j.id_hari', (int)date('N'));
        return $this->ci->db->order_by('j.id_hari')->order_by('j.jam_ke')->get()->result();
    }

    public function materials(array $ctx, ?int $type = null): array
    {
        $class = $ctx['class'];
        if (!$class) return [];
        $this->ci->db->select('kjm.id_kjm, kjm.id_materi, kjm.id_mapel, kjm.jenis, kjm.jadwal_materi, km.judul_materi, km.kode_materi, km.status, mm.nama_mapel, mg.nama_guru, lm.id_log, lm.log_time, lm.finish_time, lm.nilai, lm.catatan')
            ->from('kelas_jadwal_materi kjm')
            ->join('kelas_materi km', 'km.id_materi = kjm.id_materi', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = km.id_guru', 'left')
            ->join('log_materi lm', 'lm.id_materi = kjm.id_kjm AND lm.id_siswa = ' . (int)$ctx['student']->id_siswa, 'left')
            ->where('kjm.id_tp', (int)$ctx['period']['id_tp'])
            ->where('kjm.id_smt', (int)$ctx['period']['id_smt'])
            ->where('kjm.id_kelas', (int)$class->id_kelas)
            ->where('km.status', 1);
        if ($type !== null) $this->ci->db->where('kjm.jenis', $type);
        return $this->ci->db->order_by('kjm.jadwal_materi', 'DESC')->limit(200)->get()->result();
    }

    public function materialDetail(array $ctx, string $idKjm): array
    {
        $assignment = $this->assignment($ctx, $idKjm);
        $material = $this->ci->db->get_where('kelas_materi', ['id_materi' => (int)$assignment->id_materi])->row();
        if (!$material || (int)$material->status !== 1) throw new Portal_exception('Materi tidak tersedia.', 404, 'NOT_FOUND');
        $log = $this->ci->db->get_where('log_materi', ['id_materi' => $idKjm, 'id_siswa' => (int)$ctx['student']->id_siswa])->row();
        return [
            'assignment' => $assignment,
            'materi' => [
                'id_materi' => (int)$material->id_materi,
                'judul_materi' => $material->judul_materi,
                'isi_materi' => $this->sanitizer->clean((string)$material->isi_materi),
                'file_url' => !empty($material->file) ? base_url($material->file) : null,
                'link_file' => $material->link_file ?? null,
                'youtube' => $material->youtube ?? null,
            ],
            'log' => $log,
        ];
    }

    public function recordMaterial(array $ctx, string $idKjm): array
    {
        $assignment = $this->assignment($ctx, $idKjm);
        $now = date('Y-m-d H:i:s');
        $existing = $this->ci->db->get_where('log_materi', ['id_materi' => $idKjm, 'id_siswa' => (int)$ctx['student']->id_siswa])->row();
        if ($existing) {
            $ok = $this->ci->db->where('id_log', $existing->id_log)->update('log_materi', ['log_time' => $now, 'log_type' => 1, 'log_desc' => 'Membaca materi']);
        } else {
            $ok = $this->ci->db->insert('log_materi', [
                'id_log' => 'B12L-' . strtoupper(bin2hex(random_bytes(10))),
                'log_time' => $now,
                'id_siswa' => (int)$ctx['student']->id_siswa,
                'jam_ke' => 1,
                'id_materi' => $idKjm,
                'id_mapel' => (int)$assignment->id_mapel,
                'log_type' => 1,
                'log_desc' => 'Membaca materi',
                'address' => $this->ci->input->ip_address(),
                'agent' => (string)($this->ci->input->user_agent() ?: ($_SERVER['HTTP_USER_AGENT'] ?? 'web')),
                'device' => 'web',
            ]);
        }
        if (!$ok) throw new Portal_exception('Log materi gagal disimpan.', 500, 'SAVE_FAILED');
        return ['id_kjm' => $idKjm, 'read_at' => $now];
    }

    public function submitTask(array $ctx, string $idKjm, string $text, ?string $filePath): array
    {
        $assignment = $this->assignment($ctx, $idKjm);
        if ((int)$assignment->jenis !== 2) throw new Portal_exception('Penugasan ini bukan tugas.', 422, 'INVALID_ASSIGNMENT');
        $text = trim($text);
        if ($text === '' && (!$filePath || $filePath === '')) throw new Portal_exception('Jawaban teks atau berkas tugas wajib diisi.');
        $now = date('Y-m-d H:i:s');
        $existing = $this->ci->db->get_where('log_materi', ['id_materi' => $idKjm, 'id_siswa' => (int)$ctx['student']->id_siswa])->row();
        $payload = [
            'log_time' => $now,
            'id_siswa' => (int)$ctx['student']->id_siswa,
            'jam_ke' => 1,
            'id_materi' => $idKjm,
            'id_mapel' => (int)$assignment->id_mapel,
            'log_type' => 2,
            'log_desc' => 'Mengumpulkan tugas',
            'text' => mb_substr($text, 0, 65535),
            'finish_time' => $now,
            'address' => $this->ci->input->ip_address(),
            'agent' => (string)($this->ci->input->user_agent() ?: ($_SERVER['HTTP_USER_AGENT'] ?? 'web')),
            'device' => 'web',
        ];
        if ($filePath) $payload['file'] = $filePath;
        if ($existing) {
            $ok = $this->ci->db->where('id_log', $existing->id_log)->update('log_materi', $payload);
            $id = $existing->id_log;
        } else {
            $payload['id_log'] = 'B12L-' . strtoupper(bin2hex(random_bytes(10)));
            $ok = $this->ci->db->insert('log_materi', $payload);
            $id = $payload['id_log'];
        }
        if (!$ok) throw new Portal_exception('Tugas gagal disimpan.', 500, 'SAVE_FAILED');
        return ['id_log' => $id, 'submitted_at' => $now, 'file_url' => $filePath ? base_url($filePath) : null];
    }

    public function attendance(array $ctx): array
    {
        $id = (int)$ctx['student']->id_siswa;
        $today = $this->ci->db->where(['id_siswa' => $id, 'tanggal' => date('Y-m-d'), 'jenis' => 'masuk'])->order_by('id', 'DESC')->get('presensi_gerbang')->row();
        $monthRow = $this->ci->db->select("SUM(jenis='masuk' AND status='tepat_waktu') AS tepat_waktu, SUM(jenis='masuk' AND status='terlambat') AS terlambat, SUM(jenis='masuk' AND status IN ('izin_sakit','izin_keluarga','dispensasi')) AS izin, SUM(jenis='alfa_cutoff') AS alfa", false)
            ->where('id_siswa', $id)->where('tanggal >=', date('Y-m-01'))->where('tanggal <=', date('Y-m-d'))->get('presensi_gerbang')->row();
        $summary = [];
        foreach (['tepat_waktu', 'terlambat', 'izin', 'alfa'] as $key) $summary[$key] = (int)($monthRow->$key ?? 0);
        $gate = $this->ci->db->where('id_siswa', $id)->order_by('tanggal', 'DESC')->order_by('waktu', 'DESC')->limit(90)->get('presensi_gerbang')->result();
        $kbm = $this->ci->db->select('p.*, j.id_mapel, m.nama_mapel, j.jam_ke')
            ->from('presensi_kbm_siswa p')
            ->join('presensi_kbm_jurnal j', 'j.id = p.id_jurnal', 'inner')
            ->join('master_mapel m', 'm.id_mapel = j.id_mapel', 'left')
            ->where('p.id_siswa', $id)->order_by('p.tanggal', 'DESC')->limit(90)->get()->result();
        return ['hari_ini' => $today, 'ringkasan_bulan_ini' => $summary, 'gerbang' => $gate, 'kbm' => $kbm];
    }

    public function notes(array $ctx): array
    {
        $id = (int)$ctx['student']->id_siswa;
        $classId = $ctx['class'] ? (int)$ctx['class']->id_kelas : 0;
        $wali = $this->ci->db->group_start()->where('id_siswa', $id);
        if ($classId > 0) $this->ci->db->or_group_start()->where('id_siswa IS NULL', null, false)->where('id_kelas', $classId)->group_end();
        $this->ci->db->group_end()->where('id_tp', (int)$ctx['period']['id_tp'])->where('id_smt', (int)$ctx['period']['id_smt']);
        $waliRows = $this->ci->db->order_by('tgl', 'DESC')->limit(100)->get('kelas_catatan_wali')->result();
        $this->ci->db->select('n.*, m.nama_mapel')->from('kelas_catatan_mapel n')->join('master_mapel m', 'm.id_mapel = n.id_mapel', 'left')
            ->group_start()->where('n.id_siswa', $id);
        if ($classId > 0) $this->ci->db->or_group_start()->where('n.id_siswa IS NULL', null, false)->where('n.id_kelas', $classId)->group_end();
        $this->ci->db->group_end()->where('n.id_tp', (int)$ctx['period']['id_tp'])->where('n.id_smt', (int)$ctx['period']['id_smt']);
        $mapelRows = $this->ci->db->order_by('n.tgl', 'DESC')->limit(100)->get()->result();
        return ['wali' => $waliRows, 'mapel' => $mapelRows];
    }

    public function portfolio(array $ctx): array
    {
        $id = (int)$ctx['student']->id_siswa;
        $projects = $this->ci->db->where('id_siswa', $id)->order_by('created_at', 'DESC')->limit(100)->get('siswa_proyek_portofolio')->result();
        $achievements = $this->ci->db->select('p.*, k.nama_kategori')->from('bk_prestasi_siswa p')->join('bk_kategori_prestasi k', 'k.id = p.id_kategori', 'left')
            ->where('p.id_siswa', $id)->order_by('p.tanggal_perolehan', 'DESC')->limit(100)->get()->result();
        $loans = $this->ci->db->select('s.*, b.judul, b.barcode_buku')->from('perpustakaan_sirkulasi s')->join('perpustakaan_buku b', 'b.id = s.id_buku', 'left')
            ->where('s.id_siswa', $id)->order_by('s.tanggal_pinjam', 'DESC')->limit(100)->get()->result();
        return ['proyek' => $projects, 'prestasi' => $achievements, 'pinjaman' => $loans];
    }

    public function announcements(int $limit = 20): array
    {
        return $this->ci->db->select('p.id_post, p.text, p.tanggal, u.first_name, u.last_name')->from('post p')->join('users u', 'u.id = p.dari', 'left')
            ->order_by('p.id_post', 'DESC')->limit($limit)->get()->result();
    }

    protected function assignment(array $ctx, string $idKjm): object
    {
        $idKjm = trim($idKjm);
        if ($idKjm === '' || strlen($idKjm) > 40) throw new Portal_exception('ID materi/tugas tidak valid.');
        $class = $ctx['class'];
        if (!$class) throw new Portal_exception('Siswa belum memiliki kelas aktif.', 403, 'FORBIDDEN');
        $row = $this->ci->db->get_where('kelas_jadwal_materi', [
            'id_kjm' => $idKjm,
            'id_tp' => (int)$ctx['period']['id_tp'],
            'id_smt' => (int)$ctx['period']['id_smt'],
            'id_kelas' => (int)$class->id_kelas,
        ])->row();
        if (!$row) throw new Portal_exception('Materi/tugas tidak ditemukan untuk kelas siswa.', 404, 'NOT_FOUND');
        return $row;
    }
}
