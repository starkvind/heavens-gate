<?php
require_once __DIR__ . '/../spoilers/queries.php';
require_once __DIR__ . '/../../helpers/schema_introspection.php';

function hg_player_access_schema_ready(mysqli $link): bool
{
    return hg_table_has_column($link, 'fact_player_api_credentials', 'id')
        && hg_table_has_column($link, 'fact_player_api_credentials', 'player_id')
        && hg_table_has_column($link, 'fact_player_api_credentials', 'token_hash')
        && hg_table_has_column($link, 'bridge_player_api_credential_scopes', 'credential_id')
        && hg_table_has_column($link, 'bridge_player_api_credential_scopes', 'scope');
}

function hg_player_access_fetch_characters(mysqli $link, int $playerId): array|false
{
    $st = $link->prepare(
        "SELECT c.id, COALESCE(c.name, '') AS name, COALESCE(c.alias, '') AS alias,
                c.gender, c.status_id
         FROM public_fact_characters c
         WHERE c.player_id = ?
         ORDER BY c.name ASC, c.id ASC"
    );
    if (!$st) return false;
    $st->bind_param('i', $playerId);
    if (!$st->execute()) {
        $st->close();
        return false;
    }
    $rs = $st->get_result();
    if (!$rs) {
        $st->close();
        return false;
    }
    $rows = [];
    while ($row = $rs->fetch_assoc()) {
        $rows[] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'alias' => (string)$row['alias'],
        ];
    }
    $st->close();
    return hg_spoilers_public_projection($link, $rows);
}

function hg_player_access_fetch_credentials(mysqli $link, ?int $playerId = null): array|false
{
    $sql = "SELECT c.id, c.player_id, c.name, c.token_prefix,
                   CASE WHEN c.status = 'revoked' THEN 'revoked'
                        WHEN c.expires_at IS NOT NULL AND c.expires_at <= UTC_TIMESTAMP() THEN 'expired'
                        ELSE 'active' END AS status,
                   c.created_at, c.last_used_at, c.expires_at, c.revoked_at,
                   GROUP_CONCAT(s.scope ORDER BY s.scope SEPARATOR ',') AS scopes,
                   CONCAT(COALESCE(p.name, ''), ' ', COALESCE(p.surname, '')) AS player_name
            FROM fact_player_api_credentials c
            INNER JOIN dim_players p ON p.id = c.player_id
            LEFT JOIN bridge_player_api_credential_scopes s ON s.credential_id = c.id";
    $types = '';
    $params = [];
    if ($playerId !== null) {
        $sql .= ' WHERE c.player_id = ?';
        $types = 'i';
        $params[] = $playerId;
    }
    $sql .= ' GROUP BY c.id, c.player_id, c.name, c.token_prefix, c.status,
                      c.created_at, c.last_used_at, c.expires_at, c.revoked_at,
                      p.name, p.surname ORDER BY c.created_at DESC, c.id DESC';
    $st = $link->prepare($sql);
    if (!$st) return false;
    if ($params) $st->bind_param($types, ...$params);
    if (!$st->execute()) {
        $st->close();
        return false;
    }
    $rs = $st->get_result();
    if (!$rs) {
        $st->close();
        return false;
    }
    $rows = [];
    while ($row = $rs->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['player_id'] = (int)$row['player_id'];
        $row['scopes'] = $row['scopes'] === null || $row['scopes'] === '' ? [] : explode(',', (string)$row['scopes']);
        $rows[] = $row;
    }
    $st->close();
    return $rows;
}
