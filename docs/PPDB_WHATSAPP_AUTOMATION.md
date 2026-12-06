# NOS PPDB WhatsApp Automation & Autoblast

**Terakhir diperbarui:** 2026-12-06  
**Status:** Implemented & Verified (`nos_t_demo`, `nos_staging`)

---

## 1. Arsitektur & Penggunaan Ulang Komponen NOS

Fitur ini **tidak membangun gateway WhatsApp terpisah**, melainkan menggunakan kembali dan memperluas infrastruktur WhatsApp yang sudah ada di NOS:
- `application/libraries/WhatsappGateway.php` & tabel `wa_config`: diperluas dengan adapter resmi **Meta WhatsApp Business Platform (`meta_cloud_api`)**, mode **Sandbox/Mock (`sandbox`)** untuk uji coba/CI tanpa pengiriman nyata, ekstraksi `provider_message_id`, serta `testConnection()`.
- `application/libraries/Ppdb_whatsapp_service.php`: layanan domain PPDB untuk template engine, resolusi nomor orang tua/wali, penjaga privasi (blokir NIK/KK), consent & opt-out, trigger otomatis berbasis event tersimpan, bulk blast composer (preview + konfirmasi + idempotensi), antrean dengan rate limiting + exponential backoff + dead-letter, dan verifikasi webhook HMAC-SHA256.
- `application/controllers/Api_v1_ppdb_wa.php`: REST API terotorisasi melalui `Ppdb_authorization` (RBAC dinamis panitia PPDB).
- `scripts/process_ppdb_wa_queue.php`: background worker CLI siap cron untuk memproses antrean per tenant.
- `frontend/src/features/kesiswaan/PpdbWhatsappCenter.tsx`: terintegrasi ke `/app/kesiswaan?tab=ppdb-whatsapp`.

---

## 2. Perubahan Database (Aditif & Non-Destruktif)

Migrasi per tenant melalui `scripts/migrate_ppdb_whatsapp.php`:

```bash
php scripts/migrate_ppdb_whatsapp.php --db=nos_t_demo          # dry-run
php scripts/migrate_ppdb_whatsapp.php --db=nos_t_demo --apply  # apply
```

- **Tabel baru:**
  - `ppdb_wa_templates`: menyimpan template otomatis (12 event default di-seed via `INSERT IGNORE`) dan template blast manual.
  - `ppdb_wa_campaigns`: mencatat kampanye bulk blast beserta `filters_json`, jumlah penerima, `confirmed_at`, dan `idempotency_key` unik.
  - `ppdb_wa_messages`: antrean & log monitoring pengiriman (`queued`, `processing`, `sent`, `delivered`, `read`, `failed`, `dead_letter`, `skipped_opt_out`), `provider_message_id`, `attempts`, `max_attempts`, `next_retry_at`, dan `idempotency_key` unik.
- **Kolom aditif:**
  - `wa_config`: `phone_number_id`, `webhook_verify_token`, `webhook_secret`, `rate_limit_per_minute`, serta penambahan `meta_cloud_api` & `sandbox` pada enum `provider`/`mode`.
  - `ppdb_peserta`: `wa_consent`, `wa_consent_at`, `wa_opt_out`, `wa_opt_out_at`, `wa_opt_out_reason`.
  - `ppdb_gelombang`: `jadwal_seleksi`, `batas_daftar_ulang`.

---

## 3. 12 Trigger Event Status Otomatis

| Event Key | Keterangan | Titik Trigger Persisted |
|---|---|---|
| `registration_success` | Pendaftaran berhasil | `Public_service::ppdbRegister()` |
| `doc_incomplete` | Dokumen belum lengkap | `Ppdb_governance_service::verifyDocument()` |
| `doc_verifying` | Dokumen sedang diverifikasi | `Public_service::ppdbUploadDocument()`, `verifyDocument()` |
| `doc_revision_needed` | Dokumen perlu diperbaiki | `Ppdb_governance_service::verifyDocument()` |
| `doc_complete` | Dokumen dinyatakan lengkap | `Ppdb_governance_service::verifyDocument()` |
| `selection_schedule_available` | Jadwal seleksi tersedia | `POST /api/v1/ppdb/wa/trigger/event` |
| `selection_result_announced` | Hasil seleksi diumumkan | `Api_v1_ppdb::decideSelection()` |
| `accepted` | Dinyatakan diterima | `Api_v1_ppdb::decideSelection()` (`lulus`) |
| `rejected` | Dinyatakan tidak diterima | `Api_v1_ppdb::decideSelection()` (`tidak_lulus`) |
| `awaiting_reregistration` | Menunggu daftar ulang | `Api_v1_ppdb::decideSelection()` (`lulus`) |
| `reregistration_deadline_reminder` | Pengingat batas akhir daftar ulang | `POST /api/v1/ppdb/wa/trigger/event` |
| `reregistration_completed` | Daftar ulang selesai | `Ppdb_governance_service::verifyDaftarUlang()` (`selesai`) |

---

## 4. Variabel Template & Perlindungan Privasi

Variabel yang didukung: `{{nama_siswa}}`, `{{nama_orang_tua}}`, `{{nomor_pendaftaran}}`, `{{nama_sekolah}}`, `{{status_pendaftaran}}`, `{{gelombang}}`, `{{jadwal_seleksi}}`, `{{batas_daftar_ulang}}`, `{{link_informasi}}`.
- Variabel kosong otomatis diisi fallback aman.
- Template yang menyertakan `{{nik}}`, `{{no_kk}}`, `{{pin}}`, atau dokumen sensitif **ditolak** (`422 PII_BLOCKED`), dan deretan 16 digit NIK/KK disensor otomatis sebelum pengiriman.
- Nomor tujuan memprioritaskan nomor **orang tua/wali** (`nohp_ayah` → `nohp_ibu` → `nohp_wali` → fallback `no_hp`).
- Penerima yang melakukan **opt-out** atau tanpa **consent** tidak pernah dikirim pesan (`skipped_opt_out`).

---

## 5. Endpoint API, Permission & Cron Worker

- **Permission (`Ppdb_rbac_schema::CATALOG`):** `ppdb.wa.view`, `ppdb.wa.manage`, `ppdb.wa.blast` (tetap kompatibel dengan `ppdb.committee.manage` / `ppdb.config.manage`).
- **Endpoint Operator:**
  - `GET /api/v1/ppdb/wa/overview`
  - `POST /api/v1/ppdb/wa/config/save` & `POST /api/v1/ppdb/wa/connection/test`
  - `POST /api/v1/ppdb/wa/templates/save`, `/toggle`, `/preview`
  - `POST /api/v1/ppdb/wa/blast/preview` & `/execute`
  - `POST /api/v1/ppdb/wa/trigger/event`
  - `GET /api/v1/ppdb/wa/messages`, `POST /api/v1/ppdb/wa/messages/retry`, `POST /api/v1/ppdb/wa/queue/process`
  - `POST /api/v1/ppdb/wa/opt-out`
- **Endpoint Publik Terautentikasi:**
  - `POST /api/v1/public/ppdb/wa/opt-out` (sesi portal PPDB `ppdb_public_auth`)
  - `GET/POST /api/v1/public/ppdb/wa/webhook` (verifikasi `hub.verify_token` & signature `X-Hub-Signature-256` HMAC-SHA256)
- **Contoh Cron Worker (per menit):**
  ```cron
  * * * * * php /var/www/nos/scripts/process_ppdb_wa_queue.php --db=nos_t_demo --limit=20 >> /var/www/nos/storage/logs/ppdb_wa_worker.log 2>&1
  ```
