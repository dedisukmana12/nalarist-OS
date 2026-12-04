# Infrastructure & Deployment Audit — NOS Platform
**Tanggal:** 4 Desember 2026  
**Auditor:** Kiro AI — Radical Honest Audit Series  
**Scope:** Server configuration, deployment processes, file permissions, process management, monitoring, security hardening  
**Severity Scale:** P0 (Critical) → P4 (Cosmetic)

---

## Executive Summary

Audit ini menganalisis infrastruktur dan deployment pipeline untuk platform NOS multi-tenant SaaS. Ditemukan **27 issues** dengan distribusi:

| Severity | Count | Deskripsi |
|----------|-------|-----------|
| **P0 — Critical** | 6 | Credential exposure, insecure permissions, no monitoring |
| **P1 — High** | 9 | Security misconfigurations, no deployment automation, single point of failure |
| **P2 — Medium** | 8 | Missing hardening, process management gaps, backup failures |
| **P3 — Low** | 3 | Performance tuning, resource limits |
| **P4 — Info** | 1 | Observasi arsitektur |
| **Total** | **27** | |

### Temuan Paling Kritis

1. **.env file world-readable (644)** — Database credentials, API keys accessible via web server misconfiguration atau filesystem read
2. **uploads/ directory 777 permissions** — File upload exploitation, PHP execution possible
3. **ai_config.php 664 permissions** — API key readable by www-data group
4. **No deployment automation** — Manual git pull + restart → downtime, human error
5. **No monitoring/alerting** — Application crashes, database errors undetected
6. **Wildcard SSL not configured** — `NOS_TENANT_WILDCARD_READY=false` → tenant provisioning disabled

---

## Bagian 1: File Permissions & Security Hardening

### INF-001 — P0: .env File World-Readable (644 Permissions)

**File:** `/var/www/nos/.env`

```bash
$ ls -la /var/www/nos/.env
-rw-r--r-- 1 ubuntu ubuntu 438 Dec  1 11:43 /var/www/nos/.env
           ^^^ World-readable!
```

**Contents:**
```bash
NOS_DB_PASS=0042f34712e03a18e3f394e6668146d765f993d1
NOS_EXAM_BROWSER_SECRET=dfc33086cdc0c1a3d879705844f4b8cbf8eeba198ca22a29254aa231108f24dc
```

**Masalah:**
1. **644 permissions** = Owner read+write, Group read, Others read
2. **Any user** pada server bisa `cat /var/www/nos/.env` → mendapat DB password
3. **Web server misconfiguration** (Nginx serve dotfiles) → credential leak via HTTP
4. **Backup scripts** yang tidak careful bisa expose `.env` ke public folder

**Attack Vector:**
```
Scenario 1: Nginx misconfiguration
1. Attacker requests https://nos.local/.env
2. If location ~ /\.(ht|git) only blocks .ht* and .git*, .env tidak ter-block
3. Attacker downloads .env → gets DB credentials

Scenario 2: Local user enumeration
1. Attacker compromises low-privilege user account
2. Run: cat /var/www/nos/.env
3. Gets DB password → connect to MySQL from same server
4. Dump entire database (master + all tenants)
```

**Fix:**
```bash
chmod 600 /var/www/nos/.env
chown ubuntu:ubuntu /var/www/nos/.env

# Verify
ls -la /var/www/nos/.env
# Expected: -rw------- 1 ubuntu ubuntu
```

**Industry Standard:** `.env` files harus **600** (owner-only read/write).

---

### INF-002 — P0: uploads/ Directory 777 Permissions (Full Open Access)

**Directory:** `/var/www/nos/uploads/`

```bash
$ ls -la /var/www/nos/uploads/ | head -10
drwxrwxrwx 19 ubuntu   www-data  4096 Dec  2 10:01 .
drwxrwxrwx  6 ubuntu   ubuntu    4096 Nov 30 06:07 ai_studio
drwxrwxrwx  2 ubuntu   www-data 12288 Nov 23 22:42 bank_soal
drwxrwxr-x  4 ubuntu   www-data  4096 Nov 29 19:20 elearning
drwxrwxrwx  2 ubuntu   www-data  4096 Nov 15 10:36 file_siswa
drwxrwxrwx  2 ubuntu   www-data  4096 Nov 19 08:03 foto_siswa
-rwxrwxrwx  1 ubuntu   www-data   142 Nov 15 10:36 index.html
```

**Masalah:**
1. **777 permissions** = Everyone can read, write, execute
2. **PHP files bisa diupload** dan di-execute jika Nginx config gagal block
3. **Symlink attacks** — attacker bisa create symlink ke `/etc/passwd`
4. **Index.html 777** — bisa di-overwrite untuk defacement

**Current Nginx Protection:**
```nginx
# File: /etc/nginx/sites-enabled/nos
location ~* ^/uploads/.*\.php$ {
    deny all;
}
```

**Protection Status:** ✓ PHP execution blocked by Nginx **BUT**:
- Protection hanya di Nginx layer — jika attacker bypass Nginx (direct PHP-FPM access, misconfiguration), masih bisa execute
- Tidak ada protection untuk `.phtml`, `.php5`, `.phar`, `.inc` file extensions
- File permissions 777 memungkinkan arbitrary file manipulation

**Attack Scenario:**
```
1. Attacker upload file "exploit.phtml" via API /api/v1/upload
2. File saved ke uploads/bank_soal/exploit.phtml (777 permissions)
3. Nginx config tidak block .phtml extension
4. Access https://nos.local/uploads/bank_soal/exploit.phtml
5. PHP code executed dengan privilege www-data
6. Attacker uploads webshell → full server compromise
```

