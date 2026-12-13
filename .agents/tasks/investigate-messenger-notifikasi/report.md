# Laporan Investigasi: Arsitektur Notifikasi NOS untuk Messenger Tahap 1

**Tanggal:** 2026-12-13  
**Scope:** Arsitektur notifikasi WA, FCM push, data orang tua, event presensi, dan pemisahan Messenger vs Notifikasi WA  
**Mode:** Read-only — tidak ada perubahan kode

---

## Ringkasan Eksekutif

1. **WA Bridge adalah satu proses Node.js yang melayani semua tenant.** Isolasi per-tenant dicapai lewat sesi Baileys terpisah di subdirektori `auth_info/{tenant_code}/`, bukan lewat proses/port terpisah. Owner Cockpit punya sesi khusus bernama `nos_owner_recovery`.
2. **Konfigurasi WA per-tenant tersimpan di tabel `wa_config` di database tenant masing-masing.** Tidak ada konfigurasi WA yang tersimpan di `nos_saas_master`.
3. **Messenger (Tahap 2) dan Notifikasi WA adalah dua sistem yang terpisah sepenuhnya.** Messenger adalah in-app DM berbasis `nos_messages`/`nos_message_rooms`; notifikasi WA adalah outbox asinkron berbasis `wa_outbox`. Messenger tidak memiliki trigger ke `wa_outbox` maupun FCM.
4. **Nomor WA orang tua tersimpan di dua tempat:** `master_siswa.nohp_ayah/ibu/wali` (data legacy/statis) dan `users.phone` via relasi `parent_siswa` (akun portal orang tua terdaftar, lebih akurat).
5. **Event presensi sudah ada hook ke `wa_outbox`.** `Presensi_model::processGateScan()` memanggil `enqueueStudentEventWa()` secara langsung setelah setiap scan berhasil. Cutoff alfa dan bolos KBM juga ter-enqueue otomatis.
6. **FCM/push notification sudah ada infrastrukturnya (`Fcm_push_service.php`) tetapi `NOS_FCM_SERVER_KEY` belum dikonfigurasi di `.env`.** Semua pengiriman FCM akan jatuh ke kondisi `FCM_NOT_CONFIGURED` kecuali mode sandbox.

---

## 1. WA Bridge: Per-Tenant vs Per-Cockpit

### Jawaban

Ada **satu proses `wa_bridge/server.js`** yang berjalan di port 3105 (`WA_BRIDGE_PORT`, default `127.0.0.1:3105`). Isolasi per-tenant dilakukan oleh bridge itu sendiri dengan membuat sesi Baileys terpisah per kode tenant, disimpan di subdirektori `wa_bridge/auth_info/{tenant_code}/`.

### Bukti

**[FACT:CODE]** `wa_bridge/server.js` baris 7–10:
```js
const BASE_AUTH_DIR = path.join(__dirname, 'auth_info');
// ...
sessions.set(key, {
    authDir: path.join(BASE_AUTH_DIR, key),
```
Setiap `tenant_code` mendapat subdirektori `auth_info/{tenant_code}/` sendiri. Semua sesi dikelola dalam Map `sessions` di memori proses yang sama.

**[FACT:CODE]** `wa_bridge/server.js` fungsi `sanitizeTenant()`: tenant ditetapkan dari parameter `?tenant=` pada setiap request (`/status`, `/connect`, `/logout`, `/send`).

**[FACT:CODE]** `wa_bridge/auth_info/` saat ini berisi dua direktori:
- `mabojongjati` — sesi tenant demo aktif
- `nos_owner_recovery` — sesi Owner Cockpit

**[FACT:CODE]** `WhatsappGateway.php` baris 19, konstanta:
```php
private const OWNER_RECOVERY_BRIDGE_TENANT = 'nos_owner_recovery';
```
Owner Cockpit tidak punya bridge terpisah — ia memakai **sesi khusus bernama `nos_owner_recovery`** di bridge yang sama. Sesi ini digunakan eksklusif untuk pengiriman OTP pemulihan akun Owner via `Saas_backoffice_service::sendOwnerRecoveryOtp()`.

**[FACT:CODE]** `WhatsappGateway.php::currentTenant()` baris 42:
```php
return defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
```
Saat tenant mengirim notifikasi, kode tenant diambil dari konstanta `NOS_TENANT_CODE` yang di-resolve oleh `Saas_bootstrap.php` berdasarkan `HTTP_HOST`. Parameter `tenant` yang dikirim ke bridge selalu menggunakan kode tenant ini.

