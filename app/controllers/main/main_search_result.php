<?php
setMetaFromPage('Resultados de busqueda | Heaven\'s Gate', 'Resultados de la busqueda en el repositorio.', null, 'website');
include_once(__DIR__ . '/../../helpers/public_response.php');
include_once(__DIR__ . '/../../helpers/search_catalog.php');
require_once(__DIR__ . '/../../domains/search/queries.php');

if (!$link) {
    hg_public_log_error('main_search_result', 'missing DB connection');
    hg_public_render_error('Busqueda no disponible', 'No se pudo ejecutar la busqueda en este momento.');
    return;
}

function hg_search_input(array $request, string $key): string
{
    return trim(strip_tags(hg_request_query_param($request, $key)));
}

function hg_search_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function hg_search_html_label(array $config): string
{
    return (string)($config['label_html'] ?? '');
}

function hg_search_text_label(array $config): string
{
    return html_entity_decode((string)($config['label_html'] ?? ($config['label_text'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function hg_search_excerpt(string $text, int $max = 180): string
{
    $text = trim(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($text === '') return '';
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($text, 'UTF-8') > $max ? mb_substr($text, 0, $max, 'UTF-8') . '...' : $text;
    }
    return strlen($text) > $max ? substr($text, 0, $max) . '...' : $text;
}

function hg_search_normalize_whitespace(string $text): string
{
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim((string)$text);
}

function hg_search_slugify_text(string $text): string
{
    $text = hg_search_normalize_whitespace($text);
    if ($text === '') return '';
    if (class_exists('Normalizer')) {
        $normalized = \Normalizer::normalize($text, \Normalizer::FORM_D);
        if (is_string($normalized) && $normalized !== '') $text = preg_replace('/\p{Mn}+/u', '', $normalized);
    }
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

function hg_search_starts_with(string $haystack, string $needle): bool
{
    if ($needle === '') return true;
    return function_exists('str_starts_with') ? str_starts_with($haystack, $needle) : substr($haystack, 0, strlen($needle)) === $needle;
}

function hg_search_contains(string $haystack, string $needle): bool
{
    if ($needle === '') return true;
    return function_exists('str_contains') ? str_contains($haystack, $needle) : strpos($haystack, $needle) !== false;
}

function hg_search_highlight(string $text, array $terms): string
{
    $text = hg_search_normalize_whitespace($text);
    if ($text === '') return '';
    $needles = [];
    foreach ($terms as $term) {
        $term = trim((string)$term);
        if ($term !== '') $needles[] = preg_quote($term, '/');
    }
    $needles = array_values(array_unique($needles));
    if (empty($needles)) return hg_search_h($text);

    $pattern = '/(' . implode('|', $needles) . ')/iu';
    $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) return hg_search_h($text);
    $html = '';
    foreach ($parts as $part) {
        if ($part === '') continue;
        $html .= preg_match($pattern, $part)
            ? '<mark class="search-hit">' . hg_search_h($part) . '</mark>'
            : hg_search_h($part);
    }
    return $html;
}

function hg_search_item_url(mysqli $link, int $itemId): string
{
    $row = hg_search_query_item_slug_row($link, $itemId) ?? [];
    $itemSlug = (string)($row['item_pretty'] ?? '');
    $typeSlug = (string)($row['type_pretty'] ?? '');
    if ($typeSlug === '' && isset($row['type_id'])) $typeSlug = (string)$row['type_id'];
    if ($itemSlug === '') $itemSlug = (string)$itemId;
    if ($typeSlug === '') $typeSlug = 'tipo';
    return '/inventory/' . rawurlencode($typeSlug) . '/' . rawurlencode($itemSlug);
}

function hg_search_result_url(mysqli $link, string $routeKey, int $id): string
{
    switch ($routeKey) {
        case 'muestrabio': return pretty_url($link, 'public_fact_characters', '/characters', $id);
        case 'chronicles': return pretty_url($link, 'public_dim_chronicles', '/chronicles', $id);
        case 'temp': return pretty_url($link, 'public_dim_seasons', '/seasons', $id);
        case 'seechapter': return pretty_url($link, 'public_dim_chapters', '/chapters', $id);
        case 'verdoc': return pretty_url($link, 'public_fact_docs', '/documents', $id);
        case 'verobj': return hg_search_item_url($link, $id);
        case 'muestradon': return pretty_url($link, 'fact_gifts', '/powers/gift', $id);
        case 'verrasgo': return pretty_url($link, 'dim_traits', '/rules/traits', $id);
        case 'sistemas': return pretty_url($link, 'dim_systems', '/systems', $id);
        case 'versistdetalle_breed': return pretty_url($link, 'dim_breeds', '/systems/breeds', $id);
        case 'versistdetalle_auspice': return pretty_url($link, 'dim_auspices', '/systems/auspices', $id);
        case 'versistdetalle_tribe': return pretty_url($link, 'dim_tribes', '/systems/tribes', $id);
        case 'versistdetalle_misc': return pretty_url($link, 'fact_misc_systems', '/systems/misc', $id);
        case 'vermyd': return pretty_url($link, 'dim_merits_flaws', '/rules/merits-flaws', $id);
        default: return '/search';
    }
}

function hg_search_fetch_section_results(mysqli $link, string $sectionKey, array $config, array $terms, int $limit): array
{
    $rawRows = hg_search_query_fetch_section($link, $config, $terms, $limit);
    if ($rawRows === null) {
        hg_public_log_error('main_search_result', 'query failed for section ' . $sectionKey);
        return [];
    }
    $rows = [];
    foreach ($rawRows as $row) {
        $rows[] = [
            'section_key' => $sectionKey,
            'section_label_html' => hg_search_html_label($config),
            'section_label_text' => hg_search_text_label($config),
            'route' => $config['route'],
            'section_weight' => (int)($config['section_weight'] ?? 0),
            'id' => (int)($row['result_id'] ?? 0),
            'title' => hg_search_normalize_whitespace((string)($row['result_title'] ?? '')),
            'excerpt' => hg_search_excerpt((string)($row['result_excerpt'] ?? '')),
            'secondary' => hg_search_normalize_whitespace((string)($row['result_secondary'] ?? '')),
        ];
    }
    return $rows;
}

function hg_search_score_result(array $row, array $terms, string $fullQuery = ''): int
{
    $title = hg_search_slugify_text((string)($row['title'] ?? ''));
    $excerpt = hg_search_slugify_text((string)($row['excerpt'] ?? ''));
    $secondary = hg_search_slugify_text((string)($row['secondary'] ?? ''));
    $score = 0;
    $fullNeedle = hg_search_slugify_text($fullQuery);

    if ($fullNeedle !== '') {
        if ($title === $fullNeedle) $score += 240;
        elseif (hg_search_starts_with($title, $fullNeedle)) $score += 170;
        elseif (hg_search_contains($title, $fullNeedle)) $score += 110;
        if ($secondary !== '' && hg_search_contains($secondary, $fullNeedle)) $score += 40;
        if ($excerpt !== '' && hg_search_contains($excerpt, $fullNeedle)) $score += 22;
    }

    foreach ($terms as $term) {
        $needle = hg_search_slugify_text($term);
        if ($needle === '') continue;
        if ($title === $needle) $score += 140;
        elseif (hg_search_starts_with($title, $needle)) $score += 90;
        elseif (hg_search_contains($title, $needle)) $score += 55;
        if ($secondary !== '' && hg_search_contains($secondary, $needle)) $score += 25;
        if ($excerpt !== '' && hg_search_contains($excerpt, $needle)) $score += 12;
    }

    if ($secondary !== '') $score += 3;
    return $score + (int)($row['section_weight'] ?? 0);
}

function hg_search_sort_rows(array $rows, array $terms, string $fullQuery = ''): array
{
    foreach ($rows as $idx => $row) $rows[$idx]['score'] = hg_search_score_result($row, $terms, $fullQuery);
    usort($rows, static function (array $a, array $b): int {
        $scoreCompare = (($b['score'] ?? 0) <=> ($a['score'] ?? 0));
        if ($scoreCompare !== 0) return $scoreCompare;
        $sectionCompare = strcmp((string)($a['section_label_text'] ?? ''), (string)($b['section_label_text'] ?? ''));
        if ($sectionCompare !== 0) return $sectionCompare;
        return strcmp((string)($a['title'] ?? ''), (string)($b['title'] ?? ''));
    });
    return $rows;
}

$query = hg_search_input($hgRequest, 'q');
$sectionKey = hg_search_input($hgRequest, 'section');
if ($query === '') $query = hg_search_input($hgRequest, 'bsq');
if ($sectionKey === '') $sectionKey = hg_search_input($hgRequest, 'skz');
if ($sectionKey === '') $sectionKey = 'all';

$queryLength = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);
$catalog = hg_search_catalog($link);
if (!isset($catalog[$sectionKey])) {
    hg_public_render_not_found('Busqueda no disponible', 'La categoria de busqueda solicitada no es valida.');
    return;
}
$sectionConfig = $catalog[$sectionKey];

$rows = [];
$sectionBreakdown = [];
$terms = [];
if ($query !== '' && $queryLength > 2) {
    $terms = preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY);
    if ($sectionKey === 'all') {
        foreach ($catalog as $key => $config) {
            if (!empty($config['virtual'])) continue;
            $sectionRows = hg_search_fetch_section_results($link, $key, $config, $terms, (int)($config['all_limit'] ?? 6));
            if (!empty($sectionRows)) {
                $sectionBreakdown[$key] = [
                    'label_html' => hg_search_html_label($config),
                    'label_text' => hg_search_text_label($config),
                    'count' => count($sectionRows),
                ];
                $rows = array_merge($rows, $sectionRows);
            }
        }
        uasort($sectionBreakdown, static function (array $a, array $b): int {
            $countCompare = (($b['count'] ?? 0) <=> ($a['count'] ?? 0));
            if ($countCompare !== 0) return $countCompare;
            return strcmp((string)($a['label_text'] ?? ''), (string)($b['label_text'] ?? ''));
        });
        $rows = array_slice(hg_search_sort_rows($rows, $terms, $query), 0, 50);
    } else {
        $rows = array_slice(hg_search_sort_rows(hg_search_fetch_section_results($link, $sectionKey, $sectionConfig, $terms, 100), $terms, $query), 0, 50);
    }
}

include('app/partials/main_nav_bar.php');
?>
<?php if (function_exists('hg_page_register_stylesheet')) { hg_page_register_stylesheet('/assets/css/pages/search-results.css'); } else { ?><link rel="stylesheet" href="/assets/css/pages/search-results.css"><?php } ?>
<div class="search-page">
    <section class="search-header">
        <p class="search-kicker">Buscador</p>
        <div class="search-header-copy">
            <h2>Resultado de la b&uacute;squeda</h2>
            <p>Consulta resultados por secci&oacute;n o mezcla todo el archivo desde una sola vista.</p>
        </div>
        <form action="/search/results" method="get" class="search-refine">
            <div>
                <label for="search-q">Texto a buscar</label>
                <input id="search-q" type="text" name="q" maxlength="80" minlength="3" value="<?= hg_search_h($query) ?>" />
            </div>
            <div>
                <label for="search-section">Secci&oacute;n</label>
                <select id="search-section" name="section">
                    <?php foreach ($catalog as $value => $config): ?>
                        <option value="<?= hg_search_h($value) ?>"<?= $value === $sectionKey ? ' selected' : '' ?>><?= hg_search_html_label($config) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><input type="submit" value="Buscar" class="boton1" /></div>
        </form>
    </section>
    <section class="search-results-panel">
<?php if (!empty($query) && $queryLength > 2): ?>
        <div class="search-results-meta">
            <div class="search-summary">
                <span class="search-chip"><strong>Texto</strong> <?= hg_search_h($query) ?></span>
                <span class="search-chip"><strong>Secci&oacute;n</strong> <?= hg_search_html_label($sectionConfig) ?></span>
            </div>
            <span class="search-results-count"><?= count($rows) ?> resultados</span>
        </div>
        <div class="search-results-tools">
            <?php if ($sectionKey !== 'all'): ?><a class="search-results-tool" href="/search/results?q=<?= rawurlencode($query) ?>&section=all">Ver mezcla global</a><?php endif; ?>
            <?php if (!empty($rows)): ?><span class="search-results-tool">Ordenado por relevancia</span><?php endif; ?>
        </div>
        <?php if ($sectionKey === 'all' && !empty($sectionBreakdown)): ?>
            <div class="search-section-bar">
                <?php foreach ($sectionBreakdown as $breakKey => $breakMeta): ?>
                    <a class="search-section-link" href="/search/results?q=<?= rawurlencode($query) ?>&section=<?= rawurlencode($breakKey) ?>">
                        <strong><?= $breakMeta['label_html'] ?></strong><span><?= (int)$breakMeta['count'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($rows)): ?>
            <div class="search-results-grid">
                <?php foreach ($rows as $row): ?>
                    <?php $href = hg_search_result_url($link, (string)$row['route'], (int)$row['id']); ?>
                    <a class="search-result-card" title="<?= hg_search_h($row['title']) ?>" href="<?= hg_search_h($href) ?>">
                        <span class="search-result-type"><?= $row['section_label_html'] ?></span>
                        <h3><?= hg_search_highlight($row['title'] !== '' ? $row['title'] : ('Elemento #' . $row['id']), $terms) ?></h3>
                        <p><?= hg_search_highlight($row['excerpt'] !== '' ? $row['excerpt'] : 'Sin descripcion breve disponible.', $terms) ?></p>
                        <div class="search-result-foot">
                            <?php if (($row['secondary'] ?? '') !== ''): ?><?= hg_search_highlight($row['secondary'], $terms) ?> &nbsp;|&nbsp;<?php endif; ?>
                            ID <?= (int)$row['id'] ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="search-empty"><h3>Sin coincidencias</h3><p>No se ha encontrado nada que concuerde con '<?= hg_search_h($query) ?>' en <?= hg_search_html_label($sectionConfig) ?>. Prueba con otro t&eacute;rmino o cambia de secci&oacute;n.</p></div>
        <?php endif; ?>
<?php elseif (empty($query)): ?>
        <div class="search-empty"><h3>Sin criterio</h3><p>No has introducido ning&uacute;n criterio de b&uacute;squeda todav&iacute;a.</p></div>
<?php else: ?>
        <div class="search-empty"><h3>Criterio demasiado corto</h3><p>La b&uacute;squeda debe realizarse con al menos 3 letras.</p></div>
<?php endif; ?>
        <div class="search-recent" id="search-recent">
            <span class="search-recent-label" role="heading" aria-level="2">Búsquedas recientes</span>
            <div class="search-recent-items" id="search-recent-items"></div>
        </div>
        <div class="search-results-actions"><a class="search-results-back" href="/search">Volver</a></div>
    </section>
</div>
<script>
(function () {
    const STORAGE_KEY = 'hg-search-recent';
    const current = {
        q: <?= json_encode($query, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        section: <?= json_encode($sectionKey, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        label: <?= json_encode($sectionConfig['label_text'] ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    };

    let recent = [];
    try { recent = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]'); } catch (err) { recent = []; }
    if (!Array.isArray(recent)) recent = [];

    if (current.q && current.section) {
        recent = recent.filter(function (entry) { return !(entry && entry.q === current.q && entry.section === current.section); });
        recent.unshift(current);
        recent = recent.slice(0, 6);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(recent));
    }

    const root = document.getElementById('search-recent');
    const items = document.getElementById('search-recent-items');
    if (!root || !items || recent.length <= 1) return;

    recent.slice(1, 6).forEach(function (entry) {
        if (!entry || !entry.q || !entry.section) return;
        const a = document.createElement('a');
        a.className = 'search-recent-chip';
        a.href = '/search/results?q=' + encodeURIComponent(entry.q) + '&section=' + encodeURIComponent(entry.section);
        a.textContent = entry.q + ' · ' + entry.label;
        items.appendChild(a);
    });

    if (items.children.length > 0) root.classList.add('is-ready');
})();
</script>