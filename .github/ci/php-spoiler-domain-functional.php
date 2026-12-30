<?php
/** Staging-only smoke test. Creates its own records and removes them in finally. */
require_once __DIR__ . '/../../app/helpers/db_connection.php';
require_once __DIR__ . '/../../app/domains/spoilers/entity_admin.php';
require_once __DIR__ . '/../../app/domains/spoilers/presentation.php';
if (MYSQL_BDD !== 'hg_staging') { fwrite(STDERR, "Refusing non-staging database\n"); exit(2); }
$suffix = bin2hex(random_bytes(5));
$created = [];
$layers = [];
$failure = null;
$check = static function (bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
};
try {
    $mapName = 'Spoiler smoke map ' . $suffix;
    $stmt = $link->prepare('INSERT INTO dim_maps (name,slug,center_lat,center_lng) VALUES (?,?,0,0)');
    $stmt->bind_param('ss', $mapName, $suffix);
    $check($stmt->execute(), 'map fixture');
    $created['map'] = (int)$link->insert_id;
    $stmt->close();
    $mapId = $created['map'];

    $poiName = 'Spoiler smoke POI ' . $suffix;
    $stmt = $link->prepare('INSERT INTO fact_map_pois (name,map_id,category_id,latitude,longitude) VALUES (?,?,1,0,0)');
    $stmt->bind_param('si', $poiName, $mapId);
    $check($stmt->execute(), 'poi fixture');
    $created['map_poi'] = (int)$link->insert_id;
    $stmt->close();

    $areaName = 'Spoiler smoke area ' . $suffix;
    $geometry = '{"type":"Polygon","coordinates":[]}';
    $stmt = $link->prepare('INSERT INTO fact_map_areas (map_id,name,geometry) VALUES (?,?,?)');
    $stmt->bind_param('iss', $mapId, $areaName, $geometry);
    $check($stmt->execute(), 'area fixture');
    $created['map_area'] = (int)$link->insert_id;
    $stmt->close();

    $eventTitle = 'Spoiler smoke event ' . $suffix;
    $stmt = $link->prepare('INSERT INTO fact_timeline_events (event_date,title) VALUES (CURRENT_DATE(),?)');
    $stmt->bind_param('s', $eventTitle);
    $check($stmt->execute(), 'event fixture');
    $created['timeline_event'] = (int)$link->insert_id;
    $stmt->close();

    $docTitle = 'Spoiler smoke document ' . $suffix;
    $empty = '';
    $stmt = $link->prepare('INSERT INTO fact_docs (section_id,title,content,source) VALUES (1,?,?,?)');
    $stmt->bind_param('sss', $docTitle, $empty, $empty);
    $check($stmt->execute(), 'document fixture');
    $created['document'] = (int)$link->insert_id;
    $stmt->close();

    $resourceName = 'Spoiler smoke resource ' . $suffix;
    $resourceKind = 'smoke';
    $stmt = $link->prepare('INSERT INTO dim_systems_resources (name,kind) VALUES (?,?)');
    $stmt->bind_param('ss', $resourceName, $resourceKind);
    $check($stmt->execute(), 'resource fixture');
    $created['resource'] = (int)$link->insert_id;
    $stmt->close();

    foreach ($created as $kind => $id) {
        $check(hg_spoilers_entity_exists($link, $kind, $id), "$kind lookup");
        $saved = hg_spoilers_entity_mutate($link, 'save', [
            'entity_kind'=>$kind, 'entity_id'=>$id,
            'title'=>'Smoke ' . $kind . ' ' . $suffix, 'content_text'=>'',
            'fields'=>[['field_key'=>'secret','field_label'=>'Clave','content_text'=>'<b>Secreto</b>','sort_order'=>0]],
        ]);
        $check(!empty($saved['ok']), "$kind save: " . ($saved['message'] ?? ''));
        $layerId = (int)$saved['id'];
        $layers[] = $layerId;
        $check(hg_spoilers_public_layers($link, $kind, $id) === [], "$kind draft hidden");
        $fields = hg_spoilers_admin_list_text_fields($link, $layerId);
        $check(count($fields) === 1, "$kind field stored");
        $fieldId = (int)$fields[0]['id'];
        $publishedField = hg_spoilers_entity_mutate($link, 'publish_field', ['layer_id'=>$layerId,'field_id'=>$fieldId]);
        $check(!empty($publishedField['ok']), "$kind field publish");
        $check(hg_spoilers_public_layers($link, $kind, $id) === [], "$kind layer still hidden");
        $published = hg_spoilers_entity_mutate($link, 'publish', ['layer_id'=>$layerId]);
        $check(!empty($published['ok']), "$kind layer publish: " . ($published['message'] ?? ''));
        $visible = hg_spoilers_public_layers($link, $kind, $id);
        $check(count($visible) === 1 && count($visible[0]['text_fields']) === 1, "$kind public content");
        $html = hg_spoilers_public_html($link, $kind, $id);
        $check(str_contains($html, '&lt;b&gt;Secreto&lt;/b&gt;') && !str_contains($html, '<b>Secreto</b>'), "$kind html escaped");
        $unpublishedField = hg_spoilers_entity_mutate($link, 'unpublish_field', ['layer_id'=>$layerId,'field_id'=>$fieldId]);
        $check(!empty($unpublishedField['ok']), "$kind field unpublish");
        $check(hg_spoilers_public_layers($link, $kind, $id) === [], "$kind field gate");
        $check(!empty(hg_spoilers_entity_mutate($link, 'publish_field', ['layer_id'=>$layerId,'field_id'=>$fieldId])['ok']), "$kind field republish");
        $edit = hg_spoilers_entity_mutate($link, 'save', [
            'layer_id'=>$layerId,'title'=>'Edited ' . $kind, 'content_text'=>'New draft',
            'fields'=>[],
        ]);
        $check(!empty($edit['ok']), "$kind edit");
        $check(hg_spoilers_public_layers($link, $kind, $id) === [], "$kind edit withdraws publication");
    }
    echo "Spoiler domain smoke test passed: " . implode(', ', array_keys($created)) . "\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Spoiler domain smoke test failed: " . $error->getMessage() . "\n");
    $failure = $error;
} finally {
    foreach ($layers as $layerId) {
        foreach (['fact_spoiler_layer_texts','fact_spoiler_layer_publication_history'] as $table) {
            $stmt = $link->prepare("DELETE FROM `$table` WHERE layer_id=?");
            $stmt->bind_param('i', $layerId);
            $stmt->execute(); $stmt->close();
        }
        $stmt = $link->prepare('DELETE FROM fact_spoiler_layers WHERE id=?');
        $stmt->bind_param('i', $layerId);
        $stmt->execute(); $stmt->close();
    }
    $tables = ['resource'=>'dim_systems_resources','document'=>'fact_docs','timeline_event'=>'fact_timeline_events','map_area'=>'fact_map_areas','map_poi'=>'fact_map_pois','map'=>'dim_maps'];
    foreach ($tables as $kind => $table) {
        if (!isset($created[$kind])) continue;
        $id = $created[$kind];
        $stmt = $link->prepare("DELETE FROM `$table` WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute(); $stmt->close();
        $stmt = $link->prepare('DELETE FROM fact_content_updates WHERE entity_type=? AND entity_id=?');
        $stmt->bind_param('si', $kind, $id);
        $stmt->execute(); $stmt->close();
    }
}
if ($failure !== null) exit(1);
