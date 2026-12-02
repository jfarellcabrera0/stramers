---
{"scheduling": {"version": 1, "id": "v0.3.1/04", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 4, "tier": "M", "dependencies": [], "domains": ["TND", "COL"], "paths": ["config/stramers.php", "app/Enums/PackType.php", "tests/Feature/Shop/OpenPackTest.php", "tests/Feature/Shop/PackEconomyTest.php"], "hotspots": ["config/stramers.php"]}}
---
# Unidad v0.3.1/04: Abrir sobres ya no da beneficio: las repetidas valen menos que lo que cuesta el sobre

## Identidad y resultado
- **Tipo:** fix. **Rama:** `fix/v0.3.1-04-economia-de-repetidas`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** ninguna.

## Qué construir
Corregir la economía que encontró QA (OQ-021): con las repetidas a 300 y 400, cada sobre Normal abierto con la colección de comunes y raras completa daba unas 770 monedas de beneficio. Los valores nuevos (50/100/300/800) y un test que hace cumplir la regla para cualquier sobre, también si cambian los precios o las rarezas en el futuro.

## Alcance y camino
Configuración y tests. No cambia el sorteo (OQ-004) ni los precios, y no toca saldos existentes.

## Dominios afectados
TND (Tienda), COL (Colección y monedas). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `config/stramers.php`: duplicate_coins: 50/100/300/800 (existente)
- `app/Enums/PackType.php`: consulta de las rarezas de cada sobre para la regla (existente)
- `tests/Feature/Shop/OpenPackTest.php`: valores nuevos (existente)
- `tests/Feature/Shop/PackEconomyTest.php`: regla de ningún beneficio para todo tipo de sobre (planificada)

## Criterios de aceptación
- **CAP05-F02-AC08:** Dada una carta repetida, entonces no se añade a la colección y se convierte en monedas: comun 50, rara 100, epica 300 y legendaria 800.
- **CAP05-F02-AC09:** Dado cualquier tipo de sobre y cualquier colección, entonces las monedas que puede devolver un sobre por repetidas, aunque sus 5 cartas sean repetidas de la rareza más valiosa que puede contener, son menores que su precio. Ningún sobre puede dar beneficio.

## Contratos de implementación
La regla se comprueba sobre los valores reales de la configuración: para cada `PackType`, `5 × max(duplicate_coins[rareza] de sus rarezas) < price`. También al arrancar la aplicación en local y en la CI, con un test que falla si alguien cambia un precio o un valor y rompe la regla.

## Ajustes y glosario
Sobre, Repetida, Monedas.

## Diseño
No aplica: el revelado ya muestra «Repetida: +N monedas» con el valor de la configuración.

## Relaciones y prerrequisitos
OQ-021 (resuelta: opción A). Sustituye a CAP05-F02-AC03.

## Primer checkpoint
Falla primero `test_CAP05_F02_AC09_ningun_sobre_devuelve_por_repetidas_tanto_como_su_precio`, porque hoy el Normal puede devolver 2000 por 1000.

## Definition of Done
- [ ] test_CAP05_F02_AC08_repetidas_dan_50_100_300_800 (los 4 valores, con el sorteo con semilla)
- [ ] test_CAP05_F02_AC09_ningun_sobre_devuelve_por_repetidas_tanto_como_su_precio (los 3 sobres, en el peor caso)
- [ ] test_CAP05_F02_AC09_cien_sobres_normales_con_la_coleccion_completa_pierden_monedas (simulación de punta a punta con PackOpener)
- [ ] Se actualizan los tests de v0.1 que usaban 300 (OpenPackTest)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: pocos ficheros, pero es la economía del juego.

## Fuera de alcance
Cambiar el sorteo para evitar repetidas, cambiar precios y recortar saldos.
