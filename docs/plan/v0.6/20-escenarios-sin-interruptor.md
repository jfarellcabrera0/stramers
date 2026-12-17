---
{"scheduling": {"version": 1, "id": "v0.6/20", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 20, "tier": "M", "dependencies": [{"task": "v0.6/16", "gate": "start"}], "domains": ["CMB", "CAT", "TND", "PLT"], "paths": ["config/stramers.php", "app/Services/MatchEngine.php", "app/Services/PackOpener.php", "app/Http/Controllers/DeckController.php", "resources/js/Pages/Decks/", "deploy/", ".github/workflows/despliegue.yml", "docs/tech/arquitectura.md", "tests/"], "hotspots": ["app/Services/MatchEngine.php"]}}
---
# Unidad v0.6/20: Los escenarios se quedan: se retira el interruptor STRAMERS_ESCENARIOS

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-20-escenarios-sin-interruptor`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/16](16-informe-con-y-sin-escenarios.md) (start).
- **Origen:** OQ-026, resultado del 2026-12-17: el experimento se queda y se quita el interruptor. CAP19-F01-AC06 y CAP19-F02-AC03 quedan retirados.

## Qué construir
1. El servidor crea siempre las partidas con escenarios: `MatchEngine` pasa `experiments: {stage: true}` sin leer configuración.
2. Se quitan `config('stramers.experiments.stage')`, la variable `STRAMERS_ESCENARIOS` y todo lo que dependía de ella en el servidor: el filtro de `PackOpener` y el aviso de «Mis mazos» de `DeckController`.
3. El motor JS conserva `experiments.stage` como parámetro interno: lo usan las partidas guardadas que se crearon sin escenarios (siguen igual hasta terminar) y el simulador (`--stage on|off`, CAP19-F04-AC02).
4. Despliegue: se quita la inyección de `STRAMERS_ESCENARIOS` de `.github/workflows/despliegue.yml`, la línea de `deploy/coolify/docker-compose.yml` y su apartado del README. No se toca el compose vivo: la variable sobrante no hace nada.
5. `docs/tech/arquitectura.md`: la sección del escenario deja de hablar del interruptor.

## Alcance y camino
Servidor, despliegue y documentación técnica. Sin cambios de reglas ni de interfaz de partida.

## Dominios afectados
CMB, CAT, TND, PLT.

## Rutas afectadas
- `config/stramers.php`, `app/Services/MatchEngine.php`, `app/Services/PackOpener.php`, `app/Http/Controllers/DeckController.php` (existentes)
- `resources/js/Pages/Decks/`: quitar el aviso (existente)
- `.github/workflows/despliegue.yml`, `deploy/coolify/` (existentes)

## Criterios de aceptación
- **CAP19-F01-AC01:** toda partida nueva, contra la IA o entre amigos, tiene zona de escenario, sin configuración.
- **CAP19-F02-AC02:** los 5 escenarios salen en los sobres y valen en los mazos sin configuración.
- **Partidas guardadas:** una partida en curso creada sin escenarios termina igual que empezó.
- **Sin rastro:** no queda `STRAMERS_ESCENARIOS` ni `experiments.stage` en `config/`, `app/`, `deploy/` ni en el flujo de despliegue.
- **Simulador:** `npm run sim:report -- --stage off` sigue funcionando (CAP19-F04-AC02).

## Contratos de implementación
El estado guardado mantiene `experiments.stage`; las partidas nuevas siempre lo llevan a `true`.

## Ajustes y glosario
Escenario.

## Diseño
No aplica.

## Relaciones y prerrequisitos
OQ-026, CAP19-F01-AC06 y CAP19-F02-AC03 (retirados).

## Primer checkpoint
Falla `test_CAP19_F01_AC01_toda_partida_nueva_tiene_escenario_sin_configuracion`.

## Definition of Done
- [ ] Test «CAP19-F01-AC01» (contra la IA y entre amigos)
- [ ] Test «CAP19-F02-AC02»
- [ ] Test «Partidas guardadas»
- [ ] Test o comprobación «Sin rastro»
- [ ] Tests que dependían del interruptor apagado, retirados o adaptados
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Cambiar valores de los escenarios (GAP-093, provisionales) y tocar el compose vivo de Coolify.
