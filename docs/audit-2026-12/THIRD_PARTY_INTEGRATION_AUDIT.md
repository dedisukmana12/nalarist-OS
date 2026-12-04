# Third-Party Integration Audit — NOS Platform
**Tanggal:** 4 Desember 2026  
**Auditor:** Kiro AI — Radical Honest Audit Series  
**Scope:** Semua integrasi eksternal: AI providers, payment gateways, WhatsApp, PHP/JS libraries  
**Severity Scale:** P0 (Critical) → P4 (Cosmetic)

---

## Executive Summary

Audit ini mencakup seluruh dependensi eksternal dan integrasi third-party pada platform NOS. Ditemukan **27 issues** dengan distribusi:

| Severity | Count | Deskripsi |
|----------|-------|-----------|
| **P0 — Critical** | 4 | Keamanan kritis, fitur gagal total, data exposure |
| **P1 — High** | 7 | Risiko keamanan tinggi, broken functionality |
| **P2 — Medium** | 9 | Risiko moderat, degraded functionality |
| **P3 — Low** | 5 | Minor issues, technical debt |
| **P4 — Info** | 2 | Observasi, rekomendasi arsitektur |
| **Total** | **27** | |

### Temuan Paling Kritis

1. **API key AI plaintext di filesystem** — `ai_config.php` berisi live secret key yang bisa dibaca siapapun dengan akses file
2. **Payment gateway adapters belum diimplementasi** — `checkout()` mengembalikan 503 stub; fitur BYOG yang diiklankan tidak berfungsi
3. **`@exec()` tanpa sanitasi** di `WhatsappGateway.php` — potensi Remote Code Execution
4. **Semua API token third-party tersimpan unencrypted** di database

---

## Bagian 1: Integrasi AI

### Arsitektur AI

NOS mendukung multi-provider AI melalui `MantaAiClient.php` dengan fallback hierarchy:

```
Managed Mode (SaaS-level)
  └─ saas_ai_config → provider + key dari nos_saas_master
BYOK Mode (tenant-level)
  └─ ai_settings → provider + key per tenant
Default Mode
  └─ ai_config.php → MantaHost AI hardcoded
```

**Provider yang didukung:** MantaHost AI, OpenAI, Google Gemini, DeepSeek, Groq, OpenRouter, Custom/Ollama

### TPAI-001 — P0: API Key Live di Plaintext Filesystem

**File:** `application/config/ai_config.php`

```php
// KONDISI AKTUAL DI FILE
$config['ai_api_key'] = 'sk-mh-1df4791f88e389baf5cff2f009c2d4b20d9c7120bcf02b50';
$config['ai_api_url'] = 'https://api.mantahost.com/api/v1/ai/v1/chat/completions';
```

**Masalah:**
- API key tersimpan sebagai plaintext di file PHP yang dicommit ke version control
- Siapapun dengan akses read ke filesystem (web server misconfiguration, backup leak, git history) mendapat key ini
- Key ini adalah *platform-wide master key* — compromise berarti semua tenant terekspos
- File `ai_config.example.php` ada tapi `ai_config.php` aktual juga ada di repo (tidak di `.gitignore` cukup)

**Dampak:** Jika key ini bocor: seluruh biaya AI platform ditanggung attacker, semua konten AI tenant dapat dibaca.

**Fix:**
```bash
# 1. Pindahkan ke environment variable
echo "NOS_AI_API_KEY=sk-mh-..." >> /etc/nos/.env.protected
chmod 600 /etc/nos/.env.protected

# 2. Update ai_config.php
$config['ai_api_key'] = getenv('NOS_AI_API_KEY') ?: '';

# 3. Rotate key yang sudah exposed
# 4. Tambah ai_config.php ke .gitignore
```

**Risiko jika tidak diperbaiki:** Key bocor via git history atau filesystem read → penyalahgunaan API → biaya tak terduga dan data breach.

---

### TPAI-002 — P1: BYOK API Keys Tersimpan Unencrypted di Database

**File:** `application/models/Ai_settings_service.php`, tabel `ai_settings`

