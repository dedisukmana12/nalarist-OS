# Laporan Desain RYU AI Employee — Investigasi & Arsitektur

**Tanggal:** 2026-12-10  
**Jenis:** Investigasi READ-ONLY + Desain Arsitektur  
**Scope:** RYU sebagai AI Employee di ekosistem NOS  
**Repository Lokal:** `/var/www/nos`  
**Repository Eksternal:** `github.com/dedisukmana12/prompt-generator-guru`  
**Status Laporan:** Draf untuk pertimbangan Founder — belum ada implementasi

---

## 1. Executive Summary

RYU saat ini adalah chatbot generik yang menempel pada infrastruktur AI yang kuat. Infrastrukturnya sudah benar: multi-provider, quota per tenant, context builder per role, sapaan proaktif dengan cache. Yang belum ada adalah *jiwa*-nya: identitas profesional, pengetahuan domain terkodekan, kesinambungan pekerjaan antar sesi, kemampuan eksekusi terintegrasi, dan mekanisme judgment yang membedakan kapan RYU langsung eksekusi vs tanya vs tunggu.

Dari investigasi 6 layer, temuan kritis:

1. **System prompt terlalu generik.** [OBSERVED] `Ryu_service.php` baris 92–94 menggunakan 3 kalimat generik tanpa satu pun referensi pedagogis, regulasi, atau standar kualitas. RYU tidak tahu Permendikdasmen No.1/2026, Taksonomi Bloom, atau Pembelajaran Mendalam.

2. **Context builder sudah bagus tapi belum ada detail ATP.** [OBSERVED] `buildSchoolContext()` sudah mengambil 8 dimensi data nyata. Yang belum ada: detail pertemuan ke-N dari ATP, riwayat pertemuan terlaksana, dan agenda akademik.

3. **RYU stateless.** [OBSERVED] `ryuChat` di `Api_v1_ai.php` baris 212–246 tidak menyimpan history percakapan — setiap pesan adalah sesi baru.

4. **RYU tidak terhubung ke pipeline generatif.** [OBSERVED] RYU hanya mengembalikan teks. `Ai_studio_service` yang bisa generate DOCX/PPTX/ZIP/inject CBT tidak bisa dipanggil oleh RYU.

5. **18 modul GuruPrompter mengandung pengetahuan domain yang belum masuk ke RYU.** [FACT:REPO] Semua modul `part1Planning.ts`, `part2MediaCreative.ts`, `part3CbtAndLk6.ts` mengandung regulasi, taksonomi, standar, dan larangan yang bisa menjadi basis pengetahuan permanent RYU.

6. **Pipeline AI Studio sudah lengkap dan harus menjadi ujung tangan RYU**, bukan sistem terpisah yang hanya bisa diakses guru secara manual.

Rekomendasi utama: RYU perlu dibangun di 5 layer — Knowledge Layer, Context Layer, Memory Layer, Judgment Layer, dan Execution Layer. Setiap layer bisa dibangun bertahap tanpa mengganggu yang sudah ada.

---

## 2. Verified Existing Architecture

### 2.1 Infrastruktur Backend RYU

[OBSERVED] Dari membaca file aktual:

**`/var/www/nos/application/libraries/Ryu_service.php`**
| Method | Fungsi Aktual |
|---|---|
| `ask(message, schoolContext, role, namaSekolah)` | Chat stateless ke AI provider. Membangun system prompt 3 kalimat generik. Tidak menyimpan history. |
| `buildSchoolContext(role, userId)` | Mengambil data dari tenant DB berdasarkan role. Lihat detail di bawah. |
| `getProactiveGreeting(role, userId, namaUser, namaSekolah)` | Sapaan proaktif, cached 30 menit di `ryu_greeting_cache`, berdasarkan `buildSchoolContext()` + AI call. |

**Data yang sudah diakses `buildSchoolContext()`:**

| Role | Data yang Diambil | Tabel Sumber |
|---|---|---|
| **Guru** | Jadwal mengajar hari ini & besok | `kelas_jadwal_mapel` JOIN `master_mapel`, `master_kelas`, `hari`, `kelas_jadwal_kbm` |
| **Guru** | Status proyek ATP/modul (judul, status_tahap, updated_at) | `ai_studio_proyek` |
| **Guru** | Absensi KBM yang belum diisi hari ini | `presensi_kbm_jurnal` (NOT EXISTS check) |
| **Guru** | Siswa sering absen >3x/bulan | `presensi_gerbang`, `master_siswa`, `kelas_siswa` |
| **Guru** | Siswa nilai di bawah KKM | `rapor_nilai_akhir` JOIN `rapor_kkm` |
| **Guru** | Deadline rapor dalam 7 hari | `rapor_admin_setting` |
| **Kepsek/Operator** | Kehadiran guru hari ini vs total | `presensi_kbm_jurnal`, `master_guru` |
| **Kepsek/Operator** | Jumlah siswa aktif vs total | `kelas_siswa`, `master_siswa` |
| **Kepsek/Operator** | Tagihan SPP jatuh tempo minggu ini | `keu_tagihan` |
| **Kepsek/Operator** | 3 pengumuman terbaru | `post` |
| **Siswa** | Jadwal hari ini & besok | `kelas_jadwal_mapel` per kelas siswa |
| **Siswa** | Nilai terbaru 5 mapel | `rapor_nilai_akhir` |
| **Siswa** | Tugas belum dikumpulkan | `kelas_materi` (jenis=2, deadline mendatang) |
| **Orangtua** | Kehadiran anak gerbang hari ini | `presensi_gerbang` |
| **Orangtua** | Nilai terbaru anak | `rapor_nilai_akhir` |
| **Orangtua** | Tagihan SPP belum bayar | `keu_tagihan` |

**`/var/www/nos/application/libraries/Ai_provider_service.php`**  
Abstraksi provider. Gemini aktif (`gemini-1.5-flash`), OpenAI dan Anthropic masih stub. API key dari `NOS_GEMINI_API_KEY` env. Config provider di `saas_ryu_config` (nos_saas_master). Tidak ada multi-turn history — semua teks dikonkatenasi menjadi satu string sebelum dikirim ke Gemini.

**`/var/www/nos/application/libraries/Ai_quota_service.php`**  
Quota per tenant per bulan di `saas_ai_quotas`. Default dari `saas_packages.ai_quota_monthly`. Logging di `saas_ai_quota_logs`. Token counting estimasi (1 token ≈ 4 chars).

### 2.2 Endpoint RYU Aktif

[OBSERVED] Dari `application/config/routes.php` baris 1109–1111:

```
POST /api/v1/ai/ryu/chat     → Api_v1_ai::ryuChat()
GET  /api/v1/ai/ryu/greeting → Api_v1_ai::ryuGreeting()
GET  /api/v1/ai/ryu/quota    → Api_v1_ai::ryuQuota()
```

### 2.3 Frontend RYU

[OBSERVED] `frontend/src/features/ai/RyuWidget.tsx`:
- Floating button kanan bawah, panel drawer 600px × 384px max
- Fetch greeting on mount (sekali, bukan polling)
- Chat: stateless — tidak ada session_id yang dikirim ke backend
- Pesan RYU di-sanitize via `DOMPurify` (`sanitizeHtml`)
- Quota ditampilkan di header panel

[OBSERVED] `frontend/src/app/AppShell.tsx` baris terbawah: `<RyuWidget />` selalu dirender untuk semua user kecuali siswa dan orangtua (mereka di-shortcircuit return `<Outlet />` di baris 93).

### 2.4 AI Studio Pipeline (Pipeline Generatif yang Sudah Ada)

[OBSERVED] Dari `application/libraries/Ai_studio_service.php` dan `Api_v1_ai.php`:

