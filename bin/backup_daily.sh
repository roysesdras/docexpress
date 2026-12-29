#!/usr/bin/env bash
# Sauvegarde quotidienne DocExpress (Base MariaDB + logos utilisateurs + rotation 14 jours)
# Complète la sauvegarde globale VPS (/usr/local/bin/backup-all.sh à 02:00)

set -euo pipefail

BACKUP_ROOT="/home/roys/backups/docexpress"
DB_DIR="${BACKUP_ROOT}/db"
MEDIA_DIR="${BACKUP_ROOT}/storage"
WEB_ROOT="/var/www/docexpress"
DB_CONTAINER="docexpress_db"
DB_NAME="docexpress"
RETENTION_DAYS=14

DATE_TAG="$(date +%Y-%m-%d_%H%M)"
mkdir -p "$DB_DIR" "$MEDIA_DIR"
chmod 700 "$BACKUP_ROOT"

DB_FILE="${DB_DIR}/${DB_NAME}_${DATE_TAG}.sql.gz"
LOGOS_FILE="${MEDIA_DIR}/logos_${DATE_TAG}.tar.gz"

# 1. Dump MariaDB compressé (utilise la variable interne du conteneur, aucun mot de passe en dur)
docker exec "$DB_CONTAINER" sh -c 'mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" --single-transaction --quick --routines --triggers --hex-blob --default-character-set=utf8mb4 "'"$DB_NAME"'"' \
    | gzip -9 > "$DB_FILE"

# 2. Vérification d'intégrité gzip
if ! gzip -t "$DB_FILE" 2>/dev/null; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] ERREUR : archive SQL invalide ($DB_FILE)" >&2
    rm -f "$DB_FILE"
    exit 1
fi

# 3. Archive des logos et signatures utilisateurs
if [ -d "${WEB_ROOT}/storage/logos" ]; then
    tar -czf "$LOGOS_FILE" -C "${WEB_ROOT}/storage" logos
fi

# 4. Rotation (conservation 14 jours)
find "$DB_DIR" -type f -name "*.sql.gz" -mtime +${RETENTION_DAYS} -delete 2>/dev/null || true
find "$MEDIA_DIR" -type f -name "*.tar.gz" -mtime +${RETENTION_DAYS} -delete 2>/dev/null || true

DB_SIZE=$(du -h "$DB_FILE" | cut -f1)
echo "[$(date '+%Y-%m-%d %H:%M:%S')] OK : SQL=${DB_SIZE} (${DB_FILE})"
