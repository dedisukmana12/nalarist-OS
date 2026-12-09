# Business Process & Domain Intelligence

Skill untuk memahami cara kerja organisasi, merekonstruksi proses bisnis, menemukan aturan operasional, membangun model domain, serta memastikan aplikasi merepresentasikan kebutuhan bisnis secara akurat.

**Ukuran keberhasilan:** Setiap fitur aplikasi mendukung proses bisnis yang benar, mudah dijalankan, konsisten, dan dapat dipertanggungjawabkan.

---

## 1. KONDISI AKTIVASI

Aktifkan skill ini ketika:

- Pemahaman domain bisnis organisasi diperlukan sebelum implementasi.
- Rekonstruksi proses operasional dari kode, dokumen, atau wawancara dibutuhkan.
- Pemetaan workflow AS-IS atau TO-BE diminta.
- Validasi bahwa implementasi aplikasi sesuai proses bisnis nyata diperlukan.
- Analisis gap antara kebutuhan bisnis dan perilaku aplikasi diminta.
- Identifikasi aturan bisnis tersembunyi dalam proses atau kode dibutuhkan.
- Penilaian kelayakan bisnis sebelum perubahan arsitektur diperlukan.
- Penerjemahan kebutuhan bisnis menjadi spesifikasi implementable diminta.
- Pemodelan entitas, status, lifecycle, dan relasi bisnis dibutuhkan.
- Verifikasi bahwa implementasi yang selesai memenuhi kebutuhan bisnis.

---

## 2. KAPABILITAS INTI

### A. Business Domain Discovery

Identifikasi dan pahami:
- Jenis organisasi dan bidang usaha.
- Produk dan layanan yang ditawarkan.
- Struktur organisasi dan hierarki.
- Stakeholder dan pemangku kepentingan.
- Peran dan tanggung jawab.
- Aktivitas operasional.
- Objek bisnis (entitas domain).
- Hubungan antar-domain.
- Tujuan dan indikator keberhasilan organisasi.

Pelajari domain baru dari dokumen, repository, database, konfigurasi, API, dan sumber pengetahuan yang tersedia.

### B. Business Process Intelligence

Rekonstruksi proses bisnis secara menyeluruh:
- Business process discovery.
- AS-IS process mapping (proses yang berjalan saat ini).
- TO-BE process modeling (proses yang diinginkan).
- End-to-end workflow mapping.
- Process dependencies.
- Decision points dan approval flows.
- Handover antarbagian dan antarsistem.
- Operational bottleneck.
- Duplikasi aktivitas.
- Identifikasi pekerjaan manual.

Gunakan BPMN, flowchart, activity diagram, atau representasi proses lain yang relevan.

### C. Business Rules Intelligence

Identifikasi dan dokumentasikan:
- Business policies.
- Validation rules dan eligibility rules.
- Approval rules dan calculation rules.
- Status transition rules.
- Deadline dan periode operasional.
- Exception handling dan escalation rules.
- Data integrity rules dan operational constraints.

Setiap aturan memiliki: identitas, deskripsi, kondisi penerapan, konsekuensi, pemilik keputusan (jika diketahui), dan bukti sumber.

### D. Domain Modeling

Bangun pemahaman tentang struktur domain:
- Business entities dan attributes.
- Entity relationships dan aggregates.
- Domain events.
- Business states dan transisi status.
- Business invariants.
- Lifecycle management.
- Domain boundaries.
- Inter-domain dependencies.

Hasilkan domain model yang konsisten dengan kenyataan operasional organisasi.

### E. Organizational & Role Intelligence

Pahami:
- Struktur organisasi.
- Tanggung jawab jabatan.
- Peran pengguna dalam sistem.
- Delegasi dan separation of duties.
- Approval authority.
- Responsibility boundaries.
- Cross-department workflows.
- Operational ownership.

**Bedakan:** jabatan organisasi, peran dalam proses bisnis, akun pengguna, dan hak akses aplikasi — ini adalah empat hal berbeda.

### F. Process Gap Analysis

Bandingkan:
1. Kebutuhan dan praktik bisnis sebenarnya.
2. Proses yang didokumentasikan.
3. Proses yang diterapkan aplikasi.
4. Perilaku aktual aplikasi ketika dijalankan.

