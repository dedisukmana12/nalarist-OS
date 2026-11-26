# 🎓 DOKUMENTASI TEKNIS & PANDUAN: INDUK ALUMNI & KOMUNITAS

> **Platform:** NOS (Nalarist Operating System) Madrasah Management Ecosystem  
> **Modul:** Induk Alumni & Komunitas Silaturahmi Lintas Generasi  
> **Route URL:** `/alumni`  
> **Status:** Production Ready (Audit Web Views: 56/56 Lulus, Mobile REST API: 16/16 Lulus)  
> **Arsitektur:** CodeIgniter 3, Multi-Tenant Database, WhatsApp Gateway OTP, Responsive Social Feed  

---

## 🌟 1. Latar Belakang & Terobosan Fitur

Sebagian besar sistem informasi madrasah/sekolah hanya memperlakukan data alumni sebagai "buku mutasi keluar" atau kuesioner *tracer study* yang sepi peminat. Khususnya untuk alumni generasi lama (>10 tahun lalu):
- Mereka **tidak ingat NISN/NIS** dan **tidak memiliki akun login**.
- Sekolah belum menggunakan sistem digital saat mereka lulus.

Modul **Induk Alumni & Komunitas** mendobrak batasan tersebut dengan menghadirkan:
1. **Autentikasi Mandiri Nomor HP $\to$ OTP WhatsApp:** Cukup nomor WhatsApp aktif, sistem mengirimkan kode OTP 6-digit dan alumni langsung terhubung ke komunitas.
2. **4 Pilar Organisasi & Komunitas Terpadu:**
   - **Pengurus Umum:** Struktur resmi pusat (IKAMA / Ikatan Alumni), dewan penasihat, masa bakti, dan visi-misi.
   - **Pengurus Angkatan & Direktori:** Koordinator per tahun kelulusan dan jejaring kawan seangkatan.
   - **Agenda Reuni & RSVP:** Publikasi temu kangen, lokasi Google Maps, dan konfirmasi kehadiran online transparan.
   - **Forum Komunikasi & Silaturahmi (Feed Ala Facebook):** Beranda sosial mandiri untuk berbagi lowongan kerja (Loker), kabar bahagia/duka, dan penggalangan donasi/baksos santri.

---

## 🏛️ 2. Arsitektur Data & Tabel Database

Modul ini mengimplementasikan 8 tabel terpadu dengan migrasi mandiri (`ensureTables()`):

```mermaid
erDiagram
    ALUMNI_ORGANISASI ||--o{ ALUMNI_PENGURUS : "memiliki pejabat"
    ALUMNI_PROFIL ||--o{ ALUMNI_FORUM_POST : "memposting"
    ALUMNI_FORUM_POST ||--o{ ALUMNI_FORUM_KOMENTAR : "memiliki komentar"
    ALUMNI_REUNI ||--o{ ALUMNI_REUNI_RSVP : "dikonfirmasi oleh"

    ALUMNI_PROFIL {
        int id PK
        varchar nama_lengkap
        varchar no_hp
        varchar tahun_lulus
        enum status_kegiatan "kuliah / kerja / wirausaha / mencari_kerja"
        varchar instansi_kampus
        varchar kota_domisili
        tinyint is_verified
    }

    ALUMNI_OTP {
        int id PK
        varchar no_hp
        varchar otp_code
        datetime expired_at
        tinyint is_used
    }

    ALUMNI_ORGANISASI {
        int id PK
        enum level_organisasi "umum / angkatan"
        varchar nama_organisasi
        varchar periode_bakti
        text visi_misi
        varchar kontak_resmi
    }

    ALUMNI_PENGURUS {
        int id PK
        int id_organisasi FK
        varchar nama_pejabat
        varchar jabatan
        varchar departemen
        varchar no_hp
        int urutan
    }

    ALUMNI_REUNI {
        int id PK
        varchar judul_reuni
        enum skala "akbar_semua / per_angkatan"
        date tanggal_acara
        varchar waktu_acara
        varchar lokasi_tempat
        int biaya_kontribusi
        text deskripsi_acara
    }

    ALUMNI_REUNI_RSVP {
        int id PK
        int id_reuni FK
        varchar nama_peserta
        varchar tahun_angkatan
        varchar no_hp
        enum status_kehadiran "hadir / tidak_hadir / ragu"
        int jumlah_orang
        text pesan_kesan
    }

    ALUMNI_FORUM_POST {
        int id PK
        int id_alumni FK
        varchar nama_penulis
        varchar tahun_angkatan
        enum kategori "loker_karir / kabar_alumni / baksos_donasi / diskusi_santai"
        varchar judul
        text isi_konten
        varchar kontak_wa_peluang
        int total_suka
        datetime created_at
    }

    ALUMNI_FORUM_KOMENTAR {
        int id PK
        int id_post FK
        varchar nama_komentator
        varchar tahun_angkatan
        text isi_komentar
        datetime created_at
    }
```

