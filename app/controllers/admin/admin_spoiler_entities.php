<?php
/** Admin extension for all non-character spoiler domains. Included after session check. */
require_once __DIR__ . '/../../domains/spoilers/entity_admin.php';
require_once __DIR__ . '/../../domains/spoilers/publication.php';

$specs = hg_spoilers_entity_specs();
$kind = (string)$spoilerEntityKind;
if (!isset($specs[$kind]) || $kind === 'character') {
    admin_panel_open('Capas de spoilers', '');
    echo '<p>Tipo de entidad no admitido.</p>';
    admin_panel_close();
    return;
}
if (!hg_spoilers_admin_schema_ready($link)) {
    admin_panel_open('Capas de spoilers', '');
    echo '<p>El esquema de spoilers no está disponible.</p>';
    admin_panel_close();
    return;
}

$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$csrfKey = 'csrf_admin_spoilers';
$csrf = hg_admin_ensure_csrf_token($csrfKey);
$flash = '';
$editId = max(0, (int)hg_request_query_param($hgRequest, 'edit'));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = hg_admin_extract_csrf_token(['csrf' => hg_request_body_value($hgRequest, 'csrf')]);
    if (!hg_admin_csrf_valid($token, $csrfKey)) {
        $flash = 'CSRF inválido. Recarga el editor.';
    } else {
        $action = hg_request_body_value($hgRequest, 'entity_action');
        if (in_array($action, ['hide_entity', 'publish_entity'], true)) {
            $targetId = max(0, (int)hg_request_body_param($hgRequest, 'entity_id'));
            $isPublic = $action === 'publish_entity';
            $flash = hg_spoilers_entity_set_public($link, $kind, $targetId, $isPublic)
                ? ($isPublic ? 'Entidad publicada.' : 'Entidad oculta para jugadores.')
                : 'No se pudo cambiar la visibilidad de la entidad.';
        } else {
        $body = $hgRequest['body'] ?? [];
        $keys = is_array($body['text_field_key'] ?? null) ? $body['text_field_key'] : [];
        $labels = is_array($body['text_field_label'] ?? null) ? $body['text_field_label'] : [];
        $contents = is_array($body['text_field_content'] ?? null) ? $body['text_field_content'] : [];
        $fields = [];
        foreach ($keys as $index => $key) {
            if (trim((string)$key) === '' && trim((string)($labels[$index] ?? '')) === ''
                && trim((string)($contents[$index] ?? '')) === '') continue;
            $fields[] = ['field_key'=>$key, 'field_label'=>$labels[$index] ?? '',
                         'content_text'=>$contents[$index] ?? '', 'sort_order'=>$index];
        }
        $result = hg_spoilers_entity_mutate($link, hg_request_body_value($hgRequest, 'entity_action'), [
            'layer_id'=>hg_request_body_param($hgRequest, 'layer_id'),
            'entity_kind'=>$kind,
            'entity_id'=>hg_request_body_param($hgRequest, 'entity_id_override') !== ''
                ? hg_request_body_param($hgRequest, 'entity_id_override')
                : hg_request_body_param($hgRequest, 'entity_id'),
            'field_id'=>hg_request_body_param($hgRequest, 'field_id'),
            'title'=>hg_request_body_value($hgRequest, 'title'),
            'content_text'=>hg_request_body_value($hgRequest, 'content_text'),
            'fields'=>$fields,
        ]);
        $flash = (string)($result['message'] ?? 'Error.');
        if (!empty($result['ok'])) $editId = (int)($result['id'] ?? 0);
        }
    }
}
$editing = $editId ? hg_spoilers_entity_layer($link, $editId) : null;
if ($editing && $editing['entity_kind'] !== $kind) $editing = null;
$entityId = (int)($editing['entity_id'] ?? 0);
$spec = $specs[$kind];
$options = hg_spoilers_entity_options($link, $kind);
$canHideEntity = in_array($kind, hg_spoilers_entity_publication_kinds(), true);
$hiddenEntities = [];
if ($canHideEntity) {
    $hiddenSql = "SELECT p.entity_id, t.`{$spec[1]}` AS label
                    FROM fact_spoiler_entity_publication p
                    INNER JOIN `{$spec[0]}` t ON t.id=p.entity_id
                   WHERE p.entity_kind=? AND p.is_published=0 ORDER BY label LIMIT 200";
    $hiddenStmt = $link->prepare($hiddenSql);
    if ($hiddenStmt) {
        $hiddenStmt->bind_param('s', $kind);
        if ($hiddenStmt->execute()) $hiddenEntities = $hiddenStmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?? [];
        $hiddenStmt->close();
    }
}
$optionLabels = [];
foreach ($options as $option) $optionLabels[(int)$option['id']] = (string)$option['label'];
$sql = "SELECT l.id,l.entity_id,l.title,l.is_published,t.`{$spec[1]}` AS entity_label
          FROM fact_spoiler_layers l INNER JOIN `{$spec[0]}` t ON t.id=l.entity_id
         WHERE l.entity_kind=? ORDER BY l.id DESC LIMIT 200";
