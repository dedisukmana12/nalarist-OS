<?php
/**
 * Pure CLI unit tests for Rdm_template_writer (NOS-P1-14)
 *
 * Run: php tests/test_rdm_template_writer.php
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');

require_once APPPATH . 'libraries/Rdm_template_writer.php';

$pass = 0;
$fail = 0;
$check = static function (string $name, bool $ok) use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "  PASS  $name\n";
    } else {
        $fail++;
        echo "  FAIL  $name\n";
    }
};

$writer = new Rdm_template_writer();

// 1. Missing template throws RuntimeException
$missingThrew = false;
try {
    $writer->fill('/tmp/nonexistent_rdm_template_' . uniqid('', true) . '.xlsx', [], []);
} catch (RuntimeException $e) {
    $missingThrew = strpos($e->getMessage(), 'Template RDM tidak ditemukan') !== false;
}
$check('missing template throws RuntimeException', $missingThrew);

// 2. Build synthetic minimal .xlsx ZipArchive fixture
$tmpTemplate = tempnam(sys_get_temp_dir(), 'nos_rdm_tpl_');
$tmpOut = tempnam(sys_get_temp_dir(), 'nos_rdm_out_');

try {
    $sheetXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <dimension ref="A1:F7"/>
  <sheetData>
    <row r="2"><c r="B2" t="inlineStr"><is><t>OLD_MAPEL</t></is></c><c r="E2"/></row>
    <row r="3"><c r="B3"/></row>
    <row r="7"><c r="A7"/><c r="B7"/><c r="C7"/><c r="D7"/><c r="E7"/></row>
  </sheetData>
</worksheet>
XML;

    $zip = new ZipArchive();
    $opened = $zip->open($tmpTemplate, ZipArchive::OVERWRITE | ZipArchive::CREATE);
    $check('synthetic xlsx fixture created', $opened === true);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>');
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();

    $bytes = $writer->fill(
        $tmpTemplate,
        [
            'B2' => 'Matematika',
            'E2' => 'VII-A',
            'B3' => ' 2026/2027 ',
        ],
        [
            [
                'A' => ['v' => 1, 't' => 'n'],
                'B' => ['v' => '0012345678', 't' => 's'],
                'C' => ['v' => 'Budi Santoso', 't' => 's'],
                'D' => ['v' => 88.5, 't' => 'n'],
            ],
            [
                'A' => ['v' => 2, 't' => 'n'],
                'B' => ['v' => '0098765432', 't' => 's'],
                'C' => ['v' => 'Siti Aminah', 't' => 's'],
                'D' => ['v' => 92, 't' => 'n'],
                'E' => ['v' => '', 't' => 's'],
            ],
        ],
        7
    );

    $check('fill() returns non-empty ZIP bytes', strlen($bytes) > 50 && substr($bytes, 0, 2) === 'PK');
    file_put_contents($tmpOut, $bytes);

    $outZip = new ZipArchive();
    $check('output xlsx opens cleanly as ZipArchive', $outZip->open($tmpOut) === true);
    $outXml = $outZip->getFromName('xl/worksheets/sheet1.xml');
    $outZip->close();
    $check('output xlsx contains xl/worksheets/sheet1.xml', is_string($outXml) && $outXml !== '');

    $dom = new DOMDocument();
    $dom->loadXML((string)$outXml);
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

    $cellText = static function (string $coord) use ($xpath): string {
        $v = $xpath->query("//m:c[@r='{$coord}']/m:v")->item(0);
        if ($v) return $v->textContent;
        $t = $xpath->query("//m:c[@r='{$coord}']/m:is/m:t")->item(0);
        return $t ? $t->textContent : '';
    };

    $check('header B2 populated with inlineStr', $cellText('B2') === 'Matematika');
    $check('header E2 populated with inlineStr', $cellText('E2') === 'VII-A');
    $b3Node = $xpath->query("//m:c[@r='B3']/m:is/m:t")->item(0);
    $check('header B3 preserves leading/trailing whitespace', $b3Node instanceof DOMElement && $b3Node->textContent === ' 2026/2027 ' && $b3Node->getAttribute('xml:space') === 'preserve');

    $check('row 7 numeric A7=1', $cellText('A7') === '1');
    $check('row 7 string NISN B7 preserves leading zero', $cellText('B7') === '0012345678' && $xpath->query("//m:c[@r='B7']")->item(0)->getAttribute('t') === 'inlineStr');
    $check('row 7 string C7=Budi Santoso', $cellText('C7') === 'Budi Santoso');
    $check('row 7 float D7=88.5', $cellText('D7') === '88.5');

    $check('row 8 cloned dynamically and populated C8=Siti Aminah', $cellText('C8') === 'Siti Aminah');
    $check('row 8 numeric D8=92', $cellText('D8') === '92');
    $e8Node = $xpath->query("//m:c[@r='E8']")->item(0);
    $check('row 8 empty E8 removes t attribute and children', $e8Node instanceof DOMElement && !$e8Node->hasAttribute('t') && $e8Node->childNodes->length === 0);

    $dimNode = $xpath->query('//m:dimension')->item(0);
    $check('worksheet dimension updated to A1:F8', $dimNode instanceof DOMElement && $dimNode->getAttribute('ref') === 'A1:F8');
} finally {
    @unlink($tmpTemplate);
    @unlink($tmpOut);
}

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
