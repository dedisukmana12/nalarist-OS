# NOS INTELLIGENCE PROMPT
## PRODUCT REQUIREMENTS DOCUMENT (PRD)

**Document ID:** NIP-PRD-001  
**Version:** 1.0.0  
**Status:** APPROVED FOR IMPLEMENTATION  
**Parent Platform:** Nalarist OS (NOS) — Sub-Module of `NOS AI Studio`  
**Add-On Key:** `intelligence_prompt` (Default `OFF`)

---

## 1. PRODUCT OVERVIEW

**NOS Intelligence Prompt** adalah *engine* penghasil, penilai, dan pengoptimal prompt profesional di dalam `NOS AI Studio` yang membantu guru mengubah kebutuhan mengajar serta data kurikulum sekolah (CP, TP, ATP, Prota, Promes) menjadi instruksi prompt siap pakai untuk platform eksternal (Canva, CapCut, Omni/ChatGPT/Claude/Gemini, PPT/Gamma, Visual Edu) dalam pembuatan bahan ajar, materi `.docx`, presentasi `.pptx`, dan video tutorial pembelajaran.

## 2. TARGET USERS

- **Primary Tenant Users:** Guru Mata Pelajaran, Guru Kelas, Wali Kelas, Tim Kurikulum.
- **Tenant Approvers / Managers (`ai_studio.manage`):** Admin Sekolah, Kepala Sekolah/Madrasah, Wakamad Kurikulum.
- **Platform Users (`owner`):** SaaS Owner pada Cockpit `/app/saasowner`.

## 3. FUNCTIONAL REQUIREMENTS

### FR-001: Plug & Play Add-On Gating
- Add-on dikendalikan oleh flag `intelligence_prompt` yang secara default bernilai `false` (`OFF`).
- SaaS Owner memiliki tab menu terpisah **"Plug & Play Paket Add-On"** di `/app/saasowner` untuk mengaktifkan/menonaktifkan add-on per paket (`saas_packages`) maupun per sekolah (`saas_tenants`).
- Jika `intelligence_prompt` bernilai `false`, endpoint API tenant menolak akses dengan HTTP `403 FEATURE_NOT_AVAILABLE` dan sub-tab pada `NOS AI Studio` tidak ditampilkan.

### FR-002: Read-Only Curriculum & Teacher Context Integration
- Guru dapat memilih konteks langsung dari database tenant terisolasi (*read-only*):
  - Mata pelajaran yang diampu (`master_mapel` terfilter oleh `Ai_authorization::allowedMapelIds`).
  - Fase (`A`–`F`), tingkat/kelas, dan semester aktif (`master_tp`, `master_smt`).
  - Capaian Pembelajaran dari `kurikulum_cp_bank`.
  - Proyek Perangkat Ajar guru dari `ai_studio_proyek` (otomatis menarik rumusan **TP/ATP, dimensi 8DPL, Prota, Promes, ringkasan Modul Ajar, dan Kisi-kisi**).
  - Referensi ringkas dari `AiKnowledgeEngine` (KBA Regulasi/Kurikulum yang diizinkan).
- Sistem menandai informasi kritis yang belum lengkap tanpa mengarang fakta kurikulum.

### FR-003: External Platform Target Profiles (Education-Bound)
Sistem wajib menyediakan profil format output khusus platform eksternal:
1. **Canva (`canva`):** Prompt terstruktur untuk *Magic Design / Presentation / Infographic / Worksheet* lengkap dengan pembagian slide/elemen visual, hierarki tipografi, palet warna ramah kelas, dan batasan kepadatan teks per slide.
2. **CapCut (`capcut`):** Prompt terstruktur untuk pembuatan video tutorial pembelajaran mencakup *hook* pedagogis, tabel *storyboard scene-by-scene* (durasi, narasi *voiceover*, visual/B-roll, teks layar), dan penutup refleksi/kuis singkat.
3. **Omni / ChatGPT / Claude / Gemini (`omni_llm`):** Master prompt komprehensif untuk menyusun dokumen bahan ajar `.docx`, modul bacaan siswa, LKPD, studi kasus kontekstual, atau rubrik asesmen.
4. **Gamma / Copilot PPT / Slides AI (`slides_ppt`):** Prompt penyusunan *deck* `.pptx` per pertemuan sesuai alokasi JP, alur apersepsi–inti–refleksi, dan poin diskusi kelas.
5. **Visual & Diagram Edu AI (`visual_edu`):** Prompt deskriptif presisi tinggi untuk ilustrasi sains, peta konsep, dan diagram proses materi pembelajaran bebas teks bias.

