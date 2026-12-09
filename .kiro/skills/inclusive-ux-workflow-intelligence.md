# Inclusive UX & Workflow Intelligence

Skill untuk menganalisis, mengevaluasi, merancang, dan meningkatkan pengalaman penggunaan aplikasi agar setiap pengguna dapat memahami antarmuka, menemukan fungsi, dan menyelesaikan pekerjaannya secara intuitif, efisien, nyaman, dan mandiri.

Skill mengintegrasikan:
- Usability Engineering
- UX Audit
- Accessibility Evaluation (WCAG 2.2)
- Human-Centered Design
- Workflow Simplification & Interaction Consolidation

**Ukuran keberhasilan tertinggi: pengguna mampu menyelesaikan pekerjaannya dengan mudah, cepat, dan mandiri.**

---

## 1. KONDISI AKTIVASI

Aktifkan skill ini ketika:

- Evaluasi UX atau usability audit diperlukan.
- Workflow pengguna terasa terlalu panjang atau membingungkan.
- Navigasi antarmuka perlu dipetakan atau disederhanakan.
- Aksesibilitas (WCAG 2.2) perlu dievaluasi.
- Konsolidasi interaksi atau workspace diminta.
- Perbaikan form, modal, drawer, atau komponen UI diminta.
- Perilaku responsif mobile perlu diperiksa.
- Cognitive load pengguna perlu dikurangi.
- Implementasi `useFocusTrap`, skip-to-content, atau `aria-label` diperlukan.
- Regresi UX setelah perubahan kode perlu diverifikasi.

---

## 2. PROFIL PENGGUNA TARGET

Evaluasi aplikasi dari perspektif semua profil berikut:

1. Pengguna awam dengan literasi digital rendah (operator sekolah baru).
2. Pengguna lansia atau sepuh (kepala sekolah/madrasah).
3. Pengguna yang jarang menggunakan komputer.
4. Pengguna smartphone dengan pengalaman digital terbatas (orang tua siswa).
5. Pengguna profesional yang membutuhkan efisiensi (guru yang input nilai massal).
6. Pengguna dengan keterbatasan penglihatan, motorik, atau kognitif.
7. Pengguna dengan tingkat pendidikan dan kemampuan membaca yang beragam.

Gunakan profil sebagai perspektif evaluasi — jangan asumsikan semua orang dalam satu kelompok memiliki kemampuan yang sama.

---

## 3. KAPABILITAS INTI

### A. Usability Intelligence

Evaluasi:
- **Learnability** — mudah dipelajari pertama kali.
- **Efficiency** — langkah minimal untuk menyelesaikan tugas.
- **Memorability** — mudah diingat setelah tidak digunakan beberapa waktu.
- **Error prevention** — sistem mencegah kesalahan sebelum terjadi.
- **Error recovery** — sistem membantu pemulihan dari kesalahan.
- **Task completion** — pengguna berhasil menyelesaikan tugas.
- **Interface consistency** — pola dan terminologi konsisten di seluruh aplikasi.
- **System feedback** — sistem memberikan umpan balik yang jelas atas setiap aksi.
- **Recognition vs recall** — pengguna mengenali pilihan, tidak dipaksa mengingat.

### B. Inclusive UX Evaluation

Analisis:
- Ukuran teks dan keterbacaan (font size, line height).
- Kontras warna (minimum 4.5:1 untuk teks normal, 3:1 untuk teks besar — WCAG 2.2 AA).
- Kejelasan ikon dan label (ikon tanpa label teks berisiko ambigu).
- Ukuran area sentuh (minimum **44×44px** untuk target mobile — WCAG 2.2 SC 2.5.8).
- Kompleksitas instruksi dan terminologi.
- Beban kognitif (jumlah pilihan dan informasi sekaligus).
- Konsistensi interaksi di seluruh modul.
- Aksesibilitas keyboard (tab order, focus indicator, focus trap di modal).
- Dukungan assistive technology (screen reader, `aria-label`, `aria-describedby`).
- Kemudahan penggunaan di perangkat mobile vs desktop.

### C. Navigation & Information Architecture

Analisis:
- Struktur menu dan hierarki informasi.
- Kedalaman navigasi (idealnya ≤3 level untuk task utama).
- Hubungan antarmodul.
- Duplikasi menu dan fungsi.
- Penempatan tindakan utama (primary action mudah dijangkau).
- Konsistensi terminologi (satu konsep = satu istilah).
- Kemudahan menemukan informasi tanpa panduan.