```
Proyek Ajar (ai_studio_proyek)
  ↓ deriveTp()     → TP/ATP tersimpan
  ↓ protaPromes()  → Prota/Promes tersimpan  
  ↓ modulAjar()    → DOCX Modul Ajar
  ↓ lkpd()         → DOCX LKPD
  ↓ kisiKisi()     → Kisi-kisi tersimpan
  ↓ injectCbt()    → Soal masuk Bank Soal CBT
  ↓ bundle()       → ZIP semua artefak
```

Media terpisah: `generateSlide()` → PPTX, `generateVisual()` → gambar, `generateStoryboard()` → storyboard video.

[OBSERVED] `Ai_chat_service.php`: Chat berbasis sesi dengan skill, KBA retrieval, pin/archive/delete sesi, export DOCX per pesan. Ini adalah chat berbasis NOS Knowledge Base — berbeda dari RYU yang chat berbasis konteks sekolah.

[OBSERVED] `Ai_role_specialist_service.php`: Role-based specialist (guru_mapel, wali_kelas, kepsek, bk, tu_bendahara, waka_kurikulum) dengan RAG ke Knowledge Base. Punya `ai_role_skills` table dengan `memory_text` per user per role — ini adalah satu-satunya benih "memory" di sistem saat ini.

### 2.5 NOS Intelligence Prompt (Add-On)

[OBSERVED] `IntelligencePromptTab.tsx`: Prompt generator terstruktur dengan konteks kurikulum otomatis dari proyek AI Studio. Punya versioning, evaluasi skor, dan approval workflow. Ini adalah fitur yang paling mendekati GuruPrompter, tapi memerlukan guru mengisi form.

### 2.6 Knowledge Base Regulasi

[OBSERVED] `KnowledgeTab.tsx`, `Ai_knowledge_service.php`, `AiKnowledgeEngine.php`: Knowledge Base berisi dokumen regulasi pendidikan Indonesia. Sudah bisa di-RAG (retrieve + generate). Digunakan oleh Chat (Asisten Guru) dan Role Specialist.

**Gap kritis**: RYU tidak menggunakan KBA ini. `Ryu_service::ask()` hanya mengirim school context sebagai JSON, tanpa RAG ke Knowledge Base regulasi.

---

## 3. Professional Knowledge & Skills Architecture

### 3.1 Inventaris Pengetahuan Domain dari 18 Modul GuruPrompter

[FACT:REPO] Dari membaca seluruh 3 file modul (`part1Planning.ts`, `part2MediaCreative.ts`, `part3CbtAndLk6.ts`):

**Layer 1: Regulasi & Standar Nasional**
- Permendikdasmen No.1 Tahun 2026 (Pembelajaran Mendalam)
- Kurikulum Merdeka — Capaian Pembelajaran (CP) → TP → ATP
- 8 Dimensi Profil Lulusan (DPL): Keimanan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi
- Standar PAUD/RPPH (jenjang TK)
- RPL BK (Bimbingan Konseling)

**Layer 2: Taksonomi & Kognitif**
- Taksonomi Bloom C1–C6 (LOTS: C1–C2, MOTS: C3, HOTS: C4–C6)
- KKO HOTS: C4=menganalisis/membandingkan, C5=mengevaluasi/memvalidasi, C6=merancang/mencipta
- Taksonomi SOLO 4 Level: Unistruktural → Multistruktural → Relasional → Extended Abstract

**Layer 3: Model & Sintaks Pembelajaran**
- 6 model: PBL (Problem Based), PjBL (Project Based), Discovery, Inquiry, Berdiferensiasi, Bermain Bermakna
- 5E Instructional Model: Engage–Explore–Explain–Elaborate–Evaluate
- STEM Engineering Design Process
- 3 Tahapan PM (Pembelajaran Mendalam): Memahami → Mengaplikasi → Merefleksi
- 3 Prinsip PM: [Berkesadaran], [Bermakna], [Menggembirakan]

**Layer 4: Standar Output & Format**
- Rubrik 4 Level: Baru Berkembang → Layak → Cakap → Mahir
- Rubrik penskoran uraian skala 0–4
- Format kisi-kisi resmi: KD/TP, level kognitif, bentuk soal, indikator soal
- Format poster: hirarki teks, zona tata letak, palet warna, ≤140 kata total
- Format video: shot type, Voice Over 15–22 kata per 8 detik, Character Lock per adegan
- Format MPI: multi-device (360px HP, 1440px laptop, 1920px PID/TV), offline-first

**Layer 5: Larangan & Quality Gates (Paling Berharga)**
- Dilarang aktivitas klise tanpa rincian ("peserta didik mendiskusikan materi")
- Dilarang mengulang aktivitas identik antar pertemuan
- Dilarang konteks tempelan (hanya mengganti nama tanpa mengubah penalaran)
- Dilarang KKO rendah (C1–C2) pada KKTP/indikator pembelajaran
- Dilarang media generik tanpa menyebut benda konkret yang dipegang murid
- Dilarang kunci jawaban bocor ke frontend CBT
- Dilarang aktivitas yang mempermalukan siswa (ice-breaking)

**Layer 6: Rantai LK 6 (Pembelajaran Mendalam 3-Step)**
- LK 6.1 Konteks: 4 jenis konteks (Ilmiah, Data, Sosial, Budaya Lokal) sebagai alat berpikir, bukan tempelan
- LK 6.2 Matriks: N konteks → N baris KKTP C4–C6 + sintaks + media konkret
- LK 6.3 Bahan Ajar: Template 9 bagian (Pemantik, Peta Pikiran, Sajian Integratif, SOLO 3 Tingkat, Eksplorasi 1&2, Tantangan C6, Refleksi Karakter)

### 3.2 Arsitektur Pengelolaan Pengetahuan RYU

**Prinsip:** Pengetahuan tidak di-hardcode ke satu system prompt monolitik. Diorganisasi modular, versioned, bisa dievaluasi.

**Komponen yang Direkomendasikan:**

**A. Core Identity Layer (Permanent, Selalu Aktif)**
Siapa RYU, batas mandat, prinsip kerja, standar kualitas dasar. Tidak berubah antar permintaan.

```
RYU adalah asisten profesional pendidikan di {namaSekolah}.
Prinsip: (1) selalu berbasis data sekolah nyata, (2) standar output mengikuti regulasi
Permendikdasmen No.1/2026 dan Kurikulum Merdeka, (3) guru tetap penentu akhir.
Standar kualitas: output teks berstruktur, larangan klise, rubrik 4-level.
```

**B. Domain Skill Library (Modular, Dipanggil Sesuai Konteks)**
Setiap skill adalah satu blok pengetahuan yang di-inject ke prompt hanya saat relevan. Contoh:

| Skill ID | Trigger | Konten |
|---|---|---|
| `skill_modul_ajar` | Guru minta buat modul ajar / RPP | Permendikdasmen No.1/2026, 8 DPL, 6 model, PM 3 tahapan, larangan klise, format wajib |
| `skill_asesmen` | Guru minta buat soal/kisi-kisi | Bloom C1–C6, format kisi-kisi, rubrik 4-level, anti-soal C1–C2 |
| `skill_lk6` | Guru minta LK 6 / Pembelajaran Mendalam | Prinsip LK 6, 4 jenis konteks, anti-tempelan, rantai 3 langkah |
| `skill_media_slide` | Guru minta slide/presentasi | Alokasi slide, catatan pembicara, interaksi audiens per 10 menit |
| `skill_media_video` | Guru minta storyboard/narasi video | Shot types, Voice Over density, Character Lock |
| `skill_media_poster` | Guru minta poster | Zona tata letak, palet hex, hierarki teks ≤140 kata |
| `skill_ice_breaking` | Guru minta ice breaking | Larangan aktivitas mempermalukan, inklusif |
| `skill_creative_story` | Guru minta cerita anak / sastra | Struktur narasi, karakter, pesan moral, jenjang-aware |
| `skill_paud` | Jenjang PAUD/TK terdeteksi | RPPH, sentra, terminologi "anak didik" bukan "peserta didik" |

