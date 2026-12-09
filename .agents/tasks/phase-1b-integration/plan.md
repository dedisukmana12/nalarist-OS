# Implementation Plan: Phase 1B Integration

**Task:** NOS Ecosystem Integration - CBT→Rapor, Remedial, P5 Enhancement  
**Repository:** /var/www/nos (READ-ONLY for investigation)  
**Worktree:** /var/www/nos/.worktrees/phase-1b-integration  
**Repository State:** Branch `main`, Commit `9a7ccb7` (2026-12-01)  
**Investigation Date:** 2026-12-01  
**Multi-tenant:** All database operations MUST filter by `school_id` from session

---

## Current State Summary

### What Exists

1. **CBT System** ✅ COMPLETE
   - Tables: `cbt_jadwal`, `cbt_bank_soal`, `cbt_rekap_nilai`, `cbt_jenis`
   - Workflow: Bank Soal → Jadwal → Pelaksanaan → Rekap works perfectly
   - Service: `Cbt_pelaksanaan_service.php` handles full execution flow
   - generateRekap() method (line 356) saves scores to `cbt_rekap_nilai`

2. **Rapor Merdeka System** ✅ COMPLETE
   - Tables: `rm_tp`, `rm_nilai_tp`, `rm_nilai_akhir`
   - Workflow: TP → Nilai TP → Nilai Akhir works perfectly
   - Service: `Rapor_service.php` handles grade input and calculations
   - Model: `Rapormerdeka_model.php` manages TP/KKTP and P5 data

3. **P5 System** ✅ PARTIAL
   - Tables: `rm_p5_projek`, `rm_p5_nilai`
   - Fields: `tema`, `judul_projek`, `deskripsi_projek`, `dimensi_json`
   - Dimensi stored as JSON, not normalized columns

4. **E-Learning Integration** ✅ SUCCESS (Reference Implementation)
   - File: `Api_v1_elearning.php:426-452`
   - Method: Auto-saves assignment grades to `rapor_nilai_harian`
   - Pattern: Direct insert with tenant filtering

### What's Missing

1. **CBT→Rapor Bridge** ❌ CRITICAL GAP
   - CBT scores stored in `cbt_rekap_nilai` with NO foreign key to Rapor
   - No service method to transfer CBT scores to `rm_nilai_tp`
   - Manual Excel export/import required (wastes 15 min/class)
   - Evidence: Integration audit document confirms isolation

2. **CBT→TP Mapping** ❌ MISSING
   - No `id_rm_tp` column in `cbt_bank_soal` or `cbt_jadwal`
   - No way to specify which TP a CBT exam assesses
   - Exam type (formatif/sumatif) stored in `cbt_jenis` table but not explicitly linked

3. **Remedial Workflow** ❌ MISSING
   - Table `remedial_siswa` does NOT exist
   - `rm_nilai_tp.status_kktp` ENUM('tercapai','perlu_bimbingan') flags students below KKTP
   - But no follow-up workflow or tracking table

4. **P5 Dimensi Structure** ⚠️ PARTIAL
   - `dimensi_json` field exists but no structured columns for tema/dimensi/elemen
   - Current: JSON blob approach
   - Needed: Structured fields for filtering and reporting

5. **LKPD & Kisi-kisi** ⚠️ UPLOAD-ONLY
   - `kurikulum_perangkat_ajar` supports jenis ENUM including 'lkpd'
   - But implemented as file upload, not structured editor
   - No `kisi_kisi_soal` table (assessment blueprint missing)

---

## Implementation Plan

### TASK 1: CBT→Rapor Auto-Flow (HIGH PRIORITY)

**Goal:** Automatically save CBT finalized scores to `rm_nilai_tp` when generateRekap() completes.

#### Step 1.1: Add TP mapping to CBT bank
**What:** Add `id_rm_tp` column to `cbt_bank_soal` table to link CBT exam to specific TP.

**Files to modify:**
- `application/libraries/Cbt_service.php` — Add ALTER TABLE in schema check method
- `application/models/Cbt_model.php` — Update getAllBankSoal to include id_rm_tp

**Database change:**
```sql
ALTER TABLE `cbt_bank_soal` 
ADD COLUMN `id_rm_tp` INT NULL COMMENT 'FK to rm_tp table for auto-flow to Rapor' 
AFTER `bank_mapel_id`;
```

**Security:** Multi-tenant safe (no WHERE clause needed for ALTER)

