#!/usr/bin/env bash
# Prueba de ida y vuelta de la copia (CAP17-F01-AC04): crea datos en una base de pruebas, ejecuta
# backup.sh, restaura con restore.sh en OTRA base y compara el número de filas por tabla.
# Necesita un Postgres desechable y las variables PGHOST, PGPORT, PGUSER y PGPASSWORD (superusuario del
# servicio). NUNCA lo apuntes a una base real: crea y borra bases `stramers_bk_*`.
set -euo pipefail

root="$(cd "$(dirname "$0")/../.." && pwd)"
backup="$root/deploy/k8s/base/backup/backup.sh"
restore="$root/deploy/k8s/base/backup/restore.sh"
[ -x "$backup" ] || { echo "FALLO: no existe o no es ejecutable $backup" >&2; exit 1; }
[ -x "$restore" ] || { echo "FALLO: no existe o no es ejecutable $restore" >&2; exit 1; }
: "${PGHOST:?}" "${PGUSER:?}" "${PGPASSWORD:?}"

suffix="$$"
src="stramers_bk_src_$suffix"
dst="stramers_bk_dst_$suffix"
dir="$(mktemp -d)"
cleanup() {
    psql -X -q -d postgres -c "DROP DATABASE IF EXISTS \"$src\"" -c "DROP DATABASE IF EXISTS \"$dst\"" >/dev/null 2>&1 || true
    rm -rf "$dir"
}
trap cleanup EXIT

psql -X -q -v ON_ERROR_STOP=1 -d postgres -c "CREATE DATABASE \"$src\""
psql -X -q -v ON_ERROR_STOP=1 -d "$src" <<'SQL'
CREATE TABLE users (id serial PRIMARY KEY, nick text NOT NULL);
CREATE TABLE cards (id serial PRIMARY KEY, owner_id int REFERENCES users(id), payload jsonb);
CREATE TABLE empty_table (id int);
INSERT INTO users (nick) SELECT 'jugador' || g FROM generate_series(1, 25) g;
INSERT INTO cards (owner_id, payload) SELECT (g % 25) + 1, jsonb_build_object('n', g, 'txt', 'ñandú ''x'' ' || g) FROM generate_series(1, 300) g;
SQL

count_rows() { # $1 = base. Una línea "tabla filas" por tabla.
    psql -X -At -F ' ' -d "$1" -c "
      SELECT relname, (xpath('/row/c/text()',
               query_to_xml(format('SELECT count(*) AS c FROM %I.%I', schemaname, relname), false, true, '')))[1]::text
      FROM pg_stat_user_tables ORDER BY relname"
}

env PGDATABASE="$src" BACKUP_DIR="$dir" "$backup"

files=("$dir"/stramers-????????.sql.gz)
[ "${#files[@]}" -eq 1 ] && [ -f "${files[0]}" ] || { echo "FALLO: se esperaba exactamente una copia en $dir" >&2; exit 1; }
[ "$(stat -c %a "${files[0]}")" = "600" ] || { echo "FALLO: la copia no tiene permisos 600" >&2; exit 1; }
if compgen -G "$dir/.stramers-*" >/dev/null; then echo "FALLO: quedó un temporal" >&2; exit 1; fi

env PGDATABASE="$src" "$restore" "${files[0]}" "$dst" >/dev/null

expected="$(count_rows "$src")"
actual="$(count_rows "$dst")"
echo "origen:"; echo "$expected"
if [ "$expected" != "$actual" ]; then
    echo "FALLO: el número de filas por tabla difiere. Restaurado:" >&2; echo "$actual" >&2; exit 1
fi
for want in '^users 25$' '^cards 300$' '^empty_table 0$'; do
    grep -q "$want" <<<"$actual" || { echo "FALLO: falta el recuento $want" >&2; exit 1; }
done

# Salvaguardas: restaurar sobre una base que existe, o sobre la viva, debe fallar sin tocar nada.
if env PGDATABASE="$src" "$restore" "${files[0]}" "$dst" >/dev/null 2>&1; then echo "FALLO: restauró sobre una base existente" >&2; exit 1; fi
if env PGDATABASE="$src" "$restore" "${files[0]}" "$src" >/dev/null 2>&1; then echo "FALLO: restauró sobre la base viva" >&2; exit 1; fi

# Si pg_dump falla (base inexistente) el script falla y no deja ninguna copia nueva.
rm -f "${files[0]}"
if env PGDATABASE="no_existe_$suffix" BACKUP_DIR="$dir" "$backup" >/dev/null 2>&1; then echo "FALLO: backup.sh no falló con una base inexistente" >&2; exit 1; fi
if compgen -G "$dir/*stramers-*" >/dev/null; then echo "FALLO: un volcado fallido dejó ficheros" >&2; exit 1; fi

echo "OK: copia y restauración coinciden"
