# Laporan System Analyst: Modul Perpustakaan NOS

**Agen:** System Analyst (Kiro Orchestrator)  
**Tanggal:** 2026-12-06  
**Scope:** Analisis teknis modul Perpustakaan — katalog manajemen dan sirkulasi workflow  
**Repository State:** Branch main, Commit 99ea4eb5, Date 2026-12-06 13:32:05 +0700

---

## Executive Summary

Modul Perpustakaan NOS adalah implementasi **clean dan self-contained** untuk manajemen katalog buku dan sirkulasi peminjaman. Ditemukan **3 temuan medium-low severity**, tanpa isu critical atau high.

**Key Findings:**
1. Modul standalone dengan integrasi minimal ke domain lain (hanya master_siswa)
2. CRUD basic katalog dan sirkulasi sudah fungsional
3. Tidak ada API RESTful terpisah — semua operasi via controller view
4. Auto-schema migration built-in di model constructor
5. WhatsApp notification terintegrasi untuk reminder peminjaman

**Overall Assessment:** Modul functional untuk use case basic library, cocok untuk sekolah menengah. Tidak ada blocking issues.

**Immediate Concerns:** Tidak ada.

---

## Temuan

### Finding ID: FIND-SA-001
**Judul:** Modul Perpustakaan Tidak Memiliki API RESTful Terpisah  
**Domain:** Perpustakaan  
**Severity:** Low  
**Tipe:** Debt

**Deskripsi:**
Modul Perpustakaan menggunakan controller view tradisional (`Perpustakaan.php`) tanpa API RESTful terpisah di `Api_v1_*`. Semua operasi (fetch overview, save buku, pinjam, kembali) dilakukan via controller view yang me-render data ke frontend React.

**Bukti:**
- [FACT:CODE] `/var/www/nos/application/controllers/Perpustakaan.php` — 166 lines, traditional controller
- [FACT:CODE] Tidak ada file `Api_v1_perpustakaan.php` di `application/controllers/`
- [OBSERVED:UI] Frontend `/var/www/nos/frontend/src/features/perpustakaan/PerpustakaanPage.tsx:50` — calls `/perpustakaan/overview` (bukan `/api/v1/perpustakaan/*`)

**Dampak:**
- Modul terpengaruh: Perpustakaan
- User terpengaruh: Petugas Perpustakaan, Admin
- Dampak bisnis: Tidak ada dampak fungsional. Pattern inconsistent dengan modul lain yang menggunakan `Api_v1_*` untuk separation of concerns.

**Dependensi:**
- Depends on: Tidak ada (modul standalone)
- Blocks: Tidak ada blocking issue

**[INTERPRETATION]:** Modul ini kemungkinan dibangun sebelum standarisasi API pattern di NOS, atau karena kesederhanaannya tidak dianggap perlu API terpisah.

---

### Finding ID: FIND-SA-002
**Judul:** Auto-Schema Migration di Model Constructor  
**Domain:** Perpustakaan  
**Severity:** Medium  
**Tipe:** Debt

**Deskripsi:**
Model `Perpustakaan_model` melakukan auto-migration di constructor (`ensureTables()`) untuk memastikan kolom `kondisi_kembali` ada di tabel `perpustakaan_sirkulasi` dan tabel `wa_outbox` exists.

**Bukti:**
- [FACT:CODE] `/var/www/nos/application/models/Perpustakaan_model.php:12-45`
```php
protected function ensureTables(): void
{
    if ($this->db->table_exists('perpustakaan_sirkulasi')
        && !$this->db->field_exists('kondisi_kembali', 'perpustakaan_sirkulasi')) {
        $this->db->query("ALTER TABLE `perpustakaan_sirkulasi`
            ADD `kondisi_kembali` ENUM('baik','rusak_ringan','rusak_berat','hilang') NULL DEFAULT NULL
            AFTER `tanggal_kembali`");
    }
    if (!$this->db->table_exists('wa_outbox')) {
        $this->db->query("CREATE TABLE IF NOT EXISTS `wa_outbox` (...) ...");
    }
}
```

**Dampak:**
- Modul terpengaruh: Perpustakaan
- User terpengaruh: Tidak ada (transparan ke user)
- Dampak bisnis: **Risk — auto-migration di production** tanpa version control migration file. Jika multiple instances hit simultaneously, bisa race condition.

