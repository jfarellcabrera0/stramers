---
{"scheduling": {"version": 1, "id": "v0.4/03", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 3, "tier": "S", "dependencies": [{"task": "v0.4/01", "gate": "start"}], "domains": ["PLT", "COL", "MAZ", "IDN"], "paths": ["resources/js/Components/Nav/SubTabs.vue", "resources/js/Pages/Collection/Index.vue", "resources/js/Pages/Catalog/Index.vue", "resources/js/Pages/Decks/Index.vue", "resources/js/Pages/More.vue", "resources/js/Pages/Profile/Show.vue"], "hotspots": []}}
---
# Unidad v0.4/03: «Colección» agrupa cartas, catálogo y mazos, y «Más» reúne el resto con nombres claros

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.4-03-coleccion-y-mas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.4/01](01-tracer-cabecera-y-barra.md) (start).

## Qué construir
Pestañas internas en Colección y la pantalla «Más» definitiva. «Perfil» de Jetstream pasa a llamarse «Cuenta» en toda la app.

## Alcance y camino
Interfaz.

## Dominios afectados
PLT (Plataforma), COL (Colección y monedas), MAZ (Mazos), IDN (Identidad). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Components/Nav/SubTabs.vue`: pestañas internas (planificada)
- `resources/js/Pages/Collection/Index.vue`: pestaña «Mis cartas» (existente)
- `resources/js/Pages/Catalog/Index.vue`: pestaña «Catálogo» (existente)
- `resources/js/Pages/Decks/Index.vue`: pestaña «Mis mazos» (existente)
- `resources/js/Pages/More.vue`: Logros, Mi perfil, Cuenta, Sonido, Tutorial, Cerrar sesión (y Administrar cartas) (existente)
- `resources/js/Pages/Profile/Show.vue`: título «Cuenta» (existente)

## Criterios de aceptación
- **CAP20-F02-AC02:** Dada la pestaña «Colección», entonces agrupa en pestañas internas «Mis cartas», «Catálogo» y «Mis mazos».
- **CAP20-F02-AC03:** Dada la pestaña «Más», entonces agrupa «Logros», «Mi perfil», «Cuenta», «Sonido», «Tutorial» y «Cerrar sesión», más «Administrar cartas» si el jugador es administrador.
- **CAP20-F03-AC02:** Dados el perfil público propio y los ajustes de la cuenta, entonces se llaman de forma distinta en toda la app: «Mi perfil» (lo que ven los demás) y «Cuenta» (email, contraseña, verificación en dos pasos y borrar la cuenta).

## Contratos de implementación
«Tutorial» en «Más» enlaza a la ruta del tutorial cuando exista (v0.4/07); hasta entonces no se muestra (como CAP07-F01-AC02).

## Ajustes y glosario
Cuenta, Perfil público, Colección.

## Diseño
docs/design/estilo.md, «Navegación».

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero el Vitest de «Más» que exige los seis accesos y «Administrar cartas» solo para administradores.

## Definition of Done
- [ ] Vitest: CAP20_F02_AC02 Colección muestra las tres pestañas y marca la activa
- [ ] Vitest: CAP20_F02_AC03 Más muestra sus accesos y Administrar cartas solo a administradores
- [ ] test_CAP20_F03_AC02_no_queda_el_rotulo_perfil_para_la_cuenta (búsqueda en las páginas)
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S.

## Fuera de alcance
Ajustes nuevos de cuenta.
