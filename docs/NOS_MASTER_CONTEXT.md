# NOS — MASTER CONTEXT
## Nalarist Operating System: Integrated School & Madrasah SaaS Ecosystem
### Product, Market Intelligence, Competitive Strategy, Channel Partnership, Implementation & Unit Economics

| Metadata | Value |
|---|---|
| Dokumen | Canonical Master Context |
| Produk | NOS — Nalarist Operating System |
| Versi | 1.1 |
| Status | Consolidated Draft — Internalized in Repository |
| Tanggal konsolidasi | 26 November 2026 |
| Entitas Hukum `[DECIDED]` | **PT. Strazetta Teknologi Solusindo** |
| Kontak Bisnis Resmi `[DECIDED]` | WhatsApp `+62 851-7521-2285` & `+62 858-9993-6099` |
| Kategori | Education Technology / B2B SaaS |
| Pasar | Sekolah dan Madrasah Indonesia |
| Model bisnis | Subscription SaaS + Setup Fee + Professional Services + Expansion Revenue |
| Distribusi | Direct Sales + Institutional Partnership + Reseller + Affiliate + Regional Partner |
| Dokumen induk | NOS Master Context |
| Prinsip | Satu sumber kebenaran untuk seluruh dokumen turunan |

---

# 0. ATURAN PEMBACAAN DOKUMEN

Dokumen ini menggabungkan:
1. Konteks produk dan keputusan NOS sebelumnya.
2. Riset awal 11 kompetitor.
3. Riset kompetitor mendalam dan strategi memenangkan pasar yang diberikan Founder.
4. Diskusi positioning dan distribusi.
5. Kebijakan kerja sama organisasi pendidikan.
6. Keputusan setup fee berbasis kompleksitas.
7. Keputusan sharing berdasarkan jenis mitra dan kontribusi.
8. Unit economics dan strategi implementasi.
9. Roadmap produk, pemasaran, dan operasional.

Setiap informasi memiliki status:
- **DECIDED:** keputusan Founder yang sudah dinyatakan.
- **OBSERVED:** fakta yang telah diamati atau memiliki bukti.
- **REPORTED:** informasi atau pengalaman yang disampaikan Founder.
- **ASSUMPTION:** asumsi perencanaan.
- **HYPOTHESIS:** hipotesis yang harus diuji.
- **PROPOSAL:** usulan strategi atau kebijakan.
- **ROADMAP:** rencana pekerjaan.
- **TBD:** keputusan belum ditetapkan.
- **UNVERIFIED:** klaim yang belum diverifikasi secara independen.

---

# BAGIAN I–IV — RINGKASAN KONTEKS, PRODUK & INTELIJEN KOMPETITOR

- **Positioning:** *NOS — Integrated Digital Operations Platform for Schools & Madrasahs.*
- **Target Perencanaan `[ASSUMPTION]`:** 250 sekolah × 250 siswa (62.500 siswa); pilot awal: MA Bojongjati `[REPORTED]`.
- **Modul Utama:** Academic Management, CBT (+ **ExamBrowser khusus Siswa** `[CONFIRMED]`), Attendance & Discipline Management (Presensi Gerbang, Double-Lock Kelas, Radar KBM, Deteksi Siswa Meninggalkan Sekolah / `PLG-04`), Parent & School Portal (**Aplikasi Android Khusus dengan Logo Sekolah** untuk pihak sekolah & orang tua `[CONFIRMED]`, PWA, + WhatsApp), Financial Management, Four Wakamad (Kurikulum, Kesiswaan, Sarpras, Humas), 1-Click Export Excel RDM & e-Rapor, dan **NOS AI** (bundling semua paket dengan kuota, Managed AI terpusat, top-up kredit, BYOK untuk Enterprise, tanpa unlimited default).
- **11 Kompetitor Baseline:** MagicSchool.ai, Skula.id, EduSkular, SIMS.id, Exmud, Absenta, SIMANU, EduSync School, ASIS, SIAKAD Online, StarSchool. Klaim harga/fitur kompetitor wajib diverifikasi bertanggal sebelum dipakai di materi publik.

