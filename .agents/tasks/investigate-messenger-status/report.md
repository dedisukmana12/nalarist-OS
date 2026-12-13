# Laporan Investigasi: Status Implementasi NOS Messenger

**Tanggal:** 2026-12-12  
**Scope:** Verifikasi implementasi vs spec di `docs/features/MESSENGER_FEATURE_SPEC.md`  
**Mode:** Read-only — tidak ada perubahan kode

---

## Ringkasan Eksekutif

Implementasi Messenger NOS sudah **jauh melampaui** status "Draft — Belum diimplementasikan" yang tercantum di spec. Tahap 0, Tahap 2, dan sebagian besar fondasi FCM **sudah diimplementasikan dan terdaftar**. Yang belum ada adalah: (1) trigger FCM push di `sendMessage()`, (2) FCM send method masih menggunakan Legacy Server Key bukan Service Account HTTP v1, (3) MessengerPage tidak terhubung di portal guru (hanya orangtua dan admin/staff), dan (4) Tahap 1, 3, 4, 5 dari roadmap belum ada.

---

## Checklist per Item Spec

### Tahap 0 — Fondasi Data (Skema DB)

| Item | Status | Bukti |
|------|--------|-------|
| Tabel `nos_message_rooms` di migration runner | ✅ | `Tenant_migration_runner.php:164` → `Messenger_schema::applyMessengerRoomsWithPdo()` (step `20261211_messenger_rooms`) |
| Tabel `nos_messages` di migration runner | ✅ | `Tenant_migration_runner.php:165` → `Messenger_schema::applyMessengerMessagesWithPdo()` (step `20261211_messenger_messages`) |
| Tabel `nos_message_room_members` di migration runner | ✅ | `Tenant_migration_runner.php:166` → `Messenger_schema::applyMessengerRoomMembersWithPdo()` (step `20261211_messenger_room_members`) |
| `Messenger_schema.php` ada dan idempoten | ✅ | `application/libraries/Messenger_schema.php` — semua tiga method menggunakan `CREATE TABLE IF NOT EXISTS` + cek `tableExists()` via `information_schema` |
| Skema `nos_message_rooms` sesuai spec | ✅ | [FACT:CODE] Kolom: `id`, `room_type` ENUM('direct','group'), `context_type`, `context_id`, `tahun_ajaran`, `nama_room`, `created_at` — sesuai kebutuhan arsip per tahun ajaran |
| Skema `nos_messages` mencakup enkripsi at rest | ✅ | [FACT:CODE] Kolom `body TEXT` dengan komentar `'Encrypted with Pdp_crypto enc:v2:'`; kolom `is_emergency TINYINT(1)`; `read_at TIMESTAMP NULL` |
| Skema `nos_message_room_members` mendukung multi-role | ✅ | [FACT:CODE] `member_type ENUM('guru','siswa','orangtua','admin')` + `UNIQUE KEY uk_room_member(room_id, member_type, member_id)` |

**Tahap 0: SELESAI ✅**

---

### Tahap 2 — Direct Message Wali Kelas ↔ Orang Tua

#### Backend Service

| Item | Status | Bukti |
|------|--------|-------|
| `Messenger_service.php` ada | ✅ | `application/libraries/Messenger_service.php` |
| `getOrCreateDirectRoom()` diimplementasikan | ✅ | [FACT:CODE] Method ada; cek room duplikat via `findDirectRoom()`, create + insert 2 member rows |
| `sendMessage()` enkripsi body via `Pdp_crypto::encrypt()` | ✅ | [FACT:CODE] `Messenger_service.php:106` — `$encryptedBody = Pdp_crypto::encrypt($body)` |
| Validasi `BODY_EMPTY` dan `BODY_TOO_LONG` (5000 karakter) | ✅ | [FACT:CODE] `Messenger_service.php:97–101` |
| `getMessages()` dekripsi body + mark read | ✅ | [FACT:CODE] `safeDecrypt()` per pesan; memanggil `markRead()` setelah fetch |
| Pagination dengan `beforeId` cursor | ✅ | [FACT:CODE] `getMessages()` parameter `?int $beforeId` + `where('id <', $beforeId)` |
| `getRooms()` dengan unread count dan preview pesan terakhir | ✅ | [FACT:CODE] Sub-query `COUNT(*) cnt ... WHERE read_at IS NULL AND sender_id != ?` + last message per room |
| `markRead()` hanya tandai pesan dari orang lain | ✅ | [FACT:CODE] `NOT (sender_id = ? AND sender_type = ?)` di UPDATE query |
| `assertMembership()` cegah akses non-member | ✅ | [FACT:CODE] Dipanggil di awal `sendMessage()`, `getMessages()`, `markRead()` |
| `validateDirectRoomAuthorization()` — wali kelas hanya DM ortu siswa di kelasnya | ✅ | [FACT:CODE] JOIN `master_kelas → kelas_siswa → parent_siswa` dengan `mk.guru_id = $guruId AND mk.id_tp = $idTp AND ps.user_id = $ortuId` |
| Authorization berlaku dua arah (ortu juga divalidasi) | ✅ | [FACT:CODE] `Api_v1_messenger::createRoom()` memanggil `validateDirectRoomAuthorization($guruId, $ortuId)` untuk KEDUA arah: guru→ortu dan ortu→guru |