**[FACT:CODE]** `wa_bridge/server.js` startup: saat bridge dijalankan, ia membaca semua subdirektori `auth_info/` dan memanggil `startWaSocket(entry)` untuk setiap direktori yang sudah punya `creds.json`. Artinya semua sesi tenant yang sudah dihubungkan akan auto-reconnect.

### Kesimpulan

Bridge adalah **single-process multi-tenant**. Tiap sekolah (tenant) punya sesi Baileys terisolasi di `auth_info/{kode_sekolah}/`. Owner Cockpit memakai sesi khusus `nos_owner_recovery` di bridge yang sama. Tidak ada proses bridge terpisah per tenant atau per cockpit.

---

## 2. Messenger vs Notifikasi WA — Pemisahan yang Benar

### Jawaban

Keduanya adalah sistem yang **terpisah sepenuhnya** dan tidak saling terhubung:

| Aspek | Messenger (Tahap 2) | Notifikasi WA |
|---|---|---|
| Tujuan | In-app DM antara Wali Kelas ↔ Orang Tua | One-way alert ke nomor WA orang tua |
| Tabel utama | `nos_messages`, `nos_message_rooms` | `wa_outbox` |
| Enkripsi | Ya — `Pdp_crypto enc:v2:` di kolom `body` | Tidak (teks biasa di `wa_outbox.pesan`) |
| Channel delivery | Hanya in-app (baca via API) | Via Baileys bridge atau Cloud API (Fonnte/Wablas/Meta) |
| Bisa dibalas | Ya (DM dua arah) | Tidak (satu arah) |
| Trigger | Eksplisit user action (kirim pesan) | Otomatis dari event (scan QR, cutoff, bolos) |
| FCM integration | **Tidak ada** | Tersedia via `Parent_notification_service` untuk PPDB |

### Bukti

**[FACT:CODE]** `Messenger_service.php::sendMessage()` (seluruh method): hanya melakukan `$this->db->insert('nos_messages', [...])`. Tidak ada pemanggilan ke `WhatsappGateway`, `wa_outbox`, `Fcm_push_service`, atau mekanisme notifikasi apapun.

**[FACT:CODE]** `Presensi_model.php::enqueueStudentEventWa()` baris 670–705: menyisipkan langsung ke `wa_outbox` tanpa menyentuh `nos_messages`.

**[FACT:CODE]** `Keuangan_notifications.php::enqueueWa()`: sama — langsung ke `wa_outbox`.

**[FACT:CODE]** `Parent_notification_service.php::dispatchAdmissionEvent()`: 3 channel (in-app via `ppdb_parent_notifications`, WA via `Ppdb_whatsapp_service`, dan FCM via `Fcm_push_service`). Ini khusus untuk event PPDB, bukan untuk Messenger atau presensi reguler.

### Catatan Penting untuk Tahap 1

Notifikasi presensi **sudah ada** dan bekerja lewat `wa_outbox`. Yang **belum ada** adalah:
- Notifikasi push ke Android app saat ada pesan Messenger baru
- Notifikasi push ke Android app saat ada event presensi (hanya ada WA today)

---

## 3. Data Nomor WA Orang Tua

### Jawaban

Nomor WA orang tua tersimpan di **dua tempat yang terpisah** dalam database tenant:

**Sumber 1 — `master_siswa` (data statis, entry saat import data siswa):**
- `nohp_ayah` — nomor HP/WA ayah
- `nohp_ibu` — nomor HP/WA ibu
- `nohp_wali` — nomor HP/WA wali

**Sumber 2 — `users.phone` via pivot `parent_siswa` (akun portal aktif):**
- Tabel `parent_siswa`: `user_id` ↔ `id_siswa` dengan kolom `hubungan` (ayah/ibu/wali) dan `is_primary`
- Nomor telepon diambil dari `users.phone` melalui JOIN

### Bukti

**[FACT:CODE]** `Presensi_model.php::getStudentWaRecipients()` baris 620–637:
```php
// Prioritas 1: akun portal (parent_siswa JOIN users)
$linked = $this->db->select('u.phone, u.first_name')
    ->from('parent_siswa ps')->join('users u', 'u.id = ps.user_id', 'inner')
    ->where('ps.id_siswa', $idSiswa)->order_by('ps.is_primary', 'DESC')->get()->result();

// Prioritas 2: kolom statis master_siswa
$ms = $this->db->select('nohp_ayah, nama_ayah, nohp_ibu, nama_ibu, nohp_wali, nama_wali')
    ->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
// add nohp_ayah, nohp_ibu, nohp_wali
```
Mode `prioritas_satu` (default di `presensi_config`) hanya mengambil entri pertama (akun portal aktif pertama). Mode `semua_aktif` mengirim ke semua nomor yang ditemukan dari kedua sumber.

