# Laporan Teknologi Full-Stack Nalarist OS

**Tanggal pemeriksaan:** 2 Desember 2026  
**Metode:** inspeksi statis atas manifest dependency, konfigurasi, entry point, routing, dan contoh implementasi. Tidak memeriksa nilai rahasia di `.env` atau konfigurasi database aktif, dan tidak menguji server produksi.

## 1. Ringkasan eksekutif

Nalarist OS menggunakan arsitektur **hybrid PHP MVC + React SPA**:

1. **Backend utama:** PHP dengan **CodeIgniter 3.1.13**. Backend berisi controller MVC lama, modul server-rendered, model, library/service, dan REST API modular di bawah `/api/v1`.
2. **Frontend modern:** **React 18 + TypeScript**, dirutekan dengan React Router dan dibangun menggunakan Vite. Bundel SPA disajikan di `/app/`.
3. **Database:** koneksi MySQL-compatible melalui driver **MySQLi**, dengan pola database master SaaS dan database terisolasi per tenant.
4. **Integrasi terpisah:** service Node.js untuk WhatsApp Web berbasis Baileys; integrasi AI multi-provider dan push notification FCM berada di backend PHP.
5. **Dokumen/data:** Composer menyediakan pustaka PDF, Word, dan spreadsheet.

Ini bukan aplikasi full-stack JavaScript tunggal atau Laravel: PHP/CodeIgniter tetap menjadi backend dan bagian legacy yang aktif, sedangkan React adalah lapisan UI modern.

## 2. Peta teknologi

| Lapisan | Teknologi terkonfirmasi | Bukti utama |
|---|---|---|
| Bahasa backend | PHP; Composer menyatakan PHP `>=7.3` | [`composer.json`](../composer.json) |
| Framework backend | CodeIgniter `3.1.13` | [`system/core/CodeIgniter.php`](../system/core/CodeIgniter.php) |
| Bahasa frontend | TypeScript `5.6.x`, mode strict | [`frontend/package.json`](../frontend/package.json), [`frontend/tsconfig.json`](../frontend/tsconfig.json) |
| UI | React `18.3.x`, React DOM | [`frontend/package.json`](../frontend/package.json) |
| Routing SPA | React Router DOM `6.27.x` | [`frontend/package.json`](../frontend/package.json), [`frontend/src/app/App.tsx`](../frontend/src/app/App.tsx) |
| Data fetching/cache | TanStack React Query `5.59.x` | [`frontend/package.json`](../frontend/package.json), [`frontend/src/main.tsx`](../frontend/src/main.tsx) |
| Build frontend | Vite `5.4.x`, React plugin, Tailwind Vite plugin | [`frontend/vite.config.ts`](../frontend/vite.config.ts) |
| Styling | Tailwind CSS `4.x`, CSS variables, komponen UI internal | [`frontend/package.json`](../frontend/package.json), [`frontend/src/styles/globals.css`](../frontend/src/styles/globals.css) |
| Database access | MySQLi; CodeIgniter Query Builder dan SQL langsung | [`application/config/database.example.php`](../application/config/database.example.php), [`application/libraries/Saas_backoffice_service.php`](../application/libraries/Saas_backoffice_service.php) |
| Service WhatsApp | Node.js + `@whiskeysockets/baileys` `7.0.0-rc14` dan Pino | [`wa_bridge/package.json`](../wa_bridge/package.json), [`wa_bridge/server.js`](../wa_bridge/server.js) |

Versi frontend di atas adalah rentang yang dideklarasikan di `package.json`; file lock mengunci versi instalasi tertentu. Versi Node.js dan versi PHP runtime deployment tidak dikunci dalam manifest yang diperiksa.

## 3. Frontend

### Struktur aplikasi

- Entry point React memasang `BrowserRouter` dengan basename `/app`, `QueryClientProvider`, dan provider notifikasi internal.
- `App.tsx` mengatur route dan memuat halaman fitur secara lazy. Akses modul diperiksa melalui `ProtectedRoute` dan data permission dari bootstrap API.
- Fitur dikelompokkan per domain, antara lain AI Studio, presensi, SDM, e-learning, keuangan, kurikulum, CBT, rapor, master data, operasional, portal siswa/orang tua, web profile, dan SaaS owner.
- UI shared mencakup komponen internal seperti button, card, select, dialog, tabel, toast, serta utilitas format. Ikon menggunakan `lucide-react`.

### Dependency penting

