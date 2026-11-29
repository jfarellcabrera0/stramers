---
{"scheduling": {"version": 1, "id": "v0.1/12", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 12, "tier": "S", "dependencies": [{"task": "v0.1/11", "gate": "start"}], "domains": ["TND", "PLT"], "paths": ["resources/js/Pages/Shop/Reveal.vue", "resources/js/Pages/Shop/Index.vue"], "hotspots": []}}
---
# Unidad v0.1/12: Las cartas del sobre se revelan una a una marcando nuevas y repetidas

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-12-revelado-sobre`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/11](11-abrir-sobre.md) (start).

## Qué construir
Pantalla de revelado con las 5 cartas una a una («Nueva» o «Repetida: +N monedas») y el saldo final.

## Alcance y camino
Solo interfaz. Reutiliza `Card` y el estilo de las animaciones del prototipo (`steps()`).

## Dominios afectados
TND (Tienda), PLT (Plataforma). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `resources/js/Pages/Shop/Reveal.vue`: revelado (planificada)
- `resources/js/Pages/Shop/Index.vue`: navegar al revelado (existente)

## Criterios de aceptación
- **CAP05-F02-AC07:** Dado un sobre comprado, entonces sus 5 cartas se revelan una a una. Cada una indica «Nueva» o «Repetida: +N monedas», y al final se muestra el saldo resultante.

## Contratos de implementación
Consume la respuesta de v0.1/11 sin cambiarla.

## Ajustes y glosario
Sobre, Repetida, Monedas.

## Diseño
Carta boca abajo que se gira al tocarla o tras 600 ms. Respeta `prefers-reduced-motion`.

## Relaciones y prerrequisitos
—

## Primer checkpoint
Falla primero el test de componente que muestra «Repetida: +400 monedas» para una rara repetida.

## Definition of Done
- [ ] test_CAP05_F02_AC07_revela_una_a_una_con_nueva_o_repetida_y_saldo_final
- [ ] CI en verde

## Tamaño y planificación
Tier **S**. S: solo interfaz.

## Fuera de alcance
Sonido.
