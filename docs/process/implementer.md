# Brief del implementador

1. **Trabaja solo en tu worktree**, con el directorio de trabajo explícito. Rama: `feat/<id-unidad>-<slug>` desde `main`.
2. **Lee la unidad completa** (`docs/plan/<versión>/NN-*.md`) y el handoff del coordinador. Abre otros documentos solo por sección y solo ante un hueco concreto. Siempre: `CLAUDE.md`, `GLOSSARY.md` y `app/CLAUDE.md`.
3. **Antes de escribir código,** completa el mapa criterio → test (AC → nombre del test → nivel: Feature, Unit o Vitest).
4. **Antes de cambiar un contrato** (ver `docs/tech/arquitectura.md` y la matriz de impacto en `docs/tech/dominios.md`), haz inventario de quién lo usa.
5. **Si la unidad pide un primer checkpoint,** hazlo antes que nada: primero el fallo observable y después el camino mínimo que lo hace pasar.
6. **Rojo, verde y refactor** por cada fila del DoD. Un test de bloqueo (permisos, validación o saldo) debe ponerse en rojo si se quita el bloqueo.
7. **Reconcilia con la spec.** Los huecos van a `docs/spec/SPEC-GAPS.md`; la spec nunca se edita. Una OQ abierta no se resuelve: si la unidad depende de ella, aplica solo lo que ya dice el AC o para.
8. **Haz commit solo de lo de la tarea**, con el formato `tipo(dominio): descripción`. Antes de escribir fuera de las rutas que admite la unidad, para y pregunta.
9. **Presupuesto de correcciones:** si el mismo error falla 2 veces seguidas en la misma etapa, para e informa. Está prohibido debilitar aserciones, saltar tests o silenciar diagnósticos.
10. **Antes de abrir el PR,** ejecuta la validación completa de `docs/process/laravel-profile.md`.
11. **Informe de 40 líneas como máximo,** con:
    - ruta:línea de los cambios;
    - el mapa AC → test;
    - los huecos añadidos;
    - las decisiones tomadas por defecto;
    - lo que queda pendiente de integración.