**C. Versioning Pengetahuan**
Setiap perubahan regulasi (misalnya Permendikdasmen baru) → update skill version. Versi lama tetap tersimpan untuk audit. Ini bisa diimplementasikan sebagai tabel `ryu_skill_library` di `nos_saas_master` dengan kolom: `skill_id`, `version`, `knowledge_block`, `triggers`, `is_active`.

**D. Evaluasi Kualitas Output**
Sebelum hasil diserahkan ke guru, RYU menjalankan self-check:
- Apakah larangan domain tertentu terpenuhi?
- Apakah format output sesuai kontrak?
- Apakah ada indikator kualitas rendah (C1–C2 di HOTS, media generik, dsb.)?

---

## 4. Context Intelligence Architecture

### 4.1 Gap Konteks Saat Ini

[OBSERVED] `buildSchoolContext()` sudah mengambil data penting tapi ada gap kritis untuk visi "karyawan lama":

| Konteks yang Dibutuhkan | Status | Tabel Sumber yang Tersedia |
|---|---|---|
| Jadwal mengajar hari ini & besok | ✅ Ada | `kelas_jadwal_mapel` |
| Mapel dan kelas guru | ✅ Ada | dari jadwal |
| Status proyek ATP (judul, status_tahap) | ✅ Ada | `ai_studio_proyek` |
| **Detail pertemuan ke-N dari ATP** | ❌ Belum | `ai_studio_proyek` (kolom `atp_json` atau tabel turunan) |
| **Pertemuan ke berapa sudah terlaksana** | ❌ Belum | `presensi_kbm_jurnal` (bisa dihitung) |
| **Konten modul ajar yang sudah dibuat** | ❌ Belum | `ai_studio_media` (kolom `media_text` atau path ke file) |
| Siswa di bawah KKM | ✅ Ada | `rapor_nilai_akhir` JOIN `rapor_kkm` |
| Siswa sering absen | ✅ Ada | `presensi_gerbang` |
| Deadline rapor | ✅ Ada | `rapor_admin_setting` |
| **Kalender akademik (PTS, PAS, libur)** | ❌ Belum | Belum ada di `buildSchoolContext()` |
| **Riwayat pekerjaan RYU sebelumnya** | ❌ Belum | Belum ada tabel khusus |
| Absensi KBM belum diisi | ✅ Ada | `presensi_kbm_jurnal` (NOT EXISTS) |
| Tagihan guru (jika ada) | — | Tidak relevan untuk guru |

### 4.2 Arsitektur Context Intelligence yang Direkomendasikan

**Prinsip:** Context memiliki 3 tier berdasarkan frekuensi perubahan.

**Tier 1 — Identitas Stabil (caching lama, 24 jam atau sampai diinvalidate)**
- Profil guru: nama, mapel yang diampu, kelas yang diajar, jabatan
- Profil sekolah: nama, jenjang, kurikulum yang digunakan, tahun ajaran aktif, semester
- Sumber: `master_guru`, `jabatan_guru`, `kelas_jadwal_mapel`, setting sekolah
- Pemakaian: selalu disertakan dalam konteks RYU

**Tier 2 — Pekerjaan Aktif (caching menengah, 30 menit)**
- Proyek ATP aktif per mapel: judul, pertemuan ke berapa, materi pertemuan berikutnya
- Status pipeline: sudah ada modul ajar / belum, kisi-kisi / belum
- Pekerjaan yang sedang berlangsung (dari session memory RYU)
- Sumber: `ai_studio_proyek`, perhitungan dari `presensi_kbm_jurnal`
- Pemakaian: disertakan saat ada permintaan terkait perencanaan/ajar

**Tier 3 — Situasi Hari Ini (refresh setiap request atau cache 15 menit)**
- Jadwal mengajar hari ini dan besok
- Absensi yang belum diisi
- Siswa yang perlu perhatian (absen/nilai)
- Deadline mendekati
- Sumber: Sudah ada di `buildSchoolContext()` tapi perlu diperkaya
- Pemakaian: disertakan saat sapaan dan saat ada konteks "sekarang/hari ini"

**Tier 4 — Konteks Percakapan Aktif (in-memory, durasi sesi)**
- Pesan sebelumnya dalam sesi ini
- Keputusan yang sudah dikonfirmasi guru
- Pekerjaan yang sedang dikerjakan RYU dalam sesi ini
- Sumber: Message history yang perlu ditambahkan
- Pemakaian: selalu disertakan, dibatasi jendela token

**Implementasi Context Tiering yang Efisien:**
Sistem tidak langsung membuang semua tier ke prompt. RYU menggunakan intent detection sederhana untuk memilih tier mana yang relevan:
- Sapaan/greeting → Tier 1 + Tier 3
- Pertanyaan tentang pekerjaan → Tier 1 + Tier 2 + Tier 4
- Eksekusi tugas generatif → Tier 1 + Tier 2 + Skill Library yang relevan
- Pertanyaan regulasi/pengetahuan → Core Identity + KBA RAG

---

## 5. Conversation & Task Continuity Architecture

### 5.1 Kondisi Aktual: Stateless

[OBSERVED] `Api_v1_ai.php` method `ryuChat()` baris 212–246:
- Tidak ada `session_id` dalam request/response
- Tidak ada pemanggilan `buildSchoolContext()` yang menyertakan history percakapan
- `Ryu_service::ask()` menerima `schoolContext` tapi tidak ada mekanisme penyimpanan/pemuatan history

[OBSERVED] `RyuWidget.tsx`:
- `useState<ChatMessage[]>` menyimpan pesan hanya di memori React (hilang saat halaman direfresh)
- `sendMutation.mutate(text)` mengirim hanya `{ message: text }` tanpa session context

### 5.2 Tiga Layer Kesinambungan yang Harus Dibedakan

**Layer A: Conversational Memory (Memori Percakapan)**
Riwayat pesan dalam satu sesi — untuk RYU memahami konteks percakapan yang sedang berlangsung.

- Tidak perlu disimpan permanen; cukup di-pass sebagai array pesan dalam satu sesi browser
- Dibatasi jendela token: hanya N pesan terakhir yang relevan (sliding window)
- Format ringkas: `[{"role":"guru","content":"..."},{"role":"ryu","content":"..."}]`
- Implementasi: tambahkan `session_id` di RyuWidget state dan `messages` dalam request body

**Layer B: Task State (Status Pekerjaan Aktif)**
Pekerjaan yang sedang dikerjakan RYU tapi belum selesai atau menunggu konfirmasi guru.

- Contoh: "RYU sedang menyiapkan modul ajar pertemuan 3 — menunggu konfirmasi model pembelajaran"
- Disimpan ke DB (tabel baru `ryu_task_state` di tenant DB)
- Kolom: `user_id`, `task_type`, `task_context_json`, `status` (pending_confirmation, in_progress, completed), `created_at`, `expires_at`
- Memiliki TTL — expired setelah 24 jam tidak ada interaksi

**Layer C: Academic Records (Rekaman Akademik)**
Hasil kerja yang sudah selesai dan tersimpan di sistem — bukan domain RYU untuk mengubah.

- Contoh: Modul Ajar yang sudah ada di `ai_studio_proyek`, nilai di `rapor_nilai_akhir`
- RYU hanya membaca, tidak menulis langsung ke tabel ini
- Semua penulisan ke academic records melalui pipeline yang sudah ada (AI Studio endpoint)

### 5.3 Mekanisme Kesinambungan Rekomendasi

**Arsitektur Multi-Turn RYU:**

```
Guru kirim pesan
  → Backend load: Tier 1-3 Context + Task State (Layer B) + Recent Messages (Layer A)
  → RYU proses dengan full context
  → Jika ada Task State aktif: RYU lanjutkan dari titik terakhir
  → RYU respond
  → Backend simpan pesan ke message history
  → Jika RYU memutuskan ada task ongoing: update Task State
```

