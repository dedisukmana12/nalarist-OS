# NOS Academic Pipeline — "Hilirisasi Akademik"

**Status:** Draft — Sedang didiskusikan, belum lengkap  
**Tanggal Diskusi:** 2026-12-09  
**Inisiator:** Founder  
**Prioritas:** P2-P3 (strategis, jangka menengah-panjang)

> **Catatan:** Dokumen ini masih dalam proses — isi kepala Founder belum selesai dikeluarkan. Perbarui setiap kali ada tambahan dari diskusi.

---

## 1. Visi

**"Hilirisasi Akademik"** — sebuah pipeline terintegrasi dari hulu ke hilir, dimulai dari Capaian Pembelajaran yang sudah baku sesuai regulasi, diturunkan step-by-step hingga menjadi soal ujian, hasil analisis, dan narasi rapor.

Setiap langkah **lahir dari langkah sebelumnya** — bukan diisi manual secara terpisah. Guru tidak lagi bekerja di pulau-pulau yang terpisah.

**Ini bukan CBT yang ditempel ke sistem administrasi. Ini ekosistem akademik yang utuh — dengan CBT sebagai salah satu hilirnya.**

---

## 2. Pipeline Lengkap

```
CP (Capaian Pembelajaran)
— Baku, dari regulasi (Kepmendikbud 56/2022)
— Sudah tersedia di NOS, tidak perlu diinput guru
  │
  └── TP (Tujuan Pembelajaran)
  — Diturunkan dari CP per fase/kelas
        │
        └── ATP (Alur Tujuan Pembelajaran)
        — Urutan logis TP dalam satu tahun
              │
              └── PROTA (Program Tahunan)
              — Distribusi ATP per semester
                    │
                    └── PROMES (Program Semester)
                    — Distribusi per minggu/pertemuan
                          │
                          └── Generator Modul Ajar
                          — Dibuat dari PROMES, dibantu AI
                                │
                                ├── LKPD (Lembar Kerja Peserta Didik)
                                │   — Dibuat dari Modul Ajar
                                │
                                ├── Rubrik Penilaian
                                │   — Dibuat dari TP dan indikator
                                │
                                ├── Engine Prompt → Canva
                                │   — Prompt siap pakai untuk desain materi visual
                                │   — Guru copy-paste ke Canva, langsung jadi
                                │
                                ├── Engine Prompt → CapCut
                                │   — Prompt siap pakai untuk video pembelajaran
                                │   — Guru copy-paste ke CapCut, langsung jadi
                                │
                                └── Kisi-kisi Soal
                                — Lahir dari Modul Ajar + TP + indikator
                                      │
                                      └── Bank Soal
                                      — Lahir dari kisi-kisi, dibantu AI
                                      — Berbagai tipe: pilgan, essay, menjodohkan, dll
                                            │
                                            └── Paket Ujian CBT
                                            — Disusun dari bank soal
                                            — Mode, waktu, anti-cheat, dll
                                                  │
                                                  └── Hasil & Analisis
                                                  — Distribusi nilai, tingkat kesukaran
                                                  — Analisis butir soal
                                                        │
                                                        └── Rapor
                                                        — Narasi otomatis dari hasil
                                                        — Sesuai format regulasi
```

---

## 3. Peran Managed AI NOS di Setiap Tahap

AI bukan aksesori — ia adalah mesin utama pipeline ini. Guru tetap yang memutuskan dan memvalidasi, AI yang mengerjakan draft.

