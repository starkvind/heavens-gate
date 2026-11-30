<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/helpers/maps.php';
$presets = hg_maps_tile_presets();
foreach ([[], ['default_tile'=>''], ['default_tile'=>'carto-dark'], ['default_tile'=>'unknown'], ['default_tile'=>'osm-standard']] as $map) {
    if (hg_maps_tile_for_map($map) !== $presets['osm-standard']) throw new RuntimeException('OSM fallback failed');
}
if (hg_maps_tile_for_map(['default_tile'=>'esri-gray']) !== $presets['esri-gray']) throw new RuntimeException('Explicit provider changed');
if (isset($presets['carto-dark'])) throw new RuntimeException('Unavailable provider still offered');
if ($presets['osm-standard']['url'] !== 'https://tile.openstreetmap.org/{z}/{x}/{y}.png') throw new RuntimeException('Noncanonical tile URL');
if (strpos($presets['osm-standard']['attribution'], 'https://www.openstreetmap.org/copyright') === false) throw new RuntimeException('Missing attribution link');
echo "Map presets: legacy/default OSM, explicit Esri, attribution OK\n";
