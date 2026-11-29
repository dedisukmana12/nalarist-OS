<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Native student spreadsheet reader. CSV and XLSX are supported without
 * Composer dependencies so imports also work on the production PHP runtime.
 */
class Master_siswa_spreadsheet
{
    public function readRows(string $path, string $extension): array
    {
        $extension = strtolower($extension);
        if ($extension === 'csv') {
            return $this->readCsv($path);
        }
        if ($extension === 'xlsx') {
            return $this->readXlsx($path);
        }
        throw new InvalidArgumentException('Format berkas harus CSV atau XLSX.');
    }

    public function xlsxBytes(array $headers, array $rows): string
    {
        require_once __DIR__ . '/SimpleXlsxWriter.php';
        $writer = new SimpleXlsxWriter();
        return $writer->buildXlsx('Data Siswa', [], $headers, $rows);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (!$handle) throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        $first = fgets($handle);
        if ($first !== false && strncmp($first, "\xEF\xBB\xBF", 3) === 0) {
            fseek($handle, 3);
        } else {
            rewind($handle);
        }
        $rows = [];
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            if ($this->rowIsEmpty($row)) continue;
            foreach ($row as &$cell) {
                if (is_string($cell) && strncmp($cell, "\xEF\xBB\xBF", 3) === 0) {
                    $cell = substr($cell, 3);
                }
            }
            unset($cell);
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }

    private function readXlsx(string $path): array
    {
        if (!class_exists('ZipArchive')) throw new RuntimeException('Ekstensi ZipArchive tidak tersedia.');
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('Arsip XLSX tidak valid.');
        $shared = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $xml = $this->parseXml($zip->getFromName('xl/sharedStrings.xml'));
            if ($xml) {
                foreach ($xml->si as $item) {
                    $shared[] = $this->textContent($item);
                }
            }
        }
        $sheetName = $zip->locateName('xl/worksheets/sheet1.xml');
        if ($sheetName === false) $sheetName = $zip->getNameIndex('xl/worksheets/sheet1.xml');
        $sheetXml = $sheetName !== false ? $zip->getFromIndex($sheetName) : false;
        $zip->close();
        if (!$sheetXml) throw new RuntimeException('Worksheet XLSX tidak ditemukan.');
        $sheet = $this->parseXml($sheetXml);
        if (!$sheet || !isset($sheet->sheetData)) return [];
        $rows = [];
        foreach ($sheet->sheetData->row as $xmlRow) {
            $values = [];
            foreach ($xmlRow->c as $cell) {
                $ref = (string)$cell['r'];
                $column = $this->columnIndex($ref);
                $type = (string)$cell['t'];
                $value = isset($cell->v) ? (string)$cell->v : '';
                if ($type === 'inlineStr') {
                    $value = $this->textContent($cell->is);
                } elseif ($type === 's' && $value !== '' && isset($shared[(int)$value])) {
                    $value = $shared[(int)$value];
                } elseif ($type === 'b') {
                    $value = $value === '1' ? 'TRUE' : 'FALSE';
                }
                $values[$column] = $value;
            }
            if (!$values) continue;
            ksort($values);
            $max = max(array_keys($values));
            $row = array_fill(0, $max + 1, '');
            foreach ($values as $index => $value) $row[$index] = $value;
            if (!$this->rowIsEmpty($row)) $rows[] = $row;
        }
        return $rows;
    }

    private function parseXml(string $xml)
    {
        $previous = libxml_use_internal_errors(true);
        $parsed = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $parsed ?: null;
    }

    private function textContent($node): string
    {
        $text = '';
        foreach ($node->children() as $child) {
            if ($child->getName() === 't') {
                $text .= (string)$child;
            } elseif ($child->count() > 0) {
                $text .= $this->textContent($child);
            }
        }
        return $text;
    }

    private function columnIndex(string $reference): int
    {
        if (!preg_match('/^([A-Z]+)/i', $reference, $match)) return 0;
        $letters = strtoupper($match[1]);
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }
        return max(0, $index - 1);
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string)$cell) !== '') return false;
        }
        return true;
    }
}
