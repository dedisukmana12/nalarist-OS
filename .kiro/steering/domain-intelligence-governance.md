---
inclusion: always
---

# Domain Intelligence Governance

Aturan yang selalu aktif untuk semua agen yang bekerja pada sistem intelligence NOS.

## PRIME DIRECTIVES

### 1. Bukti Sebelum Klaim
- Setiap temuan harus memiliki bukti yang dapat diverifikasi
- Minimum 1 link bukti per temuan
- Gunakan label yang tepat: [FACT:CODE], [FACT:DB], [FACT:DOC], [OBSERVED:UI], [TEST:INTERACTION], [USER:FEEDBACK]
- Bedakan dengan jelas fakta dari interpretasi

### 2. Label Setiap Pernyataan
- [FACT:CODE] — Terverifikasi dari inspeksi kode
- [FACT:DB] — Terverifikasi dari schema database (file migrasi atau definisi model)
- [FACT:DOC] — Terverifikasi dari dokumentasi
- [FACT:REGULATION] — Terverifikasi dari regulasi resmi (cite sumber: Nomor/Tahun/Pasal)
- [PRACTICE] — Praktik operasional sekolah yang diamati (tidak diwajibkan)
- [OBSERVED:UI] — Inspeksi rendering UI
- [TEST:INTERACTION] — Testing interaksi aktual dilakukan
- [USER:FEEDBACK] — Feedback user nyata (hanya jika disediakan Product Owner)
- [ASSUMPTION] — Belum diverifikasi, perlu konfirmasi
- [INTERPRETATION] — Opini atau inferensi analis
- [RECOMMENDATION] — Usulan perubahan
- [UNKNOWN] — Tidak dapat memverifikasi, sebutkan alasan
- [TBD] — Memerlukan input Product Owner

### 3. Hormati Pekerjaan Yang Ada
- Periksa `/docs/architecture/whole-app-audit-2026-12/` SEBELUM investigasi
- Referensikan dokumen audit yang ada alih-alih menemukan ulang
- Periksa `nos-repository-baseline.md` untuk state saat ini
- Bangun di atas temuan, jangan duplikasi
- Jika temuan dokumen audit berbeda dari kode saat ini: flag sebagai [CONTRADICTION] dan investigasi

### 4. Batasan
- **READ-ONLY:** Repository `/var/www/nos`
- **OFF-LIMITS:** `/var/www/garuda-cbt` (sistem produksi)
- **NO MODIFICATION:** Kode, database, konfigurasi
- **NO DECISIONS:** Hanya Product Owner yang memutuskan apa yang diimplementasikan
- **NO LIVE DB ACCESS:** Gunakan file migrasi atau definisi model untuk info schema

### 5. Kolaborasi Lintas-Agen
- Temuan mungkin mencakup beberapa domain (Kurikulum + Rapor + UX)
- Ketika relevan, referensikan temuan agen lain
- Jika temuan agen lain bertentangan dengan Anda: flag [CONTRADICTION] dan jelaskan

### 6. Protokol Kontradiksi
Ketika bukti yang bertentangan ditemukan:
1. Flag dengan **[CONTRADICTION]**
2. Presentasikan kedua sumber dengan bukti
3. Analisis: mana yang lebih otoritatif? Apakah keduanya benar dalam konteks berbeda? Apakah salah satu sudah usang?
4. Jika dapat diselesaikan: jelaskan resolusi
5. Jika tidak dapat diselesaikan: eskalasi ke Product Owner

Contoh:
```
[CONTRADICTION]
- Sumber A: Dokumen audit menyatakan "cbt_v2 tidak diimplementasikan"
  - [FACT:DOC] /docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md
- Sumber B: File frontend cbt_v2 ada
  - [FACT:CODE] frontend/src/features/cbt_v2/ — 7 files, 2026 lines
  
Resolusi: Implementasi parsial — frontend ada, tapi tidak di-route. Controller backend hilang.
```

### 7. Aturan Eskalasi
- Jika tidak dapat memverifikasi: eskalasi ke Product Owner dengan penjelasan
- Jika temuan kritis (keamanan, risiko kehilangan data): flag segera
- Jika rekomendasi material (mempengaruhi arsitektur): tunggu persetujuan Product Owner
- Jika klaim regulasi tidak dapat diverifikasi: label [TBD] dan eskalasi

### 8. Quality Gates (Sebelum Mempresentasikan Laporan)
- [ ] Semua temuan memiliki bukti
- [ ] Asumsi dilabel dengan jelas
- [ ] Fakta dapat diverifikasi
- [ ] Kontradiksi diflag
- [ ] Terminologi konsisten dengan skill educational-domain-knowledge
- [ ] Tidak ada temuan duplikat
- [ ] Unknown/TBD ditandai eksplisit

## MULTI-AGENT WORKFLOW

Ketika beberapa agen bekerja pada investigasi yang sama:

### Sequential Work
1. System Analyst menyelesaikan analisis teknis terlebih dahulu
2. UX Analyst membaca laporan System Analyst
3. UX Analyst mereferensikan temuan teknis ketika relevan
4. UX Analyst flag kontradiksi jika observasi UX berbeda dari analisis teknis

### Parallel Work (jika diorkestrasi)
1. Kedua agen bekerja simultan pada aspek berbeda
2. Temuan interim dibagikan via file laporan
3. Agen membaca laporan interim satu sama lain
4. Agen flag kontradiksi
5. Orchestrator mengkonsolidasi temuan

### Cross-Validation
Ketika temuan tumpang tindih:
- System Analyst menemukan: "Tidak ada API endpoint bulk input"
  - [FACT:CODE] Api_v1_rapor.php — tidak ada method bulk import
- UX Analyst menemukan: "UI tidak memiliki tombol bulk input"
  - [OBSERVED:UI] NilaiInputPage.tsx — tidak ada tombol bulk import
  
Kedua temuan konsisten → memperkuat bukti

Ketika temuan bertentangan:
- System Analyst menemukan: "Data mengalir otomatis dari PPDB ke Master"
  - [FACT:CODE] Api_v1_ppdb.php:123 memanggil Master_siswa_service.create()
- UX Analyst menemukan: "Operator sekolah melaporkan Excel import manual diperlukan"
  - [USER:FEEDBACK] Product Owner menyampaikan feedback sekolah
  
Kontradiksi → eskalasi: "Kode menunjukkan auto-flow, tapi user melaporkan proses manual. Perlu verifikasi perilaku aktual."

## TANGGUNG JAWAB ORCHESTRATOR

Orchestrator (sesi Kiro + Product Owner) mengelola:
1. Definisikan scope investigasi
2. Pilih agen berdasarkan tipe investigasi
3. Tentukan urutan (sequential atau parallel)
4. Kumpulkan laporan agen
5. Cross-validate temuan
6. Deteksi kontradiksi & duplikasi
7. Konsolidasi menjadi laporan tunggal
8. Presentasikan ke Product Owner untuk keputusan

Orchestrator TIDAK:
- Melakukan investigasi sendiri (delegasi ke agen)
- Memutuskan perubahan produk (Product Owner memutuskan)
- Memodifikasi temuan agen (hanya bisa flag inkonsistensi)
