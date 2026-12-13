#!/bin/sh
# Copia de seguridad de la base de datos de Stramers (CAP17-F01-AC04, OT-009, ADR-0007).
# POSIX sh: corre en la imagen oficial postgres:17-alpine (sin bash).
#
# Uso:  backup.sh          hace la copia y después aplica la retención
#       backup.sh prune    solo aplica la retención
#
# Entorno (la conexión se lee de las variables estándar de libpq; ninguna credencial va en argumentos):
#   PGHOST PGPORT PGUSER PGDATABASE PGPASSWORD   conexión a Postgres
#   BACKUP_DIR              directorio de las copias (por omisión /backups)
#   BACKUP_RETENTION_DAYS   días que se conservan (por omisión 14)
#   BACKUP_REQUIRE_MOUNT    "1": falla si BACKUP_DIR no es un volumen montado (evita escribir en el disco efímero)
#
# Fichero: stramers-AAAAMMDD.sql.gz (fecha UTC). Se escribe en un temporal y se renombra: nunca queda
# una copia a medias con el nombre definitivo. Código de salida distinto de 0 si algo falla.
set -eu
umask 077

BACKUP_DIR="${BACKUP_DIR:-/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
PATTERN='stramers-[0-9][0-9][0-9][0-9][0-9][0-9][0-9][0-9].sql.gz'

log() { echo "backup: $*"; }
die() { echo "backup: ERROR: $*" >&2; exit 1; }

case "$RETENTION_DAYS" in
    ''|*[!0-9]*) die "BACKUP_RETENTION_DAYS debe ser un entero (valor: '$RETENTION_DAYS')" ;;
esac
[ "$RETENTION_DAYS" -ge 1 ] || die "BACKUP_RETENTION_DAYS debe ser al menos 1"
[ -d "$BACKUP_DIR" ] || die "no existe el directorio de copias $BACKUP_DIR"
[ -w "$BACKUP_DIR" ] || die "no se puede escribir en $BACKUP_DIR"
if [ "${BACKUP_REQUIRE_MOUNT:-0}" = "1" ]; then
    grep -qs " $BACKUP_DIR " /proc/mounts || die "$BACKUP_DIR no es un volumen montado: no se escribe en el disco del contenedor"
fi

# Retención. Borra solo ficheros con el nombre exacto de una copia y más de N días; nunca la copia nueva
# ($1, si se da); y no hace nada si algo huele mal (hora del sistema, ninguna copia reciente...).
prune() {
    keep="${1:-}"
    now="$(date +%s)"
    # Hora del sistema rota (anterior a 2025-01-01): no se borra nada.
    [ "$now" -ge 1735689600 ] || { log "AVISO: la hora del sistema marca una fecha imposible; no se borra ninguna copia"; return 0; }

    total=0; old=0; recent=0; future=0
    old_list=""
    for f in "$BACKUP_DIR"/$PATTERN; do
        [ -f "$f" ] || continue   # sin coincidencias el patrón queda literal: directorio vacío
        total=$((total + 1))
        mtime="$(stat -c %Y "$f")"
        if [ "$mtime" -gt $((now + 86400)) ]; then
            future=$((future + 1))
        elif [ "$mtime" -lt $((now - RETENTION_DAYS * 86400)) ] && [ "$f" != "$keep" ]; then
            old=$((old + 1)); old_list="$old_list $f"
        else
            recent=$((recent + 1))
        fi
    done

    log "copias: $total en total, $recent a conservar, $old de más de $RETENTION_DAYS días"
    [ "$future" -eq 0 ] || { log "AVISO: $future copia(s) con fecha futura (hora del sistema mal puesta); no se borra ninguna"; return 0; }
    [ "$old" -gt 0 ] || return 0
    # Nunca se borran todas: debe quedar al menos una copia reciente.
    [ "$recent" -ge 1 ] || { log "AVISO: no hay ninguna copia reciente; no se borra ninguna"; return 0; }
    for f in $old_list; do
        rm -f -- "$f"
        log "borrada $(basename "$f")"
    done
}

if [ "${1:-}" = "prune" ]; then
    prune ""
    exit 0
fi
[ "$#" -eq 0 ] || die "uso: backup.sh [prune]"

: "${PGHOST:?falta PGHOST}" "${PGUSER:?falta PGUSER}" "${PGDATABASE:?falta PGDATABASE}"
[ -n "${PGPASSWORD:-}" ] || [ -n "${PGPASSFILE:-}" ] || die "falta PGPASSWORD (o PGPASSFILE)"
export PGHOST PGUSER PGDATABASE   # pg_dump los lee del entorno: nada en la línea de órdenes

day="$(date -u +%Y%m%d)"
final="$BACKUP_DIR/stramers-$day.sql.gz"
tmp="$BACKUP_DIR/.stramers-$day.sql.gz.tmp.$$"
trap 'rm -f -- "$tmp"' EXIT INT TERM
# Temporales de ejecuciones muertas (más de un día).
find "$BACKUP_DIR" -maxdepth 1 -type f -name '.stramers-*.tmp.*' -mmin +1440 -exec rm -f -- {} + 2>/dev/null || true

# Un pod recién creado tarda unos segundos en poder llegar a la base (la NetworkPolicy se programa un instante después
# de arrancar y hasta entonces rechaza la conexión). Sin esta espera todas las copias programadas fallaban con
# «Connection refused». Hasta 60 s; si no responde, falla con un mensaje claro.
if command -v pg_isready >/dev/null 2>&1; then
    tries=0
    until pg_isready -q -h "$PGHOST" -p "${PGPORT:-5432}"; do
        tries=$((tries + 1))
        [ "$tries" -le 30 ] || die "la base de datos no responde en $PGHOST:${PGPORT:-5432} tras 60 s"
        sleep 2
    done
fi

log "volcando $PGDATABASE de $PGHOST en $final"
# SQL comprimido con gzip por el propio pg_dump (sin tuberías: si pg_dump falla, el script falla).
pg_dump --no-owner --no-privileges --compress=gzip:6 --file="$tmp" \
    || die "pg_dump falló"

# Verificación: gzip íntegro, no vacío y con la marca final del volcado (no se truncó).
[ -s "$tmp" ] || die "la copia está vacía"
gzip -t "$tmp" || die "la copia no es un gzip válido"
gzip -dc "$tmp" | tail -n 5 | grep -q 'PostgreSQL database dump complete' \
    || die "la copia está incompleta (falta la marca final del volcado)"

chmod 600 "$tmp"
mv -f -- "$tmp" "$final"   # atómico: mismo directorio
trap - EXIT INT TERM
log "copia hecha: $(basename "$final") ($(wc -c < "$final") bytes)"

prune "$final"
