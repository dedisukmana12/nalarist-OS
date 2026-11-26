<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rdmexport — 1-Click Export Excel (.xlsx) Template Resmi RDM Kemenag & e-Rapor Kurikulum Merdeka
 */
class Rdmexport extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth', 'session', 'SimpleXlsxWriter']);
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan')) {
            redirect('dashboard');
            return;
        }
        $this->load->helper(['url', 'form']);
        $this->load->model('Dashboard_model', 'dashboard');
    }

    private function tpCtx(): array
    {
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        return ['tp' => $tp, 'smt' => $smt, 'id_tp' => $tp ? (int)$tp->id_tp : 0, 'id_smt' => $smt ? (int)$smt->id_smt : 0];
    }

    private function renderView(string $view, array $data): void
    {
        $user = $this->ion_auth->user()->row();
        $data['user']       = $user;
        $data['setting']    = $this->dashboard->getSetting();
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        if ($this->ion_auth->is_admin()) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header.php', $data);
            $this->load->view($view, $data);
            $this->load->view('_templates/dashboard/_footer.php');
        } else {
            $idTp  = $data['tp_active'] ? (int)$data['tp_active']->id_tp : 0;
            $idSmt = $data['smt_active'] ? (int)$data['smt_active']->id_smt : 0;
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header.php', $data);
            $this->load->view($view, $data);
            $this->load->view('members/guru/templates/footer.php');
        }
    }

    private function calcPredikat($nilai): string
    {
        $n = (float)$nilai;
        if ($n >= 90) return 'A';
        if ($n >= 80) return 'B';
        if ($n >= 70) return 'C';
        return $n > 0 ? 'D' : '-';
    }

    private function buildDeskripsi($nilai, $mapelName, $existing = ''): string
    {
        $existing = trim((string)$existing);
        if ($existing !== '') return $existing;
        $n = (float)$nilai;
        if ($n <= 0) return '';
        if ($n >= 90) return "Sangat baik dalam menguasai seluruh capaian kompetensi mata pelajaran {$mapelName}.";
        if ($n >= 80) return "Baik dalam memahami dan menerapkan materi mata pelajaran {$mapelName}.";
        if ($n >= 70) return "Cukup menguasai capaian kompetensi dasar {$mapelName}, perlu penguatan latihan mandiri.";
        return "Perlu bimbingan intensif untuk menuntaskan capaian kompetensi mata pelajaran {$mapelName}.";
    }

    private function collectScores(int $idKelas, int $idMapel, int $idTp, int $idSmt, string $source = 'gabungan'): array
    {
        $this->db->select('ms.id_siswa, ms.nis, ms.nisn, ms.nama, ms.jenis_kelamin, ms.tempat_lahir, ms.tanggal_lahir, ms.nohp_ayah, ms.nohp_ibu, mk.nama_kelas');
        $this->db->from('kelas_siswa ks');
        $this->db->join('master_siswa ms', 'ms.id_siswa = ks.id_siswa', 'inner');
        $this->db->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        $this->db->where(['ks.id_tp' => $idTp, 'ks.id_smt' => $idSmt]);
        if ($idKelas > 0) {
            $this->db->where('ks.id_kelas', $idKelas);
        }
        $students = $this->db->order_by('mk.nama_kelas', 'ASC')->order_by('ms.nama', 'ASC')->get()->result();
        if (!$students) return [];

        $mapelRow  = $idMapel > 0 ? $this->db->get_where('master_mapel', ['id_mapel' => $idMapel])->row() : null;
        $mapelName = $mapelRow ? $mapelRow->nama_mapel : 'Mata Pelajaran';

        // 1. Load Rapor Harian, PTS, Akhir
        $harianMap = []; $ptsMap = []; $akhirMap = [];
        if ($idMapel > 0 && $source !== 'cbt') {
            $w = ['id_mapel' => $idMapel, 'id_tp' => $idTp, 'id_smt' => $idSmt];
            if ($idKelas > 0) $w['id_kelas'] = $idKelas;
            foreach ($this->db->get_where('rapor_nilai_harian', $w)->result() as $r) $harianMap[(int)$r->id_siswa] = $r;
            foreach ($this->db->get_where('rapor_nilai_pts', $w)->result() as $r) $ptsMap[(int)$r->id_siswa] = $r;
            foreach ($this->db->get_where('rapor_nilai_akhir', $w)->result() as $r) $akhirMap[(int)$r->id_siswa] = $r;
        }

        // 2. Load CBT averages from cbt_nilai + cbt_rekap_nilai
        $cbtMap = [];
        if ($idMapel > 0 && $source !== 'rapor') {
            $qCbt = $this->db->query("
                SELECT cn.id_siswa,
                       AVG(COALESCE(cn.pg_nilai,0)+COALESCE(cn.kompleks_nilai,0)+COALESCE(cn.jodohkan_nilai,0)+COALESCE(cn.isian_nilai,0)+COALESCE(cn.essai_nilai,0)) AS avg_cbt,
                       COUNT(*) AS cnt_cbt
                FROM cbt_nilai cn
                JOIN cbt_jadwal cj ON cj.id_jadwal = cn.id_jadwal
                JOIN cbt_bank_soal cb ON cb.id_bank = cj.id_bank
                WHERE cb.bank_mapel_id = ?
                GROUP BY cn.id_siswa
            ", [$idMapel])->result();
            foreach ($qCbt as $c) {
                $cbtMap[(int)$c->id_siswa] = round((float)$c->avg_cbt, 1);
            }
        }

        $out = [];
        foreach ($students as $s) {
            $sid = (int)$s->id_siswa;
            $h   = $harianMap[$sid] ?? null;
            $pt  = $ptsMap[$sid] ?? null;
            $ak  = $akhirMap[$sid] ?? null;
            $cbt = $cbtMap[$sid] ?? null;

            $p1 = $h && is_numeric($h->p1) ? (float)$h->p1 : '';
            $p2 = $h && is_numeric($h->p2) ? (float)$h->p2 : '';
            $p3 = $h && is_numeric($h->p3) ? (float)$h->p3 : '';
            $p4 = $h && is_numeric($h->p4) ? (float)$h->p4 : '';
            $rataHarian = ($h && is_numeric($h->p_rata_rata) && (float)$h->p_rata_rata > 0) ? round((float)$h->p_rata_rata, 1) : '';
            $nilaiPts   = ($pt && (float)$pt->nilai > 0) ? round((float)$pt->nilai, 1) : '';
            $nilaiPas   = ($ak && (float)$ak->nilai > 0) ? round((float)$ak->nilai, 1) : '';
            $nilaiAkhir = ($ak && (float)$ak->akhir > 0) ? round((float)$ak->akhir, 1) : '';

            if ($source === 'cbt') {
                $rataHarian = $cbt !== null ? $cbt : '';
                $nilaiPas   = $cbt !== null ? $cbt : '';
                $nilaiAkhir = $cbt !== null ? $cbt : '';
            } elseif ($source === 'gabungan') {
                if ($nilaiPas === '' && $cbt !== null) $nilaiPas = $cbt;
                if ($rataHarian === '' && $cbt !== null) $rataHarian = $cbt;
                if ($nilaiAkhir === '') {
                    $parts = array_filter([$rataHarian, $nilaiPts, $nilaiPas], function ($v) { return $v !== '' && is_numeric($v); });
                    if ($parts) $nilaiAkhir = round(array_sum($parts) / count($parts), 1);
                }
            }

            $nisnClean = str_pad(preg_replace('/[^0-9]/', '', (string)$s->nisn), 10, '0', STR_PAD_LEFT);
            if ($nisnClean === '0000000000') $nisnClean = '';

            $out[] = (object)[
                'id_siswa'      => $sid,
                'nis'           => (string)$s->nis,
                'nisn'          => $nisnClean,
                'nama'          => $s->nama,
                'jk'            => $s->jenis_kelamin ?: '-',
                'tempat_lahir'  => $s->tempat_lahir ?: '-',
                'tanggal_lahir' => $s->tanggal_lahir ?: '-',
                'nama_kelas'    => $s->nama_kelas ?: '-',
                'nohp_ortu'     => $s->nohp_ayah ?: ($s->nohp_ibu ?: '-'),
                'p1'            => $p1,
                'p2'            => $p2,
                'p3'            => $p3,
                'p4'            => $p4,
                'rata_harian'   => $rataHarian,
                'nilai_pts'     => $nilaiPts,
                'nilai_pas'     => $nilaiPas,
                'nilai_cbt'     => $cbt !== null ? $cbt : '',
                'nilai_akhir'   => $nilaiAkhir,
                'predikat'      => $nilaiAkhir !== '' ? $this->calcPredikat($nilaiAkhir) : '-',
                'deskripsi'     => $this->buildDeskripsi($nilaiAkhir, $mapelName, $h ? $h->p_deskripsi : ''),
            ];
        }
        return $out;
    }

    public function index()
    {
        $ctx     = $this->tpCtx();
        $kelas   = $this->db->where(['id_tp' => $ctx['id_tp'], 'id_smt' => $ctx['id_smt']])->order_by('nama_kelas', 'ASC')->get('master_kelas')->result();
        $mapel   = $this->db->where('status', '1')->order_by('nama_mapel', 'ASC')->get('master_mapel')->result();

        $idKelas = (int)$this->input->get('kelas') ?: ($kelas ? (int)$kelas[0]->id_kelas : 0);
        $idMapel = (int)$this->input->get('mapel') ?: ($mapel ? (int)$mapel[0]->id_mapel : 0);
        $source  = in_array($this->input->get('source'), ['gabungan', 'rapor', 'cbt'], true) ? $this->input->get('source') : 'gabungan';
        $format  = in_array($this->input->get('format'), ['rdm_pas', 'rdm_harian', 'erapor_km', 'rdm_master_siswa'], true) ? $this->input->get('format') : 'rdm_pas';

        $rows = $this->collectScores($idKelas, $idMapel, $ctx['id_tp'], $ctx['id_smt'], $source);
        $filledCount = 0; $nisnOk = 0;
        foreach ($rows as $r) {
            if ($r->nilai_akhir !== '') $filledCount++;
            if ($r->nisn !== '') $nisnOk++;
        }

        $this->renderView('rapor/rdm_export.php', [
            'judul'        => '1-Click Export Excel RDM Kemenag & e-Rapor',
            'subjudul'     => 'Ekspor langsung nilai CBT & Rapor NOS ke format .xlsx siap unggah RDM Kemenag dan e-Rapor Kurikulum Merdeka',
            'kelas_list'   => $kelas,
            'mapel_list'   => $mapel,
            'id_kelas'     => $idKelas,
            'id_mapel'     => $idMapel,
            'source'       => $source,
            'format'       => $format,
            'rows'         => $rows,
            'filled_count' => $filledCount,
            'nisn_ok'      => $nisnOk,
        ]);
    }

    public function download()
    {
        $ctx     = $this->tpCtx();
        $idKelas = (int)$this->input->get('kelas');
        $idMapel = (int)$this->input->get('mapel');
        $source  = in_array($this->input->get('source'), ['gabungan', 'rapor', 'cbt'], true) ? $this->input->get('source') : 'gabungan';
        $format  = in_array($this->input->get('format'), ['rdm_pas', 'rdm_harian', 'erapor_km', 'rdm_master_siswa'], true) ? $this->input->get('format') : 'rdm_pas';

        $setting   = $this->dashboard->getSetting();
        $sekolah   = $setting && $setting->sekolah ? $setting->sekolah : 'Madrasah';
        $kelasRow  = $idKelas ? $this->db->get_where('master_kelas', ['id_kelas' => $idKelas])->row() : null;
        $mapelRow  = $idMapel ? $this->db->get_where('master_mapel', ['id_mapel' => $idMapel])->row() : null;
        $kelasNama = $kelasRow ? $kelasRow->nama_kelas : 'Semua_Kelas';
        $mapelNama = $mapelRow ? $mapelRow->nama_mapel : 'Mapel';
        $tpLabel   = ($ctx['tp']->tahun ?? '') . ' - ' . ($ctx['smt']->nama_smt ?? '');

        $rows = $this->collectScores($idKelas, $idMapel, $ctx['id_tp'], $ctx['id_smt'], $source);

        $meta = []; $headers = []; $dataRows = []; $widths = []; $sheet = 'RDM'; $filePrefix = 'RDM';

        if ($format === 'rdm_harian') {
            $sheet = 'RDM Nilai Harian';
            $filePrefix = 'RDM_Nilai_Harian';
            $meta = [
                ["TEMPLATE IMPOR NILAI HARIAN / SUMATIF RDM KEMENAG — {$sekolah}"],
                ["Kelas: {$kelasNama}", "Mata Pelajaran: {$mapelNama}", "TP/Semester: {$tpLabel}", "Sumber: " . strtoupper($source)],
                [''],
            ];
            $headers = ['No', 'NISN', 'NIS', 'Nama Siswa', 'PH-1', 'PH-2', 'PH-3', 'PH-4', 'Rata-Rata Harian', 'Keterangan'];
            $widths  = [6, 16, 20, 32, 10, 10, 10, 10, 16, 36];
            foreach ($rows as $i => $r) {
                $dataRows[] = [
                    ['v' => $i + 1, 't' => 'n'], ['v' => $r->nisn, 't' => 's'], ['v' => $r->nis, 't' => 's'], ['v' => $r->nama, 't' => 's'],
                    ['v' => $r->p1, 't' => 'n'], ['v' => $r->p2, 't' => 'n'], ['v' => $r->p3, 't' => 'n'], ['v' => $r->p4, 't' => 'n'],
                    ['v' => $r->rata_harian, 't' => 'n'], ['v' => $r->deskripsi, 't' => 's'],
                ];
            }
        } elseif ($format === 'erapor_km') {
            $sheet = 'e-Rapor KM';
            $filePrefix = 'eRapor_KM';
            $meta = [
                ["TEMPLATE IMPOR NILAI e-RAPOR KURIKULUM MERDEKA — {$sekolah}"],
                ["Kelas: {$kelasNama}", "Mata Pelajaran: {$mapelNama}", "TP/Semester: {$tpLabel}"],
                [''],
            ];
            $headers = ['No', 'NISN', 'Nama Peserta Didik', 'Nilai Akhir', 'Capaian Kompetensi Tertinggi', 'Capaian Kompetensi Perlu Bimbingan'];
            $widths  = [6, 16, 32, 14, 44, 38];
            foreach ($rows as $i => $r) {
                $bimbingan = ($r->nilai_akhir !== '' && (float)$r->nilai_akhir < 80) ? "Perlu penguatan konsep dasar pada {$mapelNama}." : '-';
                $dataRows[] = [
                    ['v' => $i + 1, 't' => 'n'], ['v' => $r->nisn, 't' => 's'], ['v' => $r->nama, 't' => 's'],
                    ['v' => $r->nilai_akhir, 't' => 'n'], ['v' => $r->deskripsi, 't' => 's'], ['v' => $bimbingan, 't' => 's'],
                ];
            }
        } elseif ($format === 'rdm_master_siswa') {
            $sheet = 'Master Siswa RDM';
            $filePrefix = 'Master_Siswa_RDM_EMIS';
            $meta = [
                ["DATA MASTER SISWA SIAP REKONSILIASI RDM / EMIS — {$sekolah}"],
                ["Kelas: {$kelasNama}", "TP/Semester: {$tpLabel}"],
                [''],
            ];
            $headers = ['No', 'NISN', 'NIS', 'Nama Lengkap', 'L/P', 'Tempat Lahir', 'Tanggal Lahir', 'Rombel / Kelas', 'No HP Ortu'];
            $widths  = [6, 16, 20, 32, 6, 18, 15, 14, 18];
            foreach ($rows as $i => $r) {
                $dataRows[] = [
                    ['v' => $i + 1, 't' => 'n'], ['v' => $r->nisn, 't' => 's'], ['v' => $r->nis, 't' => 's'], ['v' => $r->nama, 't' => 's'],
                    ['v' => $r->jk, 't' => 's'], ['v' => $r->tempat_lahir, 't' => 's'], ['v' => $r->tanggal_lahir, 't' => 's'],
                    ['v' => $r->nama_kelas, 't' => 's'], ['v' => $r->nohp_ortu, 't' => 's'],
                ];
            }
        } else {
            $sheet = 'RDM Nilai PAS Akhir';
            $filePrefix = 'RDM_Nilai_PAS_Akhir';
            $meta = [
                ["TEMPLATE IMPOR NILAI PAS / PAT & NILAI AKHIR RDM KEMENAG — {$sekolah}"],
                ["Kelas: {$kelasNama}", "Mata Pelajaran: {$mapelNama}", "TP/Semester: {$tpLabel}", "Sumber: " . strtoupper($source)],
                [''],
            ];
            $headers = ['No', 'NISN', 'NIS', 'Nama Siswa', 'Nilai Harian', 'Nilai PTS/STS', 'Nilai PAS/SAS', 'Nilai Akhir', 'Predikat', 'Deskripsi Capaian'];
            $widths  = [6, 16, 20, 32, 13, 13, 13, 13, 10, 44];
            foreach ($rows as $i => $r) {
                $dataRows[] = [
                    ['v' => $i + 1, 't' => 'n'], ['v' => $r->nisn, 't' => 's'], ['v' => $r->nis, 't' => 's'], ['v' => $r->nama, 't' => 's'],
                    ['v' => $r->rata_harian, 't' => 'n'], ['v' => $r->nilai_pts, 't' => 'n'], ['v' => $r->nilai_pas, 't' => 'n'],
                    ['v' => $r->nilai_akhir, 't' => 'n'], ['v' => $r->predikat, 't' => 's'], ['v' => $r->deskripsi, 't' => 's'],
                ];
            }
        }

        $xlsxBin  = $this->simplexlsxwriter->buildXlsx($sheet, $meta, $headers, $dataRows, $widths);
        $safeFile = preg_replace('/[^A-Za-z0-9_\-]/', '_', "{$filePrefix}_{$kelasNama}_{$mapelNama}_" . date('Ymd')) . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $safeFile . '"');
        header('Content-Length: ' . strlen($xlsxBin));
        header('Cache-Control: max-age=0');
        echo $xlsxBin;
        exit;
    }
}
