<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AiBankSoalSaver
 * Menyimpan soal hasil generate MantaAiClient secara langsung ke tabel `cbt_soal`
 * dan memperbarui `status_soal` di `cbt_bank_soal` GarudaCBT (tanpa lewat download/upload .docx).
 *
 * 100% kompatibel dengan format internal Cbtbanksoal::uploadSoal() untuk ke-5 jenis soal:
 * - Jenis 1: Pilihan Ganda Tunggal (opsi_a..e + jawaban A..E)
 * - Jenis 2: Pilihan Ganda Kompleks (opsi_a = serialize(['a'=>...]), jawaban = serialize(['a','c']))
 * - Jenis 3: Menjodohkan (jawaban = serialize(['model'=>..., 'type'=>..., 'jawaban'=>$matrix]))
 * - Jenis 4: Isian Singkat (jawaban = teks singkat)
 * - Jenis 5: Uraian / Essai (jawaban = HTML)
 */
class AiBankSoalSaver
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /**
     * Simpan array soal AI langsung ke database `cbt_soal`.
     *
     * @param int|string $bankId
     * @param object     $bank   Row objek dari cbt_bank_soal
     * @param array      $aiData Output dari MantaAiClient::generateSoal()
     * @param string     $mode   'replace' (hapus soal lama) atau 'append' (tambah di belakang)
     * @return array             Statistik hasil penyimpanan
     * @throws Exception
     */
    public function saveToBank($bankId, $bank, array $aiData, string $mode = 'replace'): array
    {
        $bankId = (int)$bankId;
        if ($bankId <= 0 || !$bank) {
            throw new Exception("Data Bank Soal tidak ditemukan (id_bank tidak valid).");
        }

        $mode = ($mode === 'append') ? 'append' : 'replace';
        $opsiPg = in_array((int)($bank->opsi ?? 5), [3, 4, 5]) ? (int)$bank->opsi : 5;

        // Pastikan folder uploads/bank_soal tersedia & writable
        $uploadDir = FCPATH . 'uploads/bank_soal';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        // Hitung offset nomor soal bila mode = append
        $startNo = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0];
        $existingCounts = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0];
        if ($mode === 'append') {
            $existingRows = $this->ci->db
                ->select('jenis, MAX(nomor_soal) AS max_no, COUNT(*) AS cnt')
                ->from('cbt_soal')
                ->where('bank_id', $bankId)
                ->group_by('jenis')
                ->get()
                ->result();
            foreach ($existingRows as $er) {
                $j = (string)$er->jenis;
                if (isset($startNo[$j])) {
                    $startNo[$j] = (int)$er->max_no;
                    $existingCounts[$j] = (int)$er->cnt;
                }
            }
        }

        $imagesSaved = 0;
        $tablesSaved = 0;
        $rowsRaw = [];
        $countsNew = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0];

        // 1. PG Tunggal (jenis = 1)
        foreach (($aiData['pg_tunggal'] ?? []) as $idx => $item) {
            $no = $startNo['1'] + $idx + 1;
            $soalHtml = $this->buildSoalHtml($item, $bankId, '1', $no, $imagesSaved, $tablesSaved);
            if ($soalHtml === '') continue;

            $opsi = $item['opsi'] ?? [];
            $rowsRaw[] = [
                'jenis'      => '1',
                'nomor_soal' => $no,
                'soal'       => $soalHtml,
                'opsi_a'     => $this->formatTextToHtml((string)($opsi['A'] ?? '')),
                'opsi_b'     => $this->formatTextToHtml((string)($opsi['B'] ?? '')),
                'opsi_c'     => $this->formatTextToHtml((string)($opsi['C'] ?? '')),
                'opsi_d'     => $opsiPg >= 4 ? $this->formatTextToHtml((string)($opsi['D'] ?? '')) : '',
                'opsi_e'     => $opsiPg >= 5 ? $this->formatTextToHtml((string)($opsi['E'] ?? '')) : '',
                'jawaban'    => strtoupper(trim((string)($item['kunci'] ?? 'A')))
            ];
            $countsNew['1']++;
        }

        // 2. PG Kompleks (jenis = 2)
        foreach (($aiData['pg_kompleks'] ?? []) as $idx => $item) {
            $no = $startNo['2'] + $idx + 1;
            $soalHtml = $this->buildSoalHtml($item, $bankId, '2', $no, $imagesSaved, $tablesSaved);
            if ($soalHtml === '') continue;

            $opsis = [];
            foreach (($item['opsi'] ?? []) as $k => $v) {
                $keyLower = strtolower(trim((string)$k));
                if ($keyLower !== '') {
                    $opsis[$keyLower] = $this->formatTextToHtml((string)$v);
                }
            }

            $kuncis = [];
            $rawKunci = $item['kunci'] ?? [];
            if (!is_array($rawKunci)) {
                $rawKunci = explode(',', (string)$rawKunci);
            }
            foreach ($rawKunci as $k) {
                $kl = strtolower(trim((string)$k));
                if ($kl !== '' && !in_array($kl, $kuncis, true)) {
                    $kuncis[] = $kl;
                }
            }

            $rowsRaw[] = [
                'jenis'      => '2',
                'nomor_soal' => $no,
                'soal'       => $soalHtml,
                'opsi_a'     => serialize($opsis),
                'opsi_b'     => '',
                'opsi_c'     => '',
                'opsi_d'     => '',
                'opsi_e'     => '',
                'jawaban'    => serialize($kuncis)
            ];
            $countsNew['2']++;
        }

        // 3. Menjodohkan (jenis = 3)
        foreach (($aiData['menjodohkan'] ?? []) as $idx => $item) {
            $no = $startNo['3'] + $idx + 1;
            $soalHtml = $this->buildSoalHtml($item, $bankId, '3', $no, $imagesSaved, $tablesSaved);
            if ($soalHtml === '') continue;

            $jwbJodoh = $this->buildMenjodohkanPayload($item);

            $rowsRaw[] = [
                'jenis'      => '3',
                'nomor_soal' => $no,
                'soal'       => $soalHtml,
                'opsi_a'     => '',
                'opsi_b'     => '',
                'opsi_c'     => '',
                'opsi_d'     => '',
                'opsi_e'     => '',
                'jawaban'    => serialize($jwbJodoh)
            ];
            $countsNew['3']++;
        }

        // 4. Isian Singkat (jenis = 4)
        foreach (($aiData['isian_singkat'] ?? []) as $idx => $item) {
            $no = $startNo['4'] + $idx + 1;
            $soalHtml = $this->buildSoalHtml($item, $bankId, '4', $no, $imagesSaved, $tablesSaved);
            if ($soalHtml === '') continue;

            $rowsRaw[] = [
                'jenis'      => '4',
                'nomor_soal' => $no,
                'soal'       => $soalHtml,
                'opsi_a'     => '',
                'opsi_b'     => '',
                'opsi_c'     => '',
                'opsi_d'     => '',
                'opsi_e'     => '',
                'jawaban'    => trim((string)($item['kunci'] ?? ''))
            ];
            $countsNew['4']++;
        }

        // 5. Uraian / Essai (jenis = 5)
        foreach (($aiData['uraian'] ?? []) as $idx => $item) {
            $no = $startNo['5'] + $idx + 1;
            $soalHtml = $this->buildSoalHtml($item, $bankId, '5', $no, $imagesSaved, $tablesSaved);
            if ($soalHtml === '') continue;

            $rowsRaw[] = [
                'jenis'      => '5',
                'nomor_soal' => $no,
                'soal'       => $soalHtml,
                'opsi_a'     => '',
                'opsi_b'     => '',
                'opsi_c'     => '',
                'opsi_d'     => '',
                'opsi_e'     => '',
                'jawaban'    => $this->formatTextToHtml((string)($item['kunci'] ?? ''))
            ];
            $countsNew['5']++;
        }

        if (empty($rowsRaw)) {
            throw new Exception("AI tidak menghasilkan butir soal yang valid untuk disimpan.");
        }

        // Hitung total final per jenis untuk status tampilkan & status_soal (identik dengan uploadSoal)
        $totPerJenis = [
            '1' => $existingCounts['1'] + $countsNew['1'],
            '2' => $existingCounts['2'] + $countsNew['2'],
            '3' => $existingCounts['3'] + $countsNew['3'],
            '4' => $existingCounts['4'] + $countsNew['4'],
            '5' => $existingCounts['5'] + $countsNew['5']
        ];

        $tmpl = [
            '1' => ($totPerJenis['1'] == (int)$bank->tampil_pg) ? '1' : '0',
            '2' => ($totPerJenis['2'] == (int)$bank->tampil_kompleks) ? '1' : '0',
            '3' => ($totPerJenis['3'] == (int)$bank->tampil_jodohkan) ? '1' : '0',
            '4' => ($totPerJenis['4'] == (int)$bank->tampil_isian) ? '1' : '0',
            '5' => ($totPerJenis['5'] == (int)$bank->tampil_esai) ? '1' : '0'
        ];

        $now = time();
        $emptyFile = serialize([]);
        $insertBatch = [];
        foreach ($rowsRaw as $r) {
            $insertBatch[] = [
                'bank_id'     => $bankId,
                'jenis'       => $r['jenis'],
                'nomor_soal'  => $r['nomor_soal'],
                'soal'        => $r['soal'],
                'deskripsi'   => '',
                'kesulitan'   => '8',
                'timer'       => '0',
                'timer_menit' => '0',
                'file'        => $emptyFile,
                'created_on'  => $now,
                'updated_on'  => $now,
                'opsi_a'      => $r['opsi_a'],
                'opsi_b'      => $r['opsi_b'],
                'opsi_c'      => $r['opsi_c'],
                'opsi_d'      => $r['opsi_d'],
                'opsi_e'      => $r['opsi_e'],
                'jawaban'     => $r['jawaban'],
                'tampilkan'   => $tmpl[$r['jenis']]
            ];
        }

        // Transaksi database agar atomik & aman
        $this->ci->db->trans_start();

        if ($mode === 'replace') {
            $this->ci->db->where('bank_id', $bankId)->delete('cbt_soal');
        }

        $insertedCount = $this->ci->db->insert_batch('cbt_soal', $insertBatch);

        // Update status_soal pada cbt_bank_soal
        $st1 = ($totPerJenis['1'] >= (int)$bank->tampil_pg) ? '1' : '0';
        $st2 = ($totPerJenis['2'] >= (int)$bank->tampil_kompleks) ? '1' : '0';
        $st3 = ($totPerJenis['3'] >= (int)$bank->tampil_jodohkan) ? '1' : '0';
        $st4 = ($totPerJenis['4'] >= (int)$bank->tampil_isian) ? '1' : '0';
        $st5 = ($totPerJenis['5'] >= (int)$bank->tampil_esai) ? '1' : '0';
        $statusSoal = ($st1 === '1' && $st2 === '1' && $st3 === '1' && $st4 === '1' && $st5 === '1') ? '1' : '0';

        $this->ci->db
            ->set('status_soal', $statusSoal)
            ->where('id_bank', $bankId)
            ->update('cbt_bank_soal');

        $this->ci->db->trans_complete();

        if ($this->ci->db->trans_status() === FALSE) {
            throw new Exception("Gagal menyimpan soal ke database cbt_soal (Database transaction error).");
        }

        return [
            'inserted'     => (int)($insertedCount ?: count($insertBatch)),
            'total_in_bank'=> array_sum($totPerJenis),
            'counts'       => $countsNew,
            'images_saved' => $imagesSaved,
            'tables_saved' => $tablesSaved,
            'status_soal'  => $statusSoal
        ];
    }

    /**
     * Membangun HTML soal lengkap: gambar PNG (tersimpan langsung di uploads/bank_soal/),
     * tabel stimulus (table-bordered table-inner), dan teks + paragraf Arab RTL.
     */
    protected function buildSoalHtml(array $soal, int $bankId, string $jenis, int $no, int &$imagesSaved, int &$tablesSaved): string
    {
        $parts = [];

        // 1. Gambar SVG -> PNG HD langsung disimpan ke uploads/bank_soal/
        if (!empty($soal['gambar_svg']) && is_string($soal['gambar_svg'])) {
            $relImgPath = $this->renderAndSaveSvgPng($soal['gambar_svg'], $bankId, $jenis, $no);
            if ($relImgPath !== null) {
                $imagesSaved++;
                $parts[] = '<p style="text-align: center;"><img src="' . htmlspecialchars($relImgPath, ENT_QUOTES, 'UTF-8') . '" style="max-width: 100%; height: auto;"></p>';
                if (!empty($soal['gambar_keterangan'])) {
                    $parts[] = '<p style="text-align: center;"><em>' . htmlspecialchars(trim((string)$soal['gambar_keterangan']), ENT_QUOTES, 'UTF-8') . '</em></p>';
                }
            }
        }

        // 2. Tabel Stimulus HTML
        if (!empty($soal['tabel']) && is_array($soal['tabel'])) {
            $tableHtml = $this->buildStimulusTableHtml($soal['tabel']);
            if ($tableHtml !== '') {
                $tablesSaved++;
                $parts[] = $tableHtml;
            }
        }

        // 3. Teks Soal (mendukung paragraf Arab RTL terpisah + teks Indonesia LTR)
        $textHtml = $this->formatTextToHtml((string)($soal['soal'] ?? ''));
        if ($textHtml !== '') {
            $parts[] = $textHtml;
        }

        return implode("\n", $parts);
    }

    /**
     * Mengubah teks multi-baris menjadi HTML rapi dengan deteksi baris Arab RTL.
     */
    protected function formatTextToHtml(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $htmlParts = [];
        $ltrBuffer = [];

        $flushLtr = function () use (&$ltrBuffer, &$htmlParts) {
            if (empty($ltrBuffer)) return;
            $escaped = array_map(fn($l) => htmlspecialchars($l, ENT_QUOTES, 'UTF-8'), $ltrBuffer);
            $htmlParts[] = '<p>' . implode('<br>', $escaped) . '</p>';
            $ltrBuffer = [];
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);
            $arabicCount = preg_match_all('/[\x{0600}-\x{06FF}]/u', $trimmed);
            $latinCount  = preg_match_all('/[A-Za-z]/', $trimmed);

            if ($arabicCount >= 4 && $arabicCount >= $latinCount) {
                $flushLtr();
                $htmlParts[] = '<p style="font-size: 16pt; font-family: Calibri, Traditional Arabic, serif; direction: rtl; text-align: right;">'
                    . htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8')
                    . '</p>';
            } else {
                $ltrBuffer[] = $line;
            }
        }

        $flushLtr();
        return implode("\n", $htmlParts);
    }

    /**
     * Membangun tabel stimulus HTML yang cocok 100% dengan gaya GarudaCBT.
     */
    protected function buildStimulusTableHtml(array $tabel): string
    {
        $headers = isset($tabel['header']) && is_array($tabel['header']) ? array_values($tabel['header']) : [];
        $rows    = isset($tabel['rows']) && is_array($tabel['rows']) ? array_values($tabel['rows']) : [];

        $colCount = count($headers);
        foreach ($rows as $row) {
            if (is_array($row)) $colCount = max($colCount, count($row));
        }
        if ($colCount <= 0) return '';

        $html = '<table class="table table-bordered table-inner" style="width: 100%; border-collapse: collapse;">';
        if (!empty($headers)) {
            $html .= '<thead><tr>';
            for ($c = 0; $c < $colCount; $c++) {
                $val = htmlspecialchars((string)($headers[$c] ?? ''), ENT_QUOTES, 'UTF-8');
                $html .= '<th style="background-color: #f2f2f2; text-align: center;">' . $val . '</th>';
            }
            $html .= '</tr></thead>';
        }
        if (!empty($rows)) {
            $html .= '<tbody>';
            foreach ($rows as $row) {
                if (!is_array($row)) continue;
                $vals = array_values($row);
                $html .= '<tr>';
                for ($c = 0; $c < $colCount; $c++) {
                    $val = htmlspecialchars((string)($vals[$c] ?? ''), ENT_QUOTES, 'UTF-8');
                    $html .= '<td>' . $val . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody>';
        }
        $html .= '</table>';
        return $html;
    }

    /**
     * Membangun struktur array Menjodohkan persis seperti Cbtbanksoal::uploadSoal().
     */
    protected function buildMenjodohkanPayload(array $item): array
    {
        $barisList = array_values($item['baris'] ?? []);
        $kolomList = array_values($item['kolom'] ?? []);

        // Peta kunci kode_baris => array kode_kolom uppercase
        $arrKol = [];
        foreach (($item['kunci'] ?? []) as $kKey => $kItem) {
            $kdB = '';
            $kdK = '';
            if (is_array($kItem) && (isset($kItem['kode_baris']) || isset($kItem['baris']))) {
                $kdB = strtoupper(trim((string)($kItem['kode_baris'] ?? ($kItem['baris'] ?? ''))));
                $rawKol = $kItem['kode_kolom'] ?? ($kItem['kolom'] ?? '');
                $kdK = is_array($rawKol) ? implode(',', $rawKol) : trim((string)$rawKol);
            } elseif (!is_array($kItem)) {
                $kdB = strtoupper(trim((string)$kKey));
                $kdK = trim((string)$kItem);
            } else {
                $kdB = strtoupper(trim((string)$kKey));
                $kdK = implode(',', $kItem);
            }
            if ($kdB !== '' && $kdK !== '') {
                if (!isset($arrKol[$kdB])) $arrKol[$kdB] = [];
                foreach (explode(',', $kdK) as $sk) {
                    $skC = strtoupper(trim($sk));
                    if ($skC !== '' && !in_array($skC, $arrKol[$kdB], true)) {
                        $arrKol[$kdB][] = $skC;
                    }
                }
            }
        }

        // Bangun header matrix: ['#', kolomA, kolomB, ...]
        $kolomMap = [];
        $header = ['#'];
        foreach ($kolomList as $c) {
            $kd = strtoupper(trim((string)($c['kode'] ?? '')));
            $tx = trim((string)($c['teks'] ?? ''));
            if ($kd !== '' && $tx !== '') {
                $kolomMap[$kd] = $tx;
                $header[] = $this->formatTextToHtml($tx);
            }
        }

        $matrix = [$header];
        $hasMultiCheckbox = false;

        foreach ($barisList as $b) {
            $kdBar = strtoupper(trim((string)($b['kode'] ?? '')));
            $txBar = trim((string)($b['teks'] ?? ''));
            if ($kdBar === '' || $txBar === '') continue;

            $row = [$this->formatTextToHtml($txBar)];
            $onesInRow = 0;
            foreach ($kolomMap as $kdKol => $_) {
                $match = isset($arrKol[$kdBar]) && in_array($kdKol, $arrKol[$kdBar], true);
                if ($match) $onesInRow++;
                $row[] = $match ? '1' : '0';
            }
            if ($onesInRow > 1) {
                $hasMultiCheckbox = true;
            }
            $matrix[] = $row;
        }

        $jmlBaris = count($matrix);
        $jmlKolom = count($matrix[0] ?? []);

        return [
            'model'   => ($jmlBaris == $jmlKolom) ? '1' : '2',
            'type'    => $hasMultiCheckbox ? '1' : '2',
            'jawaban' => $matrix
        ];
    }

    /**
     * Sanitasi SVG dari AI dan render langsung menjadi PNG ke `uploads/bank_soal/`.
     * Mengembalikan path relatif `uploads/bank_soal/img_ai_...png` atau null bila gagal.
     */
    protected function renderAndSaveSvgPng(string $rawSvg, int $bankId, string $jenis, int $no): ?string
    {
        $rsvgBin = '/usr/bin/rsvg-convert';
        if (!is_executable($rsvgBin)) {
            $found = trim((string)@shell_exec('which rsvg-convert 2>/dev/null'));
            if ($found === '' || !is_executable($found)) {
                return null;
            }
            $rsvgBin = $found;
        }

        if (!preg_match('/<svg\b[\s\S]*?<\/svg>/i', $rawSvg, $m)) {
            return null;
        }
        $svg = $m[0];

        // Sanitasi ketat terhadap XXE/SSRF/JS
        $svg = preg_replace('/<!DOCTYPE[^>]*>/i', '', $svg);
        $svg = preg_replace('/<!ENTITY[^>]*>/i', '', $svg);
        $svg = preg_replace('/<script\b[\s\S]*?<\/script>/i', '', $svg);
        $svg = preg_replace('/<foreignObject\b[\s\S]*?<\/foreignObject>/i', '', $svg);
        $svg = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);
        $svg = preg_replace('/(?:xlink:)?href\s*=\s*(?:"(?:https?:|file:|javascript:)[^"]*"|\'(?:https?:|file:|javascript:)[^\']*\')/i', '', $svg);

        if (stripos($svg, 'xmlns=') === false) {
            $svg = preg_replace('/<svg\b/i', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
        }

        $svg = preg_replace(
            '/(<svg\b[^>]*>)/i',
            '$1<rect x="0" y="0" width="100%" height="100%" fill="#ffffff"/>',
            $svg,
            1
        );

        libxml_use_internal_errors(true);
        $testDom = new DOMDocument();
        $isValidXml = $testDom->loadXML($svg);
        libxml_clear_errors();
        if (!$isValidXml) {
            return null;
        }

        $baseTmp = tempnam(sys_get_temp_dir(), 'cbt_direct_svg_');
        if ($baseTmp === false) return null;
        $svgFile = $baseTmp . '.svg';
        @unlink($baseTmp);
        file_put_contents($svgFile, $svg);

        try {
            $hex = bin2hex(random_bytes(8));
        } catch (Exception $e) {
            $hex = uniqid();
        }
        $fileName = "img_ai_{$bankId}_{$jenis}_{$no}_{$hex}.png";
        $destPath = FCPATH . 'uploads/bank_soal/' . $fileName;

        $cmd = escapeshellcmd($rsvgBin)
            . ' -w 680 -f png -o ' . escapeshellarg($destPath)
            . ' ' . escapeshellarg($svgFile) . ' 2>/dev/null';
        @exec($cmd, $outLines, $exitCode);
        @unlink($svgFile);

        if ($exitCode === 0 && file_exists($destPath) && filesize($destPath) > 200) {
            @chmod($destPath, 0664);
            return 'uploads/bank_soal/' . $fileName;
        }

        @unlink($destPath);
        return null;
    }
}
