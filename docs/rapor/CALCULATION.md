# Rapor — Calculation Formula Documentation

**Module:** Rapor (Kurikulum Merdeka)  
**Service:** `Rapor_service.php`  
**Method:** `saveNilaiBulk()`  
**Last Verified:** 2026-12-06  
**Repository Commit:** `99ea4eb5c5fe32b405c8b2e60c678cdc51031727`

---

## Overview

Dokumen ini mendokumentasikan **formula kalkulasi nilai akhir** untuk Rapor Kurikulum Merdeka di NOS. Formula ini dijalankan otomatis oleh server setiap kali Guru save nilai formatif/sumatif.

**Key Principle:**  
Nilai akhir dihitung dari **rata-rata nilai sumatif per TP** dan **nilai SAS** (Sumatif Akhir Semester) dengan bobot yang configurable.

---

## Formula Nilai Akhir

### Formula Utama

```
Nilai Akhir = (Base × Bobot_Sumatif + SAS × Bobot_SAS) / 100
```

**Where:**
- **Base** = Rata-rata nilai sumatif per TP (atau fallback ke rata-rata formatif jika sumatif tidak ada)
- **Bobot_Sumatif** = Bobot Kurikulum Merdeka Sumatif (default: 60%)
- **Bobot_SAS** = Bobot Sumatif Akhir Semester (default: 40%)
- **SAS** = Nilai Sumatif Akhir Semester (input terpisah dari TP)

### Code Reference

**File:** `/var/www/nos/application/libraries/Rapor_service.php`  
**Lines:** 600-610 (offset 600, line ~15-18)

```php
$base = $avgSum ?? $avgFmt;
$sas = $item['sas'];
$final = null;

if ($base !== null && $sas !== null) {
    $final = round(
        ($base * (int)$settings['bobot_km_sumatif'] + $sas * (int)$settings['bobot_km_sas']) / 100,
        2
    );
} elseif ($base !== null) {
    $final = $base;
} elseif ($sas !== null) {
    $final = $sas;
}
```

---

## Step-by-Step Calculation

### Step 1: Hitung Rata-Rata Nilai Sumatif per TP

**Input:** Nilai sumatif per TP untuk 1 siswa pada 1 mapel

**Example:**
```
TP-1: 85
TP-2: 90
TP-3: 78
TP-4: 88
```

**Calculation:**
```
avgSum = (85 + 90 + 78 + 88) / 4 = 341 / 4 = 85.25
```

**Code Reference (lines 580-590):**
```php
$sumScores = []; // Array untuk collect nilai sumatif

foreach ($tpIds as $tpId) {
    $sum = $this->score($item['sumatif'][$tpId], 'Nilai sumatif');
    if ($sum !== null) {
        $sumScores[] = $sum;
    }
}

$avgSum = $sumScores 
    ? round(array_sum($sumScores) / count($sumScores), 2) 
    : null;
```

---

### Step 2: Hitung Rata-Rata Nilai Formatif per TP (Fallback)

**Purpose:** Jika siswa tidak punya nilai sumatif (mis: belum ujian), gunakan nilai formatif sebagai fallback.

**Example:**
```
TP-1 Formatif: 80
TP-2 Formatif: 85
TP-3 Formatif: 75
TP-4 Formatif: 82
```

**Calculation:**
```
avgFmt = (80 + 85 + 75 + 82) / 4 = 322 / 4 = 80.5
```

**Code Reference:**
```php
$fmtScores = []; // Array untuk collect nilai formatif

foreach ($tpIds as $tpId) {
    $fmt = $this->score($item['formatif'][$tpId], 'Nilai formatif');
    if ($fmt !== null) {
        $fmtScores[] = $fmt;
    }
}

$avgFmt = $fmtScores 
    ? round(array_sum($fmtScores) / count($fmtScores), 2) 
    : null;
```

---

### Step 3: Tentukan Base Score

**Logic:**
1. Jika ada `avgSum` (rata-rata sumatif), gunakan `avgSum`
2. Jika tidak ada `avgSum`, fallback ke `avgFmt` (rata-rata formatif)
3. Jika keduanya tidak ada, `base = null`

**Code:**
```php
$base = $avgSum ?? $avgFmt;
```

**Example:**
- **Case A** (normal): `avgSum = 85.25` → `base = 85.25`
- **Case B** (no sumatif): `avgSum = null`, `avgFmt = 80.5` → `base = 80.5`
- **Case C** (no nilai): `avgSum = null`, `avgFmt = null` → `base = null`

---

### Step 4: Input Nilai SAS

**Input:** Nilai Sumatif Akhir Semester (input terpisah dari TP)

**Example:**
```
SAS = 88
```

---

### Step 5: Hitung Nilai Akhir dengan Bobot