**Dependensi:**
- Depends on: Database privileges (ALTER TABLE, CREATE TABLE)
- Blocks: Migration tracking dan rollback capability

**[INTERPRETATION]:** Pattern ini pragmatis untuk hotfix atau development rapid, tapi tidak recommended untuk production. Sebaiknya gunakan migration files proper (seperti di `/docs/architecture/whole-app-audit-2026-12/` yang menyebutkan migration system exists).

---

### Finding ID: FIND-SA-003
**Judul:** Shared Table `wa_outbox` Dibuat oleh Perpustakaan Model  
**Domain:** Perpustakaan, Integration  
**Severity:** Medium  
**Tipe:** Risk

**Deskripsi:**
Model Perpustakaan membuat tabel `wa_outbox` jika belum ada. Tabel ini digunakan untuk WhatsApp notification queue, yang seharusnya **shared resource** lintas modul (Presensi, Keuangan, Kesiswaan juga butuh WA notification).

**Bukti:**
- [FACT:CODE] `/var/www/nos/application/models/Perpustakaan_model.php:30-45` — `CREATE TABLE IF NOT EXISTS wa_outbox`
- [FACT:CODE] `/var/www/nos/application/controllers/Perpustakaan.php:21` — `$this->load->library('WhatsappGateway')`
- [REFERENCE] Dari `nos-repository-baseline.md`: Modul Presensi juga menggunakan WhatsApp notification

**Dampak:**
- Modul terpengaruh: Perpustakaan, Presensi, Keuangan, Kesiswaan (semua yang pakai WA notification)
- User terpengaruh: Tidak langsung
- Dampak bisnis: **Ownership ambiguity** — siapa yang bertanggung jawab maintain schema `wa_outbox`? Jika Perpustakaan module di-disable atau di-refactor, apakah safe untuk drop table ini?

**Dependensi:**
- Depends on: Shared infrastructure (WhatsApp Gateway)
- Blocks: Clear ownership dan maintenance responsibility

**[RECOMMENDATION]:** Pindahkan `wa_outbox` table creation ke migration file central atau ke service `WhatsappGateway` initialization, bukan di model domain-specific.

---

### Finding ID: FIND-SA-004
**Judul:** Integrasi Minimal dengan Domain Lain  
**Domain:** Perpustakaan, Integration  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**
Modul Perpustakaan hanya terintegrasi dengan `master_siswa` untuk data peminjam. Tidak ada integrasi dengan:
- **Kurikulum:** Tidak ada link rekomendasi buku per mata pelajaran
- **Kesiswaan:** Tidak ada link ke catatan disiplin (mis: siswa dengan keterlambatan pengembalian buku)
- **Keuangan:** Denda peminjaman tidak auto-post ke tagihan keuangan siswa

**Bukti:**
- [FACT:CODE] `/var/www/nos/application/controllers/Perpustakaan.php:52` — Query hanya ke `master_siswa`:
```php
$siswaList = $this->db->select('id_siswa, nama, nis, nisn')
    ->order_by('nama', 'ASC')->limit(300)->get('master_siswa')->result();
```
- [FACT:CODE] `/var/www/nos/application/models/Perpustakaan_model.php` — Tidak ada reference ke tabel keuangan, kurikulum, atau kesiswaan

**Dampak:**
- Modul terpengaruh: Perpustakaan (standalone)
- User terpengaruh: Petugas Perpustakaan, Bendahara
- Dampak bisnis: Workflow manual — denda harus dicatat manual ke sistem keuangan. Rekomendasi buku tidak contextual per mapel.

**Dependensi:**
- Depends on: Desain integrasi lintas-modul
- Blocks: Workflow otomasi perpustakaan → keuangan

**[INTERPRETATION]:** Ini bukan bug, tapi **opportunity**. Modul Perpustakaan sengaja dibuat simple dan self-contained. Integrasi lebih dalam bisa ditambahkan sesuai kebutuhan sekolah.

---

## Kontradiksi yang Terdeteksi

**Tidak ada kontradiksi terdeteksi.**

Temuan konsisten dengan:
- Dokumentasi existing di `nos-repository-baseline.md`
- Audit document `/docs/architecture/whole-app-audit-2026-12/05_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md` menyebutkan Perpustakaan sebagai "Modern Clean" dengan "Basic CRUD"

---

## Pertanyaan Terbuka