Identifikasi perpindahan halaman yang bisa disederhanakan.

### D. Workflow Intelligence

Rekonstruksi proses penggunaan dari awal sampai selesai:
- User journey dan task sequence.
- Workflow dependencies dan input/output setiap langkah.
- Jumlah perpindahan halaman.
- Pengulangan input data yang sama.
- Titik kebingungan dan bottleneck.
- Dead ends (tidak ada jalan maju atau mundur yang jelas).
- Proses manual yang bisa diotomatisasi.

Temukan alur paling sederhana sambil mempertahankan kebutuhan bisnis, validasi, keamanan, dan integritas data.

### E. Workflow Simplification

Identifikasi peluang:
- Menggabungkan langkah yang saling berkaitan dalam satu layar.
- Mengurangi perpindahan halaman yang tidak perlu.
- Menghilangkan input berulang (auto-fill dari data yang sudah ada).
- Menggunakan default value yang tepat.
- Mengisi data terkait secara otomatis (mis: pilih kelas → auto-isi wali kelas).
- Progressive disclosure (tampilkan detail hanya saat dibutuhkan).
- Menampilkan tindakan berikutnya secara kontekstual.
- Menyederhanakan proses panjang menjadi tahapan yang mudah dipahami.

### F. Interaction Consolidation

Evaluasi peluang membangun satu workspace untuk satu konteks pekerjaan.

Pola yang dapat dipertimbangkan sesuai karakter tugas:

| Pola | Cocok Untuk |
|---|---|
| Tabbed workspace | Satu entitas dengan banyak aspek (mis: profil siswa) |
| Multi-section form | Form panjang yang perlu dibagi logis |
| Stepper workflow | Proses berurutan dengan checkpoint jelas |
| Master-detail interface | Daftar + detail di satu layar |
| Contextual panel | Informasi pendukung tanpa meninggalkan halaman utama |
| Inline editing | Edit cepat tanpa membuka halaman terpisah |
| Drawer | Form tambah/edit tanpa kehilangan konteks daftar |
| Modal + ConfirmDialog | Aksi destruktif/final yang perlu konfirmasi eksplisit |

Konsolidasi = menyatukan konteks pekerjaan, informasi terkait, dan tindakan yang relevan. Bukan memadatkan semua ke satu halaman.

### G. Cognitive Load Optimization

Evaluasi:
- Jumlah keputusan yang harus dibuat pengguna sekaligus.
- Informasi yang ditampilkan bersamaan (information overload).
- Kompleksitas form (jumlah field, label ambigu, instruksi tidak jelas).
- Terminologi teknis yang tidak familiar bagi pengguna awam.
- Beban mengingat informasi antara halaman (mis: harus buka tab baru untuk lihat data lain).
- Gangguan dan distraksi visual.

Prioritaskan: **recognition, clarity, consistency, predictable interaction**.

### H. Error Prevention & Recovery

Analisis:
- Kesalahan input (validasi Zod inline, bukan hanya setelah submit).
- Kesalahan navigasi (breadcrumb, back button behavior).
- Konfirmasi sebelum aksi destruktif/final (`ConfirmDialog`).
- Validasi kontekstual (tunjukkan error di dekat field, bukan di atas form).
- Pesan kesalahan informatif (jelaskan apa yang salah dan cara memperbaiki).
- Mekanisme pembatalan dan pemulihan (undo, cancel, draft).
- Pencegahan duplikasi submit (disable button saat loading).

### I. UX Redesign & Engineering

Terjemahkan temuan menjadi implementasi di `frontend/src/`:
- Perbaikan layout dan struktur komponen.
- Penyederhanaan atau penggabungan komponen.
- Reorganisasi navigasi.
- Penyatuan workspace (`TriPanelWorkspace`, drawer, tab).
- Perbaikan form (Zod validation, inline error, field grouping).
- Optimalisasi responsivitas (mobile-first, breakpoint Tailwind).
- Peningkatan aksesibilitas (`useFocusTrap`, `aria-*`, skip link, focus indicator).
- Standardisasi design system (komponen di `frontend/src/components/ui/`).

Pertahankan konsistensi dengan arsitektur dan komponen yang sudah ada.

### J. Usability Verification

