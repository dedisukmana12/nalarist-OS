<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * AiPptxExporter
 * Generator Presentasi Microsoft PowerPoint (.pptx) Native Widescreen 16:9
 * Dibangun menggunakan ZipArchive OpenXML murni tanpa dependensi eksternal.
 * Kompatibel dengan Microsoft PowerPoint 2016-2024, Microsoft 365, Google Slides, dan LibreOffice.
 */
class AiPptxExporter
{
    /**
     * Bangun file .pptx dari array data slide
     *
     * @param string $filePath      Lokasi tujuan penyimpanan file .pptx
     * @param string $topic         Judul/Topik Presentasi
     * @param array  $slides        Array slide: [['title' => ..., 'type' => 'cover'|'content'|'quiz', 'bullets' => [...], 'notes' => ...]]
     * @param array  $meta          ['school' => ..., 'teacher' => ..., 'subject' => ..., 'phase' => ..., 'duration' => ...]
     * @return bool
     * @throws Exception
     */
    public function export(string $filePath, string $topic, array $slides, array $meta = []): bool
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception("Ekstensi PHP ZipArchive tidak aktif.");
        }

        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception("Gagal membuat arsip file .pptx di $filePath");
        }

        $slideCount = max(1, count($slides));

        // 1. [Content_Types].xml
        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($slideCount));

        // 2. _rels/.rels
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());

        // 3. ppt/presentation.xml
        $zip->addFromString('ppt/presentation.xml', $this->buildPresentationXml($slideCount));

        // 4. ppt/_rels/presentation.xml.rels
        $zip->addFromString('ppt/_rels/presentation.xml.rels', $this->buildPresentationRelsXml($slideCount));

        // 5. ppt/theme/theme1.xml
        $zip->addFromString('ppt/theme/theme1.xml', $this->buildThemeXml());

        // 6. ppt/slideMasters/slideMaster1.xml & rels
        $zip->addFromString('ppt/slideMasters/slideMaster1.xml', $this->buildSlideMasterXml());
        $zip->addFromString('ppt/slideMasters/_rels/slideMaster1.xml.rels', $this->buildSlideMasterRelsXml());

        // 7. ppt/slideLayouts/slideLayout1.xml & rels
        $zip->addFromString('ppt/slideLayouts/slideLayout1.xml', $this->buildSlideLayoutXml());
        $zip->addFromString('ppt/slideLayouts/_rels/slideLayout1.xml.rels', $this->buildSlideLayoutRelsXml());

        // 8. Individual slides
        for ($i = 1; $i <= $slideCount; $i++) {
            $slideData = $slides[$i - 1] ?? [
                'title'   => "Slide $i",
                'type'    => 'content',
                'bullets' => ['Poin penjelasan materi.'],
                'notes'   => ''
            ];
            $zip->addFromString("ppt/slides/slide{$i}.xml", $this->buildSlideXml($i, $slideData, $meta, $slideCount));
            $zip->addFromString("ppt/slides/_rels/slide{$i}.xml.rels", $this->buildSlideRelsXml());
        }

        $zip->close();
        return file_exists($filePath) && filesize($filePath) > 0;
    }

    private function escapeXml(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function buildContentTypesXml(int $slideCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $slideCount; $i++) {
            $overrides .= '<Override PartName="/ppt/slides/slide' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slide+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/ppt/presentation.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml"/>
  <Override PartName="/ppt/slideMasters/slideMaster1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideMaster+xml"/>
  <Override PartName="/ppt/slideLayouts/slideLayout1.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slideLayout+xml"/>
  <Override PartName="/ppt/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>
  ' . $overrides . '
</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="ppt/presentation.xml"/>
</Relationships>';
    }

    private function buildPresentationXml(int $slideCount): string
    {
        $sldIdList = '';
        for ($i = 1; $i <= $slideCount; $i++) {
            $id = 255 + $i;
            $rId = 'rId' . ($i + 2);
            $sldIdList .= '<p:sldId id="' . $id . '" r:id="' . $rId . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<p:presentation xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
                xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
                xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">
  <p:sldMasterIdLst>
    <p:sldMasterId id="2147483648" r:id="rId1"/>
  </p:sldMasterIdLst>
  <p:sldIdLst>
    ' . $sldIdList . '
  </p:sldIdLst>
  <!-- 16:9 Widescreen: 12192000 x 6858000 EMU (13.33 x 7.5 inch) -->
  <p:sldSz cx="12192000" cy="6858000" type="screen16x9"/>
  <p:notesSz cx="6858000" cy="9144000"/>
</p:presentation>';
    }

    private function buildPresentationRelsXml(int $slideCount): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideMaster" Target="slideMasters/slideMaster1.xml"/>' .
                '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme" Target="theme/theme1.xml"/>';

        for ($i = 1; $i <= $slideCount; $i++) {
            $rId = 'rId' . ($i + 2);
            $rels .= '<Relationship Id="' . $rId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide" Target="slides/slide' . $i . '.xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  ' . $rels . '
</Relationships>';
    }

    private function buildThemeXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="NOS Modern Teal Theme">
  <a:themeElements>
    <a:clrScheme name="NOS_Teal">
      <a:dk1><a:srgbClr val="0F172A"/></a:dk1>
      <a:lt1><a:srgbClr val="FFFFFF"/></a:lt1>
      <a:dk2><a:srgbClr val="1E293B"/></a:dk2>
      <a:lt2><a:srgbClr val="F8FAFC"/></a:lt2>
      <a:accent1><a:srgbClr val="0D9488"/></a:accent1>
      <a:accent2><a:srgbClr val="0284C7"/></a:accent2>
      <a:accent3><a:srgbClr val="7C3AED"/></a:accent3>
      <a:accent4><a:srgbClr val="F59E0B"/></a:accent4>
      <a:accent5><a:srgbClr val="10B981"/></a:accent5>
      <a:accent6><a:srgbClr val="EF4444"/></a:accent6>
      <a:hlink><a:srgbClr val="0284C7"/></a:hlink>
      <a:folHlink><a:srgbClr val="7C3AED"/></a:folHlink>
    </a:clrScheme>
    <a:fontScheme name="NOS_Fonts">
      <a:majorFont>
        <a:latin typeface="Plus Jakarta Sans"/>
        <a:ea typeface=""/>
        <a:cs typeface=""/>
      </a:majorFont>
      <a:minorFont>
        <a:latin typeface="Plus Jakarta Sans"/>
        <a:ea typeface=""/>
        <a:cs typeface=""/>
      </a:minorFont>
    </a:fontScheme>
    <a:fmtScheme name="NOS_Format">
      <a:fillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:fillStyleLst>
      <a:lnStyleLst><a:ln w="9525"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></a:lnStyleLst>
      <a:effectStyleLst><a:effectStyle><a:effectLst/></a:effectStyle></a:effectStyleLst>
      <a:bgFillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:bgFillStyleLst>
    </a:fmtScheme>
  </a:themeElements>
</a:theme>';
    }

    private function buildSlideMasterXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<p:sldMaster xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
             xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
             xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">
  <p:cSld>
    <p:spTree>
      <p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>
      <p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>
    </p:spTree>
  </p:cSld>
  <p:clrMap bg1="lt1" tx1="dk1" bg2="lt2" tx2="dk2" accent1="accent1" accent2="accent2" accent3="accent3" accent4="accent4" accent5="accent5" accent6="accent6" hlink="hlink" folHlink="folHlink"/>
  <p:sldLayoutIdLst>
    <p:sldLayoutId id="2147483649" r:id="rId1"/>
  </p:sldLayoutIdLst>
</p:sldMaster>';
    }

    private function buildSlideMasterRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme" Target="../theme/theme1.xml"/>