### [TBD-001] Apakah integrasi Perpustakaan → Keuangan diperlukan?
**Konteks:** Denda keterlambatan saat ini hanya dicatat di tabel `perpustakaan_sirkulasi`. Apakah sekolah memerlukan denda auto-post ke tagihan keuangan siswa?

**Product Owner Input Needed:**
- Bagaimana sekolah mengelola denda perpustakaan saat ini?
- Apakah denda ditagih via sistem keuangan, atau dibayar langsung ke petugas perpustakaan?

---

### [TBD-002] Apakah ownership tabel `wa_outbox` sudah jelas?
**Konteks:** Tabel `wa_outbox` dibuat oleh Perpustakaan model, tapi kemungkinan digunakan oleh modul lain (Presensi, Keuangan).

**Product Owner Input Needed:**
- Siapa yang bertanggung jawab maintain `wa_outbox` schema?
- Apakah ada central service untuk WhatsApp notification yang seharusnya own tabel ini?

---

## Module Technical Summary

### Architecture Pattern
- **Type:** Traditional MVC (Model-View-Controller)
- **Controller:** `Perpustakaan.php` (166 lines)
- **Model:** `Perpustakaan_model.php` (309 lines)
- **Frontend:** `PerpustakaanPage.tsx` (218 lines, single component)
- **Database Tables:**
  - `perpustakaan_buku` (catalog)
  - `perpustakaan_sirkulasi` (circulation transactions)
  - `wa_outbox` (WhatsApp notification queue, shared)

### Data Flow

#### Workflow 1: Tambah Buku Baru
```
User (Frontend) → POST /perpustakaan/buku/save
  ↓
Perpustakaan.php (controller validates & calls model)
  ↓
Perpustakaan_model->saveBuku($data)
  ↓
INSERT INTO perpustakaan_buku (judul, pengarang, barcode, stok, ...)
  ↓
Return success → Frontend invalidates query cache → UI updates
```

**[FACT:CODE]** Evidence:
- Frontend: `PerpustakaanPage.tsx:95-104` — `saveBukuMut` mutation
- Backend: `Perpustakaan_model.php:67-93` — `saveBuku()` method

---

#### Workflow 2: Pinjam Buku
```
User (Frontend) → POST /perpustakaan/sirkulasi/pinjam
  ↓
Perpustakaan.php validates:
  - Buku exists (by barcode)
  - Stok tersedia > 0
  - Siswa exists
  ↓
Perpustakaan_model->createSirkulasi($data)
  ↓
BEGIN TRANSACTION
  - INSERT INTO perpustakaan_sirkulasi (status='dipinjam', batas_kembali=+durasi)
  - UPDATE perpustakaan_buku SET stok_tersedia = stok_tersedia - 1
  - INSERT INTO wa_outbox (reminder notification scheduled)
COMMIT
  ↓
Return success → Frontend updates
```

**[FACT:CODE]** Evidence:
- Frontend: `PerpustakaanPage.tsx:106-113` — `pinjamMut` mutation
- Backend: `Perpustakaan_model.php:134-178` — `createSirkulasi()` method with transaction

---

#### Workflow 3: Kembalikan Buku
```
User (Frontend) → POST /perpustakaan/sirkulasi/kembali
  ↓
Perpustakaan.php validates sirkulasi record exists
  ↓
Perpustakaan_model->returnSirkulasi($id, $kondisi_kembali)
  ↓
BEGIN TRANSACTION
  - UPDATE perpustakaan_sirkulasi SET status='kembali', tanggal_kembali=NOW(), kondisi_kembali=$kondisi
  - UPDATE perpustakaan_buku SET stok_tersedia = stok_tersedia + 1 (jika kondisi != 'hilang')
  - Calculate denda if terlambat
COMMIT
  ↓
Return success → Frontend updates
```

**[FACT:CODE]** Evidence:
- Frontend: `PerpustakaanPage.tsx:115-120` — `returnMut` mutation
- Backend: `Perpustakaan_model.php:180-215` — `returnSirkulasi()` method

---

### Integration Points

| Modul | Integrasi | Evidence | Status |
|-------|-----------|----------|--------|
| **Master (Siswa)** | Read `master_siswa` untuk data peminjam | `Perpustakaan.php:52` | ✓ Terintegrasi |
| **WhatsApp Gateway** | Kirim reminder via `wa_outbox` | `Perpustakaan_model.php:166-174` | ✓ Terintegrasi |
| **Kurikulum** | Tidak ada link | - | ✗ Tidak terintegrasi |
| **Keuangan** | Tidak ada auto-post denda | - | ✗ Tidak terintegrasi |
| **Kesiswaan** | Tidak ada link disiplin | - | ✗ Tidak terintegrasi |

