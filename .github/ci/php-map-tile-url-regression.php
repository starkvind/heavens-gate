<?php
// The external tile providers define their own formats; do not rewrite them
// during local image optimization. No network calls in CI.
require_once __DIR__ . '/../../app/helpers/maps.php';

function assert_map_tile($condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

$presets = hg_maps_tile_presets();
$carto = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
$osm = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
assert_map_tile($presets['carto-dark']['url'] === $carto, 'CARTO must use PNG including Retina suffix');
assert_map_tile($presets['osm-standard']['url'] === $osm, 'OSM must use the documented HTTPS PNG endpoint');
assert_map_tile(hg_maps_tile_for_map(['default_tile' => 'unknown'])['url'] === $osm, 'Unknown preset must use OSM');
assert_map_tile(hg_maps_tile_for_map(['default_tile' => 'carto-dark'])['url'] === $osm, 'Keyless CARTO must use OSM temporarily');
assert_map_tile(hg_maps_tile_for_map(['default_tile' => 'esri-gray'])['url'] === $presets['esri-gray']['url'], 'Explicit Esri preset changed');
assert_map_tile(hg_maps_tile_for_map(['default_tile' => 'osm-standard'])['url'] === $osm, 'OSM selection changed');
assert_map_tile(strpos($presets['esri-gray']['url'], '/MapServer/tile/{z}/{y}/{x}') !== false, 'Esri endpoint changed');
assert_map_tile(strpos($presets['osm-standard']['attribution'], 'openstreetmap.org/copyright') !== false, 'OSM attribution link missing');

$admin = file_get_contents(__DIR__ . '/../../app/controllers/admin/admin_pois.php');
assert_map_tile(substr_count($admin, $osm) === 3, 'All three Admin map pickers must use the supported OSM endpoint');
assert_map_tile(!preg_match('~(?:cartocdn\\.com|tile\\.openstreetmap\\.org)/[^\'"]+\\.webp~i', $admin), 'Unsupported external WebP tile URL in Admin');
echo "Map tile URL regression passed" . PHP_EOL;
