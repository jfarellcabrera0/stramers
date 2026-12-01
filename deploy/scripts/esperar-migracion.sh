#!/usr/bin/env bash
# Espera al Job `migrate` (CAP17-F01-AC05) y devuelve 0 solo si terminó bien; si falló o agotó el tiempo
# devuelve 1 y enseña sus registros. Lo usa la persona responsable en el paso 7 de deploy/README.md:
# `kubectl wait` no distingue un Job fallido de uno lento (espera hasta el límite), esto sí.
# Uso: deploy/scripts/esperar-migracion.sh [segundos-máximos]   (KUBECTL=ruta para otro binario, solo para pruebas)
set -u

kubectl_bin="${KUBECTL:-kubectl}"
limite="${1:-600}"
ns="${NAMESPACE:-stramers}"
inicio="$(date +%s)"

while :; do
    estado="$("$kubectl_bin" -n "$ns" get job migrate -o jsonpath='{.status.succeeded}/{.status.failed}' 2>&1)" || {
        echo "No se pudo leer el Job migrate: $estado" >&2
        exit 1
    }
    ok="${estado%%/*}"
    ko="${estado##*/}"
    if [ "${ok:-0}" -ge 1 ] 2>/dev/null; then
        echo "Migraciones aplicadas."
        exit 0
    fi
    if [ "${ko:-0}" -ge 1 ] 2>/dev/null; then
        echo "FALLO: el Job migrate ha fallado. Los Deployment no se han tocado: la versión anterior sigue sirviendo." >&2
        "$kubectl_bin" -n "$ns" logs job/migrate --tail=50 >&2 || true
        exit 1
    fi
    if [ $(($(date +%s) - inicio)) -ge "$limite" ]; then
        echo "FALLO: el Job migrate no terminó en ${limite} s." >&2
        "$kubectl_bin" -n "$ns" logs job/migrate --tail=50 >&2 || true
        exit 1
    fi
    sleep 3
done
