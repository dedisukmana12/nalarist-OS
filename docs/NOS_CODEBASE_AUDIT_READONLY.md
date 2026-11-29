# Laporan Analisis Read-Only Codebase NOS

**Jenis audit:** analisis statis read-only  
**Ruang lingkup:** source, konfigurasi, routing, view, model, skema backup, script, dan integrasi.  
**Batasan:** tidak ada build, test, migrasi, query mutasi database, restart service, atau perubahan file selama proses audit. Skema database diambil dari `backups/nos_staging_latest.sql.gz`; beban resource adalah potensi berdasarkan kode dan ukuran disk, bukan hasil profiling CPU/RAM.

---

## 1. Ringkasan Aplikasi & Tech Stack

### Tujuan utama

NOS adalah **SaaS school/madrasah management system** yang berkembang dari CBT/e-learning menjadi platform operasional sekolah terpadu. Fungsi utamanya meliputi:

- Manajemen siswa, guru, kelas, mapel, kurikulum, nilai, dan rapor.
- CBT/ujian online, bank soal, penjadwalan, pengawas, token, analisis hasil.
- Presensi gerbang QR, presensi KBM, jurnal kelas, radar pembelajaran.
- Keuangan siswa dan institusi, PPDB, BK, kesiswaan, perpustakaan, sarpras, humas, alumni, SDM, UKS, dan tata usaha.
- Portal orang tua, portal siswa, aplikasi mobile API, PWA orang tua.
- Studio AI guru, AI chat berbasis knowledge base, generator soal/media/dokumen.
- Multi-tenant dengan database dan sesi terpisah per sekolah.

### Arsitektur umum

```text
Browser / Android
       |
       v
Nginx / PHP-FPM
       |
       +-- CodeIgniter 3 legacy dashboard --> MariaDB tenant
       |
       +-- React SPA /app/* ---------------> /api/v1/* --> MariaDB tenant
       |
       +-- /api/* mobile API --------------> MariaDB tenant
       |
       +-- WhatsApp bridge Node.js <--------> WhatsApp Web
       |
       +-- AI providers OpenAI-compatible / local LLM
```

Tenant ditentukan berdasarkan `HTTP_HOST` melalui database master `nos_saas_master`, lalu konstanta `NOS_TENANT_DB` digunakan sebagai database aktif. Sesi file dipisahkan per tenant.

### Stack teknologi

| Area | Teknologi |
|---|---|
| Backend | PHP, CodeIgniter **3.1.13** |
| Database | MariaDB/MySQL melalui `mysqli`, Query Builder CodeIgniter |
| Frontend modern | React **18.3**, TypeScript **5.6**, Vite **5.4**, React Router **6.27** |
| UI modern | Tailwind CSS **4**, TanStack Query/Table, React Hook Form, Zod, Lucide |
| Frontend legacy | PHP view, AdminLTE, jQuery, Bootstrap, DataTables, Select2, Summernote, KaTeX, SweetAlert |
| Autentikasi | Ion Auth, session cookie, bcrypt, CSRF cookie/header |
| Mobile | REST API JSON, HMAC bearer token custom, CORS |
| WhatsApp | Node.js, `@whiskeysockets/baileys`, `pino` |
| AI | cURL ke endpoint OpenAI Chat Completions-compatible |
| Dokumen | ZipArchive, DOMDocument, DOCX/PPTX/XLSX native/custom exporter |
| Gambar/PDF | GD, optional `rsvg-convert`, optional `pdftotext` |
| Web server | Nginx + PHP-FPM menurut dokumentasi proyek; `.htaccess` Apache juga tersedia |
| Session/cache | File-based session per tenant; tidak ada Redis/Memcached aktif |
| Queue/worker | Tidak ada framework queue; menggunakan database outbox, CLI, dan `nohup` |
| Deployment | Tidak ditemukan Dockerfile/docker-compose; build Vite langsung ke `app/` |
| Testing | PHPUnit dideklarasikan di Composer, plus banyak script E2E PHP khusus proyek |

Referensi utama:

- `frontend/package.json`
- `composer.json`
- `application/core/Saas_bootstrap.php`
- `frontend/vite.config.ts`
- `application/config/routes.php`

**Catatan stack:** Composer mendeklarasikan PhpSpreadsheet, PhpWord, Dompdf, dan php-excel-templator, tetapi `vendor/autoload.php` tidak ditemukan dan `composer_autoload` nonaktif. Implementasi aktual banyak memakai exporter native/custom seperti `SimpleXlsxWriter`, `AiDocxExporter`, `AiPptxExporter`, dan `KurikulumDocxExporter`.

**Variabel `.env` yang digunakan, tanpa nilai:** `NOS_SAAS_ENABLED`, `NOS_SAAS_BASE_DOMAIN`, `NOS_OWNER_DOMAIN`, `NOS_DB_HOST`, `NOS_DB_USER`, `NOS_DB_PASS`, `NOS_MASTER_DB`, `NOS_DEFAULT_DB`.

---

