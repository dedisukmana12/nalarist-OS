<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Userorangtua — Admin Management Controller for Parent Accounts (NOS Parent)
 */
class Userorangtua extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth', 'form_validation']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Orangtua_model', 'orangtua');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in() || !$this->ion_auth->in_group('admin')) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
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
        $data = [
            'user'       => $user,
            'judul'      => 'User Management',
            'subjudul'   => 'Akun Orang Tua / Wali',
            'profile'    => $this->dashboard->getProfileAdmin($user->id),
            'setting'    => $this->dashboard->getSetting(),
            'tp'         => $this->dashboard->getTahun(),
            'tp_active'  => $this->dashboard->getTahunActive(),
            'smt'        => $this->dashboard->getSemester(),
            'smt_active' => $this->dashboard->getSemesterActive(),
            'parents'    => $this->orangtua->getAllParentsWithChildren(),
            'students'   => $this->orangtua->getAllStudentsSimple(),
        ];

        $this->load->view('_templates/dashboard/_header.php', $data);
        $this->load->view('users/orangtua/data.php', $data);
        $this->load->view('_templates/dashboard/_footer.php');
    }

    public function create()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $nama      = trim((string)$this->input->post('nama', true));
        $rawPhone  = trim((string)$this->input->post('phone', true));
        $password  = (string)$this->input->post('password');
        $hubungan  = trim((string)$this->input->post('hubungan', true));
        $siswaIds  = $this->input->post('siswa_ids');

        $normPhone = $this->orangtua->normalizePhone($rawPhone);
        if ($nama === '' || strlen($normPhone) < 9) {
            $this->outputJson(['status' => false, 'message' => 'Nama dan Nomor HP (minimal 9 digit) wajib diisi.']);
            return;
        }
        if (strlen($password) < 6) {
            $this->outputJson(['status' => false, 'message' => 'Password minimal 6 karakter.']);
            return;
        }
        if (!is_array($siswaIds) || empty($siswaIds)) {
            $this->outputJson(['status' => false, 'message' => 'Pilih minimal satu siswa untuk dihubungkan.']);
            return;
        }
        if ($this->ion_auth->username_check($normPhone)) {
            $this->outputJson(['status' => false, 'message' => 'Nomor HP ' . $normPhone . ' sudah terdaftar sebagai akun.']);
            return;
        }

        $groupId = $this->orangtua->getOrangtuaGroupId();
        $email   = $normPhone . '@parent.nos.local';
        $extra   = [
            'first_name' => substr($nama, 0, 50),
            'last_name'  => '',
            'phone'      => $normPhone,
            'company'    => 'Orang Tua Siswa',
        ];

        $userId = $this->ion_auth->register($normPhone, $password, $email, $extra, [$groupId]);
        if (!$userId) {
            $this->outputJson(['status' => false, 'message' => strip_tags((string)$this->ion_auth->errors())]);
            return;
        }

        $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        foreach ($siswaIds as $idx => $sid) {
            $sid = (int)$sid;
            if ($sid > 0) {
                $this->orangtua->linkParentToStudent($userId, $sid, $hubungan, $idx === 0 ? 1 : 0);
            }
        }

        $this->outputJson(['status' => true, 'message' => 'Akun orang tua berhasil dibuat.']);
    }

    /**
     * Bulk auto-generate parent accounts from master_siswa phone numbers.
     */
    public function auto_generate()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $rows = $this->db->select('id_siswa, nama, nama_ayah, nohp_ayah, nama_ibu, nohp_ibu, nama_wali, nohp_wali')
            ->from('master_siswa')
            ->where("(nohp_ayah != '' OR nohp_ibu != '' OR nohp_wali != '')", null, false)
            ->get()
            ->result();

        if (empty($rows)) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Belum ada data nomor HP Ayah/Ibu/Wali yang terisi pada Data Siswa.',
            ]);
            return;
        }

        $groupId = $this->orangtua->getOrangtuaGroupId();
        $created = 0;
        $linked  = 0;

        foreach ($rows as $s) {
            $phone = '';
            $rel   = 'wali';
            $pname = '';

            if ($this->orangtua->normalizePhone($s->nohp_ayah) !== '') {
                $phone = $this->orangtua->normalizePhone($s->nohp_ayah);
                $rel   = 'ayah';
                $pname = trim((string)$s->nama_ayah);
            } elseif ($this->orangtua->normalizePhone($s->nohp_ibu) !== '') {
                $phone = $this->orangtua->normalizePhone($s->nohp_ibu);
                $rel   = 'ibu';
                $pname = trim((string)$s->nama_ibu);
            } elseif ($this->orangtua->normalizePhone($s->nohp_wali) !== '') {
                $phone = $this->orangtua->normalizePhone($s->nohp_wali);
                $rel   = 'wali';
                $pname = trim((string)$s->nama_wali);
            }

            if (strlen($phone) < 9) {
                continue;
            }
            if ($pname === '') {
                $pname = 'Orang Tua ' . $s->nama;
            }

            $existing = $this->db->get_where('users', ['username' => $phone])->row();
            if ($existing) {
                $userId = (int)$existing->id;
            } else {
                $userId = $this->ion_auth->register($phone, $phone, $phone . '@parent.nos.local', [
                    'first_name' => substr($pname, 0, 50),
                    'last_name'  => '',
                    'phone'      => $phone,
                    'company'    => 'Orang Tua Siswa',
                ], [$groupId]);
                if ($userId) {
                    $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);
                    $created++;
                }
            }

            if ($userId) {
                $this->orangtua->linkParentToStudent($userId, $s->id_siswa, $rel, 1);
                $linked++;
            }
        }

        $this->outputJson([
            'status'  => true,
            'message' => "Selesai: {$created} akun baru dibuat (password default = Nomor HP), {$linked} relasi anak ditautkan.",
        ]);
    }

    public function toggle_active()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $userId = (int)$this->input->post('user_id');
        $active = (int)$this->input->post('active') ? 1 : 0;

        if ($userId <= 0 || !$this->ion_auth->in_group('orangtua', $userId)) {
            $this->outputJson(['status' => false, 'message' => 'Akun orang tua tidak ditemukan.']);
            return;
        }

        $this->db->where('id', $userId)->update('users', ['active' => $active]);
        $this->outputJson(['status' => true, 'message' => $active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.']);
    }

    public function reset_password()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $userId = (int)$this->input->post('user_id');
        $newPwd = (string)$this->input->post('password');

        if ($userId <= 0 || !$this->ion_auth->in_group('orangtua', $userId)) {
            $this->outputJson(['status' => false, 'message' => 'Akun orang tua tidak ditemukan.']);
            return;
        }
        if (strlen($newPwd) < 6) {
            $this->outputJson(['status' => false, 'message' => 'Password baru minimal 6 karakter.']);
            return;
        }

        $ok = $this->ion_auth->update($userId, ['password' => $newPwd]);
        $this->outputJson(['status' => (bool)$ok, 'message' => $ok ? 'Password berhasil diperbarui.' : 'Gagal memperbarui password.']);
    }

    public function delete()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $userId = (int)$this->input->post('user_id');
        if ($userId <= 0 || !$this->ion_auth->in_group('orangtua', $userId)) {
            $this->outputJson(['status' => false, 'message' => 'Akun orang tua tidak ditemukan.']);
            return;
        }

        $this->db->delete('parent_siswa', ['user_id' => $userId]);
        $this->ion_auth->delete_user($userId);
        $this->outputJson(['status' => true, 'message' => 'Akun orang tua dihapus.']);
    }
}
