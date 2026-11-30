# Preparación: v0.3 (CAP17 y CAP18), 2026-11-30

## Veredicto: listo
Actualizado el 2026-11-30: la persona responsable aceptó ADR-0007 y ADR-0008 y resolvió OQ-017 (Cloudflare Access con lista de emails) y OQ-019 (3 turnos agotados). OT-009 y OT-010 quedan resueltas con su defecto. v0.3 empieza cuando v0.2.1 esté hecha (ver `PLAN.md`).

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
Ninguna que bloquee. OQ-018 (2 minutos) y OQ-020 (correo: al principio, sin correo) siguen abiertas con un defecto que no bloquea.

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
