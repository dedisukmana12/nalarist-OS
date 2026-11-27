<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Persuratan Controller — Tata Usaha & Persuratan Digital (E-Surat)
 * Agenda Surat Masuk/Keluar, Penomoran Otomatis, Disposisi Kepala Sekolah,
 * Generator Surat Template, dan Verifikasi Keaslian QR Publik.
 */
class Persuratan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $method = strtolower((string)$this->router->fetch_method());
        if ($method === 'verifikasi') {
            $this->load->model('Dashboard_model', 'dashboard');
            $this->load->model('Persuratan_model', 'surat');
            return;
        }
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Persuratan_model', 'surat');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManageTu(): bool
    {
        if ($this->ion_auth->is_admin()) return true;
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2, 6], true); // Kepsek, Waka, Ka TU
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

    private function getSchoolCode(): string
    {
        $setting = $this->dashboard->getSetting();
        $name = trim((string)($setting->sekolah ?? 'NOS'));
        $words = preg_split('/\s+/', $name);
        $code = '';
        foreach ($words as $w) {
            if ($w !== '') $code .= strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 1));
        }
        return substr($code ?: 'NOS', 0, 6);
    }

    public function index()
    {
        $tab = trim((string)$this->input->get('tab')) ?: 'keluar';
        $tahun = (int)$this->input->get('tahun') ?: (int)date('Y');
        $q = trim((string)$this->input->get('q'));

        $suratMasuk = $this->surat->getSuratList('masuk', $tahun, $q);
        $suratKeluar = $this->surat->getSuratList('keluar', $tahun, $q);
        $disposisiList = $this->surat->getDisposisiList(100);
        $klasifikasi = $this->surat->getKlasifikasiList();
        $templates = $this->surat->getTemplateList();
        $nextNomor = $this->surat->generateNextNomor('421', $this->getSchoolCode(), $tahun);

        $siswaList = $this->db->select('id_siswa, nama, nis, nisn')->order_by('nama', 'ASC')->limit(400)->get('master_siswa')->result();
        $guruList = $this->db->select('id_guru, nama_guru, nip')->order_by('nama_guru', 'ASC')->get('master_guru')->result();

        $this->renderView('persuratan/index.php', [
            'judul'            => 'Tata Usaha & Persuratan Digital (E-Surat)',
            'subjudul'         => 'Agenda Surat Masuk/Keluar, Penomoran Otomatis, Disposisi Kepala Sekolah & Verifikasi QR',
            'tab_aktif'        => $tab,
            'tahun_aktif'      => $tahun,
            'search_q'         => $q,
            'stats'            => $this->surat->getStats($tahun),
            'surat_masuk'      => $suratMasuk,
            'surat_keluar'     => $suratKeluar,
            'disposisi_list'   => $disposisiList,
            'klasifikasi_list' => $klasifikasi,
            'template_list'    => $templates,
            'next_nomor'       => $nextNomor,
            'siswa_list'       => $siswaList,
            'guru_list'        => $guruList,
            'can_manage'       => $this->canManageTu(),
        ]);
    }

    public function next_nomor()
    {
        $kode = trim((string)$this->input->get('kode')) ?: '421';
        $tahun = (int)$this->input->get('tahun') ?: (int)date('Y');
        $res = $this->surat->generateNextNomor($kode, $this->getSchoolCode(), $tahun);
        $this->outputJson(['status' => true, 'nomor_surat' => $res['nomor_surat'], 'nomor_urut' => $res['nomor_urut']]);
    }

    public function save_surat()
    {
        if (!$this->canManageTu()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Kepsek / Kepala TU yang berwenang mengelola surat.'], 403);
            return;
        }
        $perihal = trim((string)$this->input->post('perihal'));
        $tujuan = trim((string)$this->input->post('pengirim_tujuan'));
        if ($perihal === '' || $tujuan === '') {
            $this->outputJson(['status' => false, 'message' => 'Perihal dan Pengirim/Tujuan surat wajib diisi.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $post = $this->input->post();
        $post['school_code'] = $this->getSchoolCode();
        $post['created_by'] = $user ? (int)$user->id : null;

        $id = $this->surat->saveSurat($post);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Dokumen surat berhasil dicatat.']);
    }

    public function delete_surat()
    {
        if (!$this->canManageTu()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $id = (int)$this->input->post('id');
        if ($id <= 0) {
            $this->outputJson(['status' => false, 'message' => 'ID surat tidak valid.'], 400);
            return;
        }
        $this->surat->deleteSurat($id);
        $this->outputJson(['status' => true, 'message' => 'Surat berhasil dihapus dari agenda.']);
    }

    public function save_disposisi()
    {
        if (!$this->canManageTu()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya pimpinan/TU yang dapat menerbitkan disposisi.'], 403);
            return;
        }
        $idSurat = (int)$this->input->post('id_surat');
        $instruksi = trim((string)$this->input->post('instruksi'));
        if ($idSurat <= 0 || $instruksi === '') {
            $this->outputJson(['status' => false, 'message' => 'Pilih surat dan isi instruksi disposisi.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->surat->saveDisposisi(array_merge($this->input->post(null, true), [
            'dari_user_id' => $user ? (int)$user->id : null,
        ]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Lembar disposisi berhasil diterbitkan.']);
    }

    public function update_disposisi()
    {
        $id = (int)$this->input->post('id');
        $status = trim((string)$this->input->post('status_tindak_lanjut'));
        $catatan = trim((string)$this->input->post('catatan_pelaksana'));
        if ($id <= 0) {
            $this->outputJson(['status' => false, 'message' => 'ID disposisi tidak valid.'], 400);
            return;
        }
        $this->surat->updateDisposisi($id, $status, $catatan);
        $this->outputJson(['status' => true, 'message' => 'Status tindak lanjut disposisi diperbarui.']);
    }

    public function generate_from_template()
    {
        if (!$this->canManageTu()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $tplId = (int)$this->input->post('id_template');
        $tpl = $this->db->get_where('tu_template_surat', ['id' => $tplId])->row();
        if (!$tpl) {
            $this->outputJson(['status' => false, 'message' => 'Template surat tidak ditemukan.'], 404);
            return;
        }

        $setting = $this->dashboard->getSetting();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idSiswa = (int)$this->input->post('id_siswa');
        $idGuru = (int)$this->input->post('id_guru');
        $ketTambahan = trim((string)$this->input->post('keterangan_tambahan')) ?: '-';
        $tujuan = trim((string)$this->input->post('pengirim_tujuan'));

        $siswa = $idSiswa > 0 ? $this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row() : null;
        $guru = $idGuru > 0 ? $this->db->get_where('master_guru', ['id_guru' => $idGuru])->row() : null;

        $kelasNama = '-';
        if ($siswa && $tp && $smt) {
            $ks = $this->db->select('mk.nama_kelas')
                ->from('kelas_siswa ks')
                ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
                ->where(['ks.id_siswa' => $idSiswa, 'ks.id_tp' => (int)$tp->id_tp, 'ks.id_smt' => (int)$smt->id_smt])
                ->get()->row();
            if ($ks && !empty($ks->nama_kelas)) $kelasNama = $ks->nama_kelas;
        }

        $replacements = [
            '{{SEKOLAH}}'             => html_escape($setting->sekolah ?? 'Sekolah / Madrasah'),
            '{{TAHUN_PELAJARAN}}'     => html_escape($tp->tahun ?? date('Y') . '/' . (date('Y') + 1)),
            '{{NAMA_SISWA}}'          => html_escape($siswa->nama ?? '-'),
            '{{NIS}}'                 => html_escape($siswa->nis ?? '-'),
            '{{NISN}}'                => html_escape($siswa->nisn ?? '-'),
            '{{KELAS}}'               => html_escape($kelasNama),
            '{{NAMA_GURU}}'           => html_escape($guru->nama_guru ?? '-'),
            '{{NIP_GURU}}'            => html_escape($guru->nip ?? '-'),
            '{{KETERANGAN_TAMBAHAN}}' => html_escape($ketTambahan),
        ];

        $body = strtr((string)$tpl->body_html, $replacements);
        if ($tujuan === '') {
            $tujuan = $siswa ? $siswa->nama : ($guru ? $guru->nama_guru : 'Orang Tua / Wali Peserta Didik');
        }

        $user = $this->ion_auth->user()->row();
        $id = $this->surat->saveSurat([
            'jenis'            => 'keluar',
            'kode_klasifikasi' => $tpl->kode_klasifikasi,
            'tanggal_surat'    => date('Y-m-d'),
            'pengirim_tujuan'  => $tujuan,
            'perihal'          => $tpl->perihal_default,
            'ringkasan'        => $ketTambahan,
            'sifat'            => 'biasa',
            'status'           => 'selesai',
            'isi_surat_html'   => $body,
            'id_siswa_terkait' => $idSiswa ?: null,
            'id_guru_terkait'  => $idGuru ?: null,
            'school_code'      => $this->getSchoolCode(),
            'created_by'       => $user ? (int)$user->id : null,
        ]);

        $this->outputJson([
            'status'    => true,
            'id'        => $id,
            'cetak_url' => base_url('persuratan/cetak/' . $id),
            'message'   => 'Surat resmi berhasil digenerate dengan nomor otomatis & token QR verifikasi.',
        ]);
    }

    public function cetak($id = 0)
    {
        $row = $this->surat->getSuratById((int)$id);
        if (!$row) {
            show_404();
            return;
        }
        $this->load->view('persuratan/cetak.php', [
            'setting'    => $this->dashboard->getSetting(),
            'surat'      => $row,
            'verify_url' => base_url('persuratan/verifikasi/' . $row->verify_token),
        ]);
    }

    public function verifikasi($token = '')
    {
        $tokenClean = preg_replace('/[^a-f0-9]/i', '', (string)$token);
        $row = $tokenClean !== '' ? $this->surat->getSuratByToken($tokenClean) : null;
        $this->load->view('persuratan/verifikasi.php', [
            'setting' => $this->dashboard->getSetting(),
            'surat'   => $row,
            'token'   => $tokenClean,
        ]);
    }
}
