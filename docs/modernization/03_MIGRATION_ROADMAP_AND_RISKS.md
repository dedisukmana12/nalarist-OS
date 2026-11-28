# Migration Roadmap, Module Priority Matrix & Risk Register

**Project:** NOS Modernization (CI3 $\rightarrow$ React + TypeScript + shadcn/ui)  
**Status:** Phase 0 Complete — Menunggu Persetujuan Founder untuk Memulai Phase 1 & 2

---

## 1. Implementation Roadmap (Estafet Terkontrol)

| Fase | Fokus Pekerjaan | Deliverable Utama |
|---|---|---|
| **Phase 0** *(Selesai)* | Audit repositori, keamanan, DB, isolasi `/var/www/garuda-cbt` | 3 Dokumen Audit & Arsitektur (`docs/modernization/`) |
| **Phase 1** *(Selesai)* | Verifikasi HTTPS/Cookie/CSRF/Nginx + Spesifikasi Teknis API v1 & Pilot 1 | `04_PHASE1_TECHNICAL_SPECIFICATION.md` |
| **Phase 2 & 3** *(Berikutnya)* | Fondasi Backend `/api/v1/*` (`MY_Security`, `/api/v1/bootstrap`) + Fondasi Frontend React + TS + Vite + Tailwind v4 + `shadcn/ui` di `/app/` | App Shell berjalan di `/app/` menggunakan session Ion Auth |
| **Phase 4A (Pilot 1)** | **Pilot 1:** Migrasi **Dashboard Eksekutif & Radar EWS (`/app/eksekutif`)** ke React + TanStack Query + TanStack Table | Uji E2E penuh (auth, tenant isolation, KPI, CRUD intervensi EWS) |
| **Phase 4B (Pilot 2)** | **Pilot 2:** Migrasi **Studio AI Guru (`/app/ai-studio`)** ke React + `shadcn/ui` | Uji E2E Cascading CP $\rightarrow$ CBT, Generator PPTX/DOCX/SVG/ZIP |
| **Phase 4** | Migrasi Modul Bersih Berdampak Tinggi (Clean Controllers): Kurikulum, Presensi, Keuangan, E-Perpustakaan, PPDB, Portal Ortu/Siswa | Halaman cepat tanpa reload penuh + server-side TanStack Table |
| **Phase 5** | Migrasi Bertahap Modul Legacy (Data Master, E-Learning, CBT Bank Soal & Jadwal) melalui `/api/v1/` bersih | Penggantian endpoint obfuscated dengan API terstruktur |
| **Phase 6** | Migrasi Modul Risiko Tinggi (CBT Ujian Siswa + KaTeX + Audio, Input Rapor JExcel, Cetak Print-Safe) | Ekuivalensi fungsional 100% & benchmark performa |
| **Phase 7** | QA Penuh, Load Testing, Pensiun AdminLTE/jQuery pada modul yang sudah selesai, Release Readiness | Laporan before-after & rollback plan |

---

## 2. Module Migration Priority Matrix

| Prioritas | Kelompok Modul | Status Kode Saat Ini | Kompleksitas | Alasan Prioritas |
|---|---|---|---|---|
| **P1 (Pilot)** | Studio AI Guru (`/aistudio`), Dashboard Eksekutif (`/eksekutif`) | Clean PHP + JSON endpoints sudah ada | Rendah–Sedang | UX paling interaktif, API JSON sudah tersedia, risiko regresi ke sekolah sangat rendah |
| **P2 (High Impact)** | Portal Siswa/Ortu, Presensi & Radar KBM, Keuangan, Kurikulum | Clean PHP (41 controller bersih) | Sedang | Dipakai harian, kode bersih mudah diekspos ke `/api/v1/` |
| **P3 (Core Admin)** | Data Master (`datasiswa`, `dataguru`, `datakelas`, `datamapel`), E-Learning | Obfuscated controller + Clean/Obfuscated model | Sedang–Tinggi | Banyak tabel besar (butuh server-side pagination TanStack Table) |
| **P4 (High Risk)** | CBT Ujian (`Siswa`, `Cbtbanksoal`, `Cbtanalisis`), Rapor (`Rapor`, `Rapormerdeka`, `Bukurapor`) | Obfuscated + Summernote/KaTeX/JExcel/Print CSS | Sangat Tinggi | Timer ujian, autosave jawaban, rumus matematika/Arab, spreadsheet nilai, dan layout cetak F4/A4 |

---

## 3. Risk Register & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| **Salah DB Tenant saat request API** | Kebocoran data antar sekolah | `Api_v1_Controller` wajib mengandalkan konstanta `NOS_TENANT_DB` dari `Saas_bootstrap.php` dan tidak pernah menerima `db_name` / `tenant_id` dari payload frontend. |
| **Perubahan config Nginx/PHP-FPM memengaruhi `/var/www/garuda-cbt`** | Gangguan sistem eksternal terproteksi | Tidak menyentuh `www.conf` PHP-FPM atau vhost `garuda-cbt`; setiap edit vhost `nos` wajib `nginx -t` dan approval eksplisit. |
| **Controller legacy ter-obfuscate sulit dimodifikasi** | Bug pada fitur lama jika diedit langsung | Gunakan *Strangler Pattern*: biarkan controller lama utuh, bangun endpoint `/api/v1/` baru yang bersih untuk frontend React. |
| **Cookie CSRF / Session tidak terkirim dari React** | Error 403 / 401 berulang | Gunakan same-origin `/app/`, aktifkan `credentials: 'include'` di fetch/axios API client, dan baca `nos_csrf_cookie` ke header `X-CSRF-TOKEN`. |

---

## 4. Decisions Requiring Founder Approval (Sebelum Masuk Phase 1 & 2)

1. **URL Path Aplikasi React Baru:** Apakah React SPA ditempatkan di sub-path **`/app/`** (berdampingan dengan UI lama di `/`) sehingga migrasi bisa berjalan mulus modul demi modul?
2. **Hardening Cookie Session:** Persetujuan mengaktifkan `$config['cookie_secure'] = TRUE;` (khusus HTTPS) pada `application/config/config.php`?
3. **Konfirmasi Pilot Module:** Setuju menjadikan **Studio AI Guru (`/aistudio`)** (atau **Dashboard Eksekutif**) sebagai **Pilot Module (Phase 3)** pertama di React + `shadcn/ui`?
4. **Pembaruan Nginx Vhost `nos`:** Persetujuan nantinya untuk menambah blok `location /app` pada `/etc/nginx/sites-available/nos` (hanya untuk vhost `nos`, tanpa menyentuh `garuda-cbt`).
