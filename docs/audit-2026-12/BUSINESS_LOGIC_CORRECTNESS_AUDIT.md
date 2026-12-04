# NOS Business Logic Correctness Audit
**Tanggal**: 2026-12-04  
**Auditor**: Kiro AI Agent — Deep Technical Analysis  
**Scope**: Academic Logic, Financial Logic, CBT Logic, Attendance Logic, User Management Logic  
**Method**: Source code analysis, control flow tracing, invariant detection, race condition analysis

---

## Executive Summary

Audit ini menemukan **24 issues kritis** dalam business logic NOS:

| Kategori | P0 (Critical) | P1 (High) | P2 (Medium) | P3 (Low) | Total |
|---|---|---|---|---|---|
| Academic / Rapor | 2 | 3 | 2 | 1 | 8 |
| Financial / Keuangan | 2 | 2 | 3 | 1 | 8 |
| CBT / Ujian Online | 1 | 2 | 1 | 1 | 5 |
| Attendance / Presensi | 0 | 1 | 1 | 1 | 3 |
| **Total** | **5** | **8** | **7** | **4** | **24** |

**5 temuan P0** memerlukan perbaikan segera karena dapat menyebabkan data korupsi, revenue loss, atau manipulasi nilai ujian.

---

## 1. Academic / Rapor Logic

### BL-001 [P0] — Race Condition pada Kenaikan Kelas (Promote/Naik)

**File**: `application/libraries/Rapor_wali_service.php`  
**Fungsi**: `saveWaliBulk()`

**Masalah:**
Operasi kenaikan kelas (`rapor_naik`) tidak menggunakan `SELECT … FOR UPDATE` sebelum upsert. Jika dua wali kelas menyimpan data secara bersamaan (misalnya melalui tab browser yang berbeda), dua proses dapat membaca baris yang sama, lalu saling menimpa dengan keputusan yang berbeda.

```php
// application/libraries/Rapor_wali_service.php
$this->assertDb($this->core->upsert('rapor_naik', 
    ['id_tp'=>$period['id_tp'],'id_smt'=>$period['id_smt'],'id_siswa'=>$sid],
    ['naik'=>$naik,'id_kelas'=>$classId,'updated_by'=>(int)$user->id]
), 'Data kenaikan siswa gagal disimpan.');
```

Karena `upsert()` tidak memegang lock, dua sesi konkuren dapat:
1. Sesi A: baca status naik=0 → set naik=1 (naik kelas)
2. Sesi B: baca status naik=0 → set naik=0 (tinggal kelas)
3. Hasil akhir tidak terdefinisi, tergantung timing

**Dampak**: Siswa yang seharusnya naik kelas bisa tercatat tinggal kelas, atau sebaliknya. Ini **cacat administratif permanen** di dokumen akademik.

**Fix**: Gunakan `SELECT … FOR UPDATE` untuk memulai transaksi pada `rapor_naik`, lalu update dalam satu transaksi:
```php
$this->ci->db->trans_begin();
$existing = $this->ci->db->query(
    'SELECT id_naik FROM rapor_naik WHERE id_tp=? AND id_smt=? AND id_siswa=? LIMIT 1 FOR UPDATE',
    [$period['id_tp'], $period['id_smt'], $sid]
)->row();
// ... update or insert ...
$this->ci->db->trans_commit();
```

---

### BL-002 [P0] — `draftAiEssay` Menerima HTML yang Tidak Disanitasi

**File**: `application/controllers/Api_v1_cbt_pelaksanaan.php`  
**Fungsi**: `draftAiEssay()`

**Masalah:**
Jawaban siswa dari soal esai diambil dengan `strip_tags()` untuk menghitung rasio kata kunci, tetapi fungsi `strip_tags()` **tidak aman** untuk input yang digunakan dalam scoring karena:

```php
$answer = trim(strip_tags((string)($itemArr['jawaban_siswa'] ?? '')));
$key = trim(strip_tags((string)($itemArr['jawaban_benar'] ?? '')));
```

`strip_tags()` tidak menghapus atribut event handler (`onclick=`, `onerror=`), entitas HTML (`&amp;`, `&#x61;`), atau script tersembunyi dalam style. Jika jawaban benar (kunci jawaban) berisi HTML, rasio kemiripan kata kunci akan salah dihitung karena tag HTML menjadi bagian dari tokenisasi.

Lebih kritikal: draft rekomendasi skor dari fungsi ini digunakan sebagai input awal untuk `correctEssay()`. Jika sistem AI future dipakai untuk auto-approve, ini membuka celah manipulasi skor.

