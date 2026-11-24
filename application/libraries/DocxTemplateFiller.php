<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * DocxTemplateFiller
 * Pengisi Dokumen Template .docx Master GarudaCBT menggunakan PHP Native (ZipArchive + DOMDocument + DOMXPath)
 * Mempertahankan 100% styling, border, lebar kolom, dan vMerge bawaan Template Soal GarudaCBT,
 * serta mendukung:
 * - Gambar / Grafik / Diagram ilmiah tertanam (SVG -> PNG HD via rsvg-convert -> word/media/ + <w:drawing>)
 * - Tabel stimulus native OOXML (<w:tbl> di dalam sel soal -> table-inner di Import Soal GarudaCBT)
 * - Paragraf teks Arab berharakat RTL (<w:bidi/> + <w:rtl/>) terpisah dari teks Bahasa Indonesia (LTR)
 */
class DocxTemplateFiller
{
    const NS_W    = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    const NS_XML  = 'http://www.w3.org/XML/1998/namespace';
    const NS_R    = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    const NS_WP   = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';
    const NS_A    = 'http://schemas.openxmlformats.org/drawingml/2006/main';
    const NS_PIC  = 'http://schemas.openxmlformats.org/drawingml/2006/picture';
    const NS_CT   = 'http://schemas.openxmlformats.org/package/2006/content-types';
    const NS_RELS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /** @var array Daftar gambar PNG yang ditambahkan selama generate() */
    protected $embeddedImages = [];
    /** @var int Counter unik docPr id untuk <w:drawing> */
    protected $drawingIdCounter = 1000;

