# Capas de spoilers y revelaciones — despliegue controlado

Issue: #72. Ámbito inicial: personajes de Heaven's Gate. **Estado: implementación en rama de trabajo, no desplegable hasta migración, auditoría y smoke.**

## Objetivo editorial

Cada ficha pública conserva su contenido actual. Un administrador puede crear una o varias capas suplementarias con título, texto plano y relaciones entre personajes, inicialmente ocultas. Solo una publicación explícita desde `/talim?s=admin_spoilers` las hace visibles, de manera global y reversible. No existe opción pública para desvelar contenido oculto.

Esto no debe confundirse con `fact_characters.notes`, que permanece exclusivamente administrativo y no participa en las capas.

## Contrato de persistencia (pendiente de confrontar con esquema vivo)

No introducir DDL en runtime ni guardar SQL operativo en este repositorio. La migración se diseña y ejecuta mediante el proceso de mantenimiento del proyecto, con respaldo previo. Los tamaños y tipos exactos de las FKs se verifican en la instalación antes de crear constraints.

**`fact_spoiler_layers`**:
- `id` PK positiva, autoincremental;
- `entity_kind` texto (la primera entrega admite únicamente `character`);
- `entity_id` entero positivo que identifica al personaje;
- `title` texto no nulo (longitud máxima de aplicación: 190 caracteres);
- `content_text` texto largo no nulo, por defecto vacío;
- `is_published` booleano no nulo, **DEFAULT 0**;
- `published_at` nullable;
- `created_at` y `updated_at` con control temporal de mantenimiento;
- índice compuesto `(entity_kind, entity_id, is_published, id)`.

**`bridge_spoiler_character_relations`**:
- `id` PK autoincremental; `layer_id` FK a la capa (y borrado restringido o cascada revisada);
- `source_id` y `target_id` FKs a `fact_characters.id`;
- `relation_type`, `tag`, `importance`, `description`, `arrows` con semántica equiparable a `bridge_characters_relations`, sujetos a validación y tipos del esquema real;
- índice `layer_id`, índices para `source_id` y `target_id`;
- **invariante:** el propietario de la capa es `(entity_kind = 'character', entity_id = source_id)`; la escritura de Admin lo comprueba y los lectores exigen el mismo vínculo, incluso ante datos anómalos.

No se añade una columna `is_spoiler` a `bridge_characters_relations`: los lectores antiguos seguirían viendo una relación secreta. Las relaciones nuevas se mantienen en su tabla separada; se añaden al read model público exclusivamente mediante JOIN a una capa publicada.

## Fronteras de visibilidad

- `app/domains/spoilers/queries.php` expone exclusivamente capas `is_published = 1` y aristas de capas publicadas.
- `app/domains/characters/detail_queries.php` integra aristas publicadas tanto de entrada como de salida, para biografías, familiares y nebulosa individual.
- `app/domains/relationships/queries.php` añade aristas publicadas al mapa general sin alterar las tablas públicas actuales.
- Las vistas de biografía móvil y escritorio muestran texto adicional solo si se ha publicado la capa.
- La exportación en texto de la biografía añade únicamente el texto de las capas ya publicadas.
- Tooltips, listados y búsqueda existentes no consultan el almacenamiento privado; las capas ocultas no tienen metadatos, títulos, recuentos ni relaciones expuestos por esos canales.
- **Atención editorial:** no introduzcas un spoiler en `info_text`, `notes` o una relación pública esperando que se oculte automáticamente. El secreto debe crearse *dentro* de una capa.

## Procedimiento previo a la publicación

1. Inspeccionar tipos, FKs, índices, charset y collation de `fact_characters` y `bridge_characters_relations` en la base real.
2. Hacer backup recuperable y comprobar restauración en staging; redactar migración y rollback fuera de la aplicación.
3. Instalar tablas en entorno de prueba, sin añadir datos secretos todavía.
4. Probar con personajes ficticios: una capa con texto, otra con relación; ambas privadas por defecto.
5. Verificar en móvil, escritorio, JSON/HTML de red, vista fuente, búsquedas, tooltips, nebulosas y exportación pública que **no aparece** el contenido oculto.
6. Publicar una capa desde Admin y verificar que su texto se incorpora a la biografía de origen y su relación aparece en las fichas de ambos personajes y en el mapa general.
7. Retirar esa capa y verificar que contenido y relaciones desaparecen de todas las superficies; comprobar recarga de cachés.
8. Comprobar CSRF inválido, sesión admin expirada y acceso anónimo a `/talim?s=admin_spoilers`. Probar relaciones con destino inexistente y self-links.
9. Ejecutar Project CI, Architecture Regression Checks y `bash tools/production_smoke.sh` en staging, así como pruebas visuales responsive.
10. Solo entonces autorizar despliegue y registrar fecha/resultado, esquema y evidencias en la documentación correspondiente.

