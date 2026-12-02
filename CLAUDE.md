# Stramers

Juego de cartas coleccionables sobre la cultura de internet: las cartas son streamers, youtubers, memes y lugares. El jugador colecciona cartas abriendo sobres, monta mazos y juega partidas contra la IA. Su vida son los viewers de su directo y su recurso por turno son los bits.

## Qué es este repo
- `docs/spec`: el QUÉ. Punto de entrada: `docs/spec/PRD.md`.
- `docs/tech`: el CÓMO. Entradas: `docs/tech/arquitectura.md`, `docs/tech/dominios.md`, `docs/tech/legado.md` y `docs/tech/adr/`.
- `docs/design`: el ASPECTO. Entrada: `docs/design/estilo.md`.
- `docs/process`: cómo se trabaja (briefs, plantilla de unidad, perfil de comandos).
- `docs/plan`: unidades de trabajo. La definición vive aquí y el estado en el tracker (ver «Seguimiento»).
- `prototipo/`: prototipo jugable del combate (HTML único). Es la referencia de reglas y aspecto del combate hasta que se porte (ver `docs/plan/v0.1`).
- Código Laravel 13 + Jetstream + Inertia + Vue 3 + Tailwind: `app/`, `routes/`, `database/`, `resources/js/` y `tests/`. Las reglas del árbol de código están en `app/CLAUDE.md`.

Cada árbol tiene su propio `CLAUDE.md`. Este solo contiene lo que aplica a todo el repo.

## Seguimiento (GitHub Project)
- El tracker es el Project privado «Stramers» (https://github.com/users/jfarellcabrera0/projects/4). Una unidad de `docs/plan` = un issue con su id en el título (`v0.3/04: …`), con el milestone de su versión.
- El estado vive solo en el Project. Nunca lo escribas en los ficheros de `docs/plan`.
- Cada PR de una unidad lleva `Closes #n` en el cuerpo y su id (`vX.Y/NN`) en el título. Así el issue pasa a Hecho al hacer merge.
- Antes de empezar una unidad, comprueba su issue y sus dependencias en el Project. Si una dependencia no está Hecha, no la empieces.
- Al abrir el PR, deja el issue en «En revisión». Al terminar la sesión, informa en el PR de lo hecho y de lo pendiente.
- Una sesión no crea, borra ni re-corta issues del Project. Si falta una unidad o sobra, lo dice en el informe final.

## Autonomía
- **Sin confirmar:** leer y editar, formatear, lint, compilar, ejecutar tests, hacer commit en la rama de la tarea (en su worktree), hacer push de esa rama y abrir PR.
- **Preguntar antes de:** merge, force-push, push a `main`, borrar trabajo ajeno, descartar cambios, desplegar, publicar o tocar algo fuera del proyecto.
- **Nunca lo hace una sesión:**
  - merge a `main`, desplegar ni publicar el juego;
  - tomar decisiones de producto (precios, recompensas, equilibrio de cartas, nombres de personas reales);
  - editar `docs/spec` fuera de un PR de documentación pedido por un humano;
  - crear o re-cortar tareas en el tracker;
  - tocar bases de datos compartidas o entornos desplegados;
  - borrar ramas remotas.

## Modo desatendido
Si nadie responde:
1. Aplica el defecto más estrecho y reversible y anótalo en `docs/spec/SPEC-GAPS.md`.
2. Si no hay defecto seguro, aparca la unidad y explica por qué.
3. Pasa a la siguiente unidad cuyas dependencias estén cumplidas.
4. Termina con un informe.

Nunca inventes una respuesta a una OQ abierta.

## Alcance y plazo
- Quédate en la tarea. Sin refactors ni "ya que estoy".
- Versión en curso: **v0.3.1**, el cierre de v0.3 (plan en `docs/plan/v0.3.1`), y después **v0.4**, móvil más claro (plan en `docs/plan/v0.4`), y **v0.5**, el experimento del escenario compartido (plan en `docs/plan/v0.5`). v0.1, v0.2, v0.2.1 y v0.3 están terminadas.
- **Despliegue:** la sesión prepara la imagen, los manifiestos y la guía, pero nunca aplica nada al clúster de la persona responsable (ADR-0007). Lo que está en `LATER.md` queda fuera.
- No preguntes lo que puedes resolver: elige un defecto razonable y declara la suposición.
- Termina y para.

## Terminología
Los términos canónicos están en `GLOSSARY.md` y se usan también en el código, con el identificador inglés que indica el glosario. Los sinónimos prohibidos no aparecen ni en la documentación, ni en la interfaz, ni en los identificadores.

## Formato de referencias
- Referencias cualificadas `<CAP>-<F>-<AC>`, por ejemplo `CAP05-F02-AC03`.
- OQ, OT, OR, GAP y ADR usan numeración plana y nunca se reutiliza.
- Las unidades de trabajo se citan como `vX.Y/NN` (por ejemplo, `v0.2/04`).

## Ramas y commits
- Ramas: `<feat|fix|docs|chore>/<id-unidad>-<slug>`, por ejemplo `feat/v0.1-11-abrir-sobre`.
- Commit: `tipo(ámbito): descripción` en una línea, en español. El ámbito es el código de dominio en minúsculas (`cat`, `tnd`, `cmb`…; ver `docs/tech/dominios.md`).
- Rama base: `main`.