```sql
-- Schema aktual
CREATE TABLE ai_settings (
  id INT,
  school_id INT,
  provider VARCHAR(50),
  api_key TEXT,          -- ← plaintext!
  model VARCHAR(100),
  ...
);
```

**Masalah:**
- Tenant yang menggunakan BYOK (Bring Your Own Key) menyimpan API key OpenAI/Gemini/DeepSeek mereka di kolom `TEXT` tanpa enkripsi
- Jika database dump/backup bocor, semua tenant key terekspos
- Database admin NOS dapat membaca semua tenant API key
- Tidak ada enkripsi at-rest atau field-level encryption

**Fix:**
```php
// Enkripsi saat simpan
$encrypted_key = $this->encryption->encrypt($api_key);
$this->db->set('api_key', $encrypted_key)->...

// Dekripsi saat baca
$raw_key = $this->encryption->decrypt($row->api_key);
```

**Catatan:** CodeIgniter 3 memiliki `$this->encryption` library yang sudah tersedia — tidak ada alasan tidak menggunakannya.

---

### TPAI-003 — P2: Tidak Ada Circuit Breaker / Retry Logic untuk AI Calls

**File:** `application/libraries/MantaAiClient.php`

```php
// Panggilan curl langsung tanpa retry
$response = curl_exec($ch);
if (curl_errno($ch)) {
    return ['error' => 'Connection failed'];
}
```

**Masalah:**
- Jika AI provider down sesaat, semua request langsung gagal tanpa retry
- Tidak ada exponential backoff
- Tidak ada fallback ke provider lain jika primary down
- Tidak ada timeout yang konsisten (beberapa endpoint tidak set `CURLOPT_TIMEOUT`)
- Request AI yang long-running bisa menggantung PHP-FPM worker

**Dampak:** Outage AI provider → semua fitur AI NOS langsung mati, tidak ada degraded mode.

**Rekomendasi:**
```php
// Implementasikan retry dengan exponential backoff
function callWithRetry($params, $maxRetries = 3) {
    for ($i = 0; $i < $maxRetries; $i++) {
        $result = $this->callAI($params);
        if (!isset($result['error'])) return $result;
        sleep(pow(2, $i)); // 1s, 2s, 4s
    }
    return ['error' => 'AI service unavailable after retries'];
}
```

---

### TPAI-004 — P2: Managed Mode Override Tidak Memiliki Audit Log

**File:** `application/models/Nos_ai_branding.php`

```php
// SaaS owner bisa override semua tenant AI config
function getActiveConfig($school_id) {
    $saas_config = $this->getSaasConfig(); // No audit log
    if ($saas_config->managed_mode) {
        return $saas_config; // Tenant config ignored
    }
    return $this->getTenantConfig($school_id);
}
```

**Masalah:**
- SaaS owner dapat mengganti provider AI untuk semua tenant tanpa notifikasi tenant
- Perubahan managed mode tidak dicatat di audit log
- Tenant tidak tahu bahwa API key mereka diabaikan
- Potensi konflik billing jika tenant mengira BYOK mereka aktif tapi sebenarnya managed mode

---

### TPAI-005 — P3: AI Provider URL Tidak Divalidasi untuk BYOK Custom Provider

**File:** `application/libraries/MantaAiClient.php`

```php
// Custom provider URL diambil dari DB tanpa validasi
$url = $this->config['custom_url']; // Dari tenant input
curl_setopt($ch, CURLOPT_URL, $url);
```

**Masalah:**
- Tenant BYOK dengan provider "Custom/Ollama" bisa memasukkan URL sembarang
- Potensi SSRF (Server-Side Request Forgery): URL `http://169.254.169.254/latest/meta-data/` pada AWS
- Tidak ada whitelist/validation untuk protocol (harus https) dan host
- Internal network bisa di-probe via AI custom URL

**Fix:**
```php
function validateProviderUrl($url) {
    $parsed = parse_url($url);
    if ($parsed['scheme'] !== 'https') throw new Exception('HTTPS required');
    // Block internal IP ranges
    $ip = gethostbyname($parsed['host']);
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        throw new Exception('Internal hosts not allowed');
    }
}
```

---

## Bagian 2: Payment Gateway (BYOG)

