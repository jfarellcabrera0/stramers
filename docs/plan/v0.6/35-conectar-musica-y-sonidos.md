---
{"scheduling": {"version": 1, "id": "v0.6/35", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 35, "tier": "M", "dependencies": [], "domains": ["PLT", "CMB", "TND"], "paths": ["resources/js/audio/", "resources/js/Game/ui/", "resources/js/Components/Shop/PackReveal.vue", "resources/js/Pages/Match/", "resources/js/Components/"], "hotspots": []}}
---
# Unidad v0.6/35: Conectar la música y los sonidos que ya existen

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-35-conectar-musica-y-sonidos`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.
- **Origen:** revisión pedida por la persona responsable el 2026-12-17. v0.6/06 dejó hecho el módulo `@/audio`, pero solo la partida lo usa, y solo para efectos. La música (`music.play`) no se llama en ningún sitio y los efectos de interfaz, sobres y resultado no suenan.

## Qué construir
1. **Música de partida:** al empezar una partida suena «C · lo-fi» o «D · sombría», elegida al azar (contrato de v0.6/06), con la capa de tensión cuando queda poca vida. Para al terminar la partida o al salir de ella. El menú sigue sin música (P3).
2. **Interfaz:** `clic` en los botones principales (`PixelButton` y pestañas); `bit` al gastar o ganar monedas en la tienda.
3. **Sobres:** en `PackReveal`, `temblor`, `rasgado` y `destello` en el mismo fotograma que su animación, y al revelar cada carta el sonido de su rareza (`plop`, `ding`, `acorde`, `fanfarria`).
4. **Resultado:** `victoria` o `derrota` al aparecer la pantalla de resultado, sin repetirlo si ya sonó en la mesa.
5. Todo respeta el ajuste Sonido que ya existe. Si hace falta, ese ajuste cubre también la música. No se cambia el valor por defecto (apagado).

## Alcance y camino
Solo interfaz (Vue/JS). Sin cambios en `SOUNDS`, `TRACKS` ni en las reglas del motor, la economía o el catálogo.

## Dominios afectados
PLT, CMB, TND.

## Rutas afectadas
- `resources/js/audio/` (existente)
- `resources/js/Game/ui/` (existente)
- `resources/js/Components/Shop/PackReveal.vue` (existente)
- `resources/js/Pages/Match/` (existente)

## Criterios de aceptación
Criterios locales (v0.6/06, GAP-090):
- **Música:** al montar la partida con el sonido activado se llama a `music.play` con `lofi` o `sombria`, y al desmontarla se para.
- **Sin música en el menú:** en el menú no se llama a `music.play`.
- **Sobres:** abrir un sobre dispara `temblor`, `rasgado` y `destello`, y un sonido por carta según su rareza (legendaria → `fanfarria`).
- **Interfaz:** pulsar un `PixelButton` dispara `clic`.
- **Silencio:** con el sonido desactivado no suena nada ni se crea ningún nodo de audio.
- **Movimiento reducido:** los sonidos siguen sonando aunque se quite la animación.

## Contratos de implementación
Usa `@/audio` (`sfx`, `music`) o la fachada `Game/ui/sound.js`. Los tests usan un doble de `AudioContext` o un espía del módulo.

## Ajustes y glosario
Términos de `GLOSSARY.md`.

## Relaciones y prerrequisitos
v0.6/06 (hecha), GAP-090.

## Primer checkpoint
Falla el test de «Música».

## Definition of Done
- [ ] Test «Música»
- [ ] Test «Sin música en el menú»
- [ ] Test «Sobres»
- [ ] Test «Interfaz»
- [ ] Test «Silencio»
- [ ] CI en verde

## Tamaño y planificación
Tier M.

## Fuera de alcance
Activar el sonido por defecto (decisión de producto), música en el menú y pistas nuevas.
