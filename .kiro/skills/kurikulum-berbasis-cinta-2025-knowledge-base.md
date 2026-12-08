# Knowledge Base Atomik Kanonik: Kurikulum Berbasis Cinta (KBC) 2025

**Skill ID:** kurikulum-berbasis-cinta-2025-knowledge-base  
**Version:** 1.0.0  
**Last Updated:** 2026-12-07  
**Status:** Active  
**Publisher:** Direktorat Jenderal Pendidikan Islam Kementerian Agama RI  
**Document Source:** Keputusan Direktur Jenderal Pendidikan Islam Nomor 6077 Tahun 2025  
**Issuance Date:** 2025-07-22

---

## Purpose

Skill ini menyediakan **referensi kanonik** untuk **Kurikulum Berbasis Cinta (KBC)** yang khusus diterapkan di **Madrasah** (RA, MI, MTs, MA, MAK) baik negeri maupun swasta.

**Use Cases:**
- Validasi implementasi KBC di NOS untuk madrasah
- Mapping Panca Cinta ke fitur-fitur NOS
- Design pembelajaran berbasis FIDS dan ARKA
- Integration dengan Kurikulum Merdeka (complementary, bukan replacement)
- Gap analysis: fitur KBC yang sudah/belum tersedia di NOS

---

## Context: KBC vs Kurikulum Merdeka

**Important:**
- **KBC 2025** adalah **kurikulum khusus Madrasah** di bawah Kementerian Agama (Kemenag)
- **Kurikulum Merdeka 2025** adalah kurikulum umum di bawah Kemendikdasmen
- **NOS support multi-kurikulum**: Merdeka (SD/SMP/SMA) + KBC (RA/MI/MTs/MA)
- **KBC complement Kurikulum Merdeka** dengan penguatan nilai-nilai Islam dan kasih sayang

**Relationship:**
```
Kurikulum Merdeka 2025 (Kemendikdasmen)
  ↓ Foundational framework (CP, TP, KKTP, Profil Lulusan)
  ↓
  + 
  ↓
KBC 2025 (Kemenag - Pendis)
  ↓ Islamic values layer (Panca Cinta, FIDS, ARKA)
  ↓
  =
  ↓
Madrasah Curriculum (Complete)
```

---

## KB-KBC-REG-001: Landasan Kebijakan & Regulasi

**ID:** KB-KBC-REG-001  
**Domain:** Landasan Kebijakan & Regulasi  
**Canonical URI:** kb://kemenag/pendis/kbc-2025/regulasi

**Konsep Atomik:**  
Dasar Hukum Keputusan Direktur Jenderal Pendidikan Islam Nomor 6077 Tahun 2025

**Ringkasan:**  
Penetapan Panduan Kurikulum Berbasis Cinta (KBC) sebagai pedoman pelaksanaan pembelajaran pada madrasah yang diselenggarakan oleh pemerintah maupun masyarakat.

**Tujuan Utama:**  
Memperkuat proses pembelajaran yang menumbuhkan karakter humanis, nasionalis, naturalis, dan toleran, serta menjadikan nilai cinta sebagai landasan utama pembentukan kepribadian peserta didik.

**Pemberlakuan:**
- ✅ **RA** (Raudhatul Athfal) — setara TK
- ✅ **MI** (Madrasah Ibtidaiyah) — setara SD
- ✅ **MTs** (Madrasah Tsanawiyah) — setara SMP
- ✅ **MA** (Madrasah Aliyah) — setara SMA
- ✅ **MAK** (Madrasah Aliyah Kejuruan) — setara SMK
- ✅ Madrasah Negeri & Swasta

**Mapping ke NOS:**
- Multi-jenjang support: NOS sudah support MI, SMP, SMA, SMK → ✅ Siap untuk MTs, MA, MAK
- Perlu cek: Apakah NOS support RA (setara TK/PAUD)?
- Perlu flag: "Jenis Sekolah = Madrasah" untuk activate KBC features

**Tags:** #regulasi #kbc-2025 #pendis-6077 #kementerian-agama #madrasah

---

## KB-KBC-4D-001: Alur Pengembangan (Appreciative Inquiry - 4D)

**ID:** KB-KBC-4D-001  
**Domain:** Alur Pengembangan  
**Canonical URI:** kb://kemenag/pendis/kbc-2025/4d-framework

**Konsep Atomik:**  
Alur Kerangka Appreciative Inquiry 4D (Discovery, Dream, Design, Destiny)