## Límites actuales

- En la primera versión, `entity_kind` solo admite `character`. Las demás entidades requieren integración específica y auditoría por dominio.
- El texto de la capa es **texto plano**, escapado en servidor y con saltos de línea; no acepta HTML arbitrario.
- Las capas publicadas no indexan automáticamente su texto en el buscador general; ampliar el índice público exige integrar el filtro por `is_published`.
- El editor de capas no modifica las relaciones públicas preexistentes; mover una relación ya publicada a una capa secreta exige un proceso editorial explícito y comprobación previa de todas las superficies.
- El registro histórico de publicación (autor y eventos de publicación/retractación) queda pendiente antes de certificarse como sistema auditable de producción.
- Compatibilidad real verificada: MariaDB 11.8.6 sobre Raspbian, InnoDB,
  `utf8mb4` y `utf8mb4_unicode_ci`; `fact_characters.id` es `INT UNSIGNED`.
  `bridge_characters_relations` usa IDs `INT UNSIGNED`, `relation_type` y
  `tag` `VARCHAR(100)`, `importance INT`, `description TEXT` y
  `arrows ENUM('', 'to', 'from', 'to,from')`.
- La migracion externa debe crear tambien `fact_spoiler_layer_publication_history`
  (`layer_id INT UNSIGNED`, `event VARCHAR(32)`, `actor VARCHAR(190)`,
  `created_at`). La aplicacion falla cerrada mientras falte cualquiera de las
  cuatro tablas; no se ejecuta DDL en runtime.

## ExtensiÃ³n: borrado y campos editoriales

La extensiÃ³n requiere una cuarta tabla externa, `fact_spoiler_layer_texts`, con
`id` y `layer_id` `INT UNSIGNED`, `field_key VARCHAR(64)`,
`field_label VARCHAR(190)`, `content_text TEXT`, `sort_order INT DEFAULT 0`,
timestamps, una clave Ãºnica `(layer_id, field_key)`, un Ã­ndice
`(layer_id, sort_order, id)` y una FK a `fact_spoiler_layers(id)`. Debe usar
InnoDB, `utf8mb4` y `utf8mb4_unicode_ci`, igual que las tablas existentes.

`content_text` se conserva como bloque principal para compatibilidad. Los
bloques nombrados se validan como texto plano, se ordenan editorialmente y se
exponen como `text_fields` Ãºnicamente junto a una capa publicada. La aplicaciÃ³n
falla cerrada hasta que esta cuarta tabla exista; no se ejecuta DDL en runtime.

El administrador dispone de un borrado POST con CSRF y confirmaciÃ³n explÃ­cita.
La operaciÃ³n bloquea la capa, elimina de forma atÃ³mica la capa, relaciones,
campos de texto e historial, y solo invalida cachÃ©s despuÃ©s de confirmar el
commit. Es irreversible desde la aplicaciÃ³n: conservar backup y rollback es
obligatorio antes de instalar el esquema.
- Editar texto o anadir relaciones a una capa publicada la retira y exige una
  nueva publicacion explicita. Publicar, retirar, editar o borrar invalida el
  cache del propietario y de todos los personajes afectados; el destino de un
  borrado se obtiene de la fila almacenada.

## Validacion de produccion — 22/12/2026

No existe un entorno de staging separado para esta instalacion. La validacion
se hizo de forma controlada en la instalacion real, sin cargar contenido
editorial. El esquema se verifico antes de usar el editor:

- Base `u807926597_hg`, host `raspberrypi`, MariaDB `11.8.6` sobre Raspbian.
- Las tres tablas existen con InnoDB y `utf8mb4_unicode_ci`.
- Las columnas, tipos `INT UNSIGNED`, FKs, indices y `CHECK` coinciden con el
  contrato real de `fact_characters` y `bridge_characters_relations`.
