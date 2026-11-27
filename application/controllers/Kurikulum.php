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
        if (function_exists('saas_require_feature')) saas_require_feature('wakamad', 'Ekosistem Wakil Kepala & PKKM');
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan') && !$this->ion_auth->in_group('bk') && !$this->ion_auth->in_group('bendahara')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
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

    /**
     * =========================================================================
     * FASE 2: EDITOR BAB I–V + AI HUMANIS
     * =========================================================================
     */
    public function editor()
    {
        $ctx       = $this->getActiveContext();
        $dokumen   = $ctx['dokumen'];
        $babs      = $this->kurikulum->getBabList((int)$dokumen->id);
        $activeId  = (int)$this->input->get('bab');
        $activeBab = null;
        foreach ($babs as $b) {
            if ((int)$b->id === $activeId) {
                $activeBab = $b;
                break;
            }
        }
        if (!$activeBab && !empty($babs)) {
            $activeBab = $babs[0];
        }

        $isKemenag = ($dokumen->mode_naungan === 'kemenag');
        $data = [
            'judul'      => 'Editor Bab ' . ($isKemenag ? 'KURMA' : 'KSP') . ' + AI Humanis',
            'subjudul'   => 'Penyusunan Narasi Terstruktur Berbasis Data Riil & Knowledge Base Kanonis',
            'dokumen'    => $dokumen,
            'babs'       => $babs,
            'active_bab' => $activeBab,
            'stats'      => $ctx['stats'],
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/editor.php', $data);
    }

    public function save_bab()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx   = $this->getActiveContext();
        $user  = $this->ion_auth->user()->row();
        $babId = (int)$this->input->post('bab_id');
        // Jangan xss_clean HTML narasi editor karena akan merusak tag formatting; sanitasi ringan di model/view
        $html  = (string)$this->input->post('konten_html', false);
        $src   = trim((string)$this->input->post('sumber_penulisan', true)) ?: 'manual';

        $ok = $this->kurikulum->saveBabNarasi((int)$ctx['dokumen']->id, $babId, $html, $src, $user ? (int)$user->id : null);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Narasi sub-bab berhasil disimpan.' : 'Gagal menyimpan narasi.',
        ]);
    }

    public function ai_generate_bab()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx   = $this->getActiveContext();
        $babId = (int)$this->input->post('bab_id');
        $extra = trim((string)$this->input->post('extra_instruction', true));

        $bab = $this->kurikulum->getBabById((int)$ctx['dokumen']->id, $babId);
        if (!$bab) {
            $this->outputJson(['status' => false, 'message' => 'Sub-bab tidak ditemukan.'], 404);
            return;
        }

        $res = $this->kurikulum->generateBabWithAi($ctx['dokumen'], $bab, $ctx['discovery'], $ctx['stats'], $extra);
        $this->outputJson($res);
    }

    /**
     * =========================================================================
     * FASE 2: STRUKTUR KURIKULUM & ALOKASI JP (SYNC 2 ARAH KE GENERATOR JADWAL)
     * =========================================================================
     */
    public function struktur()
    {
        $ctx       = $this->getActiveContext();
        $dokumen   = $ctx['dokumen'];
        $rows      = $this->kurikulum->getStrukturJp((int)$dokumen->id);
        $mapels    = $this->db->select('id_mapel, nama_mapel, kode')->from('master_mapel')->where('status', '1')->order_by('nama_mapel', 'ASC')->get()->result();
        $isKemenag = ($dokumen->mode_naungan === 'kemenag');

        $data = [
            'judul'      => 'Struktur Kurikulum & Alokasi JP',
            'subjudul'   => 'Matriks Intrakurikuler, Mulok & Kokurikuler — Tersinkron 2 Arah ke Generator Jadwal',
            'dokumen'    => $dokumen,
            'rows'       => $rows,
            'mapels'     => $mapels,
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/struktur.php', $data);
    }

    public function save_struktur()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx  = $this->getActiveContext();
        $rows = $this->input->post('rows');
        $ok   = is_array($rows) ? $this->kurikulum->saveStrukturJpBatch((int)$ctx['dokumen']->id, $rows) : false;
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Struktur kurikulum & alokasi JP berhasil disimpan.' : 'Gagal menyimpan struktur JP.',
        ]);
    }

    public function add_struktur()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->getActiveContext();
        $payload = $this->input->post(null, true);
        $ok      = $this->kurikulum->addStrukturJpRow((int)$ctx['dokumen']->id, is_array($payload) ? $payload : []);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Mata pelajaran berhasil ditambahkan ke struktur kurikulum.' : 'Gagal menambahkan mata pelajaran.',
        ]);
    }

    public function delete_struktur()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx = $this->getActiveContext();
        $id  = (int)$this->input->post('id');
        $ok  = $this->kurikulum->deleteStrukturJpRow((int)$ctx['dokumen']->id, $id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Baris dihapus.' : 'Gagal menghapus.']);
    }

    public function sync_jadwal()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx = $this->getActiveContext();
        $res = $this->kurikulum->syncStrukturJpToJadwal((int)$ctx['dokumen']->id, $ctx['id_tp'], $ctx['id_smt']);
        $this->outputJson([
            'status'  => (bool)$res['status'],
            'synced'  => $res['synced'],
            'message' => $res['status']
                ? "Berhasil menyinkronkan {$res['synced']} mata pelajaran ke Beban JP Generator Jadwal!"
                : 'Gagal menyinkronkan ke Generator Jadwal.',
        ]);
    }

    /**
     * =========================================================================
     * FASE 2: DESAIN KOKURIKULER (8 DPL + KBC / PANCA CINTA)
     * =========================================================================
     */
    public function kokurikuler()
    {
        $ctx       = $this->getActiveContext();
        $dokumen   = $ctx['dokumen'];
        $items     = $this->kurikulum->getKokurikulerList((int)$dokumen->id);
        $isKemenag = ($dokumen->mode_naungan === 'kemenag');

        $data = [
            'judul'      => 'Desain Program Kokurikuler',
            'subjudul'   => $isKemenag
                ? 'Penguatan 8 Dimensi Profil Lulusan (8 DPL) Terintegrasi Kurikulum Berbasis Cinta (Panca Cinta)'
                : 'Penguatan 8 Dimensi Profil Lulusan (8 DPL) Lintas Disiplin Ilmu',
            'dokumen'    => $dokumen,
            'items'      => $items,
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/kokurikuler.php', $data);
    }

    public function save_kokurikuler()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->getActiveContext();
        $payload = $this->input->post(null, true);
        $id      = (int)($payload['id'] ?? 0);
        $ok      = $this->kurikulum->saveKokurikuler((int)$ctx['dokumen']->id, is_array($payload) ? $payload : [], $id ?: null);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Program kokurikuler berhasil disimpan.' : 'Gagal menyimpan program kokurikuler.',
        ]);
    }

    public function delete_kokurikuler()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx = $this->getActiveContext();
        $id  = (int)$this->input->post('id');
        $ok  = $this->kurikulum->deleteKokurikuler((int)$ctx['dokumen']->id, $id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Program dihapus.' : 'Gagal menghapus.']);
    }

    /**
     * =========================================================================
     * FASE 2: KALENDER PENDIDIKAN & PEKAN EFEKTIF
     * =========================================================================
     */
    public function kalender()
    {
        $ctx       = $this->getActiveContext();
        $dokumen   = $ctx['dokumen'];
        $items     = $this->kurikulum->getKalenderList((int)$dokumen->id);
        $isKemenag = ($dokumen->mode_naungan === 'kemenag');

        $data = [
            'judul'      => 'Kalender Pendidikan & Pekan Efektif',
            'subjudul'   => 'Jadwal KBM Efektif, Asesmen, Kokurikuler, Hari Libur & Pembagian Rapor',
            'dokumen'    => $dokumen,
            'items'      => $items,
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/kalender.php', $data);
    }

    public function save_kalender()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->getActiveContext();
        $payload = $this->input->post(null, true);
        $id      = (int)($payload['id'] ?? 0);
        $ok      = $this->kurikulum->saveKalender((int)$ctx['dokumen']->id, is_array($payload) ? $payload : [], $id ?: null);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Agenda kalender pendidikan berhasil disimpan.' : 'Gagal menyimpan agenda.',
        ]);
    }

    public function delete_kalender()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx = $this->getActiveContext();
        $id  = (int)$this->input->post('id');
        $ok  = $this->kurikulum->deleteKalender((int)$ctx['dokumen']->id, $id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Agenda dihapus.' : 'Gagal menghapus.']);
    }

    /**
     * =========================================================================
     * FASE 3: RAPAT EVALUASI TAHUNAN TPK, ROLLOVER TP & WORKFLOW PENGESAHAN
     * =========================================================================
     */
    public function evaluasi()
    {
        $ctx       = $this->getActiveContext();
        $dokumen   = $ctx['dokumen'];
        $items     = $this->kurikulum->getEvaluasiList((int)$dokumen->id);
        $otherDocs = $this->kurikulum->getOtherDokumenList((int)$dokumen->id);
        $isKemenag = ($dokumen->mode_naungan === 'kemenag');

        $data = [
            'judul'      => 'Rapat Evaluasi Tahunan, Rollover & Pengesahan',
            'subjudul'   => 'Dokumentasi Peninjauan Kurikulum TPK, Salin TP Sebelumnya & Status Pengesahan',
            'dokumen'    => $dokumen,
            'items'      => $items,
            'other_docs' => $otherDocs,
            'is_kemenag' => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/evaluasi.php', $data);
    }

    public function save_evaluasi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->getActiveContext();
        $user    = $this->ion_auth->user()->row();
        $payload = $this->input->post(null, true);
        $ok      = $this->kurikulum->saveEvaluasi((int)$ctx['dokumen']->id, is_array($payload) ? $payload : [], $user ? (int)$user->id : null);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Catatan rapat evaluasi kurikulum berhasil disimpan.' : 'Gagal menyimpan catatan evaluasi.',
        ]);
    }

    public function delete_evaluasi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx = $this->getActiveContext();
        $id  = (int)$this->input->post('id');
        $ok  = $this->kurikulum->deleteEvaluasi((int)$ctx['dokumen']->id, $id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Catatan evaluasi dihapus.' : 'Gagal menghapus.']);
    }

    public function update_status()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->getActiveContext();
        $user    = $this->ion_auth->user()->row();
        $status  = trim((string)$this->input->post('status', true));
        $catatan = trim((string)$this->input->post('catatan_reviu', true));

        $ok = $this->kurikulum->updateStatusWorkflow((int)$ctx['dokumen']->id, $status, $catatan, $user ? (int)$user->id : null);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Status dokumen kurikulum diperbarui menjadi ' . strtoupper($status) . '.' : 'Gagal memperbarui status.',
        ]);
    }

    public function rollover()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx   = $this->getActiveContext();
        $user  = $this->ion_auth->user()->row();
        $srcId = (int)$this->input->post('source_dokumen_id');
        if ($srcId <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Pilih dokumen sumber tahun ajaran sebelumnya.'], 400);
            return;
        }

        $res = $this->kurikulum->rolloverFromDokumen(
            (int)$ctx['dokumen']->id,
            $srcId,
            $ctx['id_tp'],
            $ctx['id_smt'],
            $ctx['setting'],
            $user ? (int)$user->id : null
        );
        $this->outputJson($res);
    }

    /**
     * =========================================================================
     * FASE 3: CETAK PDF SIAP JILID & EKSPOR WORD (.DOCX)
     * =========================================================================
     */
    private function buildFullBundle(array $ctx): array
    {
        $docId = (int)$ctx['dokumen']->id;
        return [
            'dokumen'     => $ctx['dokumen'],
            'discovery'   => $ctx['discovery'],
            'stats'       => $ctx['stats'],
            'setting'     => $ctx['setting'],
            'tp'          => $ctx['tp'],
            'smt'         => $ctx['smt'],
            'babs'        => $this->kurikulum->getBabList($docId),
            'struktur_jp' => $this->kurikulum->getStrukturJp($docId),
            'kokurikuler' => $this->kurikulum->getKokurikulerList($docId),
            'kalender'    => $this->kurikulum->getKalenderList($docId),
            'evaluasi'    => $this->kurikulum->getEvaluasiList($docId),
            'is_kemenag'  => ($ctx['dokumen']->mode_naungan === 'kemenag'),
        ];
    }

    public function cetak()
    {
        $ctx    = $this->getActiveContext();
        $bundle = $this->buildFullBundle($ctx);
        $this->load->view('kurikulum/cetak.php', $bundle);
    }

    public function export_docx()
    {
        $ctx    = $this->getActiveContext();
        $bundle = $this->buildFullBundle($ctx);

        $this->load->library('KurikulumDocxExporter');
        $tmpPath = $this->kurikulumdocxexporter->buildDocxFile($bundle);

        $prefix = ($ctx['dokumen']->mode_naungan === 'kemenag') ? 'KURMA' : 'KSP';
        $namaSek = preg_replace('/[^A-Za-z0-9]+/', '_', (string)($ctx['stats']['sekolah'] ?: 'Lembaga'));
        $thnStr  = preg_replace('/[^0-9]+/', '_', (string)($ctx['tp']->tahun ?? date('Y')));
        $filename = trim("{$prefix}_{$namaSek}_{$thnStr}", '_') . '.docx';

        if (!is_file($tmpPath)) {
            show_error('Gagal menghasilkan file Word (.docx).', 500);
            return;
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Content-Length: ' . filesize($tmpPath));
        readfile($tmpPath);
        @unlink($tmpPath);
        exit;
    }

    // =========================================================================
    // SUBMENU 1: DASHBOARD & PROGRAM KERJA WAKIL KEPALA KURIKULUM
    // =========================================================================

    public function proker()
    {
        $ctx       = $this->getActiveContext();
        $siklus    = trim((string)$this->input->get('siklus'));
        $proker    = $this->kurikulum->getProkerList($ctx['id_tp'], $siklus ?: null);
        $pkStats   = $this->kurikulum->getProkerStats($ctx['id_tp']);
        $progress  = $this->kurikulum->getProgressSummary((int)$ctx['dokumen']->id, $ctx['discovery']);
        $isKemenag = ($ctx['dokumen']->mode_naungan === 'kemenag');

        $data = [
            'judul'        => 'Dashboard & Program Kerja Kurikulum',
            'subjudul'     => 'Program Kerja & Sasaran Mutu Wakil Kepala Kurikulum — KMA 1503/2025 & BSKAP 046/H/KR/2025',
            'dokumen'      => $ctx['dokumen'],
            'stats'        => $ctx['stats'],
            'progress'     => $progress,
            'proker_list'  => $proker,
            'proker_stats' => $pkStats,
            'siklus_aktif' => $siklus,
            'is_kemenag'   => $isKemenag,
        ];

        $this->renderAdminView('kurikulum/proker.php', $data);
    }

    public function save_proker()
    {
        $ctx = $this->getActiveContext();
        $nama = trim((string)$this->input->post('nama_program'));
        if ($nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Nama program kerja wajib diisi.'], 400);
            return;
        }

        $id = $this->kurikulum->saveProker([
            'id'               => (int)$this->input->post('id'),
            'id_tp'            => $ctx['id_tp'],
            'id_smt'           => $ctx['id_smt'],
            'siklus'           => $this->input->post('siklus'),
            'bidang'           => $this->input->post('bidang'),
            'nama_program'     => $nama,
            'tujuan'           => $this->input->post('tujuan'),
            'indikator_mutu'   => $this->input->post('indikator_mutu'),
            'regulasi_acuan'   => $this->input->post('regulasi_acuan'),
            'target_waktu'     => $this->input->post('target_waktu'),
            'pic_nama'         => $this->input->post('pic_nama'),
            'status'           => $this->input->post('status'),
            'realisasi_persen' => $this->input->post('realisasi_persen'),
            'catatan'          => $this->input->post('catatan'),
            'urutan'           => $this->input->post('urutan') ?: 1,
        ]);

        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Program kerja berhasil disimpan.']);
    }

    public function delete_proker()
    {
        $id = (int)$this->input->post('id');
        if ($id <= 0) {
            $this->outputJson(['status' => false, 'message' => 'ID tidak valid.'], 400);
            return;
        }
        $this->kurikulum->deleteProker($id);
        $this->outputJson(['status' => true, 'message' => 'Program kerja berhasil dihapus.']);
    }

    public function cetak_proker()
    {
        $ctx = $this->getActiveContext();
        $data = [
            'setting'      => $ctx['setting'],
            'tp'           => $ctx['tp'],
            'smt'          => $ctx['smt'],
            'dokumen'      => $ctx['dokumen'],
            'proker_list'  => $this->kurikulum->getProkerList($ctx['id_tp']),
            'proker_stats' => $this->kurikulum->getProkerStats($ctx['id_tp']),
        ];
        $this->load->view('kurikulum/cetak_proker.php', $data);
    }

    // =========================================================================
    // SUBMENU 3: BANK CP (BSKAP 046 & PENDIS 9941) & PERANGKAT AJAR GURU
    // =========================================================================

    private function canVerifyKurikulum(): bool
    {
        if ($this->ion_auth->is_admin()) {
            return true;
        }
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2], true); // Kepsek / Wakil Kepala
    }

    public function perangkat()
    {
        $ctx       = $this->getActiveContext();
        $tab       = trim((string)$this->input->get('tab')) ?: 'perangkat';
        $sumber    = trim((string)$this->input->get('sumber'));
        $status    = trim((string)$this->input->get('status'));
        $jenis     = trim((string)$this->input->get('jenis'));

        $canVerify = $this->canVerifyKurikulum();
        $user      = $this->ion_auth->user()->row();
        $myGuru    = $this->ion_auth->is_admin() ? null : $this->dashboard->getDataGuruByUserId($user->id, $ctx['id_tp'], $ctx['id_smt']);

        $filters = [
            'status'  => $status,
            'jenis'   => $jenis,
            'id_guru' => (!$canVerify && $myGuru) ? (int)$myGuru->id_guru : (int)$this->input->get('id_guru'),
        ];

        $data = [
            'judul'           => 'Bank CP & Perangkat Ajar Guru',
            'subjudul'        => 'Acuan CP BSKAP 046/H/KR/2025 (Mapel Umum) & Kepdirjen Pendis 9941/2025 (PAI & B. Arab)',
            'dokumen'         => $ctx['dokumen'],
            'stats'           => $ctx['stats'],
            'tab_aktif'       => $tab,
            'sumber_aktif'    => $sumber,
            'status_aktif'    => $status,
            'jenis_aktif'     => $jenis,
            'can_verify'      => $canVerify,
            'my_guru'         => $myGuru,
            'cp_list'         => $this->kurikulum->getCpBankList($sumber ?: null),
            'perangkat_list'  => $this->kurikulum->getPerangkatList($ctx['id_tp'], $ctx['id_smt'], $filters),
            'perangkat_stats' => $this->kurikulum->getPerangkatStats($ctx['id_tp'], $ctx['id_smt']),
            'kepatuhan_guru'  => $this->kurikulum->getKepatuhanGuru($ctx['id_tp'], $ctx['id_smt']),
            'mapel_list'      => $this->db->select('id_mapel, kode, nama_mapel')->from('master_mapel')->order_by('nama_mapel', 'ASC')->get()->result(),
            'guru_list'       => $this->db->select('id_guru, nama_guru')->from('master_guru')->order_by('nama_guru', 'ASC')->get()->result(),
        ];

        $this->renderAdminView('kurikulum/perangkat.php', $data);
    }

    public function save_cp()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Kepala Madrasah / Wakil Kepala Kurikulum yang dapat mengelola Bank CP.'], 403);
            return;
        }
        $elemen = trim((string)$this->input->post('elemen'));
        $narasi = trim((string)$this->input->post('narasi_cp'));
        if ($elemen === '' || $narasi === '') {
            $this->outputJson(['status' => false, 'message' => 'Elemen dan narasi CP wajib diisi.'], 400);
            return;
        }

        $id = $this->kurikulum->saveCpBank([
            'id'              => (int)$this->input->post('id'),
            'sumber_regulasi' => $this->input->post('sumber_regulasi'),
            'id_mapel'        => (int)$this->input->post('id_mapel'),
            'fase'            => $this->input->post('fase'),
            'kode_cp'         => $this->input->post('kode_cp'),
            'elemen'          => $elemen,
            'narasi_cp'       => $narasi,
            'insersi_kbc'     => $this->input->post('insersi_kbc'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data Capaian Pembelajaran (CP) berhasil disimpan.']);
    }

    public function delete_cp()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $id = (int)$this->input->post('id');
        $this->kurikulum->deleteCpBank($id);
        $this->outputJson(['status' => true, 'message' => 'Data CP berhasil dihapus.']);
    }

    public function save_perangkat()
    {
        $ctx   = $this->getActiveContext();
        $judul = trim((string)$this->input->post('judul'));
        if ($judul === '') {
            $this->outputJson(['status' => false, 'message' => 'Judul perangkat ajar wajib diisi.'], 400);
            return;
        }

        $user   = $this->ion_auth->user()->row();
        $myGuru = $this->ion_auth->is_admin() ? null : $this->dashboard->getDataGuruByUserId($user->id, $ctx['id_tp'], $ctx['id_smt']);
        $idGuru = $this->canVerifyKurikulum() ? (int)$this->input->post('id_guru') : ($myGuru ? (int)$myGuru->id_guru : 0);

        if ($idGuru <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Guru pengampu wajib dipilih.'], 400);
            return;
        }

        $filePath = null;
        if (!empty($_FILES['berkas']['name'])) {
            $uploadDir = FCPATH . 'uploads/kurikulum/perangkat/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            $config = [
                'upload_path'   => $uploadDir,
                'allowed_types' => 'pdf|doc|docx|xls|xlsx|ppt|pptx',
                'max_size'      => 10240,
                'encrypt_name'  => true,
            ];
            $this->load->library('upload', $config);
            if (!$this->upload->do_upload('berkas')) {
                $this->outputJson(['status' => false, 'message' => strip_tags($this->upload->display_errors())], 400);
                return;
            }
            $upData = $this->upload->data();
            $filePath = 'uploads/kurikulum/perangkat/' . $upData['file_name'];
        }

        $id = $this->kurikulum->savePerangkat([
            'id'                => (int)$this->input->post('id'),
            'id_tp'             => $ctx['id_tp'],
            'id_smt'            => $ctx['id_smt'],
            'id_guru'           => $idGuru,
            'id_mapel'          => (int)$this->input->post('id_mapel'),
            'fase'              => $this->input->post('fase'),
            'tingkat'           => $this->input->post('tingkat'),
            'jenis'             => $this->input->post('jenis'),
            'judul'             => $judul,
            'ringkasan'         => $this->input->post('ringkasan'),
            'file_path'         => $filePath,
            'pendekatan_dl'     => $this->input->post('pendekatan_dl'),
            'insersi_kbc'       => $this->input->post('insersi_kbc'),
            'status_verifikasi' => $this->input->post('status_verifikasi') ?: 'diajukan',
        ]);

        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Perangkat ajar berhasil disimpan.']);
    }

    public function verify_perangkat()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Wakil Kepala Kurikulum / Kepala Madrasah / Admin yang dapat memverifikasi perangkat ajar.'], 403);
            return;
        }
        $id      = (int)$this->input->post('id');
        $status  = trim((string)$this->input->post('status_verifikasi'));
        $catatan = trim((string)$this->input->post('catatan_wakamad'));
        $user    = $this->ion_auth->user()->row();

        if ($id <= 0 || !in_array($status, ['diajukan', 'revisi', 'disahkan'], true)) {
            $this->outputJson(['status' => false, 'message' => 'Data verifikasi tidak valid.'], 400);
            return;
        }

        $this->kurikulum->verifyPerangkat($id, $status, $catatan, (int)$user->id);
        $this->outputJson(['status' => true, 'message' => 'Status verifikasi perangkat ajar berhasil diperbarui.']);
    }

    public function delete_perangkat()
    {
        $id = (int)$this->input->post('id');
        if ($id <= 0) {
            $this->outputJson(['status' => false, 'message' => 'ID tidak valid.'], 400);
            return;
        }
        $this->kurikulum->deletePerangkat($id);
        $this->outputJson(['status' => true, 'message' => 'Perangkat ajar berhasil dihapus.']);
    }

    public function beban_kerja()
    {
        $ctx = $this->getActiveContext();
        $beban = $this->kurikulum->getBebanKerjaSummary($ctx['id_tp'], $ctx['id_smt']);
        $data = [
            'judul'      => 'Beban Kerja, SK Tugas & Jadwal KBM',
            'subjudul'   => 'Pemenuhan Beban Kerja Guru 24–40 JTM & Ekuivalensi Tugas Tambahan (Permendikdasmen 11/2025)',
            'dokumen'    => $ctx['dokumen'],
            'stats'      => $ctx['stats'],
            'beban_list' => $beban,
            'active_hub' => 'beban_kerja',
        ];
        $this->renderAdminView('kurikulum/hub_modul.php', $data);
    }

    public function cetak_sk_tugas()
    {
        $ctx = $this->getActiveContext();
        $data = [
            'setting'    => $ctx['setting'],
            'tp'         => $ctx['tp'],
            'smt'        => $ctx['smt'],
            'dokumen'    => $ctx['dokumen'],
            'beban_list' => $this->kurikulum->getBebanKerjaSummary($ctx['id_tp'], $ctx['id_smt']),
        ];
        $this->load->view('kurikulum/cetak_sk_tugas.php', $data);
    }

    public function supervisi()
    {
        $ctx       = $this->getActiveContext();
        $tab       = trim((string)$this->input->get('tab')) ?: 'supervisi';
        $status    = trim((string)$this->input->get('status'));
        $canVerify = $this->canVerifyKurikulum();
        $user      = $this->ion_auth->user()->row();
        $myGuru    = $this->ion_auth->is_admin() ? null : $this->dashboard->getDataGuruByUserId($user->id, $ctx['id_tp'], $ctx['id_smt']);
        $filterGuru = (!$canVerify && $myGuru) ? (int)$myGuru->id_guru : null;

        $data = [
            'judul'          => 'Supervisi Akademik & MGMP / Kombel',
            'subjudul'       => 'Supervisi Pembelajaran Mendalam (Permendikdasmen 1/2026) & Kurikulum Berbasis Cinta (KMA 1503/2025)',
            'dokumen'        => $ctx['dokumen'],
            'stats'          => $ctx['stats'],
            'tab_aktif'      => $tab,
            'status_aktif'   => $status,
            'can_verify'     => $canVerify,
            'supervisi_list' => $this->kurikulum->getSupervisiList($ctx['id_tp'], $ctx['id_smt'], $status ?: null, $filterGuru),
            'sup_stats'      => $this->kurikulum->getSupervisiStats($ctx['id_tp'], $ctx['id_smt']),
            'mgmp_list'      => $this->kurikulum->getMgmpLogList($ctx['id_tp'], $ctx['id_smt']),
            'mapel_list'     => $this->db->select('id_mapel, kode, nama_mapel')->from('master_mapel')->order_by('nama_mapel', 'ASC')->get()->result(),
            'guru_list'      => $this->db->select('id_guru, nama_guru')->from('master_guru')->order_by('nama_guru', 'ASC')->get()->result(),
        ];
        $this->renderAdminView('kurikulum/supervisi.php', $data);
    }

    public function save_supervisi()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Kepala Madrasah / Wakil Kepala / Admin yang dapat mengelola supervisi.'], 403);
            return;
        }
        $ctx = $this->getActiveContext();
        $idGuru = (int)$this->input->post('id_guru');
        if ($idGuru <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Guru yang disupervisi wajib dipilih.'], 400);
            return;
        }

        $id = $this->kurikulum->saveSupervisi([
            'id'                 => (int)$this->input->post('id'),
            'id_tp'              => $ctx['id_tp'],
            'id_smt'             => $ctx['id_smt'],
            'id_guru'            => $idGuru,
            'id_mapel'           => $this->input->post('id_mapel'),
            'kelas_observasi'    => $this->input->post('kelas_observasi'),
            'supervisor_nama'    => $this->input->post('supervisor_nama'),
            'tanggal'            => $this->input->post('tanggal'),
            'tahap'              => $this->input->post('tahap'),
            'skor_perencanaan'   => $this->input->post('skor_perencanaan'),
            'skor_deep_learning' => $this->input->post('skor_deep_learning'),
            'skor_kbc'           => $this->input->post('skor_kbc'),
            'skor_asesmen'       => $this->input->post('skor_asesmen'),
            'catatan_pembinaan'  => $this->input->post('catatan_pembinaan'),
            'tindak_lanjut'      => $this->input->post('tindak_lanjut'),
            'status'             => $this->input->post('status'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data supervisi akademik berhasil disimpan.']);
    }

    public function delete_supervisi()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kurikulum->deleteSupervisi((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data supervisi berhasil dihapus.']);
    }

    public function cetak_supervisi()
    {
        $ctx = $this->getActiveContext();
        $data = [
            'setting'        => $ctx['setting'],
            'tp'             => $ctx['tp'],
            'smt'            => $ctx['smt'],
            'supervisi_list' => $this->kurikulum->getSupervisiList($ctx['id_tp'], $ctx['id_smt']),
            'sup_stats'      => $this->kurikulum->getSupervisiStats($ctx['id_tp'], $ctx['id_smt']),
        ];
        $this->load->view('kurikulum/cetak_supervisi.php', $data);
    }

    public function save_mgmp()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $ctx = $this->getActiveContext();
        $topik = trim((string)$this->input->post('topik'));
        if ($topik === '') {
            $this->outputJson(['status' => false, 'message' => 'Topik kegiatan wajib diisi.'], 400);
            return;
        }
        $id = $this->kurikulum->saveMgmpLog([
            'id'                    => (int)$this->input->post('id'),
            'id_tp'                 => $ctx['id_tp'],
            'id_smt'                => $ctx['id_smt'],
            'tanggal'               => $this->input->post('tanggal'),
            'jenis'                 => $this->input->post('jenis'),
            'topik'                 => $topik,
            'pemateri'              => $this->input->post('pemateri'),
            'jumlah_peserta'        => $this->input->post('jumlah_peserta'),
            'notulen'               => $this->input->post('notulen'),
            'rencana_tindak_lanjut' => $this->input->post('rencana_tindak_lanjut'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Log kegiatan MGMP/Kombel berhasil disimpan.']);
    }

    public function delete_mgmp()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kurikulum->deleteMgmpLog((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Log kegiatan berhasil dihapus.']);
    }

    public function asesmen()
    {
        $ctx   = $this->getActiveContext();
        $jenis = trim((string)$this->input->get('jenis'));

        $data = [
            'judul'         => 'Asesmen, TKA & Pleno Akademik',
            'subjudul'      => 'Orkestrasi Asesmen Madrasah (AM), ANBK, TKA (Permendikdasmen 9/2025) & Berita Acara Rapat Pleno',
            'dokumen'       => $ctx['dokumen'],
            'stats'         => $ctx['stats'],
            'jenis_aktif'   => $jenis,
            'can_verify'    => $this->canVerifyKurikulum(),
            'asesmen_stats' => $this->kurikulum->getAsesmenLiveSummary($ctx['id_tp'], $ctx['id_smt']),
            'pleno_list'    => $this->kurikulum->getPlenoList($ctx['id_tp'], $jenis ?: null),
        ];
        $this->renderAdminView('kurikulum/asesmen.php', $data);
    }

    public function save_pleno()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Kepala Madrasah / Wakil Kepala / Admin yang dapat mengelola Berita Acara Pleno.'], 403);
            return;
        }
        $ctx   = $this->getActiveContext();
        $judul = trim((string)$this->input->post('judul'));
        if ($judul === '') {
            $this->outputJson(['status' => false, 'message' => 'Judul berita acara / rapat pleno wajib diisi.'], 400);
            return;
        }
        $id = $this->kurikulum->savePleno([
            'id'                  => (int)$this->input->post('id'),
            'id_tp'               => $ctx['id_tp'],
            'id_smt'              => $ctx['id_smt'],
            'jenis'               => $this->input->post('jenis'),
            'nomor_ba'            => $this->input->post('nomor_ba'),
            'tanggal'             => $this->input->post('tanggal'),
            'judul'               => $judul,
            'pimpinan_rapat'      => $this->input->post('pimpinan_rapat'),
            'jumlah_hadir'        => $this->input->post('jumlah_hadir'),
            'total_peserta_siswa' => $this->input->post('total_peserta_siswa'),
            'ringkasan_keputusan' => $this->input->post('ringkasan_keputusan'),
            'tindak_lanjut'       => $this->input->post('tindak_lanjut'),
            'status'              => $this->input->post('status'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Berita Acara Pleno berhasil disimpan.']);
    }

    public function delete_pleno()
    {
        if (!$this->canVerifyKurikulum()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kurikulum->deletePleno((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Berita Acara berhasil dihapus.']);
    }

    public function cetak_pleno($id = 0)
    {
        $ctx   = $this->getActiveContext();
        $pleno = $this->kurikulum->getPlenoById((int)$id);
        if (!$pleno) {
            show_404();
            return;
        }
        $this->load->view('kurikulum/cetak_pleno.php', [
            'setting' => $ctx['setting'],
            'tp'      => $ctx['tp'],
            'smt'     => $ctx['smt'],
            'pleno'   => $pleno,
        ]);
    }

    public function laporan()
    {
        $ctx       = $this->getActiveContext();
        $progress  = $this->kurikulum->getProgressSummary((int)$ctx['dokumen']->id, $ctx['discovery']);
        $pkStats   = $this->kurikulum->getProkerStats($ctx['id_tp']);
        $jmlEval   = $this->db->where('dokumen_id', (int)$ctx['dokumen']->id)->count_all_results('kurikulum_evaluasi_rapat');
        $jmlKaldik = $this->db->where('dokumen_id', (int)$ctx['dokumen']->id)->count_all_results('kurikulum_kalender');
        $jmlKoku   = $this->db->where('dokumen_id', (int)$ctx['dokumen']->id)->count_all_results('kurikulum_kokurikuler');
        $jmlStruk  = $this->db->where('dokumen_id', (int)$ctx['dokumen']->id)->count_all_results('kurikulum_struktur_jp');
        $paStats   = $this->kurikulum->getPerangkatStats($ctx['id_tp'], $ctx['id_smt']);
        $supStats  = $this->kurikulum->getSupervisiStats($ctx['id_tp'], $ctx['id_smt']);
        $asStats   = $this->kurikulum->getAsesmenLiveSummary($ctx['id_tp'], $ctx['id_smt']);

        $data = [
            'judul'        => 'Laporan, Arsip & Kesiapan PKKM / Akreditasi',
            'subjudul'     => 'Matriks Bukti Fisik (Evidence) PKKM & Akreditasi BAN-PDM Bidang Kurikulum',
            'dokumen'      => $ctx['dokumen'],
            'stats'        => $ctx['stats'],
            'progress'     => $progress,
            'proker_stats' => $pkStats,
            'evidence'     => [
                'evaluasi'           => $jmlEval,
                'kalender'           => $jmlKaldik,
                'kokurikuler'        => $jmlKoku,
                'struktur'           => $jmlStruk,
                'cp_total'           => (int)$paStats['total_cp_bskap'] + (int)$paStats['total_cp_pendis'],
                'perangkat_total'    => (int)$paStats['total'],
                'perangkat_disahkan' => (int)$paStats['disahkan'],
                'supervisi_selesai'  => (int)$supStats['selesai'],
                'supervisi_total'    => (int)$supStats['total'],
                'mgmp_total'         => (int)$supStats['total_mgmp'],
                'pleno_disahkan'     => (int)$asStats['pleno_disahkan'],
                'pleno_total'        => (int)$asStats['pleno_total'],
                'tka_peserta'        => (int)$asStats['tka_peserta'],
            ],
            'active_hub'   => 'laporan',
        ];
        $this->renderAdminView('kurikulum/hub_modul.php', $data);
    }

    public function cetak_laporan()
    {
        $ctx = $this->getActiveContext();
        $data = [
            'setting'         => $ctx['setting'],
            'tp'              => $ctx['tp'],
            'smt'             => $ctx['smt'],
            'dokumen'         => $ctx['dokumen'],
            'stats'           => $ctx['stats'],
            'progress'        => $this->kurikulum->getProgressSummary((int)$ctx['dokumen']->id, $ctx['discovery']),
            'proker_stats'    => $this->kurikulum->getProkerStats($ctx['id_tp']),
            'proker_list'     => $this->kurikulum->getProkerList($ctx['id_tp']),
            'perangkat_stats' => $this->kurikulum->getPerangkatStats($ctx['id_tp'], $ctx['id_smt']),
            'beban_list'      => $this->kurikulum->getBebanKerjaSummary($ctx['id_tp'], $ctx['id_smt']),
            'sup_stats'       => $this->kurikulum->getSupervisiStats($ctx['id_tp'], $ctx['id_smt']),
            'mgmp_list'       => $this->kurikulum->getMgmpLogList($ctx['id_tp'], $ctx['id_smt']),
            'asesmen_stats'   => $this->kurikulum->getAsesmenLiveSummary($ctx['id_tp'], $ctx['id_smt']),
            'pleno_list'      => $this->kurikulum->getPlenoList($ctx['id_tp']),
        ];
        $this->load->view('kurikulum/cetak_laporan.php', $data);
    }
}
