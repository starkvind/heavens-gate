<?php

include_once(__DIR__ . '/../../helpers/public_response.php');
include_once(__DIR__ . '/../../helpers/character_avatar.php');
require_once(__DIR__ . '/../../domains/chronicles/scope.php');
require_once __DIR__ . '/../../domains/systems/queries.php';
require_once __DIR__ . '/../../helpers/html_sanitizer.php';
require_once __DIR__ . '/../../domains/bibliography/publication_context.php';
require_once __DIR__ . '/../../domains/systems/maneuver_availability.php';

$metaTitle = "Sistemas | Heaven's Gate";
$metaDescription = 'Sistemas móviles de Heaven\'s Gate.';
$pageSect = 'Sistemas';

if (!function_exists('hg_mobile_sys_h')) {
    function hg_mobile_sys_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('hg_mobile_sys_url')) {
    function hg_mobile_sys_url(mysqli $link, string $table, string $base, int $id): string
    {
        return $id > 0 && function_exists('pretty_url') ? pretty_url($link, $table, $base, $id) : (rtrim($base, '/') . '/' . $id);
    }
}

if (!function_exists('hg_mobile_sys_image')) {
    function hg_mobile_sys_image($value, string $fallback = 'img/system/nada.webp'): string
    {
        $img = trim((string)$value);
        return $img !== '' ? $img : $fallback;
    }
}

if (!function_exists('hg_mobile_sys_excerpt')) {
    function hg_mobile_sys_excerpt(string $text, int $max = 140): string
    {
        $text = trim(strip_tags($text));
        if ($text === '') return '';
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            return mb_strlen($text, 'UTF-8') > $max ? mb_substr($text, 0, $max, 'UTF-8') . '...' : $text;
        }
        return strlen($text) > $max ? substr($text, 0, $max) . '...' : $text;
    }
}

if (!function_exists('hg_mobile_sys_stat')) {
    function hg_mobile_sys_stat(string $label, $value): void
    {
        $text = trim((string)$value);
        if ($text === '' || $text === '0') return;
        ?>
        <div class="hg-mobile-sys-stat"><span><?= hg_mobile_sys_h($label) ?></span><strong><?= hg_mobile_sys_h($text) ?></strong></div>
        <?php
    }
}

if (!function_exists('hg_mobile_sys_section')) {
    function hg_mobile_sys_section(string $title, array $items, string $empty = ''): void
    {
        ?>
        <section class="hg-mobile-section">
            <h2><?= hg_mobile_sys_h($title) ?></h2>
            <?php if (empty($items)): ?>
                <?php if ($empty !== ''): ?><p class="hg-mobile-muted"><?= hg_mobile_sys_h($empty) ?></p><?php endif; ?>
            <?php else: ?>
                <div class="hg-mobile-sys-chip-grid" data-mobile-paginated data-mobile-search="1" data-page-size="18" data-search-placeholder="Buscar en <?= hg_mobile_sys_h($title) ?>" data-empty-text="No hay resultados.">
                    <?php foreach ($items as $item): ?>
                        <a class="hg-mobile-sys-chip" href="<?= hg_mobile_sys_h($item['href'] ?? '#') ?>" data-mobile-item data-mobile-search="<?= hg_mobile_sys_h($item['search'] ?? $item['label'] ?? '') ?>">
                            <strong><?= hg_mobile_sys_h($item['label'] ?? '') ?></strong>
                            <?php if (trim((string)($item['meta'] ?? '')) !== ''): ?><span><?= hg_mobile_sys_h($item['meta']) ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }
}

if (!isset($link) || !($link instanceof mysqli)) {
    hg_public_log_error('mobile_systems', 'missing DB connection');
    hg_public_render_error('Sistemas no disponibles', 'No se pudo cargar Sistemas.');
    return;
}
mysqli_set_charset($link, 'utf8mb4');

$route = hg_request_route($hgRequest);
if ($route === '') $route = 'listasistemas';