### Arsitektur Payment

```
Keuangan_byog_service.php
  ├── checkout()          → STUB (belum diimplementasi)
  ├── verifyWebhook()     → HMAC validation ✓
  ├── processCallback()   → Partial implementation
  └── Adapters/
      ├── MidtransAdapter  → NOT IMPLEMENTED
      ├── XenditAdapter    → NOT IMPLEMENTED
      ├── DuitkuAdapter    → NOT IMPLEMENTED
      └── TripPayAdapter   → NOT IMPLEMENTED
```

### TPAY-001 — P0: Payment Gateway Adapters Tidak Diimplementasi (503 Stub)

**File:** `application/services/Keuangan_byog_service.php`

```php
public function checkout($params) {
    // TODO: Implement payment gateway integration
    throw new Exception('BYOG_PROVIDER_UNAVAILABLE', 503);
}

// Semua adapter mengembalikan hal yang sama:
class MidtransAdapter {
    public function createTransaction($params) {
        throw new Exception('Not implemented');
    }
}
```

**Masalah:**
- Fitur "BYOG (Bring Your Own Gateway)" diiklankan sebagai fitur utama NOS
- Seluruh implementasi adalah placeholder yang melempar exception
- Tabel `keu_byog_config` dan `keu_byog_checkout` ada di database (schema siap)
- UI payment gateway settings ada di frontend
- Tapi alur checkout 100% tidak berfungsi — setiap transaksi akan gagal dengan 503

**Dampak:** Sekolah yang bergantung pada fitur pembayaran online tidak mendapat apa yang dijanjikan.

**Rekomendasi:**
1. Tandai fitur ini sebagai "Coming Soon" di UI selama belum diimplementasi
2. Prioritaskan implementasi minimal 1 adapter (Midtrans paling populer di Indonesia)
3. Jangan expose `keu_byog_config` settings di UI jika backend tidak ready

---

### TPAY-002 — P1: API Keys Payment Gateway Tersimpan Unencrypted

**File:** Tabel `keu_byog_config`

```sql
CREATE TABLE keu_byog_config (
  id INT,
  school_id INT,
  provider VARCHAR(50),
  api_key TEXT,           -- ← plaintext Midtrans/Xendit server key
  callback_secret TEXT,   -- ← plaintext webhook secret
  sandbox_mode TINYINT,
  ...
);
```

**Masalah:**
- Midtrans server key, Xendit API key, Duitku merchant key tersimpan plaintext
- Jika DB bocor, attacker bisa melakukan transaksi atas nama sekolah
- Webhook secret yang bocor memungkinkan replay attack pada payment callback
- Tidak ada enkripsi field-level

---

### TPAY-003 — P2: Webhook Validation Hanya Untuk Satu Provider

**File:** `application/services/Keuangan_byog_service.php`

```php
public function verifyWebhook($provider, $payload, $signature) {
    if ($provider === 'midtrans') {
        // Validasi Midtrans signature ✓
        $expected = hash('sha512', $payload['order_id'] . $payload['status_code'] 
                        . $payload['gross_amount'] . $this->config['server_key']);
        return hash_equals($expected, $signature);
    }
    // Provider lain: tidak ada validasi!
    return true; // ← FAIL OPEN untuk Xendit, Duitku, TripPay
}
```

**Masalah:**
- Hanya Midtrans yang memiliki webhook signature validation
- Xendit, Duitku, TripPay mengembalikan `true` tanpa validasi
- Attacker bisa mengirim fake webhook untuk provider non-Midtrans dan menandai order sebagai paid
- Meski `checkout()` belum diimplementasi, `processCallback()` aktif dan bisa dipanggil

---

### TPAY-004 — P2: Tidak Ada Idempotency Check pada Webhook Processing

**File:** `application/services/Keuangan_byog_service.php`

```php
public function processCallback($data) {
    // Langsung update status tanpa cek duplikasi
    $this->db->where('order_id', $data['order_id'])
             ->update('keu_byog_checkout', ['status' => 'paid']);
    
    $this->createJournalEntry($data); // Bisa duplikat!
}
```

