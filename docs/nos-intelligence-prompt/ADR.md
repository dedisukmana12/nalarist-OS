# NOS INTELLIGENCE PROMPT
## ARCHITECTURE DECISION RECORDS (ADR)

**Document ID:** NIP-ADR-001  
**Version:** 1.0.0  
**Status:** ACCEPTED (Founder Confirmed — 4 December 2026)  
**Parent Platform:** Nalarist OS (NOS)

---

## ADR-001 — Placement as Sub-Menu in NOS AI Studio + SaaS Owner Add-On Console
**Status:** ACCEPTED  
**Decision:** Menempatkan **NOS Intelligence Prompt** sebagai sub-menu/tab spesialis di dalam `NOS AI Studio` (`/app/ai-studio?tab=intelligence_prompt`) untuk pengguna sekolah, dan menyediakan tab menu khusus **"Plug & Play Paket Add-On"** di Cockpit SaaS Owner (`/app/saasowner`).  
**Consequences:** Tidak memenuhi sidebar utama sekolah dengan menu AI ganda, selaras dengan alur kerja guru di `NOS AI Studio`, sekaligus memungkinkan penjualan modular oleh SaaS Owner.

---

## ADR-002 — Education-Bound External Platform Prompt Profiles
**Status:** ACCEPTED (Supersedes initial creative exclusion for prompt-only output)  
**Decision:** Engine ini mengkhususkan diri menghasilkan **prompt siap pakai berkualitas tinggi** untuk digunakan guru di platform eksternal (**Canva, CapCut, Omni/ChatGPT/Claude/Gemini, Gamma/PPT AI, dan Visual Edu**) khusus dalam pembuatan bahan ajar, materi `.docx`, presentasi `.pptx`, dan video tutorial pembelajaran, dengan menarik konteks kurikulum sekolah (CP, TP, ATP, Prota, Promes) secara *read-only*.  
**Consequences:** Tidak memerlukan kredensial/API pihak ketiga ke Canva atau CapCut (nol risiko ketergantungan eksternal), tidak memutasi data akademik tenant, dan langsung menjawab kebutuhan nyata guru lintas platform.

---

## ADR-003 — Plug & Play Add-On Default `OFF` via `module_flags`
**Status:** ACCEPTED  
**Decision:** Menggunakan mekanisme `saas_packages.module_flags_json` dan `saas_tenants.module_overrides_json` yang sudah ada di NOS dengan menambahkan key `intelligence_prompt` bertipe `is_addon = true` (nilai default **`false` / `OFF`**).  
**Consequences:** Zero duplikasi infrastruktur lisensi; kompatibel 100% dengan `Saas_bootstrap.php` dan modul yang sudah berjalan (17 modul opsional eksisting tetap default `ON` untuk menjaga *backward compatibility* seluruh regresi).

---

## ADR-004 — Transparent 0/1-Credit Hybrid Execution via `MantaAiClient` & `Saas_ai_service`
**Status:** ACCEPTED  
**Decision:**
- Mode **Template Terstruktur Lokal** + Evaluasi Rubrik deterministik mengonsumsi **0 kredit**.
- Mode **AI Deep Architect** (Generate + Evaluasi terpadu dalam 1 panggilan LLM) mengonsumsi **1 kredit** melalui `MantaAiClient::chat()` (otomatis *refund* jika gagal).
- **Optimasi Ulang AI** mengonsumsi **1 kredit** dan menyimpan versi baru tanpa menimpa versi sebelumnya.  
**Consequences:** Biaya terukur, transparan bagi sekolah, dan bebas risiko *double-charging*.

---

## ADR-005 — Additive Persistence & Zero Protected-Controller Mutation
**Status:** ACCEPTED  
**Decision:** Seluruh endpoint ditempatkan di `Api_v1_intelligence_prompt.php` dan penambahan method pada `Api_v1_saasowner.php`; tabel memakai prefix `nos_prompt_*` (tenant DB) dan `saas_prompt_global_blueprints` (master DB) tanpa menyentuh 53 controller legacy terobfuskasi maupun skema tabel modul lain.
