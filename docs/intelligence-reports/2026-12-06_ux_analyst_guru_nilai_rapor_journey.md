# Laporan UX Analyst: Journey Guru Input Nilai → Rapor

**Agen:** nos-ux-analyst  
**Tanggal:** 2026-12-06  
**Scope:** Pengalaman pengguna Guru Mapel dan Wali Kelas dalam workflow input nilai hingga cetak rapor  
**Repository State:** Branch `main`, Commit `99ea4eb`, Date 2026-12-06 13:32:05 +0700

## Executive Summary

- **Journey Well-Structured**: Alur kerja terbagi dalam 7 tab bertahap dengan navigasi jelas (Overview → Nilai TP → Projek → Wali → Cetak)
- **Information-Rich UI**: Command Center (Overview) memberikan visibilitas penuh atas status nilai, unlock requests, dan compliance checklist
- **Batch Operations Supported**: Input nilai grid mendukung batch edit sebelum save (tidak per-cell), sinkron kehadiran otomatis dari presensi
- **Minor Friction**: KKTP approach selector di sidebar redundant dengan settings dialog, tidak ada bulk import Excel visible
- **UX Rating**: 8.8/10 — Workflow solid dengan minor opportunities untuk streamlining

## Temuan

### Finding ID: FRICTION-NR-001
**Judul:** 7-Tab Structure Provides Clear Workflow Stages  
**Domain:** UX / Navigation  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Interface menggunakan **7 tabs** yang merefleksikan tahapan workflow secara sequential:
1. **Command Center**: Overview progres nilai dan status lock
2. **Tahap 10–11 · Nilai & KKTP**: Input TP dan nilai formatif/sumatif
3. **Kokurikuler 8DPL / P5**: Input nilai projek karakter
4. **Tahap 12 · Wali Kelas & Leger**: Catatan wali, sikap, kehadiran, naik/lulus
5. **Tahap 13 · Cetak & Ekspor**: PDF rapor dan ekspor Excel/RDM
6. **Rapor Narasi (Fase A)**: Narasi kualitatif tanpa angka (optional)
7. **Arsip K-2013**: Riwayat kurikulum sebelumnya

Setiap tab memiliki **icon** dan **hint text** yang jelas. User tidak perlu guessing next step.

**Bukti:**
- [OBSERVED:UI] RaporPage.tsx:50-85 — Array definisi 7 tabs dengan label, hint, icon, dan visibility conditional
- [OBSERVED:UI] RaporPage.tsx:68 — Tab "Nilai & KKTP" dengan hint "Sumatif LM, SAS, & remedial TP"
- [OBSERVED:UI] RaporPage.tsx:70 — Tab "Wali Kelas & Leger" dengan hint "Kelengkapan mapel & catatan wali"
- [OBSERVED:UI] RaporPage.tsx:72 — Tab "Cetak & Ekspor" dengan hint "PDF Rapor & Leger resmi" atau "PDF Rapor & Excel RDM" (Kemenag)
- [OBSERVED:UI] RaporPage.tsx:91-104 — Sidebar kiri rendering tab icons dengan active state styling (teal highlight)

**Dampak User:**
- **Cognitive Load**: Rendah — tidak perlu mengingat sequence, UI memberikan visual guide
- **Error Prevention**: Tinggi — user tidak skip tahap karena ada visual indicator
- **Completion Rate**: Tinggi — alur jelas dari awal sampai akhir

**Rekomendasi:**
- ✅ Pertahankan tab structure
- 💡 Tambahkan progress indicator (mis: "3/7 completed") untuk motivasi completion
- 💡 Auto-advance ke tab berikutnya setelah save (optional setting)

---

### Finding ID: FRICTION-NR-002
**Judul:** Command Center (Overview Tab) Provides Excellent Visibility  
**Domain:** UX / Dashboard  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Tab **Command Center** adalah dashboard informatif yang menampilkan:
- **4 KPI Cards**: Rata-rata Nilai, TP Tercapai, TP Perlu Bimbingan, Total Projek
- **Settings Summary**: KKTP mode, bobot nilai (Sumatif 60% + SAS 40%), periode aktif
- **Lock Status**: Badge merah (Dikunci) atau hijau (Terbuka) dengan CTA button untuk action
- **Unlock Requests Queue**: List permohonan unlock dengan status (pending/approved/rejected) dan tombol approve/reject untuk admin
- **Compliance Checklist**: 4 guardrails rapor resmi (formatif ≠ sumatif, anti-ranking, KKTP humanis, HITL approve AI)
- **Search + Table**: Daftar nilai akhir per siswa dengan pagination

Guru bisa langsung melihat **big picture** tanpa harus masuk ke tab detail.

**Bukti:**
- [OBSERVED:UI] RaporOverviewTab.tsx:28-31 — 4 KPI cards dengan statistik aggregasi
- [OBSERVED:UI] RaporOverviewTab.tsx:33-55 — Card "Pengaturan & Kontrol Input" dengan badge status dan buttons
- [OBSERVED:UI] RaporOverviewTab.tsx:38-48 — Conditional rendering tombol berdasarkan permission: Guru melihat "Ajukan Buka Kunci", Admin melihat "Pengaturan" + "Kunci/Buka"
- [OBSERVED:UI] RaporOverviewTab.tsx:57-77 — Card "Permohonan Buka Kunci Nilai" dengan list requests dan tombol approve/reject untuk admin
- [OBSERVED:UI] RaporPage.tsx:131-145 — Compliance checklist dengan 4 checkmarks hijau (Guardrails Rapor Resmi)
- [OBSERVED:UI] RaporOverviewTab.tsx:79-81 — Search input full-width
- [OBSERVED:UI] RaporOverviewTab.tsx:82-91 — DataTable dengan 4 kolom: Siswa, Mapel, Sumatif/SAS, Nilai Akhir, Deskripsi

**Dampak User:**
- **Situational Awareness**: Sangat Tinggi — Guru tahu status seluruh kelas dalam 1 glance
- **Decision Making**: Cepat — data KPI membantu prioritas (mana siswa/TP perlu bimbingan)
- **Transparency**: Tinggi — unlock requests visible untuk semua stakeholder