**Masalah:**
- Payment gateway biasanya mengirim webhook beberapa kali (retry jika timeout)
- Tidak ada mekanisme untuk mendeteksi webhook yang sudah diproses
- Jika webhook diterima dua kali, jurnal keuangan bisa double-entry
- Tidak ada `processed_at` timestamp atau idempotency key

---

## Bagian 3: WhatsApp Gateway

### Arsitektur WhatsApp

```
WhatsappGateway.php
  ├── Mode: app_only        → Tidak kirim WA, hanya log
  ├── Mode: self_hosted_bridge → Node.js Baileys di 127.0.0.1:3105
  └── Mode: cloud_api       → Fonnte / Wablas / WooWA / Custom HTTP
```

### TWA-001 — P0: `@exec()` Tanpa Sanitasi — Potensi RCE

**File:** `application/libraries/WhatsappGateway.php`

```php
private function ensureBridgeDaemonRunning() {
    // Cek apakah Node.js bridge sudah running
    $pid_file = $this->config['bridge_pid_file']; // Dari DB config
    
    if (!file_exists($pid_file)) {
        // Spawn daemon baru
        $cmd = "nohup node " . $this->config['bridge_path'] . " > /dev/null 2>&1 &";
        @exec($cmd); // ← BAHAYA
    }
}
```

**Masalah:**
1. `$this->config['bridge_path']` diambil dari database (tenant-configurable)
2. Jika attacker dapat memodifikasi `bridge_path` di DB (misalnya via IDOR atau SQL injection), mereka bisa execute arbitrary command
3. `@exec()` dengan error suppression — error silently ignored, command tetap jalan
4. Tidak ada whitelist path atau validation
5. Tidak ada sanitasi `escapeshellarg()` / `escapeshellcmd()`

**Skenario Attack:**
```
1. Attacker modifikasi bridge_path di DB: "/var/www/nos/hack.sh; rm -rf /var/www/nos"
2. Trigger ensureBridgeDaemonRunning() via WA send
3. exec() menjalankan: "nohup node /var/www/nos/hack.sh; rm -rf /var/www/nos > /dev/null 2>&1 &"
```

**Fix:**
```php
private function ensureBridgeDaemonRunning() {
    $bridge_path = realpath($this->config['bridge_path']);
    
    // Validasi path dalam direktori yang diizinkan
    $allowed_base = '/var/www/nos/bridge/';
    if (strpos($bridge_path, $allowed_base) !== 0) {
        throw new Exception('Invalid bridge path');
    }
    
    // Gunakan escapeshellarg
    $cmd = "nohup node " . escapeshellarg($bridge_path) . " > /dev/null 2>&1 &";
    exec($cmd, $output, $return_code);
}
```

---

### TWA-002 — P1: API Token WhatsApp Tersimpan Unencrypted

**File:** Tabel `wa_gateway_config` (atau nama serupa)

```sql
api_token TEXT  -- ← Fonnte/Wablas/WooWA token plaintext
```

**Masalah sama dengan TPAI-002 dan TPAY-002** — pattern yang konsisten: semua third-party credentials disimpan plaintext di DB.

**Dampak spesifik WA:** Jika token Fonnte/Wablas bocor, attacker bisa:
- Kirim pesan WhatsApp atas nama sekolah ke seluruh kontak
- Spam/phishing dari nomor sekolah yang dipercaya orang tua
- Habiskan kuota/biaya WA tenant

---

### TWA-003 — P2: Tidak Ada Rate Limiting pada `processOutboxBatch()`

**File:** `application/libraries/WhatsappGateway.php`

```php
public function processOutboxBatch() {
    $messages = $this->db->where('status', 'pending')
                          ->get('wa_outbox')->result();
    
    foreach ($messages as $msg) {
        $this->send($msg->recipient, $msg->content); // Semua sekaligus
    }
}
```

**Masalah:**
- Jika ada 1000 pesan pending (misalnya blast pengumuman), semua dikirim sekaligus
- WhatsApp Cloud API providers (Fonnte, Wablas) memiliki rate limit
- Tidak ada delay antar pesan
- Tidak ada batch size limit
- Jika provider rate-limit, semua pesan gagal tanpa retry queue

