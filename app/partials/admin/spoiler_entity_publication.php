<?php
/** Included exclusively by the authenticated spoiler editor, after its CSRF setup. */
if (!in_array($publicationKind, hg_spoilers_entity_publication_kinds(), true)) return;
$publicationH = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$publicationPage = max(1, min(10000, (int)hg_request_query_param($hgRequest, 'visibility_page')));
$publicationRows = hg_spoilers_entity_admin_states($link, $publicationKind, ($publicationPage-1)*200);
// Preserve old explicit history URLs (and a no-JS fallback), without loading history for every list.
$publicationHistoryId = filter_var(hg_request_query_param($hgRequest, 'visibility_entity'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
$publicationHistory = $publicationHistoryId === false ? null : hg_spoilers_entity_admin_publication_history($link, $publicationKind, $publicationHistoryId);
$publicationUrl = '/talim?s=admin_spoilers&kind=' . rawurlencode($publicationKind);
?>
<details open>
<summary>Visibilidad de las entidades completas</summary>
<p>El estado editorial propio se conserva al editar capas. La visibilidad efectiva exige una crónica pública para sus temporadas y una temporada pública para sus episodios. Las entidades nuevas son públicas hasta una decisión explícita de ocultación; sus capas y campos nacen ocultos.</p>
<p>Las referencias en textos libres, multimedia y foro externo requieren revisión editorial antes de ocultar una entidad.</p>
<a class="btn" href="<?= $publicationH($publicationUrl . '&visibility_entity=0') ?>" data-entity-visibility-history="<?= $publicationH($publicationKind) ?>" data-entity-id="0" aria-haspopup="dialog">Historial reciente</a>
<?php if ($publicationRows === null): ?>
<p>No se puede consultar el esquema de publicación. Completa la migración antes de gestionar la visibilidad.</p>
<?php else: ?>
<table class="table">
<thead><tr><th>Entidad</th><th>Estado propio</th><th>Visibilidad efectiva</th><th>Acciones</th></tr></thead>
<tbody>
<?php foreach (array_slice($publicationRows, 0, 200) as $publicationRow): ?>
<tr>
<td><?= $publicationH($publicationRow['label']) ?> (#<?= (int)$publicationRow['id'] ?>)</td>
<td><?= $publicationRow['editorial_public'] ? 'Publicada' : 'Oculta' ?></td>
<td><?= $publicationRow['inherited_hidden'] ? 'Oculta por ' . ($publicationRow['inherited_from'] === 'chronicle' ? 'crónica' : 'temporada') : ($publicationRow['effective_public'] ? 'Visible' : 'Oculta') ?></td>
<td>
<form method="post" action="<?= $publicationH($publicationUrl . '&visibility_page=' . $publicationPage) ?>">
<input type="hidden" name="csrf" value="<?= $publicationH($csrf) ?>">
<input type="hidden" name="entity_id" value="<?= (int)$publicationRow['id'] ?>">
<input type="hidden" name="<?= $publicationH($publicationActionField) ?>" value="<?= $publicationRow['editorial_public'] ? 'hide_entity' : 'publish_entity' ?>">
<button class="btn" type="submit"><?= $publicationRow['editorial_public'] ? 'Ocultar entidad' : 'Publicar entidad' ?></button>
<a class="btn" href="<?= $publicationH($publicationUrl . '&visibility_entity=' . (int)$publicationRow['id']) ?>" data-entity-visibility-history="<?= $publicationH($publicationKind) ?>" data-entity-id="<?= (int)$publicationRow['id'] ?>" aria-haspopup="dialog">Historial</a>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php if ($publicationPage > 1): ?><a class="btn" href="<?= $publicationH($publicationUrl . '&visibility_page=' . ($publicationPage-1)) ?>">Anterior</a><?php endif; ?>
<?php if (count($publicationRows) > 200): ?><a class="btn" href="<?= $publicationH($publicationUrl . '&visibility_page=' . ($publicationPage+1)) ?>">Siguiente</a><?php endif; ?>
<?php endif; ?>
<?php if ($publicationHistoryId !== false): ?>
<details open data-entity-visibility-history-fallback="<?= $publicationH($publicationKind) ?>" data-entity-id="<?= $publicationHistoryId ?>">
<summary>Historial de visibilidad<?= $publicationHistoryId ? ' #' . $publicationHistoryId : ' reciente' ?></summary>
<?php if ($publicationHistory === null): ?><p>Historial no disponible.</p><?php else: ?>
<table class="table"><thead><tr><th>Entidad</th><th>Acción</th><th>Administrador</th><th>Fecha</th></tr></thead><tbody>
<?php foreach ($publicationHistory as $publicationEvent): ?>
<tr><td><?= $publicationH($publicationEvent['label']) ?> (#<?= (int)$publicationEvent['entity_id'] ?>)</td><td><?= $publicationEvent['action'] === 'hide' ? 'Ocultar' : 'Publicar' ?></td><td><?= $publicationH($publicationEvent['actor']) ?></td><td><?= $publicationH($publicationEvent['changed_at']) ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</details>
<?php endif; ?>
</details>