---

# BAGIAN V–XI — PRICING, SETUP FEE, CHANNEL, UNIT ECONOMICS & ROADMAP

- **Harga Uji Flat `[PROPOSAL]`:** Starter Rp249.000/bln (100 kredit AI), Pro Rp449.000/bln (300 kredit AI — *Hero Product*), Unggulan Rp799.000/bln (800 kredit AI + custom domain bersyarat).
- **Expansion Revenue `[PROPOSAL/ROADMAP]`:** AI Credit Top-Up (100 kredit Rp49rb / 500 kredit Rp199rb), Custom Domain `.sch.id`/`.com` + SSL (Rp350rb–600rb/thn), RDM Cloud Hosting + Sync (Rp100rb–150rb/bln).
- **Setup Fee `[DECIDED]`:** Pilihan **C** — Paket berdasarkan kompleksitas sekolah (*Basic / Professional / Enterprise*) melalui *Implementation Assessment*.
- **Sharing Setup Fee `[DECIDED]`:** Pilihan **C** — Berbeda berdasarkan jenis mitra dan kontribusi aktual, menggunakan rumus proteksi margin:
  - `Eligible Setup Revenue = Setup Fee Diterima − Pajak − Biaya Pihak Ketiga − Biaya Langsung Implementasi`
  - `Partner Setup Share = Eligible Setup Revenue × % Sharing Mitra`
- **Hybrid Channel:** Direct Sales, Institutional Partner (`5–10%`), Reseller (`10–20%`), Affiliate (`5–10%`, proposal 15–20% berulang dievaluasi di `TBD-017`), Regional Partner (`15–25%`), Implementation Partner (biaya jasa). Guardrail awal channel cost ≤ 25% subscription tahun pertama (`TBD-019`).
- **Pemisahan Akuntansi `[DECIDED]`:** Setup Fee & Professional Services tidak masuk MRR/ARR.
- **Prioritas Produk:** (1) Export Excel RDM & e-Rapor (`Rdmexport.php` — sudah dibangun), (2) Public Landing Page (`/landing` — sudah dibangun), (3) NOS AI Service (`Saas_ai_service.php` & `saas_ai_usage_logs` — sudah dibangun), (4) RDM Cloud Hosting + Sync, (5) Verifikasi Double-Lock/Radar KBM & Four Wakamad.

---

# BAGIAN XII–XX — BUSINESS RULES, DECISIONS, TBD & GOVERNANCE

- **Business Rules (`BR-001` s/d `BR-018`):** Customer Identity, Tenant Isolation, Setup Assessment, Scope Control, Lead Attribution, Commission Eligibility, Payment Confirmation, Setup Cost Protection, Renewal Eligibility, No Duplicate Commission, Partner Authorization, Auditability, Customer Data Protection, Human Approval, AI Quota Enforcement, AI Cost Tracking, Package Entitlement, Service Scope.
- **Decision Log:** `DEC-001` s/d `DEC-030` aktif sebagai baseline kanonis.
- **Open Decisions:** `TBD-001` s/d `TBD-036` wajib diselesaikan bertahap melalui 6 Tahap Roadmap (Product Audit → Commercial Economics → Implementation Operations → Market Validation → Channel Pilot → Scale).
- **10 Prinsip Strategis Final:**
  1. *Product value before feature count.*
  2. *Evidence before marketing claims.*
  3. *Implementation quality before sales volume.*
  4. *Recurring revenue with healthy contribution margin.*
  5. *Transparent partner compensation.*
  6. *Customer adoption before customer count.*
  7. *Repeatable delivery before regional scaling.*
  8. *Tenant isolation and customer data protection.*
  9. *AI usage with cost control.*
  10. *Founder approval for material decisions.*
