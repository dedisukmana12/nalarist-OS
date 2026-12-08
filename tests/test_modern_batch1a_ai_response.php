<?php
/**
 * AI Advisor BK response compatibility regression.
 * Run: php tests/test_modern_batch1a_ai_response.php
 */
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
class CI_Controller {}
require_once dirname(__DIR__) . '/application/controllers/Api_v1.php';

class Batch1AApiProbe extends Api_v1
{
    public function __construct() {}
    public static function reply(array $response): string
    {
        return self::extractAiAdvisorReply($response);
    }
}

$fails = 0;
$check = static function (string $name, bool $ok) use (&$fails): void {
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . "\n";
    if (!$ok) $fails++;
};

$check('MantaAiClient reply shape is accepted', Batch1AApiProbe::reply(['reply' => '  rekomendasi BK  ']) === 'rekomendasi BK');
$check('Provider content shape is accepted', Batch1AApiProbe::reply(['content' => '  jawaban provider  ']) === 'jawaban provider');
$check('Empty provider response remains empty', Batch1AApiProbe::reply([]) === '');
echo $fails === 0 ? "\n== AI ADVISOR RESPONSE REGRESSION PASSED ==\n" : "\n== AI ADVISOR RESPONSE REGRESSION FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
