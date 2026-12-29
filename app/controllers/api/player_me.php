<?php
require_once __DIR__ . '/../../helpers/player_api_auth.php';
require_once __DIR__ . '/../../domains/player_access/queries.php';
require_once __DIR__ . '/../../domains/api/audit.php';

$apiAudit = hg_api_audit_begin('player', (string)($_SERVER['REQUEST_METHOD'] ?? ''),
    is_array($hgRequest['query'] ?? null) ? $hgRequest['query'] : [],
    (string)($_SERVER['REMOTE_ADDR'] ?? ''), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$apiAudit->row['endpoint'] = '/api/v1/player/me';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

$send = static function(array $data, int $status = 200) use ($apiAudit): void {
    http_response_code($status);
    $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    hg_api_audit_response($apiAudit, (string)$encoded, $status >= 400 || ($data['ok'] ?? true) === false);
    echo $encoded;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    $send(['ok' => false, 'error' => 'method_not_allowed'], 405);
    return;
}

$header = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
$token = preg_match('/^Bearer\s+(\S+)$/i', $header, $m) ? $m[1] : '';
$result = hg_player_api_authenticate($link, $token, [HG_PLAYER_API_SCOPE_ME], time());
$apiAudit->row['client'] = $result['ok'] ? 'player-credential' : 'unauthenticated';
if (!$result['ok']) {
    $status = $result['error'] === 'forbidden' ? 403 : ($result['error'] === 'service_unavailable' ? 503 : 401);
    $send(['ok' => false, 'error' => $status === 503 ? 'service_unavailable' : ($status === 403 ? 'forbidden' : 'unauthorized')], $status);
    return;
}

try {
    $characters = hg_player_access_fetch_characters($link, (int)$result['player_id']);
} catch (Throwable $ignored) {
    $characters = false;
}
if ($characters === false) {
    $send(['ok' => false, 'error' => 'service_unavailable'], 503);
    return;
}
$apiAudit->row['operation'] = 'player.me';
$apiAudit->row['resource'] = 'player';
$apiAudit->row['credential_id'] = (int)$result['credential_id'];
$apiAudit->row['player_id'] = (int)$result['player_id'];
$send([
    'ok' => true,
    'player' => $result['player'],
    'credential' => [
        'id' => $result['credential_id'],
        'name' => $result['credential_name'],
        'prefix' => $result['token_prefix'],
        'scopes' => $result['scopes'],
        'created_at' => $result['created_at'],
        'last_used_at' => $result['last_used_at'],
        'expires_at' => $result['expires_at'],
    ],
    'characters' => $characters,
]);
