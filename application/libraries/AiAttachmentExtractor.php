<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AiAttachmentExtractor
 * Ekstraktor konten dokumen multi-format secara native PHP (tanpa dependency eksternal)
 * untuk lampiran Chat AI NOS: .docx, .xlsx, .pptx, .pdf, .csv, .txt, .md, .json, .yaml/.yml.
 */
class AiAttachmentExtractor
{
    private const MAX_FILE_BYTES = 10485760; // 10 MB

    private const ALLOWED_EXT = ['docx', 'xlsx', 'pptx', 'pdf', 'csv', 'txt', 'md', 'markdown', 'json', 'yaml', 'yml'];

    /**
     * Ekstrak teks dari array $_FILES['attachment']
     *
     * @throws Exception
     */
    public function extractFromUpload(array $file, int $maxChars = 24000): array
    {
        if (!isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Gagal mengunggah file lampiran (kode error: ' . (int)($file['error'] ?? -1) . ').');
        }

        $origName = basename((string)($file['name'] ?? 'lampiran'));
        $tmpPath  = (string)($file['tmp_name'] ?? '');
        $size     = (int)($file['size'] ?? 0);

        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new Exception('File sementara upload tidak ditemukan.');
        }
        if ($size <= 0) {
            throw new Exception('File lampiran kosong.');
        }
        if ($size > self::MAX_FILE_BYTES) {
            throw new Exception('Ukuran file melebihi batas maksimal 10 MB.');
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            throw new Exception('Format file .' . $ext . ' belum didukung. Gunakan .docx, .xlsx, .pptx, .pdf, .csv, .txt, .md, atau .json.');
        }

