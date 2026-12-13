# Laporan Investigasi: Pemetaan Kemampuan RYU AI Companion NOS

**Tanggal:** 2026-12-09  
**Jenis:** Focused Investigation — Read-Only  
**Scope:** Repository `prompt-generator-guru` (eksternal) vs NOS AI Studio + RYU (lokal)  
**Metode:** Fetch langsung file sumber dari GitHub; baca file PHP dan TSX di `/var/www/nos/`

---

## Ringkasan Eksekutif

`prompt-generator-guru` adalah studio prompt-builder manual untuk 18 jenis pekerjaan pedagogis Indonesia, dirancang untuk guru yang harus memilih jenis output, mengisi form panjang, lalu menyalin hasilnya ke AI eksternal. Semua pengetahuan domain ada di sana, tetapi eksekusinya seluruhnya di pundak guru.

NOS sudah memiliki AI Studio yang jauh lebih dalam secara teknis — dengan pipeline ATP → Prota → Modul Ajar → LKPD → Kisi-kisi yang terintegrasi ke data sekolah nyata. Namun fondasi generatif RYU (sistem prompt, context-awareness proaktif) masih dalam tahap minimal.

**Gap utama bukan soal fitur generasi konten** — NOS sudah bisa menghasilkan Modul Ajar DOCX, Slide PPTX, LKPD, Kisi-kisi, Storyboard Video. **Gap utama adalah bagian hulu**: RYU belum memiliki pengetahuan domain terkodifikasi yang setara dengan yang ada di `prompt-generator-guru` — terutama regulasi (Permendikdasmen No.1/2026, struktur PM), taksonomi SOLO & Bloom untuk penguncian kualitas output, dan logika rantai LK 6.

---

## A. Pemetaan Lengkap 18 Modul prompt-generator-guru

### Struktur Organisasi

[FACT:REPO] `src/data/modules/index.ts` mendefinisikan urutan display 18 modul dari 3 file:
- `part1Planning.ts` — 6 modul perencanaan dan asesmen
- `part2MediaCreative.ts` — 10 modul media, kreatif, dan kelas
- `part3CbtAndLk6.ts` — 4 modul CBT dan Rantai LK 6

---

### Kategori 1: Perencanaan & Bahan Ajar

#### Modul 1: RPP Prompter (`id: rpp`)
**Domain:** Perangkat pembelajaran, Kurikulum Merdeka, Permendikdasmen No.1/2026  
**Jenis output:** 5 varian — RPP Lengkap, RPP 1 Lembar, Modul Ajar, RPPH (PAUD), RPL BK  
**Logika pengerjaan:** Guru mengisi identitas (mapel, jenjang, materi, alokasi), pilih jenis dokumen dan model pembelajaran, tulis Tujuan Pembelajaran (TP), pilih 2–4 dari 8 Dimensi Profil Lulusan. Sistem menyusun prompt terstruktur dengan seksi A-D.  
**Pengetahuan domain terkandung:**
- Jangkar regulasi: Permendikdasmen No. 1 Tahun 2026
- 8 Dimensi Profil Lulusan (Keimanan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi)
- Sintaks 6 model pembelajaran (PBL, PjBL, Discovery, Inquiry, Berdiferensiasi, Bermain Bermakna)
- Larangan eksplisit: dilarang aktivitas klise tanpa rincian, dilarang mengulang aktivitas identik antar pertemuan
- Istilah otomatis menyesuaikan jenjang: "peserta didik" vs "anak didik" vs "konseli"

**Standar kualitas:** Prompt mengunci struktur wajib (identitas, langkah per pertemuan, asesmen 3 jenis, pengayaan/remedial/glosarium)

---

#### Modul 2: RPP & Asesmen PM (`id: rpp-asesmen`)
**Domain:** Pembelajaran Mendalam (PM), Panduan Mapel resmi  
**Logika pengerjaan:** Struktur 4 bagian resmi PM — Identifikasi → Desain → Pengalaman Belajar (Memahami–Mengaplikasi–Merefleksi) → Asesmen + Rubrik. Setiap pertemuan wajib memuat 3 tahapan PM dengan 3 prinsip eksplisit: [Berkesadaran], [Bermakna], [Menggembirakan].  
**Pengetahuan domain:**
- Standar Pembelajaran Mendalam Kurikulum Merdeka
- Rubrik 4 level: Baru Berkembang → Layak → Cakap → Mahir
- Daftar Cek Kualitas Rubrik REV (self-audit TP vs prinsip PM vs rubrik)
- Larangan: label PM tanpa bukti aktivitas konkret, rubrik identik antar pertemuan

---