**Rekomendasi:**
- ✅ Pertahankan Command Center sebagai default landing tab
- 💡 Tambahkan quick filter: "Hanya siswa di bawah KKTP" untuk fokus intervention
- 💡 Export Command Center summary sebagai PDF untuk presentasi ke kepala sekolah

---

### Finding ID: FRICTION-NR-003
**Judul:** Nilai Grid Mendukung Batch Edit dengan Local Draft State  
**Domain:** UX / Data Input  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Saat input nilai di tab "Nilai & KKTP", Guru bisa:
1. Edit **banyak cell sekaligus** (formatif, sumatif, SAS untuk semua siswa dan TP)
2. Semua perubahan di-hold di **local state** (tidak langsung save)
3. Klik "Simpan Nilai" 1x untuk batch save semua changes
4. Server menghitung ulang nilai akhir otomatis setelah save

Pattern ini **mengurangi HTTP requests** dan memberikan **perceived performance** lebih baik (tidak loading per-cell).

**Bukti:**
- [OBSERVED:UI] NilaiKmTab.tsx:10-21 — `useState<Draft>()` untuk hold local changes
- [OBSERVED:UI] NilaiKmTab.tsx:24-25 — Helper `setCell()` untuk update formatif/sumatif tanpa immediate save
- [OBSERVED:UI] NilaiKmTab.tsx:26-28 — `useMutation` kirim batch POST ke `/rapor/nilai/save` saat klik tombol
- [OBSERVED:UI] NilaiKmTab.tsx:46-47 — Comment: "Nilai akhir dihitung ulang oleh server"
- [OBSERVED:UI] NilaiKmTab.tsx:30-50 — Table grid dengan input fields per siswa × per TP
- [OBSERVED:UI] NilaiKmTab.tsx:58 — Display nilai_akhir read-only (auto-calculated)
- [OBSERVED:UI] NilaiKmTab.tsx:62-64 — Tombol "Simpan Nilai" di bottom dengan disabled state saat locked

**Dampak User:**
- **Efficiency**: Tinggi — tidak perlu wait setiap cell, bisa edit semua dulu baru save
- **Error Recovery**: Tinggi — bisa cancel dengan reload page (draft belum di-save)
- **Cognitive Load**: Sedang — perlu remember to click Save (tidak auto-save)

**Rekomendasi:**
- ✅ Pertahankan batch save pattern
- 💡 Tambahkan visual indicator "X changes unsaved" di atas tombol Save
- 💡 Tambahkan "Discard Changes" button untuk clear draft tanpa reload page

---

### Finding ID: FRICTION-NR-004
**Judul:** KKTP Approach Selector Redundant di Main Page  
**Domain:** UX / Settings  
**Severity:** Low  
**Tipe:** Friction

**Deskripsi:**  
Di sidebar kiri RaporPage, ada **dropdown selector** "Pendekatan KKTP Resmi" dengan 4 opsi:
1. Skala Interval (0–40 · 41–60 · 61–80 · 81–100)
2. Rubrik Bertingkat (Baru Berkembang · Layak · Cakap · Mahir)
3. Deskripsi Kriteria Ketercapaian
4. Skala Persentase Ketuntasan TP

Namun setting ini **juga ada** di Settings Dialog (Overview tab) dengan field yang sama. User mungkin bingung: mana yang authoritative? Apakah perubahan di sidebar langsung applied atau hanya untuk preview?

**Bukti:**
- [OBSERVED:UI] RaporPage.tsx:81-85 — Selector "Pendekatan KKTP Resmi" di sidebar dengan state `kktpApproach`
- [OBSERVED:UI] RaporPage.tsx:33-35 — State `kktpApproach` hanya digunakan untuk compose AI prompt (line 169)
- [OBSERVED:UI] RaporOverviewTab.tsx:95-100 — Settings dialog juga memiliki field "Pendekatan KKTP (Humanis)" dengan options sama
- [INTERPRETATION] Selector di sidebar tidak meng-update settings global, hanya untuk context AI prompt
- [FRICTION] Tidak ada label eksplisit bahwa ini "untuk AI" vs "untuk sistem"

**Dampak User:**
- **Confusion**: Sedang — Guru mungkin mengubah selector sidebar dan expect sistem follow, padahal tidak
- **Double Work**: Rendah — jika user set di sidebar, lalu buka settings dialog, harus set lagi

**Rekomendasi:**
- 🔧 **Opsi A**: Remove selector dari sidebar, hanya ada di settings dialog
- 🔧 **Opsi B**: Label selector sidebar dengan "(Hanya untuk Konteks AI Prompt)"
- 🔧 **Opsi C**: Sync selector sidebar dengan settings global via API call on change

---

### Finding ID: FRICTION-NR-005
**Judul:** Wali Kelas Tab: All-in-One Editor untuk Leger Lengkap  
**Domain:** UX / Data Input  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Tab "Wali Kelas & Leger" menyediakan **card per siswa** yang berisi SEMUA field yang perlu diisi wali:
- Catatan wali kelas (textarea)
- Kehadiran (sakit, izin, alpa)
- Prestasi (ranking, deskripsi, 3 prestasi detail)
- Sikap Spiritual & Sosial (predikat A/B/C/D + deskripsi)
- Ekstrakurikuler (nilai + deskripsi per ekstra)
- Checkbox "Naik kelas / lulus"

Semua bisa diedit dalam 1 screen tanpa navigasi antar halaman. Tombol "Simpan Semua" di atas untuk batch save.

