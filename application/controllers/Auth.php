<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Auth_service.php';

/**
 * Auth — Clean, modular authentication controller replacing legacy obfuscated Auth.php.
 *
 * Supports:
 * - Multi-identifier login (username, email, phone number, or NIS) + password
 * - Password recovery via WhatsApp OTP or SMTP Email OTP
 * - Standard Ion Auth session lifecycle & CSRF protection
 */
class Auth extends CI_Controller
{
    public $data = [];

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library(['ion_auth', 'form_validation']);
        $this->load->library('Auth_service', null, 'auth_service');
        $this->load->helper(['url', 'language', 'form']);
        $this->form_validation->set_error_delimiters('', '');
        $this->lang->load('auth');
    }

    public function output_json($data, bool $encode = true, int $statusCode = 200)
    {
        if ($encode) $data = json_encode($data);
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output($data);
    }

    protected function csrfPayload(): array
    {
        return [
            'csrf_name' => $this->security->get_csrf_token_name(),
            'csrf_token' => $this->security->get_csrf_hash(),
        ];
    }

    protected function loadSetting()
    {
        if ($this->db->table_exists('setting')) {
            return $this->db->get_where('setting', ['id_setting' => 1])->row();
        }
        return null;
    }

    public function index()
    {
        if ($this->ion_auth->logged_in()) {
            $user = $this->ion_auth->user()->row();
            $role = $user ? $this->auth_service->primaryRole((int)$user->id) : '';
            redirect($role === 'orangtua' ? 'orangtua' : 'dashboard');
            return;
        }

        $this->data['setting'] = $this->loadSetting();
        $this->data['message'] = (validation_errors()) ? validation_errors() : $this->session->flashdata('message');
        $this->data['identity'] = [
            'name' => 'identity',
            'id' => 'identity',
            'type' => 'text',
            'placeholder' => 'Username, Email, atau No. HP',
            'autofocus' => 'autofocus',
            'class' => 'form-control',
            'value' => $this->form_validation->set_value('identity'),
        ];
        $this->data['password'] = [
            'name' => 'password',
            'id' => 'password',
            'type' => 'password',
            'placeholder' => 'Masukkan kata sandi',
            'class' => 'form-control',
        ];
        $this->data['open_forgot'] = $this->input->get('forgot') === '1';

        $this->load->view('_templates/auth/_header', $this->data);
        $this->load->view('auth/login', $this->data);
        $this->load->view('_templates/auth/_footer');
    }

    public function cek_login()
    {
        if ($this->input->method() !== 'post') {
            $this->output_json(['status' => false, 'failed' => 'Metode harus POST.'] + $this->csrfPayload(), true, 405);
            return;
        }

        $this->form_validation->set_rules('identity', 'Username / Email / No. HP', 'required|trim');
        $this->form_validation->set_rules('password', 'Password', 'required');

        if ($this->form_validation->run() === false) {
            $this->output_json([
                'status' => false,
                'invalid' => [
                    'identity' => form_error('identity'),
                    'password' => form_error('password'),
                ],
            ] + $this->csrfPayload());
            return;
        }

        $identity = trim((string)$this->input->post('identity', true));
        $password = (string)$this->input->post('password');
        $remember = (bool)$this->input->post('remember');

        $result = $this->auth_service->attemptLogin($identity, $password, $remember);
        $this->output_json($result + $this->csrfPayload());
    }

    public function cek_akses()
    {
        if (!$this->ion_auth->logged_in()) {
            $this->output_json(['status' => false, 'logged_in' => false], true, 401);
            return;
        }
        $user = $this->ion_auth->user()->row();
        if (!$user || (int)($user->active ?? 0) !== 1 || !$this->auth_service->isSessionFresh((int)$user->id, $user)) {
            $this->ion_auth->logout();
            $this->output_json(['status' => false, 'logged_in' => false, 'code' => 'UNAUTHENTICATED'], true, 401);
            return;
        }
        $this->output_json([
            'status' => true,
            'logged_in' => true,
            'user_id' => (int)$user->id,
            'role' => $this->auth_service->primaryRole((int)$user->id),
        ]);
    }

    public function logout()
    {
        $user = $this->ion_auth->user()->row();
        $userId = ($user && isset($user->id)) ? (int)$user->id : 0;
        $this->auth_service->logoutAudit($userId);
        $this->ion_auth->logout();
        if ($this->input->is_ajax_request()) {
            $this->output_json(['status' => true, 'message' => 'Berhasil keluar.']);
            return;
        }
        redirect('auth', 'refresh');
    }

    public function forgot_password()
    {
        redirect('auth?forgot=1');
    }

    public function forgot_lookup()
    {
        if ($this->input->method() !== 'post') {
            $this->output_json(['ok' => false, 'message' => 'Metode harus POST.'] + $this->csrfPayload(), true, 405);
            return;
        }
        $identifier = trim((string)$this->input->post('identity', true));
        if ($identifier === '') {
            $this->output_json(['ok' => false, 'message' => 'Masukkan Username, Email, atau No. HP Anda.'] + $this->csrfPayload(), true, 422);
            return;
        }
        $res = $this->auth_service->lookupResetChannels($identifier, (string)$this->input->ip_address());
        $http = !empty($res['ok']) ? 200 : (int)($res['http'] ?? 404);
        unset($res['http']);
        $this->output_json($res + $this->csrfPayload(), true, $http);
    }

    public function forgot_request()
    {
        if ($this->input->method() !== 'post') {
            $this->output_json(['ok' => false, 'message' => 'Metode harus POST.'] + $this->csrfPayload(), true, 405);
            return;
        }
        $identifier = trim((string)$this->input->post('identity', true));
        $channel = trim((string)$this->input->post('channel', true));
        if ($identifier === '' || $channel === '') {
            $this->output_json(['ok' => false, 'message' => 'Identitas dan metode pemulihan wajib diisi.'] + $this->csrfPayload(), true, 422);
            return;
        }
        $res = $this->auth_service->requestPasswordReset($identifier, $channel, (string)$this->input->ip_address());
        $http = !empty($res['ok']) ? 200 : (int)($res['http'] ?? 422);
        unset($res['http']);
        $this->output_json($res + $this->csrfPayload(), true, $http);
    }

    public function forgot_verify()
    {
        if ($this->input->method() !== 'post') {
            $this->output_json(['ok' => false, 'message' => 'Metode harus POST.'] + $this->csrfPayload(), true, 405);
            return;
        }
        $identifier = trim((string)$this->input->post('identity', true));
        $code = trim((string)$this->input->post('code', true));
        $newPassword = (string)$this->input->post('new_password');
        $confirmPassword = (string)$this->input->post('confirm_password');
        if ($confirmPassword !== '' && $newPassword !== $confirmPassword) {
            $this->output_json(['ok' => false, 'message' => 'Konfirmasi kata sandi baru tidak cocok.'] + $this->csrfPayload(), true, 422);
            return;
        }
        $res = $this->auth_service->verifyAndResetPassword($identifier, $code, $newPassword);
        $http = !empty($res['ok']) ? 200 : (int)($res['http'] ?? 422);
        unset($res['http']);
        $this->output_json($res + $this->csrfPayload(), true, $http);
    }

    public function change_password()
    {
        if (!$this->ion_auth->logged_in()) {
            $this->output_json(['status' => false, 'msg' => 'Sesi login tidak ditemukan.'], true, 401);
            return;
        }
        $old = (string)$this->input->post('old');
        $new = (string)$this->input->post('new');
        if (strlen($new) < 6) {
            $this->output_json(['status' => false, 'msg' => 'Kata sandi baru minimal 6 karakter.'], true, 422);
            return;
        }
        $identity = (string)$this->session->userdata('identity');
        $ok = $this->ion_auth->change_password($identity, $old, $new);
        if ($ok) {
            $user = $this->ion_auth->user()->row();
            $userId = $user ? (int)$user->id : (int)$this->session->userdata('user_id');
            $resetTs = time();
            $resetSeq = null;
            if ($userId > 0) {
                $resetTs = $this->auth_service->revokeUserSessionsOnPasswordChange($userId, 'self_change');
                $resetSeq = $this->auth_service->getCompletedResetCount($userId);
            }
            if (isset($this->session) && method_exists($this->session, 'set_userdata')) {
                $sessData = ['auth_password_ts' => $resetTs];
                if ($resetSeq !== null) {
                    $sessData['auth_reset_seq'] = $resetSeq;
                }
                $this->session->set_userdata($sessData);
            }
        }
        $this->output_json([
            'status' => (bool)$ok,
            'msg' => $ok ? 'Kata sandi berhasil diperbarui.' : trim(strip_tags((string)$this->ion_auth->errors())),
        ]);
    }
}
