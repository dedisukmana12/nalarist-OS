# Code Review — Messenger Tahap 3: Grup Otomatis dari Data Akademik

**Commit:** a309858c  
**Branch:** messenger-tahap3-grup  
**Reviewer:** wf-code-reviewer  
**Date:** 2025-01-13

---

## Evidence Summary

Build/test gate from commit message:
- `bash scripts/verify_nos.sh` (full) exited 0
- 27 pure-CLI suites passed; new suite `test_messenger_tahap3_grup.php` passed 30/30 assertions
- TypeScript typecheck clean, Vite build success, ESLint 0 errors
- E2E browser and DB integration: NOT RUN (correctly reported as outside gate scope)

Files changed in scope: `Messenger_service.php`, `Api_v1_messenger.php`, `Messenger_schema.php`, `Tenant_migration_runner.php`, `routes.php`, `MessengerPage.tsx`, `tests/test_messenger_tahap3_grup.php`, `scripts/verify_nos.sh`, rebuilt `app/` assets.

---

## Findings

### BLOCKER-1 — Wrong siswa identity stored in room members

**File:** `application/libraries/Messenger_service.php`  
**Lines (new):** 471–473 and 523–525 (both occurrences in `syncClassRooms`), and 781 (`assertSiswaInRoom`)

**Evidence:**

1. `syncClassRooms` queries `kelas_siswa.id_siswa` and stores it as `member_id` for siswa members:
   ```php
   // Line 471
   $sid = (int)$st->id_siswa;
   $members[] = ['user_id' => $sid, 'user_type' => 'siswa'];
   ```
   This integer flows to `syncRoomMembers` → `INSERT IGNORE INTO nos_message_room_members (member_id …) VALUES (…, $m['user_id'], …)`.

2. The established convention for `member_id` when `member_type = 'siswa'` is `users.id`, confirmed by two independent places:
   - `resolveCallerIdentity` (controller line 257): `return [(int)$user->id, 'siswa']`  — returns `users.id`
   - `resolveUserId` (service line 750–751): `if ($memberType === 'siswa') return $memberId` — treats stored value as `users.id` directly for FCM token lookup

3. `master_siswa.id_siswa` and `users.id` are **different auto-increment sequences**. `Identity_sync_service.php` lines 155–163 use a separate `master_siswa.id_user` FK column to link the two tables, confirming they are not equal.

**Consequence chain:**

- When a siswa calls `GET /api/v1/messenger/rooms/{id}/messages` or `POST .../send`, `resolveCallerIdentity` returns `users.id`, which `assertMembership` looks up in `nos_message_room_members WHERE member_id = users.id`. Since `member_id` was stored as `id_siswa`, the row is not found → `Exception('ACCESS_DENIED')` → 403 on every read and send in a group room for every siswa.
- FCM push notifications sent to siswa room members use `resolveUserId` → returns the stored `id_siswa` as `users.id` directly → token lookup fails (wrong user) → no push delivery for siswa.

**Correction required:**

In `syncClassRooms`, resolve each student's `users.id` before inserting, e.g.:
```php
// Join master_siswa.id_user instead of using id_siswa directly
$students = $this->db->query(
    'SELECT ks.id_siswa, ms.id_user
     FROM kelas_siswa ks
     JOIN master_siswa ms ON ms.id_siswa = ks.id_siswa
     WHERE ks.id_kelas = ? AND ks.id_tp = ? AND ms.status = 1
       AND ms.id_user IS NOT NULL AND ms.id_user > 0',
    [$kelasId, $idTp]
)->result();
foreach ($students as $st) {
    $uid = (int)$st->id_user;  // ← users.id, not id_siswa
    if ($uid > 0) {
        $members[] = ['user_id' => $uid, 'user_type' => 'siswa'];
    }
}
```

Additionally, `assertSiswaInRoom` (line 781) is called with the stored `member_id` (which post-fix will be `users.id`) but queries `kelas_siswa WHERE id_siswa = ?`. After the fix above, that query must also join back via `id_user` to find `id_siswa`:
```php
$row = $this->db->query(
    'SELECT ks.id FROM kelas_siswa ks
     JOIN master_siswa ms ON ms.id_siswa = ks.id_siswa
     WHERE ks.id_kelas = ? AND ks.id_tp = ? AND ms.id_user = ? LIMIT 1',
    [$kelasId, (int)$tp->id_tp, $siswaId]   // siswaId here = users.id
)->row();
```

Both `syncClassRooms` occurrences and `assertSiswaInRoom` must be updated together.

---

## Other Observations (non-blocking)

**assertSiswaInRoom fail-open (line 778):** When `master_tp` has no record for `tahun_ajaran`, the check is skipped and access is permitted. After the siswa identity fix, this could allow a siswa to send in a group room whose `tahun_ajaran` matches no active period (e.g., stale archived room). Pre-existing pattern in the codebase; not introduced by this change.

**archiveYear format validation:** `tahun_ajaran` from request body is checked only for empty string; no format validation (e.g. `\d{4}/\d{4}`). The parameterized `UPDATE` prevents SQL injection; a malformed value simply matches no rows. Not a correctness or security issue given RBAC restricts this to admins only.

**assertMembership extra query:** Every call to `sendMessage`, `getMessages`, and `markRead` now does an additional `SELECT` on `nos_message_rooms`. For DM rooms (pre-existing) this is a performance overhead with no behavior impact. Worth noting for future optimization.

**Test suite coverage gap:** None of the 30 assertions in `test_messenger_tahap3_grup.php` verify that the siswa `member_id` stored is `users.id` rather than `id_siswa`. All 30 assertions are file-inspection tests (no DB interaction), so this identity bug passes all tests despite being a runtime correctness failure.

---

## Verdict

**CHANGES_REQUESTED** — BLOCKER-1 must be resolved before merge.
