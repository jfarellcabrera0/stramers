# Fuera de v0.1, v0.2 y v0.3

Esto no se construye ni en v0.1, ni en v0.2, ni en v0.3. Si una unidad lo necesita, para y abre una OQ.

- **Partidas contra desconocidos:** emparejamiento público, ranking y espectadores. Las partidas entre amigos llegan en v0.3 (CAP18).
- **Ranking, temporadas y emparejamiento.**
- **Notificaciones en tiempo real por websockets** (Laravel Reverb). En v0.1 se consulta periódicamente (ver OT-002).
- **Intercambio o venta de cartas entre jugadores.**
- **Varias copias de una misma carta** en la colección o en el mazo.
- **Límites de rareza al construir mazos.**
- **Retirar (borrar) cartas del catálogo** desde administración.
- **Ajustes de cuenta propios del juego** (sonido guardado en el servidor, idioma). El botón de sonido del prototipo sigue siendo local.
- **Equipos, tokens de API y fotos de perfil de Jetstream.** Están desactivados y no se activan (ver OQ-009 para 2FA).
- **Traducción a otros idiomas.** v0.1 está solo en español.
- **Aplicación nativa para móvil.** v0.1 es web y se adapta al móvil.
- **Pagos con dinero real.**
- **Recuperar V1** (Angular + Phaser, `Stramers_Frontend`/`Stramers_Backend`). Está descartada; solo se reutilizan sus datos de cartas (ver `docs/tech/legado.md`).
- **Ruleta, escaparate rotativo y fondos de perfil** de la rama `joel` (ver `docs/tech/legado.md`). Cambian la economía; se valoran después de jugar con la progresión de v0.2.
- **Estado en línea** de los jugadores.
- **Baneos y moderación.**
- **Despliegue automático** (Argo CD o similar) y **un VPS**: v0.3 despliega a mano en el k3s de casa (ADR-0007).
- **Notificaciones generales en tiempo real:** en v0.3 solo las invitaciones van por websocket; el resto sigue consultando cada 20 s.
- **Rendirse** en mitad de una partida.
