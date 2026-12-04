# NOS INTELLIGENCE PROMPT
## SYSTEM ARCHITECTURE

**Document ID:** NIP-ARCH-001  
**Version:** 1.0.0  
**Status:** VERIFIED AGAINST NOS REPOSITORY  
**Parent Platform:** Nalarist OS (CodeIgniter 3.1.13 + React 18 + TypeScript 5 + MySQL Multi-Tenant)

---

## 1. VERIFIED REPOSITORY INTEGRATION MAP

```text
Browser SPA (/app/ai-studio?tab=intelligence_prompt  &  /app/saasowner [Tab: Plug & Play Paket Add-On])
    │
    ▼
index.php ─► application/core/Saas_bootstrap.php
                ├─ Resolves HTTP_HOST ─► NOS_TENANT_CODE, NOS_TENANT_DB
                └─ Merges saas_packages.module_flags_json + saas_tenants.module_overrides_json
                   (`intelligence_prompt` defaults to FALSE unless explicitly enabled)
    │
    ├──► Tenant API: application/controllers/Api_v1_intelligence_prompt.php
    │       ├─ Trait: Api_v1_controller_trait (CSRF, session auth, envelope, requireFeature('ai'), requireAddon)
    │       ├─ Authz: Ai_authorization (ai_studio.view / ai_studio.manage, guruId, allowedMapelIds)
    │       ├─ Service: Nos_intelligence_prompt_service.php
    │       │     ├─ Read-Only Context Adapter ─► kurikulum_cp_bank, ai_studio_proyek (TP/ATP/Prota/Promes/Modul),
    │       │     │                               master_mapel, master_tp, master_smt, AiKnowledgeEngine
    │       │     ├─ External Platform Formatter ─► Canva | CapCut | Omni LLM | Slides PPT | Visual Edu
    │       │     ├─ Rubric 100 Evaluator & Optimizer
    │       │     └─ AI Adapter ─► MantaAiClient::chat() + Saas_ai_service (1 credit AI / 0 credit Template)
    │       └─ Model: Nos_intelligence_prompt_model.php (Tenant DB `nos_prompt_*` + Master DB global blueprints)
    │
    └──► SaaS Owner API: application/controllers/Api_v1_saasowner.php
            ├─ Add-On Catalog & Toggle ─► Saas_backoffice_service (packages + tenant module overrides)
            └─ Add-On Governance Endpoints ─► Global blueprints, adoption metrics & audit summary
```

## 2. ADD-ON GATING ARCHITECTURE (`intelligence_prompt`)

1. **`Saas_backoffice_service::schoolModuleCatalog()`:**
   Mendaftarkan item katalog baru:
   - `key`: `'intelligence_prompt'`
   - `label`: `'Add-On: NOS Intelligence Prompt (Engine Prompt Bahan Ajar Guru)'`
   - `group`: `'Add-On Plug & Play'`
   - `is_core`: `false`
   - `is_addon`: `true` (`default_enabled`: `false`)
2. **Resolusi Flag (`Saas_bootstrap.php` & `Saas_backoffice_service::resolveTenantModuleFlags()`):**
   - Berbeda dari 17 modul standar yang default `true` saat belum disetel, key bertipe `is_addon` (`intelligence_prompt`) selalu bernilai awal **`false`**.
   - Nilai menjadi `true` hanya jika paket langganan tenant mengaktifkannya di `saas_packages.module_flags_json` **atau** di-override `true` pada `saas_tenants.module_overrides_json` (atau `school_feature_overrides` jika relevan, namun tidak boleh melewati batas lisensi paket/tenant).
3. **Backend Guard (`Api_v1_intelligence_prompt`):**
   Memeriksa secara *fail-closed* bahwa `NOS_TENANT_FEATURES['intelligence_prompt'] === true` (serta `ai_studio` aktif).

## 3. DATA ARCHITECTURE (ADDITIVE, ZERO COLLISION)

### 3.1 Master Database (`nos_saas_master`)
- `saas_prompt_global_blueprints`: Blueprint standar platform yang dikelola SaaS Owner (`id`, `blueprint_code`, `title`, `category`, `target_platform`, `jenjang_scope`, `description`, `system_instruction`, `structure_json`, `output_contract`, `version`, `is_active`, `created_at`, `updated_at`).

### 3.2 Tenant Database (`NOS_TENANT_DB`, e.g. `nos_t_*`)
Seluruh tabel baru menggunakan prefix `nos_prompt_` dengan `CREATE TABLE IF NOT EXISTS` yang aman dan *idempotent*:
- `nos_prompt_blueprints`: Blueprint lokal sekolah hasil kustomisasi/publikasi yang disetujui (`id`, `blueprint_code`, `title`, `category`, `target_platform`, `id_mapel`, `fase`, `description`, `structure_json`, `output_contract`, `version`, `status`, `created_by`, `approved_by`, `created_at`, `updated_at`).
- `nos_prompt_items`: Entitas utama prompt guru (`id`, `id_tp`, `id_smt`, `user_id`, `id_guru`, `id_mapel`, `fase`, `tingkat`, `id_cp`, `id_proyek`, `blueprint_code`, `title`, `category`, `target_platform`, `output_artifact_type`, `intent_json`, `context_snapshot_json`, `current_version`, `latest_score`, `is_favorite`, `approval_status`, `created_at`, `updated_at`).
- `nos_prompt_versions`: Riwayat versi prompt (`id`, `prompt_id`, `version_number`, `generation_mode`, `sections_json`, `compiled_prompt`, `platform_prompt`, `change_summary`, `credits_used`, `provider_meta_json`, `created_by`, `created_at`).
- `nos_prompt_evaluations`: Riwayat evaluasi rubrik 100 (`id`, `prompt_id`, `version_number`, `total_score`, `passes_threshold`, `criteria_json`, `findings_json`, `recommendations_json`, `created_at`).
- `nos_prompt_approvals`: Alur *Human Approval* publikasi blueprint sekolah (`id`, `prompt_id`, `version_number`, `requested_by`, `status`, `reviewer_id`, `review_note`, `requested_at`, `reviewed_at`).
- `nos_prompt_audit_events`: Jejak audit domain (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `meta_json`, `created_at`).