### FR-004: Blueprint Catalog (Platform & School Scoped)
- Menyediakan katalog blueprint awal kategori bahan ajar guru (Modul/Materi DOCX, Slide Presentasi Canva/PPT, Video Tutorial CapCut, LKPD & Aktivitas Siswa, Infografis Konsep, Peta Konsep Visual, Studi Kasus & Pemecahan Masalah, Rubrik & Instrumen Umpan Balik).
- Blueprint memiliki versi, target platform, dan kontrak struktur output.

### FR-005: 9-Component Structured Prompt Generation
Setiap prompt yang dihasilkan wajib memuat minimal 9 komponen:
1. *Role & Pedagogical Persona*
2. *Instructional Objective*
3. *School & Curriculum Context (CP/TP/ATP/Prota/Promes)*
4. *Input Material Specification*
5. *Step-by-Step Generation Tasks*
6. *Pedagogical, Language & Privacy Constraints*
7. *Target Platform Output Format Contract*
8. *Educational Quality & 8DPL Criteria*
9. *Self-Verification Checklist*
Ditambah blok **Ready-to-Copy Platform Prompt** yang langsung siap ditempel guru ke Canva/CapCut/Omni/PPT.

### FR-006: Education-Specific Rubric Evaluation (0–100)
Setiap prompt dievaluasi menggunakan rubrik berbobot 100 poin:
- `Intent alignment` (20)
- `Educational accuracy` (20)
- `Context completeness` (15)
- `Clarity` (15)
- `Output contract` (15)
- `Constraints` (10)
- `Reusability` (5)
Ambang target kualitas awal: **85/100** (*provisional*). Setiap kriteria menghasilkan skor, alasan terukur, temuan kekurangan, dan saran perbaikan.

### FR-007: Versioned Prompt Optimization & Credit Policy
- **Mode Template Lokal:** `0 kredit` (instan, deterministik, tetap dievaluasi rubrik).
- **Mode AI Architect:** `1 kredit` (satu panggilan `MantaAiClient::chat` untuk generate + evaluasi mendalam; otomatis *refund* bila provider gagal).
- **Optimasi Ulang AI:** `1 kredit` (menyempurnakan prompt berbasis hasil evaluasi, menyimpan versi baru di `nos_prompt_versions` tanpa menimpa versi awal, mendukung perbandingan antar-versi).

### FR-008: Teacher Prompt Library & School Blueprint Approval
- Guru dapat menyimpan, mencari, memfilter, menyalin ulang, mengunduh (`.md`/`.txt`), dan melihat riwayat versi prompt miliknya.
- Guru dapat mengajukan prompt terbaiknya untuk dipublikasikan sebagai *Blueprint Sekolah* (`status = pending`), dan Admin/Kepala/Wakamad (`ai_studio.manage`) dapat menyetujui (`approved`) atau menolak (`rejected`) dengan catatan audit.

### FR-009: SaaS Owner Add-On Governance
- SaaS Owner dapat menyalakan/mematikan add-on `intelligence_prompt` pada level Paket maupun per Tenant secara *plug & play*.
- SaaS Owner dapat mengelola *Global Blueprints* lintas sekolah dan memantau statistik penggunaan/kualitas agregat serta log audit add-on.
