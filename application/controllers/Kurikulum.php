<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kurikulum Controller
 * Living Curriculum Engine: Penyusunan & Integrasi KURMA (Kemenag) & KSP (Dinas)
 */
class Kurikulum extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kurikulum_model', 'kurikulum');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function renderAdminView(string $view, array $data): void
    {
        $user = $this->ion_auth->user()->row();
        $data['user']       = $user;
        $data['profile']    = $this->dashboard->getProfileAdmin($user->id);
        $data['setting']    = $this->dashboard->getSetting();
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->load->view('_templates/dashboard/_header.php', $data);
        $this->load->view($view, $data);
        $this->load->view('_templates/dashboard/_footer.php');
    }

    private function getActiveContext(): array
    {
        $setting = $this->dashboard->getSetting();
        $tp      = $this->dashboard->getTahunActive();
        $smt     = $this->dashboard->getSemesterActive();
        $idTp    = $tp ? (int)$tp->id_tp : 0;
        $idSmt   = $smt ? (int)$smt->id_smt : 0;

        // Pastikan Atomic Canonical KB & AI Skills tersedia
        $this->kurikulum->ensureKurikulumKnowledgeAndSkills();

        $dokumen   = $this->kurikulum->getOrCreateDokumen($idTp, $idSmt, $setting);
        $discovery = json_decode((string)$dokumen->discovery_json, true);
        if (!is_array($discovery)) {
            $discovery = $this->kurikulum->getEmptyDiscoveryStructure();
        } else {
            $discovery = array_merge($this->kurikulum->getEmptyDiscoveryStructure(), $discovery);
        }

        $stats = json_decode((string)$dokumen->stats_snapshot_json, true);
        if (!is_array($stats) || empty($stats)) {
            $stats = $this->kurikulum->refreshAutoPullSnapshot((int)$dokumen->id, $idTp, $idSmt, $setting);
        }

        return [
            'setting'   => $setting,
            'tp'        => $tp,
            'smt'       => $smt,
            'id_tp'     => $idTp,
            'id_smt'    => $idSmt,
            'dokumen'   => $dokumen,
            'discovery' => $discovery,
            'stats'     => $stats,
        ];
    }

    /**
     * Dashboard Utama Modul KURMA / KSP
     */
    public function index()
    {
        $ctx      = $this->getActiveContext();
        $dokumen  = $ctx['dokumen'];
        $babs     = $this->kurikulum->getBabList((int)$dokumen->id);
        $progress = $this->kurikulum->getProgressSummary((int)$dokumen->id, $ctx['discovery']);

        $isKemenag = ($dokumen->mode_naungan === 'kemenag');
        $data = [
            'judul'      => $isKemenag ? 'Kurikulum Madrasah (KURMA)' : 'Kurikulum Satuan Pendidikan (KSP)',
            'subjudul'   => 'Living Curriculum Engine — Dokumen Induk & Single Source of Truth Akademik',
            'dokumen'    => $dokumen,
            'discovery'  => $ctx['discovery'],
            'stats'      => $ctx['stats'],
            'babs'       => $babs,
            'progress'   => $progress,
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/index.php', $data);
    }

    /**
     * Guided Discovery Wizard (Asesmen Konteks Lembaga)
     */
    public function discovery()
    {
        $ctx       = $this->getActiveContext();
        $dokumen   = $ctx['dokumen'];
        $progress  = $this->kurikulum->getProgressSummary((int)$dokumen->id, $ctx['discovery']);
        $isKemenag = ($dokumen->mode_naungan === 'kemenag');

        $data = [
            'judul'      => 'Guided Discovery — ' . ($isKemenag ? 'KURMA Madrasah' : 'KSP Dinas'),
            'subjudul'   => 'Asesmen Konteks Lembaga sebagai Pondasi Narasi Kurikulum yang Autentik',
            'dokumen'    => $dokumen,
            'discovery'  => $ctx['discovery'],
            'stats'      => $ctx['stats'],
            'progress'   => $progress,
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/discovery.php', $data);
    }

    /**
     * AJAX POST: Simpan hasil Guided Discovery
     */
    public function save_discovery()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $ctx  = $this->getActiveContext();
        $user = $this->ion_auth->user()->row();
        $doc  = $ctx['dokumen'];

        $payload = $this->input->post(null, true);
        $ok = $this->kurikulum->saveDiscovery((int)$doc->id, is_array($payload) ? $payload : [], $user ? (int)$user->id : null);

        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Poin-poin Discovery konteks lembaga berhasil disimpan.' : 'Gagal menyimpan data Discovery.',
        ]);
    }

    /**
     * AJAX POST: Simpan Metadata Dokumen, Mode Naungan (Kemenag/Dinas), & Pengesahan
     */
    public function save_meta()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $ctx  = $this->getActiveContext();
        $user = $this->ion_auth->user()->row();
        $doc  = $ctx['dokumen'];

        $payload = $this->input->post(null, true);
        $ok = $this->kurikulum->saveDokumenMeta((int)$doc->id, is_array($payload) ? $payload : [], $user ? (int)$user->id : null);

        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Identitas dokumen & pengaturan pengesahan berhasil diperbarui.' : 'Gagal memperbarui identitas dokumen.',
        ]);
    }

    /**
     * AJAX POST: Tarik Ulang (Refresh) Statistik Auto-Pull dari Database NOS
     */
    public function refresh_stats()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $ctx   = $this->getActiveContext();
        $stats = $this->kurikulum->refreshAutoPullSnapshot((int)$ctx['dokumen']->id, $ctx['id_tp'], $ctx['id_smt'], $ctx['setting']);

        $this->outputJson([
            'status'  => true,
            'stats'   => $stats,
            'message' => 'Statistik riil dari database NOS berhasil disegarkan (' . $stats['total_siswa'] . ' siswa, ' . $stats['total_rombel'] . ' rombel, ' . $stats['total_guru'] . ' PTK).',
        ]);
    }
}