*Catatan Penting:* Tabel `saas_ai_credit_ledger`, `saas_ai_usage_logs`, `ai_studio_proyek`, dan `kurikulum_cp_bank` **tidak diubah skemanya**; `Nos_intelligence_prompt_service` hanya membaca konteks kurikulum secara *read-only* dan menggunakan siklus kredit `MantaAiClient` + `Saas_ai_service` apa adanya.

## 4. API ROUTES (ADDITIVE `/api/v1/*`)

### Tenant Endpoints (`Api_v1_intelligence_prompt`)
- `GET  /api/v1/ai/intelligence-prompt/bootstrap` — Metadata katalog platform eksternal, blueprint (global + sekolah), daftar mapel & proyek ajar guru, kuota kredit, dan statistik library.
- `GET  /api/v1/ai/intelligence-prompt/curriculum-context` — Mengambil detail CP (`kurikulum_cp_bank`) & snapshot TP/ATP/Prota/Promes dari `ai_studio_proyek` untuk mapel/fase yang dipilih.
- `POST /api/v1/ai/intelligence-prompt/generate` — Menganalisis intent + konteks kurikulum, menyusun prompt 9-komponen + format platform eksternal + skor evaluasi Rubrik 100 (`mode: 'template' | 'ai'`).
- `POST /api/v1/ai/intelligence-prompt/evaluate` — Evaluasi ulang draf prompt yang diedit manual oleh guru dengan Rubrik 100 (`0 kredit` deterministik).
- `POST /api/v1/ai/intelligence-prompt/optimize` — Optimasi prompt menjadi versi baru (`mode: 'template' | 'ai'`), menyimpan diff/riwayat versi.
- `GET  /api/v1/ai/intelligence-prompt/library` — Daftar prompt tersimpan milik guru (atau seluruh sekolah bagi manager) beserta riwayat versi & evaluasi.
- `GET  /api/v1/ai/intelligence-prompt/detail` — Detail lengkap 1 prompt beserta seluruh `versions` dan `evaluations`.
- `POST /api/v1/ai/intelligence-prompt/delete` — Menghapus prompt milik sendiri (atau oleh manager).
- `POST /api/v1/ai/intelligence-prompt/request-approval` — Mengajukan prompt ke antrean *Blueprint Sekolah*.
- `POST /api/v1/ai/intelligence-prompt/review-approval` — Menyetujui/menolak pengajuan blueprint sekolah (`ai_studio.manage`).

### SaaS Owner Endpoints (`Api_v1_saasowner`)
- `GET  /api/v1/saasowner/addons/intelligence-prompt` — Ringkasan status aktivasi add-on per paket & per sekolah, daftar *Global Blueprints*, dan metrik adopsi.
- `POST /api/v1/saasowner/addons/intelligence-prompt/package-toggle` — Toggle cepat *Plug & Play* add-on pada paket tertentu (`saas_packages.module_flags_json`).
- `POST /api/v1/saasowner/addons/intelligence-prompt/blueprint-save` — Tambah/ubah *Global Blueprint* platform.
- `POST /api/v1/saasowner/addons/intelligence-prompt/blueprint-toggle` — Aktif/nonaktifkan *Global Blueprint* platform.

## 5. FRONTEND ARCHITECTURE

1. **Sub-Menu di `NOS AI Studio` (`frontend/src/features/ai-studio/`):**
   - `AiStudioPage.tsx`: Menambahkan tab `intelligence_prompt` (`label: 'NOS Intelligence Prompt'`, tersembunyi otomatis jika `!boot.tenant.features.intelligence_prompt`).
   - `IntelligencePromptTab.tsx`: Workspace lengkap (Pemilih Konteks Guru/CP/TP/ATP/Prota/Promes, Pemilih Platform Eksternal Canva/CapCut/Omni/PPT/Visual, Blueprint Picker, Builder & Hasil 9-Komponen + Copy Siap Tempel, Panel Skor Rubrik 100, Riwayat Versi & Optimasi, serta Library & Persetujuan Blueprint Sekolah).
2. **Tab Khusus di `SaaS Owner Cockpit` (`frontend/src/features/saasowner/`):**
   - `AddonPlugPlayPanel.tsx` diintegrasikan ke `SaasOwnerPage.tsx` sebagai menu kartu tersendiri **"Plug & Play Paket Add-On"** (`id: 'addons'`), dilengkapi saklar cepat per Paket, saklar cepat *override* per Sekolah, serta editor *Global Blueprints* NOS Intelligence Prompt.
