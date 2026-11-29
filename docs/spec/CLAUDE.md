# docs/spec: reglas del árbol de negocio

- Este árbol es el QUÉ. Para quien implementa es de **solo lectura**.
- Solo se edita en un PR de documentación pedido por un humano.
- **Fuente única de verdad:** otros documentos resumen y enlazan; no copian ACs. La excepción son las unidades de `docs/plan`, que citan sus ACs literalmente.
- **IDs estables:** nunca se renumeran ni se reutilizan. Un AC retirado se queda marcado como `(retirado)`.
- **Si al implementar falta algo**, se anota en `SPEC-GAPS.md` con el defecto aplicado. Si hace falta una decisión, se propone una OQ y la numera un humano.
- **Lo técnico va en `docs/tech`**, que enlaza aquí. Este árbol nunca enlaza a `docs/tech`, salvo a `dominios.md` para nombrar los dominios.
