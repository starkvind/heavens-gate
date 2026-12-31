# Visibilidad de relaciones entre personajes

El menú `/talim?s=admin_relations` incorpora Publicada/Oculta por relación,
guardado inmediato, estado confirmado e historial atribuido. El estado propio
se conserva al editar origen, destino, tipo o descripción. Si un personaje está
oculto, la relación sigue oculta al público aunque esté publicada.

Se reutilizan el servicio transaccional, CSRF, autenticación, tablas de publicación
e historial y componente nativo existentes, con kind `character_relation`.
No se añade un propietario al registro de 32 dominios de capas. Las relaciones
legadas y nuevas mantienen el valor predeterminado público sin decisión explícita.
Para introducir una relación secreta, crearla sin datos sensibles, ocultarla y editarla.
Las relaciones protegidas de las capas siguen teniendo su publicación independiente.

La vista `public_bridge_characters_relations` exige también la publicación de la
relación. Fichas entrantes/salientes y grafo comparten esta frontera en escritorio
y móvil. Borrar una relación o un personaje limpia los estados e historiales de
sus relaciones, también ante cascadas de MariaDB. Ocultar conserva los datos.

La migración 006 y su procedimiento operativo pertenecen a Continuity, bajo
`system/website/sql/2026-12-30-editorial-visibility/`. El fixture
`.github/ci/fixtures/spoiler-relation-publication.sql` verifica el contrato;
no se ejecuta DDL en runtime. Aplicar 006 antes de habilitar los interruptores.
