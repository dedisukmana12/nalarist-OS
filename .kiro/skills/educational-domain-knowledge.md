# Educational Domain Knowledge

Pengetahuan domain sistem pendidikan Indonesia untuk referensi saat audit.

## STATUS LABEL CONVENTIONS

- [REGULATION] — Sumber regulasi terverifikasi (cite nomor dokumen, tahun, pasal)
- [PRACTICE] — Praktik sekolah umum yang diamati (tidak diwajibkan hukum)
- [TECHNICAL] — Spesifikasi sistem/format
- [TBD] — Memerlukan verifikasi dengan regulasi terkini
- [DEPRECATED] — Regulasi lama, periksa pengganti
- [UNKNOWN] — Informasi tidak tersedia

## STRUKTUR ORGANISASI SEKOLAH

[PRACTICE] Struktur umum di sekolah/madrasah Indonesia:

### Kepemimpinan & Manajemen
- **Kepala Sekolah/Madrasah:** Otoritas keputusan tertinggi, visi & strategi sekolah
- **Wakil Kepala (4 bidang):**
  - Wakamad Kurikulum: Kurikulum, perencanaan pembelajaran, supervisi guru
  - Wakamad Kesiswaan: Urusan siswa, disiplin, ekstrakurikuler
  - Wakamad Sarpras: Fasilitas, peralatan, pemeliharaan
  - Wakamad Humas: Hubungan masyarakat, community engagement, kemitraan

### Staf Pengajar
- **Guru Mata Pelajaran:** Guru mata pelajaran, bertanggung jawab mengajar dan asesmen
- **Wali Kelas:** Guru pembimbing kelas, monitor perkembangan siswa, koordinasi dengan orang tua
- **Guru BK:** Konselor, menangani kesejahteraan siswa dan masalah disiplin

### Staf Pendukung
- **Tata Usaha (TU):** Staf administrasi, record keeping, persuratan
- **Operator:** Operator sistem, entry data, dukungan teknis

[TBD] Batas peran spesifik dan otoritas keputusan dapat bervariasi per sekolah

## CURRICULUM FRAMEWORK

### Kurikulum Merdeka

[REGULATION] Kepmendikbud 56/2022 — Struktur Kurikulum Merdeka:
- **CP (Capaian Pembelajaran):** Hasil pembelajaran per fase (mis: Fase A untuk kelas 1-2)
- **TP (Tujuan Pembelajaran):** Tujuan spesifik tingkat pelajaran
- **ATP (Alur Tujuan Pembelajaran):** Trajektori pembelajaran sepanjang semester/tahun
- **Prota/Promes:** Rencana pengajaran tahunan dan semester
- **Modul Ajar:** Rencana pelajaran detail (mengganti RPP di K13)

[PRACTICE] Banyak sekolah masih menggunakan K13 atau K13 Revisi selama periode transisi

### Jenis Asesmen

[REGULATION] Permendikbud 21/2022 — Struktur asesmen:
- **Asesmen Formatif:** Penilaian berkelanjutan selama pembelajaran
- **Asesmen Sumatif:** Penilaian akhir unit/semester
- **Projek Penguatan Profil Pelajar Pancasila (P5):** Pengembangan karakter berbasis proyek

[PRACTICE] Penilaian umum:
- **KKM (Kriteria Ketuntasan Minimal):** Nilai minimum kelulusan (mis: 70)
- **Predikat:** A (90-100), B (80-89), C (70-79), D (<70)
- **Deskripsi narasi:** Deskripsi naratif pencapaian siswa

## PELAPORAN & INTEROPERABILITAS

### Rapor (Report Card)

[PRACTICE] Struktur:
- Nilai per mata pelajaran (grades per subject)
- Rata-rata (average)
- Deskripsi (narrative description)
- Kehadiran (attendance)
- Catatan wali kelas (homeroom teacher notes)
- Keputusan: Naik kelas / Tidak naik / Lulus / Tidak lulus

### EMIS (Education Management Information System)

[REGULATION] Sistem pelaporan Kemenag untuk madrasah:
- Pelaporan tahunan wajib
- Format data spesifik
- [TBD] Memerlukan verifikasi Juknis EMIS tahun berlaku terbaru

### Dapodik (Data Pokok Pendidikan)

[REGULATION] Sistem pelaporan Kemdikbud untuk sekolah:
- Data siswa, guru, fasilitas
- [TBD] Memerlukan verifikasi Juknis Dapodik tahun berlaku terbaru

### RDM (Rapor Digital Madrasah)

[TECHNICAL] Format ekspor Excel dari EMIS:
- Struktur kolom spesifik
- Harus sesuai template dari Kemenag

## WORKFLOW SEKOLAH UMUM

[PRACTICE] Workflow tipikal (memerlukan validasi per sekolah):

### 1. PPDB → Admisi → Penempatan Kelas
1. Pendaftaran (Registration) — Operator PPDB
2. Verifikasi berkas (Document verification) — Panitia PPDB
3. Tes seleksi (Selection test, jika ada) — Panitia
4. Putusan seleksi (Selection decision) — Panitia + Kepala
5. Pengumuman (Announcement) — Publik
6. Daftar ulang (Re-registration + payment) — Calon siswa + Operator
7. Penempatan kelas (Class assignment) — Wakamad Kurikulum/Kesiswaan
8. Pembuatan akun (Account creation) — Operator

### 2. Perencanaan Pembelajaran → Penilaian → Rapor
1. Penyusunan ATP & Modul Ajar — Guru Mapel
2. Review & approval — Wakamad Kurikulum
3. Jadwal mengajar — Wakamad Kurikulum
4. Pembelajaran & presensi — Guru Mapel
5. Penilaian formatif & sumatif — Guru Mapel
6. Input nilai ke sistem — Guru Mapel
7. Validasi nilai — Wali Kelas / Wakamad Kurikulum
8. Cetak rapor — Wali Kelas / TU
9. Pembagian rapor — Wali Kelas

### 3. Keuangan Siswa → Pembayaran → Pelaporan
1. Penetapan tarif — Kepala + Bendahara
2. Tagihan dibuat — Operator Keuangan
3. Pembayaran siswa — Kasir / Bendahara
4. Kwitansi diterbitkan — Kasir
5. Posting ke BKU institusi — Bendahara (manual or auto?)
6. Laporan keuangan — Bendahara + Kepala
7. Audit internal — Tim Audit / Kepala

[TBD] Memerlukan validasi: Apakah NOS auto-post pembayaran siswa ke BKU institusi?

## USAGE BY AGENTS

Agen harus mereferensikan pengetahuan ini ketika:
- Memetakan workflow untuk memverifikasi kesesuaian dengan operasi sekolah
- Memvalidasi konsistensi terminologi
- Memeriksa kepatuhan regulasi
- Menilai praktikalitas workflow

Selalu verifikasi kebaruan klaim regulasi sebelum mengutip.
Selalu bedakan [REGULATION] dari [PRACTICE].