</Relationships>';
    }

    private function buildSlideLayoutXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<p:sldLayout xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
             xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
             xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main"
             type="blank">
  <p:cSld>
    <p:spTree>
      <p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>
      <p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>
    </p:spTree>
  </p:cSld>
</p:sldLayout>';
    }

    private function buildSlideLayoutRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideMaster" Target="../slideMasters/slideMaster1.xml"/>
</Relationships>';
    }

    private function buildSlideRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout1.xml"/>
</Relationships>';
    }

    /**
     * Membangun XML slide individu dengan styling modern 16:9
     */
    private function buildSlideXml(int $slideNum, array $slideData, array $meta, int $totalSlides): string
    {
        $type    = $slideData['type'] ?? ($slideNum === 1 ? 'cover' : 'content');
        $title   = $this->escapeXml($slideData['title'] ?? "Slide $slideNum");
        $bullets = is_array($slideData['bullets'] ?? null) ? $slideData['bullets'] : [];
        $school  = $this->escapeXml($meta['school'] ?? 'NOS E-Learning');
        $teacher = $this->escapeXml($meta['teacher'] ?? 'Pendidik');
        $subject = $this->escapeXml($meta['subject'] ?? 'Materi Pembelajaran');
        $phase   = $this->escapeXml($meta['phase'] ?? 'E');

        if ($type === 'cover') {
            return $this->buildCoverSlideXml($title, $subject, $phase, $teacher, $school, $slideData['subtitle'] ?? '');
        }

        return $this->buildContentSlideXml($slideNum, $title, $bullets, $slideData['highlight'] ?? '', $school, $subject, $totalSlides);
    }

    private function buildCoverSlideXml(string $title, string $subject, string $phase, string $teacher, string $school, string $subtitle): string
    {
        $subtitleText = $subtitle ? $this->escapeXml($subtitle) : "Mata Pelajaran: $subject • Fase $phase";

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
       xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
       xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">
  <p:cSld>
    <p:spTree>
      <p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>
      <p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>

      <!-- Background Card Shape -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="2" name="CoverBg"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="0" y="0"/><a:ext cx="12192000" cy="6858000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:solidFill><a:srgbClr val="0F172A"/></a:solidFill>
        </p:spPr>
      </p:sp>

      <!-- Accent Top Banner -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="3" name="AccentBanner"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="1000000" y="1000000"/><a:ext cx="10192000" cy="180000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:solidFill><a:srgbClr val="0D9488"/></a:solidFill>
        </p:spPr>
      </p:sp>

      <!-- Title Text Box -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="4" name="TitleBox"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="1000000" y="1600000"/><a:ext cx="10192000" cy="2400000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:noFill/>
        </p:spPr>
        <p:txBody>
          <a:bodyPr vert="horz" lIns="0" tIns="0" rIns="0" bIns="0"/>
          <a:lstStyle/>
          <a:p>
            <a:pPr algn="l"/>
            <a:r>
              <a:rPr lang="id-ID" sz="4000" b="1">
                <a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill>
                <a:latin typeface="Plus Jakarta Sans"/>
              </a:rPr>
              <a:t>' . $title . '</a:t>
            </a:r>
          </a:p>
          <a:p>
            <a:pPr algn="l" spaceBefore="200000"/>
            <a:r>
              <a:rPr lang="id-ID" sz="2200" b="0">
                <a:solidFill><a:srgbClr val="5EEAD4"/></a:solidFill>
                <a:latin typeface="Plus Jakarta Sans"/>
              </a:rPr>
              <a:t>' . $subtitleText . '</a:t>
            </a:r>
          </a:p>
        </p:txBody>
      </p:sp>

      <!-- Footer Teacher & School Box -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="5" name="FooterBox"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="1000000" y="5200000"/><a:ext cx="10192000" cy="800000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:noFill/>
        </p:spPr>
        <p:txBody>
          <a:bodyPr vert="horz" lIns="0" tIns="0" rIns="0" bIns="0"/>
          <a:lstStyle/>
          <a:p>
            <a:pPr algn="l"/>
            <a:r>
              <a:rPr lang="id-ID" sz="1600" b="1">
                <a:solidFill><a:srgbClr val="94A3B8"/></a:solidFill>
                <a:latin typeface="Plus Jakarta Sans"/>
              </a:rPr>
              <a:t>Pengampu: ' . $teacher . '  |  ' . $school . '</a:t>
            </a:r>
          </a:p>
        </p:txBody>
      </p:sp>

    </p:spTree>
  </p:cSld>
</p:sld>';
    }

    private function buildContentSlideXml(int $slideNum, string $title, array $bullets, string $highlight, string $school, string $subject, int $totalSlides): string
    {
        $bulletXml = '';
        foreach ($bullets as $b) {
            $txt = $this->escapeXml(trim($b));
            if ($txt === '') continue;
            $bulletXml .= '
          <a:p>
            <a:pPr marL="350000" indent="-350000" spaceBefore="150000">
              <a:buFont typeface="Arial"/>
              <a:buChar char="•"/>
            </a:pPr>
            <a:r>
              <a:rPr lang="id-ID" sz="1800">
                <a:solidFill><a:srgbClr val="1E293B"/></a:solidFill>
                <a:latin typeface="Plus Jakarta Sans"/>
              </a:rPr>
              <a:t>' . $txt . '</a:t>
            </a:r>
          </a:p>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
       xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
       xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">
  <p:cSld>
    <p:spTree>
      <p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>
      <p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>

      <!-- White Background -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="2" name="Bg"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="0" y="0"/><a:ext cx="12192000" cy="6858000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:solidFill><a:srgbClr val="F8FAFC"/></a:solidFill>
        </p:spPr>
      </p:sp>

      <!-- Header Teal Bar -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="3" name="TopTeal"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="800000" y="600000"/><a:ext cx="100000" cy="650000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:solidFill><a:srgbClr val="0D9488"/></a:solidFill>
        </p:spPr>
      </p:sp>

      <!-- Slide Title Box -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="4" name="Title"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="1050000" y="600000"/><a:ext cx="10300000" cy="700000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:noFill/>
        </p:spPr>
        <p:txBody>
          <a:bodyPr vert="horz" lIns="0" tIns="0" rIns="0" bIns="0"/>
          <a:lstStyle/>
          <a:p>
            <a:pPr algn="l"/>
            <a:r>
              <a:rPr lang="id-ID" sz="2600" b="1">
                <a:solidFill><a:srgbClr val="0F172A"/></a:solidFill>
                <a:latin typeface="Plus Jakarta Sans"/>
              </a:rPr>
              <a:t>' . $title . '</a:t>
            </a:r>
          </a:p>
        </p:txBody>
      </p:sp>

      <!-- Main Bullets Content Box -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="5" name="Content"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="1050000" y="1600000"/><a:ext cx="10300000" cy="4200000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill>
          <a:ln w="12700"><a:solidFill><a:srgbClr val="E2E8F0"/></a:solidFill></a:ln>
        </p:spPr>
        <p:txBody>
          <a:bodyPr vert="horz" lIns="300000" tIns="250000" rIns="300000" bIns="250000"/>
          <a:lstStyle/>
          ' . $bulletXml . '
        </p:txBody>
      </p:sp>

      <!-- Footer Slide Num & School -->
      <p:sp>
        <p:nvSpPr><p:cNvPr id="6" name="Footer"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>
        <p:spPr>
          <a:xfrm><a:off x="1050000" y="6100000"/><a:ext cx="10300000" cy="400000"/></a:xfrm>
          <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
          <a:noFill/>
        </p:spPr>
        <p:txBody>
          <a:bodyPr vert="horz" lIns="0" tIns="0" rIns="0" bIns="0"/>
          <a:lstStyle/>
          <a:p>
            <a:pPr algn="l"/>
            <a:r>
              <a:rPr lang="id-ID" sz="1200">
                <a:solidFill><a:srgbClr val="94A3B8"/></a:solidFill>
                <a:latin typeface="Plus Jakarta Sans"/>
              </a:rPr>
              <a:t>' . $subject . ' • ' . $school . '  (Slide ' . $slideNum . ' dari ' . $totalSlides . ')</a:t>
            </a:r>
          </a:p>
        </p:txBody>
      </p:sp>

    </p:spTree>
  </p:cSld>
</p:sld>';
    }
}
