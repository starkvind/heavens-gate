<?php
require_once __DIR__ . '/../../app/domains/maps/telemetry.php';
function mt_assert($ok, $label) { if (!$ok) throw new RuntimeException($label); }
$parent = sys_get_temp_dir() . '/hg-map-test-' . bin2hex(random_bytes(6));
mkdir($parent, 0700);
$dir = $parent . '/maps';
$now = strtotime('2026-12-11T12:00:00Z');
try {
    $data = ['surface'=>'public','opens'=>'1','started'=>'20','loaded'=>'18','errors'=>'1','aborted'=>'1'];
    $row = hg_map_telemetry_validate($data);
    mt_assert($row !== null, 'valid batch');
    mt_assert(hg_map_telemetry_validate($data + ['ip'=>'bad']) === null, 'reject extra fields');
    mt_assert(hg_map_telemetry_validate(array_replace($data,['started'=>'1001'])) === null, 'limit');
    mt_assert(hg_map_telemetry_validate(array_replace($data,['surface'=>'other'])) === null, 'surface allowlist');
    mt_assert(hg_map_telemetry_write($dir, $row, $now), 'write');
    mt_assert(hg_map_telemetry_write($dir, array_replace($row,['surface'=>'admin']), $now), 'admin write');
    mt_assert(hg_map_telemetry_write($dir, $row, $now - 119*86400), 'historical write');
    mt_assert(hg_map_telemetry_write($dir, $row, $now - 120*86400), 'expired write fixture');
    $r = hg_map_telemetry_report($dir, 90, $now);
    mt_assert($r['total']['started'] === 40 && $r['public']['started'] === 20 && $r['admin']['started'] === 20, 'aggregate');
    mt_assert(count($r['daily']) === 1 && !file_exists($dir.'/'.gmdate('Y-m-d',$now-120*86400).'.jsonl'), 'window/retention');
    mt_assert((fileperms($dir.'/2026-12-11.jsonl') & 0777) === 0600, 'private file');
    mt_assert(hg_map_telemetry_report($dir, 120, $now)['total']['started'] === 60, '120 day retention');
    file_put_contents($dir.'/2026-12-11.jsonl', str_repeat('x',HG_MAP_TELEMETRY_MAX_BYTES));
    mt_assert(!hg_map_telemetry_write($dir,$row,$now),'daily cap');
    echo "Map telemetry regression passed\n";
} finally {
    foreach (glob($dir.'/*') ?: [] as $f) unlink($f);
    if (is_dir($dir)) rmdir($dir);
    rmdir($parent);
}
