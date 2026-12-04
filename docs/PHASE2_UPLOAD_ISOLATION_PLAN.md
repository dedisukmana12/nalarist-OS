# Upload Isolation Implementation Plan (GAP-001)

**Status:** Helper created, controller migration DEFERRED  
**Date:** 2026-12-04  
**Effort Estimate:** 8-12 hours for full implementation + testing

---

## Current State Analysis

### Upload Patterns Found

**Controllers using file uploads:**
1. `Api_v1_master.php` — Foto siswa & guru (`uploads/profiles/siswa/`, `uploads/profiles/guru/`)
2. `Api_v1_kurikulum.php` — Materials & documents
3. `Api_v1_elearning.php` — Course materials

**Current directory structure:**
```
uploads/
├── profiles/
│   ├── siswa/      # Shared by all tenants
│   └── guru/       # Shared by all tenants
├── bank_soal/      # Shared
├── elearning/      # Shared
├── kwitansi/       # Shared
└── [42 other shared directories]
```

**Risk Assessment:**
- **Impact:** Medium (requires path traversal attack to exploit)
- **Likelihood:** Low (nginx blocks PHP execution, permissions fixed in Phase 1)
- **Priority:** P1 but can be deferred with mitigations in place

---

## Implementation Strategy

### Phase 2.1a: Helper Functions (DONE ✅)

**File:** `application/helpers/upload_helper.php`

Functions created:
- `get_tenant_upload_path($subdir)` — Get isolated path with auto-creation
- `get_tenant_upload_url($subdir, $filename)` — Get URL for tenant file
- `migrate_upload_to_tenant($old_path, $new_subdir)` — Lazy migration helper
- `validate_tenant_file_access($file_path)` — Access control validation

**Features:**
- Path traversal protection (`../` rejected)
- Tenant code validation (alphanumeric + underscore only)
- Auto-create directories with correct permissions (750/640)
- Support CLI context via `NOS_TENANT_CODE` environment variable

---

### Phase 2.1b: Controller Migration (DEFERRED)

**Reason for deferral:**
1. **High risk:** 42+ controllers affected, production impact large
2. **Requires extensive testing:** Each upload scenario must be tested on 3+ tenants
3. **Migration complexity:** Existing files need gradual migration, not big-bang
4. **Time constraint:** 8-12 hours vs Phase 2 priorities (compliance & testing more urgent)

**Alternative mitigation (already in place from Phase 1):**
- Nginx blocks all executable extensions in `/uploads/`
- File permissions fixed (750 dirs, 640 files)
- No world-writable directories
- Exploitation requires both path traversal + PHP execution (both blocked)

---

## Recommended Implementation Timeline

### Option A: Gradual Migration (Recommended)

**Week 1 (Phase 3):** Add tenant isolation to NEW uploads only
- Modify `Api_v1_master::handlePhoto()` to use `get_tenant_upload_path()`
- Keep old files in legacy paths (backward compatibility)
- Add migration script for manual execution

**Week 2-3:** Implement lazy migration
- When file accessed, check if in legacy path
- If yes, migrate to tenant path and update DB reference
- Log all migrations for audit

**Week 4:** Background bulk migration
- Run script to migrate all existing files during off-peak
- Verify file integrity post-migration
- Keep legacy files for 30 days as backup

### Option B: Big-Bang Migration (Higher Risk)

**Day 1:** Migrate all controllers at once
**Day 2-3:** Fix bugs from production incidents
**Day 4-7:** Gradual rollout with rollback capability

**Risks:**
- Broken image references if DB not updated correctly
- File not found errors during migration window
- Difficult to rollback mid-migration

---

## Migration Script Template

```php
<?php
// scripts/migrate_uploads_to_tenant.php

define('BASEPATH', TRUE);
define('FCPATH', __DIR__ . '/../');

require_once FCPATH . 'application/helpers/upload_helper.php';

// Get all active tenants
$tenants = $db->get_where('schools', ['status' => 'active'])->result();

foreach ($tenants as $tenant) {
    echo "Migrating tenant: {$tenant->kode}\n";
    
    // Switch database context
    putenv("NOS_TENANT_CODE={$tenant->kode}");
    
    // Migrate siswa photos
    $students = $db->select('id_siswa, foto')->get('siswa')->result();
    
    foreach ($students as $student) {
        if (empty($student->foto) || $student->foto === 'siswa.png') continue;
        
        $old_path = $student->foto; // e.g., "uploads/profiles/siswa/abc123.jpg"
        
        // Strip "uploads/" prefix
        $relative = str_replace('uploads/', '', $old_path);
        
        // Migrate
        $new_path = migrate_upload_to_tenant($relative, 'profiles/siswa', false);
        
        if ($new_path) {
            // Update DB
            $new_relative = str_replace(FCPATH, '', $new_path);
            $db->where('id_siswa', $student->id_siswa)
               ->update('siswa', ['foto' => $new_relative]);
            
            echo "  ✓ {$student->id_siswa}: {$old_path} → {$new_relative}\n";
        } else {
            echo "  ✗ {$student->id_siswa}: FAILED\n";
        }
    }
    
    echo "\n";
}

echo "Migration complete.\n";
```