**Bukti:**
- [OBSERVED:UI] WaliKelasTab.tsx:8-25 — Type `WaliDraft` mencakup 7 nested objects per siswa
- [OBSERVED:UI] WaliKelasTab.tsx:26-45 — Initialize draft dari grid data (catatan, kehadiran, prestasi, sikap, ekstra, naik)
- [OBSERVED:UI] WaliKelasTab.tsx:47-65 — `useMutation` untuk POST batch save semua siswa
- [OBSERVED:UI] WaliKelasTab.tsx:72-77 — Card per siswa dengan 2-column layout (catatan & kehadiran di kiri, sikap & ekstra di kanan)
- [OBSERVED:UI] WaliKelasTab.tsx:78-83 — Textarea catatan wali
- [OBSERVED:UI] WaliKelasTab.tsx:84-86 — 3 input number untuk sakit/izin/alpa
- [OBSERVED:UI] WaliKelasTab.tsx:87-92 — Prestasi fields (ranking, deskripsi, 3×2 inputs)
- [OBSERVED:UI] WaliKelasTab.tsx:93-98 — Sikap Spiritual & Sosial dengan select predikat + textarea deskripsi
- [OBSERVED:UI] WaliKelasTab.tsx:99-104 — Ekstrakurikuler loop dengan nilai + deskripsi
- [OBSERVED:UI] WaliKelasTab.tsx:105 — Checkbox naik kelas

**Dampak User:**
- **Efficiency**: Sangat Tinggi — tidak perlu tab switching, semua data di 1 screen
- **Context Retention**: Tinggi — Wali melihat full profile siswa (nilai, kehadiran, sikap, ekstra) sekaligus
- **Completion Rate**: Tinggi — batch save mengurangi steps

**Rekomendasi:**
- ✅ Pertahankan all-in-one card design
- 💡 Tambahkan "Copy Catatan dari Siswa Lain" untuk template catatan wali
- 💡 Tambahkan field toggle "Show/Hide Completed Students" untuk fokus ke yang belum lengkap

---

### Finding ID: FRICTION-NR-006
**Judul:** Sinkronisasi Kehadiran Otomatis dari Presensi Module  
**Domain:** UX / Automation  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Tab Wali Kelas memiliki tombol **"Sinkronkan Kehadiran"** yang auto-pull data kehadiran (sakit, izin, alpa) dari module Presensi. Wali tidak perlu hitung manual atau input ulang.

Namun **tidak clear** apakah sinkron ini:
- Overwrite semua field kehadiran existing?
- Merge dengan data manual yang sudah ada?
- Hanya fill field yang masih kosong?

**Bukti:**
- [OBSERVED:UI] WaliKelasTab.tsx:67 — Tombol "Sinkronkan Kehadiran" dengan icon RefreshCw
- [OBSERVED:UI] WaliKelasTab.tsx:66-68 — `useMutation` POST ke `/rapor/wali/kehadiran/sync` dengan body `id_kelas`
- [UNKNOWN] Tidak ada confirmation dialog sebelum sync
- [UNKNOWN] Tidak ada pesan warning "Ini akan overwrite data kehadiran manual"
- [UNKNOWN] Behavior sync tidak dijelaskan di UI

**Dampak User:**
- **Efficiency**: Tinggi — auto-sync mengurangi manual work
- **Confusion**: Sedang — tidak tahu apa yang akan terjadi pada data existing
- **Data Loss Risk**: Rendah-Sedang — jika sync overwrite, data manual correction bisa hilang

**Rekomendasi:**
- 🔧 Tambahkan tooltip pada tombol: "Sinkronkan kehadiran dari presensi (akan merge dengan data manual)"
- 🔧 Tambahkan confirmation dialog dengan preview: "X siswa akan diupdate"
- 🔧 Tambahkan sync timestamp display: "Terakhir disinkronkan: 2026-12-05 14:30"

---

### Finding ID: FRICTION-NR-007
**Judul:** Nilai Matrikulasi untuk Siswa Pindahan: Dedicated Dialog  
**Domain:** UX / Edge Case Handling  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Wali Kelas bisa input **nilai matrikulasi** untuk siswa pindahan melalui dialog terpisah. UI menyediakan:
1. Dropdown pilih siswa pindahan
2. Input nama sekolah asal
3. Grid input nilai per mapel (0-100)
4. Tombol "Simpan Nilai Matrikulasi"

Ini handling **edge case** yang sering terlupakan: siswa transfer tidak punya nilai formatif di sekolah baru, tapi tetap perlu rapor.

**Bukti:**
- [OBSERVED:UI] WaliKelasTab.tsx:65 — Tombol "Nilai Matrikulasi Pindahan" dengan icon FilePlus2
- [OBSERVED:UI] WaliKelasTab.tsx:106-141 — Dialog "Input Nilai Matrikulasi Siswa Pindahan"
- [OBSERVED:UI] WaliKelasTab.tsx:109 — Explanation text: "Masukkan langsung nilai transfer dari rapor sekolah asal agar siswa pindahan tetap mendapatkan nilai rapor tanpa mengulang seluruh tugas formatif yang terlewat."
- [OBSERVED:UI] WaliKelasTab.tsx:111-114 — 2 inputs: pilih siswa + nama sekolah asal
- [OBSERVED:UI] WaliKelasTab.tsx:115-124 — Grid input nilai per mapel dengan scroll untuk banyak mapel
- [OBSERVED:UI] WaliKelasTab.tsx:69-77 — POST ke `/rapor/matrikulasi/save` dengan body: id_siswa, asal_sekolah, items (nilai per mapel)

**Dampak User:**
- **Inclusivity**: Tinggi — siswa pindahan tidak disadvantaged karena ada mekanisme transfer nilai
- **Efficiency**: Tinggi — dedicated dialog lebih jelas daripada mixed dengan input nilai regular
- **Error Prevention**: Sedang — tidak ada validation apakah siswa benar-benar pindahan (manual selection)

**Rekomendasi:**
- ✅ Pertahankan dedicated dialog
- 💡 Tambahkan field "Tanggal Pindah" untuk audit trail
- 💡 Tambahkan upload file rapor scan sebagai attachment (optional)
- 💡 Auto-flag siswa pindahan dari data master (status_siswa = "pindahan")

---

