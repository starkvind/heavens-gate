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

/** Own editorial state and effective visibility are deliberately separate. */
function hg_spoilers_entity_admin_states(mysqli $link, string $kind, int $offset = 0, array $entityIds = []): ?array
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec) return null;
    $view = hg_spoilers_public_table($spec[0]);
    if ($view === $spec[0]) return null;
    $entityIds=array_values(array_unique(array_filter(array_map('intval',$entityIds),static fn($id)=>$id>0)));
    if (count($entityIds)>200) return null;
    $selection=$entityIds ? ' WHERE t.id IN ('.implode(',',array_fill(0,count($entityIds),'?')).')' : '';
    $inheritedFrom = "''";
    if ($kind === 'season') {
        $inheritedFrom = "CASE WHEN t.chronicle_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public_dim_chronicles c WHERE c.id=t.chronicle_id) THEN 'chronicle' ELSE '' END";
    } elseif ($kind === 'character_relation') {
        $inheritedFrom = "CASE WHEN (t.source_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public_fact_characters c WHERE c.id=t.source_id)) OR (t.target_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public_fact_characters c WHERE c.id=t.target_id)) THEN 'character' ELSE '' END";
    } elseif ($kind === 'chapter') {
        $inheritedFrom = "CASE WHEN EXISTS (SELECT 1 FROM dim_seasons s WHERE s.id=t.season_id AND s.chronicle_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public_dim_chronicles c WHERE c.id=s.chronicle_id)) THEN 'chronicle' WHEN t.season_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM public_dim_seasons s WHERE s.id=t.season_id) THEN 'season' ELSE '' END";
    }
    $inherited = "($inheritedFrom <> '')";
    try {
        $stmt = $link->prepare("SELECT t.id, t.`{$spec[1]}` AS label,
            COALESCE(p.is_published,1) AS editorial_public, (v.id IS NOT NULL) AS effective_public,
            $inherited AS inherited_hidden, $inheritedFrom AS inherited_from
            FROM `{$spec[0]}` t
            LEFT JOIN fact_spoiler_entity_publication p ON p.entity_kind=? AND p.entity_id=t.id
            LEFT JOIN `$view` v ON v.id=t.id
            $selection ORDER BY editorial_public, inherited_hidden DESC, label, t.id LIMIT 201 OFFSET ?");
        if (!$stmt) return null;
        $offset = max(0, $offset);
        $params=[$kind,...$entityIds,$offset];
        $stmt->bind_param('s'.str_repeat('i',count($entityIds)+1), ...$params);
        $rows = $stmt->execute() ? $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) : null;
        $stmt->close();
        return $rows;
    } catch (Throwable $error) { return null; }
}

function hg_spoilers_entity_admin_publication_history(mysqli $link, string $kind, int $entityId = 0): ?array
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec) return null;
    try {
        $stmt = $link->prepare("SELECT h.entity_id, t.`{$spec[1]}` AS label, h.action, h.actor, h.changed_at
            FROM fact_spoiler_entity_publication_history h JOIN `{$spec[0]}` t ON t.id=h.entity_id
            WHERE h.entity_kind=? AND (?=0 OR h.entity_id=?) ORDER BY h.id DESC LIMIT 100");
        if (!$stmt) return null;
        $stmt->bind_param('sii', $kind, $entityId, $entityId);
        $rows = $stmt->execute() ? $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) : null;
        $stmt->close();
        return $rows;
    } catch (Throwable $error) { return null; }
}

/** Update the activity projections of every directly related entity.
 * These are activity indexes, not response caches; public responses are never
 * stored. Write failure rolls back the editorial change and its audit event.
 */
