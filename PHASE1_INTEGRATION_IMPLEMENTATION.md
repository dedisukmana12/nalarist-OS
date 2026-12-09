# Phase 1 Integration Links Implementation

## Overview
This implementation adds two integration links for the Kurikulum Merdeka system:
1. **ATP → TP Link**: Links Perangkat Ajar ATP to Tujuan Pembelajaran (rm_tp)
2. **Modul Ajar → Jurnal Mengajar Link**: Links Modul Ajar to Jurnal KBM (presensi_kbm_jurnal)

## Database Changes

### Migration File
Location: `database/migrations/20261207_phase1_integration_links.sql`

#### Table: `rm_tp`
- Added column: `id_perangkat_atp` INT(11) NULL
- Added index: `idx_perangkat_atp` on `id_perangkat_atp`
- Purpose: Links TP to ATP document from `kurikulum_perangkat_ajar`

#### Table: `presensi_kbm_jurnal`
- Added column: `id_perangkat_modul` INT(11) NULL
- Added index: `idx_perangkat_modul` on `id_perangkat_modul`
- Purpose: Links Jurnal Mengajar to Modul Ajar document from `kurikulum_perangkat_ajar`

**Note**: Both columns are nullable to maintain backward compatibility with existing records.

## Backend Changes

### Models

#### `application/models/Rapormerdeka_model.php`
**Modified Methods:**
- `saveTp()`: Now accepts and saves `id_perangkat_atp` parameter
- `getTpList()`: Updated to include ATP info via LEFT JOIN

**New Methods:**
- `getAtpOptions($idMapel, $levelId)`: Returns list of ATP documents filtered by:
  - Isolasi tenant otomatis via koneksi DB yang sudah di-resolve dari `HTTP_HOST` (bukan via filter `school_id`)
  - Mapel (optional)
  - Level/Tingkat (optional)
  - Status: Excludes 'draft' status
  - Jenis: Only 'atp' type

**Security:**
- Isolasi tenant dijamin di level arsitektur database (`NOS_TENANT_DB`), bukan via kolom `school_id`
- Parameter method tidak menerima dan tidak memerlukan `school_id`

#### `application/models/Presensi_model.php`
**Modified Methods:**
- `saveKbmJurnalAndAbsensi()`: Added optional `$idPerangkatModul` parameter
- `getKbmJurnalDetail()`: Updated to include Modul info via LEFT JOIN

**New Methods:**
- `getModulAjarOptions($idMapel, $levelId)`: Returns list of Modul Ajar filtered by:
  - Isolasi tenant otomatis via koneksi DB yang sudah di-resolve dari `HTTP_HOST` (bukan via filter `school_id`)
  - Mapel (optional)
  - Level/Tingkat (optional)
  - Status: Excludes 'draft' status
  - Jenis: Only 'modul_ajar' type

**Table Creation Updates:**
- Updated `ensureTables()` to include new columns in CREATE TABLE statements

### API Controllers

#### `application/controllers/Api_v1_rapor.php`
**New Endpoint:**
- `GET /api/v1/rapor/atp-options`
  - Query params: `id_mapel`, `level_id`
  - Returns: `{ atp_options: [...] }`
  - Requires: `rapor:view` permission
  - Security: Isolasi tenant otomatis via `NOS_TENANT_DB` (bukan `school_id`)

#### `application/controllers/Api_v1_presensi.php`
**New Endpoint:**
- `GET /api/v1/presensi/modul-ajar-options`
  - Query params: `id_mapel`, `level_id`
  - Returns: `{ modul_ajar_options: [...] }`
  - Requires: `presensi:checkin` permission
  - Security: Isolasi tenant otomatis via `NOS_TENANT_DB` (bukan `school_id`)

**Modified Endpoint:**
- `POST /api/v1/presensi/kbm/save`
  - Now accepts `id_perangkat_modul` in request body
  - Passes it to `saveKbmJurnalAndAbsensi()`

## Frontend Changes

### Rapor Feature

#### `frontend/src/features/rapor/NilaiKmTab.tsx`
**TpDialog Component Updates:**
- Added ATP selection dropdown field
- Fetches ATP options via `useQuery` from `/api/v1/rapor/atp-options`
- Dropdown filters by selected mapel and tingkat
- Shows "-- Tidak terkait ATP / Input Manual --" for null/manual entries
- Displays ATP title, tingkat, and fase in dropdown options
- Schema updated to accept `id_perangkat_atp` as optional nullable field

**Features:**
- Dynamic ATP list based on mapel and tingkat selection
- Loading state while fetching ATP options
- Graceful fallback if kurikulum_perangkat_ajar table doesn't exist
- Sends `id_perangkat_atp` or null to backend on save

### Presensi Feature

#### `frontend/src/features/presensi/KbmTab.tsx`
**JournalDialog Component Updates:**
- Added Modul Ajar selection dropdown field
- Fetches Modul Ajar options via `useQuery` from `/api/v1/presensi/modul-ajar-options`
- Dropdown filters by journal's mapel
- Shows "-- Tidak terkait Modul Ajar / Ad-hoc --" for null entries
- Displays Modul title, tingkat, and fase in dropdown options
- State management for `idPerangkatModul` (nullable)

**Features:**
- Loads current Modul selection from journal detail
- Dynamic Modul list based on mapel
- Loading state while fetching options
- Sends `id_perangkat_modul` to backend on save

## Multi-Tenant Security

All implementations follow NOS multi-tenant security requirements.

