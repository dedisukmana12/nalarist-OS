<?php
/**
 * Idempotent CLI importer for application/data/knowledge_pack/ into a tenant DB's
 * ai_knowledge_docs, ai_knowledge_chunks (FULLTEXT RAG), and ai_skills tables.
 *
 * Usage:
 *   php scripts/import_knowledge_pack.php --db=nos_t_demo            # dry-run
 *   php scripts/import_knowledge_pack.php --db=nos_t_demo --apply    # ingest docs, chunks & skills
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$opts = getopt('', ['db:', 'apply']);
$db = $opts['db'] ?? '';
$apply = isset($opts['apply']);
if (!preg_match('/^(nos_t_[a-z0-9_]+|nos_staging)$/', $db)) {
    fwrite(STDERR, "Required: --db=nos_t_<kode> or --db=nos_staging\n");
    exit(2);
}

$root = dirname(__DIR__);
$packDir = $root . '/application/data/knowledge_pack';
$manifestPath = $packDir . '/PACK_MANIFEST.json';
if (!is_file($manifestPath)) {
    fwrite(STDERR, "PACK_MANIFEST.json not found in $packDir\n");
    exit(1);
}
$manifest = json_decode((string)file_get_contents($manifestPath), true);
$files = $manifest['files'] ?? [];

function inferScope(string $folder, string $name): string
{
    $low = strtolower($name);
    if (preg_match('/kma|pendis|6077|kbc|madrasah|panca_cinta|pai_bp/', $low)) return 'kemenag';
    if (preg_match('/dinas_pendidikan/', $low)) return 'dinas';
    return 'umum';
}

function inferCategory(string $folder): string
{
    return [
        '01-regulasi'      => 'regulasi',
        '02-cp-tp-atp'     => 'kurikulum',
        '03-modul-ajar'    => 'pedagogi',
        '04-prompt-sistem' => 'prompt_sistem',
    ][$folder] ?? 'regulasi';
}

function chunkText(string $text, string $title, int $maxLen = 1800): array
{
    $text = trim(str_replace("\r\n", "\n", $text));
    if ($text === '') return [];
    $parts = preg_split('/\n{2,}/', $text) ?: [$text];
    $chunks = [];
    $buf = '';
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        if (strlen($buf) + strlen($p) + 2 > $maxLen && $buf !== '') {
            $chunks[] = $buf;
            $buf = '';
        }
        if (mb_strlen($p, 'UTF-8') > $maxLen) {
            foreach (mb_str_split($p, $maxLen, 'UTF-8') as $slice) $chunks[] = $slice;
        } else {
            $buf = $buf === '' ? $p : ($buf . "\n\n" . $p);
        }
    }
    if ($buf !== '') $chunks[] = $buf;
    return $chunks;
}

$mode = $apply ? 'APPLY' : 'DRY-RUN';
echo "[$mode] Import knowledge pack (" . count($files) . " files) -> $db\n";

$pdo = null;
if ($apply) {
    $env = [];
    foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if ($line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\"'");
    }
    $pdo = new PDO(
        'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=' . $db . ';charset=utf8mb4',
        $env['NOS_DB_USER'] ?? 'nos_app',
        $env['NOS_DB_PASS'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    // Ensure tables exist (matching Aiknowledge_model::ensureTables)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_knowledge_docs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `doc_code` VARCHAR(80) NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `scope` ENUM('umum','dinas','kemenag') NOT NULL DEFAULT 'umum',
        `category` VARCHAR(60) NOT NULL DEFAULT 'regulasi',
        `format` VARCHAR(20) NOT NULL DEFAULT 'md',
        `tags` VARCHAR(500) NOT NULL DEFAULT '',
        `metadata_json` TEXT DEFAULT NULL,
        `content` LONGTEXT NOT NULL,
        `priority` TINYINT UNSIGNED NOT NULL DEFAULT 5,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `is_builtin` TINYINT(1) NOT NULL DEFAULT 0,
        `created_by` INT UNSIGNED DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_aika_doc_code` (`doc_code`),
        KEY `idx_aika_scope_cat_active` (`scope`, `category`, `is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_knowledge_chunks` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `doc_id` INT UNSIGNED NOT NULL,
        `chunk_index` INT UNSIGNED NOT NULL DEFAULT 0,
        `chunk_title` VARCHAR(255) NOT NULL DEFAULT '',
        `keywords` VARCHAR(500) NOT NULL DEFAULT '',
        `content` MEDIUMTEXT NOT NULL,
        `char_count` INT UNSIGNED NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_aikc_doc_idx` (`doc_id`, `chunk_index`),
        FULLTEXT KEY `ft_aikc_search` (`chunk_title`, `keywords`, `content`),
        CONSTRAINT `fk_aikc_doc` FOREIGN KEY (`doc_id`) REFERENCES `ai_knowledge_docs` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_skills` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `skill_code` VARCHAR(60) NOT NULL,
        `name` VARCHAR(120) NOT NULL,
        `short_label` VARCHAR(50) NOT NULL,
        `scope` ENUM('umum','dinas','kemenag') NOT NULL DEFAULT 'umum',
        `category` VARCHAR(60) NOT NULL DEFAULT 'pembelajaran',
        `icon` VARCHAR(60) NOT NULL DEFAULT 'fas fa-robot',
        `color` VARCHAR(30) NOT NULL DEFAULT 'teal',
        `description` VARCHAR(400) NOT NULL DEFAULT '',
        `system_prompt` MEDIUMTEXT NOT NULL,
        `starter_prompt` TEXT NOT NULL,
        `knowledge_categories` VARCHAR(255) NOT NULL DEFAULT 'regulasi,kurikulum,pedagogi,asesmen',
        `temperature` DECIMAL(3,2) NOT NULL DEFAULT 0.65,
        `sort_order` INT NOT NULL DEFAULT 50,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `is_builtin` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_aisk_code` (`skill_code`),
        KEY `idx_aisk_scope_active` (`scope`, `is_active`, `sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

$docCount = 0;
$chunkTotal = 0;

foreach ($files as $entry) {
    $folder = $entry['folder'];
    $file = $entry['file'];
    $full = "$packDir/$folder/$file";
    if (!is_file($full)) continue;
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', pathinfo($file, PATHINFO_FILENAME)));
    $docCode = substr('pack_' . substr($folder, 0, 2) . '_' . trim($slug, '_'), 0, 80);
    $title = str_replace('_', ' ', pathinfo($file, PATHINFO_FILENAME));
    $scope = inferScope($folder, $file);
    $cat = inferCategory($folder);
    $tags = implode(',', array_unique(array_filter([$folder, $scope, $cat, $ext])));
    $content = (string)file_get_contents($full);
    $chunks = chunkText($content, $title);
    $docCount++;
    $chunkTotal += count($chunks);

    if (!$apply) continue;

    $stmt = $pdo->prepare('SELECT id FROM ai_knowledge_docs WHERE doc_code = ?');
    $stmt->execute([$docCode]);
    $existingId = $stmt->fetchColumn();
    $meta = json_encode(['source' => 'gdrive_knowledge_pack', 'folder' => $folder, 'file' => $file, 'drive_id' => $entry['drive_id'] ?? null], JSON_UNESCAPED_UNICODE);

    if ($existingId) {
        $pdo->prepare('UPDATE ai_knowledge_docs SET title=?, scope=?, category=?, format=?, tags=?, metadata_json=?, content=?, is_active=1, is_builtin=1 WHERE id=?')
            ->execute([$title, $scope, $cat, $ext, $tags, $meta, $content, $existingId]);
        $docId = (int)$existingId;
        $pdo->prepare('DELETE FROM ai_knowledge_chunks WHERE doc_id = ?')->execute([$docId]);
    } else {
        $pdo->prepare('INSERT INTO ai_knowledge_docs (doc_code, title, scope, category, format, tags, metadata_json, content, priority, is_active, is_builtin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 8, 1, 1)')
            ->execute([$docCode, $title, $scope, $cat, $ext, $tags, $meta, $content]);
        $docId = (int)$pdo->lastInsertId();
    }

    $insChunk = $pdo->prepare('INSERT INTO ai_knowledge_chunks (doc_id, chunk_index, chunk_title, keywords, content, char_count) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($chunks as $idx => $c) {
        $insChunk->execute([$docId, $idx, $title . ' #' . ($idx + 1), $tags, $c, strlen($c)]);
    }
}

// Seed 6 Canonical Curriculum Engine Skills from 04-prompt-sistem
$skillSpecs = [
    ['engine_01_cp', 'Engine 01: Ekstraksi & Analisis CP', 'Ekstraksi CP', 'umum', 'kurikulum', '04-prompt-sistem/00_prompt_ekstraksi_CP.md', 'Analisis CP untuk mata pelajaran dan fase berikut sesuai KepKa BSKAP 046/2025:', 11],
    ['engine_02_tp', 'Engine 02: Perumusan TP (KKO Bloom & 8DPL)', 'Perumusan TP', 'umum', 'kurikulum', '04-prompt-sistem/02_prompt_perumusan_TP.md', 'Rumuskan Tujuan Pembelajaran (TP) terukur dengan KKO Bloom & 8DPL dari CP berikut:', 12],
    ['engine_03_atp', 'Engine 03: Penyusunan ATP Holistik', 'Susun ATP', 'umum', 'kurikulum', '04-prompt-sistem/03_prompt_perumusan_ATP.md', 'Susun Alur Tujuan Pembelajaran (ATP) per semester beserta alokasi JP:', 13],
    ['engine_04_modul_kbc', 'Engine 04: Modul Ajar Mendalam & KBC (V7)', 'Modul Ajar V7', 'kemenag', 'pembelajaran', '04-prompt-sistem/Master_Prompt_V7.md', 'Susun Modul Ajar Mendalam (3B + 8DPL + Panca Cinta KMA 1503/2025) untuk topik berikut:', 14],
    ['engine_05_kisi_kisi', 'Engine 05: Generator Kisi-Kisi Asesmen', 'Kisi-Kisi', 'umum', 'asesmen', '04-prompt-sistem/05_gen_kisi-kisi.md', 'Susun kisi-kisi asesmen lengkap beserta level kognitif & indikator soal untuk TP berikut:', 15],
    ['engine_06_soal', 'Engine 06: Generator Bank Soal & Rubrik', 'Bank Soal', 'umum', 'asesmen', '04-prompt-sistem/06_gen_soal.md', 'Buat paket soal HOTS + kunci jawaban + rubrik penskoran berdasarkan kisi-kisi berikut:', 16],
];

$skillsSeeded = 0;
foreach ($skillSpecs as [$code, $name, $short, $scope, $cat, $relFile, $starter, $order]) {
    $promptPath = $packDir . '/' . $relFile;
    if (!is_file($promptPath)) continue;
    $sysPrompt = (string)file_get_contents($promptPath);
    $skillsSeeded++;
    if (!$apply) continue;
    $pdo->prepare('INSERT INTO ai_skills (skill_code, name, short_label, scope, category, description, system_prompt, starter_prompt, knowledge_categories, temperature, sort_order, is_active, is_builtin)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0.55, ?, 1, 1)
        ON DUPLICATE KEY UPDATE name=VALUES(name), short_label=VALUES(short_label), scope=VALUES(scope), category=VALUES(category), system_prompt=VALUES(system_prompt), starter_prompt=VALUES(starter_prompt), is_active=1')
        ->execute([$code, $name, $short, $scope, $cat, $name . ' (Canonical Pack 2025/2026)', $sysPrompt, $starter, 'regulasi,kurikulum,pedagogi,prompt_sistem', $order]);
}

// Seed master_mapel (when missing) & kurikulum_cp_bank from 02-cp-tp-atp/cp-rag-database-v2.1.json
// Every CP row is guaranteed to be bound to a real master_mapel.id_mapel (ZERO id_mapel = 0 orphans).
$cpSeeded = 0;
$mapelsCreated = 0;
$cpRagPath = $packDir . '/02-cp-tp-atp/cp-rag-database-v2.1.json';
if (is_file($cpRagPath) && $apply) {
    $hasCpTbl = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'kurikulum_cp_bank'")->fetchColumn() === 1;
    if ($hasCpTbl) {
        $mapels = $pdo->query('SELECT id_mapel, kode, nama_mapel FROM master_mapel')->fetchAll(PDO::FETCH_ASSOC);
        $nextUrutan = (int)$pdo->query('SELECT COALESCE(MAX(urutan), 0) FROM master_mapel')->fetchColumn() + 1;
        $insMapel = $pdo->prepare("INSERT INTO master_mapel (nama_mapel, kode, kelompok, bobot_p, bobot_k, jenjang, urutan, status, deletable, urutan_tampil) VALUES (?, ?, 'A', 0, 0, 0, ?, 1, 1, ?)");

        $resolveOrCreateMapel = static function (string $subName) use (&$mapels, &$nextUrutan, &$mapelsCreated, $insMapel, $pdo): int {
            $cleanName = trim(mb_substr(preg_replace('/\s*\([^)]*\)/', '', $subName), 0, 50, 'UTF-8'));
            $lowClean = strtolower($cleanName);
            $lowFull = strtolower($subName);
            foreach ($mapels as $m) {
                $mn = strtolower(trim((string)$m['nama_mapel']));
                if ($mn !== '' && ($mn === $lowClean || $mn === $lowFull || strpos($lowClean, $mn) !== false || strpos($mn, $lowClean) !== false)) {
                    return (int)$m['id_mapel'];
                }
            }
            $words = preg_split('/\s+/', strtoupper(preg_replace('/[^A-Za-z0-9\s]/', '', $cleanName))) ?: ['MPL'];
            $kode = substr(implode('', array_map(static fn($w) => substr($w, 0, 3), array_slice($words, 0, 3))), 0, 12);
            if ($kode === '') $kode = 'MPL' . $nextUrutan;
            $insMapel->execute([$cleanName, $kode, $nextUrutan, $nextUrutan]);
            $newId = (int)$pdo->lastInsertId();
            $mapels[] = ['id_mapel' => $newId, 'kode' => $kode, 'nama_mapel' => $cleanName];
            $nextUrutan++;
            $mapelsCreated++;
            return $newId;
        };

        $cpData = json_decode((string)file_get_contents($cpRagPath), true);
        $selCp = $pdo->prepare('SELECT id FROM kurikulum_cp_bank WHERE kode_cp = ?');
        $insCp = $pdo->prepare('INSERT INTO kurikulum_cp_bank (sumber_regulasi, id_mapel, fase, kode_cp, elemen, narasi_cp, insersi_kbc, aktif, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW())');
        $updCp = $pdo->prepare('UPDATE kurikulum_cp_bank SET id_mapel=?, elemen=?, narasi_cp=?, updated_at=NOW() WHERE id=?');
        foreach (($cpData['phases'] ?? []) as $phaseKey => $phaseObj) {
            if (!preg_match('/^Fase_([A-F])$/', (string)$phaseKey, $m)) continue;
            $fase = $m[1];
            foreach (($phaseObj['subjects'] ?? []) as $sIdx => $sub) {
                $subName = trim((string)($sub['subject_name'] ?? ''));
                if ($subName === '') continue;
                $mapelId = $resolveOrCreateMapel($subName);
                $sumber = stripos($subName, 'Agama Islam') !== false ? 'PENDIS_9941_2025' : 'BSKAP_046_2025';
                foreach (($sub['elements'] ?? []) as $eIdx => $el) {
                    $elName = trim((string)($el['element_name'] ?? 'Umum'));
                    $text = trim((string)($el['text'] ?? ''));
                    if ($text === '') continue;
                    $kode = sprintf('CP-%s-%02d-%02d', $fase, $sIdx + 1, $eIdx + 1);
                    $elemenLabel = mb_substr($elName, 0, 150, 'UTF-8');
                    $selCp->execute([$kode]);
                    $existId = $selCp->fetchColumn();
                    if ($existId) {
                        $updCp->execute([$mapelId, $elemenLabel, $text, $existId]);
                    } else {
                        $insCp->execute([$sumber, $mapelId, $fase, $kode, $elemenLabel, $text, '']);
                    }
                    $cpSeeded++;
                }
            }
        }
    }
}

echo "Summary: $docCount docs ($chunkTotal chunks), $skillsSeeded engine skills, $mapelsCreated mapels created, $cpSeeded Bank CP rows " . ($apply ? "imported into $db.\n" : "ready (add --apply to execute).\n");