## 2. Daftar Role / Jenis Pengguna

| Role | Mekanisme | Hak akses utama |
|---|---|---|
| **SaaS Owner** | Session khusus `nos_saas_owner_id`, terpisah dari Ion Auth | Mengelola tenant, paket, domain, status langganan, provisioning database, MRR, kredit AI terpusat |
| **Administrator** | Group `admin` | Akses penuh menu klasik, user management, database/maintenance, CMS, pengaturan AI, verifikasi kurikulum, keuangan, operasional sekolah |
| **Guru** | Group `guru` | Dashboard guru, presensi, KBM, materi/tugas, CBT, rapor, AI Studio/chat; menu tambahan bergantung jabatan |
| **Kesiswaan** | Group `kesiswaan` | Modul kesiswaan, disiplin, OSIM, prestasi, layanan siswa, proker, laporan |
| **Guru BK** | Group `bk` dan/atau jabatan BK | BK, konseling, prestasi, disiplin; akses data rahasia sesuai kebijakan |
| **Bendahara** | Group `bendahara` | Keuangan siswa, kasir, tagihan, verifikasi pembayaran, tunggakan, rekap; RKAS sesuai konfigurasi menu |
| **Siswa** | Group `siswa` | Jadwal, materi, tugas, CBT, hasil, absensi, catatan, portofolio; tidak boleh memakai AI chat/studio |
| **Orang Tua/Wali** | Group `orangtua` | Portal anak, kehadiran, akademik, ujian/nilai, keuangan, izin, kedisiplinan, NOS Care, pengumuman |
| **Alumni** | Session mandiri `alumni_logged_in` melalui OTP WhatsApp | Direktori alumni, organisasi, reuni/RSVP, forum komunitas; admin/guru dapat mengelola |
| **Calon siswa PPDB** | Nomor peserta + PIN/session sementara | Pendaftaran, unggah berkas, bukti bayar, cek status seleksi |
| **Guest/Publik** | Tanpa login | Landing SaaS, portal profil sekolah, PPDB, portal alumni publik, verifikasi surat, login |

### Pemetaan jabatan guru

`id_jabatan` digunakan untuk membatasi menu sensitif:

1. Kepala Sekolah
2. Wakil Kepala Sekolah
3. Guru BK
4. Wali Kelas
5. Guru Mata Pelajaran
6. Kepala TU

Contoh pembatasan:

- Eksekutif/Radar EWS: Kepsek/Waka.
- Kurikulum dan verifikasi perangkat ajar: Kepsek/Waka/Admin.
- Sarpras/Humas: Kepsek/Waka/Ka TU.
- Keuangan: Bendahara.
- Wali kelas: menu siswa, struktur, catatan, kas kelas, input dan cetak rapor.
- BK rahasia: hanya Admin, Guru BK, dan pimpinan yang diizinkan.

**Perbedaan implementasi:** menu legacy cukup ketat berdasarkan jabatan. Sebagian endpoint modern `/api/v1/*` menggunakan pemeriksaan group yang lebih longgar, misalnya semua group `guru` dapat mengelola Perpustakaan, Sarpras, Humas, atau Kesiswaan. Ini perlu diperketat jika menjadi dasar fitur AI baru.

---

## 3. Struktur Menu & Halaman Frontend

### 3.1 Routing dan shell

Terdapat dua frontend:

1. **React SPA modern** di `/app/*`, disajikan oleh `Appspa`, aset di `/app/assets/*`.
2. **Dashboard klasik CodeIgniter** dengan routing konvensional controller/method.

Route backend eksplisit berisi:

- 62 route `/api/v1/*` untuk SPA.
- 20 route `/api/*` untuk mobile.
- Route `/app` dan `/app/(:any)`.
- Default controller `auth`; fallback 404 juga `auth`.

Referensi:

- `frontend/src/app/App.tsx`
- `frontend/src/app/AppShell.tsx`
- `application/config/routes.php`
- `application/controllers/Appspa.php`

### 3.2 Halaman SPA modern

