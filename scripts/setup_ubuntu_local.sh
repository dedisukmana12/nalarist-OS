#!/usr/bin/env bash
# ==============================================================================
# NOS (Nalarist Operating System) — Ubuntu Local Server Setup Script
# Mereplikasi stack server produksi (Ubuntu 24.04 + Nginx + PHP 8.1-FPM + MariaDB)
# untuk dijalankan secara lokal di laptop Ubuntu Anda (http://nos.local).
#
# Cara pakai di laptop Ubuntu Anda:
#   git clone https://github.com/dedisukmana12/nalarist-OS.git /var/www/nos
#   cd /var/www/nos
#   sudo bash scripts/setup_ubuntu_local.sh
# ==============================================================================

set -euo pipefail

APP_DIR="/var/www/nos"
DOMAIN="nos.local"
DB_NAME="nos_staging"
DB_MASTER="nos_saas_master"
DB_USER="nos_app"
DB_PASS="nos_local_pass_2026"

if [ "$EUID" -ne 0 ]; then
  echo "[ERROR] Jalankan script ini dengan sudo: sudo bash scripts/setup_ubuntu_local.sh"
  exit 1
fi

echo "=== [1/6] Update apt & Install Paket Dasar + PPA PHP 8.1 ==="
apt-get update -y
apt-get install -y software-properties-common curl git unzip nginx mariadb-server
add-apt-repository -y ppa:ondrej/php
apt-get update -y

echo "=== [2/6] Install PHP 8.1-FPM & Ekstensi Wajib NOS ==="
apt-get install -y \
  php8.1-fpm php8.1-cli php8.1-mysql php8.1-mbstring php8.1-xml \
  php8.1-zip php8.1-gd php8.1-curl php8.1-intl php8.1-opcache

echo "=== [3/6] Konfigurasi MariaDB (User & Database Lokal) ==="
systemctl enable --now mariadb
mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS \`${DB_MASTER}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON \`${DB_MASTER}\`.* TO '${DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON \`nos_%\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL

echo "=== [4/6] Konfigurasi .env & Permission Folder ==="
if [ ! -f "${APP_DIR}/.env" ]; then
  cat > "${APP_DIR}/.env" <<EOF
# NOS Local Ubuntu Server Configuration
NOS_SAAS_ENABLED=false
NOS_SAAS_BASE_DOMAIN=${DOMAIN}
NOS_OWNER_DOMAIN=owner.${DOMAIN}

NOS_DB_HOST=localhost
NOS_DB_USER=${DB_USER}
NOS_DB_PASS=${DB_PASS}
NOS_MASTER_DB=${DB_MASTER}
NOS_DEFAULT_DB=${DB_NAME}
EOF
  echo "[OK] File ${APP_DIR}/.env dibuat."
else
  echo "[SKIP] File ${APP_DIR}/.env sudah ada (tidak ditimpa)."
fi

mkdir -p "${APP_DIR}/application/cache/sessions" "${APP_DIR}/uploads" "${APP_DIR}/backups"
chown -R "${SUDO_USER:-$USER}":www-data "${APP_DIR}"
chmod -R 775 "${APP_DIR}/application/cache" "${APP_DIR}/uploads" "${APP_DIR}/backups"

echo "=== [5/6] Konfigurasi Nginx VirtualHost (${DOMAIN}) ==="
cat > /etc/nginx/sites-available/nos-local <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name ${DOMAIN} *.${DOMAIN} localhost;

    root ${APP_DIR};
    index index.php index.html index.htm;

    client_max_body_size 100M;

    location ^~ /docs/ { deny all; }
    location ~* ^/uploads/.*\.php\$ { deny all; }
    location ~ /\.(ht|git|env) { deny all; }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 180s;
    }

    location ~* ^/assets/.*\.(css|js|jpg|jpeg|png|gif|ico|svg|woff|woff2|ttf|eot|webp)\$ {
        expires 1h;
        access_log off;
        try_files \$uri =404;
    }
}
NGINX

ln -sf /etc/nginx/sites-available/nos-local /etc/nginx/sites-enabled/nos-local
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl enable --now php8.1-fpm nginx
systemctl reload php8.1-fpm nginx

echo "=== [6/6] Tambah Domain Lokal ke /etc/hosts ==="
if ! grep -q "${DOMAIN}" /etc/hosts; then
  echo "127.0.0.1 ${DOMAIN} owner.${DOMAIN} demo.${DOMAIN}" >> /etc/hosts
fi

echo ""
echo "================================================================="
echo " SELESAI! Server Ubuntu Lokal NOS Siap Digunakan."
echo " URL      : http://${DOMAIN}"
echo " DB Name  : ${DB_NAME}"
echo " DB User  : ${DB_USER}"
echo " DB Pass  : ${DB_PASS}"
echo ""
echo " Langkah selanjutnya (import database dari server produksi):"
echo "   gunzip -c nos_staging.sql.gz | mysql -u ${DB_USER} -p'${DB_PASS}' ${DB_NAME}"
echo "   php ${APP_DIR}/scripts/seed_roadmap_demo.php ${DB_NAME}"
echo "================================================================="
