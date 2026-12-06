# NOS Repository Baseline

**Living Document — Diperbarui setiap ada perubahan repository signifikan**

**Last Verified:** 2026-12-06 22:15 UTC+7  
**Inspector:** System verification procedure  
**Repository:** `/var/www/nos`

## REPOSITORY STATE

```
Branch: main
Commit: 99ea4eb5c5fe32b405c8b2e60c678cdc51031727
Author: NOS Development
Date: 2026-12-06 13:32:05 +0700

Recent commits:
- 99ea4eb: refactor(ux): replace cluttered 3-panel KurikulumPage with calm 4-step teacher pipeline
- b721d78: feat(pipeline): bind 100% Bank CP to master_mapel
- 20d4e75: feat(ux): embed inline CP picker
- c8e7026: feat(knowledge): seed kurikulum_cp_bank from cp-rag-database-v2.1
- a4143ad: feat(knowledge): extract 7KAIH, KOSP & 12 Panduan Mapel
```

## CODEBASE INVENTORY

[VERIFIED 2026-12-06 22:15 UTC+7]

| Komponen | Jumlah | Bukti |
|----------|--------|-------|
| Backend controllers | 125 files | `find application/controllers -name "*.php" \| wc -l` |
| Backend models | 46 files | `find application/models -name "*.php" \| wc -l` |
| Frontend TS/TSX | 221 files | `find frontend/src -name "*.ts*" \| wc -l` |
| Frontend features | 27 directories | `ls -1d frontend/src/features/*/` |

## TECH STACK

[VERIFIED dari package.json, composer.json, config files]

### Backend
- PHP: 8.1.34 (CLI) — `php -v`
- Framework: CodeIgniter 3 — `composer.json`, `system/core/CodeIgniter.php`
- Database: MySQL via mysqli — `application/config/database.php:14`
- Dependencies: phpoffice/phpspreadsheet, phpoffice/phpword, dompdf

### Frontend
- Runtime: Node v22.23.5, npm 10.9.9 — `node -v`, `npm -v`
- Framework: React 18.3.1 — `frontend/package.json:11`
- Language: TypeScript 5.6.3 — `frontend/package.json:28`
- Build: Vite 5.4.10 — `frontend/package.json:30`
- Styling: Tailwind CSS 4.0.0 — `frontend/package.json:20`
- State: @tanstack/react-query 5.59.0 — `frontend/package.json:12`
- Routing: react-router-dom 6.27.0 — `frontend/package.json:19`
- Forms: react-hook-form 7.53.0 + zod 3.23.8 — `frontend/package.json:18,22`

## FRONTEND FEATURE MODULES

[VERIFIED 2026-12-06 22:15 UTC+7]

27 direktori fitur:
```
ai-studio, bk, cbt, cbt_v2, eksekutif, elearning, home, humas,
kesiswaan, keuangan, keuangan-institusi, kurikulum, master,
operasional, orangtua, perpustakaan, portal, presensi, public,
rapor, saasowner, sarpras, sdm, settings, siswa, users, webprofile
```

## BUSINESS DOMAIN MAP

[REFERENCE: /docs/architecture/whole-app-audit-2026-12/05_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md]

20 domain bisnis teridentifikasi dalam dokumen audit tanggal 2026-12-06:
1. Akademik (Master, Buku Induk, Eksekutif)
2. Kurikulum
3. E-Learning & Jadwal
4. CBT (Legacy + cbt_v2)
5. Rapor
6. Kesiswaan (PKL, Disiplin, Safety/TPPK)
7. BK
8. SDM/GTK
9. Presensi & KBM
10. Sarpras
11. Keuangan (Siswa & Institusi)
12. Persuratan/Operasional
13. Perpustakaan
14. PPDB & Alumni
15. Humas & Webprofile
16. Orang Tua
17. Siswa
18. Administrasi/Settings/Users
19. SaaS Management (Owner)
20. AI Studio & Intelligence Prompt

[CATATAN] Dokumen audit berdasarkan commit 260c78f (4 commit di belakang current 99ea4eb)

## DOKUMENTASI AUDIT YANG ADA

[VERIFIED 2026-12-06 22:15 UTC+7]

### Audit Komprehensif (2026-12-06)
Lokasi: `/docs/architecture/whole-app-audit-2026-12/`
12 dokumen:
1. 01_CURRENT_STATE_EXECUTIVE_SUMMARY.md
2. 02_REPOSITORY_AND_TECHNICAL_INVENTORY.md
3. 03_PRODUCT_UX_AUDIT.md
4. 04_APPLICATION_ARCHITECTURE_AUDIT.md
5. 05_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md
6. 06_IDENTITY_AUTHORIZATION_AUDIT.md
7. 07_CONFIGURATION_AND_EXTENSIBILITY_AUDIT.md
8. 08_DATA_AND_INTEGRATION_AUDIT.md
9. 09_WORKFLOW_AND_SERVICE_AUDIT.md
10. 10_HARDCODE_AND_TECHNICAL_DEBT_REGISTER.md
11. 11_SECURITY_AND_QUALITY_AUDIT.md
12. 12_GAP_AND_CHANGE_IMPACT_ANALYSIS.md

