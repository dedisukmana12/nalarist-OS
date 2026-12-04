# Compliance & Legal Audit — NOS Platform
**Tanggal:** 4 Desember 2026  
**Auditor:** Kiro AI — Radical Honest Audit Series  
**Scope:** UU PDP No.27/2022, PSE Kominfo, Perpajakan UMKM, Perlindungan Anak, Legal Document Integrity, Governance Controls, Audit Trail  
**Severity Scale:** P0 (Critical) → P4 (Cosmetic)

---

## Executive Summary

Audit ini menganalisis kepatuhan hukum dan regulasi platform NOS dari perspektif **hukum Indonesia yang berlaku** — bukan hanya aspek teknis. Ditemukan **24 issues** dengan distribusi:

| Severity | Count | Deskripsi |
|----------|-------|-----------|
| **P0 — Critical** | 5 | Pelanggaran langsung terhadap UU PDP, PSE, perpajakan, atau perlindungan anak |
| **P1 — High** | 8 | Gap signifikan yang menimbulkan risiko hukum konkret |
| **P2 — Medium** | 7 | Kelemahan prosedural yang perlu diperbaiki sebelum skala besar |
| **P3 — Low** | 4 | Rekomendasi best practice |
| **Total** | **24** | |

### Peta Regulasi yang Relevan

| Regulasi | Status | Catatan |
|----------|--------|---------|
| **UU No. 27/2022 UU PDP** | ⚠️ Parsial | RoPA ada tapi DPIA, Hak Subjek Data, DPO resmi belum |
| **PP 71/2019 PSE Privat** | 🔴 Belum | Belum terdaftar sebagai PSE di Kominfo |
| **PMK 68/2022 PPh Final UMKM** | ⚠️ Parsial | Tax rate 0,5% ada, e-Faktur/Coretax belum |
| **UU No. 20/2003 Sisdiknas** | ✅ OK | Data siswa dikelola sesuai Pasal 11-12 |
| **Permendikbudristek 46/2023 TPPK** | ✅ OK | TPPK confidential channel ada |
| **UU No. 13/2003 Ketenagakerjaan** | ⚠️ Parsial | Payroll ada tapi slip gaji tidak sesuai standar |
| **PMK 58/2022 Komisi Mitra** | ⚠️ Parsial | Komisi tracking ada tapi withholding PPh belum |

---

## Bagian 1: Kepatuhan UU PDP No. 27/2022

### CL-001 — P0: Tidak Ada DPO (Data Protection Officer) Resmi

**Temuan:**
UU PDP Pasal 54 mewajibkan setiap Pengendali/Pemroses Data Pribadi skala tertentu untuk menunjuk **Data Protection Officer (DPO)** secara resmi dengan nama, identitas, dan saluran kontak yang dapat diakses publik.

**Kondisi Aktual:**
```php
// Saas_backoffice_service.php — saas_pdp_ropa_logs seed
['dpo_pic' => 'DPO Nalarist OS', ...]   // ← Bukan nama nyata
```

```
❌ Tidak ada halaman publik /privacy atau /dpo-contact
❌ 'DPO Nalarist OS' bukan identitas orang nyata
❌ Tidak ada email dpo@nalarist.id atau mekanisme kontak publik
❌ Tidak ada SK penunjukan DPO yang dapat diaudit
```

**Legal Risk:**
- UU PDP Pasal 54: Organisasi yang memproses data sensitif **wajib** memiliki DPO
- NOS memproses data anak di bawah umur (siswa), data kesehatan (UKS), data konseling rahasia (BK/TPPK) — semua termasuk **data pribadi sensitif** per UU PDP Pasal 4
- Sanksi: Administratif + Pidana jika terjadi pelanggaran data tanpa DPO terdaftar

**Fix Required:**
```
1. Tunjuk DPO secara resmi (SK organisasi)
2. Buat halaman publik: /privacy dengan contact DPO
3. Daftarkan ke Kominfo sebagai PSE dengan identitas DPO
4. Update saas_pdp_ropa_logs dengan nama DPO yang nyata
```

---

### CL-002 — P0: Hak Subjek Data Belum Terimplementasi (UU PDP Pasal 5-13)

**Temuan:**
UU PDP memberikan **9 hak** kepada subjek data pribadi. Tidak satupun diimplementasikan sebagai fitur yang dapat digunakan pengguna.

**Hak yang Wajib Ada (UU PDP Pasal 5-13):**

| Hak Subjek Data | Status NOS | Pasal |
|-----------------|------------|-------|
| Hak mendapat informasi | ❌ Tidak ada | Pasal 5 |
| Hak mengakses data miliknya | ❌ Tidak ada | Pasal 6 |
| Hak memperbarui data | ⚠️ Parsial (via portal orangtua, tapi terbatas) | Pasal 7 |
| Hak menghapus data (right to erasure) | ❌ Tidak ada | Pasal 8 |
| **Hak menarik persetujuan** | ❌ Tidak ada | Pasal 9 |
| Hak memperoleh salinan data (portability) | ❌ Tidak ada | Pasal 10 |
| Hak menolak pemrosesan (opt-out AI) | ⚠️ Ada consent tapi tidak bisa dicabut mudah | Pasal 11 |
| Hak atas kompensasi kerugian | ❌ Tidak ada prosedur | Pasal 12 |
| Hak pengaduan ke LPPDP | ❌ Tidak ada informasinya | Pasal 13 |

