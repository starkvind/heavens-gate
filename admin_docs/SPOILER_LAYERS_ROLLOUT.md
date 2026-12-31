# Contrato de capas y visibilidad editorial

La implementación comparte `app/domains/spoilers/`: `registry.php` conserva 32
adaptadores de capas; `publication.php` habilita nueve dominios de entidades
completas; `queries.php` contiene la frontera pública; `entity_admin.php` posee
las consultas y operaciones administrativas.

Los dominios de publicación integral son `map_poi`, `item`, `timeline_event`,
`document`, `character`, `group`, `organization`, `chapter` y `season`. No se
habilita otro dominio sin adaptar y verificar todos sus consumidores públicos.
Los estados e historiales se guardan en las dos tablas polimórficas existentes.

El contrato de almacenamiento se verifica en MariaDB 11.8.6, InnoDB,
`utf8mb4_unicode_ci`: las capas y sus claves usan `INT UNSIGNED`;
`is_published` exige publicación explícita para capas, campos y relaciones.
El historial de capas conserva `subject_type` y `subject_id`; el historial de
entidades conserva acción, actor y fecha. No se convierte una decisión de
publicación al editar otra unidad editorial.

Las lecturas públicas usan vistas `public_*`, también para puentes y dependencias.
No se admite recurrir a tablas originales si una vista o el esquema fallan.
La publicación integral es condición superior a capas, campos y relaciones.
Una temporada oculta impide leer sus episodios sin modificar su estado propio.
Las decisiones ausentes conservan el comportamiento anterior: entidad pública.
Las entidades nuevas siguen ese mismo valor predeterminado; capas, campos y
relaciones de revelación nacen ocultos. Crear contenido secreto requiere ocultar
primero la entidad desde Admin antes de introducirlo.

Los menús propios de los nueve dominios incluyen un interruptor de publicación
por entidad: guarda al pulsarlo, confirma el estado en servidor y conserva el
historial del sistema compartido. Los episodios muestran también «Oculta por
temporada». No hace falta abrir Spoilers para retirar una entidad.

Editor de capas de personajes: `/talim?s=admin_spoilers`. Otros tipos: mismo editor con `&kind=...`.
La sección de visibilidad distingue estado propio, efectivo y ocultación por
temporada, y muestra historial atribuido al administrador. Editar capas o datos
base no publica entidades ocultas. Los editores autorizados consultan las tablas
originales; los consumidores públicos y Player Access no eluden las vistas.

Las referencias estructuradas a entidades ocultas se retiran en servidor antes
de representar HTML, JSON y extractos. Texto libre, archivos estáticos e
historial externo del foro requieren intervención editorial; la aplicaci?n no
reconoce automáticamente identidades narrativas ni revoca archivos ya descargados.

Las pruebas permanentes est?n en `.github/ci/php-spoiler-*-functional.php`,
`.github/ci/php-spoiler-http-functional.php` y las auditor?as de spoilers. Los
fixtures SQL de `.github/ci/fixtures/` son contratos de prueba, no instrucciones
de despliegue. Las pruebas mutantes requieren `HG_SPOILER_TEST_ENV=staging` y
crean exclusivamente una base desechable `hg_staging_spoiler_*`, que eliminan
al terminar; rechazan bases existentes.

La ubicación antigua `admin_docs/migrations/20261229_spoiler_domain_adapters.sql`
no existía en el commit de referencia. La migración recuperada y las posteriores,
sus prerrequisitos, respaldo, orden, verificación, l?mites y reversión residen en
[Continuity: visibilidad editorial](https://github.com/starkvind/heavens-gate-continuity/blob/main/system/website/editorial-visibility-2026-12-30.md),
con SQL versionado bajo `system/website/sql/2026-12-30-editorial-visibility/`.
No se ejecuta DDL en runtime ni se despliega producción sin autorizaci?n explícita.

## Relaciones entre personajes

El menú de Relaciones incorpora su propio interruptor e historial sobre el mismo
servicio. El dominio de publicación `character_relation` no añade propietarios
al registro de capas. La migración 006 filtra la vista pública compartida por
fichas y grafo; véase [contrato de relaciones](RELATION_VISIBILITY.md).
