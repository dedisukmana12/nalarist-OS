# NOS Messenger — Feature Specification

**Status:** Draft — Belum diimplementasikan  
**Tanggal Diskusi:** 2026-12-09  
**Inisiator:** Founder  
**Prioritas:** P3 (tidak urgent, tapi strategis)

---

## 1. Visi

Bukan sekadar fitur chat — melainkan **lapisan komunikasi yang hidup di atas data sekolah.**

Komunikasi selama ini masih manual dan menggunakan platform grup umum (WhatsApp, dll) yang tidak sadar konteks pendidikan. NOS Messenger hadir sebagai komunikasi yang terikat pada data akademik yang sudah ada — siapa wali kelas siapa, siapa siswa di kelas mana, siapa orang tua dari siswa mana — sehingga tidak ada yang perlu membuat grup atau mengundang siapapun secara manual.

**Privasi terlindungi secara alami** — nomor HP tidak tersebar, identitas terverifikasi, sesuai UU PDP No. 27/2022.

---

## 2. Hierarki Komunikasi

Berdasarkan realita operasional sekolah Indonesia — bukan asumsi teknis:

```
Owner NOS
  └── Sekolah (Kepala Sekolah / Operator)
        └── Wali Kelas ←→ Orang Tua
              └── Siswa ←→ Semua Guru Mapel di Kelasnya
```

### Aturan Akses per Jalur

| Pengirim | Penerima | Catatan |
|---|---|---|
| Orang Tua | Wali Kelas | Pintu utama — 90% komunikasi |
| Orang Tua | Guru Mapel | Jarang, perlu konteks khusus |
| Siswa | Wali Kelas | Bebas |
| Siswa | Semua Guru Mapel di kelasnya | Bebas — soal pelajaran, tugas, materi |
| Wali Kelas | Orang Tua | Broadcast info kelas, panggilan, perkembangan |
| Wali Kelas | Siswa | Broadcast atau personal |
| Sekolah | Semua warga sekolah | Pengumuman institusional |
| Owner NOS | Kepala Sekolah / Yayasan | Pelayanan purna jual, personal |

---

## 3. Grup Otomatis dari Data Akademik

Tidak ada yang perlu membuat atau mengundang secara manual. Grup terbentuk otomatis berdasarkan data yang sudah ada di NOS:

| Trigger Data | Grup yang Terbentuk Otomatis |
|---|---|
| Guru ditugaskan sebagai wali kelas X | Ruang "Wali Kelas X" terbentuk |
| Siswa masuk kelas X | Siswa otomatis bergabung |
| Orang tua terdaftar di profil siswa | Orang tua otomatis di channel orang tua kelas X |
| Guru mapel mengajar kelas X | Guru bisa komunikasi dalam konteks mapel di kelas X |
| Tahun ajaran baru | Grup lama diarsipkan, grup baru terbentuk |

---

## 4. Dua Mode Komunikasi

### Mode Normal
Komunikasi harian — pertanyaan PR, info kehadiran, jadwal, perkembangan belajar. Santai, tidak mendesak, dibalas kapan sempat.

### Mode Darurat
Situasi mendesak — anak belum pulang, kejadian di sekolah, kecelakaan. Harus sampai, harus berbunyi, bypass pengaturan jam.

**Contoh skenario nyata:**
> Jam 15.30, jadwal pulang jam 14.00. Orang tua kirim pesan ke wali kelas: *"Pak, Arifin belum sampai rumah."*
> Wali kelas langsung cek di sistem yang sama — presensi hari ini masuk, jadwal pulang, ada ekstrakurikuler atau tidak — semua dalam satu konteks tanpa buka aplikasi lain.

NOS sudah punya data ini. WhatsApp tidak.

---

## 5. Preferensi Individual (Fleksibel per User)

Sistem tidak kaku — setiap pengguna mengatur sendiri:

### Guru / Wali Kelas
- [ ] Bersedia dihubungi di luar jam kerja: **ya / tidak**
- [ ] Jika tidak — pesan masuk, notifikasi dibungkam, dibalas saat aktif
- [ ] Atau dialihkan ke petugas piket yang bertugas

