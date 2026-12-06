# 08 — NOS Data Architecture and Integration Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Note:** Live MySQL schema inspection was `BLOCKED` (user `ubuntu` denied MySQL access); findings below are `OBSERVED` from PHP models, services, `Saas_bootstrap.php`, and SQL migration files.

---

## 1. Multi-Tenancy & Isolation (`OBSERVED`)
- **Database-per-Tenant:** `Saas_bootstrap.php:58-83` resolves `HTTP_HOST` via `nos_saas_master` (`saas_domains -> saas_tenants -> saas_packages`) to `NOS_TENANT_DB` (`nos_t_<kode>`). Tenant data isolation at DB level is structurally strong because tenant tables do not share rows across schools.
- **Upload Isolation:** `Keuangan_files` (`GAP-001`) and `Cbt_files` (`GAP-002`) were recently tenant-isolated (`docs/DEPLOYMENT_2026-12-05_REPORT.md`), alongside `Portal_security`. Other legacy upload paths in obfuscated controllers remain unverified (`UNKNOWN` / legacy risk).

---

## 2. Schema Management & Migration Debt (`OBSERVED`)
- **Minimal Formal Migrations:** Only **1** CodeIgniter migration exists (`application/migrations/20261128000000_create_bk_audit_log.php`) and **2** manual SQL files in `docs/migrations/`, plus 5 CLI scripts in `scripts/`.
- **Pervasive Runtime DDL (`ensureSchema` / `ensureTables` / `ensureTable`):**
  - Executed inside 15+ libraries (`Student_safety_service.php:15`, `Keuangan_byog_service.php:15`, `Keuangan_institution_service.php:19`, `Settings_service.php:31`, `Cbt_service.php:40`, `Rapor_service.php:51`, `Audit_logger.php:27`) and 22+ models (`Presensi_model`, `Keuangan_model`, `Ppdb_model`, `Bk_model`, etc.).
  - **Risks:** Schema changes happen lazily on first HTTP request, creating hidden latency spikes, potential lock contention, and drift between tenants.
- **Observed Schema Drift (`OBSERVED`):**
  - `Audit_logger.php:27-55` creates/inserts `audit_logs` with `(id, user_id, school_id, action, target_type, target_id, metadata_json, ip_address, user_agent, created_at)`, whereas `docs/migrations/20261204_create_audit_logs_table.sql` defines `(id_log, school_id, user_id, username, log_type, ... metadata)`.

---

## 3. Master Data Ownership, Duplication & Consistency (`OBSERVED`)
- **Dual Wali Kelas Source of Truth:** `Rapor_authorization.php:81-101` checks **both** `jabatan_guru` (`id_jabatan = 4`) and `master_kelas.guru_id` to determine homeroom teachers. `Api_v1_master.php:498-503` attempts to keep `jabatan_guru` synced when assigning homeroom teachers, but legacy paths (`Master_model` / `Datakelas` obfuscated) may mutate one without the other.
- **Synthetic Fallback `id_jabatan`:** `Dashboard.php:124` and `Api_v1.php:199` invent `id_jabatan` from Ion Auth groups when `master_guru`/`jabatan_guru` has no row, masking missing master data.
- **Mixed String/JSON Encoding in `jabatan_guru.mapel_kelas`:** `Elearning_authorization.php:46-97` must handle both PHP `serialize()` and JSON formats for teacher-subject-class mappings.
- **Transaction Boundaries:**
  - Modern financial & safety services (`Keuangan_byog_service.php:143-199`, `Keuangan_institution_service.php:385`, `Rapor_wali_service.php:33-40`, `Student_safety_service.php:168-183`) properly use `trans_begin()`/`commit()`/`rollback()` + `SELECT ... FOR UPDATE`.
  - `Ppdb_authorization.php:217-237` uses CI's `trans_start()`/`trans_complete()`, and `Ppdb_model::migrateToMasterSiswa()` creates user/student records inside `trans_start()` without checking `status_bayar` until commit `260c78f`.

---

## 4. Cross-Domain Data Disconnects (`OBSERVED`)
- **Student Finance (`keu_tagihan`, `keu_transaksi`) <-> Institutional BKU (`keu_bku_transaksi`):** Completely decoupled. Collecting SPP/PPDB fees in `Keuangan_money_service` does not generate an income ledger entry in `Keuangan_institution_service`'s BKU; staff must re-enter revenue manually.
- **PPDB (`ppdb_peserta`) <-> Student Master (`master_siswa`):** Connected via one-click `migrateToMasterSiswa()`, but payment verification in PPDB (`ppdb_peserta.status_bayar`) is isolated from `keu_tagihan`/`keu_transaksi`.
- **Sarpras (`sarpras_peminjaman`) <-> Maintenance (`sarpras_perawatan`):** Share `sarpras_inventaris` foreign reference (blocking deletion while active, `Api_v1.php:1503-1508`), but have no automated status transition from damaged return to maintenance ticket.
