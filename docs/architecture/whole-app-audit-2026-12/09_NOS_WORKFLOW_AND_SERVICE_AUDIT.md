# 09 — NOS Workflow and Service Integration Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Question Answered:** *Is NOS already workflow/outcome-oriented, or still largely a collection of isolated CRUD pages?*

---

## 1. Cross-Domain Workflow Evaluation (`OBSERVED`)

| Workflow Chain | Current State (`OBSERVED`) | Maturity & Gaps |
|---|---|---|
| **1. Sarpras (Borrow -> Approve -> Handover -> Return -> Damage -> Maintenance)** | `Api_v1.php:1580-1612` + `Sarpras_model.php:101-197` + `SarprasPage.tsx` (298 lines) provide CRUD for `sarpras_inventaris`, `sarpras_peminjaman`, and `sarpras_perawatan`, blocking asset deletion during active loans/maintenance (`Api_v1.php:1503-1508`). | **CRUD-level.** No multi-stage approval chain, handover checklist, condition-on-return inspection, or automatic creation of `sarpras_perawatan` when an item is returned damaged. |
| **2. Kurikulum -> E-Learning -> CBT -> Rapor (13-Stage Pedagogical Chain)** | Connected via shared keys (`id_tp`, `id_smt`, `id_mapel`, `id_kelas`, `tujuan_pembelajaran_id`) across `rm_tp`, `kurikulum_perangkat_ajar`, `kelas_materi`, `cbt_nilai`, `rm_nilai_tp`, `rm_nilai_akhir` (`Rapor_service.php:420-662`, `Cbt_service.php:52`, `Api_v1_kurikulum.php:816`). Rapor has a real 3-step maker-checker (`unlock_request` -> `unlock_review` -> `unlock_approve`, `Api_v1_policy.php:291-293`). | **Moderately Integrated.** Strong data linkage and Rapor unlock workflow, but `cbt_v2` is unrouted and legacy CBT/Rapor controllers/models remain obfuscated. |
| **3. PPDB (Register -> Verify Docs/Payment -> Assess -> Select -> Matriculate)** | `Ppdb.php` + `Ppdb_model.php` + `Ppdb_authorization.php` (`260c78f`). Supports conditional dual approval before `migrateToMasterSiswa()`. | **Workflow-aware Backend, Fragmented UX.** Admin panel still runs on legacy PHP view (`ppdb/kelola.php`), RBAC migration is unapplied, and PPDB payments are disconnected from `keu_transaksi`. |
| **4. Keuangan (Billing -> Payment/BYOG -> Verification -> BKU -> RKAS)** | `Keuangan_money_service` + `Keuangan_byog_service` handle student billing/deposit/verification with `FOR UPDATE` locks; `Keuangan_institution_service` handles RKAS -> BKU -> Payroll -> BKU posting. | **Split in Two.** Institutional Payroll -> BKU is integrated, but Student Payment -> BKU is completely disconnected (requires manual re-entry). |
| **5. Presensi / Safety -> WhatsApp / Notification** | `Api_v1_presensi.php:452-503` + `Presensi_model` (`wa_outbox`) + `WhatsappGateway`; `Api_v1_safety.php` + `Student_safety_service.php:198-248` triggers `enqueueWa` on SOS events. | **Well-Integrated.** Uses a shared `wa_outbox` + `WhatsappGateway` pipeline. |
| **6. SDM / Cuti / Substitusi** | `Api_v1_sdm.php` + `sdm/` (`CutiTab`, `SubstitusiTab`, `PresensiTab`, `PkgTab`). | **Mostly CRUD.** Leave approval does not automatically block or reassign teacher schedules in `Jadwal_generator_model` (`INFERRED` from `sdm/` scope). |

---

## 2. Need for Shared Workflow / Approval Primitives (`INFERRED`)
NOS already reimplements maker-checker / approval patterns separately in **three places**:
1. `Rapor_service` (`unlock_request` -> `unlock_review` -> `unlock_approve`)
2. `Keuangan_institution_service` (`BKU` / `Payroll` approval + audit)
3. `Ppdb_authorization` (`ppdb_approval_requests` maker-checker)

**Recommendation:** Do **not** build a heavy BPMN engine now. Instead, extract a lightweight, reusable **Approval & State-Transition Service** only after stabilizing PPDB RBAC, so Sarpras loans, SDM leave/substitution, Rapor unlocks, and PPDB overrides share one auditable request/approve/reject pattern.