#### Modul 3: Asesmen Prompter (`id: asesmen`)
**Domain:** Penilaian pendidikan, Taksonomi Bloom C1–C6  
**Logika pengerjaan:** 5 jenis asesmen (Kuis, UH, STS, SAS, Diagnostik), jumlah soal fleksibel, distribusi komposisi bentuk soal (PG/Isian/Menjodohkan/Uraian) harus cocok persis dengan total. Validasi form mencegah ketidaksesuaian jumlah.  
**Pengetahuan domain:**
- Taksonomi Bloom C1–C6 (LOTS/MOTS/HOTS)
- Kisi-kisi, naskah soal, kunci jawaban + pembahasan, pedoman penskoran, rubrik uraian skala 0–4, paket remedial
- Fokus kontekstual: soal berbasis situasi kehidupan sehari-hari siswa Indonesia

---

#### Modul 4: LKPD Prompter (`id: lkpd`)
**Domain:** Lembar Kerja Peserta Didik berbasis model pembelajaran  
**Logika pengerjaan:** Pilih model (PBL, PjBL, Discovery, dll.), jumlah sesi, kegiatan diferensiasi konten/proses/produk, integrasi kelompok + mandiri.

---

#### Modul 5: Bahan Ajar SOLO (`id: bahan-ajar`)
**Domain:** Taksonomi SOLO (Unistruktural, Multistruktural, Relasional, Extended Abstract)  
**Logika pengerjaan:** Konten bertingkat sesuai kesiapan siswa — dari konsep dasar hingga transfer ke situasi baru.

---

#### Modul 6: Paket PAUD Ceria (`id: paud-ceria`)
**Domain:** Kurikulum PAUD/TK, pembelajaran berbasis bermain  
**Logika pengerjaan:** Paket lengkap PAUD — Tema, kegiatan sentra, RPPH + materi cerita + ilustrasi bergambar.

---

### Kategori 2: Media, Visual & Slide

#### Modul 7: MPI Prompter (`id: mpi`)
**Domain:** Media Pembelajaran Interaktif berbasis HTML/React/SCORM  
**Logika pengerjaan:** 8 jenis MPI (Petualangan, Game, Simulasi/Lab Virtual, Kuis Interaktif, Cerita Interaktif, Komik Digital, Eksplorasi Peta, Drag & Drop), 5 bentuk luaran. Spesifikasi multi-perangkat: HP (360px), Laptop (1440px), PID/TV 52" (1920px+).  
**Pengetahuan domain:**
- Aksesibilitas: tombol sentuh minimum 48×48px, teks jenjang-aware
- Offline-first: dilarang CDN eksternal pada HTML mandiri
- Teknik: Web Audio API tanpa file eksternal, Fullscreen API, navigasi 5 bagian standar

---

#### Modul 8: Video Prompter (`id: video`)
**Domain:** Produksi video edukatif AI (Google Flow/Veo, Kling AI, Runway)  
**Logika pengerjaan:** Naskah per adegan (5–12 adegan) + Voice Over 15–22 kata per 8 detik + Visual Prompt (Bahasa Inggris) + SFX. Kunci konsistensi karakter (Character Lock) diulang di setiap adegan.  
**Pengetahuan domain:**
- Konvensi aman filter AI video: "no text, no subtitles, no logos, no watermarks"
- Continuity antar adegan
- Shot types: wide shot, slow dolly in, gentle pan, macro close-up

---

#### Modul 9: Poster Prompter (`id: poster`)
**Domain:** Desain komunikasi visual edukatif  
**Logika pengerjaan:** 2 prompt terpisah — Konten & Layout (AI Chat) + Ilustrasi (AI Gambar). 7 ukuran standar, palet warna hex dikunci.  
**Pengetahuan domain:**
- Prinsip poster: hirarki teks (judul 7 kata, hook 14 kata, poin 3–5 kata), total teks ≤140 kata
- Zona tata letak: atas 20% / isi 65% / footer+QR 15%
- Konvensi AI image: "NO text, NO letters, NO numbers, NO watermarks"

---

#### Modul 10: Deck Prompter (`id: deck`)
**Domain:** Presentasi & komunikasi publik pendidikan  
**Logika pengerjaan:** Alokasi slide otomatis (pembuka 15%, isi 70%, penutup 15%), interaksi audiens terjadwal setiap 10 menit, catatan pembicara per slide.  
**Jenis:** 4 (kelas, workshop, seminar, sosialisasi orangtua)

---

#### Modul 11: Game Edukasi (`id: game`)
**Domain:** Game-based learning, desain mekanik edukatif  
**Logika pengerjaan:** Mekanik game (level, poin, timer, badge), integrasi TP ke tantangan permainan.

---

#### Modul 12: Cerita Anak (`id: cerita`)
**Domain:** Sastra anak bergambar, karakter, pesan moral  
**Logika pengerjaan:** Karakter utama + setting + konflik + resolusi berbasis nilai pendidikan karakter.

---

#### Modul 13: Sastra Edukasi (`id: sastra`)
**Domain:** Karya sastra (puisi, pantun, cerpen) berbasis materi pelajaran  
**Logika pengerjaan:** Genre sastra pilihan, tema = materi pelajaran, diksi jenjang-appropriate.

