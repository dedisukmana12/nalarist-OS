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
}