if ($route === 'listasistemas') {
    $systems = hg_systems_fetch_catalog($link);
    if ($systems === false) {
        hg_public_log_error('mobile_systems', 'list query failed: ' . mysqli_error($link));
        $systems = [];
    }
    ?>
    <section class="hg-mobile-section">
        <h1>Sistemas</h1>
        <p class="hg-mobile-muted"><?= number_format(count($systems), 0, ',', '.') ?> sistemas</p>
    </section>
    <section class="hg-mobile-section">
        <div class="hg-mobile-card-list hg-mobile-sys-list" data-mobile-paginated data-mobile-search="1" data-page-size="20" data-search-placeholder="Buscar sistema u origen" data-empty-text="No hay sistemas con ese filtro.">
            <?php foreach ($systems as $system): ?>
                <?php
                    $id = (int)($system['system_id'] ?? 0);
                    $name = trim((string)($system['system_name'] ?? ''));
                    $origin = trim((string)($system['system_origin'] ?? ''));
                    $desc = hg_mobile_sys_excerpt((string)($system['system_description'] ?? ''));
                    $search = trim($name . ' ' . $origin . ' ' . $desc);
                ?>
                <a class="hg-mobile-card hg-mobile-sys-card" href="<?= hg_mobile_sys_h(hg_mobile_sys_url($link, 'dim_systems', '/systems', $id)) ?>" data-mobile-item data-mobile-search="<?= hg_mobile_sys_h($search) ?>">
                    <img src="<?= hg_mobile_sys_h(hg_mobile_sys_image($system['system_img'] ?? '')) ?>" alt="">
                    <span class="hg-mobile-sys-card-main">
                        <strong><?= hg_mobile_sys_h($name !== '' ? $name : ('#' . $id)) ?></strong>
                        <span><?= hg_mobile_sys_h(trim($origin . ((int)($system['system_forms'] ?? 0) === 1 ? ' | Formas' : ''))) ?></span>
                        <?php if ($desc !== ''): ?><small><?= hg_mobile_sys_h($desc) ?></small><?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return;
}