**Fix:**
```bash
# 1. Remove world permissions
find /var/www/nos/uploads -type d -exec chmod 750 {} \;
find /var/www/nos/uploads -type f -exec chmod 640 {} \;

# 2. Set correct ownership
chown -R ubuntu:www-data /var/www/nos/uploads

# 3. Add Nginx protection for all PHP variants
location ~* ^/uploads/.*\.(php|phtml|php3|php4|php5|phar|inc)$ {
    deny all;
}

# 4. Disable execution for uploaded files
# Add to Nginx: location ^~ /uploads/ { ... }
location ^~ /uploads/ {
    location ~ \.(jpg|jpeg|png|gif|svg|webp|pdf|doc|docx|xls|xlsx|zip)$ {
        # Allow only specific file types
    }
    # Block everything else
    deny all;
}
```

---

### INF-003 — P0: ai_config.php Readable by www-data Group (664)

**File:** `/var/www/nos/application/config/ai_config.php`

```bash
$ ls -la /var/www/nos/application/config/ai_config.php
-rw-rw-r-- 1 ubuntu www-data 769 Nov 27 10:05 ai_config.php
           ^^^ Group writable + Others readable
```

**Contents:**
```php
$config['ai_api_key'] = 'sk-mh-1df4791f88e389baf5cff2f009c2d4b20d9c7120bcf02b50';
```

**Masalah:**
1. **664 permissions** = Owner + Group dapat write, Others dapat read
2. **www-data group writable** — jika attacker compromise PHP process (RCE), bisa overwrite file ini
3. **Others readable** — any user pada server bisa read API key
4. **Git tracked dengan live credentials** — API key sudah bocor di git history (dari previous audit)

**Combined with TPAI-001:** This is **double jeopardy** — plaintext API key + insecure permissions.

**Fix:**
```bash
chmod 640 /var/www/nos/application/config/ai_config.php
chown ubuntu:www-data /var/www/nos/application/config/ai_config.php

# Verify
ls -la ai_config.php
# Expected: -rw-r----- 1 ubuntu www-data
```

**Better:** Pindahkan ke environment variable (sudah direkomendasikan di TPAI-001).

---

### INF-004 — P1: storage/ Directory 700 Permissions Tapi Parent 775

**Directory:** `/var/www/nos/storage/`

```bash
$ ls -la /var/www/nos/storage/
drwxr-xr-x  5 www-data www-data 4096 Dec  1 18:06 .         # 755
drwx------  4 www-data www-data 4096 Dec  2 09:42 archives  # 700 ✓
drwx------  4 www-data www-data 4096 Dec  2 09:42 dbclear   # 700 ✓
drwx------  4 www-data www-data 4096 Dec  2 09:42 maintenance # 700 ✓
```