| Tahap | Peran AI |
|---|---|
| CP → TP | Membantu guru menurunkan TP yang tepat dan terukur |
| TP → ATP | Membantu menyusun urutan pembelajaran yang logis |
| ATP → PROTA/PROMES | Generate distribusi waktu otomatis |
| PROMES → Modul Ajar | Generate draft modul ajar lengkap |
| Modul Ajar → LKPD | Generate lembar kerja sesuai materi |
| Modul Ajar → Rubrik | Generate rubrik penilaian sesuai TP |
| Modul Ajar → Prompt Canva | Generate prompt desain visual siap pakai |
| Modul Ajar → Prompt CapCut | Generate prompt video pembelajaran siap pakai |
| Modul Ajar → Kisi-kisi | Generate kisi-kisi sesuai indikator dan level kognitif |
| Kisi-kisi → Bank Soal | Generate soal berbagai tipe, berbagai level |
| Bank Soal → Paket Ujian | Menyusun paket yang seimbang per kompetensi |
| Hasil Ujian → Analisis | Analisis butir soal, distribusi, rekomendasi remediasi |
| Analisis → Rapor | Generate narasi deskriptif per siswa |

---

## 4. Engine Prompt untuk Tools Eksternal

### Canva Integration
Guru mendapat prompt siap pakai yang bisa langsung di-paste ke Canva AI:

Contoh output:
> *"Buat infografis materi Fotosintesis untuk siswa kelas 7 SMP. Gunakan warna hijau dan kuning cerah. Sertakan diagram siklus fotosintesis, 3 poin utama, dan 1 fakta menarik. Font besar, mudah dibaca dari jarak 2 meter."*

### CapCut Integration
Guru mendapat prompt siap pakai untuk video pembelajaran:

Contoh output:
> *"Buat video pendek 60 detik tentang Hukum Newton untuk siswa SMP. Gaya konten remaja, energik. Tampilkan 3 hukum Newton dengan animasi teks di setiap poin. Tambahkan contoh kehidupan sehari-hari. Background musik upbeat instrumental."*

**Nilai:** Guru tidak perlu belajar tools baru — mereka sudah pakai Canva dan CapCut. NOS hanya membuat mereka lebih produktif dengan tools yang sudah ada.

---

## 5. CBT Enterprise — Gambaran Awal

### Latar Belakang
CBT yang ada saat ini (dari Garuda CBT) memiliki masalah:
- File controller terobfuskasi `goto` — tidak bisa dikembangkan
- Kurikulum sudah usang — logika tidak relevan dengan Kurikulum Merdeka
- Tidak terintegrasi dengan pipeline akademik NOS
- Garuda tidak lagi dikembangkan oleh pemiliknya

**Keputusan Founder:** Bangun CBT baru dari nol di atas fondasi NOS — bukan melanjutkan atau de-obfuskasi Garuda.

### Keunggulan CBT NOS vs CBT Lain
- Soal lahir dari kisi-kisi yang lahir dari modul ajar — bukan soal lepas
- Terintegrasi dengan data siswa, kelas, jadwal, dan rapor yang sudah ada
- Managed AI membantu generate dan menganalisis
- Multi-tenant — setiap sekolah punya bank soal sendiri yang terisolasi
- Hasil langsung terhubung ke rapor

### Tipe Soal (akan dikonfirmasi lebih lanjut)
- [ ] Pilihan ganda
- [ ] Essay / uraian
- [ ] Menjodohkan
- [ ] Benar / salah
- [ ] Isian singkat
- [ ] Soal berbasis gambar/audio
- [ ] *[TBD — tambahan dari Founder]*

### Mode Ujian (akan dikonfirmasi lebih lanjut)
- [ ] Ulangan harian
- [ ] PTS / PAS
- [ ] Try out
- [ ] Remediasi
- [ ] *[TBD — tambahan dari Founder]*

### Generate Soal dari Kisi-kisi — Bukan dari Perintah Manual

**Gap kritis yang harus diselesaikan sebelum CBT diluncurkan.**

Guru tidak perlu mendeskripsikan materi, tidak perlu mengetik LaTeX/KaTeX, tidak perlu input simbol Arab/Jepang/Mandarin/rumus secara manual. Semua konteks sudah ada di kisi-kisi.

