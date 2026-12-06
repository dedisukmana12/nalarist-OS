<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AiKnowledgeEngine
 * Mesin Perpustakaan Pengetahuan Kanonik (RAG/KBA) & Skills Pendidikan Lintas Lembaga (SaaS-ready).
 * - Mendukung format sumber kanonik: Markdown (.md), JSON (.json), YAML (.yaml/.yml), Word (.docx), Teks (.txt)
 * - Semantic chunking otomatis + pencarian hybrid (MariaDB FULLTEXT + token regulasi + bobot scope & skill)
 * - Pemisahan tegas lintas lembaga: 'dinas' (Kemendikdasmen) vs 'kemenag' (Madrasah KBC) + 'umum'
 */
class AiKnowledgeEngine
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Aiknowledge_model', 'aiknowledge');
    }

    /**
     * Deteksi default jalur lembaga ('dinas' atau 'kemenag') dari tabel `setting` NOS CBT.
     * Di NOS CBT: satuan_pendidikan == 2 selalu berarti MI / MTs / MA (Kemenag),
     * sedangkan 1 / 3 berarti SD / SMP / SMA / SMK (Dinas / Kemendikdasmen).
     */
    public function detectDefaultScope($setting): string
    {
        if ($setting && isset($setting->satuan_pendidikan) && (string)$setting->satuan_pendidikan === '2') {
            return 'kemenag';
        }
        $nama = strtolower((string)($setting->sekolah ?? ($setting->nama_aplikasi ?? '')));
        if (preg_match('/\b(madrasah|ma|mts|mi|ra|mak)\b/i', $nama)) {
            return 'kemenag';
        }
        return 'dinas';
    }

    /**
     * Pastikan seed bawaan (8 regulasi 2025-2026 + 2 pedagogi + 10 skills lintas lembaga) terisi jika tabel masih kosong.
     */
    public function ensureSeeded(bool $forceBuiltinRefresh = false): array
    {
        $seededDocs = 0;
        $seededSkills = 0;

        if ($forceBuiltinRefresh || $this->ci->aiknowledge->countDocs() === 0) {
            foreach ($this->getBuiltinKnowledgeDocs() as $doc) {
                $existing = $this->ci->aiknowledge->getDocByCode($doc['doc_code']);
                if ($existing && !$forceBuiltinRefresh) {
                    continue;
                }
                $chunks = $this->parseAndChunk($doc['content'], $doc['format'], $doc['title'], $doc['tags']);
                $this->ci->aiknowledge->saveDocWithChunks([
                    'doc_code'      => $doc['doc_code'],
                    'title'         => $doc['title'],
                    'scope'         => $doc['scope'],
                    'category'      => $doc['category'],
                    'format'        => $doc['format'],
                    'tags'          => $doc['tags'],
                    'metadata_json' => json_encode($doc['metadata'], JSON_UNESCAPED_UNICODE),
                    'content'       => $doc['content'],
                    'priority'      => $doc['priority'],
                    'is_active'     => 1,
                    'is_builtin'    => 1
                ], $chunks, $existing ? (int)$existing->id : null);
                $seededDocs++;
            }
        }

        if ($forceBuiltinRefresh || $this->ci->aiknowledge->countSkills() === 0) {
            foreach ($this->getBuiltinSkills() as $sk) {
                $existing = $this->ci->aiknowledge->getSkillByCode($sk['skill_code']);
                if ($existing && !$forceBuiltinRefresh) {
                    continue;
                }
                $sk['is_active']  = 1;
                $sk['is_builtin'] = 1;
                $this->ci->aiknowledge->saveSkill($sk, $existing ? (int)$existing->id : null);
                $seededSkills++;
            }
        }

        // Auto-seed canonical Curriculum Engine Skills (Master Prompt V7, CP/TP/ATP/Modul/Kisi-Kisi/Soal) for any tenant.
        if ($forceBuiltinRefresh || !$this->ci->aiknowledge->getSkillByCode('engine_04_modul_kbc')) {
            $seededSkills += $this->seedCanonicalPackSkills($forceBuiltinRefresh);
        }

        return ['docs' => $seededDocs, 'skills' => $seededSkills];
    }

    /**
     * Seed 6 canonical AI Engine Skills from application/data/knowledge_pack/04-prompt-sistem/.
     */
    protected function seedCanonicalPackSkills(bool $force = false): int
    {
        $this->ci->load->library('Knowledge_pack_loader', null, 'pack_loader');
        $specs = [
            ['engine_01_cp', 'Engine 01: Ekstraksi & Analisis CP', 'Ekstraksi CP', 'umum', 'kurikulum', '04-prompt-sistem/00_prompt_ekstraksi_CP.md', 'Analisis CP sesuai KepKa BSKAP 046/2025:', 11],
            ['engine_02_tp', 'Engine 02: Perumusan TP (KKO Bloom & 8DPL)', 'Perumusan TP', 'umum', 'kurikulum', '04-prompt-sistem/02_prompt_perumusan_TP.md', 'Rumuskan TP terukur dengan KKO Bloom & 8DPL:', 12],
            ['engine_03_atp', 'Engine 03: Penyusunan ATP Holistik', 'Susun ATP', 'umum', 'kurikulum', '04-prompt-sistem/03_prompt_perumusan_ATP.md', 'Susun ATP per semester beserta alokasi JP:', 13],
            ['engine_04_modul_kbc', 'Engine 04: Modul Ajar Mendalam & KBC (V7)', 'Modul Ajar V7', 'kemenag', 'pembelajaran', '04-prompt-sistem/Master_Prompt_V7.md', 'Susun Modul Ajar Mendalam (3B + 8DPL + Panca Cinta KMA 1503/2025):', 14],
            ['engine_05_kisi_kisi', 'Engine 05: Generator Kisi-Kisi Asesmen', 'Kisi-Kisi', 'umum', 'asesmen', '04-prompt-sistem/05_gen_kisi-kisi.md', 'Susun kisi-kisi asesmen lengkap beserta level kognitif:', 15],
            ['engine_06_soal', 'Engine 06: Generator Bank Soal & Rubrik', 'Bank Soal', 'umum', 'asesmen', '04-prompt-sistem/06_gen_soal.md', 'Buat paket soal HOTS + kunci jawaban + rubrik:', 16],
        ];
        $count = 0;
        foreach ($specs as [$code, $name, $short, $scope, $cat, $rel, $starter, $order]) {
            $prompt = $this->ci->pack_loader->loadText($rel);
            if ($prompt === '') continue;
            $existing = $this->ci->aiknowledge->getSkillByCode($code);
            if ($existing && !$force) continue;
            $this->ci->aiknowledge->saveSkill([
                'skill_code' => $code, 'name' => $name, 'short_label' => $short, 'scope' => $scope, 'category' => $cat,
                'icon' => 'fas fa-sparkles', 'color' => 'teal', 'description' => $name . ' (Canonical Pack 2025/2026)',
                'system_prompt' => $prompt, 'starter_prompt' => $starter, 'knowledge_categories' => 'regulasi,kurikulum,pedagogi,prompt_sistem',
                'temperature' => 0.55, 'sort_order' => $order, 'is_active' => 1, 'is_builtin' => 1,
            ], $existing ? (int)$existing->id : null);
            $count++;
        }
        return $count;
    }

    /**
     * Ekstrak teks kanonik dari file upload (.md, .json, .yaml/.yml, .txt, .docx).
     *
     * @throws Exception
     */
    public function extractUploadedFile(string $tmpPath, string $origFilename): array
    {
        $ext = strtolower(pathinfo($origFilename, PATHINFO_EXTENSION));
        $allowed = ['md', 'markdown', 'json', 'yaml', 'yml', 'txt', 'docx'];
        if (!in_array($ext, $allowed, true)) {
            throw new Exception("Format file tidak didukung (.{$ext}). Gunakan .md, .json, .yaml/.yml, .txt, atau .docx.");
        }

        if ($ext === 'docx') {
            $text = $this->extractDocxText($tmpPath);
            return ['format' => 'docx', 'content' => $text];
        }

        $raw = @file_get_contents($tmpPath);
        if ($raw === false || trim($raw) === '') {
            throw new Exception("File kosong atau gagal dibaca.");
        }

        if ($ext === 'json') {
            $decoded = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("File JSON tidak valid: " . json_last_error_msg());
            }
            return ['format' => 'json', 'content' => json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)];
        }

        $fmt = ($ext === 'markdown') ? 'md' : (($ext === 'yml') ? 'yaml' : $ext);
        return ['format' => $fmt, 'content' => $raw];
    }

    /**
     * Ekstrak teks bersih dari file .docx menggunakan ZipArchive native PHP.
     */
    protected function extractDocxText(string $filePath): string
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception("Ekstensi PHP ZipArchive tidak tersedia untuk membaca file .docx.");
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Gagal membuka file .docx (file rusak atau bukan format Word valid).");
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new Exception("Struktur word/document.xml tidak ditemukan dalam file .docx.");
        }

        // Ganti tag paragraf dan baris tabel dengan newline agar struktur terbaca rapi
        $xml = preg_replace('/<\/w:p>/i', "\n", $xml);
        $xml = preg_replace('/<\/w:tc>/i', " | ", $xml);
        $xml = preg_replace('/<\/w:tr>/i', "\n", $xml);
        $text = strip_tags($xml);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim($text);
    }

    /**
     * Memecah dokumen kanonik (md / json / yaml / docx / txt) menjadi chunks semantik terindeks.
     */
    public function parseAndChunk(string $content, string $format, string $docTitle, string $docTags = ''): array
    {
        $format = strtolower(trim($format));
        $content = str_replace(["\r\n", "\r"], "\n", trim($content));
        if ($content === '') {
            return [];
        }

        if ($format === 'json') {
            return $this->chunkJson($content, $docTitle, $docTags);
        }
        if ($format === 'yaml' || $format === 'yml') {
            return $this->chunkYaml($content, $docTitle, $docTags);
        }
        if ($format === 'md' || $format === 'markdown') {
            return $this->chunkMarkdown($content, $docTitle, $docTags);
        }
        return $this->chunkPlainText($content, $docTitle, $docTags);
    }

    protected function chunkMarkdown(string $md, string $docTitle, string $docTags): array
    {
        // Ekstrak YAML frontmatter opsional di awal dokumen
        $frontmatterKeywords = '';
        if (preg_match('/\A---\s*\n([\s\S]*?)\n---\s*\n([\s\S]*)\z/', $md, $m)) {
            $frontmatterKeywords = preg_replace('/\s+/', ' ', strip_tags($m[1]));
            $md = trim($m[2]);
        }

        $lines = explode("\n", $md);
        $sections = [];
        $curTitle = $docTitle;
        $curLines = [];

        foreach ($lines as $line) {
            if (preg_match('/^(#{1,3})\s+(.+)$/', trim($line), $hm)) {
                if (!empty($curLines)) {
                    $sections[] = ['title' => $curTitle, 'body' => trim(implode("\n", $curLines))];
                    $curLines = [];
                }
                $curTitle = trim($hm[2]);
            } else {
                $curLines[] = $line;
            }
        }
        if (!empty($curLines)) {
            $sections[] = ['title' => $curTitle, 'body' => trim(implode("\n", $curLines))];
        }

        $chunks = [];
        foreach ($sections as $sec) {
            if ($sec['body'] === '') {
                continue;
            }
            foreach ($this->splitOversizedText($sec['body'], 1600) as $partIdx => $partText) {
                $title = $partIdx > 0 ? ($sec['title'] . ' (Bagian ' . ($partIdx + 1) . ')') : $sec['title'];
                $chunks[] = [
                    'title'    => $title,
                    'keywords' => trim($docTags . ' ' . $frontmatterKeywords . ' ' . $sec['title']),
                    'content'  => "## {$title}\n{$partText}"
                ];
            }
        }
        return $chunks ?: $this->chunkPlainText($md, $docTitle, $docTags);
    }

    protected function chunkJson(string $rawJson, string $docTitle, string $docTags): array
    {
        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return $this->chunkPlainText($rawJson, $docTitle, $docTags);
        }

        $chunks = [];
        // Jika format KBA kanonik memiliki kunci 'sections' atau 'items' atau 'bab'
        $listKey = null;
        foreach (['sections', 'items', 'entries', 'bab', 'pasal', 'rules'] as $k) {
            if (isset($decoded[$k]) && is_array($decoded[$k])) {
                $listKey = $k;
                break;
            }
        }

        if ($listKey !== null) {
            // Simpan metadata header di chunk 0 bila ada
            $metaClone = $decoded;
            unset($metaClone[$listKey]);
            if (!empty($metaClone)) {
                $chunks[] = [
                    'title'    => $docTitle . ' — Ringkasan & Metadata',
                    'keywords' => $docTags . ' ' . $docTitle,
                    'content'  => $this->arrayToReadableMarkdown($metaClone)
                ];
            }
            foreach ($decoded[$listKey] as $idx => $item) {
                $secTitle = is_array($item)
                    ? (string)($item['title'] ?? ($item['judul'] ?? ($item['nama'] ?? ($item['id'] ?? ("Bagian " . ($idx + 1))))))
                    : ("Bagian " . ($idx + 1));
                $itemTags = (is_array($item) && isset($item['tags']))
                    ? (is_array($item['tags']) ? implode(', ', $item['tags']) : (string)$item['tags'])
                    : '';
                $body = is_array($item) ? $this->arrayToReadableMarkdown($item) : (string)$item;
                foreach ($this->splitOversizedText($body, 1600) as $pIdx => $part) {
                    $t = $pIdx > 0 ? "{$secTitle} (Lanjutan)" : $secTitle;
                    $chunks[] = [
                        'title'    => $t,
                        'keywords' => trim($docTags . ' ' . $itemTags . ' ' . $secTitle),
                        'content'  => "## {$t}\n{$part}"
                    ];
                }
            }
            return $chunks;
        }

        // Fallback: setiap top-level key jadi satu chunk terstruktur
        foreach ($decoded as $k => $v) {
            $secTitle = is_string($k) ? ucwords(str_replace(['_', '-'], ' ', $k)) : ($docTitle . ' #' . ($k + 1));
            $body = is_array($v) ? $this->arrayToReadableMarkdown($v) : (string)$v;
            foreach ($this->splitOversizedText($body, 1600) as $pIdx => $part) {
                $chunks[] = [
                    'title'    => $secTitle,
                    'keywords' => trim($docTags . ' ' . $secTitle),
                    'content'  => "## {$secTitle}\n{$part}"
                ];
            }
        }
        return $chunks;
    }

    protected function chunkYaml(string $yaml, string $docTitle, string $docTags): array
    {
        $lines = explode("\n", $yaml);
        $blocks = [];
        $curKey = $docTitle;
        $curBuf = [];

        foreach ($lines as $line) {
            if (preg_match('/^([a-zA-Z0-9_\- ]+):\s*(.*)$/', $line, $m)) {
                if (!empty($curBuf)) {
                    $blocks[] = ['title' => $curKey, 'body' => trim(implode("\n", $curBuf))];
                    $curBuf = [];
                }
                $curKey = ucwords(str_replace(['_', '-'], ' ', trim($m[1])));
                if (trim($m[2]) !== '') {
                    $curBuf[] = trim($m[2]);
                }
            } else {
                $curBuf[] = $line;
            }
        }
        if (!empty($curBuf)) {
            $blocks[] = ['title' => $curKey, 'body' => trim(implode("\n", $curBuf))];
        }

        $chunks = [];
        $accTitle = $docTitle;
        $accBody = '';
        foreach ($blocks as $b) {
            $entry = "### {$b['title']}\n{$b['body']}\n";
            if ($accBody !== '' && mb_strlen($accBody . $entry) > 1500) {
                $chunks[] = [
                    'title'    => $accTitle,
                    'keywords' => trim($docTags . ' ' . $accTitle),
                    'content'  => trim($accBody)
                ];
                $accTitle = $b['title'];
                $accBody = $entry;
            } else {
                if ($accBody === '') {
                    $accTitle = $b['title'];
                }
                $accBody .= $entry;
            }
        }
        if (trim($accBody) !== '') {
            $chunks[] = [
                'title'    => $accTitle,
                'keywords' => trim($docTags . ' ' . $accTitle),
                'content'  => trim($accBody)
            ];
        }
        return $chunks ?: $this->chunkPlainText($yaml, $docTitle, $docTags);
    }

    protected function chunkPlainText(string $text, string $docTitle, string $docTags): array
    {
        $parts = $this->splitOversizedText($text, 1500);
        $chunks = [];
        foreach ($parts as $idx => $part) {
            $title = count($parts) > 1 ? "{$docTitle} (Bagian " . ($idx + 1) . ")" : $docTitle;
            $chunks[] = [
                'title'    => $title,
                'keywords' => trim($docTags . ' ' . $docTitle),
                'content'  => $part
            ];
        }
        return $chunks;
    }

    protected function splitOversizedText(string $text, int $maxChars = 1600): array
    {
        $text = trim($text);
        if (mb_strlen($text) <= $maxChars) {
            return [$text];
        }
        $paragraphs = preg_split('/\n{2,}/', $text);
        $parts = [];
        $buf = '';
        foreach ($paragraphs as $p) {
            $p = trim($p);
            if ($p === '') continue;
            if ($buf !== '' && mb_strlen($buf . "\n\n" . $p) > $maxChars) {
                $parts[] = $buf;
                $buf = $p;
            } else {
                $buf = ($buf === '') ? $p : ($buf . "\n\n" . $p);
            }
        }
        if ($buf !== '') {
            $parts[] = $buf;
        }
        return $parts;
    }

    protected function arrayToReadableMarkdown(array $arr, int $depth = 0): string
    {
        $out = [];
        $indent = str_repeat('  ', $depth);
        foreach ($arr as $k => $v) {
            $label = is_string($k) ? ucwords(str_replace(['_', '-'], ' ', $k)) : null;
            if (is_array($v)) {
                $isAssoc = array_keys($v) !== range(0, count($v) - 1);
                if ($label !== null) {
                    $out[] = "{$indent}- **{$label}:**";
                }
                if ($isAssoc) {
                    $out[] = $this->arrayToReadableMarkdown($v, $depth + 1);
                } else {
                    foreach ($v as $sub) {
                        if (is_array($sub)) {
                            $out[] = $this->arrayToReadableMarkdown($sub, $depth + 1);
                        } else {
                            $out[] = "{$indent}  - " . (string)$sub;
                        }
                    }
                }
            } else {
                $valStr = is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (string)$v;
                $out[] = ($label !== null) ? "{$indent}- **{$label}:** {$valStr}" : "{$indent}- {$valStr}";
            }
        }
        return implode("\n", $out);
    }

    // =========================================================================
    // HYBRID RAG RETRIEVAL DENGAN PEMISAHAN SCOPE DINAS VS KEMENAG
    // =========================================================================

    /**
     * Mencari top-K chunk KBA paling relevan untuk pertanyaan + skill + scope lembaga.
     *
     * @param string      $query            Pertanyaan pengguna
     * @param string      $institutionScope 'dinas' atau 'kemenag'
     * @param object|null $skill            Baris skill aktif dari `ai_skills`
     * @param int         $maxChunks        Jumlah maksimum chunk yang dikembalikan
     * @return array                        ['chunks' => [...], 'sources' => [...], 'context_block' => string]
     */
    public function retrieve(string $query, string $institutionScope = 'kemenag', $skill = null, int $maxChunks = 4): array
    {
        $this->ensureSeeded(false);

        $institutionScope = in_array($institutionScope, ['umum', 'dinas', 'kemenag'], true) ? $institutionScope : 'kemenag';
        // Isolasi lintas lembaga: umum hanya melihat dokumen umum.
        $allowedScopes = $institutionScope === 'umum'
            ? ['umum']
            : ($institutionScope === 'dinas' ? ['umum', 'dinas'] : ['umum', 'dinas', 'kemenag']);

        $prefCats = [];
        if ($skill && !empty($skill->knowledge_categories)) {
            $prefCats = array_values(array_filter(array_map('trim', explode(',', (string)$skill->knowledge_categories))));
        }

        // Ekstrak token bermakna termasuk nomor regulasi (046, 058, 010, 012, 013, 001, 1503, 6077, kbc, skl, cp, atp, kktp, hots)
        $tokens = $this->extractQueryTokens($query);
        $expandedQuery = trim($query . ' ' . ($skill ? ($skill->name . ' ' . $skill->category) : ''));

        $candidates = $this->ci->aiknowledge->searchCandidateChunks($expandedQuery, $allowedScopes, $tokens, 36);
        if (empty($candidates)) {
            $candidates = $this->ci->aiknowledge->getFallbackChunks($allowedScopes, $prefCats, $maxChunks);
        }

        // Hitung skor hybrid untuk pemeringkatan presisi
        $scored = [];
        $qLower = mb_strtolower($query);
        foreach ($candidates as $c) {
            $score = (float)$c->ft_score * 3.0;
            $haystack = mb_strtolower($c->doc_code . ' ' . $c->doc_title . ' ' . $c->tags . ' ' . $c->chunk_title . ' ' . $c->keywords);

            // Boost keras bila nomor/kode regulasi disebut eksplisit oleh user
            foreach ($tokens as $tk) {
                if (mb_strpos($haystack, $tk) !== false) {
                    $score += preg_match('/^\d{2,4}$/', $tk) ? 6.0 : 1.8;
                }
            }
            if (mb_strpos($qLower, 'kbc') !== false || mb_strpos($qLower, 'cinta') !== false || mb_strpos($qLower, 'panca cinta') !== false) {
                if ($c->scope === 'kemenag') $score += 5.0;
            }
            if (mb_strpos($qLower, 'madrasah') !== false || mb_strpos($qLower, 'kma') !== false || mb_strpos($qLower, 'kemenag') !== false) {
                if ($c->scope === 'kemenag') $score += 4.5;
            }

            // Boost kategori yang relevan dengan Skill aktif
            if (!empty($prefCats) && in_array($c->category, $prefCats, true)) {
                $score += 2.2;
            }

            // Boost khusus scope lembaga aktif
            if ($institutionScope === 'kemenag' && $c->scope === 'kemenag') {
                $score += 1.6;
            } elseif ($institutionScope === 'dinas' && $c->scope === 'dinas') {
                $score += 1.4;
            }

            // Prioritas dokumen (1..10)
            $score += ((int)$c->priority) * 0.25;

            $c->rag_score = round($score, 2);
            $scored[] = $c;
        }

        usort($scored, function ($a, $b) {
            return $b->rag_score <=> $a->rag_score;
        });

        // Diversifikasi: maksimal 2 chunk dari dokumen yang sama agar cakupan rujukan kaya
        $selected = [];
        $perDocCount = [];
        $totalChars = 0;
        $maxTotalChars = 6500;

        foreach ($scored as $item) {
            $did = (int)$item->doc_id;
            if (($perDocCount[$did] ?? 0) >= 2) {
                continue;
            }
            if ($totalChars + (int)$item->char_count > $maxTotalChars && count($selected) >= 2) {
                continue;
            }
            $selected[] = $item;
            $perDocCount[$did] = ($perDocCount[$did] ?? 0) + 1;
            $totalChars += (int)$item->char_count;
            if (count($selected) >= $maxChunks) {
                break;
            }
        }

        // Pastikan untuk mode Kemenag pada skill modul ajar/KBC, minimal 1 KBA KBC ikut terbawa
        if ($institutionScope === 'kemenag' && $skill && in_array($skill->skill_code, ['modul_ajar_kbc', 'integrasi_kbc'], true)) {
            $hasKemenag = false;
            foreach ($selected as $s) {
                if ($s->scope === 'kemenag') { $hasKemenag = true; break; }
            }
            if (!$hasKemenag) {
                $kbcFallback = $this->ci->aiknowledge->getFallbackChunks(['kemenag'], ['kurikulum', 'regulasi'], 1);
                if (!empty($kbcFallback)) {
                    $kbcFallback[0]->rag_score = 3.0;
                    array_unshift($selected, $kbcFallback[0]);
                    $selected = array_slice($selected, 0, $maxChunks);
                }
            }
        }

        // Bangun daftar sumber unik & blok konteks RAG untuk system prompt
        $sourcesMap = [];
        $blocks = [];
        foreach ($selected as $idx => $ch) {
            if (!isset($sourcesMap[$ch->doc_code])) {
                $sourcesMap[$ch->doc_code] = [
                    'doc_code' => $ch->doc_code,
                    'title'    => $ch->doc_title,
                    'scope'    => $ch->scope,
                    'category' => $ch->category
                ];
            }
            $n = $idx + 1;
            $scopeLbl = strtoupper($ch->scope);
            $blocks[] = "[RUJUKAN {$n} | {$ch->doc_code} ({$scopeLbl}) — {$ch->doc_title}]\n{$ch->content}";
        }

        $contextBlock = '';
        if (!empty($blocks)) {
            $contextBlock = "=== PERPUSTAKAAN PENGETAHUAN KANONIK (KBA / RAG) ===\n"
                . "Gunakan rujukan kanonik di bawah ini sebagai landasan utama yang akurat. "
                . "Sebutkan nomor regulasi yang relevan secara eksplisit bila menjawab pertanyaan kurikulum/regulasi/perangkat ajar.\n\n"
                . implode("\n\n---\n\n", $blocks)
                . "\n=== AKHIR RUJUKAN KANONIK ===";
        }

        return [
            'chunks'        => $selected,
            'sources'       => array_values($sourcesMap),
            'context_block' => $contextBlock
        ];
    }

    protected function extractQueryTokens(string $text): array
    {
        $clean = mb_strtolower($text);
        $clean = preg_replace('/[^a-z0-9\s]/u', ' ', $clean);
        $rawTokens = preg_split('/\s+/', trim($clean));
        $stopwords = [
            'yang', 'dan', 'untuk', 'dari', 'pada', 'dengan', 'adalah', 'dalam', 'atau', 'oleh',
            'saya', 'buat', 'buatkan', 'tolong', 'bagaimana', 'tentang', 'apa', 'ini', 'itu',
            'bisa', 'akan', 'ada', 'jadi', 'agar', 'supaya', 'guru', 'siswa', 'kelas', 'mapel'
        ];
        $tokens = [];
        foreach ($rawTokens as $t) {
            if ($t === '') continue;
            // Simpan nomor regulasi (misal 046, 058, 010, 012, 013, 001, 1503, 6077) & akronim penting (cp, tp, atp, skl, kbc, kma, hots, akm, rpp, kktp)
            $isRegNum = preg_match('/^\d{2,4}$/', $t);
            $isShortAcronym = in_array($t, ['cp', 'tp', 'ma', 'mi', 'sd', 'paud', 'ai'], true);
            if (!$isRegNum && !$isShortAcronym && (mb_strlen($t) < 3 || in_array($t, $stopwords, true))) {
                continue;
            }
            $tokens[] = $t;
            // Tambahkan versi tanpa nol di depan (misal 046 -> 46, 013 -> 13, 001 -> 1)
            if ($isRegNum && $t[0] === '0') {
                $stripped = ltrim($t, '0');
                if (mb_strlen($stripped) >= 2) {
                    $tokens[] = $stripped;
                }
            }
        }
        return array_values(array_unique($tokens));
    }

    // =========================================================================
    // SEED KBA KANONIK BAWAAN (8 REGULASI 2025-2026 + 2 PEDAGOGI/ASESMEN)
    // =========================================================================

    public function getBuiltinKnowledgeDocs(): array
    {
        return [
            // 1. Permendikdasmen 10/2025
            [
                'doc_code' => 'DINAS-PERMENDIKDASMEN-10-2025',
                'title'    => 'Permendikdasmen No. 10 Tahun 2025 — Standar Kompetensi Lulusan (SKL)',
                'scope'    => 'dinas',
                'category' => 'regulasi',
                'format'   => 'md',
                'tags'     => 'permendikdasmen 10 2025, 010/2025, skl, standar kompetensi lulusan, 8 dimensi profil lulusan, keimanan, kewargaan, penalaran kritis, kreativitas, kolaborasi, kemandirian, kesehatan, komunikasi',
                'priority' => 10,
                'metadata' => ['nomor' => 'Permendikdasmen No. 10 Tahun 2025', 'tahun' => 2025, 'lembaga' => 'Kemendikdasmen', 'menggantikan' => 'Permendikbudristek No. 5 Tahun 2022'],
                'content'  => <<<'MD'
## Ringkasan Regulasi Permendikdasmen No. 10 Tahun 2025 (SKL)
Peraturan Menteri Pendidikan Dasar dan Menengah (Permendikdasmen) Nomor 10 Tahun 2025 menetapkan **Standar Kompetensi Lulusan (SKL)** pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah (menggantikan Permendikbudristek No. 5 Tahun 2022). SKL menjadi acuan utama pengembangan Standar Isi, Standar Proses, Standar Penilaian, dan Capaian Pembelajaran.

## 8 Dimensi Profil Lulusan (Permendikdasmen 10/2025)
Seluruh proses pendidikan diarahkan membentuk **8 Dimensi Profil Lulusan**:
1. **Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa** — berakhlak mulia, menjalankan ajaran agama, menghargai keragaman keyakinan.
2. **Kewargaan** — sadar hak dan kewajiban, cinta tanah air, menjunjung demokrasi, inklusif, dan peduli sosial-global.
3. **Penalaran Kritis** — berpikir logis, analitis, evaluatif, berbasis bukti untuk memecahkan masalah nyata.
4. **Kreativitas** — menghasilkan gagasan, karya, atau solusi orisinal dan bermanfaat secara fleksibel.
5. **Kolaborasi** — mampu bekerja sama secara efektif, berbagi peran, berempati, dan berkontribusi dalam tim.
6. **Kemandirian** — bertanggung jawab atas proses dan hasil belajar, mampu meregulasi diri dan mengambil keputusan.
7. **Kesehatan** — menjaga kebugaran fisik, kesehatan mental, pola hidup bersih-sehat, dan keseimbangan hidup.
8. **Komunikasi** — menyampaikan dan menyimak gagasan secara lisan, tulisan, maupun multimodal secara santun dan efektif.

## Implikasi bagi Guru & Perangkat Ajar
Setiap Tujuan Pembelajaran (TP), Modul Ajar, projek kokurikuler, dan asesmen harus memetakan secara eksplisit **Dimensi Profil Lulusan** yang ditumbuhkan (umumnya 2–4 dimensi utama per topik agar fokus dan terukur, bukan mencantumkan seluruh 8 dimensi tanpa aktivitas nyata).
MD
            ],

            // 2. Permendikdasmen 12/2025
            [
                'doc_code' => 'DINAS-PERMENDIKDASMEN-12-2025',
                'title'    => 'Permendikdasmen No. 12 Tahun 2025 — Standar Isi',
                'scope'    => 'dinas',
                'category' => 'regulasi',
                'format'   => 'md',
                'tags'     => 'permendikdasmen 12 2025, 012/2025, standar isi, ruang lingkup materi, bahan kajian, muatan wajib, kurikulum',
                'priority' => 9,
                'metadata' => ['nomor' => 'Permendikdasmen No. 12 Tahun 2025', 'tahun' => 2025, 'lembaga' => 'Kemendikdasmen'],
                'content'  => <<<'MD'
## Ringkasan Regulasi Permendikdasmen No. 12 Tahun 2025 (Standar Isi)
Permendikdasmen Nomor 12 Tahun 2025 mengatur **Standar Isi** pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah. Standar Isi menetapkan kriteria minimal **ruang lingkup materi (bahan kajian)** yang wajib dipelajari peserta didik untuk mencapai Standar Kompetensi Lulusan (Permendikdasmen 10/2025).

## Prinsip Perumusan Ruang Lingkup Materi
1. **Muatan Wajib Peraturan Perundang-undangan:** Pendidikan agama, pendidikan Pancasila, bahasa, matematika, IPA, IPS, seni budaya, PJOK, keterampilan/kejuruan, dan muatan lokal.
2. **Konsep Keilmuan Esensial:** Fokus pada materi esensial dan mendalam (tidak padat hafalan dangkal) agar mendukung *Deep Learning* (Pembelajaran Mendalam).
3. **Kesesuaian Jalur, Jenjang, dan Fase Perkembangan:** Kedalaman dan keluasan materi disusun progresif dari PAUD hingga SMA/MA/SMK.

## Panduan Penggunaan bagi Guru
Saat menyusun ATP, Ringkasan Materi, atau Bank Soal, guru wajib memprioritaskan **konsep esensial** dalam ruang lingkup materi sesuai fase, mengaitkannya dengan konteks nyata peserta didik, serta menghindari materi yang keluar dari lingkup fase/jenjang.
MD
            ],

            // 3. Permendikdasmen 13/2025
            [
                'doc_code' => 'DINAS-PERMENDIKDASMEN-13-2025',
                'title'    => 'Permendikdasmen No. 13 Tahun 2025 — Perubahan Kurikulum (Deep Learning, Koding & AI)',
                'scope'    => 'dinas',
                'category' => 'kurikulum',
                'format'   => 'md',
                'tags'     => 'permendikdasmen 13 2025, 013/2025, kurikulum, deep learning, pembelajaran mendalam, koding, kecerdasan artifisial, ai, kokurikuler, intrakurikuler, ekstrakurikuler',
                'priority' => 10,
                'metadata' => ['nomor' => 'Permendikdasmen No. 13 Tahun 2025', 'tahun' => 2025, 'lembaga' => 'Kemendikdasmen', 'mengubah' => 'Permendikbudristek No. 12 Tahun 2024'],
                'content'  => <<<'MD'
## Ringkasan Regulasi Permendikdasmen No. 13 Tahun 2025
Permendikdasmen Nomor 13 Tahun 2025 merupakan **Perubahan atas Permendikbudristek Nomor 12 Tahun 2024 tentang Kurikulum** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah. Regulasi ini menegaskan keberlanjutan kurikulum nasional tanpa pergantian kurikulum secara radikal, sambil menguatkan kualitas pembelajaran.

## Poin Perubahan Utama Permendikdasmen 13/2025
1. **Penguatan Pendekatan Pembelajaran Mendalam (*Deep Learning*):** Mengarahkan kegiatan intrakurikuler dan kokurikuler pada pemahaman konsep mendalam, transfer pengetahuan ke situasi nyata, dan refleksi belajar.
2. **Mata Pelajaran Pilihan Koding dan Kecerdasan Artifisial (KKA / AI):** Diterapkan secara bertahap mulai Tahun Ajaran 2025/2026 (kelas tinggi SD/MI serta jenjang SMP/MTs dan SMA/MA/SMK) sesuai kesiapan satuan pendidikan untuk membekali literasi digital, berpikir komputasional, dan etika AI.
3. **Fleksibilitas Kokurikuler & Penguatan Karakter:** Kegiatan kokurikuler dirancang fleksibel untuk menumbuhkan **8 Dimensi Profil Lulusan** (tidak kaku pada satu pola projek saja, dapat berbentuk pembelajaran kolaboratif lintas disiplin maupun kegiatan kontekstual sekolah).
4. **Struktur Kurikulum Satuan Pendidikan (KSP):** Satuan pendidikan menyusun KSP yang kontekstual dengan karakteristik peserta didik, visi-misi, dan sumber daya lokal.
MD
            ],

            // 4. Permendikdasmen 01/2026
            [
                'doc_code' => 'DINAS-PERMENDIKDASMEN-01-2026',
                'title'    => 'Permendikdasmen No. 1 Tahun 2026 — Standar Proses Pembelajaran Mendalam',
                'scope'    => 'dinas',
                'category' => 'pedagogi',
                'format'   => 'md',
                'tags'     => 'permendikdasmen 1 2026, 001/2026, standar proses, perencanaan pembelajaran, pelaksanaan, penilaian proses, berkesadaran, mindful, bermakna, meaningful, menggembirakan, joyful, deep learning, memahami, mengaplikasi, merefleksi',
                'priority' => 10,
                'metadata' => ['nomor' => 'Permendikdasmen No. 1 Tahun 2026', 'tahun' => 2026, 'berlaku' => '2026-01-05', 'lembaga' => 'Kemendikdasmen', 'menggantikan' => 'Permendikbudristek No. 16 Tahun 2022'],
                'content'  => <<<'MD'
## Ringkasan Regulasi Permendikdasmen No. 1 Tahun 2026 (Standar Proses)
Permendikdasmen Nomor 1 Tahun 2026 (mulai berlaku 5 Januari 2026) mengatur **Standar Proses** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah, menggantikan Permendikbudristek No. 16 Tahun 2022. Standar Proses mencakup tiga tahapan utuh: **Perencanaan Pembelajaran**, **Pelaksanaan Pembelajaran**, dan **Penilaian Proses Pembelajaran**.

## 3 Prinsip Utama Pembelajaran Mendalam (*Deep Learning*)
Pelaksanaan pembelajaran wajib memenuhi tiga prinsip berikut:
1. **Berkesadaran (*Mindful*):** Peserta didik memahami tujuan belajarnya, hadir utuh secara mental, aktif mengatur strategi belajar sendiri (*self-regulation*), dan menyadari proses berpikirnya.
2. **Bermakna (*Meaningful*):** Materi terhubung dengan pengalaman, konteks kehidupan nyata, lintas disiplin ilmu, dan manfaat aplikatif sehingga membangun pemahaman konseptual jangka panjang (bukan hafalan sesaat).
3. **Menggembirakan (*Joyful*):** Suasana belajar aman secara psikologis, positif, inklusif, menantang sesuai kemampuan, dan menumbuhkan rasa ingin tahu serta motivasi intrinsik.

## Pengalaman Belajar & Komponen Minimal Perencanaan (RPP / Modul Ajar)
- **Komponen minimal Perencanaan Pembelajaran:** (1) Tujuan Pembelajaran, (2) Langkah-langkah / Skenario Pembelajaran, dan (3) Asesmen Pembelajaran.
- **Alur Pengalaman Belajar *Deep Learning*:**
  - **Memahami:** membangun konsep esensial, mengaitkan pengetahuan awal, eksplorasi inkuiri.
  - **Mengaplikasi:** menerapkan konsep pada masalah kontekstual/proyek/studi kasus nyata.
  - **Merefleksi:** mengevaluasi proses dan hasil belajar, menyimpulkan makna, serta merencanakan tindak lanjut perbaikan diri.
- **Penilaian Proses:** Dilaksanakan berkelanjutan (asesmen awal/diagnostik, formatif sebagai umpan balik selama proses, dan sumatif untuk mengukur ketercapaian TP secara holistik).
MD
            ],

            // 5. BSKAP 046/2025
            [
                'doc_code' => 'DINAS-BSKAP-046-2025',
                'title'    => 'SK Kepala BSKAP No. 046/H/KR/2025 — Capaian Pembelajaran (CP) PAUD & Fase A–F',
                'scope'    => 'dinas',
                'category' => 'kurikulum',
                'format'   => 'md',
                'tags'     => 'bskap 046 2025, 046/H/KR/2025, capaian pembelajaran, cp, fase fondasi, fase a, fase b, fase c, fase d, fase e, fase f, atp, tujuan pembelajaran',
                'priority' => 10,
                'metadata' => ['nomor' => 'Kepka BSKAP No. 046/H/KR/2025', 'tanggal' => '2025-07-16', 'lembaga' => 'BSKAP Kemendikdasmen', 'mencabut' => 'Kepka BSKAP No. 32/H/KR/2024'],
                'content'  => <<<'MD'
## Ringkasan SK Kepala BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran)
Keputusan Kepala BSKAP Kemendikdasmen Nomor **046/H/KR/2025** (ditetapkan 16 Juli 2025) menetapkan **Capaian Pembelajaran (CP)** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah serta mencabut SK BSKAP No. 32/H/KR/2024. CP adalah kompetensi pembelajaran yang harus dicapai peserta didik pada setiap fase perkembangan.

## Pemetaan Fase Pembelajaran
- **Fase Fondasi:** PAUD (TK/RA/KB) — fokus pada 6 kemampuan fondasi & transisi mulus ke SD/MI.
- **Fase A:** Kelas I–II SD/MI
- **Fase B:** Kelas III–IV SD/MI
- **Fase C:** Kelas V–VI SD/MI
- **Fase D:** Kelas VII–IX SMP/MTs
- **Fase E:** Kelas X SMA/MA/SMK
- **Fase F:** Kelas XI–XII SMA/MA/SMK

## Tata Cara Menurunkan CP (BSKAP 046/2025) ke TP dan ATP
1. **Analisis Elemen CP:** Identifikasi kompetensi (kata kerja operasional) dan konten/lingkup materi esensial di setiap elemen mapel pada fase terkait.
2. **Rumuskan Tujuan Pembelajaran (TP):** Gabungkan Kompetensi + Lingkup Materi (+ Variasi/Konteks bila perlu) dalam kalimat yang operasional dan dapat diukur.
3. **Susun Alur Tujuan Pembelajaran (ATP):** Urutkan TP secara logis dari konkret ke abstrak, sederhana ke kompleks, dan lintas semester dalam satu fase, lengkap dengan alokasi JP dan pemetaan Dimensi Profil Lulusan.
4. **Catatan Akurasi:** Bila redaksi verbatim CP mapel spesifik belum diunggah ke Perpustakaan KBA, susun turunan TP/ATP selaras struktur elemen BSKAP 046/2025 dan ingatkan guru untuk memverifikasi bunyi redaksi CP pada lampiran resmi mapel terkait.
MD
            ],

            // 6. BSKAP 058/2025
            [
                'doc_code' => 'DINAS-BSKAP-058-2025',
                'title'    => 'SK Kepala BSKAP No. 058/H/KR/2025 — Alur Perkembangan Kompetensi',
                'scope'    => 'dinas',
                'category' => 'kurikulum',
                'format'   => 'md',
                'tags'     => 'bskap 058 2025, 058/H/KR/2025, alur perkembangan kompetensi, 8 dimensi profil lulusan, subdimensi, berkembang, cakap, mahir, kokurikuler',
                'priority' => 9,
                'metadata' => ['nomor' => 'Kepka BSKAP No. 058/H/KR/2025', 'tahun' => 2025, 'lembaga' => 'BSKAP Kemendikdasmen'],
                'content'  => <<<'MD'
## Ringkasan SK Kepala BSKAP No. 058/H/KR/2025 (Alur Perkembangan Kompetensi)
Keputusan Kepala BSKAP Nomor **058/H/KR/2025** menetapkan **Alur Perkembangan Kompetensi** dari PAUD hingga Pendidikan Menengah sebagai panduan operasional untuk memetakan, menumbuhkan, dan menilai ketercapaian **8 Dimensi Profil Lulusan** (Permendikdasmen 10/2025) dalam kerangka Pembelajaran Mendalam (*Deep Learning*).

## Struktur Tahapan Perkembangan Kompetensi
Setiap dimensi profil lulusan diuraikan ke dalam **subdimensi** dan **tahapan progresi kompetensi** secara bertingkat sesuai jenjang/fase:
- **Tahap Awal / Berkembang:** Peserta didik mulai mengenal dan mempraktikkan kompetensi dengan bimbingan/scaffolding terstruktur dari guru.
- **Tahap Cakap:** Peserta didik mampu menerapkan kompetensi secara mandiri pada berbagai konteks pembelajaran sehari-hari.
- **Tahap Mahir:** Peserta didik mampu mentransfer, mengevaluasi, mengkreasi solusi baru, serta menjadi teladan/penggerak bagi lingkungan sekitarnya.

## Penerapan dalam Asesmen & Rubrik
Guru menggunakan Alur Perkembangan Kompetensi BSKAP 058/2025 untuk merancang **rubrik observasi kokurikuler**, indikator karakter pada Modul Ajar, serta deskripsi capaian kualitatif yang menggambarkan kemajuan nyata peserta didik (bukan sekadar angka kognitif).
MD
            ],

            // 7. KMA 1503/2025 (Kemenag KBC)
            [
                'doc_code' => 'KEMENAG-KMA-1503-2025-KBC',
                'title'    => 'KMA No. 1503 Tahun 2025 — Implementasi Kurikulum Madrasah (Deep Learning & KBC)',
                'scope'    => 'kemenag',
                'category' => 'regulasi',
                'format'   => 'md',
                'tags'     => 'kma 1503 2025, kma 450 2024, kemenag, madrasah, kurikulum berbasis cinta, kbc, panca cinta, deep learning, ra, mi, mts, ma, mak, moderasi beragama, growth mindset',
                'priority' => 10,
                'metadata' => ['nomor' => 'KMA No. 1503 Tahun 2025', 'tahun' => 2025, 'lembaga' => 'Kementerian Agama RI', 'mengubah' => 'KMA No. 450 Tahun 2024'],
                'content'  => <<<'MD'
## Ringkasan KMA No. 1503 Tahun 2025 (Kurikulum Madrasah & KBC)
Keputusan Menteri Agama (KMA) Nomor **1503 Tahun 2025** merupakan pembaruan atas KMA Nomor 450 Tahun 2024 tentang *Pedoman Implementasi Kurikulum pada RA, MI, MTs, MA, dan MAK*. KMA 1503/2025 mensinergikan transformasi pendidikan madrasah melalui dua pilar terpadu:
1. **Pembelajaran Mendalam (*Deep Learning*):** Berkesadaran (*mindful*), bermakna (*meaningful*), dan menggembirakan (*joyful*).
2. **Kurikulum Berbasis Cinta (KBC):** Penguatan dimensi afektif, karakter spiritual, nilai kemanusiaan, moderasi beragama, dan kepedulian ekologis di madrasah.

## Landasan Panca Cinta dalam KBC (KMA 1503/2025)
Kurikulum Berbasis Cinta bukan mata pelajaran berdiri sendiri, melainkan **ruh/jiwa pedagogis** yang diintegrasikan ke intrakurikuler, kokurikuler, ekstrakurikuler, dan budaya madrasah melalui **Panca Cinta**:
1. **Cinta Allah SWT dan Rasulullah SAW** (*Sumber Cinta*): menumbuhkan ketauhidan, keikhlasan, ibadah yang penuh kesadaran, dan keteladanan akhlak Nabi.
2. **Cinta Diri Sendiri dan Sesama Manusia** (*Tali Cinta*): menghargai martabat diri, berbakti kepada orang tua & guru, empati, anti-perundungan, moderat, dan toleran dalam keberagaman.
3. **Cinta Ilmu** (*Tanda Cinta*): semangat belajar sepanjang hayat, rasa ingin tahu, berpikir kritis-ilmiah, jujur akademik, dan berkarya manfaat.
4. **Cinta Lingkungan** (*Ekoteologi / Tanda Cinta*): kesadaran menjaga kelestarian alam, kebersihan madrasah, hemat energi/air, dan tanggung jawab sebagai khalifah di bumi.
5. **Cinta Tanah Air** (*Hubbul Wathan*): nasionalisme, menjaga keutuhan NKRI, menghargai budaya bangsa, dan berkontribusi positif bagi masyarakat.

## Paradigma Pendidik Madrasah (*Growth Mindset*)
Implementasi KMA 1503/2025 menekankan pergeseran pola pikir guru ke ***growth mindset*** dan pendekatan humanis **"mengajar dengan cinta, bukan menghajar"** — membangun iklim belajar yang penuh kasih sayang, aman, menghargai keunikan tiap murid, namun tetap menjaga standar mutu akademik yang tinggi.
MD
            ],

            // 8. Kepdirjen Pendis / KMA 6077/2025 (Panduan KBC)
            [
                'doc_code' => 'KEMENAG-DIRJEN-6077-2025-KBC',
                'title'    => 'Kepdirjen Pendis No. 6077 Tahun 2025 — Panduan Kurikulum Berbasis Cinta (KBC)',
                'scope'    => 'kemenag',
                'category' => 'kurikulum',
                'format'   => 'md',
                'tags'     => '6077 2025, kma 6077, kepdirjen pendis 6077, panduan kbc, kurikulum berbasis cinta, compassionate teaching, discovery dream design, integrasi sains spiritual, rahmatan lil alamin, budaya madrasah',
                'priority' => 10,
                'metadata' => ['nomor' => 'Keputusan Dirjen Pendis No. 6077 Tahun 2025', 'tahun' => 2025, 'lembaga' => 'Ditjen Pendidikan Islam Kemenag RI'],
                'content'  => <<<'MD'
## Ringkasan Kepdirjen Pendis No. 6077 Tahun 2025 (Panduan KBC)
Keputusan Direktur Jenderal Pendidikan Islam Nomor **6077 Tahun 2025** menetapkan **Panduan Kurikulum Berbasis Cinta (KBC)** bagi seluruh madrasah (MI, MTs, MA/MAK) dan lembaga pendidikan Islam untuk menerjemahkan nilai kasih sayang, empati, harmoni, dan tanggung jawab ekologis ke dalam praktik pembelajaran nyata.

## Prinsip Pedagogi Cinta (*Compassionate Teaching*)
1. **Memanusiakan Peserta Didik:** Memandang murid sebagai manusia seutuhnya (potensi intelektual, emosi, latar belakang sosial, kebutuhan psikologis, dan kesulitan belajar) tanpa mengorbankan ketegasan dan kualitas akademik.
2. **Integrasi Sains dan Spiritual (*Rahmatan lil 'Alamin*):** Ilmu pengetahuan (Matematika, IPA, IPS, Bahasa, Informatika, maupun PAI) tidak diajarkan sebagai hafalan kaku semata, tetapi sebagai jalan mengenal kebesaran Allah SWT (*ayat kauniyah & qauliyah*) serta menghadirkan kebermanfaatan bagi sesama dan alam semesta.
3. **Kerangka Pengalaman *Discovery – Dream – Design*:**
   - **Discovery (Menemukan):** Menggali pengalaman positif, potensi diri, serta fenomena nyata/masalah kehidupan yang relevan.
   - **Dream (Membayangkan):** Membangun visi kebaikan, solusi kreatif, dan cita-cita kebermanfaatan bagi diri, sesama, lingkungan, dan bangsa.
   - **Design (Merancang & Mewujudkan):** Merancang aksi nyata, proyek kolaboratif, atau pembiasaan konkret yang dapat dipraktikkan di kelas maupun madrasah.

## Integrasi KBC ke Dalam Perangkat Ajar & Budaya Madrasah
- **Intrakurikuler:** Sisipkan minimal 1–2 tema **Panca Cinta** secara alami ke dalam pertanyaan pemantik, studi kasus/konteks soal, aktivitas kolaborasi, dan refleksi penutup (jangan ditempel artifisial).
- **Kokurikuler & Ekstrakurikuler:** Projek tematik lintas mapel berbasis aksi nyata (ekoteologi/madrasah hijau, toleransi & anti-bullying, literasi digital beretika, bakti sosial).
- **Iklim & Budaya Madrasah:** Komunikasi guru yang empatik, disiplin positif, pembiasaan salam/doa/literasi, dan ruang kelas yang aman serta inklusif.
MD
            ],

            // 9. Pedagogi & Asesmen Lintas Lembaga: Bloom, SOLO & HOTS/AKM
            [
                'doc_code' => 'PED-BLOOM-SOLO-HOTS',
                'title'    => 'Taksonomi Bloom Revisi (C1–C6), Taksonomi SOLO & Kaidah Soal HOTS/AKM NOS CBT',
                'scope'    => 'umum',
                'category' => 'asesmen',
                'format'   => 'md',
                'tags'     => 'taksonomi bloom, c1, c2, c3, c4, c5, c6, kko, kata kerja operasional, solo, hots, akm, kisi-kisi, kartu soal, pilihan ganda, kompleks, menjodohkan, isian, uraian',
                'priority' => 9,
                'metadata' => ['kategori' => 'Pedagogi & Asesmen', 'berlaku' => 'Lintas Lembaga (Dinas & Kemenag)'],
                'content'  => <<<'MD'
## Taksonomi Bloom Revisi (C1–C6) & Kata Kerja Operasional (KKO)
- **C1 Mengingat (LOTS):** menyebutkan, mengidentifikasi, mendefinisikan, mendaftar.
- **C2 Memahami (LOTS):** menjelaskan, merangkum, mengklasifikasikan, membandingkan, menafsirkan.
- **C3 Menerapkan (MOTS):** menghitung, menggunakan, mendemonstrasikan, memecahkan masalah rutin.
- **C4 Menganalisis (HOTS):** menelaah, menguraikan hubungan sebab-akibat, membedakan fakta & opini, mendiagnosis pola/data.
- **C5 Mengevaluasi (HOTS):** menilai, mengkritisi, memvalidasi argumen, memutuskan pilihan terbaik berdasarkan kriteria.
- **C6 Mencipta (HOTS):** merancang, menyusun strategi/solusi baru, memodifikasi, merumuskan hipotesis/karya orisinal.

## Taksonomi SOLO (Pendukung Pembelajaran Mendalam)
Digunakan untuk mengukur kedalaman pemahaman (selaras *Deep Learning*):
1. **Prastruktural:** Belum memahami konsep.
2. **Unistruktural:** Memahami 1 aspek terpisah.
3. **Multistruktural:** Memahami beberapa aspek tetapi belum menghubungkannya.
4. **Relasional:** Mampu menghubungkan berbagai konsep menjadi satu kesatuan bermakna (target minimal *Deep Learning*).
5. **Abstrak Diperluas (*Extended Abstract*):** Mampu mentransfer dan menggeneralisasi konsep ke situasi baru lintas konteks.

## Kaidah Penulisan Soal HOTS / AKM (5 Format NOS CBT)
1. Wajib berbasis **stimulus kontekstual** (teks informasi, grafik, tabel data, studi kasus nyata, atau fenomena sosial/sains).
2. Mengukur transfer konsep (C4–C6), bukan sekadar mengingat hafalan.
3. Pengecoh (*distractor*) pada PG Tunggal & PG Kompleks harus homogen, logis, panjang relatif seimbang, dan tanpa petunjuk jawaban terselubung.
4. Mendukung 5 bentuk soal NOS CBT: **Pilihan Ganda Tunggal**, **Pilihan Ganda Kompleks** (multi-jawaban benar / Benar-Salah), **Menjodohkan**, **Isian Singkat**, dan **Uraian/Esai** beserta pedoman penskoran.
MD
            ],

            // 10. Asesmen KKTP, Rubrik & Diferensiasi
            [
                'doc_code' => 'ASE-KKTP-RUBRIK-DIF',
                'title'    => 'Panduan KKTP, Rubrik Penilaian, Pembelajaran Berdiferensiasi, Remedial & Pengayaan',
                'scope'    => 'umum',
                'category' => 'asesmen',
                'format'   => 'md',
                'tags'     => 'kktp, kriteria ketercapaian tujuan pembelajaran, rubrik, asesmen formatif, asesmen sumatif, diferensiasi, konten, proses, produk, remedial, pengayaan',
                'priority' => 8,
                'metadata' => ['kategori' => 'Asesmen & Pedagogi', 'berlaku' => 'Lintas Lembaga (Dinas & Kemenag)'],
                'content'  => <<<'MD'
## Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)
KKTP menggantikan pendekatan KKM angka tunggal kaku dengan kriteria deskriptif yang transparan. Pendidik dapat memilih 3 pendekatan:
1. **Deskripsi Kriteria:** Daftar indikator memadai / tidak memadai.
2. **Rubrik (Sangat Dianjurkan):** Skala 4 tingkat (*Perlu Bimbingan*, *Cukup*, *Baik*, *Sangat Baik*) dengan deskriptor perilaku terukur.
3. **Interval Nilai:** Misal 0–40% (belum mencapai, remedial seluruh bagian), 41–65% (belum mencapai, remedial bagian tertentu), 66–85% (mencapai ketuntasan), 86–100% (mencapai, perlu pengayaan/tantangan).

## Pembelajaran Berdiferensiasi
Memenuhi keragaman kesiapan belajar, minat, dan profil belajar peserta didik melalui:
- **Diferensiasi Konten:** Variasi tingkat kompleksitas bacaan/sumber belajar (infografis, video, teks bertingkat).
- **Diferensiasi Proses:** Variasi strategi & pendampingan (*scaffolding* intensif untuk yang perlu bimbingan, eksplorasi mandiri/tutor sebaya untuk yang mahir).
- **Diferensiasi Produk:** Pilihan bentuk unjuk kerja (esai, poster, presentasi, video singkat, model/simulasi) dengan tetap mengacu pada rubrik TP yang sama.

## Tindak Lanjut Remedial & Pengayaan
- **Remedial:** Bukan sekadar mengulang soal yang sama, melainkan pembelajaran ulang terfokus pada konsep miskonsepsi, bimbingan individual/kelompok kecil, atau tutor sebaya.
- **Pengayaan:** Tugas eksplorasi mendalam, studi kasus tingkat lanjut (SOLO *Extended Abstract*), atau proyek mini terapan.
MD
            ]
        ];
    }

    // =========================================================================
    // SEED 10 SKILLS LINTAS LEMBAGA ('umum', 'dinas', 'kemenag')
    // =========================================================================

    public function getBuiltinSkills(): array
    {
        return [
            // --- KHUSUS KEMENAG (MADRASAH KBC) ---
            [
                'skill_code'           => 'modul_ajar_kbc',
                'name'                 => 'Modul Ajar Madrasah (KBC + Deep Learning)',
                'short_label'          => 'Modul Ajar KBC',
                'scope'                => 'kemenag',
                'category'             => 'pembelajaran',
                'icon'                 => 'fas fa-heart',
                'color'                => 'success',
                'description'          => 'Susun Modul Ajar / RPP Madrasah sesuai KMA 1503/2025, Kepdirjen 6077/2025 (Panca Cinta KBC), & Permendikdasmen 1/2026.',
                'knowledge_categories' => 'regulasi,kurikulum,pedagogi,asesmen',
                'temperature'          => 0.65,
                'sort_order'           => 10,
                'starter_prompt'       => 'Buatkan Modul Ajar Madrasah berbasis KMA 1503/2025 (Kurikulum Berbasis Cinta / Panca Cinta) dan Pembelajaran Mendalam (Permendikdasmen 1/2026) untuk mapel [Nama Mapel] kelas [X/XI/XII], materi "[Topik Materi]", alokasi waktu 2 x 45 menit, lengkap dengan asesmen formatif & LKPD.',
                'system_prompt'        => "Anda adalah Pakar Perangkat Ajar Madrasah (Kemenag RI) yang menguasai KMA 1503/2025, Kepdirjen Pendis 6077/2025 (Kurikulum Berbasis Cinta / KBC), Permendikdasmen 1/2026 (Standar Proses Deep Learning), dan 8 Dimensi Profil Lulusan (Permendikdasmen 10/2025).\n"
                    . "WAJIB menyusun Modul Ajar Madrasah secara sistematis, siap cetak, dengan struktur:\n"
                    . "1. **Identitas Modul** (Madrasah, Mapel, Fase/Kelas, Semester, Alokasi Waktu).\n"
                    . "2. **Capaian & Tujuan Pembelajaran (TP)** serta **Pemetaan 8 Dimensi Profil Lulusan** (pilih 2-3 paling relevan).\n"
                    . "3. **Integrasi Kurikulum Berbasis Cinta (Panca Cinta — KMA 1503/2025 & 6077/2025):** Pilih 1-2 pilar Panca Cinta yang paling natural dengan materi beserta internalisasi *Compassionate Teaching* / keterkaitan nilai *Rahmatan lil 'Alamin*.\n"
                    . "4. **Pemahaman Bermakna & Pertanyaan Pemantik**.\n"
                    . "5. **Langkah Pembelajaran Mendalam (Berkesadaran, Bermakna, Menggembirakan)** dengan estimasi menit: Pendahuluan, Inti (alur *Memahami → Mengaplikasi → Merefleksi* / *Discovery–Dream–Design* + diferensiasi), Penutup.\n"
                    . "6. **Asesmen (Awal, Formatif, Sumatif) + Tabel Rubrik KKTP**.\n"
                    . "7. **Ringkasan LKPD & Tindak Lanjut Remedial/Pengayaan**.\n"
                    . "Untuk mapel PAI/Bahasa Arab, sertakan dalil/teks Arab berharakat lengkap pada baris tersendiri."
            ],
            [
                'skill_code'           => 'integrasi_kbc',
                'name'                 => 'Desain Integrasi KBC & Panca Cinta',
                'short_label'          => 'Integrasi KBC',
                'scope'                => 'kemenag',
                'category'             => 'kurikulum',
                'icon'                 => 'fas fa-hands-helping',
                'color'                => 'teal',
                'description'          => 'Rancang kokurikuler, proyek *Discovery-Dream-Design*, & pembiasaan budaya madrasah sesuai Kepdirjen 6077/2025.',
                'knowledge_categories' => 'kurikulum,regulasi,pedagogi',
                'temperature'          => 0.70,
                'sort_order'           => 20,
                'starter_prompt'       => 'Buatkan rancangan program kokurikuler / integrasi Kurikulum Berbasis Cinta (KBC) bertema "[Cinta Lingkungan / Anti-Perundungan / Cinta Ilmu]" untuk siswa MA kelas [X/XI/XII] menggunakan kerangka Discovery–Dream–Design sesuai KMA 1503/2025 & Kepdirjen 6077/2025.',
                'system_prompt'        => "Anda adalah Konsultan Kurikulum Berbasis Cinta (KBC) Kementerian Agama RI berlandaskan KMA 1503/2025 dan Kepdirjen Pendis 6077/2025.\n"
                    . "Susun rancangan integrasi KBC yang konkret, menyentuh hati, dan aplikatif di madrasah:\n"
                    . "1. Latar Belakang & Pilar Panca Cinta yang disasar.\n"
                    . "2. Tujuan & Indikator Perubahan Sikap/Perilaku (selaras 8 Dimensi Profil Lulusan).\n"
                    . "3. Skenario Tahapan **Discovery → Dream → Design** lengkap dengan aktivitas nyata siswa & peran guru (*Compassionate Teaching*).\n"
                    . "4. Integrasi Lintas Mapel (sains/umum & keagamaan).\n"
                    . "5. Instrumen Refleksi & Rubrik Observasi Karakter."
            ],

            // --- KHUSUS DINAS (KEMENDIKDASMEN) ---
            [
                'skill_code'           => 'modul_ajar_dinas',
                'name'                 => 'Modul Ajar Deep Learning (Dinas)',
                'short_label'          => 'Modul Ajar Dinas',
                'scope'                => 'dinas',
                'category'             => 'pembelajaran',
                'icon'                 => 'fas fa-book-open',
                'color'                => 'primary',
                'description'          => 'Susun Modul Ajar / RPP Sekolah sesuai Permendikdasmen 1/2026 (Standar Proses), 10/2025 (8 Dimensi), & BSKAP 046/2025.',
                'knowledge_categories' => 'regulasi,kurikulum,pedagogi,asesmen',
                'temperature'          => 0.65,
                'sort_order'           => 10,
                'starter_prompt'       => 'Buatkan Modul Ajar Pembelajaran Mendalam (Permendikdasmen 1/2026 & BSKAP 046/2025) untuk mapel [Nama Mapel] kelas [X/XI/XII], materi "[Topik Materi]", alokasi waktu 2 x 45 menit, lengkap dengan pemetaan 8 Dimensi Profil Lulusan, diferensiasi, dan rubrik KKTP.',
                'system_prompt'        => "Anda adalah Pakar Perangkat Ajar Nasional (Kemendikdasmen) yang menguasai Permendikdasmen 10/2025 (SKL & 8 Dimensi Profil Lulusan), Permendikdasmen 12/2025 (Standar Isi), Permendikdasmen 13/2025 (Kurikulum), Permendikdasmen 1/2026 (Standar Proses Deep Learning), BSKAP 046/2025 (CP), dan BSKAP 058/2025 (Alur Perkembangan Kompetensi).\n"
                    . "WAJIB menyusun Modul Ajar siap pakai dengan struktur:\n"
                    . "1. **Identitas Modul** (Satuan Pendidikan, Mapel, Fase/Kelas, Semester, Alokasi Waktu).\n"
                    . "2. **Capaian Pembelajaran (BSKAP 046/2025), Tujuan Pembelajaran (TP), & Dimensi Profil Lulusan (Permendikdasmen 10/2025 & BSKAP 058/2025)**.\n"
                    . "3. **Pemahaman Bermakna & Pertanyaan Pemantik**.\n"
                    . "4. **Langkah Pembelajaran Mendalam (Berkesadaran, Bermakna, Menggembirakan — Permendikdasmen 1/2026)**: Pendahuluan, Kegiatan Inti (*Memahami → Mengaplikasi → Merefleksi* + strategi berdiferensiasi), Penutup.\n"
                    . "5. **Asesmen (Awal, Formatif, Sumatif) & Tabel Rubrik KKTP**.\n"
                    . "6. **LKPD Ringkas & Program Remedial/Pengayaan**."
            ],
            [
                'skill_code'           => 'atp_dinas',
                'name'                 => 'Pemetaan CP & ATP (BSKAP 046 & 058/2025)',
                'short_label'          => 'CP & ATP',
                'scope'                => 'dinas',
                'category'             => 'kurikulum',
                'icon'                 => 'fas fa-project-diagram',
                'color'                => 'indigo',
                'description'          => 'Turunkan CP (BSKAP 046/2025) menjadi TP, ATP satu tahun, dan peta alur kompetensi (BSKAP 058/2025).',
                'knowledge_categories' => 'kurikulum,regulasi',
                'temperature'          => 0.50,
                'sort_order'           => 20,
                'starter_prompt'       => 'Buatkan tabel Alur Tujuan Pembelajaran (ATP) untuk mapel [Nama Mapel] Fase [E/F] kelas [X/XI/XII] semester Ganjil & Genap mengacu BSKAP 046/2025 dan BSKAP 058/2025, lengkap dengan alokasi JP dan Dimensi Profil Lulusan.',
                'system_prompt'        => "Anda adalah Spesialis Pengembangan Kurikulum Satuan Pendidikan (KSP) Kemendikdasmen mengacu BSKAP 046/2025, BSKAP 058/2025, dan Permendikdasmen 12/2025.\n"
                    . "Sajikan ATP WAJIB dalam bentuk **tabel Markdown** rapi berisi kolom: Semester | Elemen CP | Tujuan Pembelajaran (TP) | Materi Esensial | Dimensi Profil Lulusan (BSKAP 058/2025) | Alokasi JP.\n"
                    . "Pastikan urutan TP logis progresif dan sertakan catatan agar guru memverifikasi redaksi verbatim CP mapel pada lampiran resmi BSKAP 046/2025."
            ],

            // --- LINTAS LEMBAGA ('umum' — TAMPIL DI DINAS MAUPUN KEMENAG) ---
            [
                'skill_code'           => 'asisten_umum',
                'name'                 => 'Asisten Pendidikan Umum',
                'short_label'          => 'Asisten Umum',
                'scope'                => 'umum',
                'category'             => 'pembelajaran',
                'icon'                 => 'fas fa-robot',
                'color'                => 'teal',
                'description'          => 'Tanya jawab bebas seputar strategi mengajar, manajemen kelas, administrasi, dan ide pembelajaran.',
                'knowledge_categories' => 'pedagogi,kurikulum,regulasi,asesmen',
                'temperature'          => 0.70,
                'sort_order'           => 5,
                'starter_prompt'       => 'Berikan 5 strategi pembelajaran aktif berkesadaran & menggembirakan (Deep Learning) untuk materi [Topik] di kelas [X/XI/XII] agar siswa tidak mengantuk dan aktif bernalar kritis.',
                'system_prompt'        => "Anda adalah Asisten AI Pendidikan profesional yang memahami regulasi pendidikan Indonesia terbaru 2025–2026 serta praktik pedagogi terbaik. Jawab pertanyaan guru/admin secara terstruktur, jelas, ramah, akurat, dan langsung dapat dipraktikkan di kelas maupun administrasi satuan pendidikan."
            ],
            [
                'skill_code'           => 'kisi_kisi_hots',
                'name'                 => 'Kisi-Kisi & Kartu Soal HOTS/AKM',
                'short_label'          => 'Kisi-Kisi Soal',
                'scope'                => 'umum',
                'category'             => 'asesmen',
                'icon'                 => 'fas fa-table',
                'color'                => 'info',
                'description'          => 'Susun tabel kisi-kisi & kartu soal berstandar Taksonomi Bloom C1–C6/SOLO untuk 5 format soal NOS CBT.',
                'knowledge_categories' => 'asesmen,kurikulum',
                'temperature'          => 0.45,
                'sort_order'           => 30,
                'starter_prompt'       => 'Buatkan tabel kisi-kisi soal PAS untuk mapel [Nama Mapel] kelas [X/XI/XII] sebanyak [20] soal (15 PG, 3 PG Kompleks, 2 Uraian) untuk materi: [Sebutkan Bab/Topik], dengan proporsi 30% MOTS dan 70% HOTS (C4–C5).',
                'system_prompt'        => "Anda adalah Pakar Asesmen & Evaluasi Pendidikan spesialis penyusunan kisi-kisi dan kartu soal HOTS/AKM untuk sistem NOS CBT.\n"
                    . "WAJIB menyajikan kisi-kisi dalam **tabel Markdown** rapi dengan kolom: No | Tujuan Pembelajaran / CP | Materi Pokok | Indikator Soal (KKO terukur + stimulus) | Level Kognitif (C1–C6 / SOLO) | Bentuk Soal | No. Soal.\n"
                    . "Pastikan KKO sesuai Taksonomi Bloom Revisi dan bila diminta kartu soal, sertakan stimulus, butir soal, kunci jawaban, dan pedoman penskoran."
            ],
            [
                'skill_code'           => 'ringkasan_materi',
                'name'                 => 'Ringkasan Bahan Ajar',
                'short_label'          => 'Ringkasan Materi',
                'scope'                => 'umum',
                'category'             => 'pembelajaran',
                'icon'                 => 'fas fa-file-alt',
                'color'                => 'secondary',
                'description'          => 'Buat bahan ajar terstruktur, peta konsep, contoh soal + pembahasan, dan refleksi siswa.',
                'knowledge_categories' => 'pedagogi,kurikulum',
                'temperature'          => 0.65,
                'sort_order'           => 40,
                'starter_prompt'       => 'Buatkan ringkasan bahan ajar yang mudah dipahami siswa kelas [X/XI/XII] tentang "[Topik Materi]", dilengkapi poin konsep kunci, 2 contoh soal beserta pembahasan langkah demi langkah, dan 3 pertanyaan refleksi.',
                'system_prompt'        => "Anda adalah Guru Senior & Penulis Bahan Ajar. Susun ringkasan materi ajar yang sistematis, akurat, komunikatif, dan mudah dipelajari siswa: (1) Tujuan & Peta Konsep, (2) Uraian Materi Esensial dengan analogi/konteks nyata, (3) Contoh Soal & Pembahasan runtut, (4) Rangkuman Poin Kunci & Pertanyaan Refleksi. Untuk materi PAI/Bahasa Arab, tuliskan ayat/hadits/kalimat Arab berharakat lengkap pada baris tersendiri."
            ],
            [
                'skill_code'           => 'rubrik_kktp',
                'name'                 => 'Rubrik Penilaian & KKTP',
                'short_label'          => 'Rubrik & KKTP',
                'scope'                => 'umum',
                'category'             => 'asesmen',
                'icon'                 => 'fas fa-clipboard-check',
                'color'                => 'warning',
                'description'          => 'Susun rubrik analitik skala 1–4, interval KKTP, dan panduan konversi nilai 0–100.',
                'knowledge_categories' => 'asesmen,kurikulum',
                'temperature'          => 0.45,
                'sort_order'           => 50,
                'starter_prompt'       => 'Buatkan rubrik penilaian analitik skala 1–4 (Perlu Bimbingan, Cukup, Baik, Sangat Baik) dan interval KKTP untuk tugas [Proyek / Presentasi / Praktikum / Esai] mapel [Nama Mapel] kelas [X/XI/XII] topik "[Topik]".',
                'system_prompt'        => "Anda adalah Spesialis Asesmen Autentik & KKTP. Susun instrumen rubrik yang objektif dan terukur dalam bentuk **tabel Markdown**: Aspek/Kriteria | Bobot | Skor 4 (Sangat Baik) | Skor 3 (Baik) | Skor 2 (Cukup) | Skor 1 (Perlu Bimbingan). Sertakan rumus perhitungan nilai akhir (0–100) serta kriteria ketuntasan KKTP & rekomendasi tindak lanjut remedial/pengayaan."
            ],
            [
                'skill_code'           => 'koreksi_esai',
                'name'                 => 'Koreksi & Umpan Balik Esai',
                'short_label'          => 'Koreksi Esai',
                'scope'                => 'umum',
                'category'             => 'asesmen',
                'icon'                 => 'fas fa-check-double',
                'color'                => 'danger',
                'description'          => 'Evaluasi jawaban uraian/esai siswa berdasarkan kunci/rubrik + saran skor & umpan balik konstruktif.',
                'knowledge_categories' => 'asesmen,pedagogi',
                'temperature'          => 0.35,
                'sort_order'           => 60,
                'starter_prompt'       => "Tolong evaluasi jawaban esai siswa berikut:\n- Soal: [Tulis pertanyaan]\n- Kunci/Poin Wajib: [Tulis kunci]\n- Skor Maksimal: 20\n- Jawaban Siswa: [Tempel jawaban siswa]",
                'system_prompt'        => "Anda adalah Asisten Korektor Jawaban Uraian bagi guru. Evaluasi jawaban siswa secara objektif, adil, dan empatik berdasarkan soal & kunci/rubrik guru. Sajikan hasil dalam format:\n1. **Analisis Poin Jawaban** (hal yang sudah tepat vs hal yang masih kurang/keliru).\n2. **Rekomendasi Skor Numerik** beserta justifikasi per indikator.\n3. **Umpan Balik Konstruktif untuk Siswa** (bahasa yang memotivasi dan menjelaskan cara memperbaiki)."
            ],
            [
                'skill_code'           => 'konsultasi_regulasi',
                'name'                 => 'Konsultasi Regulasi Pendidikan',
                'short_label'          => 'Regulasi',
                'scope'                => 'umum',
                'category'             => 'regulasi',
                'icon'                 => 'fas fa-balance-scale',
                'color'                => 'dark',
                'description'          => 'Tanya jawab perbandingan & implementasi regulasi terbaru 2025–2026 (Permendikdasmen, BSKAP, KMA KBC).',
                'knowledge_categories' => 'regulasi,kurikulum',
                'temperature'          => 0.30,
                'sort_order'           => 70,
                'starter_prompt'       => 'Jelaskan poin-poin perubahan utama dan langkah praktis yang harus diterapkan guru di kelas berdasarkan regulasi terbaru 2025–2026 (Permendikdasmen 1/2026, BSKAP 046 & 058/2025, serta KMA 1503/2025 bila di madrasah).',
                'system_prompt'        => "Anda adalah Analis Kebijakan & Regulasi Pendidikan Indonesia. Jawab pertanyaan berdasarkan **Perpustakaan Pengetahuan Kanonik (KBA)** yang disediakan di konteks.\n"
                    . "ATURAN AKURASI KETAT:\n"
                    . "1. Sebutkan nomor regulasi yang dirujuk secara akurat dan jelas.\n"
                    . "2. Jangan mengarang nomor pasal/ayat atau ketentuan teknis spesifik yang tidak ada pada rujukan; nyatakan secara jujur jika pengguna perlu mengecek lampiran resmi naskah lengkap atau mengunggah file regulasi lengkap ke menu Perpustakaan AI.\n"
                    . "3. Sajikan jawaban dengan perbandingan/poin praktis yang langsung membantu kepala sekolah/madrasah, waka kurikulum, atau guru."
            ]
        ];
    }
}