$stmt = $link->prepare($sql);
$layers = [];
if ($stmt) {
    $stmt->bind_param('s', $kind);
    if ($stmt->execute()) $layers = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?? [];
    $stmt->close();
}
$fields = $editing ? hg_spoilers_admin_list_text_fields($link, $editId) : [];
$history = $editing ? hg_spoilers_admin_history($link, $editId) : [];
$url = '/talim?s=admin_spoilers&amp;kind=' . rawurlencode($kind);
admin_panel_open('Revelaciones / ' . $spec[2], '<a class="btn" href="/talim?s=admin_spoilers">Personajes</a>');
?>
<form method="get" action="/talim">
  <input type="hidden" name="s" value="admin_spoilers">
  <label>Dominio <select class="select" name="kind">
  <?php foreach ($specs as $key=>$entry): if ($key === 'character') continue; ?>
    <option value="<?= $escape($key) ?>"<?= $key === $kind ? ' selected' : '' ?>><?= $escape($entry[2]) ?></option>
  <?php endforeach; ?>
  </select></label> <button class="btn" type="submit">Abrir</button>
</form>
<p>Las capas y los campos nacen ocultos. Cada campo necesita publicación propia; después se publica la capa.</p>
<?php if ($flash !== ''): ?><p class="flash"><?= $escape($flash) ?></p><?php endif; ?>
<?php if ($canHideEntity): ?>
<h3>Visibilidad de la entidad completa</h3>
<p>Al ocultarla desaparece de fichas, listados, búsqueda, mapa y API. Sus capas se conservan para cuando la publiques.</p>
<form method="post" action="<?= $url ?>">
  <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
  <input type="hidden" name="entity_action" value="hide_entity">
  <label>Entidad <select class="select" name="entity_id" required>
    <option value="">Selecciona una entidad</option>
    <?php foreach ($options as $option): ?>
      <option value="<?= (int)$option['id'] ?>"><?= $escape($option['label']) ?> (#<?= (int)$option['id'] ?>)</option>
    <?php endforeach; ?>
  </select></label>
  <button class="btn" type="submit">Ocultar entidad</button>
</form>
<?php if ($hiddenEntities): ?>
<h4>Entidades ocultas</h4>
<?php foreach ($hiddenEntities as $hidden): ?>
  <form method="post" action="<?= $url ?>">
    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="entity_action" value="publish_entity">
    <input type="hidden" name="entity_id" value="<?= (int)$hidden['entity_id'] ?>">
    <?= $escape($hidden['label']) ?> (#<?= (int)$hidden['entity_id'] ?>)
    <button class="btn btn-green" type="submit">Publicar entidad</button>
  </form>
<?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>
<h3><?= $editing ? 'Editar capa #' . $editId : 'Nueva capa' ?></h3>
<form method="post" action="<?= $url ?>">
  <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
  <input type="hidden" name="entity_action" value="save">
  <input type="hidden" name="layer_id" value="<?= $editing ? $editId : 0 ?>">
  <?php if ($editing): ?>
    <p>Entidad: <?= $escape($optionLabels[$entityId] ?? ('#' . $entityId)) ?> (#<?= $entityId ?>)</p>
    <input type="hidden" name="entity_id" value="<?= $entityId ?>">
  <?php else: ?>
    <label>Entidad <select class="select" name="entity_id">
      <option value="">Selecciona una entidad</option>
      <?php foreach ($options as $option): ?>
        <option value="<?= (int)$option['id'] ?>"><?= $escape($option['label']) ?> (#<?= (int)$option['id'] ?>)</option>
      <?php endforeach; ?>
    </select></label>
    <label>O indica un ID concreto <input class="inp" type="number" min="1" name="entity_id_override" placeholder="ID si no aparece en la lista"></label>
    <p>El selector muestra las primeras 1000 entidades; cualquier ID indicado se valida al guardar.</p>
  <?php endif; ?>
  <label>Título <input class="inp" name="title" maxlength="190" required value="<?= $escape($editing['title'] ?? '') ?>"></label>
  <label>Texto principal <textarea class="ta" name="content_text" rows="7"><?= $escape($editing['content_text'] ?? '') ?></textarea></label>
  <h4>Campos adicionales</h4>
  <?php for ($index=0; $index<max(3,count($fields)+1); $index++): $field=$fields[$index] ?? []; ?>
    <div class="adm-flex-8-mb8">
      <input class="inp" name="text_field_key[]" placeholder="clave" value="<?= $escape($field['field_key'] ?? '') ?>">
      <input class="inp" name="text_field_label[]" placeholder="Etiqueta" value="<?= $escape($field['field_label'] ?? '') ?>">
      <textarea class="ta" name="text_field_content[]" rows="2" placeholder="Texto"><?= $escape($field['content_text'] ?? '') ?></textarea>
    </div>
  <?php endfor; ?>
  <p>Guardar una capa publicada la retira. Los campos guardados vuelven a ocultarse.</p>
  <button class="btn btn-green" type="submit">Guardar capa</button>
</form>
<?php if ($editing): ?>
  <h3>Publicación</h3>
  <?php foreach ($fields as $field): ?>
    <form method="post" action="<?= $url ?>">
      <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
      <input type="hidden" name="layer_id" value="<?= $editId ?>">
      <input type="hidden" name="field_id" value="<?= (int)$field['id'] ?>">
      <input type="hidden" name="entity_action" value="<?= $field['is_published'] ? 'unpublish_field' : 'publish_field' ?>">
      <?= $escape($field['field_label']) ?>: <?= $field['is_published'] ? 'publicado' : 'oculto' ?>
      <button class="btn" type="submit"><?= $field['is_published'] ? 'Ocultar' : 'Publicar' ?></button>
    </form>
  <?php endforeach; ?>
  <form method="post" action="<?= $url ?>">
    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="layer_id" value="<?= $editId ?>">
    <input type="hidden" name="entity_action" value="<?= $editing['is_published'] ? 'unpublish' : 'publish' ?>">
    <button class="btn" type="submit"><?= $editing['is_published'] ? 'Retirar capa' : 'Publicar capa' ?></button>
  </form>
  <details><summary>Eliminar capa y su historial</summary>
    <form method="post" action="<?= $url ?>">
      <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
      <input type="hidden" name="layer_id" value="<?= $editId ?>">
      <input type="hidden" name="entity_action" value="delete">
      <button class="btn btn-red" type="submit">Confirmar eliminación definitiva</button>
    </form>
  </details>
  <h4>Historial</h4>
  <ul><?php foreach ($history as $event): ?><li><?= $escape($event['created_at'] ?? '') ?> · <?= $escape($event['event'] ?? '') ?> · <?= $escape($event['subject_type'] ?? '') ?> #<?= (int)($event['subject_id'] ?? 0) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<h3>Capas de <?= $escape($spec[2]) ?></h3>
<table class="table"><thead><tr><th>Entidad</th><th>Capa</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach ($layers as $layer): ?>
  <tr><td><?= $escape($layer['entity_label']) ?> (#<?= (int)$layer['entity_id'] ?>)</td>
      <td><?= $escape($layer['title']) ?></td><td><?= $layer['is_published'] ? 'Publicada' : 'Oculta' ?></td>
      <td><a href="<?= $url ?>&amp;edit=<?= (int)$layer['id'] ?>">Editar</a></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php admin_panel_close(); ?>