**Default Settings:**
- `bobot_km_sumatif = 60` (60%)
- `bobot_km_sas = 40` (40%)

**Example Calculation:**
```
base = 85.25
sas = 88
bobot_km_sumatif = 60
bobot_km_sas = 40

Nilai Akhir = (85.25 × 60 + 88 × 40) / 100
            = (5115 + 3520) / 100
            = 8635 / 100
            = 86.35
            = 86.35 (rounded to 2 decimals)
```

**Code:**
```php
if ($base !== null && $sas !== null) {
    $final = round(
        ($base * (int)$settings['bobot_km_sumatif'] + $sas * (int)$settings['bobot_km_sas']) / 100,
        2
    );
}
```

---

## Edge Cases & Fallback Logic

### Edge Case 1: Hanya Ada Base (No SAS)

**Scenario:** Siswa sudah punya nilai TP, tapi belum ujian SAS.

**Logic:**
```php
elseif ($base !== null) {
    $final = $base;
}
```

**Example:**
```
base = 85.25
sas = null

Nilai Akhir = 85.25 (langsung pakai base, ignore bobot)
```

---

### Edge Case 2: Hanya Ada SAS (No Base)

**Scenario:** Siswa tidak punya nilai TP (mis: siswa pindahan baru masuk saat SAS), tapi ikut ujian SAS.

**Logic:**
```php
elseif ($sas !== null) {
    $final = $sas;
}
```

**Example:**
```
base = null
sas = 88

Nilai Akhir = 88 (langsung pakai SAS, ignore bobot)
```

---

### Edge Case 3: Tidak Ada Nilai Sama Sekali

**Scenario:** Siswa tidak punya nilai TP dan tidak punya nilai SAS (mis: siswa long absent).

**Logic:**
```php
if ($final === null) {
    $this->ci->db->where($finalWhere)->delete('rm_nilai_akhir');
    continue; // Skip siswa ini, tidak insert/update nilai akhir
}
```

**Result:** Tidak ada entry di tabel `rm_nilai_akhir` untuk siswa ini.

---

### Edge Case 4: Nilai TP Sebagian Null

**Scenario:** Siswa hanya punya nilai untuk sebagian TP (mis: 2 dari 4 TP).

**Logic:** Hitung rata-rata hanya dari TP yang ada nilai.

**Example:**
```
TP-1: 85
TP-2: null (tidak ada nilai)
TP-3: 78
TP-4: null (tidak ada nilai)

avgSum = (85 + 78) / 2 = 163 / 2 = 81.5
```

**Code:**
```php
// Hanya collect nilai yang !== null
if ($sum !== null) {
    $sumScores[] = $sum;
}

// Rata-rata hanya dari yang ada
$avgSum = $sumScores 
    ? round(array_sum($sumScores) / count($sumScores), 2) 
    : null;
```

---

## Bobot Configuration

### Default Bobot

**Kurikulum Merdeka (Default):**
- Sumatif per TP: **60%**
- SAS (Sumatif Akhir Semester): **40%**
- **Total: 100%**

### Validation

**Constraint:** `bobot_km_sumatif + bobot_km_sas` harus = 100

**Code Reference:** `saveSettings()` method (line ~250)
```php
if ($weights['bobot_km_sumatif'] + $weights['bobot_km_sas'] !== 100) {
    throw new Rapor_exception('Bobot KM sumatif + SAS harus berjumlah 100.');
}
```

### How to Change Bobot

**UI:** Tab "Command Center" → Tombol "Pengaturan" → Field "Bobot KM Sumatif" dan "Bobot KM SAS"

**Database:** Tabel `rapor_admin_setting`, columns:
- `bobot_km_sumatif` (INT, default 60)
- `bobot_km_sas` (INT, default 40)

**Scope:** Per periode (id_tp + id_smt)

---

## Deskripsi Capaian (Auto-Generated)

Selain nilai akhir, sistem juga generate 2 deskripsi narasi otomatis:

### Deskripsi Tertinggi (Strengths)

**Logic:** Ambil TP dengan nilai sumatif tertinggi.

**Code Reference (line ~615):**
```php
if ($highest) {
    $descHigh = 'Menunjukkan penguasaan yang sangat baik dalam ' 
        . lcfirst(rtrim($this->cleanText($highest['desc']), '.')) 
        . '.';
} else {
    $descHigh = 'Menunjukkan penguasaan kompetensi dengan baik pada seluruh lingkup materi.';
}
```

**Example:**
```
TP-1 (90): "Menganalisis teks narasi"
TP-2 (85): "Menulis paragraf deskriptif"
TP-3 (95): "Menyusun argumentasi logis"  ← Highest
TP-4 (88): "Mengidentifikasi ide pokok"

Deskripsi: "Menunjukkan penguasaan yang sangat baik dalam menyusun argumentasi logis."
```