**Efisiensi Token:**
- Tier 1 (identitas): ~200 token, selalu ada
- Tier 2 (pekerjaan aktif): ~300 token, inject kalau relevan
- Tier 3 (situasi hari ini): ~400 token, inject saat sapaan/konteks waktu
- Layer A (message history): 5 pesan terakhir, ~600 token
- Layer B (task state): ~200 token jika ada task aktif
- Total estimasi: 500–1700 token konteks, belum termasuk prompt utama

---

## 6. Professional Judgment & Confirmation Model

### 6.1 Matriks Keputusan RYU

RYU tidak selalu langsung mengeksekusi dan tidak selalu bertanya. Pola keputusan:

| Kondisi | Tindakan RYU | Contoh |
|---|---|---|
| Semua konteks tersedia + tidak ada ambiguitas domain | **Langsung eksekusi** | "Buatkan ice breaking buat kelas IPA besok" (jadwal, kelas, mapel sudah diketahui) |
| Ada pilihan metode/pendekatan yang substansial | **Rekomendasikan dengan justifikasi, tunggu persetujuan** | "Untuk materi ini cocok PBL atau Discovery. Saya rekomendasikan PBL karena... Mau saya lanjutkan?" |
| Data penting belum tersedia di konteks | **Discovery + konfirmasi** | "Untuk modul ajar pertemuan 3 Fungsi Komposisi, saya perlu tahu: apakah sudah ada TP yang ingin digunakan atau dari proyek AI Studio bapak?" |
| Permintaan membutuhkan keputusan pedagogi signifikan dari guru | **Sajikan pilihan + minta konfirmasi** | "Jumlah soal PG vs uraian untuk kisi-kisi ini: saya rekomendasikan 20 PG + 5 uraian untuk 90 menit. Setuju?" |
| Permintaan akan mengubah/menggantikan yang sudah ada | **Warning + konfirmasi** | "Modul ajar untuk kelas XI-A pertemuan 2 sudah ada. Mau saya buat yang baru atau revisi yang ada?" |
| Permintaan di luar mandat RYU | **Tolak dengan penjelasan** | "Mengubah nilai siswa di luar kewenangan saya. Silakan akses modul Rapor langsung." |
| Data konteks tidak mencukupi dan tidak bisa di-resolve dari DB | **Minta klarifikasi** | "Saya tidak menemukan ATP untuk mapel Matematika kelas XI-A. Apakah proyek AI Studio-nya sudah dibuat?" |
| Permintaan memerlukan approval lain di NOS | **Redirect** | "Untuk menerbitkan soal ke Bank Soal CBT, perlu approval dari kepala sekolah. Mau saya siapkan draft-nya dulu?" |

### 6.2 Prinsip Confidence Threshold

RYU menggunakan estimasi confidence internal sebelum memutuskan:

- **Confidence ≥ 85%**: Langsung eksekusi, lapor hasilnya
- **Confidence 60–84%**: Rekomendasikan + tunggu persetujuan
- **Confidence < 60%**: Minta klarifikasi atau discovery
- **Data kritis tidak ada**: Hentikan + minta data

Confidence dipengaruhi oleh:
1. Kelengkapan konteks (berapa banyak field kosong)
2. Ambiguitas permintaan (ada berapa cara interpretasi)
3. Tingkat risiko perubahan (reversible vs irreversible)
4. Apakah skill/pengetahuan yang relevan tersedia

### 6.3 Mekanisme Konfirmasi Terstruktur

Saat RYU membutuhkan konfirmasi, respons mengikuti format:

```
[RINGKASAN PEMAHAMAN RYU]
Saya pahami Bapak ingin: {interpretasi}

[RENCANA KERJA]
Yang akan saya lakukan: {langkah}

[PERTANYAAN KONFIRMASI]
Sebelum melanjutkan, saya perlu konfirmasi:
1. {pertanyaan spesifik}
2. {pertanyaan spesifik} (jika ada)

Ketik "ya" atau jawab pertanyaan di atas.
```

Ini mencegah percakapan bolak-balik tanpa arah dan memastikan guru tahu persis apa yang akan dikerjakan RYU.

---

## 7. Discovery & Knowledge Grounding Model

### 7.1 Hierarki Sumber Pengetahuan RYU

RYU membedakan sumber pengetahuan dan mencantumkan label transparansi:

| Label | Sumber | Tingkat Kepercayaan |
|---|---|---|
| `[DATA SEKOLAH]` | Langsung dari DB tenant via `buildSchoolContext()` | Faktual, dapat diverifikasi |
| `[REGULASI]` | Knowledge Base Regulasi (`AiKnowledgeEngine` RAG) | Tinggi jika dokumen ada di KBA |
| `[PENGETAHUAN DOMAIN]` | Skill Library RYU (dari GuruPrompter + kurikulum resmi) | Tinggi, ter-encode dari sumber primer |
| `[INFERENSI]` | Kesimpulan RYU dari kombinasi data + pengetahuan | Sedang — perlu review guru |
| `[ESTIMASI]` | Estimasi berdasarkan pola umum, bukan data sekolah spesifik | Rendah — wajib disebutkan |
| `[BELUM DIVERIFIKASI]` | Informasi yang RYU tidak bisa konfirmasi dari sumber internal | Harus dicantumkan saat digunakan |

### 7.2 Discovery Process

Saat RYU membutuhkan informasi yang belum ada:

**Discovery Internal (ke DB sekolah)**
RYU bisa meminta backend untuk query tambahan. Contoh: "Apakah ada proyek AI Studio yang sudah selesai deriveTp untuk mapel Matematika kelas XI-A?" → trigger query ke `ai_studio_proyek`.

Ini membutuhkan mekanisme "tool use" atau structured output yang di-parse backend untuk trigger query spesifik, bukan hanya merespons teks bebas.

**Discovery ke KBA (Knowledge Base Regulasi)**
Sudah tersedia via `AiKnowledgeEngine::retrieve()`. RYU harus bisa memanfaatkan ini — saat ini RYU tidak terhubung ke KBA.

**Discovery ke Pengetahuan Umum (Gemini)**
Saat informasi tidak ada di DB atau KBA, RYU bisa mengandalkan pengetahuan umum Gemini dengan label `[PENGETAHUAN UMUM — perlu verifikasi]`.

### 7.3 Batas Discovery

RYU tidak melakukan discovery untuk:
- Informasi personal/privat siswa di luar data sekolah (data BK, catatan psikologi)
- Informasi keuangan yang bukan domainnya (gaji guru, detail BYOG SPP)
- Data tenant lain
- Konten web eksternal (tidak ada tool web browsing di implementasi saat ini)

---

## 8. Generative Execution Architecture

### 8.1 Dua Mode Eksekusi

**Mode A: Generasi Teks (Sudah Ada)**
RYU mengembalikan teks terstruktur yang bisa dibaca atau disalin guru. Contoh: ice breaking, narasi penjelasan, ringkasan kondisi kelas.

**Mode B: Eksekusi Pipeline (Harus Dibangun)**
RYU memicu action di AI Studio pipeline. Contoh: "Buat modul ajar" → RYU memanggil `Ai_studio_service::modulAjar()` atas nama guru.

### 8.2 Arsitektur Pipeline Execution

RYU harus bisa menjadi orchestrator pipeline AI Studio yang sudah ada. Alurnya:

```
Guru: "Buat modul ajar untuk pertemuan besok"
  ↓
RYU: Intent = generate_modul_ajar
     Data dari context: id_guru, id_proyek (dari ai_studio_proyek), id_tp, id_smt
  ↓
RYU: Cek apakah proyek sudah ada di ai_studio_proyek untuk mapel besok
     Jika belum: informasikan guru perlu buat proyek dulu (atau bantu buat)
     Jika ada tapi belum deriveTp: lakukan deriveTp dulu
     Jika sudah ada TP: lanjut ke modulAjar()
  ↓
RYU: Confirm ke guru: "Saya akan buat modul ajar untuk Matematika XII-A pertemuan 3 
     (Fungsi Komposisi) menggunakan model PBL. Lanjutkan?"
  ↓
Guru: "Ya"
  ↓
RYU: Panggil Ai_studio_service::modulAjar(user, id_proyek)
     Simpan hasil ke ai_studio_proyek (sudah dilakukan oleh service)
  ↓
RYU: "Modul ajar sudah dibuat. Bisa diunduh di AI Studio > Studio & Media. 
     Ada yang perlu disesuaikan?"
```

### 8.3 Skill Selection & Skill Chaining

**Skill Selection:** RYU mendeteksi intent dari pesan guru dan memilih skill yang tepat:

| Intent Pattern | Skill | Pipeline Action |
|---|---|---|
| "buat/buatkan modul ajar/RPP" | `skill_modul_ajar` | `modulAjar()` |
| "buat soal/kisi-kisi" | `skill_asesmen` | `kisiKisi()` |
| "buat LKPD" | `skill_lkpd` | `lkpd()` |
| "buat slide/presentasi" | `skill_media_slide` | `generateSlide()` |
| "buat storyboard/video" | `skill_media_video` | `generateStoryboard()` |
| "buat ice breaking" | `skill_ice_breaking` | Generasi teks (Mode A) |
| "kondisi kelas" | Tidak ada skill khusus | Ambil data dari context |
| "siapa siswa di bawah KKM" | Tidak ada skill khusus | Ambil dari `siswa_bawah_kkm` di context |
| "buat ATP/TP" | `skill_modul_ajar` | `deriveTp()` |

**Skill Chaining:** Untuk permintaan kompleks, RYU menggabungkan skill:

Contoh: "Siapkan lengkap untuk pertemuan besok"
1. Cek context: jadwal besok ada, mapel dan kelas diketahui
2. Cek ATP: sudah ada proyek untuk mapel ini?
3. Jika ATP ada: cek apakah modul ajar sudah dibuat
4. Jika belum: jalankan `modulAjar()`
5. Setelah modul ada: tawarkan "Mau saya buatkan juga LKPD dan slide?"

### 8.4 Penyimpanan Hasil Generatif

RYU tidak membuat storage baru. Semua hasil tersimpan ke sistem yang sudah ada:

| Jenis Output | Disimpan Di |
|---|---|
| Modul Ajar DOCX | `ai_studio_proyek` + `ai_studio_media` |
| LKPD DOCX | `ai_studio_proyek` + `ai_studio_media` |
| Slide PPTX | `ai_studio_media` |
| Storyboard Video | `ai_studio_media` |
| Kisi-kisi | `ai_studio_proyek` (kolom kisi-kisi) |
| Soal CBT | Bank Soal CBT (via `injectCbt()`) |
| Output teks (ice-breaking, cerita, dsb.) | Tergantung keputusan Founder — bisa ke chat history, bisa dibiarkan sebagai teks percakapan, atau disimpan ke `kelas_materi` |

### 8.5 Opsi Simpan vs Tidak Simpan

[FACT:DOC] Founder menyatakan: "1. ada opsi disimpan atau tidak" (message index 8).

Rekomendasi: RYU selalu menawarkan pilihan setelah menghasilkan output teks:

```
RYU: "Ice breaking sudah saya buat. Mau disimpan ke materi kelas X-A besok, 
     atau hanya untuk referensi saja?"
```

Untuk output file (DOCX, PPTX), otomatis tersimpan ke AI Studio karena pipeline-nya memang menyimpan ke DB.

---

## 9. End-to-End Interaction Simulations

### Simulasi 1: Semua Konteks Tersedia — Eksekusi Langsung

**Skenario:** Pak Ahmad buka NOS malam hari. RYU sudah tahu jadwal besok.

**Proses Internal RYU:**
- Context Tier 3 loaded: jadwal besok = Matematika XII-A jam ke-2 (08.30–10.00)
- Context Tier 2 loaded: proyek AI Studio "Matematika XII" status = `tp_done` (ATP sudah ada, modul belum)
- Skill detection: tidak ada pesan guru dulu — ini adalah greeting proaktif

**Percakapan:**

> **[RYU]** Selamat malam, Pak Ahmad! Besok Anda mengajar Matematika di XII-A jam ke-2. Berdasarkan ATP yang sudah ada, pertemuan besok adalah Fungsi Komposisi — pertemuan ke-3 dari 8.
>
> Modul ajar untuk pertemuan ini belum dibuat. Saya bisa membuatkannya sekarang menggunakan model PBL yang cocok untuk materi ini. Mau dilanjutkan?

> **[Guru]** Ya, buat sekarang.

**Proses Internal RYU:**
- Confidence: 92% (semua data tersedia, guru sudah konfirmasi)
- Action: Panggil `Ai_studio_service::modulAjar(user, id_proyek)`
- Skill: `skill_modul_ajar` di-inject ke pipeline prompt

> **[RYU]** Modul ajar Fungsi Komposisi — Pertemuan 3 sudah dibuat dan tersimpan di AI Studio. 📄
>
> Ringkasan: 3 pertemuan mengajar (Memahami–Mengaplikasi–Merefleksi), model PBL, 2 aktivitas kelompok, rubrik penilaian 4 level.
>
> Mau saya buatkan juga LKPD untuk besok, atau ada yang perlu disesuaikan dari modulnya dulu?

**Sumber konteks:** `[DATA SEKOLAH]` jadwal, ATP dari `ai_studio_proyek`, `[PENGETAHUAN DOMAIN]` PBL, Rubrik 4-level  
**Titik konfirmasi:** Sebelum eksekusi modulAjar()  
**Hasil akhir:** File DOCX tersimpan di `ai_studio_media`, guru bisa unduh dari AI Studio

---

### Simulasi 2: Membutuhkan Pilihan Metode/Media

**Skenario:** Guru ingin buat media ajar tapi tidak tahu pilih apa.

**Percakapan:**

> **[Guru]** Ryu, buatin media untuk besok dong, kelas XI-B, IPA, materi Fotosintesis.

**Proses Internal RYU:**
- Intent: `generate_media` tapi tidak jelas jenis media
- Context: Jadwal XI-B hari besok ada, kelas teridentifikasi
- Confidence media type: 45% (terlalu banyak pilihan valid)
- Action: Rekomendasikan dengan justifikasi

> **[RYU]** Untuk Fotosintesis di XI-B, saya bisa buatkan:
>
> 1. **Slide presentasi (PPTX)** — langsung bisa dipakai mengajar besok ✓ Paling cepat
> 2. **Storyboard video pendek** — untuk video animasi fotosintesis, butuh produksi lebih lanjut
> 3. **Poster visual** — cetak atau tampilkan di kelas
>
> Saya rekomendasikan **slide** dulu karena waktunya mepet dan langsung siap pakai. Setuju, atau ada pilihan lain?

> **[Guru]** Slide aja, tapi tambahin animasi kalau bisa.

**Proses Internal RYU:**
- Action: `generateSlide()` + nota untuk animasi (dicatat dalam task context)
- Skill: `skill_media_slide` di-inject

> **[RYU]** Slide untuk Fotosintesis XI-B sudah dibuat — 12 slide dengan panduan animasi per slide (saya sertakan catatan pembicara yang mendeskripsikan animasi yang bisa ditambahkan di PowerPoint/Canva). 📊
>
> Mau disimpan ke AI Studio saja, atau langsung dikirim ke e-learning XI-B?