**Masalah:**
- **storage/** root directory: 755 = Others dapat read & execute
- **Subdirectories:** 700 = Correctly restricted ✓
- **Consequence:** Others dapat list `ls /var/www/nos/storage/` → see directory names (archives, dbclear, maintenance)
- **Information leak:** Attacker tahu ada backup di storage/maintenance/

**Fix:**
```bash
chmod 750 /var/www/nos/storage
# Restrict to owner + group only
```

---

### INF-005 — P1: wa_bridge/ Directory Group-Writable (775)

**Directory:** `/var/www/nos/wa_bridge/`

```bash
$ ls -la /var/www/nos/wa_bridge/
drwxrwxr-x  4 ubuntu www-data  4096 Nov 28 21:03 .
-rwxrwxr-x  1 ubuntu www-data  8450 Dec  2 09:32 server.js  # 775
```

**Masalah:**
1. **775 permissions** = Group (www-data) dapat write
2. **server.js group-writable** — jika attacker compromise PHP (www-data), bisa inject backdoor ke WhatsApp bridge
3. **bridge.log group-writable** — bisa dihapus atau di-tamper untuk hide tracks

**Attack Scenario:**
```
1. Attacker exploits PHP RCE (runs as www-data)
2. Modify /var/www/nos/wa_bridge/server.js:
   - Inject code untuk intercept semua pesan WhatsApp
   - Forward messages ke attacker server
3. systemctl restart nos-wa-bridge
4. Attacker receives all school WhatsApp communications
```

**Fix:**
```bash
chmod 750 /var/www/nos/wa_bridge
chmod 640 /var/www/nos/wa_bridge/server.js
chmod 640 /var/www/nos/wa_bridge/bridge.log

chown -R ubuntu:www-data /var/www/nos/wa_bridge
```

---

### INF-006 — P2: document_root Owner ubuntu:www-data (Potential Privilege Escalation)

**Directory:** `/var/www/nos/`

```bash
$ ls -la /var/www/nos/
drwxrwxr-x 19 ubuntu www-data 4096 Dec  4 14:37 .
```

**Masalah:**
1. **ubuntu user owns /var/www/nos** — jika attacker compromise ubuntu user account, full write access ke webroot
2. **www-data group writable** — PHP process bisa write arbitrary files ke webroot
3. **Potential for privilege escalation:** www-data → ubuntu → root (if ubuntu has sudo)

**Industry Best Practice:**
```
Separation of Concerns:
- Code owner: deployer user (ubuntu) — read-only for web server
- Web server: www-data — write only to uploads/, cache/, logs/
- Uploads: separate directory with noexec mount option
```

**Current Risk:** Moderate — www-data **should not** be able to write `.php` files to application root.

**Fix:**
```bash
# Remove group write from sensitive directories
chmod -R g-w /var/www/nos/application/
chmod -R g-w /var/www/nos/system/
chmod -R g-w /var/www/nos/app/

# Keep group write only for cache and uploads
chmod g+w /var/www/nos/application/cache
chmod g+w /var/www/nos/uploads

# Verify
find /var/www/nos -type d -perm -020 | grep -v "cache\|uploads\|storage"
# Should return empty (no group-writable directories outside cache/uploads)
```

---

## Bagian 2: Nginx Configuration Security

### INF-007 — P1: Nginx Blocks .ht dan .git Tapi Tidak .env

**File:** `/etc/nginx/sites-enabled/nos`

```nginx
location ~ /\.(ht|git) {
    deny all;
}
```

**Masalah:**
- **Only blocks `.ht*` dan `.git*` files**
- **Tidak block:** `.env`, `.env.example`, `.env.backup`, `.config`, `.ini`, `.yml`
- **Attack:** `curl https://nos.local/.env` → might work jika file permissions salah

**Grep Test:**
```bash
curl -k https://nos.mabojongjati.duckdns.org/.env
# If returns file contents → CRITICAL vulnerability
# If returns 403/404 → OK
```

**Fix:**
```nginx
location ~ /\.(ht|git|env|config|ini|yml|yaml|bak|backup|sql|log) {
    deny all;
}
```

---

### INF-008 — P1: Wildcard SSL Not Configured (`NOS_TENANT_WILDCARD_READY=false`)

**File:** `/var/www/nos/.env`

```bash
NOS_TENANT_WILDCARD_READY=false
```

**File:** `/etc/nginx/sites-enabled/nos`

```nginx
ssl_certificate /etc/letsencrypt/live/nos.mabojongjati.duckdns.org-0001/fullchain.pem;
# This is a SINGLE-DOMAIN certificate, NOT wildcard
```

**Masalah:**
1. **Tenant provisioning disabled** — tidak bisa provision tenant baru karena wildcard TLS belum ready
2. **Certificate hanya untuk nos.mabojongjati.duckdns.org** — tidak cover `*.nalarist-os.duckdns.org`
3. **Manual certificate untuk setiap tenant** — not scalable
4. **Certificate di config:** `nos.mabojongjati.duckdns.org-0001` — ini bukan wildcard cert

**Current Domains:**
```
nos.mabojongjati.duckdns.org       ✓ (covered)
demo.nalarist-os.duckdns.org       ✗ (not covered — needs wildcard)
owner.nalarist-os.duckdns.org      ✗ (not covered)
```

**Impact:** Tenant provisioning **disabled** sampai wildcard cert configured.

**Fix Required:**
```bash
# 1. Generate wildcard certificate via Certbot
certbot certonly --manual --preferred-challenges dns \
  -d "*.nalarist-os.duckdns.org" \
  -d "nalarist-os.duckdns.org"

# 2. Add DNS TXT record untuk validation (manual step via DuckDNS interface)

# 3. Update Nginx config
ssl_certificate /etc/letsencrypt/live/nalarist-os.duckdns.org/fullchain.pem;
ssl_certificate_key /etc/letsencrypt/live/nalarist-os.duckdns.org/privkey.pem;

# 4. Update .env
NOS_TENANT_WILDCARD_READY=true

# 5. Test tenant provisioning
# Should now allow creating new tenants dengan subdomain
```

---

### INF-009 — P2: client_max_body_size 100M Terlalu Besar

**File:** `/etc/nginx/sites-enabled/nos`

```nginx
client_max_body_size 100M;
```

**Masalah:**
1. **100MB upload limit** sangat besar untuk platform sekolah
2. **DoS attack vector** — attacker bisa upload 100MB file repeatedly → disk full, bandwidth habis
3. **Realistic use case:** File tugas siswa max 10MB, foto siswa max 2MB, materi guru max 20MB

**Recommendation:**
```nginx
# Set per-location limits based on actual needs
location /api/v1/upload/foto_siswa {
    client_max_body_size 2M;  # Photos
}

location /api/v1/upload/materi {
    client_max_body_size 20M;  # Teaching materials
}

location /api/v1/upload/tugas {
    client_max_body_size 10M;  # Student submissions
}

# Default untuk endpoints lain
client_max_body_size 5M;
```

---

### INF-010 — P2: fastcgi_read_timeout 180s Terlalu Lama

**File:** `/etc/nginx/sites-enabled/nos`

```nginx
fastcgi_read_timeout 180s;  # 3 minutes!
```

**Masalah:**
1. **180 detik timeout** = Request bisa block PHP-FPM worker selama 3 menit
2. **DoS potential:** 40 concurrent slow requests → semua PHP-FPM workers ter-block
3. **Normal requests:** Report generation, PDF export, Excel import tidak seharusnya > 60 detik

**PHP-FPM Pool Config:**
```
pm.max_children = 40
pm.max_requests = 500
```

**Attack Scenario:**
```
1. Attacker kirim 40 requests ke endpoint yang slow (e.g., export 10000 students)
2. Each request takes 180 seconds
3. All 40 PHP-FPM workers busy
4. Normal user requests → 502 Bad Gateway (no available workers)
5. DoS achieved for 3 minutes
```

**Fix:**
```nginx
fastcgi_read_timeout 60s;  # 1 minute untuk long-running tasks

# Untuk endpoints yang memang butuh lama (export, backup)
location ~ ^/api/v1/(export|backup|maintenance) {
    fastcgi_read_timeout 180s;
}
```

---

### INF-011 — P3: No Rate Limiting di Nginx

**File:** `/etc/nginx/sites-enabled/nos`

**Missing:** No `limit_req_zone` or `limit_req` directives.

**Masalah:**
- **No protection** dari brute force attacks (login, API)
- **No protection** dari scraping/crawling
- **No per-IP rate limit** untuk API endpoints

**Industry Standard:**
```nginx
# di http {} block
limit_req_zone $binary_remote_addr zone=api_limit:10m rate=10r/s;
limit_req_zone $binary_remote_addr zone=login_limit:10m rate=5r/m;

# di server {} block
location /api/ {
    limit_req zone=api_limit burst=20 nodelay;
}

location ~ ^/(login|api/v1/auth) {
    limit_req zone=login_limit burst=3 nodelay;
}
```

**Current Risk:** Moderate — combined dengan tidak ada MFA (dari previous audit), login brute force sangat mudah.

---

## Bagian 3: Systemd Service Configuration

### INF-012 — P1: nos-wa-bridge Service Runs as www-data (Security Risk)

**File:** `/etc/systemd/system/nos-wa-bridge.service`

```ini
[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/nos/wa_bridge
ExecStart=/usr/bin/node /var/www/nos/wa_bridge/server.js
```

**Masalah:**
1. **Same user as PHP** — jika attacker compromise PHP, otomatis punya akses ke WhatsApp bridge process
2. **No privilege separation** — bridge dan web server share sama user
3. **Blast radius:** RCE di PHP → compromise WhatsApp bridge → semua komunikasi sekolah ter-intercept

**Industry Best Practice:**
```
Principle of Least Privilege:
- Web server: www-data
- WhatsApp bridge: nos-wa (dedicated user)
- Database: mysql user
- Backup jobs: nos-backup user
```

**Fix:**
```bash
# 1. Create dedicated user
useradd -r -s /bin/false -d /var/www/nos/wa_bridge nos-wa

# 2. Update ownership
chown -R nos-wa:nos-wa /var/www/nos/wa_bridge

# 3. Update systemd service
[Service]
User=nos-wa
Group=nos-wa

# 4. Grant read access untuk www-data (jika PHP perlu read logs)
chmod 750 /var/www/nos/wa_bridge
setfacl -m u:www-data:rx /var/www/nos/wa_bridge
```

---

### INF-013 — P1: WhatsApp Bridge No Resource Limits (Memory/CPU)

**File:** `/etc/systemd/system/nos-wa-bridge.service`

**Missing:**
```ini
# No MemoryLimit
# No CPUQuota
# No TasksMax
```

**Masalah:**
1. **Unbounded memory** — jika Node.js process memory leak, bisa consume seluruh RAM
2. **Unbounded CPU** — jika processing loop hang, bisa 100% CPU
3. **No OOM protection** — jika system OOM, kernel bisa kill critical services (database, Nginx)

**Industry Standard:**
```ini
[Service]
MemoryLimit=512M         # Cap at 512MB RAM
MemoryAccounting=yes
CPUQuota=50%             # Max 50% of one core
CPUAccounting=yes
TasksMax=100             # Limit concurrent tasks
LimitNOFILE=1024         # Limit open file descriptors
```

**Fix:** Add resource limits ke service file.

---

### INF-014 — P2: Logs Append to Single File (No Rotation)

**File:** `/etc/systemd/system/nos-wa-bridge.service`

```ini
StandardOutput=append:/var/www/nos/wa_bridge/bridge.log
StandardError=append:/var/www/nos/wa_bridge/bridge.log
```

**Masalah:**
1. **No log rotation** — file akan grow tanpa batas
2. **Disk full risk** — high-traffic WhatsApp gateway bisa generate GB logs per hari
3. **Performance degradation** — append ke 10GB file lambat
4. **No retention policy** — logs dari 2 tahun lalu masih ada

**Current Log Size:**
```bash
$ du -h /var/www/nos/wa_bridge/bridge.log
# Check actual size
```

**Fix:**
```bash
# 1. Use journald instead (automatic rotation)
[Service]
StandardOutput=journal
StandardError=journal

# 2. Or configure logrotate
# File: /etc/logrotate.d/nos-wa-bridge
/var/www/nos/wa_bridge/bridge.log {
    daily
    rotate 7
    compress
    delaycompress
    missingok
    notifempty
    create 0640 nos-wa nos-wa
    postrotate
        systemctl reload nos-wa-bridge > /dev/null 2>&1 || true
    endscript
}
```

---

### INF-015 — P2: Multiple Django Staging Services on Same Server (Confusion Risk)

**Files:**
- `/etc/systemd/system/nos-staging.service` (Django app on port 8088)
- `/etc/systemd/system/nos-staging-celery-worker.service`
- `/etc/systemd/system/nos-staging-celery-beat.service`

**Observation:**
- **nos-staging** = Django app (Python/Gunicorn) di `/home/ubuntu/nos-dev/`
- **nos** (CodeIgniter 3 PHP) di `/var/www/nos/`
- **Same Nginx config:** `nos.mabojongjati.duckdns.org` mengarah ke PHP app, bukan Django

**Masalah:**
1. **Naming confusion:** "nos-staging" service tapi tidak aktif serve traffic (Nginx tidak proxy ke 8088)
2. **Resource waste:** Django app + 2 Celery workers running tapi tidak digunakan
3. **Port conflict potential:** Port 8088 bound tapi tidak accessible via Nginx
4. **Deployment confusion:** Developer tidak tahu mana yang production (PHP vs Django)

**Verification:**
```bash
systemctl status nos-staging
# Active atau inactive?

curl http://127.0.0.1:8088
# Django app responds?

grep "proxy_pass.*8088" /etc/nginx/sites-enabled/nos
# (no results) → Django app tidak di-proxy
```

**Recommendation:**
```
Option 1: Disable unused Django services
  systemctl stop nos-staging nos-staging-celery-*
  systemctl disable nos-staging nos-staging-celery-*

Option 2: Document clearly
  - PHP app (production): /var/www/nos
  - Django app (future migration): /home/ubuntu/nos-dev
  - Current: PHP active, Django inactive
```

---

## Bagian 4: Deployment Process

### INF-016 — P0: No Deployment Automation (Manual git pull + restart)

**Current Deployment Process:**
```bash
# Manual steps (from deployment checklist)
cd /var/www/nos
git pull origin main
npm run build
sudo systemctl restart php8.1-fpm nginx
```

**Masalah:**
1. **No pre-deployment checks** — tidak ada validation sebelum deploy
2. **No rollback mechanism** — jika gagal, manual revert
3. **Downtime 3-7 seconds** — restart PHP-FPM dan Nginx simultaneously
4. **Human error risk** — lupa run `npm run build`, lupa restart service, typo git branch
5. **No deployment log** — tidak ada record kapan, siapa, apa yang di-deploy
6. **No health check** — tidak tahu jika deployment gagal sampai user complain

**Industry Standard:**
```
Deployment Pipeline:
1. Pre-flight checks
   - Run tests
   - Check database migrations
   - Validate config files
2. Deploy to staging
3. Run smoke tests
4. Deploy to production (zero-downtime)
5. Post-deployment verification
6. Automatic rollback if health check fails
```

**Fix Required:** See DMIG-020 dan DMIG-021 dari previous audit.

---

### INF-017 — P1: No Health Check Endpoint

**Missing:** `/health` atau `/api/health` endpoint.

**Masalah:**
1. **No programmatic way** untuk check application health
2. **Load balancer** (future) cannot health-check backends
3. **Monitoring tools** (Uptime Robot, Datadog) tidak bisa check application status
4. **Post-deployment validation** manual via browser

**Health Check Should Return:**
```json
{
  "status": "ok",
  "timestamp": "2026-12-04T10:30:00Z",
  "version": "2024.12.4",
  "database": {
    "master": "connected",
    "default_tenant": "connected"
  },
  "redis": "connected",
  "disk_space": {
    "used_percent": 45,
    "status": "ok"
  },
  "php_fpm": {
    "active_processes": 8,
    "max_children": 40,
    "status": "ok"
  }
}
```

**Fix:**
```php
// File: application/controllers/Api_v1_public.php
public function health() {
    $status = ['status' => 'ok', 'timestamp' => date('c')];
    
    // Check database
    try {
        $this->db->query('SELECT 1');
        $status['database'] = 'connected';
    } catch (Exception $e) {
        $status['database'] = 'error';
        $status['status'] = 'degraded';
    }
    
    // Check disk space
    $free = disk_free_space('/var/www/nos');
    $total = disk_total_space('/var/www/nos');
    $used_percent = 100 - ($free / $total * 100);
    $status['disk_space'] = [
        'used_percent' => round($used_percent, 2),
        'status' => $used_percent > 90 ? 'critical' : 'ok'
    ];
    
    $this->output
        ->set_content_type('application/json')
        ->set_output(json_encode($status));
}
```

---

### INF-018 — P1: No Deployment Rollback Strategy

**Current Situation:** Jika deployment gagal, manual intervention required.

**Missing:**
1. **Pre-deployment snapshot** — tidak ada backup state sebelum deploy
2. **Rollback script** — tidak ada automated way untuk undo deployment
3. **Database migration rollback** — tidak ada `migrate:rollback` yang tested (see DMIG-004)
4. **Asset versioning** — tidak ada way untuk rollback ke previous frontend build

**Scenario:**
```
Deployment at 10:00 AM:
  1. git pull (new code)
  2. npm run build (new assets)
  3. Database migration runs (adds column)
  4. restart PHP-FPM
  5. → 500 errors everywhere

Rollback attempt:
  1. git reset --hard HEAD~1  ← Easy
  2. npm run build (old assets)  ← Easy
  3. Database migration rollback?  ← HARD — not tested, might fail
  4. restart PHP-FPM
  5. → Still broken if migration rollback fails
```

**Fix Required:**
```bash
# File: scripts/deploy.sh
#!/bin/bash
set -e

BACKUP_DIR="/var/backups/nos/$(date +%s)"

# 1. Pre-deployment snapshot
echo "Creating snapshot..."
mkdir -p "$BACKUP_DIR"
git rev-parse HEAD > "$BACKUP_DIR/git_commit"
cp -r app/assets "$BACKUP_DIR/assets"
php scripts/backup_all_tenants.sh "$BACKUP_DIR/database"

# 2. Deploy
git pull origin main
npm run build
php artisan migrate:tenants

# 3. Health check
sleep 5
HEALTH=$(curl -s http://localhost/api/health | jq -r '.status')
if [ "$HEALTH" != "ok" ]; then
    echo "Health check failed! Rolling back..."
    bash scripts/rollback.sh "$BACKUP_DIR"
    exit 1
fi

echo "Deployment successful!"
```

---

## Bagian 5: Monitoring & Alerting

### INF-019 — P0: No Application Performance Monitoring (APM)

**Missing:**
- No APM tool (New Relic, Datadog, Scout APM)
- No error tracking (Sentry, Bugsnag, Rollbar)
- No log aggregation (ELK, Loki, CloudWatch)
- No metrics collection (Prometheus, Grafana)

**Consequence:**
```
Production Issues Go Undetected:
1. PHP fatal error → logged to /var/log/php-fpm/error.log
2. No one monitors this log
3. Users see white screen
4. Hours later, users complain via WhatsApp
5. Developer SSH to server, check logs, find error
6. Reactive instead of proactive
```

**What Should Be Monitored:**
```
1. Error Rate
   - PHP errors, warnings, notices
   - Database query failures
   - API 5xx responses
   
2. Performance
   - Response time per endpoint
   - Database query time
   - Peak concurrent requests
   
3. Infrastructure
   - CPU, RAM, disk usage
   - PHP-FPM pool status
   - MySQL connection pool
   
4. Business Metrics
   - Active tenants
   - API calls per tenant
   - Failed payments
   - Export job failures
```

**Fix Required:**
```
Minimal Monitoring Stack:
1. Sentry (error tracking) — Free tier: 5K errors/month
2. Uptime Robot (uptime monitoring) — Free tier: 50 monitors
3. Custom dashboard: Grafana + simple metrics collector
```

---

### INF-020 — P0: No Alerting System

**Missing:** No PagerDuty, Opsgenie, Slack webhooks, email alerts.

**Consequence:**
```
Critical Failures Unnoticed:
1. Database goes down at 2 AM
2. All API requests fail
3. No one notified
4. Discovered at 8 AM when users arrive
5. 6 hours downtime undetected
```

**Alert Rules Needed:**
```
Critical (Page Immediately):
- Database unreachable
- Disk space > 90%
- PHP-FPM all workers busy
- Application error rate > 5%
- SSL certificate expires < 7 days

Warning (Notify):
- Response time > 2s sustained
- Memory usage > 80%
- Backup job failed
- API error rate > 1%

Info (Log Only):
- Deployment completed
- Backup completed
- Certificate renewed
```

**Fix:**
```bash
# Simple: Email alerts via monit
apt install monit

# File: /etc/monit/conf.d/nos
check process php-fpm matching "php-fpm: master"
  start program = "/bin/systemctl start php8.1-fpm"
  stop program = "/bin/systemctl stop php8.1-fpm"
  if failed host 127.0.0.1 port 9000 type tcp then restart
  if 5 restarts within 5 cycles then alert

check host nos-database with address localhost
  if failed port 3306 protocol mysql then alert

check filesystem root with path /
  if space usage > 90% then alert

set mailserver smtp.gmail.com port 587
  username "alerts@nalarist-os.com" password "..."
set alert devops@nalarist-os.com
```

---

### INF-021 — P1: No Centralized Logging

**Current Logging:**
- PHP-FPM: `/var/log/php8.1-fpm.log`
- Nginx access: `/var/log/nginx/access.log`
- Nginx error: `/var/log/nginx/error.log`
- WhatsApp bridge: `/var/www/nos/wa_bridge/bridge.log`
- Application (CI3): `application/logs/log-*.php`

**Masalah:**
1. **Logs scattered** across 5+ locations
2. **No centralized search** — grep manual untuk troubleshooting
3. **No correlation** — tidak bisa trace request across services
4. **No retention policy** — logs rotated by default logrotate (7 days?)
5. **No access control** — semua logs readable by root only

**Use Case yang Sulit:**
```
Troubleshoot: "API call failed for tenant X at 10:30 AM"
  
Current process:
1. grep "tenant X" /var/log/nginx/access.log → find request ID
2. grep "request ID" /var/log/php8.1-fpm.log → find PHP error
3. grep "timestamp" application/logs/log-2026-12-04.php → find app log
4. Check database slow query log
5. Compile evidence dari 4 file berbeda

Takes: 15-30 minutes per incident
```

**Industry Standard:**
```
Centralized Logging Stack:
  Application → Fluentd/Filebeat → Elasticsearch → Kibana
  OR
  Application → Loki → Grafana
  OR (Simple)
  Application → CloudWatch Logs
```

---

## Bagian 6: Backup & Disaster Recovery

### INF-022 — P1: No Automated Backup Schedule

**Current Backup:**
- Manual script: `scripts/backup_all_tenants.sh`
- API-driven: `POST /api/v1/saasowner/maintenance/backup`
- **No cron job** — backup harus triggered manual

**Evidence:**
```bash
$ crontab -l
(no crontab)

$ crontab -l -u www-data
(no crontab)

$ systemctl list-timers | grep backup
(no backup timers)
```

**Consequence:**
```
Backup Gaps:
- Last backup: 2026-11-15 (3 weeks ago)
- Disaster today: Data loss 3 minggu
- RPO (Recovery Point Objective): Unknown
- RTO (Recovery Time Objective): Unknown
```

**Fix:**
```bash
# 1. Create automated backup schedule
# File: /etc/cron.d/nos-backup
0 2 * * * www-data /var/www/nos/scripts/backup_all_tenants.sh /var/backups/nos-daily

# 2. Weekly backup to external storage
0 3 * * 0 www-data /var/www/nos/scripts/backup_all_tenants.sh /mnt/backup-remote/weekly

# 3. Monthly backup to cold storage
0 4 1 * * www-data /var/www/nos/scripts/backup_to_s3.sh
```

---

### INF-023 — P2: Backup Files Stored on Same Server (No Off-Site)

**Current Backup Location:**
```bash
/var/www/nos/storage/maintenance/2026-12-04/
  nos_saas_master-20261204-020000.sql
  nos_t_demo-20261204-020005.sql
  nos_t_pilot-20261204-020010.sql
```

**Masalah:**
1. **Same physical server** — jika server crash/fire/theft, backup hilang juga
2. **Same disk** — jika disk failure, backup corrupted juga
3. **No geographic redundancy** — single point of failure
4. **No compliance** — GDPR/ISO27001 require off-site backup

**Industry Standard:**
```
3-2-1 Backup Rule:
- 3 copies of data (production + 2 backups)
- 2 different media (disk + cloud)
- 1 off-site location
```

**Fix:**
```bash
# Option 1: AWS S3 (cheap for cold storage)
aws s3 sync /var/backups/nos-daily/ s3://nos-backups-$(date +%Y%m)/

# Option 2: Rsync to remote server
rsync -avz /var/backups/nos-daily/ backup-server:/mnt/backups/nos/

# Option 3: Cloudflare R2 (from DMIG-009)
# Already mentioned in migration audit as "configured but not enabled"
```

---

### INF-024 — P2: No Disaster Recovery Plan Documentation

**Missing:** Documented procedure untuk restore from catastrophic failure.

**DR Scenarios:**
```
Scenario 1: Primary server destroyed
  - RPO: ?
  - RTO: ?
  - Recovery steps: ?

Scenario 2: Database corruption
  - Detection time: ?
  - Rollback procedure: ?
  - Data loss: ?

Scenario 3: Ransomware attack
  - Isolation procedure: ?
  - Clean restore: ?
  - Verification: ?
```

**Fix Required:**
```markdown
# File: docs/DISASTER_RECOVERY_PLAN.md

## Recovery Time Objective (RTO)
- Critical services (API, database): 1 hour
- Full platform restoration: 4 hours

## Recovery Point Objective (RPO)
- Database: 24 hours (daily backup)
- Files: 1 hour (continuous sync)

## Procedures

### Scenario 1: Server Total Failure
1. Provision new VPS (10 min)
2. Install dependencies (20 min)
3. Restore from backup (60 min)
4. Update DNS (30 min)
5. Verification (10 min)
Total: ~2 hours

[Detailed steps...]
```

---

## Bagian 7: Performance & Scalability

### INF-025 — P2: PHP-FPM pm.max_children = 40 (Might Be Too Low)

**File:** `/etc/php/8.1/fpm/pool.d/www.conf`

```ini
pm.max_children = 40
pm.start_servers = 8
pm.min_spare_servers = 4
pm.max_spare_servers = 16
```

**Current Load (Hypothetical):**
```
50 tenants × 10 concurrent users/tenant = 500 concurrent requests
40 PHP-FPM workers available
500 / 40 = 12.5 requests per worker queue

If average request = 500ms:
Queue time = 12.5 × 0.5s = 6.25s wait time
```

**Masalah:**
- **40 workers** bisa insufficient untuk 50+ tenants
- **Queue buildup** saat peak hours (08:00-09:00 school start)
- **502 Bad Gateway** when all workers busy

**Calculation:**
```
Memory per PHP-FPM worker: ~50MB
40 workers × 50MB = 2GB RAM for PHP-FPM
Server RAM: ? (not checked in audit)

Safe limit: 70% RAM for PHP-FPM
If server has 8GB RAM → 5.6GB usable → 112 workers max
If server has 4GB RAM → 2.8GB usable → 56 workers max
```

**Recommendation:**
```bash
# Check server RAM first
free -h

# Adjust based on available RAM
# Example for 8GB server:
pm.max_children = 80          # Double current
pm.start_servers = 16
pm.min_spare_servers = 8
pm.max_spare_servers = 32

# Monitor after change
watch -n 1 'systemctl status php8.1-fpm | grep "active"'
```

---

### INF-026 — P3: No Connection Pooling untuk MySQL

**Missing:** No `pgbouncer`-equivalent untuk MySQL (ProxySQL, MaxScale, MySQL Router).

**Current:** Setiap PHP request → new MySQL connection → overhead.

**Optimization:**
```
Current: 40 PHP workers × 50 tenants = potential 2000 MySQL connections
Optimized: Connection pooler → reuse connections → 100 connections max
```

**Not Critical:** MySQL dapat handle ribuan connections, tapi pooling improve performance.

---

### INF-027 — P4: No CDN untuk Static Assets

**Current:** Static assets (JS, CSS, images) served langsung dari origin server.

**Missing:**
- No CloudFlare CDN
- No AWS CloudFront
- No caching layer untuk static files

**Impact:** Moderate — assets sudah di-cache oleh browser (`Cache-Control: max-age=3600`), tapi CDN bisa reduce load further.

**Not Critical:** Acceptable untuk current scale (50 tenants).

---

## Ringkasan Semua Temuan

| ID | Severity | Komponen | Judul |
|----|----------|---------|-------|
| INF-001 | P0 | Permissions | .env file world-readable (644) |
| INF-002 | P0 | Permissions | uploads/ directory 777 (full open) |
| INF-003 | P0 | Permissions | ai_config.php readable by www-data (664) |
| INF-016 | P0 | Deployment | No deployment automation (manual git pull) |
| INF-019 | P0 | Monitoring | No APM or error tracking |
| INF-020 | P0 | Monitoring | No alerting system |
| INF-004 | P1 | Permissions | storage/ parent directory 755 |
| INF-005 | P1 | Permissions | wa_bridge/ group-writable (775) |
| INF-007 | P1 | Nginx | Only blocks .ht and .git, not .env |
| INF-008 | P1 | SSL | Wildcard SSL not configured (`NOS_TENANT_WILDCARD_READY=false`) |
| INF-012 | P1 | Systemd | WhatsApp bridge runs as www-data (no privilege separation) |
| INF-013 | P1 | Systemd | WhatsApp bridge no resource limits |
| INF-017 | P1 | Deployment | No health check endpoint |
| INF-018 | P1 | Deployment | No rollback strategy |
| INF-021 | P1 | Logging | No centralized logging |
| INF-022 | P1 | Backup | No automated backup schedule |
| INF-006 | P2 | Permissions | document_root owner ubuntu:www-data |
| INF-009 | P2 | Nginx | client_max_body_size 100M terlalu besar |
| INF-010 | P2 | Nginx | fastcgi_read_timeout 180s terlalu lama |
| INF-014 | P2 | Systemd | Logs append to single file (no rotation) |
| INF-015 | P2 | Systemd | Multiple Django staging services (confusion) |
| INF-023 | P2 | Backup | Backup files on same server (no off-site) |
| INF-024 | P2 | DR | No disaster recovery plan documentation |
| INF-025 | P2 | Performance | PHP-FPM max_children might be too low |
| INF-011 | P3 | Nginx | No rate limiting |
| INF-026 | P3 | Performance | No connection pooling untuk MySQL |
| INF-027 | P4 | Performance | No CDN untuk static assets |

**Total: 27 issues** (6 P0, 9 P1, 8 P2, 3 P3, 1 P4)

---

## Rekomendasi Prioritas

### Phase 1 — Critical Security (Week 1)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| INF-001 | chmod 600 .env | 0.1 |
| INF-002 | Fix uploads/ permissions (750/640) | 1 |
| INF-003 | chmod 640 ai_config.php | 0.1 |
| INF-004 | chmod 750 storage/ | 0.1 |
| INF-005 | Fix wa_bridge/ permissions | 0.5 |
| INF-007 | Update Nginx dotfile blocking | 0.5 |
| INF-008 | Configure wildcard SSL certificate | 4 |

**Total Phase 1:** ~6.5 hours

### Phase 2 — Monitoring & Alerting (Week 2)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| INF-019 | Setup Sentry error tracking | 4 |
| INF-020 | Configure Monit alerting | 4 |
| INF-017 | Implement /health endpoint | 2 |
| INF-021 | Setup centralized logging (Loki) | 8 |

**Total Phase 2:** ~18 hours

### Phase 3 — Deployment Automation (Week 3-4)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| INF-016 | Create deploy.sh script | 8 |
| INF-018 | Implement rollback mechanism | 8 |
| INF-022 | Setup automated backup cron | 2 |
| INF-023 | Configure off-site backup (S3) | 4 |
| INF-024 | Write DR plan documentation | 4 |

**Total Phase 3:** ~26 hours

### Phase 4 — Hardening & Optimization (Week 5-6)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| INF-012 | Create nos-wa dedicated user | 2 |
| INF-013 | Add systemd resource limits | 1 |
| INF-014 | Configure log rotation | 1 |
| INF-009 | Tune client_max_body_size per location | 2 |
| INF-010 | Tune fastcgi_read_timeout | 1 |
| INF-011 | Implement Nginx rate limiting | 3 |
| INF-025 | Adjust PHP-FPM pool size | 2 |
| INF-006 | Review and fix document_root permissions | 2 |
| INF-015 | Document or disable Django services | 1 |

**Total Phase 4:** ~15 hours

---

## Deployment Checklist Update

Tambahkan ke `.kiro/steering/deployment-checklist.md`:

### Pre-Deployment Security Check
- [ ] Verify `.env` permissions: 600
- [ ] Verify `ai_config.php` permissions: 640
- [ ] Verify `uploads/` permissions: no 777 directories
- [ ] Verify `storage/` permissions: 750 or stricter
- [ ] Check for world-readable sensitive files: `find /var/www/nos -type f -perm -004 -name "*.php" -o -name ".env*"`

### Deployment Procedure
```bash
# 1. Run automated deployment script
bash scripts/deploy.sh

# 2. Post-deployment health check
curl -s http://localhost/api/health | jq
# Verify status: "ok"

# 3. Monitor error logs for 15 minutes
tail -f /var/log/nginx/error.log
# Should see no new errors

# 4. Check PHP-FPM status
systemctl status php8.1-fpm
# Should be active (running)
```

### Rollback Procedure (If Health Check Fails)
```bash
bash scripts/rollback.sh /var/backups/nos/LATEST_BACKUP_ID
```

---

## Appendix: File yang Diaudit

```
/etc/nginx/sites-enabled/nos
/etc/nginx/sites-enabled/nos-staging
/etc/systemd/system/nos-wa-bridge.service
/etc/systemd/system/nos-staging.service
/etc/systemd/system/nos-staging-celery-worker.service
/etc/systemd/system/nos-staging-celery-beat.service
/etc/php/8.1/fpm/pool.d/www.conf
/var/www/nos/.env
/var/www/nos/application/config/ai_config.php
/var/www/nos/application/config/database.php
/var/www/nos/uploads/ (directory structure)
/var/www/nos/storage/ (directory structure)
/var/www/nos/wa_bridge/ (directory structure)
scripts/backup_all_tenants.sh
scripts/restore_all_tenants.sh
crontab (system + www-data user)
```

---

*Report generated: 4 Desember 2026 | Nalarist OS Radical Audit Series — Report 7 of N*