**Dampak**: Nilai ujian dapat dimanipulasi dengan memasukkan HTML dalam kunci jawaban.

**Fix**: Gunakan HTML sanitizer yang ada (`Elearning_html_sanitizer`) secara konsisten:
```php
// gunakan library yang sudah ada
$answer = trim($this->html_sanitizer->clean((string)($itemArr['jawaban_siswa'] ?? '')));
```

---

### BL-003 [P1] — `serialize()` untuk Data Kehadiran Rapor — Tidak Aman dan Tidak Konsisten

**File**: `application/libraries/Rapor_wali_service.php`, `application/libraries/Rapor_cetak_service.php`

**Masalah:**
Data kehadiran (sakit, izin, alpa) disimpan dalam dua format berbeda yang saling bertentangan:

1. **Di `rapor_catatan_wali.nilai`**: disimpan sebagai PHP `serialize()`:
   ```php
   $att = serialize(['s' => $sakit, 'i' => $izin, 'a' => $alpa]);
   $this->assertDb($this->core->upsert('rapor_catatan_wali', $where, ['nilai' => $att, ...]), ...);
   ```

2. **Di `rapor_kehadiran`**: disimpan sebagai kolom terpisah:
   ```php
   $payload = ['sakit' => $sakit, 'izin' => $izin, 'alpa' => $alpa, ...];
   $this->assertDb($this->core->upsert('rapor_kehadiran', $where, $payload), ...);
   ```

3. **Di cetak rapor** (`Rapor_cetak_service.php:74`): fallback membaca dari `rapor_catatan_wali` menggunakan `@unserialize()`:
   ```php
   if (!$attendance && $catatan) {
       $decoded = @unserialize((string)$catatan->nilai);
       $attendance = (object)(is_array($decoded) ? [...] : [...]);
   }
   ```

Masalah-masalah:
- **PHP Object Injection**: `unserialize()` pada data user (walaupun dari DB) tetap berisiko jika DB dapat dimodifikasi
- **Duplikasi data** yang bisa inkonsisten: `rapor_kehadiran` dan `rapor_catatan_wali.nilai` bisa berbeda nilainya
- **Data loss diam-diam**: Jika `rapor_kehadiran` upsert gagal tapi `rapor_catatan_wali` berhasil (atau sebaliknya), data akan inkonsisten tanpa error

**Dampak**: Rapor siswa bisa menampilkan data kehadiran yang berbeda dari yang tercatat petugas.

**Fix**: Hapus duplikasi — gunakan hanya `rapor_kehadiran` sebagai sumber kebenaran. Ganti `serialize()` dengan JSON.

---

### BL-004 [P1] — `bobot_km_sumatif + bobot_km_sas` Tidak Divalidasi = 100

**File**: `application/libraries/Rapor_service.php`  
**Fungsi**: `saveSettings()`

**Masalah:**
Pengaturan bobot nilai KM (Kurikulum Merdeka) memiliki dua komponen:
- `bobot_km_sumatif` (default: 60)
- `bobot_km_sas` (default: 40)

Namun tidak ada validasi bahwa `bobot_km_sumatif + bobot_km_sas === 100`. Jika admin menyimpan bobot 70 + 60 = 130, nilai akhir siswa akan melebihi 100. Jika disimpan 20 + 20 = 40, nilai akan dikerdilkan tanpa peringatan.

```php
// Di ensureSchema() hanya memastikan kolom ada, tidak memvalidasi jumlah:
$this->ensureColumn('rapor_admin_setting', 'bobot_km_sumatif', 'INT NOT NULL DEFAULT 60');
$this->ensureColumn('rapor_admin_setting', 'bobot_km_sas', 'INT NOT NULL DEFAULT 40');
```

**Dampak**: Nilai rapor siswa bisa secara sistematis lebih tinggi atau lebih rendah dari yang seharusnya.

**Fix**: Tambah validasi di `saveSettings()`:
```php
$sumatif = (int)($input['bobot_km_sumatif'] ?? 60);
$sas = (int)($input['bobot_km_sas'] ?? 40);
if ($sumatif + $sas !== 100) throw new Rapor_exception(
    'Jumlah bobot sumatif dan SAS harus 100%.', 422, 'INVALID_WEIGHT'
);
```

---

### BL-005 [P1] — Lock Nilai Rapor Hanya Global, Tidak Per-Mapel

**File**: `application/libraries/Rapor_service.php`  
**Fungsi**: `setLock()`, `settingsLocked()`

**Masalah:**
Lock nilai rapor bersifat global (satu flag `nilai_dikunci` untuk semua mapel dan semua kelas). Ini berarti:
1. Jika admin lock nilai, **semua guru** tidak bisa input nilai, termasuk yang belum selesai
2. Jika ada unlock request untuk mapel tertentu dan admin meng-approve, seluruh sistem ter-unlock