**Kode Relevan:**
```php
// Api_v1_orangtua.php — consent ada, tapi tidak ada mekanisme withdrawal
protected function ensureConsentSchema(): void {
    $this->db->query("CREATE TABLE IF NOT EXISTS `student_parental_consents` (
        `consent_learning_data` TINYINT(1) NOT NULL DEFAULT 1,
        `consent_media_publication` TINYINT(1) NOT NULL DEFAULT 0,
        `consent_ai_assistant` TINYINT(1) NOT NULL DEFAULT 1,
        // ← Tidak ada 'revoked_at', 'withdrawal_reason', 'revocation_method'
    )");
}
```

**Gap:**
- Consent dibuat saat login tapi tidak ada mekanisme penarikan yang mudah
- Tidak ada UI untuk orang tua melihat "data apa saja yang kami miliki tentang anak Anda"
- Tidak ada tombol "Minta Hapus Data Saya" (right to erasure)
- Tidak ada fitur ekspor "data saya" dalam format terbuka untuk portabilitas

**Sanksi Potensial:**
- UU PDP Pasal 67: Pidana penjara max 5 tahun + denda max Rp 5 miliar untuk penggunaan data tanpa consent
- UU PDP Pasal 70: Denda administratif max 2% dari pendapatan tahunan global

---

### CL-003 — P1: RoPA (Record of Processing Activities) Tidak Lengkap

**Temuan:**
`saas_pdp_ropa_logs` hanya berisi **3 baris seed data** hardcoded. Puluhan aktivitas pemrosesan data nyata tidak terdokumentasi.

**Kondisi Aktual:**
```php
// Api_v1_saasowner.php — seed hanya 3 aktivitas
$this->db->insert_batch('saas_pdp_ropa_logs', [
    ['activity_name' => 'Data Induk & Akademik Siswa', ...],
    ['activity_name' => 'Konseling Rahasia BK & Kanal TPPK', ...],
    ['activity_name' => 'Kemitraan B2B Reseller & Billing', ...],
]);
```

**Aktivitas yang Hilang dari RoPA:**

| Aktivitas Pemrosesan | Data yang Terlibat | Dasar Hukum |
|---------------------|-------------------|-------------|
| AI Chat dengan data siswa | Pesan, identitas | Persetujuan eksplisit? |
| WhatsApp broadcast ke orang tua | Nomor HP, nama siswa | Pemberitahuan |
| Upload foto siswa ke media ajar | Foto wajah anak | Consent publikasi |
| GPS tracking safety anak | Lokasi real-time | Consent orang tua |
| Eksport Dapodik ke pemerintah | NISN, NIK, alamat | PP 20/2016 |
| Data CBT (jawaban, monitoring) | Pola jawaban, pelanggaran | Kepentingan akademik |
| Payroll guru (gaji, NPWP, BPJS) | Data sensitif keuangan | UU 13/2003 |
| Impersonation akses tenant | Data seluruh sekolah | Minta consent? |

**Standard yang Seharusnya:**
Berdasarkan GDPR Article 30 dan UU PDP, RoPA harus mencakup:
- Tujuan pemrosesan
- Kategori subjek dan data
- Kategori penerima data
- Transfer lintas negara (AI ke OpenAI/Google)
- Periode retensi
- Deskripsi keamanan teknis

**Gap Kritis:** Transfer data ke AI provider asing (OpenAI, Google Gemini, DeepSeek) belum terdokumentasi sebagai **transfer data pribadi lintas negara** sesuai UU PDP Pasal 56.

---

### CL-004 — P1: DPIA (Data Protection Impact Assessment) Tidak Ada

**Temuan:**
UU PDP Pasal 34 mewajibkan DPIA untuk pemrosesan data berisiko tinggi. NOS memiliki setidaknya 4 aktivitas yang masuk kategori ini:

| Aktivitas | Risiko | DPIA Diperlukan |
|-----------|--------|-----------------|
| AI memproses data akademik anak | Profiling anak | ✅ YA |
| GPS tracking siswa real-time | Lokasi anak 24/7 | ✅ YA |
| TPPK/BK — data kekerasan anak | Data sensitif anak | ✅ YA |
| Impersonation akses tenant | Akses massal ke data | ✅ YA |

**Kondisi Aktual:**
```
$ find /var/www/nos -name "*dpia*" -o -name "*impact_assessment*"
(no results)   # Zero DPIA documents
```

**Tidak ada:** dokumen penilaian risiko, mitigasi, atau persetujuan Pimpinan sebelum fitur-fitur ini diluncurkan.

---

### CL-005 — P2: Consent Mekanisme untuk AI Belum Memenuhi Standar

**Temuan:**
`consent_ai_assistant` di `student_parental_consents` di-default `1` (otomatis disetujui) tanpa orang tua pernah secara eksplisit memberikan persetujuan.

```php
// Api_v1_orangtua.php
`consent_ai_assistant` TINYINT(1) NOT NULL DEFAULT 1,  // ← Opt-out, bukan Opt-in!
```

**Masalah:**
- UU PDP mensyaratkan consent **aktif, bebas, spesifik, informatif** (Pasal 20)
- Default `1` berarti orang tua dianggap setuju tanpa pernah memilih
- Khusus untuk anak di bawah umur: UU PDP Pasal 25 mengharuskan consent dari orang tua/wali
- Consent untuk AI yang memproses data pendidikan anak masuk kategori **consent khusus** yang lebih ketat