---

## 🚀 3. Alur Fungsional & Pengalaman Pengguna (UX)

### A. Alur Masuk Mandiri Alumni Lintas Generasi
```
Alumni Buka /alumni ──> Klik "Masuk via WhatsApp OTP"
        │
        ├──> Masukkan Nama, Angkatan, & Nomor WhatsApp
        │
        ├──> Daemon nos-wa-bridge kirim 6-digit OTP ke WhatsApp
        │
        └──> Masukkan OTP ──> Sesi Aktif ──> Bisa Post Loker / RSVP
```

### B. Fitur Kolaborasi "Saling Membantu" (Mutual Aid Engine)
- **Alumni Job Hub:** Alumni senior yang memiliki posisi di kantor atau menjalankan usaha dapat memilih kategori *Peluang Karir & Loker*, menyertakan nomor WA resmi, dan alumni muda dapat langsung mengklik tombol **"Hubungi Pengirim (WA)"**.
- **Donasi & Baksos Almamater:** Menggalang bantuan bagi kawan yang tertimpa musibah atau adik-adik santri yang membutuhkan beasiswa di madrasah.
- **Dukungan (Like) & Diskusi Komentar:** Interaksi sosial dua arah tanpa perlu membuka grup chat yang sering terpendam.

---

## 🛡️ 4. User Management Alumni & Moderasi Komunitas (`/useralumni`)

Untuk memberikan otoritas pengawasan dan validasi bagi pihak madrasah/sekolah, sistem dilengkapi dengan **User Management Alumni**:
1. **Validasi Identitas & Centang Biru (Verified Alumni):**
   Admin dapat memeriksa data alumni yang mendaftar mandiri via WhatsApp OTP dan menyematkan badge centang biru resmi untuk menjamin keaslian alumni di forum komunitas.
2. **Penangguhan Akun (Suspend / Ban 1-Klik):**
   Jika ditemukan nomor fiktif atau postingan spam/pelanggaran etika, admin dapat menonaktifkan akun alumni secara instan sehingga tidak dapat login atau berinteraksi di forum.
3. **Tautan ke Arsip Buku Induk Siswa (`master_siswa`):**
   Admin dapat menghubungkan rekaman akun alumni mandiri dengan data historis NIS/NISN di buku induk sekolah.
4. **Pendaftaran Manual & Ekspor Tracer Study:**
   Admin dapat mendaftarkan alumni secara langsung dari dashboard dan mengekspor seluruh direktori profil/karir ke format CSV untuk kebutuhan akreditasi sekolah.

---

## 📁 5. Komponen Berkas Sistem

| Komponen | Lokasi Berkas | Fungsi Utama |
| :--- | :--- | :--- |
| **Model** | [application/models/Alumni_model.php](file:///var/www/nos/application/models/Alumni_model.php) | Skema database mandiri, generator OTP WA, query direktori, moderasi akun, dan ORM forum feed. |
| **Controller Alumni** | [application/controllers/Alumni.php](file:///var/www/nos/application/controllers/Alumni.php) | Endpoint OTP WhatsApp, AJAX posting forum, RSVP reuni, dan manajemen struktur. |
| **Controller User Management** | [application/controllers/Useralumni.php](file:///var/www/nos/application/controllers/Useralumni.php) | Dashboard kontrol admin: verifikasi centang biru, suspend akun, tautan buku induk, dan ekspor CSV. |
| **View Dashboard Komunitas** | [application/views/alumni/index.php](file:///var/www/nos/application/views/alumni/index.php) | Antarmuka Bento 4 pilar, feed sosial ala Facebook, interaksi modal, dan direktori. |
| **View User Management** | [application/views/users/alumni/data.php](file:///var/www/nos/application/views/users/alumni/data.php) | Antarmuka Bento kontrol admin untuk mengelola seluruh akun alumni terdaftar. |
| **View Portal Publik** | [application/views/alumni/portal_alumni.php](file:///var/www/nos/application/views/alumni/portal_alumni.php) | Landing wrapper publik untuk alumni yang belum login ke sistem admin. |
| **Navigasi Sidebar** | [application/views/_templates/dashboard/sidebar.php](file:///var/www/nos/application/views/_templates/dashboard/sidebar.php#L190) | Submenu ke-5 di bawah `User Management` (`/useralumni`) & menu `Induk Alumni & Komunitas` (`/alumni`). |
| **Uji Audit** | [tests/test_web_views_audit.php](file:///var/www/nos/tests/test_web_views_audit.php#L70) | Verifikasi rute `/useralumni` & `/alumni` (Lulus 57/57). |