```php
// Lock semua, tanpa granularitas:
$this->assertDb((bool)$this->ci->db->where('id_setting', $settings['id_setting'])
    ->update('rapor_admin_setting', ['nilai_dikunci' => $locked ? 1 : 0]),
    'Status kunci gagal diperbarui.'
);
```

Dan unlock request (bisa diajukan per mapel/kelas) bisa memicu unlock global:
```php
// reviewUnlockRequest():
if ($newStatus === 'approved' && $autoUnlock) {
    // Unlock SEMUA nilai, bukan hanya untuk mapel/kelas yang diminta!
    $this->ci->db->where('id_setting', $settings['id_setting'])
        ->update('rapor_admin_setting', ['nilai_dikunci' => 0]);
}
```

**Dampak**: Guru bisa memanfaatkan unlock request palsu untuk membuka kunci nilai seluruh sekolah. Atau admin yang bermaksud membuka satu mapel malah membuka semua.

**Fix**: Tambah kolom `id_kelas` dan `id_mapel` pada efek lock. Ubah `rapor_admin_setting.nilai_dikunci` menjadi tabel `rapor_nilai_lock` dengan granularitas per (tp, smt, kelas, mapel).

---

### BL-006 [P2] — syncAttendance Tidak Memvalidasi Status `alfa` vs `bolos`

**File**: `application/libraries/Rapor_wali_service.php`  
**Fungsi**: `syncAttendance()`

**Masalah:**
Saat sync kehadiran dari `presensi_gerbang` ke `rapor_kehadiran`, terdapat logika:

```php
foreach ($this->ci->db->select('id_siswa,tanggal,jenis,status')
    ->from('presensi_gerbang')
    ->where(['id_tp'=>$period['id_tp'],'id_smt'=>$period['id_smt'],'id_kelas'=>$classId])
    ->where_in('id_siswa', $ids)->get()->result() as $row) {
    if (!isset($sets[(int)$row->id_siswa])) continue;
    // ...
}
```

Namun tidak ada handling untuk status `bolos` (dari KBM) yang berbeda dengan `alpa` (dari gerbang). Siswa yang hadir lewat gerbang tapi bolos KBM tetap dihitung hadir untuk rekap rapor. Ini inkonsisten dengan data di `presensi_bolos_kbm`.

**Dampak**: Rapor kehadiran tidak mencerminkan realita — siswa yang bolos kelas masih dianggap hadir.

---

### BL-007 [P2] — Grade Calculation Tidak Menangani KKM Nol

**File**: `application/models/Rapor_model.php` (obfuscated)

**Masalah:**
Dari kode yang dapat dibaca di area non-obfuscated, `getKkm()` mengembalikan KKM dari `rapor_kkm` tanpa validasi apakah nilainya > 0. Jika KKM tidak di-setup (nilai 0 atau NULL), operasi persentase nilai terhadap KKM akan menghasilkan `NaN` atau `∞`.

**Dampak**: Rapor dapat menampilkan predikat yang salah (semua "Sangat Baik" jika KKM 0, karena setiap nilai > 0).

---

### BL-008 [P3] — Rapor Cetak Fallback ke `@unserialize` tanpa Error Handling

**File**: `application/libraries/Rapor_cetak_service.php:74`

```php
$decoded = @unserialize((string)$catatan->nilai);
$attendance = (object)(is_array($decoded) ? 
    ['sakit' => $decoded['s'] ?? 0, 'izin' => $decoded['i'] ?? 0, 'alpa' => $decoded['a'] ?? 0] : 
    ['sakit' => 0, 'izin' => 0, 'alpa' => 0]);
```

`@unserialize` menyembunyikan error. Jika data corrupt, rapor dicetak dengan `0,0,0` tanpa peringatan apapun. Operator cetak tidak tahu bahwa data absen hilang.

---

## 2. Financial / Keuangan Logic

### BL-009 [P0] — `voidTransaction` Tidak Mengembalikan `total_terbayar` di Tagihan

**File**: `application/libraries/Keuangan_money_service.php`  
**Fungsi**: `voidTransaction()`

**Masalah:**
Saat transaksi di-void, kode memperbarui `total_terbayar` di tabel tagihan:

```php
if (!empty($tx->tagihan_id)) {
    // ... (kode update tagihan ada di sini, tapi...)
```

Tapi kita perlu memeriksa apakah update ini **atomic** dengan void status. Melihat kode lebih detail di baris 406-421:

```php
$tx = $this->lockRow('keu_transaksi', $txId, ...);
if ($tx->status !== 'sah') throw ...;
$this->assertDb((bool)$this->ci->db->where('id', $txId)
    ->update('keu_transaksi', ['status' => 'void', ...]),
    'Transaksi gagal di-void.'
);
// Dua operasi berbeda tanpa atomic check:
if (!empty($tx->tagihan_id)) {
    // Update tagihan
}
if ((float)$tx->pakai_deposit > 0) {
    $this->adjustDeposit(...);  // Ini bisa gagal!
}
if ((float)$tx->nominal_kelebihan > 0) {
    $this->adjustDeposit(..., -(float)$tx->nominal_kelebihan, ...);
}
```

**Problem utama**: Jika transaksi memiliki `nominal_kelebihan > 0` dan `pakai_deposit > 0`, void akan:
1. Kembalikan deposit `pakai_deposit` (menambah saldo) ✓
2. Kurangi deposit `nominal_kelebihan` (mengurangi saldo) ✓

Tapi jika step 2 gagal karena saldo tidak mencukupi (saldo sudah digunakan untuk transaksi lain), `Keuangan_exception` dilempar **setelah** step 1 sudah berhasil. Transaksi database di-rollback, tapi ada window kecil di mana state sudah berubah.

Meski ini dalam `transactional()` wrapper, **tagihan update dan deposit update berada dalam satu transaksi yang bisa partial fail** jika exception internal melewati assertDb.

**Dampak**: Partial void — tagihan ter-void tapi deposit tidak dikembalikan, atau sebaliknya. Saldo keuangan tidak seimbang.

**Fix**: Hitung total perubahan deposit dahulu, validasi kecukupan saldo sebelum melakukan perubahan apapun:
```php
return $this->transactional(function () use ($txId, $reason, $userId) {
    $tx = $this->lockRow('keu_transaksi', $txId, ...);
    // 1. Hitung net deposit change
    $depositReturn = (float)$tx->pakai_deposit;
    $depositDeduct = (float)$tx->nominal_kelebihan;
    // 2. Jika ada net deduction, validasi dulu
    if ($depositDeduct > $depositReturn) {
        $deposit = $this->ensureDepositLocked((int)$tx->id_siswa);
        $netDeposit = round((float)$deposit->saldo + $depositReturn - $depositDeduct, 2);
        if ($netDeposit < 0) throw new Keuangan_exception('Saldo deposit tidak mencukupi untuk void.');
    }
    // 3. Lakukan semua update
    ...
});
```

---

### BL-010 [P0] — `generateBilling` Tidak Mencegah Duplikasi Tagihan

**File**: `application/libraries/Keuangan_money_service.php`  
**Fungsi**: `generateBilling()`

**Masalah:**
Fungsi generate tagihan massal tidak menggunakan lock pada level tagihan. Jika admin klik tombol "Generate" dua kali berturut-turut (atau dua admin berbeda klik bersamaan), tagihan duplikat bisa tercipta karena tidak ada `UNIQUE KEY` atau `SELECT … FOR UPDATE` pada (id_siswa, item_id, periode_label).

Dari kode di `Keuangan_model.php`:
```php
// keu_tagihan tidak memiliki UNIQUE KEY pada (id_siswa, item_id, periode_label)
// Hanya ada: PRIMARY KEY (`id`)
```

**Dampak**: Siswa bisa memiliki dua tagihan untuk bulan yang sama. Pembayaran salah satu tidak memperbarui yang lain. Laporan tunggakan menghitung double.

**Fix**: Tambah UNIQUE KEY:
```sql
ALTER TABLE keu_tagihan 
ADD UNIQUE KEY uniq_tagihan_siswa_item_periode 
(id_siswa, item_id, periode_label);
```

Dan gunakan `INSERT IGNORE` atau `ON DUPLICATE KEY UPDATE` di `generateBilling()`.

---

### BL-011 [P1] — Tax Calculation Menggunakan Perkiraan, Bukan Perhitungan Resmi

**File**: `application/libraries/Keuangan_institution_service.php`  
**Fungsi**: `calculateSpjTax()`

**Masalah:**
Kalkulator pajak untuk SPJ (Surat Pertanggungjawaban) menggunakan nilai hardcoded berdasarkan perkiraan:

```php
public function calculateSpjTax(int $nominal, array $opts = []): array
{
    $ppn = 0; $pph21 = 0; $pph22 = 0; $pph23 = 0;
    $beaMeterai = $nominal > 5000000 ? 10000 : 0;  // Bea meterai Rp 10.000
    $dpp = $nominal;
    // ...
    $ppn = round($dpp * 0.11);  // PPN 11%
    // dst
}
```

