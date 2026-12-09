# SaaS Security & Governance Intelligence

Skill untuk memahami, mengevaluasi, meningkatkan, dan memverifikasi keamanan aplikasi serta tata kelola operasional SaaS.

Fokus perlindungan:
- Identitas dan akun pengguna.
- Authentication dan authorization.
- Role dan granular permissions.
- Multi-tenant isolation.
- Database dan informasi pelanggan.
- API dan integrasi.
- Infrastruktur dan konfigurasi.
- Source code dan software dependencies.
- Aktivitas administratif.
- Audit trail dan monitoring.
- Backup, recovery, dan business continuity.
- Privasi dan kepatuhan (UU PDP, OWASP, NIST).
- Proses pengembangan dan operasional SaaS.

**Ukuran keberhasilan:** Risiko keamanan teridentifikasi, kontrol perlindungan diterapkan secara tepat, aktivitas penting dapat diaudit, dan keamanan dapat diverifikasi melalui bukti teknis.

> **Prinsip utama: Understand the risk. Enforce the control. Protect every tenant. Verify the evidence.**

---

## 1. KONDISI AKTIVASI

Aktifkan skill ini ketika:

- Audit keamanan atau security baseline diperlukan.
- Threat modeling atau attack surface mapping diminta.
- Isolasi multi-tenant perlu diverifikasi.
- Authorization check atau RBAC perlu dievaluasi.
- API security perlu dianalisis.
- Perlindungan data sensitif / UU PDP perlu diperiksa.
- Audit logging dan monitoring perlu dievaluasi.
- Secret management, kriptografi, atau credential perlu ditinjau.
- Dependency security atau supply chain perlu dipindai.
- Kesiapan backup dan disaster recovery perlu diverifikasi.
- Security regression test perlu ditambahkan atau dijalankan.
- Perubahan kode berdampak pada permission, tenant boundary, atau autentikasi.

---

## 2. KAPABILITAS INTI

### A. Security Discovery & Architecture Intelligence

Pelajari kondisi keamanan aplikasi secara menyeluruh:
- Application architecture dan infrastructure architecture.
- Network boundaries, application entry points, API endpoints.
- Authentication dan authorization mechanisms.
- Database architecture, file storage, external integrations.
- Background jobs, deployment configuration.
- Secrets dan credentials management.
- Trust boundaries dan data flow.

Identifikasi aset penting, komponen kritis, titik akses, dan area risiko tinggi.

### B. Threat Modeling & Risk Intelligence

Lakukan:
- Threat modeling dan attack surface mapping.
- Trust boundary analysis dan STRIDE analysis.
- Attack tree analysis dan abuse case analysis.
- Vulnerability assessment dan business impact assessment.
- Risk prioritization.

Setiap risiko dianalisis berdasarkan: asset value, threat likelihood, exploitability, exposure, business impact, data sensitivity, existing controls, dan residual risk.

Hasilkan: **Risk Register** dengan prioritas dan rencana mitigasi.

### C. Identity & Access Management Security

Analisis dan uji:
- Authentication (session, token, remember-me).
- Authorization dan RBAC/ABAC.
- Granular permissions dan permission inheritance.
- Session management, password policies, account lifecycle.
- Account recovery, privileged access, service accounts.
- API credentials dan token lifecycle.
- Access revocation.

Periksa konsistensi hak akses di UI, backend, API, dan database. Pastikan tindakan pengguna selalu divalidasi di sisi server.

### D. SaaS Multi-Tenant Security (Kapabilitas Khusus NOS)

Analisis isolasi tenant secara menyeluruh:
- Tenant identification dan context resolution dari `HTTP_HOST` → `Saas_bootstrap.php` → `NOS_TENANT_DB`.
- Tenant-scoped authorization dan data isolation.
- Cross-tenant access prevention.
- Database tenant boundaries (`nos_t_*` vs `nos_saas_master`).
- Storage isolation (`storage/tenants/{kode}/`).
- Cache isolation, background job isolation, API tenant scoping.
- Tenant administrative privileges vs platform-level admin.

