<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Aiknowledge (Khusus Administrator)
 * Manajemen Perpustakaan Pengetahuan Kanonik (RAG/KBA: .md, .json, .yaml, .docx, .txt)
 * dan Manajemen Skills AI Pendidikan lintas lembaga ('dinas', 'kemenag', 'umum').
 */
class Aiknowledge extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        $method     = strtolower($this->router->fetch_method());
        $isHtmlPage = ($method === 'index');

        if (!$this->ion_auth->logged_in()) {
            if ($isHtmlPage) {
                redirect('auth');
            }
            $this->sendJsonError(401, 'Sesi login telah berakhir.');
        }

        if (!$this->ion_auth->is_admin()) {
            if ($isHtmlPage) {
                show_error(
                    'Hanya Administrator yang berhak mengelola Perpustakaan AI (Knowledge & Skills), <a href="' . base_url('dashboard') . '">Kembali ke dashboard</a>',
                    403,
                    'Akses Terlarang'
                );
            }
            $this->sendJsonError(403, 'Akses ditolak. Hanya Administrator yang dapat mengelola Perpustakaan AI.');
        }

        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Aiknowledge_model', 'aiknowledge');
        $this->load->library('AiKnowledgeEngine');
        $this->aiknowledgeengine->ensureSeeded(false);
    }

    /**
     * Halaman utama Manajemen Perpustakaan Knowledge (KBA) & Skills AI.
     */
    public function index()
    {
        $user    = $this->ion_auth->user()->row();
        $setting = $this->dashboard->getSetting();
        $tp      = $this->dashboard->getTahunActive();
        $smt     = $this->dashboard->getSemesterActive();

        $docs   = $this->aiknowledge->getAllDocs();
        $skills = $this->aiknowledge->getAllSkills();

        $totalChunks = 0;
        $countByScope = ['dinas' => 0, 'kemenag' => 0, 'umum' => 0];
        foreach ($docs as $d) {
            $totalChunks += (int)$d->chunk_count;
            if (isset($countByScope[$d->scope])) {
                $countByScope[$d->scope]++;
            }
        }

        $data = [
            'user'           => $user,
            'judul'          => 'Perpustakaan AI (KBA & Skills)',
            'subjudul'       => 'Kelola Knowledge Base Kanonik (.md/.json/.yaml/.docx) & Skills Lintas Lembaga',
            'profile'        => $this->dashboard->getProfileAdmin($user->id),
            'setting'        => $setting,
            'tp'             => $this->dashboard->getTahun(),
            'tp_active'      => $tp,
            'smt'            => $this->dashboard->getSemester(),
            'smt_active'     => $smt,
            'default_scope'  => $this->aiknowledgeengine->detectDefaultScope($setting),
            'docs'           => $docs,
            'skills'         => $skills,
            'total_chunks'   => $totalChunks,
            'count_by_scope' => $countByScope
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('ai/knowledge', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    public function list_docs()
    {
        try {
            $scope = trim((string)($this->input->get('scope', true) ?? ''));
            $docs  = $this->aiknowledge->getAllDocs($scope !== '' ? $scope : null);
            $this->sendJsonSuccess(['status' => true, 'docs' => $docs]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function get_doc($id = 0)
    {
        try {
            $doc = $this->aiknowledge->getDocById((int)$id);
            if (!$doc) {
                $this->sendJsonError(404, 'Dokumen KBA tidak ditemukan.');
            }
            $this->sendJsonSuccess(['status' => true, 'doc' => $doc]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Tambah / Edit dokumen KBA langsung (termasuk opsional upload file .md/.json/.yaml/.txt/.docx).
     */
    public function save_doc()
    {
        try {
            $id       = (int)($this->input->post('id', true) ?? 0);
            $docCode  = strtoupper(preg_replace('/[^A-Z0-9_\-]/i', '-', trim((string)($this->input->post('doc_code', true) ?? ''))));
            $title    = trim((string)($this->input->post('title', true) ?? ''));
            $scope    = trim((string)($this->input->post('scope', true) ?? 'umum'));
            $category = trim((string)($this->input->post('category', true) ?? 'regulasi'));
            $format   = strtolower(trim((string)($this->input->post('format', true) ?? 'md')));
            $tags     = trim((string)($this->input->post('tags', true) ?? ''));
            $priority = max(1, min(10, (int)($this->input->post('priority', true) ?? 5)));
            $isActive = ($this->input->post('is_active', true) === '0') ? 0 : 1;
            $content  = trim((string)($this->input->post('content', false) ?? ''));

            // Jika ada file KBA diunggah, ekstrak isinya & deteksi format otomatis
            if (!empty($_FILES['kba_file']['tmp_name']) && is_uploaded_file($_FILES['kba_file']['tmp_name'])) {
                $extracted = $this->aiknowledgeengine->extractUploadedFile(
                    $_FILES['kba_file']['tmp_name'],
                    (string)$_FILES['kba_file']['name']
                );
                $format  = $extracted['format'];
                $content = $extracted['content'];
                if ($title === '') {
                    $title = pathinfo((string)$_FILES['kba_file']['name'], PATHINFO_FILENAME);
                }
                if ($docCode === '') {
                    $docCode = strtoupper(preg_replace('/[^A-Z0-9_\-]/i', '-', $title));
                }
            }

            if ($docCode === '' || $title === '' || $content === '') {
                $this->sendJsonError(400, 'Kode Dokumen, Judul, dan Isi KBA (atau file upload) wajib diisi.');
            }
            if (!in_array($scope, ['umum', 'dinas', 'kemenag'], true)) {
                $scope = 'umum';
            }
            if (!in_array($format, ['md', 'json', 'yaml', 'docx', 'txt'], true)) {
                $format = 'md';
            }

            if ($format === 'json') {
                $testJson = json_decode($content, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->sendJsonError(400, 'Format JSON tidak valid: ' . json_last_error_msg());
                }
            }

            $chunks = $this->aiknowledgeengine->parseAndChunk($content, $format, $title, $tags);
            if (empty($chunks)) {
                $this->sendJsonError(400, 'Gagal memecah isi dokumen menjadi chunk pengetahuan.');
            }

            $user = $this->ion_auth->user()->row();
            $docId = $this->aiknowledge->saveDocWithChunks([
                'doc_code'   => mb_substr($docCode, 0, 80),
                'title'      => mb_substr($title, 0, 250),
                'scope'      => $scope,
                'category'   => mb_substr($category, 0, 60),
                'format'     => $format,
                'tags'       => mb_substr($tags, 0, 490),
                'content'    => $content,
                'priority'   => $priority,
                'is_active'  => $isActive,
                'created_by' => $user ? (int)$user->id : null
            ], $chunks, $id > 0 ? $id : null);

            $this->sendJsonSuccess([
                'status'      => true,
                'id'          => $docId,
                'chunk_count' => count($chunks),
                'message'     => "Dokumen KBA '{$docCode}' berhasil disimpan & diindeks menjadi " . count($chunks) . " chunk."
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function toggle_doc()
    {
        try {
            $id = (int)$this->input->post('id', true);
            $active = (int)$this->input->post('is_active', true);
            if ($id <= 0) $this->sendJsonError(400, 'ID tidak valid.');
            $this->aiknowledge->toggleDocActive($id, $active);
            $this->sendJsonSuccess(['status' => true, 'message' => 'Status dokumen KBA diperbarui.']);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function delete_doc()
    {
        try {
            $id = (int)$this->input->post('id', true);
            if ($id <= 0) $this->sendJsonError(400, 'ID tidak valid.');
            $this->aiknowledge->deleteDoc($id);
            $this->sendJsonSuccess(['status' => true, 'message' => 'Dokumen KBA berhasil dihapus.']);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    // =========================================================================
    // MANAJEMEN SKILLS
    // =========================================================================

    public function list_skills()
    {
        try {
            $scope = trim((string)($this->input->get('scope', true) ?? ''));
            $skills = $this->aiknowledge->getAllSkills($scope !== '' ? $scope : null);
            $this->sendJsonSuccess(['status' => true, 'skills' => $skills]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function get_skill($id = 0)
    {
        try {
            $skill = $this->aiknowledge->getSkillById((int)$id);
            if (!$skill) $this->sendJsonError(404, 'Skill tidak ditemukan.');
            $this->sendJsonSuccess(['status' => true, 'skill' => $skill]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function save_skill()
    {
        try {
            $id           = (int)($this->input->post('id', true) ?? 0);
            $skillCode    = strtolower(preg_replace('/[^a-z0-9_]/i', '_', trim((string)($this->input->post('skill_code', true) ?? ''))));
            $name         = trim((string)($this->input->post('name', true) ?? ''));
            $shortLabel   = trim((string)($this->input->post('short_label', true) ?? ''));
            $scope        = trim((string)($this->input->post('scope', true) ?? 'umum'));
            $category     = trim((string)($this->input->post('category', true) ?? 'pembelajaran'));
            $icon         = trim((string)($this->input->post('icon', true) ?? 'fas fa-robot'));
            $color        = trim((string)($this->input->post('color', true) ?? 'teal'));
            $description  = trim((string)($this->input->post('description', true) ?? ''));
            $systemPrompt = trim((string)($this->input->post('system_prompt', false) ?? ''));
            $starter      = trim((string)($this->input->post('starter_prompt', false) ?? ''));
            $kCats        = trim((string)($this->input->post('knowledge_categories', true) ?? 'regulasi,kurikulum,pedagogi,asesmen'));
            $temp         = max(0.0, min(1.2, (float)($this->input->post('temperature', true) ?? 0.65)));
            $sortOrder    = (int)($this->input->post('sort_order', true) ?? 50);
            $isActive     = ($this->input->post('is_active', true) === '0') ? 0 : 1;

            if ($skillCode === '' || $name === '' || $systemPrompt === '') {
                $this->sendJsonError(400, 'Kode Skill, Nama Skill, dan Instruksi Sistem (SOP) wajib diisi.');
            }
            if (!in_array($scope, ['umum', 'dinas', 'kemenag'], true)) {
                $scope = 'umum';
            }
            if ($shortLabel === '') {
                $shortLabel = mb_substr($name, 0, 30);
            }

            $skillId = $this->aiknowledge->saveSkill([
                'skill_code'           => mb_substr($skillCode, 0, 60),
                'name'                 => mb_substr($name, 0, 120),
                'short_label'          => mb_substr($shortLabel, 0, 50),
                'scope'                => $scope,
                'category'             => mb_substr($category, 0, 60),
                'icon'                 => mb_substr($icon, 0, 60),
                'color'                => mb_substr($color, 0, 30),
                'description'          => mb_substr($description, 0, 400),
                'system_prompt'        => $systemPrompt,
                'starter_prompt'       => $starter,
                'knowledge_categories' => mb_substr($kCats, 0, 250),
                'temperature'          => $temp,
                'sort_order'           => $sortOrder,
                'is_active'            => $isActive
            ], $id > 0 ? $id : null);

            $this->sendJsonSuccess([
                'status'  => true,
                'id'      => $skillId,
                'message' => "Skill '{$name}' berhasil disimpan."
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function toggle_skill()
    {
        try {
            $id = (int)$this->input->post('id', true);
            $active = (int)$this->input->post('is_active', true);
            if ($id <= 0) $this->sendJsonError(400, 'ID tidak valid.');
            $this->aiknowledge->toggleSkillActive($id, $active);
            $this->sendJsonSuccess(['status' => true, 'message' => 'Status skill diperbarui.']);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    public function delete_skill()
    {
        try {
            $id = (int)$this->input->post('id', true);
            if ($id <= 0) $this->sendJsonError(400, 'ID tidak valid.');
            $this->aiknowledge->deleteSkill($id);
            $this->sendJsonSuccess(['status' => true, 'message' => 'Skill berhasil dihapus.']);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Uji Pencarian RAG (Test Retrieval) — menampilkan chunk KBA yang diambil untuk query & scope tertentu.
     */
    public function test_retrieval()
    {
        try {
            $query     = trim((string)($this->input->post('query', true) ?? ''));
            $scope     = trim((string)($this->input->post('scope', true) ?? 'kemenag'));
            $skillCode = trim((string)($this->input->post('skill_code', true) ?? 'asisten_umum'));
            if ($query === '') {
                $this->sendJsonError(400, 'Masukkan contoh pertanyaan untuk menguji pencarian KBA.');
            }
            $scope = ($scope === 'dinas') ? 'dinas' : 'kemenag';
            $skillObj = $this->aiknowledge->getSkillByCode($skillCode);

            $res = $this->aiknowledgeengine->retrieve($query, $scope, $skillObj, 5);
            $items = [];
            foreach ($res['chunks'] as $ch) {
                $items[] = [
                    'doc_code'    => $ch->doc_code,
                    'doc_title'   => $ch->doc_title,
                    'scope'       => $ch->scope,
                    'category'    => $ch->category,
                    'chunk_title' => $ch->chunk_title,
                    'rag_score'   => $ch->rag_score,
                    'preview'     => mb_substr($ch->content, 0, 380) . (mb_strlen($ch->content) > 380 ? '...' : '')
                ];
            }
            $this->sendJsonSuccess([
                'status'  => true,
                'scope'   => $scope,
                'sources' => $res['sources'],
                'chunks'  => $items
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Pulihkan / perbarui KBA & Skills bawaan tanpa menghapus KBA kustom milik Admin.
     */
    public function reset_builtin()
    {
        try {
            $res = $this->aiknowledgeengine->ensureSeeded(true);
            $this->sendJsonSuccess([
                'status'  => true,
                'message' => "Berhasil menyinkronkan {$res['docs']} dokumen KBA kanonik bawaan & {$res['skills']} Skills bawaan."
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    private function sendJsonSuccess(array $data): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data))
            ->_display();
        exit;
    }

    private function sendJsonError(int $statusCode, string $message): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'status'  => false,
                'message' => $message
            ]))
            ->_display();
        exit;
    }
}
