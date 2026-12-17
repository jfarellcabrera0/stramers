---
{"scheduling": {"version": 1, "id": "v0.6/48", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 48, "tier": "M", "dependencies": [{"task": "v0.6/34", "gate": "start"}], "domains": ["SOC", "PLT"], "paths": ["app/", "resources/js/Pages/Friends/", "resources/js/Pages/Messages/"], "hotspots": []}}
---
# Unidad v0.6/48: La lista de amigos muestra quién está en línea y qué hace

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-48-estado-en-linea`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/34](34-amigos-y-chat.md) (start).
- **Origen:** decisión de la persona responsable del 2026-12-17 sobre GAP-095. Las cifras son las de ejemplo del diseño, provisionales: van en `config/stramers.php` para poder cambiarlas sin tocar código.

## Qué construir
480

## Alcance y camino
Servidor (Laravel) y pantalla (Vue). Lo que no se cita aquí no entra.

## Criterios de aceptación
Criterios locales (GAP-095):
481
- **Configurable:** las cifras salen de `config/stramers.php`.

## Contratos de implementación
Sin cambios de reglas del motor de combate. Las monedas se mueven solo con `Wallet` y quedan en `coin_transactions`.

## Ajustes y glosario
Términos de `GLOSSARY.md`. Un término nuevo (misión, cosmético, copia) se añade al glosario en el mismo PR.

## Diseño
Imágenes en el repo: `docs/design/rediseno/social.png` `docs/design/rediseno/social-pc.png`
Paleta violeta de `docs/design/estilo.md` (GAP-096). El PR adjunta capturas a 390 y 1280 px junto a la imagen.

## Primer checkpoint
Falla el primer test de los criterios.

## Definition of Done
- [ ] Tests de los criterios (Pest y Vitest)
- [ ] Capturas en el PR
- [ ] CI en verde

## Fuera de alcance
Clasificatoria y rangos (`LATER.md`). Pagos con dinero real.
