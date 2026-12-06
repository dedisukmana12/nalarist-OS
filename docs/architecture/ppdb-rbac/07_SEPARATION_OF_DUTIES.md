# 07 — Separation of Duties (SoD) & Dual-Approval Model

**Mode:** Specification (`INFERRED` controls grounded in `OBSERVED` NOS audit/approval patterns)

---

## 1. Incompatible Role & Action Combinations

To prevent unilateral fraud (e.g., approving own payment verification, self-approving test scores into admission, or promoting an unverified applicant):

| Role / Permission A | Incompatible Role / Permission B | Rationale | Enforcement Point |
| :--- | :--- | :--- | :--- |
| `ppdb_bendahara` (`ppdb.payment.verify`) | `ppdb_penentu_kelulusan` (`ppdb.selection.approve`) | Financial verifier cannot also finalize admission decisions. | Static assignment check + runtime check |
| `ppdb_asesor` (`ppdb.assessment.score` / `recommend`) | `ppdb_penentu_kelulusan` (`ppdb.selection.approve`) | Recommender/scorer cannot unilaterally approve their own recommendation. | Runtime maker-checker (`recommended_by <> approved_by`) |
| `ppdb_bendahara` (`ppdb.payment.verify`) | `ppdb_sekretaris` (`ppdb.matriculation.execute`) | Payment verifier cannot unilaterally promote to `master_siswa`. | Static assignment check |
| `ppdb_ketua` (`ppdb.committee.manage`) | `ppdb.payment.verify` | Committee admin cannot self-assign financial verification. | Static role-template & assignment guard |

### Anti-Self-Assignment & Assignment-Creation SoD Guard
- Any actor holding `ppdb.committee.manage` **MUST NOT** assign, extend, or reactivate any PPDB role for **themselves** (`target_user_id === actor_user_id` -> HTTP `403` / `SOD_SELF_ASSIGNMENT`), except during initial automated system bootstrap.
- Before creating or reactivating a `ppdb_committee_assignments` row, the server **MUST** evaluate the target user's existing active assignments in the overlapping `(id_tp, gelombang_id)` scope and reject any incompatible role pair from the table above (`SOD_INCOMPATIBLE_ROLE`).

---

## 2. Dual-Approval Workflow for Designated High-Risk Operations

Modelled on NOS's existing `rapor` unlock maker-checker (`unlock_request` -> `unlock_approve` in `Api_v1_policy.php` L291–L293) and `keuangan_institusi` (`input` -> `approve` at L279–L280, `OBSERVED`):

1. **Final Selection Approval (`ppdb.selection.approve`):**
   - **Maker (`ppdb.selection.recommend`):** `ppdb_asesor` or `ppdb_ketua` submits recommendation (`lulus`, `cadangan`, `tidak_lulus`) with `nilai_tes` and `catatan_seleksi`.
   - **Checker (`ppdb.selection.approve`):** `ppdb_penentu_kelulusan` (e.g., Kepsek) approves/rejects. Server enforces `checker_user_id !== maker_user_id`.
2. **Student Matriculation (`ppdb.matriculation.execute`):**
   - **Required Phase 2B Implementation Behavior (`Ppdb_model::migrateToMasterSiswa()`):** Before inserting into `master_siswa` or `kelas_siswa`, the server **MUST** validate **both** `$peserta->status_kelulusan === 'lulus'` (`Ppdb_model.php` L292, `OBSERVED`) **and** `in_array($peserta->status_bayar, ['lunas', 'gratis'], true)`. Unpaid or pending-payment applicants (`belum_bayar`, `menunggu_verifikasi`) **MUST** be rejected with `status: false` and zero database writes.
   - Server enforces `matriculator_user_id !== selection_approver_user_id` (or dual-approval confirmation if tenant enables strict 2-person matriculation).
3. **Payment Override / Reversal (`ppdb.payment.verify` reversal after `lunas`):**
   - Reversing a verified `lunas` payment requires dual approval (`ppdb_bendahara` + `ppdb_ketua` or `ppdb_penentu_kelulusan`).

---

## 3. Audit Trail Requirements (`Audit_logger`, `OBSERVED`)

Every sensitive PPDB action and authorization denial calls `$this->audit_logger->log($action, 'ppdb_peserta', $pesertaId, $metadata)` writing to `audit_logs` (`Audit_logger.php` L34–L52):
- **Required `metadata_json` fields:** `id_tp`, `gelombang_id`, `role_code`, `permission_key`, `before`, `after`, `maker_user_id`, `checker_user_id`.
- **Required Phase 2B `Audit_logger` Tenant-Fallback Fix (`Audit_logger.php` L80–L86):** Currently `Audit_logger` falls back to `$master->get_where('schools', ['kode' => NOS_TENANT_CODE])` outside `try/catch`, whereas `Saas_bootstrap.php` L66 uses `saas_tenants` (`kode_tenant`). In Phase 2B, `Audit_logger` **MUST** resolve `school_id` from `nos_saas_master.saas_tenants` (`kode_tenant = NOS_TENANT_CODE`) when `session->userdata('school_id')` is `0`, and wrap the master DB lookup inside `try/catch` so an unavailable master lookup never crashes or bypasses an authorization denial.
- **Failure Policy:** Security denials (`403`) must also be logged (`action = 'ppdb_access_denied'`) without halting the `403` response if logging fails.
