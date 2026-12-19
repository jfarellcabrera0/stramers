---
{"scheduling": {"version": 1, "id": "v0.6/68", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 68, "tier": "L", "dependencies": [{"task": "v0.6/73", "gate": "integration"}], "domains": ["TND", "COL", "CAT", "PRG"], "paths": ["app/Enums/PackType.php", "app/Services/", "app/Http/Controllers/ShopController.php", "app/Http/Controllers/GiftedPackController.php", "config/stramers.php", "database/migrations/", "resources/js/Pages/Shop/", "resources/js/Components/Pack/"], "hotspots": []}}
---
# Unidad v0.6/68: La tienda vende un sobre por expansión, que puede dar cartas de cualquier rareza

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.6-68-sobres-por-expansion-en-tienda`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** v0.6/73 (integration). **No se empieza hasta que OQ-033 esté resuelta** y CAP05 reescrito en su PR de documentación.
- **Origen:** la persona responsable, 2026-12-19: primero «quitamos la ventana de sobres» y después «los sobres van por temática. Entonces los sobres pueden dar todas las cartas. Solo que se centran en la expansión que toca, habría que plantear la tienda para que funcione por expansiones» (GAP-099).

## Diagnóstico (estado de `main` en 61daada)
- La Tienda tiene una pestaña SOBRES con los tipos Normal (común y rara), Súper (común, rara y épica) y Mega (rara, épica y legendaria), a 1000, 2500 y 5000 monedas.
- Los sobres que se regalan o se ganan (victoria, misiones, expansión nueva) son todos Normal.
- Cada expansión ya tiene su sobre visual (v0.6/52), pero su contenido no depende de la expansión.

## Qué construir
1. **Un sobre por expansión:** cada expansión con cartas tiene su sobre. Da 5 cartas que pueden ser de cualquier rareza y salen sobre todo de su expansión, con las cifras de OQ-033 (precio, probabilidad por rareza y cuántas cartas son de su expansión).
2. **Tienda:** la pestaña SOBRES desaparece como lista de tipos. Los sobres se compran por expansión: el sobre de cada expansión con su precio, en el carrusel de sobres por expansión (v0.6/52) y como artículo de la Tienda según la composición de v0.6/73.
3. **Sobres regalados y ganados:** pasan a ser sobres de una expansión (la que diga OQ-033) en lugar de Normal. Los sobres Normal sin abrir que ya tenga un jugador se siguen pudiendo abrir.
4. **Repetidas:** siguen dando monedas como hoy (CAP05-F02-AC08) y ningún sobre puede dar beneficio (CAP05-F02-AC09).
5. **Compra segura:** se conservan las garantías de CAP05-F02-AC04 a AC06 (sin cobro si falla, compras simultáneas, contenido decidido en el servidor).

## Alcance y camino
Servidor (generación del sobre, compra, sobres sin abrir), datos (expansión del sobre) y cliente (Tienda y carrusel). Hace falta migración para guardar la expansión de un sobre sin abrir, compatible con los Normal existentes.

## Criterios de aceptación
Los de CAP05 reescritos tras OQ-033, más estos locales (GAP-099):
- **Contenido:** test: un sobre de una expansión da 5 cartas, cada una de una rareza permitida, y la proporción de su expansión es la de OQ-033 (test estadístico con semilla fija).
- **Sin tipos:** test: la Tienda no muestra Normal, Súper ni Mega.
- **Regalados:** test: una victoria y una misión dan un sobre sin abrir de la expansión acordada; un Normal antiguo sin abrir se abre igual que antes.
- **Sin beneficio:** test de CAP05-F02-AC09 con los sobres nuevos.
- **Compra segura:** los tests de CAP05-F02-AC04 a AC06 siguen en verde.

## Contratos de implementación
- `PackType` deja de decidir las rarezas: el sobre se identifica por su expansión. Si se conserva el enum por compatibilidad, Normal queda solo para abrir sobres antiguos.
- Las cifras van en `config/stramers.php`, comentadas como provisionales si OQ-033 lo dice.

## Diseño
Imágenes en el repo: `docs/design/rediseno/economia.png`, `docs/design/rediseno/tienda-pc.png`, `docs/design/rediseno/sobres.png`.
Paleta violeta y lima de `docs/design/estilo.md` (GAP-096). El PR adjunta capturas de la app a 390 px y 1280 px junto a la imagen.

## Relaciones y prerrequisitos
OQ-033 (cifras, abierta), GAP-099, CAP05, CAP23-F02, v0.6/44 (sobre ganado), v0.6/45 (misiones), v0.6/52 (sobres por expansión).

## Primer checkpoint
Test que genera un sobre de una expansión y falla porque hoy sale por tipo.

## Definition of Done
- [ ] Tests de los criterios
- [ ] Migración reversible y compatible con los sobres Normal sin abrir
- [ ] Capturas a 390 px y 1280 px junto a la imagen
- [ ] CI en verde

## Tamaño y planificación
L: persistencia nueva (expansión del sobre sin abrir), transacción de compra y cambio de economía.

## Fuera de alcance
Expansiones nuevas, precios de cosméticos y el regalo de 2 sobres al salir una expansión (P2).