- **React Hook Form + Zod** tersedia untuk formulir dan validasi.
- **TanStack React Table** tersedia untuk tabel interaktif.
- **KaTeX** tersedia untuk rendering matematika.
- `clsx` dan `tailwind-merge` digunakan untuk komposisi/penggabungan class.

### Integrasi API

`frontend/src/lib/api-client.ts` menyediakan fetch wrapper untuk `/api/v1`:

- mengirim cookie sesi browser;
- menambahkan header `X-CSRF-TOKEN` pada request non-GET;
- mengurai envelope JSON success/error backend;
- mengelola perilaku redirect saat sesi berakhir;
- menyediakan helper terpisah untuk unduhan dan unggahan.

### Build dan hasil keluaran

Konfigurasi Vite menetapkan `base: '/app/'`, output ke `../app`, dan `emptyOutDir: true`. Artinya, `npm run build` menghasilkan `app/index.html` dan aset statis sekaligus **mengosongkan isi direktori output tersebut sebelum build**. Direktori `app/` adalah hasil deploy SPA, bukan sumber React utama.

Script frontend yang dideklarasikan:

- `npm run dev` — Vite development server;
- `npm run typecheck` — `tsc --noEmit`;
- `npm run build` — typecheck lalu `vite build`.

Tidak ada script test atau lint frontend yang dideklarasikan di `frontend/package.json`.

## 4. Backend

### Framework dan pola kode

- Entry point HTTP adalah `index.php`; framework yang disertakan di `system/` adalah CodeIgniter 3.1.13.
- Pola backend mengikuti controller, model, library/helper. Sejumlah layanan baru dipisah menjadi service/library per domain—misalnya AI, CBT, SaaS, accounting, legal, maintenance, dan WhatsApp.
- Autoload CodeIgniter mencakup database, Ion Auth, encryption, session, serta helper URL/form/saas.
- Paket Composer menyediakan antara lain PhpSpreadsheet `1.22.x`, PHPWord `0.18.x`, Dompdf `1.2.x`, dan PHP Excel Templator `1.0.x`.

### API dan autentikasi

- REST API modern dikelompokkan di `/api/v1` dan dipetakan secara eksplisit di `application/config/routes.php`.
- `Api_v1_controller_trait` menstandardisasi envelope JSON, metadata, penanganan auth, permission, method POST, dan paginasi.
- Autentikasi aplikasi menggunakan sesi CodeIgniter/Ion Auth. API browser memakai cookie sesi dan CSRF; konfigurasi CSRF aktif dengan pengecualian URI tertentu.
- Hak akses diperiksa berdasarkan module/ability, dan beberapa endpoint juga memeriksa fitur paket tenant.
- Halaman publik dan SaaS owner memiliki aturan akses/routing tersendiri. `Appspa` menyajikan shell SPA, sedangkan static assets `/app/assets` ditujukan untuk dilayani langsung oleh Nginx menurut komentar controller.

### Legacy dan modern berjalan berdampingan

Repository masih memuat banyak controller/model PHP lama dan aset AdminLTE, sementara route modern mengalihkan sebagian halaman ke SPA. Karena itu, perubahan UI belum tentu berarti backend lama tidak lagi digunakan; beberapa domain memiliki jalur lama dan API v1 baru.

## 5. Data dan multi-tenancy

- Driver database yang dikonfigurasi adalah `mysqli`, sehingga targetnya adalah MySQL-compatible database (mesin/versi produksi tidak dapat dipastikan dari source saja).
- Kode SaaS membuat koneksi terpisah ke database master, membaca metadata tenant, lalu menggunakan database tenant secara terisolasi. Model SaaS dan layanan backoffice menunjukkan pola ini.
- Query database memakai gabungan CodeIgniter Query Builder dan SQL langsung, termasuk DDL aditif saat service diinisialisasi.
- Pola SaaS membedakan metadata/operasi pusat dari data sekolah pada tenant. Nama database aktual, kredensial, dan konfigurasi runtime tidak diinspeksi sebagai bagian laporan ini.

## 6. Integrasi dan layanan pendukung

### WhatsApp

`wa_bridge/server.js` adalah HTTP service Node.js kecil yang mengelola sesi WhatsApp per tenant. Ia memakai Baileys, menyimpan autentikasi per tenant, dan menyediakan operasi status, connect, logout, serta send. Default host yang tertulis pada source adalah loopback (`127.0.0.1`) dengan port `3105`, dapat dioverride melalui environment.

Di PHP, `WhatsappGateway` dan tabel `wa_outbox` melengkapi pola pengiriman pesan antrean. Dengan demikian, repository memiliki komponen antrean/pengiriman PHP dan bridge WhatsApp terpisah.