function hg_spoilers_entity_touch_dependencies(mysqli $link, string $kind, int $id): void
{
    $edges = [
        ['bridge_characters_relations','character','source_id','character','target_id'],
        ['bridge_spoiler_character_relations','character','source_id','character','target_id'],
        ['bridge_characters_groups','character','character_id','group','group_id'],
        ['bridge_characters_organizations','character','character_id','organization','organization_id'],
        ['bridge_characters_org','character','character_id','organization','organization_id'],
        ['bridge_organizations_groups','organization','organization_id','group','group_id'],
        ['bridge_chapters_characters','chapter','chapter_id','character','character_id'],
        ['bridge_characters_items','character','character_id','item','item_id'],
        ['bridge_characters_docs','character','character_id','document','doc_id'],
        ['bridge_timeline_events_characters','timeline_event','event_id','character','character_id'],
        ['bridge_timeline_events_chapters','timeline_event','event_id','chapter','chapter_id'],
    ];
    $sqls = ["SELECT ? AS entity_type, ? AS entity_id"];
    foreach ($edges as [$table,$leftKind,$leftId,$rightKind,$rightId]) {
        if ($kind === $leftKind) $sqls[] = "SELECT '$rightKind' AS entity_type, `$rightId` AS entity_id FROM `$table` WHERE `$leftId`=?";
        if ($kind === $rightKind) $sqls[] = "SELECT '$leftKind' AS entity_type, `$leftId` AS entity_id FROM `$table` WHERE `$rightId`=?";
    }
    if ($kind === 'character_relation') {
        $sqls[] = "SELECT 'character' AS entity_type, source_id AS entity_id FROM bridge_characters_relations WHERE id=?";
        $sqls[] = "SELECT 'character' AS entity_type, target_id AS entity_id FROM bridge_characters_relations WHERE id=?";
    } elseif ($kind === 'chapter') {
        $sqls[] = "SELECT 'season' AS entity_type, season_id AS entity_id FROM dim_chapters WHERE id=? AND season_id IS NOT NULL";
    } elseif ($kind === 'season') {
        $sqls[] = "SELECT 'chapter' AS entity_type, id AS entity_id FROM dim_chapters WHERE season_id=?";
        $sqls[] = "SELECT 'character' AS entity_type, b.character_id AS entity_id FROM bridge_chapters_characters b JOIN dim_chapters c ON c.id=b.chapter_id WHERE c.season_id=?";
        $sqls[] = "SELECT 'timeline_event' AS entity_type, b.event_id AS entity_id FROM bridge_timeline_events_chapters b JOIN dim_chapters c ON c.id=b.chapter_id WHERE c.season_id=?";
    } elseif ($kind === 'chronicle') {
        $sqls[] = "SELECT 'season' AS entity_type, id AS entity_id FROM dim_seasons WHERE chronicle_id=?";
        $sqls[] = "SELECT 'chapter' AS entity_type, c.id AS entity_id FROM dim_chapters c JOIN dim_seasons s ON s.id=c.season_id WHERE s.chronicle_id=?";
        $sqls[] = "SELECT 'character' AS entity_type, id AS entity_id FROM fact_characters WHERE chronicle_id=?";
        $sqls[] = "SELECT 'group' AS entity_type, id AS entity_id FROM dim_groups WHERE chronicle_id=?";
        $sqls[] = "SELECT 'timeline_event' AS entity_type, event_id AS entity_id FROM bridge_timeline_events_chronicles WHERE chronicle_id=?";
        $sqls[] = "SELECT 'character' AS entity_type, b.character_id AS entity_id FROM bridge_chapters_characters b JOIN dim_chapters c ON c.id=b.chapter_id JOIN dim_seasons s ON s.id=c.season_id WHERE s.chronicle_id=?";
        $sqls[] = "SELECT 'timeline_event' AS entity_type, b.event_id AS entity_id FROM bridge_timeline_events_chapters b JOIN dim_chapters c ON c.id=b.chapter_id JOIN dim_seasons s ON s.id=c.season_id WHERE s.chronicle_id=?";
    } elseif ($kind === 'character') {
        $sqls[] = "SELECT 'season' AS entity_type, c.season_id AS entity_id FROM bridge_chapters_characters b JOIN dim_chapters c ON c.id=b.chapter_id WHERE b.character_id=? AND c.season_id IS NOT NULL";
        $sqls[] = "SELECT 'organization' AS entity_type, b.organization_id AS entity_id FROM bridge_organizations_groups b JOIN bridge_characters_groups g ON g.group_id=b.group_id WHERE g.character_id=?";
    } elseif ($kind === 'organization') {
        $sqls[] = "SELECT 'character' AS entity_type, g.character_id AS entity_id FROM bridge_characters_groups g JOIN bridge_organizations_groups b ON b.group_id=g.group_id WHERE b.organization_id=?";
    } elseif ($kind === 'map_poi') {
        $sqls[] = "SELECT 'map' AS entity_type, map_id AS entity_id FROM fact_map_pois WHERE id=?";
    }
    foreach ($sqls as $index => $select) {
        $stmt = $link->prepare("INSERT INTO fact_content_updates (entity_type,entity_id,updated_at)
            SELECT d.entity_type,d.entity_id,CURRENT_TIMESTAMP FROM ($select) d
            ON DUPLICATE KEY UPDATE updated_at=CURRENT_TIMESTAMP");
        if (!$stmt) throw new RuntimeException('Dependent projection unavailable');
        if ($index === 0) $stmt->bind_param('si', $kind, $id);
        else $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) throw new RuntimeException('Dependent projection update failed');
    }
}

/** The native editors share exactly the spoiler editor's mutation and actor. */
function hg_spoilers_entity_admin_visibility_update(mysqli $link,string $kind,int $id,bool $public): bool
{
    return hg_spoilers_entity_set_public($link,$kind,$id,$public,hg_spoilers_admin_actor());
}