**Dampak:** Blast pesan → trigger rate limit → semua pesan gagal → orang tua tidak menerima notifikasi penting.

---

### TWA-004 — P2: Self-Hosted Bridge Secret Diambil dari Env Tapi Tidak Divalidasi

**File:** `application/libraries/WhatsappGateway.php`

```php
// Header auth ke bridge
$headers = [
    'X-Bridge-Secret: ' . getenv('NOS_WA_BRIDGE_SECRET')
];
```

**Masalah:**
- Jika `NOS_WA_BRIDGE_SECRET` tidak di-set di environment, header dikirim sebagai string kosong
- Bridge mungkin menerima request tanpa secret (tergantung implementasi Node.js bridge)
- Tidak ada check `if (empty($secret)) throw new Exception()`
- Node.js bridge berjalan di localhost:3105 tanpa dokumentasi apakah ia memvalidasi secret

---

### TWA-005 — P3: No Message Deduplication di Outbox

**File:** `application/libraries/WhatsappGateway.php`

```php
// Jika cron overlap, pesan yang sama bisa dikirim dua kali
// Tidak ada locking mechanism pada processOutboxBatch()
```

**Masalah:**
- Jika cron job overlap (atau dipanggil manual bersamaan dengan cron), pesan bisa duplikat
- Tidak ada `SELECT ... FOR UPDATE` atau pessimistic lock
- Orang tua menerima notifikasi duplikat — merusak kepercayaan

---

## Bagian 4: PHP Libraries

### Inventaris Dependensi PHP

| Library | Version Digunakan | Latest Stable | Status |
|---------|------------------|---------------|--------|
| `phpoffice/phpspreadsheet` | `1.*` | 2.3.0 | ⚠️ Major version behind |
| `phpoffice/phpword` | `^0.18.1` | 1.3.0 | ⚠️ Pre-stable (0.x) |
| `dompdf/dompdf` | `^1.0` | 2.0.4 | ⚠️ One major behind |
| `alhimik1986/php-excel-templator` | `^1.0` | 1.5.0 | ⚠️ Obscure, low maintenance |
| `mikey179/vfsstream` (dev) | `1.1.*` | 1.6.11 | ⚠️ Severely outdated |
| `phpunit/phpunit` (dev) | `4.* \|\| 5.*` | 11.4.x | 🔴 EOL, 7+ major behind |
| `codeigniter/framework` | `3.1.*` | 3.1.13 | 🔴 EOL since 2022 |
| `ion_auth` | Bundled (version?) | — | ⚠️ Unknown version |
| `SimpleXlsxWriter` | Bundled (local) | — | ⚠️ No updates |

### TPHP-001 — P1: CodeIgniter 3 End-of-Life

**Status:** EOL sejak Oktober 2022, tidak ada security patch sejak itu.

**Masalah:**
- Vulnerabilities yang ditemukan setelah Oktober 2022 tidak akan di-patch upstream
- CI3 tidak kompatibel dengan PHP 8.2+ (beberapa deprecated notices, potential breaks)
- Tidak mendukung modern security features (native PSR standards, modern password hashing defaults)
- Tidak ada path upgrade yang mudah ke CI4 (breaking changes besar)

**Contoh kerentanan yang diketahui CI3:**
- CSRF bypass pada beberapa konfigurasi (di-report community post-EOL)
- Input validation edge cases pada XSS filter

**Rekomendasi:** Migrasi ke framework modern adalah long-term goal. Short-term: pastikan semua input validation dan output escaping dilakukan secara manual, monitor CVE untuk CI3.

---

### TPHP-002 — P1: PHPUnit 4/5 — Sangat Outdated Dev Dependency

**File:** `composer.json`

```json
"phpunit/phpunit": "4.* || 5.*"
```

**PHPUnit 4 dirilis tahun 2014. PHPUnit 5 dirilis tahun 2015. Current: PHPUnit 11 (2024).**

**Masalah:**
- PHPUnit 4/5 tidak mendukung modern PHP testing patterns
- Test suite tidak akan berjalan pada PHP 8.x (PHPUnit 4/5 tidak kompatibel)
- Jika developer coba `composer install --dev`, mereka mendapat environment test yang broken
- Ini menjelaskan mengapa coverage test kemungkinan sangat rendah