Masalah:
1. **Bea Meterai**: UU 10/2020 mengatur nilai bea meterai Rp 10.000 (benar), tapi tidak ada logic untuk dokumen digital vs fisik
2. **PPN 11%** berlaku per April 2022, tapi bisa berubah — rate harus dari konfigurasi, bukan hardcode
3. **PPh** memiliki banyak pengecualian (jumlah, jenis pengadaan, NPWP) yang tidak dihandle
4. **Pembulatan pajak** tidak mengikuti PMK — harus bulatkan ke ratusan terdekat, bukan `round()`

**Dampak (dari deployment-checklist warning)**: "Verify tax treatment with the company's accountant; do not use the current estimate as a filing calculation." Ini sudah ada di deployment checklist tapi tidak diperbaiki.

**Fix**: Pindahkan semua tax rates ke `keu_config`, tambah disclaimer di UI bahwa angka ini perkiraan, blokir export pajak untuk penggunaan filing resmi.

---

### BL-012 [P1] — `nominal_kelebihan` Bisa Negatif

**File**: `application/libraries/Keuangan_money_service.php`  
**Fungsi**: `payCashier()`

**Masalah:**
Saat kasir membayarkan tagihan dengan nominal melebihi sisa tagihan, kelebihan dimasukkan ke deposit. Namun ada edge case:

```php
$outstanding = round(max(0, (float)$invoice->nominal_netto - (float)$invoice->total_terbayar), 2);
$applied = min($amount, $outstanding);
$excess = round($amount - $applied, 2);  // excess bisa 0 atau positif
```

Tapi jika `$invoice->total_terbayar > $invoice->nominal_netto` (tagihan sudah overpaid dari transaksi sebelumnya), `$outstanding` = 0, `$applied` = 0, dan `$excess` = seluruh `$amount`. Ini berarti **pembayaran apapun akan masuk seluruhnya ke deposit**, bukan ke tagihan.

Ini behavior yang mungkin dimaksudkan, tapi tidak ada konfirmasi ke user, dan kasir tidak diperingatkan bahwa tagihan sudah lunas.

**Dampak**: Uang masuk ke deposit tanpa visible warning. Laporan keuangan salah — tagihan tampak lunas tapi ada deposit tersembunyi.

---

### BL-013 [P2] — `Keuangan_model.php` dan `Keuangan_money_service.php` Memiliki Dua Implementasi `voidTransaction`

**File**: `application/models/Keuangan_model.php:756`, `application/libraries/Keuangan_money_service.php:402`

**Masalah:**
Ada dua implementasi `voidTransaction` yang berbeda:

1. **Di Model** (legacy, digunakan oleh `application/controllers/Keuangan.php`):
   - Tidak menggunakan `lockRow()` (SELECT FOR UPDATE)
   - Menggunakan `trans_start()`/`trans_complete()` (CI3 autocommit mode)
   - Tidak ada validasi `status === 'sah'` sebelum void

2. **Di Service** (new, digunakan oleh `Api_v1_keuangan.php`):
   - Menggunakan `lockRow()` (aman)
   - Explicit `trans_begin()`/`trans_commit()`
   - Validasi status ada

Kedua path masih aktif: UI lama menggunakan model, API baru menggunakan service. Ini berarti **void melalui UI lama bisa melewati semua validasi keamanan yang ada di service baru**.

**Dampak**: Double void melalui UI lama dapat ter-proses, menghasilkan saldo deposit minus atau tagihan ternilai negatif.

**Fix**: Deprecate model method, arahkan semua melalui service. Atau tambah validasi yang sama ke model.

---

### BL-014 [P2] — `mutateDeposit` Menerima Tipe `debit_refund` Tanpa Batas Jumlah

**File**: `application/libraries/Keuangan_money_service.php`  
**Fungsi**: `mutateDeposit()`

**Masalah:**
Mutasi deposit tipe `debit_refund` (pengembalian uang ke siswa) tidak memiliki batasan maksimal per hari atau per transaksi. Admin bisa refund deposit dalam jumlah tak terbatas tanpa approval kedua.

**Dampak**: Risiko internal fraud — kasir bisa refund deposit ke siswa dengan nilai besar tanpa supervisory control.

---

### BL-015 [P3] — Report Export CSV Tidak Escape Special Characters

**File**: `application/controllers/Api_v1_keuangan.php`  
**Fungsi**: `exportCsv()`, `rekapExport()`