**Perbaikan:**
```
consent_ai_assistant DEFAULT 0  ← Harus opt-in
+ Tampilkan penjelasan lengkap saat orang tua pertama login
+ Simpan waktu consent dan versi kebijakan yang disetujui
+ Mekanisme penarikan consent mudah diakses
```

---

## Bagian 2: PSE (Penyelenggara Sistem Elektronik)

### CL-006 — P0: Belum Terdaftar sebagai PSE Privat di Kominfo

**Temuan:**
Berdasarkan PP 71/2019 dan Permenkominfo 5/2020, setiap penyelenggara sistem elektronik yang beroperasi di Indonesia **wajib terdaftar** di OSS Kominfo sebagai PSE.

**Kondisi Aktual:**
```
$ grep -r "PSE\|kominfo\|penyelenggara_sistem" /var/www/nos
(tidak ada referensi kewajiban pendaftaran PSE di kodebase)
```

**Kriteria yang Membuat NOS Wajib Daftar:**
1. **SaaS multi-tenant** yang melayani institusi pendidikan Indonesia
2. **Memproses data pribadi** ribuan siswa (anak di bawah umur)
3. **Menyediakan layanan elektronik** berbayar secara komersial
4. **AI processing** data warga negara Indonesia

**Risiko Jika Tidak Daftar:**
- Kominfo dapat memblokir domain NOS (blokir DNS)
- Denda administratif sesuai Permenkominfo 5/2020
- Pengoperasian ilegal sebagai PSE tidak terdaftar

**Timeline:**
Pendaftaran PSE relatif mudah (OSS.go.id), tapi memerlukan dokumen:
- Profil perusahaan legal
- Deskripsi sistem elektronik
- Kebijakan privasi publik (saat ini tidak ada)
- Kontak DPO (saat ini tidak ada)

---

### CL-007 — P1: Tidak Ada Kebijakan Privasi Publik (Privacy Policy)

**Temuan:**
Tidak ada halaman privasi yang dapat diakses publik.

```bash
$ find /var/www/nos -name "privacy*" -o -name "*kebijakan*"
(tidak ada halaman kebijakan privasi)

$ grep -r "privacy_policy\|kebijakan_privasi" frontend/src/
(tidak ada link ke privacy policy di frontend)
```

**Wajib Ada Berdasarkan:**
- UU PDP Pasal 30: Pemberitahuan kepada subjek data sebelum pemrosesan
- Permenkominfo 5/2020 Pasal 7: PSE wajib memiliki kebijakan privasi
- Praktik industri: PPDB online mengumpulkan NIK, NISN, foto — tanpa kebijakan privasi

**Minimum Content Privacy Policy:**
```
1. Siapa yang mengelola data (identity controller)
2. Jenis data yang dikumpulkan
3. Tujuan pemrosesan
4. Penerima data (pemerintah, mitra AI)
5. Periode retensi
6. Hak subjek data
7. Mekanisme pengaduan
8. Tanggal berlaku dan versi
```

**Gap Spesifik — PPDB Online:**
Formulir PPDB (api/v1/public/ppdb/register) mengumpulkan:
- Nama lengkap, NIK, alamat, foto
- Tanpa consent tertulis, tanpa link privacy policy
- Langsung disimpan ke database tanpa informasi penggunaan

---

## Bagian 3: Perpajakan

### CL-008 — P0: Kalkulasi Pajak 0,5% — Tidak Terintegrasi dengan Coretax/e-Faktur DJP

**Temuan:**
Sistem pajak NOS menghitung **PPh Final UMKM 0,5% dari omzet bruto** (PMK 68/2022), tapi tidak terintegrasi dengan sistem DJP.

```php
// Saas_accounting_service.php
$gross = round((float)($rows->omzet ?? 0), 2);
$tax   = round($gross * 0.005, 2);                // ← 0,5% dihitung benar
return ['period'=>$ym, 'gross_revenue'=>$gross, 'tax_rate_percent'=>0.5, 'tax_amount'=>$tax];
```

**Gap Kritis:**

1. **Tidak ada e-Faktur** — Invoice B2B Nalarist OS kepada sekolah tidak dilengkapi nomor seri faktur pajak DJP
2. **Tidak ada integrasi Coretax** — Laporan pajak bulanan tidak dikirim ke DJP secara otomatis atau terstruktur
3. **PPn hilang dari invoice** — Invoice ke sekolah tidak mencantumkan PPN 11% (PMK 63/2021) atau keterangan bebas PPN jika memang ada pengecualian
4. **PPh 23 mitra tidak dipotong** — Komisi yang dibayarkan ke mitra reseller seharusnya dipotong PPh 23 (2%) tapi tidak ada mekanismenya
5. **NPWP bisa diisi `'—'`** — Company profile tidak memvalidasi format NPWP sebelum menerbitkan invoice

```php
// Saas_backoffice_service.php — NPWP tidak divalidasi
'npwp' => mb_substr(trim((string)($payload['npwp'] ?? ($existing['npwp'] ?? ''))), 0, 100),
// ← Tidak ada validasi format '00.000.000.0-000.000'
```

