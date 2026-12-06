# NOS Multi-Channel Parent Notification & Admission Tracking

**Terakhir diperbarui:** 2026-12-06  
**Status:** Implemented & Verified (`nos_t_demo`, `nos_staging`)

---

## 1. Single Source of Truth

Seluruh status pendaftaran peserta didik baru bersumber dari satu titik kebenaran backend NOS (`ppdb_peserta`, `ppdb_gelombang`, `ppdb_berkas`, `ppdb_promotion_history`) dan diorkestrasi oleh `application/libraries/Parent_notification_service.php`:

1. **WhatsApp** (`Ppdb_whatsapp_service` + `WhatsappGateway`)
2. **Android Parent App Push Notification** (`Fcm_push_service` + `fcm_device_tokens`)
3. **In-App & Parent Web Notification Center** (`ppdb_parent_notifications` + `ppdb_notification_preferences`)

Setiap perubahan status pendaftaran tersimpan memicu `Parent_notification_service::dispatchAdmissionEvent()` secara idempoten (`mch:{event_key}:p:{peserta_id}:{dedupe_key}`) dengan **isolasi kegagalan independen** per kanal (kegagalan satu kanal tidak memblokir perubahan status maupun pengiriman ke kanal lain).

---

## 2. Migrasi Database (Aditif & Non-Destruktif)

```bash
php scripts/migrate_parent_notifications.php --db=nos_t_demo          # dry-run
php scripts/migrate_parent_notifications.php --db=nos_t_demo --apply  # apply
```

- **Tabel baru:**
  - `ppdb_parent_notifications`: riwayat notifikasi terpadu, `deep_link`, `web_url`, `is_read`, `read_at`, `channel_results_json`, dan `idempotency_key` unik.
  - `ppdb_notification_preferences`: preferensi per kanal (`pref_whatsapp`, `pref_push`, `pref_in_app`), tersinkronisasi dengan `ppdb_peserta.wa_opt_out`.
- **Kolom aditif:**
  - `fcm_device_tokens`: `peserta_id` (untuk mode pelacakan PPDB sebelum promosi) dan `is_active` (penonaktifan otomatis token kadaluwarsa/`NotRegistered`).
  - `ppdb_peserta`: `parent_user_id` (tautan kepemilikan akun orang tua terautentikasi).

---

## 3. Kontrak API Android Parent App & Parent PWA

### A. Manajemen Token Perangkat FCM
- `POST /api/v1/mobile/device/register` — registrasi token FCM terikat ke akun orang tua (`user_id` dari sesi, bukan payload).
- `POST /api/v1/mobile/token/refresh` — pembaruan token (`old_device_token`, `new_device_token`).
- `POST /api/v1/mobile/token/unregister` — menonaktifkan token saat logout (`is_active = 0`).
- `POST /api/v1/public/ppdb/device/register` & `/unregister` — registrasi/penonaktifan perangkat Android pada sesi portal PPDB (`ppdb_public_auth`).

### B. Payload Push Notification (Tanpa PII Sensitif)
Push notification tidak pernah memuat NIK, No. KK, atau tautan berkas sensitif. Payload `data` hanya berisi metadata aman dan deep link menuju layar terautentikasi:
```json
{
  "type": "ppdb_admission",
  "event_key": "accepted",
  "peserta_id": "123",
  "notification_id": "456",
  "deep_link": "nos://ppdb/admission/123?event=accepted&section=daftar-ulang",
  "web_url": "/app/public/ppdb?section=daftar-ulang"
}
```

### C. Pelacakan Pendaftaran & Pusat Notifikasi (Parent App & PWA `/app/orangtua/ppdb`)
Seluruh endpoint memverifikasi kepemilikan anak (`parent_user_id` atau `parent_siswa`) di backend dan menolak akses lintas orang tua (`403 FORBIDDEN`):
- `GET /api/v1/orangtua/admission/list` — daftar pendaftaran anak + `total_unread` badge + timeline 6 tahap.
- `GET /api/v1/orangtua/admission/detail?peserta_id=<id>` — detail pendaftaran, jadwal seleksi, hasil seleksi, instruksi & batas daftar ulang, status berkas, timeline, dan notifikasi.
- `GET /api/v1/orangtua/admission/notifications?peserta_id=<id>` — riwayat notifikasi + jumlah belum dibaca.
- `POST /api/v1/orangtua/admission/notifications/read` — tandai satu/semua notifikasi sudah dibaca.
- `POST /api/v1/orangtua/admission/preferences` — atur preferensi kanal (`pref_whatsapp`, `pref_push`, `pref_in_app`).

---

## 4. Parent Web Admission Portal (`/app/public/ppdb`)

- Autentikasi aman `no_peserta + auth_pin` (PIN di-hash bcrypt, rate-limit 10 percobaan/15 menit via `Public_service::ppdbLogin`, sesi server `ppdb_public_auth`).
- Endpoint terautentikasi:
  - `GET /api/v1/public/ppdb/status` (status kanonik, timeline 6 tahap, jadwal seleksi, hasil seleksi, batas & instruksi daftar ulang, catatan perbaikan berkas, badge notifikasi, preferensi kanal).
  - `GET /api/v1/public/ppdb/notifications`, `POST /api/v1/public/ppdb/notifications/read`, `POST /api/v1/public/ppdb/preferences`.
- UI responsif mobile-first pada `frontend/src/features/public/PpdbDashboard.tsx` dengan polling otomatis 60 detik dan tombol perbarui manual.
