# Fuera de v0.1

Esto no se construye en v0.1. Si una unidad lo necesita, para y abre una OQ.

- **Partidas entre jugadores en tiempo real.** V2 tenía un `SocketHandler` vacío con laravel-websockets. Exige un motor con autoridad en el servidor (ver ADR-0002).
- **Ranking, temporadas y emparejamiento.**
- **Notificaciones en tiempo real por websockets** (Laravel Reverb). En v0.1 se consulta periódicamente (ver OT-002).
- **Recompensas por partida en monedas**, mientras OQ-006 no esté resuelta.
- **Intercambio o venta de cartas entre jugadores.**
- **Varias copias de una misma carta** en la colección o en el mazo.
- **Límites de rareza al construir mazos.**
- **Retirar (borrar) cartas del catálogo** desde administración.
- **Varios niveles de dificultad de la IA.**
- **Ajustes de cuenta propios del juego** (sonido guardado en el servidor, idioma). El botón de sonido del prototipo sigue siendo local.
- **Equipos, tokens de API y fotos de perfil de Jetstream.** Están desactivados y no se activan (ver OQ-009 para 2FA).
- **Traducción a otros idiomas.** v0.1 está solo en español.
- **Aplicación nativa para móvil.** v0.1 es web y se adapta al móvil.
- **Pagos con dinero real.**
- **Recuperar V1** (Angular + Phaser, `Stramers_Frontend`/`Stramers_Backend`). Está descartada; solo se reutilizan sus datos de cartas (ver `docs/tech/legado.md`).
