---
{"scheduling": {"version": 1, "id": "v0.4/08", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 8, "tier": "S", "dependencies": [{"task": "v0.4/07", "gate": "start"}, {"task": "v0.4/02", "gate": "start"}], "domains": ["PLT", "IDN"], "paths": ["resources/js/Pages/Menu.vue", "app/Http/Controllers/TutorialController.php", "resources/js/Pages/More.vue"], "hotspots": ["resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.4/08: El tutorial se ofrece al empezar, se puede saltar y se repite desde «Más»

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-08-ofrecer-saltar-y-repetir`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/07](07-tracer-tutorial.md) (start), [v0.4/02](02-inicio.md) (start).

## Qué construir
Inicio ofrece el tutorial a quien no lo ha completado ni saltado; se puede saltar en cualquier momento y repetir desde «Más».

## Alcance y camino
Interfaz y estado del jugador.

## Dominios afectados
PLT (Plataforma), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Menu.vue`: ofrecimiento en Inicio (existente)
- `app/Http/Controllers/TutorialController.php`: saltar, empezar y repetir (planificada)
- `resources/js/Pages/More.vue`: acceso «Tutorial» (existente)

## Criterios de aceptación
- **CAP22-F01-AC01:** Dado un jugador que aún no ha completado ni saltado el tutorial, cuando abre «Inicio», entonces se le ofrece con «Empezar tutorial» y «Saltar».
- **CAP22-F01-AC03:** Dado el tutorial en curso, entonces se puede saltar en cualquier momento, y queda marcado como saltado. Se puede repetir siempre desde «Más».

## Contratos de implementación
Saltar a mitad abandona la partida de tutorial. Repetir siempre crea una nueva.

## Ajustes y glosario
Tutorial.

## Diseño
Tarjeta en Inicio, encima de «Jugar», con «Empezar tutorial» y «Saltar».

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero `test_CAP22_F01_AC01_jugador_nuevo_ve_el_ofrecimiento`.

## Definition of Done
- [ ] test_CAP22_F01_AC01_jugador_nuevo_ve_el_ofrecimiento_y_tras_saltar_no
- [ ] test_CAP22_F01_AC03_saltar_a_mitad_y_repetir_desde_mas
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S.

## Fuera de alcance
Recompensa.