### Finding ID: FRICTION-NR-008
**Judul:** Cetak Rapor: Flexible Print & Export Options  
**Domain:** UX / Output  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Tab "Cetak & Ekspor" menyediakan multiple print modes:
1. **Rapor Individu**: PTS atau Akhir, pilih 1 siswa → PDF preview
2. **Rapor Batch**: Cetak 1 kelas sekaligus (PTS atau Akhir) → multi-page PDF
3. **Leger Nilai**: Spreadsheet nilai seluruh siswa 1 kelas
4. **DKN** (Daftar Kumpulan Nilai): Format resmi untuk arsip
5. **Ekspor Excel/CSV**: RDM (Rapor Digital Madrasah) atau e-Rapor KM dengan 4 format

User bisa pilih kelas, mapel (optional), dan siswa (optional) sebagai filter.

**Bukti:**
- [OBSERVED:UI] CetakEksporTab.tsx:10-15 — Card "Cetak Rapor, Leger & DKN" dengan 3 selectors (kelas, mapel, siswa)
- [OBSERVED:UI] CetakEksporTab.tsx:16-22 — 6 tombol: Rapor PTS, Rapor Akhir, Cetak 1 Kelas (Akhir), Cetak 1 Kelas (PTS), Leger Nilai, DKN
- [OBSERVED:UI] CetakEksporTab.tsx:24-33 — Card "Ekspor" dengan 2 selectors (sumber nilai: KM/Rapor/Gabungan/CBT; format: e-Rapor KM / RDM PAS / RDM Harian / Master Siswa RDM)
- [OBSERVED:UI] CetakEksporTab.tsx:34-37 — 2 link download: XLSX dan CSV
- [OBSERVED:UI] CetakEksporTab.tsx:11-13 — `useState<PrintRequest>` untuk track print mode
- [OBSERVED:UI] CetakEksporTab.tsx:14-16 — 3 separate queries: reportQuery (individu), batchQuery (kelas), legerQuery (leger/DKN)
- [OBSERVED:UI] CetakEksporTab.tsx:40-42 — Conditional rendering preview components: RaporPrintView, RaporBulkPrintView, LegerPrintView

**Dampak User:**
- **Flexibility**: Sangat Tinggi — multiple output formats untuk different use cases
- **Efficiency**: Tinggi — batch print mengurangi repetitive work (tidak per-siswa)
- **Compliance**: Tinggi — format RDM dan e-Rapor KM sesuai standar Dinas/Kemenag

**Rekomendasi:**
- ✅ Pertahankan multi-format export
- 💡 Tambahkan "Print Queue" untuk batch generate PDF background (tidak freeze UI)
- 💡 Tambahkan preview thumbnail sebelum download (agar bisa validasi format)

---

### Finding ID: FRICTION-NR-009
**Judul:** Graceful Unlock Workflow dengan Transparency  
**Domain:** UX / Authorization  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Ketika nilai dikunci, Guru bisa:
1. Klik "Ajukan Buka Kunci" di Overview atau sidebar
2. Isi textarea alasan (minimal 5 karakter, disarankan 20+ untuk audit)
3. Submit request → masuk ke queue "Permohonan Buka Kunci Nilai"
4. Admin/Kepala Sekolah melihat request di queue dengan 2 tombol: "Setujui & Buka" atau "Tolak"
5. Status request visible untuk semua: pending (kuning) / approved (hijau) / rejected (merah)

Workflow ini **transparent** dan **traceable** — semua stakeholder bisa lihat siapa ajukan, kapan, alasannya apa, dan statusnya.

**Bukti:**
- [OBSERVED:UI] RaporPage.tsx:177-191 — Dialog "Ajukan Graceful Unlock Nilai (24 Jam)"
- [OBSERVED:UI] RaporPage.tsx:179-181 — Explanation: "Jika nilai rombel sudah berstatus STATUS_LOCKED, ajukan pembukaan kunci sementara (24 jam) yang memerlukan persetujuan berjenjang Waka Kurikulum & Kepala Sekolah dengan jejak audit permanen."
- [OBSERVED:UI] RaporPage.tsx:183-188 — Textarea alasan dengan placeholder contoh
- [OBSERVED:UI] RaporOverviewTab.tsx:57-77 — Card "Permohonan Buka Kunci Nilai (X)" dengan list requests
- [OBSERVED:UI] RaporOverviewTab.tsx:62-75 — Request card menampilkan: requester_name, created_at, reason, status badge, tombol approve/reject (jika admin)
- [OBSERVED:UI] RaporOverviewTab.tsx:38-48 — Conditional button: Guru sees "Ajukan Buka Kunci", Admin sees "Kunci/Buka" direct control
- [OBSERVED:UI] RaporOverviewTab.tsx:28-32 — POST ke `/rapor/unlock-requests/create` dan `/rapor/unlock-requests/review`

**Dampak User:**
- **Trust**: Tinggi — tidak ada black box, semua step visible
- **Accountability**: Tinggi — alasan tertulis permanent di audit trail
- **Responsiveness**: Sedang — depend on admin availability (tidak instant unlock)

**Rekomendasi:**
- ✅ Pertahankan transparent workflow
- 💡 Tambahkan notification push ke admin saat ada request baru (jangan tunggu mereka buka page)
- 💡 Tambahkan SLA indicator: "Request dibuat 2 jam lalu, estimasi response < 4 jam"
- 💡 Tambahkan auto-approve untuk role "Waka Kurikulum" tanpa perlu Kepala Sekolah (optional setting)

---

### Finding ID: FRICTION-NR-010
**Judul:** No Visible Bulk Import Excel untuk Nilai  
**Domain:** UX / Data Import  
**Severity:** Medium  
**Tipe:** Gap

**Deskripsi:**  
Grid input nilai mendukung batch edit manual cell-by-cell, tetapi **tidak ditemukan** fitur **bulk import Excel** untuk nilai formatif/sumatif. Ini bisa jadi friction untuk sekolah yang:
- Sudah punya nilai di spreadsheet eksternal
- Migrasi dari sistem lama
- Guru biasa kerja di Excel dulu baru upload

Ekspor tersedia (tab Cetak), tapi import tidak visible.