**Risiko Hukum:**
- Penerbitan invoice tanpa nomor seri faktur pajak → pelanggaran UU PPn
- Tidak memotong PPh 23 komisi mitra → kewajiban pajak pihak ketiga
- Denda 2% per bulan dari Dirjen Pajak jika diaudit

---

### CL-009 — P2: PPh Payroll Internal Tidak Sesuai PMK 168/2023

**Temuan:**
Fitur payroll SaaS Owner (HR) menghitung gaji tapi tidak ada kalkulasi PPh 21 karyawan yang sesuai.

```php
// Saas_backoffice_service.php — kolom NPWP ada tapi PPh 21 tidak dihitung
bpjs_tk_no VARCHAR(80) NULL,
bpjs_kes_no VARCHAR(80) NULL,
npwp VARCHAR(80) NULL,
base_salary DECIMAL(14,2) NOT NULL DEFAULT 0,
// ← Tidak ada: ptkp, pph21_monthly, net_salary, slip_format
```

**Gap:**
- Tidak ada kalkulasi PTKP (Penghasilan Tidak Kena Pajak) per status pernikahan
- Tidak ada pemotongan PPh 21 bulanan yang benar (PMK 168/2023 berlaku Januari 2024)
- Slip gaji tidak mencantumkan rincian potongan pajak dan BPJS
- Tidak ada form A1 / bukti potong akhir tahun

---

### CL-010 — P2: Kalkulasi PPh Belanja Sekolah Menggunakan Rate Lama

**Temuan:**
`Keuangan_institution_service.php` menghitung PPh 22 dan PPh 23 untuk belanja sekolah (RKAS/BKU), tapi menggunakan rate yang perlu divalidasi kembali.

```php
// Keuangan_institution_service.php
if ($jenis === 'barang' && $nominal > 2000000) {
    $rate = $punyaNpwp ? 0.015 : 0.03;      // PPh 22: 1,5% / 3%
    $pph22 = (int)round($dpp * $rate);
} elseif (in_array($jenis, ['jasa', 'makan_minum'], true)) {
    $rate = $punyaNpwp ? 0.02 : 0.04;      // PPh 23: 2% / 4%
    $pph23 = (int)round($dpp * $rate);
}
```

**Masalah:**
- Ambang batas PPh 22 Rp2.000.000 belum tentu akurat untuk semua kategori NPWP
- Tidak ada update untuk perubahan regulasi PMK 168/2023
- Tidak ada disclaimer bahwa kalkulasi ini bersifat **estimasi** dan harus dikonsultasikan ke akuntan

**Ini sudah diingatkan di deployment checklist:**
> "Verify tax treatment with the company's accountant; do not use the current estimate as a filing calculation"

Tapi kodenya tidak memperlihatkan disclaimer ini kepada pengguna di UI.

---

## Bagian 4: Perlindungan Data Anak

### CL-011 — P1: GPS Tracking Siswa Tanpa Consent Eksplisit Lokasi (Real-Time)

**Temuan:**
Fitur keselamatan siswa (`Api_v1_safety.php`) memungkinkan pemantauan lokasi GPS real-time anak. Consent untuk ini terpisah dari consent umum dan tidak diverifikasi cukup kuat.

```php
// Api_v1_safety.php
if (!$this->student_safety->locationAuthorized($user, $studentId))
    $this->sendError(403, 'FORBIDDEN', 'Lokasi anak tidak dapat diakses.');
```

**Gap:**
- `locationAuthorized()` hanya mengecek relasi parent-siswa, bukan consent spesifik untuk **live tracking**
- Tidak ada mekanisme orang tua mengaktifkan/menonaktifkan fitur tracking
- Data lokasi disimpan sebagai history (`location_history`) tanpa periode retensi yang jelas
- Tracking anak 24/7 masuk kategori **data biometrik lokasi** yang sangat sensitif per UU PDP

**Referensi Hukum:**
- UU PDP Pasal 25: Pemrosesan data anak memerlukan consent dari orang tua/wali yang **informatif dan eksplisit**
- Konvensi Hak Anak PBB (CRC) yang diratifikasi Indonesia: privasi anak harus dilindungi

---

### CL-012 — P1: Data BK/TPPK — Enkripsi "AES-256-GCM" di RoPA vs Implementasi Aktual

**Temuan:**
RoPA menyatakan data BK/TPPK dilindungi dengan "AES-256-GCM Column Encryption", tapi kode aktual tidak menunjukkan enkripsi kolom di level database.

```php
// RoPA seed — KLAIM keamanan:
['security_control' => 'AES-256-GCM Column Encryption + Akses Khusus BK/TPPK', ...]

// Implementasi aktual di database (dari audit Database Schema sebelumnya):
// - safety_tppk_reports: VARCHAR/TEXT tanpa enkripsi kolom
// - Tidak ada OpenSSL/sodium column encryption di kodebase
// - File obfuscated — tidak dapat memverifikasi apakah enkripsi ada
```

**Masalah Serius:**
- RoPA adalah **dokumen hukum** untuk kepatuhan regulasi
- Mencantumkan keamanan yang tidak (atau belum terbukti) ada = **representasi palsu** kepada regulator
- Jika terjadi breach data BK/TPPK dan audit menemukan enkripsi tidak ada = pelanggaran serius
- Data kekerasan anak (TPPK) adalah data yang paling sensitif di seluruh sistem

