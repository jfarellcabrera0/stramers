# Código: reglas del árbol de implementación

Este fichero aplica a `app/`, `routes/`, `database/`, `config/`, `resources/` y `tests/`.

- **La spec (`docs/spec`) es de solo lectura.** Los huecos van a `docs/spec/SPEC-GAPS.md`, y el código que aplica el defecto cita el `GAP-NNN` en un comentario.
- **Cada test nombra el AC que prueba:**
  - PHP: `test_CAP02_F01_AC04_resiembra_no_duplica`;
  - Vitest: `it('CAP08_F01_AC04 …')`.
- **Una responsabilidad nueva va en un fichero o una clase nuevos.** No se amplían controladores para meter lógica: las reglas van en `app/Services/`.
- **Si un test usa dobles de test,** declara qué parte queda pendiente de integración.
- **Términos del `GLOSSARY.md`,** con su identificador inglés en el código. Están prohibidos `money`, `superadmin`, `pocoComun`, `type` como categoría, `category` como rareza y `hype`.
- **Antes de tocar un dominio ajeno a tu unidad,** consulta la matriz de impacto de `docs/tech/dominios.md`.
- **Comandos y convenciones:** `docs/process/laravel-profile.md`.
- **No edites `prototipo/`:** es la referencia de reglas y aspecto hasta que se porte (v0.1/16).