---

#### Modul 14: Ice Breaking (`id: ice-breaking`)
**Domain:** Dinamika kelas, transisi pembelajaran  
**Logika pengerjaan:** Aktivitas pembuka/jeda 5–10 menit yang terhubung ke materi, ramah inklusif.  
**Pengetahuan domain:**
- Larangan ketat: dilarang aktivitas yang mempermalukan atau menyudutkan siswa
- Ramah siswa pemalu dan berkebutuhan gerak terbatas

---

### Kategori 3: CBT dan Rantai LK 6

#### Modul 15: CBT Prompter (`id: cbt`)
**Domain:** Aplikasi ujian online (Computer Based Test)  
**Logika pengerjaan:** Spesifikasi teknis lengkap — 3 jenis ujian (Ulangan Kelas, Tryout, Latihan Mandiri), 2 pilihan backend gratis (GitHub Pages + Google Sheets, atau Cloudflare Pages + D1 SQLite). Panduan deploy langkah-demi-langkah untuk guru pemula.  
**Pengetahuan domain:**
- Anti-cheat: token ujian, acak soal/opsi, deteksi pindah tab
- Keamanan: kunci jawaban WAJIB dihitung di backend (tidak boleh bocor ke browser)
- Fitur: timer auto-submit, panel guru PIN, rekap nilai CSV

---

#### Modul 16: Konteks Prompter LK 6.1 (`id: konteks`)
**Domain:** Pembelajaran Mendalam — Identifikasi Konteks Autentik  
**Logika pengerjaan:** Langkah 1 dari 3 rantai berantai. Menghasilkan tabel N konteks (4 jenis: Ilmiah, Data, Sosial, Budaya Lokal) dengan kolom: Jenis Konteks | Deskripsi Alat Berpikir | Konsep Kunci | Indikator Berpikir C4–C6 | Indikator Berperilaku | Pertanyaan Pemantik.  
**Pengetahuan domain:**
- Prinsip: konteks adalah *alat berpikir*, bukan tempelan nama tempat/tokoh
- Kognisi minimum C4 (Menganalisis) hingga C6 (Mencipta)
- Uji anti-konteks tempelan: wajib bukti kenapa konteks tidak bisa dihilangkan
- Output berisi "SALIN KE LK 6.2" — daftar konteks siap diteruskan ke langkah berikutnya

---

#### Modul 17: Matriks Prompter LK 6.2 (`id: matriks`)
**Domain:** Pembelajaran Mendalam — Matriks Pembelajaran  
**Logika pengerjaan:** Langkah 2 dari 3. N konteks dari LK 6.1 → N baris matriks (1-ke-1 wajib). Format tabel: Pertemuan & Konteks | KKTP HOTS C4–C6 | Model & Sintaks | Pengalaman Belajar (Memahami→Mengaplikasi→Merefleksi) | Media Konkret | Bukti Asesmen & Rubrik.  
**Pengetahuan domain:**
- KKO HOTS: menganalisis (C4), mengevaluasi (C5), merancang/mencipta (C6)
- Sintaks 6 model: 5E, PBL, PjBL, Discovery, Inquiry, STEM Design Process
- Larangan: media generik tanpa sebut benda konkret yang dipegang murid

---

#### Modul 18: Bahan Ajar LK 6.3 (`id: bahan-ajar-lk6`)
**Domain:** Pembelajaran Mendalam — Bahan Ajar Integratif SOLO  
**Logika pengerjaan:** Langkah 3 dari 3. N baris matriks dari LK 6.2 → N bahan ajar. Template wajib 9 bagian per pertemuan: Header → Pemantik → Peta Pikiran → Sajian Integratif → Materi SOLO 3 Tingkat → Eksplorasi 1 (Terbimbing) → Eksplorasi 2 (Kontekstual) → Tantangan Kreatif C6 → Refleksi Karakter.  
**Pengetahuan domain:**
- Taksonomi SOLO: Dasar (Uni-Multi) → Relasional → Extended Abstract
- Anti copy-paste: N pertemuan wajib berbeda konteks, data, dan aktivitas
- Refleksi Karakter: 3 pertanyaan (nilai, metakognisi, aksi nyata)

---

### Teknik Instruksi Utama yang Digunakan

[FACT:REPO] Semua 18 modul menggunakan pola yang sama dalam `buildPrompts()`:

1. **Header identitas terstruktur** — nama · mapel · jenjang · materi sebagai baris pertama prompt
2. **Seksi dengan separator tipografi** — `─── A. KONFIGURASI ───`, `─── B. JANGKAR ───`
3. **Jangkar TP eksplisit** — TP ditulis sebagai daftar bernomor, dilarang diselewengkan
4. **Larangan konkret** — setiap modul punya seksi `─── LARANGAN ───` dengan larangan spesifik dan terukur (bukan "hasilkan yang baik")
5. **Format output dikontrak** — kolom tabel, jumlah bagian, panjang teks diminta secara presisi
6. **Dua prompt untuk media** — poster, video, MPI menghasilkan prompt terpisah untuk chat AI + image/video AI

