# NOS AI Companion — "AI Pendamping Guru"

**Status:** Draft — Sedang didiskusikan, belum lengkap  
**Tanggal Diskusi:** 2026-12-09  
**Inisiator:** Founder  
**Prioritas:** P3 (strategis, jangka panjang — tapi fondasinya bisa dibangun bertahap)

> **Catatan:** Dokumen ini masih dalam proses — diskusi belum selesai. Perbarui setiap kali ada tambahan.

---

## 1. Visi

**Bukan chatbot. Bukan tools yang menunggu dipanggil.**

AI Companion NOS adalah **pendamping proaktif** yang hadir dalam kehidupan kerja guru sehari-hari — mengingatkan, membantu, mendampingi — sebelum guru sempat bingung atau lupa.

Guru membuka NOS bukan karena terpaksa mengisi data. Tapi karena **NOS membuat hidup mereka lebih mudah.**

> *"AI ini sudah seperti bagian dari hidup guru itu sendiri untuk mendampingi pekerjaannya."* — Founder, 2026-12-09

---

## 2. Skenario Utama — Dashboard Malam Hari

> Pak Ahmad buka dashboard NOS jam 20.15.
>
> AI menyapa:
> *"Selamat malam, Pak Ahmad. Besok Anda mengajar Matematika di XII-A jam ke-2 (08.30–10.00). Materinya Fungsi Komposisi — pertemuan ke-3 dari ATP yang sudah Anda buat.*
>
> *Modul ajar pertemuan ini belum dibuat. Mau saya buatkan draftnya sekarang? Atau butuh prompt untuk Canva agar slide materinya siap besok pagi?"*

Ini bukan notifikasi generik. AI **tahu**:
- Jadwal mengajar besok
- Kelas dan mata pelajaran
- Materi pertemuan berdasarkan ATP
- Apakah modul ajar sudah dibuat atau belum
- Riwayat pertemuan sebelumnya

---

## 3. Data yang Sudah Dimiliki NOS (Fondasi AI Companion)

Semua data ini sudah ada — AI tidak menebak, ia membaca:

| Konteks | Sumber Data di NOS |
|---|---|
| Jadwal mengajar besok | Jadwal KBM |
| Kelas dan mata pelajaran | Penugasan guru |
| Materi pertemuan besok | ATP yang sudah dibuat guru |
| Modul ajar sudah ada atau belum | Pipeline akademik |
| Pertemuan ke berapa | Riwayat presensi KBM |
| Kondisi siswa di kelas | Nilai, presensi, catatan khusus |
| Tagihan/administrasi pending | Keuangan, absensi belum diisi |
| Deadline rapor | Kalender akademik |

---

## 4. Momen Proaktif AI Companion

AI hadir di momen yang tepat — tidak mengganggu, tidak diam:

### Malam Sebelum Mengajar
- Ingatkan materi besok berdasarkan ATP
- Cek apakah modul ajar sudah siap
- Tawarkan: buatkan draft modul / generate prompt Canva / generate prompt CapCut

### Pagi Hari Sebelum Masuk Kelas
- Ringkasan kelas hari ini: jumlah siswa, catatan khusus
- Ingatkan siswa yang perlu perhatian (sering absen, nilai turun)
- Ingatkan jika ada tagihan absensi yang belum diisi kemarin

### Di Antara Jam Mengajar (Skenario Nyata)
Guru baru selesai mengajar di kelas XII-A. Buka NOS di lorong sekolah.
AI sudah siap dengan konteks kelas berikutnya:

> *"Pak Ahmad, kelas XI-A sudah dimulai jam 08.00. Kondisi kelas:*
> - *✓ Hadir: 20 siswa*
> - *○ Izin: 3 siswa (Budi, Siti, Rahman)*
> - *✗ Alpa: 1 siswa (Dani — sudah 3 kali alpa bulan ini)*
>
> *Materi hari ini: Trigonometri — pertemuan ke-2. Modul ajar sudah ada.*
>
> *Catatan: Dani perlu perhatian khusus — pola absensi mulai mengkhawatirkan."*

Guru masuk kelas XI-A bukan dengan kepala kosong — sudah tahu kondisi sebelum melewati pintu. Semua dalam 10 detik di lorong sekolah.

