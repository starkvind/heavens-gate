# Editor HTML — Jodit y laboratorio de compatibilidad

## Estado vigente (01/12/2026)

Jodit comunitario 4.21.0, MIT, es el único editor enriquecido de Documentos, Noticias, Capítulos, Inventario, Sistemas, Formas, Temporadas, Poderes y Detalles de sistemas. [PR #95](https://github.com/starkvind/heavens-gate/pull/95) integró la migración certificada; [PR #96](https://github.com/starkvind/heavens-gate/pull/96) retiró Quill, sus assets, fallback, toolbar, integración de menciones y pruebas antiguas. No se requieren variables de piloto. Si faltan los archivos locales, se bloquea la edición.

## Contrato de integración

- app/helpers/admin_jodit.php: configuración por módulo y endpoint de pegado autenticado POST con CSRF.
- app/partials/admin/jodit_assets.php: carga de assets locales; Documentos mantiene su carga específica.
- assets/js/admin/hg-jodit-editor.js: adaptador, sincronización, creación/destrucción del editor y pegado saneado por servidor antes de insertar. Bloquea arrastre/soltar y guardado durante pegado pendiente. Se cancela si cambia selección/contenido.
- assets/js/hg_mentions.js: sugerencias y tokens inertes que se resuelven a enlaces canónicos al guardar.
- assets/css/hg-rich-text.css: conserva la presentación de las clases ql-* históricas, no la biblioteca Quill.
- HTML Purifier protege carga, guardado y renderizado de los consumidores identificados. Véase [política HTML](./HTML_SANITIZATION_CANDIDATE.md).

Fuente HTML, subida de archivos desde el editor, vídeo e inserción mediante el plugin de imágenes no están habilitados; los mecanismos originales de subida de cada módulo siguen independientes. El editor sirve JS/CSS locales sin Node.js en Raspberry. No activar plugins nuevos sin revisar seguridad y formatos.

## Dependencias y despliegue

El lock npm se encuentra en .github/ci/editor-lab/jodit/. El workflow editor-compatibility.yml instala npm ci --ignore-scripts, comprueba auditoría y construye el artefacto jodit-4.21.0-local-assets con JS, CSS, LICENSE y SHA256SUMS. No versiona node_modules ni los archivos generados. Sigue [Manual 11](./11_DEPLOYMENT_AND_SMOKE.md) para instalación, verificación y rollback.

## Pruebas vigentes

El laboratorio comprueba carga, edición dentro de una celda combinada, exportación y posterior saneamiento PHP, enlaces/menciones, colspan/rowspan, pegado, bloqueo de drop, presentación histórica, múltiples campos y destrucción del adaptador. La regresión HTTP aislada comprueba autenticación y CSRF en los nueve módulos. No equivale por sí sola a probar la aplicación completa.

[Run 46753810774](https://github.com/starkvind/heavens-gate/actions/runs/46753810774) (master 69db5871): todas las pruebas de Jodit y HTTP correctas; npm audit 0 alertas detectadas; artefacto generado. La auditoría corresponde a esa ejecución, no certifica ausencia de vulnerabilidades futuras. El [PR #96](https://github.com/starkvind/heavens-gate/pull/96) registra además 18/18 casos de CRUD y conservación de formato en staging, 55/55 smoke, 18/18 vistas públicas y 18/18 formularios comprobados por HTTP desde Raspberry en producción, más 9/9 pegados saneados. No confundir las comprobaciones HTTP con una ejecución completa del editor en navegador.

## Antecedentes (no son instrucciones operativas)

Quill 1.3.7 perdía tablas y su contenido al cargar HTML. Quill 2.0.3 conservaba texto y cuatro celdas del fixture, pero no colspan/rowspan ni atributos de mención; tampoco conservaba la URL relativa exacta bajo file://. Esto último no prueba que desapareciera el enlace bajo HTTPS. La auditoría inicial de Quill 2 registró una alerta leve (CVE-2025-15056). La evaluación de CKEditor 5 se descartó en aquella fase por requerir una decisión de licencia.

Ejecución 46063163243: Jodit conservó estructuras y texto de ambos fixtures; npm audit no detectó alertas. Ejecución 46063310615: conservó edición de celda combinada y saneamiento de la exportación. Tamaños del laboratorio: Jodit JS 868989 bytes (259318 gzip), CSS 169503 bytes; Quill 2 JS 209274 (59229 gzip), CSS 24606. No son mediciones de RAM de Raspberry. Jodit tiene antecedentes de XSS; revisar advisories y versión concreta antes de actualizar.

El piloto se extendió desde Documentos a nueve módulos y se certificó antes de retirar Quill. Los flags HG_DOCS_JODIT_PILOT y HG_JODIT_PILOT_MODULES se retiraron con #96. Las versiones históricas de estos manuales conservan los detalles del piloto; no deben reproducirse en instalaciones nuevas.

Referencias: https://github.com/xdan/jodit/security/advisories ; https://www.npmjs.com/package/jodit ; https://quilljs.com/docs/modules ; https://ckeditor.com/docs/ckeditor5/latest/getting-started/licensing/license-and-legal.html .