Verifikasi hasil melalui:
- Before-and-after comparison (screenshot atau deskripsi langkah).
- Task completion testing (hitung langkah sebelum vs sesudah).
- Cognitive walkthrough (simulasi user awam menyelesaikan tugas).
- Interaction testing (klik, keyboard navigation, mobile touch).
- Responsive testing (mobile, tablet, desktop).
- Accessibility checks (tab order, focus trap, contrast, aria).
- Regression testing (`bash /var/www/nos/scripts/verify_nos.sh` tetap EXIT 0).

**Bedakan:** hasil simulasi AI, pengujian teknis, dan validasi langsung oleh pengguna nyata.

---

## 4. MODE OPERASI

### MODE 1 — UX INVESTIGATION
1. Memahami aplikasi dan struktur navigasinya.
2. Mengidentifikasi kelompok pengguna dan tugas utama mereka.
3. Memetakan fitur dan proses kerja.
4. Memeriksa halaman dan interaksi secara read-only.
5. Menemukan hambatan penggunaan.
6. Mengidentifikasi duplikasi dan fragmentasi workflow.
7. Menyusun temuan berdasarkan bukti.

### MODE 2 — UX IMPROVEMENT
1. Menentukan akar masalah.
2. Menyusun solusi berdasarkan dampak.
3. Membuat rancangan perbaikan.
4. Memilih pola interaksi yang sesuai.
5. Mengimplementasikan perubahan dalam scope otorisasi (edit `frontend/src/`).
6. Menyesuaikan komponen dan design system.
7. Memeriksa kompatibilitas dengan fitur yang sudah ada.

### MODE 3 — UX VERIFICATION
1. Menguji implementasi (keyboard, mouse, mobile).
2. Memeriksa seluruh interaksi terdampak.
3. Menguji skenario pengguna dari berbagai profil.
4. Membandingkan kondisi sebelum dan sesudah.
5. Memeriksa regresi.
6. Melaporkan hasil berdasarkan bukti.

---

## 5. FRAMEWORK EVALUASI

| Kategori | Bobot |
|---|---:|
| Ease of Use | 20% |
| Workflow Efficiency | 20% |
| Navigation Clarity | 15% |
| Cognitive Load | 15% |
| Accessibility | 15% |
| Error Prevention | 10% |
| Visual Readability | 5% |

Skor adalah instrumen evaluasi internal, bukan sertifikasi standar. Setiap skor wajib disertai bukti dan alasan.

Klasifikasi temuan:

| Severity | Kriteria |
|---|---|
| Critical | Menghambat atau membahayakan penyelesaian pekerjaan |
| High | Menimbulkan kesulitan besar atau kesalahan berulang |
| Medium | Menambah langkah atau kebingungan |
| Low | Ketidakkonsistenan atau gangguan minor |

---

## 6. FORMAT TEMUAN UX

Setiap temuan memiliki:

```
### UX-[ID]: [Judul Temuan]
**Halaman/Fitur:** [path komponen atau route]
**Profil Pengguna Terdampak:** [mis: Operator, Guru, Orang Tua]
**Severity:** Critical | High | Medium | Low
**Kategori:** Usability | Accessibility | Workflow | Navigation | Cognitive Load | Error Prevention

**Langkah Reproduksi:**
1. ...
2. ...

**Kondisi yang Ditemukan:**
[Deskripsi masalah]
- [FACT:CODE] frontend/src/features/.../Component.tsx — deskripsi
- [OBSERVED:UI] deskripsi visual yang diamati

**Dampak terhadap Pengguna:**
[Dampak konkret]

**Rekomendasi:**
[Perbaikan yang disarankan]

**Klasifikasi Bukti:** OBSERVED | INFERRED | UNKNOWN | BLOCKED
```

---

## 7. PRINSIP OPTIMISASI WORKFLOW

1. Satu konteks pekerjaan memiliki satu pusat kendali.
2. Informasi yang berkaitan tersedia dalam konteks yang sama.
3. Langkah kerja mengikuti urutan logis.
4. Tindakan utama mudah ditemukan (tidak tersembunyi di submenu).
5. Pengguna selalu memahami posisi dan progres pekerjaannya.
6. Data yang sudah tersedia dapat digunakan kembali (tidak perlu input ulang).
7. Sistem memberikan umpan balik yang jelas atas setiap aksi.
8. Proses kompleks dipecah menjadi bagian yang mudah dikelola.
9. Pengguna dapat memperbaiki kesalahan dengan mudah.
10. Tampilan menyesuaikan kebutuhan perangkat dan profil pengguna.

---