---

## B. Inventaris Kemampuan NOS Saat Ini

### B.1 — AI Studio (Pipeline Akademik)

[FACT:CODE] `Api_v1_ai.php` mendefinisikan endpoint-endpoint berikut yang semuanya sudah aktif:

| Endpoint | Kemampuan |
|---|---|
| `POST /ai/studio/createProject` | Buat proyek ajar baru (mapel + fase + CP) |
| `POST /ai/studio/deriveTp` | Generate TP/ATP dari CP via AI |
| `POST /ai/studio/protaPromes` | Generate Prota dan Promes dari ATP |
| `POST /ai/studio/modulAjar` | Generate Modul Ajar → DOCX |
| `POST /ai/studio/lkpd` | Generate LKPD → DOCX |
| `POST /ai/studio/kisiKisi` | Generate kisi-kisi soal dari proyek |
| `POST /ai/studio/injectCbt` | Injeksi soal ke Bank Soal CBT internal |
| `POST /ai/studio/bundle` | Download ZIP seluruh aset proyek |
| `POST /ai/studio/generateSlide` | Generate presentasi → PPTX |
| `POST /ai/studio/generateVisual` | Generate gambar/diagram edukatif |
| `POST /ai/studio/generateStoryboard` | Generate storyboard video |
| `POST /ai/studio/publishMedia` | Terbitkan media ke e-learning |

**Pipeline terintegrasi:** CP → TP/ATP → Prota/Promes → Modul Ajar → LKPD → Kisi-kisi → Injeksi CBT → Bundle DOCX/PPTX

[FACT:CODE] `AiStudioPage.tsx` — Tab yang tersedia:
- **Studio & Media** — Pipeline proyek estafet + media generator
- **NOS Intelligence Prompt** (add-on) — Perancang prompt terstruktur untuk Canva/CapCut/PPT
- **Asisten Guru** (`ChatTab`) — Chat bebas dengan skill AI
- **Spesialis & Video** (`RoleVideoTab`) — Role-based specialist + video material queue
- **KBA Regulasi** (`KnowledgeTab`) — Knowledge Base regulasi pendidikan Indonesia
- **Co-Pilot Publik** (admin) — Generator konten website sekolah
- **Kuota & Pengaturan** (admin)

### B.2 — NOS Intelligence Prompt (add-on)

[FACT:CODE] `IntelligencePromptTab.tsx` — Ini adalah fitur yang paling mendekati kemampuan `prompt-generator-guru`, tetapi dengan pendekatan berbeda:

- **Input:** Pilih platform tujuan (Canva, CapCut, Omni/LLM, PPT, Visual Edu) + blueprint + konteks kurikulum (auto-pull dari proyek guru yang ada)
- **Konteks otomatis:** Menarik CP, TP/ATP, Prota, Promes dari proyek AI Studio guru yang terpilih
- **Output:** Prompt terstruktur 9 seksi (Role, Objective, Curriculum Context, Input Specification, Task Instructions, Constraints, Output Format, Quality Criteria, Validation Checklist)
- **Evaluasi:** Skor Rubrik 0–100 (auto-eval dengan threshold)
- **Versioning:** Tiap optimasi menyimpan versi baru dengan tracking skor
- **Mode:** Arsitek Terstruktur (0 kredit) atau AI Deep Architect (1 kredit)
- **Library & Approval:** Pustaka tersimpan + alur persetujuan Blueprint Sekolah oleh admin/kurikulum

### B.3 — RYU Fondasi

[FACT:CODE] `Ryu_service.php`:

**Metode tersedia:**
- `ask(message, schoolContext, role, namaSekolah)` — Chat dengan konteks sekolah
- `buildSchoolContext(role, userId)` — Membangun konteks berdasarkan role
- `getProactiveGreeting(role, userId, namaUser, namaSekolah)` — Sapaan proaktif dengan cache 30 menit

**Data yang sudah bisa diakses `buildSchoolContext()`:**

| Role | Data yang Diakses |
|---|---|
| **Guru** | Jadwal mengajar hari ini & besok, status ATP & modul ajar (`ai_studio_proyek`), absensi KBM belum diisi, siswa sering absen (>3x/bulan), siswa nilai di bawah KKM, deadline rapor dalam 7 hari |
| **Kepsek / Operator / Admin** | Kehadiran guru hari ini vs total, jumlah siswa aktif vs total, tagihan SPP jatuh tempo minggu ini, 3 pengumuman terbaru |
| **Siswa** | Jadwal hari ini & besok, nilai terbaru, tugas/LKPD yang belum dikumpulkan (deadline mendatang) |
| **Orangtua** | Status kehadiran anak hari ini (gerbang), nilai anak terbaru, tagihan SPP belum bayar |