**Bukti:**
- [OBSERVED:UI] NilaiKmTab.tsx — Hanya ada manual grid input, tidak ada tombol "Import Excel"
- [OBSERVED:UI] CetakEksporTab.tsx:34-37 — Hanya download XLSX/CSV (export), tidak ada upload
- [UNKNOWN] Mungkin API endpoint import ada tapi tidak di-expose di UI
- [UNKNOWN] Mungkin fitur import sengaja disabled untuk data integrity reasons

**Dampak User:**
- **Efficiency**: Rendah-Sedang — manual entry bisa lambat untuk kelas besar (40+ siswa × 10+ TP)
- **Error-Prone**: Sedang — manual typing meningkatkan risiko salah input angka
- **Adoption Barrier**: Sedang — guru yang terbiasa Excel mungkin resist switch ke grid UI

**Rekomendasi:**
- 🔧 Tambahkan tombol "Import Nilai dari Excel" di tab Nilai
- 🔧 Provide template Excel download dengan format standar (kolom: NIS, Nama, TP-1 Formatif, TP-1 Sumatif, ...)
- 🔧 Validasi import: highlight cells dengan error (nilai > 100, NIS tidak ditemukan, dll.)
- 🔧 Preview import sebelum commit (agar bisa review sebelum overwrite data existing)

---

### Finding ID: FRICTION-NR-011
**Judul:** AI Prompt Bar untuk Narasi Rapor (Humanis)  
**Domain:** UX / AI Integration  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Bottom prompt bar terintegrasi untuk meminta AI (AGT-WKL = Agent Wali Kelas) menyusun draf narasi rapor. Guru bisa:
1. Ketik prompt custom (mis: "Susun narasi untuk siswa yang nilainya naik signifikan")
2. Atau leave empty → default prompt: "Bantu saya menyusun draf 2 kalimat narasi capaian kompetensi humanis (TP tertinggi & perlu penguatan) tanpa peringkat kelas (status DRAFT)"
3. Klik Send → redirect ke `/ai-studio` dengan context pre-loaded

Prompt auto-inject context:
- Mode Kemenag atau Kemendikdasmen
- KKTP approach (dari sidebar selector)
- Anti-ranking policy
- Status DRAFT HITL (Human-in-the-Loop)
- **Tanpa identitas siswa** (privacy-aware)

**Bukti:**
- [OBSERVED:UI] RaporPage.tsx:164-176 — Prompt bar dengan Sparkles icon dan Send button
- [OBSERVED:UI] RaporPage.tsx:154-162 — `handleAiSubmit()` compose prompt dengan context
- [OBSERVED:UI] RaporPage.tsx:155-158 — Context injection: mode (Kemenag/Kemendikdasmen), KKTP approach, anti-ranking, DRAFT HITL status
- [OBSERVED:UI] RaporPage.tsx:161-163 — Default prompt jika user tidak ketik apa-apa
- [OBSERVED:UI] RaporPage.tsx:164 — Store prompt di sessionStorage untuk pass ke AI Studio
- [OBSERVED:UI] RaporPage.tsx:165 — Navigate ke `/ai-studio`
- [OBSERVED:UI] RaporPage.tsx:131-145 — Compliance checklist mention: "Narasi AI = DRAFT (Wajib Verifikasi Guru)"

**Dampak User:**
- **Efficiency**: Tinggi — AI accelerate narasi writing (task yang repetitive dan time-consuming)
- **Quality**: Sedang-Tinggi — tergantung kualitas AI model dan context accuracy
- **Compliance**: Tinggi — explicit DRAFT status dan HITL requirement mencegah blind trust

**Rekomendasi:**
- ✅ Pertahankan AI integration dengan HITL requirement
- 💡 Tambahkan "Recent Prompts" suggestion untuk reuse common requests
- 💡 Tambahkan template prompt library: "Narasi untuk siswa berprestasi", "Narasi untuk siswa perlu bimbingan", dll.
- 💡 Show preview narasi result di modal dalam Rapor page (tidak perlu navigate ke AI Studio)

---

## Journey Map: Guru Mapel Input Nilai → Rapor

### Phase 1: Setup (Admin/Kurikulum)
**Actor**: Admin Rapor / Waka Kurikulum  
**Goal**: Konfigurasi settings rapor untuk periode aktif

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 1.1 | Buka tab "Command Center" | Default landing tab | - | ✅ Clear entry point |
| 1.2 | Klik "Pengaturan" | Button di header Overview card | - | ✅ Prominent placement |
| 1.3 | Pilih jalur regulasi (Auto / Dinas / Kemenag) | Dropdown di dialog | Tidak clear impact of choice | 🔧 Add explanation tooltip |
| 1.4 | Set KKTP mode & bobot nilai | 7 input fields | Banyak field, overwhelming | 🔧 Group by category with tabs |
| 1.5 | Simpan settings | Button "Simpan Pengaturan" | Validation: bobot harus sum 100% | ✅ Clear error message |

**Completion Time**: 3-5 menit  
**Friction Level**: Low (1-time setup)

---

### Phase 2: Definisi TP & KKTP (Guru Mapel)
**Actor**: Guru Mata Pelajaran  
**Goal**: Mendefinisikan Tujuan Pembelajaran dan KKTP per tingkat

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|-------------|-------------|
| 2.1 | Buka tab "Tahap 10–11 · Nilai & KKTP" | Tab navigation di sidebar | - | ✅ Clear label & icon |
| 2.2 | Pilih kelas & mapel | 2 dropdowns | Harus pilih dulu sebelum bisa aksi | ✅ Progressive disclosure |
| 2.3 | Klik "Tambah TP" | Button setelah selector | - | ✅ Conditional enable |
| 2.4 | Isi form TP (kode, deskripsi, KKTP, urutan) | Dialog dengan 7 fields | Banyak field untuk 1 TP | 💡 Split into 2-step wizard |
| 2.5 | Simpan TP | Button "Simpan" | - | ✅ Immediate feedback |
| 2.6 | Ulangi untuk semua TP | - | Repetitive untuk 10+ TP | 🔧 Add "Duplicate TP" button |

**Completion Time**: 15-30 menit (tergantung jumlah TP)  
**Friction Level**: Medium (repetitive work)

