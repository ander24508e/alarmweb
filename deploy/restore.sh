#!/usr/bin/env sh
set -eu

if [ "$#" -ne 2 ]; then
    printf 'Uso: CONFIRM_RESTORE=yes sh deploy/restore.sh <base.sql> <uploads.tar.gz>\n' >&2
    exit 2
fi

if [ "${CONFIRM_RESTORE:-}" != "yes" ]; then
    printf 'La restauración reemplaza los datos actuales de PostgreSQL. Define CONFIRM_RESTORE=yes para continuar.\n' >&2
    exit 2
fi

database_backup="$1"
uploads_backup="$2"
[ -f "$database_backup" ] && [ -f "$uploads_backup" ] || {
    printf 'No se encontraron los dos archivos de respaldo.\n' >&2
    exit 2
}

docker compose exec -T app php artisan down
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" "$POSTGRES_DB"' < "$database_backup"
docker compose exec -T app tar -xzf - -C storage/app/public < "$uploads_backup"
docker compose exec -T app php artisan optimize:clear
docker compose exec -T app php artisan up

printf 'Restauración completada.\n'
