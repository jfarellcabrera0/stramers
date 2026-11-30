# Preparación: v0.3 (CAP17 y CAP18), 2026-11-30

## Veredicto: listo con reservas
- Las decisiones de producto principales las tomó la persona responsable en sesión: k3s en casa con Cloudflare Tunnel, turnos de 75 s con cuenta atrás, 2 minutos para volver y partidas entre amigos sin recompensas.
- Para empezar falta aceptar **ADR-0007** y **ADR-0008**, y confirmar **OQ-017** (quién entra en el despliegue). Las demás preguntas tienen un defecto configurable.
- v0.3 depende de **v0.2.1**.

## ACs en alcance

| Ref | ¿Verificable? |
|---|---|
| CAP17-F01-AC01, AC06 | Sí, en la CI (imagen arrancada y `/up`, manifiestos con probes validados) |
| CAP17-F01-AC02, AC03, AC05 | En parte en la CI (`kubeconform`); la comprobación real en el k3s la hace la persona responsable y la anota en el PR |
| CAP17-F01-AC04 | Sí, en la CI (copia y restauración contra un Postgres de servicio), más una restauración real por la persona responsable |
| CAP18-F01-AC01…AC04 | Sí (Feature con `Event::fake` y Node real), más una prueba manual con dos navegadores |
| CAP18-F02-AC01, AC03 | Sí (Vitest y Feature) |
| CAP18-F02-AC02, AC07 | Sí (Feature y Vitest), más una prueba manual con dos navegadores |
| CAP18-F02-AC04…AC06 | Sí, con trabajos en cola y relojes simulados |
| CAP18-F03-AC01…AC03 | Sí |

## Falta una decisión
- **ADR-0007:** despliegue en k3s con Cloudflare Tunnel, imagen única y Postgres.
- **ADR-0008:** Reverb, canales y control del tiempo en el servidor.
- **OQ-017:** acceso con Cloudflare Access y lista de emails (bloquea v0.3/01).
- **OQ-019:** cuántos turnos agotados seguidos hacen perder (bloquea v0.3/08; el valor es configurable).
- **OT-009** (Postgres y copias) y **OT-010** (cola para el tiempo de turno) tienen defecto.
- **OQ-018** (2 minutos) y **OQ-020** (correo) tienen defecto y no bloquean.

## Definido pero pendiente de entrega
- **Por parte de la persona responsable:**
  - un dominio en Cloudflare para el túnel;
  - el token del túnel y los emails autorizados;
  - espacio en disco en el k3s para Postgres y las copias.
- **Permisos de GitHub Actions** para publicar en GHCR (`packages: write`), que se configuran en el propio workflow.

## Contradicciones o puntos a vigilar
- **Desarrollo frente a producción:** SQLite en desarrollo y Postgres en producción. La CI añade tests contra Postgres (v0.3/01).
- **Notificaciones:** en v0.3 solo las invitaciones van en tiempo real; el resto sigue consultando cada 20 s (OT-002). No hay contradicción, pero conviene saberlo al probar.

## Términos fuera del glosario
Ninguno: se añadieron partida entre amigos, invitación, revancha, tiempo de turno y despliegue privado.