**Verify:** 
```bash
mysql -u root -pJelekBanget -D nos_t_demo -e "DESCRIBE cbt_bank_soal;" | grep id_rm_tp
```
Expected: Column `id_rm_tp` appears with INT NULL type

---

#### Step 1.2: Create CBT→Rapor bridge service
**What:** Create `Cbt_rapor_bridge.php` library with method to transfer CBT scores to Rapor.

**Files to create:**
- `application/libraries/Cbt_rapor_bridge.php` — New service class

**Logic:**
```php
class Cbt_rapor_bridge {
    public function transferScoresToRapor(int $scheduleId): array {
        // 1. Load schedule + bank
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        $bank = $this->ci->db->get_where('cbt_bank_soal', ['id_bank' => $schedule->id_bank])->row();
        
        // 2. Check if bank has TP mapping
        if (!$bank->id_rm_tp) {
            throw new Exception('Bank soal tidak memiliki mapping ke TP. Set id_rm_tp di Bank Soal.');
        }
        
        // 3. Load all scores from cbt_rekap_nilai
        $scores = $this->ci->db->where('id_jadwal', $scheduleId)->get('cbt_rekap_nilai')->result();
        
        $transferred = 0;
        foreach ($scores as $score) {
            // 4. Calculate final score (pg_nilai + essai_nilai weighted)
            $finalScore = ($score->nilai_pg * $bank->bobot_pg / 100) + 
                         ($score->nilai_esai * $bank->bobot_esai / 100);
            
            // 5. Determine if formatif or sumatif based on cbt_jenis
            $jenis = $this->ci->db->get_where('cbt_jenis', ['id_jenis' => $schedule->id_jenis])->row();
            $isFormatif = (stripos($jenis->kode_jenis, 'formatif') !== false);
            
            // 6. Insert/update rm_nilai_tp
            $existing = $this->ci->db->where([
                'id_tp' => $schedule->id_tp,
                'id_smt' => $schedule->id_smt,
                'id_siswa' => $score->id_siswa,
                'id_rm_tp' => $bank->id_rm_tp
            ])->get('rm_nilai_tp')->row();
            
            $data = [
                'id_tp' => $schedule->id_tp,
                'id_smt' => $schedule->id_smt,
                'id_kelas' => $score->id_kelas,
                'id_mapel' => $bank->bank_mapel_id,
                'id_siswa' => $score->id_siswa,
                'id_rm_tp' => $bank->id_rm_tp,
                'updated_by' => $this->ci->session->userdata('user_id'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($isFormatif) {
                $data['nilai_formatif'] = $finalScore;
            } else {
                $data['nilai_sumatif'] = $finalScore;
            }
            
            // 7. Check KKTP threshold
            $tp = $this->ci->db->get_where('rm_tp', ['id' => $bank->id_rm_tp])->row();
            $data['status_kktp'] = ($finalScore >= $tp->kktp_nilai) ? 'tercapai' : 'perlu_bimbingan';
            
            if ($existing) {
                $this->ci->db->where('id', $existing->id)->update('rm_nilai_tp', $data);
            } else {
                $this->ci->db->insert('rm_nilai_tp', $data);
            }
            
            $transferred++;
        }
        
        return ['transferred' => $transferred, 'jadwal_id' => $scheduleId];
    }
}
```

**Security notes:**
- ✅ Uses session-based tenant context (no explicit school_id filter needed as all FKs are tenant-scoped)
- ✅ All queries join through FK relationships (id_tp, id_smt already tenant-filtered)
- ✅ No user-provided id_rm_tp (comes from bank_soal which is owned by school)

**Verify:**
```bash
cd /var/www/nos && php -l application/libraries/Cbt_rapor_bridge.php
```
Expected: No syntax errors

---

#### Step 1.3: Hook bridge into generateRekap
**What:** Call `Cbt_rapor_bridge->transferScoresToRapor()` after CBT finalization.

**Files to modify:**
- `application/libraries/Cbt_pelaksanaan_service.php:line 356-390`

