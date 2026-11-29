---
{"scheduling": {"version": 1, "id": "v0.2/14", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 14, "tier": "M", "dependencies": [{"task": "v0.2/09", "gate": "start"}, {"task": "v0.2/11", "gate": "start"}], "domains": ["SOC", "PRG", "IDN", "PLT"], "paths": ["app/Http/Controllers/ProfileController.php", "app/Http/Resources/PublicProfile.php", "app/Policies/ProfilePolicy.php", "resources/js/Pages/Profile/Public.vue", "resources/js/Pages/Menu.vue", "resources/js/Pages/Friends/Index.vue", "tests/Feature/Social/PublicProfileTest.php"], "hotspots": ["resources/js/Pages/Menu.vue", "routes/web.php"]}}
---
# Unidad v0.2/14: Cada jugador tiene un perfil público sin datos privados

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-14-perfil-publico`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/09](09-experiencia-y-nivel.md) (start), [v0.2/11](11-logros-catalogo-y-pantalla.md) (start).

## Qué construir
La página de perfil, propia y de otros, con nivel, V/D por dificultad, logros y progreso de colección.

## Alcance y camino
Controlador, recurso, política e interfaz.

## Dominios afectados
SOC (Social), PRG (Progresión), IDN (Identidad), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/ProfileController.php`: GET /jugadores/{nick} (planificada)
- `app/Http/Resources/PublicProfile.php`: solo los campos permitidos (planificada)
- `app/Policies/ProfilePolicy.php`: visibilidad según OQ-016 (planificada)
- `resources/js/Pages/Profile/Public.vue`: perfil (planificada)
- `resources/js/Pages/Menu.vue`: «Mi perfil» (existente)
- `resources/js/Pages/Friends/Index.vue`: enlace a perfil y búsqueda por nick (existente)
- `tests/Feature/Social/PublicProfileTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP15-F01-AC01:** Dado un jugador, cuando abre su propio perfil desde el menú principal o el de un amigo desde «Amigos», entonces ve: nick, nivel, fecha de alta, victorias y derrotas por dificultad, logros desbloqueados y número de cartas de su colección («X de N»).
- **CAP15-F01-AC02:** Dado un jugador, cuando busca un nick que existe, entonces puede ver su perfil según la visibilidad de OQ-016. Si no puede verlo o el nick no existe, recibe la misma respuesta 404, para no revelar si existe.
- **CAP15-F01-AC03:** Dado cualquier perfil, entonces nunca muestra el email, el saldo de monedas, los mazos, el rol de administrador ni ningún otro dato de la cuenta.

## Contratos de implementación
La respuesta se construye con una lista blanca de campos (`PublicProfile`), nunca con el modelo `User` (error de la rama `joel`). Un perfil no visible devuelve 404, igual que un nick inexistente. Límite de 60 búsquedas por minuto.

## Ajustes y glosario
Perfil público, Nivel, Logro, Nick.

## Diseño
Panel retro con un avatar pixelado generado a partir del nick (mismo generador que los sprites).

## Relaciones y prerrequisitos
**OQ-016 (visibilidad).** Sin resolver, se usa el defecto A y se anota como GAP. Errores de las ramas de 2025 en `docs/tech/legado.md`.

## Primer checkpoint
Falla primero `test_CAP15_F01_AC03_no_expone_email_ni_monedas`.

## Definition of Done
- [ ] test_CAP15_F01_AC01_perfil_propio_y_de_amigo_con_campos
- [ ] test_CAP15_F01_AC02_busqueda_por_nick_y_404_igual_si_no_visible_o_inexistente
- [ ] test_CAP15_F01_AC03_no_expone_email_monedas_mazos_ni_admin (comprueba las claves exactas de las props)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: datos de otros jugadores (revisor B), sin persistencia nueva.

## Fuera de alcance
Editar el perfil (ya está en Jetstream), avatares y fondos (`LATER.md`).
