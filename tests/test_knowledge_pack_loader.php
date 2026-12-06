<?php
/**
 * Unit test for Knowledge_pack_loader (verifies Drive pack integrity & path-traversal safety).
 * Run: php tests/test_knowledge_pack_loader.php
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
require APPPATH . 'libraries/Knowledge_pack_loader.php';

$loader = new Knowledge_pack_loader();
$pass = 0; $fail = 0;
function check(string $name, bool $cond): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  PASS  $name\n"; } else { $fail++; echo "  FAIL  $name\n"; }
}

$manifest = $loader->manifest();
check('manifest loaded with 55 files', count($manifest['files'] ?? []) === 55);
check('kko_bloom.json loads non-empty array', !empty($loader->kkoBloom()));
check('metodologi_panca_cinta.json loads non-empty array', !empty($loader->pancaCinta()));
check('cp-rag-database-v2.1.json loads non-empty array', !empty($loader->cpRagDatabase()));
check('Master_Prompt_V7.md loads non-empty prompt', strpos($loader->masterPromptV7(), 'KMA NOMOR 1503') !== false);
check('path traversal blocked (returns empty string)', $loader->loadText('../../.env') === '');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