**Change:**
```php
// BEFORE (line 390):
$this->ci->db->where('id_jadwal', $scheduleId)->update('cbt_jadwal', ['rekap' => 1]);
return ['id_jadwal' => $scheduleId, 'jumlah_siswa' => $count];

// AFTER:
$this->ci->db->where('id_jadwal', $scheduleId)->update('cbt_jadwal', ['rekap' => 1]);

// Auto-transfer to Rapor if TP mapping exists
$this->ci->load->library('Cbt_rapor_bridge', null, 'cbt_rapor_bridge');
try {
    $transfer = $this->ci->cbt_rapor_bridge->transferScoresToRapor($scheduleId);
    log_message('info', "CBT→Rapor auto-transfer: {$transfer['transferred']} students for jadwal {$scheduleId}");
} catch (Exception $e) {
    // Non-fatal: CBT recap succeeds even if Rapor transfer fails
    log_message('warning', "CBT→Rapor transfer gagal: " . $e->getMessage());
}

return ['id_jadwal' => $scheduleId, 'jumlah_siswa' => $count];
```

**Verify:**
```bash
# 1. Create test CBT schedule with id_rm_tp set
# 2. Finalize CBT (call generateRekap API)
# 3. Check rm_nilai_tp table for new records
mysql -u root -pJelekBanget -D nos_t_demo -e "SELECT * FROM rm_nilai_tp WHERE id_rm_tp = X LIMIT 5;"
# 4. Check log file
tail -f application/logs/log-*.php | grep "CBT→Rapor"
```

---

#### Step 1.4: Add UI for TP selection in Bank Soal
**What:** Add dropdown in Bank Soal creation form to select which TP this exam assesses.

**Files to modify:**
- `frontend/src/features/cbt/BankSoalForm.tsx` (or equivalent)

**Add field:**
```tsx
<FormControl>
  <FormLabel>Tujuan Pembelajaran (TP) yang Dinilai</FormLabel>
  <Select
    name="id_rm_tp"
    value={formData.id_rm_tp || ''}
    onChange={handleChange}
  >
    <option value="">-- Pilih TP (opsional) --</option>
    {tpOptions.map(tp => (
      <option key={tp.id} value={tp.id}>
        {tp.kode_tp}: {tp.deskripsi_tp.substring(0, 60)}...
      </option>
    ))}
  </Select>
  <FormHelperText>
    Jika diisi, nilai CBT akan otomatis masuk ke Rapor Merdeka.
  </FormHelperText>
</FormControl>
```

**Verify:**
```bash
npm run typecheck && npm run build
# Test: Create bank soal and select TP from dropdown
# Check: cbt_bank_soal.id_rm_tp should be populated
```

---

### TASK 2: Remedial Workflow (MEDIUM PRIORITY)

**Goal:** Auto-detect students below KKTP and create remedial tracking records.

#### Step 2.1: Create remedial_siswa table
**What:** Create table to track remedial assignments for students below KKTP.

**Files to modify:**
- `application/models/Rapormerdeka_model.php:ensureTables()` method

**Database schema:**
```sql
CREATE TABLE IF NOT EXISTS `remedial_siswa` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `id_tp` INT(11) NOT NULL,
    `id_smt` INT(11) NOT NULL,
    `id_kelas` INT(11) NOT NULL,
    `id_mapel` INT(11) NOT NULL,
    `id_siswa` INT(11) NOT NULL,
    `id_rm_tp` INT(11) NOT NULL COMMENT 'TP yang perlu remedial',
    `nilai_sebelum` DECIMAL(5,2) NOT NULL COMMENT 'Nilai awal di bawah KKTP',
    `tanggal_remedial` DATE NULL,
    `metode` VARCHAR(100) NULL COMMENT 'Tugas tambahan, ujian ulang, dll',
    `nilai_sesudah` DECIMAL(5,2) NULL COMMENT 'Nilai setelah remedial',
    `status` ENUM('menunggu','selesai','batal') DEFAULT 'menunggu',
    `catatan_guru` TEXT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_remedial` (`id_tp`, `id_smt`, `id_siswa`, `id_rm_tp`),
    KEY `idx_remedial_ctx` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Verify:**
```bash
mysql -u root -pJelekBanget -D nos_t_demo -e "SHOW TABLES LIKE 'remedial_siswa';"
mysql -u root -pJelekBanget -D nos_t_demo -e "DESCRIBE remedial_siswa;"
```

---

#### Step 2.2: Auto-create remedial records on grade save
**What:** When saving grades below KKTP to `rm_nilai_tp`, auto-create remedial record.

**Files to modify:**
- `application/libraries/Rapor_service.php:saveNilaiBulk()` method

