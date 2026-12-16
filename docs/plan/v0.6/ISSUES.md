# Borradores de issues de v0.6

Uno por unidad, con milestone `v0.6`. `scripts/crear-issues-v0.6.sh` los crea por la API REST; añadirlos al Project «Stramers» se hace a mano.

## v0.6/01: Tracer: el ataque se siente (tres tiempos, hit-stop, números de daño, muerte en píxeles) y se salta con un clic

```
Definición: docs/plan/v0.6/01-tracer-cola-de-animaciones.md
Tier: L · Dominios: CMB, PLT
Depende de: nada
```

## v0.6/02: Se ve qué carta se puede jugar, dónde soltarla y cuándo acabar el turno

```
Definición: docs/plan/v0.6/02-jugable-y-zona-de-soltado.md
Tier: S · Dominios: CMB
Depende de: v0.6/01 (start)
```

## v0.6/03: Jugar una carta responde más fuerte cuanto más rara es

```
Definición: docs/plan/v0.6/03-feedback-por-rareza-en-partida.md
Tier: S · Dominios: CMB, CAT
Depende de: v0.6/01 (start)
```

## v0.6/04: El sobre es un componente que se dibuja a partir de un archivo de datos

```
Definición: docs/plan/v0.6/04-sobre-por-datos.md
Tier: M · Dominios: TND, PLT
Depende de: nada
```

## v0.6/05: Abrir un sobre es un momento: se agita, se rompe y las cartas se giran con fuerza según su rareza

```
Definición: docs/plan/v0.6/05-apertura-de-sobre.md
Tier: M · Dominios: TND, PLT
Depende de: v0.6/01 (start), v0.6/04 (start)
```

## v0.6/06: Stramers suena: efectos y música sintetizados en el navegador

```
Definición: docs/plan/v0.6/06-audio-sintetizado.md
Tier: M · Dominios: PLT, CMB
Depende de: v0.6/01 (integration)
```

## v0.6/07: Menú principal nuevo: JUGAR grande, sobres sin abrir a la vista y pestañas abajo en el móvil

```
Definición: docs/plan/v0.6/07-menu-principal.md
Tier: M · Dominios: PLT, TND
Depende de: v0.6/04 (start), v0.6/05 (integration)
```

## v0.6/08: La partida en el móvil se juega con una mano: tocar y tocar

```
Definición: docs/plan/v0.6/08-partida-movil-pulgar.md
Tier: M · Dominios: CMB, PLT
Depende de: v0.6/02 (start)
```

## v0.6/09: Ajustes de comodidad: vibración, animaciones rápidas, reducir movimiento, sonido, mano izquierda y texto grande

```
Definición: docs/plan/v0.6/09-ajustes-de-comodidad.md
Tier: M · Dominios: PLT
Depende de: v0.6/01 (start), v0.6/06 (start)
```

## v0.6/10: Paleta «Noche de directo» y tamaños mínimos de tipografía

```
Definición: docs/plan/v0.6/10-paleta-y-tipografia.md
Tier: S · Dominios: PLT
Depende de: nada
```

## Escenarios (antes v0.5)

Issues #131 a #136, con milestone v0.6 y `agent:todo`. Definición en `docs/plan/v0.6/11-…` a `16-…`.