**Endpoint RYU yang sudah ada:**
- `POST /api/v1/ai/ryu/chat` — Chat dengan konteks (body: message, context)
- `GET /api/v1/ai/ryu/greeting` — Sapaan proaktif per role
- `GET /api/v1/ai/ryu/quota` — Status kuota

**Infrastruktur:**
- Multi-provider: Gemini (aktif, model `gemini-1.5-flash`), OpenAI (stub), Anthropic (stub)
- Quota per tenant per bulan dari `saas_packages.ai_quota_monthly`
- Cache sapaan proaktif 30 menit di `ryu_greeting_cache` (tenant DB)
- Token logging di `saas_ai_quota_logs`

[FACT:CODE] `Ai_provider_service.php` — System prompt RYU saat ini:
```
"Kamu adalah RYU, asisten AI NOS yang membantu {$role} di {$namaSekolah}. 
Kamu hanya membahas hal yang berkaitan dengan data dan kegiatan sekolah. 
Jawab dalam Bahasa Indonesia yang ramah dan profesional."
```

> **Catatan kritis:** System prompt ini sangat generik. RYU tidak tahu bahwa dia adalah karyawan lama yang mengerti kurikulum Indonesia, Permendikdasmen, Taksonomi Bloom, standar Pembelajaran Mendalam, atau struktur pedagogis apapun.

---

## C. Matriks Perbandingan: 18 Modul vs Kemampuan NOS

### Status Legend
- ✅ **Sudah ada** — NOS sudah bisa mengeksekusi ini secara native
- ⚡ **Perlu diperkuat** — Ada dasar di NOS tetapi domain knowledge-nya kurang
- 🔨 **Perlu dibangun** — Belum ada di NOS sama sekali
- ⬛ **Tidak relevan** — Bukan domain RYU (alat yang guru pakai di luar NOS)

| # | Modul | Status | Catatan |
|---|---|---|---|
| 1 | RPP Prompter (Modul Ajar) | ✅ Sudah ada | NOS menghasilkan Modul Ajar DOCX via `ai_studio->modulAjar()` dari pipeline ATP. Yang kurang: sistem prompt tidak mengunci Permendikdasmen No.1/2026, 8 DPL, model pembelajaran, dan larangan eksplisit. |
| 2 | RPP & Asesmen PM (Pembelajaran Mendalam) | ⚡ Perlu diperkuat | Modul ajar NOS belum secara eksplisit mengimplementasikan 3 tahapan PM (Memahami–Mengaplikasi–Merefleksi) dengan 3 prinsip ([Berkesadaran], [Bermakna], [Menggembirakan]) |
| 3 | Asesmen (Kisi-kisi + Soal + Rubrik) | ✅ Sudah ada | NOS punya `kisiKisi()` dan `injectCbt()`. Yang kurang: level kognitif C1–C6 tidak dikunci di prompt, rubrik 4 level belum terstruktur eksplisit |
| 4 | LKPD | ✅ Sudah ada | NOS punya `lkpd()` → DOCX. Kualitas instruksi pedagogisnya belum setara dengan spesifikasi modul LKPD di `prompt-generator-guru` |
| 5 | Bahan Ajar SOLO | ⚡ Perlu diperkuat | NOS punya modul ajar tapi belum ada taksonomi SOLO eksplisit (Uni → Multi → Relasional → Extended Abstract) |
| 6 | Paket PAUD Ceria | 🔨 Perlu dibangun | NOS tidak mendukung jenjang PAUD/TK secara spesifik |
| 7 | MPI (Media Pembelajaran Interaktif) | ⚡ Perlu diperkuat | NOS Intelligence Prompt sudah ada. Yang tidak ada: 8 jenis MPI, spesifikasi multi-perangkat PID/TV 52", persyaratan offline-first HTML |
| 8 | Video Prompter | ✅ Sudah ada | `generateStoryboard()` + `RoleVideoTab` + `Ai_video_material_service`. Yang kurang: Character Lock, konvensi "no text/subtitles", platform-specific (Flow/Kling/Runway) |
| 9 | Poster Prompter | ⚡ Perlu diperkuat | `generateVisual()` ada di NOS. Yang tidak ada: spesifikasi poster terstruktur (ukuran, palet hex, tata letak zona, 2-prompt workflow) |
| 10 | Deck Prompter (Presentasi) | ✅ Sudah ada | `generateSlide()` → PPTX ada. Yang kurang: alokasi slide otomatis, catatan pembicara, interaksi audiens terjadwal |
| 11 | Game Edukasi | 🔨 Perlu dibangun | Tidak ada di NOS |
| 12 | Cerita Anak Bergambar | 🔨 Perlu dibangun | Tidak ada di NOS |
| 13 | Sastra Edukasi | 🔨 Perlu dibangun | Tidak ada di NOS |
| 14 | Ice Breaking | 🔨 Perlu dibangun | Tidak ada di NOS |
| 15 | CBT Prompter (deploy eksternal) | ⬛ Tidak relevan | NOS punya sistem CBT sendiri yang lebih baik (`injectCbt()`). Modul ini untuk CBT di luar NOS (GitHub Pages/Cloudflare). |
| 16 | Konteks LK 6.1 | ⚡ Perlu diperkuat | NOS Intelligence Prompt punya curriculum-context, tapi tidak ada konsep "identifikasi konteks sebagai alat berpikir" dengan 4 jenis konteks + indikator C4–C6 |
| 17 | Matriks LK 6.2 | ⚡ Perlu diperkuat | Prota/Promes sudah ada. Matriks per-konteks dengan sintaks model + media konkret per baris belum ada |
| 18 | Bahan Ajar LK 6.3 | ⚡ Perlu diperkuat | Pipeline ATP → Modul Ajar ada. Template 9-bagian LK 6.3 (Pemantik, Peta Pikiran, SOLO bertingkat, Tantangan C6, Refleksi Karakter) belum ada |