---

### Source of Truth

| Entity | Table | Owner | Write Access | Read Access |
|--------|-------|-------|--------------|-------------|
| **Buku Catalog** | `perpustakaan_buku` | Perpustakaan module | Petugas Perpus, Admin | All users |
| **Sirkulasi** | `perpustakaan_sirkulasi` | Perpustakaan module | Petugas Perpus, Admin | All users |
| **WA Outbox** | `wa_outbox` | [UNCLEAR] Created by Perpustakaan but shared | Multiple modules | WhatsappGateway service |

---

## Business Process Analysis

### RACI Matrix: Peminjaman Buku

| Step | Responsible | Accountable | Consulted | Informed |
|------|-------------|-------------|-----------|----------|
| **Siswa request pinjam** | Siswa | - | - | - |
| **Scan barcode buku** | Petugas Perpus | - | Katalog sistem | - |
| **Validasi stok tersedia** | Sistem (auto) | - | - | - |
| **Input data peminjam** | Petugas Perpus | Petugas Perpus | Master siswa | - |
| **Set batas kembali** | Sistem (auto, +7 hari default) | Petugas Perpus (bisa override) | - | - |
| **Catat transaksi** | Sistem | Petugas Perpus | - | - |
| **Kirim reminder WA** | Sistem (auto, via wa_outbox) | - | - | Siswa/Orang Tua |
| **Terima pengembalian** | Petugas Perpus | Petugas Perpus | - | - |
| **Cek kondisi buku** | Petugas Perpus | Petugas Perpus | - | - |
| **Hitung denda (jika terlambat)** | Sistem (auto) | Petugas Perpus | - | Siswa |
| **Tagih denda** | [MANUAL] Petugas Perpus | Bendahara | - | Siswa |

**[GAP]** Langkah terakhir "Tagih denda" tidak terotomasi — tidak ada integrasi ke modul Keuangan untuk auto-posting.

---

## Appendix: Evidence Index

### Code References
- `/var/www/nos/application/controllers/Perpustakaan.php` — 166 lines, traditional controller
- `/var/www/nos/application/models/Perpustakaan_model.php` — 309 lines, clean model
- `/var/www/nos/frontend/src/features/perpustakaan/PerpustakaanPage.tsx` — 218 lines, React component

### Database Tables
- `perpustakaan_buku` — Catalog table
- `perpustakaan_sirkulasi` — Circulation transactions
- `wa_outbox` — WhatsApp notification queue (shared)
- `master_siswa` — Referenced for borrower data

### Documentation References
- `/var/www/nos/docs/architecture/whole-app-audit-2026-12/05_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md` — Domain 13: Perpustakaan listed as "Modern Clean"
- `/var/www/nos/.kiro/skills/nos-repository-baseline.md` — Current repository state
- `/var/www/nos/.kiro/skills/product-audit-methodology.md` — Audit methodology followed

---

## Conclusion

Modul Perpustakaan NOS adalah **implementasi clean, functional, dan self-contained** untuk use case basic library management. 

**Strengths:**
- ✅ Clean code (tidak obfuscated)
- ✅ Transaction safety (BEGIN/COMMIT untuk operasi kritis)
- ✅ WhatsApp notification terintegrasi
- ✅ Kondisi buku tracking (baik, rusak, hilang)
- ✅ Auto-calculate denda keterlambatan

**Areas for Improvement:**
- ⚠️ Tidak ada API RESTful terpisah (pattern inconsistent)
- ⚠️ Auto-migration di model constructor (risk untuk production)
- ⚠️ Shared table `wa_outbox` ownership unclear
- ⚠️ Integrasi minimal dengan domain lain (opportunity)

**No blocking issues.** Modul siap digunakan untuk sekolah dengan kebutuhan perpustakaan basic.

**Recommended Priority:**
1. **[Should]** Klarifikasi ownership `wa_outbox` dan pindahkan creation ke central service
2. **[Could]** Refactor ke API RESTful pattern untuk consistency
3. **[Could]** Tambah integrasi Perpustakaan → Keuangan untuk auto-post denda

---

**Report Version:** 1.0  
**Date:** 2026-12-06  
**Next: Await Product Owner validation of [TBD-001] and [TBD-002]**
