# Analisa Mendalam Redesain Frontend Modern & Penghapusan Total Atribut Garuda CBT (Repo `/var/www/nos`)

Dokumen ini berisi hasil audit menyeluruh terhadap basis kode di `/var/www/nos` (**197 file view PHP**, **58 controller**, **14 model**, **57 folder plugin frontend**, serta seluruh aset CSS, JS, font, dan gambar) sekaligus **keputusan arsitektur & desain terkunci** untuk implementasi bertahap di lingkungan staging terisolasi.

---

## 0. Keputusan Terkunci & Konfigurasi Staging

| Item | Keputusan / Konfigurasi |
| :--- | :--- |
| **Repo & Direktori Kerja** | `/var/www/nos` (Git branch `main`, 100% terpisah dari produksi `/var/www/garuda-cbt`) |
| **Database Staging** | `nos_staging` dengan user least-privilege `nos_app@localhost` |
| **Isolasi Session** | Cookie `nos_session`, path `/var/www/nos/application/cache/sessions` |
| **Preview URL** | `https://mabojongjati.duckdns.org:9443` (`X-Robots-Tag: noindex, nofollow`) |
| **Arah Estetika Warna** | **Opsi B — Executive Emerald**: Warm Ivory (`#F7F9F8`), Surface Putih (`#FFFFFF`), Border (`#E2E8E5`), Primary Deep Forest Emerald (`#047857`, hover `#065F46`), Aksen Warm Gold (`#D97706`), bersih non-jelly |
| **Sidebar & Tema** | **Light Sidebar** bersih + tombol toggle **Dark Mode** opsional (Admin & Guru) |
| **Kebutuhan Offline / LAN** | Semua font (**Plus Jakarta Sans** WOFF2) & paket ikon (**FontAwesome 6 + Lucide/Tabler SVG**) wajib **self-hosted lokal** (nol ketergantungan CDN eksternal) |

---

## 1. Ringkasan Eksekutif & Temuan Arsitektur Kunci

Terdapat **5 fakta arsitektural krusial** yang menjadi fondasi strategi redesain tanpa regresi:

| Aspek | Kondisi Awal (Baseline) | Strategi Redesain di `/var/www/nos` |
| :--- | :--- | :--- |
| **Stack Frontend** | CodeIgniter 3 + **AdminLTE 3.0.5 (2019)** + **Bootstrap 4.4.1** + jQuery 3 + 57 plugin | Bangun **Design System CSS modular berbasis CSS Variables + Refaktor Layout & Komponen View** di atas mesin Bootstrap 4 agar 457 modal, 72 Select2, 16 Summernote, dan DataTables BS4 tetap 100% stabil. |
| **Obfuskasi Backend** | **54 dari 58 controller** dan **12 dari 14 model** ter-obfuskasi (`goto` + hex/octal string). Hanya modul AI (`Aichat`, `Aigenerator`, `Aiknowledge`) yang kode bersih. | Pertahankan seluruh kontrak AJAX, ID elemen DOM, dan nama field form. Pemetaan ikon dashboard siswa (`ic_*.png`) dan normalisasi grid nomor soal ujian (`soal_modal`) dikerjakan aman di **layer View, CSS, & JS ringan**. |
| **Tema Tambalan Lama** | Overlay `assets/app/css/emerald-jelly.css` (831 baris) di atas `assets/app/css/mystyle.css` (981 baris) | Ganti dengan arsitektur CSS bersih (`tokens.css`, `modern-core.css`, `modern-components.css`, `print-safe.css`). Hilangkan `backdrop-filter: blur()` berat di Android, efek glossy jelly, tabrakan warna tombol `btn-primary` vs `btn-success`, serta perang `!important` terhadap 130 view `bg-white`. |
| **Pembengkakan Payload** | Admin **88 file (5,22 MB)**, Guru **83 file (6,06 MB)**, Siswa **53 file (2,06 MB)** di setiap halaman | Hapus script demo/duplikat (`demo.js`, `pages/dashboard.js`, `dashboard_guru.js` di Siswa, `moment.min.js` ganda, `fontawesome.min.css` ganda) + muat plugin berat (`pdfmake` 2,05 MB, `jexcel` 809 KB, `summernote`, `Chart.js`, `jqvmap`, `dropify`) secara kondisional → target hemat **65%–75%**. |
| **Isolasi Halaman Cetak** | 13 view cetak (`Kartu Peserta`, `Absen`, `Berita Acara`, `Rapor`) | Bungkus aturan tampilan layar dengan `@media screen` dan pengecualian `.print-canvas` + `@media print` bersih agar output kertas A4/F4 tetap presisi 100%. |