#### Backend Controller

| Item | Status | Bukti |
|------|--------|-------|
| `Api_v1_messenger.php` ada | ✅ | `application/controllers/Api_v1_messenger.php` |
| Gunakan `Api_v1_controller_trait` | ✅ | [FACT:CODE] `use Api_v1_controller_trait;` |
| Route terdaftar di `routes.php` | ✅ | [FACT:CODE] `routes.php:1086–1089` — 4 route: GET/POST `/rooms`, GET `/rooms/{id}/messages`, POST `/rooms/{id}/messages/send`, POST `/rooms/{id}/read` |
| Dual-auth: Bearer token (mobile) + Ion Auth session (web) | ✅ | [FACT:CODE] Menggunakan `$this->requireAuth()` dari trait (trait mendukung keduanya) |
| `resolveCallerIdentity()` mapping role → (id, type) | ✅ | [FACT:CODE] Mapping guru/ktu/tu/kesiswaan/bk/bendahara/pengawas/komite → `('guru', id_guru)`, orangtua → `('orangtua', users.id)`, dst |
| Validasi error 422 untuk input tidak valid | ✅ | [FACT:CODE] `sendError(422, 'VALIDATION_ERROR', ...)` di `createRoom()` dan `sendRoomMessage()` |
| FCM push notification dipicu setelah `sendMessage()` | ❌ | [FACT:CODE] `sendRoomMessage()` di `Api_v1_messenger.php:142` hanya memanggil `$this->messenger->sendMessage(...)` — tidak ada panggilan ke `Fcm_push_service` sesudahnya |

**Tahap 2 Backend: HAMPIR SELESAI ✅ (satu gap: FCM push trigger)**

---

### Frontend MessengerPage

| Item | Status | Bukti |
|------|--------|-------|
| `MessengerPage.tsx` ada | ✅ | `frontend/src/features/messenger/MessengerPage.tsx` |
| Komponen: daftar room (sidebar) + thread pesan + input area | ✅ | [FACT:CODE] Komponen `RoomItem`, `MessageBubble`, layout flex split-panel |
| Polling 5 detik (rooms + messages) | ✅ | [FACT:CODE] `refetchInterval: 5000` di kedua `useQuery` |
| Pagination cursor via `before_id` | ✅ | [FACT:CODE] State `beforeId` digunakan dalam query key dan dikirim sebagai query param |
| Tombol Darurat (emergency) dengan styling merah | ✅ | [FACT:CODE] Toggle `isEmergency` state; `AlertTriangle` icon; CSS `border-red-400 bg-red-500` |
| Unread badge di room list | ✅ | [FACT:CODE] `unread_count > 0` → `<span aria-label="${count} pesan belum dibaca">` |
| Kirim dengan Ctrl+Enter | ✅ | [FACT:CODE] `onKeyDown` handler cek `e.ctrlKey || e.metaKey` |
| Mark read saat room dibuka (`useEffect`) | ✅ | [FACT:CODE] `useEffect` → `apiFetch('.../read', {method:'POST'})` ketika `selectedRoomId` berubah |
| Auto-scroll ke bawah saat pesan baru | ✅ | [FACT:CODE] `messagesEndRef.current.scrollIntoView({behavior:'smooth'})` |
| Aksesibilitas: role, aria-label, focus-visible, min touch 44px | ✅ | [FACT:CODE] `role="log"`, `aria-live="polite"`, `focus-visible:ring-2`, tombol `min-h-[44px]` |
| Test suite ada | ✅ | `frontend/src/features/messenger/MessengerPage.test.tsx` — 6 test cases |
| Terintegrasi ke portal guru (App.tsx atau GuruPage) | ⚠️ | [FACT:CODE] `App.tsx:89–90` — route `/pesan` di dalam `<AppShell>` (portal admin/guru/staff) dengan guard `'presensi'`. Tapi ini di dalam router global, **bukan** di `GuruPage.tsx` atau navigasi tab guru secara eksplisit. `navigation.ts:48` mendaftarkan item navigasi `/pesan` untuk modul `presensi`. GuruPage sendiri tidak menambahkan tab messenger secara terpisah — akses melalui `/pesan` route di AppShell. |
| Terintegrasi ke portal orangtua | ✅ | [FACT:CODE] `OrangtuaPortal.tsx:18` import `MessengerPage`; `OrangtuaPortal.tsx:25` tab `{key:'pesan', label:'Pesan', icon:MessageSquare}`; `OrangtuaPortal.tsx:77` `{section === 'pesan' && <MessengerPage />}` |
| Terintegrasi ke portal siswa | ❌ | [FACT:CODE] `frontend/src/features/siswa/SiswaPortal.tsx` tidak memiliki referensi ke `MessengerPage` atau `/pesan`. Siswa ke guru tidak diimplementasikan sesuai roadmap Tahap 3. |