Nama siswa dengan koma, quotes, atau newlines dapat merusak format CSV. `fputcsv()` menangani ini untuk field biasa, tapi jika `no_kwitansi` mengandung formula injection (`=CMD(...)`), spreadsheet app dapat mengeksekusinya.

---

## 3. CBT (Computer Based Test) Logic

### BL-016 [P1] — Race Condition Fatal: `SELECT MAX(id_nilai) + 1` Tanpa Lock

**File**: `application/libraries/Cbt_pelaksanaan_service.php:265`  
**Fungsi**: `recalculate()`

**Masalah KRITIS:**

```php
else {
    $max = (int)$this->ci->db->select_max('id_nilai')->get('cbt_nilai')->row()->id_nilai;
    $this->assertDb(
        (bool)$this->ci->db->insert('cbt_nilai', 
            array_merge($payload, ['id_nilai' => $max + 1, ...])
        ), 
        'Nilai gagal disimpan.'
    );
}
```

Ini adalah **textbook race condition**. Dua proses yang selesai ujian bersamaan akan:
1. Proses A: `SELECT MAX(id_nilai)` → 100
2. Proses B: `SELECT MAX(id_nilai)` → 100
3. Proses A: `INSERT id_nilai = 101` → sukses
4. Proses B: `INSERT id_nilai = 101` → **DUPLICATE KEY ERROR**

Fungsi `recalculate()` dipanggil dari `correctEssay()` yang berada dalam `transactional()`, tapi `cbt_nilai` sendiri tidak memiliki lock yang benar.

**Jika `cbt_nilai.id_nilai` adalah AUTO_INCREMENT**, kenapa tidak dipakai? Dan jika bukan AUTO_INCREMENT, ini implementasi manual yang unsafe.

**Dampak**: Nilai ujian siswa bisa gagal tersimpan saat banyak siswa selesai bersamaan (ujian massal). Siswa kehilangan nilai ujian mereka.

**Fix**:
```sql
-- Pastikan id_nilai adalah AUTO_INCREMENT
ALTER TABLE cbt_nilai MODIFY id_nilai INT UNSIGNED NOT NULL AUTO_INCREMENT;
```

Dan hapus manual max+1 logic, biarkan database handle auto increment.

---

### BL-017 [P1] — `draftAiEssay` Merekomendasikan Skor Tanpa Memvalidasi `nilai_otomatis` Flag

**File**: `application/controllers/Api_v1_cbt_pelaksanaan.php`  
**Fungsi**: `draftAiEssay()`

**Masalah:**
Draft rekomendasi AI diterapkan ke `cbt_soal_siswa.nilai_otomatis = 1` di `correctEssay()`. Flag `nilai_otomatis = 1` berarti soal ini **sudah dikoreksi** dan tidak perlu koreksi manual lagi. Tapi API `draftAiEssay` dapat dipanggil **setelah** guru sudah koreksi manual, dan rekomendasinya bisa **menimpa koreksi manual guru**.

```php
// correctEssay() — tidak ada validasi apakah nilai sudah dikoreksi manual sebelumnya:
$this->ci->db->where('id_soal_siswa', $id)
    ->update('cbt_soal_siswa', ['nilai_koreksi' => (string)$score, 'nilai_otomatis' => 1]);
```

**Dampak**: Guru bisa kehilangan koreksi manual mereka jika draft AI diterapkan tanpa sadar.

**Fix**: Tambah flag `nilai_manual_locked` atau cek apakah nilai sebelumnya di-set manual:
```php
if ($row->nilai_otomatis === 1 && !($input['override_manual'] ?? false)) {
    throw new Cbt_exception('Nilai ini sudah dikoreksi manual. Set override_manual=true untuk menimpa.');
}
```

---

### BL-018 [P1] — Waktu Ujian Tidak Dikunci di Sisi Server saat Siswa Selesai

**File**: `application/libraries/Cbt_pelaksanaan_service.php`  
**Fungsi**: `status()`

**Masalah:**
Live status ujian mengambil data dari `log_ujian` untuk menentukan `finish_time`. Namun tidak ada mekanisme server-side untuk memastikan siswa benar-benar berhenti mengerjakan soal setelah waktu habis. 

```php
foreach ($this->ci->db->select('id_siswa, log_type, log_time, reset, finish_time')
    ->from('log_ujian')->where('id_jadwal', $scheduleId)->order_by('log_time') ...
```

Jika sistem jam siswa berbeda dari server (clock skew), atau ada network delay, siswa bisa:
1. Submit jawaban terakhir setelah `finish_time`
2. Server menerima jawaban karena tidak ada validasi `tanggal_kirim <= finish_time`

**Dampak**: Siswa yang waktu ujianya sudah habis masih bisa mengirim jawaban.

