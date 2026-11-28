#!/usr/bin/env bash
#
# AP-2: database restore from a pg_dump custom-format backup created by
# scripts/db/backup.sh.
#
# Usage: DATABASE_URL="postgresql://user:pass@host:5432/db" ./scripts/db/restore.sh <file.dump> [--fresh]
#
# --fresh drops the target database first (destructive; requires createdb
# rights). Without it, the restore expects an empty target database.
# Restores into production require explicit operator approval.
set -euo pipefail

dump_file="${1:?Usage: restore.sh <file.dump> [--fresh]}"
fresh="${2:-}"
url="${DATABASE_URL:?DATABASE_URL must be set (postgresql://user:pass@host:5432/db)}"

if [[ "$url" != postgresql://* && "$url" != postgres://* ]]; then
    echo "ERROR: DATABASE_URL must be a PostgreSQL DSN for pg_restore." >&2
    exit 1
fi

command -v pg_restore >/dev/null || { echo "ERROR: pg_restore not found." >&2; exit 1; }
[[ -f "$dump_file" ]] || { echo "ERROR: dump file not found: $dump_file" >&2; exit 1; }

host=$(printf '%s' "$url" | sed -E 's#^[a-z]+://[^@]*@##; s#/.*##; s#:.*##')
port=$(printf '%s' "$url" | sed -nE 's#^[a-z]+://[^@]*@[^:]*:([0-9]+).*#\1#p')
user=$(printf '%s' "$url" | sed -E 's#^[a-z]+://([^:]+):.*#\1#')
db=$(printf '%s' "$url" | sed -E 's#.*/([^/?]+)(\?.*)?$#\1#')
password=$(printf '%s' "$url" | sed -nE 's#^[a-z]+://[^:]+:([^@]*)@.*#\1#p')

[[ -n "$port" ]] || port=5432

if [[ "$fresh" == "--fresh" ]]; then
    echo "Dropping and recreating target database '$db'..."
    PGPASSWORD="$password" psql --host="$host" --port="$port" --username="$user" --dbname=postgres \
        --command="SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = '$db';"
    PGPASSWORD="$password" psql --host="$host" --port="$port" --username="$user" --dbname=postgres \
        --command="DROP DATABASE IF EXISTS \"$db\";"
    PGPASSWORD="$password" psql --host="$host" --port="$port" --username="$user" --dbname=postgres \
        --command="CREATE DATABASE \"$db\";"
fi

PGPASSWORD="$password" pg_restore \
    --host="$host" --port="$port" --username="$user" \
    --dbname="$db" --no-owner --no-privileges --if-exists --clean --verbose \
    "$dump_file"

echo "Restore finished. Verify with: php bin/console doctrine:schema:validate"