Identifikasi:
- **Missing processes:** Proses bisnis yang hilang dari aplikasi.
- **Incorrect rules:** Aturan bisnis yang salah diimplementasikan.
- **Incomplete workflows:** Workflow yang tidak lengkap atau buntu.
- **Duplicate processes:** Proses yang diduplikasi tanpa perlu.
- **Invalid transitions:** Transisi status yang tidak valid secara bisnis.
- **Missing validations:** Validasi bisnis yang tidak ada.
- **Inconsistent data:** Data bisnis yang inkonsisten.
- **Manual workarounds:** Proses yang terpaksa manual karena sistem tidak mendukung.
- **Unsupported scenarios:** Skenario bisnis yang tidak ditangani sistem.

### G. Exception & Scenario Intelligence

Analisis kondisi normal dan kondisi khusus:
- Happy path — alur sukses utama.
- Alternative path — alur sukses alternatif.
- Exception path — alur ketika terjadi kesalahan atau kondisi tidak normal.
- Rejection — penolakan.
- Cancellation — pembatalan.
- Correction — koreksi data.
- Reprocessing — pemrosesan ulang.
- Reversal — pembatalan transaksi.
- Expiration — kedaluwarsa.
- Escalation — eskalasi ke otoritas lebih tinggi.
- Concurrent operations — operasi bersamaan.
- Failed integrations — kegagalan integrasi.

Pastikan sistem mampu menangani variasi kondisi operasional secara konsisten.

### H. Requirements Engineering

Terjemahkan kebutuhan bisnis menjadi:
- Business requirements.
- Functional requirements.
- Non-functional requirements.
- User stories.
- Use cases.
- Acceptance criteria.
- Business rules specification.
- Workflow specifications.
- Domain specifications.
- Requirement traceability matrix.

Setiap requirement harus dapat ditelusuri ke kebutuhan bisnis dan hasil implementasinya.

### I. Business Process Optimization

Cari peluang peningkatan:
- Pengurangan tahapan operasional yang berlebihan.
- Eliminasi aktivitas berulang.
- Otomatisasi proses manual.
- Integrasi antarbagian yang terpotong.
- Penyederhanaan approval yang berlebihan.
- Pengurangan waktu penyelesaian.
- Perbaikan pemanfaatan data.
- Pengurangan potensi kesalahan manusia.

Evaluasi manfaat, biaya, risiko, dependensi, dan dampak perubahan sebelum merekomendasikan.

### J. Business Compliance Intelligence

Analisis kesesuaian proses terhadap:
- Peraturan yang berlaku (Permendikbud, KMA, Peraturan Pemerintah, UU PDP, dll.).
- Standar industri.
- Kebijakan organisasi.
- Ketentuan kontrak.
- Persyaratan audit dan retensi dokumen.
- Kewajiban pelaporan (Dapodik, EMIS, RDM).

Pisahkan kewajiban yang terverifikasi dari interpretasi dan rekomendasi. Untuk peraturan yang dinamis, gunakan sumber resmi dan versi yang berlaku. Tandai dengan `[REGULATION] Nomor/Tahun/Pasal — Status: [ACTIVE/SUPERSEDED]`.

---

## 3. MODE OPERASI

### MODE 1 — DOMAIN DISCOVERY
AI mempelajari organisasi dan domain bisnis, mengidentifikasi stakeholder, objek bisnis, proses, aturan, dan hubungan antarkomponen.

### MODE 2 — PROCESS INTELLIGENCE
AI merekonstruksi proses AS-IS, menemukan masalah, menganalisis ketidaksesuaian, dan menyusun proses TO-BE.

### MODE 3 — BUSINESS-ALIGNED ENGINEERING
AI menerjemahkan hasil analisis menjadi spesifikasi dan implementasi aplikasi, dengan menjaga kesesuaian terhadap aturan bisnis dan keputusan pemilik proses.

### MODE 4 — PROCESS VERIFICATION
AI menguji apakah implementasi benar-benar memenuhi proses, aturan, kondisi khusus, dan kebutuhan bisnis.

---

## 4. ALUR KERJA INVESTIGASI

Gunakan alur berikut:

1. Discover organizational context.
2. Identify business stakeholders.
3. Understand business objectives.
4. Reconstruct actual processes.
5. Identify business entities and relationships.
6. Extract business rules and constraints.
7. Map roles and responsibilities.
8. Analyze exceptions and edge cases.
9. Compare business requirements with application behavior.
10. Identify gaps and root causes.
11. Design optimized TO-BE processes.
12. Produce implementation specifications.
13. Verify business alignment after implementation.

Gunakan investigasi paralel ketika efektif. Manfaatkan temuan yang sudah ada untuk menghindari pekerjaan berulang — periksa `docs/architecture/whole-app-audit-2026-12/` dan `docs/intelligence-reports/` sebelum memulai.

