# NOS INTELLIGENCE PROMPT
## MASTER CONTEXT

**Document ID:** NIP-MC-001  
**Version:** 1.0.0  
**Status:** CANONICAL — FOUNDER APPROVED & ADAPTED FOR NOS REPOSITORY  
**Product:** NOS Intelligence Prompt (Add-On Module)  
**Parent Module:** NOS AI Studio (`/app/ai-studio`)  
**Parent Platform:** Nalarist OS (NOS)  
**Market:** Institusi Pendidikan Indonesia (PAUD/SD/MI/SMP/MTs/SMA/MA/SMK)  
**Commercial Strategy:** Plug & Play Paid Add-On (`intelligence_prompt`, Default `OFF`)  
**Last Revision:** 4 December 2026

---

## 1. PRODUCT IDENTITY

**NOS Intelligence Prompt** adalah mesin perancangan, evaluasi (Rubrik 100), dan optimasi *prompt* berkualitas tinggi khusus untuk guru dan tenaga pendidik yang terintegrasi sebagai **sub-menu / sub-fitur spesialis di dalam `NOS AI Studio`**, serta dikelola sebagai **Paket Add-On Plug & Play** di ekosistem Nalarist OS (NOS).

Perbedaan batas peran yang tegas di dalam NOS:
- **NOS AI Studio (Eksisting):** Mengeksekusi tugas AI internal dan berinteraksi langsung dengan database tenant terisolasi untuk menerbitkan proyek ajar, bank soal CBT, materi kelas, dan dokumen internal sekolah.
- **NOS Intelligence Prompt (Add-On Ini):** Berfungsi murni sebagai **Advanced Prompt Generator Engine** yang membaca (*read-only*, terisolasi per tenant & hak ampu guru) konteks akademik nyata dari modul Guru & Kurikulum NOS (**Mapel, Kelas/Fase, CP, TP, ATP, 8DPL, Prota, Promes, Modul Ajar, Kisi-kisi, dan KBA Regulasi**) untuk menghasilkan **prompt siap pakai berkualitas tinggi** yang dapat disalin/digunakan guru di platform eksternal seperti **Canva, CapCut, Omni / ChatGPT / Claude / Gemini, Gamma / PPT AI, dan Visual Edu Generator** guna membuat bahan ajar, materi ajar, dokumen `.docx`, slide `.pptx`, maupun video tutorial pembelajaran.

## 2. PRODUCT VISION

Menjadi mesin rekayasa instruksi AI (*prompt engineering intelligence*) standar profesional bagi guru Indonesia agar setiap materi ajar yang dibuat di berbagai platform AI eksternal selalu selaras dengan Kurikulum, CP, TP, ATP, Prota, dan Promes sekolah tanpa harus menguasai teknik *prompting* rumit.

## 3. PRODUCT MISSION

1. Mengotomatiskan penarikan konteks kurikulum guru (CP, TP, ATP, Prota, Promes, profil sekolah) ke dalam struktur prompt profesional tanpa duplikasi input manual.
2. Menghasilkan prompt siap tempel (*copy-ready*) yang dioptimalkan khusus sesuai format masing-masing platform eksternal (Canva, CapCut, Omni/LLM, PPT/Slide AI, Visual Edu) untuk kebutuhan bahan ajar.
3. Menyediakan evaluasi kualitas prompt berbasis rubrik pendidikan (0–100) yang transparan beserta alasan dan rekomendasi perbaikan.
4. Menyediakan optimasi prompt berversi (*versioned diff*) dengan kebijakan kredit yang hemat dan transparan.
5. Menyediakan model bisnis **Plug & Play Add-On** yang dapat dinyalakan/dimatikan per paket atau per sekolah dari Cockpit SaaS Owner tanpa menyentuh kode maupun mengganggu modul lain.

## 4. SCOPE DECISION — EDUCATION-BOUND PROMPT ENGINE

### 4.1 Included Domains & Target Platform Profiles
Seluruh prompt yang dihasilkan wajib berakar pada kebutuhan pendidikan & bahan ajar guru:
- Bahan ajar & materi bacaan mendalam (`.docx` / modul ajar / LKPD / rubrik / studi kasus) → profil **Omni / ChatGPT / Claude / Gemini**.
- Presentasi pembelajaran, infografis konsep, lembar kerja visual, poster kelas → profil **Canva**.
- Naskah, *storyboard scene-by-scene*, narasi *voiceover*, dan arahan visual video tutorial pembelajaran → profil **CapCut**.
- Kerangka dan isi slide presentasi `.pptx` per pertemuan sesuai alokasi JP & TP → profil **Gamma / Copilot PPT / Slides AI**.
- Ilustrasi konsep sains, peta konsep, dan diagram alur materi pembelajaran → profil **Visual & Diagram Edu AI**.

