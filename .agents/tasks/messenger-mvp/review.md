# Code Review: Messenger MVP (Tahap 0 + Tahap 2)

**Commit:** `752045dd`
**Files reviewed:** Messenger_schema.php, Messenger_service.php, Api_v1_messenger.php, routes.php, test_messenger_service.php, MessengerPage.tsx, MessengerPage.test.tsx, Tenant_migration_runner.php, EXECUTION_STATE.md
**Verdict:** CHANGES_REQUESTED

---

## Evidence Summary

### 1. Security — Encryption
`Pdp_crypto::encrypt($body)` is called on every `sendMessage` path (`Messenger_service.php:104`) before the `INSERT`. The `safeDecrypt` wrapper is applied on every read path (`getMessages:179`, `getRooms:233`, fallback in `sendMessage:137`). The plaintext fallback at line 105–107 is a code smell but cannot be triggered in a correctly configured environment; it is **not a production security hole by itself** (key is always required in `.env`). Encryption is correctly enforced.

### 2. Security — Authorization: `markRead` missing membership guard (**BLOCKER**)

**File:** `application/libraries/Messenger_service.php`, method `markRead` (line 261).  
**File:** `application/controllers/Api_v1_messenger.php`, method `readRoom` (line 151).

`readRoom` calls `$this->messenger->markRead($roomId, $memberId, $memberType)` directly. `markRead` has no `assertMembership` call. The UPDATE runs:

```sql
UPDATE nos_messages SET read_at = NOW()
WHERE room_id = ?
  AND read_at IS NULL
  AND NOT (sender_id = ? AND sender_type = ?)
```

Any authenticated user who knows (or guesses) a numeric `$roomId` can POST to `/api/v1/messenger/rooms/{id}/read` and silently set `read_at` on all messages in that room, regardless of membership. This falsifies the read-receipt for the actual participants and is a data-integrity violation.

**Compare:** `sendMessage` and `getMessages` both call `assertMembership` before touching room data. `markRead` is the only public write method that skips this check.

**Consequence:** An authenticated school user (any role, any class) can drive the `read_at` timestamp for any room by guessing IDs, corrupting read receipts for real participants.

**Correction:** Add `$this->assertMembership($roomId, $memberId, $memberType);` as the first statement in `markRead`.

---

### 3. Schema Correctness
- `nos_message_rooms`: PK, `idx_rooms_tahun_ajaran`, `idx_rooms_context` present. InnoDB, utf8mb4_unicode_ci. ✅
- `nos_messages`: PK, `idx_messages_room_sent`, `idx_messages_room_read`. Includes `read_at`, `is_emergency`, `body` TEXT. ✅
- `nos_message_room_members`: PK, `UNIQUE KEY uk_room_member (room_id, member_type, member_id)`, `KEY idx_members_by_type_id`. ✅

All three tables meet spec.

### 4. Controller
- `Api_v1_messenger extends CI_Controller` with `use Api_v1_controller_trait` (`Api_v1_messenger.php:7, 25`). ✅
- Routes registered (routes.php:1086–1089):
  - `api/v1/messenger/rooms` → `rooms()` (covers GET + POST via method switch)
  - `api/v1/messenger/rooms/(:num)/messages/send` → `sendRoomMessage/$1`
  - `api/v1/messenger/rooms/(:num)/messages` → `roomMessages/$1`
  - `api/v1/messenger/rooms/(:num)/read` → `readRoom/$1`
- 4 explicit route entries, no wildcards. 5 logical endpoints served by 4 route lines (GET+POST to `/rooms` share one route). ✅
- `createRoom` correctly enforces `callerType` must be `guru` or `orangtua`, throwing `INVALID_ROOM_PARTICIPANTS` for `admin` or `siswa` callers. ✅

### 5. PHP Tests
- 30 assertions present (≥20 required). ✅
- Registered in `verify_nos.sh` at line 75. ✅
- Tests 15–17 cover `Pdp_crypto` encrypt/decrypt (skipped gracefully when key not set). ✅
- Tests 18–20 verify migration runner key registration. ✅
- Tests 24, 25, 28 cover encryption enforcement, trait usage, body validation. ✅
- Authorization coverage: test 25 checks trait presence; there are no negative-path tests for `assertMembership` bypasses (no test for the `readRoom` missing guard). This is not a blocker for test count but is a gap in coverage.

### 6. Vitest Tests
- 6 tests present. ✅
- Test 5 covers unread badge with `aria-label` containing count. ✅
- Test 6 covers emergency message `bg-red` class. ✅
- Tests 1–4 cover render, room list, thread selection, send mutation. ✅

### 7. Frontend

**Polling cleanup:** Polling uses `react-query`'s `refetchInterval: 5000` (not `setInterval`). React Query unsubscribes intervals when the component unmounts or when `enabled` is `false`. No explicit `clearInterval` is needed; this pattern is correct. ✅

**44px touch targets:** Both action buttons in the input area have `min-h-[44px]` (`MessengerPage.tsx:299, 309`). Room list buttons have `px-4 py-3` which renders ≥44px height on standard font sizes. ✅

**Empty state:** Sidebar renders `<EmptyState title="Belum ada percakapan" />` when `rooms.length === 0` (line ~248). Thread panel renders `<EmptyState title="Pilih percakapan di sebelah kiri" />` when no room is selected (line ~259), and `<EmptyState title="Belum ada pesan di percakapan ini" />` when messages are empty. ✅

### 8. EXECUTION_STATE.md
Updated with Messenger MVP entry in the Done log and NEXT_UP description reflecting completion. ✅

---

## Blockers

| # | Location | Issue | Consequence | Correction |
|---|---|---|---|---|
| B1 | `Messenger_service.php:261` / `Api_v1_messenger.php:151` | `markRead` has no `assertMembership` guard; `readRoom` endpoint calls it without checking room membership | Any authenticated tenant user can POST to `/api/v1/messenger/rooms/{any_id}/read` and falsify `read_at` on messages they cannot access | Add `$this->assertMembership($roomId, $memberId, $memberType);` as the first line of `markRead` |