| Route | Halaman | Fungsi singkat |
|---|---|---|
| `/app/eksekutif` | Dashboard Eksekutif | KPI lintas bidang, Early Warning System siswa, pembuatan/status intervensi |
| `/app/ai-studio` | Studio AI Guru | Tab proyek estafet, generator PPTX, visual SVG, pustaka media, publish ke e-learning |
| `/app/presensi` | Presensi & Radar KBM | Radar kelas aktif, log gerbang, review izin orang tua; tautan scanner dan WA Center |
| `/app/keuangan` | Keuangan Siswa | Verifikasi bukti bayar, daftar tagihan, tunggakan; tautan kasir/master tarif |
| `/app/kurikulum` | Kurikulum & Perangkat | Verifikasi perangkat ajar, bab KURMA/KSP, proker; tautan editor dan ekspor DOCX |
| `/app/master` | Data Master | Siswa, guru, kelas, mapel dengan pencarian dan pagination server-side |
| `/app/cbt` | CBT Command Center | Bank soal, jadwal ujian, token aktif; admin dapat memperbarui token |
| `/app/rapor` | Rapor Merdeka & 8DPL | Nilai akhir, KKTP, projek 8DPL; tautan cetak dan ekspor RDM |
| `/app/bk` | Bimbingan Konseling | Catatan konseling, rekap kedisiplinan, tambah catatan sesuai permission |
| `/app/kesiswaan` | Kesiswaan & Talenta | Prestasi, OSIM, PIP/beasiswa/UKS/mutasi, proker |
| `/app/perpustakaan` | E-Perpustakaan | Katalog fisik/digital/hybrid, peminjaman, pengembalian, denda |
| `/app/sarpras` | Sarana & Prasarana | Inventaris, pemeliharaan/7K, proker |
| `/app/humas` | Humas & Kemitraan | MoU, buku tamu/PPID, komite/aspirasi |
| `/app/users` | Manajemen Akun | Admin-only: buat akun, aktif/nonaktif, reset password, hapus |

Shell modern memiliki sidebar responsif, dark mode, informasi tenant/periode, dan tautan kembali ke dashboard klasik.

### 3.3 Menu dashboard klasik Administrator

| Grup | Menu/submenu dan fungsi |
|---|---|
| **Utama** | **Dashboard** — ringkasan sekolah; **Eksekutif & Radar EWS** — KPI dan risiko siswa |
| **Presensi & KBM** | Scanner Gerbang — QR/barcode; Check-In & Jurnal Kelas — validasi KBM; Radar KBM Live — pemantauan sesi; Izin/Sakit Orang Tua — persetujuan; Rekap Kehadiran & PKKM — laporan; Kartu Pelajar & QR Kelas — cetak/QR; Pengaturan Jam & Aturan — kebijakan presensi; WhatsApp Center — konfigurasi dan outbox |
| **Data Umum** | Tahun Pelajaran — master TP; Mata Pelajaran — master mapel; Jurusan — master jurusan; Siswa — biodata/import/akun; Buku Induk — arsip siswa; Kelas/Rombel — kelas dan wali; Ekstrakurikuler — master ekskul; Guru — biodata/jabatan/akun |
| **Kurikulum & Karya** | Proker Kurikulum; Dokumen KURMA/KSP; Bank CP & Perangkat Ajar; Studio Karya & Riset Guru; Beban Kerja & SK Tugas; Supervisi & MGMP; Asesmen/TKA/Pleno; Laporan & PKKM |
| **Data E-Learning** | Jadwal Pelajaran; Generator Jadwal; Materi; Tugas; Jadwal Materi/Tugas |
| **Data Ujian** | Jenis Ujian; Sesi; Ruang; Atur Ruang/Sesi; Nomor Peserta; Bank Soal; Jadwal Ujian; Alokasi Waktu; Pengawas; Token |
| **Pengumuman** | Pengumuman, komentar, balasan, running text |
| **Kesiswaan & Proyek** | Studio Proyek Siswa; BK & Prestasi; Kedisiplinan & Poin; PPDB/SPMB; Proker Kesiswaan; PMBM/PPDB & MATSAMA; Kedisiplinan/BK/TPPK; OSIM/LDKS/Ekskul; Talenta/Prestasi; PIP/UKS/Mutasi/Alumni; Laporan & PKKM |
| **Sarana & Prasarana** | E-Perpustakaan & Barcode; Proker Sarpras; Inventaris & KIR; Pemeliharaan & 7K; Peminjaman Fasilitas; Pengadaan/Penghapusan; Laporan & PKKM |
| **Humas & Kemitraan** | Proker Humas; Komite/Aspirasi; Kemitraan/MoU; Publikasi; Buku Tamu/PPID; Laporan & PKKM |
| **Operasional sekolah** | Induk Alumni & Komunitas; Tata Usaha & E-Surat; SDM & Presensi GTK; Diagnostik & Remedial; Keuangan Institusi/RKAS; Tahfidz & Karakter; UKS & Kantin Cashless; Akreditasi BAN-PDM; Komunikasi Ortu |
| **Keuangan Siswa** | Loket Kasir; Tagihan; Verifikasi Bayar; Tunggakan; Rekap & Buku Kas; Kas Kelas; Master & Kebijakan |
| **Studio AI Guru & Media** | Dashboard Studio; Proyek Ajar; Generator Slide PPTX; Generator Visual/Gambar; Pustaka Media; Asisten Obrolan Guru; KBA Regulasi; Pengaturan Provider AI |
| **Pelaksanaan** | Hasil E-Learning: Nilai Harian, Kehadiran Harian/Bulanan, Rekap Nilai. Pelaksanaan Ujian: Cetak Administrasi, Status Siswa, Hasil Ujian, Analisis Soal, Rekap Nilai |
| **Penilaian & Rapor** | Rapor Merdeka & 8DPL; Setting Rapor; Export RDM/e-Rapor; Buku Induk & Nilai Rapor; Alumni; Arsip K-2013: KKM/Bobot, KI/KD, Input Nilai |
| **Pengaturan** | Profil Sekolah; Website Profil CMS; Pengaturan AI; KBA; User Management: Administrator, Guru, Siswa, Orang Tua, Alumni; Database & Maintenance: Dbclear dan Backup/Restore |