---

## 2. Audit Menyeluruh Atribut & Jejak Garuda CBT (5 Lapisan)

### Lapisan 1: Tampilan Langsung Pengguna (Prioritas Kritis)

| Lokasi File | Atribut Garuda / Legacy | Tindakan |
| :--- | :--- | :--- |
| `application/views/_templates/dashboard/_footer.php` & `application/views/members/guru/templates/footer.php` | Fallback `'GarudaCBT'` + `Copyright © 2014-2019 AdminLTE.io. Version 3.0.5` | Ganti dengan identitas sekolah/platform dinamis + tahun berjalan. Hapus total teks `AdminLTE.io`. |
| `application/views/members/siswa/templates/footer.php` | Blok footer tersembunyi `Copyright © 2014-2019 AdminLTE.io` | Hapus blok copyright AdminLTE. |
| `application/views/disable_login.php` | `<title>Garuda CBT</title>`, `garuda_circle.png`, `<b>arudaCBT</b>` | Redesain total memakai `$setting->logo_kiri` & `$setting->nama_aplikasi`. |
| `application/views/install/header.php` | `<title>Garuda CBT Installer</title>` + `assets/img/favicon.png` | Ubah ke judul netral + favicon default baru. |
| `application/views/install/setup.php` & `step.php` | `garuda_white.svg`, `aruda CBT`, `Gabungan Aplikasi Rapor, Ujian dan e-learning` | Ganti hero installer dengan branding platform baru & desain modern. |
| `application/views/install/update.php` | `garuda_circle.png`, `<b>arudaCBT</b>`, **plus inline `<svg>` logo burung GarudaCBT** di dalam tombol (baris 33–41) | Ganti header, hapus inline SVG GarudaCBT, ganti ikon tombol standar. |
| `application/views/cbt/banksoal/add.php` (baris 806) | Popup loading AI: `"... sesuai format GarudaCBT."` | Ubah ke `"... sesuai format Bank Soal."` |
| `application/views/auth/new_login.php` | File mati: `Login #8`, `Sign In to Colorlib`, `Lorem ipsum` | Hapus beserta `login-style.css`, `login-main.js`, `assets/fonts/icomoon`. |
| `application/views/_templates/topnav/` | Template mati AdminLTE v2 (`bower_components`, `Ujian Online v2`) | Hapus setelah verifikasi tidak direferensikan. |
| `assets/img/favicon.png` | Identik MD5 (`b747bbddd95f`, 460 KB) dengan `garuda_bw.png` (Garuda Pancasila hitam-putih); dipakai fallback di 11 template | Ganti dengan favicon/mark aplikasi netral ringkas (< 15 KB, PNG + SVG). |
| `application/views/members/guru/rapor/cetak/akhir.php`, `rapor/arsiprapor.php`, `setting/datarapor.php` | Memuat `assets/img/garuda_bw.png` untuk **sampul Rapor** | **Catatan Penting**: Gambar ini adalah **Garuda Pancasila** (Lambang Negara RI resmi untuk sampul rapor). Pertahankan tampilannya, tetapi rename ke `assets/img/lambang_negara_bw.png` dan kompres dari 450 KB ke ~40 KB. |

### Lapisan 2: Browser Storage, Namespace JS & CSS (Terlihat di DevTools)

| Jenis | Lokasi | Lama | Baru |
| :--- | :--- | :--- | :--- |
| `localStorage` | `auth/login.php`, `_templates/dashboard/sidebar.php`, `members/guru/templates/sidebar.php`, `members/siswa/templates/header.php` | `garudaCBT.login` | `app.cbtMode` (dengan migrasi otomatis 1x dari key lama) |
| `sessionStorage` | `application/views/ai/floating_widget.php` (5 lokasi) | `garuda_ai_float_session` | `app_ai_float_session` |
| Global JS Object | `assets/app/js/ai_chat_common.js`, `views/ai/chat.php`, `views/ai/knowledge.php`, `views/ai/floating_widget.php` | `window.GarudaAiChatHelper` | `window.AppAiChatHelper` |
| CSRF Cookie | `application/config/config.php` + 3 view AI | `csrf_cookie` (hardcoded) | Baca dinamis dari config + gunakan nama terpisah di staging |

