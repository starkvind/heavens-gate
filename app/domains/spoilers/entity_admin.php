<?php
require_once __DIR__ . '/registry.php';
require_once __DIR__ . '/admin.php';

/** Non-character domains share the character editor's transaction, fields and audit trail. */
function hg_spoilers_entity_layer(mysqli $link, int $id, bool $lock = false): ?array
{
    if ($id <= 0) return null;
    $stmt = $link->prepare('SELECT id, entity_kind, entity_id, title, content_text, is_published
                              FROM fact_spoiler_layers WHERE id = ? AND entity_kind <> ? LIMIT 1'
                            . ($lock ? ' FOR UPDATE' : ''));
    if (!$stmt) return null;
    $character = 'character';
    $stmt->bind_param('is', $id, $character);
    if (!$stmt->execute()) { $stmt->close(); return null; }
    $row = $stmt->get_result()?->fetch_assoc() ?: null;
    $stmt->close();
    return $row && hg_spoilers_entity_spec((string)$row['entity_kind']) ? $row : null;
}

function hg_spoilers_entity_mutate(mysqli $link, string $action, array $input): array
{
    $layerId = max(0, (int)($input['layer_id'] ?? 0));
    $entityId = max(0, (int)($input['entity_id'] ?? 0));
    $kind = (string)($input['entity_kind'] ?? '');
    $result = hg_spoilers_admin_transaction($link, static function () use ($link, $action, $input, $layerId, $entityId, $kind): array {
        $layer = $layerId > 0 ? hg_spoilers_entity_layer($link, $layerId, true) : null;
        if ($layerId > 0 && !$layer) return ['ok'=>false, 'message'=>'Capa no encontrada.'];
        if ($layer) {
            if ($kind !== '' && $kind !== (string)$layer['entity_kind']) {
                return ['ok'=>false, 'message'=>'La capa no pertenece al dominio seleccionado.'];
            }
            $kind = (string)$layer['entity_kind'];
            $entityId = (int)$layer['entity_id'];
        }
        $spec = hg_spoilers_entity_spec($kind);
        if (!$spec || $kind === 'character') return ['ok'=>false, 'message'=>'Tipo no admitido.'];

        if ($action === 'save') {
            $title = trim((string)($input['title'] ?? ''));
            $content = trim((string)($input['content_text'] ?? ''));
            $fields = hg_spoilers_admin_normalize_text_fields($input['fields'] ?? []);
            if ($title === '' || mb_strlen($title, 'UTF-8') > 190 || $fields === null
                || !hg_spoilers_entity_exists($link, $kind, $entityId)) {
                return ['ok'=>false, 'message'=>'Entidad, título o campos inválidos.'];
            }
            if ($layer) {
                $stmt = $link->prepare('UPDATE fact_spoiler_layers SET title=?, content_text=?, is_published=0,
                                          published_at=NULL, updated_at=CURRENT_TIMESTAMP WHERE id=?');
                $stmt->bind_param('ssi', $title, $content, $layerId);
            } else {
                $stmt = $link->prepare('INSERT INTO fact_spoiler_layers
                    (entity_kind,entity_id,title,content_text,is_published) VALUES (?,?,?,?,0)');
                $stmt->bind_param('siss', $kind, $entityId, $title, $content);
            }
            $ok = $stmt && $stmt->execute();
            if ($stmt) $stmt->close();
            if (!$ok) return ['ok'=>false, 'message'=>'No se pudo guardar la capa.'];
            if (!$layer) $layerId = (int)$link->insert_id;
            if (!hg_spoilers_admin_replace_text_fields($link, $layerId, $fields)
                || ($layer && $layer['is_published'] && !hg_spoilers_admin_record_event($link, $layerId, 'edit_unpublish', 'layer', $layerId))) {
                return ['ok'=>false, 'message'=>'No se pudieron guardar los campos o el historial.'];
            }
        } elseif ($action === 'publish' || $action === 'unpublish') {
            if (!$layer) return ['ok'=>false, 'message'=>'Capa no encontrada.'];
            $publish = $action === 'publish';
            if ($publish) {
                $fields = hg_spoilers_admin_list_text_fields($link, $layerId);
                $hasContent = trim((string)$layer['content_text']) !== '';
                foreach ($fields as $field) {
                    if ($field['is_published'] && trim((string)$field['content_text']) !== '') $hasContent = true;
                }
                if (!$hasContent) return ['ok'=>false, 'message'=>'Publica primero un campo con contenido.'];
            }
            if ((bool)$layer['is_published'] !== $publish) {
                $state = $publish ? 1 : 0;
                $stmt = $link->prepare('UPDATE fact_spoiler_layers SET is_published=?,
                    published_at=IF(?=1,CURRENT_TIMESTAMP,NULL), updated_at=CURRENT_TIMESTAMP WHERE id=?');
                $stmt->bind_param('iii', $state, $state, $layerId);
                $ok = $stmt && $stmt->execute();
                if ($stmt) $stmt->close();
                if (!$ok || !hg_spoilers_admin_record_event($link, $layerId, $action, 'layer', $layerId)) {
                    return ['ok'=>false, 'message'=>'No se pudo cambiar la publicación.'];
                }
            }
        } elseif ($action === 'publish_field' || $action === 'unpublish_field') {
            if (!$layer) return ['ok'=>false, 'message'=>'Capa no encontrada.'];
            $fieldId = max(0, (int)($input['field_id'] ?? 0));
            $stmt = $link->prepare('SELECT id,content_text,is_published FROM fact_spoiler_layer_texts
                                     WHERE id=? AND layer_id=? LIMIT 1 FOR UPDATE');
            $stmt->bind_param('ii', $fieldId, $layerId);
            $ok = $stmt->execute();
            $field = $ok ? $stmt->get_result()?->fetch_assoc() : null;
            $stmt->close();
            if (!$field || ($action === 'publish_field' && trim((string)$field['content_text']) === '')) {
                return ['ok'=>false, 'message'=>'Campo no encontrado o vacío.'];
            }
            $state = $action === 'publish_field' ? 1 : 0;
            if ((int)$field['is_published'] !== $state) {
                $stmt = $link->prepare('UPDATE fact_spoiler_layer_texts SET is_published=?,
                    published_at=IF(?=1,CURRENT_TIMESTAMP,NULL) WHERE id=? AND layer_id=?');
                $stmt->bind_param('iiii', $state, $state, $fieldId, $layerId);
                $ok = $stmt->execute();
                $stmt->close();
                if (!$ok || !hg_spoilers_admin_record_event($link, $layerId, $state ? 'publish' : 'unpublish', 'field', $fieldId)) {
                    return ['ok'=>false, 'message'=>'No se pudo cambiar el campo.'];
                }
            }
        } elseif ($action === 'delete') {
            if (!$layer) return ['ok'=>false, 'message'=>'Capa no encontrada.'];
            foreach (['fact_spoiler_layer_texts','fact_spoiler_layer_publication_history','fact_spoiler_layers'] as $table) {
                $column = $table === 'fact_spoiler_layers' ? 'id' : 'layer_id';
                $stmt = $link->prepare("DELETE FROM `{$table}` WHERE `{$column}`=?");
                $stmt->bind_param('i', $layerId);
                $ok = $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();
                if (!$ok || ($table === 'fact_spoiler_layers' && $affected !== 1)) {
                    return ['ok'=>false, 'message'=>'No se pudo borrar la capa.'];
                }
            }
            $layerId = 0;
        } else {
            return ['ok'=>false, 'message'=>'Operación desconocida.'];
        }
        return ['ok'=>true, 'id'=>$layerId, 'entity_kind'=>$kind, 'entity_id'=>$entityId,
                'message'=>'Operación completada.'];
    });
    if (!empty($result['ok'])) {
        $spec = hg_spoilers_entity_spec((string)$result['entity_kind']);
        if ($spec) hg_content_touch_table($link, $spec[0], (int)$result['entity_id']);
        // POI and area updates also change map popups and category counts.
        if (in_array($result['entity_kind'], ['map_poi','map_area'], true)) {
            $table = $spec[0];
            $stmt = $link->prepare("SELECT map_id FROM `{$table}` WHERE id=?");
            $id = (int)$result['entity_id'];
            if ($stmt) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute() && ($row = $stmt->get_result()?->fetch_assoc())) {
                    hg_content_touch_table($link, 'dim_maps', (int)$row['map_id']);
                }
                $stmt->close();
            }
        }
    }
    return $result;
}

/** Administrative projections belong to this domain, never to the controller. */
function hg_spoilers_entity_admin_hidden(mysqli $link, string $kind): array
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec) return [];
    $stmt = $link->prepare("SELECT p.entity_id, t.`{$spec[1]}` AS label
        FROM fact_spoiler_entity_publication p
        INNER JOIN `{$spec[0]}` t ON t.id=p.entity_id
        WHERE p.entity_kind=? AND p.is_published=0 ORDER BY label LIMIT 200");
    if (!$stmt) return [];
    $stmt->bind_param('s', $kind);
    $rows = $stmt->execute() ? ($stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?? []) : [];
    $stmt->close();
    return $rows;
}

function hg_spoilers_entity_admin_layers(mysqli $link, string $kind): array
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec) return [];
    $stmt = $link->prepare("SELECT l.id,l.entity_id,l.title,l.is_published,t.`{$spec[1]}` AS entity_label
        FROM fact_spoiler_layers l INNER JOIN `{$spec[0]}` t ON t.id=l.entity_id
        WHERE l.entity_kind=? ORDER BY l.id DESC LIMIT 200");
    if (!$stmt) return [];
    $stmt->bind_param('s', $kind);
    $rows = $stmt->execute() ? ($stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?? []) : [];
    $stmt->close();
    return $rows;
}
