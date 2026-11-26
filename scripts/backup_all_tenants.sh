#!/usr/bin/env bash
set -euo pipefail

# NOS Multi-Tenant SaaS Backup Script (for moving VPS in < 30 mins)
APP_DIR="/var/www/nos"
OUT_DIR="${1:-/tmp/nos_backups}"
STAMP="$(date +%Y%m%d_%H%M%S)"
WORK="${OUT_DIR}/nos_bundle_${STAMP}"

mkdir -p "${WORK}/db"
source "${APP_DIR}/.env"

echo "[1/3] Dumping master & tenant databases..."
mysqldump -h "${NOS_DB_HOST}" -u "${NOS_DB_USER}" -p"${NOS_DB_PASS}" "${NOS_MASTER_DB}" > "${WORK}/db/${NOS_MASTER_DB}.sql"
DBS=$(mysql -h "${NOS_DB_HOST}" -u "${NOS_DB_USER}" -p"${NOS_DB_PASS}" -N -e "SHOW DATABASES LIKE 'nos_t_%';" && echo "${NOS_DEFAULT_DB}")
for DB in ${DBS}; do
    echo "  -> ${DB}"
    mysqldump -h "${NOS_DB_HOST}" -u "${NOS_DB_USER}" -p"${NOS_DB_PASS}" "${DB}" > "${WORK}/db/${DB}.sql"
done

echo "[2/3] Archiving tenant uploads, WA sessions & .env..."
tar -czf "${OUT_DIR}/nos_saas_backup_${STAMP}.tar.gz" -C "${WORK}" db \
    -C "${APP_DIR}" .env uploads wa_bridge/auth_info

rm -rf "${WORK}"
echo "[3/3] Done: ${OUT_DIR}/nos_saas_backup_${STAMP}.tar.gz"