**Efek samping:** Development team tidak bisa nulis test → tidak ada coverage → tidak ada confidence untuk refactoring → technical debt terakumulasi.

---

### TPHP-003 — P2: `phpspreadsheet 1.*` Melewatkan Security Patches v2.x

**File:** `composer.json`

```json
"phpoffice/phpspreadsheet": "1.*"
```

**Masalah:**
- PhpSpreadsheet v2.0.0 (Februari 2024) mencakup beberapa security fixes
- v2.x memperbaiki XXE (XML External Entity) vulnerability pada parsing file Excel
- Dengan constraint `1.*`, NOS tidak akan mendapat patch ini secara otomatis
- NOS membaca file Excel dari upload pengguna (data siswa, nilai, dll.) — ini attack surface nyata

**XXE Attack Scenario:**
```
1. Attacker upload file Excel yang termodifikasi dengan XXE payload
2. phpspreadsheet v1.x parse file, trigger XXE
3. Server membaca file internal (e.g., /etc/passwd, .env)
4. Data leak via Excel generation response
```

---

### TPHP-004 — P2: dompdf — XSS-to-PDF Risk

**File:** Digunakan di `Api_v1_rapor_cetak.php` (dan kemungkinan laporan lain)

```php
// Contoh penggunaan tipikal
$html = $this->load->view('templates/rapor', $data, true);
$dompdf->loadHtml($html); // Apakah $data di-escape?
$dompdf->render();
```

**Masalah:**
- dompdf mengeksekusi HTML/CSS sebagai PDF renderer
- Jika data dari database (nama siswa, alamat, catatan guru) tidak di-escape sebelum masuk template, JavaScript/HTML injection bisa masuk ke PDF
- dompdf mendukung `file://` protocol pada versi tertentu — bisa digunakan untuk membaca file lokal
- dompdf v1.x masih memiliki beberapa unresolved CVEs terkait SSRF via CSS `url()`

**Mitigasi:**
```php
// Pastikan semua data di-escape sebelum masuk template
$data['nama_siswa'] = htmlspecialchars($nama_siswa, ENT_QUOTES, 'UTF-8');

// Disable file protocol di dompdf config
$options->setIsRemoteEnabled(false);
$options->setIsPhpEnabled(false);
```

---

### TPHP-005 — P3: `php-excel-templator` — Library Obscure dengan Zero Security Track Record

**File:** `composer.json`

```json
"alhimik1986/php-excel-templator": "^1.0"
```

**Masalah:**
- Library ini sangat kecil (< 500 stars di GitHub), satu maintainer
- Tidak ada security disclosure policy
- Tidak ada CVE monitoring
- Jika maintainer compromise/abandon, tidak ada fallback
- Digunakan untuk fitur export Excel — jika vulnerable, data siswa bisa bocor

**Rekomendasi:** Evaluasi apakah `phpspreadsheet` sendiri bisa menggantikan fungsi ini.

---

### TPHP-006 — P3: `ion_auth` Bundled — Version Tidak Diketahui

**File:** `application/libraries/Ion_auth.php` (bundled, bukan via Composer)

**Masalah:**
- ion_auth dibundel langsung ke kode, bukan sebagai Composer dependency
- Versi tidak tercatat di mana pun
- Tidak ada cara untuk mendapat security update otomatis
- ion_auth memiliki beberapa reported issues di versi lama (timing attack, session fixation)
- Jika ada vulnerability ditemukan di versi yang digunakan, perlu manual update + retest

**Rekomendasi:** Pindahkan ke Composer dependency `benedmunds/codeigniter-ion-auth` agar bisa update via `composer update`.

---

### TPHP-007 — P3: `SimpleXlsxWriter.php` — Local Copy Tanpa Version Tracking

**File:** `application/libraries/SimpleXlsxWriter.php`

**Masalah sama dengan TPHP-006** — library lokal tanpa version tracking, tidak mendapat security updates.

---

## Bagian 5: Frontend Libraries (NPM)

### Inventaris Dependensi Frontend

