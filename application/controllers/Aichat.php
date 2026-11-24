<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Aichat
 * Fitur AI Chat Asisten Pendidikan Khusus (Canonical RAG/KBA + Dynamic Skills Lintas Lembaga).
 * - Pemisahan tegas lintas lembaga (SaaS-ready):
 *     * Mode Dinas / Kemendikdasmen (BSKAP 046 & 058/2025, Permendikdasmen 10, 12, 13/2025 & 1/2026)
 *     * Mode Kemenag / Madrasah KBC (KMA 1503/2025, Kepdirjen Pendis 6077/2025 + standar nasional)
 * - Auto-konteks profil sekolah & guru dari DB NOS
 * - Ekspor jawaban AI langsung ke Word (.docx) siap cetak
 * - Akses siswa diblokir total (HTTP 403) demi integritas ujian CBT.
 */
class Aichat extends CI_Controller
{
    protected $currentUser;
    protected $isAdmin = false;
    protected $roleName = 'guru';

    public function __construct()
    {
        parent::__construct();

        $method     = strtolower($this->router->fetch_method());
        $isHtmlPage = in_array($method, ['index', 'export_docx'], true);

        if (!$this->ion_auth->logged_in()) {
            if ($isHtmlPage) {
                redirect('auth');
            }
            $this->sendJsonError(401, 'Sesi login telah berakhir. Silakan login kembali.');
        }

        $this->isAdmin = (bool)$this->ion_auth->is_admin();
        $isGuru        = (bool)$this->ion_auth->in_group('guru');
        if (!$this->isAdmin && !$isGuru) {
            if ($isHtmlPage) {
                show_error(
                    'Fitur AI Chat hanya tersedia untuk Administrator dan Guru, <a href="' . base_url('dashboard') . '">Kembali ke beranda</a>',
                    403,
                    'Akses Ditolak'
                );
            }
            $this->sendJsonError(403, 'Akses ditolak. Fitur AI Chat hanya tersedia untuk Administrator dan Guru.');
        }

        $this->currentUser = $this->ion_auth->user()->row();
        $this->roleName    = $this->isAdmin ? 'admin' : 'guru';

        $this->load->library('MantaAiClient');
        $this->load->library('AiKnowledgeEngine');
        $this->load->library('AiDocxExporter');
        $this->load->library('AiAttachmentExtractor');
        $this->load->model('Aichat_model', 'aichat');
        $this->load->model('Aiknowledge_model', 'aiknowledge');
        $this->load->model('Dashboard_model', 'dashboard');

        // Pastikan KBA & Skills bawaan sudah terisi
        $this->aiknowledgeengine->ensureSeeded(false);
    }