**Sumber konteks:** `[DATA SEKOLAH]` jadwal XI-B, `[PENGETAHUAN DOMAIN]` jenis media, `[INFERENSI]` rekomendasikan slide  
**Titik konfirmasi:** Pilihan jenis media  
**Hasil akhir:** PPTX tersimpan di `ai_studio_media`

---

### Simulasi 3: Membutuhkan Discovery Eksternal (via KBA)

**Skenario:** Guru tanya tentang regulasi terbaru.

**Percakapan:**

> **[Guru]** Ryu, sebenarnya format RPP yang benar sekarang pakai Permendikdasmen berapa sih? Kepala sekolah bilang ada aturan baru.

**Proses Internal RYU:**
- Intent: Pertanyaan regulasi
- Discovery: Trigger RAG ke KBA (`AiKnowledgeEngine::retrieve("Permendikdasmen format RPP 2026", scope)`)
- Jika KBA memiliki dokumen: gunakan dengan label `[REGULASI]`
- Jika KBA tidak memiliki dokumen: gunakan pengetahuan domain RYU + beri label transparansi

> **[RYU]** Berdasarkan Knowledge Base Regulasi NOS: `[REGULASI]`
>
> Permendikdasmen No.1 Tahun 2026 mengubah nomenklatur dari "RPP" menjadi **"Modul Ajar"**. Format yang berlaku saat ini:
>
> - **Identitas:** mapel, fase/kelas, materi pokok, alokasi waktu
> - **Tujuan Pembelajaran (TP):** diturunkan dari Capaian Pembelajaran (CP)
> - **Langkah pembelajaran:** 3 tahapan Pembelajaran Mendalam (Memahami → Mengaplikasi → Merefleksi)
> - **Asesmen:** diagnostik, formatif, sumatif
> - **Profil Lulusan:** pilih minimal 2 dari 8 Dimensi
>
> Semua modul ajar yang dihasilkan AI Studio NOS sudah mengikuti format ini. `[PENGETAHUAN DOMAIN]`
>
> Mau saya tunjukkan contoh dari proyek ATP Bapak yang sudah ada?

**Sumber konteks:** `[REGULASI]` dari KBA, `[PENGETAHUAN DOMAIN]` Permendikdasmen  
**Titik konfirmasi:** Tidak diperlukan — ini jawaban informatif  
**Hasil akhir:** Guru memahami regulasi yang berlaku

---

### Simulasi 4: Membutuhkan Klarifikasi — Data Tidak Tersedia

**Skenario:** Guru minta buat soal tapi konteks tidak lengkap.

**Percakapan:**

> **[Guru]** Ryu, buatin soal ulangan harian 20 nomor buat anak-anak ya.

**Proses Internal RYU:**
- Intent: `generate_kisi_kisi` / soal
- Context check: Ada beberapa kelas dan mapel. Tidak jelas kelas/mapel mana. Tidak ada proyek spesifik yang disebutkan.
- Confidence: 25% (terlalu ambigu)
- Action: Minta klarifikasi — spesifik dan konkret

> **[RYU]** Siap buatkan soal ulangan harian! Saya perlu beberapa informasi dulu:
>
> 1. **Kelas mana?** (Bapak mengajar beberapa kelas: X-A, XI-A, XII-A)
> 2. **Mata pelajaran?** (atau dari kelas di atas sudah jelas?)
> 3. **Materi yang sudah diajarkan?** (saya cek ATP, pertemuan terakhir adalah…) *[RYU menyebutkan dari context]*
> 4. **Level soal?** Ulangan harian biasanya campuran — saya rekomendasikan 15 soal PG + 5 uraian. Setuju?

> **[Guru]** XII-A Matematika, materi Fungsi Komposisi yang kemarin-kemarin.

**Proses Internal RYU:**
- Context confirmed: XII-A Matematika, materi dari ATP yang ada
- Confidence: 88%
- Action: Konfirmasi plan + eksekusi

> **[RYU]** Oke, saya akan buat:
> - **20 soal:** 15 PG + 5 uraian `[INFERENSI standar UH]`
> - **Materi:** Fungsi Komposisi (berdasarkan TP pertemuan 1–3 dari ATP XII-A)
> - **Level:** campuran C2–C5 sesuai standar UH, tidak ada soal hafalan saja `[PENGETAHUAN DOMAIN]`
>
> Butuh waktu sebentar untuk menyusun kisi-kisi dahulu. Lanjutkan?

**Sumber konteks:** `[DATA SEKOLAH]` kelas, ATP, `[PENGETAHUAN DOMAIN]` standar soal UH  
**Titik konfirmasi:** Dua kali — saat klarifikasi dan saat konfirmasi plan  
**Hasil akhir:** Kisi-kisi + soal via `kisiKisi()` tersimpan di `ai_studio_proyek`

---

### Simulasi 5: Lanjutan Pekerjaan Sebelumnya

**Skenario:** Guru kembali keesokan harinya, ingin melanjutkan pekerjaan semalam.

**Proses Internal RYU:**
- Context Tier 2: `task_state` table menunjukkan ada task `generate_lkpd` untuk XII-A Matematika yang status = `awaiting_start`
- Greeting proaktif mendeteksi ada pekerjaan tertunda

**Percakapan:**

> **[RYU]** Selamat pagi, Pak Ahmad! Kemarin Bapak sudah memiliki modul ajar Fungsi Komposisi XII-A.
>
> Ada yang tertunda dari kemarin: saya sudah siapkan draft LKPD untuk pertemuan 3 tapi belum selesai karena sesi habis. Mau dilanjutkan sekarang?

> **[Guru]** Oh iya, lanjutkan.

**Proses Internal RYU:**
- Load task state: konteks LKPD XII-A pertemuan 3, sudah sampai di tahap X
- Action: Lanjutkan `lkpd()` atau generate ulang dengan konteks yang tersimpan

> **[RYU]** LKPD Fungsi Komposisi — Pertemuan 3 sudah selesai dan tersimpan. 📋
>
> LKPD berisi: 3 aktivitas (Eksplorasi → Aplikasi → Refleksi), model PBL, link ke modul ajar yang sudah ada.
>
> Hari ini Bapak mengajar jam ke-2. Semua materi sudah siap. Ada lagi yang perlu saya bantu?

**Sumber konteks:** `[DATA SEKOLAH]` task state, jadwal, `[DATA SEKOLAH]` proyek AI Studio yang ada  
**Titik konfirmasi:** Konfirmasi untuk lanjutkan task  
**Hasil akhir:** LKPD DOCX tersimpan, task state di-clear

---

## 10. Gap & Risk Register

