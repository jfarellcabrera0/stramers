---
{"scheduling": {"version": 1, "id": "v0.2/12", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 12, "tier": "M", "dependencies": [{"task": "v0.2/11", "gate": "start"}], "domains": ["PRG", "TND", "MAZ", "SOC", "COL"], "paths": ["app/Events/", "app/Listeners/UnlockAchievements.php", "app/Services/PackOpener.php", "app/Http/Controllers/DeckController.php", "app/Services/Friends.php", "tests/Feature/Progression/NonMatchAchievementsTest.php"], "hotspots": []}}
---
# Unidad v0.2/12: Abrir sobres, crear mazos, completar la colección o hacer amigos desbloquea logros

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.2-12-logros-fuera-de-partida`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.2/11](11-logros-catalogo-y-pantalla.md) (start).

## Qué construir
Los logros que no dependen de una partida se desbloquean al ocurrir su evento.

## Alcance y camino
Eventos y listeners. Los servicios de otros dominios solo emiten eventos y no conocen los logros.

## Dominios afectados
PRG (Progresión), TND (Tienda), MAZ (Mazos), SOC (Social), COL (Colección y monedas). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Events/`: PackOpened, DeckCreated, FriendshipCreated (planificada)
- `app/Listeners/UnlockAchievements.php`: evaluar los logros de esos eventos (planificada)
- `app/Services/PackOpener.php`: emitir el evento tras el commit (existente)
- `app/Http/Controllers/DeckController.php`: emitir el evento (existente)
- `app/Services/Friends.php`: emitir el evento (existente)
- `tests/Feature/Progression/NonMatchAchievementsTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP14-F01-AC03:** Dado un logro que no depende de una partida (por ejemplo, abrir un sobre, crear un mazo o hacer un amigo), cuando el jugador cumple su condición, entonces se desbloquea una sola vez, recibe su recompensa con un movimiento de motivo «logro» y una notificación «Logro desbloqueado: <nombre>».

## Contratos de implementación
Los eventos se emiten después del commit (`afterCommit`), para no desbloquear nada si la operación falla. El mazo inicial no cuenta como «crear un mazo».

## Ajustes y glosario
Logro.

## Diseño
No aplica (la notificación ya existe).

## Relaciones y prerrequisitos
OQ-015. Matriz de impacto: TND, MAZ y SOC solo emiten eventos.

## Primer checkpoint
Falla primero `test_CAP14_F01_AC03_primer_sobre_desbloquea`.

## Definition of Done
- [ ] test_CAP14_F01_AC03_abrir_primer_sobre_desbloquea_abona_y_notifica
- [ ] test_CAP14_F01_AC03_mitad_y_catalogo_completo
- [ ] test_CAP14_F01_AC03_primer_mazo_propio_y_primer_amigo
- [ ] test_compra_fallida_no_desbloquea
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: toca varios dominios, pero solo con eventos.

## Fuera de alcance
Logros de partida.