### Lapisan 3: String Modul AI & Prompt

- `application/libraries/AiKnowledgeEngine.php` (baris 819–1006): Judul KBA, deskripsi skill, dan system prompt menyebut `"5 Format GarudaCBT"` & `"sistem GarudaCBT"`.
- `application/libraries/MantaAiClient.php` (baris 182, 596, 934): Header `X-Title: GarudaCBT AI Generator`, ping test, dan prompt soal.
- `application/controllers/Aichat.php` (baris 449, 540) & `application/libraries/AiDocxExporter.php` (baris 61): Fallback `'GarudaCBT'` & header konteks `(OTOMATIS DARI GARUDACBT)`.
- `application/hooks/Db_log.php` (baris 14, 22): Key session `garudacbt_log`.

### Lapisan 4: File Aset Statis & Artefak Proyek

- **8 file logo merek GarudaCBT** untuk dihapus di `assets/img/`: `garuda.svg`, `garuda_white.svg`, `garuda_black.svg`, `garuda_min.svg`, `garuda_circle.png`, `garuda_circle_cr.jpg`, `garuda_b.jpg`, `garuda_b_small.jpg`.
- **Aset stok AdminLTE & wallpaper berat (> 5 MB)**: `AdminLTELogo.png`, `wall1.jpg`, `wall2.png`, `wall3.jpg`, `wal-1/2/3`, `photo1/2.png`, `bg_1.jpg`, `bgx.jpg`, `hero-img.png`.
- **Root files**: `garudacbt.iml`, `LICENCE.md`.

### Lapisan 5: Header Komentar Source Code

- **66 file PHP** (54 controller + 12 model) memiliki banner komentar ASCII `GarudaCBT | https://github.com/garudacbt/cbt` di baris 2–5 — aman dibersihkan massal via script karena murni komentar.
- Kredensial database di `/var/www/nos/application/config/database.php` **sudah terbebas** dari nama `garuda_app`/`garudacbt` (menggunakan `nos_app` & `nos_staging`).

---

## 3. Audit Masalah UI/UX & Target Redesain Komponen

### 3.1 Statistik Baseline Komponen (197 View)
- **Kartu**: 1.256 `.card` (termasuk `card-primary`, `card-danger`, `card-blue`, `card-red`, nested card), 21 `.small-box`, 71 `.info-box`.
- **Modal & Notifikasi**: 457 `<div class="modal">` di 46 file + 522 `Swal.fire` + **4 library toast berbeda** (`SweetAlert2`, `Toastr`, `jquery.toast`, `show.toast`).
- **Tabel & Responsivitas**: **377 `<table>`**, hanya **60 yang memiliki `.table-responsive`** (84% rawan overflow di HP/tablet) + **3.440 inline `style="..."`** + `<meta viewport user-scalable=no>` yang memblokir pinch-zoom.
- **Ikon**: 5+ sistem campur aduk — **1.619 FA4 (`fa`)**, **460 FA5 (`fas`/`far`)**, **4 Bootstrap Icons**, **Ionicons/Material/Icomoon** (dimuat tanpa dipakai), dan **7 clipart PNG 2018 (`ic_*.png`)** di menu siswa.

### 3.2 Target Peningkatan Per Komponen

1. **Tipografi**: Self-hosted **Plus Jakarta Sans** (WOFF2, 400–700) + `tabular-nums` untuk timer/jam/nilai + hapus `body.text-sm` + pertahankan `Amiri`/`Scheherazade` untuk teks Arab RTL.
2. **Ikonografi**: Upgrade drop-in **FontAwesome 6 Free** (lokal, kompatibel 100% dengan 2.000+ kelas lama) + **Lucide/Tabler SVG** untuk sidebar (perbaiki semua ikon duplikat/salah), navbar, KPI cards, dan pengganti 7 clipart `ic_*.png` dashboard siswa (mapping berdasarkan `$m->link` di view).
3. **Sidebar & Navbar (Admin/Guru)**:
   - Render server-side PHP (0 FOUC), Light Sidebar bersih + Dark Mode toggle opsional.
   - **Command Palette / Quick Search (`Ctrl+K`)** untuk loncat cepat ke >35 menu.
   - Navbar modern: Breadcrumb + Badge pill TP/Semester + Jam tabular + **User Avatar Dropdown** (Profil, Toggle Tema, Logout).
