---
{"scheduling": {"version": 1, "id": "v0.2/11", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 11, "tier": "M", "dependencies": [], "domains": ["PRG", "PLT"], "paths": ["database/data/logros.json", "database/migrations/*_create_achievement_user_table.php", "app/Services/Achievements.php", "app/Http/Controllers/AchievementController.php", "resources/js/Pages/Achievements/Index.vue", "resources/js/Pages/Menu.vue", "tests/Feature/Progression/AchievementsTest.php"], "hotspots": ["database/migrations/", "resources/js/Pages/Menu.vue", "routes/web.php"]}}
---
# Unidad v0.2/11: El jugador ve la lista de logros con los que ha desbloqueado

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-11-logros-catalogo-y-pantalla`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Los logros como datos, la tabla de desbloqueos y la pantalla «Logros». El método `Achievements::unlock(User, slug)` queda listo (idempotente, con recompensa y notificación), pero esta unidad no lo engancha a ningún evento.

## Alcance y camino
Datos, base de datos, servicio, controlador e interfaz.

## Dominios afectados
PRG (Progresión), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `database/data/logros.json`: definición de logros (planificada)
- `database/migrations/*_create_achievement_user_table.php`: desbloqueos (planificada)
- `app/Services/Achievements.php`: carga, consulta y desbloqueo idempotente (planificada)
- `app/Http/Controllers/AchievementController.php`: index (planificada)
- `resources/js/Pages/Achievements/Index.vue`: pantalla «Logros» (planificada)
- `resources/js/Pages/Menu.vue`: acceso «Logros» (existente)
- `tests/Feature/Progression/AchievementsTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP14-F01-AC01:** Dado el juego, entonces existe una lista de logros definida como datos. Cada logro tiene slug, nombre, descripción, icono, condición y recompensa en monedas.
- **CAP14-F01-AC02:** Dado un jugador, cuando abre «Logros» desde el menú principal, entonces ve sus logros desbloqueados con la fecha y, atenuados, los que le faltan, con su descripción y el contador «X de N».

## Contratos de implementación
Formato de `logros.json`: `{ slug, name, description, icon, reward, trigger: { type, ... } }`. `unlock` usa la unicidad `(user_id, achievement_slug)` para no desbloquear dos veces; la recompensa va con `Wallet`, motivo `achievement`; la notificación usa `kind: "achievement"` (contrato de v0.1/20).

## Ajustes y glosario
Logro, Recompensa, Notificación.

## Diseño
Rejilla de iconos pixelados; los bloqueados, atenuados.

## Relaciones y prerrequisitos
OQ-015 (resuelta: los 12 logros propuestos, con tramos de 100, 250 y 500 monedas que se revisan en el PR).

## Primer checkpoint
Falla primero `test_CAP14_F01_AC02_pantalla_muestra_desbloqueados_y_contador`.

## Definition of Done
- [ ] test_CAP14_F01_AC01_logros_json_valido_slugs_unicos_y_campos
- [ ] test_CAP14_F01_AC02_pantalla_desbloqueados_con_fecha_bloqueados_y_contador
- [ ] test_unlock_idempotente_abona_una_vez_y_notifica
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: persistencia nueva sencilla; el contrato de notificaciones ya existe.

## Fuera de alcance
Disparar logros (v0.2/12 y 13).