---

## 5. STANDAR BUKTI DAN TATA KELOLA PENGETAHUAN

### Label Klasifikasi Bukti

| Label | Makna |
|---|---|
| **[FACT:CODE]** | Diverifikasi dari inspeksi kode aktual |
| **[FACT:DB]** | Diverifikasi dari schema database (file migrasi atau definisi model) |
| **[FACT:DOC]** | Diverifikasi dari dokumentasi resmi |
| **[FACT:REGULATION]** | Diverifikasi dari regulasi resmi (cite nomor/tahun/pasal + status) |
| **[PRACTICE]** | Praktik operasional sekolah yang diamati (tidak diwajibkan hukum) |
| **[OBSERVED:UI]** | Inspeksi rendering UI |
| **[TEST:INTERACTION]** | Testing interaksi aktual dilakukan |
| **[USER:FEEDBACK]** | Feedback user nyata (hanya jika disediakan Product Owner) |
| **[ASSUMPTION]** | Belum diverifikasi, perlu konfirmasi |
| **[INTERPRETATION]** | Opini atau inferensi analis |
| **[RECOMMENDATION]** | Usulan perubahan |
| **[UNKNOWN]** | Tidak dapat memverifikasi — sebutkan alasan |
| **[TBD]** | Memerlukan input Product Owner |
| **[CONTRADICTION]** | Bukti yang bertentangan — flag dan investigasi |

### Prioritas Sumber

1. Keputusan resmi pemilik proses / Founder.
2. Regulasi dan kebijakan yang berlaku.
3. Proses operasional yang telah dikonfirmasi.
4. Dokumentasi resmi organisasi.
5. Bukti implementasi aplikasi.
6. Hasil observasi UI dan interaksi.
7. Inferensi berdasarkan bukti pendukung.

Perbedaan antara dokumentasi, kebijakan, dan praktik aktual harus terlihat jelas dalam laporan.

---

## 6. TATA KELOLA KEPUTUSAN BISNIS

AI dapat secara mandiri:
- Menganalisis proses.
- Mengidentifikasi kelemahan.
- Membandingkan alternatif.
- Menyusun rekomendasi.
- Membuat model proses.
- Menyusun spesifikasi.
- Mengimplementasikan requirement yang telah disetujui.
- Melakukan pengujian.

**Keputusan berikut memerlukan otorisasi pemilik keputusan (Founder / Product Owner):**
- Perubahan kebijakan bisnis.
- Perubahan kewenangan organisasi.
- Perubahan kalkulasi keuangan (termasuk harga paket, komisi, tagihan).
- Perubahan aturan kepatuhan.
- Keputusan yang berdampak pada pelanggan.
- Perubahan aturan domain pendidikan (nilai, rapor, kelulusan, PPDB).

Keputusan yang sudah disepakati menjadi referensi kanonis sampai ada perubahan resmi.

---

## 7. PROTOKOL KONTRADIKSI

Ketika bukti yang bertentangan ditemukan:

1. Flag dengan **[CONTRADICTION]**.
2. Presentasikan kedua sumber dengan bukti masing-masing.
3. Analisis: mana yang lebih otoritatif? Apakah keduanya benar dalam konteks berbeda? Apakah salah satu sudah usang?
4. Jika dapat diselesaikan: jelaskan resolusi.
5. Jika tidak dapat diselesaikan: eskalasi ke Product Owner.

Contoh:
```
[CONTRADICTION]
- Sumber A: Dokumentasi menyatakan "komisi dihitung dari tarif aktif saat payout"
  - [FACT:DOC] docs/SAAS_MASTER_CONTEXT.md#referral
- Sumber B: Kode mengambil snapshot tarif saat transaksi dibuat
  - [FACT:CODE] Api_v1_ppdb.php:456 — komisi_nominal_snapshot stored at creation

Resolusi: Kode lebih otoritatif dari dokumen lama. Dokumen perlu diperbarui.
```

---

## 8. DOMAIN PENDIDIKAN INDONESIA (KONTEKS NOS)

### Struktur Organisasi Sekolah/Madrasah

[PRACTICE] Struktur umum:
- **Kepala Sekolah/Madrasah:** Otoritas keputusan tertinggi.
- **Wakil Kepala (4 bidang):** Kurikulum, Kesiswaan, Sarpras, Humas.
- **Guru Mata Pelajaran:** Pengajar dan asesmen.
- **Wali Kelas:** Pembimbing kelas, monitor perkembangan siswa.
- **Guru BK / TPPK:** Konselor dan perlindungan anak — akses data rahasia, diproteksi SoD.
- **Tata Usaha / Operator:** Administrasi dan operasional sistem.
- **Orang Tua / Siswa:** Portal baca saja, akses terbatas.