if ($route === 'sistemas') {
    $systemId = hg_systems_resolve_id($link, 'dim_systems', hg_request_param($hgRequest, 'system'));
    if ($systemId <= 0) {
        hg_public_render_not_found('Sistema no encontrado', 'El sistema solicitado no existe.');
        return;
    }

    $system = hg_systems_fetch_system($link, $systemId);
    if (!$system) {
        hg_public_render_not_found('Sistema no encontrado', 'El sistema solicitado no existe.');
        return;
    }

    $name = trim((string)($system['name'] ?? ''));
    $description = hg_render_rich_html((string)($system['description'] ?? ''));
    $metaTitle = $name . " | Sistemas | Heaven's Gate";
    $metaDescription = hg_mobile_sys_excerpt($description, 160);
    $pageTitle2 = $name;

    $forms = [];
    if ((int)($system['forms'] ?? 0) === 1) {
        $formRows = hg_systems_fetch_forms($link, $systemId);
        if ($formRows === false) $formRows = [];
        foreach ($formRows as $row) {
            $forms[] = [
                'label' => (string)($row['form'] ?? ''),
                'meta' => (string)($row['breed_name'] ?? ''),
                'href' => hg_mobile_sys_url($link, 'dim_forms', '/systems/form', (int)($row['id'] ?? 0)),
            ];
        }
    }

    $sections = [
        ['Razas', 'dim_breeds', '/systems/breeds'],
        ['Auspicios', 'dim_auspices', '/systems/auspices'],
        ['Tribus', 'dim_tribes', '/systems/tribes'],
    ];
    $sectionRows = [];
    foreach ($sections as $def) {
        [$label, $table, $base] = $def;
        $rows = hg_systems_fetch_detail_rows($link, $table, $systemId);
        if ($rows === false) $rows = [];
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'label' => (string)($row['name'] ?? ''),
                'href' => hg_mobile_sys_url($link, $table, $base, (int)($row['id'] ?? 0)),
            ];
        }
        $sectionRows[$label] = $items;
    }

    $misc = [];
    $miscRows = hg_systems_fetch_misc($link, $name, $name);
    if ($miscRows === false) $miscRows = [];
    foreach ($miscRows as $row) {
        $misc[] = [
            'label' => (string)($row['name'] ?? ''),
            'meta' => (string)($row['kind'] ?? ''),
            'href' => hg_mobile_sys_url($link, 'fact_misc_systems', '/systems/misc', (int)($row['id'] ?? 0)),
        ];
    }

    $resources = hg_systems_fetch_mobile_resources($link, $systemId);
    if ($resources === false) $resources = [];
    ?>
    <section class="hg-mobile-section">
        <a class="hg-mobile-back-link" href="/systems">Volver a sistemas</a>
    </section>
    <section class="hg-mobile-section hg-mobile-sys-detail-head">
        <img src="<?= hg_mobile_sys_h(hg_mobile_sys_image($system['image_url'] ?? '')) ?>" alt="<?= hg_mobile_sys_h($name) ?>">
        <div>
            <h1><?= hg_mobile_sys_h($name) ?></h1>
            <?php if (trim(strip_tags($description)) !== ''): ?><div class="hg-mobile-rich-body"><?= $description ?></div><?php endif; ?>
        </div>
    </section>
    <?php if (!empty($forms)) hg_mobile_sys_section('Formas', $forms); ?>
    <?php foreach ($sectionRows as $label => $rows) if (!empty($rows)) hg_mobile_sys_section($label, $rows); ?>
    <?php if (!empty($misc)) hg_mobile_sys_section('Miscelanea', $misc); ?>
    <?php if (!empty($resources)): ?>
        <section class="hg-mobile-section">
            <h2>Recursos</h2>
            <div class="hg-mobile-card-list" data-mobile-paginated data-mobile-search="1" data-page-size="12" data-search-placeholder="Buscar recurso" data-empty-text="No hay recursos con ese filtro.">
                <?php foreach ($resources as $resource): ?>
                    <article class="hg-mobile-card hg-mobile-sys-resource" data-mobile-item data-mobile-search="<?= hg_mobile_sys_h(($resource['name'] ?? '') . ' ' . ($resource['kind'] ?? '')) ?>">
                        <strong><?= hg_mobile_sys_h($resource['name'] ?? '') ?></strong>
                        <span><?= hg_mobile_sys_h($resource['kind'] ?? '') ?></span>
                        <?php if (trim(strip_tags((string)($resource['description'] ?? ''))) !== ''): ?><div class="hg-mobile-rich-body"><?= hg_render_rich_html((string)($resource['description'] ?? '')) ?></div><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php
    // Use the same effective union as the desktop System overview.
    $systemManeuvers = hg_systems_fetch_system_maneuvers_normalized($link, $systemId);
    $maneuverItems = [];
    foreach ($systemManeuvers as $maneuver) {
        $maneuverItems[] = [
            'label' => (string)($maneuver['name'] ?? ''),
            'href' => hg_mobile_sys_url($link, 'fact_combat_maneuvers', '/rules/maneuvers', (int)($maneuver['id'] ?? 0)),
        ];
    }
    if ($maneuverItems) hg_mobile_sys_section('Maniobras de combate', $maneuverItems);
    require_once __DIR__ . '/../../domains/spoilers/presentation.php';
    echo hg_spoilers_public_html($link, 'system', $systemId);
    return;
}

