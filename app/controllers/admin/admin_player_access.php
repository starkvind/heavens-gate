<?php
require_once __DIR__ . '/../../helpers/admin_ajax.php';
require_once __DIR__ . '/../../partials/admin/admin_styles.php';
require_once __DIR__ . '/../../domains/player_access/admin.php';
require_once __DIR__ . '/../../domains/players/queries.php';

if (!hg_admin_require_db($link)) return;
if (session_status() === PHP_SESSION_NONE) @session_start();

$csrfKey = 'csrf_admin_player_access';
$csrf = function_exists('hg_admin_ensure_csrf_token') ? hg_admin_ensure_csrf_token($csrfKey) : '';
$isAjax = (string)($_GET['ajax'] ?? '') === '1';

function hg_apa_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function hg_apa_csrf_ok(): bool
{
    $payload = function_exists('hg_admin_read_json_payload') ? hg_admin_read_json_payload() : [];
    $token = function_exists('hg_admin_extract_csrf_token') ? hg_admin_extract_csrf_token($payload) : (string)($_POST['csrf'] ?? '');
    return function_exists('hg_admin_csrf_valid') ? hg_admin_csrf_valid($token, 'csrf_admin_player_access') : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hg_apa_csrf_ok()) {
        http_response_code(403);
        if ($isAjax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => false, 'error' => 'csrf']);
        } else {
            echo '<p class="adm-admin-error">CSRF invalido. Recarga la pagina.</p>';
        }
        return;
    }
    $action = (string)($_POST['crud_action'] ?? '');
    $actor = (string)($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? 'admin');
    if ($action === 'create') {
        $expiresInput = trim((string)($_POST['expires_at'] ?? ''));
        $expires = null;
        if ($expiresInput !== '') {
            $expiresDate = DateTimeImmutable::createFromFormat(
                '!Y-m-d\\TH:i',
                $expiresInput,
                new DateTimeZone('Europe/Madrid')
            );
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                $expiresDate === false ||
                ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                echo '<p class="adm-admin-error">La caducidad no tiene un formato valido.</p>';
                return;
            }
            $expires = $expiresDate->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        }
        $result = hg_player_access_create(
            $link,
            (int)($_POST['player_id'] ?? 0),
            trim((string)($_POST['name'] ?? '')),
            $expires,
            ['player:me'],
            $actor
        );
        if (!$result['ok']) {
            echo '<p class="adm-admin-error">No se pudo crear la credencial.</p>';
            return;
        }
        echo '<div class="adm-admin-success"><p>Credencial creada. Esta clave solo se mostrará ahora:</p><code>' .
            hg_apa_h($result['token']) . '</code><p>Guárdala en el cliente seguro antes de cerrar esta página.</p></div>';
    } elseif ($action === 'revoke') {
        hg_player_access_revoke($link, (int)($_POST['id'] ?? 0), $actor, trim((string)($_POST['reason'] ?? '')));
        echo '<p class="adm-admin-success">Credencial revocada si estaba activa.</p>';
    }
}

if (!hg_player_access_schema_ready($link)) {
    echo '<p class="adm-admin-error">Acceso de jugadores no disponible: falta el esquema de credenciales.</p>';
    return;
}
$rows = hg_player_access_fetch_credentials($link);
$players = hg_players_fetch_catalog($link, 'FALSE', true);
if ($rows === false || $players === false) {
    echo '<p class="adm-admin-error">No se pudo cargar el acceso de jugadores.</p>';
    return;
}
admin_panel_open('Acceso de jugadores', '<span class="adm-color-muted">Credenciales API individuales</span>');
echo '<p>Las claves completas solo se muestran durante su creación. El ámbito inicial es <code>player:me</code>.</p>';
echo '<form method="post" class="adm-form-grid">';
echo '<input type="hidden" name="csrf" value="' . hg_apa_h($csrf) . '">';
echo '<input type="hidden" name="crud_action" value="create">';
echo '<label>Jugador<select name="player_id" required><option value="">Selecciona un jugador</option>';
foreach ($players as $player) {
    $label = trim((string)$player['player_name'] . ' ' . (string)$player['player_surname']);
    echo '<option value="' . (int)$player['player_id'] . '">' . hg_apa_h($label) . '</option>';
}
echo '</select></label><label>Aplicación<input name="name" maxlength="120" required></label>';
echo '<label>Caducidad opcional<input type="datetime-local" name="expires_at"></label>';
echo '<button class="btn btn-green" type="submit">Crear credencial</button></form>';
echo '<table class="adm-table"><thead><tr><th>Jugador</th><th>Aplicación</th><th>Prefijo</th><th>Estado</th><th>Ámbitos</th><th>Uso</th><th></th></tr></thead><tbody>';
foreach ($rows as $row) {
    echo '<tr><td>' . hg_apa_h($row['player_name']) . '</td><td>' . hg_apa_h($row['name']) . '</td><td><code>' . hg_apa_h($row['token_prefix']) . '</code></td><td>' . hg_apa_h($row['status']) . '</td><td>' . hg_apa_h(implode(', ', $row['scopes'])) . '</td><td>' . hg_apa_h($row['last_used_at'] ?: 'Nunca') . '</td><td>';
    if ($row['status'] === 'active') {
        echo '<form method="post"><input type="hidden" name="csrf" value="' . hg_apa_h($csrf) . '"><input type="hidden" name="crud_action" value="revoke"><input type="hidden" name="id" value="' . (int)$row['id'] . '"><button class="btn btn-red" type="submit">Revocar</button></form>';
    }
    echo '</td></tr>';
}
echo '</tbody></table>';
admin_panel_close();
