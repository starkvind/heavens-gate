<?php
$root = dirname(__DIR__, 2);
$files = [
    'app/helpers/player_api_auth.php',
    'app/domains/player_access/queries.php',
    'app/domains/player_access/admin.php',
    'app/controllers/api/player_me.php',
    'app/controllers/admin/admin_player_access.php',
];
foreach ($files as $file) {
    $source = file_get_contents($root . '/' . $file);
    if (!is_string($source)) die("missing $file\n");
    if (strpos($source, '$_GET') !== false && strpos($file, 'player_me.php') !== false) die("player API reads query input\n");
}
$auth = file_get_contents($root . '/app/helpers/player_api_auth.php');
$required = [
    'password_verify(', 'random_bytes' /* create path is separately guarded */,
    'HTTP_AUTHORIZATION' /* controller */,
];
foreach (['password_verify(', 'hg_table_has_column(', 'status = \'active\'', 'expires_at'] as $needle) {
    if (strpos($auth, $needle) === false) die("missing auth guard $needle\n");
}
$controller = file_get_contents($root . '/app/controllers/api/player_me.php');
foreach (['method_not_allowed', 'unauthorized', 'service_unavailable', 'player-credential', 'player_id'] as $needle) {
    if (strpos($controller, $needle) === false) die("missing controller guard $needle\n");
}
$admin = file_get_contents($root . '/app/controllers/admin/admin_player_access.php');
foreach (['csrf_admin_player_access', 'crud_action', 'player:me', 'Revocar'] as $needle) {
    if (strpos($admin, $needle) === false) die("missing admin guard $needle\n");
}
echo "Player API regression: PASS\n";
