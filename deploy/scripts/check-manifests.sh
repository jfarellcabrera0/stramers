#!/usr/bin/env bash
# Contrato de seguridad de los manifiestos (CAP17-F01-AC03, ADR-0007). Complementa a kubeconform:
# kubeconform comprueba que los YAML son válidos; esto comprueba que no abren puertas ni llevan secretos.
# Uso: deploy/scripts/check-manifests.sh [kustomize|kubectl]   (necesita `kustomize build` o `kubectl kustomize`)
set -euo pipefail

cd "$(dirname "$0")/../.."

if command -v kustomize >/dev/null 2>&1; then
    render() { kustomize build "$1"; }
else
    render() { kubectl kustomize "$1"; }
fi

fail=0
bad() { echo "FALLO: $*" >&2; fail=1; }

for dir in deploy/k8s/base deploy/k8s/overlays/casa; do
    out="$(render "$dir")"
    echo "== $dir"

    # Ningún Secret en el repositorio: se crean a mano (deploy/README.md).
    grep -Eq '^kind: Secret$' <<<"$out" && bad "$dir: hay un Secret en los manifiestos"
    # Sin Ingress, NodePort, LoadBalancer ni puertos del servidor: solo Cloudflare Tunnel.
    grep -Eq '^kind: Ingress$' <<<"$out" && bad "$dir: hay un Ingress"
    grep -Eq 'type: (NodePort|LoadBalancer)' <<<"$out" && bad "$dir: hay un Service expuesto"
    grep -Eq 'hostNetwork|hostPort|hostPath|privileged: true' <<<"$out" && bad "$dir: usa red o disco del servidor o privilegios"

    # Todo contenedor tiene límites, no escala privilegios y ningún pod corre como root.
    containers="$(grep -Ec '^\s+image: ' <<<"$out")"
    [ "$(grep -Ec '^\s+limits:$' <<<"$out")" -ge "$containers" ] || bad "$dir: falta resources.limits en algún contenedor"
    [ "$(grep -Ec 'allowPrivilegeEscalation: false' <<<"$out")" -ge "$containers" ] || bad "$dir: falta allowPrivilegeEscalation: false"
    pods="$(grep -Ec '^kind: (Deployment|StatefulSet|DaemonSet|Job|CronJob)$' <<<"$out")"
    [ "$(grep -Ec 'runAsNonRoot: true' <<<"$out")" -ge "$pods" ] || bad "$dir: alguna plantilla de pod no lleva runAsNonRoot"

    # La copia diaria (CAP17-F01-AC04): nunca dos a la vez, con plazo de arranque, limpieza de Jobs, un
    # volumen aparte y una política de red que limita su salida (los CronJob no llevan sondas).
    if grep -Eq '^kind: CronJob$' <<<"$out"; then
        grep -Eq 'concurrencyPolicy: Forbid' <<<"$out" || bad "$dir: el CronJob debe tener concurrencyPolicy: Forbid"
        grep -Eq 'startingDeadlineSeconds: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe tener startingDeadlineSeconds"
        grep -Eq 'ttlSecondsAfterFinished: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe tener ttlSecondsAfterFinished"
        grep -Eq 'successfulJobsHistoryLimit: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe limitar los Jobs correctos"
        grep -Eq 'failedJobsHistoryLimit: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe limitar los Jobs fallidos"
        grep -Eq 'name: backup-egress-postgres-only' <<<"$out" || bad "$dir: falta la NetworkPolicy de salida de la copia"
    else
        bad "$dir: falta el CronJob de la copia diaria"
    fi

    # La web se comprueba con /up (sondas de salud).
    [ "$(grep -Ec 'path: /up$' <<<"$out")" -ge 3 ] || bad "$dir: la web debe tener las sondas de arranque, disponibilidad y vida en /up"
done

# Sin secretos reales escritos en el repositorio de despliegue: ni claves de aplicación ni tokens de túnel.
if grep -rEn 'base64:[A-Za-z0-9+/]{20,}|eyJ[A-Za-z0-9_-]{30,}|TUNNEL_TOKEN: *[A-Za-z0-9]{20,}' deploy; then
    bad "parece que hay un secreto real en deploy/"
fi

exit "$fail"
