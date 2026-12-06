<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Knowledge_pack_loader
 * Lightweight read-only loader for the canonical Google Drive knowledge pack stored in
 * application/data/knowledge_pack/ (Regulasi, CP-TP-ATP, Modul Ajar, Prompt Sistem).
 */
class Knowledge_pack_loader
{
    private $baseDir;
    private $cache = [];

    public function __construct()
    {
        $this->baseDir = rtrim(APPPATH, DIRECTORY_SEPARATOR) . '/data/knowledge_pack';
    }

    public function manifest(): array
    {
        return $this->loadJson('PACK_MANIFEST.json');
    }

    /** Bloom's Taxonomy operational verbs (C1–C6) from 02-cp-tp-atp/kko_bloom.json */
    public function kkoBloom(): array
    {
        return $this->loadJson('02-cp-tp-atp/kko_bloom.json');
    }

    /** Panca Cinta methodology (KBC / KMA 1503) from 04-prompt-sistem/metodologi_panca_cinta.json */
    public function pancaCinta(): array
    {
        return $this->loadJson('04-prompt-sistem/metodologi_panca_cinta.json');
    }

    /** Master CP RAG database (v2.1) from 02-cp-tp-atp/cp-rag-database-v2.1.json */
    public function cpRagDatabase(): array
    {
        return $this->loadJson('02-cp-tp-atp/cp-rag-database-v2.1.json');
    }

    /** Master System Prompt V7 (KMA 1503 + Deep Learning 3B + 8DPL) */
    public function masterPromptV7(): string
    {
        return $this->loadText('04-prompt-sistem/Master_Prompt_V7.md');
    }

    /** Load any text/markdown/yaml file from the pack by relative path (path-traversal safe). */
    public function loadText(string $relativePath): string
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (isset($this->cache[$clean])) return (string)$this->cache[$clean];
        $full = $this->baseDir . '/' . $clean;
        if (!is_file($full) || !is_readable($full)) return '';
        return $this->cache[$clean] = (string)file_get_contents($full);
    }

    /** Load any JSON file from the pack by relative path. */
    public function loadJson(string $relativePath): array
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (isset($this->cache['json:' . $clean])) return $this->cache['json:' . $clean];
        $raw = $this->loadText($clean);
        if ($raw === '') return [];
        $decoded = json_decode($raw, true);
        return $this->cache['json:' . $clean] = is_array($decoded) ? $decoded : [];
    }
}