- La aplicacion se desplego en `f1e04e33c2c0e427aac682f1b833904d282f6c32`.
- El despliegue fue fast-forward desde `master`; los cambios locales del
  gateway `/hidden` y los assets Jodit se conservaron.
- El smoke HTTP equivalente a `tools/production_smoke.sh` obtuvo 40/40
  comprobaciones correctas. El script Bash no se pudo ejecutar literalmente
  desde el entorno Windows de mantenimiento; se reprodujeron sus peticiones
  con `curl.exe`.

El fixture tecnico usa la capa `1`, propietaria del personaje `110`, y el
personaje `434` como destino de la relacion. Se repitieron publicaciones,
ediciones de capas publicadas y retiradas. El historial registro correctamente
los eventos `publish`, `edit_unpublish` y `unpublish`; una edicion publicada
volvio a ocultar la capa y exigio republicarla.

La capa debe permanecer retirada despues de la validacion. No se debe reutilizar
el fixture para contenido editorial real. El editor permite eliminar sus
relaciones, pero todavia no ofrece borrado administrativo de una capa completa;
por eso la capa de prueba se conserva como fila retirada y no publica datos.

## Estado posterior a PR #73 y revisión de seguridad

La PR #73 está fusionada en `master` y desplegada. Esta documentación ya no
describe una implementación pendiente: las tres tablas existen en producción y
la validación editorial de la capa técnica fue completada con la capa retirada.

La revisión posterior al despliegue añade estas garantías:

- guardar texto, añadir relaciones, publicar y retirar se ejecutan dentro de
  una transacción comprobada; un fallo en cualquier escritura provoca rollback;
- las operaciones que compiten por una capa toman su fila con `FOR UPDATE`, por
  lo que edición, publicación, retirada y relaciones se serializan;
- ninguna invalidación de caché se ejecuta antes de que `commit()` devuelva
  éxito, y se incluyen propietario, origen y destino cuando corresponde;
- publicar, editar una capa publicada o añadir una relación no puede dejar un
  estado parcialmente visible si falla el historial administrativo;
- las regresiones funcionales de atomicidad se ejecutan contra un servicio
  MariaDB efímero en GitHub Actions. No usan la base de producción.

El bloqueador operativo restante es que producción no dispone de staging
separado; las pruebas funcionales aisladas de transacciones se ejecutan en CI,
pero cualquier cambio posterior en la base real sigue requiriendo backup,
rollback revisado y smoke controlado.

## Visibilidad editorial por elemento (rama `feat/spoiler-item-visibility`)

Ampliación funcional: la capa sigue siendo el contenedor editorial de un
personaje, pero la visibilidad se decide ahora por cada campo de texto y por
cada relación. No existe nivel seleccionable por el lector.

### Regla de visibilidad pública

El público solo recibe un elemento cuando se cumplen las dos condiciones:

1. la capa está publicada (`fact_spoiler_layers.is_published = 1`);
2. el campo o la relación está publicado (`is_published = 1` en su fila).

`content_text` se mantiene como bloque principal a nivel de capa por
compatibilidad; su visibilidad sigue ligada a la publicación de la capa. Los
bloques nombrados de `fact_spoiler_layer_texts` y las filas de
`bridge_spoiler_character_relations` tienen estado editorial independiente.
Los elementos nuevos nacen con `is_published = 0` y `published_at = NULL`.

### Contrato de esquema (migración externa)

La migración se aplica fuera del repositorio de producción, con backup
recuperable y rollback revisado antes de autorizar el despliegue. No se ejecuta
DDL en runtime. InnoDB, `utf8mb4` y `utf8mb4_unicode_ci`; IDs `INT UNSIGNED`.

- `fact_spoiler_layer_texts`: añadir `is_published TINYINT(1) NOT NULL
  DEFAULT 0`, `published_at DATETIME NULL DEFAULT NULL` e índice
  `(layer_id, is_published, sort_order, id)`.
- `bridge_spoiler_character_relations`: añadir `is_published TINYINT(1) NOT
  NULL DEFAULT 0`, `published_at DATETIME NULL DEFAULT NULL` e índice
  `(layer_id, is_published)`.
