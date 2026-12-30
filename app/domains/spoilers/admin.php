<?php
/**
 * Admin-only editorial source for spoiler layers.
 * Never include this file from public pages or APIs.
 */

require_once __DIR__ . '/../../helpers/content_updates.php';
require_once __DIR__ . '/../../helpers/schema_introspection.php';

if (!function_exists('hg_spoilers_admin_actor')) {
    function hg_spoilers_admin_actor(): string
    {
        foreach (['admin_username', 'admin_user', 'username', 'user', 'email'] as $key) {
            $value = $_SESSION[$key] ?? '';
            if (is_scalar($value) && trim((string)$value) !== '') {
                return substr(trim((string)$value), 0, 190);
            }
        }
        return 'admin';
    }
}

if (!function_exists('hg_spoilers_admin_record_event')) {
    function hg_spoilers_admin_record_event(
        mysqli $link,
        int $layerId,
        string $event,
        ?string $subjectType = null,
        ?int $subjectId = null
    ): bool {
        $allowedEvents = ['publish', 'unpublish', 'edit_unpublish'];
        if ($layerId <= 0 || !in_array($event, $allowedEvents, true)) return false;
        if (!in_array($subjectType, [null, 'layer', 'field', 'relation'], true)) return false;
        if ($subjectType !== null && ($subjectId === null || $subjectId <= 0)) return false;
        $subjectTypeValue = $subjectType ?? '';
        $subjectIdValue = $subjectId ?? 0;
        try {
            $stmt = $link->prepare(
                'INSERT INTO fact_spoiler_layer_publication_history
                    (layer_id, subject_type, subject_id, event, actor, created_at)
                 VALUES (?, NULLIF(?, \'\'), NULLIF(?, 0), ?, ?, CURRENT_TIMESTAMP)'
            );
            if (!$stmt) return false;
            $actor = hg_spoilers_admin_actor();
            $stmt->bind_param('isiss', $layerId, $subjectTypeValue, $subjectIdValue, $event, $actor);
            $ok = $stmt->execute();
            $stmt->close();
            return (bool)$ok;
        } catch (Throwable $error) {
            error_log('hg_spoilers_admin_record_event: ' . get_class($error) . ': ' . $error->getMessage());
            return false;
        }
    }
}

if (!function_exists('hg_spoilers_admin_affected_character_ids')) {
    function hg_spoilers_admin_affected_character_ids(mysqli $link, int $layerId, int $ownerId = 0): array
    {
        $ids = $ownerId > 0 ? [$ownerId] : [];
        if ($layerId <= 0) return $ids;
        $stmt = $link->prepare('SELECT source_id, target_id FROM bridge_spoiler_character_relations WHERE layer_id = ?');
        if (!$stmt) return array_values(array_unique(array_map('intval', $ids)));
        $stmt->bind_param('i', $layerId);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result) while ($row = $result->fetch_assoc()) {
                $ids[] = (int)($row['source_id'] ?? 0);
                $ids[] = (int)($row['target_id'] ?? 0);
            }
        }
        $stmt->close();
        return array_values(array_filter(array_unique(array_map('intval', $ids)), static fn(int $id): bool => $id > 0));
    }
}

if (!function_exists('hg_spoilers_admin_touch_affected')) {
    function hg_spoilers_admin_touch_affected(mysqli $link, array $characterIds): void
    {
        hg_content_touch_many($link, 'character', $characterIds);
    }
}

if (!function_exists('hg_spoilers_admin_rollback')) {
    function hg_spoilers_admin_rollback(mysqli $link): void
    {
        try {
            @$link->rollback();
        } catch (Throwable $error) {
            // The original database error is the useful result for the caller.
        }
    }
}

if (!function_exists('hg_spoilers_admin_transaction')) {
    /**
     * Run one editorial mutation atomically. Cache invalidation is deliberately
     * performed only after the commit has returned successfully.
     */
    function hg_spoilers_admin_transaction(mysqli $link, callable $work): array
    {
        try {
            if (!$link->begin_transaction()) {
                return ['ok' => false, 'message' => 'No se pudo iniciar la transacciÃ³n.'];
            }
        } catch (Throwable $error) {
            return ['ok' => false, 'message' => 'No se pudo iniciar la transacciÃ³n.'];
        }

        try {
            $result = $work();
            if (!is_array($result) || empty($result['ok'])) {
                hg_spoilers_admin_rollback($link);
                return is_array($result) ? $result : ['ok' => false, 'message' => 'OperaciÃ³n invÃ¡lida.'];
            }

            try {
                $committed = $link->commit();
            } catch (Throwable $error) {
                error_log('hg_spoilers_admin_transaction commit: ' . get_class($error) . ': ' . $error->getMessage());
                $committed = false;
            }
            if (!$committed) {
                hg_spoilers_admin_rollback($link);
                return ['ok' => false, 'message' => 'No se pudo confirmar la transacción.'];
            }
        } catch (Throwable $error) {
            hg_spoilers_admin_rollback($link);
            error_log('hg_spoilers_admin_transaction: ' . get_class($error) . ': ' . $error->getMessage());
            return ['ok' => false, 'message' => 'No se pudo completar la operación.'];
        }

        if (!empty($result['affected_character_ids']) && is_array($result['affected_character_ids'])) {
            hg_spoilers_admin_touch_affected($link, $result['affected_character_ids']);
        }
        return $result;
    }
}

