---
inclusion: always
---

# Skill Activation Protocol

> **Aturan Wajib:** Setiap tugas mensyaratkan skill tertentu sebagai prasyarat — bukan opsional. Baca dan internalisasi skill yang relevan **sebelum** menulis satu baris kode atau rekomendasi apapun.
>
> Skill tersimpan di `.kiro/skills/`. Muat isinya dengan membaca file yang sesuai sebelum memulai.

---

## Peta Skill per Fase & Tipe Pekerjaan

### FASE INVESTIGASI (sebelum implementasi apapun)

| Tipe Investigasi | Skill Wajib | File |
|---|---|---|
| Memahami struktur kode, arsitektur, dependensi | **application-intelligence** | `.kiro/skills/application-intelligence.md` |
| Memahami proses bisnis, aturan domain, workflow sekolah | **business-process-domain-intelligence** | `.kiro/skills/business-process-domain-intelligence.md` |
| Memahami regulasi pendidikan Indonesia (Dapodik, EMIS, Kurikulum) | **educational-domain-knowledge** | `.kiro/skills/educational-domain-knowledge.md` |
| Memahami metodologi audit modul & data flow | **product-audit-methodology** | `.kiro/skills/product-audit-methodology.md` |

> **Aturan:** Jangan pernah mulai implementasi sebelum fase investigasi selesai. "Kode terlihat benar" bukan bukti — perilaku aktual yang diverifikasi adalah bukti.

---

### FASE IMPLEMENTASI (backend PHP / migrasi DB)

| Tipe Pekerjaan | Skill Wajib | Skill Tambahan |
|---|---|---|
| Controller API baru (`Api_v1_*.php`) | **end-to-end-quality-regression-intelligence** | application-intelligence |
| Library / Service baru (`*_service.php`) | **end-to-end-quality-regression-intelligence** | business-process-domain-intelligence |
| Authorization / Permission (`*_authorization.php`) | **saas-security-governance-intelligence** | end-to-end-quality-regression-intelligence |
| Migrasi database (`Tenant_migration_runner`) | **application-intelligence** | saas-security-governance-intelligence |
| Multi-tenant logic, tenant boundary | **saas-security-governance-intelligence** | application-intelligence |
| PPDB / Akademik / Keuangan domain | **business-process-domain-intelligence** | educational-domain-knowledge |
| Ekspor Dapodik / EMIS / RDM | **educational-domain-methodology** | business-process-domain-intelligence |

---

### FASE IMPLEMENTASI (frontend React/TypeScript)

| Tipe Pekerjaan | Skill Wajib | Skill Tambahan |
|---|---|---|
| Komponen UI baru atau dimodifikasi | **inclusive-ux-workflow-intelligence** | end-to-end-quality-regression-intelligence |
| Aksesibilitas WCAG 2.2 (focus trap, aria, skip link) | **inclusive-ux-workflow-intelligence** | — |
| Alur pengguna / workflow multi-step | **inclusive-ux-workflow-intelligence** | business-process-domain-intelligence |
| Form dengan validasi Zod | **inclusive-ux-workflow-intelligence** | end-to-end-quality-regression-intelligence |
| Landing page / pricing / promo | **saas-security-governance-intelligence** | business-process-domain-intelligence |
| Sanitasi HTML (`DOMPurify`) | **saas-security-governance-intelligence** | — |

---

### FASE PENGUJIAN & VERIFIKASI

| Tipe Pekerjaan | Skill Wajib | Skill Tambahan |
|---|---|---|
| Menulis test CLI PHP baru | **end-to-end-quality-regression-intelligence** | application-intelligence |
| Menulis test frontend (Vitest) | **end-to-end-quality-regression-intelligence** | inclusive-ux-workflow-intelligence |
| Analisis regresi setelah perubahan | **end-to-end-quality-regression-intelligence** | saas-security-governance-intelligence |
| Verifikasi RBAC / SoD / permission | **saas-security-governance-intelligence** | end-to-end-quality-regression-intelligence |
| Verifikasi isolasi multi-tenant | **saas-security-governance-intelligence** | application-intelligence |

---

### FASE REVIEW & AUDIT

| Tipe Pekerjaan | Skill Wajib | Skill Tambahan |
|---|---|---|
| Code review perubahan keamanan | **saas-security-governance-intelligence** | end-to-end-quality-regression-intelligence |
| Audit produk / temuan lintas modul | **product-audit-methodology** | application-intelligence |
| Review UX / aksesibilitas | **inclusive-ux-workflow-intelligence** | product-audit-methodology |
| Review kepatuhan regulasi pendidikan | **educational-domain-methodology** | business-process-domain-intelligence |

---

## Checklist Aktivasi Wajib (Gunakan Sebelum Mulai)

Sebelum mengerjakan tugas apapun, jawab pertanyaan berikut:

- [ ] **Fase apa ini?** (Investigasi / Implementasi Backend / Implementasi Frontend / Pengujian / Review)
- [ ] **Skill wajib mana yang berlaku?** (lihat tabel di atas)
- [ ] **Sudah membaca file skill tersebut?** (`.kiro/skills/<nama>.md`)
- [ ] **Sudah membaca `docs/EXECUTION_STATE.md`?** (posisi NEXT_UP saat ini)
- [ ] **Sudah membaca `docs/ARCHITECTURAL_DECISIONS.md`?** (keputusan yang tidak boleh diubah)

Jangan lewatkan satu pun. Skill yang tidak dibaca = metodologi yang tidak dipakai.

---

## Kombinasi Skill per Tipe Step di EXECUTION_STATE.md

Setiap step di antrean sudah memiliki tipe yang dapat dipetakan langsung:

| Tipe Step | Kombinasi Skill Minimal |
|---|---|
| **Backend security / permission** | saas-security-governance-intelligence + end-to-end-quality-regression-intelligence |
| **Backend domain / bisnis** | business-process-domain-intelligence + end-to-end-quality-regression-intelligence |
| **Backend schema / migrasi** | application-intelligence + end-to-end-quality-regression-intelligence |
| **Frontend aksesibilitas** | inclusive-ux-workflow-intelligence + end-to-end-quality-regression-intelligence |
| **Frontend fitur / workflow** | inclusive-ux-workflow-intelligence + business-process-domain-intelligence |
| **Ekspor data pendidikan** | educational-domain-methodology + business-process-domain-intelligence |
| **Dead code / refactor** | application-intelligence + end-to-end-quality-regression-intelligence |
| **Dokumentasi / drift fix** | application-intelligence + product-audit-methodology |

---

## Catatan untuk Agent Workflow (wf-coder, wf-code-reviewer)

Jika Anda adalah agent workflow yang menerima brief dari orchestrator:
1. Identifikasi tipe pekerjaan dari brief.
2. Temukan kombinasi skill minimal dari tabel di atas.
3. Baca file skill tersebut dari `.kiro/skills/` **sebelum** mulai.
4. Gunakan metodologi, format bukti, dan quality gates dari skill tersebut.
5. Jangan asumsikan — verifikasi dari kode aktual terlebih dahulu.
