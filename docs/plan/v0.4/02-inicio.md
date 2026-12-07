---
{"scheduling": {"version": 1, "id": "v0.4/02", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 2, "tier": "M", "dependencies": [{"task": "v0.4/01", "gate": "start"}], "domains": ["PLT", "CMB", "PRG"], "paths": ["resources/js/Pages/Menu.vue", "resources/js/Components/Home/", "resources/js/Pages/Profile/Public.vue"], "hotspots": ["resources/js/Pages/Menu.vue"]}}
---
# Unidad v0.4/02: Inicio: resumen del jugador y tarjeta «Jugar» en una sola pantalla

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-02-inicio`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/01](01-tracer-cabecera-y-barra.md) (start).

## Qué construir
La pantalla de inicio nueva: resumen compacto y tarjeta «Jugar» (dificultad, Jugar y «Jugar contra un amigo»), sin desplazamiento en 390×664. Las victorias y derrotas por dificultad se mudan a «Mi perfil».

## Alcance y camino
Interfaz. Las props del menú actual ya traen casi todo; si falta algo, se añade al controlador.

## Dominios afectados
PLT (Plataforma), CMB (Combate), PRG (Progresión). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Menu.vue`: pasa a «Inicio» (existente)
- `resources/js/Components/Home/`: PlayerSummary y PlayCard (planificada)
- `resources/js/Pages/Profile/Public.vue`: recibe las V/D por dificultad (existente)

## Criterios de aceptación
- **CAP20-F01-AC01:** Dado un jugador que inicia sesión, entonces llega a «Inicio». Arriba ve un resumen compacto (nick, nivel con su barra, monedas y mazo seleccionado) y debajo una tarjeta «Jugar» con el selector de dificultad, el botón «Jugar» y el acceso «Jugar contra un amigo». En una pantalla de 390×664 todo cabe sin desplazarse.
- **CAP20-F01-AC02:** Dado «Inicio», entonces no muestra las victorias y derrotas por dificultad, que pasan a «Mi perfil». Si hay una partida en curso, la tarjeta «Jugar» se convierte en «Continuar partida».

## Contratos de implementación
Con una partida en curso, la tarjeta dice «Continuar partida» (CAP11-F01-AC10).

## Ajustes y glosario
Inicio (el menú principal en la interfaz, OQ-031; identificador `menu`), Dificultad, Mazo seleccionado.

## Diseño
docs/design/estilo.md, «Navegación» (Inicio).

## Relaciones y prerrequisitos
CAP07-F01 (v0.1) sigue cumpliéndose.

## Primer checkpoint
Falla primero el test Feature que exige que las props de Inicio no lleven las V/D por dificultad y que «Mi perfil» sí las lleve.

## Definition of Done
- [ ] test_CAP20_F01_AC02_inicio_sin_vd_por_dificultad_y_perfil_con_ellas
- [ ] Vitest: CAP20_F01_AC01 la tarjeta Jugar tiene dificultad, Jugar y Jugar contra un amigo
- [ ] Vitest: CAP20_F01_AC02 con partida en curso dice Continuar partida
- [ ] Prueba manual de CAP20_F01_AC01 (sin desplazamiento a 390×664), con captura en el PR
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Cambios de lógica de partida.
