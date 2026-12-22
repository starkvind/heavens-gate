# Manual 10 — Seguridad y configuración

## config.env

No se versiona. Debe contener credenciales de BDD y vivir preferentemente fuera de la raíz pública.

## .htaccess

Es frontera crítica. Bloquea:

- .git/.github y metadatos;
- config.env;
- app/;
- admin_docs/;
- ficheros reales bajo tools/;
- árboles internos;
- scripts ejecutables dentro de uploads/assets de imagen.

No muevas el bypass de ficheros existentes por encima de los guards privados.

## Admin

Sesión y CSRF usan helpers comunes. Nunca autentiques por is_admin enviado por el cliente.

## HTML enriquecido y editor administrativo

Desde el 1 de diciembre de 2026 Jodit comunitario 4.21.0 es el único editor enriquecido de los nueve módulos administrativos. Quill y los flags de piloto han sido retirados. HTML Purifier 4.19.1 es la defensa de servidor, independiente del editor. Véanse [política HTML](./HTML_SANITIZATION_CANDIDATE.md), [editor](./EDITOR_COMPATIBILITY_LAB.md) y [despliegue](./11_DEPLOYMENT_AND_SMOKE.md).

- Guardado: hg_prepare_rich_html() sanea HTML y resuelve menciones en nodos de texto.
- Apertura: hg_admin_jodit_editor_html() entrega HTML saneado y falla si faltan assets.
- Pegado: hg_admin_jodit_settings() exige sesión, POST y CSRF específico del módulo antes de sanear. El adaptador cancela el guardado mientras haya un pegado pendiente.
- Salida: hg_render_rich_html() sanea los consumidores identificados; nunca devuelve HTML original en caso de error.
- No reactivar Quill ni eliminar las clases ql-* históricas: esas clases preservan presentación, no ejecutan el editor antiguo.
- La auditoría histórica es de lectura sobre copia aislada; no autoriza reescribir contenido. Conservar los informes privados.
- No interpretar una auditoría de dependencias sin alertas como garantía de ausencia de vulnerabilidades.

## CSP (siguiente intervención, todavía pendiente)

app/helpers/admin_auth.php aplica X-Frame-Options: DENY y Content-Security-Policy: frame-ancestors 'none' en Admin. El PR [#94](https://github.com/starkvind/heavens-gate/pull/94) contiene una propuesta Report-Only para un VirtualHost privado. No es una política general desplegada; las cabeceras reales deben comprobarse en el servidor.

Primero inventariar scripts inline, manejadores de eventos, recursos externos, mapas, embeds y workers. Probar Report-Only sin sustituir el CSP obligatorio de Admin. Después migrar eventos a addEventListener, externalizar JS o autorizar bloques propios mediante nonce por respuesta/hash, y validar navegación y guardado antes de aplicar una política obligatoria. No autorizar unsafe-inline ni unsafe-eval en script-src como solución general. Mantener estilos inline de HTML enriquecido mientras se comprueba su compatibilidad. Separar framing público de la prohibición de framing de Admin. La activación definitiva requiere un PR y autorización operativa independientes.

## Tool APIs

Usa app/helpers/tool_api.php y Bearer/shared request token. No aceptes tokens sensibles por URL.

## Output

app/http/output.php controla cabeceras globales. La respuesta HTML dinámica usa revalidación obligatoria; no cambies a no-store global sin revisar impacto.

## Verificación

Project CI contiene guards de seguridad adicionales. Después de tocar .htaccess, auth, headers o tool APIs:

    bash tools/production_smoke.sh

Y revisa específicamente que /app, /admin_docs, /.github y /tools/<fichero-real> no sean accesibles.