### Petugas Piket
- Jadwal piket guru sudah ada di NOS
- Di luar jam sekolah → sistem cek siapa guru piket hari ini → pesan darurat diteruskan ke piket → wali kelas dapat ringkasan besok pagi

### Orang Tua
- [ ] Jam notifikasi aktif (mis. 06.00–21.00)
- [ ] Mode darurat: bypass semua pengaturan jam

**Standar default NOS** sudah ditentukan — setiap sekolah bisa modifikasi sesuai kebijakan mereka.

---

## 6. Jalur Owner → Sekolah (Pelayanan Purna Jual)

Ini bukan fitur komunikasi massal — ini **sentuhan manusia yang difasilitasi sistem.**

Sistem NOS menyediakan data dan momen yang tepat, Owner yang bertindak:

| Momen | Tindakan Owner |
|---|---|
| Ulang tahun kepala sekolah / yayasan | Ucapan personal |
| Anniversary sekolah bergabung NOS | Apresiasi, promo khusus |
| Sekolah baru selesaikan semester pertama | Follow-up, tanya feedback |
| Sekolah aktifkan fitur baru | Panduan, pendampingan |
| Undangan acara sekolah / perusahaan | Hadir atau kirim pesan |

**Sistem berbisik ke Owner:** *"Ini saat yang tepat untuk menghubungi mereka."*  
Owner yang memilih caranya — pesan, telepon, atau hadir langsung.

---

## 7. Arsitektur Teknis (Gambaran Awal)

### Yang Sudah Ada di NOS (Tidak Perlu Dibangun Ulang)
- Data siswa per kelas (`master_siswa`, `master_kelas`)
- Data wali kelas (`master_guru` + assignment)
- Data orang tua (`master_ortu`)
- Data jadwal dan presensi
- Sistem autentikasi multi-role (RBAC)
- Isolasi per tenant (DB-per-Tenant)
- Portal Siswa dan Portal Orang Tua (sudah ada)
- `wa_bridge` — integrasi WhatsApp yang sudah berjalan

### Yang Perlu Dibangun
- Tabel `nos_messages` (per tenant) — thread, pesan, status baca
- Tabel `nos_message_rooms` — ruang otomatis dari data akademik
- `Messenger_service.php` — logika routing berdasarkan hierarki
- `Api_v1_messenger.php` — endpoint API
- Frontend: komponen inbox, thread, notifikasi
- Real-time: WebSocket atau polling (evaluasi kebutuhan)
- Notifikasi push (PWA) atau via `wa_bridge` sebagai fallback

### Pertimbangan Khusus
- Pesan harus ter-enkripsi at rest (`Pdp_crypto`) — data komunikasi orang tua/siswa termasuk data pribadi sensitif
- Audit trail setiap pesan (siapa kirim, kapan, dibaca siapa)
- Arsip per tahun ajaran — tidak dihapus permanen (kepatuhan UU PDP)
- Isolasi tenant ketat — pesan sekolah A tidak boleh terlihat di sekolah B

---

## 8. Batu Pertama yang Masuk Akal

Sebelum membangun messenger penuh, ada fondasi yang bisa diletakkan tanpa risiko tinggi:

### Tahap 0 — Fondasi Data (Paling Aman, Bisa Sekarang)
Buat skema tabel `nos_message_rooms` dan `nos_messages` sebagai migrasi idempoten di `Tenant_migration_runner` — tanpa UI, tanpa API, hanya struktur data. Ini memastikan skema sudah siap ketika implementasi dimulai.

### Tahap 1 — Notifikasi Satu Arah Berbasis Event (Sederhana)
Notifikasi otomatis ke orang tua berdasarkan event data sekolah — tidak perlu balas. Memanfaatkan `wa_bridge` yang sudah ada sebagai channel pengiriman.

**Event prioritas pertama: Absensi Scanner**
- Siswa scan masuk → orang tua terima notifikasi instan: *"Arifin telah tiba di sekolah pada 07.23 WIB. ✓"*
- Siswa belum scan saat bel masuk → notifikasi: *"Arifin belum tercatat hadir hingga 08.00 WIB. Silakan konfirmasi ke wali kelas jika ada keterangan."*
- Siswa scan pulang → notifikasi: *"Arifin telah meninggalkan sekolah pada 14.15 WIB."*