if (!function_exists('hg_spoilers_admin_schema_ready')) {
    function hg_spoilers_admin_schema_ready(mysqli $link): bool
    {
        try {
            $a = @$link->query('SELECT id, entity_kind, entity_id, title, content_text, is_published, published_at FROM fact_spoiler_layers LIMIT 0');
            $b = @$link->query('SELECT id, layer_id, source_id, target_id, relation_type, tag, importance, description, arrows, is_published, published_at FROM bridge_spoiler_character_relations LIMIT 0');
            $h = @$link->query('SELECT id, layer_id, subject_type, subject_id, event, actor, created_at FROM fact_spoiler_layer_publication_history LIMIT 0');
            $t = @$link->query('SELECT id, layer_id, field_key, field_label, content_text, sort_order, is_published, published_at, created_at, updated_at FROM fact_spoiler_layer_texts LIMIT 0');
            $p = @$link->query('SELECT entity_kind, entity_id, is_published FROM fact_spoiler_entity_publication LIMIT 0');
            $ph = @$link->query('SELECT entity_kind, entity_id, action, actor FROM fact_spoiler_entity_publication_history LIMIT 0');
            if ($p) $p->free();
            if ($ph) $ph->free();
            if ($a) $a->free();
            if ($b) $b->free();
            if ($h) $h->free();
            if ($t) $t->free();
            return (bool)($a && $b && $h && $t && $p && $ph);
        } catch (Throwable $error) {
            return false;
        }
    }
}