| ID | Gap/Risk | Severity | Kategori | Dampak Jika Tidak Ditangani |
|---|---|---|---|---|
| GAP-01 | System prompt RYU generik, tidak ada pengetahuan domain | Critical | Knowledge | RYU tidak bisa menghasilkan output berkualitas pedagogis |
| GAP-02 | RYU stateless — tidak ada message history | High | Continuity | Guru harus mengulang konteks di setiap pesan |
| GAP-03 | RYU tidak terhubung ke AI Studio pipeline | High | Execution | RYU hanya bisa teks, tidak bisa trigger generasi DOCX/PPTX |
| GAP-04 | Context builder belum mengambil detail ATP per pertemuan | High | Context | RYU tidak tahu "pertemuan ke-3 dari 8", visi proaktif tidak terwujud |
| GAP-05 | RYU tidak menggunakan KBA Regulasi | High | Knowledge | Jawaban tentang regulasi tidak reliable |
| GAP-06 | RYU tidak ada di AppShell untuk siswa/orangtua | Medium | Scope | Siswa dan orangtua tidak bisa menggunakan RYU |
| GAP-07 | Tidak ada mekanisme task state persistence | High | Continuity | Pekerjaan yang belum selesai hilang saat sesi habis |
| GAP-08 | Riwayat pertemuan terlaksana tidak diagregasi | Medium | Context | RYU tidak tahu progress nyata semester ini |
| GAP-09 | Tidak ada opsi simpan/tidak simpan output teks | Medium | UX | Semua output tersimpan atau tidak tersimpan sama sekali |
| GAP-10 | Token counting menggunakan estimasi (1 token = 4 char) | Low | Infrastructure | Over/under-counting quota; bisa diterima untuk MVP |
| GAP-11 | Multi-turn history RyuWidget hanya di React state | High | Frontend | Refresh halaman menghilangkan semua history percakapan |
| GAP-12 | 4 jenis konten kreatif belum ada: game, cerita, sastra, ice-breaking | Medium | Skills | Gap kemampuan vs GuruPrompter, tapi bukan blocker utama |
| RISK-01 | Inject pipeline dari RYU membuat quota terkuras tanpa sepengetahuan guru | High | Security | Guru terkejut quota habis karena pipeline panjang |
| RISK-02 | RYU memanggil pipeline dengan proyek salah (kelas/mapel tertukar) | High | Data Integrity | Modul ajar dibuat untuk kelas yang salah |
| RISK-03 | History percakapan tersimpan mengandung data sensitif siswa | Medium | Privacy/UU PDP | Pelanggaran UU PDP jika tidak ada enkripsi/akses kontrol yang tepat |
| RISK-04 | Multi-turn history memperbesar attack surface injeksi prompt | Medium | Security | Pesan sebelumnya di history bisa mengandung injeksi |

---

## 11. Dependency Map

```
RYU Knowledge Layer
  ↓ depends on
  → Skill Library (tabel baru atau embedded constants)
  → KBA Regulasi (AiKnowledgeEngine — SUDAH ADA, tinggal connect)

RYU Context Layer
  ↓ depends on
  → buildSchoolContext() (SUDAH ADA, perlu diperluas)
  → ai_studio_proyek (SUDAH ADA — perlu baca detail ATP)
  → presensi_kbm_jurnal (SUDAH ADA — perlu agregasi progress pertemuan)

RYU Memory Layer
  ↓ depends on
  → Tabel ryu_message_history di tenant DB (BARU)
  → Tabel ryu_task_state di tenant DB (BARU)

RYU Judgment Layer
  ↓ depends on
  → Knowledge Layer (untuk tahu apa yang bisa dikerjakan)
  → Context Layer (untuk punya data yang cukup)
  → Structured output parsing (untuk membaca keputusan RYU secara programatik)

RYU Execution Layer
  ↓ depends on
  → Judgment Layer (untuk tahu kapan eksekusi)
  → Ai_studio_service (SUDAH ADA — perlu dipanggil oleh RYU)
  → Memory Layer (untuk menyimpan task state)
  → Quota Management (SUDAH ADA)

Frontend RyuWidget
  ↓ depends on
  → Memory Layer (untuk load history dan lanjutkan pekerjaan)
  → Execution Layer (untuk menampilkan status pipeline execution)
```

**Layer yang bisa dibangun paralel:**
- Knowledge Layer (tidak ada dependency ke layer lain yang baru)
- Context Layer expansion (tidak ada dependency ke layer baru)

**Layer yang harus dibangun berurutan:**
- Memory Layer → Judgment Layer → Execution Layer

---

## 12. Recommended Implementation Phases

> **Penting:** Ini adalah rekomendasi untuk pertimbangan Founder. Urutan dan scope setiap fase adalah keputusan Founder.

### Fase 1 — RYU Menjadi Cerdas (Tanpa Membangun Komponen Baru)
**Effort Estimasi:** Kecil — perubahan di file yang sudah ada  
**Output:** RYU yang jauh lebih pintar secara domain, tanpa perubahan infrastruktur

Yang dikerjakan:
1. Perkuat `$systemPrompt` di `Ryu_service::ask()` dan `getProactiveGreeting()` dengan Core Identity Layer dan pengetahuan domain dasar
2. Hubungkan RYU ke KBA via `AiKnowledgeEngine::retrieve()` — service sudah ada, tinggal di-call dari `Ryu_service`
3. Perluas `buildSchoolContext()` untuk role guru: tambahkan detail ATP per pertemuan dan progress pertemuan terlaksana dari `presensi_kbm_jurnal`

Hasil: RYU bisa menjawab pertanyaan pedagogis dengan benar, menyebut Permendikdasmen, menggunakan terminologi Bloom dan PM yang benar, dan tahu "pertemuan ke-3 dari 8 untuk Fungsi Komposisi besok."

### Fase 2 — RYU Mengingat
**Effort Estimasi:** Menengah — tabel baru + perubahan backend dan frontend  
**Dependency:** Fase 1 selesai  
**Output:** RYU yang bisa melanjutkan percakapan

Yang dikerjakan:
1. Buat `ryu_message_history` di tenant DB dan `ryu_task_state` di tenant DB
2. Modifikasi `ryuChat` untuk menyimpan/memuat history
3. Modifikasi `RyuWidget.tsx` untuk pass session_id dan load history saat drawer dibuka
4. Implementasi sliding window untuk kontrol token

Hasil: Percakapan yang berlanjut, guru tidak perlu mengulang konteks.

### Fase 3 — RYU Mengeksekusi
**Effort Estimasi:** Besar — integrasi pipeline + mekanisme judgment + structured output parsing  
**Dependency:** Fase 2 selesai  
**Output:** RYU yang bisa trigger AI Studio pipeline atas nama guru

Yang dikerjakan:
1. Tambahkan endpoint `POST /api/v1/ai/ryu/execute` yang menerima action type + params
2. Implementasi intent detection di RYU (bisa sederhana: regex/keyword matching dahulu, bukan NLU penuh)
3. Implementasi mekanisme konfirmasi terstruktur di frontend (tombol Ya/Tidak, bukan hanya teks bebas)
4. Integrasikan `Ai_studio_service` calls dari `Ryu_service`
5. Implementasi opsi simpan/tidak simpan

Hasil: "Pak Ahmad, modul ajar sudah saya buat dan tersimpan di AI Studio."

### Fase 4 — RYU Proaktif
**Effort Estimasi:** Menengah — mekanisme push notification  
**Dependency:** Fase 3 selesai  
**Output:** RYU yang mengingatkan tanpa dipanggil

Yang dikerjakan:
1. Implementasi dashboard widget yang load context Tier 3 saat halaman utama dibuka
2. Notifikasi in-page (bukan push) berdasarkan context engine
3. Insight mingguan ringkasan kelas

---

## 13. Acceptance Criteria dan Test Strategy

> **Catatan:** Semua pengujian di bawah ini adalah spesifikasi untuk dipenuhi saat implementasi — belum bisa dijalankan sebelum ada kode yang diimplementasikan. Tidak ada klaim PASS tanpa pengujian aktual.

### AC-01: Knowledge Layer
- RYU menyebut Permendikdasmen No.1/2026 saat membuat modul ajar
- RYU menggunakan terminologi Bloom (C1–C6) saat membahas soal
- RYU menolak membuat soal yang semuanya C1–C2 jika diminta untuk UH/kisi-kisi
- RYU bisa menjelaskan perbedaan PBL dan Discovery Learning dengan benar

**Test Command (setelah implementasi):**
```
bash /var/www/nos/scripts/verify_nos.sh --quick
# + tes integrasi manual: kirim pesan ke /api/v1/ai/ryu/chat dan verifikasi respons mengandung referensi pedagogis
```

### AC-02: Context Intelligence
- RYU tahu jadwal besok saat greeting malam hari
- RYU tahu pertemuan ke berapa dari ATP
- RYU tahu modul ajar mana yang sudah ada dan mana yang belum
- RYU tahu ada deadline rapor dalam 7 hari

**Test Strategy:** Unit test untuk `buildSchoolContext()` dengan data fixture tenant test.

