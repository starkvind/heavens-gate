<?php
// Operational aggregates, isolated from API activity and outside webroot.
// A bounded journal of anonymous batches, grouped by server UTC date.
const HG_MAP_TELEMETRY_FIELDS = ['opens', 'started', 'loaded', 'errors', 'aborted'];
const HG_MAP_TELEMETRY_MAX_BYTES = 262144;
const HG_MAP_TELEMETRY_DAYS = 120;

function hg_map_telemetry_directory(): string
{
    return '/var/lib/heavensgate/api-audit/map-telemetry';
}

function hg_map_telemetry_ready(string $directory, bool $create = false): bool
{
    $parent = dirname($directory);
    if (is_link($parent) || !is_dir($parent) || !is_writable($parent) ||
        (fileperms($parent) & 0077) !== 0) return false;
    if ($create && !file_exists($directory)) @mkdir($directory, 0700);
    return !is_link($directory) && is_dir($directory) && is_readable($directory) &&
        is_writable($directory) && (fileperms($directory) & 0077) === 0;
}

function hg_map_telemetry_validate(array $body): ?array
{
    if (count($body) !== 6 || !in_array($body['surface'] ?? null, ['public', 'admin'], true)) return null;
    $row = ['surface' => $body['surface']];
    foreach (HG_MAP_TELEMETRY_FIELDS as $key) {
        $value = $body[$key] ?? null;
        if (!is_string($value) || !preg_match('/^(0|[1-9][0-9]{0,3})$/D', $value) || (int)$value > 1000) return null;
        $row[$key] = (int)$value;
    }
    return array_sum(array_intersect_key($row, array_flip(HG_MAP_TELEMETRY_FIELDS))) > 0 ? $row : null;
}

function hg_map_telemetry_prune(string $directory, int $now): void
{
    $cutoff = gmdate('Y-m-d', $now - (HG_MAP_TELEMETRY_DAYS - 1) * 86400);
    foreach (glob($directory . '/????-??-??.jsonl') ?: [] as $file) {
        $name = basename($file);
        if (!is_link($file) && preg_match('/^\d{4}-\d{2}-\d{2}\.jsonl$/D', $name) &&
            substr($name, 0, 10) < $cutoff) @unlink($file);
    }
}

function hg_map_telemetry_write(string $directory, array $row, int $now): bool
{
    if (!hg_map_telemetry_ready($directory, true)) return false;
    hg_map_telemetry_prune($directory, $now);
    $file = $directory . '/' . gmdate('Y-m-d', $now) . '.jsonl';
    if (is_link($file)) return false;
    $handle = @fopen($file, 'c+b');
    if ($handle === false) return false;
    try {
        if (!flock($handle, LOCK_EX)) return false;
        @chmod($file, 0600);
        // Rebuild a fixed vocabulary, not arbitrary supplied values.
        $safe = hg_map_telemetry_validate(array_map('strval', $row));
        if ($safe === null) return false;
        $line = json_encode($safe) . "\n";
        $size = fstat($handle)['size'] ?? HG_MAP_TELEMETRY_MAX_BYTES;
        if ($size + strlen($line) > HG_MAP_TELEMETRY_MAX_BYTES) return false;
        fseek($handle, 0, SEEK_END);
        return fwrite($handle, $line) === strlen($line);
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function hg_map_telemetry_report(string $directory, int $days, int $now): array
{
    $days = max(1, min(HG_MAP_TELEMETRY_DAYS, $days));
    $zero = array_fill_keys(HG_MAP_TELEMETRY_FIELDS, 0);
    $report = ['ready' => hg_map_telemetry_ready($directory), 'days' => $days, 'daily' => [],
        'total' => $zero, 'public' => $zero, 'admin' => $zero, 'capped_days' => 0];
    if (!$report['ready']) return $report;
    hg_map_telemetry_prune($directory, $now);
    for ($i = 0; $i < $days; $i++) {
        $day = gmdate('Y-m-d', $now - $i * 86400);
        $file = $directory . '/' . $day . '.jsonl';
        if (is_link($file) || !is_file($file)) continue;
        $handle = @fopen($file, 'rb');
        if ($handle === false) continue;
        $daily = $zero;
        try {
            if (!flock($handle, LOCK_SH)) continue;
            $report['capped_days'] += (fstat($handle)['size'] ?? 0) >= HG_MAP_TELEMETRY_MAX_BYTES - 128 ? 1 : 0;
            while (($line = fgets($handle, 256)) !== false) {
                $data = json_decode($line, true);
                if (!is_array($data)) continue;
                $row = hg_map_telemetry_validate(array_map(static fn($v) => is_scalar($v) ? (string)$v : '', $data));
                if ($row === null) continue;
                foreach (HG_MAP_TELEMETRY_FIELDS as $key) {
                    $daily[$key] += $row[$key];
                    $report['total'][$key] += $row[$key];
                    $report[$row['surface']][$key] += $row[$key];
                }
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
        $report['daily'][$day] = $daily;
    }
    return $report;
}
