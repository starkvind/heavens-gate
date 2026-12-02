# Política de sanitización HTML — vigente desde 01/12/2026

El nombre del archivo conserva el identificador histórico para no romper enlaces. La política implementada en #92 se desplegó con [#95](https://github.com/starkvind/heavens-gate/pull/95) y quedó integrada con Jodit como editor único en [#96](https://github.com/starkvind/heavens-gate/pull/96), commit 69db5871. No es ya un piloto ni requiere reactivar Quill. No se ejecutó una migración masiva de datos originales.

## Contrato actual

- ezyang/htmlpurifier 4.19.1 fijado en app/security/composer.json y composer.lock; instalación desde lock y auditoría según [Manual 11](./11_DEPLOYMENT_AND_SMOKE.md). No composer update en producción.
- app/helpers/html_sanitizer.php centraliza hg_sanitize_rich_html(), hg_prepare_rich_html() y hg_render_rich_html(). El límite vigente es 2 MiB por campo; revisarlo con corpus antes de cambiarlo.
- Permite texto y encabezados, formato básico, estilos restringidos, tablas y celdas combinadas, imágenes, enlaces y atributos de menciones tipados. Las clases ql-* históricas se conservan para presentación. No permite manejadores de eventos ni esquemas de URL activos como javascript:.
- Las escrituras enriquecidas rechazan fallos del sanitizador; la lectura pública protegida muestra un aviso en lugar de HTML original si falla. No guardar datos sin sanear como fallback.
- Las nuevas menciones se resuelven en nodos de texto del HTML saneado y se sanean de nuevo; no se convierten dentro de enlaces existentes ni bloques de código. La validación semántica de todos los enlaces históricos no queda certificada por esta política.
- Caché de definiciones opcional por helper, solo directorio privado y escribible por PHP-FPM; la llamada habitual no la habilita. Medir uso antes de modificarlo.
- Jodit sanea el portapapeles en servidor antes de insertarlo mediante API autenticada POST y CSRF; el guardado vuelve a validar el resultado.
- No ampliar listas de etiquetas, clases, propiedades CSS o esquemas sin regresiones de seguridad y formato.

## Cobertura integrada

Documentos, Noticias, Capítulos, Inventario, Sistemas, Formas, Temporadas, Poderes y Detalles de sistemas: escrituras, carga individual y salidas públicas identificadas. Los listados no transportan los cuerpos HTML a JavaScript; Temporadas conserva la descripción para el filtro en servidor. Las rutas de imagen y relaciones se mantienen; el guardado de Poderes dispone de regresión transaccional. En biografías, rasgos, méritos/defectos y recursos se protegen las entradas y salidas identificadas sin convertir todos los textarea en editores enriquecidos. El tablón de mensajes escapa autor, título, fecha y cuerpo como texto, igual que móvil; preserva saltos de línea.

Se mantiene el lookup de menciones y se retiró la conversión regex sobre todo el HTML. Los consumidores adicionales, APIs y nuevas rutas deben tratarse según su contrato: JSON no debe convertirse en DOM sin validación contextual. No interpretar esta cobertura como prueba de que todos los posibles sinks futuros estén protegidos.

## Inventario histórico sin escritura

Ejecutar únicamente sobre una copia aislada de MariaDB, con cuenta SELECT y fichero de credenciales privado independiente. Instalar primero la dependencia fijada. El script no reutiliza config.env automáticamente, abre una transacción READ ONLY y termina con rollback. No realiza cambios ni genera copias de texto en el informe.

    umask 077
    php tools/audit_rich_html.php --config=/ruta/privada/copia-readonly.env --only=fact_docs.content > /ruta/privada/html-audit.jsonl

Omitir --only para recorrer el inventario provisional de campos; --batch admite 1–25 (por defecto 10). El informe registra IDs, diferencias de bytes/texto/estructura, errores, campos ausentes, tiempos y memoria pico; no contiene el HTML ni credenciales. Las métricas son señales de revisión, no prueba de equivalencia visual ni autorización de migración. Salidas: 0 recorrido sin errores ni columnas ausentes, 1 error global, 2 opciones/config inválidas, 3 filas no evaluadas, 4 columnas ausentes. Revisar columnas opcionales o versiones de esquema antes de considerar completa la auditoría. No publicar resultados ni datos históricos en el repositorio de aplicación.


El inventario contabiliza registros con tablas aunque no cambien tras saneamiento, celdas combinadas y menciones antes/después. CI prueba MariaDB desechable 10.11 con cuenta SELECT y verifica que las filas no se modifican. Las métricas son heurísticas, no una comparación visual ni autorización de migración. Usar corpus representativo y revisar cambios textuales/estructurales. Las evidencias de certificación histórica se mantienen privadas según #95 y #96; no se publican datos ni se presupone que todo registro histórico tenga equivalencia perfecta.

## Pruebas y antecedentes

La prueba original de Quill 1.3.7 (run 46017223902) reprodujo pérdida de tabla, cuatro celdas, colspan, rowspan y texto. El bloqueo 409 de tablas fue una salvaguarda temporal de Quill y ya no es el contrato del editor actual. Jodit conserva y edita tablas combinadas en las regresiones de navegador y saneamiento PHP. Véase [laboratorio](./EDITOR_COMPATIBILITY_LAB.md).

En master 69db5871, [HTML Sanitizer Candidate](https://github.com/starkvind/heavens-gate/actions/runs/46753810699) superó PHP 8.2/8.4, inventario MariaDB, controles Admin responsive y escrituras atómicas de Poderes. [Editor compatibility laboratory](https://github.com/starkvind/heavens-gate/actions/runs/46753810774) superó las pruebas de formato, pegado, menciones y HTTP. El nombre Candidate del workflow se conserva por compatibilidad; su política está desplegada. Repetir pruebas ante cualquier cambio, mantener saneamiento independiente del editor y continuar la defensa en profundidad mediante CSP.