### 3.4 Menu Guru dan halaman tambahan

Menu Guru pada dasarnya subset menu Administrator, dengan filter berdasarkan jabatan/group. Halaman atau menu khusus yang perlu dicatat:

- `/guruview` — profil guru.
- `/gurukarya` — karya ilmiah/PTK guru.
- `/siswakarya` — portofolio/proyek siswa.
- `/kelascatatan` — catatan guru.
- `/walisiswa`, `/walistruktur`, `/walicatatan` — menu wali kelas.
- `/rapor/rapornilaiguru` — periksa nilai.
- `/rapor/raporprestasi`, `/rapor/raporcatatan`, `/rapor/rapornaik` — input wali kelas.
- `/rapor/raporspiritual`, `/rapor/raporsosial` — input sikap K-2013.
- `/rapor/cetakpts`, `/rapor/cetakakhir`, `/rapor/cetakleger`, `/rapor/dkn` — cetak rapor/ledger/DKN.

### 3.5 Portal Siswa

- `/dashboard` — beranda, jadwal hari ini, ticker, menu cepat.
- `/siswa/jadwalpelajaran` — jadwal pelajaran.
- `/siswa/materi` dan `/siswa/bukamateri` — daftar dan baca materi.
- `/siswa/tugas` dan `/siswa/bukatugas` — daftar, detail, unggah jawaban tugas.
- `/siswa/cbt` dan `/siswa/konfirmasi` — daftar ujian dan konfirmasi token.
- `/siswa/penilaian` — pengerjaan CBT dengan timer, simpan jawaban, log keluar aplikasi.
- `/siswa/hasil` — hasil/nilai ujian.
- `/siswa/kehadiran` — absensi.
- `/siswa/catatan` — catatan guru.
- `/siswakarya`, `/perpustakaan`, `/bk` — proyek, perpustakaan, BK/prestasi.

Bottom navigation mobile siswa: Beranda, Jadwal, Materi, Ujian, Nilai. Mode CBT menyembunyikan menu non-ujian di sisi client.

### 3.6 Portal Orang Tua

- `/orangtua` — beranda dan ringkasan anak.
- `/orangtua/kehadiran` — kehadiran gerbang, riwayat, pengajuan izin/sakit.
- `/orangtua/akademik` — nilai, tugas, materi, jadwal.
- `/orangtua/ujian` — jadwal dan hasil CBT.
- `/orangtua/keuangan` — tagihan, pembayaran, bukti transfer, kwitansi, kas kelas.
- `/orangtua/kedisiplinan` — poin dan catatan disiplin.
- `/orangtua/layanan` — NOS Care AI CS, chat sekolah, blast, FAQ.
- `/orangtua/pengumuman` — pengumuman sekolah.
- `/orangtua/aktivasi` — aktivasi/klaim akun berdasarkan nomor HP.

Portal memiliki PWA manifest dan service worker pass-through, tetapi belum melakukan caching offline.

### 3.7 Halaman publik dan owner

- `/landing` — marketing SaaS dan capture lead.
- `/portal` — website profil sekolah.
- `/portal/read/{slug}` — artikel CMS.
- `/ppdb` — PPDB publik dan portal calon siswa.
- `/alumni` — portal alumni publik/mandiri.
- `/persuratan/verifikasi/...` — verifikasi keaslian surat.
- `/saasowner` — dashboard super-admin SaaS setelah login.

---

## 4. Daftar Fitur & Logika Bisnis Backend/API

### Routing dan controller

Workspace memiliki **96 controller** dan **43 model**. Controller legacy banyak yang diobfuscate, sedangkan controller modern seperti `Api_v1`, `Aistudio`, `Aichat`, `Aiknowledge`, `Bk`, `Kurikulum`, `Presensi`, `Keuangan`, dan modul Wakamad lainnya dapat dibaca langsung.

### Modul utama