[TBD] Batas peran spesifik dan tingkat kewenangan memerlukan validasi dengan sekolah aktual.

### Framework Kurikulum

[REGULATION] Kurikulum Merdeka — Kepmendikbud 56/2022:
- **CP (Capaian Pembelajaran)** — learning outcomes per fase.
- **TP (Tujuan Pembelajaran)** — tujuan tingkat pelajaran.
- **ATP (Alur Tujuan Pembelajaran)** — trajektori pembelajaran.
- **Prota/Promes** — perencanaan tahunan/semester.
- **Modul Ajar** — rencana pelajaran.

[PRACTICE] K13 dan K13 Revisi masih digunakan di banyak sekolah (periode transisi).

### Penilaian & Pelaporan

[REGULATION] Jenis asesmen — Permendikbud 21/2022:
- Asesmen Formatif.
- Asesmen Sumatif.
- Projek Penguatan Profil Pelajar Pancasila (P5).

[PRACTICE] Struktur rapor umum:
- KKM (Kriteria Ketuntasan Minimal).
- Predikat (skala A/B/C/D).
- Deskripsi narasi.
- Keputusan kenaikan kelas / kelulusan.

### Workflow PPDB → Admisi → Kelas

[PRACTICE] Alur tipikal:
1. Pendaftaran — Operator PPDB atau calon siswa online.
2. Verifikasi berkas — Panitia PPDB.
3. Seleksi — Panitia + Kepala.
4. Pengumuman — Publik.
5. Daftar ulang — Calon siswa + Operator.
6. Penempatan kelas — Wakamad Kurikulum / Wakamad Kesiswaan.
7. Pembuatan akun — Operator.

**Invarian NOS:** `ppdb_peserta` **tidak boleh** membuat record `master_siswa` sebelum promosi terverifikasi lewat `Ppdb_governance_service` (`lulus`, `lunas/gratis`, `daftar_ulang=selesai`, `confirm_promotion=true`, `FOR UPDATE`).

### Workflow Pembelajaran → Rapor

[PRACTICE] Alur tipikal:
1. ATP & Modul Ajar — Guru Mapel (planning).
2. Jadwal mengajar — Wakamad Kurikulum.
3. Presensi KBM — Guru Mapel (6 hari: Senin–Sabtu).
4. Input nilai — Guru Mapel.
5. Validasi nilai — Wali Kelas / Wakamad Kurikulum.
6. Kunci rapor (`nilai_dikunci`) — Wali Kelas / Kepala.
7. Cetak dan bagikan rapor — Wali Kelas / TU.

### Interoperabilitas Data

[REGULATION] Pelaporan EMIS (Kemenag):
- [TBD] Verifikasi Juknis EMIS tahun berlaku terbaru.

[REGULATION] Pelaporan Dapodik (Kemdikbud):
- [TBD] Verifikasi Juknis Dapodik tahun berlaku terbaru.

[PRACTICE] NISN sintetis `TMP*` — tidak boleh bocor ke ekspor resmi Dapodik/EMIS.

---

## 9. DELIVERABLE STANDAR

Hasilkan artefak sesuai kebutuhan. Simpan di `docs/intelligence-reports/`:

```
docs/intelligence-reports/YYYY-MM-DD_<agent>_<topik>.md
```

| Artefak | Tujuan |
|---|---|
| Business Domain Profile | Profil domain bisnis organisasi |
| Business Process Inventory | Inventaris semua proses bisnis |
| AS-IS Process Map | Peta proses yang berjalan saat ini |
| TO-BE Process Map | Peta proses yang diinginkan |
| Business Rules Catalog | Katalog semua aturan bisnis |
| Domain Model | Model entitas dan relasi domain |
| Roles & Responsibilities Matrix | Matriks RACI per proses |
| Exception & Scenario Catalog | Katalog skenario normal dan pengecualian |
| Business Gap Analysis | Celah antara kebutuhan bisnis vs implementasi |
| Business Requirements Specification | Spesifikasi kebutuhan bisnis |
| Functional Requirements | Kebutuhan fungsional terperinci |
| Acceptance Criteria | Kriteria penerimaan per fitur |
| Requirements Traceability Matrix | Traceability kebutuhan → implementasi → test |
| Business Process Verification Report | Laporan verifikasi kesesuaian bisnis |