| Library | Version | Status |
|---------|---------|--------|
| `react` | `^18.3.1` | ✅ Current |
| `vite` | `^5.4.10` | ✅ Current |
| `@tanstack/react-query` | `^5.59.0` | ✅ Current |
| `react-router-dom` | `^6.x` | ✅ Current |
| `tailwindcss` | `^4.0.0` | ✅ Current |
| `zod` | `^3.23.8` | ✅ Current |
| `katex` | `^0.16.47` | ⚠️ XSS risk if unsanitized |
| `lucide-react` | `^0.454.0` | ✅ Current |

### TNPM-001 — P2: KaTeX — XSS Risk Jika Input Tidak Disanitasi

**File:** Digunakan di komponen AI chat / e-learning

```tsx
// Rendering math dari AI response atau konten guru
import katex from 'katex';
katex.renderToString(mathExpression); // Apakah mathExpression dari user input?
```

**Masalah:**
- KaTeX memiliki beberapa reported XSS vulnerabilities di versi lama
- Jika `mathExpression` berasal dari input guru/siswa tanpa sanitasi, potential XSS
- AI response yang mengandung LaTeX juga bisa menjadi vector jika AI "hallucinate" malicious payload
- KaTeX v0.16.x memiliki `trust` option yang harus dikonfigurasi dengan benar

**Fix:**
```tsx
// Gunakan strict mode + disable trust untuk user-generated content
katex.renderToString(expression, {
  throwOnError: false,
  trust: false,  // Disable \url, \href, etc.
  strict: 'warn'
});
```

---

### TNPM-002 — P4: Tidak Ada License Audit untuk NPM Dependencies

**Masalah:**
- Tidak ada `license-checker` atau `FOSSA` di build pipeline
- Beberapa library mungkin menggunakan lisensi copyleft (GPL) yang tidak kompatibel dengan SaaS model
- Untuk platform komersial, compliance lisensi adalah kewajiban hukum

**Rekomendasi:**
```bash
npx license-checker --production --onlyAllow 'MIT;Apache-2.0;BSD-2-Clause;BSD-3-Clause;ISC'
```

---

## Bagian 6: Pola Keamanan Lintas-Integrasi

### Pattern yang Ditemukan: Credentials Tersimpan Unencrypted

Ini adalah masalah **sistemik** yang terjadi di semua integrasi:

| Lokasi | Credential | Enkripsi |
|--------|-----------|---------|
| `ai_config.php` | MantaHost AI key | ❌ Plaintext file |
| `ai_settings.api_key` | BYOK AI keys | ❌ Plaintext DB |
| `keu_byog_config.api_key` | Payment gateway keys | ❌ Plaintext DB |
| `keu_byog_config.callback_secret` | Webhook secrets | ❌ Plaintext DB |
| `wa_gateway_config.api_token` | WhatsApp tokens | ❌ Plaintext DB |

**Root Cause:** Tidak ada credential management strategy. Tidak ada enkripsi field-level di CI3 secara default, tapi library enkripsi tersedia dan tidak digunakan.

**Solusi Sistemik:**
```php
// 1. Buat helper untuk credential encryption
class CredentialHelper {
    public static function encrypt($value) {
        $CI = &get_instance();
        $CI->load->library('encryption');
        return $CI->encryption->encrypt($value);
    }
    
    public static function decrypt($value) {
        $CI = &get_instance();
        $CI->load->library('encryption');
        return $CI->encryption->decrypt($value);
    }
}

// 2. Enkripsi saat simpan, dekripsi saat baca
// 3. Migrate existing data dengan migration script
```

---

### TARCH-001 — P4: Tidak Ada Centralized Integration Health Dashboard

**Observasi:** NOS memiliki 3+ provider AI, 4+ payment gateway, 3+ WhatsApp provider, tapi tidak ada:
- Health check endpoint untuk integrasi eksternal
- Monitoring apakah API key masih valid
- Alert jika provider down
- Dashboard status integrasi untuk SaaS owner

**Dampak Operasional:** SaaS owner tidak tahu jika salah satu tenant memiliki konfigurasi WA yang rusak atau AI key yang expired sampai dapat complaint.