**Definisi:**  
Pendekatan manajemen perubahan berfokus pada kekuatan dan potensi terbaik:

### **1. Discovery (Penemuan)**
Eksplorasi konsep dan makna cinta dari berbagai perspektif:
- Agama (Al-Qur'an, Hadis, Sirah)
- Filosofi (ontologi, epistemologi, aksiologi)
- Tantangan kemanusiaan (perundungan, kekerasan, intoleransi)

**Mapping ke NOS:**
- AI Studio → Discovery phase support (generate refleksi filosofis)
- E-Learning materi → Content repository untuk eksplorasi konsep cinta

### **2. Dream (Impian)**
Merumuskan visi madrasah:
- Madrasah ramah anak (child-friendly)
- Sejahtera secara mental/spiritual (well-being)
- Ramah lingkungan (eco-friendly)
- Menuju Indonesia Emas 2045

**Mapping ke NOS:**
- Profil Sekolah → Vision & mission statement
- Dashboard KPI → Track progress toward dream metrics

### **3. Design (Desain)**
Merancang struktur, metode, dan materi:
- Panca Cinta (5 topik cinta)
- FIDS (Feel, Imagine, Do, Share)
- ARKA (Aktivitas, Refleksi, Konsep, Aplikasi)
- Deep Learning (Mindful, Meaningful, Joyful)

**Mapping ke NOS:**
- Kurikulum module → Design ATP (Alur Tujuan Pembelajaran) berbasis Panca Cinta
- E-Learning module → Implement FIDS & ARKA methods
- Rapor module → Penilaian berbasis karakter Panca Cinta

### **4. Destiny (Dampak)**
Perencanaan alur program dan pengukuran dampak:
- Pengasahan keterampilan sosial-emosional (SEL - Social Emotional Learning)
- Pencegahan kekerasan & perundungan (anti-bullying)
- Pengukuran dampak (outcome measurement)

**Mapping ke NOS:**
- Rapor → Dimensi Profil Lulusan include SEL indicators
- Kesiswaan → Track bullying incidents & interventions
- Analytics → Measure KBC outcomes (happiness index, SEL scores)

**Tags:** #appreciative-inquiry #discovery #dream #design #destiny

---

## KB-KBC-MAT-001: Struktur Pokok Panca Cinta

**ID:** KB-KBC-MAT-001  
**Domain:** Struktur Pokok Panca Cinta  
**Canonical URI:** kb://kemenag/pendis/kbc-2025/panca-cinta

**Konsep Atomik:**  
Lima Topik Panca Cinta dalam Pembelajaran

**Rincian Topik:**

### **1. Sumber Cinta**

#### **Cinta Allah Swt. dan Rasul-Nya**
- Meneladani sifat **Jamaliyah** (keindahan nama-nama Allah)
- Menghayati **Asmaul Husna** (99 nama Allah)
- Ibadah berbasis **welas asih/rahmah** (kasih sayang)

**Mapping ke NOS:**
- E-Learning materi PAI → Content Asmaul Husna
- Projek P5 (untuk Madrasah: Projek Panca Cinta) → Explore Jamaliyah di alam
- AI Studio → Generate refleksi ibadah berbasis rahmah

**Contoh Implementation:**
```
Modul Ajar: "Merasakan Kasih Sayang Allah melalui Wudu Hemat Air"
- Feel: Merasakan air dingin di wajah
- Imagine: Bayangkan air adalah nikmat dari Allah
- Do: Praktik wudu hemat air (1 gayung = 500ml)
- Share: Berbagi pengalaman dengan teman
```

---

### **2. Tanda Cinta (Part A): Cinta Ilmu**

**Pilar:**
- Pencarian ilmu sebagai ibadah (Thalabul 'ilmi faridhatun)
- Literasi Al-Qur'an & Hadis
- Penalaran kritis (tidak taqlid buta)

**Mapping ke NOS:**
- E-Learning → Repository materi Islamic studies
- Perpustakaan → Koleksi kitab & literatur Islam
- CBT → Assessment literasi Al-Qur'an & Hadis

---

### **2. Tanda Cinta (Part B): Cinta Lingkungan**

**Pilar:**
- **Eko-teologi**: Islam ramah lingkungan
- **Rahmatan lil 'alamin**: Kasih sayang untuk semesta
- Larangan **fasad** (merusak lingkungan)

**Mapping ke NOS:**
- Projek Panca Cinta → Tema "Cinta Lingkungan" (green school initiatives)
- Ekstrakurikuler → Klub Pecinta Alam Islami
- Rapor → Penilaian sikap peduli lingkungan

**Contoh Implementation:**
```
Outing Activity (ARKA Method):
- Aktivitas: Jelajah hutan untuk menemukan 54321 (5 warna, 4 suara, 3 tekstur, 2 aroma, 1 makna Asmaul Husna)
- Refleksi: Bagaimana alam mencerminkan nama-nama Allah?
- Konsep: Al-Khaliq (Pencipta), Ar-Rahman (Maha Pengasih)
- Aplikasi: Komitmen menjaga lingkungan sekolah
```

---

### **3. Tali Cinta (Part A): Cinta Diri & Sesama Manusia**

**Pilar:**
- **Self-compassion**: Kasih sayang pada diri sendiri (tidak self-harm)
- **Social Emotional Skills (SES)**: Empati, komunikasi, kolaborasi
- **Ukhuwah Islamiyah**: Persaudaraan sesama Muslim
- **Ukhuwah Insaniyah**: Persaudaraan sesama manusia (tolerance)

**Mapping ke NOS:**
- Rapor → Penilaian dimensi Profil Lulusan: Kolaborasi, Komunikasi
- Kesiswaan → Counseling & mental health support
- Portal Orang Tua → Parenting tips for self-compassion

**Integration dengan Kurikulum Merdeka:**
- Kurikulum Merdeka: 8 Dimensi Profil Lulusan (KB-ATOM-001)
- KBC: Panca Cinta (spesifik Islamic values)
- **Overlap**: Kolaborasi, Komunikasi, Kemandirian → dapat di-assess dengan lens Panca Cinta

---

### **3. Tali Cinta (Part B): Cinta Tanah Air**

**Pilar:**
- **Ukhuwah Wathaniyah**: Persaudaraan sebangsa
- **Hubbul Wathan minal Iman**: Cinta tanah air adalah bagian dari iman
- Nasionalisme Islami (tidak bertentangan dengan akidah)

**Mapping ke NOS:**
- Rapor → Penilaian dimensi Profil Lulusan: Kewargaan
- Projek Panca Cinta → Tema "Cinta Tanah Air" (peringatan kemerdekaan, pelestarian budaya lokal)

**Tags:** #panca-cinta #sumber-cinta #tanda-cinta #tali-cinta #materi-kbc

---

## KB-KBC-IMP-001: Implementasi & Model Pembelajaran

**ID:** KB-KBC-IMP-001  
**Domain:** Implementasi & Model Pembelajaran  
**Canonical URI:** kb://kemenag/pendis/kbc-2025/implementasi

**Konsep Atomik:**  
Integrasi Model Pembelajaran KBC (FIDS & ARKA)

### **Model 1: FIDS (Feel, Imagine, Do, Share)**

**Digunakan untuk:** Pembelajaran **intrakurikuler** (di dalam kelas)

**Tahapan:**
1. **Feel (Merasakan)**: Engage sensory experience (sentuh, dengar, lihat, rasa)
2. **Imagine (Membayangkan)**: Visualize connection to values (kasih sayang, keindahan)
3. **Do (Melakukan)**: Praktik konkret (wudu, berbagi, menanam pohon)
4. **Share (Berbagi)**: Refleksi & berbagi pengalaman dengan teman

**Contoh Implementation di NOS:**

**Modul Ajar: "Praktik Wudu Hemat Air ala Rasulullah"**
```
Mata Pelajaran: Fikih (MI Kelas 4)
Durasi: 2 × 40 menit
Tujuan Pembelajaran (TP): Siswa mampu melakukan wudu dengan hemat air

FIDS Steps:
1. Feel (10 menit):
   - Siswa merasakan air dingin di tangan
   - Guru guide: "Rasakan nikmat air ini. Dari mana air berasal?"
   
2. Imagine (10 menit):
   - Siswa bayangkan: Jika tidak ada air, bagaimana?
   - Guru cerita: Rasulullah wudu hanya dengan 1 mud (± 500ml)
   
3. Do (40 menit):
   - Siswa praktik wudu dengan 1 gayung air
   - Hitung berapa banyak air yang terpakai
   - Compare: wudu biasa vs wudu hemat
   
4. Share (20 menit):
   - Siswa berbagi pengalaman di circle time
   - Refleksi: "Apa yang kamu rasakan? Apa yang akan kamu lakukan di rumah?"
   
Assessment:
- Praktik wudu hemat air (rubrik: teknik, jumlah air, sikap)
- Refleksi tertulis (jurnal)
```

**Mapping ke NOS E-Learning:**
- Create tugas dengan instruksi FIDS
- Video tutorial praktik
- Submission: Upload video praktik + jurnal refleksi
- Penilaian: Rubrik KKTP (Mahir, Cakap, Layak, Baru Berkembang)

---

### **Model 2: ARKA (Aktivitas, Refleksi, Konsep, Aplikasi)**

**Digunakan untuk:** Pembelajaran **kokurikuler** (outing) dan **ekstrakurikuler**

**Tahapan:**
1. **Aktivitas**: Experiential learning di luar kelas (hutan, pantai, museum)
2. **Refleksi**: Diskusi guided tentang pengalaman
3. **Konsep**: Linking experience ke konsep Islamic (Asmaul Husna, akhlaq)
4. **Aplikasi**: Action plan untuk apply di kehidupan sehari-hari

**Contoh Implementation di NOS:**

**Outing Activity: "Eksplorasi 54321 — Menghayati Asmaul Husna di Alam"**
```
Jenjang: MTs Kelas 7
Lokasi: Hutan Pinus / Taman Nasional
Durasi: 1 hari (08:00 - 15:00)

ARKA Steps:
1. Aktivitas (3 jam):
   - Jelajah hutan dengan panduan guru
   - Siswa mencari 54321:
     * 5 warna berbeda (hijau, coklat, biru, kuning, merah)
     * 4 suara berbeda (burung, air, angin, serangga)
     * 3 tekstur berbeda (halus, kasar, lembut)
     * 2 aroma berbeda (bunga, tanah)
     * 1 makna Asmaul Husna (personal connection)
   
2. Refleksi (1 jam):
   - Circle time di bawah pohon
   - Guru guide: "Apa yang kamu temukan? Bagaimana perasaanmu?"
   - Siswa berbagi 54321 mereka
   
3. Konsep (1 jam):
   - Guru explain: Al-Khaliq (Pencipta), Al-Musawwir (Pembentuk Rupa)
   - Linking: Warna = keindahan ciptaan Allah
   - Linking: Suara = dzikir alam (tasbihat)
   
4. Aplikasi (30 menit):
   - Siswa bikin action plan:
     * "Saya akan menjaga lingkungan dengan tidak membuang sampah sembarangan"
     * "Saya akan menanam 1 pohon di rumah"
   - Komitmen tertulis & foto bersama
   
Follow-up di NOS:
- Upload foto 54321 ke E-Learning
- Jurnal refleksi digital
- Track implementation: Apakah siswa follow through action plan?
```

**Mapping ke NOS:**
- E-Learning → Create assignment "Outing Report"
- Submission: Photo gallery + reflection essay
- Assessment: Rubrik (participation, reflection depth, action plan feasibility)
- Track: Monthly check-in via AI Studio prompt "Sudahkan kamu menanam pohon?"

---

### **Model 3: Deep Learning (Berkesadaran, Bermakna, Menggembirakan)**

**Prinsip:**
- **Berkesadaran (Mindful)**: Murid aware tentang apa yang mereka pelajari (tidak asal-asalan)
- **Bermakna (Meaningful)**: Learning connected to real life & values
- **Menggembirakan (Joyful)**: Suasana positif, tidak ada punishment berlebihan

**Contoh Implementation di NOS:**

**Budaya Madrasah: Salat Dhuha Berjama'ah**
```
Frekuensi: Setiap hari Senin - Jumat (07:30 - 07:45)
Target: Seluruh siswa MI Kelas 1-6

Deep Learning Principles:
1. Berkesadaran (Mindful):
   - Guru explain: "Salat Dhuha adalah waktu special berdoa ke Allah"
   - Siswa aware: "Saya salat bukan karena dipaksa, tapi karena ingin dekat dengan Allah"
   
2. Bermakna (Meaningful):
   - Setelah salat, siswa boleh berbagi doa personal
   - Guru: "Siapa yang mau berdoa untuk orang tuanya?"
   - Connect to real needs: kesehatan keluarga, ujian, cita-cita
   
3. Menggembirakan (Joyful):
   - Musik islami lembut saat siswa berkumpul
   - Reward sticker untuk siswa yang konsisten (tidak punishment jika tidak ikut)
   - Sharing circle: siswa cerita doa yang dikabulkan
   
Tracking di NOS:
- Presensi module: Track attendance salat Dhuha
- Rapor: Dimensi "Keimanan dan Ketakwaan" → indikator: Konsistensi ibadah
- Dashboard: Happiness index (survey monthly: "Apakah kamu senang salat Dhuha?")
```

**Tags:** #fids #arka #deep-learning #experiential-learning #implementasi-madrasah

---

## Integration KBC + Kurikulum Merdeka di NOS

### **Mapping Panca Cinta ↔ 8 Dimensi Profil Lulusan**

| Panca Cinta (KBC) | 8 Dimensi Profil Lulusan (Merdeka) | Overlap |
|-------------------|-------------------------------------|---------|
| **Cinta Allah & Rasul** | Keimanan dan Ketakwaan terhadap Tuhan YME | ✅ 100% |
| **Cinta Tanah Air** | Kewargaan | ✅ 100% |
| **Cinta Diri & Sesama** | Kolaborasi, Komunikasi, Kemandirian | ✅ 80% (KBC add Islamic lens) |
| **Cinta Ilmu** | Penalaran Kritis | ✅ 70% (KBC add literasi Al-Qur'an) |
| **Cinta Lingkungan** | Kesehatan | ⚠️ 50% (Kesehatan ≠ Lingkungan, tapi related) |
| **(KBC Unique)** | Kreativitas | ❌ No direct overlap (tapi FIDS/ARKA support creativity) |

**Kesimpulan:**
- KBC dan Kurikulum Merdeka **highly compatible**
- KBC adalah **Islamic values overlay** di atas framework Merdeka
- NOS bisa support **dual assessment**: 8 Dimensi (umum) + Panca Cinta (Madrasah)

---

### **Implementation Roadmap di NOS**

#### **Phase 1: Enable Madrasah Mode**
- [ ] Add field `jenis_sekolah` di `master_sekolah` table
  - Options: SD, SMP, SMA, SMK, **MI, MTs, MA, MAK, RA**
- [ ] Feature flag: `kbc_enabled` (activate jika jenis_sekolah = Madrasah)
- [ ] UI: Show "Kurikulum Berbasis Cinta" badge di dashboard

#### **Phase 2: Panca Cinta Integration di Kurikulum Module**
- [ ] Add `panca_cinta_tag` field di `rm_tujuan_pembelajaran` table
  - Options: Cinta Allah, Cinta Ilmu, Cinta Lingkungan, Cinta Diri & Sesama, Cinta Tanah Air
- [ ] UI: Guru dapat tag TP dengan Panca Cinta saat create modul ajar
- [ ] Filter: Guru dapat filter TP by Panca Cinta tag

#### **Phase 3: FIDS & ARKA Templates di E-Learning**
- [ ] Add `metode_pembelajaran` field di `kelas_materi` table
  - Options: FIDS, ARKA, Deep Learning, (default)
- [ ] Template builder: Auto-generate structure untuk FIDS (4 steps) atau ARKA (4 steps)
- [ ] Example templates: Wudu hemat air (FIDS), Eksplorasi 54321 (ARKA)

#### **Phase 4: Penilaian Berbasis Panca Cinta di Rapor**
- [ ] Add tab "Panca Cinta" di Rapor Merdeka (khusus Madrasah)
- [ ] Grid penilaian: 5 kolom (5 Panca Cinta) × 40 siswa
- [ ] Rubrik: Mahir, Cakap, Layak, Baru Berkembang (sesuai KKTP)
- [ ] Narasi otomatis (AI): Generate deskripsi berbasis Panca Cinta values

#### **Phase 5: Analytics & Outcome Measurement**
- [ ] Dashboard KBC: Track implementasi per sekolah
  - % TP yang sudah di-tag Panca Cinta
  - % siswa dengan nilai Panca Cinta "Mahir"
  - Happiness index (survey bulanan)
- [ ] Report: "Madrasah Happy Tanpa Bully" metrics
  - Incident bullying report & resolution rate
  - SEL (Social Emotional Learning) scores

---

## Validation Checklist untuk Development

Ketika develop fitur untuk Madrasah dengan KBC:

### **1. Jenis Sekolah Compliance**
- [ ] Apakah fitur hanya untuk Madrasah? (cek `jenis_sekolah`)
- [ ] Apakah terminologi sesuai? (Madrasah, santri, ustadz/ustadzah)

### **2. Panca Cinta Integration**
- [ ] Apakah modul ajar/TP sudah di-tag Panca Cinta?
- [ ] Apakah penilaian include Panca Cinta assessment?

### **3. FIDS & ARKA Compliance**
- [ ] Apakah metode pembelajaran follow FIDS (4 steps) atau ARKA (4 steps)?
- [ ] Apakah ada experiential learning component?

### **4. Deep Learning Principles**
- [ ] Apakah pembelajaran Berkesadaran (tidak asal-asalan)?
- [ ] Apakah pembelajaran Bermakna (connected to real life)?
- [ ] Apakah pembelajaran Menggembirakan (positive atmosphere)?

### **5. Islamic Values Integration**
- [ ] Apakah content respect Islamic values? (no haram content)
- [ ] Apakah AI-generated content di-review untuk appropriateness?

---

## References & Related Skills

**Related Skills:**
- `kurikulum-merdeka-2025-knowledge-base.md` — Framework dasar (CP, TP, KKTP, Profil Lulusan)
- `educational-domain-knowledge.md` — Terminologi pendidikan (harus di-update dengan KBC terms)
- `educational-domain-methodology.md` — Metodologi analisis (harus include FIDS & ARKA)

**External References:**
- Keputusan Direktur Jenderal Pendidikan Islam Nomor 6077 Tahun 2025
- Panduan Kurikulum Berbasis Cinta 2025 (PDF lengkap dari Kemenag)

---

## Changelog

**Version 1.0.0 (2026-12-07):**
- Initial creation from Product Owner's KB export
- 4 atomic units documented (KB-KBC-REG-001 to KB-KBC-IMP-001)
- Mapping Panca Cinta ke NOS modules (Kurikulum, E-Learning, Rapor)
- Integration roadmap dengan Kurikulum Merdeka
- Validation checklist for Madrasah-specific development

---

## Usage Examples

### **Example 1: Create Modul Ajar FIDS**

**Scenario:** Guru Fikih di MI ingin create modul ajar "Wudu Hemat Air"

**Steps:**
```
1. Guru buka E-Learning → Create Materi
2. Pilih metode: FIDS
3. System auto-generate 4-step template:
   - Step 1: Feel (isi: instruksi merasakan air)
   - Step 2: Imagine (isi: bayangkan nikmat air)
   - Step 3: Do (isi: praktik wudu hemat air)
   - Step 4: Share (isi: refleksi & berbagi)
4. Guru tag Panca Cinta: "Cinta Allah & Rasul" (meneladani Rasul)
5. Publish → Siswa akses & submit video praktik + jurnal
```

### **Example 2: Penilaian Berbasis Panca Cinta di Rapor**

**Scenario:** Wali kelas MTs ingin input nilai Panca Cinta semester ganjil

**Steps:**
```
1. Guru buka Rapor → Tab "Panca Cinta" (khusus Madrasah)
2. Grid: 40 siswa × 5 Panca Cinta
3. Input predikat untuk Ahmad:
   - Cinta Allah & Rasul: Mahir (konsisten salat Dhuha, hafalan Asmaul Husna)
   - Cinta Ilmu: Cakap (aktif baca buku, tapi belum konsisten riset)
   - Cinta Lingkungan: Layak (ikut ekstrakurikuler pecinta alam)
   - Cinta Diri & Sesama: Mahir (empati tinggi, tidak pernah bully teman)
   - Cinta Tanah Air: Cakap (ikut upacara, belum aktif organisasi)
4. AI generate narasi:
   "Ahmad menunjukkan penghayatan mendalam terhadap nilai Cinta Allah & Rasul 
   dengan konsistensi ibadah hariannya. Disarankan untuk lebih mengembangkan 
   Cinta Ilmu melalui riset sederhana di kelas."
5. Save → Export rapor PDF include Panca Cinta assessment
```

### **Example 3: Track Madrasah Happy Tanpa Bully**

**Scenario:** Kepala Madrasah ingin monitor anti-bullying program

**Steps:**
```
1. Kepala Madrasah buka Dashboard → KBC Analytics
2. Metrics displayed:
   - Bullying incident reports: 2 cases (bulan ini)
   - Resolution rate: 100% (2 resolved, 0 pending)
   - SEL scores (avg): 8.2/10 (self-compassion), 7.8/10 (empathy)
   - Happiness index: 85% siswa report "senang di madrasah"
3. Drill-down: Lihat detail 2 cases
   - Case 1: Verbal bullying (grade 7) → resolved via counseling + restorative circle
   - Case 2: Social exclusion (grade 8) → resolved via mediation + SEL workshop
4. Action: Schedule monthly SEL workshop untuk maintain high happiness index
```

---

**End of Knowledge Base Skill**
