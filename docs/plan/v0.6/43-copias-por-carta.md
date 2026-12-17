---
{"scheduling": {"version": 1, "id": "v0.6/43", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 43, "tier": "L", "dependencies": [], "domains": ["COL", "TND", "MAZ"], "paths": ["app/Services/PackOpener.php", "app/Http/Requests/DeckRequest.php", "database/migrations/", "resources/js/Pages/Collection/", "resources/js/Pages/Decks/"], "hotspots": []}}
---
# Unidad v0.6/43: Se pueden tener y llevar en el mazo hasta 2 copias de cada carta (1 si es legendaria)

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-43-copias-por-carta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** decisión de la persona responsable del 2026-12-17 sobre GAP-095. Las cifras son las de ejemplo del diseño, provisionales: van en `config/stramers.php` para poder cambiarlas sin tocar código.

## Qué construir
430

## Alcance y camino
Servidor (Laravel) y pantalla (Vue). Lo que no se cita aquí no entra.

## Criterios de aceptación
Criterios locales (GAP-095):
431
- **Configurable:** las cifras salen de `config/stramers.php`.

## Contratos de implementación
Sin cambios de reglas del motor de combate. Las monedas se mueven solo con `Wallet` y quedan en `coin_transactions`.

## Ajustes y glosario
Términos de `GLOSSARY.md`. Un término nuevo (misión, cosmético, copia) se añade al glosario en el mismo PR.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png` `docs/design/rediseno/coleccion-pc.png` `docs/design/rediseno/mazos.png`
Paleta violeta de `docs/design/estilo.md` (GAP-096). El PR adjunta capturas a 390 y 1280 px junto a la imagen.

## Primer checkpoint
Falla el primer test de los criterios.

## Definition of Done
- [ ] Tests de los criterios (Pest y Vitest)
- [ ] Capturas en el PR
- [ ] CI en verde

## Fuera de alcance
Clasificatoria y rangos (`LATER.md`). Pagos con dinero real.
