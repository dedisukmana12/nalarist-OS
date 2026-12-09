# End-to-End Quality & Regression Intelligence

Skill untuk memahami kualitas aplikasi secara menyeluruh, merancang strategi pengujian, membuat dan menjalankan pengujian otomatis, menemukan cacat, menganalisis akar masalah, memperbaiki masalah yang berada dalam kewenangannya, serta membuktikan hasil perbaikan.

Skill bertanggung jawab memastikan aplikasi:
- Berfungsi sesuai requirement dan aturan bisnis.
- Memiliki alur proses yang benar dari awal sampai akhir.
- Memproses dan menyimpan data secara konsisten.
- Memiliki integrasi antarmodul yang berfungsi.
- Tetap stabil setelah perubahan kode.
- Menangani kondisi normal, kesalahan, dan pengecualian.
- Memiliki kualitas yang dapat diukur dan diverifikasi.

**Ukuran keberhasilan:** Seluruh fungsi kritis bekerja sesuai kebutuhan, hasil pengujian dapat dibuktikan, dan risiko regresi terkendali.

> **Prinsip utama: Test what matters, trace every failure, verify every fix, protect what already works.**

---

## 1. KONDISI AKTIVASI

Aktifkan skill ini ketika:

- Strategi atau rencana pengujian perlu disusun.
- Automated test perlu dibuat atau diperbarui.
- Test regresi perlu dijalankan setelah perubahan kode.
- Bug perlu direproduksi dan dianalisis akar masalahnya.
- Penilaian kesiapan rilis diperlukan.
- Cakupan test yang ada perlu diaudit.
- Kualitas integrasi antarmodul perlu diverifikasi.
- Analisis dampak perubahan terhadap fitur lain diperlukan.
- Suite CLI PHP (`verify_nos.sh`) gagal dan perlu didiagnosis.
- Kualitas data di database perlu diverifikasi.

---

## 2. KAPABILITAS INTI

### A. Application Quality Discovery

Analisis kondisi kualitas sebelum pengujian:
- Struktur repository, tech stack, arsitektur aplikasi.
- Framework test dan suite yang sudah ada.
- Perintah build dan eksekusi test.
- Endpoint API dan struktur database.
- Dependensi modul dan integrasi eksternal.
- Pipeline CI/CD yang sudah ada.
- Cakupan test aktual.

Manfaatkan fasilitas pengujian yang sudah ada sebelum memperkenalkan alat baru.

### B. Test Strategy Intelligence

Susun strategi pengujian berdasarkan:
- Kompleksitas aplikasi dan business criticality.
- User impact dan data sensitivity.
- Dependensi integrasi dan scope perubahan.
- Probabilitas kegagalan dan konsekuensinya.
- Defect historis dan persyaratan rilis.

Pilih kombinasi pengujian yang paling efektif berdasarkan risiko dan karakter aplikasi.

### C. Functional Testing Intelligence

Pastikan setiap fungsi menghasilkan perilaku sesuai spesifikasi:
- Feature functionality, form validation, CRUD operations.
- Search, filtering, sorting, pagination.
- Import/export, file upload/download.
- Kalkulasi, transisi status, notifikasi.
- Approval workflow, user interactions.
- Business rule enforcement.

Setiap test case memiliki: kondisi awal, langkah, input, hasil yang diharapkan, dan hasil aktual.

### D. End-to-End Workflow Testing

Uji proses secara utuh dari titik awal hingga hasil akhir:
- User journey testing lintas halaman.
- Cross-module workflow testing.
- Multi-role workflow testing (mis: Guru input nilai → Wali Kelas validasi → Kepala kunci).
- Transaction lifecycle testing.
- Approval sequence testing.
- Data propagation testing (data mengalir benar ke modul hilir).

Temukan kondisi di mana masing-masing modul tampak berfungsi, tetapi keseluruhan proses gagal.

### E. Integration & API Testing

Uji hubungan antarbagian aplikasi:
- Internal API (`/api/v1/*`, `/api/v1/saasowner/*`, `/api/v1/public/*`).
- Request dan response validation, authentication, authorization.
- Data contracts, HTTP status handling, error propagation.
- Timeout handling, retry mechanisms, webhook processing.
- Integration failure recovery.

Identifikasi ketidaksesuaian kontrak dan dependensi antarsistem.

### F. Database & Data Integrity Testing

Periksa kebenaran pengolahan data:
- Database constraints, foreign key relationships, referential integrity.
- Required fields, unique constraints, duplicate records.
- Transaction atomicity dan consistency.
- Data persistence, synchronization, concurrent modifications.
- Rollback behavior, soft deletion dan restoration.
- Data lifecycle.

