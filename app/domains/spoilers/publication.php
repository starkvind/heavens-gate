<?php
require_once __DIR__ . '/registry.php';

/** Only domains whose every public reader has been moved to filtered views. */
function hg_spoilers_entity_publication_kinds(): array
{
    return ['map_poi', 'item', 'timeline_event', 'document', 'character', 'group', 'organization', 'chapter', 'season', 'chronicle', 'character_relation'];
}

function hg_spoilers_entity_is_public(mysqli $link, string $kind, int $id): bool
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec || $id <= 0) return false;
    try {
        $table = hg_spoilers_public_table($spec[0]);
        // Filtered chapter views include the season gate. Other layer domains
        // still require an existing owner and a working publication schema.
        $stmt = $link->prepare("SELECT t.id FROM `{$table}` t WHERE t.id=?
            AND NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p
                            WHERE p.entity_kind=? AND p.entity_id=t.id AND p.is_published=0) LIMIT 1");
        if (!$stmt) return false;
        $stmt->bind_param('is', $id, $kind);
        if (!$stmt->execute()) { $stmt->close(); return false; }
        $result = $stmt->get_result();
        $found = $result && (bool)$result->fetch_assoc();
        if ($result) $result->free();
        $stmt->close();
        return $found;
    } catch (Throwable $error) {
        error_log('hg_spoilers_entity_is_public: publication data unavailable');
        return false;
    }
}

/** Admin-only mutation; caller loads entity_admin, authenticates and validates CSRF. */
function hg_spoilers_entity_set_public(mysqli $link, string $kind, int $id, bool $public, string $actor = 'admin'): bool
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec || $id <= 0 || !in_array($kind, hg_spoilers_entity_publication_kinds(), true)) return false;
    try {
        if (!$link->begin_transaction()) return false;
        // Serialize decisions and deletion on the authoritative entity row.
        $stmt = $link->prepare("SELECT id FROM `{$spec[0]}` WHERE id=? FOR UPDATE");
        if (!$stmt) throw new RuntimeException('Publication owner unavailable');
        $stmt->bind_param('i', $id);
        $found = $stmt->execute() && (bool)$stmt->get_result()?->fetch_assoc();
        $stmt->close();
        if (!$found) throw new RuntimeException('Publication owner unavailable');
        $state = $public ? 1 : 0;
        $stmt = $link->prepare('INSERT INTO fact_spoiler_entity_publication (entity_kind,entity_id,is_published)
                                VALUES (?,?,?) ON DUPLICATE KEY UPDATE is_published=VALUES(is_published)');
        if (!$stmt) throw new RuntimeException('Publication unavailable');
        $stmt->bind_param('sii', $kind, $id, $state);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new RuntimeException('Publication write failed');
        $action = $public ? 'publish' : 'hide';
        $actor = mb_substr(trim($actor) ?: 'admin', 0, 190, 'UTF-8');
        $stmt = $link->prepare('INSERT INTO fact_spoiler_entity_publication_history
                                (entity_kind,entity_id,action,actor) VALUES (?,?,?,?)');
        if (!$stmt) throw new RuntimeException('Publication history unavailable');
        $stmt->bind_param('siss', $kind, $id, $action, $actor);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new RuntimeException('Publication history write failed');
        hg_spoilers_entity_touch_dependencies($link, $kind, $id);
        if (!$link->commit()) throw new RuntimeException('Publication commit failed');
        return true;
    } catch (Throwable $error) {
        try { $link->rollback(); } catch (Throwable $rollbackError) { /* preserve original failure */ }
        error_log('hg_spoilers_entity_set_public: publication write failed');
        return false;
    }
}
