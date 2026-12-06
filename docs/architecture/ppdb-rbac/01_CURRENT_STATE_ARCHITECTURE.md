# 01 — Current-State Architecture (PPDB & Authorization)

**Mode:** Read-Only Analysis (`OBSERVED` from `/var/www/nos` codebase and `nos_t_demo` schema/data)

---

## 1. Multi-Tenant SaaS & Database Isolation

- **Bootstrap Isolation (`application/core/Saas_bootstrap.php` L34–L140, `OBSERVED`):**
  - Resolves `$_SERVER['HTTP_HOST']` against `nos_saas_master.saas_domains` joined with `saas_tenants` and `saas_packages`.
  - Sets `NOS_TENANT_CODE`, `NOS_TENANT_DB` (e.g., `nos_t_demo`), `NOS_TENANT_STATUS`, `NOS_TENANT_FEATURES`, and emits `X-NOS-Tenant`.
  - Each tenant has an isolated MySQL database (`nos_t_<kode>`), isolated session directory/cookie, and isolated upload storage (`OBSERVED`).
- **Feature Flags (`Saas_bootstrap.php` L91–L116, `Api_v1_policy.php` L208–L211, `OBSERVED`):**
  - `Api_v1_policy::can()` checks `saas_has_feature($feature)` before evaluating user roles.
  - Note: `ppdb` is **not** a separate key in `Saas_bootstrap.php` L91 (`allModKeys`) or `Api_v1_policy::$featureMap`; PPDB admin access currently piggybacks on `kesiswaan` (`feature = 'wakamad'`).

---

## 2. Authentication & User/Group Infrastructure

- **Ion Auth (`users`, `groups`, `users_groups`, `OBSERVED` in `nos_t_demo`):**
  - `nos_t_demo.groups` contains 7 default groups:
    1. `admin` (`Administrator`)
    2. `guru` (`Pembuat Soal dan ujian`)
    3. `siswa` (`Peserta Ujian`)
    4. `orangtua` (`Orang Tua / Wali Siswa`)
    5. `kesiswaan` (`Wakil Kepala Bidang Kesiswaan`)
    6. `bk` (`Guru Bimbingan Konseling (BK)`)
    7. `bendahara` (`Bendahara Sekolah`)
- **Organizational Positions (`master_guru`, `jabatan_guru`, `level_guru`, `OBSERVED`):**
  - `nos_t_demo.level_guru` defines exactly 6 levels: `1=Kepala Sekolah`, `2=Wakil Kepala Sekolah`, `3=Bimbingan Konseling`, `4=Walikelas`, `5=Guru`, `6=KA TU`.
  - `jabatan_guru` stores multi-role assignments per guru scoped by `(id_tp, id_smt)` (`Api_v1_master.php` L652–L682).
  - **Waka Collision (`OBSERVED`):** `level_guru` has only one ID (`2`) for all vice-principals. `Api_v1.php` L214 derives `waka_bidang` strictly from IonAuth groups (`['waka_kurikulum', 'waka_kesiswaan', 'waka_sarpras', 'waka_humas']`), whereas `Api_v1_policy.php` L222–L225 ORs `$this->hasJabatan($jabatanIds, [2])` into all four Waka booleans—causing any `id_jabatan = 2` user to inherit `kesiswaan.manage`.

---

## 3. Existing Authorization Libraries & Audit Trail

- **Central Policy (`application/libraries/Api_v1_policy.php`, `OBSERVED`):**
  - Deny-by-default `forUser($user)`, `can($module, $ability, $user)`, and `permissions($user)` (consumed by `/api/v1/bootstrap`).
- **Domain Authorization Libraries (`application/libraries/*_authorization.php`, `OBSERVED`):**
  - `Bk_authorization.php` (delegates confidential/write rules with UU PDP guard), `Rapor_authorization.php` (object-level class/subject assignment + unlock approval workflow), `Keuangan_authorization.php`, `Operasional_authorization.php`, `Cbt_authorization.php`, `Elearning_authorization.php`, `Kurikulum_authorization.php`, `Ai_authorization.php`.
- **Audit Trail (`application/libraries/Audit_logger.php`, `OBSERVED`):**
  - Already provides `audit_logs` table (`user_id`, `school_id`, `action`, `target_type`, `target_id`, `metadata_json`, `ip_address`, `user_agent`, `created_at`) and `log($action, $target_type, $target_id, $metadata)` in the tenant DB.

---

## 4. Current PPDB Implementation & Period Model

- **Tables (`application/models/Ppdb_model.php` L15–L101, `OBSERVED`):**
  - `ppdb_gelombang` (`id`, `nama`, `id_tp`, `tgl_mulai`, `tgl_selesai`, `tgl_pengumuman`, `kuota`, `biaya_daftar`, `aktif`, `created_at`) — scoped to `id_tp` (academic/intake year), **not** `id_smt`.
  - `ppdb_jalur` (`id`, `kode`, `nama`, `deskripsi`, `syarat_khusus`, `aktif`).
  - `ppdb_peserta` (applicant PII, `gelombang_id`, `jalur_id`, `status_bayar`, `status_berkas`, `nilai_tes`, `status_kelulusan`, `status_daftar_ulang`, `id_siswa_migrasi`, `id_kelas_diterima`, `migrated_at`).
  - `ppdb_berkas` (uploaded documents + `status_verifikasi`).
- **Controllers & Entry Points (`OBSERVED`):**
  - **Admin (`application/controllers/Ppdb.php`):** `kelola()`, `verifikasi_bayar()`, `putusan_seleksi()`, `matrikulasi_siswa()` — currently gated by P0 containment `requireAdminAuth()` -> `api_policy->can('kesiswaan', 'manage', $user)`.
  - **Public (`Api_v1_public.php` L66–L109 + `Public_service.php` L247–L435):** `ppdbOverview`, `ppdbRegister`, `ppdbLogin`, `ppdbStatus`, `ppdbUploadDocument`, `ppdbUploadPayment`, `ppdbLogout` using `ppdb_public_auth` session. Legacy `Ppdb.php` public POSTs are blocked in `routes.php` L156–L159.
  - **React Frontend (`frontend/src/features/public/Ppdb*.tsx`, `frontend/src/lib/permissions.ts`, `OBSERVED`):** Public PPDB SPA exists; admin PPDB SPA module does not yet exist in `PermissionModule` (`frontend/src/types/api.ts` L56–L85).
