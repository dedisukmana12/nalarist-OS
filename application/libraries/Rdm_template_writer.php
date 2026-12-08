<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rdm_template_writer — Fills official RDM v4.0 .xlsx templates using native ZipArchive + DOMDocument.
 * Preserves all original worksheet formatting, styles, merges, and hidden ID Siswa column.
 */
class Rdm_template_writer
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * Populate an RDM v4.0 .xlsx template and return raw XLSX binary bytes.
     *
     * @param string $templatePath Absolute path to template_nilai.xlsx or template_keterampilan.xlsx
     * @param array  $headerCells  Map of cell coordinate => string value (e.g. ['B2' => '...', 'E2' => '...', 'B3' => '...'])
     * @param array  $rows         List of rows; each row is map of column letter => ['v' => val, 't' => 'n'|'s']
     * @param int    $startRow     First data row number (7 for RDM v4.0 templates)
     * @return string
     */
    public function fill(string $templatePath, array $headerCells, array $rows, int $startRow = 7): string
    {
        if (!is_file($templatePath)) {
            throw new RuntimeException('Template RDM tidak ditemukan: ' . basename($templatePath));
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'nos_rdm_');
        if ($tmpFile === false || !copy($templatePath, $tmpFile)) {
            throw new RuntimeException('Gagal menyiapkan salinan template RDM.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile) !== true) {
                throw new RuntimeException('Gagal membuka template XLSX RDM.');
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                $zip->close();
                throw new RuntimeException('Worksheet utama tidak ditemukan di template RDM.');
            }

            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->preserveWhiteSpace = false;
            $dom->formatOutput = false;
            if (!$dom->loadXML($sheetXml)) {
                $zip->close();
                throw new RuntimeException('Gagal mem-parsing XML worksheet RDM.');
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('m', self::NS_MAIN);
            $sheetData = $xpath->query('//m:sheetData')->item(0);
            if (!$sheetData instanceof DOMElement) {
                $zip->close();
                throw new RuntimeException('Elemen sheetData tidak ditemukan.');
            }

            $rowMap = [];
            foreach ($xpath->query('./m:row', $sheetData) as $rowNode) {
                if ($rowNode instanceof DOMElement) {
                    $rowMap[(int)$rowNode->getAttribute('r')] = $rowNode;
                }
            }

            foreach ($headerCells as $coord => $val) {
                if (preg_match('/^([A-Z]+)(\d+)$/', $coord, $m)) {
                    $rowNum = (int)$m[2];
                    if (isset($rowMap[$rowNum])) {
                        $this->setCell($dom, $rowMap[$rowNum], $coord, $val, 's');
                    }
                }
            }

            $templateRow = $rowMap[$startRow] ?? null;
            foreach ($rows as $idx => $rowData) {
                $rowNum = $startRow + $idx;
                if (!isset($rowMap[$rowNum])) {
                    $rowNode = $this->cloneRow($dom, $sheetData, $templateRow, $rowNum);
                    $rowMap[$rowNum] = $rowNode;
                } else {
                    $rowNode = $rowMap[$rowNum];
                }

                foreach ($rowData as $col => $cellSpec) {
                    $coord = $col . $rowNum;
                    $val = is_array($cellSpec) ? ($cellSpec['v'] ?? '') : $cellSpec;
                    $type = is_array($cellSpec) ? ($cellSpec['t'] ?? 's') : (is_numeric($val) ? 'n' : 's');
                    $this->setCell($dom, $rowNode, $coord, $val, $type);
                }
            }

            $this->updateDimension($xpath, $startRow + max(count($rows), 1) - 1);

            $zip->addFromString('xl/worksheets/sheet1.xml', $dom->saveXML());
            $zip->close();

            $bytes = file_get_contents($tmpFile);
            if ($bytes === false) {
                throw new RuntimeException('Gagal membaca hasil XLSX RDM.');
            }
            return $bytes;
        } finally {
            @unlink($tmpFile);
        }
    }

    private function cloneRow(DOMDocument $dom, DOMElement $sheetData, ?DOMElement $templateRow, int $rowNum): DOMElement
    {
        if ($templateRow !== null) {
            $clone = $templateRow->cloneNode(true);
            if ($clone instanceof DOMElement) {
                $clone->setAttribute('r', (string)$rowNum);
                foreach ($clone->childNodes as $child) {
                    if ($child instanceof DOMElement && $child->tagName === 'c') {
                        $col = preg_replace('/\d+$/', '', $child->getAttribute('r'));
                        $child->setAttribute('r', $col . $rowNum);
                        while ($child->firstChild) {
                            $child->removeChild($child->firstChild);
                        }
                        $child->removeAttribute('t');
                    }
                }
                $sheetData->appendChild($clone);
                return $clone;
            }
        }
        $rowNode = $dom->createElementNS(self::NS_MAIN, 'row');
        $rowNode->setAttribute('r', (string)$rowNum);
        $sheetData->appendChild($rowNode);
        return $rowNode;
    }

    private function setCell(DOMDocument $dom, DOMElement $rowNode, string $coord, $value, string $type): void
    {
        $cell = null;
        foreach ($rowNode->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName === 'c' && $child->getAttribute('r') === $coord) {
                $cell = $child;
                break;
            }
        }
        if ($cell === null) {
            $cell = $dom->createElementNS(self::NS_MAIN, 'c');
            $cell->setAttribute('r', $coord);
            $rowNode->appendChild($cell);
        }

        while ($cell->firstChild) {
            $cell->removeChild($cell->firstChild);
        }

        $strVal = (string)$value;
        if ($strVal === '') {
            $cell->removeAttribute('t');
            return;
        }

        if ($type === 'n' && is_numeric($value)) {
            $cell->removeAttribute('t');
            $vNode = $dom->createElementNS(self::NS_MAIN, 'v', (string)(0 + $value));
            $cell->appendChild($vNode);
            return;
        }

        $cell->setAttribute('t', 'inlineStr');
        $isNode = $dom->createElementNS(self::NS_MAIN, 'is');
        $tNode = $dom->createElementNS(self::NS_MAIN, 't');
        $tNode->appendChild($dom->createTextNode($strVal));
        if (preg_match('/^\s|\s$/', $strVal)) {
            $tNode->setAttribute('xml:space', 'preserve');
        }
        $isNode->appendChild($tNode);
        $cell->appendChild($isNode);
    }

    private function updateDimension(DOMXPath $xpath, int $lastRow): void
    {
        $dim = $xpath->query('//m:dimension')->item(0);
        if ($dim instanceof DOMElement) {
            $ref = $dim->getAttribute('ref');
            if (preg_match('/^([A-Z]+\d+:[A-Z]+)(\d+)$/', $ref, $m)) {
                $newMax = max((int)$m[2], $lastRow);
                $dim->setAttribute('ref', $m[1] . $newMax);
            }
        }
    }
}
