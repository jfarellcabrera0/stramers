#!/usr/bin/env bash
# Prueba de la retención de backup.sh con ficheros falsos y fechas falsas (CAP17-F01-AC04). No necesita Postgres.
set -euo pipefail

root="$(cd "$(dirname "$0")/../.." && pwd)"
backup="$root/deploy/k8s/base/backup/backup.sh"
[ -x "$backup" ] || { echo "FALLO: no existe o no es ejecutable $backup" >&2; exit 1; }

fail=0
bad() { echo "FALLO: $*" >&2; fail=1; }
tmpdirs=()
trap 'rm -rf "${tmpdirs[@]}"' EXIT
newdir() { d="$(mktemp -d)"; tmpdirs+=("$d"); echo "$d"; }
mk() { # mk <dir> <nombre> <antigüedad, p. ej. "15 days ago">
    echo fake > "$1/$2"; touch -d "$3" "$1/$2"
}
prune() { BACKUP_DIR="$1" "$backup" prune >/dev/null; }

# 1. Borra los de más de 14 días; conserva los de 14 o menos (con margen de una hora: el tiempo sigue corriendo mientras corre el test) y la recién creada.
d="$(newdir)"
mk "$d" stramers-20200101.sql.gz "400 days ago"
mk "$d" stramers-20200102.sql.gz "337 hours ago"   # 14 días y 1 hora: pasa del límite
mk "$d" stramers-20200103.sql.gz "335 hours ago"   # 13 días y 23 horas: dentro, con una hora de margen
mk "$d" stramers-20200104.sql.gz "13 days ago"
mk "$d" stramers-20200105.sql.gz "1 minute ago"
mk "$d" notas.txt "400 days ago"                       # ajeno: no casa con el patrón
mk "$d" stramers-20200106.sql.gz.bak "400 days ago"    # ajeno
mk "$d" .stramers-x.sql.gz.tmp.1 "400 days ago"         # temporal: no es una copia
prune "$d"
[ ! -e "$d/stramers-20200101.sql.gz" ] || bad "no borró la de 400 días"
[ ! -e "$d/stramers-20200102.sql.gz" ] || bad "no borró la de 14 días y 1 hora"
[ -e "$d/stramers-20200103.sql.gz" ] || bad "borró la de 13 días y 23 horas"
[ -e "$d/stramers-20200104.sql.gz" ] || bad "borró la de 13 días"
[ -e "$d/stramers-20200105.sql.gz" ] || bad "borró la recién creada"
[ -e "$d/notas.txt" ] && [ -e "$d/stramers-20200106.sql.gz.bak" ] && [ -e "$d/.stramers-x.sql.gz.tmp.1" ] || bad "borró ficheros ajenos"

# 2. Directorio vacío: no falla ni borra nada.
d="$(newdir)"
prune "$d" || bad "falló con el directorio vacío"
[ -z "$(ls -A "$d")" ] || bad "el directorio vacío cambió"

# 3. Todas antiguas (hora del sistema o montaje dudosos): no se borra ninguna.
d="$(newdir)"
mk "$d" stramers-20200101.sql.gz "40 days ago"
mk "$d" stramers-20200102.sql.gz "30 days ago"
prune "$d"
[ -e "$d/stramers-20200101.sql.gz" ] && [ -e "$d/stramers-20200102.sql.gz" ] || bad "borró todas las copias cuando ninguna era reciente"

# 4. Una copia con fecha futura (hora del sistema mal puesta): no se borra nada.
d="$(newdir)"
mk "$d" stramers-20200101.sql.gz "40 days ago"
mk "$d" stramers-20200102.sql.gz "5 days ago"
mk "$d" stramers-20990101.sql.gz "now + 10 days"
prune "$d"
[ -e "$d/stramers-20200101.sql.gz" ] || bad "borró con una copia de fecha futura"

# 5. Directorio inexistente o parámetro inválido: error y nada que borrar.
if BACKUP_DIR="/no/existe/$$" "$backup" prune >/dev/null 2>&1; then bad "no falló con un directorio inexistente"; fi
d="$(newdir)"; mk "$d" stramers-20200101.sql.gz "40 days ago"
if BACKUP_DIR="$d" BACKUP_RETENTION_DAYS=0 "$backup" prune >/dev/null 2>&1; then bad "aceptó 0 días de retención"; fi
if BACKUP_DIR="$d" BACKUP_RETENTION_DAYS=abc "$backup" prune >/dev/null 2>&1; then bad "aceptó una retención no numérica"; fi
[ -e "$d/stramers-20200101.sql.gz" ] || bad "borró con parámetros inválidos"

# 6. BACKUP_REQUIRE_MOUNT=1 en un directorio que no es un volumen: se niega.
d="$(newdir)"
if BACKUP_DIR="$d" BACKUP_REQUIRE_MOUNT=1 "$backup" prune >/dev/null 2>&1; then bad "BACKUP_REQUIRE_MOUNT no detectó un directorio sin montar"; fi

[ "$fail" -eq 0 ] && echo "OK: la retención se comporta como se espera"
exit "$fail"
