---
{"scheduling": {"version": 1, "id": "v0.4/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "M", "dependencies": [{"task": "v0.4/01", "gate": "start"}], "domains": ["CAT", "CMB", "TND", "MAZ"], "paths": ["database/migrations/*_rename_construccion_to_lugar.php", "database/data/cartas.json", "resources/js/Game/engine/effects.js", "app/Services/PackOpener.php", "resources/js/Pages/Decks/Index.vue", "tests/"], "hotspots": ["database/data/cartas.json", "database/migrations/"]}}
---
# Unidad v0.4/02: La categoría pasa a «Lugar» y se añaden 4 escenarios con su efecto

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-02-lugares-y-escenarios-nuevos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/01](01-tracer-escenario.md) (start).

## Qué construir
La categoría «Construcción» pasa a «Lugar» y entran los 4 escenarios nuevos, con sus efectos de dueño o para los dos.

## Alcance y camino
Datos, migración, motor, sorteo y aviso en mazos. Como la siembra solo crea las cartas que faltan (OT-005), las cartas nuevas llegan a las bases existentes con la siembra normal.

## Dominios afectados
CAT (Catálogo), CMB (Combate), TND (Tienda), MAZ (Mazos). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/migrations/*_rename_construccion_to_lugar.php`: categoría lugar (planificada)
- `database/data/cartas.json`: 4 escenarios nuevos con stage.scope (existente)
- `resources/js/Game/engine/effects.js`: efectos de La caída de los influencers, Colaboración con gran marca, La Velada del Año y Reddit (existente)
- `app/Services/PackOpener.php`: sin escenarios nuevos en el sorteo con el interruptor apagado (existente)
- `resources/js/Pages/Decks/Index.vue`: aviso de mazo con escenarios apagados (existente)
- `tests/`: tests (existente)

## Criterios de aceptación
- **CAP19-F01-AC05:** Dado un escenario, entonces su texto dice si su efecto favorece solo a su dueño o es una regla para los dos canales, y el motor lo aplica exactamente así.
- **CAP19-F02-AC01:** Dado el catálogo, entonces la categoría «Construcción» pasa a llamarse «Lugar», sin cambiar ningún slug.
- **CAP19-F02-AC02:** Dado el experimento activado, entonces existen 5 escenarios de categoría «Lugar» (Andorra convertida y 4 nuevos, con los valores de OQ-022), obtenibles en sobres según su rareza y válidos en los mazos como cualquier otra carta.
- **CAP19-F02-AC03:** Dado un mazo con escenarios, cuando se apaga el experimento, entonces el mazo sigue siendo válido: los escenarios nuevos que contenga se juegan como memes sin efecto hasta que se vuelva a encender, y el jugador ve un aviso en «Mis mazos».

## Contratos de implementación
`stage.scope` es `owner` o `both`, y el texto de la carta lo dice. Con el interruptor apagado, un escenario nuevo en mano se juega como un meme sin efecto (CAP19-F02-AC03).

## Ajustes y glosario
Lugar, Escenario.

## Diseño
Los lugares usan el color `--c-lugar`. El rótulo de categoría pasa a «Lugar».

## Relaciones y prerrequisitos
**OQ-022 (valores).** Sin resolver, se usan los de la propuesta y se anota como GAP. OQ-024 (sin límite por mazo).

## Primer checkpoint
Falla primero `test_CAP19_F02_AC01_construccion_pasa_a_lugar_sin_cambiar_slugs`.

## Definition of Done
- [ ] test_CAP19_F02_AC01_construccion_pasa_a_lugar_sin_cambiar_slugs
- [ ] CAP19_F01_AC05 cada escenario aplica su efecto al dueño o a los dos según su scope (Vitest, uno por escenario)
- [ ] test_CAP19_F02_AC02_los_escenarios_salen_en_sobres_y_valen_en_mazos_con_el_interruptor_encendido
- [ ] test_CAP19_F02_AC03_con_el_interruptor_apagado_no_salen_y_los_mazos_siguen_validos_con_aviso
- [ ] CAP05_F02_AC09 (ningún sobre da beneficio) sigue en verde con las cartas nuevas
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Más escenarios y límites por mazo.
