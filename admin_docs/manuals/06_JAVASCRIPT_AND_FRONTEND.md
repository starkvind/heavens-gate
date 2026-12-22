# Manual 06 — JavaScript y frontend

## Ubicación

Assets JS globales viven en assets/js/. Código Admin específico vive en assets/js/admin/.

## Globales importantes

- permutloading.js: comportamiento histórico global.
- hg-tabs.js: tabs compartidos.
- hg-tooltip.js: tooltips.
- hg_mentions.js: menciones (Jodit y textarea).
- admin/hg-jodit-editor.js: adaptador de Jodit, pegado saneado, sincronización y ciclo de vida; usa assets locales 4.21.0.
- hg-datatables.js: tablas.
- hg-maps.js: mapas.
- hg-mobile.js: presentación móvil.
- hg-pwa.js: instalación/PWA.
- forum-avatar-embed.js: integración de avatar en foro.

## Reglas

- usa data-* como API DOM estable;
- no hagas depender JS nuevo de clases puramente visuales;
- no dupliques lógica de transporte Admin: usa admin/admin-http.js;
- si renderizas HTML dinámico, vuelve a enlazar solo los listeners necesarios;
- no pongas secretos/tokens permanentes en JS.

Para CSP, externaliza lógica y usa listeners en vez de atributos onclick/onchange; los bloques de datos dinámicos necesitan codificación segura y, si son scripts, nonce/hash según la política futura. No conviertas HTML sin sanear en DOM. Conserva las clases ql-* históricas definidas en hg-rich-text.css; no son una dependencia del editor. Véase [Manual 10](./10_SECURITY_AND_CONFIGURATION.md).

## Comprobación

Para ficheros cambiados:

    node --check assets/js/fichero.js

Después prueba manualmente el flujo interactivo correspondiente y ejecuta production_smoke si afecta shell, foro, PWA o rutas.
