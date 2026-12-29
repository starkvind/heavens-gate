<?php
require_once __DIR__ . '/queries.php';

const HG_PLAYER_ACCESS_ALLOWED_SCOPES = ['player:me'];

function hg_player_access_create(mysqli $link, int $playerId, string $name, ?string $expiresAt, array $scopes, string $actor): array
{
    try {
        return hg_player_access_create_stored($link, $playerId, $name, $expiresAt, $scopes, $actor);
    } catch (Throwable $ignored) {
        return ['ok' => false, 'error' => 'service_unavailable'];
    }
}

function hg_player_access_create_stored(mysqli $link, int $playerId, string $name, ?string $expiresAt, array $scopes, string $actor): array
{
    if (!hg_player_access_schema_ready($link) || $playerId <= 0 || trim($name) === '' || mb_strlen($name, 'UTF-8') > 120) {
        return ['ok' => false, 'error' => 'invalid_request'];
    }
    $scopes = array_values(array_unique(array_filter(array_map('strval', $scopes))));
    if (!$scopes || array_diff($scopes, HG_PLAYER_ACCESS_ALLOWED_SCOPES)) {
        return ['ok' => false, 'error' => 'invalid_scope'];
    }
    $st = $link->prepare('SELECT id FROM dim_players WHERE id = ? LIMIT 1');
    if (!$st) return ['ok' => false, 'error' => 'service_unavailable'];
    $st->bind_param('i', $playerId);
    if (!$st->execute()) {
        $st->close();
        return ['ok' => false, 'error' => 'service_unavailable'];
    }
    $rs = $st->get_result();
    $exists = $rs && $rs->fetch_assoc();
    $st->close();
    if (!$exists) return ['ok' => false, 'error' => 'player_not_found'];

    $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $prefix = bin2hex(random_bytes(8));
    $token = 'hgpa_' . $prefix . '.' . $secret;
    $hash = password_hash($secret, PASSWORD_DEFAULT);
    if (!is_string($hash)) return ['ok' => false, 'error' => 'service_unavailable'];

    $link->begin_transaction();
    try {
        $st = $link->prepare(
            'INSERT INTO fact_player_api_credentials
             (player_id, name, token_prefix, token_hash, status, created_at, expires_at)
             VALUES (?, ?, ?, ?, "active", UTC_TIMESTAMP(), ?)'
        );
        if (!$st) throw new RuntimeException('prepare');
        $st->bind_param('issss', $playerId, $name, $prefix, $hash, $expiresAt);
        if (!$st->execute()) throw new RuntimeException('insert');
        $credentialId = (int)$link->insert_id;
        $st->close();

        $scopeSt = $link->prepare(
            'INSERT INTO bridge_player_api_credential_scopes (credential_id, scope) VALUES (?, ?)'
        );
        if (!$scopeSt) throw new RuntimeException('scope_prepare');
        foreach ($scopes as $scope) {
            $scopeSt->bind_param('is', $credentialId, $scope);
            if (!$scopeSt->execute()) throw new RuntimeException('scope_insert');
        }
        $scopeSt->close();
        $link->commit();
    } catch (Throwable $e) {
        $link->rollback();
        return ['ok' => false, 'error' => 'service_unavailable'];
    }
    return ['ok' => true, 'token' => $token, 'id' => $credentialId];
}

function hg_player_access_revoke(mysqli $link, int $id, string $actor, string $reason = ''): bool
{
    try {
        return hg_player_access_revoke_stored($link, $id, $actor, $reason);
    } catch (Throwable $ignored) {
        return false;
    }
}

function hg_player_access_revoke_stored(mysqli $link, int $id, string $actor, string $reason): bool
{
    if ($id <= 0 || !hg_player_access_schema_ready($link)) return false;
    $st = $link->prepare(
        'UPDATE fact_player_api_credentials
         SET status = "revoked", revoked_at = UTC_TIMESTAMP(),
             revoked_by = ?, revocation_reason = ?
         WHERE id = ? AND status = "active"'
    );
    if (!$st) return false;
    $st->bind_param('ssi', $actor, $reason, $id);
    $ok = $st->execute() && $st->affected_rows === 1;
    $st->close();
    return $ok;
}