### Database Level
✓ Isolasi tenant terjadi pada level database — setiap sekolah memiliki database terpisah (`nos_t_{kode}`) yang di-resolve dari `HTTP_HOST` oleh `application/core/Saas_bootstrap.php` ke konstanta `NOS_TENANT_DB`.
✓ Query tenant berjalan pada koneksi `$this->db` yang sudah terisolasi — tidak diperlukan dan **dilarang** menambahkan `WHERE school_id = ?` pada tabel tenant standar (`master_siswa`, `rapor`, `presensi_kbm_jurnal`, dll.).
✓ School ID tidak perlu di-filter secara manual karena koneksi database sudah otomatis terikat ke database tenant yang tepat.
✓ Cross-tenant data leakage dicegah di level arsitektur database, bukan di level query SQL.

### API Level
✓ Authorization checks before data access
✓ CSRF protection via API framework
✓ Permission-based access control

### Frontend Level
✓ No school_id manipulation on client side
✓ Server validates all data ownership via tenant-isolated DB connection
✓ Uses @tanstack/react-query for data fetching
✓ Error handling for unauthorized access

## Backward Compatibility

### Nullable Foreign Keys
- `id_perangkat_atp` and `id_perangkat_modul` are both NULL by default
- Existing TP and Jurnal records continue to work without modification
- Manual/ad-hoc entries remain valid (NULL = not linked to ATP/Modul)

### No CASCADE Deletes
- Soft references only
- Deleting ATP/Modul doesn't cascade to TP/Jurnal
- Referential integrity maintained at application level

### Table Existence Checks
- Code checks if `kurikulum_perangkat_ajar` table exists
- Gracefully returns empty arrays if table is missing
- System works in environments without Perangkat Ajar feature

## Testing Checklist

### Backend Testing
- [ ] PHP syntax validation passed (php -l)
- [ ] Database migration executed successfully
- [ ] ATP options API returns filtered list
- [ ] Modul Ajar options API returns filtered list
- [ ] TP save accepts and stores id_perangkat_atp
- [ ] Jurnal save accepts and stores id_perangkat_modul
- [ ] Multi-tenant isolation verified (DB-per-Tenant via NOS_TENANT_DB)
- [ ] NULL values handled correctly

### Frontend Testing
- [ ] TypeScript compilation successful
- [ ] Frontend build successful
- [ ] TP form shows ATP dropdown
- [ ] ATP dropdown loads options dynamically
- [ ] TP can be saved with ATP link
- [ ] TP can be saved without ATP link (NULL)
- [ ] Jurnal form shows Modul dropdown
- [ ] Modul dropdown loads options dynamically
- [ ] Jurnal can be saved with Modul link
- [ ] Jurnal can be saved without Modul link (NULL)

### Integration Testing
- [ ] Domain routing works on all 3 domains
- [ ] Auth isolation maintained (SaaS ≠ school)
- [ ] Database queries respect tenant isolation
- [ ] Assets load correctly
- [ ] No cross-tenant data leakage

## Deployment Notes

### Pre-Deployment
1. Backup database (all tenants)
2. Test migration in staging environment
3. Verify PHP syntax: `php -l application/models/*.php`
4. Verify TypeScript: `npm run typecheck`
5. Build frontend: `npm run build`

### Deployment Steps
1. Apply database migration:
   ```sql
   source database/migrations/20261207_phase1_integration_links.sql
   ```
2. Deploy backend code (models + controllers)
3. Deploy frontend build (npm run build)
4. Clear application caches if any
5. Verify on demo tenant first

### Post-Deployment Verification
- [ ] TP form loads without errors
- [ ] ATP dropdown populates
- [ ] TP save works with and without ATP
- [ ] Jurnal form loads without errors
- [ ] Modul dropdown populates
- [ ] Jurnal save works with and without Modul
- [ ] No errors in PHP logs
- [ ] No JavaScript console errors
- [ ] Multi-tenant isolation verified

## File Manifest

### Database
- `database/migrations/20261207_phase1_integration_links.sql`

### Backend - Models
- `application/models/Rapormerdeka_model.php` (modified)
- `application/models/Presensi_model.php` (modified)

### Backend - Controllers
- `application/controllers/Api_v1_rapor.php` (modified)
- `application/controllers/Api_v1_presensi.php` (modified)

### Frontend
- `frontend/src/features/rapor/NilaiKmTab.tsx` (modified)
- `frontend/src/features/presensi/KbmTab.tsx` (modified)

## Known Limitations

1. **No CASCADE deletes**: If ATP/Modul is deleted, the FK in TP/Jurnal becomes NULL (orphaned reference)
2. **No validation of FK existence**: Application doesn't verify that id_perangkat_atp/modul actually exists
3. **No historical tracking**: Can't see if ATP/Modul was changed after TP/Jurnal creation
4. **No display of linked content**: Currently only shows document title in dropdown, not full document preview

## Future Enhancements (Out of Scope for Phase 1)

- Display ATP document preview when selected
- Display Modul Ajar document preview in Jurnal
- Track ATP/Modul changes over time
- Add validation to prevent linking to deleted documents
- Add CASCADE behavior options
- Bulk link existing TP to ATP
- Bulk link existing Jurnal to Modul
- Analytics: Show ATP usage statistics
- Analytics: Show Modul Ajar usage in teaching journals

## Related Documents

- `/docs/architecture/whole-app-audit-2026-12/` - System architecture audit
- `nos-repository-baseline.md` - Repository baseline
- Multi-tenant security guidelines (see workspace rules)
- Deployment checklist (see workspace rules)

---

**Implementation Date**: 2026-12-07  
**Phase**: 1 (Basic FK Links)  
**Status**: Ready for Review  
**Breaking Changes**: None (backward compatible)
