#!/usr/bin/env sh
set -eu

stamp="$(date -u +%Y%m%dT%H%M%SZ)"
backup_dir="${BACKUP_DIR:-backups}"
mkdir -p "$backup_dir"

docker compose exec -T db sh -c 'pg_dump --clean --if-exists --no-owner --no-privileges -U "$POSTGRES_USER" "$POSTGRES_DB"' > "$backup_dir/database-$stamp.sql"
docker compose exec -T app tar -czf - -C storage/app/public . > "$backup_dir/uploads-$stamp.tar.gz"

printf 'Copias creadas en %s\n' "$backup_dir"