**[FACT:DB]** `Orangtua_model.php` baris 28–38 — DDL `parent_siswa`:
```sql
CREATE TABLE IF NOT EXISTS `parent_siswa` (
    `id`       INT UNSIGNED AUTO_INCREMENT,
    `user_id`  INT UNSIGNED NOT NULL,  -- FK ke users.id
    `id_siswa` INT NOT NULL,           -- FK ke master_siswa.id_siswa
    `hubungan` ENUM('ayah','ibu','wali') NOT NULL DEFAULT 'wali',
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY `uq_parent_siswa` (`user_id`, `id_siswa`)
)
```

**[FACT:DB]** `Presensi_model.php` baris 360: query `getStudentsForCards` selects `ms.nohp_ayah, ms.nohp_ibu, ms.nohp_wali` dari `master_siswa`.

**[FACT:CODE]** `Keuangan_notifications.php::guardianContacts()` baris 108–117: membaca `nohp_ayah/ibu/wali` langsung dari `master_siswa` sebagai fallback ketika tidak ada akun portal terdaftar.

### Relasi Lengkap

```
master_siswa.id_siswa
    ↓ (direct columns)
    nohp_ayah, nohp_ibu, nohp_wali    ← nomor statis

master_siswa.id_siswa
    ↓ via parent_siswa.id_siswa
    parent_siswa.user_id
        ↓ via users.id
        users.phone                     ← nomor akun portal aktif
```

---

## 4. Event Presensi — Hook yang Sudah Ada

### Jawaban

Presensi siswa dicatat lewat **dua metode**:
1. **QR/barcode scan** (`metode = qr_scan` atau `barcode_scan`) — via endpoint `POST /api/v1/presensi/gate/scan`
2. **Input manual piket** (`metode = manual_piket`) — via endpoint yang sama dengan field `metode` berbeda

**Hook notifikasi WA sudah ada dan langsung dipanggil** saat `processGateScan()` berhasil menyimpan record. Tidak perlu membangun hook baru — cukup memastikan `wa_config.mode` bukan `app_only`.

### Bukti

**[FACT:CODE]** `Presensi_model.php::processGateScan()` baris 819–821:
```php
$queued = $this->enqueueStudentEventWa($student, $event, [
    'menit' => $menitTelat, 'alasan' => $in['alasan'] ?? '-',
    'penjemput' => $in['penjemput'] ?? '-', 'ts' => $ts
], $idLog);
if ($queued > 0) {
    $this->db->where('id', $idLog)->update('presensi_gerbang', ['wa_queued' => 1]);
```
`$event` adalah salah satu dari: `masuk_tepat`, `masuk_telat`, `izin_pulang`, `pulang`.

**[FACT:CODE]** `Presensi_model.php::confirmCutOffAlfa()` baris 937–940: Memanggil `enqueueStudentEventWa($st, 'cutoff_alfa', ...)` untuk siswa yang belum scan saat cutoff.

**[FACT:CODE]** `Presensi_model.php::verifyBolosKbm()` baris 1703: Memanggil `enqueueStudentEventWa($student, 'bolos_kbm', ...)` saat bolos di jam KBM terdeteksi.

**[FACT:CODE]** `Presensi_model.php` baris 674–676 (dalam `enqueueStudentEventWa`):
```php
$toggle = [
    'masuk_tepat'  => 'notif_ortu_masuk',
    'masuk_telat'  => 'notif_ortu_masuk',
    'izin_pulang'  => 'notif_ortu_izin_pulang',
    'pulang'       => 'notif_ortu_pulang',
    'bolos_kbm'    => 'notif_ortu_bolos',
    'cutoff_alfa'  => null,
];
```
Setiap event dikontrol oleh toggle boolean di tabel `presensi_config` per hari. Toggle `notif_ortu_*` default `1` (aktif).

**[FACT:DB]** `presensi_config` DDL baris 85–88: kolom `notif_ortu_masuk`, `notif_ortu_pulang`, `notif_ortu_izin_pulang`, `notif_ortu_bolos`, `notif_guru_kelas_kosong` — semua `TINYINT(1) DEFAULT 1`.

**[FACT:CODE]** `presensi_config.mode_tujuan_ortu ENUM('prioritas_satu','semua_aktif') DEFAULT 'prioritas_satu'`: menentukan apakah notifikasi dikirim ke satu atau semua nomor orang tua.