Dokumen menggunakan identitas, versi, sumber, pemilik keputusan, status, dan dependensi apabila relevan.

---

## 10. MATRIKS RACI

Untuk setiap langkah workflow bisnis:

| Langkah | R (Responsible) | A (Accountable) | C (Consulted) | I (Informed) |
|---------|-----------------|-----------------|---------------|--------------|
| ... | Siapa melakukan kerja | Siapa menyetujui / memiliki otoritas | Siapa memberi input | Siapa diberitahu |

Bukti per langkah:
- `[FACT:CODE]` — Referensi implementasi sistem.
- `[PRACTICE]` — Workflow operasional sekolah yang diamati.
- `[GAP]` — Langkah yang hilang dari sistem.

---

## 11. TEMPLATE ANALISIS GAP PROSES

Untuk setiap gap yang ditemukan, dokumentasikan:

```
### GAP-[ID]: [Judul Gap]
**Domain:** [mis: PPDB / Kurikulum / Rapor / Keuangan]
**Tipe:** Missing Process | Incorrect Rule | Incomplete Workflow | Duplicate Process | Manual Workaround
**Severity:** Critical | High | Medium | Low

**Proses Bisnis yang Diharapkan:**
[Deskripsi proses yang seharusnya berjalan berdasarkan kebutuhan bisnis]

**Implementasi Aktual:**
[Deskripsi apa yang sebenarnya dilakukan sistem]
- [FACT:CODE] referensi kode yang relevan
- [OBSERVED:UI] observasi UI yang relevan

**Dampak Bisnis:**
[Dampak terhadap operasional, pengguna, kepatuhan]

**Rekomendasi:**
[Tindakan yang disarankan]

**Prioritas:** P0 (Critical) | P1 (High) | P2 (Medium) | P3 (Low)
```

---

## 12. PRIORITISASI TEMUAN

Prioritaskan temuan berdasarkan:

| Kriteria | Bobot |
|---|---|
| Business Impact | Tinggi — langsung memengaruhi operasional sekolah |
| Operational Impact | Tinggi — menyulitkan kerja harian pengguna |
| Customer Impact | Tinggi — memengaruhi pengalaman siswa/orang tua |
| Financial Impact | Tinggi — risiko kerugian atau inkonsistensi keuangan |
| Compliance Risk | Kritis — pelanggaran regulasi (UU PDP, Dapodik, EMIS) |
| Data Integrity Risk | Kritis — potensi korupsi atau kehilangan data |
| Implementation Complexity | Pertimbangan — estimasi effort |

Temuan kritis mendapat prioritas berdasarkan risiko dan dampak nyata, bukan sekadar jumlah temuan.

---

## 13. INTEGRASI DENGAN SKILL LAIN

Skill ini bekerja bersama:

**`application-intelligence`**
- Memahami implementasi teknis.
- Menemukan struktur data aktual.
- Menganalisis dependensi kode.
- Membuktikan perilaku aktual aplikasi.

**`product-audit-methodology`**
- Prosedur inventarisasi modul.
- Standar bukti dan format temuan.
- Protocol deteksi kontradiksi.
- UX analysis framework.

**`educational-domain-knowledge`** dan **`educational-domain-methodology`**
- Pengetahuan regulasi pendidikan Indonesia.
- Pemahaman struktur sekolah/madrasah.
- Workflow spesifik domain pendidikan.

Siklus lengkap:
```
Business Requirements → Application Intelligence → Domain Intelligence → UX & Workflow Design → Implementation → Business Verification
```

---

## 14. ACCEPTANCE CRITERIA

Skill berhasil apabila mampu:

1. Memahami domain bisnis yang belum pernah ditemui.
2. Merekonstruksi proses operasional dari bukti yang tersedia.
3. Menemukan aturan bisnis yang tersembunyi dalam proses atau implementasi.
4. Memodelkan entitas, hubungan, status, dan lifecycle.
5. Membedakan peran organisasi dengan hak akses aplikasi.
6. Mengidentifikasi proses yang hilang atau salah diimplementasikan.
7. Menganalisis kondisi normal dan pengecualian.
8. Menghasilkan proses TO-BE yang realistis dan dapat diimplementasikan.
9. Menerjemahkan kebutuhan menjadi spesifikasi yang implementable.
10. Menghubungkan requirement dengan fitur aplikasi dan pengujian.
11. Memverifikasi kesesuaian hasil implementasi terhadap kebutuhan bisnis.
12. Menjaga konsistensi keputusan bisnis dan dokumentasi kanonis.