| Modul | Fitur dan logika utama |
|---|---|
| **Autentikasi & akun** | Login Ion Auth, remember me, lockout percobaan login, ganti/reset password, aktivasi, group dan role, manajemen akun lintas jenis pengguna |
| **SaaS & tenant** | Resolusi domain ke tenant, status suspended/expired, fitur per paket, kuota siswa, provisioning DB dengan clone skema, domain custom, lead SaaS |
| **Dashboard & EWS** | KPI siswa/guru/kehadiran/nilai/BK/keuangan, skor risiko siswa, rencana intervensi dan status tindak lanjut |
| **Master data** | CRUD/import siswa, guru, kelas, mapel, jurusan, ekskul, tahun/semester; promosi kelas, generate alumni, buku induk |
| **Presensi** | Scan QR/barcode gerbang, status terlambat, izin orang tua, cutoff alfa, kartu pelajar, QR kelas, check-in KBM, jurnal, radar live, rekap |
| **E-learning** | Jadwal pelajaran dan generator otomatis, materi/tugas, jadwal publikasi, unggah file siswa, log baca, nilai harian, rekap kehadiran/nilai |
| **CBT** | Lima jenis soal, editor KaTeX, import/export, bank soal, jadwal, ruang/sesi, nomor peserta, pengawas, token, timer, jawaban, koreksi esai, analisis butir/Pearson, rekap |
| **Kurikulum** | KURMA/KSP, discovery, bab narasi, CP bank, struktur JP, kokurikuler, kalender, evaluasi, proker, beban kerja, supervisi/MGMP, asesmen/pleno, rollover, ekspor DOCX |
| **Rapor** | Rapor Merdeka, TP/KKTP, P5/8DPL, nilai akhir, cetak intrakurikuler/P5, K-2013, KKM/KIKD, sikap, prestasi, catatan, kenaikan, ledger, ekspor RDM Excel |
| **Keuangan siswa** | Master item/tarif/keringanan/metode, generate tagihan massal, kasir, deposit, pembayaran orang tua, bukti transfer, verifikasi, void, kwitansi, tunggakan, blast, rekap/CSV, kas kelas |
| **Keuangan institusi** | RKAS, BKU, approval transaksi, payroll bulanan, slip gaji, cetak BKU |
| **BK & disiplin** | Konseling rahasia, jenis layanan, urgensi/status kasus, prestasi, poin pelanggaran, ambang SP1–SP3, tindak lanjut, audit append-only |
| **Kesiswaan** | Proker, MATSAMA, TPPK, OSIM, jurnal ekskul, prestasi, PIP/beasiswa/UKS/mutasi, laporan dan cetak |
| **Perpustakaan** | Katalog buku fisik/digital/hybrid, barcode, stok, sirkulasi, denda, pengembalian, notifikasi WA, integrasi karya guru/siswa |
| **Sarpras** | Inventaris/KIR, pemeliharaan/7K, peminjaman fasilitas, pengadaan/penghapusan, proker, laporan |
| **Humas** | MoU/kemitraan, komite/aspirasi, publikasi, buku tamu/PPID, proker, laporan |
| **Alumni** | OTP WhatsApp, direktori, organisasi/pengurus, reuni/RSVP, forum/komentar/suka |
| **Komunikasi** | NOS Care AI CS, chat dua arah sekolah-orang tua, blast/read tracking, FAQ |
| **PPDB** | Gelombang/jalur, pendaftaran publik, nomor peserta/PIN, unggah berkas, bukti bayar, verifikasi, seleksi, matrikulasi ke master siswa |
| **Operasional lain** | E-Surat dan disposisi, SDM GTK, diagnostik/remedial, tahfidz, UKS, kantin cashless, akreditasi, pengumuman |
| **CMS & publikasi** | Website profil, section, artikel, SEO, AI copilot narasi, sitemap |
| **AI** | Chat RAG/KBA, skills, attachment extraction, generator soal, Studio AI estafet, PPTX/DOCX/SVG, inject bank soal, publish media |
| **Sistem** | Installer/update, database compare, backup/restore, truncate/optimize, log aktivitas, mobile API |

### Alur kerja penting

**Upload file**

- Mayoritas upload disimpan lokal di `uploads/...`, misalnya kurikulum, keuangan, PPDB, bank soal, profil, dan AI Studio.
- Validasi dilakukan melalui CI Upload atau pemeriksaan manual ekstensi/ukuran.
- Contoh batas: bukti pembayaran 3 MB, berkas PPDB 4 MB, perangkat ajar 10 MB, lampiran AI chat 10 MB.
- Folder tenant dibuat oleh bootstrap, tetapi sebagian besar controller masih menulis ke `uploads/` root; isolasi file antar-tenant belum terhubung penuh.

**Pembayaran**

- Orang tua memilih tagihan/item, metode, nominal, lalu mengunggah bukti.
- Transaksi masuk `menunggu_verifikasi`.
- Admin/Bendahara memverifikasi; transaksi berubah `sah` atau `ditolak`.
- Sistem membuat/mengirim notifikasi ke thread orang tua dan menyediakan kwitansi digital.
- Belum ditemukan integrasi payment gateway nyata; tipe `gateway` hanya tersedia sebagai opsi data.

**Notifikasi WhatsApp**

- Pesan dimasukkan ke `wa_outbox`.
- Worker memproses pesan jatuh tempo, maksimal percobaan, retry, dan status pengiriman.
- Dapat dipicu manual, melalui CLI `presensi cron_wa`, atau `nohup` dari request.

**Ekspor**

- DOCX untuk modul, LKPD, KURMA/KSP, surat, dan jawaban AI.
- PPTX native OpenXML untuk slide.
- XLSX/CSV untuk RDM, keuangan, dan data tertentu.
- ZIP untuk paket supervisi AI.
- Sebagian besar laporan lain menggunakan halaman print/PDF browser, bukan generator PDF server-side.

