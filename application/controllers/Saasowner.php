<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Saasowner — Panel Super-Admin SaaS Owner (1-Click Provisioning, Billing & Domain)
 */
class Saasowner extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['session']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Saasowner_model', 'owner');
    }

    private function requireOwner()
    {
        if (!$this->session->userdata('nos_saas_owner_id')) {
            redirect('saasowner/login');
            exit;
        }
    }

    public function login()
    {
        if ($this->session->userdata('nos_saas_owner_id')) {
            redirect('saasowner');
            return;
        }
        $err = '';
        if ($this->input->method() === 'post') {
            $u = $this->input->post('username', true);
            $p = $this->input->post('password');
            $admin = $this->owner->authenticate($u, $p);
            if ($admin) {
                $this->session->set_userdata('nos_saas_owner_id', (int)$admin->id);
                $this->session->set_userdata('nos_saas_owner_nama', $admin->nama);
                redirect('saasowner');
                return;
            }
            $err = 'Username atau password SaaS Owner salah.';
        }
        $this->load->view('saas/owner_login', ['error' => $err]);
    }

    public function logout()
    {
        $this->session->unset_userdata(['nos_saas_owner_id', 'nos_saas_owner_nama']);
        redirect('saasowner/login');
    }

    public function index()
    {
        $this->requireOwner();
        $this->load->view('saas/owner_dashboard', [
            'owner_nama'  => $this->session->userdata('nos_saas_owner_nama') ?: 'SaaS Owner',
            'stats'       => $this->owner->getDashboardStats(),
            'packages'    => $this->owner->getPackages(),
            'tenants'     => $this->owner->getTenants(),
            'ai_cfg'      => $this->owner->getCentralAiConfig(),
            'base_domain' => defined('NOS_SAAS_BASE_DOMAIN') && trim((string)NOS_SAAS_BASE_DOMAIN) !== ''
                ? NOS_SAAS_BASE_DOMAIN
                : (string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')),
        ]);
    }

    public function save_ai_config()
    {
        $this->requireOwner();
        if ($this->input->method() === 'post') {
            $this->owner->saveCentralAiConfig((array)$this->input->post());
            $this->session->set_flashdata('owner_flash', 'Konfigurasi Managed AI Terpusat berhasil disimpan.');
        }
        redirect('saasowner');
    }

    public function topup_ai()
    {
        $this->requireOwner();
        if ($this->input->method() === 'post') {
            $id  = (int)$this->input->post('tenant_id');
            $amt = (int)$this->input->post('amount');
            $this->owner->topupAiCredit($id, $amt);
            $this->session->set_flashdata('owner_flash', "Berhasil menambah {$amt} kredit AI tambahan.");
        }
        redirect('saasowner');
    }

    public function provision()
    {
        $this->requireOwner();
        if ($this->input->method() !== 'post') {
            redirect('saasowner');
            return;
        }
        $res = $this->owner->provisionTenant((array)$this->input->post());
        $this->session->set_flashdata('owner_flash', $res['message']);
        redirect('saasowner');
    }

    public function update_tenant()
    {
        $this->requireOwner();
        if ($this->input->method() === 'post') {
            $id = (int)$this->input->post('id');
            $this->owner->updateTenant($id, (array)$this->input->post());
            $this->session->set_flashdata('owner_flash', 'Status / paket sekolah berhasil diperbarui.');
        }
        redirect('saasowner');
    }

    public function add_domain()
    {
        $this->requireOwner();
        if ($this->input->method() === 'post') {
            $ok = $this->owner->addDomain(
                (int)$this->input->post('tenant_id'),
                $this->input->post('domain', true),
                1,
                (int)$this->input->post('domain_price_sell')
            );
            $this->session->set_flashdata('owner_flash', $ok ? 'Custom domain berhasil ditambahkan.' : 'Domain sudah digunakan atau tidak valid.');
        }
        redirect('saasowner');
    }
}
