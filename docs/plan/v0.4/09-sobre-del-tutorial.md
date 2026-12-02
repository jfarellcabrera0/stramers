---
{"scheduling": {"version": 1, "id": "v0.4/09", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 9, "tier": "M", "dependencies": [{"task": "v0.4/07", "gate": "start"}], "domains": ["TND", "COL", "CMB"], "paths": ["app/Services/PackOpener.php", "app/Services/MatchService.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Shop/TutorialPackTest.php"], "hotspots": []}}
---
# Unidad v0.4/09: Completar el tutorial por primera vez regala un sobre Normal

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-09-sobre-del-tutorial`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/07](07-tracer-tutorial.md) (start).

## Qué construir
La recompensa del tutorial: un sobre Normal gratis que se abre con el revelado de siempre, una sola vez por cuenta.

## Alcance y camino
Servicio de sobres, fin del tutorial e interfaz.

## Dominios afectados
TND (Tienda), COL (Colección y monedas), CMB (Combate). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/PackOpener.php`: abrir sin cobro con motivo tutorial (existente)
- `app/Services/MatchService.php`: al terminar el tutorial, abrir el sobre una sola vez (existente)
- `resources/js/Pages/Match/Play.vue`: revelado al terminar el tutorial (existente)
- `tests/Feature/Shop/TutorialPackTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP22-F01-AC04:** Dado un jugador que completa el tutorial por primera vez, entonces recibe un sobre Normal gratis, que se abre con el revelado de siempre. Nunca se recibe más de uno por cuenta, aunque se repita el tutorial.

## Contratos de implementación
El sobre gratis no genera movimiento de cobro. Sus repetidas sí abonan monedas con el motivo `tutorial_reward`, y respetan CAP05-F02-AC09 (como mucho 500 en el Normal). `tutorial_rewarded_at` se fija en la misma transacción, así que repetir el tutorial o dos fines simultáneos no regalan otro.

## Ajustes y glosario
Sobre, Tutorial, Repetida.

## Diseño
Igual que el revelado de la tienda.

## Relaciones y prerrequisitos
OQ-028, OQ-030 y OQ-021 (resueltas).

## Primer checkpoint
Falla primero `test_CAP22_F01_AC04_completar_da_un_sobre_y_repetir_no`.

## Definition of Done
- [ ] test_CAP22_F01_AC04_completar_da_un_sobre_normal_gratis_una_sola_vez
- [ ] test_dos_fines_simultaneos_no_dan_dos_sobres
- [ ] test_OQ030_el_sobre_del_tutorial_desbloquea_abrir_tu_primer_sobre (con PackOpened real)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: monedas y concurrencia acotadas.

## Fuera de alcance
Otras recompensas de bienvenida.