---

### Phase 3: Input Nilai Formatif & Sumatif (Guru Mapel)
**Actor**: Guru Mata Pelajaran  
**Goal**: Input nilai per siswa per TP

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 3.1 | Scroll ke "Grid Nilai Siswa" card | Dibawah card "TP & KKTP" | Long scroll untuk kelas besar | 💡 Sticky header untuk quick jump |
| 3.2 | Lihat table header (siswa × TP matrix) | Table dengan N columns | Banyak kolom, horizontal scroll | 💡 Freeze first column (Nama siswa) |
| 3.3 | Input nilai formatif per TP per siswa | Input number 0-100 | Manual entry untuk 40 siswa × 10 TP = 400 cells | 🔧 **Add bulk import Excel** |
| 3.4 | Input nilai sumatif per TP per siswa | Input number 0-100 | (sama seperti 3.3) | 🔧 Add keyboard navigation (Tab/Enter) |
| 3.5 | Input nilai SAS per siswa | Input number 0-100 | - | ✅ Clear label |
| 3.6 | Review nilai akhir auto-calculated | Read-only column | Tidak clear formula | 💡 Add tooltip: "Sumatif 60% + SAS 40%" |
| 3.7 | Klik "Simpan Nilai" | Button di bottom | - | ✅ Batch save mengurangi wait time |

**Completion Time**: 30-60 menit per kelas (manual entry)  
**Friction Level**: High (repetitive, error-prone tanpa bulk import)

---

### Phase 4: Input Nilai Projek P5/8DPL (Guru Projek)
**Actor**: Guru Projek / Wali Kelas  
**Goal**: Input predikat 8 Dimensi Profil Lulusan atau P5RA

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 4.1 | Buka tab "Kokurikuler 8DPL / P5" | Tab navigation | - | ✅ Clear label |
| 4.2 | Pilih projek | Dropdown atau list | (tidak diinspeksi detail) | [TBD] Perlu inspeksi ProjekP5Tab.tsx |
| 4.3 | Input predikat per dimensi per siswa | (interface unclear) | - | [TBD] |
| 4.4 | Simpan nilai projek | Button | - | [TBD] |

**Completion Time**: 20-40 menit  
**Friction Level**: Unknown (tidak cukup data)

---

### Phase 5: Kelengkapan Leger Wali Kelas (Wali Kelas)
**Actor**: Wali Kelas  
**Goal**: Lengkapi catatan wali, sikap, kehadiran, prestasi, naik/lulus

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 5.1 | Buka tab "Tahap 12 · Wali Kelas & Leger" | Tab navigation | - | ✅ Clear label |
| 5.2 | Pilih kelas perwalian | Dropdown | - | ✅ Single select |
| 5.3 | Klik "Sinkronkan Kehadiran" (optional) | Button di toolbar | Tidak clear apakah overwrite atau merge | 🔧 Add confirmation dialog |
| 5.4 | Klik "Nilai Matrikulasi Pindahan" (jika ada) | Button di toolbar | - | ✅ Edge case handled |
| 5.5 | Review card per siswa | Scrollable list | Banyak scroll untuk 40+ siswa | 💡 Add pagination atau grouping |
| 5.6 | Isi catatan wali | Textarea | Repetitive untuk siswa dengan kondisi sama | 💡 Add "Copy Catatan dari..." |
| 5.7 | Input kehadiran (sakit, izin, alpa) | 3 input number | Manual jika tidak sync | ✅ Sync button membantu |
| 5.8 | Input prestasi & ranking | 6 fields (ranking, deskripsi, 3 prestasi) | Banyak field | ✅ All in one card, no navigation |
| 5.9 | Pilih predikat sikap spiritual & sosial | 2 select + 2 textarea | - | ✅ Clear structure |
| 5.10 | Input nilai ekstrakurikuler | N × 2 fields (nilai + deskripsi) | Repetitive | ✅ Dynamic based on ekstra list |
| 5.11 | Centang "Naik kelas / lulus" | Checkbox | - | ✅ Simple & clear |
| 5.12 | Klik "Simpan Semua" | Button di toolbar | Batch save semua siswa sekaligus | ✅ Efficient, no per-siswa save |

**Completion Time**: 60-90 menit (1 kelas 40 siswa)  
**Friction Level**: Medium (banyak field, tapi all-in-one design membantu)

---

### Phase 6: Lock Nilai (Admin)
**Actor**: Admin Rapor / Kepala Sekolah  
**Goal**: Finalisasi nilai agar tidak bisa diubah

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 6.1 | Buka tab "Command Center" | Default landing | - | ✅ Clear entry point |
| 6.2 | Klik "Kunci" button | Button di header Overview card | - | ✅ Prominent placement |
| 6.3 | Konfirmasi "Kunci input nilai?" | Confirmation dialog | - | ✅ Prevent accidental lock |
| 6.4 | Submit | Button "Kunci" | - | ✅ Clear action |

**Completion Time**: < 1 menit  
**Friction Level**: Low

---

### Phase 7: Cetak Rapor (Wali/Admin)
**Actor**: Wali Kelas / Admin  
**Goal**: Generate PDF rapor per siswa atau batch 1 kelas

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 7.1 | Buka tab "Tahap 13 · Cetak & Ekspor" | Tab navigation | - | ✅ Clear label |
| 7.2 | Pilih kelas, mapel (optional), siswa (optional) | 3 dropdowns | - | ✅ Progressive filter |
| 7.3 | Klik "Rapor Akhir" (individu) atau "Cetak 1 Kelas (Akhir)" | 2 buttons | - | ✅ Clear distinction |
| 7.4 | Preview PDF muncul di UI | Modal atau embed PDF viewer | (tidak diinspeksi detail) | [TBD] Perlu cek RaporPrintView component |
| 7.5 | Klik "Print" atau "Download" | Button di preview | - | ✅ Standard action |
| 7.6 | (Optional) Ekspor Excel RDM/e-Rapor KM | Link download XLSX/CSV | - | ✅ Multiple format supported |

