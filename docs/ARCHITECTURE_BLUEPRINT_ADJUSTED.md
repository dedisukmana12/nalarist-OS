# Cetak Biru Arsitektur & Transformasi Antarmuka NOS (Adjusted to Codebase)

Dokumen ini mengadaptasi **Cetak Biru Rencana Arsitektur dan Transformasi Antarmuka Nalarist OS (NOS)** agar selaras 100% dengan fondasi aktual repositori `/var/www/nos` (*coexistence refactoring*), sehingga seluruh inovasi UI/UX, Rantai Pedagogis 13 Tahap, AI Terkelola, dan Kepatuhan Regulasi dapat diadopsi tanpa merusak layanan yang sudah berjalan.

---

## 1. Prinsip Coexistence & Guardrails Repositori

1. **Multi-Tenancy Database-per-Tenant (Eksisting)**:
   - Setiap tenant memiliki database terpisah (`nos_t_{kode}`) yang di-resolve per request oleh `application/core/Saas_bootstrap.php` melalui `nos_saas_master` (`saas_domains -> saas_tenants -> saas_packages`) dan diekspos sebagai konstanta `NOS_TENANT_DB`, `NOS_TENANT_CODE`, dan `NOS_TENANT_FEATURES`.
   - **Jangan** mengubah ke *shared-database row-level* atau memaksa kolom `tenant_id` pada tabel tenant eksisting.
2. **Backend REST API Engine (`Api_v1_*.php`)**:
   - Seluruh endpoint modern berada di `application/controllers/Api_v1_*.php` menggunakan `Api_v1_controller_trait` (auth, RBAC, feature gate, CSRF, JSON envelope `{success, data, message, meta}`).
   - Penambahan fitur baru (Briefing Pagi, Prompt Studio ber-guiderail, Stealth SOS) memperluas `Api_v1_ai.php`, `Api_v1_intelligence_prompt.php`, `Api_v1_safety.php`, serta routing di `application/config/routes.php`.
3. **Frontend Stack Aktif (React 18 + TypeScript 5 + Vite 5 + Tailwind CSS v4)**:
   - Sumber kode di `frontend/src/`, output build di `/var/www/nos/app/`.
   - Seluruh komponen baru (`GlobalHeader`, `WaffleLauncher` 9-titik, `SettingsHub` modal/drawer, `TriPanelWorkspace`, `MorningBriefingCard`, `StealthSOS`) dibangun sebagai komponen React/TS di `frontend/src/`, melanjutkan `AppShell.tsx`, `CommandPalette.tsx`, `navigation.ts`, dan `HomeLauncherPage.tsx`.
4. **Golden Rules Operasional**:
   - **Jangan sentuh** 53 controller/model legacy ter-obfuscate (`goto` + hex/oktal).
   - **Jangan restart** `nginx`, `php-fpm`, atau `mariadb` secara sepihak (shared server).
   - **Wajib jaga permission file**: setiap file PHP/JS/build yang ditulis harus readable oleh `www-data` (`chmod 644` untuk file, `755` untuk direktori).

---

## 2. Empat Wilayah Ruang Lingkup (Domain-Aware via `Saas_bootstrap.php`)

| Wilayah | Pola Host Eksisting / Konfigurabel | Pengguna Utama | Fokus Layanan |
|---|---|---|---|
| **I. Konsol SaaS Owner** | `owner.nalarist-os.duckdns.org` (via `NOS_IS_OWNER`) | Superadmin / Platform Owner | Provisioning tenant, paket, billing B2B/SIPLah, kuota AI, audit log |
| **II. Dasbor Satuan Pendidikan** | `{tenant}.nalarist-os.duckdns.org/app/` | Operator, Guru, Wali Kelas, Guru Wali, BK, TU, Waka, Kepsek | Rantai pedagogis 13 tahap, CBT, Keuangan BKU BOSP, TU, Sarpras, Humas |
| **III. Portal Komunitas & Eksternal** | `{tenant}.nalarist-os.duckdns.org/app/siswa`, `/orangtua`, PWA | Siswa, Orang Tua/Wali, Alumni | Ruang CBT siswa, PWA presensi & izin (`manifest-parent.json`, `sw-parent.js`), Stealth SOS |
| **IV. Portal Publik (CMS)** | `nalarist-os.duckdns.org` & `{tenant}.nalarist-os.duckdns.org` | Masyarakat, Calon Pendaftar, DUDI | Landing SaaS, profil sekolah berfilter Parental Consent, PPDB/SPMB, verifikator QR |

---

## 3. Antarmuka Google Enterprise: Nol Redundansi Menu & Tri-Panel