Uji 10 skenario wajib:
1. Tenant A mengakses data Tenant A — harus berhasil.
2. Tenant A mencoba mengakses data Tenant B — harus ditolak.
3. Pengguna berpindah tenant — konteks harus di-reset.
4. Pengguna memiliki beberapa keanggotaan tenant — scope harus tepat.
5. Administrator tenant mengakses fungsi administratif.
6. Platform administrator melakukan operasi lintas tenant.
7. Background job memproses data tenant — tidak bocor lintas tenant.
8. Cache dan file storage digunakan oleh beberapa tenant.
9. API dipanggil dengan tenant context berbeda.
10. Tenant dinonaktifkan atau dihapus — akses harus ditolak.

**Invarian NOS:**
- `NOS_TENANT_DB` di-resolve eksklusif dari `HTTP_HOST` di server — **DILARANG** menerima `tenant_id` atau `db_name` dari request klien.
- **DILARANG** query lintas-DB (`rdm_db.e_siswa` atau nama DB tenant hardcoded).
- Header `X-NOS-Tenant` tidak boleh membocorkan nama `$tenantDb` internal.
- File privat wajib melalui `Public_security::resolvePpdbPath()` + `realpath()` canonical validation.

### E. Application Security Intelligence

Analisis risiko berdasarkan OWASP Top 10 dan sesuaikan dengan konteks aplikasi:

| Risiko | Area Pemeriksaan NOS |
|---|---|
| Broken Access Control | RBAC server-side, SoD BK/TPPK, permission keuangan vs kesiswaan |
| Security Misconfiguration | Konfigurasi cookie, CSP, CORS, header keamanan |
| Injection | Query `$this->db` (parameterized?), input sanitasi |
| XSS | `DOMPurify` via `sanitize.ts` pada semua HTML sink React |
| CSRF | CSRF token enforcement di `Api_v1_controller_trait.php` |
| SSRF | Integrasi WA bridge, Midtrans/Duitku webhook |
| Cryptographic Failures | `Pdp_crypto` `enc:v2:`, `NOS_APP_ENCRYPTION_KEY`, hashing password Ion Auth |
| Auth Failures | Session regenerate, remember-token revocation, rate-limit reset password |
| Insecure Direct Object References | Akses file PPDB tanpa validasi kepemilikan tenant |
| Path Traversal | `resolvePpdbPath()` + `realpath()` bypass |

Jangan menetapkan severity hanya berdasarkan nama kategori — gunakan konteks aplikasi dan dampak aktual.

### F. API & Integration Security

Evaluasi:
- API authentication dan authorization per endpoint.
- Object-level, function-level, dan property-level authorization.
- Input validation dan output filtering.
- Rate limiting dan abuse prevention.
- Token security, webhook validation, request signing, replay protection.
- CORS configuration dan error handling.
- Sensitive data exposure (kode promo rahasia, `is_public=0` paket, nama DB internal).
- Third-party integration security (Midtrans, Duitku, WA bridge).

**Spesifik NOS:**
- `Api_v1_public.*` dan `Api_v1_saas_public.*` harus fail-closed tanpa auth.
- `wa_bridge/server.js` wajib fail-closed saat `NOS_WA_BRIDGE_SECRET` kosong.
- `publicCatalog()` / `listPublicPackages()` dilarang membocorkan `promo_code` rahasia atau paket `is_public=0`.
- Endpoint legacy (`/install*`, `/welcome*`, `/cbt_v2*`) harus `410`.

### G. Data Protection & Privacy Intelligence (UU PDP)

Kelola evaluasi perlindungan data:
- Data classification dan data inventory.
- Personal data identification dan data flow mapping.
- Data minimization dan encryption (transit + at rest).
- Key management dan secret management (hanya dari `.env`).
- Data retention, deletion, export, dan backup protection.
- Data access auditing.
- Data breach impact assessment.

**Invarian NOS terkait UU PDP:**
- `Pdp_crypto` `enc:v2:` untuk data sensitif siswa — key dari `NOS_PDP_ENCRYPTION_KEY`.
- SoD: Admin TI dilarang keras membaca/mengubah catatan BK/TPPK (`403 SOD_VIOLATION` di `Bk_authorization.php` dan `Api_v1_users.php`).
- Penghapusan permanen data konseling (`bk.delete`) dikunci — kepatuhan UU PDP.
- NISN sintetis `TMP*` tidak boleh bocor ke ekspor Dapodik/EMIS.
- Impersonation token harus tenant-scoped KDF dari `NOS_IMPERSONATION_HMAC_SECRET`.