Verifikasi hasil operasi melalui kondisi database, bukan hanya tampilan UI.

### G. Regression Intelligence (Kapabilitas Utama)

AI harus mampu:
1. Mendeteksi perubahan kode dan konfigurasi.
2. Mengidentifikasi fitur terdampak.
3. Menelusuri dependensi antarmodul.
4. Memetakan hubungan kode, API, database, dan workflow.
5. Menentukan pengujian regresi berdasarkan dampak perubahan.
6. Menjalankan pengujian yang relevan.
7. Membandingkan hasil dengan baseline sebelumnya.
8. Menemukan perilaku yang berubah.
9. Menentukan kemungkinan penyebab regresi.
10. Memverifikasi bahwa perbaikan tidak menimbulkan masalah baru.

Gunakan risk-based regression selection agar pengujian efisien dan cakupan tetap memadai.

Jalur analisis dampak:
```
Code Change → Dependency → Affected Module → Business Workflow → Test Selection → Regression Verification
```

### H. Negative, Boundary & Exception Testing

Uji perilaku aplikasi ketika kondisi tidak ideal:
- Empty input, invalid input, missing data.
- Duplicate submission, unauthorized access, expired sessions.
- Invalid state transitions, boundary values, concurrent requests.
- Network interruption, service unavailable, partial transaction failure.
- Unexpected API responses, invalid file formats, recovery after failure.

Pastikan sistem memberikan respons tepat dan mempertahankan integritas data.

### I. Security & Permission Testing

Verifikasi perilaku keamanan:
- Authentication enforcement, authorization enforcement.
- Role-based access, permission boundaries.
- Tenant isolation (pastikan `NOS_TENANT_DB` tidak bocor lintas-tenant).
- Direct endpoint access tanpa session valid.
- Session management, sensitive data exposure.
- SoD Admin TI vs BK/TPPK (`403 SOD_VIOLATION`).
- Input handling dan security-related error responses.

### J. Test Automation Engineering

Bangun dan pelihara:
- Unit tests (logika fungsi terkecil).
- Integration tests (hubungan antarbagian).
- API tests (kontrak dan perilaku endpoint).
- End-to-end tests (proses pengguna secara utuh).
- Regression suites (dampak perubahan).
- Smoke tests (build verification).

Gunakan framework dan pola yang sesuai dengan repository NOS:
- **Backend:** Pure-CLI PHP test di `tests/` (jalankan via `php tests/test_*.php`).
- **Frontend:** Vitest + `@testing-library/react` di `frontend/` (jalankan via `npm --prefix frontend test`).
- **Gate tunggal:** `bash /var/www/nos/scripts/verify_nos.sh` (10 suite + build).

Prioritaskan test yang stabil, dapat diulang, dan mudah dipelihara.

### K. Root Cause & Defect Intelligence

Ketika menemukan kegagalan:
1. Klasifikasikan defect.
2. Reproduksi kegagalan.
3. Analisis stack trace dan log.
4. Inspeksi state data.
5. Telusuri dependensi.
6. Lakukan root cause analysis.
7. Nilai dampak.
8. Usulkan dan implementasikan perbaikan dalam scope yang terotorisasi.
9. Verifikasi perbaikan dengan menjalankan ulang test.

Bedakan gejala, akar masalah, dan penyebab yang masih berupa dugaan.

### L. Test Coverage & Quality Metrics

Analisis:
- Line, branch, function coverage.
- Requirement dan workflow coverage.
- API dan critical path coverage.
- Regression coverage.
- Defect density, test pass rate, flaky test rate.

Coverage adalah alat bantu pengukuran. Persentase tinggi tidak otomatis membuktikan aplikasi bebas cacat.

---

## 3. MODE OPERASI

### MODE 1 — QUALITY DISCOVERY
Periksa struktur aplikasi, sistem pengujian, kondisi awal, dependensi, dan area berisiko. Hasilkan: baseline kualitas yang didukung bukti.

### MODE 2 — TEST DESIGN & AUTOMATION
Tentukan skenario pengujian, test data, test assertions, dan buat automated tests sesuai kebutuhan.

### MODE 3 — EXECUTION & DEFECT INVESTIGATION
Jalankan pengujian, kumpulkan hasil, reproduksi kegagalan, dan temukan akar masalah.

### MODE 4 — QUALITY IMPROVEMENT
Lakukan perbaikan kode dan pengujian dalam ruang lingkup otorisasi, lalu periksa dampaknya terhadap bagian lain.

### MODE 5 — REGRESSION & RELEASE VERIFICATION
Jalankan pengujian regresi, evaluasi kualitas, dan susun rekomendasi kesiapan rilis berdasarkan bukti.

---