if ($route === 'versistdetalle') {
    $type = (int)hg_request_param($hgRequest, 'detail_type');
    $detailDef = hg_systems_table_for_detail_type($type);
    if (!$detailDef) {
        hg_public_render_not_found('Elemento no encontrado', 'El contenido solicitado no existe.');
        return;
    }

    $table = $detailDef['table'];
    $detailId = hg_systems_resolve_id($link, $table, hg_request_param($hgRequest, 'system_detail'));
    if ($detailId <= 0) {
        hg_public_render_not_found('Elemento no encontrado', 'El contenido solicitado no existe.');
        return;
    }

    $detail = hg_systems_fetch_detail($link, $type, $detailId);
    if (!$detail) {
        hg_public_render_not_found('Elemento no encontrado', 'El contenido solicitado no existe.');
        return;
    }

    $name = trim((string)($detail['name'] ?? ''));
    $systemName = trim((string)($detail['system_name'] ?? ''));
    $systemId = (int)($detail['system_id'] ?? 0);
    $detailPublication = hg_camazotz_publication_for($link, $table, $detailId,
        hg_camazotz_publication_eligible($systemId, hg_camazotz_publication_requested($hgRequest)));
    $description = hg_render_rich_html((string)($detail['description'] ?? ''));
    $image = hg_mobile_sys_image($detail['image_url'] ?? '');
    $metaTitle = $name . " | Sistemas | Heaven's Gate";
    $metaDescription = hg_mobile_sys_excerpt($description, 160);

    $stats = [];
    if ($detailPublication) {
        $stats[] = ['Publicación / versión', hg_camazotz_publication_label($detailPublication)];
        $source = hg_camazotz_historical_source($link, (int)($detail['bibliography_id'] ?? 0));
        if ($source !== '') $stats[] = ['Fuente original', $source];
    }
    $energyEntries = hg_ser_energy_entries_for_row($link, $table, $detailId, $detail, $systemName);
    if (!empty($energyEntries)) {
        foreach ($energyEntries as $entry) {
            $label = trim((string)($entry['resource_name'] ?? ''));
            $value = (int)($entry['energy_value'] ?? 0);
            if ($label !== '' && $value > 0) $stats[] = [$label . ' inicial', $value];
        }
    } elseif (isset($detail['energy']) && (int)$detail['energy'] > 0) {
        $stats[] = [hg_ser_energy_label_from_row($table, $detail, $systemName) . ' inicial', (int)$detail['energy']];
    }
    if ($type === 4) {
        if (trim((string)($detail['extra_info'] ?? '')) !== '') $stats[] = ['Info', (string)$detail['extra_info']];
        if (trim((string)($detail['energy_name'] ?? '')) !== '') $stats[] = [(string)$detail['energy_name'], (string)($detail['energy_value'] ?? '')];
    }
    if ($type === 1) {
        $nativeFormId = (int)($detail['native_form_id'] ?? 0);
        if ($nativeFormId > 0) {
            $nativeForm = hg_systems_fetch_form_identity($link, $nativeFormId);
            $nativeFormName = trim((string)($nativeForm['form'] ?? ''));
            if ($nativeFormName !== '') $stats[] = ['Forma natal', $nativeFormName];
        }
        $regenNormal = (int)($detail['regen_normal_per_turn'] ?? 0);
        if ($regenNormal > 0) {
            $stats[] = ['Regeneración fuera de Forma natal', $regenNormal . ' / turno'];
            $stressDifficulty = (int)($detail['regen_stress_difficulty'] ?? 0);
            if ($stressDifficulty > 0) $stats[] = ['Regeneración bajo estrés', 'Resistencia · Dificultad ' . $stressDifficulty];
            $stats[] = ['Regeneración en Forma natal', ((int)($detail['regen_in_native_form'] ?? 0) === 1 ? 'Sí' : 'No')];
            $stats[] = ['Regeneración de daño agravado', ((int)($detail['regen_aggravated_auto'] ?? 0) === 1 ? 'Automática' : 'No automática')];
        }
    }
    if ($type === 3) {
        $patronTotemId = (int)($detail['patron_totem_id'] ?? 0);
        if ($patronTotemId > 0) {
            $patronName = hg_systems_fetch_patron_totem_name($link, $patronTotemId);
            if ($patronName !== '') $stats[] = ['Patrono tribal', $patronName];
        }
    }

    $gifts = [];
    $giftRows = hg_systems_fetch_gifts($link, $name, $systemId);
    if ($giftRows === false) $giftRows = [];
    foreach ($giftRows as $row) {
        $gifts[] = [
            'label' => (string)($row['name'] ?? ''),
            'meta' => (string)($row['rank'] ?? ''),
            'href' => $systemId === HG_CAMAZOTZ_SYSTEM_ID
                ? hg_camazotz_publication_link(hg_mobile_sys_url($link, 'fact_gifts', '/powers/gift', (int)($row['id'] ?? 0)))
                : hg_mobile_sys_url($link, 'fact_gifts', '/powers/gift', (int)($row['id'] ?? 0)),
        ];
    }

    $excludedChronicles = function_exists('hg_chronicle_scope_excluded_csv') ? hg_chronicle_scope_excluded_csv() : '2,7';
    $members = hg_systems_fetch_members($link, $type, $detailId, $excludedChronicles, true);
    if ($members === false) $members = [];
    ?>
    <section class="hg-mobile-section">
        <a class="hg-mobile-back-link" href="<?= $systemId > 0 ? hg_mobile_sys_h(hg_mobile_sys_url($link, 'dim_systems', '/systems', $systemId)) : '/systems' ?>">Volver al sistema</a>
    </section>
    <section class="hg-mobile-section hg-mobile-sys-detail-head">
        <img src="<?= hg_mobile_sys_h($image) ?>" alt="<?= hg_mobile_sys_h($name) ?>">
        <div>
            <h1><?= hg_mobile_sys_h($name) ?></h1>
            <?php if ($systemName !== ''): ?><p class="hg-mobile-muted"><?= hg_mobile_sys_h($systemName) ?></p><?php endif; ?>
        </div>
    </section>
    <?php if (!empty($stats)): ?>
        <section class="hg-mobile-section"><div class="hg-mobile-sys-stats hg-mobile-sys-stats--detail"><?php foreach ($stats as $stat) hg_mobile_sys_stat($stat[0], $stat[1]); ?></div></section>
    <?php endif; ?>
    <?php if (trim(strip_tags($description)) !== ''): ?>
        <section class="hg-mobile-section"><h2>Descripción</h2><div class="hg-mobile-rich-body"><?= $description ?></div></section>
    <?php endif; ?>
    <?php if (!empty($gifts)) hg_mobile_sys_section('Dones disponibles', $gifts); ?>
    <section class="hg-mobile-section">
        <h2>Miembros</h2>
        <?php if (empty($members)): ?><p class="hg-mobile-muted">No hay personajes publicados.</p><?php else: ?>
            <div class="hg-mobile-character-list" data-mobile-paginated data-mobile-search="1" data-page-size="20" data-search-placeholder="Buscar personaje" data-empty-text="No hay personajes con ese filtro.">
                <?php foreach ($members as $member): ?>
                    <?php
                        $cid = (int)($member['id'] ?? 0);
                        $cname = trim((string)($member['name'] ?? ''));
                        $alias = trim((string)($member['alias'] ?? ''));
                        $status = trim((string)($member['status'] ?? ''));
                        $avatar = function_exists('hg_character_avatar_url') ? hg_character_avatar_url((string)($member['image_url'] ?? ''), (string)($member['gender'] ?? '')) : (string)($member['image_url'] ?? '');
                        $href = hg_mobile_sys_url($link, 'public_fact_characters', '/characters', $cid);
                    ?>
                    <a class="hg-mobile-character-card" href="<?= hg_mobile_sys_h($href) ?>" data-mobile-item data-mobile-search="<?= hg_mobile_sys_h($cname . ' ' . $alias . ' ' . $status) ?>">
                        <?php if ($avatar !== ''): ?><img src="<?= hg_mobile_sys_h($avatar) ?>" alt=""><?php else: ?><span class="hg-mobile-character-avatar" aria-hidden="true"></span><?php endif; ?>
                        <span class="hg-mobile-character-main"><strong><?= hg_mobile_sys_h($cname) ?></strong><span><?= hg_mobile_sys_h(trim($alias . ' ' . $status)) ?></span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
    require_once __DIR__ . '/../../domains/spoilers/presentation.php';
    $spoilerKind = hg_spoilers_kind_for_table($table);
    if ($spoilerKind !== null) echo hg_spoilers_public_html($link, $spoilerKind, $detailId);
    return;
}

