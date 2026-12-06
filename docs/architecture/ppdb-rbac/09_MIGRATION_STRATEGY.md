# 09 — Migration & Backward-Compatibility Strategy

**Mode:** Specification (`OBSERVED` current P0 state + `INFERRED` phased rollout)

---

## 1. Zero-Downtime Phased Migration

1. **Phase 2B-1 (Schema & Seeding — Non-Breaking):**
   - Create `ppdb_roles`, `ppdb_role_permissions`, `ppdb_committee_assignments`, `ppdb_approval_requests` in each tenant DB (`nos_t_*`).
   - Seed the 7 system role templates (`ppdb_ketua`, `ppdb_sekretaris`, `ppdb_verifikator_berkas`, `ppdb_bendahara`, `ppdb_asesor`, `ppdb_penentu_kelulusan`, `ppdb_pengawas`).
   - **Auto-Bootstrap Existing Legitimate Panitia (`INFERRED`):** For active `id_tp`, map existing IonAuth `kesiswaan` / `waka_kesiswaan` users -> `ppdb_ketua`, `bendahara` users -> `ppdb_bendahara`, `id_jabatan = 1` (Kepsek) -> `ppdb_penentu_kelulusan`, and `admin` -> `ppdb_ketua` (committee admin). **Do NOT auto-map bare `id_jabatan = 2` users.**
2. **Phase 2B-2 (Shadow Evaluation / Dual-Read):**
   - Introduce `Ppdb_authorization.php` alongside existing P0 `kesiswaan.manage` guard; log discrepancies (`audit_logs`) without breaking existing workflows while admins verify assignments.
3. **Phase 2B-3 (Cutover to Strict Hybrid RBAC):**
   - Switch `Ppdb.php` (`kelola`, `verifikasi_bayar`, `putusan_seleksi`, `matrikulasi_siswa`) and new `Api_v1_ppdb` endpoints to enforce `Ppdb_authorization` exclusively.
   - Remove `|| $this->hasJabatan($jabatanIds, [2])` from `Api_v1_policy.php` L222–L225.
4. **Phase 2B-4 (Frontend SPA & Legacy MVC Sunset):**
   - Expose `/app/ppdb-admin` React SPA gated by `boot.user.permissions.ppdb` and deprecate legacy `ppdb/kelola` HTML view once parity is verified.

---

## 2. Rollback Strategy

- Before Phase 2B-3 cutover, `Ppdb.php` can be reverted to P0 `Api_v1_policy::can('kesiswaan', 'manage', $user)` via feature toggle or git revert with zero data loss.
- Proposed PPDB RBAC tables are additive; rolling back schema does not alter `ppdb_peserta`, `ppdb_gelombang`, `ppdb_jalur`, `master_siswa`, or `users`.