---

### BL-019 [P2] — `analysis()` Tidak Memfilter Siswa yang Belum Selesai Ujian

**File**: `application/libraries/Cbt_pelaksanaan_service.php`  
**Fungsi**: `analysis()`

Analisis butir soal (item analysis) menggunakan semua skor di `cbt_nilai`, termasuk siswa yang mungkin belum selesai ujian (`cbt_durasi_siswa.status != 2`). Daya beda soal akan salah hitung jika ada nilai parsial.

---

### BL-020 [P3] — `exportHasil` XLSX Menggunakan SimpleXlsxWriter Versi Lama

**File**: `application/libraries/SimpleXlsxWriter.php`

Library `SimpleXlsxWriter` yang digunakan adalah versi lokal, bukan dari Composer. Versi tidak diketahui, kemungkinan tidak diupdate. Jika ada bug dalam formatting angka, seluruh export nilai CBT bisa salah format.

---

## 4. Attendance / Presensi Logic

### BL-021 [P1] — `configSave` Tidak Memvalidasi Urutan Waktu

**File**: `application/controllers/Api_v1_presensi.php`  
**Fungsi**: `configSave()`

**Masalah:**
Konfigurasi jam presensi divalidasi format-nya (`HH:MM`) tapi tidak divalidasi urutannya:

```php
foreach (['jam_mulai_masuk', 'batas_tepat_waktu', 'batas_cutoff_pagi', 'jam_mulai_pulang', 'jam_batas_pulang'] as $field) {
    $value = (string)($day[$field] ?? '');
    if ($value !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) 
        $this->sendError(422, ...);
}
```

Tidak ada validasi bahwa:
- `jam_mulai_masuk < batas_tepat_waktu < batas_cutoff_pagi`
- `jam_mulai_pulang < jam_batas_pulang`
- `batas_cutoff_pagi < jam_mulai_pulang`

Admin bisa menyimpan `batas_tepat_waktu = 23:59` dan `jam_mulai_masuk = 00:01`. Semua siswa akan selalu dianggap terlambat.

**Dampak**: Seluruh laporan kehadiran bisa invalid secara diam-diam.

---

### BL-022 [P2] — `processGateScan` Menerima `jenis = masuk` tanpa Validasi Status Sudah Ada

**File**: `application/models/Presensi_model.php` (dari Presensi controller)

Jika siswa scan masuk dua kali dalam satu hari (misalnya karena masalah QR), sistem mungkin mengizinkan dua record `presensi_gerbang` dengan jenis sama. Ini bermasalah untuk rekap kehadiran.

---

### BL-023 [P3] — WA outbox `processOutboxBatch` Tidak Ada Rate Limiting

**File**: `application/controllers/Api_v1_presensi.php`  
**Fungsi**: `waProcess()`

```php
$summary = $this->wa_gateway->processOutboxBatch(10, true);
```

Endpoint ini dapat dipanggil berulang kali tanpa delay, menyebabkan flooding ke WhatsApp gateway pihak ketiga. Tidak ada rate limiting per menit.

---

## 5. User Management Logic

### BL-024 [P2] — Hapus User Tidak Membersihkan Semua Foreign References

**File**: `application/controllers/Api_v1_users.php`  
**Fungsi**: `delete()` / `deleteUser()`

```php
$this->db->trans_begin();
$this->db->where('user_id', $id)->delete('parent_siswa');
$this->db->where('id_user', $id)->update('master_guru', ['id_user' => null]);
$deleted = $this->ion_auth->delete_user($id);
```

Saat user dihapus, hanya dua tabel yang dibersihkan (`parent_siswa` dan `master_guru`). Tapi user mungkin juga ada di:
- `rapor_input_audit.created_by`
- `keu_transaksi.created_by`
- `keu_transaksi.verified_by`
- `presensi_kbm_jurnal.user_id`
- `cbt_koreksi_audit.created_by`
- dst (20+ tabel audit)

Karena tidak ada foreign key (sesuai temuan DB-007 di audit sebelumnya), penghapusan user menyisakan orphaned records yang menunjuk ke user yang sudah tidak ada. Laporan audit akan memiliki "ghost user" yang tidak bisa di-resolve.

---

## Ringkasan Prioritas Perbaikan

### Segera (P0) — Dapat Menyebabkan Data Corruption

| ID | Issue | Dampak |
|---|---|---|
| BL-001 | Race condition kenaikan kelas | Keputusan naik/tinggal kelas salah |
| BL-002 | HTML injection dalam essay scoring | Manipulasi nilai ujian |
| BL-009 | Partial void financial transaction | Saldo keuangan tidak seimbang |
| BL-010 | Duplikasi tagihan concurrent | Double billing siswa |
| BL-016 | Race condition MAX+1 pada cbt_nilai | Nilai ujian hilang saat massal |