- `fact_spoiler_layer_publication_history`: añadir `subject_type VARCHAR(16)
  NULL DEFAULT NULL`, `subject_id INT UNSIGNED NULL DEFAULT NULL` e índice
  `(layer_id, subject_type, subject_id)`.

Tras crear las columnas con valor por defecto oculto, la migración rellena los
datos existentes para conservar su comportamiento actual:

- filas de `fact_spoiler_layer_texts` y
  `bridge_spoiler_character_relations` cuya capa estaba publicada pasan a
  `is_published = 1` y heredan `published_at` de la capa (o la fecha de
  migración si faltase);
- filas de capas no publicadas permanecen ocultas (`is_published = 0`).

La aplicación comprueba el esquema al abrir el editor y falla cerrada si falta
cualquiera de las tablas o columnas esperadas. Los lectores públicos
devuelven `[]` si una consulta obligatoria no puede prepararse o ejecutarse.
Los ficheros de instalación, rollback y verificación se mantienen fuera del
repositorio; el rollback elimina las columnas e índices añadidos y devuelve el
comportamiento anterior (todos los elementos siguen la publicación de la capa),
por lo que cualquier estado por elemento se pierde y requiere backup.

### Operaciones editoriales

- Publicar u ocultar un campo o relación se ejecuta en transacción propia,
  bloqueando primero la capa con `FOR UPDATE` y después el elemento.
- Las nuevas acciones de Admin son `publish_field`, `unpublish_field`,
  `publish_relation` y `unpublish_relation`, siempre con sesión Admin
  comprobada en servidor y CSRF.
- El historial reutiliza los eventos compatibles con el esquema existente
  (`publish`, `unpublish`, `edit_unpublish`) y registra el ámbito en
  `subject_type`/`subject_id` (`layer`, `field` o `relation` con su
  identificador), de modo que no depende de ampliar un `ENUM`/`CHECK` previo
  de la columna `event`.
- Publicar una capa exige al menos un contenido publicado (texto principal no
  vacío, un campo publicado con contenido o una relación publicada). Publicar la
  capa no publica automáticamente los elementos ocultos.
- Editar una capa publicada la retira automáticamente (`edit_unpublish`), la
  pasa a oculta y guarda los campos reemplazados como ocultos; no deja cambios
  parcialmente visibles. Añadir una relación a una capa publicada mantiene la
  retirada de la capa y la nueva relación nace oculta.
- Borrar una capa sigue siendo atómico: elimina campos, relaciones, historial y
  la capa en una transacción; un fallo revierte todo.
- Las cachés públicas (`fact_content_updates`) solo se invalidan cuando el
  commit ha devuelto éxito, e incluyen propietario, origen y destino cuando
  corresponde. El editor Admin lee directamente la base editorial y no comparte
  la caché pública ni los datos ocultos con superficies públicas, API, móvil,
  mapas o exportaciones.
- La autorización Admin no confía en `?admin=1` ni en parámetros de cliente: los
  lectores públicos no consultan la sesión Admin y el editor exige sesión real
  en servidor. Únicamente las superficies Admin muestran contenido oculto.

### Interfaz Admin: confirmaciones, AJAX y búsqueda de personajes

- Las confirmaciones de publicar, ocultar, retirar y borrar usan un modal
  interno (`#spoilerConfirmModal` con clases `modal-back`/`modal`), no
  `window.confirm` nativo.
- Las mutaciones se envían por AJAX a `/talim?s=admin_spoilers&ajax=1`
  (`admin_spoilers` tiene `ajax => true` en el registro de secciones) y
  devuelven fragmentos HTML actualizados; el formulario conserva el fallback
  POST normal sin JavaScript. La sesión Admin y el CSRF se siguen validando en
  servidor y los errores se devuelven como JSON.
- Los selectores de personaje (filtro, propietario de capa y destino de
  relación) usan Select2 con búsqueda insensible a acentos y el mismo aspecto
  que `admin_characters` (`admin-characters-layout.css`, `spoiler-s2-scope`,
  sincronización de paleta y `dropdownParent` del contenedor). Las etiquetas
  incluyen alias, ID, tipo (`PJ`/`PNJ`/`Monstruo`), realidad
  (`fact_characters.reality_id`/`dim_realities`) y crónica
  (`fact_characters.chronicle_id`/`dim_chronicles`). La detección de
  columnas/tablas opcionales usa `app/helpers/schema_introspection.php` para
  respetar la auditoría de introspección.

