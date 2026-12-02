# Manual 11 — Despliegue y smoke

Estado operativo de referencia: migración certificada a Jodit el 01/12/2026, [PR #95](https://github.com/starkvind/heavens-gate/pull/95); retirada definitiva de Quill en [PR #96](https://github.com/starkvind/heavens-gate/pull/96), commit 69db5871b4aa70ab5b8748a47ed4957ef194ed40. Las instrucciones siguientes sustituyen el antiguo despliegue basado únicamente en Git.

## 1. Antes de desplegar

- Identifica el commit de producción y el candidato aprobado; confirma CI y estado Git.
- Comprueba configuración privada, servicios, espacio y RAM. No sobrescribas cambios locales ni copias anteriores.
- Verifica copias consistentes de BDD, configuración y archivos persistentes; registra el rollback.
- Certifica cambios que afecten a HTML, editor o dependencias sobre una copia aislada, con acceso privado y sin integraciones externas reales.
- Prepara y verifica dependencias y assets antes de cambiar el código servido. No dejes la aplicación activa apuntando a una versión cuyos archivos locales no estén instalados.
- No almacenes secretos, volcados o informes históricos en el repositorio.

    git status --short
    git rev-parse HEAD
    git fetch origin

## 2. Dependencia PHP: HTML Purifier

En el checkout del candidato (o una instalación de preparación aislada), con PHP compatible y Composer 2, instala exactamente el lock versionado:

    composer --working-dir=app/security validate
    composer --working-dir=app/security install --no-dev --no-interaction --no-plugins --no-scripts --prefer-dist
    composer --working-dir=app/security audit --locked
    test -r app/security/vendor/autoload.php
    composer --working-dir=app/security check-platform-reqs --no-dev

La versión de referencia es ezyang/htmlpurifier 4.19.1. Verifica PHP-CLI y PHP-FPM, DOM/XML, mysqli y mbstring. No ejecutar composer update en producción ni usar --ignore-platform-reqs. vendor/ es generado y está excluido de Git; debe estar presente, legible por el usuario del servicio y protegido por las reglas de acceso a app/. Mantén el lock y el paquete anterior para rollback. Si Composer no está disponible en Raspberry, prepara vendor/ en un entorno compatible con el PHP de destino, verifica requisitos y traslada el paquete de forma controlada.

## 3. Assets locales Jodit

Jodit comunitario 4.21.0, MIT, es el único editor. No se carga desde CDN, no requiere Jodit Pro ni Node.js en Raspberry. Los archivos minificados no se versionan en Git: el workflow [Editor compatibility laboratory](../../.github/workflows/editor-compatibility.yml) genera un artefacto con licencia y manifiesto SHA256SUMS desde el lock de .github/ci/editor-lab/jodit/.

Ejemplo certificado: [run 46753810774](https://github.com/starkvind/heavens-gate/actions/runs/46753810774), artefacto jodit-4.21.0-local-assets. El artefacto tiene retención limitada; conserva una copia privada verificada asociada al commit aprobado. Si caduca, usa un artefacto del candidato validado o reconstruye fuera de Raspberry en un checkout del mismo commit según el workflow (npm ci --ignore-scripts y auditoría, sin actualizar el lock).

Descarga y descomprime el ZIP en un directorio privado temporal, no directamente sobre la web. Desde la raíz extraída:

    sha256sum -c SHA256SUMS

Verifica que se cotejen los tres archivos y que no existan rutas inesperadas. Instala únicamente los archivos verificados en el checkout candidato, conservando el aviso MIT:

    assets/vendor/jodit/4.21.0/jodit.min.js
    assets/vendor/jodit/4.21.0/jodit.min.css
    assets/vendor/jodit/4.21.0/LICENSE

Conserva SHA256SUMS y metadatos de origen en el archivo privado de despliegue. Verifica permisos de lectura para el servidor; no concedas escritura a PHP sobre bibliotecas. El helper comprueba JS/CSS al abrir el editor: si faltan, se bloquea la edición. No existe fallback a Quill. Los flags HG_DOCS_JODIT_PILOT y HG_JODIT_PILOT_MODULES están obsoletos: no se necesitan en PHP-FPM.

## 4. Actualización del código

Mantén la ventana de mantenimiento o mecanismo de intercambio de releases de la instalación existente. Si se usa un checkout directo de producción, solo con el estado local revisado y respaldo del commit anterior:

    git switch master
    git merge --ff-only COMMIT_APROBADO

COMMIT_APROBADO es un marcador para el SHA exacto validado y autorizado, no una orden de desplegar automáticamente el último master. Si el avance rápido no es posible, detén el despliegue y revisa divergencias. No usar reset --hard de forma rutinaria. No uses git clean -fdx: eliminaría archivos de runtime ignorados, incluidos dependencias, configuración y posiblemente datos.

Verifica que las dependencias y assets preparados coincidan con el nuevo código y que se mantienen las rutas persistentes y la configuración privada. Si se necesita modificar PHP-FPM o Apache, valida su configuración y recarga únicamente tras autorización, con reversión preparada. Un cambio de código ordinario no requiere necesariamente recargar servicios.

## 5. Comprobaciones

    bash tools/production_smoke.sh

Para staging, especifica expresamente su URL privada con HG_BASE_URL (el valor por defecto apunta a producción). El smoke debe terminar con Failures: 0. Comprueba también estado HTTP y tipo de contenido de JS/CSS Jodit, ausencia de Quill, y protección de app/security/ y otros árboles privados.

Abre /home, ficha de personaje, temporada/capítulo, /timeline, /talim, y áreas tocadas. Revisa escritorio y ?view=mobile, PWA, mapas y embed real del foro según alcance.

En preproducción, prueba creación, edición, borrado de fixtures, conservación de formato, imágenes, menciones, tablas combinadas, pegado, múltiples editores, guardado y reapertura de los nueve módulos: Documentos, Noticias, Capítulos, Inventario, Sistemas, Formas, Temporadas, Poderes, Detalles de sistemas. En producción, verifica de forma no destructiva aperturas, render y pegado sin guardar; no alteres registros históricos para certificar un despliegue. Limpia sesiones y fixtures temporales de pruebas. Registra resultados y métricas de Raspberry sin secretos.

## 6. BDD y reversión

Un despliegue normal no ejecuta migraciones ni saneamiento masivo. DDL exige operación separada con backup, verificación y registro de continuidad cuando corresponda.

Si falla el despliegue, detén escrituras, identifica el último commit bueno y aplica el procedimiento privado de reversión aprobado, incluyendo dependencias, archivos estáticos y configuración compatibles. No restaures automáticamente la BDD si solo se ha revertido código: podrías perder escrituras válidas. Si es necesario recuperar una BDD, requiere decisión y plan específicos. El PR #96 registra rollback preparado al commit fb84daf, que conservaba el mecanismo anterior de activación; no asumir que bastaría con cambiar Git, ni reactivar Quill como solución ordinaria. Verifica smoke y formularios después de revertir.

## Evidencia de referencia

Los PR #95 y #96 registran certificación en preproducción, backup, smoke 55/55, 18/18 formularios HTTP en producción, 18/18 vistas públicas en navegador y 9/9 pegados saneados. Se distingue navegador en staging de comprobaciones HTTP en producción. Los cuatro workflows del commit 69db5871 terminaron correctamente. Informes y evidencias privadas permanecen fuera del repositorio. Estos resultados describen aquel despliegue, no garantizan la salud de despliegues posteriores.
