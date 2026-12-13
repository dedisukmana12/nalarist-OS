# Review: Messenger Tahap 1 — FCM Push Notification untuk Event Presensi (Pass 2)

**Commits:** a51f967e (implementation), b32f4bf7 (B1 fix), 308d3092 (docs)  
**HEAD:** 308d3092  
**Date:** 2026-12-13 (Pass 2 — post-fix verification)  
**Reviewer:** Kiro wf-code-reviewer  
**Files changed:** `application/models/Presensi_model.php`, `tests/test_messenger_tahap1_presensi.php`, `scripts/verify_nos.sh`, `docs/EXECUTION_STATE.md`

---

## Prior Blocker Resolution

### B1 — FCM dispatch unreachable behind WA-template empty guard (RESOLVED)

**Fix commit:** b32f4bf7 `fix(presensi): move FCM dispatch before WA-template guard (B1 review fix)`

`dispatchPresensiEventFcm()` is now called at line ~692 of `enqueueStudentEventWa`, after `$setting` and `$ts` are computed but **before** `getWaConfig()` and the `if ($tpl === '') { return 0; }` guard at line ~697. FCM fires independently of WA template state; a NULL or empty WA template no longer blocks FCM.

Structural regression guard added as assertion 21: `strpos($enqueueBody, 'dispatchPresensiEventFcm') < strpos($enqueueBody, "if (\$tpl === '')")`. Both searches land within the `enqueueStudentEventWa` body (boundary: `function enqueueStudentEventWa` → `function processGateScan`); the call site at line ~692 is found before the guard at line ~697. Test logic is sound.

---

## Build / Test Evidence (from commit messages)

- b32f4bf7: `bash scripts/verify_nos.sh EXIT 0 — 26 PHP suites PASS, test_messenger_tahap1_presensi.php 21/21 PASS, frontend build PASS.`
- Frontend build PASS (full, not --quick).
- Browser E2E and DB integration NOT RUN (consistent with pure-CLI test pattern).

---

## Criteria Assessment

### 1. FCM does not break presensi (fail-graceful) ✓

`dispatchPresensiEventFcm` and `dispatchGuruKelasKosongFcm` both wrap their entire bodies in `try { … } catch (\Throwable $e) { error_log('…warning: …'); }`. Neither throws. Call sites do not inspect return values. FCM failure cannot propagate to caller.

### 2. WA outbox logic unchanged ✓

`enqueueStudentEventWa` calls `$this->enqueueWa(…)` for each recipient in its existing loop. The WA loop, `enqueueWa`, and `getStudentWaRecipients` are unmodified. FCM dispatch is strictly additive.

### 3. Toggle respected ✓

Outer toggle guard in `enqueueStudentEventWa` (line ~685) returns `0` before FCM when toggle is off — this is correct shared behavior. `dispatchPresensiEventFcm` also re-checks the identical toggle condition independently. For `cutoff_alfa` (toggle = null), both guards pass through, so FCM always sends when tokens are available. `dispatchGuruKelasKosongFcm` checks `notif_guru_kelas_kosong !== 1`.

### 4. Zero hardcoded school name ✓

Both methods use: `$namaSekolah = ($setting && !empty($setting->sekolah)) ? $setting->sekolah : 'Sekolah';`. No literal school name in any message body. The `'Sekolah'` fallback is a generic placeholder, not a tenant-specific hardcode.

### 5. Six events covered with appropriate bodies ✓

`$fcmBodies` keys and bodies (all use `$nama`, `$jam`/`$menit`/`$mapel` from `$vars`):
- `masuk_tepat`: "Ananda … telah tiba di sekolah pukul … WIB ✓"
- `masuk_telat`: "Ananda … terlambat … menit (tiba pukul … WIB)"
- `pulang`: "Ananda … telah meninggalkan sekolah pukul … WIB"
- `izin_pulang`: "Ananda … izin pulang lebih awal pukul … WIB"
- `cutoff_alfa`: "Ananda … belum tercatat hadir hingga pukul … WIB"
- `bolos_kbm`: "Ananda … tidak hadir di jam pelajaran …"

Unknown event keys return early via `if (!isset($fcmBodies[$event])) { return; }`.

### 6. FCM guru implemented ✓

`dispatchGuruKelasKosongFcm` checks `notif_guru_kelas_kosong`, queries `master_guru.id_user`, calls `getTokensForUser($guruUserId, 'guru')`, sends "Kelas … kosong pada jam …" with `namaSekolah` from `setting.sekolah`. Called from `sendTeacherEmptyClassReminder` after `enqueueWa`.

### 7. Tests — 21 assertions ✓

`tests/test_messenger_tahap1_presensi.php`: 21 pure-CLI assertions covering all 8 required criteria plus B1 regression guard. Registered in `scripts/verify_nos.sh`. Fix commit records 21/21 PASS.

### 8. verify_nos.sh EXIT 0 ✓

Recorded in b32f4bf7 commit message: 26 PHP suites PASS, frontend build PASS.

---

## Verdict

**APPROVED** — Prior blocker B1 resolved. All 8 criteria pass. No new blockers found.
