#!/usr/bin/env bash
# CAP17-F01-AC05: esperar-migracion.sh devuelve 0 solo si el Job terminó bien (probado con un kubectl falso).
set -u
cd "$(dirname "$0")" || exit 1

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
cat >"$tmp/kubectl" <<'EOF'
#!/usr/bin/env bash
case "$*" in
  *"get job migrate"*) printf '%s' "${FAKE_STATE:-/}";;
  *logs*) echo "registro del Job";;
esac
EOF
chmod +x "$tmp/kubectl"
export KUBECTL="$tmp/kubectl"

fail=0
check() { # nombre estado-simulado salida-esperada [segundos]
    FAKE_STATE="$2" ./esperar-migracion.sh "${4:-4}" >/dev/null 2>&1
    rc=$?
    if [ "$rc" -ne "$3" ]; then echo "FALLO: $1 (salida $rc, esperada $3)" >&2; fail=1; else echo "ok: $1"; fi
}
check "Job terminado bien" "1/" 0
check "Job fallido" "/1" 1
check "Job que no termina a tiempo" "/" 1 2

exit "$fail"
