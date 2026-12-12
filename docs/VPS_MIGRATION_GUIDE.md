# NOS — Panduan Migrasi VPS

> **Tujuan:** Panduan lengkap dan mudah untuk memindahkan NOS dari satu VPS ke VPS baru.
> **Estimasi Waktu:** 1–2 jam (tergantung ukuran database).
> **Terakhir Diverifikasi:** 2026-12-10

---

## Mengapa Migrasi NOS Relatif Mudah

Arsitektur NOS dirancang agar tidak terikat pada satu server:

| Komponen | Lokasi | Saat Pindah VPS |
|---|---|---|
| Seluruh kode aplikasi | GitHub | Tinggal `git clone` |
| APK Android | Cloudflare R2 | Tidak terpengaruh |
| Build pipeline Android | GitHub Actions | Tidak terpengaruh |
| GitHub Secrets | GitHub | Tidak terpengaruh |
| Database | VPS (perlu dipindah) | Backup → restore |
| Konfigurasi & secrets | File `.env` di VPS | Copy & sesuaikan |
| File upload tenant | VPS `storage/` | Rsync dari VPS lama |

**Satu-satunya yang perlu dipindah secara manual:** database, file `.env`, dan folder `storage/`.

---

## Bagian 1 — Persiapan Sebelum Pindah

Lakukan semua ini di **VPS lama** sebelum mematikan apapun.

### 1.1 Backup Database

```bash
# Backup semua database NOS (master + semua tenant)
bash /var/www/nos/scripts/backup_all_tenants.sh

# Verifikasi backup ada
ls -lh /var/www/nos/storage/backups/
```

Pastikan file backup tersedia dan ukurannya masuk akal (tidak 0 bytes).

### 1.2 Backup File Upload Tenant

```bash
# Arsipkan seluruh folder storage tenant
tar -czf /tmp/nos_storage_backup.tar.gz \
  /var/www/nos/storage/tenants/ \
  /var/www/nos/uploads/

# Cek ukuran
ls -lh /tmp/nos_storage_backup.tar.gz
```

### 1.3 Copy File `.env`

```bash
# Tampilkan isi .env untuk dicopy (JANGAN share di chat/email)
cat /var/www/nos/.env
```

Simpan isinya di tempat aman (password manager atau notepad lokal terenkripsi).

### 1.4 Catat Konfigurasi Nginx

```bash
# Lihat konfigurasi Nginx aktif
cat /etc/nginx/sites-available/nos
```

Simpan sebagai referensi untuk setup di VPS baru.

### 1.5 Verifikasi Kondisi VPS Lama Masih Baik

```bash
bash /var/www/nos/scripts/verify_nos.sh
```

Pastikan EXIT 0 sebelum mulai migrasi — jangan pindah dari kondisi yang sudah rusak.

---

## Bagian 2 — Setup VPS Baru

### 2.1 Spesifikasi VPS yang Direkomendasikan

| Komponen | Minimum | Rekomendasi |
|---|---|---|
| OS | Ubuntu 22.04 LTS | Ubuntu 24.04 LTS |
| RAM | 2 GB | 4 GB |
| CPU | 2 vCPU | 4 vCPU |
| Storage | 20 GB SSD | 40 GB SSD |
| Bandwidth | 1 TB/bln | 2 TB/bln |

### 2.2 Install Paket yang Dibutuhkan

```bash
# Update sistem
sudo apt update && sudo apt upgrade -y

# Install Nginx
sudo apt install -y nginx

# Install PHP 8.1 dan ekstensi yang dibutuhkan
sudo apt install -y \
  php8.1-cli \
  php8.1-fpm \
  php8.1-mysql \
  php8.1-curl \
  php8.1-gd \
  php8.1-mbstring \
  php8.1-xml \
  php8.1-zip \
  php8.1-opcache \
  php8.1-readline

# Install MariaDB 10.11
sudo apt install -y mariadb-server

# Install Node.js 22
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

# Install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Install Git
sudo apt install -y git
```

### 2.3 Konfigurasi MariaDB

```bash
# Amankan instalasi MariaDB
sudo mysql_secure_installation

# Buat user database NOS
sudo mysql -u root -p << 'EOF'
CREATE USER 'nos_app'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_BARU';
GRANT ALL PRIVILEGES ON `nos_%`.* TO 'nos_app'@'localhost';
FLUSH PRIVILEGES;
EOF
```