---

## D. Gap Analysis: Data yang Dibutuhkan RYU tapi Belum Ada

### D.1 — Gap Knowledge Domain (Pengetahuan yang Belum Ter-encode di RYU)

RYU saat ini hanya memiliki system prompt generik. Pengetahuan domain berikut ada di `prompt-generator-guru` tapi tidak ada di NOS:

| Domain Knowledge | Di prompt-generator-guru | Di RYU saat ini |
|---|---|---|
| Regulasi: Permendikdasmen No.1/2026 | ✅ Ter-encode di RPP & Asesmen PM prompt | ❌ Tidak ada di system prompt |
| 8 Dimensi Profil Lulusan | ✅ Checklist pilihan di setiap modul perencanaan | ❌ Tidak ada |
| Taksonomi Bloom C1–C6 (dan larangan C1–C2) | ✅ Dikunci di Asesmen & LK 6 | ❌ Tidak ada |
| Taksonomi SOLO (4 level) | ✅ Diimplementasikan di bahan-ajar dan LK 6.3 | ❌ Tidak ada |
| 3 Tahapan PM (Memahami–Mengaplikasi–Merefleksi) | ✅ Dikunci di RPP & Asesmen PM | ❌ Tidak ada |
| 3 Prinsip PM (Berkesadaran, Bermakna, Menggembirakan) | ✅ Label eksplisit di setiap aktivitas | ❌ Tidak ada |
| Rubrik 4 level (Baru Berkembang–Layak–Cakap–Mahir) | ✅ Spesifikasi format tabel | ❌ Tidak ada |
| Sintaks 6 model pembelajaran | ✅ Pilihan dropdown dengan implikasi pedagogi | ❌ Tidak ada |
| Konsep "Konteks sebagai alat berpikir" (LK 6.1) | ✅ Prinsip utama dengan uji anti-tempelan | ❌ Tidak ada |
| KKO HOTS C4–C6 (dan larangan C1–C2) | ✅ Dikunci di LK 6.1 & 6.2 | ❌ Tidak ada |

### D.2 — Gap Data Konteks Sekolah (Data yang Dibutuhkan tapi Belum Tersedia/Terhubung ke RYU)

| Data yang Dibutuhkan | Status di NOS |
|---|---|
| **ATP per pertemuan** (urutan materi, pertemuan ke-N dari total) | ⚠️ Tersimpan di `ai_studio_proyek` tapi `buildSchoolContext` hanya cek status, tidak membaca detail TP/ATP per pertemuan |
| **Riwayat pertemuan terlaksana** (pertemuan ke berapa sudah dilakukan) | ❌ Belum terhubung ke `buildSchoolContext`. Data ada di `presensi_kbm_jurnal` tapi tidak diagregasi menjadi "pertemuan ke-N dari ATP" |
| **Konten modul ajar yang sudah dibuat** (tujuan, kegiatan, media) | ❌ `buildSchoolContext` hanya tahu status_tahap proyek, bukan isi modul ajar |
| **Kisi-kisi dan soal yang sudah dibuat** | ❌ Tidak ada di konteks |
| **Riwayat nilai per KD/TP** (bukan hanya nilai akhir) | ❌ Hanya `rapor_nilai_akhir`, tidak per TP/indikator |
| **Agenda/kalender akademik** (PTS, PAS, libur, event) | ❌ Belum ada di `buildSchoolContext` (hanya deadline rapor) |
| **Data siswa berkebutuhan khusus / catatan khusus** | ❌ Tidak ada (selain pola absensi) |

[FACT:CODE] `AI_COMPANION_SPEC.md` Section 8 mengakui gap ini secara eksplisit:
- Data ATP dan modul ajar: ⚠️ "Sebagian ada, perlu pipeline lengkap"
- Engine konteks per guru per waktu: ❌ "Belum ada — perlu dibangun"
- Notifikasi proaktif di dashboard: ❌ "Belum ada"

