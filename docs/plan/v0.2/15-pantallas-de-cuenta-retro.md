---
{"scheduling": {"version": 1, "id": "v0.2/15", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 15, "tier": "M", "dependencies": [], "domains": ["PLT", "IDN"], "paths": ["resources/js/Pages/Welcome.vue", "resources/js/Pages/Auth/", "resources/js/Pages/Profile/Show.vue", "resources/js/Layouts/AuthLayout.vue", "resources/js/Components/", "resources/views/app.blade.php", "tailwind.config.js"], "hotspots": ["resources/views/app.blade.php", "tailwind.config.js"]}}
---
# Unidad v0.2/15: Registro, inicio de sesión y perfil de cuenta tienen el estilo retro del juego

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-15-pantallas-de-cuenta-retro`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Las pantallas de Jetstream pasan al estilo retro y desaparece la fuente Figtree.

## Alcance y camino
Solo interfaz. Las funciones y las rutas de Jetstream no cambian.

## Dominios afectados
PLT (Plataforma), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Welcome.vue`: bienvenida retro (existente)
- `resources/js/Pages/Auth/`: pantallas de autenticación (existente)
- `resources/js/Pages/Profile/Show.vue`: perfil de cuenta (existente)
- `resources/js/Layouts/AuthLayout.vue`: layout retro para autenticación (planificada)
- `resources/js/Components/`: componentes Jetstream reestilizados o sustituidos (existente)
- `resources/views/app.blade.php`: quitar Figtree (fonts.bunny.net) (existente)
- `tailwind.config.js`: fuente sans (existente)

## Criterios de aceptación
- **CAP16-F01-AC01:** Dadas las pantallas de bienvenida, registro, inicio de sesión, recuperación de contraseña, verificación en dos pasos y perfil, entonces usan el layout y el estilo retro de `docs/design/estilo.md`, y la aplicación no carga más fuentes que Press Start 2P y VT323.
- **CAP16-F01-AC02:** Dada una pantalla de 600 px de ancho o menos, entonces ninguna de esas pantallas tiene desplazamiento horizontal y sus botones miden al menos 44 px de alto.
- **CAP16-F01-AC03:** Dadas esas pantallas, entonces todas sus funciones de Jetstream siguen funcionando igual que en v0.1.

## Contratos de implementación
No se tocan las acciones de Fortify ni las rutas. Los tests de Jetstream existentes son la red de seguridad (CAP16-F01-AC03).

## Ajustes y glosario
—

## Diseño
`docs/design/estilo.md`. Captura a 390 px y en escritorio de cada pantalla en el PR (GAP-004).

## Relaciones y prerrequisitos
Hallazgo de la revisión de v0.1 (la fuente Figtree se cargaba desde fonts.bunny.net).

## Primer checkpoint
Falla primero `test_CAP16_F01_AC01_layout_no_carga_figtree` (el HTML de /login no contiene fonts.bunny.net).

## Definition of Done
- [ ] test_CAP16_F01_AC01_no_carga_fuentes_fuera_de_press_start_y_vt323
- [ ] Prueba manual de CAP16_F01_AC01 y AC02 con Playwright a 390 px, documentada en el PR
- [ ] test_CAP16_F01_AC03 todos los tests de Jetstream siguen en verde
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: muchas pantallas, solo interfaz.

## Fuera de alcance
Cambios de funcionalidad de la cuenta.
