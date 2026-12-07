---
{"scheduling": {"version": 1, "id": "v0.4/05", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 5, "tier": "M", "dependencies": [{"task": "v0.4/04", "gate": "start"}], "domains": ["CMB", "PLT"], "paths": ["resources/js/Pages/Match/Play.vue", "resources/js/Game/ui/describe.js", "resources/js/Components/Icons/", "resources/js/Components/Card/"], "hotspots": ["resources/js/Game/"]}}
---
# Unidad v0.4/05: La partida tiene menos ruido: cabecera mínima, pistas cortas e iconos únicos

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-05-partida-mas-clara`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/04](04-legibilidad-y-toque.md) (start).

## Qué construir
Quitar de la partida lo heredado del prototipo («Nueva», «Sonido: no»), acortar las pistas y usar el mismo icono para bits, viewers, daño, vida y monedas en todo el juego.

## Alcance y camino
Interfaz de la partida y componentes compartidos.

## Dominios afectados
CMB (Combate), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Match/Play.vue`: cabecera con Salir e icono de sonido (existente)
- `resources/js/Game/ui/describe.js`: pistas de 8 palabras como máximo (existente)
- `resources/js/Components/Icons/`: iconos pixelados únicos (planificada)
- `resources/js/Components/Card/`: usar los iconos de daño y vida (existente)

## Criterios de aceptación
- **CAP21-F02-AC01:** Dada una partida, entonces su cabecera solo tiene «Salir» (con confirmación si la partida sigue en curso) y el sonido como icono. Desaparece el botón «Nueva» del prototipo.
- **CAP21-F02-AC02:** Dado el turno del jugador, entonces lo que puede hacer está resaltado (cartas jugables y creadores listos) y la pista del turno es una frase de 8 palabras como máximo.
- **CAP21-F02-AC04:** Dados bits, viewers, daño, vida y monedas, entonces cada uno tiene un único icono pixelado, el mismo en todas las pantallas.

## Contratos de implementación
«Salir» con partida en curso pide confirmación y deja la partida `started` (se retoma con CAP11-F01-AC10).

## Ajustes y glosario
Bits, Viewers, Vida, Daño, Monedas.

## Diseño
docs/design/estilo.md, «Iconos» y «Partida».

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero el Vitest que exige que la cabecera de la partida no tenga un botón «Nueva».

## Definition of Done
- [ ] Vitest: CAP21_F02_AC01 cabecera con Salir (confirmación en curso) y sonido como icono, sin Nueva
- [ ] Vitest: CAP21_F02_AC02 todas las pistas tienen 8 palabras o menos y lo jugable está resaltado
- [ ] Vitest: CAP21_F02_AC04 un único componente de icono por concepto, usado en carta, mesa, cabecera y tienda
- [ ] Prueba manual a 360 y 390 px, con capturas en el PR (GAP-004).
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Reglas del combate.