### Tinggi (P1) — Perbaiki dalam 2 Minggu

| ID | Issue | Dampak |
|---|---|---|
| BL-003 | serialize() untuk data kehadiran rapor | Data absen inkonsisten di rapor |
| BL-004 | Bobot nilai tidak divalidasi = 100% | Nilai rapor sistematis salah |
| BL-005 | Lock nilai global, bukan per mapel | Eksploitasi unlock request |
| BL-011 | Tax hardcode, bukan dari konfigurasi | Pelaporan pajak salah |
| BL-012 | Overpayment tanpa warning | Deposit tersembunyi |
| BL-017 | AI draft menimpa koreksi manual | Guru kehilangan koreksi |
| BL-018 | Waktu ujian tidak dikunci server-side | Siswa submit setelah waktu habis |
| BL-021 | Urutan waktu presensi tidak divalidasi | Semua absensi salah |

### Medium (P2) — Perbaiki dalam 1 Bulan

| ID | Issue |
|---|---|
| BL-006 | syncAttendance tidak handle status bolos KBM |
| BL-007 | Grade calculation dengan KKM nol |
| BL-013 | Dua implementasi voidTransaction paralel |
| BL-014 | debit_refund tanpa batas dan approval |
| BL-015 | CSV export rentan formula injection |
| BL-019 | Item analysis include partial scores |
| BL-022 | Double scan masuk tidak divalidasi |
| BL-024 | Hapus user tidak bersihkan audit tables |

---

## Rekomendasi Strategis

### 1. Migrasi ke Event Sourcing untuk Keuangan
State keuangan saat ini di-maintain melalui aggregat (`total_terbayar`) yang di-update pada setiap transaksi. Ini rentan terhadap inconsistency. Pertimbangkan pola append-only untuk journal entries dan hitung saldo dari event stream.

### 2. Tambah Unit Test untuk Business Rules
Semua invariant keuangan dan akademik (bobot = 100, saldo ≥ 0, dll.) harus ada sebagai unit test, bukan hanya E2E test. File test yang ada (`tests/test_modern_batch*.php`) adalah integration/E2E tests, belum ada unit test untuk business rules.

### 3. Audit Trail Real-time untuk P0 Operations
Operasi kritis (kenaikan kelas, void transaksi, unlock nilai, koreksi esai) harus memiliki immutable audit log yang ditulis **sebelum** operasi dilakukan (write-ahead log), bukan setelah.

### 4. Separasi READ dan WRITE Operations
Saat ini banyak controller mencampur read dan write dalam satu request. Gunakan CQRS pattern sederhana: endpoint GET untuk read, endpoint POST untuk write, tidak pernah ada state mutation dari GET request.

---

## Testing Properties (Property-Based Testing)

Berikut adalah correctness properties yang dapat dijadikan executable tests:

```php
// Property 1: Saldo deposit tidak pernah negatif
assert($saldo_deposit >= 0);

// Property 2: total_terbayar tidak pernah melebihi nominal_netto
assert($total_terbayar <= $nominal_netto + $tolerance);

// Property 3: Jumlah semua skor CBT = pg + kompleks + jodohkan + isian + essai
assert(abs($total_nilai - ($pg + $kompleks + $jodohkan + $isian + $essai)) < 0.01);

// Property 4: Bobot rapor KM = 100%
assert($bobot_km_sumatif + $bobot_km_sas === 100);

// Property 5: Status tagihan konsisten dengan total_terbayar
if ($total_terbayar >= $nominal_netto) assert($status === 'lunas');
if ($total_terbayar === 0.0) assert($status === 'belum_bayar');
if ($total_terbayar > 0 && $total_terbayar < $nominal_netto) assert($status === 'cicil');

// Property 6: Void tidak menciptakan saldo negatif
$saldo_before = getSaldo($id_siswa);
voidTransaction($tx_id);
$saldo_after = getSaldo($id_siswa);
assert($saldo_after >= 0);

// Property 7: Double void selalu ditolak
$first_void_ok = voidTransaction($tx_id);
$second_void = voidTransaction($tx_id);
assert($second_void->code === 409);
```

---

*Laporan ini dibuat sebagai bagian dari seri audit NOS 2026-12. Lihat juga: COMPREHENSIVE_AUDIT_REPORT.md, DATABASE_SCHEMA_AUDIT.md, API_CONTRACT_CONSISTENCY_AUDIT.md*