4. **Kartu & Dashboard KPI**:
   - Ganti `.small-box` warna pekat (fuchsia/kuning/biru) & `.card-danger` merah dengan **Bento KPI Cards** (permukaan bersih, border halus 1px, icon squircle pastel, metrik bold tabular, hover lift halus).
   - Hilangkan nested card pada *Jadwal Hari Ini*.
5. **Modal, Dialog & Toast**:
   - Crisp Modal (`border-radius: 16px`, backdrop halus, tombol close bulat 34x34px, footer terstruktur).
   - Adaptasi **Mobile Bottom-Sheet** di layar `< 576px`.
   - Hapus hack BS3 `.input-group > .input-group-prepend { flex: 0 0 15% }` di `mystyle.css` & perbaiki `.col-sm-offset-*`.
   - Konsolidasi 4 library toast menjadi 1 tampilan terpadu dengan shim kompatibilitas untuk `showSuccessToast`, `showDangerToast`, dan `$.toast`.
6. **Tabel & DataTables**:
   - Auto-wrap horizontal scroll responsif pada seluruh tabel non-cetak + gaya borderless hairline modern, pill search, pagination bulat, dan filter toolbar berbasis Flexbox/CSS Grid.
7. **Halaman Khusus**:
   - **Login (`auth/login.php`)**: Split-Screen modern di desktop (panel identitas sekolah dengan pola geometris SVG ringan + form login bersih) & 1 kolom ringkas di mobile; ganti alert `.info-box` mentah dengan alert inline modern; pill switch untuk Mode CBT.
   - **Portal Siswa**: Kartu profil elegan, grid menu ikon SVG modern, **Mobile Bottom Navigation Bar**, banner pengumuman modern menggantikan marquee 2000-an.
   - **Ruang Ujian CBT (`members/siswa/cbt/ujian.php`)**: Header sticky ramping (Logo + Mapel + Progress Bar + Countdown Timer dinamis amber <10m & merah <3m + kontrol font `A- / A / A+`), **Desktop 2 kolom** (70% kanvas soal + 30% panel Navigasi Nomor Soal persisten), **Mobile sticky bottom bar + slide-up question grid drawer** yang menormalisasi HTML `#konten-modal` dari `Siswa.php`.
   - **Modul AI (`views/ai/*`)**: Selaraskan sepenuhnya ke CSS Design Tokens Executive Emerald + Dark Mode.

---

## 4. Roadmap Implementasi Bertahap di `/var/www/nos`

Setiap fase dikerjakan dalam 1 commit Git bersih dan diverifikasi langsung di `https://mabojongjati.duckdns.org:9443`:

1. **Fase 1 — De-Branding Total & Pembersihan Aset Mati**
   - Hapus seluruh atribut GarudaCBT & AdminLTE (Lapisan 1–5), ganti favicon fallback, rename & kompres `garuda_bw.png` → `lambang_negara_bw.png`, migrasi storage/JS namespace & isolasi `csrf_cookie`, bersihkan file mati & banner komentar 66 file PHP.
2. **Fase 2 — Design System Executive Emerald, Tipografi, Ikon & Shell Global**
   - Pasang Plus Jakarta Sans lokal, FontAwesome 6 + Lucide SVG, tulis modular CSS (`tokens.css`, `modern-core.css`, `modern-components.css`, `print-safe.css`) dengan dukungan Light + Dark Mode.
   - Refaktor 3 Shell utama (Admin, Guru, Siswa), tambah Command Palette (`Ctrl+K`), Profile Dropdown, Unified Toast shim, Auto-Responsive Table, dan optimasi conditional asset loading (-65%–75% payload).
3. **Fase 3 — Transformasi Tampilan Kunci (Login, Dashboard 3 Role, Portal & Ruang Ujian CBT, AI)**
   - Split-Screen Login, Bento Dashboard Admin & Guru, Portal Siswa (grid SVG + bottom nav), Ruang Ujian CBT 2-kolom desktop / bottom-drawer mobile, dan penyelarasan AI Chat/Widget.
4. **Fase 4 — Polish Halaman CRUD, Modal, Responsivitas & Audit 13 Halaman Cetak**
   - Rapikan filter/tabel/modal pada halaman paling sering dipakai (Bank Soal, Jadwal, Status, Nilai, Master Siswa/Guru/Kelas, Settings), uji responsivitas `360px`–`1920px`, dan audit print preview 13 view cetak & rapor.
