#!/usr/bin/env python3
"""Contrato de los pods de Stramers (CAP17-F01-AC06, ADR-0007, GAP-038).

Lee por la entrada estándar los manifiestos ya renderizados (`kustomize build` o `kubectl kustomize`) y falla si
algún pod no cumple. kubeconform comprueba que el YAML es válido; esto comprueba que es seguro y que k3s puede
reiniciarlo solo:

- todo Deployment, StatefulSet y DaemonSet lleva livenessProbe y readinessProbe en cada contenedor;
- todo pod (también los de un Job) corre sin root, con seccomp RuntimeDefault, sin red ni disco del servidor;
- todo contenedor tiene límites de CPU y memoria, no escala privilegios y descarta todas las capacidades
  (lo que exige Pod Security `restricted`).

Uso: kustomize build deploy/k8s/overlays/casa | python3 deploy/scripts/check_pods.py [--require Deployment/web ...]
`--require` exige además que existan esas cargas de trabajo. Necesita PyYAML.
"""
import sys

import yaml

LONG_RUNNING = {"Deployment", "StatefulSet", "DaemonSet"}
WORKLOADS = LONG_RUNNING | {"Job", "CronJob", "ReplicaSet", "Pod"}


def pod_spec(doc):
    kind = doc.get("kind")
    if kind == "Pod":
        return doc.get("spec") or {}
    if kind == "CronJob":
        return doc["spec"]["jobTemplate"]["spec"]["template"].get("spec") or {}
    return doc["spec"]["template"].get("spec") or {}


def check_doc(doc):
    """Devuelve la lista de fallos de un manifiesto (vacía si cumple o si no es una carga de trabajo)."""
    kind = doc.get("kind")
    if kind not in WORKLOADS:
        return []
    name = f"{kind}/{doc.get('metadata', {}).get('name', '?')}"
    spec = pod_spec(doc)
    errors = []

    for flag in ("hostNetwork", "hostPID", "hostIPC"):
        if spec.get(flag):
            errors.append(f"{name}: usa {flag}")
    for volume in spec.get("volumes") or []:
        if "hostPath" in volume:
            errors.append(f"{name}: monta un hostPath")

    pod_security = spec.get("securityContext") or {}
    containers = list(spec.get("containers") or [])
    init_containers = list(spec.get("initContainers") or [])
    if not containers:
        errors.append(f"{name}: no tiene contenedores")

    seccomp = (pod_security.get("seccompProfile") or {}).get("type")
    for container in containers + init_containers:
        cname = f"{name}/{container.get('name', '?')}"
        sec = container.get("securityContext") or {}
        if sec.get("runAsNonRoot", pod_security.get("runAsNonRoot")) is not True:
            errors.append(f"{cname}: falta runAsNonRoot: true")
        if sec.get("privileged"):
            errors.append(f"{cname}: es privilegiado")
        if sec.get("allowPrivilegeEscalation") is not False:
            errors.append(f"{cname}: falta allowPrivilegeEscalation: false")
        if "ALL" not in ((sec.get("capabilities") or {}).get("drop") or []):
            errors.append(f"{cname}: falta capabilities.drop: [ALL]")
        if (sec.get("seccompProfile") or {}).get("type", seccomp) not in ("RuntimeDefault", "Localhost"):
            errors.append(f"{cname}: falta seccompProfile RuntimeDefault")
        limits = (container.get("resources") or {}).get("limits") or {}
        for resource in ("cpu", "memory"):
            if resource not in limits:
                errors.append(f"{cname}: falta resources.limits.{resource}")

    if kind in LONG_RUNNING:
        for container in containers:
            cname = f"{name}/{container.get('name', '?')}"
            for probe in ("livenessProbe", "readinessProbe"):
                if not container.get(probe):
                    errors.append(f"{cname}: falta {probe} (k3s no podría reiniciarlo ni sacarlo del servicio)")
    return errors


def check(text, required=()):
    errors = []
    present = set()
    for doc in yaml.safe_load_all(text):
        if isinstance(doc, dict):
            present.add(f"{doc.get('kind')}/{(doc.get('metadata') or {}).get('name')}")
            errors.extend(check_doc(doc))
    for item in required:
        if item not in present:
            errors.append(f"falta {item} en los manifiestos")
    return errors


if __name__ == "__main__":
    problems = check(sys.stdin.read(), sys.argv[2:] if sys.argv[1:2] == ["--require"] else [])
    for problem in problems:
        print(f"FALLO: {problem}", file=sys.stderr)
    sys.exit(1 if problems else 0)
