<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Useralumni — Administrator Management Controller for Alumni Users (Induk Alumni)
 * Menangani pengelolaan akun alumni yang mendaftar via WhatsApp OTP maupun input manual:
 * 1. Moderasi & Validasi Centang Biru (Badge Verified Alumni)
 * 2. Penangguhan / Pemblokiran Akun Fiktif atau Spam (Suspend Account)
 * 3. Penautan Akun ke Master Siswa / Buku Induk (Link to School Registry)
 * 4. Pendaftaran Manual & Ekspor Tracer Study
 */
class Useralumni extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth', 'form_validation']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Alumni_model', 'alumni');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in() || !$this->ion_auth->in_group('admin')) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak. Hanya Administrator yang diizinkan.'], 403);
                exit;
            }
            redirect('auth');
            exit;
        }
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    public function index()
    {
        $user = $this->ion_auth->user()->row();

        $keyword  = trim((string)$this->input->get('q', true));
        $angkatan = trim((string)$this->input->get('angkatan', true));
        $verif    = $this->input->get('verif', true);

        $metrics       = $this->alumni->getAlumniUserMetrics();
        $alumniList    = $this->alumni->getAllAlumniUsers($keyword, $angkatan, $verif);
        $angkatanList  = $this->alumni->getDistinctAngkatanList();
        $candidates    = $this->alumni->getCandidateStudents();

        $data = [
            'user'          => $user,
            'judul'         => 'User Management',
            'subjudul'      => 'Manajemen Akun Alumni & Moderasi Komunitas',
            'profile'       => $this->dashboard->getProfileAdmin($user->id),
            'setting'       => $this->dashboard->getSetting(),
            'tp'            => $this->dashboard->getTahun(),
            'tp_active'     => $this->dashboard->getTahunActive(),
            'smt'           => $this->dashboard->getSemester(),
            'smt_active'    => $this->dashboard->getSemesterActive(),
            'metrics'       => $metrics,
            'alumni_list'   => $alumniList,
            'angkatan_list' => $angkatanList,
            'candidates'    => $candidates,
            'filter_q'      => $keyword,
            'filter_angk'   => $angkatan,
            'filter_verif'  => $verif,
        ];

        $this->load->view('_templates/dashboard/_header.php', $data);
        $this->load->view('users/alumni/data.php', $data);
        $this->load->view('_templates/dashboard/_footer.php');
    }

    public function toggle_verification()
    {
        $id = (int)$this->input->post('id');
        if (!$id) {
            $this->outputJson(['status' => false, 'message' => 'ID alumni tidak valid.'], 400);
            return;
        }

        $newVal = $this->alumni->toggleVerification($id);
        $this->outputJson([
            'status'     => true,
            'is_verified'=> $newVal,
            'message'    => $newVal ? 'Badge centang biru (Verified Alumni) berhasil disematkan.' : 'Status verifikasi alumni telah dicabut.'
        ]);
    }

    public function toggle_status()
    {
        $id = (int)$this->input->post('id');
        if (!$id) {
            $this->outputJson(['status' => false, 'message' => 'ID alumni tidak valid.'], 400);
            return;
        }

        $newVal = $this->alumni->toggleStatus($id);
        $this->outputJson([
            'status'    => true,
            'is_active' => $newVal,
            'message'   => $newVal ? 'Akun alumni berhasil diaktifkan kembali.' : 'Akun alumni berhasil ditangguhkan / diblokir.'
        ]);
    }

    public function link_siswa()
    {
        $idAlumni = (int)$this->input->post('id_alumni');
        $idSiswa  = (int)$this->input->post('id_siswa');

        if (!$idAlumni) {
            $this->outputJson(['status' => false, 'message' => 'Data alumni tidak valid.'], 400);
            return;
        }

        $this->alumni->linkSiswa($idAlumni, $idSiswa ?: null);
        $this->outputJson([
            'status'  => true,
            'message' => $idSiswa ? 'Akun alumni berhasil ditautkan ke data siswa / buku induk.' : 'Tautan ke buku induk berhasil dilepas.'
        ]);
    }

    public function unlink_siswa()
    {
        $idAlumni = (int)$this->input->post('id_alumni');
        if (!$idAlumni) {
            $this->outputJson(['status' => false, 'message' => 'ID alumni tidak valid.'], 400);
            return;
        }

        $this->alumni->linkSiswa($idAlumni, null);
        $this->outputJson([
            'status'  => true,
            'message' => 'Tautan ke data buku induk berhasil dilepas.'
        ]);
    }

    public function save()
    {
        $nama        = trim((string)$this->input->post('nama_lengkap'));
        $noHp        = trim((string)$this->input->post('no_hp'));
        $tahunLulus  = trim((string)$this->input->post('tahun_lulus'));
        $statusKeg   = trim((string)$this->input->post('status_kegiatan'));
        $instansi    = trim((string)$this->input->post('instansi_kampus'));
        $kota        = trim((string)$this->input->post('kota_domisili'));
        $idEdit      = (int)$this->input->post('id_alumni');

        if (empty($nama) || empty($noHp) || empty($tahunLulus)) {
            $this->outputJson(['status' => false, 'message' => 'Nama lengkap, Nomor WhatsApp, dan Tahun Lulus wajib diisi.'], 400);
            return;
        }

        // Standarisasi nomor HP
        $cleanPhone = preg_replace('/[^0-9]/', '', $noHp);
        if (substr($cleanPhone, 0, 1) === '0') {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        $saveData = [
            'nama_lengkap'    => $nama,
            'no_hp'           => $cleanPhone,
            'tahun_lulus'     => $tahunLulus,
            'status_kegiatan' => !empty($statusKeg) ? $statusKeg : 'kuliah',
            'instansi_kampus' => $instansi ?: null,
            'kota_domisili'   => $kota ?: null,
            'is_verified'     => 1,
            'is_active'       => 1
        ];

        if ($idEdit > 0) {
            $saveData['id'] = $idEdit;
        }

        $this->alumni->saveAlumniUser($saveData);
        $this->outputJson([
            'status'  => true,
            'message' => $idEdit > 0 ? 'Data akun alumni berhasil diperbarui.' : 'Akun alumni baru berhasil didaftarkan.'
        ]);
    }

    public function delete()
    {
        $id = (int)$this->input->post('id');
        if (!$id) {
            $this->outputJson(['status' => false, 'message' => 'ID alumni tidak valid.'], 400);
            return;
        }

        $this->alumni->deleteAlumniUser($id);
        $this->outputJson([
            'status'  => true,
            'message' => 'Akun alumni dan seluruh rekaman aktivitas terkait berhasil dihapus.'
        ]);
    }

    public function export_csv()
    {
        $alumnis = $this->alumni->getAllAlumniUsers();

        $filename = 'Direktori_Alumni_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['No', 'Nama Lengkap', 'Nomor WhatsApp', 'Tahun Lulus/Angkatan', 'Status Kegiatan', 'Instansi/Kampus/Kantor', 'Kota Domisili', 'Status Verifikasi', 'Status Akun']);

        $no = 1;
        foreach ($alumnis as $a) {
            fputcsv($output, [
                $no++,
                $a->nama_lengkap,
                $a->no_hp,
                $a->tahun_lulus,
                ucfirst($a->status_kegiatan ?? 'kuliah'),
                $a->instansi_kampus ?? '-',
                $a->kota_domisili ?? '-',
                (int)$a->is_verified === 1 ? 'Verified (Centang Biru)' : 'Belum Diverifikasi',
                (int)($a->is_active ?? 1) === 1 ? 'Aktif' : 'Ditangguhkan (Suspended)'
            ]);
        }
        fclose($output);
        exit;
    }
}
