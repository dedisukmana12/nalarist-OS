# 08 — API & Frontend Authorization Contract

**Mode:** Specification (`OBSERVED` existing `/bootstrap` & `permissions.ts` contract + `INFERRED` PPDB extension)

---

## 1. Backend API Authorization Contract

All PPDB administrative endpoints (both legacy `Ppdb.php` and future `Api_v1_ppdb.php` endpoints) must enforce:

1. **Authentication:** Missing/expired IonAuth session -> HTTP `401` `{ "success": false, "error": { "code": "UNAUTHENTICATED", "message": "..." } }` (or legacy `Ppdb.php` `status: false`).
2. **Permission & Scope Check:** Missing required `ppdb.*` permission for `(user_id, id_tp, gelombang_id)` -> HTTP `403` `{ "success": false, "error": { "code": "FORBIDDEN", "permission": "ppdb.payment.verify", "reason": "MISSING_PERMISSION" } }`.
3. **SoD / Dual-Approval Violation:** Actor is same user as maker or holds conflicting duty -> HTTP `409` or `403` `{ "code": "SOD_VIOLATION" }`.
4. **Never Trust Frontend:** Server re-derives `id_tp` and `gelombang_id` from the database record (`ppdb_peserta` / `ppdb_gelombang`) rather than trusting client-supplied role/permission flags.

---

## 2. `/api/v1/bootstrap` Permissions Contract (`Api_v1_policy::permissions`)

Extend `Api_v1_policy::permissions($user)` (`Api_v1_policy.php` L389–L442, `OBSERVED`) to include a structured `ppdb` key alongside existing modules:

```json
"ppdb": {
  "view": true,
  "manage": false,
  "view_summary": true,
  "view_pii": true,
  "export": false,
  "document_view": true,
  "document_verify": true,
  "payment_view": false,
  "payment_verify": false,
  "payment_export": false,
  "assessment_view": true,
  "assessment_score": false,
  "selection_recommend": false,
  "selection_approve": false,
  "selection_publish": false,
  "matriculation_execute": false,
  "report_view": true,
  "config_manage": false,
  "committee_manage": false,
  "audit_view": false,
  "active_roles": ["ppdb_verifikator_berkas"],
  "scoped_periods": [4],
  "scoped_waves": []
}
```

### Canonical 1:1 Permission Key Mapping (`03_PERMISSION_CATALOG` <-> `/bootstrap`)

| Backend Permission Key (`03`) | `/bootstrap` `permissions.ppdb.*` Key | Derivation / Notes |
| :--- | :--- | :--- |
| `ppdb.applicant.view_summary` | `view` and `view_summary` | `view` satisfies `ModulePermission.view` in `frontend/src/types/api.ts`. |
| `ppdb.config.manage` / `ppdb.committee.manage` | `manage` | Derived (`config_manage \|\| committee_manage`) to satisfy `ModulePermission.manage`. |
| `ppdb.applicant.view_pii` | `view_pii` | Direct 1:1 mapping. |
| `ppdb.applicant.export` | `export` | Direct 1:1 mapping. |
| `ppdb.document.view` | `document_view` | Direct 1:1 mapping. |
| `ppdb.document.verify` | `document_verify` | Direct 1:1 mapping. |
| `ppdb.payment.view` | `payment_view` | Direct 1:1 mapping. |
| `ppdb.payment.verify` | `payment_verify` | Direct 1:1 mapping. |
| `ppdb.payment.export` | `payment_export` | Direct 1:1 mapping. |
| `ppdb.assessment.view` | `assessment_view` | Direct 1:1 mapping. |
| `ppdb.assessment.score` | `assessment_score` | Direct 1:1 mapping. |
| `ppdb.selection.recommend` | `selection_recommend` | Direct 1:1 mapping. |
| `ppdb.selection.approve` | `selection_approve` | Direct 1:1 mapping. |
| `ppdb.selection.publish` | `selection_publish` | Direct 1:1 mapping. |
| `ppdb.matriculation.execute` | `matriculation_execute` | Direct 1:1 mapping. |
| `ppdb.report.view` | `report_view` | Direct 1:1 mapping. |
| `ppdb.config.manage` | `config_manage` | Direct 1:1 mapping. |
| `ppdb.committee.manage` | `committee_manage` | Direct 1:1 mapping. |
| `ppdb.audit.view` | `audit_view` | Direct 1:1 mapping. |

---

## 3. Frontend Permission Presentation Contract (`frontend/src/`)

- **Type Extension (`frontend/src/types/api.ts` L56–L85, `OBSERVED`):** Add `ppdb` to `UserPermissions` and `PermissionModule`.
- **Module Gate (`frontend/src/lib/permissions.ts` L55–L64, `OBSERVED`):** `canAccessModule(boot, 'ppdb', 'view')` gates navigation and route access in `ProtectedRoute.tsx`.
- **UI Action Gating (`INFERRED`):**
  - Tabs/buttons in the PPDB Admin SPA (`Verifikasi Bayar`, `Putusan Seleksi`, `Matrikulasi`, `Pengaturan Gelombang`, `Panitia & Hak Akses`) bind strictly to their granular boolean (`ppdb.payment_verify`, `ppdb.selection_approve`, `ppdb.matriculation_execute`, `ppdb.config_manage`, `ppdb.committee_manage`).
  - Hidden/disabled UI buttons are **presentation-only**; the server enforces every rule independently.
