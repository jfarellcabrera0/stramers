#!/bin/sh
# Restaura una copia de Stramers en una base NUEVA y muestra las filas por tabla (CAP17-F01-AC04). POSIX sh.
#
# Uso:  restore.sh <copia.sql.gz> <base-nueva>
#
# Nunca toca la base viva: la base de destino no puede existir (se crea aquí) y no puede llamarse como
# $PGDATABASE salvo con RESTORE_ALLOW_LIVE=yes (para el reemplazo manual de deploy/README.md; aun así
# falla si esa base ya existe). Conexión por las variables estándar de libpq (PGHOST, PGPORT, PGUSER,
# PGPASSWORD); se conecta a la base `postgres` para crear la nueva.
set -eu

file="${1:-}"; target="${2:-}"
die() { echo "restore: ERROR: $*" >&2; exit 1; }
[ -n "$file" ] && [ -n "$target" ] || die "uso: restore.sh <copia.sql.gz> <base-nueva>"
[ -f "$file" ] || die "no existe $file"
case "$target" in
    *[!a-zA-Z0-9_]*) die "el nombre de la base solo admite letras, números y _" ;;
esac
if [ "$target" = "${PGDATABASE:-}" ] && [ "${RESTORE_ALLOW_LIVE:-no}" != "yes" ]; then
    die "'$target' es la base viva; restaura en otra y sigue deploy/README.md"
fi
gzip -t "$file" || die "$file no es un gzip válido"

echo "restore: creando la base $target"
psql -X -q -v ON_ERROR_STOP=1 -d postgres -c "CREATE DATABASE \"$target\"" \
    || die "no se pudo crear $target (¿ya existe?). No se ha tocado nada"

echo "restore: cargando $file"
if ! gzip -dc "$file" | psql -X -q -v ON_ERROR_STOP=1 --single-transaction -d "$target" >/dev/null; then
    die "la carga falló; la base $target queda para inspección (bórrala con DROP DATABASE $target)"
fi

echo "restore: filas por tabla en $target"
psql -X -At -d "$target" -F ' ' -c "
  SELECT relname, (xpath('/row/c/text()',
           query_to_xml(format('SELECT count(*) AS c FROM %I.%I', schemaname, relname), false, true, '')))[1]::text
  FROM pg_stat_user_tables ORDER BY relname"
echo "restore: hecho"
