<?php
// Operational counters only. No individual events, identifiers or tile coordinates.
require_once __DIR__ . '/../api/audit.php';
const HG_MAP_TELEMETRY_DAYS = 120;
const HG_MAP_TELEMETRY_CAP = 1000000000;
const HG_MAP_TELEMETRY_FIELDS = ['opens', 'started', 'loaded', 'failed', 'aborted'];

function hg_map_telemetry_directory(): string
{
    return hg_api_audit_directory() . '/map-tiles';
}

function hg_map_telemetry_validate(array $body): ?array
{
    if (count($body) !== 7
        || !in_array($body['provider'] ?? null, ['osm', 'esri'], true)
        || !in_array($body['surface'] ?? null, ['public', 'admin'], true)) return null;
    $counts = [];
    foreach (HG_MAP_TELEMETRY_FIELDS as $field) {
        $value = $body[$field] ?? null;
        if (!is_string($value) || !preg_match('/^(0|[1-9][0-9]{0,4})$/D', $value) || (int)$value > 10000) return null;
        $counts[$field] = (int)$value;
    }
    if (array_sum($counts) === 0 || $counts['opens'] > 1) return null;
    return ['key' => $body['provider'] . ':' . $body['surface'], 'counts' => $counts];
}

function hg_map_telemetry_ready(string $directory, bool $create = false): bool
{
    if (!hg_api_audit_ready(dirname($directory))) return false;
    if ($create && !is_dir($directory) && !is_link($directory)) @mkdir($directory, 0700);
    return hg_api_audit_ready($directory);
}

function hg_map_telemetry_prune(string $directory, int $now): void
{
    if (!hg_map_telemetry_ready($directory)) return;
    $cutoff = gmdate('Y-m-d', $now - (HG_MAP_TELEMETRY_DAYS - 1) * 86400);
    foreach (glob($directory . '/????-??-??.json') ?: [] as $file) {
        if (!is_link($file) && preg_match('/^\d{4}-\d{2}-\d{2}\.json$/D', basename($file))
            && substr(basename($file), 0, 10) < $cutoff) @unlink($file);
    }
}

function hg_map_telemetry_read_day(string $file): ?array
{
    if (is_link($file)) return null;
    if (!file_exists($file)) return [];
    $raw = @file_get_contents($file, false, null, 0, 8193);
    if (!is_string($raw) || strlen($raw) > 8192) return null;
    $data = json_decode($raw, true);
    if (!is_array($data)) return null;
    foreach ($data as $key => $counts) {
        if (!in_array($key, ['osm:public', 'osm:admin', 'esri:public', 'esri:admin'], true)
            || !is_array($counts) || count($counts) !== count(HG_MAP_TELEMETRY_FIELDS)) return null;
        foreach (HG_MAP_TELEMETRY_FIELDS as $field) {
            if (!isset($counts[$field]) || !is_int($counts[$field]) || $counts[$field] < 0
                || $counts[$field] > HG_MAP_TELEMETRY_CAP) return null;
        }
    }
    return $data;
}

function hg_map_telemetry_record(string $directory, array $body, int $now): bool
{
    $batch = hg_map_telemetry_validate($body);
    if (!$batch || !hg_map_telemetry_ready($directory, true)) return false;
    $lockPath = $directory . '/aggregate.lock';
    $file = $directory . '/' . gmdate('Y-m-d', $now) . '.json';
    $temporary = $directory . '/aggregate.tmp';
    if (is_link($lockPath) || is_link($temporary)) return false;
    $lock = @fopen($lockPath, 'c+b');
    if ($lock === false) return false;
    try {
        if (!flock($lock, LOCK_EX)) return false;
        @chmod($lockPath, 0600);
        hg_map_telemetry_prune($directory, $now);
        $data = hg_map_telemetry_read_day($file);
        if ($data === null) return false;
        $key = $batch['key'];
        foreach ($batch['counts'] as $field => $count) {
            $data[$key][$field] = min(HG_MAP_TELEMETRY_CAP, ($data[$key][$field] ?? 0) + $count);
        }
        $encoded = json_encode($data);
        if (!is_string($encoded)) return false;
        if (@file_put_contents($temporary, $encoded) !== strlen($encoded)) return false;
        if (!@chmod($temporary, 0600)) return false;
        return @rename($temporary, $file);
    } finally {
        if (is_file($temporary) && !is_link($temporary)) @unlink($temporary);
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function hg_map_telemetry_report(string $directory, int $days, int $now): array
{
    $days = max(1, min(HG_MAP_TELEMETRY_DAYS, $days));
    $report = ['ready' => hg_api_audit_ready(dirname($directory)), 'days' => $days, 'rows' => [],
        'daily' => [], 'incomplete' => false];
    if (!$report['ready']) return $report;
    if (!file_exists($directory) && !is_link($directory)) return $report;
    if (!hg_map_telemetry_ready($directory)) { $report['ready'] = false; return $report; }
    for ($offset = 0; $offset < $days; $offset++) {
        $day = gmdate('Y-m-d', $now - $offset * 86400);
        $data = hg_map_telemetry_read_day($directory . '/' . $day . '.json');
        if ($data === null) { $report['incomplete'] = true; continue; }
        if (!$data) continue;
        $report['daily'][$day] = $data;
        foreach ($data as $key => $counts) {
            foreach ($counts as $field => $value) {
                if ($value === HG_MAP_TELEMETRY_CAP) $report['incomplete'] = true;
                $report['rows'][$key][$field] = ($report['rows'][$key][$field] ?? 0) + $value;
            }
        }
    }
    return $report;
}
