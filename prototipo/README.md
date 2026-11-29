# Stramers: prototipo de combate

Prototipo jugable del combate de Stramers contra una IA sencilla. Es un único archivo HTML sin dependencias: abre `index.html` en el navegador.

## Qué incluye

- Las 52 cartas de la colección original (`cartas-originales-v1.json`), con ajustes de equilibrio:
  - IlloJuan pasa a 10/10.
  - Dalas solo destruye creadores con 3 o menos de daño.
  - TheGrefg gana tras sobrevivir 3 turnos.
  - Golem NFT no tiene texto.
  - ASMR solo cura a tus creadores.
- Ajustes tras simular 4.000 partidas IA contra IA:
  - Quien empieza segundo recibe una carta Twitch gratis.
  - Raid cuesta 4 e invoca 3 Espectadores 2/2.
  - CameraCafé cuesta 3 y es 2/4; LMDShow cuesta 5.
  - Dross cuesta 7; ElMillor es 3/3; Andorra cuesta 3; TheGrefg cuesta 6.
  - AuronPlay cuesta 7, Shylily 5, Lag 2 y Patentado 1.
- Recurso: **bits**, que crecen 1 por turno hasta 10.
- Vida: **viewers**, 20 por jugador, que se ven como público pixelado.
- **Remontada**: si vas 5 o más viewers por detrás, tu chat te dona 1 bit al empezar el turno.
- Chat de directo simulado que reacciona a la partida.
- Estilo retro pixel con sprites generados para cada carta.
- Animaciones: números de daño flotantes, ataques que se lanzan contra el objetivo, cartas que entran y estallan, temblor de pantalla y avisos de turno.
- Sonido chiptune sintetizado, desactivado por defecto (botón «Sonido»).
- Inspector: pasa el ratón o toca un creador en mesa para ver la carta completa y su estado.
- Versión para móvil (pantallas de 600 px o menos):
  - Todo el tablero cabe en una pantalla de un móvil normal: mesa rival, mesa propia, botón de pasar turno y mano.
  - Al tocar una carta de la mano se abre en grande con su texto y el botón «Jugar», o el motivo por el que no se puede jugar.
  - Si mantienes pulsada cualquier carta de la mesa, se abre en grande. Al tocar una carta que no tiene ninguna acción también se abre.
  - El último mensaje del chat aparece arriba en una línea; al tocarlo bajas al chat.
  - La mano conserva su posición de desplazamiento entre jugadas.
  - Se evitan el zoom por doble toque, la selección de texto y el menú de pulsación larga.
  - Vibración en golpes y al final de la partida, solo en Android y con el sonido activado.

## Reglas y glosario

Están dentro del propio juego, en «Reglas del prototipo».

## Dónde tocar

Todo está en `index.html`:

| Qué cambiar | Dónde |
|---|---|
| Cartas | Array `DEFS`. Los efectos están en `battlecry()` (al entrar) y `spell()` (memes). |
| Reglas del turno | `startTurn()`, `attack()`, `donate()` (remontada). |
| IA | `aiChoosePlay()`, `aiPicks()`, `aiChooseAttack()`. |
| Chat | `LINES` (frases), `VIEWERS` (nombres). |
| Efectos y sonido | `pop()` registra efectos; `playEffects()` los dibuja; `SFX` genera los sonidos. |

## Simulación de equilibrio

Abre la consola del navegador con el juego cargado y ejecuta:

```js
window.__stramers.simulate(2000)
```

La IA juega contra sí misma sin interfaz y devuelve, por carta, cuántas partidas ganó quien la tenía en el mazo (`deckW`/`deckG`) y quien llegó a jugarla (`playW`/`playG`). También devuelve el porcentaje de victorias de quien empieza y la duración media de las partidas.