Audit commit: 260c78f (4 commit di belakang current)

### Dokumentasi Lain
- /docs/NOS_MASTER_CONTEXT.md — konteks bisnis, pricing
- /docs/IMPLEMENTATION_ROADMAP_2026-12.md — roadmap
- /docs/architecture/ppdb-rbac/ — desain PPDB RBAC (14 docs)
- /docs/cbt_v2/ — rencana rebuild CBT v2
- /docs/nos-intelligence-prompt/ — spek Intelligence Prompt

## KONFIGURASI KIRO YANG ADA

[VERIFIED 2026-12-06 22:15 UTC+7]

### Workspace-level (/var/www/nos/.kiro/)

**Skills:**
- database-migrate.md
- docker-manage.md
- frontend-build.md
- php-lint.md
- routing-test.md

**Steering:**
- deployment-checklist.md
- multi-tenant-security.md
- nos-context.md

**Hooks:**
- [UNKNOWN] — direktori ada, isi belum diinspeksi

### User-level (/home/ubuntu/.kiro/)

**Skills:**
- nos-development.md (dibuat oleh sesi sebelumnya)

## POLA TEKNIS YANG DIKETAHUI

[REFERENCE: Dokumen audit + inspeksi kode]

### Isolasi Multi-Tenant
- Bootstrap: `application/core/Saas_bootstrap.php` menetapkan `NOS_TENANT_DB`
- Config database: `application/config/database.php` membaca konstanta `NOS_TENANT_DB`
- Database per-tenant: `nos_t_<kode_sekolah>`

### Authentication & Authorization
- Legacy: `Ion_auth_model` (obfuscated)
- Modern: `*_authorization` services (clean)
- Contoh: `Ai_authorization`, `Ppdb_authorization`, `Kurikulum_authorization`

### Arsitektur API
- RESTful di bawah controller `Api_v1_*`
- Monolitik: Beberapa routes di `Api_v1.php` (file besar)
- Domain-specific: `Api_v1_kurikulum`, `Api_v1_rapor`, `Api_v1_keuangan`, dll.

### Frontend Data Fetching
- Library: `@tanstack/react-query`
- API wrapper: `frontend/src/lib/api-client.ts` → fungsi `apiFetch()`
- Pattern: `useQuery({ queryKey, queryFn })`

## GAP YANG DIKETAHUI (dari audit existing)

[REFERENCE: /docs/architecture/whole-app-audit-2026-12/]

### Kualitas Kode
- 53 controller terobfuscate (legacy AdminLTE)
- 12 model terobfuscate (Master_model, Cbt_model, Rapor_model, Ion_auth_model, dll.)
- File besar: Saas_backoffice_service (5,432 LOC), SaasOwnerPage.tsx (3,073 LOC)

### Gap Integrasi
- Pembayaran siswa (Keuangan) tidak auto-post ke BKU Institusi — proses manual
- Frontend cbt_v2 sudah dibangun tapi belum di-route — migrasi tidak lengkap

### Gap UI
- Admin PPDB masih menggunakan PHP views legacy — tidak ada React admin UI
- Sarpras memiliki CRUD basic — tidak ada workflow approval multi-stage

### Gap Dokumentasi
- Checklist roadmap di /docs/IMPLEMENTATION_ROADMAP_2026-12.md mungkin usang relatif terhadap commit aktual

## UPDATE PROTOCOL

Dokumen baseline ini harus diupdate ketika:
1. Commit major mengubah arsitektur atau struktur modul
2. Dokumen audit baru dibuat
3. Versi tech stack berubah signifikan
4. Domain bisnis baru ditambahkan

Prosedur update:
1. Jalankan perintah verifikasi
2. Update jumlah dan referensi commit
3. Referensikan dokumen audit baru
4. Tandai baseline sebelumnya dengan label `[SUPERSEDED]`

## USAGE BY AGENTS

Agen harus:
1. Periksa baseline ini SEBELUM melakukan investigasi baru
2. Referensikan dokumen audit yang ada alih-alih menemukan ulang
3. Bangun di atas temuan, jangan duplikasi
4. Update baseline ini setelah perubahan repository signifikan
5. Flag jika baseline sudah usang relatif terhadap commit saat ini