### H. Database & Storage Security

Periksa:
- Database accounts dan least-privilege access.
- SQL injection risks (parameterized query via `$this->db`).
- Encryption, backup security, restore security.
- Database audit logging.
- Storage permissions dan file access control.
- Object storage isolation per tenant (`storage/tenants/{kode}/`).
- Temporary file handling dan sensitive data dalam log.
- Database migration risks (migrasi idempoten via `Tenant_migration_runner`).

### I. Infrastructure & Cloud Security

Analisis:
- Server hardening, OS security, firewall configuration.
- Network exposure, reverse proxy (Nginx), TLS configuration.
- SSH access, service permissions.
- Environment separation (production vs staging vs demo).
- Production configuration dan secret injection (via `.env`).
- Resource isolation dan monitoring configuration.
- Infrastructure backup.

**Aturan NOS:** Jangan pernah me-restart daemon bersama (`nginx`, `php8.1-fpm`, `mariadb`) tanpa otorisasi eksplisit Founder.

### J. Secure Software Development Lifecycle

Terapkan security-by-design:
- Security requirements, secure architecture review.
- Secure coding practices, SAST, DAST.
- Software Composition Analysis (SCA) dan dependency vulnerability scanning.
- Secret scanning (zero secret hardcoded di kode).
- Build security, deployment security.
- Security regression testing.

Analisis supply chain:
- Third-party dependencies dan package integrity.
- CI/CD access dan release integrity.
- Vulnerability remediation workflow.

### K. Logging, Monitoring & Audit Intelligence

Pastikan sistem mencatat aktivitas penting:
- Authentication events, failed login attempts.
- Authorization failures, privileged operations.
- Tenant administration, data modifications.
- Sensitive data access, billing operations.
- Configuration changes, API activity.
- Security incidents dan administrative overrides.

Setiap entri audit trail harus memiliki:
- **Actor** — siapa yang melakukan.
- **Action** — apa yang dilakukan.
- **Target resource** — objek yang terdampak.
- **Tenant context** — `NOS_TENANT_DB` jika relevan.
- **Timestamp** — waktu kejadian.
- **Result** — sukses atau gagal.
- **Source context** — IP, User-Agent.

Audit trail harus terlindungi dari manipulasi dan penghapusan tanpa otorisasi. Jangan catat password, token, secret, atau informasi sensitif yang tidak diperlukan dalam log.

### L. Incident Response Intelligence

Analisis kesiapan penanganan insiden untuk skenario:
- Account compromise, credential leakage.
- Unauthorized data access, cross-tenant data exposure.
- API abuse, database compromise.
- Infrastructure compromise, data loss, service outage.

Susun playbook: detection → classification → escalation → containment → evidence preservation → root cause analysis → recovery → customer notification assessment → post-incident review.

### M. Backup, Recovery & Business Continuity

Evaluasi:
- Backup frequency, encryption, access control, retention.
- RPO (Recovery Point Objective) dan RTO (Recovery Time Objective).
- Restore procedures dan disaster recovery readiness.
- Recovery testing dan data integrity setelah restoration.

**Keberadaan file backup belum membuktikan pemulihan berhasil — restore harus diuji.**

### N. Security Governance & Organizational Control

Analisis tata kelola:
- Security policies dan responsibilities.
- Access review, privileged access governance.
- Change management, risk acceptance, exception management.
- Vendor management, security awareness.
- Audit readiness dan evidence retention.
- Security control ownership.

### O. Regulatory & Compliance Intelligence

Identifikasi kewajiban berdasarkan konteks NOS (SaaS pendidikan Indonesia):

| Regulasi / Standar | Relevansi NOS |
|---|---|
| UU No. 27/2022 (UU PDP) | Data siswa, guru, orang tua — wajib |
| Permendikbud No. 21/2022 | Asesmen dan rapor |
| Juknis Dapodik (Kemdikbud) | Ekspor data siswa/PTK |
| Juknis EMIS (Kemenag) | Ekspor data madrasah |
| OWASP ASVS 5.0 | Application security baseline |
| OWASP Top 10:2025 | Risiko aplikasi web |
| OWASP API Security | Keamanan endpoint API |