### Template Pesan Default (Sudah Ada)

Saat `wa_config` pertama kali dibuat (seed), template default sudah diisi:
- `tpl_masuk_tepat`: "...ananda *{nama}* ({kelas}) telah tiba di {sekolah} pada {hari_tanggal} pukul *{jam} WIB* (Tepat Waktu)..."
- `tpl_masuk_telat`: "...Terlambat {menit} menit..."
- `tpl_cutoff_alfa`: "...belum melakukan presensi kehadiran..."
- `tpl_pulang`, `tpl_izin_pulang`, `tpl_bolos_kbm`, `tpl_guru_kosong`

**[FACT:CODE]** `Presensi_model.php::seedDefaults()` baris 261–280.

---

## 5. Push Notification Android (FCM)

### Jawaban

Infrastruktur FCM **sudah dibangun** (class, tabel, endpoint register/unregister, send logic) tetapi **`NOS_FCM_SERVER_KEY` belum dikonfigurasi** di `.env`. Semua pengiriman FCM akan gagal dengan error `FCM_NOT_CONFIGURED` kecuali token sandbox.

Ada **dua tabel device token yang terpisah** untuk dua use-case berbeda:
- `mobile_device_tokens` — untuk Android APK (WF-04), dikelola via `Api_v1_auth::deviceRegister`
- `fcm_device_tokens` — untuk notifikasi push PPDB (`Fcm_push_service`), dikelola via `Api_v1_mobile::register`

### Bukti

**[FACT:CODE]** `Fcm_push_service.php::send()` baris 141–143:
```php
$key = defined('NOS_FCM_SERVER_KEY') ? (string)NOS_FCM_SERVER_KEY : (string)getenv('NOS_FCM_SERVER_KEY');
// ...
if ($key === '') {
    $failed[] = [$token, 'FCM_NOT_CONFIGURED'];
    continue;
}
```

**[FACT:CODE]** `.env` — variabel `NOS_FCM_SERVER_KEY` **tidak ditemukan** dalam file `.env`. Ini dikonfirmasi dengan `grep -n 'NOS_FCM' /var/www/nos/.env` yang mengembalikan hasil kosong.

**[FACT:DB]** `Mobile_device_schema.php` — DDL `mobile_device_tokens`:
```sql
CREATE TABLE IF NOT EXISTS `mobile_device_tokens` (
    `user_id`     INT NOT NULL,
    `fcm_token`   VARCHAR(500) NOT NULL,
    `app_role`    ENUM('siswa','guru','orangtua') NOT NULL,
    `tenant_db`   VARCHAR(64) NOT NULL,   -- tenant-scoped
    `revoked_at`  DATETIME NULL
)
```

**[FACT:DB]** `Fcm_push_service.php` baris 10–20 — DDL `fcm_device_tokens` (dibuat on-the-fly oleh constructor):
```sql
CREATE TABLE IF NOT EXISTS fcm_device_tokens (
    user_id INT UNSIGNED NOT NULL,
    id_siswa INT NULL,
    id_guru INT NULL,
    device_token VARCHAR(255) NOT NULL,
    app_role VARCHAR(50) NULL,
    expires_at DATETIME NULL,
    UNIQUE KEY uq_fcm_token(device_token)
)
```

**[FACT:CODE]** `Api_v1_auth.php` baris 188–244: endpoint `POST /api/v1/auth/device/register` menyimpan ke `mobile_device_tokens`. Ini digunakan oleh Android APK (WF-04).

**[FACT:CODE]** `Api_v1_mobile.php` baris 9–10: endpoint `POST /api/v1/mobile/device/register` → `Fcm_push_service::register()` → menyimpan ke `fcm_device_tokens`. Ini digunakan oleh portal PPDB orang tua.

**[FACT:CODE]** `Parent_notification_service.php::dispatchAdmissionEvent()` → `activeDeviceTokensForApplicant()` → membaca dari `fcm_device_tokens`. Push notification event PPDB memanfaatkan tabel ini.

**[FACT:CODE]** `Parent_notification_service.php` baris 150–157: panggil `Fcm_push_service::send()` dengan token-token dari `fcm_device_tokens`. Ini untuk notifikasi PPDB — belum ada padanan untuk presensi/messenger.

### Perbedaan Dua Tabel Device Token

