# Heaven's Gate Player Access — Fase 1

La API de identidad individual está separada de la Content API compartida.

## Endpoint

`GET /api/v1/player/me`

Requiere:

```http
Authorization: Bearer hgpa_<prefix>.<secret>
```

La identidad se resuelve en servidor mediante la credencial y su `player_id`. No se acepta ningún parámetro de identidad del cliente.

## Ámbito inicial

La única autorización disponible en esta fase es:

```
player:me
```

La credencial no concede acceso a `/api/v1/content`, `/mcp`, administración, documentos, biografías, relaciones o spoilers.

## Respuesta

La respuesta contiene:

- identidad mínima del jugador;
- identificador y nombre descriptivo de la credencial;
- prefijo no sensible;
- ámbitos concedidos;
- fechas de creación, uso y caducidad;
- personajes asociados directamente mediante `fact_characters.player_id`.

No contiene el token completo, hashes, biografías, relaciones, documentos ni contenido narrativo.

## Gestión administrativa

La sección `/talim?s=admin_player_access` permite crear y revocar credenciales usando la sesión administrativa existente y CSRF.

La clave completa se muestra únicamente al crearla. No se puede recuperar posteriormente.

## Seguridad

- Los secretos se generan con `random_bytes(32)`.
- Solo se almacenan hashes producidos por `password_hash()`.
- Solo se acepta el header Bearer.
- Las credenciales activas se comprueban en cada petición.
- La caducidad y revocación son efectivas en peticiones posteriores.
- El esquema ausente produce un error cerrado `503`.
- La auditoría identifica `player-credential` sin guardar secretos.
