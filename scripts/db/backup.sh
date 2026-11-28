#!/usr/bin/env bash
#
# AP-2: database backup via pg_dump. Restorable with scripts/db/restore.sh.
#
# Usage: DATABASE_URL="postgresql://user:pass@host:5432/db" ./scripts/db/backup.sh [output-dir]
#
# The dump uses pg_dump's custom format (-Fc) for selective restores.
# The actual execution of a backup/restore drill against production is an
# operator task (docs/FINAL_TASKS_HUMAN.md, H-5).
set -euo pipefail

output_dir="${1:-./var/backups}"
url="${DATABASE_URL:?DATABASE_URL must be set (postgresql://user:pass@host:5432/db)}"

if [[ "$url" != postgresql://* && "$url" != postgres://* ]]; then
    echo "ERROR: DATABASE_URL must be a PostgreSQL DSN for pg_dump." >&2
    exit 1
fi

command -v pg_dump >/dev/null || { echo "ERROR: pg_dump not found." >&2; exit 1; }

host=$(printf '%s' "$url" | sed -E 's#^[a-z]+://[^@]*@##; s#/.*##; s#:.*##')
port=$(printf '%s' "$url" | sed -nE 's#^[a-z]+://[^@]*@[^:]*:([0-9]+).*#\1#p')
user=$(printf '%s' "$url" | sed -E 's#^[a-z]+://([^:]+):.*#\1#')
db=$(printf '%s' "$url" | sed -E 's#.*/([^/?]+)(\?.*)?$#\1#')
password=$(printf '%s' "$url" | sed -nE 's#^[a-z]+://[^:]+:([^@]*)@.*#\1#p')

[[ -n "$port" ]] || port=5432
if [[ -z "$host" || -z "$user" || -z "$db" ]]; then
    echo "ERROR: Could not parse DATABASE_URL." >&2
    exit 1
fi

mkdir -p "$output_dir"
timestamp=$(date -u +%Y%m%dT%H%M%SZ)
target="$output_dir/yourtrip-$timestamp.dump"

PGPASSWORD="$password" pg_dump \
    --host="$host" --port="$port" --username="$user" \
    --format=custom --no-owner --no-privileges \
    --file="$target" "$db"

echo "Backup written: $target ($(du -h "$target" | cut -f1))"
echo "Keep backups encrypted and access-restricted; never commit them to the repository."
