<?php
require_once __DIR__ . '/registry.php';
require_once __DIR__ . '/publication.php';
/**
 * Public read model for editorial revelation layers.
 *
 * Two-level visibility gate: a layer must be published AND each text field or
 * relation must be published on its own. Hidden records must never reach public
 * controllers, templates, exports, API responses, maps, tooltips, search
 * endpoints or JavaScript. The spoiler tables are separate from the legacy
 * public relationship table by design.
 *
 * A missing/unavailable schema fails closed: [] is returned, never a draft.
 */

if (!function_exists('hg_spoilers_public_layers')) {
    function hg_spoilers_public_layers(mysqli $link, string $entityKind, int $entityId): array
    {
        if ($entityId <= 0 || !hg_spoilers_entity_is_public($link, $entityKind, $entityId)) return [];
        try {
            $stmt = $link->prepare(
                "SELECT id, title, content_text
                   FROM fact_spoiler_layers
                  WHERE entity_kind = ? AND entity_id = ? AND is_published = 1
                  ORDER BY id ASC"
            );
            if (!$stmt) return [];
            $stmt->bind_param('si', $entityKind, $entityId);
            if (!$stmt->execute()) { $stmt->close(); return []; }
            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            if (!$rows) return [];
            $ids = array_map(static fn(array $row): int => (int)$row['id'], $rows);
            $layerIdList = implode(',', $ids);
            $fieldStmt = $link->prepare("SELECT t.layer_id, t.field_key, t.field_label, t.content_text, t.sort_order
                                           FROM fact_spoiler_layer_texts t
                                          WHERE t.layer_id IN ($layerIdList)
                                            AND t.is_published = 1
                                          ORDER BY t.layer_id, t.sort_order, t.id");
            if (!$fieldStmt) return [];
            if (!$fieldStmt->execute()) { $fieldStmt->close(); return []; }
            $fieldResult = $fieldStmt->get_result();
            if (!$fieldResult) { $fieldStmt->close(); return []; }
            $fieldsByLayer = [];
            while ($field = $fieldResult->fetch_assoc()) {
                $layerId = (int)$field['layer_id'];
                unset($field['layer_id']);
                $fieldsByLayer[$layerId][] = $field;
            }
            $fieldStmt->close();
            $visibleRows = [];
            foreach ($rows as $row) {
                $fields = $fieldsByLayer[(int)$row['id']] ?? [];
                if (trim((string)$row['content_text']) === '' && !$fields) continue;
                $row['text_fields'] = $fields;
                $visibleRows[] = $row;
            }
            return $visibleRows;
        } catch (Throwable $error) {
            error_log('hg_spoilers_public_layers: spoiler data unavailable');
            return [];
        }
    }
}

if (!function_exists('hg_spoilers_public_character_relations')) {
    function hg_spoilers_public_character_relations(mysqli $link, int $characterId, string $excludedChronicles = ''): array
    {
        if ($characterId <= 0) return [];
        // The existing domain helper normalizes chronicle IDs; do not interpolate request data.
        $condition = function_exists('hg_characters_chronicle_condition')
            ? hg_characters_chronicle_condition('p2', $excludedChronicles)
            : '1=1';
        $scope = $condition === '1=1' ? '' : ' AND ' . $condition;
        $rows = [];
        foreach (['outgoing' => ['source_id', 'target_id'], 'incoming' => ['target_id', 'source_id']] as $direction => $keys) {
            [$match, $other] = $keys;
            // A layer always belongs to the source character of its guarded relations.
            $sql = "SELECT -sr.id AS id, sr.source_id, sr.target_id, sr.relation_type,
                           sr.tag, sr.importance, sr.description, sr.arrows,
                           p2.id AS other_id, p2.name, p2.name AS other_name,
                           p2.alias, p2.alias AS other_alias, p2.image_url, p2.gender,
                           '" . $direction . "' AS direction
                      FROM bridge_spoiler_character_relations sr
                      INNER JOIN fact_spoiler_layers sl ON sl.id = sr.layer_id
                      INNER JOIN fact_characters p2 ON p2.id = sr." . $other . "
                     WHERE sr." . $match . " = ?
                       AND sl.entity_kind = 'character'
                       AND sl.entity_id = sr.source_id
                       AND sl.is_published = 1
                       AND sr.is_published = 1" . $scope;
            try {
                $stmt = $link->prepare($sql);
                if (!$stmt) return [];
                $stmt->bind_param('i', $characterId);
                if (!$stmt->execute()) { $stmt->close(); return []; }
                $result = $stmt->get_result();
                if (!$result) { $stmt->close(); return []; }
                $rows = array_merge($rows, $result->fetch_all(MYSQLI_ASSOC));
                $stmt->close();
            } catch (Throwable $error) {
                error_log('hg_spoilers_public_character_relations: spoiler data unavailable');
                return [];
            }
        }
        return $rows;
    }
}

if (!function_exists('hg_spoilers_public_graph_relations')) {
    function hg_spoilers_public_graph_relations(mysqli $link): array
    {
        try {
            $result = $link->query(
                "SELECT -sr.id AS id, sr.source_id, sr.target_id, sr.relation_type,
                        sr.tag, sr.importance, sr.description, sr.arrows
                   FROM bridge_spoiler_character_relations sr
                   INNER JOIN fact_spoiler_layers sl ON sl.id = sr.layer_id
                  WHERE sl.entity_kind = 'character'
                    AND sl.entity_id = sr.source_id
                    AND sl.is_published = 1
                    AND sr.is_published = 1"
            );
            if (!$result) return [];
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
            return $rows;
        } catch (Throwable $error) {
            error_log('hg_spoilers_public_graph_relations: spoiler data unavailable');
            return [];
        }
    }
}
