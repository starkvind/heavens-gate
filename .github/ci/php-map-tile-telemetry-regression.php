<?php
require_once __DIR__ . '/../../app/domains/maps/telemetry.php';
function check_map_telemetry(bool $ok, string $reason): void {
    if (!$ok) { fwrite(STDERR, $reason . PHP_EOL); exit(1); }
}
$parent = sys_get_temp_dir() . '/hg-map-test-' . bin2hex(random_bytes(8));
mkdir($parent, 0700);
$directory = $parent . '/map-tiles';
$now = strtotime('2026-12-11 UTC');
$body = ['provider'=>'osm','surface'=>'public','opens'=>'1','started'=>'24','loaded'=>'22','failed'=>'1','aborted'=>'1'];
try {
    check_map_telemetry(hg_map_telemetry_validate($body) !== null, 'valid batch rejected');
    check_map_telemetry(hg_map_telemetry_validate($body + ['coordinate'=>'private']) === null, 'extra field accepted');
    check_map_telemetry(hg_map_telemetry_validate(array_replace($body,['started'=>'10001'])) === null, 'large batch accepted');
    check_map_telemetry(hg_map_telemetry_validate(array_replace($body,['provider'=>'arbitrary'])) === null, 'arbitrary provider accepted');
    check_map_telemetry(hg_map_telemetry_record($directory, $body, $now), 'first batch failed');
    check_map_telemetry(hg_map_telemetry_record($directory, array_replace($body,['opens'=>'0']), $now), 'second batch failed');
    check_map_telemetry(hg_map_telemetry_record($directory, array_replace($body,['surface'=>'admin']), $now), 'admin batch failed');
    $r = hg_map_telemetry_report($directory,90,$now);
    check_map_telemetry($r['rows']['osm:public']['started'] === 48 && $r['rows']['osm:public']['opens'] === 1, 'counts wrong');
    check_map_telemetry($r['rows']['osm:admin']['failed'] === 1, 'admin count wrong');
    check_map_telemetry((fileperms($directory . '/2026-12-11.json') & 0777) === 0600, 'not private');
    check_map_telemetry(hg_map_telemetry_record($directory,$body,$now-120*86400), 'old write failed');
    hg_map_telemetry_prune($directory,$now);
    check_map_telemetry(count(glob($directory.'/*.json')) === 1, 'retention failed');
    echo "Map tile telemetry regression passed\n";
} finally {
    foreach (glob($directory.'/*') ?: [] as $file) unlink($file);
    if (is_dir($directory)) rmdir($directory);
    rmdir($parent);
}
