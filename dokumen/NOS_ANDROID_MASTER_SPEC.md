# NOS Mobile Architecture & Master API Blueprint
**Dokumen Panduan untuk AI Assistant di Android Studio (Gemini / Claude / Copilot)**

> **Instruksi Penggunaan:**
> Simpan atau perbarui file ini sebagai `NOS_BACKEND_SPEC.md` di root project Android Studio Anda. Dokumen ini mencakup kontrak lengkap untuk ketiga aplikasi: **APK Siswa (2-Mode)**, **APK Guru (Piket & KBM)**, dan **APK Orang Tua (Monitoring & Keuangan)**.

---

## 1. Ringkasan Ekosistem & Arsitektur Backend

- **Platform:** NOS (Nalarist Operating System) — Platform Operasional Sekolah & Madrasah Terpadu.
- **Backend Stack:** CodeIgniter 3 (PHP 8.x) + Multi-Tenant MySQL Database.
- **Production / Staging Base URL:** `https://nos.mabojongjati.duckdns.org`
- **Konsep Bisnis Utama:** **White-Label**. Setiap sekolah/madrasah memiliki identitas eksklusif (Nama Sekolah, Logo Kiri/Kanan, Warna Tema Emerald `#0F5132`).
- **Pembagian 3 APK:**
  1. **APK Siswa (2-in-1 Hybrid):** Mode 1 Harian + Mode 2 Kiosk Lockdown Ujian CBT (`startLockTask()`).
  2. **APK Guru (Piket & KBM):** Scanner Gerbang Presensi QR, Check-In Jurnal KBM, Radar Kelas Kosong, Jadwal Mengajar.
  3. **APK Orang Tua (Wali Murid):** Log Presensi Real-Time Datang/Pulang, Nilai/CBT Rapor, Status SPP/Tagihan, Pengajuan Izin Sakit.

---

## 2. Katalog Endpoint REST API

Semua request dan response menggunakan header `Content-Type: application/json` dengan CORS aktif (`*`).

### A. Dynamic White-Label Branding (Semua APK)
- **URL:** `GET /api/branding`
- **Tujuan:** Mendapatkan nama dan logo resmi sekolah untuk ditampilkan di App Bar, Splash Screen, dan Card Login.
- **Response:**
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
    "tahun_ajaran": "2026/2027",
    "semester": "Ganjil",
    "kiosk_supported": true
  }
}
```

---

### B. Unified Login (Siswa, Guru, Orang Tua)
- **URL:** `POST /api/login`
- **Body JSON:**
```json
{
  "username": "user_atau_nisn_atau_nip",
  "password": "password"
}
```
- **Response:** Menghasilkan `token` (Bearer Token) dan profil spesifik sesuai `role` (`siswa`, `guru`, atau `orangtua`).

---

### C. Registrasi Device Token Push Notification (FCM)
- **URL:** `POST /api/device/register`
- **Body JSON:**
```json
{
  "user_id": 273,
  "device_token": "fcm_token_dari_firebase_messaging",
  "device_type": "android",
  "app_role": "siswa"
}
```

---

### D. Modul APK Siswa (2-in-1 Hybrid)
1. **Dashboard Harian:** `GET /api/siswa/dashboard/{id_siswa}`
   - Menampilkan status presensi gerbang hari ini, nama kelas, dan jumlah jadwal CBT yang aktif.
2. **Jadwal Ujian Aktif:** `GET /api/siswa/ujian/{id_siswa}`
   - Mengembalikan daftar ujian CBT. Jika `lock_required: true`, aplikasi memicu `startLockTask()` dan membuka `exam_url`.
3. **Log Pelanggaran Kiosk:** `POST /api/siswa/log_kiosk`
   - Payload: `{"id_siswa": 4, "id_jadwal": 17, "event": "kiosk_exit_attempt", "detail": "Mencoba keluar dari ujian"}`

---

### E. Modul APK Guru (Piket & KBM)
1. **Scanner Presensi Gerbang:** `POST /api/guru/scan_gerbang`
   - Body: `{"barcode": "131232030008260044", "jenis": "masuk", "petugas_user_id": 1}`
   - Response:
     ```json
     {
       "status": true,
       "message": "Presensi masuk berhasil dicatat.",
       "data": {
         "nama": "ALISYA RAHMANIA",
         "nis": "131232030008260044",
         "kelas": "X-A",
         "status": "tepat_waktu",
         "menit_telat": 0,
         "waktu": "06:45:10"
       }
     }
     ```
2. **Radar KBM Live (Pantauan Kelas Kosong):** `GET /api/guru/radar_kbm/{jam_ke}`
   - Menampilkan ringkasan seluruh kelas yang sedang aktif belajar vs kelas kosong/guru berhalangan.
3. **Check-In KBM & Jurnal Guru:** `POST /api/guru/checkin_kbm`
   - Body: `{"id_kelas": 3, "id_guru": 12, "id_mapel": 5, "jam_ke": 2, "materi": "Persamaan Linear Dua Variabel"}`
4. **Jadwal Mengajar Guru:** `GET /api/guru/jadwal/{id_guru}`
   - Menampilkan agenda mengajar sepekan guru bersangkutan.

---

### F. Modul APK Orang Tua (Wali Murid)
1. **Daftar Anak:** `GET /api/orangtua/anak/{user_id}`
   - Menampilkan semua anak yang terhubung ke akun orang tua ini.
2. **Kehadiran Real-time:** `GET /api/orangtua/kehadiran/{id_siswa}`
   - Menampilkan status masuk/pulang hari ini serta riwayat 30 hari terakhir.
3. **Rekap Nilai & CBT:** `GET /api/orangtua/nilai/{id_siswa}`
   - Menampilkan hasil evaluasi ujian CBT dan nilai rapor siswa.
4. **Status SPP & Keuangan:** `GET /api/orangtua/keuangan/{id_siswa}`
   - Menampilkan rincian tunggakan, tagihan lunas, serta instruksi rekening pembayaran sekolah.
5. **Pengajuan Izin Sakit/Keperluan:** `POST /api/orangtua/izin`
   - Body: `{"id_siswa": 4, "jenis": "sakit", "keterangan": "Demam berdarah", "tgl_mulai": "2026-11-26", "tgl_selesai": "2026-11-28"}`