**Provisioning tenant**

- Membuat database `nos_t_<kode>`.
- Meng-clone tabel dari database template.
- Menyalin referensi inti dan membuat admin awal.
- Mendaftarkan tenant/domain/paket serta folder upload.

**Background job**

- Tidak ada Redis queue, RabbitMQ, BullMQ, atau worker framework.
- WhatsApp memakai DB outbox dan proses PHP/Node background.
- AI, ekspor dokumen, generator jadwal, backup, dan pembuatan laporan masih sinkron dalam request.

---

## 5. Integrasi Eksternal & Layanan AI

| Integrasi | Status | Keterangan |
|---|---|---|
| **MantaHost AI** | Terkonfigurasi sebagai default | Endpoint OpenAI-compatible untuk chat/generator |
| **OpenAI** | Didukung sebagai preset | Chat Completions-compatible |
| **Google Gemini** | Didukung sebagai preset | Melalui endpoint OpenAI-compatible |
| **OpenRouter** | Didukung | Multi-model |
| **Groq** | Didukung | Inferensi cepat |
| **DeepSeek** | Didukung | Chat/reasoner |
| **Custom/local LLM** | Didukung | Ollama, LM Studio, vLLM, atau endpoint kustom |
| **Managed AI/BYOK** | Sudah ada | Konfigurasi terpusat di master DB atau API key tenant; ada kuota bulanan dan log penggunaan |
| **WhatsApp self-hosted** | Sudah ada | Node.js Baileys, default `127.0.0.1:3105`, sesi auth per tenant |
| **WhatsApp cloud API** | Didukung secara konfigurasi | Fonnte, Wablas, WooWA, dan custom HTTP |
| **Firebase Cloud Messaging** | Parsial | Endpoint registrasi device token tersedia, tetapi pengirim push notification tidak ditemukan |
| **Email/SMTP** | Tidak ditemukan sebagai integrasi aktif | Ion Auth memiliki template email, tetapi `use_ci_email` nonaktif |
| **Payment gateway** | Belum ditemukan | Pembayaran masih manual melalui bukti transfer/QRIS/e-wallet |
| **Google Drive** | Hanya tautan | File/cover/lampiran dapat menyimpan URL Drive; tidak ada Drive API |
| **QR Code service** | Eksternal | `api.qrserver.com` digunakan untuk QR verifikasi surat |
| **Cloud storage/S3** | Tidak ditemukan | File disimpan di disk lokal |
| **FFmpeg/video processing** | Tidak ditemukan | Ada player media dan enum `video_storyboard`, tetapi tidak ada pipeline video/FFmpeg/TTS |

Referensi:

- `application/libraries/MantaAiClient.php`
- `application/libraries/Saas_ai_service.php`
- `application/libraries/WhatsappGateway.php`
- `wa_bridge/server.js`
- `application/controllers/Aistudio.php`
- `application/controllers/Aichat.php`
- `application/controllers/Aiknowledge.php`

### Kondisi fitur AI

- **AI Chat** memiliki session, riwayat, skill, scope Dinas/Kemenag, konteks sekolah, dan RAG/KBA.
- RAG menggunakan **MariaDB FULLTEXT + token/regulasi + chunking**, belum menggunakan embedding atau vector database.
- Lampiran DOCX/XLSX/PPTX/PDF/CSV/TXT/MD/JSON/YAML dapat diekstrak; PDF scan tidak memiliki OCR.
- **Generator gambar saat ini bukan image model**: endpoint membuat template SVG statis berdasarkan deskripsi.
- **Studio AI** memiliki alur CP → TP/ATP → Prota/Promes → Modul → LKPD → Kisi-kisi → CBT.
- Generator soal mendukung batch, lima jenis soal, media SVG, dan penyimpanan langsung ke `cbt_soal`.

---

## 6. Ringkasan Struktur Database

### Arsitektur

- **Master DB:** `nos_saas_master`, berisi SaaS Owner, paket, tenant, domain, lead, konfigurasi AI, dan penggunaan AI.
- **Tenant DB:** satu database per sekolah, biasanya `nos_t_<kode>`; default/pilot menggunakan `nos_staging`.
- Backup tenant yang dianalisis memiliki **192 tabel**.
- Ada tabel tambahan yang dibuat saat runtime oleh model/migration, misalnya `ai_studio_proyek`, `ai_studio_media`, dan `bk_audit_log`.

### Kelompok tabel utama

