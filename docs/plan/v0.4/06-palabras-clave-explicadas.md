---
{"scheduling": {"version": 1, "id": "v0.4/06", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 6, "tier": "S", "dependencies": [{"task": "v0.4/05", "gate": "integration"}], "domains": ["CAT", "PLT"], "paths": ["resources/js/Components/Card/CardSheet.vue", "resources/js/Components/Card/keywords.js"], "hotspots": []}}
---
# Unidad v0.4/06: Tocar una palabra clave en una carta explica qué significa

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-06-palabras-clave-explicadas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/05](05-partida-mas-clara.md) (integration).

## Qué construir
En la hoja de carta, las palabras clave aparecen subrayadas y al tocarlas sale una burbuja con su explicación (los textos del glosario de las reglas del prototipo).

## Alcance y camino
Interfaz.

## Dominios afectados
CAT (Catálogo), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Components/Card/CardSheet.vue`: palabras clave tocables (existente)
- `resources/js/Components/Card/keywords.js`: textos del glosario del juego (planificada)

## Criterios de aceptación
- **CAP21-F02-AC03:** Dada la hoja de una carta, cuando su texto incluye una palabra clave (Silencio, Inmune, Evasión, Aturdido, Explosivo, Robavida, Gacha, Récord o Al entrar), entonces al tocarla se ve su explicación del glosario del juego.

## Contratos de implementación
Los textos de las palabras clave viven en un único sitio y se usan en la hoja y en las reglas.

## Ajustes y glosario
—

## Diseño
docs/design/estilo.md, «Partida».

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero el Vitest que toca «Silencio» y espera su explicación.

## Definition of Done
- [ ] Vitest: CAP21_F02_AC03 cada palabra clave de la lista se detecta y muestra su explicación
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S.

## Fuera de alcance
Palabras clave nuevas.
