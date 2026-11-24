<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AiDocxExporter
 * Membuat file Microsoft Word (.docx) bersih & siap cetak langsung dari teks Markdown jawaban AI
 * menggunakan ZipArchive native PHP (tanpa dependency eksternal).
 * Mendukung: Header Kop Satuan Pendidikan, Heading, Paragraf, Bold/Italic, List, Tabel Markdown, dan Teks Arab RTL.
 */
class AiDocxExporter
{
    /**
     * Bangun file .docx sementara dan kembalikan path file-nya.
     *
     * @param string $title       Judul dokumen
     * @param string $markdown    Konten Markdown dari jawaban AI
     * @param array  $meta        ['school' => ..., 'address' => ..., 'author' => ..., 'scope_label' => ..., 'sources' => [...]]
     * @return string             Path file .docx sementara
     * @throws Exception
     */
    public function generateTempDocx(string $title, string $markdown, array $meta = []): string
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception("Ekstensi PHP ZipArchive tidak aktif di server.");
        }

        $baseTmp = tempnam(sys_get_temp_dir(), 'cbt_aichat_');
        if ($baseTmp === false) {
            throw new Exception("Gagal membuat file sementara .docx.");
        }
        @unlink($baseTmp);
        $docxPath = $baseTmp . '.docx';

        $bodyXml = $this->buildDocumentBodyXml($title, $markdown, $meta);

        $zip = new ZipArchive();
        if ($zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception("Gagal membuat arsip .docx.");
        }

        $zip->addFromString('[Content_Types].xml', $this->getContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->getRootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->getDocumentRelsXml());
        $zip->addFromString('word/styles.xml', $this->getStylesXml());
        $zip->addFromString('word/document.xml', $this->wrapDocumentXml($bodyXml));
        $zip->close();

        return $docxPath;
    }

    protected function xmlEsc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    protected function buildDocumentBodyXml(string $title, string $markdown, array $meta): string
    {
        $xml = [];

        // 1. Kop / Header Satuan Pendidikan
        $school  = trim((string)($meta['school'] ?? 'GarudaCBT'));
        $address = trim((string)($meta['address'] ?? ''));
        $scope   = trim((string)($meta['scope_label'] ?? ''));
        $author  = trim((string)($meta['author'] ?? ''));
        $dateStr = date('d/m/Y H:i') . ' WIB';

        $xml[] = '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="40"/></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="28"/><w:color w:val="0D5C53"/></w:rPr>'
            . '<w:t>' . $this->xmlEsc(mb_strtoupper($school)) . '</w:t></w:r></w:p>';

        if ($address !== '') {
            $xml[] = '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="60"/></w:pPr>'
                . '<w:r><w:rPr><w:sz w:val="18"/><w:color w:val="555555"/></w:rPr>'
                . '<w:t>' . $this->xmlEsc($address) . '</w:t></w:r></w:p>';
        }

        // Garis bawah kop
        $xml[] = '<w:p><w:pPr><w:pBdr><w:bottom w:val="double" w:sz="8" w:space="4" w:color="0D9488"/></w:pBdr><w:spacing w:after="160"/></w:pPr></w:p>';

        // Judul Dokumen
        $xml[] = '<w:p><w:pPr><w:spacing w:before="60" w:after="80"/></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="26"/><w:color w:val="1B2A4A"/></w:rPr>'
            . '<w:t>' . $this->xmlEsc($title) . '</w:t></w:r></w:p>';

        // Metadata singkat
        $metaLine = array_filter([
            $scope !== '' ? 'Jalur: ' . $scope : '',
            $author !== '' ? 'Disusun oleh: ' . $author : '',
            'Tanggal: ' . $dateStr
        ]);
        if (!empty($metaLine)) {
            $xml[] = '<w:p><w:pPr><w:spacing w:after="140"/></w:pPr>'
                . '<w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="666666"/></w:rPr>'
                . '<w:t>' . $this->xmlEsc(implode('  |  ', $metaLine)) . '</w:t></w:r></w:p>';
        }

        // 2. Parse isi Markdown baris per baris
        $text = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        $lines = explode("\n", $text);
        $i = 0;
        $n = count($lines);

        while ($i < $n) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if ($trimmed === '' || preg_match('/^([-*_]){3,}$/', $trimmed)) {
                $i++;
                continue;
            }

            // Blok kode ```
            if (strpos($trimmed, '```') === 0) {
                $i++;
                $codeLines = [];
                while ($i < $n && strpos(trim($lines[$i]), '```') !== 0) {
                    $codeLines[] = $lines[$i];
                    $i++;
                }
                $i++; // skip closing ```
                foreach ($codeLines as $cl) {
                    $xml[] = '<w:p><w:pPr><w:shd w:val="clear" w:color="auto" w:fill="F1F5F9"/><w:spacing w:after="20"/><w:ind w:left="240"/></w:pPr>'
                        . '<w:r><w:rPr><w:rFonts w:ascii="Consolas" w:hAnsi="Consolas"/><w:sz w:val="18"/></w:rPr>'
                        . '<w:t xml:space="preserve">' . $this->xmlEsc($cl) . '</w:t></w:r></w:p>';
                }
                continue;
            }

            // Heading # .. ####
            if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $hm)) {
                $lvl = strlen($hm[1]);
                $sz = $lvl === 1 ? 26 : ($lvl === 2 ? 24 : 22);
                $xml[] = '<w:p><w:pPr><w:spacing w:before="180" w:after="80"/><w:keepNext/></w:pPr>'
                    . $this->buildInlineRuns(trim($hm[2]), true, $sz, '1B2A4A')
                    . '</w:p>';
                $i++;
                continue;
            }

            // Tabel Markdown
            if (strpos($trimmed, '|') !== false && ($i + 1) < $n && $this->isTableSep($lines[$i + 1])) {
                $headers = $this->parseTableRow($trimmed);
                $i += 2;
                $rows = [];
                while ($i < $n && trim($lines[$i]) !== '' && strpos($lines[$i], '|') !== false) {
                    $rows[] = $this->parseTableRow($lines[$i]);
                    $i++;
                }
                $xml[] = $this->buildWordTable($headers, $rows);
                $xml[] = '<w:p><w:pPr><w:spacing w:after="80"/></w:pPr></w:p>';
                continue;
            }

            // Baris Arab RTL
            $arabicCount = preg_match_all('/[\x{0600}-\x{06FF}]/u', $trimmed);
            $latinCount  = preg_match_all('/[A-Za-z]/', $trimmed);
            if ($arabicCount >= 4 && $arabicCount >= $latinCount) {
                $xml[] = '<w:p><w:pPr><w:bidi/><w:jc w:val="right"/><w:spacing w:before="80" w:after="80"/></w:pPr>'
                    . '<w:r><w:rPr><w:rFonts w:ascii="Traditional Arabic" w:cs="Traditional Arabic"/><w:sz w:val="30"/><w:szCs w:val="30"/><w:rtl/></w:rPr>'
                    . '<w:t>' . $this->xmlEsc($trimmed) . '</w:t></w:r></w:p>';
                $i++;
                continue;
            }

            // Bullet list
            if (preg_match('/^[-*•]\s+(.+)$/', $trimmed, $bm)) {
                $xml[] = '<w:p><w:pPr><w:ind w:left="420" w:hanging="200"/><w:spacing w:after="60"/></w:pPr>'
                    . '<w:r><w:rPr><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">•  </w:t></w:r>'
                    . $this->buildInlineRuns($bm[1], false, 22)
                    . '</w:p>';
                $i++;
                continue;
            }

            // Numbered list
            if (preg_match('/^(\d+\.)\s+(.+)$/', $trimmed, $nm)) {
                $xml[] = '<w:p><w:pPr><w:ind w:left="420" w:hanging="240"/><w:spacing w:after="60"/></w:pPr>'
                    . '<w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">' . $this->xmlEsc($nm[1] . ' ') . '</w:t></w:r>'
                    . $this->buildInlineRuns($nm[2], false, 22)
                    . '</w:p>';
                $i++;
                continue;
            }

            // Blockquote
            if (strpos($trimmed, '>') === 0) {
                $qt = trim(ltrim($trimmed, '>'));
                $xml[] = '<w:p><w:pPr><w:ind w:left="360"/><w:pBdr><w:left w:val="single" w:sz="12" w:space="8" w:color="20C997"/></w:pBdr><w:spacing w:after="80"/></w:pPr>'
                    . $this->buildInlineRuns($qt, false, 21, '444444')
                    . '</w:p>';
                $i++;
                continue;
            }

            // Paragraf normal
            $xml[] = '<w:p><w:pPr><w:spacing w:after="100" w:line="276" w:lineRule="auto"/></w:pPr>'
                . $this->buildInlineRuns($trimmed, false, 22)
                . '</w:p>';
            $i++;
        }

        // 3. Catatan Sumber Rujukan KBA (bila ada)
        if (!empty($meta['sources']) && is_array($meta['sources'])) {
            $labels = [];
            foreach ($meta['sources'] as $src) {
                if (is_array($src) && !empty($src['title'])) {
                    $labels[] = $src['title'];
                } elseif (is_string($src)) {
                    $labels[] = $src;
                }
            }
            if (!empty($labels)) {
                $xml[] = '<w:p><w:pPr><w:pBdr><w:top w:val="single" w:sz="4" w:space="6" w:color="CCCCCC"/></w:pBdr><w:spacing w:before="180" w:after="60"/></w:pPr>'
                    . '<w:r><w:rPr><w:b/><w:sz w:val="18"/><w:color w:val="555555"/></w:rPr><w:t>Sumber Rujukan KBA: </w:t></w:r>'
                    . '<w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="555555"/></w:rPr><w:t>' . $this->xmlEsc(implode('; ', $labels)) . '</w:t></w:r></w:p>';
            }
        }

        return implode("\n", $xml);
    }

    /**
     * Ubah inline Markdown (**bold**, *italic*, `code`) menjadi rangkaian <w:r> valid.
     */
    protected function buildInlineRuns(string $text, bool $forceBold = false, int $size = 22, ?string $color = null): string
    {
        $parts = preg_split('/(\*\*[^*]+\*\*|\*[^*]+\*|`[^`]+`)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $runs = [];
        foreach ($parts as $part) {
            $bold = $forceBold;
            $italic = false;
            $isCode = false;
            $val = $part;

            if (preg_match('/^\*\*(.+)\*\*$/s', $part, $m)) {
                $bold = true;
                $val = $m[1];
            } elseif (preg_match('/^\*(.+)\*$/s', $part, $m)) {
                $italic = true;
                $val = $m[1];
            } elseif (preg_match('/^`(.+)`$/s', $part, $m)) {
                $isCode = true;
                $val = $m[1];
            }

            $rPr = '<w:rPr>';
            if ($bold) $rPr .= '<w:b/>';
            if ($italic) $rPr .= '<w:i/>';
            if ($isCode) $rPr .= '<w:rFonts w:ascii="Consolas" w:hAnsi="Consolas"/>';
            if ($color !== null) $rPr .= '<w:color w:val="' . $color . '"/>';
            $rPr .= '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/>';
            $rPr .= '</w:rPr>';

            $runs[] = '<w:r>' . $rPr . '<w:t xml:space="preserve">' . $this->xmlEsc($val) . '</w:t></w:r>';
        }
        return implode('', $runs);
    }

    protected function buildWordTable(array $headers, array $rows): string
    {
        $colCount = max(1, count($headers));
        $cellW = (int)floor(9360 / $colCount); // ~6.5 inch lebar halaman A4 margin standar

        $xml = '<w:tbl><w:tblPr>'
            . '<w:tblW w:w="9360" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            . '<w:left w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            . '<w:bottom w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            . '<w:right w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar>'
            . '</w:tblPr>';

        // Header row
        $xml .= '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        for ($c = 0; $c < $colCount; $c++) {
            $val = trim((string)($headers[$c] ?? ''));
            $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . $cellW . '" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="E6F4F1"/></w:tcPr>'
                . '<w:p><w:pPr><w:spacing w:after="40"/></w:pPr>' . $this->buildInlineRuns($val, true, 19, '0D5C53') . '</w:p></w:tc>';
        }
        $xml .= '</w:tr>';

        // Body rows
        foreach ($rows as $row) {
            $xml .= '<w:tr>';
            for ($c = 0; $c < $colCount; $c++) {
                $val = trim((string)($row[$c] ?? ''));
                $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . $cellW . '" w:type="dxa"/></w:tcPr>'
                    . '<w:p><w:pPr><w:spacing w:after="40"/></w:pPr>' . $this->buildInlineRuns($val, false, 19) . '</w:p></w:tc>';
            }
            $xml .= '</w:tr>';
        }

        $xml .= '</w:tbl>';
        return $xml;
    }

    protected function isTableSep(string $line): bool
    {
        return (bool)preg_match('/^\|?(\s*:?-{2,}:?\s*\|)+\s*:?-{2,}:?\s*\|?$/', trim($line));
    }

    protected function parseTableRow(string $line): array
    {
        $t = trim($line);
        $t = trim($t, '|');
        return array_map('trim', explode('|', $t));
    }

    protected function wrapDocumentXml(string $bodyXml): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $bodyXml
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            . '</w:body></w:document>';
    }

    protected function getContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';
    }

    protected function getRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    protected function getDocumentRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    protected function getStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Traditional Arabic"/><w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr></w:rPrDefault></w:docDefaults>'
            . '</w:styles>';
    }
}