| Domain | Tabel penting |
|---|---|
| Identitas | `users`, `groups`, `users_groups`, `users_profile`, `login_attempts`, `setting`, `parent_siswa` |
| Master akademik | `master_tp`, `master_smt`, `master_siswa`, `master_guru`, `jabatan_guru`, `master_kelas`, `kelas_siswa`, `master_mapel`, `master_jurusan`, `master_ekstra`, `buku_induk` |
| KBM/e-learning | `kelas_jadwal_kbm`, `kelas_jadwal_mapel`, `kelas_materi`, `kelas_jadwal_materi`, `kelas_catatan_*`, `kelas_struktur`, `kelas_ekstra`, `jadwal_*` |
| Presensi | `presensi_gerbang`, `presensi_izin_ortu`, `presensi_kbm_jurnal`, `presensi_kbm_siswa`, `presensi_token_kelas`, `presensi_config` |
| CBT | `cbt_bank_soal`, `cbt_soal`, `cbt_soal_siswa`, `cbt_jadwal`, `cbt_jenis`, `cbt_ruang`, `cbt_sesi`, `cbt_sesi_siswa`, `cbt_nomor_peserta`, `cbt_pengawas`, `cbt_token`, `cbt_nilai`, `cbt_rekap*`, `log_ujian` |
| Kurikulum | `kurikulum_dokumen`, `kurikulum_bab_narasi`, `kurikulum_cp_bank`, `kurikulum_perangkat_ajar`, `kurikulum_struktur_jp`, `kurikulum_kokurikuler`, `kurikulum_kalender`, `kurikulum_supervisi`, `kurikulum_mgmp_log`, `kurikulum_pleno`, `kurikulum_proker` |
| Rapor | `rapor_nilai_*`, `rapor_kkm`, `rapor_kikd`, `rapor_data_*`, `rapor_catatan_wali`, `rapor_prestasi`, `rapor_naik`, `rm_tp`, `rm_nilai_tp`, `rm_nilai_akhir`, `rm_p5_projek`, `rm_p5_nilai` |
| Keuangan | `keu_pos_item`, `keu_pos_tarif_kelas`, `keu_tagihan`, `keu_transaksi`, `keu_metode_bayar`, `keu_keringanan`, `keu_saldo_deposit`, `keu_kas_kelas_mutasi`, `keu_rkas_anggaran`, `keu_bku_transaksi`, `keu_payroll_slip` |
| BK/kesiswaan | `bk_konseling`, `bk_prestasi_siswa`, `disiplin_*`, `kesiswaan_*`, `ews_tindak_lanjut`, `ib_diagnostik`, `ib_remedial_pengayaan` |
| Perpustakaan | `perpustakaan_buku`, `perpustakaan_sirkulasi`, `guru_karya_ilmiah`, `siswa_proyek_portofolio` |
| Sarpras/Humas | `sarpras_*`, `humas_*` |
| Alumni | `alumni_profil`, `alumni_otp`, `alumni_organisasi`, `alumni_pengurus`, `alumni_reuni`, `alumni_reuni_rsvp`, `alumni_forum_post`, `alumni_forum_komentar` |
| Komunikasi | `parent_threads`, `parent_messages`, `parent_blasts`, `parent_blast_reads`, `parent_cs_faq`, `wa_config`, `wa_outbox` |
| AI | `ai_chat_sessions`, `ai_chat_messages`, `ai_knowledge_docs`, `ai_knowledge_chunks`, `ai_skills`, `ai_studio_proyek`, `ai_studio_media` |
| CMS | `web_profile_config`, `web_sections`, `web_section_items`, `web_posts` |
| Operasional | `ppdb_*`, `tu_*`, `sdm_*`, `thf_*`, `uks_*`, `pos_kantin_*`, `akr_*`, `fcm_device_tokens`, `log` |

### Relasi penting

- `users` ↔ `users_groups` ↔ `groups`.
- `master_guru.id_user` → akun pengguna.
- `master_siswa.username` → akun siswa.
- `parent_siswa.user_id` → orang tua; `parent_siswa.id_siswa` → siswa.
- `jabatan_guru` menghubungkan guru, jabatan, kelas/mapel, TP, dan semester.
- `kelas_siswa` menghubungkan siswa ke kelas per periode.
- `cbt_bank_soal` → `cbt_soal`; `cbt_jadwal` → bank/jenis ujian; jadwal/ruang/sesi → peserta, jawaban, nilai, dan log.
- `keu_tagihan` → siswa/item/periode; `keu_transaksi` → tagihan/metode/pembayar/bukti/verifikator.
- `bk_konseling` → siswa/guru BK; `bk_audit_log` mencatat metadata perubahan tanpa isi konseling.
- `perpustakaan_sirkulasi` → buku dan siswa.
- `kurikulum_perangkat_ajar` → guru/mapel/periode.
- Master SaaS: `saas_domains.tenant_id` → `saas_tenants.id`; `saas_tenants.package_id` → `saas_packages.id`.

**Pengelolaan skema:** hanya satu migration CI3 ditemukan untuk BK audit. Banyak tabel lainnya dibuat melalui `CREATE TABLE IF NOT EXISTS` di constructor model/controller. Ini menambah ketergantungan pada hak DDL aplikasi dan membuat versi skema kurang terpusralisasi.

---

## 7. Gambaran Beban Resource Saat Ini

### Ukuran disk yang teramati