> **Catatan:** Gunakan password baru yang kuat, berbeda dari VPS lama.

### 2.4 Clone Repository

```bash
# Buat direktori
sudo mkdir -p /var/www/nos
sudo chown ubuntu:ubuntu /var/www/nos

# Clone repo
git clone https://github.com/dedisukmana12/nalarist-OS /var/www/nos

# Install Composer dependencies
cd /var/www/nos
composer install --no-dev --optimize-autoloader

# Install Node dependencies dan build frontend
npm --prefix /var/www/nos/frontend install
npm --prefix /var/www/nos/frontend run build
```

---

## Bagian 3 — Pindahkan Data dari VPS Lama

### 3.1 Transfer Database

**Di VPS lama** — kirim backup ke VPS baru:
```bash
# Ganti YOUR_NEW_VPS_IP dengan IP VPS baru
rsync -avz /var/www/nos/storage/backups/ \
  ubuntu@YOUR_NEW_VPS_IP:/tmp/nos_db_backups/
```

**Di VPS baru** — restore semua database:
```bash
# Restore database master
mysql -u nos_app -p nos_saas_master < /tmp/nos_db_backups/nos_saas_master_*.sql

# Restore semua database tenant (ulangi untuk setiap file nos_t_*.sql)
for f in /tmp/nos_db_backups/nos_t_*.sql; do
  DBNAME=$(basename "$f" .sql | sed 's/_[0-9]*$//')
  mysql -u nos_app -p -e "CREATE DATABASE IF NOT EXISTS \`$DBNAME\`"
  mysql -u nos_app -p "$DBNAME" < "$f"
  echo "Restored: $DBNAME"
done
```

### 3.2 Transfer File Upload Tenant

**Di VPS lama:**
```bash
rsync -avz /tmp/nos_storage_backup.tar.gz \
  ubuntu@YOUR_NEW_VPS_IP:/tmp/
```

**Di VPS baru:**
```bash
cd /
tar -xzf /tmp/nos_storage_backup.tar.gz
```

---

## Bagian 4 — Konfigurasi VPS Baru

### 4.1 Buat File `.env`

```bash
# Buat file .env baru
nano /var/www/nos/.env
```

Paste isi `.env` dari VPS lama, lalu **sesuaikan nilai berikut**:

```bash
# Jika domain berubah — update semua variabel domain
NOS_SAAS_BASE_DOMAIN=domain-baru.anda.com
NOS_OWNER_DOMAIN=owner.domain-baru.anda.com
NOS_PLATFORM_URL=https://domain-baru.anda.com
NOS_LANDING_DOMAIN=domain-baru.anda.com
NOS_PLATFORM_HOSTS=domain-baru.anda.com,www.domain-baru.anda.com
NOS_DEMO_URL=https://demo.domain-baru.anda.com/auth
NOS_DEMO_HOST=demo.domain-baru.anda.com

# Update password DB jika diganti di langkah 2.3
NOS_DB_PASS=PASSWORD_BARU_YANG_ANDA_SET

# Semua variabel lain (encryption keys, R2, GitHub PAT) TIDAK perlu diubah
```

Atur permission file `.env`:
```bash
chmod 640 /var/www/nos/.env
chown ubuntu:www-data /var/www/nos/.env
```

### 4.2 Konfigurasi Nginx

```bash
sudo nano /etc/nginx/sites-available/nos
```

Contoh konfigurasi (sesuaikan domain):

```nginx
server {
    listen 80;
    server_name domain-baru.anda.com *.domain-baru.anda.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    server_name domain-baru.anda.com *.domain-baru.anda.com;

    root /var/www/nos;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/domain-baru.anda.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/domain-baru.anda.com/privkey.pem;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

```bash
# Aktifkan konfigurasi
sudo ln -s /etc/nginx/sites-available/nos /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### 4.3 Setup SSL dengan Let's Encrypt

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d domain-baru.anda.com -d *.domain-baru.anda.com
```

### 4.4 Permission Direktori

```bash
# Set permission yang benar
find /var/www/nos/app -type f -exec chmod 644 {} \;
find /var/www/nos/app -type d -exec chmod 755 {} \;

