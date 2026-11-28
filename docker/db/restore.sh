#!/bin/sh
# Restore a YourTrip PostgreSQL backup created by docker/db/backup.sh.
#
# Usage: docker compose exec database sh /restore.sh /backups/yourtrip-<stamp>.dump.gz
# WARNING: replaces the current database content. Always test restores against
# a separate database/instance first and keep a fresh backup before restoring.
set -eu

: "${POSTGRES_DB:?POSTGRES_DB not set}"
: "${POSTGRES_USER:?POSTGRES_USER not set}"

if [ "$#" -ne 1 ]; then
    echo "Usage: $0 <backup-file.dump.gz>" >&2
    exit 1
fi

BACKUP_FILE="$1"
[ -f "$BACKUP_FILE" ] || { echo "Backup file not found: $BACKUP_FILE" >&2; exit 1; }

echo "Restoring $BACKUP_FILE into database ${POSTGRES_DB} …"
gunzip -c "$BACKUP_FILE" | pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists
echo "Restore finished. Verify the application (bin/console app:deployment:check, /health)."
