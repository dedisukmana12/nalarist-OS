<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Komunikasi — School-Side Inbox for Parent Chats, Chat Blast Broadcast & Dynamic AI CS FAQ
 * Roles: Admin, Waka Kesiswaan, Guru BK, Guru / Wali Kelas
 */
class Komunikasi extends CI_Controller
{
    private $isAdmin = false;
    private $canManageFaq = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Komunikasi_model', 'komunikasi');
        $this->load->model('Orangtua_model', 'orangtua');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in()) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
                exit;
            }
            redirect('auth');
            exit;
        }

        $this->isAdmin = $this->ion_auth->in_group('admin');
        $isKesiswaan   = $this->ion_auth->in_group('kesiswaan');
        $isBk          = $this->ion_auth->in_group('bk');
        $isGuru        = $this->ion_auth->in_group('guru');

        if (!$this->isAdmin && !$isKesiswaan && !$isBk && !$isGuru) {
            redirect('dashboard');
            exit;
        }

        $this->canManageFaq = ($this->isAdmin || $isKesiswaan);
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
        $user   = $this->ion_auth->user()->row();
        $tp     = $this->dashboard->getTahunActive();
        $smt    = $this->dashboard->getSemesterActive();
        $idTp   = $tp ? (int)$tp->id_tp : 0;
        $idSmt  = $smt ? (int)$smt->id_smt : 0;
        $tujuan = trim((string)$this->input->get('tujuan', true));

        $data = [
            'user'           => $user,
            'judul'          => 'Komunikasi Orang Tua',
            'subjudul'       => 'Inbox Chat Ortu, Chat Blast & FAQ NOS Care AI',
            'setting'        => $this->dashboard->getSetting(),
            'tp'             => $this->dashboard->getTahun(),
            'tp_active'      => $tp,
            'smt'            => $this->dashboard->getSemester(),
            'smt_active'     => $smt,
            'can_manage_faq' => $this->canManageFaq,
            'threads'        => $this->komunikasi->getSchoolInboxThreads($tujuan),
            'blasts'         => $this->komunikasi->getSchoolBlastsWithStats(40),
            'faqs'           => $this->komunikasi->getFaqs(false),
            'classes'        => $this->komunikasi->getActiveClasses($idTp, $idSmt),
            'students'       => $this->orangtua->getAllStudentsSimple(),
            'filter_tujuan'  => $tujuan,
        ];

        if ($this->isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header.php', $data);
            $this->load->view('komunikasi/index.php', $data);
            $this->load->view('_templates/dashboard/_footer.php');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header.php', $data);
            $this->load->view('komunikasi/index.php', $data);
            $this->load->view('members/guru/templates/footer.php');
        }
    }

    public function thread_messages($threadId = 0)
    {
        $thread = $this->komunikasi->getThreadById((int)$threadId);
        if (!$thread) {
            $this->outputJson(['status' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
            return;
        }
        $msgs = $this->komunikasi->getMessages($thread->id, 100);
        $this->outputJson([
            'status'   => true,
            'thread'   => $thread,
            'messages' => $msgs,
        ]);
    }

    public function reply_thread()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $user     = $this->ion_auth->user()->row();
        $threadId = (int)$this->input->post('thread_id');
        $message  = trim((string)$this->input->post('message', true));

        if ($threadId <= 0 || $message === '') {
            $this->outputJson(['status' => false, 'message' => 'Pesan balasan tidak boleh kosong.']);
            return;
        }

        $thread = $this->komunikasi->getThreadById($threadId);
        if (!$thread) {
            $this->outputJson(['status' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
            return;
        }

        $this->komunikasi->addMessage($threadId, 'school', $user->id, $message);
        $this->komunikasi->updateThreadStatus($threadId, 'dibalas');

        $this->outputJson(['status' => true, 'message' => 'Balasan terkirim ke orang tua.']);
    }

    public function close_thread()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $threadId = (int)$this->input->post('thread_id');
        $ok = $this->komunikasi->updateThreadStatus($threadId, 'selesai');
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Tiket percakapan ditandai selesai.' : 'Gagal memperbarui status.']);
    }

    public function send_blast()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $user       = $this->ion_auth->user()->row();
        $judul      = trim((string)$this->input->post('judul', true));
        $pesan      = trim((string)$this->input->post('pesan', true));
        $targetType = trim((string)$this->input->post('target_type', true));
        $targetId   = ($targetType === 'kelas')
            ? (int)$this->input->post('target_kelas_id')
            : (($targetType === 'siswa') ? (int)$this->input->post('target_siswa_id') : null);

        if ($judul === '' || $pesan === '') {
            $this->outputJson(['status' => false, 'message' => 'Judul dan isi pesan blast wajib diisi.']);
            return;
        }
        if (($targetType === 'kelas' || $targetType === 'siswa') && empty($targetId)) {
            $this->outputJson(['status' => false, 'message' => 'Pilih target kelas atau siswa terlebih dahulu.']);
            return;
        }

        $id = $this->komunikasi->createBlast($user->id, $judul, $pesan, $targetType, $targetId);
        $this->outputJson(['status' => $id > 0, 'message' => 'Chat Blast berhasil dikirim ke Portal Orang Tua.']);
    }

    public function store_faq()
    {
        if ($this->input->method() !== 'post' || !$this->canManageFaq) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $kat = trim((string)$this->input->post('kategori', true)) ?: 'Umum';
        $q   = trim((string)$this->input->post('pertanyaan', true));
        $a   = trim((string)$this->input->post('jawaban', true));
        if ($q === '' || $a === '') {
            $this->outputJson(['status' => false, 'message' => 'Pertanyaan dan jawaban wajib diisi.']);
            return;
        }
        $ok = $this->komunikasi->saveFaq(['kategori' => $kat, 'pertanyaan' => $q, 'jawaban' => $a, 'aktif' => 1]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'FAQ NOS Care ditambahkan.' : 'Gagal menyimpan FAQ.']);
    }

    public function update_faq()
    {
        if ($this->input->method() !== 'post' || !$this->canManageFaq) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $id  = (int)$this->input->post('id');
        $kat = trim((string)$this->input->post('kategori', true)) ?: 'Umum';
        $q   = trim((string)$this->input->post('pertanyaan', true));
        $a   = trim((string)$this->input->post('jawaban', true));
        if ($id <= 0 || $q === '' || $a === '') {
            $this->outputJson(['status' => false, 'message' => 'Data FAQ tidak lengkap.']);
            return;
        }
        $ok = $this->komunikasi->updateFaq($id, ['kategori' => $kat, 'pertanyaan' => $q, 'jawaban' => $a]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'FAQ diperbarui.' : 'Gagal memperbarui FAQ.']);
    }

    public function delete_faq()
    {
        if ($this->input->method() !== 'post' || !$this->canManageFaq) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && $this->komunikasi->deleteFaq($id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'FAQ dihapus.' : 'Gagal menghapus FAQ.']);
    }
}