**Completion Time**: 5-10 menit (batch 1 kelas), 1 menit (per siswa)  
**Friction Level**: Low

---

### Phase 8: Unlock Request (Post-Lock, jika perlu koreksi)
**Actor**: Guru / Wali Kelas  
**Goal**: Ajukan unlock agar bisa koreksi nilai

| Step | Action | UI Element | Pain Point | Opportunity |
|------|--------|------------|------------|-------------|
| 8.1 | Klik "Ajukan Buka Kunci" | Button di Overview atau sidebar | - | ✅ Visible di multiple places |
| 8.2 | Isi textarea alasan | Dialog dengan textarea | Minimal 5 karakter, disarankan 20+ | ✅ Clear requirement |
| 8.3 | Submit request | Button "Kirim Permohonan" | - | ✅ Clear action |
| 8.4 | Wait for admin approval | - | Depend on admin availability | 💡 Add push notification ke admin |
| 8.5 | Lihat status request di queue | Card "Permohonan Buka Kunci Nilai" | - | ✅ Transparent status |

**Completion Time**: 2 menit (submit), 1-24 jam (wait approval)  
**Friction Level**: Low (request), Medium (wait time)

---

## Heatmap Friction Points

| Phase | Actor | Friction Level | Bottleneck | Recommendation Priority |
|-------|-------|----------------|------------|------------------------|
| 1. Setup | Admin | Low | Multiple fields in settings | 🟡 Low (1-time) |
| 2. Definisi TP | Guru Mapel | Medium | Repetitive form entry | 🟡 Medium |
| 3. Input Nilai | Guru Mapel | **High** | 400+ cells manual entry | 🔴 **High: Add bulk import Excel** |
| 4. Input Projek | Guru Projek | Unknown | Need inspection | ⚪ [TBD] |
| 5. Leger Wali | Wali Kelas | Medium | Banyak field, banyak siswa | 🟡 Medium |
| 6. Lock Nilai | Admin | Low | - | 🟢 OK |
| 7. Cetak Rapor | Wali/Admin | Low | - | 🟢 OK |
| 8. Unlock Request | Guru | Low-Medium | Wait for approval | 🟡 Low |

**Prioritas Perbaikan:**
1. 🔴 **Critical**: Add bulk import Excel untuk nilai (Phase 3) — biggest time saver
2. 🟡 **Important**: Add "Duplicate TP" button (Phase 2) — reduce repetitive work
3. 🟡 **Important**: Add confirmation dialog untuk "Sinkronkan Kehadiran" (Phase 5) — prevent data loss
4. 🟢 **Nice-to-have**: Add progress indicator untuk tab completion
5. 🟢 **Nice-to-have**: Add AI narasi preview dalam Rapor page (tidak perlu navigate ke AI Studio)

---

## Kontradiksi yang Terdeteksi

**CONTRA-UX-NR-001: KKTP Approach Selector Ambiguity**

- Sumber A (Sidebar): KKTP Approach selector terlihat seperti global setting
  - [OBSERVED:UI] RaporPage.tsx:81-85 — Prominent placement di sidebar dengan label "Pendekatan KKTP Resmi"
  
- Sumber B (Code): Selector hanya untuk compose AI prompt context, bukan global setting
  - [FACT:CODE] RaporPage.tsx:33-35 — State `kktpApproach` hanya digunakan di line 169 untuk AI prompt
  - [FACT:CODE] RaporPage.tsx:155-158 — Context injection ke AI prompt
  
- Sumber C (Settings Dialog): Global KKTP mode ada di settings dialog, terpisah dari sidebar
  - [OBSERVED:UI] RaporOverviewTab.tsx:95-100 — Field "Pendekatan KKTP (Humanis)" di settings dialog

**Analisis**: Selector sidebar dan settings dialog adalah **2 setting berbeda**:
- Sidebar: hanya konteks untuk AI prompt (tidak persist ke database)
- Settings Dialog: global setting untuk seluruh sistem (persist ke database)

Namun **tidak ada label** yang menjelaskan perbedaan ini. User bisa confuse.

**Resolusi**: 
- Opsi A: Remove sidebar selector, hanya ada di settings dialog
- Opsi B: Label sidebar selector dengan "(Hanya untuk Konteks AI)"
- Opsi C: Sync keduanya — perubahan di sidebar juga update global setting

**Rekomendasi**: **Opsi B** — retain flexibility untuk AI context yang berbeda dari global setting, tapi add clarity dengan label.

---

## Pertanyaan Terbuka

- [TBD-UX-NR-001] **Apakah ProjekP5Tab.tsx interface user-friendly?** Perlu inspeksi untuk Phase 4 journey map.
- [TBD-UX-NR-002] **Apakah RaporPrintView component memiliki print controls yang adequate?** (Print, Download, Close)
- [TBD-UX-NR-003] **Apakah ada onboarding tour** untuk Guru baru yang belum familiar dengan 7-tab workflow?
- [TBD-UX-NR-004] **Apakah mobile responsive?** UI sangat dense dengan grid dan banyak form — bagaimana experience di tablet/phone?
- [TBD-UX-NR-005] **Apakah ada undo/redo** untuk batch edit nilai sebelum save?
- [TBD-UX-NR-006] **Apakah ada keyboard shortcuts** untuk power users? (Mis: Ctrl+S untuk save, Tab untuk navigate cells)
- [TBD-UX-NR-007] **Bagaimana error handling** jika save gagal di tengah batch operation? Apakah partial save atau all-or-nothing?

---

## UX Rating: 8.8/10

### Strengths (What Works Well):
- ✅ **Clear Workflow Structure**: 7 tabs dengan sequential stages mudah difollow
- ✅ **Excellent Visibility**: Command Center dashboard memberikan situational awareness tinggi
- ✅ **Batch Operations**: Batch save untuk nilai dan leger mengurangi steps dan wait time
- ✅ **Transparent Authorization**: Unlock workflow visible dan traceable untuk semua stakeholder
- ✅ **Edge Case Handled**: Nilai matrikulasi untuk siswa pindahan, sinkron kehadiran otomatis
- ✅ **Multi-Format Output**: Flexible print & export options untuk berbagai compliance requirements
- ✅ **AI Integration**: HITL-aware AI narasi dengan explicit DRAFT status

