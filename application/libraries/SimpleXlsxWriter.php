<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SimpleXlsxWriter — Zero-Dependency Native OpenXML (.xlsx) Generator using PHP ZipArchive.
 * Ensures NIS/NISN stay exact text (no leading-zero loss or scientific notation) and scores are numeric.
 */
class SimpleXlsxWriter
{
    private function xmlEscape($str)
    {
        return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter($idx)
    {
        $letter = '';
        while ($idx >= 0) {
            $letter = chr(65 + ($idx % 26)) . $letter;
            $idx = intdiv($idx, 26) - 1;
        }
        return $letter;
    }

    /**
     * Build a genuine .xlsx binary string.
     *
     * @param string $sheetName  Worksheet tab name
     * @param array  $metaRows   Top metadata banner rows (array of arrays of strings)
     * @param array  $headers    Column header labels
     * @param array  $rows       Data rows (each cell: ['v' => val, 't' => 's'|'n'] or scalar)
     * @param array  $colWidths  Optional widths per column index
     * @return string            Raw XLSX binary contents
     */
    public function buildXlsx($sheetName, array $metaRows, array $headers, array $rows, array $colWidths = [])
    {
        $sheetName = preg_replace('/[:\\\\\/?*\[\]]/', '', substr((string)$sheetName, 0, 31)) ?: 'Data';

        $tmpFile = tempnam(sys_get_temp_dir(), 'nos_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip XLSX sementara.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="' . $this->xmlEscape($sheetName) . '" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        // Styles: 0=default, 1=bold title, 2=header (white bold on teal), 3=bordered data text, 4=bordered numeric center
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="3">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="5">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
  </cellXfs>
</styleSheet>');

        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml = '<cols>';
            foreach ($colWidths as $i => $w) {
                $cNum = (int)$i + 1;
                $colsXml .= '<col min="' . $cNum . '" max="' . $cNum . '" width="' . (float)$w . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        $rNum = 1;

        foreach ($metaRows as $mRow) {
            $rowsXml .= '<row r="' . $rNum . '">';
            foreach (array_values($mRow) as $ci => $val) {
                $ref = $this->colLetter($ci) . $rNum;
                $style = ($rNum === 1) ? 1 : 0;
                $rowsXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $this->xmlEscape($val) . '</t></is></c>';
            }
            $rowsXml .= '</row>';
            $rNum++;
        }

        if (!empty($headers)) {
            $rowsXml .= '<row r="' . $rNum . '" ht="24" customHeight="1">';
            foreach (array_values($headers) as $ci => $h) {
                $ref = $this->colLetter($ci) . $rNum;
                $rowsXml .= '<c r="' . $ref . '" t="inlineStr" s="2"><is><t>' . $this->xmlEscape($h) . '</t></is></c>';
            }
            $rowsXml .= '</row>';
            $rNum++;
        }

        foreach ($rows as $row) {
            $rowsXml .= '<row r="' . $rNum . '">';
            foreach (array_values($row) as $ci => $cell) {
                $ref = $this->colLetter($ci) . $rNum;
                if (is_array($cell)) {
                    $type = $cell['t'] ?? 's';
                    $val  = $cell['v'] ?? '';
                } else {
                    $type = is_int($cell) || is_float($cell) ? 'n' : 's';
                    $val  = $cell;
                }
                if ($type === 'n' && $val !== '' && $val !== null && is_numeric($val)) {
                    $rowsXml .= '<c r="' . $ref . '" s="4"><v>' . (float)$val . '</v></c>';
                } else {
                    $rowsXml .= '<c r="' . $ref . '" t="inlineStr" s="3"><is><t>' . $this->xmlEscape($val) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
            $rNum++;
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  ' . $colsXml . '
  <sheetData>' . $rowsXml . '</sheetData>
</worksheet>';

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $bin = file_get_contents($tmpFile);
        @unlink($tmpFile);
        return $bin;
    }
}
