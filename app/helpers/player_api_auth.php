<?php
/**
 * Individual player API credentials.
 *
 * Tokens are never accepted from query parameters and are never returned after
 * creation. This helper owns authentication and its closed-failure behavior.
 */
require_once __DIR__ . '/schema_introspection.php';

const HG_PLAYER_API_SCOPE_ME = 'player:me';

function hg_player_api_schema_ready(mysqli $link): bool
{
    static $ready = null;
    if (is_bool($ready)) return $ready;

    $required = [
        ['fact_player_api_credentials', 'id'],
        ['fact_player_api_credentials', 'player_id'],
        ['fact_player_api_credentials', 'name'],
        ['fact_player_api_credentials', 'token_prefix'],
        ['fact_player_api_credentials', 'token_hash'],
        ['fact_player_api_credentials', 'status'],
        ['fact_player_api_credentials', 'created_at'],
        ['fact_player_api_credentials', 'last_used_at'],
        ['fact_player_api_credentials', 'expires_at'],
        ['fact_player_api_credentials', 'revoked_at'],
        ['bridge_player_api_credential_scopes', 'credential_id'],
        ['bridge_player_api_credential_scopes', 'scope'],
        ['dim_players', 'id'],
        ['fact_characters', 'player_id'],
    ];
    foreach ($required as [$table, $column]) {
        if (!hg_table_has_column($link, $table, $column)) {
            return $ready = false;
        }
    }
    return $ready = true;
}

function hg_player_api_parse_token(string $token): ?array
{
    if (!preg_match('/^hgpa_([a-f0-9]{16})\.([A-Za-z0-9_-]{43})$/D', $token, $m)) {
        return null;
    }
    return ['prefix' => $m[1], 'secret' => $m[2]];
}

function hg_player_api_authenticate(mysqli $link, string $token, array $requiredScopes, int $now): array
{
    try {
        return hg_player_api_authenticate_stored($link, $token, $requiredScopes, $now);
    } catch (Throwable $ignored) {
        return ['ok' => false, 'error' => 'service_unavailable'];
    }
}

function hg_player_api_authenticate_stored(mysqli $link, string $token, array $requiredScopes, int $now): array
{
    $empty = ['ok' => false, 'error' => 'unauthorized'];
    if (!hg_player_api_schema_ready($link)) {
        return ['ok' => false, 'error' => 'service_unavailable'];
    }

    $parts = hg_player_api_parse_token(trim($token));
    if ($parts === null) return $empty;

    $sql = "SELECT c.id, c.player_id, c.name, c.token_prefix, c.token_hash,
                   c.created_at, c.last_used_at, c.expires_at,
                   p.pretty_id, p.name AS player_name, p.surname AS player_surname
            FROM fact_player_api_credentials c
            INNER JOIN dim_players p ON p.id = c.player_id
            WHERE c.token_prefix = ? AND c.status = 'active'
              AND (c.expires_at IS NULL OR c.expires_at > UTC_TIMESTAMP())
            LIMIT 2";
    $st = $link->prepare($sql);
    if (!$st) return ['ok' => false, 'error' => 'service_unavailable'];
    $st->bind_param('s', $parts['prefix']);
    if (!$st->execute()) {
        $st->close();
        return ['ok' => false, 'error' => 'service_unavailable'];
    }
    $rs = $st->get_result();
    $row = $rs ? $rs->fetch_assoc() : null;
    $st->close();

    if (!is_array($row) || !password_verify($parts['secret'], (string)$row['token_hash'])) {
        return $empty;
    }

    $scopes = [];
    $scopeSt = $link->prepare(
        'SELECT scope FROM bridge_player_api_credential_scopes
         WHERE credential_id = ? ORDER BY scope ASC'
    );
    if (!$scopeSt) return ['ok' => false, 'error' => 'service_unavailable'];
    $credentialId = (int)$row['id'];
    $scopeSt->bind_param('i', $credentialId);
    if (!$scopeSt->execute()) {
        $scopeSt->close();
        return ['ok' => false, 'error' => 'service_unavailable'];
    }
    $scopeRs = $scopeSt->get_result();
    if ($scopeRs) {
        while ($scopeRow = $scopeRs->fetch_assoc()) {
            $scopes[] = (string)$scopeRow['scope'];
        }
    }
    $scopeSt->close();

    foreach ($requiredScopes as $required) {
        if (!in_array($required, $scopes, true)) {
            return ['ok' => false, 'error' => 'forbidden'];
        }
    }

    $touch = $link->prepare(
        'UPDATE fact_player_api_credentials
         SET last_used_at = UTC_TIMESTAMP()
         WHERE id = ? AND status = "active"
           AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())'
    );
    if (!$touch) return ['ok' => false, 'error' => 'service_unavailable'];
    $touch->bind_param('i', $credentialId);
    $updated = $touch->execute();
    $touch->close();
    if (!$updated) return ['ok' => false, 'error' => 'service_unavailable'];

    return [
        'ok' => true,
        'credential_id' => $credentialId,
        'player_id' => (int)$row['player_id'],
        'credential_name' => (string)$row['name'],
        'token_prefix' => (string)$row['token_prefix'],
        'created_at' => (string)$row['created_at'],
        'last_used_at' => gmdate('Y-m-d H:i:s', $now),
        'expires_at' => $row['expires_at'] !== null ? (string)$row['expires_at'] : null,
        'scopes' => $scopes,
        'player' => [
            'id' => (int)$row['player_id'],
            'pretty_id' => (string)($row['pretty_id'] ?? ''),
            'name' => trim((string)$row['player_name'] . ' ' . (string)$row['player_surname']),
        ],
    ];
}
