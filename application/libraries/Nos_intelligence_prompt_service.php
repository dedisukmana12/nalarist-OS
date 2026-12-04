<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';
require_once __DIR__ . '/Nos_ai_branding.php';
require_once __DIR__ . '/Nos_intelligence_prompt_catalog.php';

/**
 * NOS Intelligence Prompt Engine:
 * Read-only curriculum/teacher context pull (CP, TP, ATP, Prota, Promes, KBA),
 * 9-component prompt architecture, external platform formatting (Canva, CapCut, Omni, PPT, Visual),
 * Rubric 100 evaluation, versioned optimization, and school blueprint approval governance.
 */
class Nos_intelligence_prompt_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ci->load->model('Nos_intelligence_prompt_model', 'nos_prompt');
        $this->ci->load->model('Aistudio_model', 'aistudio');
        $this->ci->load->model('Kurikulum_model', 'kurikulum');
    }

    protected function cleanText($val, int $max = 2000): string
    {
        $txt = trim(strip_tags((string)$val));
        // Redact accidental NIK/16-digit numbers for student/teacher data minimization
        $txt = preg_replace('/\b\d{16}\b/', '[DATA-PRIBADI-DISEMBUNYIKAN]', $txt);
        return mb_substr($txt, 0, $max);
    }

    protected function assertSafeEducationalIntent(string $text): void
    {
        $lower = mb_strtolower($text);
        $blocked = ['data gaji pegawai', 'slip payroll', 'catatan bk rahasia', 'kasus konseling siswa'];
        foreach ($blocked as $term) {
            if (mb_strpos($lower, $term) !== false) {
                throw new Ai_exception('Permintaan ditolak oleh kebijakan privasi: data Payroll dan BK Rahasia tidak boleh dimasukkan ke dalam prompt.', 422, 'POLICY_VIOLATION');
            }
        }
    }

    protected function decodeJson($val, array $fallback = []): array
    {
        if (is_array($val)) return $val;
        if (!is_string($val) || trim($val) === '') return $fallback;
        $dec = json_decode($val, true);
        return is_array($dec) ? $dec : $fallback;
    }

    protected function schoolSettingSummary(): array
    {
        $setting = $this->ci->db->limit(1)->get('setting')->row();
        $jenjangMap = [1 => 'SD/MI', 2 => 'SMP/MTs', 3 => 'SMA/MA/SMK'];
        $jenjangLabel = $setting && isset($jenjangMap[(int)($setting->jenjang ?? 0)])
            ? $jenjangMap[(int)$setting->jenjang]
            : 'Sekolah/Madrasah';
        $scope = isset($this->ci->aiknowledgeengine)
            ? $this->ci->aiknowledgeengine->detectDefaultScope($setting)
            : 'kemenag';
        return [
            'nama_sekolah' => $setting ? (string)($setting->sekolah ?? NOS_TENANT_NAME) : NOS_TENANT_NAME,
            'jenjang_label' => $jenjangLabel,
            'institution_scope' => $scope,
        ];
    }

    protected function allowedMapels($user): array
    {
        $isManager = $this->auth->globalManager($user);
        $allowed = [];
        if (!$isManager) {
            $allowed = $this->auth->allowedMapelIds($user);
            if (empty($allowed)) return [];
        }
        $q = $this->ci->db->select('id_mapel, nama_mapel, kode')->from('master_mapel');
        if (!$isManager) {
            $q->where_in('id_mapel', $allowed);
        }
        return $q->order_by('nama_mapel', 'ASC')->get()->result_array();
    }

    protected function summarizeProject(object $p): array
    {
        $tp = $this->decodeJson($p->data_tp_json ?? null);
        $prota = $this->decodeJson($p->data_prota_json ?? null);
        $promes = $this->decodeJson($p->data_promes_json ?? null);
        $modul = $this->decodeJson($p->data_modul_json ?? null);
        $kisi = $this->decodeJson($p->data_kisi_json ?? null);
        return [
            'id' => (int)$p->id,
            'judul_proyek' => (string)$p->judul_proyek,
            'id_mapel' => (int)$p->id_mapel,
            'nama_mapel' => (string)($p->nama_mapel ?? ''),
            'fase' => (string)$p->fase,
            'tingkat' => (string)$p->tingkat,
            'id_cp' => $p->id_cp ? (int)$p->id_cp : null,
            'status_tahap' => (string)$p->status_tahap,
            'has_tp' => !empty($tp),
            'tp_count' => count($tp),
            'has_prota' => !empty($prota),
            'has_promes' => !empty($promes),
            'has_modul' => !empty($modul),
            'has_kisi' => !empty($kisi),
        ];
    }

    public function bootstrap($user): array
    {
        $this->auth->assertCanUse($user);
        $period = $this->auth->period();
        $isManager = $this->auth->globalManager($user);
        $guruId = $isManager ? null : $this->auth->guruId($user);

        $projects = [];
        if ($isManager || $guruId > 0) {
            foreach ($this->ci->aistudio->getProyekList($guruId, $period['id_tp'], $period['id_smt']) as $row) {
                $projects[] = $this->summarizeProject($row);
            }
        }

        $userId = (int)$user->id;
        $totalSaved = (int)$this->ci->db->where('user_id', $userId)->count_all_results('nos_prompt_items');
        $avgRow = $this->ci->db->select_avg('latest_score', 'avg_score')->where('user_id', $userId)->get('nos_prompt_items')->row();
        $pendingApprovals = $isManager
            ? (int)$this->ci->db->where('status', 'pending')->count_all_results('nos_prompt_approvals')
            : 0;

        $cfg = $this->ci->ai_client->getActiveConfig();
        $quota = isset($this->ci->saas_ai)
            ? $this->ci->saas_ai->getQuotaSummary()
            : ['limit' => 0, 'used' => 0, 'remaining' => 0, 'mode' => 'byok'];

        return [
            'addon_name' => 'NOS Intelligence Prompt',
            'school' => $this->schoolSettingSummary(),
            'period' => $period,
            'can_manage' => $isManager,
            'external_platforms' => Nos_intelligence_prompt_catalog::externalPlatforms(),
            'categories' => Nos_intelligence_prompt_catalog::categories(),
            'rubric_criteria' => Nos_intelligence_prompt_catalog::rubricCriteria(),
            'provisional_threshold' => Nos_intelligence_prompt_catalog::PROVISIONAL_THRESHOLD,
            'blueprints' => $this->ci->nos_prompt->getMergedBlueprints(),
            'mapel_list' => $this->allowedMapels($user),
            'proyek_list' => $projects,
            'stats' => [
                'saved_prompts' => $totalSaved,
                'average_score' => $avgRow && $avgRow->avg_score !== null ? round((float)$avgRow->avg_score, 1) : 0,
                'pending_approvals' => $pendingApprovals,
            ],
            'quota' => $quota,
            'ai_provider' => [
                'engine_label' => Nos_ai_branding::engineLabel(),
                'label' => Nos_ai_branding::providerLabel($cfg['provider']),
                'model' => Nos_ai_branding::modelLabel($cfg['provider'], $cfg['model']),
                'configured' => $cfg['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($cfg['api_key']),
            ],
        ];
    }

    public function curriculumContext($user, int $mapelId, string $fase, int $proyekId = 0): array
    {
        $this->auth->assertCanUse($user);
        $fase = strtoupper(trim($fase)) ?: 'E';
        if (!in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            throw new Ai_exception('Fase kurikulum tidak valid (gunakan A s.d. F).', 422, 'VALIDATION_ERROR');
        }
        if ($mapelId > 0) {
            $this->auth->assertMapel($user, $mapelId);
        }

        $cpRows = [];
        if ($mapelId > 0 && $this->ci->db->table_exists('kurikulum_cp_bank')) {
            $cpRows = $this->ci->db->where('aktif', 1)->where('id_mapel', $mapelId)->where('fase', $fase)
                ->order_by('id', 'ASC')->get('kurikulum_cp_bank')->result_array();
        }

        $projectDetail = null;
        if ($proyekId > 0) {
            $proj = $this->auth->project($user, $proyekId);
            $tpList = $this->decodeJson($proj['data_tp_json'] ?? null);
            $prota = $this->decodeJson($proj['data_prota_json'] ?? null);
            $promes = $this->decodeJson($proj['data_promes_json'] ?? null);
            $modul = $this->decodeJson($proj['data_modul_json'] ?? null);
            $kisi = $this->decodeJson($proj['data_kisi_json'] ?? null);
            $projectDetail = [
                'id' => (int)$proj['id'],
                'judul_proyek' => (string)$proj['judul_proyek'],
                'fase' => (string)$proj['fase'],
                'tingkat' => (string)$proj['tingkat'],
                'id_cp' => !empty($proj['id_cp']) ? (int)$proj['id_cp'] : null,
                'tp_list' => $tpList,
                'prota_summary' => $this->compactProtaSummary($prota),
                'promes_summary' => $this->compactPromesSummary($promes),
                'modul_summary' => $this->compactModulSummary($modul),
                'kisi_count' => count($kisi),
            ];
        }

        return [
            'fase' => $fase,
            'cp_list' => array_map(static function ($r) {
                return [
                    'id' => (int)$r['id'],
                    'elemen' => (string)($r['elemen'] ?? 'Umum'),
                    'narasi_cp' => (string)($r['narasi_cp'] ?? ''),
                ];
            }, $cpRows),
            'project_context' => $projectDetail,
        ];
    }

    protected function compactProtaSummary(array $prota): string
    {
        if (empty($prota)) return '';
        if (isset($prota['total_jp'])) {
            return 'Total Alokasi Prota: ' . (int)$prota['total_jp'] . ' JP (' . count((array)($prota['alokasi'] ?? $prota['rows'] ?? [])) . ' unit TP).';
        }
        $lines = [];
        foreach (array_slice($prota, 0, 5) as $item) {
            if (is_array($item)) {
                $kode = $item['kode_tp'] ?? ($item['unit'] ?? 'Unit');
                $jp = $item['alokasi_jp'] ?? ($item['jp'] ?? '');
                $lines[] = trim($kode . ($jp !== '' ? " ({$jp} JP)" : ''));
            }
        }
        return implode('; ', array_filter($lines));
    }

    protected function compactPromesSummary(array $promes): string
    {
        if (empty($promes)) return '';
        if (isset($promes['minggu_efektif'])) {
            return 'Minggu Efektif Promes: ' . (int)$promes['minggu_efektif'] . ' pekan.';
        }
        $count = count($promes);
        return "Terjadwal dalam {$count} distribusi pekan/bulan pada Program Semester.";
    }

    protected function compactModulSummary(array $modul): string
    {
        if (empty($modul)) return '';
        $model = $modul['model_pembelajaran'] ?? ($modul['pendekatan'] ?? 'Deep Learning & 8DPL');
        $pemantik = is_array($modul['pertanyaan_pemantik'] ?? null)
            ? implode(' | ', array_slice($modul['pertanyaan_pemantik'], 0, 2))
            : (string)($modul['pertanyaan_pemantik'] ?? '');
        return trim("Model KBM: {$model}." . ($pemantik !== '' ? " Pemantik: {$pemantik}" : ''));
    }

    public function generate($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $period = $this->auth->period();
        $school = $this->schoolSettingSummary();

        $mode = strtolower(trim((string)($input['mode'] ?? 'template'))) === 'ai' ? 'ai' : 'template';
        $platformCode = trim((string)($input['target_platform'] ?? 'canva'));
        $platform = $this->findPlatform($platformCode);
        $category = $this->validateCategory((string)($input['category'] ?? 'slide_presentasi'));
        $blueprintCode = trim((string)($input['blueprint_code'] ?? ''));
        $blueprint = $this->findBlueprint($blueprintCode, $platformCode);

        $mapelId = (int)($input['id_mapel'] ?? 0);
        $mapelName = 'Lintas Mata Pelajaran';
        if ($mapelId > 0) {
            $this->auth->assertMapel($user, $mapelId);
            $mRow = $this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row();
            if ($mRow) $mapelName = (string)$mRow->nama_mapel;
        }

        $fase = strtoupper(trim((string)($input['fase'] ?? 'E'))) ?: 'E';
        if (!in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) $fase = 'E';
        $tingkat = $this->cleanText($input['tingkat'] ?? 'X', 16) ?: 'X';
        $topik = $this->cleanText($input['topic'] ?? '', 300);
        $tujuan = $this->cleanText($input['objective'] ?? '', 600);
        $karakterSiswa = $this->cleanText($input['student_profile'] ?? '', 400);
        $batasanTambahan = $this->cleanText($input['constraints'] ?? '', 500);
        $artifactType = $this->cleanText($input['output_artifact_type'] ?? ($platform['artifact_types'][0] ?? 'Bahan Ajar'), 100);
        $durasiAtauJumlah = $this->cleanText($input['target_length'] ?? '', 80);

        if ($topik === '' && $tujuan === '') {
            throw new Ai_exception('Topik materi atau tujuan bahan ajar wajib diisi.', 422, 'VALIDATION_ERROR');
        }
        $this->assertSafeEducationalIntent($topik . ' ' . $tujuan . ' ' . $karakterSiswa . ' ' . $batasanTambahan);

        // Pull Read-Only Curriculum Context
        $cpId = (int)($input['id_cp'] ?? 0);
        $proyekId = (int)($input['id_proyek'] ?? 0);
        $curr = $this->curriculumContext($user, $mapelId, $fase, $proyekId);

        $selectedCpText = '';
        if ($cpId > 0) {
            foreach ($curr['cp_list'] as $c) {
                if ((int)$c['id'] === $cpId) {
                    $selectedCpText = ($c['elemen'] ? "[Elemen: {$c['elemen']}] " : '') . $c['narasi_cp'];
                    break;
                }
            }
        } elseif (!empty($curr['cp_list'])) {
            $firstCp = $curr['cp_list'][0];
            $cpId = (int)$firstCp['id'];
            $selectedCpText = ($firstCp['elemen'] ? "[Elemen: {$firstCp['elemen']}] " : '') . $firstCp['narasi_cp'];
        }

        $tpTexts = [];
        $dimensi8dpl = [];
        $protaSummary = '';
        $promesSummary = '';
        $modulSummary = '';
        if (!empty($curr['project_context'])) {
            $pc = $curr['project_context'];
            foreach ((array)$pc['tp_list'] as $tpItem) {
                if (is_array($tpItem) && !empty($tpItem['rumusan_tp'])) {
                    $kode = $tpItem['kode_tp'] ?? 'TP';
                    $jp = !empty($tpItem['alokasi_jp']) ? " ({$tpItem['alokasi_jp']} JP)" : '';
                    $tpTexts[] = "{$kode}{$jp}: {$tpItem['rumusan_tp']}";
                    foreach ((array)($tpItem['dimensi_8dpl'] ?? []) as $d) {
                        if (is_string($d) && trim($d) !== '') $dimensi8dpl[] = trim($d);
                    }
                }
            }
            $dimensi8dpl = array_values(array_unique($dimensi8dpl));
            $protaSummary = (string)$pc['prota_summary'];
            $promesSummary = (string)$pc['promes_summary'];
            $modulSummary = (string)$pc['modul_summary'];
        }

        // Retrieve KBA Regulations / Pedagogical references (Read-Only, Scoped)
        $kbaSources = [];
        $kbaSnippet = '';
        if (isset($this->ci->aiknowledgeengine)) {
            try {
                $qKba = trim("{$mapelName} Fase {$fase} {$topik} CP TP ATP pembelajaran mendalam");
                $ret = $this->ci->aiknowledgeengine->retrieve($qKba, $school['institution_scope'], null, 2);
                foreach ((array)($ret['sources'] ?? []) as $src) {
                    $kbaSources[] = [
                        'code' => (string)($src['code'] ?? 'KBA'),
                        'title' => (string)($src['title'] ?? 'Referensi Kurikulum'),
                        'scope' => strtoupper((string)($src['scope'] ?? 'PLATFORM')),
                    ];
                }
                if (!empty($ret['chunks'][0]['content'])) {
                    $kbaSnippet = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$ret['chunks'][0]['content']))), 0, 280);
                }
            } catch (Throwable $e) {
                log_message('debug', 'NOS Intelligence Prompt KBA skip: ' . $e->getMessage());
            }
        }

        // Identify missing optional/critical context transparently (never hallucinate)
        $missingFields = [];
        if ($mapelId <= 0) $missingFields[] = 'Mata pelajaran spesifik belum dipilih';
        if ($selectedCpText === '') $missingFields[] = 'Capaian Pembelajaran (CP) belum tertaut dari Bank CP';
        if (empty($tpTexts)) $missingFields[] = 'Tujuan Pembelajaran (TP/ATP) belum ditarik dari Proyek Ajar Guru';
        if ($durasiAtauJumlah === '') $missingFields[] = 'Target jumlah slide / halaman / durasi video belum ditentukan spesifik';

        $contextSnapshot = [
            'sekolah' => $school['nama_sekolah'],
            'jenjang' => $school['jenjang_label'],
            'periode' => trim(($period['tahun'] ?? '') . ' • ' . ($period['semester'] ?? '')),
            'mapel' => $mapelName,
            'fase' => $fase,
            'tingkat' => $tingkat,
            'cp' => $selectedCpText,
            'tp_list' => $tpTexts,
            'dimensi_8dpl' => $dimensi8dpl,
            'prota' => $protaSummary,
            'promes' => $promesSummary,
            'modul' => $modulSummary,
            'kba_sources' => $kbaSources,
            'kba_snippet' => $kbaSnippet,
            'missing_fields' => $missingFields,
        ];

        $intentData = [
            'topic' => $topik,
            'objective' => $tujuan ?: "Menyusun {$artifactType} untuk materi {$topik} pada {$mapelName} Fase {$fase} Kelas {$tingkat}.",
            'student_profile' => $karakterSiswa,
            'constraints' => $batasanTambahan,
            'output_artifact_type' => $artifactType,
            'target_length' => $durasiAtauJumlah ?: $this->defaultLengthForPlatform($platformCode),
        ];

        // Deterministic baseline 9-component prompt + platform prompt
        $built = $this->composeDeterministicPrompt($intentData, $contextSnapshot, $platform, $blueprint);
        $creditsUsed = 0;
        $actualMode = 'template';
        $providerMeta = ['mode' => 'template_deterministic', 'credits_charged' => 0];

        if ($mode === 'ai') {
            $aiEnhanced = $this->enhanceWithAi($built, $intentData, $contextSnapshot, $platform, $blueprint);
            if ($aiEnhanced['used_ai']) {
                $built = $aiEnhanced['prompt_bundle'];
                $creditsUsed = 1;
                $actualMode = 'ai';
                $providerMeta = $aiEnhanced['provider_meta'];
            } else {
                $providerMeta = ['mode' => 'fallback_template', 'reason' => $aiEnhanced['reason'] ?? 'AI belum terkonfigurasi', 'credits_charged' => 0];
            }
        }

        $evaluation = $this->evaluatePromptBundle($built['sections'], $built['platform_prompt'], $contextSnapshot, $platform);

        $saveToLibrary = !array_key_exists('save', $input) || !empty($input['save']);
        $promptId = 0;
        if ($saveToLibrary) {
            $title = $this->cleanText($input['title'] ?? "{$platform['short_name']} • {$artifactType}: {$topik}", 185);
            $guruId = $this->auth->guruId($user);
            $this->ci->db->trans_begin();
            $this->ci->db->insert('nos_prompt_items', [
                'id_tp' => (int)$period['id_tp'],
                'id_smt' => (int)$period['id_smt'],
                'user_id' => (int)$user->id,
                'id_guru' => $guruId,
                'id_mapel' => $mapelId > 0 ? $mapelId : null,
                'fase' => $fase,
                'tingkat' => $tingkat,
                'id_cp' => $cpId > 0 ? $cpId : null,
                'id_proyek' => $proyekId > 0 ? $proyekId : null,
                'blueprint_code' => $blueprint ? $blueprint['blueprint_code'] : null,
                'title' => $title,
                'category' => $category,
                'target_platform' => $platformCode,
                'output_artifact_type' => $artifactType,
                'intent_json' => json_encode($intentData, JSON_UNESCAPED_UNICODE),
                'context_snapshot_json' => json_encode($contextSnapshot, JSON_UNESCAPED_UNICODE),
                'current_version' => 1,
                'latest_score' => (int)$evaluation['total_score'],
                'approval_status' => 'none',
            ]);
            $promptId = (int)$this->ci->db->insert_id();

            $this->ci->db->insert('nos_prompt_versions', [
                'prompt_id' => $promptId,
                'version_number' => 1,
                'generation_mode' => $actualMode,
                'sections_json' => json_encode($built['sections'], JSON_UNESCAPED_UNICODE),
                'compiled_prompt' => $built['compiled_prompt'],
                'platform_prompt' => $built['platform_prompt'],
                'change_summary' => 'Versi awal (' . ($actualMode === 'ai' ? 'AI Architect' : 'Template Terstruktur') . ')',
                'credits_used' => $creditsUsed,
                'provider_meta_json' => json_encode($providerMeta, JSON_UNESCAPED_UNICODE),
                'created_by' => (int)$user->id,
            ]);

            $this->ci->db->insert('nos_prompt_evaluations', [
                'prompt_id' => $promptId,
                'version_number' => 1,
                'total_score' => (int)$evaluation['total_score'],
                'passes_threshold' => $evaluation['passes_threshold'] ? 1 : 0,
                'criteria_json' => json_encode($evaluation['criteria'], JSON_UNESCAPED_UNICODE),
                'findings_json' => json_encode($evaluation['findings'], JSON_UNESCAPED_UNICODE),
                'recommendations_json' => json_encode($evaluation['recommendations'], JSON_UNESCAPED_UNICODE),
            ]);

            $this->ci->nos_prompt->logAudit((int)$user->id, 'prompt_generate', 'nos_prompt_items', (string)$promptId, [
                'mode' => $actualMode, 'platform' => $platformCode, 'score' => $evaluation['total_score'], 'credits_used' => $creditsUsed,
            ]);

            if ($this->ci->db->trans_status() === false) {
                $this->ci->db->trans_rollback();
                throw new Ai_exception('Gagal menyimpan prompt ke pustaka.', 500, 'DB_ERROR');
            }
            $this->ci->db->trans_commit();
        }

        return [
            'prompt_id' => $promptId,
            'version_number' => 1,
            'generation_mode' => $actualMode,
            'credits_used' => $creditsUsed,
            'target_platform' => $platform,
            'blueprint' => $blueprint,
            'intent' => $intentData,
            'context_snapshot' => $contextSnapshot,
            'sections' => $built['sections'],
            'compiled_prompt' => $built['compiled_prompt'],
            'platform_prompt' => $built['platform_prompt'],
            'usage_guide' => $built['usage_guide'],
            'evaluation' => $evaluation,
            'quota' => isset($this->ci->saas_ai) ? $this->ci->saas_ai->getQuotaSummary() : null,
        ];
    }

    public function evaluate($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $platformCode = trim((string)($input['target_platform'] ?? 'omni_llm'));
        $platform = $this->findPlatform($platformCode);
        $rawPrompt = $this->cleanText($input['platform_prompt'] ?? ($input['compiled_prompt'] ?? ''), 15000);
        if ($rawPrompt === '') {
            throw new Ai_exception('Teks prompt yang akan dievaluasi wajib diisi.', 422, 'VALIDATION_ERROR');
        }
        $this->assertSafeEducationalIntent($rawPrompt);
        $sections = is_array($input['sections'] ?? null) ? $input['sections'] : $this->inferSectionsFromRawText($rawPrompt);
        $context = is_array($input['context_snapshot'] ?? null) ? $input['context_snapshot'] : [];
        return $this->evaluatePromptBundle($sections, $rawPrompt, $context, $platform);
    }

    public function optimize($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $promptId = (int)($input['prompt_id'] ?? 0);
        if ($promptId <= 0) throw new Ai_exception('ID prompt tidak valid.', 422, 'VALIDATION_ERROR');

        $item = $this->getAuthorizedItem($user, $promptId);
        $latestVer = $this->ci->db->where('prompt_id', $promptId)->order_by('version_number', 'DESC')->limit(1)->get('nos_prompt_versions')->row_array();
        $latestEval = $this->ci->db->where('prompt_id', $promptId)->order_by('version_number', 'DESC')->limit(1)->get('nos_prompt_evaluations')->row_array();
        if (!$latestVer) throw new Ai_exception('Versi prompt sebelumnya tidak ditemukan.', 404, 'NOT_FOUND');

        $mode = strtolower(trim((string)($input['mode'] ?? 'ai'))) === 'template' ? 'template' : 'ai';
        $teacherFeedback = $this->cleanText($input['feedback'] ?? '', 600);
        $this->assertSafeEducationalIntent($teacherFeedback);

        $platform = $this->findPlatform((string)$item['target_platform']);
        $blueprint = $this->findBlueprint((string)($item['blueprint_code'] ?? ''), (string)$item['target_platform']);
        $intentData = $this->decodeJson($item['intent_json']);
        $contextSnapshot = $this->decodeJson($item['context_snapshot_json']);
        $prevSections = $this->decodeJson($latestVer['sections_json']);
        $recommendations = $latestEval ? $this->decodeJson($latestEval['recommendations_json']) : [];

        // Enrich deterministic constraints & clarity first
        $refinedSections = $this->applyDeterministicOptimization($prevSections, $contextSnapshot, $platform, $recommendations, $teacherFeedback);
        $compiled = $this->compileMasterPrompt($refinedSections);
        $platformPrompt = $this->formatForExternalPlatform($refinedSections, $intentData, $contextSnapshot, $platform, $blueprint);
        $bundle = [
            'sections' => $refinedSections,
            'compiled_prompt' => $compiled,
            'platform_prompt' => $platformPrompt,
            'usage_guide' => $this->platformUsageGuide($platform),
        ];

        $creditsUsed = 0;
        $actualMode = 'template';
        $providerMeta = ['mode' => 'deterministic_optimizer', 'credits_charged' => 0];

        if ($mode === 'ai') {
            $aiOpt = $this->optimizeWithAi($bundle, $recommendations, $teacherFeedback, $platform);
            if ($aiOpt['used_ai']) {
                $bundle = $aiOpt['prompt_bundle'];
                $creditsUsed = 1;
                $actualMode = 'ai';
                $providerMeta = $aiOpt['provider_meta'];
            } else {
                $providerMeta = ['mode' => 'fallback_deterministic_optimizer', 'reason' => $aiOpt['reason'] ?? 'AI belum aktif', 'credits_charged' => 0];
            }
        }

        $evaluation = $this->evaluatePromptBundle($bundle['sections'], $bundle['platform_prompt'], $contextSnapshot, $platform);
        $nextVer = (int)$item['current_version'] + 1;
        $changeSummary = $teacherFeedback !== ''
            ? 'Optimasi v' . $nextVer . ': ' . mb_substr($teacherFeedback, 0, 140)
            : 'Optimasi otomatis v' . $nextVer . ' berdasarkan rekomendasi Rubrik 100';

        $this->ci->db->trans_begin();
        $this->ci->db->insert('nos_prompt_versions', [
            'prompt_id' => $promptId,
            'version_number' => $nextVer,
            'generation_mode' => $actualMode,
            'sections_json' => json_encode($bundle['sections'], JSON_UNESCAPED_UNICODE),
            'compiled_prompt' => $bundle['compiled_prompt'],
            'platform_prompt' => $bundle['platform_prompt'],
            'change_summary' => $changeSummary,
            'credits_used' => $creditsUsed,
            'provider_meta_json' => json_encode($providerMeta, JSON_UNESCAPED_UNICODE),
            'created_by' => (int)$user->id,
        ]);
        $this->ci->db->insert('nos_prompt_evaluations', [
            'prompt_id' => $promptId,
            'version_number' => $nextVer,
            'total_score' => (int)$evaluation['total_score'],
            'passes_threshold' => $evaluation['passes_threshold'] ? 1 : 0,
            'criteria_json' => json_encode($evaluation['criteria'], JSON_UNESCAPED_UNICODE),
            'findings_json' => json_encode($evaluation['findings'], JSON_UNESCAPED_UNICODE),
            'recommendations_json' => json_encode($evaluation['recommendations'], JSON_UNESCAPED_UNICODE),
        ]);
        $this->ci->db->where('id', $promptId)->update('nos_prompt_items', [
            'current_version' => $nextVer,
            'latest_score' => (int)$evaluation['total_score'],
        ]);
        $this->ci->nos_prompt->logAudit((int)$user->id, 'prompt_optimize', 'nos_prompt_items', (string)$promptId, [
            'version' => $nextVer, 'mode' => $actualMode, 'prev_score' => (int)$item['latest_score'], 'new_score' => (int)$evaluation['total_score'], 'credits_used' => $creditsUsed,
        ]);

        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            throw new Ai_exception('Gagal menyimpan versi optimasi prompt.', 500, 'DB_ERROR');
        }
        $this->ci->db->trans_commit();

        return [
            'prompt_id' => $promptId,
            'previous_version' => (int)$item['current_version'],
            'previous_score' => (int)$item['latest_score'],
            'previous_platform_prompt' => (string)$latestVer['platform_prompt'],
            'version_number' => $nextVer,
            'generation_mode' => $actualMode,
            'credits_used' => $creditsUsed,
            'change_summary' => $changeSummary,
            'sections' => $bundle['sections'],
            'compiled_prompt' => $bundle['compiled_prompt'],
            'platform_prompt' => $bundle['platform_prompt'],
            'evaluation' => $evaluation,
            'quota' => isset($this->ci->saas_ai) ? $this->ci->saas_ai->getQuotaSummary() : null,
        ];
    }

    public function library($user, array $filters = []): array
    {
        $this->auth->assertCanUse($user);
        $isManager = $this->auth->globalManager($user);
        $scope = trim((string)($filters['scope'] ?? 'mine'));
        $platform = trim((string)($filters['target_platform'] ?? ''));
        $q = trim((string)($filters['q'] ?? ''));

        $this->ci->db->select('i.*, mm.nama_mapel, u.first_name, u.last_name')
            ->from('nos_prompt_items i')
            ->join('master_mapel mm', 'mm.id_mapel = i.id_mapel', 'left')
            ->join('users u', 'u.id = i.user_id', 'left');

        if (!($isManager && $scope === 'school')) {
            $this->ci->db->where('i.user_id', (int)$user->id);
        }
        if ($platform !== '') {
            $this->ci->db->where('i.target_platform', $platform);
        }
        if ($q !== '') {
            $this->ci->db->group_start()
                ->like('i.title', $q)
                ->or_like('i.output_artifact_type', $q)
                ->group_end();
        }

        $rows = $this->ci->db->order_by('i.updated_at', 'DESC')->limit(60)->get()->result_array();
        $items = array_map(static function ($r) {
            return [
                'id' => (int)$r['id'],
                'title' => (string)$r['title'],
                'category' => (string)$r['category'],
                'target_platform' => (string)$r['target_platform'],
                'output_artifact_type' => (string)$r['output_artifact_type'],
                'nama_mapel' => (string)($r['nama_mapel'] ?? 'Lintas Mapel'),
                'fase' => (string)$r['fase'],
                'tingkat' => (string)$r['tingkat'],
                'current_version' => (int)$r['current_version'],
                'latest_score' => (int)$r['latest_score'],
                'approval_status' => (string)$r['approval_status'],
                'author_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: 'Guru',
                'updated_at' => (string)$r['updated_at'],
            ];
        }, $rows);

        $approvals = [];
        if ($isManager) {
            $apprRows = $this->ci->db->select('a.*, i.title, i.target_platform, i.category, i.latest_score, u.first_name, u.last_name')
                ->from('nos_prompt_approvals a')
                ->join('nos_prompt_items i', 'i.id = a.prompt_id')
                ->join('users u', 'u.id = a.requested_by', 'left')
                ->order_by("CASE WHEN a.status='pending' THEN 0 ELSE 1 END", 'ASC', false)
                ->order_by('a.requested_at', 'DESC')
                ->limit(30)
                ->get()->result_array();
            foreach ($apprRows as $ar) {
                $approvals[] = [
                    'id' => (int)$ar['id'],
                    'prompt_id' => (int)$ar['prompt_id'],
                    'version_number' => (int)$ar['version_number'],
                    'title' => (string)$ar['title'],
                    'target_platform' => (string)$ar['target_platform'],
                    'category' => (string)$ar['category'],
                    'latest_score' => (int)$ar['latest_score'],
                    'status' => (string)$ar['status'],
                    'requester_name' => trim(($ar['first_name'] ?? '') . ' ' . ($ar['last_name'] ?? '')) ?: 'Guru',
                    'review_note' => (string)($ar['review_note'] ?? ''),
                    'requested_at' => (string)$ar['requested_at'],
                ];
            }
        }

        return ['items' => $items, 'approvals' => $approvals];
    }

    public function detail($user, int $promptId): array
    {
        $this->auth->assertCanUse($user);
        $item = $this->getAuthorizedItem($user, $promptId);
        $versions = $this->ci->db->where('prompt_id', $promptId)->order_by('version_number', 'DESC')->get('nos_prompt_versions')->result_array();
        $evals = $this->ci->db->where('prompt_id', $promptId)->order_by('version_number', 'DESC')->get('nos_prompt_evaluations')->result_array();

        $evalByVer = [];
        foreach ($evals as $ev) {
            $evalByVer[(int)$ev['version_number']] = [
                'total_score' => (int)$ev['total_score'],
                'passes_threshold' => !empty($ev['passes_threshold']),
                'criteria' => $this->decodeJson($ev['criteria_json']),
                'findings' => $this->decodeJson($ev['findings_json']),
                'recommendations' => $this->decodeJson($ev['recommendations_json']),
            ];
        }

        $formattedVersions = [];
        foreach ($versions as $v) {
            $vn = (int)$v['version_number'];
            $formattedVersions[] = [
                'version_number' => $vn,
                'generation_mode' => (string)$v['generation_mode'],
                'sections' => $this->decodeJson($v['sections_json']),
                'compiled_prompt' => (string)$v['compiled_prompt'],
                'platform_prompt' => (string)$v['platform_prompt'],
                'change_summary' => (string)($v['change_summary'] ?? ''),
                'credits_used' => (int)$v['credits_used'],
                'created_at' => (string)$v['created_at'],
                'evaluation' => $evalByVer[$vn] ?? null,
            ];
        }

        return [
            'item' => [
                'id' => (int)$item['id'],
                'title' => (string)$item['title'],
                'category' => (string)$item['category'],
                'target_platform' => (string)$item['target_platform'],
                'output_artifact_type' => (string)$item['output_artifact_type'],
                'fase' => (string)$item['fase'],
                'tingkat' => (string)$item['tingkat'],
                'current_version' => (int)$item['current_version'],
                'latest_score' => (int)$item['latest_score'],
                'approval_status' => (string)$item['approval_status'],
                'intent' => $this->decodeJson($item['intent_json']),
                'context_snapshot' => $this->decodeJson($item['context_snapshot_json']),
            ],
            'versions' => $formattedVersions,
            'usage_guide' => $this->platformUsageGuide($this->findPlatform((string)$item['target_platform'])),
        ];
    }

    public function delete($user, int $promptId): array
    {
        $this->auth->assertCanUse($user);
        $item = $this->getAuthorizedItem($user, $promptId);
        $this->ci->db->trans_begin();
        $this->ci->db->where('prompt_id', $promptId)->delete('nos_prompt_evaluations');
        $this->ci->db->where('prompt_id', $promptId)->delete('nos_prompt_versions');
        $this->ci->db->where('prompt_id', $promptId)->delete('nos_prompt_approvals');
        $this->ci->db->where('id', $promptId)->delete('nos_prompt_items');
        $this->ci->nos_prompt->logAudit((int)$user->id, 'prompt_delete', 'nos_prompt_items', (string)$promptId, ['title' => $item['title']]);
        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            throw new Ai_exception('Gagal menghapus prompt.', 500, 'DB_ERROR');
        }
        $this->ci->db->trans_commit();
        return ['deleted_id' => $promptId];
    }

    public function requestApproval($user, int $promptId): array
    {
        $this->auth->assertCanUse($user);
        $item = $this->getAuthorizedItem($user, $promptId);
        if ((string)$item['approval_status'] === 'pending') {
            throw new Ai_exception('Prompt ini sudah berada dalam antrean persetujuan Blueprint Sekolah.', 422, 'ALREADY_PENDING');
        }
        $this->ci->db->insert('nos_prompt_approvals', [
            'prompt_id' => $promptId,
            'version_number' => (int)$item['current_version'],
            'requested_by' => (int)$user->id,
            'status' => 'pending',
        ]);
        $apprId = (int)$this->ci->db->insert_id();
        $this->ci->db->where('id', $promptId)->update('nos_prompt_items', ['approval_status' => 'pending']);
        $this->ci->nos_prompt->logAudit((int)$user->id, 'blueprint_approval_request', 'nos_prompt_approvals', (string)$apprId, ['prompt_id' => $promptId]);
        return ['approval_id' => $apprId, 'prompt_id' => $promptId, 'status' => 'pending'];
    }

    public function reviewApproval($user, array $input): array
    {
        $this->auth->assertManager($user);
        $apprId = (int)($input['approval_id'] ?? 0);
        $decision = strtolower(trim((string)($input['decision'] ?? '')));
        $note = $this->cleanText($input['review_note'] ?? '', 240);
        if ($apprId <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
            throw new Ai_exception('Data persetujuan tidak valid.', 422, 'VALIDATION_ERROR');
        }

        $appr = $this->ci->db->get_where('nos_prompt_approvals', ['id' => $apprId])->row_array();
        if (!$appr) throw new Ai_exception('Pengajuan persetujuan tidak ditemukan.', 404, 'NOT_FOUND');
        if ($appr['status'] !== 'pending') throw new Ai_exception('Pengajuan ini sudah ditinjau sebelumnya.', 422, 'ALREADY_REVIEWED');

        $item = $this->ci->db->get_where('nos_prompt_items', ['id' => (int)$appr['prompt_id']])->row_array();
        $ver = $this->ci->db->get_where('nos_prompt_versions', [
            'prompt_id' => (int)$appr['prompt_id'],
            'version_number' => (int)$appr['version_number'],
        ])->row_array();
        if (!$item || !$ver) throw new Ai_exception('Data prompt terkait tidak ditemukan.', 404, 'NOT_FOUND');

        $this->ci->db->trans_begin();
        $this->ci->db->where('id', $apprId)->update('nos_prompt_approvals', [
            'status' => $decision,
            'reviewer_id' => (int)$user->id,
            'review_note' => $note ?: ($decision === 'approved' ? 'Disetujui sebagai Blueprint Sekolah.' : 'Perlu penyempurnaan konteks.'),
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
        $this->ci->db->where('id', (int)$item['id'])->update('nos_prompt_items', ['approval_status' => $decision]);

        $bpCode = null;
        if ($decision === 'approved') {
            $secs = $this->decodeJson($ver['sections_json']);
            $bpCode = 'SCH-BP-' . (int)$item['id'];
            $existingBp = $this->ci->db->get_where('nos_prompt_blueprints', ['blueprint_code' => $bpCode])->row_array();
            $bpPayload = [
                'blueprint_code' => $bpCode,
                'title' => (string)$item['title'],
                'category' => (string)$item['category'],
                'target_platform' => (string)$item['target_platform'],
                'id_mapel' => $item['id_mapel'] ? (int)$item['id_mapel'] : null,
                'fase' => (string)$item['fase'],
                'description' => 'Blueprint terverifikasi internal sekolah (' . $item['output_artifact_type'] . ')',
                'system_instruction' => (string)($secs['role'] ?? ''),
                'output_contract' => (string)($secs['output_format'] ?? ''),
                'source_prompt_id' => (int)$item['id'],
                'status' => 'active',
                'created_by' => (int)$item['user_id'],
                'approved_by' => (int)$user->id,
            ];
            if ($existingBp) {
                $bpPayload['version'] = (int)$existingBp['version'] + 1;
                $this->ci->db->where('id', (int)$existingBp['id'])->update('nos_prompt_blueprints', $bpPayload);
            } else {
                $bpPayload['version'] = 1;
                $this->ci->db->insert('nos_prompt_blueprints', $bpPayload);
            }
        }

        $this->ci->nos_prompt->logAudit((int)$user->id, 'blueprint_approval_review', 'nos_prompt_approvals', (string)$apprId, [
            'decision' => $decision, 'prompt_id' => (int)$item['id'], 'blueprint_code' => $bpCode,
        ]);

        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            throw new Ai_exception('Gagal menyimpan keputusan persetujuan.', 500, 'DB_ERROR');
        }
        $this->ci->db->trans_commit();

        return ['approval_id' => $apprId, 'decision' => $decision, 'blueprint_code' => $bpCode];
    }

    protected function getAuthorizedItem($user, int $promptId): array
    {
        $row = $this->ci->db->get_where('nos_prompt_items', ['id' => $promptId])->row_array();
        if (!$row) throw new Ai_exception('Data prompt tidak ditemukan.', 404, 'NOT_FOUND');
        if (!$this->auth->globalManager($user) && (int)$row['user_id'] !== (int)$user->id) {
            throw new Ai_exception('Anda hanya dapat mengakses prompt milik Anda sendiri.', 403, 'FORBIDDEN');
        }
        return $row;
    }

    protected function findPlatform(string $code): array
    {
        foreach (Nos_intelligence_prompt_catalog::externalPlatforms() as $p) {
            if ($p['code'] === $code) return $p;
        }
        throw new Ai_exception('Target platform eksternal tidak dikenali.', 422, 'VALIDATION_ERROR');
    }

    protected function validateCategory(string $code): string
    {
        foreach (Nos_intelligence_prompt_catalog::categories() as $c) {
            if ($c['code'] === $code) return $code;
        }
        return 'bahan_ajar_docx';
    }

    protected function findBlueprint(string $code, string $fallbackPlatform): ?array
    {
        $all = $this->ci->nos_prompt->getMergedBlueprints();
        if ($code !== '') {
            foreach ($all as $bp) {
                if ($bp['blueprint_code'] === $code) return $bp;
            }
        }
        foreach ($all as $bp) {
            if ($bp['target_platform'] === $fallbackPlatform) return $bp;
        }
        return $all[0] ?? null;
    }

    protected function defaultLengthForPlatform(string $code): string
    {
        switch ($code) {
            case 'canva': return '8–10 slide visual terstruktur';
            case 'capcut': return 'Video tutorial 2–3 menit (6–8 scene)';
            case 'slides_ppt': return '10 slide presentasi KBM (2 JP)';
            case 'visual_edu': return '1 diagram/ilustrasi utama resolusi tinggi (16:9)';
            default: return 'Dokumen lengkap 1.200–1.800 kata siap .docx';
        }
    }

    protected function composeDeterministicPrompt(array $intent, array $ctx, array $platform, ?array $bp): array
    {
        $dimensi = !empty($ctx['dimensi_8dpl']) ? implode(', ', $ctx['dimensi_8dpl']) : 'Penalaran Kritis, Kreativitas, Kolaborasi, Komunikasi';
        $cpLine = !empty($ctx['cp']) ? $ctx['cp'] : '[Belum tertaut dari Bank CP — gunakan kompetensi standar Kurikulum Nasional untuk ' . $ctx['mapel'] . ' Fase ' . $ctx['fase'] . ' tanpa mengarang kode regulasi palsu]';
        $tpBlock = !empty($ctx['tp_list'])
            ? "- " . implode("\n- ", $ctx['tp_list'])
            : "- Turunkan 3 indikator ketercapaian tujuan pembelajaran yang terukur (kata kerja operasional) untuk topik {$intent['topic']}.";
        $protaPromes = trim(($ctx['prota'] ? $ctx['prota'] . ' ' : '') . ($ctx['promes'] ?: ''));
        if ($protaPromes === '') $protaPromes = 'Selaraskan kedalaman materi dengan alokasi jam pelajaran tatap muka pada semester berjalan.';

        $sysHint = $bp && !empty($bp['system_instruction']) ? ' ' . $bp['system_instruction'] : '';
        $outContract = $bp && !empty($bp['output_contract']) ? $bp['output_contract'] : $platform['format_contract'];

        $sections = [
            'role' => "Anda adalah Pakar Desain Instruksional Kurikulum Nasional Indonesia dan Spesialis Produksi Bahan Ajar untuk {$platform['name']} pada jenjang {$ctx['jenjang']} ({$ctx['sekolah']}).{$sysHint}",
            'objective' => "{$intent['objective']} Fokus utama materi: \"{$intent['topic']}\" dengan target luaran berupa {$intent['output_artifact_type']} ({$intent['target_length']}).",
            'curriculum_context' => "Institusi: {$ctx['sekolah']} ({$ctx['jenjang']}) • Periode: {$ctx['periode']}\nMata Pelajaran: {$ctx['mapel']} • Fase {$ctx['fase']} / Kelas {$ctx['tingkat']}\nCapaian Pembelajaran (CP): {$cpLine}\nTujuan Pembelajaran (TP/ATP):\n{$tpBlock}\nKonteks Prota & Promes: {$protaPromes}\nDimensi Profil Lulusan (8DPL): {$dimensi}" . (!empty($ctx['modul']) ? "\nKonteks Modul Ajar: {$ctx['modul']}" : ''),
            'input_specification' => "Topik Inti: {$intent['topic']}\nKarakteristik & Kebutuhan Peserta Didik: " . ($intent['student_profile'] ?: "Peserta didik Kelas {$ctx['tingkat']} Fase {$ctx['fase']} dengan keberagaman gaya belajar (visual, auditori, kinestetik).") . (!empty($ctx['kba_snippet']) ? "\nAcuan Regulasi/Pedagogi Terverifikasi: {$ctx['kba_snippet']}" : ''),
            'task_instructions' => "1. Petakan konsep esensial dari topik \"{$intent['topic']}\" agar selaras langsung dengan rumusan CP dan TP/ATP di atas.\n2. Mulai dengan pemantik kontekstual yang dekat dengan kehidupan sehari-hari peserta didik di Indonesia.\n3. Sajikan materi secara bertahap (scaffolding: konkret ke abstrak, sederhana ke kompleks).\n4. Integrasikan aktivitas berpikir tingkat tinggi (HOTS) dan penguatan dimensi {$dimensi}.\n5. Tutup dengan pengecekan pemahaman formatif dan refleksi bermakna.",
            'constraints' => "1. Gunakan Bahasa Indonesia yang baku, komunikatif, dan sesuai tingkat perkembangan kognitif Kelas {$ctx['tingkat']} (Fase {$ctx['fase']}).\n2. Dilarang mengarang nomor regulasi, kutipan ilmiah fiktif, atau fakta yang belum terverifikasi.\n3. Jaga privasi pendidikan: jangan mencantumkan data pribadi peserta didik.\n4. Pastikan bebas bias SARA, kekerasan, maupun konten tidak ramah anak." . ($intent['constraints'] ? "\n5. Batasan khusus guru: {$intent['constraints']}" : ''),
            'output_format' => "{$outContract}\nTarget Ukuran/Durasi: {$intent['target_length']}.\nPlatform Tujuan: {$platform['name']}.",
            'quality_criteria' => "1. Setiap bagian materi merujuk jelas pada ketercapaian TP/ATP.\n2. Contoh, analogi, dan studi kasus relevan dengan konteks sekolah/madrasah Indonesia.\n3. Struktur visual/naskah langsung siap dipindahkan ke {$platform['short_name']} tanpa perlu perombakan ulang.",
            'validation_checklist' => "Sebelum menyelesaikan output, periksa kembali:\n- Apakah seluruh indikator TP sudah terjawab tuntas?\n- Apakah tingkat kesulitan sesuai Fase {$ctx['fase']} Kelas {$ctx['tingkat']}?\n- Apakah format sudah 100% mengikuti kontrak {$platform['short_name']} ({$intent['target_length']})?",
        ];

        $compiled = $this->compileMasterPrompt($sections);
        $platformPrompt = $this->formatForExternalPlatform($sections, $intent, $ctx, $platform, $bp);

        return [
            'sections' => $sections,
            'compiled_prompt' => $compiled,
            'platform_prompt' => $platformPrompt,
            'usage_guide' => $this->platformUsageGuide($platform),
        ];
    }

    protected function compileMasterPrompt(array $s): string
    {
        return implode("\n\n", [
            "### 1. PERAN & KEAHLIAN (ROLE)\n" . ($s['role'] ?? ''),
            "### 2. TUJUAN UTAMA (OBJECTIVE)\n" . ($s['objective'] ?? ''),
            "### 3. KONTEKS KURIKULUM & SEKOLAH (CP / TP / ATP / PROTA / PROMES)\n" . ($s['curriculum_context'] ?? ''),
            "### 4. SPESIFIKASI INPUT MATERI\n" . ($s['input_specification'] ?? ''),
            "### 5. INSTRUKSI PENGERJAAN BERTAHAP\n" . ($s['task_instructions'] ?? ''),
            "### 6. BATASAN PEDAGOGIS & PRIVASI (CONSTRAINTS)\n" . ($s['constraints'] ?? ''),
            "### 7. KONTRAK FORMAT OUTPUT PLATFORM\n" . ($s['output_format'] ?? ''),
            "### 8. KRITERIA KUALITAS PENDIDIKAN\n" . ($s['quality_criteria'] ?? ''),
            "### 9. INSTRUKSI VALIDASI MANDIRI\n" . ($s['validation_checklist'] ?? ''),
        ]);
    }

    protected function formatForExternalPlatform(array $s, array $intent, array $ctx, array $platform, ?array $bp): string
    {
        $code = $platform['code'];
        $tpInline = !empty($ctx['tp_list']) ? implode(' | ', $ctx['tp_list']) : "Ketercapaian kompetensi topik {$intent['topic']}";

        if ($code === 'canva') {
            return "[CANVA MAGIC DESIGN / DOCS-TO-DECK MASTER PROMPT]\n"
                . "Peran: {$s['role']}\n\n"
                . "Buatkan konten desain {$intent['output_artifact_type']} ({$intent['target_length']}) siap tata letak Canva untuk:\n"
                . "• Mata Pelajaran: {$ctx['mapel']} (Fase {$ctx['fase']} / Kelas {$ctx['tingkat']})\n"
                . "• Topik Utama: {$intent['topic']}\n"
                . "• Acuan TP/ATP: {$tpInline}\n\n"
                . "ATURAN DESAIN CANVA:\n"
                . "1. Bagi output secara tegas menjadi Slide/Halaman bernomor [SLIDE 1] s.d. selesai.\n"
                . "2. Setiap slide WAJIB memiliki: Judul Besar (maks. 8 kata), Isi Poin Siswa (maks. 35 kata agar terbaca jelas di proyektor kelas), [ELEMEN VISUAL CANVA: saran ikon/ilustrasi/diagram], dan [CATATAN GURU].\n"
                . "3. Alur wajib: Slide Judul & Pemantik -> Peta Konsep -> Penjelasan Inti Bertahap -> Contoh Kontekstual -> Aktivitas/Kuis Cepat Kelas -> Refleksi 8DPL.\n"
                . "4. {$s['constraints']}\n\n"
                . "Kontrak Output Spesifik:\n{$s['output_format']}";
        }

        if ($code === 'capcut') {
            return "[CAPCUT AI SCRIPT & STORYBOARD VIDEO PEMBELAJARAN]\n"
                . "Peran: {$s['role']}\n\n"
                . "Susun Naskah & Storyboard {$intent['output_artifact_type']} ({$intent['target_length']}) untuk diproduksi di CapCut:\n"
                . "• Mapel & Kelas: {$ctx['mapel']} — Kelas {$ctx['tingkat']} (Fase {$ctx['fase']})\n"
                . "• Topik Video: {$intent['topic']}\n"
                . "• Tujuan Belajar (TP): {$tpInline}\n\n"
                . "ATURAN NASKAH & SCENE CAPCUT:\n"
                . "1. Adegan 1 (00:00–00:15) WAJIB berupa Hook Pertanyaan Kontekstual yang memancing rasa ingin tahu siswa.\n"
                . "2. Sajikan setiap adegan dalam format terstruktur:\n"
                . "   - [SCENE # | DURASI]\n"
                . "   - [VOICEOVER GURU]: kalimat lisan natural, hangat, kalimat pendek mudah di-dubbing/TTS CapCut.\n"
                . "   - [VISUAL / B-ROLL / REKAM LAYAR]: instruksi visual konkret yang tampil di layar.\n"
                . "   - [TEKS LAYAR / CAPTION HIGHLIGHT]: maksimal 6 kata kunci berhuruf tebal.\n"
                . "3. Adegan terakhir memuat Rangkuman Inti + 1 Pertanyaan Tantangan/Refleksi untuk siswa.\n"
                . "4. {$s['constraints']}";
        }

        if ($code === 'slides_ppt') {
            return "[GAMMA / COPILOT POWERPOINT (.PPTX) INSTRUCTIONAL DECK PROMPT]\n"
                . "{$s['role']}\n\n"
                . "Rancang kerangka dan isi penuh {$intent['output_artifact_type']} ({$intent['target_length']}) yang selaras dengan Kurikulum & Promes sekolah:\n"
                . "• Mapel: {$ctx['mapel']} | Fase {$ctx['fase']} | Kelas {$ctx['tingkat']}\n"
                . "• Topik: {$intent['topic']}\n"
                . "• TP/ATP: {$tpInline}\n"
                . ($ctx['prota'] ? "• Alokasi Prota/Promes: {$ctx['prota']} {$ctx['promes']}\n" : '')
                . "\nATURAN PENYUSUNAN SLIDE .PPTX:\n"
                . "1. Pisahkan setiap slide dengan tanda `---`.\n"
                . "2. Struktur tiap slide: Judul Konseptual, 3–4 Poin Esensial (bukan paragraf panjang), Saran Diagram/Tabel Visual, dan `Speaker Notes Guru:` berisi pertanyaan diskusi kelas.\n"
                . "3. Ikuti alur KBM: Apersepsi & Pemantik -> Eksplorasi Konsep -> Studi Kasus/Demonstrasi -> Latihan Terbimbing -> Evaluasi Singkat & Refleksi.\n"
                . "4. {$s['constraints']}\n\n"
                . "{$s['validation_checklist']}";
        }

        if ($code === 'visual_edu') {
            return "[EDUCATIONAL ILLUSTRATION & CONCEPT DIAGRAM PROMPT]\n"
                . "Tujuan Visual Pendidikan: Ilustrasi/diagram pembelajaran akurat untuk materi \"{$intent['topic']}\" ({$ctx['mapel']}, Kelas {$ctx['tingkat']} Fase {$ctx['fase']}).\n"
                . "Kompetensi Acuan: {$tpInline}\n\n"
                . "SPESIFIKASI VISUAL:\n"
                . "1. Subjek & Komposisi Utama: Gambarkan konsep/siklus/struktur \"{$intent['topic']}\" secara jelas dengan alur panah bernomor dari tahap awal hingga akhir.\n"
                . "2. Gaya Artistik: Clean modern educational textbook vector diagram, high contrast on light clean background, proyektor-friendly, jelas untuk siswa {$ctx['jenjang']}.\n"
                . "3. Label Konsep: Sertakan daftar label istilah kunci Bahasa Indonesia yang akurat untuk ditempel guru.\n"
                . "4. Negative/Safety Constraints: Tanpa watermark, tanpa teks acak tidak terbaca, tanpa unsur kekerasan/bias, ramah ruang kelas.";
        }

        // Default: omni_llm (DOCX / Modul / LKPD / Rubrik)
        return $this->compileMasterPrompt($s);
    }

    protected function platformUsageGuide(array $platform): array
    {
        switch ($platform['code']) {
            case 'canva':
                return [
                    'Klik "Salin Prompt Platform" lalu buka Canva (Magic Write / Docs to Deck / Presentasi).',
                    'Tempelkan prompt untuk menghasilkan struktur slide, lalu pilih template pendidikan sekolah Anda.',
                    'Gunakan bagian [ELEMEN VISUAL CANVA] pada hasil AI untuk mencari ikon/ilustrasi yang tepat.',
                ];
            case 'capcut':
                return [
                    'Salin prompt lalu buka fitur CapCut "Script to Video" / AI Writer atau ChatGPT pendamping produksi.',
                    'Gunakan kolom [VOICEOVER GURU] untuk rekaman suara/TTS dan [TEKS LAYAR] untuk caption otomatis.',
                    'Susun potongan klip demonstrasi/gambar sesuai petunjuk [VISUAL / B-ROLL] per adegan.',
                ];
            case 'slides_ppt':
                return [
                    'Salin prompt ke Gamma.app (mode Paste in Text / Generate) atau Microsoft Copilot di PowerPoint.',
                    'Pemisah "---" otomatis dikenali sebagai pergantian slide lengkap dengan catatan pembicara guru.',
                ];
            case 'visual_edu':
                return [
                    'Salin prompt ke generator gambar/diagram edukasi pilihan Anda (Canva Magic Media / Gemini / Omni).',
                    'Gunakan daftar label konsep yang dihasilkan untuk memberi keterangan berbahasa Indonesia yang akurat.',
                ];
            default:
                return [
                    'Salin prompt ke Omni, ChatGPT, Claude, atau Gemini untuk menghasilkan draf bahan ajar lengkap.',
                    'Salin hasil Markdown/Heading langsung ke Microsoft Word (.docx) atau Google Docs dan tinjau kesesuaiannya sebelum dibagikan ke siswa.',
                ];
        }
    }

    protected function enhanceWithAi(array $baseline, array $intent, array $ctx, array $platform, ?array $bp): array
    {
        $cfg = $this->ci->ai_client->getActiveConfig();
        $configured = $cfg['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($cfg['api_key']);
        if (!$configured) {
            return ['used_ai' => false, 'reason' => 'API Key AI belum dikonfigurasi pada mode saat ini.'];
        }

        $system = "Anda adalah Arsitek Prompt Pendidikan Senior untuk Nalarist OS. Tugas Anda menyempurnakan draf prompt guru agar sangat tajam, kontekstual dengan CP/TP/ATP/Prota/Promes yang diberikan, tidak mengarang fakta, dan siap dipakai di {$platform['name']}. Kembalikan HANYA JSON valid dengan kunci: sections (berisi role, objective, curriculum_context, input_specification, task_instructions, constraints, output_format, quality_criteria, validation_checklist) dan platform_prompt (string prompt siap tempel ke {$platform['short_name']}).";
        $userMsg = json_encode([
            'target_platform' => $platform['name'],
            'intent' => $intent,
            'curriculum_context' => $ctx,
            'baseline_sections' => $baseline['sections'],
        ], JSON_UNESCAPED_UNICODE);

        try {
            // Single LLM call = exactly 1 credit reserved by MantaAiClient (auto-refunded on failure)
            $res = $this->ci->ai_client->chat([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userMsg],
            ], ['temperature' => 0.3, 'max_tokens' => 2200]);

            if (empty($res['ok'])) {
                return ['used_ai' => false, 'reason' => 'Provider AI mengembalikan respons kosong; menggunakan fallback terstruktur (0 kredit).'];
            }
            $reply = trim((string)($res['content'] ?? $res['reply'] ?? ''));
            if (preg_match('/\{[\s\S]*\}/', $reply, $m)) {
                $dec = json_decode($m[0], true);
                if (is_array($dec) && is_array($dec['sections'] ?? null) && !empty($dec['platform_prompt'])) {
                    $mergedSections = $baseline['sections'];
                    foreach (array_keys($mergedSections) as $k) {
                        if (!empty($dec['sections'][$k]) && is_string($dec['sections'][$k])) {
                            $mergedSections[$k] = trim($dec['sections'][$k]);
                        }
                    }
                    return [
                        'used_ai' => true,
                        'prompt_bundle' => [
                            'sections' => $mergedSections,
                            'compiled_prompt' => $this->compileMasterPrompt($mergedSections),
                            'platform_prompt' => trim((string)$dec['platform_prompt']),
                            'usage_guide' => $baseline['usage_guide'],
                        ],
                        'provider_meta' => [
                            'mode' => 'ai_architect',
                            'provider' => Nos_ai_branding::publicProvider($cfg['provider']),
                            'model' => Nos_ai_branding::modelLabel($cfg['provider'], $cfg['model']),
                            'credits_charged' => 1,
                        ],
                    ];
                }
            }
        } catch (Throwable $e) {
            if ((int)$e->getCode() === 402) {
                throw new Ai_exception($e->getMessage(), 402, 'AI_QUOTA_EXCEEDED');
            }
            log_message('error', 'NOS Intelligence Prompt AI fallback: ' . $e->getMessage());
        }

        return ['used_ai' => false, 'reason' => 'Respons AI tidak memenuhi skema JSON; menggunakan arsitektur deterministik.'];
    }

    protected function optimizeWithAi(array $bundle, array $recommendations, string $feedback, array $platform): array
    {
        $cfg = $this->ci->ai_client->getActiveConfig();
        $configured = $cfg['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($cfg['api_key']);
        if (!$configured) {
            return ['used_ai' => false, 'reason' => 'API Key AI belum dikonfigurasi.'];
        }

        $system = "Anda adalah Pengoptimal Prompt Pendidikan Nalarist OS. Perbaiki prompt berikut berdasarkan temuan evaluasi rubrik dan catatan guru tanpa menghilangkan batasan maupun konteks kurikulum asli. Kembalikan HANYA JSON valid dengan kunci sections (9 komponen lengkap) dan platform_prompt (string siap tempel ke {$platform['short_name']}).";
        $userMsg = json_encode([
            'target_platform' => $platform['name'],
            'recommendations' => $recommendations,
            'teacher_feedback' => $feedback,
            'current_sections' => $bundle['sections'],
            'current_platform_prompt' => $bundle['platform_prompt'],
        ], JSON_UNESCAPED_UNICODE);

        try {
            $res = $this->ci->ai_client->chat([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userMsg],
            ], ['temperature' => 0.25, 'max_tokens' => 2200]);

            if (!empty($res['ok'])) {
                $reply = trim((string)($res['content'] ?? $res['reply'] ?? ''));
                if (preg_match('/\{[\s\S]*\}/', $reply, $m)) {
                    $dec = json_decode($m[0], true);
                    if (is_array($dec) && is_array($dec['sections'] ?? null) && !empty($dec['platform_prompt'])) {
                        $merged = $bundle['sections'];
                        foreach (array_keys($merged) as $k) {
                            if (!empty($dec['sections'][$k]) && is_string($dec['sections'][$k])) {
                                $merged[$k] = trim($dec['sections'][$k]);
                            }
                        }
                        return [
                            'used_ai' => true,
                            'prompt_bundle' => [
                                'sections' => $merged,
                                'compiled_prompt' => $this->compileMasterPrompt($merged),
                                'platform_prompt' => trim((string)$dec['platform_prompt']),
                                'usage_guide' => $bundle['usage_guide'],
                            ],
                            'provider_meta' => [
                                'mode' => 'ai_optimizer',
                                'provider' => Nos_ai_branding::publicProvider($cfg['provider']),
                                'model' => Nos_ai_branding::modelLabel($cfg['provider'], $cfg['model']),
                                'credits_charged' => 1,
                            ],
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            if ((int)$e->getCode() === 402) {
                throw new Ai_exception($e->getMessage(), 402, 'AI_QUOTA_EXCEEDED');
            }
            log_message('error', 'NOS Intelligence Prompt optimize fallback: ' . $e->getMessage());
        }
        return ['used_ai' => false, 'reason' => 'Menggunakan pengoptimal terstruktur lokal.'];
    }

    protected function applyDeterministicOptimization(array $s, array $ctx, array $platform, array $recs, string $feedback): array
    {
        if ($feedback !== '') {
            $s['objective'] = rtrim((string)($s['objective'] ?? ''), '.') . ". Penyesuaian khusus guru: {$feedback}.";
        }
        if (mb_strpos((string)($s['task_instructions'] ?? ''), 'diferensiasi') === false) {
            $s['task_instructions'] = rtrim((string)($s['task_instructions'] ?? ''))
                . "\n6. Sertakan opsi diferensiasi singkat bagi peserta didik yang membutuhkan bimbingan dasar maupun tantangan pengayaan.";
        }
        if (mb_strpos((string)($s['output_format'] ?? ''), 'Ringkasan Kesiapan') === false) {
            $s['output_format'] = rtrim((string)($s['output_format'] ?? ''))
                . "\nTambahkan blok akhir [CHECKLIST KETERCAPAIAN TP] untuk memudahkan telaah guru sebelum digunakan di kelas.";
        }
        if (mb_strpos((string)($s['validation_checklist'] ?? ''), 'miskonsepsi') === false) {
            $s['validation_checklist'] = rtrim((string)($s['validation_checklist'] ?? ''))
                . "\n- Pastikan tidak ada potensi miskonsepsi keilmuan maupun kalimat ambigu bagi peserta didik.";
        }
        return $s;
    }

    protected function inferSectionsFromRawText(string $raw): array
    {
        return [
            'role' => preg_match('/peran|role|pakar|guru/i', $raw) ? 'Terdeteksi dalam draf' : '',
            'objective' => mb_substr($raw, 0, 240),
            'curriculum_context' => preg_match('/\b(cp|tp|atp|fase|kelas|kurikulum)\b/i', $raw) ? 'Terdeteksi dalam draf' : '',
            'input_specification' => mb_strlen($raw) > 180 ? 'Terdeteksi' : '',
            'task_instructions' => preg_match('/\b(1\.|langkah|susun|buatkan)\b/i', $raw) ? $raw : '',
            'constraints' => preg_match('/\b(batasan|jangan|dilarang|bahasa|privasi)\b/i', $raw) ? 'Terdeteksi' : '',
            'output_format' => preg_match('/\b(format|slide|scene|tabel|heading|output)\b/i', $raw) ? 'Terdeteksi' : '',
            'quality_criteria' => preg_match('/\b(kualitas|hots|8dpl|indikator|kriteria)\b/i', $raw) ? 'Terdeteksi' : '',
            'validation_checklist' => preg_match('/\b(validasi|periksa|checklist)\b/i', $raw) ? 'Terdeteksi' : '',
        ];
    }

    protected function evaluatePromptBundle(array $sections, string $platformPrompt, array $ctx, array $platform): array
    {
        $findings = [];
        $recommendations = [];
        $len = mb_strlen($platformPrompt);

        // 1. Intent alignment (max 20)
        $hasRole = !empty(trim((string)($sections['role'] ?? '')));
        $hasObj = mb_strlen(trim((string)($sections['objective'] ?? ''))) >= 25;
        $sIntent = ($hasRole ? 8 : 3) + ($hasObj ? 12 : 6);
        if (!$hasObj) {
            $findings[] = 'Tujuan instruksional masih terlalu singkat.';
            $recommendations[] = 'Perjelas hasil belajar spesifik dan bentuk bahan ajar yang ingin dihasilkan.';
        }

        // 2. Educational accuracy (max 20)
        $hasPedagogy = (bool)preg_match('/\b(tp|cp|fase|indikator|hots|8dpl|apersepsi|refleksi|scaffolding)\b/i', $platformPrompt . ' ' . ($sections['curriculum_context'] ?? ''));
        $hasValidation = !empty(trim((string)($sections['validation_checklist'] ?? '')));
        $sEdu = ($hasPedagogy ? 14 : 7) + ($hasValidation ? 6 : 2);
        if (!$hasPedagogy) {
            $findings[] = 'Penanda pedagogis (TP/Fase/alur KBM) belum eksplisit.';
            $recommendations[] = 'Tautkan Proyek Ajar Guru atau Bank CP agar istilah kompetensi selaras kurikulum.';
        }

        // 3. Context completeness (max 15)
        $hasMapel = !empty($ctx['mapel']) && $ctx['mapel'] !== 'Lintas Mata Pelajaran';
        $hasCp = !empty($ctx['cp']);
        $hasTp = !empty($ctx['tp_list']);
        $hasProta = !empty($ctx['prota']) || !empty($ctx['promes']);
        $sCtx = 5 + ($hasMapel ? 3 : 0) + ($hasCp ? 3 : 0) + ($hasTp ? 3 : 0) + ($hasProta ? 1 : 0);
        if (!$hasCp || !$hasTp) {
            $findings[] = 'Sebagian konteks CP atau TP/ATP dari database kurikulum belum tertaut penuh.';
            $recommendations[] = 'Pilih Mata Pelajaran dan Proyek Ajar aktif agar CP, TP, Prota, dan Promes terisi otomatis.';
        }

        // 4. Clarity (max 15)
        $hasSteps = (bool)preg_match('/(1\.|2\.|•|- )/', (string)($sections['task_instructions'] ?? '') . "\n" . $platformPrompt);
        $sClarity = ($len >= 320 ? 9 : 5) + ($hasSteps ? 6 : 2);
        if (!$hasSteps) {
            $recommendations[] = 'Pecah instruksi menjadi butir bernomor agar model AI eksternal mengikuti urutan kerja secara presisi.';
        }

        // 5. Output contract (max 15)
        $hasFormat = !empty(trim((string)($sections['output_format'] ?? '')))
            && (bool)preg_match('/(slide|scene|heading|tabel|visual|durasi|kata|format)/i', $platformPrompt);
        $sFormat = $hasFormat ? 15 : 8;
        if (!$hasFormat) {
            $findings[] = 'Kontrak struktur output untuk ' . $platform['short_name'] . ' belum terdefinisi tegas.';
            $recommendations[] = 'Tentukan batas jumlah kata/slide/durasi dan struktur blok output ' . $platform['short_name'] . '.';
        }

        // 6. Constraints (max 10)
        $hasConstraints = !empty(trim((string)($sections['constraints'] ?? '')))
            && (bool)preg_match('/(dilarang|jangan|privasi|bahasa|baku|fakta)/i', (string)($sections['constraints'] ?? '') . ' ' . $platformPrompt);
        $sConst = $hasConstraints ? 10 : 5;
        if (!$hasConstraints) {
            $recommendations[] = 'Tambahkan batasan larangan mengarang fakta dan perlindungan privasi peserta didik.';
        }

        // 7. Reusability (max 5)
        $hasSectionsCount = count(array_filter($sections, static function ($v) { return trim((string)$v) !== ''; }));
        $sReuse = $hasSectionsCount >= 8 ? 5 : 3;

        $criteria = [
            ['key' => 'intent_alignment', 'label' => 'Kesesuaian Tujuan Ajar', 'weight' => 20, 'score' => $sIntent, 'reason' => $hasObj ? 'Peran pakar pendidikan dan tujuan luaran bahan ajar terdefinisi jelas.' : 'Tujuan perlu diperinci lebih operasional.'],
            ['key' => 'educational_accuracy', 'label' => 'Ketepatan Pedagogis & Kurikulum', 'weight' => 20, 'score' => $sEdu, 'reason' => $hasPedagogy ? 'Memuat alur pedagogis bertahap, penguatan 8DPL/HOTS, dan validasi konsep.' : 'Terminologi pedagogis perlu diperkuat.'],
            ['key' => 'context_completeness', 'label' => 'Kelengkapan Konteks (CP/TP/ATP/Prota)', 'weight' => 15, 'score' => $sCtx, 'reason' => ($hasCp && $hasTp) ? 'Terhubung langsung dengan CP dan TP/ATP terisolasi milik guru.' : 'Dapat ditingkatkan dengan menautkan Bank CP & Proyek Ajar Guru.'],
            ['key' => 'clarity', 'label' => 'Kejelasan & Keterukuran Instruksi', 'weight' => 15, 'score' => $sClarity, 'reason' => $hasSteps ? 'Instruksi terstruktur dalam tahapan kerja sistematis dan tidak ambigu.' : 'Urutan langkah kerja dapat dipertegas.'],
            ['key' => 'output_contract', 'label' => 'Kontrak Format ' . $platform['short_name'], 'weight' => 15, 'score' => $sFormat, 'reason' => $hasFormat ? "Struktur output telah diadaptasi khusus untuk {$platform['short_name']}." : 'Kontrak format platform perlu diperjelas.'],
            ['key' => 'constraints', 'label' => 'Batasan Etika, Bahasa & Privasi', 'weight' => 10, 'score' => $sConst, 'reason' => $hasConstraints ? 'Mencakup standar bahasa kelas, anti-halusinasi regulasi, dan privasi siswa.' : 'Batasan keamanan dan bahasa perlu dilengkapi.'],
            ['key' => 'reusability', 'label' => 'Kemudahan Pakai Ulang', 'weight' => 5, 'score' => $sReuse, 'reason' => "Memenuhi {$hasSectionsCount}/9 komponen arsitektur prompt modular."],
        ];

        $total = $sIntent + $sEdu + $sCtx + $sClarity + $sFormat + $sConst + $sReuse;
        $threshold = Nos_intelligence_prompt_catalog::PROVISIONAL_THRESHOLD;

        return [
            'total_score' => $total,
            'max_score' => 100,
            'provisional_threshold' => $threshold,
            'passes_threshold' => $total >= $threshold,
            'disclaimer' => 'Skor evaluasi mengukur kelengkapan rekayasa prompt pendidikan (ambang awal 85), bukan pengganti validasi keilmuan akhir oleh Guru.',
            'criteria' => $criteria,
            'findings' => $findings,
            'recommendations' => $recommendations,
        ];
    }
}