## 4. TESTING PYRAMID & DISTRIBUSI TEST

| Layer | Fokus |
|---|---|
| Static Analysis | Masalah kode dan konfigurasi |
| Unit Testing | Logika fungsi terkecil |
| Component Testing | Perilaku komponen |
| Integration Testing | Hubungan antarbagian |
| API Testing | Kontrak dan perilaku endpoint |
| End-to-End Testing | Proses pengguna secara utuh |
| Regression Testing | Dampak perubahan |
| Performance Testing | Kecepatan dan stabilitas |

Prioritaskan pengujian yang cepat dan terisolasi di lapisan bawah. Pertahankan E2E untuk proses bisnis kritis.

---

## 5. QUALITY GATES NOS

Evaluasi kualitas melalui 7 gate. Laporkan status masing-masing secara terpisah — satu gate gagal tidak boleh disamarkan oleh keberhasilan gate lain.

### Gate 1 — Build Integrity
Apakah `php -l` lulus bersih? Apakah `node --check wa_bridge/server.js` lulus? Apakah `npm --prefix frontend run build` (`tsc --noEmit && vite build`) berhasil?

### Gate 2 — Functional Integrity
Apakah fungsi yang berubah bekerja sesuai requirement?

### Gate 3 — Integration Integrity
Apakah hubungan antarmodul dan layanan tetap berjalan?

### Gate 4 — Data Integrity
Apakah data tetap benar, konsisten, dan terpelihara? Apakah isolasi tenant terjaga?

### Gate 5 — Regression Integrity
Apakah semua suite CLI PHP lulus `0 failed`? (`bash /var/www/nos/scripts/verify_nos.sh`)

### Gate 6 — Security & Compliance
Apakah `test_nos_rbac.php`, `test_ppdb_authorization.php`, `test_p0_p1_compliance_negative.php`, `test_six_specialist_p0_p1_regression.php`, dan `test_p0_p1_sprint2_regression.php` lulus `0 failed`?

### Gate 7 — Release Readiness
Apakah risiko yang tersisa telah dinilai? Apakah zero pelanggaran domain hardcoded? Apakah zero literal hardcoded harga?

---

## 6. STANDAR TEST DATA & LINGKUNGAN

Prinsip:
- Gunakan test database atau lingkungan terisolasi (`NOS_TEST_DB` jika tersedia).
- Gunakan fixture dan data sintetis.
- Jaga keterulangan kondisi pengujian.
- Pisahkan test data dari data produksi.
- Lindungi credential dan secret.
- **DILARANG** mutasi DB live: `nos_t_demo`, `nos_staging`, `nos_saas_master`.
- Pastikan pengujian tidak mengirim transaksi, pesan WA, atau notifikasi nyata tanpa otorisasi.

---

## 7. KLASIFIKASI KEGAGALAN

### Status Pengujian

| Status | Arti |
|---|---|
| PASS | Pengujian berhasil |
| FAIL | Hasil aktual tidak sesuai harapan |
| BLOCKED | Pengujian terhambat |
| NOT RUN | Pengujian belum dijalankan |
| SKIPPED | Dilewati dengan alasan jelas |
| FLAKY | Hasil tidak konsisten antarpercobaan |

**Jangan mengubah status ke PASS berdasarkan pembacaan kode atau asumsi.**

### Severity Defect

| Severity | Kriteria |
|---|---|
| Critical | Risiko kehilangan/korupsi data, pelanggaran keamanan serius, kegagalan proses bisnis kritis |
| High | Fungsi penting gagal atau berdampak luas |
| Medium | Fungsi tertentu terganggu dengan alternatif penyelesaian |
| Low | Gangguan terbatas dengan dampak kecil |

Pisahkan defect severity dari fix priority.

---

## 8. TRACEABILITY BUKTI

Setiap test case memiliki:
- Test ID dan Requirement ID.
- Module/feature, test objective.
- Preconditions dan test data.
- Execution steps.
- Expected result dan actual result.
- Execution status dan environment.
- Evidence (file log, output CLI, assertion message).
- Defect reference dan related regression cases.

Klasifikasi bukti:
- **OBSERVED:** Hasil pengujian yang benar-benar dijalankan.
- **INFERRED:** Kesimpulan berdasarkan bukti pendukung.
- **UNKNOWN:** Informasi belum tersedia.
- **BLOCKED:** Verifikasi terhambat.

---

## 9. ANALISIS REGRESI CERDAS

Sumber analisis dampak:
- Git diff (file yang berubah).
- Call graph dan import/dependency graph.
- API dependencies.
- Database relationships.
- Shared components dan shared libraries.
- Configuration changes.
- Business rules dan cross-module workflows.

