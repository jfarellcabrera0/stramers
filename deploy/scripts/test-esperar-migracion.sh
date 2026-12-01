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
check() { # nombre estado-simulado salida-esperada segundos-límite texto-esperado-en-stderr
    salida="$(FAKE_STATE="$2" ./esperar-migracion.sh "$4" 2>&1 >/dev/null)"
    rc=$?
    if [ "$rc" -ne "$3" ]; then echo "FALLO: $1 (salida $rc, esperada $3)" >&2; fail=1; return; fi
    if [ -n "${5:-}" ] && ! grep -q "$5" <<<"$salida"; then echo "FALLO: $1 (falta el mensaje «$5»)" >&2; fail=1; return; fi
    echo "ok: $1"
}
check "Job terminado bien" "1/" 0 4
# Con límite largo: si la rama de fallo no existiera, tardaría 30 s y no diría «ha fallado».
inicio="$(date +%s)"
check "Job fallido: sale enseguida y lo dice" "/1" 1 30 "ha fallado"
[ $(($(date +%s) - inicio)) -lt 15 ] || { echo "FALLO: el Job fallido no salió enseguida" >&2; fail=1; }
check "Job que no termina a tiempo" "/" 1 2 "no terminó"

exit "$fail"
