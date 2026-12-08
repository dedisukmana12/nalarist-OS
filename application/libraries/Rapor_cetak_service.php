<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Rapor_exception.php';
require_once __DIR__ . '/Rapor_authorization.php';
require_once __DIR__ . '/SimpleXlsxWriter.php';
require_once __DIR__ . '/Rdm_template_writer.php';

/** Print-ready report, leger/DKN payloads and native RDM/e-Rapor exports. */
class Rapor_cetak_service
{
    protected $ci;
    protected $auth;
    protected $core;
    protected $wali;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->rapor_auth;
        $this->core = $this->ci->rapor_service;
        $this->wali = $this->ci->rapor_wali;
    }

    protected function students(int $classId, array $period): array
    {
        return $this->ci->db->select('s.id_siswa,s.nama,s.nis,s.nisn,s.jenis_kelamin,s.tempat_lahir,s.tanggal_lahir,s.nohp_ayah,s.nohp_ibu')
            ->from('kelas_siswa ks')->join('master_siswa s', 's.id_siswa=ks.id_siswa', 'inner')
            ->where(['ks.id_kelas' => $classId, 'ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']])->order_by('s.nama')->get()->result();
    }

    /**
     * KKTP Interval Scale (Permendikbudristek No. 21/2022 — no rigid single KKM).
     */
    protected function predikat($nilai, int $_unused = 0): string
    {
        $n = (float)$nilai; if ($n <= 0) return '-';
        if ($n <= 40) return 'Belum Mencapai';
        if ($n <= 60) return 'Perlu Bimbingan';
        if ($n <= 80) return 'Cakap';
        return 'Mahir';
    }

    protected function dualTrackMeta(array $settings, array $class): array
    {
        $level = (int)($class['level_id'] ?? 0);
        $track = (string)($settings['effective_track'] ?? 'sekolah_dinas');
        $labels = (array)($settings['track_labels'] ?? []);
        return [
            'effective_track' => $track,
            'institution_label' => (string)($labels['institution_label'] ?? ($track === 'madrasah_kemenag' ? 'Madrasah (Kemenag)' : 'Sekolah Umum (Kemendikdasmen)')),
            'projek_label' => (string)($labels['projek_label'] ?? ($track === 'madrasah_kemenag' ? 'P5RA (Profil Pelajar Pancasila & Rahmatan Lil Alamin)' : '8 Dimensi Profil Lulusan (8DPL)')),
            'is_fase_a_narrative' => !empty($settings['fase_a_narrative_only']) && in_array($level, [1, 2], true),
            'is_vocational' => !empty($settings['is_vocational']),
            'is_boarding' => !empty($settings['is_boarding']),
            'kktp_mode' => (string)($settings['kktp_mode'] ?? 'deskripsi_kriteria'),
        ];
    }

    protected function boardingSuplemen(int $studentId): array
    {
        if (!$this->ci->db->table_exists('tahfidz_setoran')) return [];
        $rows = $this->ci->db->select('tanggal, surah, ayat_awal, ayat_akhir, predikat, catatan')
            ->from('tahfidz_setoran')->where('id_siswa', $studentId)
            ->order_by('tanggal', 'DESC')->limit(10)->get()->result();
        return $rows ?: [];
    }

    protected function buildStudentReport(object $student, array $class, array $period, string $type, array $wali, array $settings, $setting): array
    {
        $sid = (int)$student->id_siswa;
        $km = $this->ci->db->select('n.*,m.nama_mapel,m.kode,m.kelompok')->from('rm_nilai_akhir n')->join('master_mapel m', 'm.id_mapel=n.id_mapel', 'left')
            ->where(['n.id_siswa' => $sid, 'n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt']])->order_by('m.kelompok')->order_by('m.nama_mapel')->get()->result();
        if ($type === 'pts') foreach ($km as $row) { $row->nilai_akhir = $row->nilai_sas; $row->sumber = 'SAS'; }
        $p5Rows = $type === 'akhir' ? $this->ci->db->select('n.*,p.tema,p.judul_projek,p.deskripsi_projek,p.fase')->from('rm_p5_nilai n')->join('rm_p5_projek p', 'p.id=n.id_projek', 'inner')
            ->where(['n.id_siswa' => $sid, 'p.id_tp' => $period['id_tp'], 'p.id_smt' => $period['id_smt']])->order_by('p.id')->order_by('n.id')->get()->result() : [];
        $p5 = []; foreach ($p5Rows as $row) { $pid = (int)$row->id_projek; if (!isset($p5[$pid])) $p5[$pid] = ['id' => $pid, 'tema' => $row->tema, 'judul_projek' => $row->judul_projek, 'deskripsi_projek' => $row->deskripsi_projek, 'fase' => $row->fase, 'dimensi' => [], 'catatan' => '']; $p5[$pid]['dimensi'][] = ['dimensi' => $row->dimensi, 'capaian' => $row->capaian, 'catatan' => $row->catatan_proses]; if ($row->catatan_proses) $p5[$pid]['catatan'] = $row->catatan_proses; }
        $catatan = $wali['catatan'][$sid] ?? null; $attendance = $wali['kehadiran'][$sid] ?? null;
        if (!$attendance && $catatan) { $decoded = @unserialize((string)$catatan->nilai); $attendance = (object)(is_array($decoded) ? ['sakit' => $decoded['s'] ?? 0, 'izin' => $decoded['i'] ?? 0, 'alpa' => $decoded['a'] ?? 0] : ['sakit' => 0, 'izin' => 0, 'alpa' => 0]); }
        $sikap = $wali['sikap'][$sid] ?? []; $sikapOut = [];
        foreach ($sikap as $jenis => $row) { $decoded = @unserialize((string)$row->nilai); $sikapOut[] = ['jenis' => (int)$jenis, 'predikat' => is_array($decoded) ? ($decoded['predikat'] ?? '') : '', 'deskripsi' => $row->deskripsi]; }
        $k13 = $this->ci->db->select('h.*,pt.nilai AS nilai_pts,a.nilai AS nilai_pas,a.akhir AS nilai_akhir,m.nama_mapel')->from('rapor_nilai_harian h')->join('master_mapel m', 'm.id_mapel=h.id_mapel', 'left')
            ->join('rapor_nilai_pts pt', 'pt.id_siswa=h.id_siswa AND pt.id_mapel=h.id_mapel AND pt.id_tp=h.id_tp AND pt.id_smt=h.id_smt', 'left')
            ->join('rapor_nilai_akhir a', 'a.id_siswa=h.id_siswa AND a.id_mapel=h.id_mapel AND a.id_tp=h.id_tp AND a.id_smt=h.id_smt', 'left')
            ->where(['h.id_siswa' => $sid, 'h.id_tp' => $period['id_tp'], 'h.id_smt' => $period['id_smt']])->order_by('m.nama_mapel')->get()->result();
        if ($type === 'pts') foreach ($k13 as $row) { $row->nilai_pas = null; $row->nilai_akhir = null; }
        $dualTrack = $this->dualTrackMeta($settings, $class);
        return [
            'type' => $type, 'title' => $type === 'pts' ? 'Rapor PTS' : 'Rapor Akhir', 'period' => $period, 'settings' => $settings,
            'dual_track' => $dualTrack,
            'sekolah' => ['nama' => $setting->sekolah ?? '', 'alamat' => $setting->alamat ?? '', 'kecamatan' => $setting->kecamatan ?? '', 'kota' => $setting->kota ?? '', 'logo' => $setting->logo ?? null],
            'siswa' => $student, 'kelas' => $class, 'intrakurikuler' => $km, 'projek' => array_values($p5),
            'catatan_wali' => $catatan ? $catatan->deskripsi : '', 'kehadiran' => $attendance,
            'prestasi' => $wali['prestasi'][$sid] ?? null, 'sikap' => $sikapOut, 'naik' => $wali['naik'][$sid] ?? null,
            'ekstra' => $wali['ekstra'][$sid] ?? [], 'daftar_ekstra' => $wali['daftar_ekstra'], 'k13' => $k13,
            'boarding_suplemen' => $dualTrack['is_boarding'] ? $this->boardingSuplemen($sid) : [],
        ];
    }

    public function report($user, int $studentId, string $type): array
    {
        if (!in_array($type, ['pts', 'akhir'], true)) throw new Rapor_exception('Jenis rapor tidak valid.');
        $class = $this->auth->assertStudentReportAccess($user, $studentId); $period = $this->auth->period();
        $student = $this->ci->db->select('s.*,mk.nama_kelas,mk.level_id,g.nama_guru AS nama_wali,g.nip AS nip_wali')->from('master_siswa s')
            ->join('kelas_siswa ks', 'ks.id_siswa=s.id_siswa', 'inner')->join('master_kelas mk', 'mk.id_kelas=ks.id_kelas', 'left')
            ->join('master_guru g', 'g.id_guru=mk.guru_id', 'left')->where(['s.id_siswa' => $studentId, 'ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']])->get()->row();
        if (!$student) throw new Rapor_exception('Data siswa tidak ditemukan.', 404, 'NOT_FOUND');
        $wali = $this->wali->waliGrid($user, (int)$class['id_kelas']);
        $settings = $this->core->settings();
        $setting = $this->ci->dashboard->getSetting();
        return $this->buildStudentReport($student, $class, $period, $type, $wali, $settings, $setting);
    }

    public function reportBatch($user, int $classId, string $type): array
    {
        if (!in_array($type, ['pts', 'akhir'], true)) throw new Rapor_exception('Jenis rapor tidak valid.');
        if (!$this->auth->globalManager($user) && !in_array($classId, $this->auth->waliClassIds($user), true)) {
            throw new Rapor_exception('Cetak rapor satu kelas hanya untuk Admin/Kepala/Wakil atau wali kelas.', 403, 'FORBIDDEN');
        }
        $period = $this->auth->period();
        $classRow = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
        if (!$classRow) throw new Rapor_exception('Kelas tidak ditemukan.', 404, 'NOT_FOUND');
        $class = (array)$classRow;
        $students = $this->ci->db->select('s.*,mk.nama_kelas,mk.level_id,g.nama_guru AS nama_wali,g.nip AS nip_wali')->from('kelas_siswa ks')
            ->join('master_siswa s', 's.id_siswa=ks.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas=ks.id_kelas', 'left')
            ->join('master_guru g', 'g.id_guru=mk.guru_id', 'left')
            ->where(['ks.id_kelas' => $classId, 'ks.id_tp' => $period['id_tp'], 'ks.id_smt' => $period['id_smt']])
            ->order_by('s.nama')->get()->result();
        if (!$students) throw new Rapor_exception('Belum ada siswa terdaftar di kelas ini.', 404, 'NOT_FOUND');
        $wali = $this->wali->waliGrid($user, $classId);
        $settings = $this->core->settings();
        $setting = $this->ci->dashboard->getSetting();
        $reports = [];
        foreach ($students as $student) {
            $reports[] = $this->buildStudentReport($student, $class, $period, $type, $wali, $settings, $setting);
        }
        return [
            'type' => $type,
            'title' => ($type === 'pts' ? 'Cetak Rapor PTS — ' : 'Cetak Rapor Akhir — ') . ($class['nama_kelas'] ?? 'Kelas'),
            'period' => $period,
            'kelas' => $class,
            'settings' => $settings,
            'total_students' => count($reports),
            'reports' => $reports,
        ];
    }

    protected function assertClassAccess($user, int $classId, int $mapelId = 0): void
    {
        if ($this->auth->globalManager($user) || in_array($classId, $this->auth->waliClassIds($user), true)) return;
        if ($mapelId <= 0) throw new Rapor_exception('Pilih mata pelajaran yang Anda ampu.', 403, 'FORBIDDEN');
        $this->auth->assertMapelClass($user, $mapelId, $classId);
    }

    public function leger($user, int $classId, int $mapelId, string $type): array
    {
        if (!in_array($type, ['leger', 'dkn'], true)) throw new Rapor_exception('Jenis rekap tidak valid.');
        $this->assertClassAccess($user, $classId, $mapelId); $period = $this->auth->period(); $students = $this->students($classId, $period);
        $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row(); if (!$class) throw new Rapor_exception('Kelas tidak ditemukan.', 404, 'NOT_FOUND');
        $km = []; $k13 = []; $subjects = [];
        $this->ci->db->select('n.*,m.nama_mapel')->from('rm_nilai_akhir n')->join('master_mapel m', 'm.id_mapel=n.id_mapel', 'left')->where(['n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt'], 'n.id_kelas' => $classId]);
        if ($mapelId > 0) $this->ci->db->where('n.id_mapel', $mapelId);
        foreach ($this->ci->db->get()->result() as $row) { $km[(int)$row->id_siswa][(int)$row->id_mapel] = $row; $subjects[(int)$row->id_mapel] = $row->nama_mapel; }
        $this->ci->db->select('a.*,m.nama_mapel')->from('rapor_nilai_akhir a')->join('master_mapel m', 'm.id_mapel=a.id_mapel', 'left')->where(['a.id_tp' => $period['id_tp'], 'a.id_smt' => $period['id_smt'], 'a.id_kelas' => $classId]);
        if ($mapelId > 0) $this->ci->db->where('a.id_mapel', $mapelId);
        foreach ($this->ci->db->get()->result() as $row) { $k13[(int)$row->id_siswa][(int)$row->id_mapel] = $row; $subjects[(int)$row->id_mapel] = $row->nama_mapel; }
        $rows = [];
        foreach ($students as $student) {
            $sid = (int)$student->id_siswa; $kmValues = $km[$sid] ?? []; $k13Values = $k13[$sid] ?? [];
            $rows[] = [
                'id_siswa' => $sid, 'nama_siswa' => $student->nama, 'nis' => $student->nis, 'nama_kelas' => $class->nama_kelas,
                'km' => array_map(function ($row) { return ['nilai' => (float)$row->nilai_akhir, 'predikat' => $row->nilai_akhir !== null ? $this->predikat($row->nilai_akhir) : '-']; }, $kmValues),
                'k13' => array_map(function ($row) { return ['nilai' => (float)($row->akhir ?? $row->nilai), 'predikat' => $row->predikat ?: $this->predikat($row->akhir ?? $row->nilai)]; }, $k13Values),
                'rata_km' => $kmValues ? round(array_sum(array_map(function ($row) { return (float)$row->nilai_akhir; }, $kmValues)) / count($kmValues), 2) : null,
                'rata_k13' => $k13Values ? round(array_sum(array_map(function ($row) { return (float)($row->akhir ?? $row->nilai); }, $k13Values)) / count($k13Values), 2) : null,
            ];
        }
        return ['type' => $type, 'title' => $type === 'dkn' ? 'Daftar Kumpulan Nilai (DKN)' : 'Leger Nilai', 'period' => $period, 'kelas' => $class, 'mapel' => $mapelId ? $subjects[$mapelId] ?? '' : '', 'subjects' => $subjects, 'items' => $rows];
    }

    protected function csvSafe($value): string
    {
        $text = (string)$value;
        return preg_match('/^[=+\-@]/', $text) ? "'" . $text : $text;
    }

    /**
     * Read-only lookup of RDM internal siswa_id from rdm_db.e_siswa by NISN or NIS.
     *
     * @param array $students
     * @return array<int,int> Map of NOS id_siswa => RDM siswa_id
     */
    protected function resolveRdmStudentIds(array $students): array
    {
        $nisnList = [];
        $nisList = [];
        foreach ($students as $student) {
            $nisn = trim((string)($student->nisn ?? ''));
            if ($nisn !== '') {
                $nisnList[$nisn] = true;
                $digits = preg_replace('/[^0-9]/', '', $nisn);
                if ($digits !== '') {
                    $nisnList[$digits] = true;
                    $nisnList[str_pad($digits, 10, '0', STR_PAD_LEFT)] = true;
                }
            }
            $nis = trim((string)($student->nis ?? ''));
            if ($nis !== '') {
                $nisList[$nis] = true;
            }
        }
        if (!$nisnList && !$nisList) {
            return [];
        }

        try {
            $byNisn = [];
            $byNis = [];
            $this->ci->db->select('siswa_id, siswa_nis, siswa_nisn')->from('rdm_db.e_siswa');
            $this->ci->db->group_start();
            if ($nisnList) {
                $this->ci->db->where_in('siswa_nisn', array_keys($nisnList));
            }
            if ($nisList) {
                if ($nisnList) {
                    $this->ci->db->or_where_in('siswa_nis', array_keys($nisList));
                } else {
                    $this->ci->db->where_in('siswa_nis', array_keys($nisList));
                }
            }
            $this->ci->db->group_end();
            foreach ($this->ci->db->get()->result() as $row) {
                $rdmId = (int)$row->siswa_id;
                $rNisn = trim((string)($row->siswa_nisn ?? ''));
                $rNis = trim((string)($row->siswa_nis ?? ''));
                if ($rNisn !== '') {
                    $byNisn[$rNisn] = $rdmId;
                }
                if ($rNis !== '') {
                    $byNis[$rNis] = $rdmId;
                }
            }

            $map = [];
            foreach ($students as $student) {
                $sid = (int)$student->id_siswa;
                $nisn = trim((string)($student->nisn ?? ''));
                $digits = preg_replace('/[^0-9]/', '', $nisn);
                $padded = $digits !== '' ? str_pad($digits, 10, '0', STR_PAD_LEFT) : '';
                $nis = trim((string)($student->nis ?? ''));

                if ($nisn !== '' && isset($byNisn[$nisn])) {
                    $map[$sid] = $byNisn[$nisn];
                } elseif ($padded !== '' && isset($byNisn[$padded])) {
                    $map[$sid] = $byNisn[$padded];
                } elseif ($nis !== '' && isset($byNis[$nis])) {
                    $map[$sid] = $byNis[$nis];
                }
            }
            return $map;
        } catch (Throwable $e) {
            log_message('debug', 'RDM siswa_id lookup skipped: ' . $e->getMessage());
            return [];
        }
    }

    protected function rdmDataset($user, int $classId, int $mapelId, string $source, string $format): array
    {
        if (!in_array($source, ['gabungan', 'rapor', 'cbt', 'km'], true)) throw new Rapor_exception('Sumber nilai RDM tidak valid.');
        if (!in_array($format, ['rdm_pas', 'rdm_harian', 'rdm_keterampilan', 'erapor_km', 'rdm_master_siswa'], true)) throw new Rapor_exception('Format RDM tidak valid.');
        if ($format === 'rdm_master_siswa') {
            if (!$this->auth->globalManager($user) && !in_array($classId, $this->auth->waliClassIds($user), true)) throw new Rapor_exception('Ekspor master siswa hanya untuk Admin/Kepala/Wakil atau wali kelas.', 403, 'FORBIDDEN');
        } else $this->assertClassAccess($user, $classId, $mapelId);
        $period = $this->auth->period(); $students = $this->students($classId, $period); $ids = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
        $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row(); if (!$class) throw new Rapor_exception('Kelas tidak ditemukan.', 404, 'NOT_FOUND'); $mapel = $mapelId ? $this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row() : null;
        $km = []; $harian = []; $pts = []; $akhir = []; $cbt = [];
        if ($ids && $mapelId > 0 && $source !== 'cbt') {
            foreach ($this->ci->db->select('n.*')->from('rm_nilai_akhir n')->where(['n.id_tp' => $period['id_tp'], 'n.id_smt' => $period['id_smt'], 'n.id_kelas' => $classId, 'n.id_mapel' => $mapelId])->where_in('n.id_siswa', $ids)->get()->result() as $row) $km[(int)$row->id_siswa] = $row;
            foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->where_in('id_siswa', $ids)->get('rapor_nilai_harian')->result() as $row) $harian[(int)$row->id_siswa] = $row;
            foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->where_in('id_siswa', $ids)->get('rapor_nilai_pts')->result() as $row) $pts[(int)$row->id_siswa] = $row;
            foreach ($this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_kelas' => $classId, 'id_mapel' => $mapelId])->where_in('id_siswa', $ids)->get('rapor_nilai_akhir')->result() as $row) $akhir[(int)$row->id_siswa] = $row;
        }
        if ($ids && $mapelId > 0 && $source !== 'rapor') {
            $rows = $this->ci->db->query('SELECT cn.id_siswa, AVG(COALESCE(cn.pg_nilai,0)+COALESCE(cn.kompleks_nilai,0)+COALESCE(cn.jodohkan_nilai,0)+COALESCE(cn.isian_nilai,0)+COALESCE(cn.essai_nilai,0)) AS nilai FROM cbt_nilai cn JOIN cbt_jadwal cj ON cj.id_jadwal=cn.id_jadwal JOIN cbt_bank_soal cb ON cb.id_bank=cj.id_bank WHERE cb.bank_mapel_id=? AND cj.id_tp=? AND cj.id_smt=? GROUP BY cn.id_siswa', [$mapelId, $period['id_tp'], $period['id_smt']])->result();
            foreach ($rows as $row) if (in_array((int)$row->id_siswa, $ids, true)) $cbt[(int)$row->id_siswa] = round((float)$row->nilai, 2);
        }
        $isRdmNative = in_array($format, ['rdm_harian', 'rdm_pas', 'rdm_keterampilan'], true);
        $rdmIds = $isRdmNative ? $this->resolveRdmStudentIds($students) : [];
        $data = [];
        $templateRows = [];
        foreach ($students as $index => $student) {
            $sid = (int)$student->id_siswa; $nisn = preg_replace('/[^0-9]/', '', (string)$student->nisn); $nisn = $nisn !== '' ? str_pad($nisn, 10, '0', STR_PAD_LEFT) : '';
            $base = [$index + 1, $nisn, $student->nis, $student->nama];
            if ($format === 'rdm_master_siswa') { $data[] = array_merge($base, [$student->jenis_kelamin ?: '-', $student->tempat_lahir ?: '-', $student->tanggal_lahir ?: '-', $class->nama_kelas ?? '-', $student->nohp_ayah ?: ($student->nohp_ibu ?: '-')]); continue; }
            $kmRow = $km[$sid] ?? null; $h = $harian[$sid] ?? null; $p = $pts[$sid] ?? null; $a = $akhir[$sid] ?? null; $cbtNilai = $cbt[$sid] ?? null;
            $harianNilai = $h && is_numeric($h->p_rata_rata) ? (float)$h->p_rata_rata : ''; $ptsNilai = $p && is_numeric($p->nilai) ? (float)$p->nilai : ''; $pasNilai = $a && is_numeric($a->nilai) ? (float)$a->nilai : '';
            $final = $a && is_numeric($a->akhir) ? (float)$a->akhir : '';
            if ($source === 'km' || $format === 'erapor_km') { $harianNilai = $kmRow && is_numeric($kmRow->nilai_sumatif_lingkup) ? (float)$kmRow->nilai_sumatif_lingkup : ''; $ptsNilai = $kmRow && is_numeric($kmRow->nilai_sas) ? (float)$kmRow->nilai_sas : ''; $pasNilai = $kmRow && is_numeric($kmRow->nilai_akhir) ? (float)$kmRow->nilai_akhir : ''; $final = $pasNilai; }
            if ($source === 'cbt') { $harianNilai = $ptsNilai = $pasNilai = $final = $cbtNilai ?? ''; }
            elseif ($source === 'gabungan' && $final === '' && $cbtNilai !== null) $final = $cbtNilai;
            $description = $format === 'erapor_km' && $kmRow ? ($kmRow->deskripsi_tertinggi ?? '') : ($h->p_deskripsi ?? '');
            if ($isRdmNative) {
                $rdmId = $rdmIds[$sid] ?? '';
                if ($format === 'rdm_keterampilan') {
                    $kNilai = $h && is_numeric($h->k_rata_rata ?? null) ? (float)$h->k_rata_rata : ($harianNilai !== '' ? $harianNilai : $final);
                    $data[] = [$index + 1, $rdmId, $student->nis, $nisn, $student->nama, $kNilai, '', ''];
                    $templateRows[] = [
                        'A' => ['v' => $index + 1, 't' => 'n'],
                        'B' => ['v' => $rdmId, 't' => $rdmId !== '' ? 'n' : 's'],
                        'C' => ['v' => (string)$student->nis, 't' => 's'],
                        'D' => ['v' => $nisn, 't' => 's'],
                        'E' => ['v' => (string)$student->nama, 't' => 's'],
                        'F' => ['v' => $kNilai, 't' => is_numeric($kNilai) ? 'n' : 's'],
                        'G' => ['v' => '', 't' => 's'],
                        'H' => ['v' => '', 't' => 's'],
                    ];
                } else {
                    $scoreVal = $format === 'rdm_harian'
                        ? ($harianNilai !== '' ? $harianNilai : $final)
                        : ($final !== '' ? $final : $pasNilai);
                    $data[] = [$index + 1, $rdmId, $student->nis, $nisn, $student->nama, $scoreVal];
                    $templateRows[] = [
                        'A' => ['v' => $index + 1, 't' => 'n'],
                        'B' => ['v' => $rdmId, 't' => $rdmId !== '' ? 'n' : 's'],
                        'C' => ['v' => (string)$student->nis, 't' => 's'],
                        'D' => ['v' => $nisn, 't' => 's'],
                        'E' => ['v' => (string)$student->nama, 't' => 's'],
                        'F' => ['v' => $scoreVal, 't' => is_numeric($scoreVal) ? 'n' : 's'],
                    ];
                }
            } elseif ($format === 'erapor_km') $data[] = [$index + 1, $nisn, $student->nama, $final, $description, $final !== '' && $final < 75 ? 'Perlu bimbingan lebih lanjut.' : '-'];
            else $data[] = array_merge($base, [$harianNilai, $ptsNilai, $pasNilai, $final, $this->predikat($final), $description]);
        }
        $setting = $this->ci->dashboard->getSetting(); $school = $setting->sekolah ?? 'Madrasah'; $className = $class->nama_kelas ?? 'Kelas'; $subjectName = $mapel->nama_mapel ?? 'Mapel';
        $headers = $format === 'rdm_keterampilan'
            ? ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Portofolio', 'Praktek', 'Proyek']
            : ($isRdmNative
                ? ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai']
                : ($format === 'erapor_km'
                    ? ['No', 'NISN', 'Nama Peserta Didik', 'Nilai Akhir', 'Capaian Kompetensi Tertinggi', 'Capaian Perlu Bimbingan']
                    : ['No', 'NISN', 'NIS', 'Nama Lengkap', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Rombel / Kelas', 'No HP Ortu']));
        $meta = [["EXPOR RDM / E-RAPOR — {$school}"], ["Kelas: {$className}", "Mata Pelajaran: {$subjectName}", "TP: {$period['tahun']}", "Semester: {$period['semester']}", 'Sumber: ' . strtoupper($source)], ['']];
        $teacherName = (string)($user->nama_guru ?? $user->nama ?? $user->username ?? $school);
        $materiLabel = $format === 'rdm_harian'
            ? "Nilai Harian {$subjectName} ({$period['tahun']} {$period['semester']})"
            : ($format === 'rdm_keterampilan'
                ? "Nilai Keterampilan {$subjectName} ({$period['tahun']} {$period['semester']})"
                : "Nilai Akhir / PAS {$subjectName} ({$period['tahun']} {$period['semester']})");
        $templateMeta = [
            'B2' => $teacherName,
            'E2' => "{$className} / {$subjectName}",
            'B3' => $materiLabel,
        ];
        $sheet = $format === 'rdm_harian' ? 'RDM Nilai Harian' : ($format === 'rdm_keterampilan' ? 'RDM Keterampilan' : ($format === 'erapor_km' ? 'e-Rapor KM' : ($format === 'rdm_master_siswa' ? 'Master Siswa RDM' : 'RDM Nilai PAS')));
        $prefix = $format === 'rdm_harian' ? 'RDM_Nilai_Harian' : ($format === 'rdm_keterampilan' ? 'RDM_Keterampilan' : ($format === 'erapor_km' ? 'eRapor_KM' : ($format === 'rdm_master_siswa' ? 'Master_Siswa_RDM' : 'RDM_Nilai_PAS')));
        $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', "{$prefix}_{$className}_{$subjectName}_" . date('Ymd'));
        return compact('headers', 'data', 'meta', 'sheet', 'filename', 'isRdmNative', 'templateMeta', 'templateRows');
    }

    public function exportRdm($user, int $classId, int $mapelId, string $source, string $format): array
    {
        $dataset = $this->rdmDataset($user, $classId, $mapelId, $source, $format);
        if (!empty($dataset['isRdmNative'])) {
            $tplFile = $format === 'rdm_keterampilan' ? 'template_keterampilan.xlsx' : 'template_nilai.xlsx';
            $tplPath = FCPATH . 'assets/templates/rdm/' . $tplFile;
            $writer = new Rdm_template_writer();
            return [
                'bytes' => $writer->fill($tplPath, $dataset['templateMeta'], $dataset['templateRows'], 7),
                'filename' => $dataset['filename'] . '.xlsx',
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ];
        }
        $writer = new SimpleXlsxWriter(); $typed = [];
        foreach ($dataset['data'] as $row) {
            $typedRow = [];
            foreach ($row as $column => $value) {
                $header = $dataset['headers'][$column] ?? '';
                $typedRow[] = ['v' => $value, 't' => in_array($header, ['NIS', 'NISN'], true) ? 's' : (is_numeric($value) ? 'n' : 's')];
            }
            $typed[] = $typedRow;
        }
        return ['bytes' => $writer->buildXlsx($dataset['sheet'], $dataset['meta'], $dataset['headers'], $typed), 'filename' => $dataset['filename'] . '.xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    }

    public function exportRdmCsv($user, int $classId, int $mapelId, string $source, string $format): array
    {
        $dataset = $this->rdmDataset($user, $classId, $mapelId, $source, $format);
        $stream = fopen('php://temp', 'w+'); fputcsv($stream, $dataset['headers']);
        foreach ($dataset['data'] as $row) fputcsv($stream, array_map([$this, 'csvSafe'], $row));
        rewind($stream); $bytes = stream_get_contents($stream); fclose($stream);
        return ['bytes' => $bytes, 'filename' => $dataset['filename'] . '.csv', 'mime' => 'text/csv; charset=utf-8'];
    }
}
