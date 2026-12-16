---
{"scheduling": {"version": 1, "id": "v0.6/06", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 6, "tier": "M", "dependencies": [{"task": "v0.6/01", "gate": "integration"}], "domains": ["PLT", "CMB"], "paths": ["resources/js/audio/", "resources/js/Game/ui/sound.js"], "hotspots": []}}
---
# Unidad v0.6/06: Stramers suena: efectos y música sintetizados en el navegador

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-06-audio-sintetizado`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.6/01](01-tracer-cola-de-animaciones.md) (integration).
- **Origen:** «Stramers · Rediseño de cartas», página «Rediseño total» (Design, https://claude.ai/code/artifact/af5c2e0d-dd76-45ae-b950-8eb7d22655b4); artboards: Sonido · banco de pruebas. Petición de la persona responsable del 2026-12-16 (GAP-090).

## Qué construir
Módulo `@/audio` con `sfx.play(nombre, opciones)`, `sfx.setExpansion(id)` y `music.play(pista, { tension })`, todo con Web Audio, sin archivos:
1. Efectos de interfaz, combate (elegir, embestida, golpe, muerte), sobres (temblor, rasgado, destello), revelado por rareza (plop, ding, acorde, fanfarria) y resultado.
2. Música: solo las pistas de partida «C · lo-fi» (80 bpm) y «D · sombría» (76 bpm), con capa de tensión cuando queda poca vida. El menú va sin música.
3. Cada sonido se dispara en el mismo fotograma que su animación; el tono varía ±3 % por disparo.
4. En móvil el audio se activa con el primer toque. Sustituye a `Game/ui/sound.js`.

## Alcance y camino
Interfaz (Vue) salvo que se diga lo contrario. Sin cambios de reglas del motor, de catálogo ni de economía.

## Dominios afectados
PLT, CMB. Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/audio/`
- `resources/js/Game/ui/sound.js`

## Criterios de aceptación
La spec no tiene ACs para este rediseño. Criterios locales (GAP-090), sin referencia `CAP` salvo las que se citan:
- **API:** `sfx.play('golpe')` produce un sonido y no lanza error sin contexto de audio (tests con un doble de `AudioContext`).
- **Variación:** dos disparos seguidos del mismo efecto difieren en tono dentro de ±3 %.
- **Desbloqueo:** antes del primer gesto no suena nada; tras él, sí.
- **Silencio:** con el sonido desactivado (v0.6/09) no se crea ningún nodo.

## Contratos de implementación
Decidido (P3, 2026-12-16): solo se portan «C · lo-fi» y «D · sombría»; «Menú», «A · épica» y «B · ritmo» no. Defecto reversible: el menú queda sin música y la partida elige C o D al azar al empezar.

## Ajustes y glosario
Términos de `GLOSSARY.md` (bits, viewers, sobre, mesa, invocación…). «Expansión» no está en el glosario: si se usa en la interfaz, hay que añadirlo antes con un PR de documentación.

## Diseño
Artboards citados en «Origen». Tiempos, tamaños y colores salen de ahí; si chocan con `docs/design/estilo.md`, manda `estilo.md` hasta que se actualice.

## Relaciones y prerrequisitos
GAP-090. Preguntas abiertas en el [PLAN](PLAN.md).

## Primer checkpoint
El primer test del DoD falla; el camino mínimo que lo pasa es el punto 1 de «Qué construir».

## Definition of Done
- [ ] Test del criterio «API»
- [ ] Test del criterio «Variación»
- [ ] Test del criterio «Desbloqueo»
- [ ] Test del criterio «Silencio»
- [ ] Respeta `prefers-reduced-motion` donde haya movimiento
- [ ] Sin desplazamiento horizontal a 360 y 390 px
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Expansiones nuevas con cartas nuevas, «Próximamente», el regalo de 2 sobres al salir una expansión (P2: va con la primera expansión) y cualquier cambio de precios, recompensas o equilibrio.
