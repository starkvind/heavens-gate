<?php
require_once __DIR__ . '/registry.php';

/** Only domains whose every public reader has been moved to filtered views. */
function hg_spoilers_entity_publication_kinds(): array
{
    return ['map_poi', 'item', 'timeline_event', 'document'];
}

/** Absence of an editorial decision preserves legacy public visibility. */
function hg_spoilers_entity_public_predicate(string $kind, string $idSql): string
{
    if (!hg_spoilers_entity_spec($kind) || !preg_match('/^[a-z][a-z0-9_]*\.id$/', $idSql)) {
        throw new InvalidArgumentException('Invalid publication predicate');
    }
    return "NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication ep WHERE ep.entity_kind='" . $kind
        . "' AND ep.entity_id={$idSql} AND ep.is_published=0)";
}

function hg_spoilers_entity_is_public(mysqli $link, string $kind, int $id): bool
{
    if (!hg_spoilers_entity_spec($kind) || $id <= 0) return false;
    try {
        $stmt = $link->prepare('SELECT is_published FROM fact_spoiler_entity_publication
                                  WHERE entity_kind=? AND entity_id=? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('si', $kind, $id);
        if (!$stmt->execute()) { $stmt->close(); return false; }
        $row = $stmt->get_result()?->fetch_assoc();
        $stmt->close();
        return !$row || (int)$row['is_published'] === 1;
    } catch (Throwable $error) {
        error_log('hg_spoilers_entity_is_public: publication data unavailable');
        return false;
    }
}

/** Admin-only mutation; caller must authenticate and validate CSRF. */
function hg_spoilers_entity_set_public(mysqli $link, string $kind, int $id, bool $public): bool
{
    if (!in_array($kind, hg_spoilers_entity_publication_kinds(), true)
        || !hg_spoilers_entity_exists($link, $kind, $id)) return false;
    try {
        $link->begin_transaction();
        $state = $public ? 1 : 0;
        $stmt = $link->prepare('INSERT INTO fact_spoiler_entity_publication (entity_kind,entity_id,is_published)
                                VALUES (?,?,?) ON DUPLICATE KEY UPDATE is_published=VALUES(is_published)');
        if (!$stmt) throw new RuntimeException('Publication unavailable');
        $stmt->bind_param('sii', $kind, $id, $state);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new RuntimeException('Publication write failed');
        $action = $public ? 'publish' : 'hide';
        $stmt = $link->prepare('INSERT INTO fact_spoiler_entity_publication_history
                                (entity_kind,entity_id,action) VALUES (?,?,?)');
        if (!$stmt) throw new RuntimeException('Publication history unavailable');
        $stmt->bind_param('sis', $kind, $id, $action);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new RuntimeException('Publication history write failed');
        $link->commit();
        return true;
    } catch (Throwable $error) {
        $link->rollback();
        error_log('hg_spoilers_entity_set_public: publication write failed');
        return false;
    }
}
