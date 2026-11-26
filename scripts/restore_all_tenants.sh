#!/usr/bin/env bash
set -euo pipefail

# NOS Multi-Tenant SaaS Restore Script (run on new VPS)
ARCHIVE="${1:?Usage: $0 /path/to/nos_saas_backup_YYYYMMDD_HHMMSS.tar.gz}"
APP_DIR="/var/www/nos"
TMP_DIR="/tmp/nos_restore_$$"

mkdir -p "${TMP_DIR}"
tar -xzf "${ARCHIVE}" -C "${TMP_DIR}"

cp -f "${TMP_DIR}/.env" "${APP_DIR}/.env"
mkdir -p "${APP_DIR}/uploads" "${APP_DIR}/wa_bridge/auth_info"
cp -a "${TMP_DIR}/uploads/." "${APP_DIR}/uploads/"
cp -a "${TMP_DIR}/wa_bridge/auth_info/." "${APP_DIR}/wa_bridge/auth_info/"

source "${APP_DIR}/.env"
for SQL in "${TMP_DIR}"/db/*.sql; do
    DB="$(basename "${SQL}" .sql)"
    echo "Restoring database: ${DB}"
    mysql -h "${NOS_DB_HOST}" -u "${NOS_DB_USER}" -p"${NOS_DB_PASS}" -e "CREATE DATABASE IF NOT EXISTS \`${DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    mysql -h "${NOS_DB_HOST}" -u "${NOS_DB_USER}" -p"${NOS_DB_PASS}" "${DB}" < "${SQL}"
done

rm -rf "${TMP_DIR}"
echo "Restore complete!"