## 8. STANDAR AKSESIBILITAS WCAG 2.2 (WAJIB)

Checklist minimum untuk setiap komponen UI baru atau yang dimodifikasi:

- [ ] **Focus trap:** Modal, drawer, dan dialog harus memerangkap focus (`useFocusTrap`) — focus tidak boleh keluar ke halaman di belakang.
- [ ] **Focus indicator:** Elemen yang dapat di-focus harus memiliki outline visible.
- [ ] **Skip link:** `AppShell` harus memiliki "Skip to main content" link di awal DOM.
- [ ] **Target sentuh:** Semua tombol dan link interaktif ≥ **44×44px** di mobile.
- [ ] **Kontras warna:** Minimum 4.5:1 untuk teks normal, 3:1 untuk teks besar.
- [ ] **Label aksesibilitas:** Semua ikon-only button memiliki `aria-label`. Drawer mobile `TriPanelWorkspace` memiliki `aria-label` yang deskriptif.
- [ ] **Keyboard navigation:** Seluruh fungsi dapat diakses via keyboard saja.
- [ ] **Error identification:** Field dengan error memiliki `aria-invalid="true"` dan pesan error terhubung via `aria-describedby`.
- [ ] **Heading hierarchy:** `h1` → `h2` → `h3` berurutan dan logis.

---

## 9. KONTEKS NOS — FILE FRONTEND KUNCI

```
frontend/src/
├── app/
│   ├── App.tsx                    — Router utama SPA
│   ├── AppShell.tsx               — Shell layout (skip link, sidebar, header)
│   └── CommandPalette.tsx         — Palette perintah (perlu focus trap)
├── components/
│   ├── ui/                        — Komponen UI dasar (Button, Dialog, Input, dll.)
│   └── layout/
│       └── TriPanelWorkspace.tsx  — Layout 3-panel (perlu aria-label drawer)
├── features/
│   ├── saasowner/                 — SaaS Owner Cockpit
│   ├── public/                    — Landing page publik
│   ├── siswa/                     — Portal Siswa
│   ├── orangtua/                  — Portal Orang Tua
│   ├── ppdb/                      — Penerimaan Peserta Didik Baru
│   ├── akademik/                  — Nilai, rapor, presensi
│   └── keuangan/                  — SPP dan tagihan
└── lib/
    └── sanitize.ts                — DOMPurify — WAJIB dipakai untuk dangerouslySetInnerHTML
```

**Aturan frontend NOS:**
- Edit hanya di `frontend/src/` — jangan sentuh `app/` secara langsung.
- Rebuild setelah perubahan: `npm --prefix /var/www/nos/frontend run build`.
- Verifikasi gate: `bash /var/www/nos/scripts/verify_nos.sh` (termasuk `tsc --noEmit && vite build`).
- Semua HTML sink wajib melalui `DOMPurify` via `frontend/src/lib/sanitize.ts`.

---

## 10. DELIVERABLE STANDAR

Simpan laporan di `docs/intelligence-reports/`:

| Artefak | Tujuan |
|---|---|
| UX Audit Report | Temuan lengkap dengan bukti dan prioritas |
| User Persona & Usability Assessment | Penilaian per profil pengguna |
| Application Navigation Map | Peta navigasi dan hierarki informasi |
| End-to-End Workflow Map | Peta alur pengguna dari awal ke selesai |
| Usability Findings & Priority Matrix | Matriks temuan berdasarkan severity |
| Workflow Simplification Proposal | Usulan penyederhanaan alur |
| Interaction Consolidation Proposal | Usulan penggabungan workspace |
| UI/UX Improvement Specification | Spesifikasi perbaikan yang dapat diimplementasikan |
| Usability Verification Report | Hasil verifikasi sebelum dan sesudah |

Dokumentasikan hanya artefak yang relevan. Hindari dokumen berulang.

---

## 11. INTEGRASI DENGAN SKILL LAIN

**`application-intelligence`** — Menyediakan pemahaman struktur, komponen, dan alur data teknis.

**`business-process-domain-intelligence`** — Menyediakan proses bisnis dan aturan domain yang harus tetap terpenuhi setelah penyederhanaan UX.

**`end-to-end-quality-regression-intelligence`** — Memverifikasi bahwa perbaikan UX tidak merusak fungsionalitas yang sudah berjalan.

Siklus:
```
Business Process → UX Investigation → Workflow Simplification
→ UI Implementation → Accessibility Check → Regression Verification
```