### 3.1. Global Header (56px) + Waffle App Launcher (9-Titik)
- **Kiri**: Logo/identitas aplikasi + nama sekolah aktif + tombol cepat kembali ke Home (`/`).
- **Tengah**: **Universal Omnibox** (`/` atau `Ctrl/Cmd+K`) terhubung ke `CommandPalette.tsx`.
- **Kanan**:
  - Tombol **9-Titik Waffle App Launcher** (`popover` grid 3 kolom, maksimal 2 tingkat) berisi area **Favorit / Tugas Utama** + 5 Suite layanan yang difilter otomatis oleh `availableNavigation(boot)`:
    1. **Suite 1 — Pedagogi, Asesmen & Pembelajaran** (`/kurikulum`, `/elearning`, `/cbt`, `/rapor`, `/ai-studio`)
    2. **Suite 2 — Kesiswaan, Perwalian & Layanan Pastoral** (`/presensi`, `/bk`, `/kesiswaan`, `/perpustakaan`)
    3. **Suite 3 — Tata Usaha, Keuangan & Sarpras** (`/operasional`, `/sdm`, `/keuangan`, `/keuangan-institusi`, `/sarpras`)
    4. **Suite 4 — Humas, Komite & Kemitraan** (`/humas`, `/webprofile`)
    5. **Suite 5 — Fondasi, Pimpinan & Pengaturan** (`/master`, `/users`, `/eksekutif`)
  - Ikon **Roda Gigi (`⚙️`)** hanya dirender untuk peran dengan akses `settings` (Admin/Operator, Kepala TU, Kepsek), membuka `/pengaturan` (atau modal cepat) agar konfigurasi lembaga terisolasi dari ruang kerja harian guru.
  - Tombol **Tema (Dark/Light)**, badge **Periode Aktif**, dan **Avatar Profil** (identitas, role/jabatan gabungan otomatis, dan Logout `/auth/logout`).

### 3.2. Ruang Kerja Tiga Panel Reaktif (`TriPanelWorkspace`)
Komponen layout reusable di `frontend/src/components/ui/TriPanelWorkspace.tsx` (`min-h-[calc(100vh-56px)]`) yang dapat diadopsi bertahap oleh modul tanpa memaksa perubahan serentak pada 22+ modul eksisting:
- **Panel Kiri (300px, collapsible ke rail ikon 48px)**: Konteks data modul aktif (jenjang vs kelas paralel, pohon 13 tahap, daftar siswa perwalian, atau kategori kas).
- **Panel Tengah (fluid)**:
  - *Morning Briefing / Summary Card* (collapsible, maks 20–25% tinggi layar, dengan tombol suara `window.speechSynthesis` id-ID & 2–3 action chips).
  - Kanvas kerja utama (tabel/form/editor).
  - Opsional *sticky bottom prompt bar* untuk modul berbantuan AI.
- **Panel Kanan (360px, collapsible ke rail ikon 48px)**: Studio pratinjau dokumen/artefak real-time & tombol pengesahan manusia (*Human-in-the-Loop*).
- **Responsif Mobile/Tablet**: Panel Tengah menjadi tampilan utama, Panel Kiri menjadi slide-over drawer, Panel Kanan menjadi tab/sheet pratinjau.

---

## 4. Peta Jalan Implementasi Bertahap

### Fase 1 — Kerangka AppShell, Waffle Launcher 9-Titik, & Komponen `TriPanelWorkspace`
- [x] Audit `AppShell.tsx`, `navigation.ts`, `CommandPalette.tsx`, `HomeLauncherPage.tsx`.
- [ ] Upgrade `AppShell.tsx`:
  - Tinggi header presisi `56px` (`h-14`).
  - Tambahkan `WaffleLauncher` popover 9-titik dengan 5 Suite terstruktur berdasarkan `availableNavigation(boot)`.
  - Isolasi ikon Roda Gigi (`⚙️`) ke `/pengaturan` hanya untuk pengguna dengan akses `settings`.
  - Pertahankan seluruh rute `/app/*` eksisting dan `HomeLauncherPage` agar nol regresi.
- [ ] Tambahkan komponen reusable `TriPanelWorkspace.tsx` di `frontend/src/components/ui/` untuk mulai dipakai di modul baru/prioritas (`cbt_v2`, `kurikulum`, `ai-studio`).
- [ ] Verifikasi `npm run build` di `frontend/` -> `/var/www/nos/app/`.

### Fase 2 — Migrasi DB Inkremental Per-Tenant, Rantai 13 Tahap, & AI Terkelola
- Migrasi SQL relasional 13 tahap per DB tenant (`nos_t_*`), selaras dengan fondasi `cbt_v2`.
- Endpoint `Api_v1_ai` / `Api_v1_intelligence_prompt` untuk:
  - *Morning Briefing* multi-peran dari data riil tenant.
  - *Prompt Studio* ber-guiderail PROMES & Modul Ajar guru.
- Pemisahan RBAC eksplisit **Guru Wali** vs **Wali Kelas** (Permendikdasmen 11/2025).

### Fase 3 — CBT AI *Human-in-the-Loop*, Non-KBM Terpadu, & Stealth SOS
- Integrasi evaluasi esai `PENDING_TEACHER_APPROVAL` di `cbt_v2` / `Api_v1_cbt.php`.
- Adopsi `TriPanelWorkspace` pada modul Tata Usaha, BKU BOSP (PMK 58/2022), Sarpras QR, Humas/IKAMA, dan Pre-Sync Sanitizer Dapodik/EMIS 4.0.
- Ekstensi `Api_v1_safety.php` + komponen PWA React untuk *Shake-to-Alert* & *Stealth Witness* (`Zero Local Footprint`, enkripsi AES-256, alert ke `wa_bridge/`).