### D.3 — Gap Eksekusi (Fungsi yang Harus Dimiliki RYU tapi Belum Ada)

Ini adalah gap paling kritis untuk mewujudkan visi "karyawan virtual":

| Fungsi | Status |
|---|---|
| **Discovery Dialog** — RYU bertanya sendiri jika data tidak cukup sebelum mengeksekusi | ❌ Belum ada. `ask()` langsung merespons tanpa fase discovery |
| **Konfirmasi di titik keputusan penting** — "Apakah saya pakai model PBL atau Discovery?" | ❌ Belum ada alur konfirmasi terstruktur |
| **Multi-turn dengan memori sesi** | ❌ `ryuChat` adalah stateless — tidak menyimpan history percakapan |
| **Eksekusi langsung ke sistem** — "Saya sudah buatkan draft-nya, mau disimpan?" | ❌ RYU hanya merespons teks, tidak bisa trigger `modulAjar()` atau pipeline lainnya |
| **Notifikasi proaktif tanpa dipanggil** | ❌ `getProactiveGreeting()` ada tapi hanya dipanggil saat user membuka halaman |

---

## E. Kemampuan yang Hanya Ada di Satu Sisi

### E.1 — Di prompt-generator-guru tapi TIDAK ada di NOS

1. **Rantai LK 6 berantai** (Konteks 6.1 → Matriks 6.2 → Bahan Ajar 6.3) sebagai workflow tiga langkah dengan handoff terstruktur
2. **Game edukasi** — desain game dengan mekanik poin/level
3. **Cerita anak bergambar** — narasi + visual character
4. **Sastra edukasi** — puisi, pantun, cerpen berbasis materi
5. **Ice breaking** — aktivitas transisi kelas
6. **MPI multi-perangkat spesifik** — spesifikasi PID/TV 52" dengan persyaratan aksesibilitas kelas
7. **CBT deploy eksternal** (tapi ini tidak relevan karena NOS punya CBT sendiri)
8. **Video Character Lock** — teknik mempertahankan konsistensi karakter antar adegan

### E.2 — Di NOS tapi TIDAK ada di prompt-generator-guru

1. **Data konteks sekolah nyata** — jadwal, nilai, absensi, tagihan, deadline rapor langsung dari DB
2. **Pipeline terintegrasi CP → ATP → Modul Ajar → LKPD → Kisi-kisi → CBT** dalam satu alur terkelola
3. **Output file format native** — DOCX (Modul Ajar, LKPD), PPTX (Slide), ZIP bundle
4. **Injeksi langsung ke sistem NOS** — soal dari kisi-kisi langsung masuk Bank Soal CBT
5. **Knowledge Base Regulasi** (KBA) — dokumen regulasi pendidikan Indonesia yang bisa di-retrieve
6. **Multi-role awareness** — konteks berbeda untuk guru, kepsek, siswa, orangtua
7. **Quota management per tenant** — monitoring dan topup token AI
8. **Sapaan proaktif berbasis data real-time** dengan cache (sudah berjalan)
9. **Role-based specialist** — persona AI spesialis (kurikulum, BK, keuangan, dll.)
10. **Versioning & approval workflow** untuk prompt Intelligence

---

## F. Rekomendasi Adopsi Berbasis Bukti

### F.1 — Adopsi Langsung: Pengetahuan Domain ke System Prompt RYU

**Prioritas Tertinggi.** `Ryu_service.php` baris `$systemPrompt` adalah satu blok teks generik. Seluruh pengetahuan domain dari `prompt-generator-guru` yang relevan bisa diadopsi sebagai basis pengetahuan permanent RYU:

Yang harus diadopsi:
- Prinsip 3 tahapan PM (Memahami–Mengaplikasi–Merefleksi) + 3 prinsip ([Berkesadaran], [Bermakna], [Menggembirakan])
- 8 Dimensi Profil Lulusan
- Taksonomi Bloom C1–C6 dan pemahaman LOTS/MOTS/HOTS
- Taksonomi SOLO 4 level
- Rubrik 4 level (Baru Berkembang–Layak–Cakap–Mahir) sebagai standar
- Larangan-larangan pedagogis yang sudah terbukti efektif (aktivitas klise, konteks tempelan, copy-paste antar pertemuan)
- Referensi Permendikdasmen No.1/2026

**Cara adopsi:** Bukan dengan menambah menu baru, tapi dengan memperkaya `$systemPrompt` di `Ryu_service::ask()` dan `getProactiveGreeting()` — dan lebih ideal dengan membuat RYU menggunakan KBA Regulasi yang sudah ada.

---

### F.2 — Perkuat: Prompt Engineering untuk Output Generatif yang Ada