NOS sudah punya data presensi — tinggal menghubungkan event presensi ke trigger notifikasi. Tidak perlu membangun sistem absensi baru.

**Event lain yang bisa ditambahkan bertahap:**
- Izin/sakit dicatat guru → notifikasi ke orang tua
- Nilai ulangan diinput → notifikasi ke orang tua
- Tagihan SPP jatuh tempo → notifikasi ke orang tua
- Pengumuman sekolah → broadcast ke semua orang tua

### Tahap 2 — Direct Message Wali Kelas ↔ Orang Tua
Jalur paling kritis dan paling sering digunakan. Implementasi minimal tapi fungsional.

### Tahap 3 — Grup Otomatis + Siswa ↔ Guru
Ekspansi berdasarkan feedback dari Tahap 2.

### Tahap 4 — Preferensi, Piket, Mode Darurat
Lapisan kebijakan dan fleksibilitas.

### Tahap 5 — Owner CRM Panel
Dashboard momen untuk pelayanan purna jual Owner → Sekolah.

---

## 9. Keputusan yang Masih Terbuka (Perlu Konfirmasi Founder)

- [ ] Real-time WebSocket atau polling? (implikasi infrastruktur)
- [ ] Apakah pesan bisa dihapus oleh pengirim? Dalam batas waktu berapa?
- [ ] Apakah orang tua bisa lihat history pesan wali kelas sebelumnya (pergantian wali kelas)?
- [ ] Batas ukuran attachment (foto, dokumen)?
- [ ] Apakah ada fitur "read receipt" (tanda dibaca) atau cukup "terkirim"?
- [ ] Bahasa default notifikasi sistem (Indonesia / bisa dipilih per sekolah)?

---

## 10. Keputusan Arsitektur Mobile

### API-First sebagai "Payung Sebelum Hujan"

NOS sudah berjalan di atas `Api_v1_*.php` — semua data dan logika bisnis tersedia via API. Kapanpun native app (Kotlin, Flutter, React Native) dikembangkan, tinggal consume API yang sama. Tidak perlu tulis ulang logika bisnis atau menyentuh database.

**Strategi:** PWA dulu untuk kecepatan dan efisiensi. Native app Kotlin/Flutter masuk roadmap ketika revenue sudah mendukung dan ada sekolah besar yang membutuhkan.

### Status Kesiapan Mobile

| Komponen | Status | Catatan |
|---|---|---|
| API terstruktur (`Api_v1_*.php`) | ✅ Siap | Bisa langsung di-consume native app |
| API versioning (`/api/v1/`) | ✅ Siap | Backward compatible |
| Autentikasi via token | ⚠️ Perlu disiapkan | Session-based saat ini — native app butuh token-based |
| Push notification service | ❌ Belum ada | Dibutuhkan untuk PWA maupun native |
| PWA manifest + Service Worker | ❌ Belum ada | Dibutuhkan agar Chrome bisa terima notifikasi |

### Keputusan: Token-Based Authentication

**[TBD — Perlu konfirmasi Founder]** Tambahkan dukungan autentikasi via Bearer token di `Api_v1_controller_trait.php` sebagai pelengkap session yang sudah ada. Ini satu perubahan yang membuka pintu ke:
- PWA push notification
- Native app Android/iOS
- Flutter / React Native
- Integrasi pihak ketiga

Tanpa mengubah atau merusak autentikasi session yang sudah berjalan.

---

## 11. Referensi Internal

- `docs/SAAS_MASTER_CONTEXT.md` — arsitektur multi-tenant
- `docs/ARCHITECTURAL_DECISIONS.md` — ADR keamanan dan data
- `application/libraries/Auth_service.php` — autentikasi yang akan digunakan
- `wa_bridge/server.js` — integrasi WA yang bisa jadi fallback notifikasi
- `frontend/src/features/siswa/` dan `frontend/src/features/orangtua/` — portal yang akan menampung UI messenger
