# Database & Data Map

| Field | Value |
|---|---|
| Status | Static schema/source map; live database is unverified and not queried |
| Version | 1.2 |
| Generated | 2026-12-03 (Asia/Jakarta) |
| Repository commit | `d70f41bc32a53818028b2dd6c8bc8d93a19ee45e` |
| Environment | Unknown; no credentials/config values read, no connection made |
| Related IDs | DB-001..071; API-001..; MOD-001..026 |

## Evidence and boundary

- `assets/app/db/database.json` is a static JSON schema descriptor with 71 table keys and 778 declared column descriptors.
- `application/config/database.example.php` identifies MySQLi as the example driver and contains placeholder database settings. It is not evidence of the actual active database.
- `application/migrations/` contains one tracked migration: `20261128000000_create_bk_audit_log.php`.
- 43 model PHP files, 90 first-party library/service files, 122 controllers and 324 PHP view templates were counted. Runtime schema may include tables not represented in the JSON file.
- Backup archives are present but were not opened. Database services were running, but no SQL connection or read/write query was performed.

## Static schema catalogue

The IDs below are stable QA IDs for tables in the checked-in JSON catalogue only. They are not confirmed live-table IDs.

| DB ID | Table | DB ID | Table |
|---|---|---|---|
| DB-001 | `api_setting` | DB-002 | `api_token` |
| DB-003 | `buku_induk` | DB-004 | `bulan` |
| DB-005 | `cbt_bank_soal` | DB-006 | `cbt_durasi_siswa` |
| DB-007 | `cbt_jadwal` | DB-008 | `cbt_jenis` |
| DB-009 | `cbt_kelas_ruang` | DB-010 | `cbt_kop_absensi` |
| DB-011 | `cbt_kop_berita` | DB-012 | `cbt_kop_kartu` |
| DB-013 | `cbt_nilai` | DB-014 | `cbt_nomor_peserta` |
| DB-015 | `cbt_pengawas` | DB-016 | `cbt_rekap` |
| DB-017 | `cbt_rekap_nilai` | DB-018 | `cbt_ruang` |
| DB-019 | `cbt_sesi` | DB-020 | `cbt_sesi_siswa` |
| DB-021 | `cbt_soal` | DB-022 | `cbt_soal_siswa` |
| DB-023 | `cbt_token` | DB-024 | `groups` |
| DB-025 | `hari` | DB-026 | `jabatan_guru` |
| DB-027 | `kelas_catatan_mapel` | DB-028 | `kelas_catatan_wali` |
| DB-029 | `kelas_ekstra` | DB-030 | `kelas_jadwal_kbm` |
| DB-031 | `kelas_jadwal_mapel` | DB-032 | `kelas_jadwal_materi` |
| DB-033 | `kelas_materi` | DB-034 | `kelas_siswa` |
| DB-035 | `kelas_struktur` | DB-036 | `level_guru` |
| DB-037 | `level_kelas` | DB-038 | `log` |
| DB-039 | `log_materi` | DB-040 | `log_ujian` |
| DB-041 | `master_ekstra` | DB-042 | `master_guru` |
| DB-043 | `master_hari_efektif` | DB-044 | `master_jurusan` |
| DB-045 | `master_kelas` | DB-046 | `master_kelompok_mapel` |
| DB-047 | `master_mapel` | DB-048 | `master_siswa` |
| DB-049 | `master_smt` | DB-050 | `master_tp` |
| DB-051 | `post` | DB-052 | `post_comments` |
| DB-053 | `post_reply` | DB-054 | `rapor_admin_setting` |
| DB-055 | `rapor_catatan_wali` | DB-056 | `rapor_data_catatan` |
| DB-057 | `rapor_data_fisik` | DB-058 | `rapor_data_sikap` |
| DB-059 | `rapor_fisik` | DB-060 | `rapor_kikd` |
| DB-061 | `rapor_kkm` | DB-062 | `rapor_naik` |
| DB-063 | `rapor_nilai_akhir` | DB-064 | `rapor_nilai_ekstra` |
| DB-065 | `rapor_nilai_harian` | DB-066 | `rapor_nilai_pts` |
| DB-067 | `rapor_nilai_sikap` | DB-068 | `rapor_prestasi` |
| DB-069 | `running_text` | DB-070 | `setting` |
| DB-071 | `users_profile` |  |  |

## Domain relationships evidenced by names and source use

| Domain | Static entities / source references | Relationships that can be inferred from code paths |
|---|---|---|
| Tenant registry | `Saas_bootstrap.php`; SaaS master entities referenced in SQL such as domains, tenants, packages | Host domain resolves a tenant and tenant database; tenant IDs and package flags feed bootstrap. Full master DB schema is not present in the JSON catalogue. |
| School identity/accounts | `users_profile`, `groups`, `master_guru`, `master_siswa`, `jabatan_guru` | User/group/teacher/student mapping drives role, school data and permissions. Exact FK constraints are not confirmed by the schema JSON summary. |
| Academic master | `master_tp`, `master_smt`, `master_kelas`, `master_siswa`, `master_guru`, `master_mapel`, `master_jurusan` | Active academic period and class/student/teacher relationships are selected by model/service queries. |
| E-learning/attendance | `kelas_*`, `log_materi`, `kelas_siswa`, `kelas_jadwal_*` | Class, schedule, materials, attendance and submissions are period-scoped in relevant API code. |
| CBT | `cbt_*`, `log_ujian` | Exam schedule, session, candidate, question, answer/token and score records. |
| Reports | `rapor_*`, `buku_induk` | Student/period assessment and report output. |
| Announcements | `post`, `post_comments`, `post_reply`, `running_text` | Public/school posts and comment/reply flows. |
| Logging | `log`, `log_materi`, `log_ujian`; BK audit migration/model | Application, learning, exam and sensitive BK audit events are represented in code. |

These are source-level data-domain links, not validation of referential integrity or persisted runtime data.

## PHASE 1B API/UI traceability status

`API_ROUTE_MATRIX.csv` maps 696 API route keys to controller and handler names, and the static check found the target methods. It does **not** map every handler to all models/tables or prove persistence. The 71-table JSON descriptor remains the only table-count denominator; endpoint-to-table cardinality and SaaS master schema completeness are **UNKNOWN**. No database access was performed.

## Data lifecycle and integrity areas

- Tenant database selection is based on server-side host/tenant mapping (`Saas_bootstrap.php`), not a client-supplied tenant ID in the modern policy documentation/code.
- School API shared policy includes active academic-period lookups and pagination bounds (`Api_v1_controller_trait.php`).
- Student portal API resolves a student record from the authenticated account and joins active class/period data (`Api_v1_siswa.php`).
- SaaS Owner routes include provision, migration, maintenance, cleanup, archive, and DB-clear operations; these are potentially state-changing and were not invoked.
- The schema descriptor exposes column names/types/defaults/primary-key flags but the live foreign keys, indexes, constraints, transaction semantics and soft-delete policy were not independently checked.

## Known limitations

1. No live database connection or SQL query; active schema, data, constraints, tenant isolation and database environment are unknown.
2. `database.json` is not proven current or comprehensive and lists a school application subset; SaaS master/tenant table inventory is incomplete.
3. Backup SQL and upload archives may contain real data and were intentionally left unopened.
4. Models/services were not exhaustively mapped table-by-table; no persistence assertion or transaction test is made.
