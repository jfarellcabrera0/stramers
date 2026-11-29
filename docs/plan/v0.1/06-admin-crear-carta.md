---
{"scheduling": {"version": 1, "id": "v0.1/06", "tracker": null, "repository": "jfarellcabrera0/stramers", "order": 6, "tier": "M", "dependencies": [{"task": "v0.1/05", "gate": "start"}, {"task": "v0.1/03", "gate": "start"}], "domains": ["ADM", "CAT"], "paths": ["app/Http/Controllers/Admin/CardController.php", "app/Http/Requests/Admin/CardRequest.php", "app/Services/CardImageStore.php", "resources/js/Pages/Admin/Cards/Form.vue", "composer.json", "tests/Feature/Admin/CreateCardTest.php"], "hotspots": ["composer.json", "composer.lock", "routes/web.php"]}}
---
# Unidad v0.1/06: Un administrador crea cartas nuevas con imagen redimensionada

## Identidad y resultado
- **Tipo:** feat. **Rama:** `feat/v0.1-06-admin-crear-carta`, desde `main`.
- **Preparación:** la del perfil `docs/process/laravel-profile.md`.
- **Depende de:** [v0.1/05](05-rol-administrador.md) (start), [v0.1/03](03-catalogo-completo.md) (start).

## Qué construir
Formulario de alta de cartas en `/admin/cartas/nueva`, con validación e imagen. La carta nueva aparece en la administración y en el catálogo.

## Alcance y camino
Controlador, Form Request, servicio de imagen, página y almacenamiento en el disco `public`.

## Dominios afectados
ADM (Administración), CAT (Catálogo). Antes de tocar algo compartido, revisa la matriz de impacto de `docs/tech/dominios.md`.

## Rutas afectadas
- `app/Http/Controllers/Admin/CardController.php`: create/store (planificada)
- `app/Http/Requests/Admin/CardRequest.php`: validación (planificada)
- `app/Services/CardImageStore.php`: guarda y redimensiona a 274×364 (planificada)
- `resources/js/Pages/Admin/Cards/Form.vue`: formulario (planificada)
- `composer.json`: librería de imágenes si hace falta (existente)
- `tests/Feature/Admin/CreateCardTest.php`: tests (planificada)

## Criterios de aceptación
- **CAP03-F01-AC01:** Dado un administrador, cuando crea una carta con todos los campos válidos, entonces se guarda y aparece en «Administrar cartas».
- **CAP03-F01-AC02:** Dado un formulario con errores, entonces la carta no se guarda y se muestran los errores junto a cada campo afectado. Un formulario tiene errores si:
  - el nombre no tiene entre 2 y 255 caracteres o ya existe;
  - el slug no es único;
  - coste, daño o vida no son enteros entre 0 y 30;
  - el texto supera 255 caracteres;
  - la categoría o la rareza no están en sus listas.
- **CAP03-F01-AC03:** Dada una imagen PNG, JPG o WebP de 2 MB o menos, cuando se adjunta a la carta, entonces se guarda redimensionada a 274×364 píxeles. Otro formato o tamaño se rechaza.
- **CAP03-F01-AC04:** Dada una carta recién creada, entonces no es obtenible hasta que un administrador la marque como obtenible.

## Contratos de implementación
El slug se escribe en el formulario y se valida con `^[a-z0-9-]{2,40}$`. Redimensionado: con `intervention/image` v3 (V2 usaba la 2.7) o con GD nativo. Se elige el que no añada dependencias si basta, y se declara la elección.

## Ajustes y glosario
Carta, Slug de carta, Categoría, Rareza, Obtenible, Administrador.

## Diseño
Formulario con el estilo retro y una vista previa con el componente `Card`.

## Relaciones y prerrequisitos
OQ-007 (efectos de las cartas nuevas), ADR-0003.

## Primer checkpoint
Falla primero `test_CAP03_F01_AC02_validacion`.

## Definition of Done
- [ ] test_CAP03_F01_AC01_admin_crea_carta_valida
- [ ] test_CAP03_F01_AC02_errores_por_campo_y_no_guarda (nombre duplicado, coste 31, categoría inválida)
- [ ] test_CAP03_F01_AC03_imagen_redimensionada_274x364_y_formato_rechazado
- [ ] test_CAP03_F01_AC04_carta_nueva_no_obtenible
- [ ] test_no_admin_no_puede_crear (403)
- [ ] CI en verde

## Tamaño y planificación
Tier **M**. M: almacenamiento de archivos y validación. Los permisos ya los resuelve v0.1/05.

## Fuera de alcance
Editar (v0.1/07), retirar cartas (`LATER.md`) y programar efectos.