### Procedimiento de prueba

1. Ejecutar `php -l` sobre los ficheros PHP modificados.
2. Ejecutar las pruebas estáticas:
   `python .github/ci/php-spoiler-visibility-audit.py` y
   `python .github/ci/php-spoiler-regression.py`.
3. Ejecutar las pruebas funcionales contra MariaDB efímera en CI
   (`.github/ci/php-spoiler-atomicity-functional.php`): datos existentes
   preservados, campos y relaciones ocultos fuera de los read models públicos
   (perfil, detalle, grafo/mapas y API), elementos publicados visibles, Admin
   viendo ambos estados, doble filtro capa/elemento, fallo y rollback de
   publicación/retirada, concurrencia con `FOR UPDATE`, edición que oculta,
   borrado atómico, invalidación de caché solo tras commit, campos repetibles
   desde POST y fallo cerrado ante columna ausente.
4. Ejecutar Architecture Regression Checks y `git diff --check`.

### Prueba manual en Admin

1. Crear una capa oculta con dos campos de texto y añadir una relación.
2. Verificar que no aparece nada en la ficha pública, versión móvil, mapa,
   exportación de biografía ni respuestas de API.
3. Publicar un campo y comprobar que sigue oculto mientras la capa no se
   publique; después publicar la capa y verificar que solo aparece ese campo.
4. Publicar la relación y verificar que aparece tras publicar la capa; ocultarla
   y comprobar que desaparece.
5. Editar el texto de una capa publicada y comprobar que la capa se retira y
   nada queda parcialmente visible.
6. Revisar el historial con los eventos y ámbitos registrados; comprobar que la
   invalidación de caché ocurre tras la operación correcta.

## Adaptadores por dominio (2026-12-29)

`app/domains/spoilers/registry.php` es el catálogo cerrado de 32 tipos. Reutiliza
`fact_spoiler_layers`, `fact_spoiler_layer_texts`, historial, transacciones y
lectura pública existentes: no hay una tabla de secretos por dominio. El editor
de personajes sigue en `/talim?s=admin_spoilers`; el editor común se abre con
`&kind=map_poi` y permite cambiar entre mapas, localizaciones, áreas, categorías,
eventos, documentos, capítulos, temporadas, crónicas, objetos, organizaciones,
grupos, canciones, sistemas, recursos de sistema, razas, auspicios, tribus, dones, rituales, tótems,
disciplinas, rasgos, méritos/defectos, acciones, maniobras, condiciones,
arquetipos, formas, detalles de sistema y realidades.

El detalle de la API de contenido entrega `revelations` solo para capas
publicadas y campos publicados. La web pinta capas en las fichas de mapas,
localizaciones, eventos, documentos, capítulos, objetos, poderes y reglas que
tienen detalle propio; el popup de áreas también las pinta. Los tipos que solo
se muestran en catálogos o listados se consultan por el detalle de la API.
No se introducen secretos en los campos públicos legacy.

La migración versionada es
`admin_docs/migrations/20261229_spoiler_domain_adapters.sql`. Elimina la FK
`entity_id -> fact_characters.id`, incompatible con propietarios polimórficos,
y sustituye el CHECK de `character` por la lista cerrada de tipos. La escritura
valida la existencia del destino en la tabla de su dominio; los borrados
posteriores de entidades deben coordinarse con el borrado de sus capas, pues
MariaDB ya no puede imponer una FK única sobre múltiples tablas. No cambiar
el CHECK ni la FK a mano sin actualizar el registro y las pruebas.

Orden de despliegue: respaldo de las tablas de spoilers, migración de la base
del entorno, código del mismo entorno, auditorías y prueba funcional. Staging
usa exclusivamente `hg_staging` y el host LAN en puerto 8443. Antes de pasar a
producción, revisar manualmente con contenido editorial real: borrador
invisible, campo publicado con capa oculta, publicación de capa, retirada por
edición, HTML escapado y acceso anónimo/CSRF. La prueba reproducible es
`.github/ci/php-spoiler-domain-functional.php`; se niega a operar fuera de
`hg_staging`, crea fixtures mínimos y los retira al terminar. El paso a
producción requiere validación explícita de staging.