if ($route === 'verforma') {
    $formId = hg_systems_resolve_id($link, 'dim_forms', hg_request_param($hgRequest, 'form'));
    if ($formId <= 0) {
        hg_public_render_not_found('Forma no encontrada', 'La forma solicitada no existe.');
        return;
    }

    $form = hg_systems_fetch_form($link, $formId);
    if (!$form) {
        hg_public_render_not_found('Forma no encontrada', 'La forma solicitada no existe.');
        return;
    }

    $name = trim((string)($form['form'] ?? ''));
    $systemName = trim((string)($form['system_name_resolved'] ?? ''));
    $breedName = trim((string)($form['breed_name_resolved'] ?? ''));
    $display = ($systemName === 'Bastet' && $breedName !== '') ? ($name . ' (' . $breedName . ')') : $name;
    $description = hg_render_rich_html((string)($form['description'] ?? ''));
    $metaTitle = $display . " | Formas | Heaven's Gate";
    $metaDescription = hg_mobile_sys_excerpt($description, 160);
    $systemId = (int)($form['system_id'] ?? 0);
    $formPublication = hg_camazotz_publication_for($link, 'dim_forms', $formId,
        hg_camazotz_publication_eligible($systemId, hg_camazotz_publication_requested($hgRequest)));
    $formHistoricalSource = $formPublication
        ? hg_camazotz_historical_source($link, (int)($form['bibliography_id'] ?? 0))
        : '';

    $maneuvers = hg_systems_fetch_form_maneuvers_normalized($link, $systemId, $formId);
    $formModifiers = hg_systems_fetch_form_modifiers($link, $formId);
    $publicHpregen = (int)($form['public_hpregen'] ?? $form['hpregen'] ?? 0);
    ?>
    <section class="hg-mobile-section">
        <a class="hg-mobile-back-link" href="<?= $systemId > 0 ? hg_mobile_sys_h(hg_mobile_sys_url($link, 'dim_systems', '/systems', $systemId)) : '/systems' ?>">Volver al sistema</a>
    </section>
    <section class="hg-mobile-section hg-mobile-sys-detail-head">
        <img src="<?= hg_mobile_sys_h(hg_mobile_sys_image($form['image_url'] ?? '')) ?>" alt="<?= hg_mobile_sys_h($display) ?>">
        <div><h1><?= hg_mobile_sys_h($display) ?></h1><p class="hg-mobile-muted"><?= hg_mobile_sys_h(trim($systemName . ($breedName !== '' ? ' | ' . $breedName : ''))) ?></p></div>
    </section>
    <section class="hg-mobile-section">
        <div class="hg-mobile-sys-stats">
            <?php if ($formPublication) hg_mobile_sys_stat('Publicación / versión', hg_camazotz_publication_label($formPublication)); ?>
            <?php if ($formHistoricalSource !== '') hg_mobile_sys_stat('Fuente original', $formHistoricalSource); ?>
            <?php foreach ($formModifiers as $modifier): ?>
                <?php
                    $overrideValue = $modifier['override_value'] ?? null;
                    $modifierValue = $modifier['modifier'] ?? null;
                    $displayValue = $overrideValue !== null
                        ? '= ' . (int)$overrideValue
                        : (((int)$modifierValue > 0 ? '+' : '') . (int)$modifierValue);
                    hg_mobile_sys_stat((string)($modifier['name'] ?? 'Rasgo'), $displayValue);
                ?>
            <?php endforeach; ?>
            <?php hg_mobile_sys_stat('Armas cuerpo a cuerpo', ((int)($form['weapons'] ?? 0) === 1 ? 'Si' : 'No')); ?>
            <?php hg_mobile_sys_stat('Armas de fuego', ((int)($form['firearms'] ?? 0) === 1 ? 'Si' : 'No')); ?>
            <?php hg_mobile_sys_stat('Regeneracion', $publicHpregen > 0 ? ($publicHpregen . ' / turno') : 'No'); ?>
        </div>
    </section>
    <?php if (trim(strip_tags($description)) !== ''): ?><section class="hg-mobile-section"><h2>Descripción</h2><div class="hg-mobile-rich-body"><?= $description ?></div></section><?php endif; ?>
    <?php if (!empty($maneuvers)): ?>
        <section class="hg-mobile-section">
            <h2>Maniobras de combate</h2>
            <div class="hg-mobile-card-list" data-mobile-paginated data-mobile-search="1" data-page-size="20" data-search-placeholder="Buscar maniobra" data-empty-text="No hay maniobras con ese filtro.">
                <?php foreach ($maneuvers as $m): ?>
                    <?php
                        $maneId = (int)($m['id'] ?? 0);
                        $maneName = trim((string)($m['name'] ?? ''));
                        $pretty = trim((string)($m['pretty_id'] ?? ''));
                        $img = trim((string)($m['image_url'] ?? ''));
                        if ($img === '') $img = 'img/inv/no-photo.webp';
                        elseif (strpos($img, '/') === false) $img = 'img/maneuvers/' . $img;
                    ?>
                    <a class="hg-mobile-card hg-mobile-sys-mini-card" href="/rules/maneuvers/<?= hg_mobile_sys_h(rawurlencode($pretty !== '' ? $pretty : (string)$maneId)) ?>" data-mobile-item data-mobile-search="<?= hg_mobile_sys_h($maneName) ?>">
                        <img src="<?= hg_mobile_sys_h($img) ?>" alt=""><strong><?= hg_mobile_sys_h($maneName) ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php
    require_once __DIR__ . '/../../domains/spoilers/presentation.php';
    echo hg_spoilers_public_html($link, 'form', $formId);
    return;
}

include(__DIR__ . '/fallback.php');
