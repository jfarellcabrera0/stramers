# Plan v0.2: progresión, dificultad y perfil

Borrador para revisión humana, del 2026-11-29. Sale del PRD (CAP11 a CAP16). La definición vive en estos ficheros; el estado vive en el tracker. Todavía no se ha publicado ninguna unidad en el tracker.

v0.1 está completa en `main`, así que ninguna unidad depende de v0.1.

## Cómo leer la tabla
- **Tier:** S, M o L, según las señales de `docs/process/work-unit-template.md`.
- **Dependencias:** `(s)` significa `start`: no se empieza hasta que la otra unidad esté en `main`. `(i)` significa `integration`: se puede empezar antes, pero quedan comprobaciones pendientes hasta la fusión.
- **Dominios:** los códigos de `docs/tech/dominios.md`. PRG (Progresión) es nuevo en v0.2.
- **Cobertura:** cada AC de CAP11 a CAP16 está en exactamente una unidad. El script que generó estos ficheros lo comprobó.

| Unidad | Resultado | Tier | Dominios | ACs | Depende de |
|---|---|---|---|---|---|
| [v0.2/01](01-tracer-servidor-dirige-partida.md) | Tracer: «Jugar» crea la partida en el servidor y pasar turno lo resuelve el servidor | L | CMB, PLT | CAP11-F01-AC01, CAP11-F01-AC07, CAP11-F01-AC09 | — |
| [v0.2/02](02-acciones-en-el-servidor.md) | Todas las acciones del jugador las aplica el servidor, sin duplicados y con las cartas del inicio | L | CMB, CAT | CAP11-F01-AC08, CAP11-F01-AC11, CAP11-F01-AC12, CAP11-F01-AC13 | 01 (s) |
| [v0.2/03](03-retomar-y-abandonar.md) | Recargar la página retoma la partida y las que no terminan caducan | M | CMB, PLT | CAP11-F01-AC10, CAP11-F01-AC05 | 02 (s) |
| [v0.2/04](04-recompensa-por-victoria.md) | Una victoria válida da monedas según la dificultad, con un tope diario | L | PRG, COL, CMB | CAP11-F02-AC01, CAP11-F02-AC02, CAP11-F02-AC03 | 02 (s) |
| [v0.2/05](05-elegir-dificultad.md) | El jugador elige Fácil, Normal o Difícil antes de jugar | M | CMB, IDN, PLT | CAP12-F01-AC01, CAP12-F01-AC02, CAP12-F01-AC04 | 01 (s) |
| [v0.2/06](06-ia-facil-y-dificil.md) | La IA Fácil gana claramente menos que la Normal y la Difícil claramente más | M | CMB | CAP12-F01-AC03 | 05 (s) |
| [v0.2/07](07-informe-de-equilibrio.md) | Un comando genera el informe de equilibrio reproducible | S | CMB, CAT | CAP12-F02-AC01 | — |
| [v0.2/08](08-ajuste-de-equilibrio.md) | El catálogo queda dentro de los rangos de equilibrio, con cada cambio aprobado por un humano | M | CAT, CMB | CAP12-F02-AC02 | 07 (s) |
| [v0.2/09](09-experiencia-y-nivel.md) | Las partidas válidas dan experiencia y el menú muestra el nivel | M | PRG, IDN, PLT | CAP13-F01-AC01, CAP13-F01-AC02, CAP13-F01-AC04 | 04 (s) |
| [v0.2/10](10-subida-de-nivel.md) | Subir de nivel da monedas y se celebra en la pantalla de fin | M | PRG, COL | CAP13-F01-AC03 | 09 (s) |
| [v0.2/11](11-logros-catalogo-y-pantalla.md) | El jugador ve la lista de logros con los que ha desbloqueado | M | PRG, PLT | CAP14-F01-AC01, CAP14-F01-AC02 | — |
| [v0.2/12](12-logros-fuera-de-partida.md) | Abrir sobres, crear mazos, completar la colección o hacer amigos desbloquea logros | M | PRG, TND, MAZ, SOC, COL | CAP14-F01-AC03 | 11 (s) |
| [v0.2/13](13-logros-de-partida.md) | Los logros de partida se desbloquean con los eventos del servidor | M | PRG, CMB | CAP14-F01-AC05 | 11 (s), 02 (s) |
| [v0.2/14](14-perfil-publico.md) | Cada jugador tiene un perfil público sin datos privados | M | SOC, PRG, IDN, PLT | CAP15-F01-AC01, CAP15-F01-AC02, CAP15-F01-AC03 | 09 (s), 11 (s) |
| [v0.2/15](15-pantallas-de-cuenta-retro.md) | Registro, inicio de sesión y perfil de cuenta tienen el estilo retro del juego | M | PLT, IDN | CAP16-F01-AC01, CAP16-F01-AC02, CAP16-F01-AC03 | — |

## Orden y paralelismo

```
01 tracer servidor dirige ─┬─ 02 acciones en servidor ─┬─ 04 recompensa ─ 09 XP y nivel ─┬─ 10 subida de nivel
                           │                           │                                 └─ 14 perfil público ◄─┐
                           │                           ├─ 13 logros de partida ◄──────┐                         │
                           │                           └─ 03 retomar y abandonar       │                         │
                           └─ 05 elegir dificultad ─ 06 IA fácil y difícil            │                         │
11 logros: datos y pantalla ─┬─ 12 logros fuera de partida                           │                              │
                             ├───────────────────────────────────────────────────────┘                              │
                             └──────────────────────────────────────────────────────────────────────────────────────┘
07 informe de equilibrio ─ 08 ajuste de equilibrio (lo aprueba un humano)
15 pantallas de cuenta retro (independiente)
```

Hay cuatro líneas que pueden arrancar a la vez:
- **01** (el servidor dirige la partida): bloquea la mitad del plan y necesita ADR-0006 aceptado;
- **07** (informe de equilibrio);
- **11** (logros);
- **15** (pantallas de cuenta).

**Puntos de choque entre líneas paralelas:**
- `resources/js/Pages/Menu.vue`;
- `resources/js/Pages/Match/Play.vue` y `resources/js/Game/ui/useMatch.js`, porque los tocan 01, 02, 04, 09, 10 y 13;
- `config/stramers.php`;
- `app/Services/Progression.php`;
- `database/migrations/`.

## Revisión
- El revisor A revisa siempre.
- El revisor B revisa además las unidades 01, 02, 04, 10, 12 y 14, porque tocan entrada no confiable del navegador, procesos externos, información oculta, monedas o datos de otros jugadores.
- La unidad 08 además necesita la aprobación explícita de la persona responsable para cada carta que cambie.
