#!/usr/bin/env python3
"""Pruebas del contrato de los pods (CAP17-F01-AC06): cada mutación debe hacer fallar a check_pods.py.

Se parte de los manifiestos reales de overlays/casa (que deben cumplir) y se rompe una regla cada vez: quitar una
sonda, el límite de memoria, runAsNonRoot... Si una regla dejara de aplicarse, su prueba lo delataría.

Uso: python3 deploy/scripts/test_check_pods.py   (necesita `kustomize` o `kubectl`, y PyYAML)
"""
import copy
import os
import shutil
import subprocess
import sys
import unittest

import yaml

sys.path.insert(0, os.path.dirname(__file__))
import check_pods  # noqa: E402

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
DEPLOYMENTS = ["web", "reverb", "worker", "scheduler", "cloudflared"]


def render(directory):
    cmd = ["kustomize", "build"] if shutil.which("kustomize") else ["kubectl", "kustomize"]
    out = subprocess.run(cmd + [os.path.join(ROOT, directory)], check=True, capture_output=True, text=True)
    return list(yaml.safe_load_all(out.stdout))


def dump(docs):
    return yaml.safe_dump_all(docs)


class CheckPodsTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.casa = render("deploy/k8s/overlays/casa")
        cls.migrate = render("deploy/k8s/overlays/casa-migrate")

    def mutated(self, kind, name, mutate, docs=None):
        docs = copy.deepcopy(docs or self.casa)
        doc = next(d for d in docs if d["kind"] == kind and d["metadata"]["name"] == name)
        mutate(doc["spec"]["template"]["spec"])
        return check_pods.check(dump(docs))

    def test_CAP17_F01_AC06_los_manifiestos_reales_cumplen(self):
        self.assertEqual([], check_pods.check(dump(self.casa)))
        self.assertEqual([], check_pods.check(dump(self.migrate)))

    def test_CAP17_F01_AC06_sin_liveness_falla_en_cada_deployment(self):
        for name in DEPLOYMENTS:
            with self.subTest(name):
                errors = self.mutated("Deployment", name, lambda s: s["containers"][0].pop("livenessProbe"))
                self.assertEqual([f"Deployment/{name}/{name}: falta livenessProbe"], [e.split(" (")[0] for e in errors])

    def test_CAP17_F01_AC06_sin_readiness_falla_en_cada_deployment(self):
        for name in DEPLOYMENTS:
            with self.subTest(name):
                errors = self.mutated("Deployment", name, lambda s: s["containers"][0].pop("readinessProbe"))
                self.assertEqual([f"Deployment/{name}/{name}: falta readinessProbe"], [e.split(" (")[0] for e in errors])

    def test_CAP17_F01_AC06_un_statefulset_sin_sondas_falla(self):
        errors = self.mutated("StatefulSet", "postgres", lambda s: s["containers"][0].pop("livenessProbe"))
        self.assertTrue(any("postgres" in e for e in errors), errors)

    def test_CAP17_F01_AC06_un_deployment_nuevo_sin_sondas_falla(self):
        docs = copy.deepcopy(self.casa)
        extra = copy.deepcopy(next(d for d in docs if d["metadata"]["name"] == "worker"))
        extra["metadata"]["name"] = "nuevo"
        for probe in ("livenessProbe", "readinessProbe"):
            extra["spec"]["template"]["spec"]["containers"][0].pop(probe)
        docs.append(extra)
        errors = check_pods.check(dump(docs))
        self.assertEqual(2, len([e for e in errors if "nuevo" in e]), errors)

    def test_CAP17_F01_AC02_los_ajustes_de_seguridad_son_obligatorios_en_todos_los_pods(self):
        # Cada mutación rompe UNA regla y se afirma el error concreto de esa regla: si la regla desapareciera de
        # check_pods.py, la prueba se pondría en rojo aunque otras reglas siguieran avisando.
        def sin_run_as_non_root(spec):
            spec["securityContext"].pop("runAsNonRoot")
            spec["containers"][0].get("securityContext", {}).pop("runAsNonRoot", None)

        mutations = {
            "runAsNonRoot: true": sin_run_as_non_root,
            "allowPrivilegeEscalation: false": lambda s: s["containers"][0]["securityContext"].update(allowPrivilegeEscalation=True),
            "capabilities.drop: [ALL]": lambda s: s["containers"][0]["securityContext"].pop("capabilities"),
            "resources.limits.memory": lambda s: s["containers"][0]["resources"]["limits"].pop("memory"),
            "resources.limits.cpu": lambda s: s["containers"][0]["resources"]["limits"].pop("cpu"),
            "seccompProfile RuntimeDefault": lambda s: s["securityContext"].pop("seccompProfile"),
            "usa hostNetwork": lambda s: s.update(hostNetwork=True),
        }
        for name in DEPLOYMENTS:
            for expected, mutate in mutations.items():
                with self.subTest(f"{name} sin {expected}"):
                    errors = self.mutated("Deployment", name, mutate)
                    self.assertEqual(1, len(errors), errors)
                    self.assertIn(name, errors[0])
                    self.assertIn(expected, errors[0])

    def test_CAP17_F01_AC05_el_job_de_migraciones_tambien_cumple_las_reglas_de_seguridad(self):
        errors = self.mutated("Job", "migrate", lambda s: s["containers"][0]["securityContext"].update(allowPrivilegeEscalation=True), self.migrate)
        self.assertTrue(any("migrate" in e for e in errors), errors)

    def test_CAP17_F01_AC02_exige_que_existan_todos_los_componentes(self):
        for name in DEPLOYMENTS:
            with self.subTest(name):
                docs = [d for d in copy.deepcopy(self.casa) if not (d["kind"] == "Deployment" and d["metadata"]["name"] == name)]
                errors = check_pods.check(dump(docs), [f"Deployment/{n}" for n in DEPLOYMENTS])
                self.assertEqual([f"falta Deployment/{name} en los manifiestos"], errors)


if __name__ == "__main__":
    unittest.main()