**Frontend MessengerPage: SELESAI untuk ortu dan admin/guru; siswa belum ada**

---

### FCM Push Notification

| Item | Status | Bukti |
|------|--------|-------|
| `Fcm_push_service.php` ada | ✅ | `application/libraries/Fcm_push_service.php` |
| Service Account JSON ada di filesystem | ✅ | `/var/www/nos/storage/firebase-service-account.json` (type: service_account, project: nalarist-os) |
| `.env` memiliki `NOS_FCM_SERVICE_ACCOUNT_PATH` | ✅ | [FACT:CODE] `.env` → `NOS_FCM_SERVICE_ACCOUNT_PATH=/var/www/nos/storage/firebase-service-account.json` |
| `Fcm_push_service::send()` menggunakan HTTP v1 (Service Account) | ❌ | [FACT:CODE] `Fcm_push_service.php:141,155` — method `send()` membaca `NOS_FCM_SERVER_KEY` (Legacy Server Key) dan memanggil `https://fcm.googleapis.com/fcm/send` (Legacy API, **deprecated** per Google, deadline Jun 2024). Service Account JSON di `.env` **tidak digunakan** oleh `Fcm_push_service::send()`. |
| `Fcm_push_service::send()` membaca token dari `mobile_device_tokens` | ❌ | [FACT:CODE] Method `send()` menerima `array $deviceIds` sebagai parameter langsung — tidak ada internal query ke `mobile_device_tokens` atau `fcm_device_tokens`. Pemanggil yang bertanggung jawab query dulu. |
| Token device disimpan di tabel yang konsisten | ⚠️ | Terdapat dua tabel token yang berbeda: `fcm_device_tokens` (dibuat dan digunakan oleh `Fcm_push_service` via CI `$this->ci->db`, kolom `device_token`) vs `mobile_device_tokens` (dibuat oleh `Mobile_device_schema` via PDO, kolom `fcm_token`). Dua skema berbeda, dua kolom berbeda, tidak saling terhubung. |
| Trigger FCM push di `Messenger_service::sendMessage()` | ❌ | [FACT:CODE] `Messenger_service.php` tidak `require`-kan atau memanggil `Fcm_push_service` sama sekali. Tidak ada trigger push notifikasi saat pesan baru dikirim. |
| `mobile_device_tokens` terdaftar di migration runner | ✅ | [FACT:CODE] `Tenant_migration_runner.php:160–162` step `20261210_mobile_device_tokens` → `Mobile_device_schema::applyMobileDeviceTokensTableWithPdo()` |
| Route untuk registrasi FCM token | ❌ | [FACT:CODE] Tidak ada route di `routes.php` yang mengarahkan ke `Fcm_push_service::register()`. Token bisa didaftarkan dari kode tetapi tidak ada API endpoint publik. |

**FCM Push: Infrastruktur ada tapi tidak terhubung ke messenger dan masih pakai Legacy API**

---

## Gap Summary — Item Spec yang Belum Diimplementasikan

### Gap Kritis (Mempengaruhi fungsionalitas yang sudah ada)

| # | Gap | Detail |
|---|-----|--------|
| G1 | **FCM trigger di sendMessage()** | Saat pesan baru dikirim, tidak ada push notification yang dikirim ke penerima. Penerima hanya tahu via polling 5 detik. |
| G2 | **FCM send masih Legacy API** | `Fcm_push_service::send()` menggunakan `https://fcm.googleapis.com/fcm/send` + `NOS_FCM_SERVER_KEY`. Google deprecated Legacy FCM API; endpoint ini bisa stop bekerja kapanpun. Service Account JSON sudah ada di storage, tinggal migrasi ke HTTP v1 (`https://fcm.googleapis.com/v1/projects/{project_id}/messages:send` + OAuth2 JWT dari service account). |
| G3 | **Dua tabel FCM token yang divergen** | `fcm_device_tokens` (Fcm_push_service, kolom `device_token`) vs `mobile_device_tokens` (Mobile_device_schema, kolom `fcm_token`) — perlu konsolidasi ke satu tabel agar `Messenger_service` tahu ke token mana push dikirim. |
| G4 | **Tidak ada API route untuk daftar FCM token** | Tidak ada endpoint `POST /api/v1/messenger/device-token/register` atau sejenisnya di `routes.php`. |