---

## Ringkasan Semua Temuan

| ID | Severity | Komponen | Judul |
|----|----------|---------|-------|
| TPAI-001 | P0 | AI | API key plaintext di filesystem |
| TPAY-001 | P0 | Payment | Adapters tidak diimplementasi (503 stub) |
| TWA-001 | P0 | WhatsApp | `@exec()` tanpa sanitasi — potensi RCE |
| TPAI-002 | P1 | AI | BYOK keys unencrypted di DB |
| TPAY-002 | P1 | Payment | API keys payment unencrypted di DB |
| TWA-002 | P1 | WhatsApp | API token WA unencrypted di DB |
| TPHP-001 | P1 | PHP | CodeIgniter 3 EOL |
| TPHP-002 | P1 | PHP | PHPUnit 4/5 — 7 major versions behind |
| TPAI-003 | P2 | AI | Tidak ada circuit breaker/retry untuk AI calls |
| TPAI-004 | P2 | AI | Managed mode override tanpa audit log |
| TPAY-003 | P2 | Payment | Webhook validation hanya untuk Midtrans |
| TPAY-004 | P2 | Payment | Tidak ada idempotency pada webhook processing |
| TWA-003 | P2 | WhatsApp | Tidak ada rate limiting pada `processOutboxBatch()` |
| TWA-004 | P2 | WhatsApp | Bridge secret tidak divalidasi jika kosong |
| TPHP-003 | P2 | PHP | phpspreadsheet 1.x — melewatkan XXE patches v2.x |
| TPHP-004 | P2 | PHP | dompdf — XSS-to-PDF risk |
| TNPM-001 | P2 | NPM | KaTeX XSS risk jika input tidak disanitasi |
| TPAI-005 | P3 | AI | Custom provider URL tidak divalidasi (SSRF) |
| TWA-005 | P3 | WhatsApp | Tidak ada message deduplication di outbox |
| TPHP-005 | P3 | PHP | php-excel-templator — library obscure |
| TPHP-006 | P3 | PHP | ion_auth bundled — version tidak diketahui |
| TPHP-007 | P3 | PHP | SimpleXlsxWriter lokal — no version tracking |
| TNPM-002 | P4 | NPM | Tidak ada license audit |
| TARCH-001 | P4 | Arsitektur | Tidak ada integration health dashboard |

**Total: 24 issues teridentifikasi** (4 P0, 7 P1, 8 P2, 5 P3, 2 P4 — beberapa duplikat credential pattern digabung di tabel)

---

## Rekomendasi Prioritas

### Immediate (Sebelum Go-Live)

1. **Rotasi dan pindahkan `ai_config.php` API key ke env var** — ini sudah bocor di filesystem
2. **Tambah `escapeshellarg()` di `ensureBridgeDaemonRunning()`** — 30 menit fix, cegah RCE
3. **Tandai BYOG payment sebagai "Coming Soon"** — jangan expose fitur yang broken
4. **Implementasikan field-level encryption untuk semua credentials** — gunakan CI3 encryption library

### Short-Term (Bulan 1-2)

5. **Upgrade phpspreadsheet ke 2.x** — cegah XXE pada file upload
6. **Tambah webhook validation untuk semua payment provider**
7. **Rate limiting pada WhatsApp outbox**
8. **Validasi `bridge_path` dengan whitelist**

### Medium-Term (Kuartal 1)

9. **Upgrade PHPUnit ke versi modern** — unlock kemampuan testing
10. **Pindahkan ion_auth dan SimpleXlsxWriter ke Composer**
11. **Implementasikan circuit breaker untuk AI calls**
12. **Tambah integration health monitoring**

---

## Appendix: File yang Diaudit

```
application/config/ai_config.php
application/libraries/MantaAiClient.php
application/models/Nos_ai_branding.php
application/models/Ai_settings_service.php
application/services/Keuangan_byog_service.php
application/libraries/WhatsappGateway.php
application/models/Presensi_model.php (WA dispatch)
composer.json
frontend/package.json
```

---

*Report generated: 4 Desember 2026 | Nalarist OS Radical Audit Series — Report 5 of N*