**Verifikasi yang Gagal:**
```bash
$ grep -r "AES\|aes_encrypt\|sodium_crypto\|openssl_encrypt" \
  application/controllers/Api_v1_safety.php
(no results)

$ grep -r "encrypt\|decrypt" application/models/ | grep -i "tppk\|bk\|konseling"
(no results)
```

---

### CL-013 — P2: Foto Siswa di Media Ajar AI — Consent Publikasi Belum Diverifikasi

**Temuan:**
AI Studio memungkinkan guru membuat "media ajar visual" yang bisa mencakup foto siswa. Consent publikasi foto (`consent_media_publication`) ada di tabel tapi tidak diperiksa sebelum foto diterbitkan.

```php
// student_parental_consents
`consent_media_publication` TINYINT(1) NOT NULL DEFAULT 0,  // ← Sudah benar: opt-in
```

**Masalah:**
- Kolom consent ada dan default-nya sudah benar (0 = tidak setuju)
- Tapi tidak ada pengecekan `consent_media_publication` di alur AI media generation
- Guru bisa menggunakan foto siswa untuk membuat konten AI tanpa verifikasi consent
- Konten yang dipublikasikan via webprofile/portal bisa memasukkan foto anak tanpa consent orang tua

---

## Bagian 5: Legal Document Integrity

### CL-014 — P1: PKS/DPA Menyebut SLA yang Tidak Dijamin Teknis