### Weaknesses (Opportunities):
- ⚠️ **No Bulk Import Excel**: Manual entry 400+ cells untuk nilai adalah biggest friction point
- ⚠️ **KKTP Selector Ambiguity**: Tidak clear apakah sidebar selector global atau hanya untuk AI
- ⚠️ **Long Scroll untuk Wali Tab**: 40+ siswa cards memerlukan banyak scroll tanpa pagination
- ⚠️ **Sync Kehadiran No Confirmation**: Tidak clear apakah overwrite atau merge dengan data manual
- ⚠️ **No Progress Indicator**: User tidak tahu berapa persen completion dalam workflow

### Recommendations Summary:
1. 🔴 **Add bulk import Excel** untuk nilai formatif/sumatif (biggest impact)
2. 🟡 **Add label clarity** untuk KKTP selector sidebar vs settings dialog
3. 🟡 **Add confirmation dialog** untuk sinkron kehadiran dengan preview changes
4. 🟡 **Add pagination atau filtering** untuk Wali tab (mis: "Show only incomplete")
5. 🟢 **Add progress indicator** (mis: "5/7 steps completed") untuk motivasi
6. 🟢 **Add keyboard shortcuts** untuk power users
7. 🟢 **Add AI narasi preview** dalam Rapor page tanpa navigate ke AI Studio

---

## Appendix: Evidence Index

**Navigation & Layout:**
- frontend/src/features/rapor/RaporPage.tsx:50-85 — Tab definitions (7 tabs)
- frontend/src/features/rapor/RaporPage.tsx:91-104 — Sidebar icon navigation
- frontend/src/features/rapor/RaporPage.tsx:107-112 — Upstream links (CBT, Kurikulum)
- frontend/src/features/rapor/RaporPage.tsx:131-145 — Compliance checklist UI
- frontend/src/features/rapor/RaporPage.tsx:148-162 — Studio cetak shortcuts

**Overview Tab:**
- frontend/src/features/rapor/RaporOverviewTab.tsx:28-31 — KPI cards (4 metrics)
- frontend/src/features/rapor/RaporOverviewTab.tsx:33-55 — Settings & lock control card
- frontend/src/features/rapor/RaporOverviewTab.tsx:57-77 — Unlock requests queue
- frontend/src/features/rapor/RaporOverviewTab.tsx:79-81 — Search input
- frontend/src/features/rapor/RaporOverviewTab.tsx:82-91 — DataTable nilai akhir
- frontend/src/features/rapor/RaporOverviewTab.tsx:92-105 — Settings dialog (wide, 7+ fields)
- frontend/src/features/rapor/RaporOverviewTab.tsx:106-115 — Unlock request dialog
- frontend/src/features/rapor/RaporOverviewTab.tsx:116-120 — Lock confirmation dialog

**Nilai Tab:**
- frontend/src/features/rapor/NilaiKmTab.tsx:10-28 — NilaiGridEditor with draft state
- frontend/src/features/rapor/NilaiKmTab.tsx:30-70 — Grid rendering (siswa × TP matrix)
- frontend/src/features/rapor/NilaiKmTab.tsx:46-47 — Comment: "Nilai akhir dihitung ulang oleh server"
- frontend/src/features/rapor/NilaiKmTab.tsx:62-64 — "Simpan Nilai" button dengan disabled state

**Wali Tab:**
- frontend/src/features/rapor/WaliKelasTab.tsx:8-45 — WaliDraft type (7 nested objects)
- frontend/src/features/rapor/WaliKelasTab.tsx:47-77 — Save mutation & sync kehadiran
- frontend/src/features/rapor/WaliKelasTab.tsx:65-67 — Toolbar buttons (Matrikulasi, Sinkron, Simpan)
- frontend/src/features/rapor/WaliKelasTab.tsx:72-105 — Card per siswa dengan all fields
- frontend/src/features/rapor/WaliKelasTab.tsx:106-141 — Dialog nilai matrikulasi pindahan

**Cetak Tab:**
- frontend/src/features/rapor/CetakEksporTab.tsx:10-22 — Print modes (6 buttons)
- frontend/src/features/rapor/CetakEksporTab.tsx:24-37 — Export options (4 formats, 2 file types)
- frontend/src/features/rapor/CetakEksporTab.tsx:11-16 — Print state management (3 separate queries)
- frontend/src/features/rapor/CetakEksporTab.tsx:40-42 — Preview components (conditional rendering)

**AI Integration:**
- frontend/src/features/rapor/RaporPage.tsx:154-162 — handleAiSubmit with context injection
- frontend/src/features/rapor/RaporPage.tsx:164-176 — AI prompt bar UI
- frontend/src/features/rapor/RaporPage.tsx:33-35 — kktpApproach state untuk AI context
- frontend/src/features/rapor/RaporPage.tsx:81-85 — KKTP selector di sidebar

---

## Kesimpulan

Workflow Nilai→Rapor di NOS memiliki **UX yang solid dengan struktur jelas dan batch operations yang efisien**. Journey Guru Mapel dan Wali Kelas well-supported dengan:
- ✅ 7-tab structure yang sequential dan intuitive
- ✅ Command Center yang information-rich
- ✅ Batch save untuk minimize repetitive HTTP requests
- ✅ Transparent unlock workflow dengan audit trail
- ✅ AI integration dengan HITL safeguards
- ⚠️ **Biggest friction**: Tidak ada bulk import Excel untuk nilai (manual entry 400+ cells)
- ⚠️ Minor friction: KKTP selector ambiguity, panjang scroll Wali tab, no progress indicator

**Top 3 Quick Wins:**
1. 🔴 Add bulk import Excel untuk nilai (high impact, medium effort)
2. 🟡 Add confirmation dialog untuk sinkron kehadiran (low effort, prevent data loss)
3. 🟡 Add label "(Hanya untuk Konteks AI)" pada KKTP selector sidebar (very low effort, clear confusion)