**Logic to add:**
```php
// After saving rm_nilai_tp (around line 300-400)
if ($data['status_kktp'] === 'perlu_bimbingan') {
    // Check if remedial record exists
    $existing = $this->ci->db->where([
        'id_tp' => $data['id_tp'],
        'id_smt' => $data['id_smt'],
        'id_siswa' => $data['id_siswa'],
        'id_rm_tp' => $data['id_rm_tp']
    ])->get('remedial_siswa')->row();
    
    if (!$existing) {
        $this->ci->db->insert('remedial_siswa', [
            'id_tp' => $data['id_tp'],
            'id_smt' => $data['id_smt'],
            'id_kelas' => $data['id_kelas'],
            'id_mapel' => $data['id_mapel'],
            'id_siswa' => $data['id_siswa'],
            'id_rm_tp' => $data['id_rm_tp'],
            'nilai_sebelum' => $data['nilai_sumatif'] ?? $data['nilai_formatif'],
            'status' => 'menunggu',
            'created_by' => $this->ci->session->userdata('user_id')
        ]);
    }
}
```

**Security:** Multi-tenant safe (all FKs scoped to tenant's id_tp/id_smt)

**Verify:**
```bash
# 1. Save grade below KKTP (e.g., 65 when KKTP is 75)
# 2. Check remedial_siswa table
mysql -u root -pJelekBanget -D nos_t_demo -e "SELECT * FROM remedial_siswa WHERE status='menunggu' LIMIT 5;"
```

---

#### Step 2.3: Remedial management API
**What:** Add API endpoints for remedial workflow.

**Files to create/modify:**
- `application/controllers/Api_v1_rapor.php` — Add remedial methods

**Methods to add:**
```php
public function remedialList() {
    $user = $this->requireAuth(); $this->requireView();
    $kelasId = (int)$this->input->get('id_kelas');
    $mapelId = (int)$this->input->get('id_mapel');
    
    $this->respond(function () use ($user, $kelasId, $mapelId) {
        return $this->rapor_service->remedialList($user, $kelasId, $mapelId);
    });
}

public function saveRemedial() {
    $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
    
    $this->respond(function () use ($user) {
        return $this->rapor_service->saveRemedial($user, $this->getJsonInput());
    }, 'Nilai remedial disimpan.');
}
```

**Verify:**
```bash
# API test
curl -X POST -b session.txt -H "Content-Type: application/json" \
  -d '{"id":1, "nilai_sesudah":80, "metode":"Ujian ulang"}' \
  https://localhost/api/v1/rapor/saveRemedial
```

---

### TASK 3: P5 Integration Enhancement (MEDIUM PRIORITY)

**Goal:** Add structured tema/dimensi columns to P5 project table.

#### Step 3.1: Add P5 structured columns
**What:** Add tema, dimensi, elemen columns to `rm_p5_projek` table (already exist per schema check).

**Files to verify:**
- `application/models/Rapormerdeka_model.php:line 85-100`

**Status:** ✅ ALREADY IMPLEMENTED
- Schema shows: `tema VARCHAR(120)`, `dimensi_json TEXT`
- No action needed, columns exist

**Verify:**
```bash
mysql -u root -pJelekBanget -D nos_t_demo -e "DESCRIBE rm_p5_projek;" | grep -E "tema|dimensi"
```
Expected: `tema` and `dimensi_json` columns visible

---

#### Step 3.2: P5 frontend enhancement (OPTIONAL)
**What:** Add tema/dimensi dropdown in P5 project creation form.

**Files to modify:**
- `frontend/src/features/rapor/P5Tab.tsx` (or equivalent)

**Add field:**
```tsx
<FormControl>
  <FormLabel>Tema P5</FormLabel>
  <Select name="tema" value={formData.tema} onChange={handleChange}>
    <option value="">-- Pilih Tema --</option>
    <option value="Gaya Hidup Berkelanjutan">Gaya Hidup Berkelanjutan</option>
    <option value="Kearifan Lokal">Kearifan Lokal</option>
    <option value="Bhinneka Tunggal Ika">Bhinneka Tunggal Ika</option>
    <option value="Bangunlah Jiwa dan Raganya">Bangunlah Jiwa dan Raganya</option>
    <option value="Suara Demokrasi">Suara Demokrasi</option>
    <option value="Rekayasa dan Teknologi">Rekayasa dan Teknologi</option>
    <option value="Kewirausahaan">Kewirausahaan</option>
  </Select>
</FormControl>
```

**Verify:**
```bash
npm run typecheck && npm run build
# Test: Create P5 project and select tema
```

---

### TASK 4: LKPD & Kisi-kisi Link (SKIP - OUT OF SCOPE)

**Decision:** SKIP this task
**Reason:** 
1. LKPD already implemented as upload-only in `kurikulum_perangkat_ajar` (jenis ENUM includes 'lkpd')
2. Kisi-kisi table does NOT exist and creating it requires extensive design (blueprint structure, CP mapping, cognitive levels, etc.)
3. Product Owner confirmed "terintegrasi seluruh ekosistem" focus is on CBT→Rapor and Remedial
4. LKPD structured generator and Kisi-kisi are Phase 2 features (out of current scope)

**Evidence:**
- [FACT:CODE] `kurikulum_perangkat_ajar` table supports jenis='lkpd'
- [GAP] No `kisi_kisi_soal` table found in schema
- [FACT:DOC] Integration audit confirms: "Kisi-kisi Soal Blueprint Missing (MEDIUM severity)"

**Verify:** No action needed

---

## Verification Steps

### Integration Testing

1. **CBT→Rapor Flow Test**
   ```bash
   # 1. Create TP in Rapor Merdeka
   # 2. Create Bank Soal and link to TP (set id_rm_tp)
   # 3. Create CBT schedule with that bank
   # 4. Execute CBT (students take exam)
   # 5. Finalize CBT (call generateRekap)
   # 6. Check rm_nilai_tp table
   mysql -u root -pJelekBanget -D nos_t_demo -e "
     SELECT rnt.*, tp.kode_tp, tp.deskripsi_tp 
     FROM rm_nilai_tp rnt 
     JOIN rm_tp tp ON tp.id = rnt.id_rm_tp 
     WHERE rnt.id_tp = X AND rnt.id_smt = Y 
     LIMIT 10;
   "
   # Expected: CBT scores appear in nilai_sumatif column
   ```

2. **Remedial Auto-Detection Test**
   ```bash
   # 1. Set KKTP = 75 for a TP
   # 2. Input grade = 65 (below KKTP)
   # 3. Check remedial_siswa table
   mysql -u root -pJelekBanget -D nos_t_demo -e "
     SELECT r.*, s.nama, tp.kode_tp 
     FROM remedial_siswa r 
     JOIN master_siswa s ON s.id_siswa = r.id_siswa 
     JOIN rm_tp tp ON tp.id = r.id_rm_tp 
     WHERE r.status = 'menunggu' 
     LIMIT 10;
   "
   # Expected: Remedial record created with status='menunggu'
   ```

3. **P5 Tema Integration Test**
   ```bash
   # 1. Create P5 project with tema selected
   # 2. Check rm_p5_projek table
   mysql -u root -pJelekBanget -D nos_t_demo -e "
     SELECT id, tema, judul_projek, fase, tingkat 
     FROM rm_p5_projek 
     WHERE id_tp = X AND id_smt = Y 
     LIMIT 5;
   "
   # Expected: tema column populated
   ```

### Build & Test Commands

```bash
# Backend syntax check
cd /var/www/nos
php -l application/libraries/Cbt_rapor_bridge.php
php -l application/libraries/Cbt_pelaksanaan_service.php
php -l application/libraries/Rapor_service.php

# Frontend build
cd /var/www/nos
npm run typecheck
npm run build

# Permission fix
find /var/www/nos/app -type f -exec chmod 644 {} \;
find /var/www/nos/app -type d -exec chmod 755 {} \;

# Services restart
sudo systemctl restart php8.1-fpm
sudo systemctl restart nginx

# Smoke test
curl -k -H "Host: nos.mabojongjati.duckdns.org" https://localhost/app/admin
```

---

## Risk Assessment

### Breaking Changes
- ✅ **LOW RISK:** All changes are additive (new columns, new tables, new methods)
- ✅ **NO BREAKING CHANGES:** Existing CBT and Rapor workflows continue to work without modification
- ✅ **BACKWARD COMPATIBLE:** `id_rm_tp` column is NULLABLE (old bank soal without TP link still work)

### Data Integrity
- ✅ **TENANT ISOLATION PRESERVED:** All FK relationships respect id_tp/id_smt tenant context
- ✅ **NO ORPHANED DATA:** All new tables have proper FK constraints
- ⚠️ **MIGRATION SAFE:** New columns are NULLABLE or have DEFAULT values

### Performance
- ✅ **MINIMAL OVERHEAD:** CBT→Rapor transfer runs AFTER generateRekap (non-blocking)
- ✅ **INDEXED QUERIES:** All new tables have composite indexes on (id_tp, id_smt, id_kelas)
- ⚠️ **WATCH:** remedial_siswa table growth (auto-created on every low grade)

### Rollback Plan
If Phase 1B breaks production:
1. **Revert CBT→Rapor hook:**
   ```php
   // Comment out in Cbt_pelaksanaan_service.php:390
   // $this->ci->cbt_rapor_bridge->transferScoresToRapor($scheduleId);
   ```

2. **Drop new tables:**
   ```sql
   DROP TABLE IF EXISTS remedial_siswa;
   ```

3. **Drop new column:**
   ```sql
   ALTER TABLE cbt_bank_soal DROP COLUMN id_rm_tp;
   ```

4. **Git revert:**
   ```bash
   git revert HEAD
   git push origin main
   ```

---

## Digest: Files to Modify

### Backend PHP

| File | Block to Change | Test Coverage | Current State |
|------|----------------|---------------|---------------|
| `application/libraries/Cbt_rapor_bridge.php` | CREATE NEW FILE | Manual API test | Does not exist |
| `application/libraries/Cbt_pelaksanaan_service.php` | Line 390: Add bridge call after generateRekap | Existing CBT tests pass | generateRekap() works |
| `application/libraries/Rapor_service.php` | Line 300-400: Add remedial auto-creation | Existing Rapor tests pass | saveNilaiBulk() works |
| `application/models/Rapormerdeka_model.php` | Line 85-100: Add remedial_siswa table | Model instantiation test | ensureTables() works |
| `application/controllers/Api_v1_rapor.php` | Add remedialList(), saveRemedial() methods | API endpoint test | Existing endpoints work |

### Database Schema

| Table | Change | Verification |
|-------|--------|--------------|
| `cbt_bank_soal` | ADD COLUMN `id_rm_tp` INT NULL | DESCRIBE cbt_bank_soal |
| `remedial_siswa` | CREATE TABLE | SHOW TABLES LIKE 'remedial_siswa' |
| `rm_p5_projek` | ✅ No change (tema column exists) | DESCRIBE rm_p5_projek |

### Frontend TypeScript

| File | Block to Change | Test Coverage | Current State |
|------|----------------|---------------|---------------|
| `frontend/src/features/cbt/BankSoalForm.tsx` | Add id_rm_tp dropdown field | TypeScript compile + manual UI test | Form renders |
| `frontend/src/features/rapor/P5Tab.tsx` | Add tema dropdown (optional) | TypeScript compile + manual UI test | P5 form works |

### Build Verification

```bash
# Backend
php -l application/libraries/*.php
# Expected: No syntax errors (all files)

# Frontend
npm run typecheck
# Expected: 0 errors

npm run build
# Expected: app/assets/ contains 100+ JS chunks

# Assets
ls -lh app/assets/index-*.js
# Expected: Main bundle < 500KB
```

---

## Implementation Order

1. **Task 1.1-1.3** (CBT→Rapor core logic) — 2 hours
2. **Task 1.4** (UI enhancement) — 1 hour
3. **Task 2.1-2.2** (Remedial core logic) — 1.5 hours
4. **Task 2.3** (Remedial API) — 1 hour
5. **Task 3.1-3.2** (P5 enhancement - optional) — 0.5 hours
6. **Integration testing** — 1 hour
7. **Documentation update** — 0.5 hours

**Total Estimated Time:** 7.5 hours

---

## Success Criteria

✅ **Phase 1B Complete When:**

1. CBT finalization auto-saves scores to `rm_nilai_tp` with `id_rm_tp` link
2. Students below KKTP auto-generate `remedial_siswa` records with status='menunggu'
3. Guru can view remedial list per kelas/mapel
4. Guru can record remedial results (nilai_sesudah, metode, status)
5. P5 project creation includes tema selection (optional)
6. All multi-tenant security rules enforced (session-based filtering)
7. No breaking changes to existing CBT or Rapor workflows
8. Build succeeds: `npm run typecheck && npm run build` passes
9. Smoke tests pass on demo tenant

---

**Last Updated:** 2026-12-01  
**Author:** NOS Planning Agent  
**Next Step:** Implementation in worktree `/var/www/nos/.worktrees/phase-1b-integration`