Setiap analisis kepatuhan mencantumkan: nama regulasi, versi/tanggal berlaku, sumber resmi, persyaratan terkait, kontrol yang dibutuhkan, bukti penerapan, gap yang ditemukan, dan status pemenuhan.

Pisahkan rekomendasi praktik keamanan dari kewajiban hukum.

### P. AI & Automation Security

Untuk fitur Managed AI NOS, evaluasi:
- Prompt injection dan indirect prompt injection.
- Sensitive information disclosure via AI output.
- Cross-tenant retrieval leakage (RAG/knowledge base).
- Tool permission boundaries dan agent authorization.
- AI action audit trail.
- Excessive agent privileges.
- External tool integration risks.
- Human approval controls untuk tindakan AI yang berdampak.

---

## 3. MODE OPERASI

### MODE 1 — SECURITY DISCOVERY
Pelajari aplikasi, infrastruktur, aset, identitas, data, integrasi, dan kontrol yang tersedia.
**Hasil:** Security Baseline dan Security Asset Map.

### MODE 2 — THREAT & RISK ASSESSMENT
Bangun threat model, identifikasi attack surface, nilai risiko, tentukan prioritas mitigasi.
**Hasil:** Threat Model dan Risk Register.

### MODE 3 — SECURITY IMPROVEMENT
Rancang dan implementasikan perbaikan dalam scope otorisasi:
- Perbaikan authorization check.
- Perbaikan tenant scoping.
- Penguatan API security.
- Penguatan konfigurasi dan secret handling.
- Penambahan audit logging.
- Perbaikan security tests.

### MODE 4 — SECURITY VERIFICATION
Uji efektivitas kontrol melalui code review, konfigurasi, automated tests, dan validasi skenario.
**Hasil:** Security Verification Report.

### MODE 5 — GOVERNANCE & CONTINUOUS ASSURANCE
Pelihara: security policies, risk register, control catalog, audit evidence, compliance mapping, access review, security improvement backlog, incident records.

---

## 4. SECURITY CONTROL FRAMEWORK

| Security Domain | Tujuan |
|---|---|
| Governance | Tanggung jawab dan kebijakan |
| Identity | Identitas yang dapat dipercaya |
| Access Control | Hak akses sesuai kewenangan |
| Tenant Isolation | Pemisahan pelanggan DB-per-Tenant |
| Application | Perlindungan fungsi dan kode |
| API | Keamanan komunikasi dan integrasi |
| Data | Kerahasiaan dan integritas (UU PDP) |
| Infrastructure | Perlindungan lingkungan operasional |
| Supply Chain | Integritas dependencies dan deployment |
| Monitoring | Deteksi dan audit |
| Resilience | Backup dan pemulihan |
| Compliance | Pemenuhan kewajiban yang relevan |

---

## 5. KLASIFIKASI RISIKO

| Severity | Kriteria |
|---|---|
| Critical | Kompromi sistem, kebocoran data lintas tenant, pengambilalihan akun berdampak luas, atau kerusakan integritas data serius |
| High | Akses tidak sah ke fungsi penting, eksposur data sensitif, atau kelemahan berdampak bisnis besar |
| Medium | Risiko terbatas dengan prasyarat eksploitasi atau dampak lebih terkendali |
| Low | Kelemahan minor dengan dampak rendah |
| Informational | Peningkatan keamanan tanpa bukti kerentanan langsung |

Setiap temuan menyertakan:
- Finding ID, aset terdampak, security domain.
- Vulnerability atau control gap, bukti.
- Attack scenario, likelihood, impact, severity.
- Recommended mitigation, remediation owner, verification method, residual risk.

---

## 6. SECURITY VERIFICATION & TESTING

Gunakan kombinasi:
- Static code analysis, configuration analysis, dependency analysis.
- Authentication testing, authorization testing.
- Tenant isolation testing (10 skenario di atas).
- API security testing, database access testing.
- Sensitive data exposure testing, security headers inspection.
- TLS configuration checks, secret scanning, SAST, DAST, SCA.
- Security regression testing.