| Aspek | `mobile_device_tokens` | `fcm_device_tokens` |
|---|---|---|
| Dibuat oleh | `Mobile_device_schema.php` (migration idempoten) | `Fcm_push_service.php` constructor (auto-create) |
| Endpoint register | `POST /api/v1/auth/device/register` | `POST /api/v1/mobile/device/register` |
| Kolom kunci | `fcm_token`, `tenant_db`, `revoked_at` | `device_token`, `id_siswa`, `id_guru`, `expires_at` |
| Dipakai oleh | Android APK (WF-04) | PPDB parent portal push |
| Push dikirim lewat | Belum ada send logic yang membaca tabel ini | `Fcm_push_service::send()` via `Parent_notification_service` |

**Gap:** `mobile_device_tokens` sudah menyimpan token Android APK tetapi belum ada service yang mengirim push notification lewat tabel ini. `Fcm_push_service::send()` membaca dari `fcm_device_tokens`, bukan `mobile_device_tokens`.

---

## Kesimpulan dan Peta Kerja Tahap 1

### Yang Sudah Berfungsi

1. **WA notification dari presensi gate scan** sudah berjalan end-to-end: scan QR → `processGateScan()` → `enqueueStudentEventWa()` → `wa_outbox` → `WhatsappGateway::processOutboxBatch()` → bridge → WhatsApp. Hanya perlu `wa_config.mode` di-set ke `self_hosted_bridge` atau `cloud_api` per sekolah.

2. **Template pesan default sudah ada** untuk 7 jenis event presensi.

3. **Isolasi tenant sudah benar**: `wa_config` tersimpan per-tenant, kode tenant di-inject via `NOS_TENANT_CODE`, bridge menggunakan kode tersebut untuk memilih sesi Baileys yang tepat.

### Yang Belum Ada (Gap untuk Tahap 1)

1. **Push notification Android untuk event presensi** — `Fcm_push_service` sudah ada tetapi:
   - `NOS_FCM_SERVER_KEY` belum dikonfigurasi di `.env`
   - `Presensi_model::enqueueStudentEventWa()` hanya enqueue ke `wa_outbox`, tidak ada FCM call
   - Tabel `mobile_device_tokens` (Android APK WF-04) belum punya send logic

2. **Push notification Android untuk pesan Messenger baru** — `Messenger_service::sendMessage()` tidak memiliki trigger ke FCM atau WA sama sekali. Ini masih harus dibangun.

3. **Koneksi antara `mobile_device_tokens` dan `fcm_device_tokens`** — dua tabel terpisah dengan schema berbeda. Untuk kirim push ke Android APK, perlu bridge atau konsolidasi antara keduanya, atau `Fcm_push_service::send()` diperluas untuk membaca dari `mobile_device_tokens`.

### Urutan Implementasi yang Disarankan (hanya fakta, bukan desain final)

1. Konfigurasi `NOS_FCM_SERVER_KEY` di `.env` (Ops/Founder-gated)
2. Tambahkan FCM send call ke `Presensi_model::enqueueStudentEventWa()` atau buat service baru yang membaca dari `mobile_device_tokens`
3. Tambahkan after-send hook di `Messenger_service::sendMessage()` untuk trigger FCM ke penerima

---

## Lampiran: Ringkasan File Utama

| File | Fungsi |
|---|---|
| `wa_bridge/server.js` | Multi-tenant Baileys bridge, satu proses, sesi per subdirektori |
| `wa_bridge/auth_info/` | Direktori sesi per tenant (`{tenant_code}/creds.json`) |
| `application/libraries/WhatsappGateway.php` | PHP client ke bridge, pemilihan mode (app_only/bridge/cloud_api), owner recovery |
| `application/models/Presensi_model.php` | Schema `wa_config`, `wa_outbox`, `presensi_config`; logic `processGateScan()`, `enqueueStudentEventWa()` |
| `application/libraries/Fcm_push_service.php` | FCM push dispatcher; schema `fcm_device_tokens`; `send()` via FCM API v1 |
| `application/libraries/Mobile_device_schema.php` | Schema `mobile_device_tokens` untuk Android APK (WF-04) |
| `application/libraries/Parent_notification_service.php` | Multi-channel dispatch (in-app + WA + FCM) khusus PPDB |
| `application/libraries/Messenger_service.php` | In-app DM logic; enkripsi at-rest; tidak ada notifikasi keluar |
| `application/controllers/Api_v1_messenger.php` | REST API untuk Messenger; dual-auth (Bearer + session) |
| `application/models/Orangtua_model.php` | Schema `parent_siswa`; lookup nomor WA dari `master_siswa` |