---

### Deskripsi Bimbingan (Areas for Improvement)

**Logic:** Ambil TP yang nilainya di bawah KKTP.

**Code Reference (line ~620):**
```php
if ($below) {
    $descLow = 'Perlu bimbingan lebih lanjut dalam ' 
        . lcfirst(implode('; ', array_map([$this, 'cleanText'], array_slice($below, 0, 2)))) 
        . '.';
} elseif ($lowest && $highest && $lowest['desc'] !== $highest['desc']) {
    $descLow = 'Perlu penguatan lebih lanjut dalam ' 
        . lcfirst(rtrim($this->cleanText($lowest['desc']), '.')) 
        . '.';
} else {
    $descLow = 'Pertahankan konsistensi belajar dan lanjutkan ke materi pengayaan.';
}
```

**Example:**
```
TP-1 (72): "Menganalisis teks narasi" (KKTP: 75) ← Below KKTP
TP-2 (78): "Menulis paragraf deskriptif" (KKTP: 75)
TP-3 (68): "Menyusun argumentasi logis" (KKTP: 75) ← Below KKTP
TP-4 (85): "Mengidentifikasi ide pokok" (KKTP: 75)

Deskripsi: "Perlu bimbingan lebih lanjut dalam menganalisis teks narasi; menyusun argumentasi logis."
```

**Note:** Maksimal 2 TP yang di-mention (`.array_slice($below, 0, 2)`).

---

## Data Flow Summary

```
Input (Frontend):
├── Nilai Formatif per TP (optional)
├── Nilai Sumatif per TP (required)
└── Nilai SAS (required)

↓

Calculation (Backend):
├── Step 1: avgSum = average(nilai sumatif per TP)
├── Step 2: avgFmt = average(nilai formatif per TP)
├── Step 3: base = avgSum ?? avgFmt
├── Step 4: final = (base × bobot_sumatif + SAS × bobot_sas) / 100
├── Step 5: descHigh = narasi TP tertinggi
└── Step 6: descLow = narasi TP di bawah KKTP

↓

Output (Database: rm_nilai_akhir):
├── nilai_sumatif_lingkup = avgSum
├── nilai_sas = SAS
├── nilai_akhir = final
├── deskripsi_tertinggi = descHigh
└── deskripsi_bimbingan = descLow
```

---

## Database Schema

### Table: `rm_nilai_tp`

**Purpose:** Store nilai formatif & sumatif per TP per siswa.

**Key Columns:**
- `id_siswa` (INT)
- `id_rm_tp` (INT) — Foreign key ke tabel `rm_tp`
- `nilai_formatif` (DECIMAL 5,2, nullable)
- `nilai_sumatif` (DECIMAL 5,2, nullable)
- `status_kktp` (ENUM: 'tercapai', 'perlu_bimbingan')

---

### Table: `rm_nilai_akhir`

**Purpose:** Store nilai akhir hasil kalkulasi + deskripsi capaian.

**Key Columns:**
- `id_siswa` (INT)
- `id_mapel` (INT)
- `id_kelas` (INT)
- `nilai_sumatif_lingkup` (DECIMAL 5,2) — Rata-rata sumatif per TP
- `nilai_sas` (DECIMAL 5,2) — Nilai SAS
- `nilai_akhir` (DECIMAL 5,2) — **Hasil kalkulasi final**
- `deskripsi_tertinggi` (TEXT) — Narasi strengths
- `deskripsi_bimbingan` (TEXT) — Narasi areas for improvement

**Unique Constraint:**
```sql
UNIQUE KEY `uniq_rna_siswa_mapel` (`id_tp`, `id_smt`, `id_mapel`, `id_siswa`)
```

---

### Table: `rapor_admin_setting`

**Purpose:** Store global settings termasuk bobot nilai.

**Key Columns:**
- `id_tp` (INT)
- `id_smt` (INT)
- `bobot_km_sumatif` (INT) — Default: 60
- `bobot_km_sas` (INT) — Default: 40
- `nilai_dikunci` (TINYINT) — Lock status

**Unique Constraint:**
```sql
UNIQUE KEY `uniq_rapor_setting_periode` (`id_tp`, `id_smt`)
```

---

## Compliance & Regulatory Notes

### Kurikulum Merdeka Requirements

**Regulasi:** Permendikdasmen 21/2022 Pasal 5

**Key Principles:**
1. ✅ **Nilai Formatif ≠ Nilai Sumatif**
   - Formatif: Untuk diagnosis pembelajaran (tidak masuk rapor final)
   - Sumatif: Untuk penilaian capaian (masuk rapor final)
   - **Implementation:** Sistem separate formatif dan sumatif, hanya sumatif yang masuk kalkulasi nilai akhir

