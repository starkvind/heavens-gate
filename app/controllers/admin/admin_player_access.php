<?php
require_once __DIR__ . '/../../helpers/admin_ajax.php';
require_once __DIR__ . '/../../partials/admin/admin_styles.php';
require_once __DIR__ . '/../../domains/player_access/admin.php';
require_once __DIR__ . '/../../domains/players/admin.php';

if (!hg_admin_require_db($link)) return;
$isAjax = hg_admin_is_ajax_request();
if (!hg_admin_require_session($isAjax)) return;
hg_admin_send_security_headers();
$csrfKey = 'csrf_admin_player_access';
$csrf = hg_admin_ensure_csrf_token($csrfKey);

function hg_apa_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$fail = static function(string $message, int $status = 400) use ($isAjax): void {
    if ($isAjax) hg_admin_json_error($message, $status);
    http_response_code($status);
    echo '<p class="adm-admin-error">' . hg_apa_h($message) . '</p>';
};
$method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    $fail('Metodo no autorizado.', 405);
    return;
}

if ($method === 'POST') {
    $input = array_replace($_POST, hg_admin_read_json_payload());
    if (!hg_admin_csrf_valid(hg_admin_extract_csrf_token($input), $csrfKey)) {
        $fail('CSRF invalido. Recarga la pagina.', 403);
        return;
    }
    $action = (string)($input['crud_action'] ?? '');
    $actor = (string)($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? 'admin');
    if ($action === 'create') {
        $expiresInput = trim((string)($input['expires_at'] ?? ''));
        $expires = null;
        if ($expiresInput !== '') {
            $expiresDate = DateTimeImmutable::createFromFormat(
                '!Y-m-d\\TH:i', $expiresInput, new DateTimeZone('Europe/Madrid')
            );
            $dateErrors = DateTimeImmutable::getLastErrors();
            if ($expiresDate === false || $expiresDate->format('Y-m-d\\TH:i') !== $expiresInput ||
                ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                $fail('La caducidad no tiene un formato valido.');
                return;
            }
            $expires = $expiresDate->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }
        $result = hg_player_access_create(
            $link, (int)($input['player_id'] ?? 0), trim((string)($input['name'] ?? '')),
            $expires, ['player:me'], $actor
        );
        if (!$result['ok']) {
            $fail('No se pudo crear la credencial.', ($result['error'] ?? '') === 'service_unavailable' ? 503 : 400);
            return;
        }
        if ($isAjax) hg_admin_json_success(['id' => $result['id'], 'token' => $result['token']], 'Credencial creada. Guarda la clave ahora.');
        echo '<div class="adm-admin-success"><p>Credencial creada. Esta clave solo se mostrará ahora:</p><code>' .
            hg_apa_h($result['token']) . '</code><p>Guárdala en el cliente seguro antes de cerrar esta página.</p></div>';
    } elseif ($action === 'revoke') {
        if (!hg_player_access_revoke($link, (int)($input['id'] ?? 0), $actor, trim((string)($input['reason'] ?? '')))) {
            $fail('No se pudo revocar la credencial. Comprueba su estado y vuelve a intentar.', 409);
            return;
        }
        if ($isAjax) hg_admin_json_success(null, 'Credencial revocada.');
        echo '<p class="adm-admin-success">Credencial revocada.</p>';
    } else {
        $fail('Accion no autorizada.');
        return;
    }
}

try {
    if (!hg_player_access_schema_ready($link)) throw new RuntimeException('schema');
    $rows = hg_player_access_fetch_credentials($link);
    $players = hg_players_admin_fetch_rows($link, ['surname' => true]);
    if ($rows === false) throw new RuntimeException('storage');
} catch (Throwable $ignored) {
    $fail('No se pudo cargar el acceso de jugadores.', 503);
    return;
}
if ($isAjax) hg_admin_json_success(['credentials' => $rows, 'players' => $players]);
admin_panel_open('Acceso de jugadores', '<span class="adm-color-muted">Credenciales API individuales</span>');
echo '<p>Las claves completas solo se muestran durante su creación. El ámbito inicial es <code>player:me</code>.</p>';
echo '<form method="post" class="adm-form-grid">';
echo '<input type="hidden" name="csrf" value="' . hg_apa_h($csrf) . '">';
echo '<input type="hidden" name="crud_action" value="create">';
echo '<label>Jugador<select name="player_id" required><option value="">Selecciona un jugador</option>';
foreach ($players as $player) {
    $label = trim((string)$player['name'] . ' ' . (string)$player['surname']);
    echo '<option value="' . (int)$player['id'] . '">' . hg_apa_h($label) . '</option>';
}
echo '</select></label><label>Aplicación<input name="name" maxlength="120" required></label>';
echo '<label>Caducidad opcional (Madrid)<input type="datetime-local" name="expires_at"></label>';
echo '<button class="btn btn-green" type="submit">Crear credencial</button></form>';
echo '<p class="adm-note">Las fechas de la tabla se muestran en UTC.</p>';
echo '<table class="adm-table"><thead><tr><th>Jugador</th><th>Aplicación</th><th>Prefijo</th><th>Estado</th><th>Ámbitos</th><th>Creación</th><th>Último uso</th><th>Caducidad</th><th>Revocación</th><th></th></tr></thead><tbody>';
foreach ($rows as $row) {
    echo '<tr><td>' . hg_apa_h($row['player_name']) . '</td><td>' . hg_apa_h($row['name']) . '</td><td><code>' . hg_apa_h($row['token_prefix']) . '</code></td><td>' . hg_apa_h($row['status']) . '</td><td>' . hg_apa_h(implode(', ', $row['scopes'])) . '</td><td>' . hg_apa_h($row['created_at']) . '</td><td>' . hg_apa_h($row['last_used_at'] ?: 'Nunca') . '</td><td>' . hg_apa_h($row['expires_at'] ?: 'Sin caducidad') . '</td><td>' . hg_apa_h($row['revoked_at'] ?: '—') . '</td><td>';
    if ($row['status'] === 'active') {
        echo '<form method="post"><input type="hidden" name="csrf" value="' . hg_apa_h($csrf) . '"><input type="hidden" name="crud_action" value="revoke"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><button class="btn btn-red" type="submit">Revocar</button></form>';
    }
    echo '</td></tr>';
}
echo '</tbody></table>';
admin_panel_close();
