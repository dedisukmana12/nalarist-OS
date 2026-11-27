<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keuanganinstitusi Controller
 * RKAS / e-RKAM (8 SNP), Buku Kas Umum (BOS/BOP/Pengeluaran Operasional), & Payroll GTK.
 */
class Keuanganinstitusi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('bendahara') && !$this->ion_auth->in_group('guru')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Keuanganinstitusi_model', 'ki');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManage(): bool
    {
        if ($this->ion_auth->is_admin() || $this->ion_auth->in_group('bendahara')) return true;
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 6], true); // Kepsek atau Ka TU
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

    public function index()
    {
        $tab = trim((string)$this->input->get('tab')) ?: 'rkas';
        $tahun = (int)$this->input->get('tahun') ?: (int)date('Y');
        $bulan = trim((string)$this->input->get('bulan')) ?: date('Y-m');

        $this->renderView('keuanganinstitusi/index.php', [
            'judul'        => 'Keuangan Institusi (RKAS / BOS / BKU & Payroll)',
            'subjudul'     => 'Perencanaan Anggaran 8 SNP, Buku Kas Umum Penerimaan & Pengeluaran Operasional, serta Penggajian GTK',
            'tab_aktif'    => $tab,
            'tahun_aktif'  => $tahun,
            'bulan_aktif'  => $bulan,
            'summary'      => $this->ki->getSummary($tahun),
            'rkas_list'    => $this->ki->getRkasList($tahun),
            'bku_list'     => $this->ki->getBkuList($tahun),
            'payroll_list' => $this->ki->getPayrollList($bulan),
            'can_manage'   => $this->canManage(),
        ]);
    }

    public function save_rkas()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        if (trim((string)$this->input->post('uraian_kegiatan')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Uraian kegiatan RKAS wajib diisi.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->ki->saveRkas(array_merge($this->input->post(null, true), ['created_by' => $user ? (int)$user->id : null]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Pos anggaran RKAS berhasil disimpan.']);
    }

    public function delete_rkas()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->ki->deleteRkas((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Pos RKAS dihapus.']);
    }

    public function save_bku()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        if (trim((string)$this->input->post('uraian')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Uraian transaksi BKU wajib diisi.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $post = $this->input->post(null, true);
        $post['created_by'] = $user ? (int)$user->id : null;
        $post['auto_approve'] = $this->ion_auth->is_admin();
        $id = $this->ki->saveBku($post);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Transaksi Buku Kas Umum berhasil dicatat.']);
    }

    public function approve_bku()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $user = $this->ion_auth->user()->row();
        $this->ki->approveBku((int)$this->input->post('id'), (string)$this->input->post('status'), $user ? (int)$user->id : 0);
        $this->outputJson(['status' => true, 'message' => 'Status persetujuan BKU diperbarui.']);
    }

    public function delete_bku()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->ki->deleteBku((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Transaksi BKU dihapus.']);
    }

    public function generate_payroll()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $bulan = trim((string)$this->input->post('bulan')) ?: date('Y-m');
        $user = $this->ion_auth->user()->row();
        $count = $this->ki->generatePayrollBulanan($bulan, $user ? (int)$user->id : 0);
        $this->outputJson(['status' => true, 'message' => "Draft payroll bulan {$bulan} dibuat untuk {$count} GTK baru."]);
    }

    public function save_payroll_item()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $id = (int)$this->input->post('id');
        if ($id <= 0) { $this->outputJson(['status' => false, 'message' => 'ID slip tidak valid.'], 400); return; }
        $this->ki->updatePayrollItem($id, $this->input->post(null, true));
        $this->outputJson(['status' => true, 'message' => 'Nominal slip gaji diperbarui.']);
    }

    public function bayar_payroll()
    {
        if (!$this->canManage()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $user = $this->ion_auth->user()->row();
        $ok = $this->ki->markPayrollPaid((int)$this->input->post('id'), $user ? (int)$user->id : 0);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Slip ditandai dibayar & dicatat otomatis ke BKU Pengeluaran.' : 'Slip tidak ditemukan atau sudah dibayar.']);
    }

    public function cetak_bku()
    {
        $tahun = (int)$this->input->get('tahun') ?: (int)date('Y');
        $this->load->view('keuanganinstitusi/cetak_bku.php', [
            'setting'  => $this->dashboard->getSetting(),
            'tahun'    => $tahun,
            'summary'  => $this->ki->getSummary($tahun),
            'bku_list' => $this->ki->getBkuList($tahun),
        ]);
    }

    public function cetak_slip($id = 0)
    {
        $slip = $this->ki->getPayrollById((int)$id);
        if (!$slip) { show_404(); return; }
        $this->load->view('keuanganinstitusi/cetak_slip.php', [
            'setting' => $this->dashboard->getSetting(),
            'slip'    => $slip,
        ]);
    }
}