**Alur generate soal:**
```
Kisi-kisi sudah ada (lahir dari modul ajar)
      ↓
Guru hanya tentukan:
  - Nama asesmen (mis: "PTS Matematika XII-A Semester 1")
  - Jumlah soal (mis: 30)
  - Jenis soal (mis: 25 pilgan + 5 essay)
  - Bobot Taksonomi Bloom / KKO:
      C1 Mengingat, C2 Memahami, C3 Aplikasi,
      C4 Analisis, C5 Evaluasi, C6 Mencipta
      (mis: C3 40%, C4 40%, C5 20%)
      ↓
AI generate soal lengkap secara otomatis:
  - Bahasa Arab → font + RTL otomatis
  - Simbol matematika (∫, √, Σ) → render otomatis
  - Rumus fisika (F=ma, E=mc²) → render otomatis
  - Struktur kimia (H₂SO₄) → render otomatis
  - Aksara Jepang/Mandarin → render otomatis
  Format teknis (LaTeX, KaTeX, font) adalah urusan sistem
  — tidak pernah menyentuh guru
      ↓
Guru hanya: Review → Simpan / Edit / Tolak
```

**Kisi-kisi adalah kontrak soal. AI tinggal menunaikannya.**

Di platform lain guru masih harus mendeskripsikan topik, materi, dan konteks secara manual. Di NOS semua itu sudah ada di kisi-kisi — guru hanya menentukan parameter asesmen.

---

## 6. Yang Sudah Ada di NOS (Tidak Perlu Dibangun Ulang)

| Komponen | Status |
|---|---|
| Data CP per jenjang dan mata pelajaran | ✅ Ada (knowledge base) |
| Data siswa, kelas, guru | ✅ Ada |
| Jadwal mengajar | ✅ Ada |
| Rapor dan nilai | ✅ Ada |
| Managed AI + token/COGS tracking | ✅ Ada |
| Multi-tenant isolasi | ✅ Ada |
| RBAC guru/siswa/kepala | ✅ Ada |
| Portal siswa (untuk akses CBT) | ✅ Ada |

---

## 7. Yang Perlu Dibangun

- [ ] `Api_v1_cbt.php` — controller CBT baru (Strangler Fig, bukan edit legacy)
- [ ] `Cbt_service.php` — logika bisnis CBT
- [ ] `Cbt_bank_service.php` — manajemen bank soal
- [ ] `Cbt_pipeline_service.php` — integrasi dengan pipeline akademik
- [ ] `Academic_pipeline_service.php` — PROTA, PROMES, generator modul ajar
- [ ] `Prompt_engine_service.php` — generator prompt Canva dan CapCut
- [ ] Frontend: komponen CBT untuk portal siswa
- [ ] Frontend: manajemen bank soal untuk guru
- [ ] Frontend: analisis hasil ujian
- [ ] Migrasi skema tabel CBT baru

---

## 8. Keputusan Terbuka (Perlu Konfirmasi Founder)

- [ ] Tipe soal lengkap yang dibutuhkan
- [ ] Mode dan metode ujian yang dibutuhkan
- [ ] Fitur anti-cheat: acak soal, acak pilihan, fullscreen lock, deteksi tab switching?
- [ ] Apakah ada mode CAT (Computer Adaptive Test) seperti ANBK?
- [ ] Batas waktu: per soal atau per paket ujian?
- [ ] Apakah hasil ujian langsung masuk ke nilai rapor atau perlu validasi guru?
- [ ] Format ekspor hasil: Excel, PDF, atau keduanya?
- [ ] *[Masih banyak — diskusi belum selesai]*

---

## 9. Catatan Tambahan dari Diskusi

> *"Hilirisasi akademik — dimulai CP yang sudah baku sesuai regulasi, dirumuskan dan diturunkan menjadi pipeline administrasi hingga bahkan bank soal pun semua terintegrasi dari step ke step. Soal lahir dari kisi-kisi, kisi-kisi lahir dari modul ajar/materi, rubrik/LKPD."* — Founder, 2026-12-09

> *"Bahkan ada engine prompt untuk Canva dan CapCut penunjang guru."* — Founder, 2026-12-09

**Diskusi masih berlanjut — dokumen ini akan diperbarui.**
