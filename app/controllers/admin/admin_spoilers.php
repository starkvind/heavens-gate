<?php
// Editorial spoiler layers: authenticated Admin only, hidden by default.
require_once __DIR__ . '/../../helpers/admin_ajax.php';
require_once __DIR__ . '/../../domains/spoilers/admin.php';
require_once __DIR__ . '/../../domains/spoilers/entity_admin.php';
require_once __DIR__ . '/../../domains/spoilers/publication.php';
if (!hg_admin_require_session(false)) {
    hg_admin_render_error('Acceso restringido', 'Se requiere una sesión de administración.', 403);
    return;
}
if (!hg_admin_require_db($link)) return;
include_once __DIR__ . '/../../partials/admin/admin_styles.php';

$spoilerEntityKind = hg_request_query_param($hgRequest, 'kind');
if ($spoilerEntityKind !== '' && $spoilerEntityKind !== 'character') {
    require __DIR__ . '/../../partials/admin/spoiler_entities.php';
    return;
}

if (!function_exists('hg_admin_spoiler_h')) {
    function hg_admin_spoiler_h($text): string
    {
        return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('hg_admin_spoilers_character_options_html')) {
    function hg_admin_spoilers_character_options_html(
        array $characters,
        array $characterLabels,
        int $selectedId = 0,
        string $placeholder = '— Selecciona —',
        bool $includeAll = false,
        int $excludeId = 0
    ): string {
        $html = '';
        if ($includeAll) {
            $html .= '<option value="0"' . ($selectedId === 0 ? ' selected' : '') . '>Todos los personajes</option>';
        } else {
            $html .= '<option value="">' . hg_admin_spoiler_h($placeholder) . '</option>';
        }
        foreach ($characters as $character) {
            $id = (int)($character['id'] ?? 0);
            if ($id <= 0 || $id === $excludeId) continue;
            $label = $characterLabels[$id] ?? hg_spoilers_admin_character_label($character);
            $html .= '<option value="' . $id . '"' . ($id === $selectedId ? ' selected' : '') . '>'
                . hg_admin_spoiler_h($label) . '</option>';
        }
        return $html;
    }
}

if (!function_exists('hg_admin_spoilers_confirm_attrs')) {
    function hg_admin_spoilers_confirm_attrs(string $title, string $message, string $label, bool $danger): string
    {
        return ' data-confirm-title="' . hg_admin_spoiler_h($title) . '"'
            . ' data-confirm-message="' . hg_admin_spoiler_h($message) . '"'
            . ' data-confirm-label="' . hg_admin_spoiler_h($label) . '"'
            . ' data-confirm-danger="' . ($danger ? '1' : '0') . '"';
    }
}

if (!function_exists('hg_admin_spoilers_render_layers_panel')) {
    function hg_admin_spoilers_render_layers_panel(array $ctx): string
    {
        $layers = $ctx['layers'] ?? [];
        $labels = $ctx['characterLabels'] ?? [];
        $shortLabels = $ctx['characterShortLabels'] ?? [];
        $metaLabels = $ctx['characterMetaLabels'] ?? [];
        $characterId = (int)($ctx['characterId'] ?? 0);
        ob_start(); ?>
<h3>Capas registradas<?= $characterId > 0 ? ' para este personaje' : '' ?></h3>
<table class="table adm-spoilers-layers-table">
    <thead><tr><th>Personaje</th><th>Revelación</th><th>Estado</th><th>Acciones</th></tr></thead>
    <tbody>
        <?php if (!$layers): ?>
            <tr><td colspan="4">Todavía no hay capas registradas.</td></tr>
        <?php else: ?>
            <?php foreach ($layers as $layer): ?>
                <?php
                $entityId = (int)($layer['entity_id'] ?? 0);
                $characterLabel = $labels[$entityId] ?? (string)($layer['character_name'] ?? ('#' . $entityId));
                $characterShortLabel = $shortLabels[$entityId] ?? (string)($layer['character_name'] ?? ('#' . $entityId));
                $characterMetaLabel = $metaLabels[$entityId] ?? '';
                ?>
                <tr>
                    <td>
                        <div class="adm-spoiler-character-cell" title="<?= hg_admin_spoiler_h($characterLabel) ?>">
                            <div class="adm-spoiler-character-name"><?= hg_admin_spoiler_h($characterShortLabel) ?></div>
                            <?php if ($characterMetaLabel !== ''): ?>
                                <div class="adm-spoiler-character-meta"><?= hg_admin_spoiler_h($characterMetaLabel) ?></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= hg_admin_spoiler_h($layer['title']) ?></td>
                    <td><?= !empty($layer['is_published']) ? 'Publicada' : 'Oculta' ?></td>
                    <td class="adm-spoiler-actions"><a class="btn" data-spoiler-edit="<?= (int)$layer['id'] ?>" href="/talim?s=admin_spoilers&amp;edit=<?= (int)$layer['id'] ?>">Editar / ver relaciones</a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
<?php return (string)ob_get_clean();
    }
}

if (!function_exists('hg_admin_spoilers_render_field_visibility_inner')) {
    function hg_admin_spoilers_render_field_visibility_inner(array $ctx): string
    {
        $editing = $ctx['editing'] ?? null;
        $textFields = $ctx['textFields'] ?? [];
        $csrf = (string)($ctx['csrf'] ?? '');
        if (!$editing) return '<p class="adm-color-muted">Guarda la capa para gestionar sus campos de texto.</p>';
        ob_start(); ?>
<h4>Visibilidad de los campos de texto guardados</h4>
<p class="adm-color-muted">Cada campo se publica u oculta por separado. Publicar un campo requiere que la capa también esté publicada.</p>
<?php if (!$textFields): ?>
<p>Todavía no hay campos de texto guardados en esta capa.</p>
<?php else: ?>
<table class="table">
    <thead><tr><th>Clave</th><th>Etiqueta</th><th>Estado</th><th>Acción</th></tr></thead>
    <tbody>
    <?php foreach ($textFields as $field): ?>
        <?php
        $isPublished = !empty($field['is_published']);
        $fieldLabel = (string)($field['field_label'] ?? $field['field_key'] ?? '');
        $confirmTitle = $isPublished ? 'Ocultar campo de texto' : 'Publicar campo de texto';
        $confirmMessage = $isPublished
            ? '¿Confirmas ocultar el campo «' . $fieldLabel . '»?'
            : '¿Confirmas publicar el campo «' . $fieldLabel . '»?';
        $confirmLabel = $isPublished ? 'Ocultar campo' : 'Publicar campo';
        ?>
        <tr>
            <td><?= hg_admin_spoiler_h($field['field_key']) ?></td>
            <td><?= hg_admin_spoiler_h($field['field_label']) ?></td>
            <td><?= $isPublished ? 'Publicado' : 'Oculto' ?></td>
            <td>
                <form method="post" data-spoiler-form="1"<?= hg_admin_spoilers_confirm_attrs($confirmTitle, $confirmMessage, $confirmLabel, $isPublished) ?>>
                    <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
                    <input type="hidden" name="layer_id" value="<?= (int)$editing['id'] ?>">
                    <input type="hidden" name="field_id" value="<?= (int)$field['id'] ?>">
                    <input type="hidden" name="action" value="<?= $isPublished ? 'unpublish_field' : 'publish_field' ?>">
                    <button class="btn <?= $isPublished ? 'btn-red' : 'btn-green' ?>" type="submit"><?= $isPublished ? 'Ocultar campo' : 'Publicar campo' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
<?php return (string)ob_get_clean();
    }
}

if (!function_exists('hg_admin_spoilers_render_layer_state_inner')) {
    function hg_admin_spoilers_render_layer_state_inner(array $ctx): string
    {
        $editing = $ctx['editing'] ?? null;
        $csrf = (string)($ctx['csrf'] ?? '');
        if (!$editing) return '';
        $isPublished = !empty($editing['is_published']);
        $publishTitle = $isPublished ? 'Retirar capa' : 'Publicar capa';
        $publishMessage = $isPublished
            ? '¿Confirmas retirar esta capa de todas las superficies públicas?'
            : '¿Confirmas publicar esta capa para todos los lectores? Los elementos que sigan ocultos no se mostrarán.';
        $publishLabel = $isPublished ? 'Volver a ocultar' : 'Publicar revelación';
        ob_start(); ?>
<h3>Estado editorial</h3>
<p>Esta capa está <strong><?= $isPublished ? 'PUBLICADA' : 'OCULTA' ?></strong>. Publicar la capa no publica automáticamente sus campos ni relaciones: cada elemento conserva su propio estado.</p>
<form method="post" data-spoiler-form="1"<?= hg_admin_spoilers_confirm_attrs($publishTitle, $publishMessage, $publishLabel, $isPublished) ?>>
    <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
    <input type="hidden" name="layer_id" value="<?= (int)$editing['id'] ?>">
    <input type="hidden" name="action" value="<?= $isPublished ? 'unpublish' : 'publish' ?>">
    <button class="btn <?= $isPublished ? 'btn-red' : 'btn-green' ?>" type="submit"><?= $publishLabel ?></button>
</form>
<form method="post" data-spoiler-form="1"<?= hg_admin_spoilers_confirm_attrs('Borrar capa completa', 'Esta acción borrará permanentemente la capa, sus relaciones, campos de texto e historial. ¿Continuar?', 'Borrar capa', true) ?>>
    <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
    <input type="hidden" name="action" value="delete_layer">
    <input type="hidden" name="layer_id" value="<?= (int)$editing['id'] ?>">
    <button class="btn btn-red" type="submit">Borrar capa completa</button>
</form>
<?php return (string)ob_get_clean();
    }
}

if (!function_exists('hg_admin_spoilers_render_history_inner')) {
    function hg_admin_spoilers_render_history_inner(array $ctx): string
    {
        $history = $ctx['history'] ?? [];
        ob_start(); ?>
<h3>Historial de publicación</h3>
<?php if (!$history): ?>
<p class="adm-color-muted">Sin movimientos registrados.</p>
<?php else: ?>
<table class="table"><thead><tr><th>Evento</th><th>Ámbito</th><th>Administrador</th><th>Fecha</th></tr></thead><tbody>
<?php foreach ($history as $event): ?>
    <?php
    $historySubjectType = (string)($event['subject_type'] ?? '');
    $historySubjectId = (int)($event['subject_id'] ?? 0);
    if ($historySubjectType === 'field') $historySubjectLabel = 'Campo #' . $historySubjectId;
    elseif ($historySubjectType === 'relation') $historySubjectLabel = 'Relación #' . $historySubjectId;
    elseif ($historySubjectType === 'layer') $historySubjectLabel = 'Capa';
    else $historySubjectLabel = '—';
    ?>
    <tr><td><?= hg_admin_spoiler_h($event['event'] ?? '') ?></td><td><?= hg_admin_spoiler_h($historySubjectLabel) ?></td><td><?= hg_admin_spoiler_h($event['actor'] ?? '') ?></td><td><?= hg_admin_spoiler_h($event['created_at'] ?? '') ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php return (string)ob_get_clean();
    }
}

if (!function_exists('hg_admin_spoilers_render_relations_inner')) {
    function hg_admin_spoilers_render_relations_inner(array $ctx): string
    {
        $editing = $ctx['editing'] ?? null;
        $relations = $ctx['relations'] ?? [];
        $labels = $ctx['characterLabels'] ?? [];
        $shortLabels = $ctx['characterShortLabels'] ?? [];
        $metaLabels = $ctx['characterMetaLabels'] ?? [];
        $csrf = (string)($ctx['csrf'] ?? '');
        if (!$editing) return '';
        ob_start(); ?>
<?php if (!$relations): ?>
<p class="adm-color-muted">Esta capa todavía no tiene relaciones.</p>
<?php else: ?>
<table class="table adm-spoilers-relations-table"><thead><tr><th>Destino</th><th>Relación</th><th>Descripción</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
<?php foreach ($relations as $relation): ?>
    <?php
    $relationId = (int)($relation['id'] ?? 0);
    $targetId = (int)($relation['target_id'] ?? 0);
    $targetLabel = $labels[$targetId] ?? (string)($relation['target_name'] ?? ('#' . $targetId));
    $targetShortLabel = $shortLabels[$targetId] ?? (string)($relation['target_name'] ?? ('#' . $targetId));
    $targetMetaLabel = $metaLabels[$targetId] ?? '';
    $relationIsPublished = !empty($relation['is_published']);
    $relationType = (string)($relation['relation_type'] ?? '');
    $relationVisibilityTitle = $relationIsPublished ? 'Ocultar relación' : 'Publicar relación';
    $relationVisibilityMessage = $relationIsPublished
        ? '¿Confirmas ocultar la relación «' . $relationType . '» con «' . $targetLabel . '»?'
        : '¿Confirmas publicar la relación «' . $relationType . '» con «' . $targetLabel . '»?';
    $relationVisibilityLabel = $relationIsPublished ? 'Ocultar relación' : 'Publicar relación';
    ?>
    <tr>
        <td>
            <div class="adm-spoiler-character-cell" title="<?= hg_admin_spoiler_h($targetLabel) ?>">
                <div class="adm-spoiler-character-name"><?= hg_admin_spoiler_h($targetShortLabel) ?></div>
                <?php if ($targetMetaLabel !== ''): ?>
                    <div class="adm-spoiler-character-meta"><?= hg_admin_spoiler_h($targetMetaLabel) ?></div>
                <?php endif; ?>
            </div>
        </td>
        <td><?= hg_admin_spoiler_h($relation['relation_type']) ?></td>
        <td><?= hg_admin_spoiler_h($relation['description']) ?></td>
        <td><?= $relationIsPublished ? 'Publicada' : 'Oculta' ?></td>
        <td class="adm-spoiler-actions">
            <form method="post" data-spoiler-form="1"<?= hg_admin_spoilers_confirm_attrs($relationVisibilityTitle, $relationVisibilityMessage, $relationVisibilityLabel, $relationIsPublished) ?>>
                <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
                <input type="hidden" name="action" value="<?= $relationIsPublished ? 'unpublish_relation' : 'publish_relation' ?>">
                <input type="hidden" name="layer_id" value="<?= (int)$editing['id'] ?>">
                <input type="hidden" name="relation_id" value="<?= $relationId ?>">
                <button class="btn <?= $relationIsPublished ? 'btn-red' : 'btn-green' ?>" type="submit"><?= $relationVisibilityLabel ?></button>
            </form>
            <form method="post" data-spoiler-form="1"<?= hg_admin_spoilers_confirm_attrs('Eliminar relación', '¿Confirmas eliminar la relación «' . $relationType . '» con «' . $targetLabel . '»?', 'Eliminar relación', true) ?>>
                <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
                <input type="hidden" name="action" value="delete_relation">
                <input type="hidden" name="layer_id" value="<?= (int)$editing['id'] ?>">
                <input type="hidden" name="relation_id" value="<?= $relationId ?>">
                <button class="btn btn-red" type="submit">Eliminar</button>
            </form>
        </td>
    </tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
<?php return (string)ob_get_clean();
    }
}

if (!function_exists('hg_admin_spoilers_render_relation_form_inner')) {
    function hg_admin_spoilers_render_relation_form_inner(array $ctx): string
    {
        $editing = $ctx['editing'] ?? null;
        $characters = $ctx['characters'] ?? [];
        $labels = $ctx['characterLabels'] ?? [];
        $characterId = (int)($ctx['characterId'] ?? 0);
        $csrf = (string)($ctx['csrf'] ?? '');
        if (!$editing) return '';
        ob_start(); ?>
<form method="post" data-spoiler-form="1" id="spoiler-relation-form-el">
    <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
    <input type="hidden" name="action" value="add_relation">
    <input type="hidden" name="layer_id" value="<?= (int)$editing['id'] ?>">
    <label>Personaje relacionado
        <select class="select spoiler-character-select" name="target_id" id="spoiler-relation-target" required data-placeholder="Buscar personaje...">
            <?= hg_admin_spoilers_character_options_html($characters, $labels, 0, '— Selecciona —', false, $characterId) ?>
        </select>
    </label>
    <label>Tipo de relación
        <input class="inp" type="text" name="relation_type" maxlength="100" required placeholder="Alianza, parentesco, enemistad…">
    </label>
    <label>Etiqueta
        <select class="select" name="tag">
            <option value="">Sin etiqueta</option>
            <option value="familia">Familia</option>
            <option value="amistad">Amistad</option>
            <option value="alianza">Alianza</option>
            <option value="conflicto">Conflicto</option>
        </select>
    </label>
    <label>Flechas
        <select class="select" name="arrows">
            <option value="to">Origen a destino</option>
            <option value="from">Destino a origen</option>
            <option value="to,from">Ambas direcciones</option>
            <option value="">Sin flechas</option>
        </select>
    </label>
    <label>Importancia (0-10)
        <input class="inp" type="number" name="importance" value="1" min="0" max="10">
    </label>
    <label>Descripción
        <textarea class="ta" name="description" rows="3"></textarea>
    </label>
    <button class="btn btn-green" type="submit">Añadir relación oculta</button>
</form>
<?php return (string)ob_get_clean();
    }
}

if (!function_exists('hg_admin_spoilers_render_editor_panel')) {
    function hg_admin_spoilers_render_editor_panel(array $ctx): string
    {
        $editing = $ctx['editing'] ?? null;
        $characterId = (int)($ctx['characterId'] ?? 0);
        $characters = $ctx['characters'] ?? [];
        $labels = $ctx['characterLabels'] ?? [];
        $textFields = $ctx['textFields'] ?? [];
        $csrf = (string)($ctx['csrf'] ?? '');
        $ownerLabel = $labels[$characterId] ?? ('#' . $characterId);
        ob_start(); ?>
<h3><?= $editing ? 'Editar capa #' . (int)$editing['id'] : 'Nueva capa oculta' ?></h3>
<form method="post" data-spoiler-form="1" id="spoiler-layer-form">
    <input type="hidden" name="csrf" value="<?= hg_admin_spoiler_h($csrf) ?>">
    <input type="hidden" name="action" value="save_layer">
    <input type="hidden" name="layer_id" value="<?= (int)($editing['id'] ?? 0) ?>">
    <?php if ($editing): ?>
        <p>Personaje: <strong><?= hg_admin_spoiler_h($ownerLabel) ?></strong></p>
        <input type="hidden" name="character_id" value="<?= $characterId ?>">
    <?php else: ?>
        <label>Personaje
            <select class="select spoiler-character-select" name="character_id" id="spoiler-layer-character" required data-placeholder="Buscar personaje...">
                <?= hg_admin_spoilers_character_options_html($characters, $labels, $characterId, '— Selecciona —') ?>
            </select>
        </label>
    <?php endif; ?>
    <label>Título de la revelación
        <input class="inp" type="text" name="title" maxlength="190" required value="<?= hg_admin_spoiler_h($editing['title'] ?? '') ?>" placeholder="Título que verá el lector tras la publicación">
    </label>
    <label>Texto adicional (texto plano; se respetan saltos de línea)
        <textarea class="ta" name="content_text" rows="10"><?= hg_admin_spoiler_h($editing['content_text'] ?? '') ?></textarea>
    </label>
    <h4>Campos de texto adicionales</h4>
    <p class="adm-color-muted">Bloques opcionales, ordenados y con visibilidad independiente. Al guardar este formulario se reemplazan los campos y todos nacen ocultos; publícalos después uno a uno si deben ser visibles.</p>
    <div id="spoiler-text-fields">
    <?php foreach ($textFields as $field): ?>
        <div class="spoiler-text-field">
            <label>Clave <input class="inp" type="text" name="text_field_key[]" maxlength="64" pattern="[a-z0-9_]+" required value="<?= hg_admin_spoiler_h($field['field_key']) ?>"></label>
            <label>Etiqueta <input class="inp" type="text" name="text_field_label[]" maxlength="190" required value="<?= hg_admin_spoiler_h($field['field_label']) ?>"></label>
            <label>Contenido<textarea class="ta" name="text_field_content[]" rows="5"><?= hg_admin_spoiler_h($field['content_text']) ?></textarea></label>
            <p class="adm-color-muted">Estado actual: <?= !empty($field['is_published']) ? 'publicado' : 'oculto' ?>. Guardar este formulario lo volverá a ocultar.</p>
        </div>
    <?php endforeach; ?>
    </div>
    <button class="btn" type="button" onclick="hgAddSpoilerTextField()">Añadir campo de texto</button>
    <p class="adm-color-muted">No pegues aquí información ya pública. Un elemento oculto nunca se muestra al lector aunque su capa esté publicada.</p>
    <button class="btn btn-green" type="submit"><?= $editing ? 'Guardar texto' : 'Crear capa oculta' ?></button>
</form>
<?php if ($editing): ?>
<div id="spoiler-text-visibility"><?= hg_admin_spoilers_render_field_visibility_inner($ctx) ?></div>
<div id="spoiler-layer-state"><?= hg_admin_spoilers_render_layer_state_inner($ctx) ?></div>
<div id="spoiler-history"><?= hg_admin_spoilers_render_history_inner($ctx) ?></div>
<hr>
<h3>Relaciones de esta capa</h3>
<p class="adm-color-muted">Origen: <?= hg_admin_spoiler_h($ownerLabel) ?>. Cada relación tiene visibilidad propia y solo aparece en la web cuando la capa y la relación están publicadas. No se duplican en las relaciones públicas existentes.</p>
<div id="spoiler-relations-list"><?= hg_admin_spoilers_render_relations_inner($ctx) ?></div>
<div id="spoiler-relation-form"><?= hg_admin_spoilers_render_relation_form_inner($ctx) ?></div>
<?php endif; ?>
<?php return (string)ob_get_clean();
    }
}

$isAjaxRequest = hg_admin_is_ajax_request();

if (!hg_spoilers_admin_schema_ready($link)) {
    if ($isAjaxRequest) {
        hg_admin_json_error('El módulo todavía no está habilitado: faltan las tablas o columnas de spoilers.', 503, ['schema' => 'missing']);
    }
    admin_panel_open('Revelaciones', '');
    echo '<p>El módulo todavía no está habilitado: faltan las tablas de spoilers o su esquema es incompatible.</p>';
    echo '<p>Por seguridad, el administrador no puede guardar ni publicar capas hasta completar la migración verificada del issue #72.</p>';
    admin_panel_close();
    return;
}

$csrfKey = 'csrf_admin_spoilers';
$csrf = hg_admin_ensure_csrf_token($csrfKey);
$flash = [];
$postedAction = '';
$ajaxMessage = '';
$characterId = max(0, (int)hg_request_query_param($hgRequest, 'character'));
$editId = max(0, (int)hg_request_query_param($hgRequest, 'edit'));
$postedTextFields = static function (array $request): array {
    $keys = is_array($request['body']['text_field_key'] ?? null) ? $request['body']['text_field_key'] : [];
    $labels = is_array($request['body']['text_field_label'] ?? null) ? $request['body']['text_field_label'] : [];
    $texts = is_array($request['body']['text_field_content'] ?? null) ? $request['body']['text_field_content'] : [];
    $fields = [];
    foreach ($keys as $index => $key) $fields[] = ['field_key' => $key, 'field_label' => $labels[$index] ?? '', 'content_text' => $texts[$index] ?? '', 'sort_order' => $index];
    return $fields;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = hg_admin_extract_csrf_token(['csrf' => hg_request_body_value($hgRequest, 'csrf')]);
    if (!hg_admin_csrf_valid($token, $csrfKey)) {
        if ($isAjaxRequest) {
            hg_admin_json_error('CSRF inválido. Recarga el editor.', 403, ['csrf' => 'invalid']);
        }
        $flash[] = ['ok' => false, 'message' => 'CSRF inválido. Recarga el editor.'];
    } else {
        $action = hg_request_body_value($hgRequest, 'action');
        $postedAction = $action;
        $layerId = max(0, (int)hg_request_body_param($hgRequest, 'layer_id'));
        if ($action === 'hide_entity' || $action === 'publish_entity') {
            $targetId = max(0, (int)hg_request_body_param($hgRequest, 'entity_id'));
            $ok = hg_spoilers_entity_set_public($link, 'character', $targetId, $action === 'publish_entity', hg_spoilers_admin_actor());
            $result = ['ok'=>$ok, 'message'=>$ok ? 'Visibilidad del personaje actualizada.' : 'No se pudo actualizar la visibilidad.'];
        } elseif ($action === 'save_layer') {
            $result = hg_spoilers_admin_save_layer(
                $link,
                $layerId,
                max(0, (int)hg_request_body_param($hgRequest, 'character_id')),
                hg_request_body_value($hgRequest, 'title'),
                hg_request_body_value($hgRequest, 'content_text'),
                $postedTextFields($hgRequest)
            );
            if (!empty($result['ok'])) {
                $editId = (int)$result['id'];
                $characterId = (int)$result['character_id'];
            }
        } elseif ($action === 'publish' || $action === 'unpublish') {
            $result = hg_spoilers_admin_publish($link, $layerId, $action === 'publish');
            if (!empty($result['ok'])) {
                $characterId = (int)$result['character_id'];
                $editId = $layerId;
            }
        } elseif ($action === 'add_relation') {
            $result = hg_spoilers_admin_add_relation(
                $link,
                $layerId,
                max(0, (int)hg_request_body_param($hgRequest, 'target_id')),
                hg_request_body_value($hgRequest, 'relation_type'),
                hg_request_body_value($hgRequest, 'tag'),
                (int)hg_request_body_param($hgRequest, 'importance'),
                hg_request_body_value($hgRequest, 'description'),
                hg_request_body_value($hgRequest, 'arrows')
            );
            if (!empty($result['ok'])) {
                $characterId = (int)$result['character_id'];
                $editId = $layerId;
            }
        } elseif ($action === 'delete_relation') {
            $result = hg_spoilers_admin_delete_relation(
                $link,
                $layerId,
                max(0, (int)hg_request_body_param($hgRequest, 'relation_id'))
            );
            if (!empty($result['ok'])) {
                $characterId = (int)$result['character_id'];
                $editId = $layerId;
            }
        } elseif ($action === 'publish_field' || $action === 'unpublish_field') {
            $result = hg_spoilers_admin_set_text_field_visibility(
                $link,
                $layerId,
                max(0, (int)hg_request_body_param($hgRequest, 'field_id')),
                $action === 'publish_field'
            );
            if (!empty($result['ok'])) {
                $characterId = (int)$result['character_id'];
                $editId = $layerId;
            }
        } elseif ($action === 'publish_relation' || $action === 'unpublish_relation') {
            $result = hg_spoilers_admin_set_relation_visibility(
                $link,
                $layerId,
                max(0, (int)hg_request_body_param($hgRequest, 'relation_id')),
                $action === 'publish_relation'
            );
            if (!empty($result['ok'])) {
                $characterId = (int)$result['character_id'];
                $editId = $layerId;
            }
        } elseif ($action === 'delete_layer') {
            $result = hg_spoilers_admin_delete_layer($link, $layerId);
            if (!empty($result['ok'])) {
                $characterId = (int)$result['character_id'];
                $editId = 0;
            }
        } else {
            $result = ['ok' => false, 'message' => 'Operación desconocida.'];
        }

        if ($isAjaxRequest) {
            if (empty($result['ok'])) {
                hg_admin_json_error(
                    (string)($result['message'] ?? 'No se pudo completar la operación.'),
                    422,
                    [],
                    ['action' => $postedAction]
                );
            }
            $ajaxMessage = (string)($result['message'] ?? 'Operación completada.');
        } else {
            $flash[] = $result;
        }
    }
}

$editing = $editId > 0 ? hg_spoilers_admin_get($link, $editId) : null;
if ($editing) $characterId = (int)$editing['entity_id'];
$characters = hg_spoilers_admin_characters($link);
$characterLabels = [];
$characterShortLabels = [];
$characterMetaLabels = [];
foreach ($characters as $character) {
    $characterIdForKey = (int)$character['id'];
    $characterLabels[$characterIdForKey] = hg_spoilers_admin_character_label($character);
    $characterShortLabels[$characterIdForKey] = hg_spoilers_admin_character_short_label($character);
    $characterMetaLabels[$characterIdForKey] = hg_spoilers_admin_character_meta_label($character);
}
$layers = hg_spoilers_admin_list($link, $characterId);
$relations = $editing ? hg_spoilers_admin_list_relations($link, (int)$editing['id']) : [];
$textFields = $editing ? hg_spoilers_admin_list_text_fields($link, (int)$editing['id']) : [];
$history = $editing ? hg_spoilers_admin_history($link, (int)$editing['id']) : [];
$ctx = [
    'csrf' => $csrf,
    'editing' => $editing,
    'characterId' => $characterId,
    'characters' => $characters,
    'characterLabels' => $characterLabels,
    'characterShortLabels' => $characterShortLabels,
    'characterMetaLabels' => $characterMetaLabels,
    'textFields' => $textFields,
    'relations' => $relations,
    'history' => $history,
    'layers' => $layers,
];

if ($isAjaxRequest) {
    $fragments = [];
    if ($postedAction === 'save_layer' || $postedAction === 'delete_layer') {
        $fragments['editor'] = hg_admin_spoilers_render_editor_panel($ctx);
        $fragments['layers'] = hg_admin_spoilers_render_layers_panel($ctx);
    } elseif ($postedAction !== '') {
        if ($editing) {
            $fragments['layer_state'] = hg_admin_spoilers_render_layer_state_inner($ctx);
            $fragments['text_visibility'] = hg_admin_spoilers_render_field_visibility_inner($ctx);
            $fragments['relations'] = hg_admin_spoilers_render_relations_inner($ctx);
            $fragments['history'] = hg_admin_spoilers_render_history_inner($ctx);
            if ($postedAction === 'add_relation') {
                $fragments['relation_form'] = hg_admin_spoilers_render_relation_form_inner($ctx);
            }
        }
        $fragments['layers'] = hg_admin_spoilers_render_layers_panel($ctx);
    } else {
        $fragments['editor'] = hg_admin_spoilers_render_editor_panel($ctx);
        $fragments['layers'] = hg_admin_spoilers_render_layers_panel($ctx);
    }
    hg_admin_json_success([
        'fragments' => $fragments,
        'edit_id' => $editId,
        'character_id' => $characterId,
        'posted_action' => $postedAction,
    ], $postedAction !== '' ? $ajaxMessage : 'Listado actualizado.');
}

$characterLayoutCss = '/assets/css/pages/admin-characters-layout.css';
$characterLayoutVersion = @filemtime($_SERVER['DOCUMENT_ROOT'] . $characterLayoutCss) ?: '1';
admin_panel_open('Revelaciones / Spoilers', '<a class="btn" data-spoiler-reset="1" href="/talim?s=admin_spoilers">Todas las capas</a>');
?>
<p><a class="btn" href="/talim?s=admin_spoilers&amp;kind=map_poi">Capas de otros dominios</a></p>
<link rel="stylesheet" href="/assets/vendor/select2/select2.min.4.1.0.css">
<link rel="stylesheet" href="<?= hg_admin_spoiler_h($characterLayoutCss) ?>?v=<?= hg_admin_spoiler_h((string)$characterLayoutVersion) ?>">
<p class="adm-color-muted">Estas capas son independientes de la biografía pública. La capa actúa como contenedor editorial: el lector solo recibe un campo de texto o una relación cuando <strong>la capa está publicada</strong> y <strong>ese elemento está publicado</strong>. Las capas, campos y relaciones nuevas nacen <strong>ocultos</strong>. Este editor es la única superficie que muestra también el contenido oculto.</p>

<?php foreach ($flash as $notice): ?>
    <div class="flash">
        <div class="<?= !empty($notice['ok']) ? 'ok' : 'err' ?>"><?= hg_admin_spoiler_h($notice['message'] ?? 'Error desconocido') ?></div>
    </div>
<?php endforeach; ?>

<?php
$publicationKind = 'character';
$publicationActionField = 'action';
require __DIR__ . '/../../partials/admin/spoiler_entity_publication.php';
?>
<form method="get" action="/talim" id="spoiler-filter-form" class="spoiler-s2-scope">
    <input type="hidden" name="s" value="admin_spoilers">
    <label for="spoiler-character-filter">Filtrar por personaje</label>
    <select class="select spoiler-character-select" name="character" id="spoiler-character-filter" data-placeholder="Buscar personaje...">
        <?= hg_admin_spoilers_character_options_html($characters, $characterLabels, $characterId, 'Todos los personajes', true) ?>
    </select>
    <button class="btn" type="submit">Filtrar</button>
</form>

<div id="spoiler-editor-panel" class="spoiler-s2-scope"><?= hg_admin_spoilers_render_editor_panel($ctx) ?></div>

<hr>
<div id="spoiler-layers-panel"><?= hg_admin_spoilers_render_layers_panel($ctx) ?></div>

<div class="modal-back" id="spoilerConfirmModal" role="dialog" aria-modal="true" aria-labelledby="spoilerConfirmTitle" style="display:none">
    <div class="modal adm-modal-sm">
        <h3 id="spoilerConfirmTitle">Confirmar</h3>
        <p id="spoilerConfirmText"></p>
        <div class="modal-actions">
            <button class="btn" type="button" id="spoilerConfirmCancel">Cancelar</button>
            <button class="btn btn-red" type="button" id="spoilerConfirmOk">Confirmar</button>
        </div>
    </div>
</div>
<?php
$adminHttpJs = '/assets/js/admin/admin-http.js';
$spoilerJs = '/assets/js/admin/admin-spoilers.js';
$adminHttpVersion = @filemtime($_SERVER['DOCUMENT_ROOT'] . $adminHttpJs) ?: '1';
$spoilerVersion = @filemtime($_SERVER['DOCUMENT_ROOT'] . $spoilerJs) ?: '1';
?>
<script>window.ADMIN_CSRF_TOKEN = <?= json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="/assets/vendor/jquery/jquery-3.7.1.min.js"></script>
<script src="/assets/vendor/select2/select2.min.4.1.0.js"></script>
<script src="<?= hg_admin_spoiler_h($adminHttpJs) ?>?v=<?= hg_admin_spoiler_h((string)$adminHttpVersion) ?>"></script>
<script src="<?= hg_admin_spoiler_h($spoilerJs) ?>?v=<?= hg_admin_spoiler_h((string)$spoilerVersion) ?>"></script>
<?php admin_panel_close(); ?>