[FACT:CODE] NOS sudah punya `modulAjar()`, `lkpd()`, `kisiKisi()`, `generateSlide()`, `generateStoryboard()`. Tapi kualitas intruksi di service-service tersebut belum diinvestigasi dalam laporan ini — bisa jadi sudah baik, bisa jadi masih generik seperti RYU.

Yang perlu dipastikan (bukan implementasi, perlu investigasi lanjut):
- Apakah `Ai_studio_service::modulAjar()` sudah mengunci Permendikdasmen No.1/2026?
- Apakah `kisiKisi()` sudah mengunci level C1–C6 dan format tabel kisi-kisi standar?
- Apakah `generateSlide()` sudah menghasilkan catatan pembicara dan momen interaksi?

---

### F.3 — Bangun: Konten Kreatif yang Murni Belum Ada

Kategori ini tidak membutuhkan integrasi data sekolah, jadi bisa berdiri sendiri sebagai kapabilitas generatif RYU:
- **Ice breaking** — langsung bisa diimplementasikan, tanpa data konteks
- **Cerita anak** dan **Sastra edukasi** — generasi kreatif berbasis mapel dan jenjang

Untuk kategori ini, pola dari `prompt-generator-guru` bisa diadopsi sebagai instruksi generasi — bukan sebagai form yang guru isi, melainkan sebagai pengetahuan yang RYU gunakan saat guru bilang "buatkan ice breaking buat kelas IPA besok."

---

### F.4 — Prioritas Pembangunan: Context Engine yang Richer

Ini adalah kebutuhan paling kritis untuk mewujudkan visi "karyawan virtual":

Berdasarkan gap D.2, `buildSchoolContext()` harus diperluas dengan:
1. **Detail ATP per pertemuan** — bukan hanya status proyek, tapi materi pertemuan ke-N dari total
2. **Riwayat pertemuan terlaksana** — dari `presensi_kbm_jurnal`, dihitung berapa pertemuan sudah terjadi vs total ATP
3. **Kalender akademik** — PTS, PAS, hari libur, event sekolah

Tanpa ini, RYU tidak bisa tahu "besok pertemuan ke-3 dari 8 untuk materi Fungsi Komposisi" seperti skenario di `AI_COMPANION_SPEC.md`.

---

### F.5 — Tidak Diadopsi: Mekanisme Generator Form

`prompt-generator-guru` adalah form-based generator yang membutuhkan guru mengisi banyak field, lalu menyalin hasilnya ke AI eksternal. Ini bertentangan langsung dengan visi RYU.

[FACT:DOC] Founder sudah menyatakan dengan jelas:
> *"hei ryu itu bukan prompt generator... ryu itu 100x lebih cerdas, tanpa harus menghasilkan prompt... dialah penghasil seluruh hulu-hilir administrasi, dia karyawan lama yang pintar"*

Yang diadopsi dari `prompt-generator-guru`: **pengetahuan domain** dan **standar kualitas** yang terkodekan di dalam prompt-nya — bukan mekanisme generator-nya.

---

## G. Ringkasan Temuan Kunci

| Dimensi | prompt-generator-guru | NOS (RYU + AI Studio) |
|---|---|---|
| **Model interaksi** | Form + Copy-paste ke AI eksternal | Chat proaktif berbasis data sekolah |
| **Data konteks** | Tidak ada (semua diisi guru) | Jadwal, nilai, absensi, ATP, tagihan — real-time |
| **Pipeline output** | Prompt teks untuk dikirim ke AI lain | DOCX, PPTX, ZIP, injeksi Bank Soal — langsung ke sistem |
| **Knowledge domain** | Ter-encode ketat (PM, SOLO, Bloom, Permendikdasmen) | Generik, belum ter-encode |
| **Jenis output yang bisa dibuat** | 18 jenis, termasuk kreatif (cerita, sastra, game, ice-breaking) | ~12 jenis (perencanaan, asesmen, media — tapi tidak kreatif) |
| **Kontrol kualitas output** | Larangan konkret + Rubrik REV + Self-audit checklist | Belum ada standar penguncian kualitas eksplisit di RYU |
| **Alur konfirmasi** | Tidak ada (guru yang memutuskan) | Tidak ada (RYU belum bisa discovery/konfirmasi) |
| **Multi-turn memory** | Tidak ada | Belum ada di RYU |

**Kesimpulan utama:**

NOS lebih canggih secara infrastruktur dan pipeline — tapi RYU-nya masih "bodoh" secara domain. `prompt-generator-guru` tidak canggih secara infrastruktur — tapi "pintar" secara domain. Langkah terpenting bukan membangun fitur baru, melainkan mentransfer pengetahuan domain dari `prompt-generator-guru` ke dalam sistem prompt dan instruksi generasi NOS yang sudah ada.

---

*Laporan ini berbasis bukti dari kode aktual. Semua klaim [FACT:CODE] merujuk file yang dibaca langsung. Tidak ada asumsi atau rencana implementasi prematur.*