### Gap Roadmap (Tahap belum dimulai)

| Tahap | Status | Keterangan |
|-------|--------|------------|
| Tahap 1 — Notifikasi Satu Arah (presensi scanner → WA Bridge / FCM) | ❌ Belum | Tidak ada listener event presensi yang trigger notifikasi ke ortu |
| Tahap 3 — Grup Otomatis + Siswa ↔ Guru | ❌ Belum | Skema DB sudah mendukung (room_type=group), tapi belum ada auto-create room dari data akademik, belum ada integrasi di SiswaPortal |
| Tahap 4 — Preferensi, Piket, Mode Darurat (jam notifikasi, bypass) | ❌ Belum | `is_emergency` flag sudah ada di schema dan UI, tetapi logika routing piket & jam bungkam belum ada |
| Tahap 5 — Owner CRM Panel | ❌ Belum | Tidak ada di saasowner area |
| Real-time WebSocket | ❌ Belum | Saat ini hanya polling 5 detik. Keputusan ini masih terbuka per spec. |
| Token-based auth (Bearer) untuk mobile | ⚠️ Sebagian | `Fcm_push_service` ada, tapi `Api_v1_controller_trait` perlu dikonfirmasi mendukung Bearer token penuh untuk native app |
| PWA manifest + Service Worker | ❌ Belum | Tidak ada PWA manifest di `frontend/` |

---

## Rekomendasi Perbaikan (tidak ada yang perlu implementasi baru yang besar)

### R1 — Migrasi FCM Legacy → HTTP v1 (Prioritas Tinggi)
`Fcm_push_service::send()` perlu diganti dari:
- **Lama:** `NOS_FCM_SERVER_KEY` + `https://fcm.googleapis.com/fcm/send`
- **Baru:** Baca `NOS_FCM_SERVICE_ACCOUNT_PATH`, gunakan `google/auth` atau implementasi JWT manual untuk mendapat OAuth2 access token, kirim ke `https://fcm.googleapis.com/v1/projects/nalarist-os/messages:send`

### R2 — Konsolidasi Tabel Token FCM
Pilih salah satu tabel (`fcm_device_tokens` atau `mobile_device_tokens`) sebagai single source of truth, tambahkan migration step untuk unify schema-nya.

### R3 — Tambah FCM Trigger di `Messenger_service::sendMessage()`
Setelah insert message berhasil, query token aktif penerima dari tabel token yang sudah dikonsolidasi (R2), lalu panggil `Fcm_push_service::send()` dengan data pesan (title: nama pengirim, body: preview 100 karakter, data: `{room_id, msg_id, is_emergency}`).

### R4 — Guard Module Messenger di App.tsx
Route `/pesan` di `App.tsx:89` menggunakan `guarded('presensi', ...)`. Ini meminjam guard modul presensi. Jika sekolah tidak punya akses presensi, messenger ikut tersembunyi. Idealnya ada modul `'messenger'` di permission system, atau gunakan guard yang lebih tepat.

### R5 — API Endpoint untuk Registrasi FCM Token
Tambahkan route `POST /api/v1/messenger/device-token` → `Api_v1_messenger::registerDeviceToken()` yang delegate ke `Fcm_push_service::register()`. Tanpa ini, mobile app tidak bisa mendaftarkan token via API.

---

## Status Keseluruhan per Tahap Spec

| Tahap | Status | Catatan |
|-------|--------|---------|
| Tahap 0 — Fondasi DB | ✅ Selesai | 3 tabel, 3 migration steps, Messenger_schema.php |
| Tahap 2 — DM Wali Kelas ↔ Ortu | ✅ Selesai (backend & frontend) | Gap: FCM push belum terhubung |
| Tahap 1 — Notifikasi Satu Arah | ❌ Belum dimulai | — |
| Tahap 3 — Grup + Siswa ↔ Guru | ❌ Belum dimulai | Skema DB sudah siap |
| Tahap 4 — Preferensi & Piket | ❌ Belum dimulai | Flag emergency sudah di skema |
| Tahap 5 — Owner CRM | ❌ Belum dimulai | — |
| FCM Push Delivery | ⚠️ Infrastruktur ada, tidak terhubung | Legacy API, belum ada trigger di sendMessage |
