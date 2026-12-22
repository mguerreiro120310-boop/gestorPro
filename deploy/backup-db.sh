#!/usr/bin/env bash
# Script de backup diário do banco de dados MySQL do GestorPro (executar via cron)
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-/var/backups/gestorpro}"
DB_NAME="${DB_DATABASE:-gestorpro}"
DB_USER="${DB_USERNAME:-root}"
DB_PASS="${DB_PASSWORD:-}"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

mkdir -p "$BACKUP_DIR"
MYSQL_PWD="$DB_PASS" mysqldump --single-transaction --routines --triggers -u "$DB_USER" "$DB_NAME" \
  | gzip > "${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

# Mantém os últimos 14 dias de backups
find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +14 -delete
echo "Backup concluído: ${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"