        return $this->extractFromPath($tmpPath, $origName, $ext, $size, $maxChars);
    }

    /**
     * Ekstrak teks langsung dari path file (memudahkan unit test CLI & integrasi)
     *
     * @throws Exception
     */
    public function extractFromPath(string $path, string $origName, ?string $ext = null, ?int $size = null, int $maxChars = 24000): array
    {
        if (!is_file($path)) {
            throw new Exception('File tidak ditemukan: ' . $origName);
        }
        $ext  = $ext ? strtolower($ext) : strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $size = $size ?? (int)filesize($path);

        switch ($ext) {
            case 'docx':
                $text = $this->extractDocx($path);
                break;
            case 'xlsx':
                $text = $this->extractXlsx($path);
                break;
            case 'pptx':
                $text = $this->extractPptx($path);
                break;
            case 'pdf':
                $text = $this->extractPdf($path);
                break;
            case 'csv':
                $text = $this->extractCsv($path);
                break;
            case 'json':
                $raw = (string)file_get_contents($path);
                $dec = json_decode($raw, true);
                $text = (json_last_error() === JSON_ERROR_NONE)
                    ? json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                    : $raw;
                break;
            default:
                $text = (string)file_get_contents($path);
                break;
        }

        $text = $this->normalizeText($text);
        if ($text === '') {
            throw new Exception('Tidak ditemukan teks yang dapat dibaca dari file "' . $origName . '" (jika PDF berupa hasil scan gambar, silakan gunakan PDF berbasis teks atau .docx).');
        }

        $truncated = false;
        if (mb_strlen($text) > $maxChars) {
            $text = mb_substr($text, 0, $maxChars) . "\n\n[... Konten dokumen dipotong pada " . number_format($maxChars) . " karakter agar sesuai batas konteks AI ...]";
            $truncated = true;
        }

        return [
            'filename'   => $origName,
            'ext'        => $ext,
            'size_bytes' => $size,
            'size_label' => $this->formatBytes($size),
            'char_count' => mb_strlen($text),
            'truncated'  => $truncated,
            'text'       => $text,
        ];
    }

    /**
     * Ekstrak .docx (paragraf + tabel dalam format Markdown rapi)
     */
    private function extractDocx(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new Exception('File .docx tidak valid atau rusak.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new Exception('Isi dokumen word/document.xml tidak ditemukan.');
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadXML($xml);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $lines = [];
        $body = $xpath->query('//w:body')->item(0);
        if (!$body) return '';

        foreach ($body->childNodes as $node) {
            if ($node->localName === 'p') {
                $tNodes = $xpath->query('.//w:t', $node);
                $pText = '';
                foreach ($tNodes as $t) {
                    $pText .= $t->nodeValue;
                }
                $pText = trim($pText);
                if ($pText !== '') {
                    $lines[] = $pText;
                }
            } elseif ($node->localName === 'tbl') {
                $rows = $xpath->query('.//w:tr', $node);
                $tblRows = [];
                foreach ($rows as $rIdx => $tr) {
                    $cells = $xpath->query('./w:tc', $tr);
                    $cVals = [];
                    foreach ($cells as $tc) {
                        $tNodes = $xpath->query('.//w:t', $tc);
                        $cTxt = '';
                        foreach ($tNodes as $t) $cTxt .= $t->nodeValue;
                        $cVals[] = trim(preg_replace('/\s+/', ' ', $cTxt));
                    }
                    if (!empty($cVals)) {
                        $tblRows[] = '| ' . implode(' | ', $cVals) . ' |';
                        if ($rIdx === 0) {
                            $tblRows[] = '| ' . implode(' | ', array_fill(0, count($cVals), '---')) . ' |';
                        }
                    }
                }
                if (!empty($tblRows)) {
                    $lines[] = "\n" . implode("\n", $tblRows) . "\n";
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Ekstrak .xlsx (seluruh sheet -> tabel Markdown/teks terstruktur)
     */
    private function extractXlsx(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new Exception('File .xlsx tidak valid atau rusak.');
        }

        // 1. Baca sharedStrings.xml bila ada
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } else {
                        $buf = '';
                        foreach ($si->r as $r) {
                            $buf .= (string)$r->t;
                        }
                        $sharedStrings[] = $buf;
                    }
                }
            }
        }

        // 2. Baca nama sheet dari workbook.xml
        $sheetNames = [];
        $wbXml = $zip->getFromName('xl/workbook.xml');
        if ($wbXml !== false) {
            $wb = @simplexml_load_string($wbXml);
            if ($wb && isset($wb->sheets->sheet)) {
                $idx = 1;
                foreach ($wb->sheets->sheet as $sh) {
                    $attrs = $sh->attributes();
                    $sheetNames[$idx++] = (string)($attrs['name'] ?? ("Sheet{$idx}"));
                }
            }
        }

        $output = [];
        for ($s = 1; $s <= 15; $s++) {
            $sheetXml = $zip->getFromName("xl/worksheets/sheet{$s}.xml");
            if ($sheetXml === false) break;

            $sx = @simplexml_load_string($sheetXml);
            if (!$sx || !isset($sx->sheetData->row)) continue;

            $sName = $sheetNames[$s] ?? "Sheet {$s}";
            $rowsOut = ["### Sheet: {$sName}"];
            $rowCount = 0;

            foreach ($sx->sheetData->row as $row) {
                $rowCount++;
                if ($rowCount > 250) {
                    $rowsOut[] = '[... baris selanjutnya dipotong ...]';
                    break;
                }
                $vals = [];
                foreach ($row->c as $c) {
                    $t = (string)($c['t'] ?? '');
                    $v = '';
                    if ($t === 's') {
                        $idx = (int)$c->v;
                        $v = $sharedStrings[$idx] ?? '';
                    } elseif ($t === 'inlineStr') {
                        $v = (string)($c->is->t ?? '');
                    } else {
                        $v = (string)($c->v ?? '');
                    }
                    $vals[] = trim(preg_replace('/\s+/', ' ', $v));
                }
                if (implode('', $vals) !== '') {
                    $rowsOut[] = '| ' . implode(' | ', $vals) . ' |';
                    if ($rowCount === 1) {
                        $rowsOut[] = '| ' . implode(' | ', array_fill(0, count($vals), '---')) . ' |';
                    }
                }
            }
            if (count($rowsOut) > 1) {
                $output[] = implode("\n", $rowsOut);
            }
        }

        $zip->close();
        return implode("\n\n", $output);
    }

    /**
     * Ekstrak .pptx (slide demi slide)
     */
    private function extractPptx(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new Exception('File .pptx tidak valid atau rusak.');
        }

        $slides = [];
        for ($i = 1; $i <= 100; $i++) {
            $xml = $zip->getFromName("ppt/slides/slide{$i}.xml");
            if ($xml === false) break;

            $dom = new DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadXML($xml);
            libxml_clear_errors();

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $tNodes = $xpath->query('//a:t');
            $buf = [];
            foreach ($tNodes as $t) {
                $txt = trim($t->nodeValue);
                if ($txt !== '') $buf[] = $txt;
            }
            if (!empty($buf)) {
                $slides[] = "### Slide {$i}\n" . implode("\n", $buf);
            }
        }
        $zip->close();
        return implode("\n\n", $slides);
    }

    /**
     * Ekstrak .csv menjadi tabel Markdown
     */
    private function extractCsv(string $path): string
    {
        $fh = fopen($path, 'r');
        if (!$fh) return '';
        $lines = [];
        $rowIdx = 0;
        while (($row = fgetcsv($fh)) !== false && $rowIdx < 250) {
            $rowIdx++;
            $clean = array_map(function ($v) {
                return trim(preg_replace('/\s+/', ' ', (string)$v));
            }, $row);
            if (implode('', $clean) === '') continue;
            $lines[] = '| ' . implode(' | ', $clean) . ' |';
            if ($rowIdx === 1) {
                $lines[] = '| ' . implode(' | ', array_fill(0, count($clean), '---')) . ' |';
            }
        }
        fclose($fh);
        return implode("\n", $lines);
    }

    /**
     * Ekstrak .pdf: gunakan pdftotext bila tersedia, fallback ke native PHP FlateDecode + BT/ET parser
     */
    private function extractPdf(string $path): string
    {
        // 1. Coba pdftotext jika terpasang di sistem
        $pdftotext = trim((string)@shell_exec('which pdftotext 2>/dev/null'));
        if ($pdftotext !== '' && is_executable($pdftotext)) {
            $cmd = escapeshellcmd($pdftotext) . ' -enc UTF-8 ' . escapeshellarg($path) . ' - 2>/dev/null';
            $out = (string)@shell_exec($cmd);
            if (trim($out) !== '') {
                return $out;
            }
        }

        // 2. Fallback Pure PHP PDF Text Extractor (FlateDecode stream + operator Tj / TJ)
        $raw = @file_get_contents($path);
        if ($raw === false || substr($raw, 0, 4) !== '%PDF') {
            throw new Exception('File bukan dokumen PDF yang valid.');
        }

        $extracted = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate($stream);
                }
                if ($decoded === false) {
                    $decoded = $stream;
                }
                if (strpos($decoded, 'BT') === false && strpos($decoded, 'Tj') === false && strpos($decoded, 'TJ') === false) {
                    continue;
                }
                $chunkText = $this->parsePdfTextBlocks($decoded);
                if ($chunkText !== '') {
                    $extracted[] = $chunkText;
                }
            }
        }

        return implode("\n", $extracted);
    }

    private function parsePdfTextBlocks(string $data): string
    {
        $parts = [];
        // Tangkap string literal dalam (...) diikuti Tj atau di dalam array [...] TJ
        if (preg_match_all('/BT(.*?)ET/s', $data, $blocks)) {
            foreach ($blocks[1] as $blk) {
                $line = '';
                if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj|\[(.*?)\]\s*TJ/s', $blk, $ops, PREG_SET_ORDER)) {
                    foreach ($ops as $op) {
                        if (isset($op[1]) && $op[1] !== '') {
                            if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/s', $op[1], $sub)) {
                                foreach ($sub[0] as $s) {
                                    $line .= $this->decodePdfString(substr($s, 1, -1));
                                }
                            }
                        } else {
                            if (preg_match('/^\((.*)\)\s*Tj$/s', $op[0], $m)) {
                                $line .= $this->decodePdfString($m[1]);
                            }
                        }
                    }
                }
                $line = trim($line);
                if ($line !== '') {
                    $parts[] = $line;
                }
            }
        }
        return implode("\n", $parts);
    }

    private function decodePdfString(string $s): string
    {
        $s = str_replace(['\\n', '\\r', '\\t', '\\(', '\\)', '\\\\'], ["\n", "\r", "\t", '(', ')', '\\'], $s);
        // Decode octal escapes \ddd
        $s = preg_replace_callback('/\\\\([0-7]{1,3})/', function ($m) {
            return chr(octdec($m[1]));
        }, $s);
        return $s;
    }

    private function normalizeText(string $text): string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = @mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        $text = preg_replace("/\r\n|\r/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim($text);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }
}
