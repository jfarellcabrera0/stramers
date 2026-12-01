#!/usr/bin/env bash
# Contrato de seguridad de los manifiestos (CAP17-F01-AC03/AC06, ADR-0007, GAP-038). Complementa a kubeconform:
# kubeconform comprueba que los YAML son válidos; esto comprueba que no abren puertas, no llevan secretos y que
# todos los pods tienen sondas, límites y no corren como root (la estructura la comprueba check_pods.py).
# Uso: deploy/scripts/check-manifests.sh   (necesita `kustomize build` o `kubectl kustomize`, python3 y PyYAML)
# Las pruebas de este contrato (con mutaciones) están en deploy/scripts/test_check_pods.py.
set -euo pipefail

cd "$(dirname "$0")/../.."

if command -v kustomize >/dev/null 2>&1; then
    render() { kustomize build "$1"; }
else
    render() { kubectl kustomize "$1"; }
fi

fail=0
bad() { echo "FALLO: $*" >&2; fail=1; }

# Qué debe existir en cada conjunto de manifiestos (CAP17-F01-AC02).
declare -A required=(
    [deploy/k8s/base]="Deployment/web Deployment/reverb Deployment/worker Deployment/scheduler Deployment/cloudflared StatefulSet/postgres Service/reverb NetworkPolicy/default-deny-ingress NetworkPolicy/default-deny-egress"
    [deploy/k8s/overlays/casa]="Deployment/web Deployment/reverb Deployment/worker Deployment/scheduler Deployment/cloudflared StatefulSet/postgres Service/reverb NetworkPolicy/default-deny-ingress NetworkPolicy/default-deny-egress"
    [deploy/k8s/overlays/casa-migrate]="Job/migrate"
    [deploy/k8s/overlays/prueba]="Deployment/web Deployment/reverb Deployment/worker Deployment/scheduler StatefulSet/postgres"
    [deploy/k8s/overlays/prueba-migrate]="Job/migrate"
)

for dir in deploy/k8s/base deploy/k8s/overlays/casa deploy/k8s/overlays/casa-migrate deploy/k8s/overlays/prueba deploy/k8s/overlays/prueba-migrate; do
    out="$(render "$dir")"
    echo "== $dir"

    # Ningún Secret en el repositorio: se crean a mano (deploy/README.md).
    grep -Eq '^kind: Secret$' <<<"$out" && bad "$dir: hay un Secret en los manifiestos"
    # Sin Ingress, NodePort, LoadBalancer ni puertos del servidor: solo Cloudflare Tunnel.
    grep -Eq '^kind: Ingress$' <<<"$out" && bad "$dir: hay un Ingress"
    grep -Eq 'type: (NodePort|LoadBalancer)' <<<"$out" && bad "$dir: hay un Service expuesto"
    grep -Eq 'hostNetwork|hostPort|hostPath|privileged: true' <<<"$out" && bad "$dir: usa red o disco del servidor o privilegios"
    # El namespace exige Pod Security `restricted` (GAP-038).
    if grep -Eq '^kind: Namespace$' <<<"$out"; then
        grep -Eq 'pod-security.kubernetes.io/enforce: restricted$' <<<"$out" || bad "$dir: el namespace no aplica Pod Security restricted"
    fi
    # El secreto de Reverb nunca va en la configuración (va en el Secret `stramers-reverb`).
    grep -Eq 'REVERB_APP_SECRET: ' <<<"$out" && bad "$dir: REVERB_APP_SECRET está escrito en un manifiesto"

    # Todo pod: sondas de vida y disponibilidad, límites, sin root, sin escalada de privilegios (AC06).
    # shellcheck disable=SC2086
    render "$dir" | python3 deploy/scripts/check_pods.py --require ${required[$dir]:-} || fail=1

    # La copia diaria (CAP17-F01-AC04): nunca dos a la vez, con plazo de arranque, limpieza de Jobs, un
    # volumen aparte y la etiqueta db-client (con ella entra en postgres y la política `egress-app-to-postgres`
    # limita su salida: los CronJob no llevan sondas). Solo en los conjuntos con la pila completa.
    if [ -n "${required[$dir]:-}" ] && [[ "${required[$dir]}" == *Deployment/web* ]]; then
        if grep -Eq '^kind: CronJob$' <<<"$out"; then
            grep -Eq 'concurrencyPolicy: Forbid' <<<"$out" || bad "$dir: el CronJob debe tener concurrencyPolicy: Forbid"
            grep -Eq 'startingDeadlineSeconds: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe tener startingDeadlineSeconds"
            grep -Eq 'ttlSecondsAfterFinished: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe tener ttlSecondsAfterFinished"
            grep -Eq 'successfulJobsHistoryLimit: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe limitar los Jobs correctos"
            grep -Eq 'failedJobsHistoryLimit: [0-9]+' <<<"$out" || bad "$dir: el CronJob debe limitar los Jobs fallidos"
            # La etiqueta tiene que estar en el propio CronJob: web, worker y scheduler también la llevan.
            cronjob_doc="$(awk 'BEGIN { RS = "\n---\n" } /\nkind: CronJob\n/ || /^kind: CronJob\n/' <<<"$out")"
            grep -Eq 'stramers.io/db-client: "true"' <<<"$cronjob_doc" || bad "$dir: el pod de copia necesita la etiqueta stramers.io/db-client"
        else
            bad "$dir: falta el CronJob de la copia diaria"
        fi
    fi

    # La web se comprueba con /up; Reverb también tiene /up (sondas HTTP).
    if [ -n "${required[$dir]:-}" ] && [[ "${required[$dir]}" == *Deployment/web* ]]; then
        [ "$(grep -Ec 'path: /up$' <<<"$out")" -ge 5 ] || bad "$dir: web (arranque, disponibilidad, vida) y reverb (disponibilidad, vida) deben tener sondas en /up"
    fi
done

# Sin secretos reales escritos en el repositorio de despliegue: ni claves de aplicación ni tokens de túnel.
if grep -rEn 'base64:[A-Za-z0-9+/]{20,}|eyJ[A-Za-z0-9_-]{30,}|TUNNEL_TOKEN: *[A-Za-z0-9]{20,}' deploy; then
    bad "parece que hay un secreto real en deploy/"
fi
# El ejemplo de entorno no lleva el secreto de Reverb (GAP-040): va vacío.
if grep -Eq '^REVERB_APP_SECRET=.+' .env.example; then
    bad ".env.example lleva un REVERB_APP_SECRET con valor"
fi

exit "$fail"