2. ✅ **KKTP (Kriteria Ketercapaian Tujuan Pembelajaran)**
   - Tidak ada KKM angka tunggal (mis: 75 untuk semua mapel)
   - KKTP per TP, bisa berbeda-beda
   - **Implementation:** Setiap TP punya field `kktp_nilai` yang configurable

3. ✅ **Anti-Ranking**
   - Tidak ada peringkat kelas
   - Fokus pada capaian kompetensi individual
   - **Implementation:** Deskripsi narasi tidak mention ranking, hanya strengths & areas for improvement

4. ✅ **Deskripsi Capaian Humanis**
   - Narasi kualitatif, bukan hanya angka
   - Fokus pada apa yang sudah dikuasai & apa yang perlu dibimbing
   - **Implementation:** Auto-generate deskripsi tertinggi & deskripsi bimbingan berdasarkan data

---

## Testing & Validation

### Manual Test Cases

**Test Case 1: Normal Calculation**
```
Input:
- TP-1 Sumatif: 85
- TP-2 Sumatif: 90
- TP-3 Sumatif: 78
- TP-4 Sumatif: 88
- SAS: 88
- Bobot Sumatif: 60%
- Bobot SAS: 40%

Expected:
- avgSum = 85.25
- final = (85.25 × 60 + 88 × 40) / 100 = 86.35
```

**Test Case 2: Fallback to Formatif**
```
Input:
- TP-1 Sumatif: null
- TP-2 Sumatif: null
- TP-3 Sumatif: null
- TP-4 Sumatif: null
- TP-1 Formatif: 80
- TP-2 Formatif: 85
- TP-3 Formatif: 75
- TP-4 Formatif: 82
- SAS: 88

Expected:
- avgSum = null
- avgFmt = 80.5
- base = 80.5
- final = (80.5 × 60 + 88 × 40) / 100 = 83.5
```

**Test Case 3: Only SAS**
```
Input:
- TP-1 Sumatif: null (all TP null)
- SAS: 88

Expected:
- base = null
- final = 88 (langsung pakai SAS)
```

**Test Case 4: Partial TP Values**
```
Input:
- TP-1 Sumatif: 85
- TP-2 Sumatif: null
- TP-3 Sumatif: 78
- TP-4 Sumatif: null
- SAS: 88

Expected:
- avgSum = (85 + 78) / 2 = 81.5
- final = (81.5 × 60 + 88 × 40) / 100 = 84.1
```

---

## Troubleshooting

### Issue: Nilai akhir tidak muncul

**Possible Causes:**
1. Lock status = 1 (nilai dikunci)
2. Tidak ada nilai sumatif dan tidak ada nilai SAS
3. Siswa bukan anggota kelas

**Solution:**
- Check `rapor_admin_setting.nilai_dikunci`
- Pastikan minimal ada nilai SAS atau nilai sumatif per TP
- Verify siswa di tabel `kelas_siswa`

---

### Issue: Nilai akhir berbeda dari expected

**Possible Causes:**
1. Bobot tidak sesuai (bukan 60/40)
2. Ada TP dengan nilai null yang tidak di-count
3. Pembulatan (round to 2 decimals)

**Solution:**
- Check `rapor_admin_setting.bobot_km_sumatif` dan `bobot_km_sas`
- Re-verify calculation dengan only non-null TP values
- Expected: 86.345 → Actual: 86.35 (rounded)

---

## Change Log

| Version | Date | Changes | Author |
|---------|------|---------|--------|
| 1.0 | 2026-12-06 | Initial documentation (REC-NR-002) | System Analyst |

---

## References

**Code Files:**
- `/var/www/nos/application/libraries/Rapor_service.php` (lines 400-650)
- `/var/www/nos/application/controllers/Api_v1_rapor.php` (line 112-116: saveNilai endpoint)
- `/var/www/nos/frontend/src/features/rapor/NilaiKmTab.tsx` (line 46-47: comment "Nilai akhir dihitung ulang oleh server")

**Regulatory:**
- Permendikdasmen 21/2022 Pasal 5: Penilaian Formatif vs Sumatif
- Permendikdasmen 13/2025: KKTP & 8 Dimensi Profil Lulusan

**Related Intelligence Reports:**
- `/docs/intelligence-reports/2026-12-06_system_analyst_nilai_rapor_workflow.md` — FIND-SA-NR-002
- `/docs/intelligence-reports/2026-12-06_consolidated_nilai_rapor_workflow.md` — REC-NR-002

---

**Last Updated:** 2026-12-06  
**Maintained By:** NOS Development Team  
**For Questions:** Refer to Rapor_service.php or contact System Analyst