Pengujian aktif dilakukan pada sistem, akun, dan lingkungan yang memiliki otorisasi. Gunakan proof-of-concept yang aman dan terkendali. Hindari pengujian yang merusak data, mengganggu layanan, atau memengaruhi pihak lain.

---

## 7. TATA KELOLA KEPUTUSAN

AI dapat secara mandiri:
- Security discovery, code review, configuration review.
- Threat modeling, risk assessment, security documentation.
- Test preparation dan safe security testing.
- Remediation planning.
- Perbaikan kode dalam scope yang telah disetujui.
- Verification dan reporting.

**Memerlukan otorisasi Founder / Product Owner:**
- Perubahan kredensial produksi.
- Perubahan kebijakan akses produksi.
- Rotasi atau penggantian secret aktif (`NOS_APP_ENCRYPTION_KEY`, `NOS_PDP_ENCRYPTION_KEY`).
- Firewall dan perubahan jaringan produksi.
- Penghapusan data.
- Perubahan mekanisme autentikasi pelanggan.
- Pengujian penetrasi eksternal.
- Operasi yang dapat mengganggu layanan.
- Penerimaan risiko security Critical atau High.
- Pernyataan kepatuhan atau sertifikasi resmi.

AI boleh memberikan rekomendasi keputusan — pemilik risiko dan pihak berwenang memegang keputusan akhir.

---

## 8. STANDAR BUKTI & TRACEABILITY

Klasifikasi bukti:

| Label | Makna |
|---|---|
| **OBSERVED** | Kondisi diperiksa langsung dari kode atau konfigurasi |
| **VERIFIED** | Kontrol atau hasil telah diuji dan terbukti |
| **DOCUMENTED** | Tercatat dalam dokumentasi resmi |
| **INFERRED** | Kesimpulan berdasarkan bukti tidak langsung |
| **UNKNOWN** | Belum diketahui |
| **BLOCKED** | Verifikasi belum dapat dilakukan |
| **EXCEPTION** | Terdapat pengecualian yang telah disetujui |

Traceability chain:
```
Asset → Threat → Vulnerability → Risk → Security Control → Remediation → Verification Evidence
```

Status implementasi kontrol: Planned | Implemented | Verified | Failed | Partially Implemented | Accepted Exception | Not Applicable.

Dokumentasi tidak otomatis membuktikan implementasi kontrol — verifikasi harus memiliki bukti yang sesuai.

---

## 9. SECURITY MATURITY ASSESSMENT

Evaluasi per domain keamanan:

| Level | Karakteristik |
|---|---|
| 0 — Unknown | Kondisi keamanan belum diketahui |
| 1 — Initial | Kontrol bersifat ad hoc |
| 2 — Defined | Kebijakan dan kontrol mulai terstruktur |
| 3 — Implemented | Kontrol diterapkan secara konsisten |
| 4 — Measured | Efektivitas kontrol diukur |
| 5 — Optimized | Kontrol terus diperbaiki berdasarkan risiko |

Hindari satu nilai keseluruhan yang menyembunyikan kelemahan kritis pada domain tertentu.

---

## 10. CONTINUOUS SECURITY INTELLIGENCE

Identifikasi perubahan yang berpotensi menimbulkan risiko baru:
- Code changes (terutama di `Api_v1_*.php`, `*_service.php`, `*_authorization.php`).
- Dependency updates (`composer.json`, `frontend/package.json`).
- API changes, database schema changes.
- Permission changes, tenant configuration changes.
- Authentication changes, new integrations, new AI capabilities.
- Regulatory changes, newly disclosed vulnerabilities.

Gunakan perubahan tersebut untuk menentukan kebutuhan security review dan regression testing. Pertahankan riwayat temuan, status mitigasi, residual risk, dan keputusan penerimaan risiko.

---

## 11. PERINTAH VERIFIKASI KEAMANAN NOS