### 4.2 Excluded Domains
- Mesin *rendering* media berat ke API eksternal Canva/CapCut secara langsung (output modul ini adalah **paket prompt terstruktur & siap pakai**, bukan integrasi OAuth/render pihak ketiga).
- Produksi konten kreatif umum non-pendidikan (iklan komersial umum, kampanye medsos non-edukasi, hiburan umum).
- Penulisan langsung (*write/mutate*) ke tabel nilai rapor, buku induk, payroll, atau BK rahasia.

## 5. PLACEMENT & PLUG-AND-PLAY ADD-ON MODEL

1. **Default Status (`OFF`):** Fitur memiliki key `intelligence_prompt` pada katalog modul NOS (`schoolModuleCatalog`), berstatus **Default `OFF`** sebagai paket Add-On berbayar terpisah.
2. **SaaS Owner Cockpit (`/app/saasowner`):** Memiliki tab menu khusus terpisah **"Plug & Play Paket Add-On"** untuk:
   - Mengaktifkan/menonaktifkan add-on pada bundel paket (`saas_packages.module_flags_json`) atau *override* per sekolah (`saas_tenants.module_overrides_json`).
   - Mengelola *Global Platform Blueprints* untuk guru lintas jenjang dan target platform eksternal.
   - Memantau metrik adopsi, distribusi kualitas prompt, dan jejak audit add-on tanpa membuka isi dokumen privat sekolah.
3. **Tenant Workspace (`/app/ai-studio?tab=intelligence_prompt`):** Muncul otomatis sebagai sub-menu tab **"NOS Intelligence Prompt"** di dalam `NOS AI Studio` hanya apabila add-on `intelligence_prompt` aktif pada tenant tersebut.

## 6. CREDIT & MODEL GOVERNANCE

- **Mode Template Terstruktur Lokal (`0 Kredit`):** Menyusun prompt 9-komponen + profil platform eksternal + skor evaluasi rubrik deterministik tanpa memanggil LLM berbayar.
- **Mode AI Deep Architect (`1 Kredit`):** Satu panggilan terpadu ke `MantaAiClient` + `Saas_ai_service` untuk menyusun prompt kontekstual mendalam sekaligus evaluasi rubrik (otomatis *refund* jika provider gagal).
- **Optimasi Ulang AI (`1 Kredit`):** Satu panggilan LLM untuk menyempurnakan prompt berdasarkan temuan kelemahan rubrik sambil menyimpan riwayat versi sebelumnya.
- Menggunakan *pool* kuota kredit NOS AI sekolah yang sudah ada (`saas_ai_credit_ledger` & `saas_ai_usage_logs`) tanpa membuat sistem *ledger* duplikat.

## 7. SECURITY, PRIVACY & ISOLATION INVARIANTS

1. **Server-Derived Tenant Isolation:** Seluruh koneksi DB tenant menggunakan `NOS_TENANT_DB` & `NOS_TENANT_CODE` dari `Saas_bootstrap.php`. Tidak pernah mempercayai `tenant_id` dari payload client.
2. **Zero-Trust Role & Subject Scoping:** Guru hanya dapat menarik konteks proyek ajar, kelas, dan mata pelajaran yang diampunya sesuai `Ai_authorization` (`allowedMapelIds`, `guruId`). Data sensitif (Payroll, Keuangan Pribadi, BK Rahasia, PII individu siswa) dilarang masuk ke konteks prompt.
3. **Human Approval untuk Publikasi Blueprint Sekolah:** Guru dapat menyimpan prompt di *Library* pribadinya, sedangkan publikasi menjadi *Blueprint Standar Sekolah* memerlukan persetujuan (*approval*) dari peran berewenang (`ai_studio.manage`: Admin Sekolah / Kepala / Wakamad).

## 8. SOURCE OF TRUTH

Dokumen ini bersama `PRD.md`, `SYSTEM_ARCHITECTURE.md`, dan `ADR.md` di direktori `docs/nos-intelligence-prompt/` merupakan acuan kanonis implementasi **NOS Intelligence Prompt** pada repositori NOS.