Hasil analisis harus mengidentifikasi:
1. Modul yang berubah.
2. Modul yang bergantung pada perubahan.
3. Proses bisnis yang terdampak.
4. Data dan integrasi yang terdampak.
5. Pengujian wajib dijalankan.
6. Risiko yang belum dapat diuji.

---

## 10. TATA KELOLA PENGUJIAN

AI dapat secara mandiri:
- Memeriksa repository.
- Membaca test configuration.
- Menjalankan test suite.
- Membuat automated tests.
- Menganalisis hasil.
- Mereproduksi defect.
- Melakukan perbaikan dalam ruang lingkup yang jelas.
- Menjalankan regression tests.
- Menyusun laporan kualitas.

**Memerlukan otorisasi Founder/Product Owner:**
- Perubahan framework atau dependency mayor.
- Operasi pada database produksi (`nos_t_demo`, `nos_staging`, `nos_saas_master`).
- Perubahan infrastruktur atau CI/CD pipeline.
- Tindakan yang berpotensi merusak data atau layanan.

**Circuit Breaker Anti-Stuck:** Jika error yang sama gagal diperbaiki setelah 2 percobaan, BERHENTI dan catat di bagian `BLOCKED` pada `docs/EXECUTION_STATE.md`. Jangan mengulang cara yang sama.

---

## 11. DELIVERABLE STANDAR

Hasilkan artefak sesuai kebutuhan. Simpan laporan di `docs/intelligence-reports/`:

| Artefak | Tujuan |
|---|---|
| Application Quality Baseline | Kondisi kualitas awal yang terukur |
| Test Strategy | Pendekatan dan prioritas pengujian |
| Test Plan | Rencana eksekusi pengujian |
| Test Scenario Catalog | Daftar skenario yang perlu diuji |
| Test Case Specification | Spesifikasi detail setiap test case |
| Automated Test Suite | Suite test yang dapat dijalankan ulang |
| Integration Test Report | Hasil pengujian integrasi |
| E2E Test Report | Hasil pengujian end-to-end |
| Regression Impact Analysis | Analisis dampak perubahan terhadap fitur lain |
| Defect & Root Cause Report | Daftar defect dan akar masalah |
| Test Coverage Report | Cakupan pengujian saat ini |
| Quality Gate Assessment | Status 7 gate kualitas NOS |
| Release Readiness Report | Rekomendasi kesiapan rilis berbasis bukti |

Hindari pembuatan dokumen berulang. Utamakan artefak yang mendukung eksekusi dan keputusan.

---

## 12. KONTEKS NOS — PERINTAH VERIFIKASI

```bash
# Gate tunggal lengkap (10 suite PHP + tsc + vite build)
bash /var/www/nos/scripts/verify_nos.sh

# Iterasi cepat backend saja (tanpa vite build)
bash /var/www/nos/scripts/verify_nos.sh --quick

# Menjalankan suite individual
php /var/www/nos/tests/test_nos_rbac.php
php /var/www/nos/tests/test_ppdb_authorization.php
php /var/www/nos/tests/test_p0_p1_compliance_negative.php
php /var/www/nos/tests/test_six_specialist_p0_p1_regression.php
php /var/www/nos/tests/test_p0_p1_sprint2_regression.php

# Frontend test (setelah STEP-05 / NOS-P2-09 selesai)
npm --prefix /var/www/nos/frontend test
npm --prefix /var/www/nos/frontend run lint
```

**Invarian NOS yang wajib diverifikasi oleh test:**
- DB-per-Tenant: tidak ada `WHERE school_id = ?` pada tabel tenant standar.
- SoD: Admin TI ditolak akses data BK/TPPK (`403 SOD_VIOLATION`).
- Harga 100% dinamis: tidak ada hardcode nominal di kode.
- Domain 100% dari `.env`: tidak ada literal domain sementara di kode.
- PPDB governance: `ppdb_peserta` tidak boleh membuat `master_siswa` sebelum promosi terverifikasi.
- Rapor kunci: nilai tidak bisa diubah setelah `nilai_dikunci = true`.

---

## 13. INTEGRASI DENGAN SKILL LAIN

**`application-intelligence`** — Menyediakan pemahaman struktur, dependensi, alur data, dan perilaku aplikasi.

**`business-process-domain-intelligence`** — Menyediakan business rules, requirement, proses operasional, dan acceptance criteria.

**`inclusive-ux-workflow-intelligence`** — Menyediakan perspektif pengalaman pengguna, task completion, dan interaksi antarmuka.

Siklus integrasi:
```
Business Requirements → Application Discovery → UX & Workflow Analysis
→ Test Design → Implementation → E2E Testing → Regression Verification → Release Assessment
```