### AC-03: Conversational Continuity
- Pesan ke-2 dari guru tidak perlu menyebut ulang kelas/mapel yang sudah disebut di pesan ke-1
- Setelah halaman direfresh, history percakapan masih ada
- RYU bisa melanjutkan task yang belum selesai di sesi sebelumnya

**Test Strategy:** Test integrasi dengan mock DB tenant.

### AC-04: Judgment Accuracy
- RYU tidak langsung eksekusi tanpa konfirmasi saat ada ambiguitas kelas/mapel
- RYU meminta konfirmasi sebelum memanggil pipeline yang mengonsumsi token signifikan
- RYU menolak permintaan di luar mandat dengan pesan yang jelas

### AC-05: Execution (Fase 3)
- Memanggil "buat modul ajar" dari RYU menghasilkan file yang bisa diunduh di AI Studio
- Quota terdebet dengan benar setelah pipeline execution
- Task state tersimpan jika guru keluar sebelum selesai

### AC-06: Format & Kualitas Output
- Output berstruktur (bukan teks panjang tanpa format)
- Label sumber disertakan (`[DATA SEKOLAH]`, `[REGULASI]`, dll.) — ini bisa disesuaikan apakah ingin ditampilkan ke guru atau hanya untuk logging
- Tidak ada output yang mengandung literal domain hardcoded (zero hardcode domain rule)

---

## 14. Open Decisions Requiring Founder Approval

Semua item di bawah ini membutuhkan keputusan Founder sebelum implementasi. Tidak ada prioritas yang ditetapkan sebagai keputusan final di sini.

**OD-01: Scope Pengguna RYU**
Saat ini RYU hanya muncul untuk role non-siswa, non-orangtua. Apakah siswa dan orangtua juga mendapat RYU? Jika ya, versi yang berbeda atau sama?

**OD-02: Visibilitas Label Sumber ke Guru**
Label `[DATA SEKOLAH]`, `[REGULASI]`, `[INFERENSI]` — apakah ditampilkan langsung di UI percakapan guru, atau hanya untuk logging internal? Transparansi lebih tinggi tapi bisa terasa "teknis" bagi guru.

**OD-03: Format Output Wajib Terstruktur 100%**
Founder menyatakan "wajib format terstruktur 100% presisi dan konsisten" (message index 8). Ini memerlukan strict output format enforcement yang akan membutuhkan structured output parsing dari Gemini. Apakah wajib dari Fase 1 atau bisa bertahap?

**OD-04: Opsi Simpan/Tidak Simpan**
Untuk output teks yang tidak dihasilkan via pipeline (ice breaking, cerita, penjelasan), di mana disimpan jika guru memilih simpan? Opsi: `kelas_materi`, history RYU, atau notepad khusus.

**OD-05: Rencana Adopsi 18 Modul GuruPrompter**
Tidak semua 18 modul wajib diadopsi. Founder perlu memutuskan modul mana yang masuk prioritas pertama. Rekomendasi investigasi: modul 1 (RPP/Modul Ajar), 3 (Asesmen), 4 (LKPD), 14 (Ice Breaking), 16–18 (LK 6) adalah yang paling strategis.

**OD-06: Mekanisme Konfirmasi di UI**
Konfirmasi dari guru: apakah cukup dengan teks bebas ("ya", "lanjut"), atau perlu tombol eksplisit (Ya/Tidak/Batal) di interface? Tombol lebih aman tapi membutuhkan perubahan frontend yang lebih besar.

**OD-07: Batas Kuota per Request RYU**
Pipeline execution (modul ajar, LKPD, kisi-kisi) bisa mengonsumsi ribuan token dalam satu request. Apakah ada hard limit per request? Bagaimana RYU menginformasikan guru tentang konsumsi yang akan terjadi?

**OD-08: Enkripsi History Percakapan**
History percakapan RYU akan tersimpan di tenant DB. Jika berisi data siswa (nama, nilai, absensi), apakah perlu enkripsi tambahan di luar enkripsi DB standar? UU PDP relevan di sini.

**OD-09: Persona RYU**
Apakah RYU memiliki persona yang lebih spesifik — nama, gaya bahasa (formal/santai), gender-neutral atau spesifik? `AI_COMPANION_SPEC.md` menyebutkan ini sebagai keputusan terbuka.

**OD-10: RYU di Mobile**
RyuWidget saat ini responsive tapi dirancang untuk desktop. Apakah ada rencana native mobile app yang membutuhkan RYU di platform berbeda?

**OD-11: Konten Kreatif (Game, Cerita, Sastra)**
Modul game edukasi, cerita anak bergambar, dan sastra edukasi dari GuruPrompter belum ada di NOS. Apakah ini masuk roadmap RYU, atau tetap di GuruPrompter sebagai tool eksternal?

**OD-12: Approval Workflow untuk Output Generatif RYU**
Saat ini AI Studio memiliki disclaimer "Draf AI • Tinjau Guru". Apakah output yang di-trigger RYU juga memerlukan approval/review oleh guru sebelum bisa digunakan ke siswa, atau cukup dengan konfirmasi di percakapan?

---

## Lampiran: Matriks Pemanfaatan 18 Modul GuruPrompter → RYU

| # | Modul | Strategi Adopsi ke RYU |
|---|---|---|
| 1 | RPP / Modul Ajar | Pengetahuan domain masuk `skill_modul_ajar`; eksekusi via `modulAjar()` yang sudah ada |
| 2 | RPP & Asesmen PM | Perkuat `skill_modul_ajar` dengan 3 tahapan PM + 3 prinsip PM |
| 3 | Asesmen (Kisi-kisi + Soal) | Pengetahuan domain masuk `skill_asesmen`; eksekusi via `kisiKisi()` |
| 4 | LKPD | Pengetahuan domain masuk `skill_lkpd`; eksekusi via `lkpd()` |
| 5 | Bahan Ajar SOLO | Tambahkan ke `skill_modul_ajar` sebagai pilihan "bahan ajar bertingkat" |
| 6 | Paket PAUD Ceria | `skill_paud` — hanya aktif jika jenjang sekolah PAUD/TK |
| 7 | MPI | Masuk ke `skill_media_slide` sebagai varian "media interaktif", dikerjakan via Intelligence Prompt |
| 8 | Video | Pengetahuan domain masuk `skill_media_video`; eksekusi via `generateStoryboard()` |
| 9 | Poster | Pengetahuan domain masuk `skill_media_poster`; eksekusi via `generateVisual()` |
| 10 | Deck / Slide | Pengetahuan domain masuk `skill_media_slide`; eksekusi via `generateSlide()` |
| 11 | Game Edukasi | `skill_game` baru — output teks (instruksi game), tidak ada pipeline generasi kode |
| 12 | Cerita Anak | `skill_creative_story` baru — output teks |
| 13 | Sastra Edukasi | Masuk ke `skill_creative_story` sebagai varian |
| 14 | Ice Breaking | `skill_ice_breaking` baru — output teks, opsi simpan ke materi kelas |
| 15 | CBT Deploy Eksternal | Tidak diadopsi — NOS punya CBT sendiri yang lebih baik |
| 16 | LK 6.1 Konteks | `skill_lk6` baru — 3-step chained workflow |
| 17 | LK 6.2 Matriks | Bagian dari `skill_lk6`, step 2 |
| 18 | LK 6.3 Bahan Ajar | Bagian dari `skill_lk6`, step 3 |

---

*Laporan ini berbasis pembacaan kode aktual. Label OBSERVED = dari kode yang dibaca; FACT:CODE = dikutip dari kode spesifik; FACT:REPO = dari repository eksternal; FACT:DOC = dari dokumen resmi; INFERRED = kesimpulan logis dari kode; UNKNOWN = tidak dapat diverifikasi dari inspeksi statis. Tidak ada perubahan kode, database, atau konfigurasi dilakukan dalam investigasi ini.*
