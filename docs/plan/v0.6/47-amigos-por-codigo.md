---
{"scheduling": {"version": 1, "id": "v0.6/47", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 47, "tier": "S", "dependencies": [], "domains": ["SOC", "IDN"], "paths": ["app/Models/User.php", "app/Http/Controllers/FriendController.php", "database/migrations/", "resources/js/Pages/Friends/"], "hotspots": []}}
---
# Unidad v0.6/47: Añadir amigos por código, además de por nick

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-47-amigos-por-codigo`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** decisión de la persona responsable del 2026-12-17 sobre GAP-095. Las cifras son las de ejemplo del diseño, provisionales: van en `config/stramers.php` para poder cambiarlas sin tocar código.

## Qué construir
470

## Alcance y camino
Servidor (Laravel) y pantalla (Vue). Lo que no se cita aquí no entra.

## Criterios de aceptación
Criterios locales (GAP-095):
471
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