### AI

`MantaAiClient` mendukung API chat-completions yang kompatibel dengan format OpenAI dan daftar provider yang mencakup NOS Managed AI, OpenAI, Gemini, OpenRouter, Groq, DeepSeek, serta endpoint kompatibel kustom. Backend SaaS AI juga memiliki pengelolaan kredit. Provider dan credential aktual bergantung pada konfigurasi runtime yang tidak diperiksa.

### Push notification dan aplikasi web

Backend mempunyai `Fcm_push_service` untuk registrasi token perangkat dan pengiriman push notification. Frontend mendaftarkan service worker pada build produksi. Terdapat pula `manifest-parent.json` dan service worker parent; service worker parent saat ini bersifat pass-through network, jadi source yang diperiksa tidak menunjukkan strategi cache/offline aplikasi penuh.

### Ekspor dokumen

Composer mencakup alat PDF (Dompdf), dokumen Word (PHPWord), dan spreadsheet (PhpSpreadsheet/Excel Templator). Pustaka ini mendukung alur cetak, ekspor, atau pembuatan dokumen di berbagai modul.

## 7. Alur arsitektur ringkas

```text
Browser
  ├─ /app/* → shell SPA dari CodeIgniter → React/TypeScript
  │                └─ /api/v1/* → controller/API PHP
  └─ halaman legacy → controller/view CodeIgniter
                               ├─ MySQLi → database tenant
                               ├─ MySQLi → metadata/master SaaS
                               ├─ provider AI yang dikonfigurasi
                               ├─ Firebase Cloud Messaging
                               └─ wa_outbox / Node WhatsApp Bridge
```

## 8. Build, deployment, dan pengujian

- Frontend dibangun dari `frontend/` dengan npm/Vite; artefak diletakkan di `app/`.
- Backend berjalan melalui PHP front controller CodeIgniter (`index.php`).
- Source menyebut Nginx untuk penyajian aset statis SPA, tetapi konfigurasi deployment Nginx aktual tidak ditemukan pada pemeriksaan manifest.
- Bridge WhatsApp mempunyai `package.json`, tetapi script `test` yang ada hanya mengembalikan error “no test specified”.
- Folder `tests/` berisi 35 skrip PHP bernama `test_*_e2e.php`/serupa; pengujian tampak berbasis skrip integrasi khusus. Composer mendeklarasikan PHPUnit lama (`4.x` atau `5.x`) sebagai dev dependency, tanpa script test umum.
- Tidak ditemukan manifest Docker Compose/Dockerfile pada lokasi manifest yang diperiksa. Ini tidak membuktikan bahwa deployment tidak memakai container; hanya berarti konfigurasi tersebut tidak tampak di lokasi repository yang ditinjau.

## 9. Catatan pemeliharaan

1. **Framework backend legacy:** CodeIgniter 3.1.13 adalah generasi framework lama. Evaluasi dukungan versi PHP/runtime, dependency Composer, serta rencana upgrade sebaiknya menjadi agenda pemeliharaan terpisah.
2. **Dua generasi aplikasi:** UI React baru dan controller/view lama hidup berdampingan. Dokumentasi endpoint dan kepemilikan domain per fitur akan membantu menghindari perubahan yang hanya memperbarui salah satu jalur.
3. **Build menimpa hasil deploy:** `emptyOutDir: true` membuat build menghapus isi `app/` sebelum menghasilkan output baru. Jalankan build hanya pada checkout/deployment workspace yang benar dan pastikan output tersebut memang boleh diganti.
4. **Versi runtime Node belum dipatok:** versi dependency bridge tercatat, tetapi `engines` Node tidak ditetapkan pada manifest yang diperiksa.
5. **Uji frontend belum terdefinisi di manifest:** typecheck/build tersedia, tetapi belum ada perintah test atau lint frontend pada script npm.
6. **Integrasi eksternal perlu pemantauan versi:** Baileys tercatat sebagai release candidate `7.0.0-rc14`; kompatibilitas WhatsApp dan perubahan provider AI/FCM perlu diuji terpisah dari build aplikasi.

## 10. Batas pemeriksaan

Laporan ini merangkum teknologi yang terbukti dari source/configuration yang dibaca; bukan inventaris dependency runtime pada server produksi. Nilai `.env`, kredensial, isi konfigurasi database aktif, layanan yang sedang berjalan, versi PHP/Node produksi, topologi jaringan, dan status koneksi provider tidak diperiksa. Tidak ada benchmark atau test suite yang dijalankan untuk penyusunan laporan ini.