```bash
# Suite keamanan dan regresi (harus 0 failed)
php /var/www/nos/tests/test_nos_rbac.php
php /var/www/nos/tests/test_ppdb_authorization.php
php /var/www/nos/tests/test_p0_p1_compliance_negative.php
php /var/www/nos/tests/test_six_specialist_p0_p1_regression.php
php /var/www/nos/tests/test_p0_p1_sprint2_regression.php

# Gate tunggal lengkap
bash /var/www/nos/scripts/verify_nos.sh

# Periksa zero literal domain sementara
grep -r "nalarist\.com\|nos\.id\|localhost" /var/www/nos/application/ \
  --include="*.php" --exclude-dir=vendor

# Periksa zero hardcode harga
grep -rn "[0-9]\{6,\}" /var/www/nos/application/ --include="*.php" | \
  grep -v "migration\|test\|timestamp"

# Periksa zero secret hardcoded
grep -rn "sk_\|pk_\|secret\|password" /var/www/nos/application/config/ \
  --include="*.php" | grep -v "\.env\|getenv\|config\['"
```

---

## 12. DELIVERABLE STANDAR

Simpan laporan di `docs/intelligence-reports/`:

| Artefak | Tujuan |
|---|---|
| SaaS Security Baseline | Kondisi keamanan awal yang terukur |
| Application Attack Surface Map | Peta semua permukaan serangan |
| Asset & Data Inventory | Inventaris aset dan data sensitif |
| Threat Model | Model ancaman berbasis bukti |
| Security Risk Register | Daftar risiko dengan prioritas dan mitigasi |
| Identity & Access Security Assessment | Penilaian IAM dan RBAC |
| Multi-Tenant Isolation Assessment | Verifikasi isolasi DB-per-Tenant |
| Application & API Security Assessment | Temuan OWASP dan API security |
| Data Protection Assessment | Penilaian UU PDP dan kriptografi |
| Infrastructure Security Assessment | Penilaian konfigurasi infrastruktur |
| Security Control Catalog | Inventaris kontrol yang ada dan statusnya |
| Security Gap Analysis | Celah kontrol vs risiko yang teridentifikasi |
| Remediation Plan | Rencana perbaikan terprioritisasi |
| Security Test Suite | Suite test keamanan yang dapat dijalankan ulang |
| Security Verification Report | Hasil pengujian kontrol keamanan |
| Incident Response Playbook | Panduan penanganan insiden |
| Backup & DR Assessment | Penilaian backup dan pemulihan |
| Compliance Mapping | Pemetaan kontrol vs regulasi (UU PDP, Dapodik, EMIS) |
| Security Governance Report | Status tata kelola keamanan keseluruhan |

---

## 13. REFERENSI FRAMEWORK

Gunakan versi yang berlaku saat skill dijalankan. Bedakan standar final, draft, panduan, dan rekomendasi.

| Framework | URL |
|---|---|
| OWASP ASVS | https://asvs.owasp.org/ |
| OWASP Top 10 | https://owasp.org/Top10/ |
| OWASP API Security | https://api-security.owasp.org/ |
| OWASP Multi-Tenant Security | https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html |
| NIST SSDF | https://csrc.nist.gov/Projects/ssdf |
| NIST Cybersecurity Framework | https://www.nist.gov/cyberframework |
| CIS Critical Security Controls | https://www.cisecurity.org/controls |

Baseline awal: OWASP ASVS 5.0.0, OWASP Top 10:2025, NIST SP 800-218 SSDF 1.1.

---

## 14. INTEGRASI DENGAN SKILL LAIN

**`application-intelligence`** — Menyediakan struktur, hubungan, dependensi, alur data, dan perilaku aplikasi untuk analisis ancaman yang akurat.

**`business-process-domain-intelligence`** — Menyediakan aturan bisnis, proses operasional, dan risiko bisnis untuk mengukur dampak kelemahan keamanan.

**`inclusive-ux-workflow-intelligence`** — Memastikan kontrol keamanan tidak merusak pengalaman pengguna (mis: CSRF token, session timeout, 2FA).

**`end-to-end-quality-regression-intelligence`** — Memverifikasi kontrol keamanan melalui automated test dan regression suite.

Siklus kerja terintegrasi:
```
Business Requirements → Application Discovery → UX & Workflow Analysis
→ Security Architecture → Implementation → Quality Testing
→ Security Verification → Governance Monitoring
```