    /**
     * Generate file .docx dari template master dan mengisinya dengan data soal.
     *
     * @param string $templatePath Path absolut ke file template master .docx
     * @param string $outputPath   Path absolut tujuan file .docx hasil generate
     * @param array  $data         Data soal terstruktur (pg_tunggal, pg_kompleks, menjodohkan, isian_singkat, uraian)
     * @param int    $opsiPg       Jumlah opsi PG (3, 4, 5)
     * @throws Exception
     */
    public function generate(string $templatePath, string $outputPath, array $data, int $opsiPg = 5): void
    {
        $this->embeddedImages = [];
        $this->drawingIdCounter = 1000;

        if (!file_exists($templatePath)) {
            throw new Exception("File template master .docx tidak ditemukan di: " . $templatePath);
        }

        if (!copy($templatePath, $outputPath)) {
            throw new Exception("Gagal menyalin file template ke: " . $outputPath);
        }

        $zip = new ZipArchive();
        $res = $zip->open($outputPath);
        if ($res !== TRUE) {
            throw new Exception("Gagal membuka file ZIP .docx (Kode error: " . $res . ")");
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        if ($xmlContent === FALSE) {
            $zip->close();
            throw new Exception("Gagal membaca word/document.xml dari file template docx.");
        }

        $doc = new DOMDocument();
        $doc->preserveWhiteSpace = true;
        $doc->formatOutput = false;
        libxml_use_internal_errors(true);
        if (!$doc->loadXML($xmlContent)) {
            $zip->close();
            libxml_clear_errors();
            throw new Exception("word/document.xml pada template tidak dapat diparse sebagai XML valid.");
        }
        libxml_clear_errors();

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('w', self::NS_W);

        $tables = $xpath->query('//w:body/w:tbl');
        if ($tables->length < 5) {
            $zip->close();
            throw new Exception("Jumlah tabel di dalam template kurang dari 5 (Ditemukan: " . $tables->length . "). Format template tidak sesuai.");
        }

        // Proses 5 tabel soal
        $this->processTable0PgTunggal($doc, $xpath, $tables->item(0), $data['pg_tunggal'] ?? [], $opsiPg);
        $this->processTable1PgKompleks($doc, $xpath, $tables->item(1), $data['pg_kompleks'] ?? []);
        $this->processTable2Menjodohkan($doc, $xpath, $tables->item(2), $data['menjodohkan'] ?? []);
        $this->processTable3IsianSingkat($doc, $xpath, $tables->item(3), $data['isian_singkat'] ?? []);
        $this->processTable4Uraian($doc, $xpath, $tables->item(4), $data['uraian'] ?? []);

        // Jika ada gambar PNG yang disematkan, tulis ke ZIP + perbarui rels & Content_Types
        if (!empty($this->embeddedImages)) {
            $this->writeEmbeddedImagesToZip($zip);
        }

        // Simpan word/document.xml
        $newXml = $doc->saveXML();
        $zip->addFromString('word/document.xml', $newXml);
        $zip->close();
    }

    /**
     * Tabel 0: Pilihan Ganda Tunggal (JENIS = 1)
     */
    protected function processTable0PgTunggal(DOMDocument $doc, DOMXPath $xpath, DOMElement $tbl, array $soalList, int $opsiPg): void
    {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows->length < 6) return;

        $protoRows = [];
        for ($r = 1; $r <= 5; $r++) {
            $protoRows[$r] = $rows->item($r)->cloneNode(true);
        }

        for ($r = $rows->length - 1; $r >= 1; $r--) {
            $tbl->removeChild($rows->item($r));
        }

        if (empty($soalList)) {
            return;
        }

        $letters = ['A', 'B', 'C', 'D', 'E'];

        foreach ($soalList as $idx => $soal) {
            $noStr   = (string)($idx + 1);
            $opsiMap = $soal['opsi'] ?? [];
            $kunci   = strtoupper(trim($soal['kunci'] ?? ''));

            for ($optIdx = 0; $optIdx < 5; $optIdx++) {
                $letter = $letters[$optIdx];
                $tr = $protoRows[$optIdx + 1]->cloneNode(true);
                $cells = $xpath->query('./w:tc', $tr);

                if ($optIdx === 0) {
                    if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), $noStr);
                    if ($cells->item(1)) $this->setSoalCellContent($doc, $cells->item(1), $soal);
                    if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '1');
                    if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), 'A');

                    $jawabA = $opsiMap['A'] ?? '';
                    if ($cells->item(4)) $this->setCellText($doc, $cells->item(4), (string)$jawabA);
                    if ($cells->item(5)) $this->setCellText($doc, $cells->item(5), ($kunci === 'A' ? 'v' : ''));
                } else {
                    if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), '');
                    if ($cells->item(1)) $this->setCellText($doc, $cells->item(1), '');
                    if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '');
                    if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), $letter);

                    $isOpsiAktif = ($optIdx < $opsiPg);
                    $jawabTeks   = $isOpsiAktif ? (string)($opsiMap[$letter] ?? '') : '';
                    $isKunci     = $isOpsiAktif && ($kunci === $letter);

                    if ($cells->item(4)) $this->setCellText($doc, $cells->item(4), $jawabTeks);
                    if ($cells->item(5)) $this->setCellText($doc, $cells->item(5), ($isKunci ? 'v' : ''));
                }

                $tbl->appendChild($tr);
            }
        }
    }

    /**
     * Tabel 1: Pilihan Ganda Kompleks (JENIS = 2)
     */
    protected function processTable1PgKompleks(DOMDocument $doc, DOMXPath $xpath, DOMElement $tbl, array $soalList): void
    {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows->length < 3) return;

        $protoRow1 = $rows->item(1)->cloneNode(true);
        $protoRow2 = $rows->item(2)->cloneNode(true);

        for ($r = $rows->length - 1; $r >= 1; $r--) {
            $tbl->removeChild($rows->item($r));
        }

        if (empty($soalList)) {
            return;
        }

        $defaultLetters = ['A', 'B', 'C', 'D', 'E'];

        foreach ($soalList as $idx => $soal) {
            $noStr    = (string)($idx + 1);
            $opsiMap  = $soal['opsi'] ?? [];
            $kunciArr = $soal['kunci'] ?? [];
            if (!is_array($kunciArr)) {
                $kunciArr = explode(',', (string)$kunciArr);
            }
            $kunciArr = array_map('strtoupper', array_map('trim', $kunciArr));

            $opsiKeys = array_keys($opsiMap);
            if (empty($opsiKeys)) {
                $opsiKeys = ['A', 'B', 'C', 'D'];
            }

            foreach ($opsiKeys as $optIdx => $key) {
                $huruf = strtoupper(trim((string)$key));
                if (is_numeric($huruf) && isset($defaultLetters[$huruf])) {
                    $huruf = $defaultLetters[$huruf];
                }
                $teksOpsi  = (string)($opsiMap[$key] ?? '');
                $isCorrect = in_array($huruf, $kunciArr);

                if ($optIdx === 0) {
                    $tr = $protoRow1->cloneNode(true);
                    $cells = $xpath->query('./w:tc', $tr);
                    if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), $noStr);
                    if ($cells->item(1)) $this->setSoalCellContent($doc, $cells->item(1), $soal);
                    if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '2');
                    if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), $huruf);
                    if ($cells->item(4)) $this->setCellText($doc, $cells->item(4), $teksOpsi);
                    if ($cells->item(5)) $this->setCellText($doc, $cells->item(5), ($isCorrect ? 'v' : ''));
                } else {
                    $tr = $protoRow2->cloneNode(true);
                    $cells = $xpath->query('./w:tc', $tr);
                    if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), '');
                    if ($cells->item(1)) $this->setCellText($doc, $cells->item(1), '');
                    if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '');
                    if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), $huruf);
                    if ($cells->item(4)) $this->setCellText($doc, $cells->item(4), $teksOpsi);
                    if ($cells->item(5)) $this->setCellText($doc, $cells->item(5), ($isCorrect ? 'v' : ''));
                }

                $tbl->appendChild($tr);
            }
        }
    }

    /**
     * Tabel 2: Soal Menjodohkan (JENIS = 3)
     * 2 BARIS HEADER (Row 0 & Row 1) — JANGAN DIHAPUS!
     */
    protected function processTable2Menjodohkan(DOMDocument $doc, DOMXPath $xpath, DOMElement $tbl, array $soalList): void
    {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows->length < 4) return;

        $protoRow1 = $rows->item(2)->cloneNode(true);
        $protoRow2 = $rows->item(3)->cloneNode(true);

        for ($r = $rows->length - 1; $r >= 2; $r--) {
            $tbl->removeChild($rows->item($r));
        }

        if (empty($soalList)) {
            return;
        }

        foreach ($soalList as $idx => $soal) {
            $noStr = (string)($idx + 1);

            $barisList = array_values($soal['baris'] ?? []);
            $kolomList = array_values($soal['kolom'] ?? []);

            // Defense-in-depth: kelompokkan kunci berdasarkan kode_baris
            $kunciGrouped = [];
            foreach (($soal['kunci'] ?? []) as $kKey => $kItem) {
                $kdB = '';
                $kdK = '';
                if (is_array($kItem) && (isset($kItem['kode_baris']) || isset($kItem['baris']))) {
                    $kdB = trim((string)($kItem['kode_baris'] ?? ($kItem['baris'] ?? '')));
                    $rawKol = $kItem['kode_kolom'] ?? ($kItem['kolom'] ?? '');
                    $kdK = is_array($rawKol) ? implode(',', $rawKol) : trim((string)$rawKol);
                } elseif (!is_array($kItem)) {
                    $kdB = trim((string)$kKey);
                    $kdK = trim((string)$kItem);
                } else {
                    $kdB = trim((string)$kKey);
                    $kdK = implode(',', $kItem);
                }

                if ($kdB !== '' && $kdK !== '') {
                    if (!isset($kunciGrouped[$kdB])) {
                        $kunciGrouped[$kdB] = [];
                    }
                    foreach (explode(',', $kdK) as $sk) {
                        $skClean = strtoupper(trim($sk));
                        if ($skClean !== '' && !in_array($skClean, $kunciGrouped[$kdB])) {
                            $kunciGrouped[$kdB][] = $skClean;
                        }
                    }
                }
            }
            $kunciList = [];
            foreach ($kunciGrouped as $kdB => $kdKArr) {
                $kunciList[] = [
                    'kode_baris' => $kdB,
                    'kode_kolom' => implode(',', $kdKArr)
                ];
            }

            $maxLines = max(count($barisList), count($kolomList), count($kunciList), 1);

            for ($line = 0; $line < $maxLines; $line++) {
                $isFirst = ($line === 0);
                $tr = $isFirst ? $protoRow1->cloneNode(true) : $protoRow2->cloneNode(true);
                $cells = $xpath->query('./w:tc', $tr);

                if ($isFirst) {
                    if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), $noStr);
                    if ($cells->item(1)) $this->setSoalCellContent($doc, $cells->item(1), $soal);
                    if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '3');
                } else {
                    if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), '');
                    if ($cells->item(1)) $this->setCellText($doc, $cells->item(1), '');
                    if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '');
                }

                $kdBaris = isset($barisList[$line]['kode']) ? (string)$barisList[$line]['kode'] : '';
                $nmBaris = isset($barisList[$line]['teks']) ? (string)$barisList[$line]['teks'] : '';
                if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), $kdBaris);
                if ($cells->item(4)) $this->setCellText($doc, $cells->item(4), $nmBaris);

                $kdKolom = isset($kolomList[$line]['kode']) ? (string)$kolomList[$line]['kode'] : '';
                $nmKolom = isset($kolomList[$line]['teks']) ? (string)$kolomList[$line]['teks'] : '';
                if ($cells->item(5)) $this->setCellText($doc, $cells->item(5), $kdKolom);
                if ($cells->item(6)) $this->setCellText($doc, $cells->item(6), $nmKolom);

                $kdBKunci = isset($kunciList[$line]['kode_baris']) ? (string)$kunciList[$line]['kode_baris'] : '';
                $kdKKunci = isset($kunciList[$line]['kode_kolom']) ? (string)$kunciList[$line]['kode_kolom'] : '';
                if ($cells->item(7)) $this->setCellText($doc, $cells->item(7), $kdBKunci);
                if ($cells->item(8)) $this->setCellText($doc, $cells->item(8), $kdKKunci);

                $tbl->appendChild($tr);
            }
        }
    }

    /**
     * Tabel 3: Soal Isian Singkat (JENIS = 4)
     */
    protected function processTable3IsianSingkat(DOMDocument $doc, DOMXPath $xpath, DOMElement $tbl, array $soalList): void
    {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows->length < 2) return;

        $protoRow = $rows->item(1)->cloneNode(true);

        for ($r = $rows->length - 1; $r >= 1; $r--) {
            $tbl->removeChild($rows->item($r));
        }

        if (empty($soalList)) {
            return;
        }

        foreach ($soalList as $idx => $soal) {
            $noStr   = (string)($idx + 1);
            $jawaban = $soal['kunci'] ?? '';

            $tr = $protoRow->cloneNode(true);
            $cells = $xpath->query('./w:tc', $tr);

            if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), $noStr);
            if ($cells->item(1)) $this->setSoalCellContent($doc, $cells->item(1), $soal);
            if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '4');
            if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), (string)$jawaban);

            $tbl->appendChild($tr);
        }
    }

    /**
     * Tabel 4: Soal Uraian / Essai (JENIS = 5)
     */
    protected function processTable4Uraian(DOMDocument $doc, DOMXPath $xpath, DOMElement $tbl, array $soalList): void
    {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows->length < 2) return;

        $protoRow = $rows->item(1)->cloneNode(true);

        for ($r = $rows->length - 1; $r >= 1; $r--) {
            $tbl->removeChild($rows->item($r));
        }

        if (empty($soalList)) {
            return;
        }

        foreach ($soalList as $idx => $soal) {
            $noStr   = (string)($idx + 1);
            $jawaban = $soal['kunci'] ?? '';

            $tr = $protoRow->cloneNode(true);
            $cells = $xpath->query('./w:tc', $tr);

            if ($cells->item(0)) $this->setCellText($doc, $cells->item(0), $noStr);
            if ($cells->item(1)) $this->setSoalCellContent($doc, $cells->item(1), $soal);
            if ($cells->item(2)) $this->setCellText($doc, $cells->item(2), '5');
            if ($cells->item(3)) $this->setCellText($doc, $cells->item(3), (string)$jawaban);

            $tbl->appendChild($tr);
        }
    }

    /**
     * Mengisi konten lengkap sel SOAL:
     * 1. Gambar/Grafik/Diagram (jika ada `gambar_svg`)
     * 2. Tabel Stimulus (jika ada `tabel`)
     * 3. Teks soal (mendukung paragraf Arab RTL terpisah & teks Indonesia LTR)
     */
    protected function setSoalCellContent(DOMDocument $doc, DOMElement $tc, array $soal): void
    {
        $teksSoal = (string)($soal['soal'] ?? '');
        $svgCode  = isset($soal['gambar_svg']) ? trim((string)$soal['gambar_svg']) : '';
        $caption  = isset($soal['gambar_keterangan']) ? trim((string)$soal['gambar_keterangan']) : '';
        $tabel    = (isset($soal['tabel']) && is_array($soal['tabel'])) ? $soal['tabel'] : null;

        $hasMedia = ($svgCode !== '' || (!empty($tabel['header']) || !empty($tabel['rows'])));

        if (!$hasMedia) {
            $this->setCellText($doc, $tc, $teksSoal);
            return;
        }

        // Ambil template <w:pPr> & <w:rPr> dari paragraf pertama sebelum membersihkan sel
        list($pPrClone, $rPrClone) = $this->extractCellStyleClones($tc);
        $this->clearCellChildrenExceptTcPr($tc);

        // 1. Render dan sisipkan gambar SVG -> PNG jika ada
        if ($svgCode !== '') {
            $imgInfo = $this->renderSvgToEmbeddedImage($svgCode);
            if ($imgInfo !== null) {
                $this->appendImageParagraph($doc, $tc, $imgInfo);
                if ($caption !== '') {
                    $this->appendCaptionParagraph($doc, $tc, $caption, $rPrClone);
                }
            }
        }

        // 2. Sisipkan tabel stimulus jika ada
        if ($tabel !== null && (!empty($tabel['header']) || !empty($tabel['rows']))) {
            $this->appendInnerTable($doc, $tc, $tabel, $rPrClone);
        }

        // 3. Sisipkan teks soal (otomatis menangani paragraf Arab RTL vs LTR & memastikan <w:tc> selalu diakhiri <w:p>)
        $this->appendFormattedTextParagraphs($doc, $tc, $teksSoal, $pPrClone, $rPrClone);
    }

    /**
     * Mengambil clone <w:pPr> dan <w:rPr> dari sel template.
     */
    protected function extractCellStyleClones(DOMElement $tc): array
    {
        $pPrClone = null;
        $rPrClone = null;
        $pNodes = $tc->getElementsByTagNameNS(self::NS_W, 'p');

        if ($pNodes->length > 0) {
            $p = $pNodes->item(0);
            $pPrNodes = $p->getElementsByTagNameNS(self::NS_W, 'pPr');
            if ($pPrNodes->length > 0) {
                $pPrClone = $pPrNodes->item(0)->cloneNode(true);
                $rPrInside = $pPrClone->getElementsByTagNameNS(self::NS_W, 'rPr');
                if ($rPrInside->length > 0) {
                    $rPrClone = $rPrInside->item(0)->cloneNode(true);
                }
            }
            if ($rPrClone === null) {
                $rPrNodes = $p->getElementsByTagNameNS(self::NS_W, 'rPr');
                if ($rPrNodes->length > 0) {
                    $rPrClone = $rPrNodes->item(0)->cloneNode(true);
                }
            }
        }

        return [$pPrClone, $rPrClone];
    }

    /**
     * Hapus semua child di dalam <w:tc> kecuali <w:tcPr>.
     */
    protected function clearCellChildrenExceptTcPr(DOMElement $tc): void
    {
        $toRemove = [];
        foreach ($tc->childNodes as $child) {
            if (!($child instanceof DOMElement && $child->localName === 'tcPr')) {
                $toRemove[] = $child;
            }
        }
        foreach ($toRemove as $node) {
            $tc->removeChild($node);
        }
    }

    /**
     * Mengisi teks ke dalam sebuah sel <w:tc> Word.
     * - Jika mengandung baris Arab murni/campuran yang dipisah newline, baris Arab ditempatkan pada
     *   paragraf <w:p> tersendiri ber-RTL (<w:bidi/> + <w:rtl/> + 16pt) agar rapi di Word & import.php.
     * - Jika tidak mengandung baris Arab terpisah, tetap mempertahankan 1 paragraf + <w:br/> seperti standar.
     */
    protected function setCellText(DOMDocument $doc, DOMElement $tc, string $text): void
    {
        list($pPrClone, $rPrClone) = $this->extractCellStyleClones($tc);
        $this->clearCellChildrenExceptTcPr($tc);
        $this->appendFormattedTextParagraphs($doc, $tc, $text, $pPrClone, $rPrClone);
    }

    /**
     * Menambahkan paragraf teks terformat ke dalam <w:tc>.
     * Baris yang mengandung teks Arab (\u0600-\u06FF) dipisah ke paragraf RTL tersendiri
     * jika ada baris lain di sekitarnya, sehingga GarudaCBT import.php hanya menerapkan RTL
     * pada paragraf ayat/hadits dan bukan pada pertanyaan Bahasa Indonesia.
     */
    protected function appendFormattedTextParagraphs(
        DOMDocument $doc,
        DOMElement $tc,
        string $text,
        ?DOMNode $pPrClone,
        ?DOMNode $rPrClone
    ): void {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $hasArabic = (bool)preg_match('/[\x{0600}-\x{06FF}]/u', $text);

        // Kasus 1: Tidak ada teks Arab -> 1 paragraf tunggal dengan <w:br/> untuk multi-baris
        if (!$hasArabic) {
            $this->appendSingleLtrParagraph($doc, $tc, $lines, $pPrClone, $rPrClone);
            return;
        }

        // Kasus 2: Ada teks Arab -> kelompokkan baris LTR berurutan, dan pisahkan baris Arab ke <w:p> RTL sendiri
        $ltrBuffer = [];
        $appendedAny = false;

        foreach ($lines as $line) {
            $isArabicLine = $this->isPrimaryArabicLine($line);
            if ($isArabicLine) {
                if (!empty($ltrBuffer)) {
                    $this->appendSingleLtrParagraph($doc, $tc, $ltrBuffer, $pPrClone, $rPrClone);
                    $ltrBuffer = [];
                    $appendedAny = true;
                }
                $this->appendArabicRtlParagraph($doc, $tc, $line, $rPrClone);
                $appendedAny = true;
            } else {
                $ltrBuffer[] = $line;
            }
        }

        if (!empty($ltrBuffer) || !$appendedAny) {
            $this->appendSingleLtrParagraph($doc, $tc, $ltrBuffer ?: [''], $pPrClone, $rPrClone);
        }
    }

    /**
     * Deteksi apakah sebuah baris dominan / berupa kutipan teks Arab (ayat Al-Qur'an / Hadits).
     */
    protected function isPrimaryArabicLine(string $line): bool
    {
        $trimmed = trim($line);
        if ($trimmed === '') {
            return false;
        }
        $arabicCount = preg_match_all('/[\x{0600}-\x{06FF}]/u', $trimmed);
        if ($arabicCount === 0) {
            return false;
        }
        $latinCount = preg_match_all('/[A-Za-z]/', $trimmed);
        // Dianggap baris Arab RTL jika jumlah huruf Arab >= 4 dan dominan dibanding huruf Latin
        return ($arabicCount >= 4 && $arabicCount >= $latinCount);
    }

    /**
     * Membuat 1 paragraf LTR dengan dukungan multi-baris <w:br/>.
     */
    protected function appendSingleLtrParagraph(
        DOMDocument $doc,
        DOMElement $tc,
        array $lines,
        ?DOMNode $pPrClone,
        ?DOMNode $rPrClone
    ): void {
        $p = $doc->createElementNS(self::NS_W, 'w:p');
        if ($pPrClone !== null) {
            $p->appendChild($pPrClone->cloneNode(true));
        }

        $r = $doc->createElementNS(self::NS_W, 'w:r');
        if ($rPrClone !== null) {
            $r->appendChild($rPrClone->cloneNode(true));
        }

        foreach (array_values($lines) as $i => $line) {
            if ($i > 0) {
                $r->appendChild($doc->createElementNS(self::NS_W, 'w:br'));
            }
            $t = $doc->createElementNS(self::NS_W, 'w:t');
            $t->setAttributeNS(self::NS_XML, 'xml:space', 'preserve');
            $t->appendChild($doc->createTextNode((string)$line));
            $r->appendChild($t);
        }

        $p->appendChild($r);
        $tc->appendChild($p);
    }

    /**
     * Membuat 1 paragraf Arab RTL (<w:bidi/>, rata kanan, font 16pt) agar tampil sangat jelas
     * di Microsoft Word maupun di parser import.php GarudaCBT.
     */
    protected function appendArabicRtlParagraph(DOMDocument $doc, DOMElement $tc, string $line, ?DOMNode $rPrClone): void
    {
        $p = $doc->createElementNS(self::NS_W, 'w:p');

        $pPr = $doc->createElementNS(self::NS_W, 'w:pPr');
        $pPr->appendChild($doc->createElementNS(self::NS_W, 'w:bidi'));
        $jc = $doc->createElementNS(self::NS_W, 'w:jc');
        $jc->setAttributeNS(self::NS_W, 'w:val', 'right');
        $pPr->appendChild($jc);
        $spacing = $doc->createElementNS(self::NS_W, 'w:spacing');
        $spacing->setAttributeNS(self::NS_W, 'w:before', '80');
        $spacing->setAttributeNS(self::NS_W, 'w:after', '80');
        $pPr->appendChild($spacing);
        $p->appendChild($pPr);

        $r = $doc->createElementNS(self::NS_W, 'w:r');
        $rPr = $doc->createElementNS(self::NS_W, 'w:rPr');
        $rFonts = $doc->createElementNS(self::NS_W, 'w:rFonts');
        $rFonts->setAttributeNS(self::NS_W, 'w:cs', 'Traditional Arabic');
        $rPr->appendChild($rFonts);
        $rPr->appendChild($doc->createElementNS(self::NS_W, 'w:rtl'));
        $sz = $doc->createElementNS(self::NS_W, 'w:sz');
        $sz->setAttributeNS(self::NS_W, 'w:val', '32'); // 16pt
        $rPr->appendChild($sz);
        $szCs = $doc->createElementNS(self::NS_W, 'w:szCs');
        $szCs->setAttributeNS(self::NS_W, 'w:val', '32'); // 16pt
        $rPr->appendChild($szCs);
        $r->appendChild($rPr);

        $t = $doc->createElementNS(self::NS_W, 'w:t');
        $t->setAttributeNS(self::NS_XML, 'xml:space', 'preserve');
        $t->appendChild($doc->createTextNode(trim($line)));
        $r->appendChild($t);

        $p->appendChild($r);
        $tc->appendChild($p);
    }

    /**
     * Menyisipkan tabel stimulus native OOXML (<w:tbl>) di dalam sel SOAL.
     */
    protected function appendInnerTable(DOMDocument $doc, DOMElement $tc, array $tabel, ?DOMNode $rPrClone): void
    {
        $headers = isset($tabel['header']) && is_array($tabel['header']) ? array_values($tabel['header']) : [];
        $rows    = isset($tabel['rows']) && is_array($tabel['rows']) ? array_values($tabel['rows']) : [];

        $colCount = count($headers);
        foreach ($rows as $row) {
            if (is_array($row)) {
                $colCount = max($colCount, count($row));
            }
        }
        if ($colCount <= 0) {
            return;
        }

        $tbl = $doc->createElementNS(self::NS_W, 'w:tbl');

        // Table properties (border single + width 100%)
        $tblPr = $doc->createElementNS(self::NS_W, 'w:tblPr');
        $tblW = $doc->createElementNS(self::NS_W, 'w:tblW');
        $tblW->setAttributeNS(self::NS_W, 'w:w', '5000');
        $tblW->setAttributeNS(self::NS_W, 'w:type', 'pct');
        $tblPr->appendChild($tblW);

        $borders = $doc->createElementNS(self::NS_W, 'w:tblBorders');
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
            $b = $doc->createElementNS(self::NS_W, 'w:' . $side);
            $b->setAttributeNS(self::NS_W, 'w:val', 'single');
            $b->setAttributeNS(self::NS_W, 'w:sz', '4');
            $b->setAttributeNS(self::NS_W, 'w:space', '0');
            $b->setAttributeNS(self::NS_W, 'w:color', '555555');
            $borders->appendChild($b);
        }
        $tblPr->appendChild($borders);

        $tblCellMar = $doc->createElementNS(self::NS_W, 'w:tblCellMar');
        foreach (['top' => '40', 'left' => '80', 'bottom' => '40', 'right' => '80'] as $side => $val) {
            $m = $doc->createElementNS(self::NS_W, 'w:' . $side);
            $m->setAttributeNS(self::NS_W, 'w:w', $val);
            $m->setAttributeNS(self::NS_W, 'w:type', 'dxa');
            $tblCellMar->appendChild($m);
        }
        $tblPr->appendChild($tblCellMar);
        $tbl->appendChild($tblPr);

        // Baris header
        if (!empty($headers)) {
            $tr = $doc->createElementNS(self::NS_W, 'w:tr');
            for ($c = 0; $c < $colCount; $c++) {
                $cellText = isset($headers[$c]) ? (string)$headers[$c] : '';
                $tr->appendChild($this->buildInnerTableCell($doc, $cellText, true, $rPrClone));
            }
            $tbl->appendChild($tr);
        }

        // Baris data
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $rowVals = array_values($row);
            $tr = $doc->createElementNS(self::NS_W, 'w:tr');
            for ($c = 0; $c < $colCount; $c++) {
                $cellText = isset($rowVals[$c]) ? (string)$rowVals[$c] : '';
                $tr->appendChild($this->buildInnerTableCell($doc, $cellText, false, $rPrClone));
            }
            $tbl->appendChild($tr);
        }

        $tc->appendChild($tbl);
    }

    /**
     * Membuat satu sel <w:tc> untuk tabel stimulus di dalam soal.
     */
    protected function buildInnerTableCell(DOMDocument $doc, string $text, bool $isHeader, ?DOMNode $rPrClone): DOMElement
    {
        $cell = $doc->createElementNS(self::NS_W, 'w:tc');
        $tcPr = $doc->createElementNS(self::NS_W, 'w:tcPr');
        if ($isHeader) {
            $shd = $doc->createElementNS(self::NS_W, 'w:shd');
            $shd->setAttributeNS(self::NS_W, 'w:val', 'clear');
            $shd->setAttributeNS(self::NS_W, 'w:color', 'auto');
            $shd->setAttributeNS(self::NS_W, 'w:fill', 'EAEAEA');
            $tcPr->appendChild($shd);
        }
        $cell->appendChild($tcPr);

        $p = $doc->createElementNS(self::NS_W, 'w:p');
        if ($isHeader) {
            $pPr = $doc->createElementNS(self::NS_W, 'w:pPr');
            $jc = $doc->createElementNS(self::NS_W, 'w:jc');
            $jc->setAttributeNS(self::NS_W, 'w:val', 'center');
            $pPr->appendChild($jc);
            $p->appendChild($pPr);
        }

        $r = $doc->createElementNS(self::NS_W, 'w:r');
        $rPr = ($rPrClone !== null) ? $rPrClone->cloneNode(true) : $doc->createElementNS(self::NS_W, 'w:rPr');
        if ($isHeader) {
            $rPr->appendChild($doc->createElementNS(self::NS_W, 'w:b'));
        }
        $r->appendChild($rPr);

        $t = $doc->createElementNS(self::NS_W, 'w:t');
        $t->setAttributeNS(self::NS_XML, 'xml:space', 'preserve');
        $t->appendChild($doc->createTextNode($text));
        $r->appendChild($t);

        $p->appendChild($r);
        $cell->appendChild($p);
        return $cell;
    }

    /**
     * Sanitasi SVG dari AI dan render menjadi PNG HD via rsvg-convert (PHP Native proc/exec).
     * Mengembalikan metadata gambar (rId, target, pngBytes, widthPx, heightPx) atau null jika gagal.
     */
    protected function renderSvgToEmbeddedImage(string $rawSvg): ?array
    {
        $rsvgBin = '/usr/bin/rsvg-convert';
        if (!is_executable($rsvgBin)) {
            $found = trim((string)@shell_exec('which rsvg-convert 2>/dev/null'));
            if ($found === '' || !is_executable($found)) {
                return null;
            }
            $rsvgBin = $found;
        }

        // Ekstrak blok <svg ...>...</svg>
        if (!preg_match('/<svg\b[\s\S]*?<\/svg>/i', $rawSvg, $m)) {
            return null;
        }
        $svg = $m[0];

        // Sanitasi ketat terhadap elemen/atribut berbahaya (XXE/SSRF/JS)
        $svg = preg_replace('/<!DOCTYPE[^>]*>/i', '', $svg);
        $svg = preg_replace('/<!ENTITY[^>]*>/i', '', $svg);
        $svg = preg_replace('/<script\b[\s\S]*?<\/script>/i', '', $svg);
        $svg = preg_replace('/<foreignObject\b[\s\S]*?<\/foreignObject>/i', '', $svg);
        $svg = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);
        $svg = preg_replace('/(?:xlink:)?href\s*=\s*(?:"(?:https?:|file:|javascript:)[^"]*"|\'(?:https?:|file:|javascript:)[^\']*\')/i', '', $svg);

        // Pastikan xmlns SVG ada
        if (stripos($svg, 'xmlns=') === false) {
            $svg = preg_replace('/<svg\b/i', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
        }

        // Tambahkan latar belakang putih tepat setelah tag pembuka <svg ...> agar tidak transparan gelap
        $svg = preg_replace(
            '/(<svg\b[^>]*>)/i',
            '$1<rect x="0" y="0" width="100%" height="100%" fill="#ffffff"/>',
            $svg,
            1
        );

        // Validasi XML sebelum dirender agar rsvg-convert tidak gagal oleh tag rusak
        libxml_use_internal_errors(true);
        $testDom = new DOMDocument();
        $isValidXml = $testDom->loadXML($svg);
        libxml_clear_errors();
        if (!$isValidXml) {
            return null;
        }

        $baseTmp = tempnam(sys_get_temp_dir(), 'cbt_svg_');
        if ($baseTmp === false) {
            return null;
        }
        $svgFile = $baseTmp . '.svg';
        $pngFile = $baseTmp . '.png';
        @unlink($baseTmp);

        file_put_contents($svgFile, $svg);

        $cmd = escapeshellcmd($rsvgBin)
            . ' -w 680 -f png -o ' . escapeshellarg($pngFile)
            . ' ' . escapeshellarg($svgFile) . ' 2>/dev/null';
        @exec($cmd, $outLines, $exitCode);

        $result = null;
        if ($exitCode === 0 && file_exists($pngFile) && filesize($pngFile) > 200) {
            $pngBytes = file_get_contents($pngFile);
            $size = @getimagesize($pngFile);
            if ($pngBytes !== false && is_array($size) && $size[0] > 0 && $size[1] > 0) {
                $imgIndex = count($this->embeddedImages) + 1;
                $rId = 'rIdAiImg' . $imgIndex;
                $fileName = 'ai_img_' . $imgIndex . '.png';
                $result = [
                    'rId'      => $rId,
                    'fileName' => $fileName,
                    'target'   => 'media/' . $fileName,
                    'zipPath'  => 'word/media/' . $fileName,
                    'pngBytes' => $pngBytes,
                    'widthPx'  => (int)$size[0],
                    'heightPx' => (int)$size[1]
                ];
                $this->embeddedImages[] = $result;
            }
        }

        @unlink($svgFile);
        @unlink($pngFile);
        return $result;
    }

    /**
     * Menyisipkan paragraf berisi gambar <w:drawing> berdimensi proporsional ke dalam sel SOAL.
     */
    protected function appendImageParagraph(DOMDocument $doc, DOMElement $tc, array $imgInfo): void
    {
        // Konversi piksel ke EMU (1 px ≈ 9525 EMU pada 96 DPI), batasi lebar maks 400px agar pas di kolom SOAL
        $maxWidthPx = 400;
        $wPx = $imgInfo['widthPx'];
        $hPx = $imgInfo['heightPx'];
        if ($wPx > $maxWidthPx) {
            $scale = $maxWidthPx / $wPx;
            $wPx = $maxWidthPx;
            $hPx = (int)round($hPx * $scale);
        }
        // Batasi juga tinggi maks 340px
        if ($hPx > 340) {
            $scale = 340 / $hPx;
            $hPx = 340;
            $wPx = (int)round($wPx * $scale);
        }

        $cx = max(1, $wPx) * 9525;
        $cy = max(1, $hPx) * 9525;
        $docPrId = ++$this->drawingIdCounter;

        $p = $doc->createElementNS(self::NS_W, 'w:p');
        $pPr = $doc->createElementNS(self::NS_W, 'w:pPr');
        $jc = $doc->createElementNS(self::NS_W, 'w:jc');
        $jc->setAttributeNS(self::NS_W, 'w:val', 'center');
        $pPr->appendChild($jc);
        $p->appendChild($pPr);

        $r = $doc->createElementNS(self::NS_W, 'w:r');
        $drawing = $doc->createElementNS(self::NS_W, 'w:drawing');

        $inline = $doc->createElementNS(self::NS_WP, 'wp:inline');
        $inline->setAttribute('distT', '0');
        $inline->setAttribute('distB', '0');
        $inline->setAttribute('distL', '0');
        $inline->setAttribute('distR', '0');

        $extent = $doc->createElementNS(self::NS_WP, 'wp:extent');
        $extent->setAttribute('cx', (string)$cx);
        $extent->setAttribute('cy', (string)$cy);
        $inline->appendChild($extent);

        $effectExtent = $doc->createElementNS(self::NS_WP, 'wp:effectExtent');
        $effectExtent->setAttribute('l', '0');
        $effectExtent->setAttribute('t', '0');
        $effectExtent->setAttribute('r', '0');
        $effectExtent->setAttribute('b', '0');
        $inline->appendChild($effectExtent);

        $docPr = $doc->createElementNS(self::NS_WP, 'wp:docPr');
        $docPr->setAttribute('id', (string)$docPrId);
        $docPr->setAttribute('name', 'AI Diagram ' . $docPrId);
        $inline->appendChild($docPr);

        $cNvGraphicFramePr = $doc->createElementNS(self::NS_WP, 'wp:cNvGraphicFramePr');
        $graphicFrameLocks = $doc->createElementNS(self::NS_A, 'a:graphicFrameLocks');
        $graphicFrameLocks->setAttribute('noChangeAspect', '1');
        $cNvGraphicFramePr->appendChild($graphicFrameLocks);
        $inline->appendChild($cNvGraphicFramePr);

        $graphic = $doc->createElementNS(self::NS_A, 'a:graphic');
        $graphicData = $doc->createElementNS(self::NS_A, 'a:graphicData');
        $graphicData->setAttribute('uri', self::NS_PIC);

        $pic = $doc->createElementNS(self::NS_PIC, 'pic:pic');

        $nvPicPr = $doc->createElementNS(self::NS_PIC, 'pic:nvPicPr');
        $cNvPr = $doc->createElementNS(self::NS_PIC, 'pic:cNvPr');
        $cNvPr->setAttribute('id', (string)$docPrId);
        $cNvPr->setAttribute('name', $imgInfo['fileName']);
        $nvPicPr->appendChild($cNvPr);
        $nvPicPr->appendChild($doc->createElementNS(self::NS_PIC, 'pic:cNvPicPr'));
        $pic->appendChild($nvPicPr);

        $blipFill = $doc->createElementNS(self::NS_PIC, 'pic:blipFill');
        $blip = $doc->createElementNS(self::NS_A, 'a:blip');
        $blip->setAttributeNS(self::NS_R, 'r:embed', $imgInfo['rId']);
        $blipFill->appendChild($blip);
        $stretch = $doc->createElementNS(self::NS_A, 'a:stretch');
        $stretch->appendChild($doc->createElementNS(self::NS_A, 'a:fillRect'));
        $blipFill->appendChild($stretch);
        $pic->appendChild($blipFill);

        $spPr = $doc->createElementNS(self::NS_PIC, 'pic:spPr');
        $xfrm = $doc->createElementNS(self::NS_A, 'a:xfrm');
        $off = $doc->createElementNS(self::NS_A, 'a:off');
        $off->setAttribute('x', '0');
        $off->setAttribute('y', '0');
        $xfrm->appendChild($off);
        $ext = $doc->createElementNS(self::NS_A, 'a:ext');
        $ext->setAttribute('cx', (string)$cx);
        $ext->setAttribute('cy', (string)$cy);
        $xfrm->appendChild($ext);
        $spPr->appendChild($xfrm);
        $prstGeom = $doc->createElementNS(self::NS_A, 'a:prstGeom');
        $prstGeom->setAttribute('prst', 'rect');
        $prstGeom->appendChild($doc->createElementNS(self::NS_A, 'a:avLst'));
        $spPr->appendChild($prstGeom);
        $pic->appendChild($spPr);

        $graphicData->appendChild($pic);
        $graphic->appendChild($graphicData);
        $inline->appendChild($graphic);
        $drawing->appendChild($inline);
        $r->appendChild($drawing);
        $p->appendChild($r);
        $tc->appendChild($p);
    }

    /**
     * Menyisipkan teks caption singkat di bawah gambar.
     */
    protected function appendCaptionParagraph(DOMDocument $doc, DOMElement $tc, string $caption, ?DOMNode $rPrClone): void
    {
        $p = $doc->createElementNS(self::NS_W, 'w:p');
        $pPr = $doc->createElementNS(self::NS_W, 'w:pPr');
        $jc = $doc->createElementNS(self::NS_W, 'w:jc');
        $jc->setAttributeNS(self::NS_W, 'w:val', 'center');
        $pPr->appendChild($jc);
        $p->appendChild($pPr);

        $r = $doc->createElementNS(self::NS_W, 'w:r');
        $rPr = ($rPrClone !== null) ? $rPrClone->cloneNode(true) : $doc->createElementNS(self::NS_W, 'w:rPr');
        $rPr->appendChild($doc->createElementNS(self::NS_W, 'w:i'));
        $r->appendChild($rPr);

        $t = $doc->createElementNS(self::NS_W, 'w:t');
        $t->setAttributeNS(self::NS_XML, 'xml:space', 'preserve');
        $t->appendChild($doc->createTextNode($caption));
        $r->appendChild($t);

        $p->appendChild($r);
        $tc->appendChild($p);
    }

    /**
     * Menyimpan seluruh gambar PNG ke dalam arsip ZIP .docx dan mendaftarkannya pada
     * [Content_Types].xml serta word/_rels/document.xml.rels.
     */
    protected function writeEmbeddedImagesToZip(ZipArchive $zip): void
    {
        // 1. Tambahkan file PNG ke word/media/
        foreach ($this->embeddedImages as $img) {
            $zip->addFromString($img['zipPath'], $img['pngBytes']);
        }

        // 2. Pastikan [Content_Types].xml memiliki Default Extension="png"
        $ctXml = $zip->getFromName('[Content_Types].xml');
        if ($ctXml !== FALSE) {
            $ctDoc = new DOMDocument();
            $ctDoc->preserveWhiteSpace = true;
            $ctDoc->formatOutput = false;
            if ($ctDoc->loadXML($ctXml)) {
                $hasPng = false;
                foreach ($ctDoc->getElementsByTagName('Default') as $def) {
                    if (strtolower($def->getAttribute('Extension')) === 'png') {
                        $hasPng = true;
                        break;
                    }
                }
                if (!$hasPng) {
                    $pngDef = $ctDoc->createElementNS(self::NS_CT, 'Default');
                    $pngDef->setAttribute('Extension', 'png');
                    $pngDef->setAttribute('ContentType', 'image/png');
                    $ctDoc->documentElement->appendChild($pngDef);
                    $zip->addFromString('[Content_Types].xml', $ctDoc->saveXML());
                }
            }
        }

        // 3. Daftarkan setiap gambar ke word/_rels/document.xml.rels
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
        if ($relsXml !== FALSE) {
            $relsDoc = new DOMDocument();
            $relsDoc->preserveWhiteSpace = true;
            $relsDoc->formatOutput = false;
            if ($relsDoc->loadXML($relsXml)) {
                foreach ($this->embeddedImages as $img) {
                    $rel = $relsDoc->createElementNS(self::NS_RELS, 'Relationship');
                    $rel->setAttribute('Id', $img['rId']);
                    $rel->setAttribute('Type', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image');
                    $rel->setAttribute('Target', $img['target']);
                    $relsDoc->documentElement->appendChild($rel);
                }
                $zip->addFromString('word/_rels/document.xml.rels', $relsDoc->saveXML());
            }
        }
    }
}
