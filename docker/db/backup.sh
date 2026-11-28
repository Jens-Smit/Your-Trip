#!/bin/sh
# PostgreSQL backup script for YourTrip (run inside the database container or
# any host with pg_dump). Backups are written to /backups (bind-mounted volume).
#
# Usage: docker compose exec database sh /backup.sh
# Cron example (host): 15 3 * * * docker compose exec -T database sh /backup.sh
set -eu

: "${POSTGRES_DB:?POSTGRES_DB not set}"
: "${POSTGRES_USER:?POSTGRES_USER not set}"
: "${BACKUP_DIR:=/backups}"
: "${BACKUP_RETENTION_DAYS:=14}"

mkdir -p "$BACKUP_DIR"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
TARGET="$BACKUP_DIR/yourtrip-${STAMP}.dump.gz"

pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc | gzip -9 > "$TARGET"
chmod 600 "$TARGET"
echo "Backup created: $TARGET"

# Retention: keep the newest files within the retention window, drop the rest
find "$BACKUP_DIR" -name 'yourtrip-*.dump.gz' -type f -mtime "+$BACKUP_RETENTION_DAYS" -delete
echo "Backups older than $BACKUP_RETENTION_DAYS days were removed."