if (!function_exists('hg_spoilers_admin_list_text_fields')) {
    function hg_spoilers_admin_list_text_fields(mysqli $link, int $layerId): array
    {
        if ($layerId <= 0) return [];
        $stmt = $link->prepare('SELECT id, field_key, field_label, content_text, sort_order, is_published, published_at
                                  FROM fact_spoiler_layer_texts
                                 WHERE layer_id = ? ORDER BY sort_order, id');
        if (!$stmt) return [];
        $stmt->bind_param('i', $layerId);
        if (!$stmt->execute()) { $stmt->close(); return []; }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('hg_spoilers_admin_normalize_text_fields')) {
    function hg_spoilers_admin_normalize_text_fields(?array $fields): ?array
    {
        if ($fields === null) return null;
        $normalized = [];
        foreach ($fields as $field) {
            if (!is_array($field)) continue;
            $key = strtolower(trim((string)($field['field_key'] ?? '')));
            $label = trim((string)($field['field_label'] ?? ''));
            $content = trim((string)($field['content_text'] ?? ''));
            if (!preg_match('/^[a-z0-9_]{1,64}$/', $key) || $label === '' || strlen($label) > 190) {
                return null;
            }
            if (isset($normalized[$key])) return null;
            $normalized[$key] = [
                'field_key' => $key,
                'field_label' => $label,
                'content_text' => $content,
                'sort_order' => max(0, min(2147483647, (int)($field['sort_order'] ?? count($normalized)))),
            ];
        }
        return array_values($normalized);
    }
}

if (!function_exists('hg_spoilers_admin_replace_text_fields')) {
    function hg_spoilers_admin_replace_text_fields(mysqli $link, int $layerId, array $fields): bool
    {
        $delete = $link->prepare('DELETE FROM fact_spoiler_layer_texts WHERE layer_id = ?');
        if (!$delete) return false;
        $delete->bind_param('i', $layerId);
        $ok = $delete->execute();
        $delete->close();
        if (!$ok) return false;
        $insert = $link->prepare('INSERT INTO fact_spoiler_layer_texts
            (layer_id, field_key, field_label, content_text, sort_order, is_published, published_at)
            VALUES (?, ?, ?, ?, ?, 0, NULL)');
        if (!$insert) return false;
        foreach ($fields as $field) {
            $key = $field['field_key']; $label = $field['field_label'];
            $content = $field['content_text']; $order = $field['sort_order'];
            $insert->bind_param('isssi', $layerId, $key, $label, $content, $order);
            if (!$insert->execute()) { $insert->close(); return false; }
        }
        $insert->close();
        return true;
    }
}

if (!function_exists('hg_spoilers_admin_characters')) {
    function hg_spoilers_admin_characters(mysqli $link): array
    {
        $hasAlias = hg_table_has_column($link, 'fact_characters', 'alias');
        $kindColumn = hg_table_has_column($link, 'fact_characters', 'kind')
            ? 'kind'
            : (hg_table_has_column($link, 'fact_characters', 'character_kind') ? 'character_kind' : '');
        $hasRealityColumn = hg_table_has_column($link, 'fact_characters', 'reality_id');
        $hasRealitiesTable = $hasRealityColumn && hg_table_exists($link, 'dim_realities');
        $hasChronicleColumn = hg_table_has_column($link, 'fact_characters', 'chronicle_id');
        $hasChroniclesTable = $hasChronicleColumn && hg_table_exists($link, 'dim_chronicles');

        $select = ['c.id', 'c.name'];
        $select[] = $hasAlias ? "COALESCE(c.alias, '') AS alias" : "'' AS alias";
        $select[] = $kindColumn !== '' ? "COALESCE(c.`{$kindColumn}`, '') AS character_kind" : "'' AS character_kind";
        $joins = '';
        if ($hasRealityColumn) {
            $select[] = 'COALESCE(c.reality_id, 0) AS reality_id';
            if ($hasRealitiesTable) {
                $select[] = "COALESCE(dr.name, '') AS reality_name";
                $joins .= ' LEFT JOIN dim_realities dr ON dr.id = c.reality_id';
            } else {
                $select[] = "'' AS reality_name";
            }
        } else {
            $select[] = '0 AS reality_id';
            $select[] = "'' AS reality_name";
        }
        if ($hasChronicleColumn) {
            $select[] = 'COALESCE(c.chronicle_id, 0) AS chronicle_id';
            if ($hasChroniclesTable) {
                $select[] = "COALESCE(dc.name, '') AS chronicle_name";
                $joins .= ' LEFT JOIN dim_chronicles dc ON dc.id = c.chronicle_id';
            } else {
                $select[] = "'' AS chronicle_name";
            }
        } else {
            $select[] = '0 AS chronicle_id';
            $select[] = "'' AS chronicle_name";
        }

        $sql = 'SELECT ' . implode(', ', $select) . ' FROM fact_characters c' . $joins . ' ORDER BY c.name ASC, c.id ASC';
        $result = $link->query($sql);
        if (!$result) return [];
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        return $rows;
    }
}

if (!function_exists('hg_spoilers_admin_character_short_label')) {
    function hg_spoilers_admin_character_short_label(array $character): string
    {
        $id = (int)($character['id'] ?? 0);
        $name = trim((string)($character['name'] ?? ''));
        $alias = trim((string)($character['alias'] ?? ''));
        $label = $name !== '' ? $name : ('#' . $id);
        $sameAlias = $alias !== '' && (
            function_exists('mb_strtolower')
                ? mb_strtolower($alias, 'UTF-8') === mb_strtolower($name, 'UTF-8')
                : strcasecmp($alias, $name) === 0
        );
        if ($alias !== '' && !$sameAlias) $label .= ' (' . $alias . ')';
        return $label . ' (#' . $id . ')';
    }
}

if (!function_exists('hg_spoilers_admin_character_meta_label')) {
    function hg_spoilers_admin_character_meta_label(array $character): string
    {
        $parts = [];
        $kind = strtolower(trim((string)($character['character_kind'] ?? '')));
        if ($kind === 'pj') $parts[] = 'PJ';
        elseif ($kind === 'pnj') $parts[] = 'PNJ';
        elseif ($kind === 'mon' || $kind === 'monster') $parts[] = 'Monstruo';
        $reality = trim((string)($character['reality_name'] ?? ''));
        if ($reality !== '') $parts[] = 'Realidad: ' . $reality;
        $chronicle = trim((string)($character['chronicle_name'] ?? ''));
        if ($chronicle !== '') $parts[] = 'Crónica: ' . $chronicle;
        return implode(' · ', $parts);
    }
}

if (!function_exists('hg_spoilers_admin_character_label')) {
    function hg_spoilers_admin_character_label(array $character): string
    {
        $label = hg_spoilers_admin_character_short_label($character);
        $meta = hg_spoilers_admin_character_meta_label($character);
        return $meta !== '' ? ($label . ' · ' . $meta) : $label;
    }
}

if (!function_exists('hg_spoilers_admin_list')) {
    function hg_spoilers_admin_list(mysqli $link, int $characterId = 0): array
    {
        $sql = "SELECT l.id, l.entity_id, l.title, l.is_published, l.published_at,
                       c.name AS character_name
                  FROM fact_spoiler_layers l
                  INNER JOIN fact_characters c ON c.id = l.entity_id
                 WHERE l.entity_kind = 'character'";
        if ($characterId > 0) $sql .= ' AND l.entity_id = ?';
        $sql .= ' ORDER BY l.entity_id, l.id DESC';
        $stmt = $link->prepare($sql);
        if (!$stmt) return [];
        if ($characterId > 0) $stmt->bind_param('i', $characterId);
        if (!$stmt->execute()) { $stmt->close(); return []; }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('hg_spoilers_admin_get')) {
    function hg_spoilers_admin_get(mysqli $link, int $id, bool $forUpdate = false): ?array
    {
        if ($id <= 0) return null;
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        $stmt = $link->prepare("SELECT id, entity_kind, entity_id, title, content_text, is_published, published_at
                                  FROM fact_spoiler_layers WHERE id = ? AND entity_kind = 'character' LIMIT 1{$lock}");
        if (!$stmt) return null;
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) { $stmt->close(); return null; }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }
}

if (!function_exists('hg_spoilers_admin_list_relations')) {
    function hg_spoilers_admin_list_relations(mysqli $link, int $layerId): array
    {
        if ($layerId <= 0) return [];
        $stmt = $link->prepare(
            'SELECT r.id, r.target_id, c.name AS target_name, r.relation_type, r.tag, r.importance, r.description, r.arrows,
                    r.is_published, r.published_at
               FROM bridge_spoiler_character_relations r
               INNER JOIN fact_characters c ON c.id = r.target_id
              WHERE r.layer_id = ? ORDER BY r.id'
        );
        if (!$stmt) return [];
        $stmt->bind_param('i', $layerId);
        if (!$stmt->execute()) { $stmt->close(); return []; }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('hg_spoilers_admin_history')) {
    function hg_spoilers_admin_history(mysqli $link, int $layerId, int $limit = 20): array
    {
        if ($layerId <= 0) return [];
        $limit = max(1, min(100, $limit));
        $stmt = $link->prepare(
            'SELECT event, subject_type, subject_id, actor, created_at FROM fact_spoiler_layer_publication_history
              WHERE layer_id = ? ORDER BY id DESC LIMIT ' . $limit
        );
        if (!$stmt) return [];
        $stmt->bind_param('i', $layerId);
        if (!$stmt->execute()) { $stmt->close(); return []; }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('hg_spoilers_admin_character_exists')) {
    function hg_spoilers_admin_character_exists(mysqli $link, int $id): bool
    {
        if ($id <= 0) return false;
        $stmt = $link->prepare('SELECT id FROM fact_characters WHERE id = ? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $result = $ok ? $stmt->get_result() : null;
        $found = $result && $result->num_rows > 0;
        $stmt->close();
        return (bool)$found;
    }
}

/* Atomic editorial mutations. These definitions precede the legacy guards below
 * so existing deployments can include this file safely during an upgrade. */
if (!function_exists('hg_spoilers_admin_save_layer_atomic')) {
    function hg_spoilers_admin_save_layer_atomic(mysqli $link, int $id, int $characterId, string $title, string $content, ?array $textFields = null): array
    {
        $title = trim($title);
        $content = trim($content);
        if ($title === '' || (function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title)) > 190) {
            return ['ok' => false, 'message' => 'Indica un tÃ­tulo de hasta 190 caracteres.'];
        }
        $textFields = hg_spoilers_admin_normalize_text_fields($textFields);
        if ($textFields === null) return ['ok' => false, 'message' => 'Los campos de texto no son válidos.'];
        $result = hg_spoilers_admin_transaction($link, function () use ($link, $id, $characterId, $title, $content, $textFields): array {
            $layerId = $id;
            $ownerId = $characterId;
            $wasPublished = false;
            if ($layerId > 0) {
                $layer = hg_spoilers_admin_get($link, $layerId, true);
                if (!$layer) return ['ok' => false, 'message' => 'La capa no existe.'];
                $ownerId = (int)$layer['entity_id'];
                $wasPublished = !empty($layer['is_published']);
                $stmt = $link->prepare("UPDATE fact_spoiler_layers
                                          SET title = ?, content_text = ?, is_published = 0,
                                              published_at = NULL, updated_at = CURRENT_TIMESTAMP
                                        WHERE id = ? AND entity_kind = 'character'");
                if (!$stmt) return ['ok' => false, 'message' => 'No se pudo actualizar la capa.'];
                $stmt->bind_param('ssi', $title, $content, $layerId);
            } else {
                if (!hg_spoilers_admin_character_exists($link, $ownerId)) {
                    return ['ok' => false, 'message' => 'Selecciona un personaje existente.'];
                }
                $stmt = $link->prepare("INSERT INTO fact_spoiler_layers
                                        (entity_kind, entity_id, title, content_text, is_published)
                                       VALUES ('character', ?, ?, ?, 0)");
                if (!$stmt) return ['ok' => false, 'message' => 'No se pudo crear la capa.'];
                $stmt->bind_param('iss', $ownerId, $title, $content);
            }
            $ok = $stmt->execute();
            if ($ok && $layerId <= 0) $layerId = (int)$link->insert_id;
            $stmt->close();
            if (!$ok) return ['ok' => false, 'message' => 'Error guardando la capa.'];
            if ($textFields !== null && !hg_spoilers_admin_replace_text_fields($link, $layerId, $textFields)) {
                return ['ok' => false, 'message' => 'No se pudieron guardar los campos de texto.'];
            }
            if ($wasPublished && !hg_spoilers_admin_record_event($link, $layerId, 'edit_unpublish', 'layer', $layerId)) {
                return ['ok' => false, 'message' => 'No se pudo registrar la retirada de la capa.'];
            }
            return [
                'ok' => true,
                'id' => $layerId,
                'character_id' => $ownerId,
                'affected_character_ids' => hg_spoilers_admin_affected_character_ids($link, $layerId, $ownerId),
                'message' => $wasPublished
                    ? 'Capa guardada y retirada: los campos nuevos quedan ocultos y exigen publicación explícita.'
                    : 'Capa guardada como oculta; los campos nuevos nacen ocultos.',
            ];
        });
        if (!empty($result['ok'])) return $result;
        $result['id'] = $id;
        $result['character_id'] = $characterId;
        return $result;
    }
}

if (!function_exists('hg_spoilers_admin_publish_atomic')) {
    function hg_spoilers_admin_publish_atomic(mysqli $link, int $id, bool $publish): array
    {
        $state = $publish ? 1 : 0;
        return hg_spoilers_admin_transaction($link, function () use ($link, $id, $publish, $state): array {
            $layer = hg_spoilers_admin_get($link, $id, true);
            if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
            $relations = hg_spoilers_admin_list_relations($link, $id);
            $textFields = hg_spoilers_admin_list_text_fields($link, $id);
            $hasPublishedContent = trim((string)$layer['content_text']) !== '';
            if (!$hasPublishedContent) {
                foreach ($textFields as $textField) {
                    if (!empty($textField['is_published']) && trim((string)($textField['content_text'] ?? '')) !== '') {
                        $hasPublishedContent = true;
                        break;
                    }
                }
            }
            if (!$hasPublishedContent) {
                foreach ($relations as $relation) {
                    if (!empty($relation['is_published'])) { $hasPublishedContent = true; break; }
                }
            }
            if ($publish && !$hasPublishedContent) {
                return ['ok' => false, 'message' => 'No puedes publicar una capa sin contenido publicado: publica antes su texto principal, un campo o una relación.'];
            }
            $affected = hg_spoilers_admin_affected_character_ids($link, $id, (int)$layer['entity_id']);
            if ((int)$layer['is_published'] === $state) {
                return ['ok' => true, 'character_id' => (int)$layer['entity_id'], 'affected_character_ids' => $affected];
            }
            $stmt = $link->prepare("UPDATE fact_spoiler_layers
                                      SET is_published = ?,
                                          published_at = IF(? = 1, CURRENT_TIMESTAMP, NULL),
                                          updated_at = CURRENT_TIMESTAMP
                                    WHERE id = ? AND entity_kind = 'character'");
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo cambiar la publicaciÃ³n.'];
            $stmt->bind_param('iii', $state, $state, $id);
            $ok = $stmt->execute();
            $stmt->close();
            if (!$ok || !hg_spoilers_admin_record_event($link, $id, $publish ? 'publish' : 'unpublish', 'layer', $id)) {
                return ['ok' => false, 'message' => 'No se pudo actualizar el estado.'];
            }
            return ['ok' => true, 'character_id' => (int)$layer['entity_id'],
                    'affected_character_ids' => $affected,
                    'message' => $publish ? 'Capa publicada para todos los lectores.' : 'Capa retirada de la vista pÃºblica.'];
        });
    }
}

if (!function_exists('hg_spoilers_admin_delete_layer_atomic')) {
    function hg_spoilers_admin_delete_layer_atomic(mysqli $link, int $id): array
    {
        return hg_spoilers_admin_transaction($link, function () use ($link, $id): array {
            $layer = hg_spoilers_admin_get($link, $id, true);
            if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
            $ownerId = (int)$layer['entity_id'];
            $affected = hg_spoilers_admin_affected_character_ids($link, $id, $ownerId);
            foreach ([
                'DELETE FROM fact_spoiler_layer_texts WHERE layer_id = ?',
                'DELETE FROM bridge_spoiler_character_relations WHERE layer_id = ?',
                'DELETE FROM fact_spoiler_layer_publication_history WHERE layer_id = ?',
                'DELETE FROM fact_spoiler_layers WHERE id = ? AND entity_kind = \'character\'',
            ] as $sql) {
                $stmt = $link->prepare($sql);
                if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar el borrado de la capa.'];
                $stmt->bind_param('i', $id);
                $ok = $stmt->execute();
                $affectedRows = $stmt->affected_rows;
                $stmt->close();
                if (!$ok || ($sql === 'DELETE FROM fact_spoiler_layers WHERE id = ? AND entity_kind = \'character\'' && $affectedRows !== 1)) {
                    return ['ok' => false, 'message' => 'No se pudo borrar la capa completa.'];
                }
            }
            return ['ok' => true, 'character_id' => $ownerId, 'affected_character_ids' => $affected,
                'message' => 'Capa, relaciones, campos e historial eliminados.'];
        });
    }
}

if (!function_exists('hg_spoilers_admin_add_relation_atomic')) {
    function hg_spoilers_admin_add_relation_atomic(mysqli $link, int $layerId, int $targetId, string $type, string $tag, int $importance, string $description, string $arrows): array
    {
        $type = trim($type);
        if ($type === '' || (function_exists('mb_strlen') ? mb_strlen($type, 'UTF-8') : strlen($type)) > 100) {
            return ['ok' => false, 'message' => 'Indica un tipo de relaciÃ³n (mÃ¡ximo 100 caracteres).'];
        }
        $tag = function_exists('mb_substr') ? mb_substr(trim($tag), 0, 100, 'UTF-8') : substr(trim($tag), 0, 100);
        $importance = max(0, min(10, $importance));
        if (!in_array($arrows, ['', 'to', 'from', 'to,from'], true)) $arrows = '';
        return hg_spoilers_admin_transaction($link, function () use ($link, $layerId, $targetId, $type, $tag, $importance, $description, $arrows): array {
            $layer = hg_spoilers_admin_get($link, $layerId, true);
            if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
            $source = (int)$layer['entity_id'];
            if ($targetId === $source || !hg_spoilers_admin_character_exists($link, $targetId)) {
                return ['ok' => false, 'message' => 'Elige otro personaje existente como destino.'];
            }
            $stmt = $link->prepare(
                'INSERT INTO bridge_spoiler_character_relations
                 (layer_id, source_id, target_id, relation_type, tag, importance, description, arrows, is_published, published_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NULL)'
            );
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar la relaciÃ³n.'];
            $stmt->bind_param('iiississ', $layerId, $source, $targetId, $type, $tag, $importance, $description, $arrows);
            $ok = $stmt->execute();
            $stmt->close();
            if (!$ok) return ['ok' => false, 'message' => 'No se pudo incorporar la relaciÃ³n.'];
            if (!empty($layer['is_published'])) {
                $unpublish = $link->prepare("UPDATE fact_spoiler_layers
                                               SET is_published = 0, published_at = NULL, updated_at = CURRENT_TIMESTAMP
                                             WHERE id = ? AND entity_kind = 'character'");
                if (!$unpublish) return ['ok' => false, 'message' => 'No se pudo retirar la capa publicada.'];
                $unpublish->bind_param('i', $layerId);
                $ok = $unpublish->execute();
                $unpublish->close();
                if (!$ok || !hg_spoilers_admin_record_event($link, $layerId, 'edit_unpublish', 'layer', $layerId)) {
                    return ['ok' => false, 'message' => 'No se pudo registrar la retirada de la capa.'];
                }
            }
            return ['ok' => true, 'character_id' => $source,
                    'affected_character_ids' => hg_spoilers_admin_affected_character_ids($link, $layerId, $source),
                    'message' => 'Relación incorporada a la capa como oculta; publícala de forma explícita cuando corresponda.'];
        });
    }
}

if (!function_exists('hg_spoilers_admin_delete_relation_atomic')) {
    function hg_spoilers_admin_delete_relation_atomic(mysqli $link, int $layerId, int $relationId): array
    {
        return hg_spoilers_admin_transaction($link, function () use ($link, $layerId, $relationId): array {
            $layer = hg_spoilers_admin_get($link, $layerId, true);
            if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
            $targetStmt = $link->prepare('SELECT target_id, is_published FROM bridge_spoiler_character_relations WHERE layer_id = ? AND id = ? LIMIT 1 FOR UPDATE');
            if (!$targetStmt) return ['ok' => false, 'message' => 'No se pudo preparar la operaciÃ³n.'];
            $targetStmt->bind_param('ii', $layerId, $relationId);
            if (!$targetStmt->execute()) { $targetStmt->close(); return ['ok' => false, 'message' => 'No se encontrÃ³ esa relaciÃ³n.']; }
            $targetResult = $targetStmt->get_result();
            $targetRow = $targetResult ? $targetResult->fetch_assoc() : null;
            $targetStmt->close();
            $targetId = (int)($targetRow['target_id'] ?? 0);
            if ($targetId <= 0) return ['ok' => false, 'message' => 'No se encontrÃ³ esa relaciÃ³n.'];
            $stmt = $link->prepare('DELETE FROM bridge_spoiler_character_relations WHERE layer_id = ? AND id = ?');
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar la operaciÃ³n.'];
            $stmt->bind_param('ii', $layerId, $relationId);
            $ok = $stmt->execute() && $stmt->affected_rows === 1;
            $stmt->close();
            if (!$ok) return ['ok' => false, 'message' => 'No se encontrÃ³ esa relaciÃ³n.'];
            if (!hg_spoilers_admin_record_event($link, $layerId, 'unpublish', 'relation', $relationId)) {
                return ['ok' => false, 'message' => 'No se pudo registrar la retirada de la relación.'];
            }
            return ['ok' => true, 'character_id' => (int)$layer['entity_id'],
                    'affected_character_ids' => !empty($layer['is_published'])
                        ? [(int)$layer['entity_id'], $targetId] : [],
                    'message' => 'RelaciÃ³n eliminada de la capa.'];
        });
    }
}

if (!function_exists('hg_spoilers_admin_set_text_field_visibility_atomic')) {
    function hg_spoilers_admin_set_text_field_visibility_atomic(mysqli $link, int $layerId, int $fieldId, bool $publish): array
    {
        if ($layerId <= 0 || $fieldId <= 0) return ['ok' => false, 'message' => 'Campo de texto no encontrado.'];
        return hg_spoilers_admin_transaction($link, function () use ($link, $layerId, $fieldId, $publish): array {
            $layer = hg_spoilers_admin_get($link, $layerId, true);
            if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
            $ownerId = (int)$layer['entity_id'];
            $stmt = $link->prepare('SELECT id, content_text, is_published
                                      FROM fact_spoiler_layer_texts
                                     WHERE id = ? AND layer_id = ? LIMIT 1 FOR UPDATE');
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar la visibilidad del campo.'];
            $stmt->bind_param('ii', $fieldId, $layerId);
            if (!$stmt->execute()) { $stmt->close(); return ['ok' => false, 'message' => 'No se encontró ese campo de texto.']; }
            $result = $stmt->get_result();
            $field = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            if (!$field) return ['ok' => false, 'message' => 'No se encontró ese campo de texto.'];
            if ($publish && trim((string)($field['content_text'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'No puedes publicar un campo de texto vacío.'];
            }
            $state = $publish ? 1 : 0;
            if ((int)$field['is_published'] === $state) {
                return ['ok' => true, 'layer_id' => $layerId, 'character_id' => $ownerId,
                        'affected_character_ids' => [$ownerId]];
            }
            $update = $link->prepare('UPDATE fact_spoiler_layer_texts
                                          SET is_published = ?,
                                              published_at = IF(? = 1, CURRENT_TIMESTAMP, NULL),
                                              updated_at = CURRENT_TIMESTAMP
                                        WHERE id = ? AND layer_id = ?');
            if (!$update) return ['ok' => false, 'message' => 'No se pudo cambiar la visibilidad del campo.'];
            $update->bind_param('iiii', $state, $state, $fieldId, $layerId);
            $ok = $update->execute() && $update->affected_rows === 1;
            $update->close();
            if (!$ok) return ['ok' => false, 'message' => 'No se pudo cambiar la visibilidad del campo.'];
            if (!hg_spoilers_admin_record_event($link, $layerId, $publish ? 'publish' : 'unpublish', 'field', $fieldId)) {
                return ['ok' => false, 'message' => 'No se pudo registrar el cambio de visibilidad del campo.'];
            }
            return ['ok' => true, 'layer_id' => $layerId, 'character_id' => $ownerId,
                    'affected_character_ids' => [$ownerId],
                    'message' => $publish
                        ? (!empty($layer['is_published'])
                            ? 'Campo de texto publicado para todos los lectores.'
                            : 'Campo de texto publicado en la capa; sigue oculto hasta publicar la capa.')
                        : 'Campo de texto ocultado.'];
        });
    }
}

if (!function_exists('hg_spoilers_admin_set_relation_visibility_atomic')) {
    function hg_spoilers_admin_set_relation_visibility_atomic(mysqli $link, int $layerId, int $relationId, bool $publish): array
    {
        if ($layerId <= 0 || $relationId <= 0) return ['ok' => false, 'message' => 'Relación no encontrada.'];
        return hg_spoilers_admin_transaction($link, function () use ($link, $layerId, $relationId, $publish): array {
            $layer = hg_spoilers_admin_get($link, $layerId, true);
            if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
            $ownerId = (int)$layer['entity_id'];
            $stmt = $link->prepare('SELECT id, source_id, target_id, relation_type, is_published
                                      FROM bridge_spoiler_character_relations
                                     WHERE id = ? AND layer_id = ? LIMIT 1 FOR UPDATE');
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar la visibilidad de la relación.'];
            $stmt->bind_param('ii', $relationId, $layerId);
            if (!$stmt->execute()) { $stmt->close(); return ['ok' => false, 'message' => 'No se encontró esa relación.']; }
            $result = $stmt->get_result();
            $relation = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            if (!$relation) return ['ok' => false, 'message' => 'No se encontró esa relación.'];
            if ((int)$relation['source_id'] !== $ownerId) {
                return ['ok' => false, 'message' => 'La relación no pertenece al personaje propietario de la capa.'];
            }
            if ($publish && trim((string)($relation['relation_type'] ?? '')) === '') {
                return ['ok' => false, 'message' => 'No puedes publicar una relación sin tipo.'];
            }
            $targetId = (int)$relation['target_id'];
            $state = $publish ? 1 : 0;
            if ((int)$relation['is_published'] === $state) {
                return ['ok' => true, 'layer_id' => $layerId, 'character_id' => $ownerId,
                        'affected_character_ids' => [$ownerId, $targetId]];
            }
            $update = $link->prepare('UPDATE bridge_spoiler_character_relations
                                          SET is_published = ?,
                                              published_at = IF(? = 1, CURRENT_TIMESTAMP, NULL)
                                        WHERE id = ? AND layer_id = ?');
            if (!$update) return ['ok' => false, 'message' => 'No se pudo cambiar la visibilidad de la relación.'];
            $update->bind_param('iiii', $state, $state, $relationId, $layerId);
            $ok = $update->execute() && $update->affected_rows === 1;
            $update->close();
            if (!$ok) return ['ok' => false, 'message' => 'No se pudo cambiar la visibilidad de la relación.'];
            if (!hg_spoilers_admin_record_event($link, $layerId, $publish ? 'publish' : 'unpublish', 'relation', $relationId)) {
                return ['ok' => false, 'message' => 'No se pudo registrar el cambio de visibilidad de la relación.'];
            }
            return ['ok' => true, 'layer_id' => $layerId, 'character_id' => $ownerId,
                    'affected_character_ids' => [$ownerId, $targetId],
                    'message' => $publish
                        ? (!empty($layer['is_published'])
                            ? 'Relación publicada para todos los lectores.'
                            : 'Relación publicada en la capa; sigue oculta hasta publicar la capa.')
                        : 'Relación ocultada.'];
        });
    }
}

/* Public names remain stable; the transactional implementations are the only
 * reachable mutations. The legacy bodies below are never defined because these
 * wrappers occupy their historical symbols first. */
if (!function_exists('hg_spoilers_admin_save_layer')) {
    function hg_spoilers_admin_save_layer(mysqli $link, int $id, int $characterId, string $title, string $content, ?array $textFields = null): array
    {
        if (false) return hg_spoilers_admin_save_layer_legacy($link, $id, $characterId, $title, $content);
        return hg_spoilers_admin_save_layer_atomic($link, $id, $characterId, $title, $content, $textFields);
    }
}
if (!function_exists('hg_spoilers_admin_delete_layer')) {
    function hg_spoilers_admin_delete_layer(mysqli $link, int $id): array
    {
        return hg_spoilers_admin_delete_layer_atomic($link, $id);
    }
}
if (!function_exists('hg_spoilers_admin_publish')) {
    function hg_spoilers_admin_publish(mysqli $link, int $id, bool $publish): array
    {
        if (false) return hg_spoilers_admin_publish_legacy($link, $id, $publish);
        return hg_spoilers_admin_publish_atomic($link, $id, $publish);
    }
}
if (!function_exists('hg_spoilers_admin_add_relation')) {
    function hg_spoilers_admin_add_relation(mysqli $link, int $layerId, int $targetId, string $type, string $tag, int $importance, string $description, string $arrows): array
    {
        if (false) return hg_spoilers_admin_add_relation_legacy($link, $layerId, $targetId, $type, $tag, $importance, $description, $arrows);
        return hg_spoilers_admin_add_relation_atomic($link, $layerId, $targetId, $type, $tag, $importance, $description, $arrows);
    }
}
if (!function_exists('hg_spoilers_admin_delete_relation')) {
    function hg_spoilers_admin_delete_relation(mysqli $link, int $layerId, int $relationId): array
    {
        if (false) return hg_spoilers_admin_delete_relation_legacy($link, $layerId, $relationId);
        return hg_spoilers_admin_delete_relation_atomic($link, $layerId, $relationId);
    }
}
if (!function_exists('hg_spoilers_admin_set_text_field_visibility')) {
    function hg_spoilers_admin_set_text_field_visibility(mysqli $link, int $layerId, int $fieldId, bool $publish): array
    {
        return hg_spoilers_admin_set_text_field_visibility_atomic($link, $layerId, $fieldId, $publish);
    }
}
if (!function_exists('hg_spoilers_admin_set_relation_visibility')) {
    function hg_spoilers_admin_set_relation_visibility(mysqli $link, int $layerId, int $relationId, bool $publish): array
    {
        return hg_spoilers_admin_set_relation_visibility_atomic($link, $layerId, $relationId, $publish);
    }
}

/* Legacy guarded definitions remain below for upgrade compatibility. */
if (!function_exists('hg_spoilers_admin_save_layer_legacy')) {
    function hg_spoilers_admin_save_layer_legacy(mysqli $link, int $id, int $characterId, string $title, string $content): array
    {
        $title = trim($title);
        $content = trim($content);
        if ($title === '' || (function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title)) > 190) {
            return ['ok' => false, 'message' => 'Indica un título de hasta 190 caracteres.'];
        }
        if ($id <= 0 && !hg_spoilers_admin_character_exists($link, $characterId)) {
            return ['ok' => false, 'message' => 'Selecciona un personaje existente.'];
        }
        // The owner is immutable after creation so attached relations cannot silently move.
        $wasPublished = false;
        if ($id > 0) {
            $layer = hg_spoilers_admin_get($link, $id);
            if (!$layer) return ['ok' => false, 'message' => 'La capa no existe.'];
            $characterId = (int)$layer['entity_id'];
            $wasPublished = !empty($layer['is_published']);
            $stmt = $link->prepare("UPDATE fact_spoiler_layers
                                      SET title = ?, content_text = ?, is_published = 0,
                                          published_at = NULL, updated_at = CURRENT_TIMESTAMP
                                    WHERE id = ? AND entity_kind = 'character'");
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo actualizar la capa.'];
            $stmt->bind_param('ssi', $title, $content, $id);
        } else {
            $stmt = $link->prepare("INSERT INTO fact_spoiler_layers
                                    (entity_kind, entity_id, title, content_text, is_published)
                                   VALUES ('character', ?, ?, ?, 0)");
            if (!$stmt) return ['ok' => false, 'message' => 'No se pudo crear la capa.'];
            $stmt->bind_param('iss', $characterId, $title, $content);
        }
        $ok = $stmt->execute();
        if ($ok && $id <= 0) $id = (int)$link->insert_id;
        $stmt->close();
        if ($ok && $wasPublished) $ok = hg_spoilers_admin_record_event($link, $id, 'edit_unpublish');
        if ($ok && $id > 0) hg_spoilers_admin_touch_affected($link, hg_spoilers_admin_affected_character_ids($link, $id, $characterId));
        return ['ok' => $ok, 'id' => $id, 'character_id' => $characterId,
                'message' => $ok ? ($wasPublished ? 'Capa guardada y retirada: vuelve a publicarla cuando la edición esté revisada.' : 'Capa guardada como oculta.') : 'Error guardando la capa.'];
    }
}

if (!function_exists('hg_spoilers_admin_publish_legacy')) {
    function hg_spoilers_admin_publish_legacy(mysqli $link, int $id, bool $publish): array
    {
        $layer = hg_spoilers_admin_get($link, $id);
        if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
        $relations = hg_spoilers_admin_list_relations($link, $id);
        if ($publish && trim((string)$layer['content_text']) === '' && !$relations) {
            return ['ok' => false, 'message' => 'No puedes publicar una capa sin texto ni relaciones.'];
        }
        $state = $publish ? 1 : 0;
        $affected = hg_spoilers_admin_affected_character_ids($link, $id, (int)$layer['entity_id']);
        if ((int)$layer['is_published'] === $state) {
            return ['ok' => true, 'character_id' => (int)$layer['entity_id'], 'affected_character_ids' => $affected];
        }
        $transactionStarted = (bool)$link->begin_transaction();
        $stmt = $link->prepare("UPDATE fact_spoiler_layers
                                  SET is_published = ?,
                                      published_at = IF(? = 1, CURRENT_TIMESTAMP, NULL),
                                      updated_at = CURRENT_TIMESTAMP
                                WHERE id = ? AND entity_kind = 'character'");
        if (!$stmt) {
            if ($transactionStarted) $link->rollback();
            return ['ok' => false, 'message' => 'No se pudo cambiar la publicación.'];
        }
        $stmt->bind_param('iii', $state, $state, $id);
        $ok = $stmt->execute();
        $stmt->close();
        if ($ok) $ok = hg_spoilers_admin_record_event($link, $id, $publish ? 'publish' : 'unpublish');
        if ($transactionStarted) {
            if ($ok) $link->commit();
            else $link->rollback();
        }
        if ($ok) hg_spoilers_admin_touch_affected($link, $affected);
        return ['ok' => $ok, 'character_id' => (int)$layer['entity_id'],
                'message' => $ok ? ($publish ? 'Capa publicada para todos los lectores.' : 'Capa retirada de la vista pública.') : 'No se pudo actualizar el estado.'];
    }
}

if (!function_exists('hg_spoilers_admin_add_relation_legacy')) {
    function hg_spoilers_admin_add_relation_legacy(mysqli $link, int $layerId, int $targetId, string $type, string $tag, int $importance, string $description, string $arrows): array
    {
        $layer = hg_spoilers_admin_get($link, $layerId);
        if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
        $source = (int)$layer['entity_id'];
        if ($targetId === $source || !hg_spoilers_admin_character_exists($link, $targetId)) {
            return ['ok' => false, 'message' => 'Elige otro personaje existente como destino.'];
        }
        $type = trim($type);
        if ($type === '' || (function_exists('mb_strlen') ? mb_strlen($type, 'UTF-8') : strlen($type)) > 100) {
            return ['ok' => false, 'message' => 'Indica un tipo de relación (máximo 100 caracteres).'];
        }
        $tag = function_exists('mb_substr') ? mb_substr(trim($tag), 0, 100, 'UTF-8') : substr(trim($tag), 0, 100);
        $importance = max(0, min(10, $importance));
        if (!in_array($arrows, ['', 'to', 'from', 'to,from'], true)) $arrows = '';
        $stmt = $link->prepare(
            'INSERT INTO bridge_spoiler_character_relations
             (layer_id, source_id, target_id, relation_type, tag, importance, description, arrows)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar la relación.'];
        $stmt->bind_param('iiississ', $layerId, $source, $targetId, $type, $tag, $importance, $description, $arrows);
        $ok = $stmt->execute();
        $stmt->close();
        $wasPublished = !empty($layer['is_published']);
        if ($ok && $wasPublished) {
            $unpublish = $link->prepare("UPDATE fact_spoiler_layers
                                           SET is_published = 0, published_at = NULL, updated_at = CURRENT_TIMESTAMP
                                         WHERE id = ? AND entity_kind = 'character'");
            $ok = $unpublish && $unpublish->bind_param('i', $layerId) && $unpublish->execute();
            if ($unpublish) $unpublish->close();
            if ($ok) $ok = hg_spoilers_admin_record_event($link, $layerId, 'edit_unpublish');
        }
        if ($ok) hg_spoilers_admin_touch_affected($link, hg_spoilers_admin_affected_character_ids($link, $layerId, $source) + [$targetId]);
        return ['ok' => $ok, 'character_id' => $source,
                'message' => $ok ? 'Relación incorporada a la capa.' : 'No se pudo incorporar la relación.'];
    }
}

if (!function_exists('hg_spoilers_admin_delete_relation_legacy')) {
    function hg_spoilers_admin_delete_relation_legacy(mysqli $link, int $layerId, int $relationId): array
    {
        $layer = hg_spoilers_admin_get($link, $layerId);
        if (!$layer) return ['ok' => false, 'message' => 'Capa no encontrada.'];
        $targetId = 0;
        $targetStmt = $link->prepare('SELECT target_id FROM bridge_spoiler_character_relations WHERE layer_id = ? AND id = ? LIMIT 1');
        if ($targetStmt) {
            $targetStmt->bind_param('ii', $layerId, $relationId);
            if ($targetStmt->execute()) {
                $targetResult = $targetStmt->get_result();
                $targetRow = $targetResult ? $targetResult->fetch_assoc() : null;
                $targetId = (int)($targetRow['target_id'] ?? 0);
            }
            $targetStmt->close();
        }
        $wasPublished = !empty($layer['is_published']);
        $stmt = $link->prepare('DELETE FROM bridge_spoiler_character_relations WHERE layer_id = ? AND id = ?');
        if (!$stmt) return ['ok' => false, 'message' => 'No se pudo preparar la operación.'];
        $stmt->bind_param('ii', $layerId, $relationId);
        $ok = $stmt->execute() && $stmt->affected_rows === 1;
        $stmt->close();
        if ($ok && $wasPublished) hg_spoilers_admin_touch_affected($link, [(int)$layer['entity_id'], $targetId]);
        return ['ok' => $ok, 'character_id' => (int)$layer['entity_id'],
                'message' => $ok ? 'Relación eliminada de la capa.' : 'No se encontró esa relación.'];
    }
}