    /**
     * Halaman utama menu AI Chat (Admin & Guru).
     */
    public function index()
    {
        $tp      = $this->dashboard->getTahunActive();
        $smt     = $this->dashboard->getSemesterActive();
        $setting = $this->dashboard->getSetting();

        $defaultScope = $this->aiknowledgeengine->detectDefaultScope($setting);
        $activeCfg    = $this->mantaaiclient->getActiveConfig();
        $presetsMeta  = MantaAiClient::getProviderPresets();
        $providerKey  = $activeCfg['provider'];
        $providerLbl  = isset($presetsMeta[$providerKey]) ? $presetsMeta[$providerKey]['label'] : ucfirst($providerKey);
        $isConfigured = ($providerKey === 'custom') || !MantaAiClient::isPlaceholderKey($activeCfg['api_key']);

        $skillsByScope = [
            'dinas'   => $this->formatSkillsForJs($this->aiknowledge->getActiveSkillsForScope('dinas')),
            'kemenag' => $this->formatSkillsForJs($this->aiknowledge->getActiveSkillsForScope('kemenag'))
        ];

        $kbaCounts = [
            'dinas'   => count($this->aiknowledge->getAllDocs('dinas')) + count($this->aiknowledge->getAllDocs('umum')),
            'kemenag' => count($this->aiknowledge->getAllDocs('kemenag')) + count($this->aiknowledge->getAllDocs('dinas')) + count($this->aiknowledge->getAllDocs('umum'))
        ];

        $data = [
            'user'            => $this->currentUser,
            'judul'           => 'AI Chat Asisten Pendidikan',
            'subjudul'        => 'Asisten AI Berbasis KBA Regulasi & Skills Pendidikan',
            'setting'         => $setting,
            'tp'              => $this->dashboard->getTahun(),
            'tp_active'       => $tp,
            'smt'             => $this->dashboard->getSemester(),
            'smt_active'      => $smt,
            'is_admin'        => $this->isAdmin,
            'default_scope'   => $defaultScope,
            'skills_by_scope' => $skillsByScope,
            'kba_counts'      => $kbaCounts,
            'ai_provider_lbl' => $providerLbl,
            'ai_model'        => $activeCfg['model'],
            'ai_configured'   => $isConfigured,
            'initial_session' => (int)($this->input->get('session', true) ?? 0)
        ];

        if ($this->isAdmin) {
            $profile = $this->dashboard->getProfileAdmin($this->currentUser->id);
            $data['profile'] = $profile;
            $data['display_name'] = !empty($profile->nama_lengkap) ? $profile->nama_lengkap : ($this->currentUser->first_name ?: $this->currentUser->username);
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('ai/chat', $data);
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $guru = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $tp->id_tp, $smt->id_smt);
            $data['guru'] = $guru;
            $data['display_name'] = !empty($guru->nama_guru) ? $guru->nama_guru : ($this->currentUser->first_name ?: $this->currentUser->username);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('ai/chat', $data);
            $this->load->view('members/guru/templates/footer');
        }
    }

    /**
     * GET: Ambil daftar Skills aktif sesuai scope ('dinas' | 'kemenag') — dipakai oleh halaman penuh & floating widget.
     */
    public function skills()
    {
        try {
            $setting = $this->dashboard->getSetting();
            $defaultScope = $this->aiknowledgeengine->detectDefaultScope($setting);
            $scope = trim((string)($this->input->get('scope', true) ?? $defaultScope));
            $scope = ($scope === 'dinas') ? 'dinas' : 'kemenag';

            $skills = $this->formatSkillsForJs($this->aiknowledge->getActiveSkillsForScope($scope));
            $this->sendJsonSuccess([
                'status'        => true,
                'scope'         => $scope,
                'default_scope' => $defaultScope,
                'skills'        => $skills
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * GET: Daftar sesi percakapan milik user aktif.
     */
    public function sessions()
    {
        try {
            $archived = ((string)$this->input->get('archived', true) === '1');
            $sessions = $this->aichat->getSessionsByUser((int)$this->currentUser->id, 60, $archived);
            $activeCfg = $this->mantaaiclient->getActiveConfig();
            $isConfigured = ($activeCfg['provider'] === 'custom') || !MantaAiClient::isPlaceholderKey($activeCfg['api_key']);

            $this->sendJsonSuccess([
                'status'        => true,
                'sessions'      => $sessions,
                'archived'      => $archived,
                'model'         => $activeCfg['model'],
                'ai_configured' => $isConfigured
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * GET: Daftar pesan untuk sesi tertentu milik user aktif.
     */
    public function messages($sessionId = 0)
    {
        try {
            $sessionId = (int)$sessionId;
            if ($sessionId <= 0) {
                $this->sendJsonError(400, 'ID percakapan tidak valid.');
            }
            $session = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);
            if (!$session) {
                $this->sendJsonError(404, 'Percakapan tidak ditemukan.');
            }
            $messages = $this->aichat->getMessages($sessionId);
            $this->sendJsonSuccess([
                'status'   => true,
                'session'  => $session,
                'messages' => $messages
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Buat sesi percakapan baru secara eksplisit.
     */
    public function create_session()
    {
        try {
            $setting      = $this->dashboard->getSetting();
            $defaultScope = $this->aiknowledgeengine->detectDefaultScope($setting);
            $scope        = trim((string)($this->input->post('scope', true) ?? $defaultScope));
            $scope        = ($scope === 'dinas') ? 'dinas' : 'kemenag';

            $skillCode = trim((string)($this->input->post('skill', true) ?? ($this->input->post('preset', true) ?? 'asisten_umum')));
            $skillObj  = $this->aiknowledge->getSkillByCode($skillCode);
            if (!$skillObj) {
                $skillCode = 'asisten_umum';
            }

            $title = trim((string)($this->input->post('title', true) ?? 'Percakapan Baru'));
            if ($title === '') {
                $title = 'Percakapan Baru';
            }

            $activeCfg = $this->mantaaiclient->getActiveConfig();
            $newId = $this->aichat->createSession(
                (int)$this->currentUser->id,
                $this->roleName,
                $title,
                $skillCode,
                $activeCfg['model'],
                $scope
            );
            $session = $this->aichat->getSession($newId, (int)$this->currentUser->id);

            $this->sendJsonSuccess([
                'status'  => true,
                'session' => $session
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Ubah judul sesi percakapan.
     */
    public function rename_session()
    {
        try {
            $sessionId = (int)$this->input->post('session_id', true);
            $title     = trim((string)($this->input->post('title', true) ?? ''));
            if ($sessionId <= 0 || $title === '') {
                $this->sendJsonError(400, 'ID percakapan dan judul baru wajib diisi.');
            }
            $session = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);
            if (!$session) {
                $this->sendJsonError(404, 'Percakapan tidak ditemukan.');
            }
            $this->aichat->updateSessionTitle($sessionId, (int)$this->currentUser->id, $title);
            $updated = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);

            $this->sendJsonSuccess([
                'status'  => true,
                'session' => $updated
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Sematkan atau lepas sematan sesi percakapan.
     */
    public function pin_session()
    {
        try {
            $sessionId = (int)$this->input->post('session_id', true);
            $pinned    = ((string)$this->input->post('pinned', true) === '1');
            if ($sessionId <= 0) {
                $this->sendJsonError(400, 'ID percakapan tidak valid.');
            }
            $session = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);
            if (!$session) {
                $this->sendJsonError(404, 'Percakapan tidak ditemukan.');
            }
            $this->aichat->setSessionPinned($sessionId, (int)$this->currentUser->id, $pinned);
            $updated = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);

            $this->sendJsonSuccess([
                'status'  => true,
                'session' => $updated
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Arsipkan atau pulihkan sesi percakapan.
     */
    public function archive_session()
    {
        try {
            $sessionId = (int)$this->input->post('session_id', true);
            $archived  = ((string)$this->input->post('archived', true) === '1');
            if ($sessionId <= 0) {
                $this->sendJsonError(400, 'ID percakapan tidak valid.');
            }
            $session = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);
            if (!$session) {
                $this->sendJsonError(404, 'Percakapan tidak ditemukan.');
            }
            $this->aichat->setSessionArchived($sessionId, (int)$this->currentUser->id, $archived);
            $updated = $this->aichat->getSession($sessionId, (int)$this->currentUser->id);

            $this->sendJsonSuccess([
                'status'  => true,
                'session' => $updated
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Hapus satu sesi percakapan.
     */
    public function delete_session()
    {
        try {
            $sessionId = (int)$this->input->post('session_id', true);
            if ($sessionId <= 0) {
                $this->sendJsonError(400, 'ID percakapan tidak valid.');
            }
            $deleted = $this->aichat->deleteSession($sessionId, (int)$this->currentUser->id);
            if (!$deleted) {
                $this->sendJsonError(404, 'Percakapan tidak ditemukan atau sudah dihapus.');
            }
            $this->sendJsonSuccess([
                'status'  => true,
                'message' => 'Percakapan berhasil dihapus.'
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Hapus semua riwayat percakapan user saat ini.
     */
    public function clear_sessions()
    {
        try {
            $this->aichat->clearAllSessions((int)$this->currentUser->id);
            $this->sendJsonSuccess([
                'status'  => true,
                'message' => 'Seluruh riwayat percakapan Anda berhasil dihapus.'
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * POST: Kirim pesan ke AI dengan Canonical RAG/KBA + Skill SOP + Auto-Konteks Sekolah/Guru.
     */
    public function send()
    {
        try {
            $userId    = (int)$this->currentUser->id;
            $sessionId = (int)($this->input->post('session_id', true) ?? 0);
            $message   = trim((string)($this->input->post('message', false) ?? ''));

            $setting      = $this->dashboard->getSetting();
            $defaultScope = $this->aiknowledgeengine->detectDefaultScope($setting);
            $rawScope     = trim((string)($this->input->post('scope', true) ?? $defaultScope));
            $scope        = ($rawScope === 'dinas') ? 'dinas' : 'kemenag';

            $rawSkill = trim((string)($this->input->post('skill', true) ?? ($this->input->post('preset', true) ?? 'asisten_umum')));
            $skillObj = $this->resolveSkill($rawSkill, $scope);
            $skillCode = $skillObj ? (string)$skillObj->skill_code : 'asisten_umum';

            // Tangani lampiran file opsional (.docx, .xlsx, .pptx, .pdf, .csv, .txt, .md, .json)
            $attachmentInfo = null;
            if (!empty($_FILES['attachment']) && isset($_FILES['attachment']['error']) && (int)$_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
                $attachmentInfo = $this->aiattachmentextractor->extractFromUpload($_FILES['attachment'], 24000);
            }

            if ($message === '' && $attachmentInfo === null) {
                $this->sendJsonError(400, 'Pesan atau lampiran file tidak boleh kosong.');
            }
            if ($message === '' && $attachmentInfo !== null) {
                $message = 'Tolong analisis, ringkas poin-poin utamanya, dan berikan rekomendasi perbaikan dari dokumen terlampir ini.';
            }
            if (mb_strlen($message) > 12000) {
                $this->sendJsonError(400, 'Pesan terlalu panjang (maksimal 12.000 karakter).');
            }

            // Pesan yang disimpan & ditampilkan di riwayat chat (ringkas + badge lampiran)
            $savedUserMessage = $attachmentInfo
                ? "📎 [Lampiran: {$attachmentInfo['filename']} ({$attachmentInfo['size_label']})]\n{$message}"
                : $message;

            // Pesan lengkap yang dikirim ke LLM API (termasuk isi teks hasil ekstraksi file)
            $llmUserMessage = $message;
            if ($attachmentInfo) {
                $llmUserMessage .= "\n\n=== ISI DOKUMEN LAMPIRAN: {$attachmentInfo['filename']} ({$attachmentInfo['size_label']}, {$attachmentInfo['char_count']} karakter) ===\n"
                    . $attachmentInfo['text']
                    . "\n=== AKHIR DOKUMEN LAMPIRAN ===";
            }

            // Pastikan atau buat sesi
            $session = null;
            if ($sessionId > 0) {
                $session = $this->aichat->getSession($sessionId, $userId);
            }

            $activeCfg = $this->mantaaiclient->getActiveConfig();
            $titleSeed = $attachmentInfo ? ($attachmentInfo['filename'] . ' — ' . $message) : $message;
            if (!$session) {
                $autoTitle = $this->makeAutoTitle($titleSeed);
                $sessionId = $this->aichat->createSession($userId, $this->roleName, $autoTitle, $skillCode, $activeCfg['model'], $scope);
                $session   = $this->aichat->getSession($sessionId, $userId);
            } else {
                if ($session->preset !== $skillCode || ($session->scope ?? '') !== $scope) {
                    $this->aichat->updateSessionMeta($sessionId, $userId, $skillCode, $scope);
                    $session->preset = $skillCode;
                    $session->scope  = $scope;
                }
                if ($session->title === 'Percakapan Baru') {
                    $autoTitle = $this->makeAutoTitle($titleSeed);
                    $this->aichat->updateSessionTitle($sessionId, $userId, $autoTitle);
                    $session->title = $autoTitle;
                }
            }

            // 1. Retrieval KBA Kanonik terisolasi per scope ('dinas' vs 'kemenag')
            $ragQuery = $attachmentInfo ? ($message . ' ' . $attachmentInfo['filename'] . ' ' . mb_substr($attachmentInfo['text'], 0, 300)) : $message;
            $rag = $this->aiknowledgeengine->retrieve($ragQuery, $scope, $skillObj, 4);

            // 2. Bangun System Prompt: SOP Skill + Konteks Lembaga/Guru Live + Rujukan KBA Kanonik
            $institutionBlock = $this->buildLiveInstitutionContext($setting, $scope);
            $skillPrompt      = $skillObj
                ? (string)$skillObj->system_prompt
                : 'Anda adalah Asisten AI Pendidikan Indonesia yang akurat, terstruktur, dan ramah.';

            $scopeGuard = ($scope === 'dinas')
                ? "ATURAN JALUR LEMBAGA (DINAS / KEMENDIKDASMEN): Fokus pada regulasi Kemendikdasmen (Permendikdasmen 10/2025, 12/2025, 13/2025, 1/2026, BSKAP 046/2025, BSKAP 058/2025). JANGAN menyertakan istilah/regulasi khusus Kemenag (seperti KMA 1503/2025 atau KBC) kecuali pengguna memintanya secara eksplisit."
                : "ATURAN JALUR LEMBAGA (KEMENAG / MADRASAH KBC): Selaraskan perangkat & saran pembelajaran dengan KMA 1503/2025 & Kepdirjen Pendis 6077/2025 (Kurikulum Berbasis Cinta / Panca Cinta) yang terpadu dengan Pembelajaran Mendalam (Permendikdasmen 1/2026) & 8 Dimensi Profil Lulusan (Permendikdasmen 10/2025).";

            $systemParts = array_filter([
                $skillPrompt,
                $scopeGuard,
                $institutionBlock,
                $rag['context_block']
            ]);
            $systemText = implode("\n\n", $systemParts);

            // 3. Susun riwayat percakapan
            $historyRows = $this->aichat->getRecentMessagesForContext($sessionId, 16);
            $apiMessages = [
                ['role' => 'system', 'content' => $systemText]
            ];
            foreach ($historyRows as $hr) {
                $apiMessages[] = [
                    'role'    => $hr->role,
                    'content' => (string)$hr->content
                ];
            }
            $apiMessages[] = [
                'role'    => 'user',
                'content' => $llmUserMessage
            ];

            $temperature = ($skillObj && isset($skillObj->temperature)) ? (float)$skillObj->temperature : 0.65;

            // 4. Panggil AI API
            $aiResult = $this->mantaaiclient->chat($apiMessages, [
                'temperature' => $temperature,
                'max_tokens'  => 2800
            ]);

            // 5. Simpan ke database
            $userMsgId = $this->aichat->addMessage($sessionId, 'user', $savedUserMessage, null, null, []);
            $aiMsgId   = $this->aichat->addMessage(
                $sessionId,
                'assistant',
                $aiResult['reply'],
                $aiResult['model'],
                $aiResult['latency_ms'],
                $rag['sources']
            );
            $this->aichat->touchSession($sessionId, $aiResult['model']);
            $session = $this->aichat->getSession($sessionId, $userId);

            $nowStr = date('Y-m-d H:i:s');
            $this->sendJsonSuccess([
                'status'  => true,
                'session' => $session,
                'reply'   => $aiResult['reply'],
                'assistant_message_id' => $aiMsgId,
                'cited_sources'        => $rag['sources'],
                'attachment'           => $attachmentInfo ? [
                    'filename'   => $attachmentInfo['filename'],
                    'size_label' => $attachmentInfo['size_label'],
                    'char_count' => $attachmentInfo['char_count'],
                    'truncated'  => $attachmentInfo['truncated'],
                ] : null,
                'user_message' => [
                    'id'            => $userMsgId,
                    'session_id'    => $sessionId,
                    'role'          => 'user',
                    'content'       => $savedUserMessage,
                    'cited_sources' => [],
                    'created_at'    => $nowStr
                ],
                'assistant_message' => [
                    'id'            => $aiMsgId,
                    'session_id'    => $sessionId,
                    'role'          => 'assistant',
                    'content'       => $aiResult['reply'],
                    'model'         => $aiResult['model'],
                    'latency_ms'    => $aiResult['latency_ms'],
                    'cited_sources' => $rag['sources'],
                    'created_at'    => $nowStr
                ]
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * GET: Ekspor satu jawaban AI (berdasarkan message_id milik user) menjadi dokumen Word (.docx) ber-kop sekolah/madrasah.
     */
    public function export_docx($messageId = 0)
    {
        $tmpPath = null;
        try {
            $messageId = (int)$messageId;
            if ($messageId <= 0) {
                show_error('ID pesan tidak valid.', 400);
            }
            $msg = $this->aichat->getMessageOwnedByUser($messageId, (int)$this->currentUser->id);
            if (!$msg) {
                show_error('Pesan tidak ditemukan atau Anda tidak memiliki akses.', 404);
            }

            $setting = $this->dashboard->getSetting();
            $school  = !empty($setting->sekolah) ? (string)$setting->sekolah : (!empty($setting->nama_aplikasi) ? (string)$setting->nama_aplikasi : 'NOS');
            $address = trim((string)($setting->alamat ?? ''));
            $scopeLbl = ($msg->scope === 'dinas') ? 'Dinas / Kemendikdasmen' : 'Kemenag / Madrasah (KBC)';

            $author = trim((string)($this->currentUser->first_name ?? '') . ' ' . (string)($this->currentUser->last_name ?? ''));
            if ($author === '') {
                $author = (string)$this->currentUser->username;
            }
            $sources = !empty($msg->cited_sources) ? (json_decode($msg->cited_sources, true) ?: []) : [];

            $docTitle = trim((string)($msg->session_title ?: 'Dokumen AI Asisten'));
            $tmpPath = $this->aidocxexporter->generateTempDocx($docTitle, (string)$msg->content, [
                'school'      => $school,
                'address'     => $address,
                'author'      => $author,
                'scope_label' => $scopeLbl,
                'sources'     => $sources
            ]);

            $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $docTitle);
            $safeName = trim(substr($safeName, 0, 60), '_') ?: 'Dokumen_AI';
            $filename = "AI_{$safeName}_" . date('Ymd_His') . ".docx";

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Description: File Transfer');
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $filename . '"; filename*="UTF-8\'\'' . rawurlencode($filename) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            header('Content-Length: ' . filesize($tmpPath));

            readfile($tmpPath);
            @unlink($tmpPath);
            exit;
        } catch (Exception $e) {
            if (!empty($tmpPath) && file_exists($tmpPath)) {
                @unlink($tmpPath);
            }
            show_error('Gagal mengekspor dokumen Word: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Resolusi kode skill (termasuk fallback dari preset lama ke skill baru).
     */
    protected function resolveSkill(string $code, string $scope)
    {
        $legacyMap = [
            'umum'      => 'asisten_umum',
            'rpp'       => ($scope === 'dinas') ? 'modul_ajar_dinas' : 'modul_ajar_kbc',
            'kisi_kisi' => 'kisi_kisi_hots',
            'ringkasan' => 'ringkasan_materi',
            'rubrik'    => 'rubrik_kktp',
            'koreksi'   => 'koreksi_esai'
        ];
        if (isset($legacyMap[$code])) {
            $code = $legacyMap[$code];
        }
        $skill = $this->aiknowledge->getSkillByCode($code);
        if ($skill && (int)$skill->is_active === 1) {
            // Pastikan skill lintas-scope tidak bocor (misal skill dinas dipakai di mode kemenag atau sebaliknya)
            if ($skill->scope === 'umum' || $skill->scope === $scope) {
                return $skill;
            }
        }
        return $this->aiknowledge->getSkillByCode('asisten_umum');
    }

    /**
     * Bangun konteks satuan pendidikan + guru yang sedang login secara langsung dari DB NOS.
     */
    protected function buildLiveInstitutionContext($setting, string $scope): string
    {
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();

        $satuanMap = ['1' => ['1' => 'SD', '2' => 'MI'], '2' => ['1' => 'SMP', '2' => 'MTs'], '3' => ['1' => 'SMA', '2' => 'MA', '3' => 'SMK']];
        $jenjang   = (string)($setting->jenjang ?? '3');
        $satKey    = (string)($setting->satuan_pendidikan ?? '1');
        $satLabel  = $satuanMap[$jenjang][$satKey] ?? ($scope === 'kemenag' ? 'Madrasah' : 'Sekolah');

        $schoolName = !empty($setting->sekolah) ? (string)$setting->sekolah : (!empty($setting->nama_aplikasi) ? (string)$setting->nama_aplikasi : 'Satuan Pendidikan');
        $tpStr      = $tp ? ($tp->tahun ?? '') : '';
        $smtStr     = $smt ? ($smt->smt ?? '') : '';
        $trackLabel = ($scope === 'dinas') ? 'Sekolah di bawah Dinas Pendidikan / Kemendikdasmen' : 'Madrasah di bawah Kementerian Agama (Kemenag — Kurikulum Berbasis Cinta)';

        $lines = [
            "=== KONTEKS SATUAN PENDIDIKAN & PENGGUNA (OTOMATIS DARI SISTEM) ===",
            "- Satuan Pendidikan : {$schoolName} ({$satLabel})",
            "- Jalur Kurikulum   : {$trackLabel}",
            "- Tahun Pelajaran   : {$tpStr} Semester {$smtStr}",
            "- Peran Pengguna    : " . ($this->isAdmin ? 'Administrator / Waka Kurikulum' : 'Guru')
        ];

        // Jika Guru, tambahkan nama & mapel yang diampu secara otomatis
        if (!$this->isAdmin && $tp && $smt) {
            $guru = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $tp->id_tp, $smt->id_smt);
            if ($guru) {
                $lines[] = "- Nama Guru         : " . (string)($guru->nama_guru ?? '');
                if (!empty($guru->mapel_kelas)) {
                    $mk = @unserialize($guru->mapel_kelas);
                    if (is_array($mk) && !empty($mk)) {
                        $mapelNames = [];
                        foreach ($mk as $item) {
                            if (!empty($item['nama_mapel'])) {
                                $mapelNames[] = (string)$item['nama_mapel'];
                            }
                        }
                        if (!empty($mapelNames)) {
                            $lines[] = "- Mapel Diampu      : " . implode(', ', array_unique($mapelNames));
                        }
                    }
                }
            }
        }

        return implode("\n", $lines);
    }

    protected function formatSkillsForJs(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'code'        => $r->skill_code,
                'label'       => $r->name,
                'short'       => $r->short_label,
                'scope'       => $r->scope,
                'category'    => $r->category,
                'icon'        => $r->icon,
                'color'       => $r->color,
                'description' => $r->description,
                'starter'     => $r->starter_prompt
            ];
        }
        return $out;
    }

    private function makeAutoTitle(string $text): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($text));
        if (mb_strlen($clean) <= 55) {
            return $clean;
        }
        return mb_substr($clean, 0, 52) . '...';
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
