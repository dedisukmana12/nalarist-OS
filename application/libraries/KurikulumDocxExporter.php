<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * KurikulumDocxExporter
 * Menghasilkan file Microsoft Word (.docx) resmi siap jilid & editable untuk KURMA (Kemenag) & KSP (Dinas)
 * menggunakan native PHP ZipArchive OOXML (zero external dependency, super cepat & 100% kompatibel MS Word).
 * Lengkap dari: Cover, Lembar Pengesahan, Daftar Isi, Bab I–V (+ tabel otomatis DB/JP/Kokurikuler), hingga Lampiran.
 */
class KurikulumDocxExporter
{
    public function buildDocxFile(array $bundle): string
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception('Ekstensi PHP ZipArchive tidak aktif di server.');
        }

        $dokumen     = $bundle['dokumen'];
        $stats       = $bundle['stats'] ?? [];
        $babs        = $bundle['babs'] ?? [];
        $strukturJp  = $bundle['struktur_jp'] ?? [];
        $kokurikuler = $bundle['kokurikuler'] ?? [];
        $kalender    = $bundle['kalender'] ?? [];
        $evaluasi    = $bundle['evaluasi'] ?? [];
        $setting     = $bundle['setting'] ?? null;
        $tp          = $bundle['tp'] ?? null;

        $isKemenag = ($dokumen->mode_naungan === 'kemenag');
        $satpen    = $isKemenag ? 'MADRASAH' : 'SATUAN PENDIDIKAN';
        $tahunStr  = $tp ? $tp->tahun : date('Y') . '/' . (date('Y') + 1);
        $namaSek   = strtoupper((string)($stats['sekolah'] ?: ($setting->sekolah ?? 'SATUAN PENDIDIKAN')));

        $bodyXml = '';

        // =====================================================================
        // 1. HALAMAN SAMPUL (COVER)
        // =====================================================================
        $bodyXml .= $this->p($isKemenag ? 'KURIKULUM MADRASAH (KURMA)' : 'KURIKULUM SATUAN PENDIDIKAN (KSP)', [
            'align' => 'center', 'bold' => true, 'size' => 36, 'before' => 1200, 'after' => 160
        ]);
        $bodyXml .= $this->p($namaSek, [
            'align' => 'center', 'bold' => true, 'size' => 32, 'color' => '065F46', 'after' => 120
        ]);
        $bodyXml .= $this->p('TAHUN PELAJARAN ' . $tahunStr, [
            'align' => 'center', 'bold' => true, 'size' => 26, 'after' => 400
        ]);
        if (!empty($dokumen->nomor_sk)) {
            $bodyXml .= $this->p('Nomor SK Penetapan: ' . $dokumen->nomor_sk, [
                'align' => 'center', 'italic' => true, 'size' => 22, 'after' => 240
            ]);
        }
        $bodyXml .= $this->p('NPSN: ' . ($stats['npsn'] ?: '-') . '   |   NSM/NSS: ' . ($stats['nss_nsm'] ?: '-'), [
            'align' => 'center', 'bold' => true, 'size' => 22, 'before' => 600, 'after' => 160
        ]);
        $bodyXml .= $this->p($isKemenag
            ? 'Berbasis 8 Dimensi Profil Lulusan (8 DPL), Kurikulum Berbasis Cinta (KBC), & Pembelajaran Mendalam'
            : 'Berbasis 8 Dimensi Profil Lulusan (8 DPL) & Pembelajaran Mendalam (Deep Learning)', [
            'align' => 'center', 'italic' => true, 'size' => 20, 'color' => '334155', 'after' => 1600
        ]);
        $bodyXml .= $this->p($isKemenag ? 'KEMENTERIAN AGAMA REPUBLIK INDONESIA' : 'DINAS PENDIDIKAN', [
            'align' => 'center', 'bold' => true, 'size' => 24, 'after' => 80
        ]);
        $bodyXml .= $this->p((string)($stats['alamat_lengkap'] ?? ''), [
            'align' => 'center', 'size' => 20, 'after' => 120
        ]);

        // =====================================================================
        // 2. LEMBAR PENGESAHAN
        // =====================================================================
        $bodyXml .= $this->pageBreak();
        $bodyXml .= $this->heading1('LEMBAR PENGESAHAN');
        $bodyXml .= $this->p(
            'Berdasarkan hasil musyawarah Tim Pengembang Kurikulum bersama Dewan Pendidik dan Komite ' . ($isKemenag ? 'Madrasah' : 'Sekolah')
            . ', dengan ini ' . $dokumen->judul_dokumen . ' ditetapkan dan disahkan untuk diberlakukan pada Tahun Pelajaran ' . $tahunStr . '.',
            ['align' => 'both', 'after' => 300]
        );
        $tglSah  = !empty($dokumen->tanggal_pengesahan) ? date('d F Y', strtotime($dokumen->tanggal_pengesahan)) : date('d F Y');
        $kotaSah = $dokumen->kota_pengesahan ?: ($setting->kota ?? 'Cianjur');
        $bodyXml .= $this->p("Ditetapkan di {$kotaSah}, {$tglSah}", ['align' => 'right', 'after' => 260]);

        $bodyXml .= $this->signatureTable(
            'Menyetujui,',
            'Ketua Komite ' . ($isKemenag ? 'Madrasah' : 'Sekolah'),
            $dokumen->nama_komite ?: '( _______________________ )',
            '',
            'Menetapkan,',
            'Kepala ' . ($isKemenag ? 'Madrasah' : 'Sekolah'),
            $dokumen->nama_kepala ?: '( _______________________ )',
            !empty($dokumen->nip_kepala) ? 'NIP. ' . $dokumen->nip_kepala : ''
        );

        $bodyXml .= $this->p('Mengetahui / Mengesahkan,', ['align' => 'center', 'before' => 420, 'after' => 40]);
        $bodyXml .= $this->p($dokumen->jabatan_pengesah ?: ($isKemenag ? 'Kepala Kantor Kementerian Agama Kab./Kota' : 'Kepala Dinas Pendidikan'), [
            'align' => 'center', 'bold' => true, 'after' => 900
        ]);
        $bodyXml .= $this->p($dokumen->nama_pengesah ?: '( _______________________________ )', [
            'align' => 'center', 'bold' => true, 'underline' => true, 'after' => 40
        ]);
        if (!empty($dokumen->nip_pengesah)) {
            $bodyXml .= $this->p('NIP. ' . $dokumen->nip_pengesah, ['align' => 'center', 'size' => 20]);
        }

        // =====================================================================
        // 3. BAB I s.d. BAB V
        // =====================================================================
        $babTitles = [
            1 => 'BAB I — KARAKTERISTIK ' . $satpen,
            2 => 'BAB II — VISI, MISI, DAN TUJUAN',
            3 => 'BAB III — PENGORGANISASIAN PEMBELAJARAN',
            4 => 'BAB IV — PERENCANAAN PEMBELAJARAN DAN ASESMEN',
            5 => 'BAB V — PENDAMPINGAN, EVALUASI, DAN PENGEMBANGAN PROFESIONAL',
        ];

        $lastBab = 0;
        foreach ($babs as $b) {
            $bNum = (int)$b->bab_utama;
            if ($bNum !== $lastBab) {
                $bodyXml .= $this->pageBreak();
                $lastBab = $bNum;
                $bodyXml .= $this->heading1($babTitles[$bNum] ?? ('BAB ' . $bNum));
            }

            $bodyXml .= $this->heading2($b->kode_subbab . ' ' . $b->judul_subbab);
            $bodyXml .= $this->htmlToOoxml((string)$b->konten_html);

            // Tabel 1.1 Rekapitulasi Siswa & Rombel otomatis
            if ($b->kode_subbab === '1.1' && !empty($stats['rombel_detail'])) {
                $bodyXml .= $this->p('Tabel 1.1 Rekapitulasi Data Peserta Didik dan Rombongan Belajar (Data Aktual Sistem):', ['bold' => true, 'size' => 20, 'before' => 160, 'after' => 80]);
                $rowsData = [];
                foreach ($stats['rombel_detail'] as $i => $rd) {
                    $rowsData[] = [(string)($i + 1), (string)$rd['nama_kelas'], (string)$rd['l'], (string)$rd['p'], (string)$rd['total']];
                }
                $bodyXml .= $this->table(['No', 'Kelas / Rombel', 'L', 'P', 'Total'], $rowsData, [700, 3200, 1400, 1400, 1700]);
            }

            // Tabel 3.1 Struktur Kurikulum & Alokasi JP otomatis
            if ($b->kode_subbab === '3.1' && !empty($strukturJp)) {
                $bodyXml .= $this->p('Tabel 3.1 Matriks Struktur Kurikulum dan Alokasi Jam Pelajaran (JP):', ['bold' => true, 'size' => 20, 'before' => 160, 'after' => 80]);
                $rowsData = [];
                foreach ($strukturJp as $i => $jp) {
                    $rowsData[] = [
                        (string)($i + 1),
                        (string)$jp->nama_mapel,
                        strtoupper((string)$jp->kelompok),
                        (string)$jp->jp_intra_minggu,
                        (string)$jp->jp_kokurikuler_tahun,
                        (string)$jp->total_jp_tahun . ' JP',
                    ];
                }
                $bodyXml .= $this->table(['No', 'Mata Pelajaran', 'Kelompok', 'JP/Mgg', 'Kokurikuler/Th', 'Total/Th'], $rowsData, [600, 3200, 1300, 1000, 1200, 1100]);
            }

            // Tabel 3.2 Program Kokurikuler (8 DPL + KBC) otomatis
            if ($b->kode_subbab === '3.2' && !empty($kokurikuler)) {
                $bodyXml .= $this->p('Tabel 3.2 Matriks Program Kokurikuler (' . ($isKemenag ? '8 DPL & Panca Cinta KBC' : '8 Dimensi Profil Lulusan') . '):', ['bold' => true, 'size' => 20, 'before' => 160, 'after' => 80]);
                $rowsData = [];
                foreach ($kokurikuler as $i => $kr) {
                    $dpls = json_decode((string)$kr->dimensi_dpl_json, true) ?: [];
                    $kbcs = json_decode((string)$kr->panca_cinta_json, true) ?: [];
                    $dimStr = implode(', ', $dpls);
                    if ($isKemenag && !empty($kbcs)) {
                        $dimStr .= ($dimStr !== '' ? ' | KBC: ' : 'KBC: ') . implode(', ', $kbcs);
                    }
                    $rowsData[] = [
                        (string)($i + 1),
                        $kr->nama_program . ($kr->tema ? " ({$kr->tema})" : ''),
                        $dimStr ?: '-',
                        (string)($kr->mapel_terkait ?: '-'),
                        $kr->alokasi_jp . ' JP',
                    ];
                }
                $bodyXml .= $this->table(['No', 'Program & Tema', 'Dimensi Profil' . ($isKemenag ? ' & Panca Cinta' : ''), 'Mapel Terkait', 'JP'], $rowsData, [600, 2300, 2700, 1800, 1000]);
            }
        }

        // =====================================================================
        // 4. LAMPIRAN: KALENDER PENDIDIKAN & BERITA ACARA RAPAT EVALUASI
        // =====================================================================
        $bodyXml .= $this->pageBreak();
        $bodyXml .= $this->heading1('LAMPIRAN-LAMPIRAN');

        $bodyXml .= $this->heading2('Lampiran 1. Kalender Pendidikan Tahun Pelajaran ' . $tahunStr);
        if (!empty($kalender)) {
            $kRows = [];
            foreach ($kalender as $kl) {
                $tgl = date('d M Y', strtotime($kl->tanggal_mulai));
                if (!empty($kl->tanggal_selesai) && $kl->tanggal_selesai !== $kl->tanggal_mulai) {
                    $tgl .= ' s.d. ' . date('d M Y', strtotime($kl->tanggal_selesai));
                }
                $kRows[] = ['Smt ' . $kl->semester, $tgl, strtoupper(str_replace('_', ' ', (string)$kl->kategori)), (string)$kl->uraian];
            }
            $bodyXml .= $this->table(['Smt', 'Tanggal', 'Kategori', 'Uraian Kegiatan'], $kRows, [900, 2200, 1600, 3700]);
        } else {
            $bodyXml .= $this->p('Belum ada agenda kalender pendidikan yang dicatat.', ['italic' => true, 'color' => '64748B']);
        }

        $bodyXml .= $this->heading2('Lampiran 2. Berita Acara & Log Rapat Evaluasi Kurikulum (TPK)');
        if (!empty($evaluasi)) {
            $eRows = [];
            foreach ($evaluasi as $ev) {
                $eRows[] = [
                    date('d M Y', strtotime($ev->tanggal_rapat)),
                    (string)$ev->komponen_terdampak,
                    strtoupper((string)$ev->jenis_tindakan),
                    $ev->uraian_evaluasi . ($ev->tindak_lanjut ? ' [Tindak lanjut: ' . $ev->tindak_lanjut . ']' : ''),
                ];
            }
            $bodyXml .= $this->table(['Tanggal', 'Komponen', 'Keputusan', 'Uraian Evaluasi & Tindak Lanjut'], $eRows, [1300, 1600, 1300, 4200]);
        } else {
            $bodyXml .= $this->p('Belum ada catatan rapat evaluasi pada tahun pelajaran ini.', ['italic' => true, 'color' => '64748B']);
        }

        return $this->writeDocx($bodyXml, 'kurikulum', (int)$dokumen->id);
    }

    public function buildPerangkatDocxFile(array $perangkat, array $context = []): string
    {
        $sekolah = strtoupper((string)($context['sekolah'] ?? 'SATUAN PENDIDIKAN'));
        $tahun = (string)($context['tahun'] ?? date('Y') . '/' . (date('Y') + 1));
        $bodyXml = '';
        $bodyXml .= $this->p('PERANGKAT AJAR', ['align' => 'center', 'bold' => true, 'size' => 36, 'before' => 1200, 'after' => 160]);
        $bodyXml .= $this->p((string)($perangkat['judul'] ?? 'Perangkat Ajar'), ['align' => 'center', 'bold' => true, 'size' => 30, 'color' => '065F46', 'after' => 160]);
        $bodyXml .= $this->p($sekolah, ['align' => 'center', 'bold' => true, 'size' => 26, 'after' => 100]);
        $bodyXml .= $this->p('TAHUN PELAJARAN ' . $tahun, ['align' => 'center', 'size' => 24, 'after' => 800]);
        $bodyXml .= $this->pageBreak();
        $bodyXml .= $this->heading1('IDENTITAS PERANGKAT AJAR');
        $bodyXml .= $this->table(['Komponen', 'Keterangan'], [
            ['Jenis', strtoupper(str_replace('_', ' ', (string)($perangkat['jenis'] ?? 'modul_ajar')))],
            ['Mata Pelajaran', (string)($context['nama_mapel'] ?? $perangkat['nama_mapel'] ?? '-')],
            ['Guru', (string)($context['nama_guru'] ?? $perangkat['nama_guru'] ?? '-')],
            ['Fase / Tingkat', (string)($perangkat['fase'] ?? 'E') . ' / ' . (string)($perangkat['tingkat'] ?? '-')],
            ['Status Verifikasi', strtoupper((string)($perangkat['status_verifikasi'] ?? 'draft'))],
            ['Pendekatan DL', !empty($perangkat['pendekatan_dl']) ? 'Ya' : 'Tidak'],
            ['Insersi KBC', !empty($perangkat['insersi_kbc']) ? 'Ya' : 'Tidak'],
        ], [2600, 5800]);
        $bodyXml .= $this->heading1('RINGKASAN PERANGKAT AJAR');
        $bodyXml .= $this->htmlToOoxml((string)($perangkat['ringkasan'] ?? ''));
        if (!empty($perangkat['catatan_wakamad'])) {
            $bodyXml .= $this->heading1('CATATAN VERIFIKATOR');
            $bodyXml .= $this->htmlToOoxml((string)$perangkat['catatan_wakamad']);
        }
        return $this->writeDocx($bodyXml, 'perangkat_ajar', (int)($perangkat['id'] ?? 0));
    }

    public function buildMgmpDocxFile(array $log, array $context = []): string
    {
        $sekolah = strtoupper((string)($context['sekolah'] ?? 'SATUAN PENDIDIKAN'));
        $tahun = (string)($context['tahun'] ?? date('Y') . '/' . (date('Y') + 1));
        $bodyXml = '';
        $bodyXml .= $this->p('LOG KEGIATAN MGMP / KOMBEL', ['align' => 'center', 'bold' => true, 'size' => 32, 'before' => 1200, 'after' => 180]);
        $bodyXml .= $this->p($sekolah . ' • ' . $tahun, ['align' => 'center', 'size' => 24, 'after' => 700]);
        $bodyXml .= $this->heading1((string)($log['topik'] ?? 'Kegiatan MGMP'));
        $bodyXml .= $this->table(['Komponen', 'Keterangan'], [
            ['Tanggal', (string)($log['tanggal'] ?? '-')],
            ['Jenis', strtoupper(str_replace('_', ' ', (string)($log['jenis'] ?? 'kombel')))],
            ['Pemateri', (string)($log['pemateri'] ?? '-')],
            ['Jumlah Peserta', (string)($log['jumlah_peserta'] ?? 0)],
        ], [2600, 5800]);
        $bodyXml .= $this->heading1('NOTULEN');
        $bodyXml .= $this->htmlToOoxml((string)($log['notulen'] ?? ''));
        $bodyXml .= $this->heading1('RENCANA TINDAK LANJUT');
        $bodyXml .= $this->htmlToOoxml((string)($log['rencana_tindak_lanjut'] ?? ''));
        return $this->writeDocx($bodyXml, 'mgmp', (int)($log['id'] ?? 0));
    }

    private function writeDocx(string $bodyXml, string $prefix, int $id = 0): string
    {
        if (!class_exists('ZipArchive')) throw new Exception('Ekstensi PHP ZipArchive tidak aktif di server.');
        $sectPr = '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1701" w:right="1701" w:bottom="1701" w:left="2268" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>';
        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . $bodyXml . $sectPr . '</w:body></w:document>';
        $tmpPath = sys_get_temp_dir() . '/' . preg_replace('/[^a-z0-9_]+/i', '_', $prefix) . '_' . $id . '_' . uniqid() . '.docx';
        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('Gagal membuat arsip DOCX sementara.');
        }
        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->docRelsXml());
        $zip->addFromString('word/styles.xml', $this->stylesXml());
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();
        return $tmpPath;
    }

    private function esc(string $str): string
    {
        return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function p(string $text, array $opt = []): string
    {
        $align  = $opt['align'] ?? 'left';
        $before = (int)($opt['before'] ?? 0);
        $after  = (int)($opt['after'] ?? 120);
        $size   = (int)($opt['size'] ?? 24); // half-points (24 = 12pt)
        $bold   = !empty($opt['bold']) ? '<w:b/>' : '';
        $italic = !empty($opt['italic']) ? '<w:i/>' : '';
        $under  = !empty($opt['underline']) ? '<w:u w:val="single"/>' : '';
        $color  = !empty($opt['color']) ? '<w:color w:val="' . $opt['color'] . '"/>' : '';
        $style  = !empty($opt['style']) ? '<w:pStyle w:val="' . $opt['style'] . '"/>' : '';

        return '<w:p><w:pPr>' . $style . '<w:jc w:val="' . $align . '"/><w:spacing w:before="' . $before . '" w:after="' . $after . '" w:line="312" w:lineRule="auto"/></w:pPr>'
            . '<w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/>' . $bold . $italic . $under . $color . '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->esc($text) . '</w:t></w:r></w:p>';
    }

    private function heading1(string $text): string
    {
        return $this->p($text, ['style' => 'Heading1', 'align' => 'center', 'bold' => true, 'size' => 28, 'color' => '065F46', 'before' => 120, 'after' => 220]);
    }

    private function heading2(string $text): string
    {
        return $this->p($text, ['style' => 'Heading2', 'align' => 'left', 'bold' => true, 'size' => 24, 'color' => '0F172A', 'before' => 200, 'after' => 100]);
    }

    private function pageBreak(): string
    {
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
    }

    private function htmlToOoxml(string $html): string
    {
        $trimmed = trim(strip_tags($html));
        if ($trimmed === '') {
            return $this->p('(Narasi sub-bab belum diisi.)', ['italic' => true, 'color' => '64748B', 'size' => 22]);
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementsByTagName('div')->item(0);
        if (!$root) {
            return $this->p($trimmed, ['align' => 'both']);
        }

        $out = '';
        foreach ($root->childNodes as $node) {
            $tag = strtolower($node->nodeName);
            $txt = trim(preg_replace('/\s+/', ' ', (string)$node->textContent));
            if ($txt === '' && !in_array($tag, ['ul', 'ol'], true)) {
                continue;
            }
            if ($tag === 'h3' || $tag === 'h4') {
                $out .= $this->p($txt, ['bold' => true, 'before' => 140, 'after' => 60]);
            } elseif ($tag === 'ul' || $tag === 'ol') {
                $idx = 1;
                foreach ($node->childNodes as $li) {
                    if (strtolower($li->nodeName) === 'li') {
                        $liTxt = trim(preg_replace('/\s+/', ' ', (string)$li->textContent));
                        if ($liTxt !== '') {
                            $prefix = ($tag === 'ol') ? ($idx++ . '. ') : '• ';
                            $out .= $this->p($prefix . $liTxt, ['align' => 'both', 'after' => 60]);
                        }
                    }
                }
            } else {
                $out .= $this->p($txt, ['align' => 'both', 'after' => 120]);
            }
        }
        return $out !== '' ? $out : $this->p($trimmed, ['align' => 'both']);
    }

    private function table(array $headers, array $rows, array $widths): string
    {
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/><w:tblBorders>'
            . '<w:top w:val="single" w:sz="4" w:space="0" w:color="475569"/>'
            . '<w:left w:val="single" w:sz="4" w:space="0" w:color="475569"/>'
            . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="475569"/>'
            . '<w:right w:val="single" w:sz="4" w:space="0" w:color="475569"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
            . '</w:tblBorders><w:tblCellMar><w:top w:w="60" w:type="dxa"/><w:left w:w="90" w:type="dxa"/><w:bottom w:w="60" w:type="dxa"/><w:right w:w="90" w:type="dxa"/></w:tblCellMar></w:tblPr>';

        // Header row
        $xml .= '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($headers as $i => $h) {
            $w = $widths[$i] ?? 1500;
            $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . $w . '" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F1F5F9"/></w:tcPr>'
                . $this->p((string)$h, ['align' => 'center', 'bold' => true, 'size' => 19, 'after' => 20]) . '</w:tc>';
        }
        $xml .= '</w:tr>';

        // Data rows
        foreach ($rows as $r) {
            $xml .= '<w:tr>';
            foreach ($r as $i => $val) {
                $w = $widths[$i] ?? 1500;
                $align = ($i === 0) ? 'center' : 'left';
                $xml .= '<w:tc><w:tcPr><w:tcW w:w="' . $w . '" w:type="dxa"/></w:tcPr>'
                    . $this->p((string)$val, ['align' => $align, 'size' => 18, 'after' => 20]) . '</w:tc>';
            }
            $xml .= '</w:tr>';
        }

        $xml .= '</w:tbl>';
        return $xml . $this->p('', ['after' => 100]);
    }

    private function signatureTable(string $l1, string $l2, string $l3, string $l4, string $r1, string $r2, string $r3, string $r4): string
    {
        $leftCell = $this->p($l1, ['align' => 'center', 'size' => 22, 'after' => 20])
            . $this->p($l2, ['align' => 'center', 'bold' => true, 'size' => 22, 'after' => 850])
            . $this->p($l3, ['align' => 'center', 'bold' => true, 'underline' => true, 'size' => 22, 'after' => 20])
            . ($l4 !== '' ? $this->p($l4, ['align' => 'center', 'size' => 20, 'after' => 20]) : '');

        $rightCell = $this->p($r1, ['align' => 'center', 'size' => 22, 'after' => 20])
            . $this->p($r2, ['align' => 'center', 'bold' => true, 'size' => 22, 'after' => 850])
            . $this->p($r3, ['align' => 'center', 'bold' => true, 'underline' => true, 'size' => 22, 'after' => 20])
            . ($r4 !== '' ? $this->p($r4, ['align' => 'center', 'size' => 20, 'after' => 20]) : '');

        return '<w:tbl><w:tblPr><w:tblW w:w="8400" w:type="dxa"/><w:tblBorders><w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/></w:tblBorders></w:tblPr>'
            . '<w:tr><w:tc><w:tcPr><w:tcW w:w="4200" w:type="dxa"/></w:tcPr>' . $leftCell . '</w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="4200" w:type="dxa"/></w:tcPr>' . $rightCell . '</w:tc></w:tr></w:tbl>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    private function docRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:pPr><w:outlineLvl w:val="0"/></w:pPr></w:style>'
            . '<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:pPr><w:outlineLvl w:val="1"/></w:pPr></w:style>'
            . '</w:styles>';
    }
}