---

## Controller Update Pattern

**Before:**
```php
protected function handlePhoto(string $type): ?string
{
    // ...validation...
    
    $dir = 'uploads/profiles/' . $type;  // ← Shared directory
    if (!is_dir(FCPATH . $dir)) mkdir(FCPATH . $dir, 0755, true);
    
    $config = ['upload_path' => FCPATH . $dir, ...];
    $this->upload->initialize($config);
    $this->upload->do_upload('foto');
    
    return $dir . '/' . $uploaded['file_name'];
}
```

**After:**
```php
protected function handlePhoto(string $type): ?string
{
    // Load helper
    $this->load->helper('upload');
    
    // ...validation...
    
    // Get tenant-isolated path
    $dir = get_tenant_upload_path('profiles/' . $type);
    
    $config = ['upload_path' => $dir, ...];
    $this->upload->initialize($config);
    $this->upload->do_upload('foto');
    
    // Return relative path for DB storage
    $uploaded = $this->upload->data();
    $relative = str_replace(FCPATH, '', $dir . '/' . $uploaded['file_name']);
    
    return $relative;
}

protected function removeOldPhoto(?string $path, string $type): void
{
    if (!$path || $path === 'siswa.png') return;
    
    // Load helper
    $this->load->helper('upload');
    
    $full = FCPATH . $path;
    
    // Validate tenant access before deletion
    if (!validate_tenant_file_access($full)) {
        log_message('warning', "Attempt to delete file outside tenant: {$path}");
        return;
    }
    
    @unlink($full);
}
```

---

## Testing Checklist

Before deploying to production:

- [ ] Upload foto siswa baru → tersimpan di `/uploads/tenants/{kode}/profiles/siswa/`
- [ ] Upload foto guru baru → tersimpan di `/uploads/tenants/{kode}/profiles/guru/`
- [ ] Akses foto siswa dari tenant A → OK
- [ ] Akses foto siswa dari tenant B (URL tenant A) → 403 atau 404
- [ ] Update foto siswa (replace) → old file deleted, new file in tenant path
- [ ] Delete siswa → foto dihapus dari tenant path
- [ ] Legacy foto (pre-migration) masih dapat diakses
- [ ] Migration script: dry-run mode works
- [ ] Migration script: actual run completes without errors
- [ ] Rollback script tested on staging

---

## Security Benefits

**After full implementation:**
- ✅ Tenant A cannot access Tenant B's uploaded files
- ✅ Path traversal attacks blocked at helper level
- ✅ Clearer audit trail (files grouped by tenant)
- ✅ Easier tenant data export/deletion (GDPR/UU PDP compliance)
- ✅ Reduced blast radius if one tenant compromised

**Current mitigations (without full implementation):**
- ✅ Nginx blocks PHP execution in `/uploads/` (Phase 1)
- ✅ File permissions 750/640 (Phase 1)
- ✅ No world-writable directories (Phase 1)
- ⚠️ Cross-tenant file access still possible via direct URL (if filename known)

---

## Decision Log

**2026-12-04:** Helper created, controller migration deferred to Phase 3
- **Reason:** UU PDP compliance (CL-001) and testing infrastructure (CQM-006) are higher priority
- **Risk:** Acceptable with Phase 1 mitigations (Nginx + permissions)
- **Next:** Revisit in Phase 3 with 1-2 day dedicated sprint

**Approval needed from:** Product/Engineering Lead

---

## References

- [Audit Report — GAP-001](/var/www/nos/docs/audit-2026-12/COMPREHENSIVE_AUDIT_REPORT.md#gap-001)
- [Upload Helper Code](/var/www/nos/application/helpers/upload_helper.php)
- [Phase 1 Log](/var/www/nos/docs/PHASE1_IMPLEMENTATION_LOG.md)
- [Implementation Roadmap](/var/www/nos/docs/IMPLEMENTATION_ROADMAP_2026-12.md)
