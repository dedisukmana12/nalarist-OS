# NOS Mobile Architecture & Master API Blueprint
**Dokumen Panduan untuk AI Assistant di Android Studio (Gemini / Claude / Copilot)**

> **Instruksi Penggunaan:**
> Salin (*copy*) seluruh isi dokumen ini atau simpan sebagai `NOS_BACKEND_SPEC.md` di root project Android Studio Anda. AI di Android Studio akan langsung memahami konteks backend NOS, arsitektur multi-tenant, model data, dan cara mengimplementasikan **Dynamic Kiosk Mode (Daily + Exam)**.

---

## 1. Ringkasan Ekosistem & Arsitektur Backend

- **Platform:** NOS (Nusantara Open School) — Platform Operasional Sekolah & Madrasah Terpadu.
- **Backend Stack:** CodeIgniter 3 (PHP 8.x) + Multi-Tenant MySQL Database.
- **Production / Staging Base URL:** `https://nos.mabojongjati.duckdns.org`
- **Konsep Bisnis Utama:** **White-Label**. Setiap sekolah/madrasah memiliki identitas eksklusif (Nama Sekolah, Logo Kiri/Kanan, Warna Tema Emerald `#0F5132`). Aplikasi Android mengambil identitas ini secara dinamis dari API.
- **Arsitektur APK Siswa:** **1 APK dengan 2 Mode Dinamis**:
  1. **Mode 1 (Daily Learning):** Jadwal KBM, presensi gerbang, kartu pelajar digital, materi/tugas harian. Bebas multitasking.
  2. **Mode 2 (Kiosk Lockdown CBT):** Aktif otomatis saat siswa masuk ujian. Menggunakan Android `startLockTask()`, `FLAG_SECURE` (anti-screenshot), memblokir tombol navigasi Home/Recent/Back, dan mengirim log pelanggaran jika siswa mencoba keluar.

---

## 2. Spesifikasi Endpoint REST API

Semua request dan response menggunakan header `Content-Type: application/json` dengan CORS aktif (`*`).

### A. Endpoint White-Label Branding (Panggil saat Splash / Inisialisasi)
- **URL:** `GET https://nos.mabojongjati.duckdns.org/api/branding`
- **Tujuan:** Mendapatkan nama dan logo resmi sekolah untuk ditampilkan di App Bar, Splash Screen, dan Card Login.
- **Contoh Response JSON:**
```json
{
  "status": true,
  "code": 200,
  "data": {
    "nama_sekolah": "MA BojongJati",
    "nama_aplikasi": "MA BOJONGJATI",
    "kode_sekolah": "NOS",
    "npsn": "20280225",
    "jenjang": 3,
    "logo_url": "https://nos.mabojongjati.duckdns.org/uploads/settings/logo_kiri.png",
    "warna_primer": "#0F5132",
    "warna_aksen": "#059669",
    "alamat": "Jl. Raya Jatilarang, Kp. Bojongjati, Desa Sukamahi, Kec. Cijati, Kab. Cianjur",
    "kota": "Cianjur",
    "provinsi": "Jawa Barat",
    "tahun_ajaran": "2026/2027",
    "semester": "Ganjil",
    "kiosk_supported": true
  }
}
```

---

### B. Endpoint Autentikasi / Login
- **URL:** `POST https://nos.mabojongjati.duckdns.org/api/login`
- **Body JSON:**
```json
{
  "username": "MASBojongjati123",
  "password": "password_siswa"
}
```
- **Contoh Response Sukses (200 OK):**
```json
{
  "status": true,
  "code": 200,
  "message": "Login berhasil.",
  "token": "eyJ1aWQiOjI3MywidXNlcm5hbWUiOiJNQVN...",
  "data": {
    "user_id": 273,
    "username": "MASBojongjati123",
    "role": "siswa",
    "siswa": {
      "id_siswa": 4,
      "nis": "131232030008260044",
      "nisn": "0082600441",
      "nama": "ALISYA RAHMANIA",
      "jenis_kelamin": "P",
      "foto": "https://nos.mabojongjati.duckdns.org/uploads/foto_siswa/siswa.png",
      "id_kelas": 3,
      "nama_kelas": "X-A"
    }
  }
}
```

---

### C. Endpoint Mode Harian: Ringkasan Siswa
- **URL:** `GET https://nos.mabojongjati.duckdns.org/api/siswa/dashboard/{id_siswa}`
- **Contoh Response (200 OK):**
```json
{
  "status": true,
  "data": {
    "nama": "ALISYA RAHMANIA",
    "nis": "131232030008260044",
    "kelas": "X-A",
    "presensi_hari_ini": {
      "sudah_masuk": false,
      "status": "belum_hadir",
      "jam_masuk": "-"
    },
    "jadwal_ujian_aktif_count": 9
  }
}
```

---

### D. Endpoint Mode Ujian: Jadwal CBT & Pemicu Kiosk
- **URL:** `GET https://nos.mabojongjati.duckdns.org/api/siswa/ujian/{id_siswa}`
- **Contoh Response (200 OK):**
```json
{
  "status": true,
  "count": 1,
  "data": [
    {
      "id_jadwal": 17,
      "kode_bank": "simmatx",
      "mapel": "Matematika",
      "durasi_menit": 60,
      "token_wajib": true,
      "tgl_mulai": "2026-11-26 07:00:00",
      "tgl_selesai": "2026-11-26 12:00:00",
      "lock_required": true,
      "exam_url": "https://nos.mabojongjati.duckdns.org/cbt/token/17"
    }
  ]
}
```
> **Aturan untuk Android Studio:**
> Jika `lock_required == true`, saat siswa menekan tombol "Mulai Ujian" dan membuka `exam_url` di WebView, aplikasi **wajib** memanggil `startLockTask()` dan mengaktifkan `FLAG_SECURE`.

---

### E. Endpoint Log Pelanggaran Ujian (Anti-Cheat Log)
- **URL:** `POST https://nos.mabojongjati.duckdns.org/api/siswa/log_kiosk`
- **Body JSON:**
```json
{
  "id_siswa": 4,
  "id_jadwal": 17,
  "event": "kiosk_exit_attempt",
  "detail": "Siswa mencoba menekan tombol Home / keluar dari aplikasi ujian."
}
```

---

## 3. Instruksi Implementasi Teknis Android Studio (Kotlin)

AI di Android Studio harus mengikuti standar berikut saat menulis kode:
1. **Network Layer:** Gunakan Retrofit 2 + Moshi/Gson + OkHttp Client.
2. **Dynamic Theming:**
   - Ambil `warna_primer` (default `#0F5132`) dan `logo_url` dari `/api/branding`.
   - Terapkan warna tersebut pada Toolbar, Status Bar, dan Primary Button.
   - Muat gambar logo sekolah menggunakan library **Coil** atau **Glide**.
3. **Penyimpanan Lokal:** Gunakan `EncryptedSharedPreferences` atau `DataStore` untuk menyimpan token autentikasi dan data profil siswa (`id_siswa`, `nama`, `id_kelas`).
4. **Logika Dynamic Kiosk Mode:**
   - **Saat Masuk Ujian:**
     ```kotlin
     window.setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE)
     startLockTask() // Membutuhkan screen pinning di Android OS
     ```
   - **Saat Ujian Selesai:**
     ```kotlin
     window.clearFlags(WindowManager.LayoutParams.FLAG_SECURE)
     stopLockTask()
     ```
   - **Deteksi Tombol Back:** *Override* `onBackPressed()` agar siswa tidak bisa kembali atau keluar saat ujian masih berlangsung tanpa konfirmasi selesai dari kanvas CBT.