**Temuan:**
Legal document service (`Saas_legal_doc_service.php`) menghasilkan PKS yang menjanjikan SLA tertentu kepada sekolah, tapi audit infrastruktur (Report #7) menunjukkan kondisi aktual jauh di bawah janji tersebut.

**Janji di PKS (kode legal doc):**
```php
'<h2>Pasal 6 — Service Level Agreement (SLA) & Pencadangan Terenkripsi</h2>'
.'<p>...target uptime 99,5%, pencadangan basis data terisolasi harian terenkripsi, '
.'serta SLA penanganan tiket: Level 3 Kritis (server/CBT terhenti) direspons '
.'maksimal 15 menit, Level 1 Umum maksimal 1 jam...'
```

**Kenyataan dari Audit Infrastruktur (#7):**
- ❌ Uptime tidak dimonitor (INF-019: no APM)
- ❌ Backup tidak otomatis (INF-016: manual)
- ❌ Backup tidak diuji restore secara berkala
- ❌ Tidak ada SLA tracking / ticketing system formal
- ❌ Tidak ada alert jika server down (INF-020: no alerting)

**Risiko Hukum:**
- PKS adalah kontrak yang mengikat secara hukum
- Jika sekolah mengalami downtime selama CBT nasional dan SLA 15 menit dilanggar → **wanprestasi kontrak**
- Klaim ganti rugi berdasarkan Pasal 6 KUHPerdata berlaku jika kerugian dapat dibuktikan
- Kumulatif 100+ sekolah × potensi klaim = risiko signifikan

---

### CL-015 — P2: Document Number Rentan Race Condition

**Temuan:**
Nomor dokumen legal dihasilkan berdasarkan `COUNT(*)` tanpa locking, identik dengan race condition keuangan yang ditemukan di Business Logic Audit.

```php
// Saas_legal_doc_service.php
protected function documentNumber(string $type): string
{
    $count = 0;
    try {
        $count = (int)$this->master->count_all('saas_legal_documents');
    } catch (Throwable $e) {
        $count = 0;
    }
    $seq = str_pad((string)($count + 1), 3, '0', STR_PAD_LEFT);
    // ← Tidak ada SELECT FOR UPDATE atau atomic sequence
    return "{$seq}/NOS-LEGAL/{$tag}/...";
}
```

**Risiko:**
- Dua request bersamaan bisa menghasilkan nomor seri yang sama
- Duplikasi nomor dokumen legal = dokumen tidak memiliki kekuatan hukum (nomor seri harus unik)
- Khususnya untuk PKS dan DPA yang merupakan dokumen hukum formal

---

### CL-016 — P2: Tidak Ada Validasi Keaslian Tanda Tangan (Wet vs Digital)

**Temuan:**
Sistem legal menghasilkan dokumen dalam format HTML dan DOCX untuk dicetak dan ditandatangani basah (wet signature). Tidak ada mekanisme tanda tangan digital yang sah.

**Kondisi Aktual:**
```php
// Template tanda tangan di dokumen legal
'<span class="materai">[ Materai Rp10.000 & Stempel Resmi ]</span>'
// ← Instruksi manual, bukan digital signature

$this->writeDocx(FCPATH.$docxPath, $titles[$canonicalType], $html, $docxRows);
// ← DOCX dapat dimodifikasi siapapun setelah diunduh
```

**Masalah:**
- DOCX yang diunduh dapat dimodifikasi tanpa deteksi
- Status "signed" di database berdasarkan tombol manual (`legalStatus`), bukan verifikasi kriptografis
- Tidak ada timestamp kriptografis atau hash dokumen yang disimpan
- Untuk dokumen seperti NDA dan DPA — keaslian dokumen bisa dipertanyakan di pengadilan

---

## Bagian 6: Governance & Audit Controls

### CL-017 — P1: Impersonation Audit Trail Tidak Memadai

**Temuan:**
Fitur impersonation (SaaS Owner masuk sebagai user sekolah) ada audit log-nya, tapi audit trail tidak lengkap untuk keperluan hukum.

```php
// Api_v1_saasowner.php — impersonate (obfuscated line, partial read):
// $reason = trim($in['reason']??''); if($reason==='') sendError(422,...);
// → Reason wajib diisi — BAGUS
// → Tapi: berapa lama session impersonation aktif?
//          Apakah action selama impersonation dicatat dengan flag "as impersonator"?
//          Apakah sekolah diberitahu bahwa admin platform masuk ke akun mereka?
```

**Gap Audit Trail untuk Impersonation:**
- Tidak ada notifikasi ke sekolah bahwa akun mereka diakses platform admin
- Durasi impersonation tidak dibatasi otomatis (tidak ada timeout khusus)
- Semua tindakan selama impersonation mungkin tercatat atas nama user sekolah, bukan impersonator
- UU PDP Pasal 50-52: Pemroses data wajib mencatat **setiap akses** ke data pribadi

---

### CL-018 — P1: `governanceFaseG` Menggunakan `$this->db` bukan Database Master

**Temuan:**
Fungsi governance/compliance (`ensureFaseGGovernanceSchema()`, `governanceFaseG()`) menggunakan `$this->db` yang merujuk ke koneksi aktif — tapi controller ini berjalan di konteks SaaS Owner yang seharusnya menggunakan `nos_saas_master`, bukan database tenant.

```php
// Api_v1_saasowner.php
protected function ensureFaseGGovernanceSchema(): void
{
    $this->db->query("CREATE TABLE IF NOT EXISTS `saas_deal_registrations` ...");
    // ↑ $this->db di konteks saasowner = NOS_MASTER_DB? atau DB default?
    // Jika seseorang login ke sekolah dan somehow mengakses path ini → tabel bisa dibuat di DB tenant!
}
```

**Verifikasi Diperlukan:**
- Di konteks `Api_v1_saasowner`, `$this->db` merujuk ke mana?
- Jika `NOS_IS_OWNER` check hanya di constructor — tapi ada jalur lain yang bisa bypass?
- Governance tables (deal locks, holdings, ROPA) harus selalu di `nos_saas_master`, bukan tenant

---

### CL-019 — P2: `saas_deal_registrations` — Deal Lock 90 Hari Tidak Ada Mekanisme Arbitrase

**Temuan:**
Deal lock mencegah mitra lain mendaftarkan sekolah yang sama selama 90 hari. Tapi tidak ada mekanisme penyelesaian sengketa jika lock digunakan secara abusif.

```php
// Api_v1_saasowner.php — dealLockSave
$conflict = $this->db->where('npsn', $npsn)->where('status', 'locked')
                     ->where('locked_until >', date('Y-m-d H:i:s'))
                     ->get('saas_deal_registrations')->row();
if ($conflict) {
    throw new RuntimeException("NPSN {$npsn} sedang dikunci oleh mitra {$conflict->partner_name}...");
}
```

**Masalah:**
- Mitra bisa mendaftarkan ribuan NPSN sekaligus untuk memblokir kompetitor (abuse)
- Tidak ada batas maksimum deal lock per mitra
- Tidak ada mekanisme counter-claim jika sekolah sudah contact mitra lain lebih dulu
- Partner Agreement (Pasal 3) melarang persaingan tidak sehat tapi mekanisme enforcement tidak ada

---

### CL-020 — P3: Materai Digital vs Materai Fisik Rp10.000

**Temuan:**
Template dokumen legal menggunakan instruksi "Materai Rp10.000" yang merujuk ke materai fisik, padahal sejak 2021 ada **e-Materai Peruri** yang sah secara hukum untuk dokumen digital.

```php
// Saas_legal_doc_service.php
'<span class="materai">[ Materai Rp10.000 & Stempel Resmi ]</span>'
```

**Perbaikan:**
Jika NOS ingin dokumen digital yang lebih otentik:
- Integrasi e-Materai Peruri (api.peruri.co.id)
- Atau arahkan ke tanda tangan digital berbasis PSrE yang terdaftar di Kominfo

---

### CL-021 — P3: Retensi Data Backup vs Kewajiban Arsip Hukum

**Temuan:**
Sistem backup menetapkan retensi `daily: 7, weekly: 4, monthly: 3` hari/minggu/bulan. Tapi beberapa data di NOS memiliki kewajiban retensi hukum yang lebih lama:

| Data | Retensi Backup NOS | Kewajiban Hukum |
|------|-------------------|-----------------|
| Data keuangan sekolah | 3 bulan (monthly x3) | 10 tahun (PMK perpajakan) |
| Data siswa (nilai, rapor) | 3 bulan | Masa studi + 5 tahun (Sisdiknas) |
| Data transaksi billing | 3 bulan | 10 tahun (pajak) |
| Data BK/TPPK | 3 bulan | Sesuai penanganan kasus |
| Audit logs | Tidak diketahui | Hukum menyarankan 3-5 tahun |

**Konflik:** Backup otomatis menghapus data setelah 90 hari, padahal kewajiban arsip bisa sampai 10 tahun. Ini bukan masalah backup operasional — ini masalah **arsip hukum** yang berbeda.

---

### CL-022 — P3: PKS Menyebut "Zero Lock-In 30 Hari" — Implementasi Belum Ada

**Temuan:**
PKS menjanjikan ekspor data dalam 30 hari setelah berakhirnya langganan. Tapi fitur ekspor data tenant yang komprehensif belum diimplementasikan.

```php
// Saas_legal_doc_service.php — janji di PKS Pasal 4:
'<p>...Pihak Pertama wajib menyediakan fasilitas ekspor seluruh data sekolah '
.'dalam format terbuka (CSV/JSON/SQL/DOCX) selama masa tenggang '
.'<b>30 (tiga puluh) hari kalender</b> tanpa biaya tebusan.</p>'

// Implementasi aktual (Maintenance_automation_service.php):
$tables = ['master_siswa','master_guru','master_kelas','presensi_gerbang',
           'presensi_kbm_siswa','cbt_nilai','kelas_materi','keu_tagihan','keu_transaksi'];
// ← Hanya 9 tabel dari 74 tabel yang ada!
// ← Tidak ada: rapor, buku induk lengkap, foto, lampiran, dll.
```

**Ini kontrak yang berpotensi wanprestasi** jika sekolah off-boarding dan menemukan ekspor tidak lengkap.

---

### CL-023 — P4: `saas_pdp_ropa_logs` Tidak Memiliki Versioning

**Temuan:**
Tabel RoPA hanya menyimpan status saat ini tanpa history perubahan. Untuk keperluan audit regulasi, perlu ada riwayat perubahan status kepatuhan.

```sql
-- Struktur saat ini: tidak ada kolom history
CREATE TABLE saas_pdp_ropa_logs (
    id, activity_name, data_category, legal_basis,
    retention_period, security_control, dpo_pic, status,
    updated_at   -- ← Hanya timestamp update terakhir, tidak ada history
)
-- Tidak ada: changed_by, previous_status, change_reason, change_date
```

---

### CL-024 — P4: Tidak Ada Prosedur Pelaporan Pelanggaran Data (Breach Notification)

**Temuan:**
UU PDP Pasal 46 mewajibkan notifikasi kepada LPPDP dan subjek data dalam **14 hari** jika terjadi pelanggaran data. Tidak ada prosedur terdokumentasi untuk ini.

```
❌ Tidak ada: incident response plan untuk data breach
❌ Tidak ada: template notifikasi ke LPPDP
❌ Tidak ada: template notifikasi ke sekolah/orang tua yang terdampak
❌ Tidak ada: kontak LPPDP yang tersimpan di sistem
```

---

## Ringkasan Issues

| ID | Judul | Severity | Regulasi |
|----|-------|----------|---------|
| CL-001 | Tidak ada DPO resmi | P0 | UU PDP Pasal 54 |
| CL-002 | Hak subjek data tidak diimplementasikan | P0 | UU PDP Pasal 5-13 |
| CL-003 | RoPA tidak lengkap | P1 | UU PDP Pasal 34 |
| CL-004 | Tidak ada DPIA | P1 | UU PDP Pasal 34 |
| CL-005 | Consent AI default opt-out | P2 | UU PDP Pasal 20,25 |
| CL-006 | Belum daftar PSE di Kominfo | P0 | PP 71/2019 |
| CL-007 | Tidak ada privacy policy publik | P1 | Permenkominfo 5/2020 |
| CL-008 | Invoice tanpa e-Faktur / Coretax | P0 | UU PPn, PMK 68/2022 |
| CL-009 | Payroll tidak sesuai PMK 168/2023 | P2 | PMK 168/2023 |
| CL-010 | Tax estimasi tanpa disclaimer | P2 | PMK perpajakan |
| CL-011 | GPS tracking tanpa consent eksplisit | P1 | UU PDP Pasal 25 |
| CL-012 | Enkripsi BK/TPPK diklaim tapi tidak terverifikasi | P1 | UU PDP, Permendikbudristek 46/2023 |
| CL-013 | Foto siswa di AI tanpa cek consent | P2 | UU PDP Pasal 25 |
| CL-014 | PKS janjikan SLA yang tidak dijamin infrastruktur | P1 | KUHPerdata Pasal 1234 |
| CL-015 | Nomor dokumen legal race condition | P2 | - |
| CL-016 | Tidak ada tanda tangan digital sah | P2 | UU ITE Pasal 11 |
| CL-017 | Impersonation audit trail tidak lengkap | P1 | UU PDP Pasal 50-52 |
| CL-018 | Governance schema menggunakan `$this->db` yang ambigu | P1 | Multi-tenant isolation |
| CL-019 | Deal lock tanpa batas abuse dan mekanisme arbitrase | P2 | Hukum perjanjian |
| CL-020 | Materai fisik vs e-Materai digital | P3 | UU 10/2020 Bea Materai |
| CL-021 | Retensi backup vs kewajiban arsip hukum | P3 | PMK perpajakan |
| CL-022 | Zero Lock-In 30 hari — ekspor tidak lengkap | P3 | Kontrak PKS |
| CL-023 | RoPA tanpa versioning | P4 | UU PDP |
| CL-024 | Tidak ada prosedur breach notification | P4 | UU PDP Pasal 46 |

---

## Remediation Roadmap

### 🔴 Phase 1 — IMMEDIATE: Hindari Pelanggaran Hukum Langsung (2-4 Minggu)

**Urgensi: Tanggapi sebelum menerima pelanggan baru atau mendapat audit**

**Hukum:**
- [ ] Tunjuk DPO resmi (SK internal) → 1 hari
- [ ] Daftar PSE di Kominfo OSS (oss.go.id) → 3-5 hari kerja
- [ ] Buat halaman Privacy Policy publik (minimal versi awal) → 2 hari

**Perpajakan:**
- [ ] Konsultasi akuntan pajak mengenai status PPn dan PPh 23 mitra → 1 minggu
- [ ] Tambahkan disclaimer pada tax calculator: "Ini adalah estimasi, konsultasikan ke akuntan" → 1 jam
- [ ] Validasi format NPWP sebelum invoice diterbitkan → 2 jam

**Perlindungan Anak:**
- [ ] Ubah `consent_ai_assistant` default dari 1 ke 0 → 30 menit
- [ ] Tambahkan consent flow eksplisit saat orang tua pertama login → 4 jam

**Total Phase 1: ~20 jam kerja + legal consultation fee**

---

### 🟠 Phase 2 — HIGH PRIORITY: Hak Subjek Data & Legal Docs (1-2 Bulan)

**Hak Subjek Data:**
- [ ] Implementasi "Lihat data saya" untuk orang tua → 8 jam
- [ ] Implementasi "Tarik consent" (withdrawal mechanism) → 8 jam
- [ ] Implementasi "Minta hapus data" (right to erasure) + review manual → 16 jam
- [ ] Implementasi export data portabilitas (download semua data siswa) → 16 jam

**RoPA & DPIA:**
- [ ] Lengkapi RoPA: tambah semua 10+ aktivitas yang hilang → 4 jam
- [ ] Buat DPIA untuk: GPS tracking, AI processing anak, impersonation → 16 jam
- [ ] Update status enkripsi BK/TPPK berdasarkan kenyataan kode (bukan klaim) → 4 jam

**Legal Docs:**
- [ ] Perbaiki race condition nomor dokumen dengan AUTO_INCREMENT terpisah → 2 jam
- [ ] Revisi SLA di PKS agar sesuai dengan kemampuan infrastruktur aktual → 4 jam
- [ ] Perbaiki ekspor data: cover semua 74 tabel, bukan hanya 9 → 24 jam

**Impersonation:**
- [ ] Tambahkan batas durasi impersonation session → 2 jam
- [ ] Log semua tindakan during impersonation dengan flag `impersonated_by` → 4 jam
- [ ] Notifikasi email/WhatsApp ke admin sekolah saat impersonation terjadi → 4 jam

**Total Phase 2: ~110 jam**

---

### 🟡 Phase 3 — MEDIUM: Perpajakan & Document Integrity (Bulan 2-3)

- [ ] Integrasi Coretax DJP API (setelah konsultasi akuntan pajak) → 40 jam
- [ ] PPh 21 payroll yang benar sesuai PMK 168/2023 → 24 jam
- [ ] e-Materai Peruri untuk dokumen digital → 16 jam
- [ ] Prosedur breach notification (SOP tertulis + template) → 8 jam
- [ ] RoPA versioning dengan history perubahan → 8 jam
- [ ] Deal lock: batas maks NPSN per mitra, mekanisme arbitrase → 8 jam
- [ ] Verifikasi dan implementasi enkripsi kolom BK/TPPK yang nyata → 24 jam

**Total Phase 3: ~130 jam**

---

## Pertanyaan Legal yang Memerlukan Jawaban Ahli Hukum

Beberapa isu memerlukan konsultasi dengan **pengacara atau konsultan hukum yang berpengalaman di hukum teknologi Indonesia**, bukan hanya keputusan teknis:

1. **Status badan hukum NOS** — apakah PT, CV, atau perorangan? Ini mempengaruhi kewajiban PSE dan pajak
2. **PKS dan liabilitas SLA** — perlu review pengacara untuk memastikan klausa SLA tidak overcommit
3. **Transfer data ke AI asing** — OpenAI/Google/DeepSeek = transfer data ke luar negeri, memerlukan mekanisme pengamanan UU PDP Pasal 56
4. **Status NPWP Nalarist OS** — apakah sudah PKP (Pengusaha Kena Pajak)? Ini menentukan kewajiban PPN
5. **DPO eksternal atau internal?** — tergantung ukuran organisasi, bisa memanfaatkan DPO eksternal

---

## Perbandingan Status dengan Kompetitor

Sebagai referensi, platform SaaS pendidikan lain di Indonesia yang sudah mature:

| Aspek | NOS Status | Praktik Industri |
|-------|------------|-----------------|
| Privacy Policy publik | ❌ Tidak ada | ✅ Semua SaaS pendidikan punya |
| DPO terdaftar | ❌ Tidak ada | ✅ Direkomendasikan |
| PSE terdaftar | ❌ Belum | ✅ Wajib sejak 2020 |
| Hak hapus data | ❌ Tidak ada | ✅ GDPR-equivalent features |
| e-Faktur pajak | ❌ Tidak ada | ✅ PKP wajib punya |
| Breach notification SOP | ❌ Tidak ada | ✅ Best practice |

---

*Laporan ini dibuat berdasarkan analisis source code, database schema, dan dokumen legal yang ditemukan di repository NOS. Rekomendasi hukum bersifat informatif dan harus dikonfirmasi oleh pengacara yang berkualifikasi untuk konteks hukum Indonesia yang berlaku.*

**Tanggal:** 4 Desember 2026  
**Versi:** 1.0  
**Dibuat oleh:** Kiro AI — Radical Honest Audit Series (Report #10)