sudo chown -R ubuntu:www-data /var/www/nos/storage/
chmod -R 775 /var/www/nos/storage/

sudo chown -R ubuntu:www-data /var/www/nos/application/logs/
chmod -R 775 /var/www/nos/application/logs/
```

### 4.5 Setup Node.js wa_bridge (Opsional)

Jika menggunakan WhatsApp bridge:

```bash
cd /var/www/nos/wa_bridge
npm install

# Jalankan sebagai service
sudo nano /etc/systemd/system/nos-wa-bridge.service
```

```ini
[Unit]
Description=NOS WhatsApp Bridge
After=network.target

[Service]
Type=simple
User=ubuntu
WorkingDirectory=/var/www/nos/wa_bridge
ExecStart=/usr/bin/node server.js
Restart=on-failure
RestartSec=10

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable nos-wa-bridge
sudo systemctl start nos-wa-bridge
```

---

## Bagian 5 — Update GitHub Secrets

Satu secret perlu diupdate jika domain berubah:

Buka: `https://github.com/dedisukmana12/nalarist-OS/settings/secrets/actions`

| Secret | Nilai Baru |
|---|---|
| `NOS_CALLBACK_URL` | `https://domain-baru.anda.com/api/v1/android/build-callback` |

Secret lain (R2, keystore Android) **tidak perlu diubah**.

---

## Bagian 6 — Verifikasi Akhir

### 6.1 Jalankan Verification Gate

```bash
bash /var/www/nos/scripts/verify_nos.sh
```

Harus EXIT 0 sebelum dinyatakan selesai.

### 6.2 Smoke Test Manual

```bash
# Muat domain dari .env
source /var/www/nos/.env

# Test landing page
curl -sk -o /dev/null -w "%{http_code}" https://${NOS_LANDING_DOMAIN}/app/public/landing
# Harus: 200

# Test owner cockpit
curl -sk -o /dev/null -w "%{http_code}" https://${NOS_OWNER_DOMAIN}/app/saasowner
# Harus: 200

# Test branding API (Android)
curl -sk https://${NOS_DEMO_HOST}/api/v1/public/branding | python3 -m json.tool
# Harus: JSON dengan nama_sekolah, warna_primer, dll

# Test endpoint legacy diblokir
curl -sk -o /dev/null -w "%{http_code}" https://${NOS_LANDING_DOMAIN}/install
# Harus: 410
```

### 6.3 Checklist Final

- [ ] `verify_nos.sh` EXIT 0
- [ ] Landing page terbuka di browser
- [ ] Login berhasil di salah satu tenant
- [ ] API branding `/api/v1/public/branding` mengembalikan data
- [ ] Endpoint `/install` mengembalikan 410
- [ ] Tidak ada error di `/var/log/nginx/error.log`
- [ ] Tidak ada error di `/var/www/nos/application/logs/`
- [ ] wa_bridge berjalan (jika dipakai)

---

## Bagian 7 — Setelah Migrasi Selesai

### Matikan VPS Lama
Jangan langsung hapus — tunggu 1–2 minggu untuk memastikan tidak ada masalah di VPS baru. Setelah yakin stabil, baru hapus VPS lama.

### Update DNS
Arahkan domain ke IP VPS baru:
```
A record: domain-baru.anda.com → IP_VPS_BARU
A record: *.domain-baru.anda.com → IP_VPS_BARU (wildcard, jika tersedia)
```

---

## Ringkasan Cepat (TL;DR)

```
VPS LAMA:
1. backup_all_tenants.sh
2. tar storage/tenants/ + uploads/
3. catat isi .env
4. catat konfigurasi Nginx

VPS BARU:
1. apt install nginx php8.1-fpm mariadb-server nodejs
2. git clone repo
3. composer install + npm run build
4. restore database
5. restore storage/
6. buat .env (paste dari lama, update domain & DB password)
7. konfigurasi Nginx + SSL
8. verify_nos.sh → harus EXIT 0

GITHUB:
1. update NOS_CALLBACK_URL jika domain berubah
```

---

*Dokumen ini dibuat 2026-12-10. Update dokumen ini setiap kali ada perubahan infrastruktur signifikan.*
