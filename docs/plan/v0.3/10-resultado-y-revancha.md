---
{"scheduling": {"version": 1, "id": "v0.3/10", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 10, "tier": "M", "dependencies": [{"task": "v0.3/07", "gate": "start"}], "domains": ["CMB", "SOC", "PRG"], "paths": ["app/Services/MatchService.php", "app/Http/Resources/PublicProfile.php", "resources/js/Pages/Match/Play.vue", "tests/Feature/Match/FriendMatchResultTest.php"], "hotspots": []}}
---
# Unidad v0.3/10: Al terminar, los dos ven el resultado, queda en su historial y pueden pedir revancha

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.3-10-resultado-y-revancha`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.3/07](07-jugada-del-rival-en-tiempo-real.md) (start).

## Qué construir
El fin de una partida entre amigos: resultado para los dos, historial con el nick del rival, nada de recompensas, V/D aparte en el perfil y revancha.

## Alcance y camino
Servidor, perfil y pantalla de fin.

## Dominios afectados
CMB (Combate), SOC (Social), PRG (Progresión). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Services/MatchService.php`: fin sin Progression en modo friend (existente)
- `app/Http/Resources/PublicProfile.php`: V/D contra amigos (existente)
- `resources/js/Pages/Match/Play.vue`: fin y botón «Revancha» (existente)
- `tests/Feature/Match/FriendMatchResultTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP18-F03-AC01:** Dada una partida entre amigos terminada, entonces los dos ven el resultado y queda en el historial de ambos con el nick del rival. No da monedas, experiencia ni logros, y no cuenta en las victorias y derrotas contra la IA.
- **CAP18-F03-AC02:** Dado el perfil público de un jugador, entonces muestra aparte sus victorias y derrotas contra amigos.
- **CAP18-F03-AC03:** Dada una partida entre amigos terminada, cuando uno de los dos pulsa «Revancha», entonces el otro recibe una invitación nueva con las mismas reglas de CAP18-F01.

## Contratos de implementación
«Revancha» llama al mismo endpoint de invitar (v0.3/04) con las mismas reglas.

## Ajustes y glosario
Partida entre amigos, Revancha, Perfil público.

## Diseño
Pantalla de fin con «Revancha», «Volver al menú» y el nick del rival.

## Relaciones y prerrequisitos
CAP15 (perfil).

## Primer checkpoint
Falla primero `test_CAP18_F03_AC01_partida_entre_amigos_no_da_recompensas`.

## Definition of Done
- [ ] test_CAP18_F03_AC01_resultado_para_los_dos_historial_y_sin_recompensas
- [ ] test_CAP18_F03_AC02_perfil_muestra_vd_contra_amigos_aparte
- [ ] test_CAP18_F03_AC03_revancha_envia_invitacion
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M.

## Fuera de alcance
Ranking entre amigos.
