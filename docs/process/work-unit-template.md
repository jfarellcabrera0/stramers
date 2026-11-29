# Plantilla de unidad de trabajo

Ruta: `docs/plan/<alcance>/NN-<slug>.md`.
- **La definición vive en Git; el estado vive en el tracker.** No escribas aquí el estado, la prioridad ni la persona asignada.
- **Los ACs se copian literalmente del PRD.**

```markdown
---
{ "scheduling": { "version": 1, "id": "<alcance>/<n>", "tracker": null,
  "repository": "jfarellcabrera0/stramers", "order": 0, "tier": "S|M|L",
  "dependencies": [ { "task": "<ID>", "gate": "start|integration" } ],
  "domains": ["CAT"],
  "paths": ["<ruta/>"], "hotspots": [] } }
---
# Unidad <id>: <título orientado a resultado>
## Identidad y resultado   (tipo de tarea, rama destino/base, preparación necesaria)
## Qué construir           (un comportamiento observable completo)
## Alcance y camino        (capas realmente necesarias; "no aplica" con motivo)
## Dominios afectados      (código: qué toca y qué hay que comprobar según la matriz de impacto)
## Rutas afectadas         (ruta — responsabilidad — existente/planificada)
## Criterios de aceptación (refs cualificadas + extracto literal acotado del PRD)
## Contratos de implementación (firmas, esquemas, errores, decisiones tomadas)
## Ajustes y glosario      (términos canónicos que usa)
## Diseño                  (o "no aplica" con motivo)
## Relaciones y prerrequisitos (OQ/OR/ADR/GAP relevantes)
## Primer checkpoint       (primer fallo observable y camino mínimo que pasa)
## Definition of Done
- [ ] <test con ref cualificada, p. ej. test_CAP05_F02_AC03_repetida_se_convierte_en_monedas>
- [ ] CI en verde
## Tamaño y planificación  (tier y señales que lo justifican)
## Fuera de alcance
```

## Tier
- **L:** si se cumple alguna de estas señales:
  - persistencia nueva con recuperación ante caídas;
  - transacción con varios participantes;
  - concurrencia o bloqueos;
  - ciclo de vida de almacenamiento;
  - autenticación o permisos;
  - contrato compartido con 2 o más consumidores;
  - tamaño grande.
- **S:** si se cumple todo esto:
  - es pequeña;
  - no tiene contrato compartido;
  - tiene 20 filas de DoD o menos;
  - no tiene ninguna señal de L.
- **M:** el resto.

Si las señales se contradicen, se elige el tier más alto.

## Dependencias
- **`start`:** no se puede empezar hasta que la otra unidad esté hecha y su código esté en `main`.
- **`integration`:** se puede empezar antes, pero quedan pendientes comprobaciones reales hasta que la otra unidad se haya fusionado.