| Lokasi | Ukuran |
|---|---:|
| `backups/` | 5,8 MB |
| `uploads/` | 5,4 MB |
| `application/logs/` | 360 KB |
| `wa_bridge/auth_info/` | 8 KB |
| `uploads/bank_soal/` | 3,7 MB |
| `uploads/settings/` | 1,2 MB |

Berdasarkan data yang ada, **belum ada indikasi beban disk besar**. Namun ini bukan profiling server produksi dan belum mencakup pertumbuhan per tenant.

### Potensi beban CPU/RAM/Disk

| Fitur/process | Potensi beban |
|---|---|
| **AI chat/generator** | Sinkron, cURL timeout hingga 120–300 detik pada chat dan hingga 600 detik pada generator; menahan PHP-FPM worker |
| **Generator soal AI** | Banyak batch request, parsing JSON, DOM, ZipArchive, dan optional `rsvg-convert` |
| **Ekstraksi lampiran** | DOCX/XLSX/PPTX/PDF dibaca ke memori sebelum dipotong 24.000 karakter; file maksimum 10 MB |
| **Ekspor dokumen** | Pembuatan ZIP/XML DOCX/PPTX dan file temporer; CPU dan disk meningkat pada dokumen besar |
| **Generator jadwal** | Algoritma CSP dengan pencarian slot hari/jam, matriks okupansi kelas/guru, sorting, dan beberapa pass kompaksi |
| **Backup/restore** | Dump seluruh database, kompresi ZIP, arsip upload, optimasi/truncate; CPU, RAM, dan disk tinggi |
| **Import/ekspor massal** | Excel/CSV, foto, dan operasi bulk dapat memakan waktu request lama |
| **Laporan/rekap CBT** | Banyak join/agregasi dan koreksi nilai; dapat berat pada skala kelas/sekolah besar |
| **WhatsApp worker** | Sampai 8 batch × 3 pesan dengan sleep dan request jaringan; bridge menyimpan socket per tenant di memori |
| **Bootstrap per request** | Koneksi master DB, resolusi tenant, pemeriksaan/pembuatan folder sesi/upload, dan pengecekan database di `index.php` |
| **Runtime DDL/seeding** | Constructor model menjalankan pemeriksaan tabel dan seed knowledge, menambah query pada request pertama |

### Temuan penting untuk pengembangan AI selanjutnya

1. **Kontrak respons AI tidak konsisten.**  
   `MantaAiClient::executeChat()` mengembalikan `reply`, tetapi sebagian caller membaca `content`; `Webprofile` bahkan memanggil method `chatCompletion()` yang tidak ada. Akibatnya fitur tersebut dapat jatuh ke fallback lokal meskipun API berhasil.

2. **Metering kredit AI berpotensi tidak terhitung.**  
   `chat()` menghitung kredit hanya jika respons memiliki `ok`, sedangkan respons sukses `executeChat()` tidak menyertakan flag tersebut.

3. **Generator visual belum memakai AI image model.**  
   Fitur bernama generator gambar membuat template SVG statis, bukan ilustrasi hasil model generatif.

4. **Isolasi upload antar-tenant belum lengkap.**  
   Folder `uploads/tenants/<kode>` dibuat, tetapi sebagian besar alur upload masih memakai path root bersama.

5. **API mobile lama perlu diaudit ulang.**  
   Banyak endpoint menerima `id_siswa`, `id_guru`, atau `user_id` langsung; helper token tidak diterapkan konsisten, expiry token tidak diperiksa, dan CORS menggunakan `*`.

6. **Rahasia AI tersimpan plaintext di file konfigurasi.**  
   File `ai_config.php` memang di-ignore Git, tetapi API key tersimpan langsung di file. Sebaiknya dipindahkan ke secret store dan dirotasi.

7. **Belum ada queue untuk pekerjaan berat.**  
   Generator AI, dokumen, jadwal, backup, dan laporan sebaiknya dipindahkan ke job queue agar tidak menggerus PHP-FPM worker.

8. **Bridge WhatsApp lokal perlu pengamanan tambahan.**  
   Header secret dikirim oleh PHP, tetapi server bridge tidak memvalidasinya; mode cloud API juga menonaktifkan verifikasi TLS peer.

9. **Legacy controller terobfuscate.**  
   Ini mempersulit audit dan refactor. Pengembangan sebaiknya tetap memakai pola Strangler Fig melalui `Api_v1`/controller bersih, bukan mengedit controller legacy.

### Rekomendasi prioritas untuk konsultan/AI berikutnya

- Normalisasi kontrak AI dan perbaiki metering kuota.
- Tambahkan job queue dan status job untuk generator AI/dokumen.
- Pisahkan object storage atau minimal path upload per tenant.
- Implementasikan embedding/vector search jika RAG perlu ditingkatkan.
- Ketatkan authorization berbasis tenant, group, dan jabatan.
- Audit keamanan API mobile dan bridge WhatsApp.
- Sentralisasi migration/schema management.
- Tambahkan observabilitas: latency, token usage, biaya AI, error rate, queue depth, dan resource usage.