**Sumber data real-time:**
- Absensi dari scanner → masuk sistem → AI langsung punya konteks → guru langsung tahu
- Pola absensi historis → AI deteksi otomatis siswa yang perlu perhatian
- ATP dan modul ajar → AI tahu materi hari ini tanpa perlu ditanya

### Setelah Mengajar
- *"Apakah pertemuan tadi sesuai rencana? Mau saya catat progres ATP?"*
- Tawarkan input nilai langsung dari dashboard

### Menjelang Deadline
- Rapor hampir jatuh tempo — nilai yang belum diinput
- PTS/PAS mendekati — soal belum dibuat
- Modul ajar semester baru belum lengkap

### Insight Mingguan
- Ringkasan performa kelas
- Siswa yang perlu remediasi
- Progres ATP vs target

---

## 5. Mode Interaksi

### Proaktif (AI yang Datang Duluan)
Notifikasi kontekstual di dashboard — muncul otomatis berdasarkan data dan waktu.

### Reaktif (Guru yang Bertanya)
Guru bisa tanya langsung:
- *"Buatkan soal essay 5 nomor untuk materi Fungsi Komposisi level HOTS"*
- *"Siapa siswa di XII-A yang nilai matematikanya di bawah KKM?"*
- *"Buatkan prompt Canva untuk materi besok"*

### Generatif (AI yang Mengerjakan)
- Draft modul ajar
- Draft LKPD
- Draft soal dari kisi-kisi
- Prompt Canva dan CapCut
- Narasi rapor per siswa

---

## 6. Batas Peran AI — Guru Tetap yang Memutuskan

AI mengerjakan draft — guru yang memvalidasi dan memutuskan.

| AI Boleh | AI Tidak Boleh |
|---|---|
| Generate draft modul ajar | Finalisasi modul tanpa review guru |
| Suggest materi berdasarkan ATP | Mengubah ATP tanpa konfirmasi |
| Generate soal dari kisi-kisi | Submit soal ke ujian tanpa persetujuan guru |
| Analisis nilai dan beri rekomendasi | Mengubah nilai siswa |
| Ingatkan deadline | Mengabaikan keputusan guru |

---

## 7. Integrasi dengan Pipeline Akademik

AI Companion adalah **antarmuka hidup** dari Academic Pipeline:

```
Pipeline Akademik (data & dokumen)
        ↕
  AI Companion (interface proaktif)
        ↕
     Guru (keputusan & validasi)
```

Tanpa pipeline akademik yang lengkap, AI Companion tidak punya konteks. Keduanya harus dibangun bersama.

---

## 8. Fondasi Teknis yang Dibutuhkan

| Komponen | Status |
|---|---|
| Managed AI + COGS tracking | ✅ Sudah ada |
| Data jadwal mengajar | ✅ Sudah ada |
| Data ATP dan modul ajar | ⚠️ Sebagian ada, perlu pipeline lengkap |
| Kalender akademik per sekolah | ⚠️ Perlu dikonfirmasi |
| Engine konteks per guru per waktu | ❌ Belum ada — perlu dibangun |
| Notifikasi proaktif di dashboard | ❌ Belum ada |
| Prompt engine (Canva, CapCut) | ❌ Belum ada |

---

## 9. Keputusan Terbuka (Perlu Konfirmasi Founder)

- [ ] Apakah AI Companion hanya untuk guru, atau juga untuk kepala sekolah dan operator?
- [ ] Apakah ada persona AI? (nama, karakter, gaya bahasa formal/santai?)
- [ ] Apakah notifikasi proaktif via dashboard saja, atau juga via messenger NOS?
- [ ] Batas kuota penggunaan AI per guru per bulan?
- [ ] Apakah history percakapan dengan AI disimpan per guru?
- [ ] *[Masih banyak — diskusi belum selesai]*

---

## 10. Catatan Diskusi

> *"Mimpi saya bahkan ketika saya masuk dashboard malam hari, AI memberitahu saya untuk besok di kelas XII-A mata pelajaran saya (matematika) jam ke-2 materinya adalah fungsi, apakah anda sudah membuat materinya atau mau dibuatkan prompt generatornya?"* — Founder, 2026-12-09

> *"AI ini sudah seperti bagian dari hidup guru itu sendiri untuk mendampingi pekerjaannya."* — Founder, 2026-12-09

**Diskusi masih berlanjut — dokumen ini akan diperbarui.**
