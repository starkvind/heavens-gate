<?php
require_once __DIR__ . '/../domains/spoilers/queries.php';

$hgfvEmbedded = defined('HG_FORUM_TOPIC_VIEWER_EMBED') && HG_FORUM_TOPIC_VIEWER_EMBED;

if (!isset($link) || !($link instanceof mysqli)) {
    require_once __DIR__ . '/../helpers/db_connection.php';
}
require_once __DIR__ . '/../helpers/runtime_response.php';
require_once __DIR__ . '/../helpers/character_avatar.php';
require_once __DIR__ . '/../helpers/schema_introspection.php';
require_once __DIR__ . '/../helpers/forum_datetime.php';

if (!hg_runtime_require_db($link, 'forum_topic_viewer_tool', 'bootstrap', [
    'message' => 'No se pudo conectar a la base de datos.',
])) {
    return;
}

mysqli_set_charset($link, 'utf8mb4');

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function hgfv_current_request_path_with_query()
{
    $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if ($requestUri === '') {
        return '';
    }

    $hashPos = strpos($requestUri, '#');
    if ($hashPos !== false) {
        $requestUri = substr($requestUri, 0, $hashPos);
    }

    return $requestUri;
}

function hg_normalize_palette_value($raw, $fallback = 'SkyBlue')
{
    $v = trim((string)$raw);
    if ($v === '') {
        return $fallback;
    }
    if ($v === '3') {
        return 'SkyBlue';
    }
    // Paletas legacy del foro que no son nombres CSS estándar.
    $legacyPaletteNames = [
        'oceanblue' => '#006994',
    ];
    $legacyKey = strtolower((string)preg_replace('/[\s_-]+/', '', $v));
    if (isset($legacyPaletteNames[$legacyKey])) {
        return $legacyPaletteNames[$legacyKey];
    }

    if (preg_match('/^\$([0-9a-f]{3}|[0-9a-f]{6})$/i', $v, $m)) {
        return '#' . strtolower($m[1]);
    }
    if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $v, $m)) {
        return '#' . strtolower($m[1]);
    }
    if (preg_match('/^(?:rgb|hsl)a?\(\s*[0-9.%\s,]+\s*\)$/i', $v)) {
        return trim((string)preg_replace('/\s+/', ' ', $v));
    }
    if (preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,39}$/', $v)) {
        return $v;
    }

    return $fallback;
}

function parse_bbcode_inline($rawText, $convertBreaks = true)
{
    $text = (string)$rawText;

    $text = preg_replace('/\[\s*\/li\s*\]\s*\n\s*\[\s*li\s*\]/i', '[/li][li]', $text);
    $text = preg_replace('/\[\s*\/list\s*\]\s*\n/i', '[/list]', $text);
    $text = preg_replace('/\[list\s+type\s*=\s*(?:"decimal"|\'decimal\'|decimal)\s*\]\s*\n/i', '[list type=decimal]', $text);
    $text = preg_replace('/\[\s*list\s*\]\s*\n/i', '[list]', $text);

    // [spoiler]...[/spoiler] y [spoiler=Titulo]...[/spoiler]
    $text = preg_replace_callback(
        '/\[spoiler(?:=([^\]]+))?\](.*?)\[\/spoiler\]/is',
        static function ($m) {
            $title = trim((string)($m[1] ?? ''));
            $content = (string)($m[2] ?? '');
            if ($title === '') {
                $title = 'Spoiler';
            }
            return '<details class="hg-bb-spoiler"><summary>' . h($title) . '</summary><div class="hg-bb-spoiler-body">' . $content . '</div></details>';
        },
        $text
    );

    // [size=3]...[/size] (estilo SMF): mapea 1..7 y acepta unidades seguras.
    $text = preg_replace_callback(
        '/\[size=([^\]]+)\](.*?)\[\/size\]/is',
        static function ($m) {
            $raw = trim((string)($m[1] ?? ''));
            $content = (string)($m[2] ?? '');

            $mapped = '';
            if (preg_match('/^\d+$/', $raw)) {
                $n = (int)$raw;
                $legacyMap = [
                    1 => '0.72rem',
                    2 => '0.86rem',
                    3 => '1.00rem',
                    4 => '1.18rem',
                    5 => '1.40rem',
                    6 => '1.72rem',
                    7 => '2.08rem',
                ];
                if (isset($legacyMap[$n])) {
                    $mapped = $legacyMap[$n];
                } else {
                    $px = max(8, min(64, $n));
                    $mapped = $px . 'px';
                }
            } elseif (preg_match('/^(\d+(?:\.\d+)?)(px|em|rem|%)$/i', $raw, $u)) {
                $value = (float)$u[1];
                $unit = strtolower((string)$u[2]);
                if ($unit === 'px') {
                    $value = max(8.0, min(64.0, $value));
                } elseif ($unit === '%') {
                    $value = max(50.0, min(300.0, $value));
                } else {
                    $value = max(0.6, min(3.2, $value));
                }
                $mapped = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . $unit;
            } else {
                $mapped = '1rem';
            }

            return '<span class="hg-bb-size" style="font-size:' . h($mapped) . ';">' . $content . '</span>';
        },
        $text
    );

    // SMF usa [list type=decimal] para las listas numeradas.
    $text = preg_replace_callback(
        '/\[list\s+type\s*=\s*(?:"decimal"|\'decimal\'|decimal)\s*\](.*?)\[\/list\]/is',
        static function ($m) {
            return '<ol class="hg-bb-list-decimal">' . $m[1] . '</ol>';
        },
        $text
    );
    $text = preg_replace([
        '/\[b\](.*?)\[\/b\]/is',
        '/\[i\](.*?)\[\/i\]/is',
        '/\[u\](.*?)\[\/u\]/is',
        '/\[left\](.*?)\[\/left\]/is',
        '/\[center\](.*?)\[\/center\]/is',
        '/\[right\](.*?)\[\/right\]/is',
        '/\[justify\](.*?)\[\/justify\]/is',
        '/\[list\](.*?)\[\/list\]/is',
        '/\[li\](.*?)\[\/li\]/is',
        '/\[url="(https?:\/\/[^\"]+)"\](.*?)\[\/url\]/is',
        '/\[url=(https?:\/\/[^\]]+)\](.*?)\[\/url\]/is',
        '/\[url\](https?:\/\/[^\s\]]+)\[\/url\]/is',
    ], [
        '<strong>$1</strong>',
        '<em>$1</em>',
        '<u>$1</u>',
        '<div class="hg-bb-align-left">$1</div>',
        '<div class="hg-bb-align-center">$1</div>',
        '<div class="hg-bb-align-right">$1</div>',
        '<div class="hg-bb-align-justify">$1</div>',
        '<ul>$1</ul>',
        '<li>$1</li>',
        '<a href="$1" target="_blank" rel="noopener noreferrer">$2</a>',
        '<a href="$1" target="_blank" rel="noopener noreferrer">$2</a>',
        '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
    ], $text);

    $text = preg_replace_callback(
        '/\[img(?:\s+width=(\d+))?\](https?:\/\/[^\]]+)\[\/img\]/is',
        static function ($m) {
            $width = isset($m[1]) ? (int)$m[1] : 0;
            $src = h($m[2]);
            $style = $width > 0 ? ' style="max-width:100%;width:' . $width . 'px;"' : '';
            return '<img class="bb-img" src="' . $src . '" alt="imagen foro"' . $style . '>';
        },
        $text
    );

    $text = preg_replace_callback(
        '/\[quote([^\]]*)\](.*?)\[\/quote\]/is',
        static function ($m) {
            $attrRaw = trim((string)($m[1] ?? ''));
            $content = $m[2] ?? '';

            $attrs = [];
            if ($attrRaw !== '') {
                preg_match_all('/([a-z_]+)=("([^"]*)"|\'([^\']*)\'|([^\s\]]+))/i', $attrRaw, $parts, PREG_SET_ORDER);
                foreach ($parts as $p) {
                    $key = strtolower((string)($p[1] ?? ''));
                    $val = '';
                    if (isset($p[3]) && $p[3] !== '') {
                        $val = (string)$p[3];
                    } elseif (isset($p[4]) && $p[4] !== '') {
                        $val = (string)$p[4];
                    } else {
                        $val = (string)($p[5] ?? '');
                    }
                    if ($key !== '') {
                        $attrs[$key] = $val;
                    }
                }
            }

            $author = trim((string)($attrs['author'] ?? ''));
            $label = $author !== '' ? 'Cita de ' . h($author) : 'Cita';

            $unix = isset($attrs['date']) ? (int)$attrs['date'] : 0;
            if ($unix > 0) {
                $label .= ' | ' . h(hg_forum_format_post_time($unix, 'Y-m-d H:i:s T'));
            }

            return '<blockquote><div class="bb-quote-head">' . $label . '</div>' . $content . '</blockquote>';
        },
        $text
    );

    $text = preg_replace_callback(
        '/\[youtube\]([a-zA-Z0-9_-]{6,20})\[\/youtube\]/i',
        static function ($m) {
            $id = h($m[1]);
            return '<div class="bb-youtube"><iframe loading="lazy" src="https://www.youtube-nocookie.com/embed/' . $id . '" title="YouTube" allowfullscreen></iframe></div>';
        },
        $text
    );

    $text = preg_replace('/\[hr\]/i', '<hr>', $text);

    if ($convertBreaks) {
        $text = nl2br($text, false);
    }

    $text = preg_replace([
        '/<br\s*\/?>\s*(<div[^>]*>)/i',
        '/(<\/div>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<ul[^>]*>)/i',
        '/(<\/ul>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<ol[^>]*>)/i',
        '/(<\/ol>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<li[^>]*>)/i',
        '/(<\/li>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<blockquote[^>]*>)/i',
        '/(<\/blockquote>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<details[^>]*>)/i',
        '/(<\/details>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<summary[^>]*>)/i',
        '/(<\/summary>)\s*<br\s*\/?>/i',
        '/<br\s*\/?>\s*(<hr[^>]*>)/i',
        '/(<hr[^>]*>)\s*<br\s*\/?>/i',
    ], [
        '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1', '$1',
    ], $text);

    $text = preg_replace('/^(?:(?:\s|&nbsp;|<br\s*\/?>)+|<p>\s*(?:&nbsp;|<br\s*\/?>|\s)*<\/p>)+/i', '', $text);

    return $text;
}

function get_character_embed_data($link, $charId, $avatarVariant = '')
{
    static $cache = [];
    if ($charId > 0 && !hg_spoilers_entity_is_public($link, 'character', (int)$charId)) return [];
    $avatarVariant = hg_character_avatar_variant_code($avatarVariant);
    $cacheKey = (int)$charId . '|' . $avatarVariant;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $defaultAvatars = [
        -1 => ['name' => 'Hombre', 'img' => '/public/img/ui/avatar/avatar_nadie_1.webp'],
        -2 => ['name' => 'Mujer', 'img' => '/public/img/ui/avatar/avatar_nadie_2.webp'],
        -3 => ['name' => 'Silueta', 'img' => '/public/img/ui/avatar/avatar_nadie_3.webp'],
        -4 => ['name' => 'Espiritu', 'img' => '/public/img/ui/avatar/avatar_nadie_4.webp'],
    ];

    if (isset($defaultAvatars[$charId])) {
        $cache[$cacheKey] = [
            'name' => $defaultAvatars[$charId]['name'],
            'img' => $defaultAvatars[$charId]['img'],
            'pretty_id' => (string)$charId,
            'text_color' => '',
            'is_default' => true,
        ];
        return $cache[$cacheKey];
    }

    $data = [
        'name' => 'Desconocido',
        'img' => '/public/img/ui/avatar/avatar_nadie_3.webp',
        'pretty_id' => (string)$charId,
        'text_color' => '',
        'is_default' => true,
    ];

    if ($charId > 0) {
        $sql = 'SELECT name, alias, image_url, gender, text_color, pretty_id FROM public_fact_characters WHERE id = ? LIMIT 1';
        $stmt = mysqli_prepare($link, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $charId);
            if (mysqli_stmt_execute($stmt)) {
                $res = mysqli_stmt_get_result($stmt);
                if ($row = mysqli_fetch_assoc($res)) {
                    $avatar = hg_character_avatar_url_for_character(
                        $link,
                        (int)$charId,
                        (string)($row['image_url'] ?? ''),
                        (string)($row['gender'] ?? ''),
                        $avatarVariant
                    );
                    if (strpos($avatar, '/') !== 0) {
                        $avatar = '/' . ltrim((string)$avatar, '/');
                    }

                    $pretty = trim((string)($row['pretty_id'] ?? ''));
                    if ($pretty === '') {
                        $pretty = (string)$charId;
                    }

                    $displayName = trim((string)($row['alias'] ?? ''));
                    if ($displayName === '') {
                        $displayName = (string)($row['name'] ?? 'Desconocido');
                    }

                    $data = [
                        'name' => $displayName,
                        'img' => $avatar,
                        'pretty_id' => $pretty,
                        'text_color' => hg_normalize_palette_value((string)($row['text_color'] ?? ''), ''),
                        'is_default' => false,
                    ];
                }
            }
            mysqli_stmt_close($stmt);
        }
    }

    $cache[$cacheKey] = $data;
    return $data;
}

function render_hg_avatar_inline($link, $charId, $paletteRaw, $msgRaw, $avatarVariant = '')
{
    $char = get_character_embed_data($link, (int)$charId, (string)$avatarVariant);
    if (!$char) return '';
    $palette = hg_normalize_palette_value($paletteRaw, 'SkyBlue');
    if ($char['text_color'] !== '' && $palette === 'SkyBlue') {
        $palette = $char['text_color'];
    }

    $parsedMsg = parse_bbcode_inline(trim((string)$msgRaw), true);

    $html = '<div class="hg-inline-message" style="--palette:' . h($palette) . ';">';
    $html .= '<div class="msg_main_box">';

    if (!$char['is_default']) {
        $profileHref = '/characters/' . rawurlencode((string)$char['pretty_id']);
        $html .= '<a class="img_link" href="' . h($profileHref) . '" target="_blank" rel="noopener noreferrer">';
        $html .= '<img class="msg_face" src="' . h($char['img']) . '" alt="avatar">';
        $html .= '</a>';
    } else {
        $html .= '<img class="msg_face" src="' . h($char['img']) . '" alt="avatar">';
    }

    $html .= '<div class="msg_body">';
    if (!$char['is_default']) {
        $html .= '<div class="msg_name_box">' . h($char['name']) . '</div>';
        $html .= '<div class="msg_container">' . $parsedMsg . '</div>';
    } else {
        $html .= '<div class="msg_container msg_container--plain">' . $parsedMsg . '</div>';
    }
    $html .= '</div></div></div>';

    return $html;
}

function render_hg_tirada_inline($link, $rollId, $paletteRaw = '')
{
    static $cache = [];
    $cacheKey = (int)$rollId . '|' . (string)$paletteRaw;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    $rollId = (int)$rollId;
    if ($rollId <= 0) {
        return '<div class="inline-error">Tirada inválida.</div>';
    }

    $sql = 'SELECT * FROM fact_dice_rolls WHERE id = ? LIMIT 1';
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        return '<div class="inline-error">No se pudo preparar la tirada.</div>';
    }

    mysqli_stmt_bind_param($stmt, 'i', $rollId);
    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) {
        mysqli_stmt_close($stmt);
        return '<div class="inline-error">No se pudo ejecutar la tirada.</div>';
    }

    $res = mysqli_stmt_get_result($stmt);
    $roll = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$roll) {
        return '<div class="inline-error">Tirada #' . $rollId . ' no encontrada.</div>';
    }

    $nombre = h($roll['name'] ?? 'Desconocido');
    $titulo = h($roll['roll_name'] ?? ('Tirada #' . $rollId));
    $dificultad = (int)($roll['difficulty'] ?? 6);
    $resultadosRaw = trim((string)($roll['roll_results'] ?? ''));
    $resultados = $resultadosRaw === '' ? [] : explode(',', $resultadosRaw);
    $exitos = (int)($roll['successes'] ?? 0);
    $pifia = !empty($roll['botch']);
    $willpowerSpent = !empty($roll['willpower_spent']);

    $palette = $pifia ? '#3A1010' : '#05014E';
    $customPalette = trim((string)$paletteRaw);
    if ($customPalette !== '') {
        $palette = hg_normalize_palette_value($customPalette, $palette);
    }

    $diceHtml = '';
    foreach ($resultados as $dadoRaw) {
        $dado = (int)$dadoRaw;
        $color = ($dado === 1) ? '#f55' : (($dado >= $dificultad) ? '#5f5' : '#5ff');
        $diceHtml .= '<div class="dado" style="--die-color:' . h($color) . ';"><span>' . $dado . '</span></div>';
    }

    $html = '<div class="hg-inline-roll" style="--palette:' . h($palette) . ';">';
    $html .= '<div class="roll-main-box"><div class="roll-box">';
    $html .= '<div class="roll-box-name">' . $titulo . '</div>';
    $html .= '<p class="roll-head"><strong>' . $nombre . '</strong> lanzo ' . count($resultados) . 'd10 a dificultad <strong>' . $dificultad . '</strong>.</p>';
    $html .= '<div class="roll-results">' . $diceHtml . '</div>';
    $html .= '<p><strong>Exitos</strong>: ' . $exitos;
    if ($willpowerSpent) {
        $html .= ' <span>(+1 por Fuerza de Voluntad)</span>';
    }
    $html .= '</p>';
    if ($pifia) {
        $html .= '<p class="roll-botch"><strong>¡PIFIA!</strong></p>';
    }
    $html .= '</div></div></div>';

    $cache[$cacheKey] = $html;
    return $html;
}

function parse_forum_body($link, $body)
{
    $text = htmlspecialchars_decode((string)$body, ENT_QUOTES | ENT_HTML5);
    $text = str_replace(["\r\n", "\r"], "\n", $text);

    $embeds = [];
    $embedIdx = 0;

    $stashEmbed = static function ($html) use (&$embeds, &$embedIdx) {
        $key = '__HG_EMBED_' . $embedIdx . '__';
        $embeds[$key] = $html;
        $embedIdx++;
        return $key;
    };

    $text = preg_replace_callback(
        '/\[hg_tirada\]\s*(\d+)\s*\[\/hg_tirada\]/i',
        static function ($m) use ($stashEmbed, $link) {
            $id = (int)$m[1];
            $html = render_hg_tirada_inline($link, $id);
            return $stashEmbed($html);
        },
        $text
    );

    $text = preg_replace_callback(
        '/\[hg_avatar\s*=\s*([0-9-]+(?:\:[a-z0-9_-]+)?)(?:\s*,\s*([^\]]+))?\s*\](.*?)\[\/hg_avatar\]/is',
        static function ($m) use ($stashEmbed, $link) {
            $charRef = hg_character_avatar_parse_ref((string)$m[1]);
            $charId = (int)($charRef['character_id'] ?? 0);
            $avatarVariant = (string)($charRef['variant_code'] ?? '');
            $palette = isset($m[2]) ? trim((string)$m[2]) : '';
            $msg = trim((string)$m[3]);
            $html = render_hg_avatar_inline($link, $charId, $palette, $msg, $avatarVariant);
            return $stashEmbed($html);
        },
        $text
    );

    $text = parse_bbcode_inline($text, true);

    if (!empty($embeds)) {
        $text = strtr($text, $embeds);
    }

    return $text;
}

function hgfv_table_exists($link, $tableName)
{
    return hg_table_exists($link, (string)$tableName);
}

function hgfv_pick_smf_table($link, $tableBaseName)
{
    $base = trim((string)$tableBaseName);
    if ($base === '') {
        return '';
    }

    if (hgfv_table_exists($link, $base)) {
        return $base;
    }

    $sql = "SELECT 1
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = 'smf' AND TABLE_NAME = ?
            LIMIT 1";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $base);
        mysqli_stmt_execute($stmt);
        $rs = mysqli_stmt_get_result($stmt);
        $existsInSmf = ($rs && mysqli_num_rows($rs) > 0);
        mysqli_stmt_close($stmt);
        if ($existsInSmf) {
            return 'smf.' . $base;
        }
    }

    return '';
}

function hgfv_column_exists($link, $tableName, $columnName)
{
    return $tableName === 'public_fact_tools_topic_viewer'
        && in_array($columnName, ['chapter_id', 'link_scope_type', 'link_scope_id'], true);
}

function hgfv_normalize_author_avatar_url($raw)
{
    $v = trim((string)$raw);
    if ($v === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $v)) {
        return $v;
    }
    if (strpos($v, '//') === 0) {
        return 'https:' . $v;
    }
    return 'https://naufragio-foros.duckdns.org/' . ltrim($v, '/');
}

function hgfv_author_initial($name)
{
    $name = trim((string)$name);
    if ($name === '') {
        return '?';
    }
    if (function_exists('mb_substr')) {
        return mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return strtoupper(substr($name, 0, 1));
}

function hgfv_scope_type_label($type)
{
    switch ((string)$type) {
        case 'character': return 'Personaje';
        case 'group': return 'Grupo';
        case 'organization': return 'Organización';
        default: return 'Sin agrupación';
    }
}

function hgfv_scope_name_from_row(array $row)
{
    $scopeType = (string)($row['scope_type'] ?? '');
    $scopeId = (int)($row['scope_id'] ?? 0);

    if ($scopeType === 'character' && trim((string)($row['scope_character_name'] ?? '')) !== '') {
        return trim((string)$row['scope_character_name']);
    }
    if ($scopeType === 'group' && trim((string)($row['scope_group_name'] ?? '')) !== '') {
        return trim((string)$row['scope_group_name']);
    }
    if ($scopeType === 'organization' && trim((string)($row['scope_organization_name'] ?? '')) !== '') {
        return trim((string)$row['scope_organization_name']);
    }
    if ($scopeId > 0) {
        return hgfv_scope_type_label($scopeType) . ' #' . $scopeId;
    }
    return 'Sin agrupación';
}

function hgfv_scope_href_from_row(array $row)
{
    $scopeType = (string)($row['scope_type'] ?? '');
    $scopeId = (int)($row['scope_id'] ?? 0);
    if ($scopeId <= 0) {
        return '';
    }

    if ($scopeType === 'character') {
        $slug = trim((string)($row['scope_character_pretty_id'] ?? ''));
        return '/characters/' . rawurlencode($slug !== '' ? $slug : (string)$scopeId);
    }
    if ($scopeType === 'group') {
        $slug = trim((string)($row['scope_group_pretty_id'] ?? ''));
        return '/groups/' . rawurlencode($slug !== '' ? $slug : (string)$scopeId);
    }
    if ($scopeType === 'organization') {
        $slug = trim((string)($row['scope_organization_pretty_id'] ?? ''));
        return '/organizations/' . rawurlencode($slug !== '' ? $slug : (string)$scopeId);
    }
    return '';
}

function hgfv_chapter_href_from_row(array $row)
{
    $chapterId = (int)($row['chapter_id'] ?? 0);
    if ($chapterId <= 0) {
        return '';
    }
    $slug = trim((string)($row['chapter_pretty_id'] ?? ''));
    return '/chapters/' . rawurlencode($slug !== '' ? $slug : (string)$chapterId);
}

$topicId = filter_var(hg_request_query_param($hgRequest, 'id_topic'), FILTER_VALIDATE_INT);
$topicId = $topicId ? (int)$topicId : 0;

$messages = [];
$savedTopics = [];
$savedTopicsGrouped = [];
$savedTopicsByTopicId = [];
$selectedSavedTopic = null;
$hasSavedTopicsTable = false;
$currentTopicUrl = hgfv_current_request_path_with_query();
$query = '';
$error = '';
$smfMessagesTable = hgfv_pick_smf_table($link, 'smf_messages');
$smfMembersTable = hgfv_pick_smf_table($link, 'smf_members');
$smfAttachmentsTable = hgfv_pick_smf_table($link, 'smf_attachments');
$hasChapterIdCol = false;
$hasScopeTypeCol = false;
$hasScopeIdCol = false;

if (hgfv_table_exists($link, 'public_fact_tools_topic_viewer')) {
    $hasSavedTopicsTable = true;
    $hasChapterIdCol = hgfv_column_exists($link, 'public_fact_tools_topic_viewer', 'chapter_id');
    $hasScopeTypeCol = hgfv_column_exists($link, 'public_fact_tools_topic_viewer', 'link_scope_type');
    $hasScopeIdCol = hgfv_column_exists($link, 'public_fact_tools_topic_viewer', 'link_scope_id');
    $supportsEpisodeAndScope = $hasChapterIdCol && $hasScopeTypeCol && $hasScopeIdCol;

    if ($supportsEpisodeAndScope) {
    $rsSaved = mysqli_query(
        $link,
        "SELECT
            ftv.id,
            ftv.topic_name,
            ftv.topic_id,
            ftv.topic_url,
            ftv.topic_description,
            ftv.sort_order,
            ftv.is_active,
            ftv.chapter_id,
            ftv.link_scope_type AS scope_type,
            ftv.link_scope_id AS scope_id,
            dc.pretty_id AS chapter_pretty_id,
            dc.name AS chapter_name,
            dc.chapter_number,
            dc.played_date,
            ds.id AS season_id,
            ds.pretty_id AS season_pretty_id,
            ds.name AS season_name,
            ds.season_number,
            fc.name AS scope_character_name,
            fc.pretty_id AS scope_character_pretty_id,
            dg.name AS scope_group_name,
            dg.pretty_id AS scope_group_pretty_id,
            do2.name AS scope_organization_name,
            do2.pretty_id AS scope_organization_pretty_id
         FROM public_fact_tools_topic_viewer ftv
         LEFT JOIN public_dim_chapters dc ON dc.id = ftv.chapter_id
         LEFT JOIN public_dim_seasons ds ON ds.id = dc.season_id
         LEFT JOIN public_fact_characters fc
            ON ftv.link_scope_type = 'character'
           AND ftv.link_scope_id = fc.id
         LEFT JOIN public_dim_groups dg
            ON ftv.link_scope_type = 'group'
           AND ftv.link_scope_id = dg.id
         LEFT JOIN public_dim_organizations do2
            ON ftv.link_scope_type = 'organization'
           AND ftv.link_scope_id = do2.id
         WHERE ftv.is_active = 1
         ORDER BY
            COALESCE(ftv.link_scope_type, 'zzz') ASC,
            COALESCE(ftv.link_scope_id, 0) ASC,
            ftv.sort_order ASC,
            ftv.topic_name ASC,
            ftv.id ASC"
    );
    if ($rsSaved) {
        while ($rowSaved = mysqli_fetch_assoc($rsSaved)) {
            $seasonName = trim((string)($rowSaved['season_name'] ?? ''));
            $seasonNumber = (int)($rowSaved['season_number'] ?? 0);
            $chapterNumber = (int)($rowSaved['chapter_number'] ?? 0);
            $chapterName = trim((string)($rowSaved['chapter_name'] ?? ''));

            $chapterBadge = '';
            if ($seasonName !== '') {
                $chapterBadge = $seasonName;
                if ($seasonNumber > 0) {
                    $chapterBadge .= ' (T' . $seasonNumber . ')';
                }
            }
            if ($chapterNumber > 0) {
                $chapterBadge .= ($chapterBadge !== '' ? ' · ' : '') . 'Ep. ' . $chapterNumber;
            }
            if ($chapterName !== '') {
                $chapterBadge .= ($chapterBadge !== '' ? ' · ' : '') . $chapterName;
            }
            $rowSaved['chapter_badge'] = $chapterBadge;

            $scopeType = (string)($rowSaved['scope_type'] ?? '');
            $scopeId = (int)($rowSaved['scope_id'] ?? 0);
            $scopeLabel = hgfv_scope_type_label($scopeType);
            $scopeName = hgfv_scope_name_from_row($rowSaved);
            $scopeHref = hgfv_scope_href_from_row($rowSaved);
            $scopeKey = ($scopeType !== '' && $scopeId > 0) ? ($scopeType . ':' . $scopeId) : 'none';
            $scopeGroupTitle = $scopeName;
            if ($scopeKey === 'none') {
                $scopeGroupTitle = 'Sin agrupación';
            } elseif ($scopeLabel !== '') {
                $scopeGroupTitle = $scopeLabel . ' · ' . $scopeName;
            }

            $rowSaved['scope_label'] = $scopeLabel;
            $rowSaved['scope_name'] = $scopeName;
            $rowSaved['scope_href'] = $scopeHref;
            $rowSaved['scope_key'] = $scopeKey;
            $rowSaved['scope_group_title'] = $scopeGroupTitle;
            $rowSaved['chapter_href'] = hgfv_chapter_href_from_row($rowSaved);

            $savedTopics[] = $rowSaved;
            $savedTopicsByTopicId[(int)($rowSaved['topic_id'] ?? 0)] = $rowSaved;

            if (!isset($savedTopicsGrouped[$scopeKey])) {
                $savedTopicsGrouped[$scopeKey] = [
                    'title' => $scopeGroupTitle,
                    'items' => [],
                ];
            }
            $savedTopicsGrouped[$scopeKey]['items'][] = $rowSaved;
        }
        mysqli_free_result($rsSaved);
    }
    } else {
        $rsSaved = mysqli_query(
            $link,
            "SELECT id, topic_name, topic_id, topic_url, topic_description, sort_order, is_active
             FROM public_fact_tools_topic_viewer
             WHERE is_active = 1
             ORDER BY sort_order ASC, topic_name ASC, id ASC"
        );
        if ($rsSaved) {
            while ($rowSaved = mysqli_fetch_assoc($rsSaved)) {
                $rowSaved['chapter_badge'] = '';
                $rowSaved['scope_label'] = 'Sin agrupación';
                $rowSaved['scope_name'] = 'Sin agrupación';
                $rowSaved['scope_href'] = '';
                $rowSaved['scope_key'] = 'none';
                $rowSaved['scope_group_title'] = 'Sin agrupación';
                $rowSaved['chapter_href'] = '';
                $savedTopics[] = $rowSaved;
                $savedTopicsByTopicId[(int)($rowSaved['topic_id'] ?? 0)] = $rowSaved;
                if (!isset($savedTopicsGrouped['none'])) {
                    $savedTopicsGrouped['none'] = ['title' => 'Sin agrupación', 'items' => []];
                }
                $savedTopicsGrouped['none']['items'][] = $rowSaved;
            }
            mysqli_free_result($rsSaved);
        }
    }
}

if ($topicId > 0) {
    if (!$hasSavedTopicsTable || !isset($savedTopicsByTopicId[$topicId])) {
        if (!headers_sent()) {
            http_response_code(404);
        }
        $error = 'Tema no disponible.';
        $topicId = 0;
    } else {
        $selectedSavedTopic = $savedTopicsByTopicId[$topicId];
    }
}

if ($topicId > 0) {
    if ($smfMessagesTable === '') {
        $error = 'No se encontro la tabla smf_messages (ni local ni en esquema smf).';
    } else {
        if ($smfMembersTable !== '' && $smfAttachmentsTable !== '') {
            $query = "SELECT
                        sm.id_msg AS message_id,
                        sm.subject,
                        COALESCE(smm.real_name, sm.poster_name) AS poster_name,
                        sm.poster_time,
                        sm.body,
                        sm.id_member,
                        COALESCE(
                            MAX(CASE WHEN sa.filename IS NULL OR sa.filename = '' THEN NULL ELSE CONCAT('https://naufragio-foros.duckdns.org/custom_avatar/', sa.filename) END),
                            MAX(NULLIF(smm.avatar, '')),
                            NULL
                        ) AS poster_avatar
                      FROM {$smfMessagesTable} sm
                      LEFT JOIN {$smfMembersTable} smm ON smm.id_member = sm.id_member
                      LEFT JOIN {$smfAttachmentsTable} sa ON sm.id_member = sa.id_member AND sa.attachment_type = 1
                      WHERE sm.id_topic = ?
                      GROUP BY sm.id_msg, sm.subject, sm.poster_name, sm.poster_time, sm.body, sm.id_member, smm.real_name
                      ORDER BY sm.poster_time ASC, sm.id_msg ASC";
        } elseif ($smfMembersTable !== '') {
            $query = "SELECT
                        sm.id_msg AS message_id,
                        sm.subject,
                        COALESCE(smm.real_name, sm.poster_name) AS poster_name,
                        sm.poster_time,
                        sm.body,
                        sm.id_member,
                        NULLIF(smm.avatar, '') AS poster_avatar
                      FROM {$smfMessagesTable} sm
                      LEFT JOIN {$smfMembersTable} smm ON smm.id_member = sm.id_member
                      WHERE sm.id_topic = ?
                      ORDER BY sm.poster_time ASC, sm.id_msg ASC";
        } else {
            $query = "SELECT
                        sm.id_msg AS message_id,
                        sm.subject,
                        sm.poster_name,
                        sm.poster_time,
                        sm.body,
                        sm.id_member,
                        NULL AS poster_avatar
                      FROM {$smfMessagesTable} sm
                      WHERE sm.id_topic = ?
                      ORDER BY sm.poster_time ASC, sm.id_msg ASC";
        }

        $stmt = mysqli_prepare($link, $query);
        if (!$stmt) {
            error_log('forum_topic_viewer.prepare_failed: ' . mysqli_error($link));
            $error = 'No se pudo cargar el tema solicitado.';
        } else {
            mysqli_stmt_bind_param($stmt, 'i', $topicId);
            if (!mysqli_stmt_execute($stmt)) {
                error_log('forum_topic_viewer.execute_failed: ' . mysqli_stmt_error($stmt));
                $error = 'No se pudo cargar el tema solicitado.';
            } else {
                $res = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($res)) {
                    $messages[] = $row;
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$metaTitle = "Visor de temas de foro | Heaven's Gate";
$metaDescription = "Visualiza temas del foro con render BBCode.";
$panelTitle = 'Visualizador de mensajes SMF (BBCode + snippets)';

if (is_array($selectedSavedTopic)) {
    $chapterName = trim((string)($selectedSavedTopic['chapter_name'] ?? ''));
    $topicName = trim((string)($selectedSavedTopic['topic_name'] ?? ''));
    $seasonName = trim((string)($selectedSavedTopic['season_name'] ?? ''));
    $chapterNumber = (int)($selectedSavedTopic['chapter_number'] ?? 0);
    $topicDesc = trim((string)($selectedSavedTopic['topic_description'] ?? ''));

    $pieces = [];
    if ($chapterName !== '') {
        $pieces[] = $chapterName;
    }
    if ($seasonName !== '') {
        $pieces[] = $seasonName;
    }
    if ($chapterNumber > 0) {
        $pieces[] = 'Ep. ' . $chapterNumber;
    }
    $pieces[] = "Foro";
    $pieces[] = "Heaven's Gate";
    $metaTitle = implode(' | ', $pieces);

    if ($topicDesc !== '') {
        $metaDescription = $topicDesc;
    } else {
        $descPieces = [];
        if ($topicName !== '') {
            $descPieces[] = $topicName;
        }
        if ($chapterName !== '') {
            $descPieces[] = 'Episodio: ' . $chapterName;
        }
        if ($seasonName !== '') {
            $descPieces[] = 'Temporada: ' . $seasonName;
        }
        $metaDescription = !empty($descPieces)
            ? implode(' | ', $descPieces)
            : $metaDescription;
    }

    if ($chapterName !== '') {
        $panelTitle = 'Foro del episodio: ' . $chapterName;
    } elseif ($topicName !== '') {
        $panelTitle = $topicName;
    }
} elseif (!empty($messages)) {
    $firstSubject = trim((string)($messages[0]['subject'] ?? ''));
    if ($firstSubject !== '') {
        $metaTitle = $firstSubject . " | Foro | Heaven's Gate";
        $metaDescription = "Tema del foro: " . $firstSubject;
        $panelTitle = $firstSubject;
    }
}

if (function_exists('setMetaFromPage')) {
    setMetaFromPage($metaTitle, $metaDescription, null, 'article');
}

?>
<?php
$hgfvAssets = <<<'HTML'
<link href="/assets/vendor/fonts/quicksand/quicksand.css" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/hg-embeds.css">
<link rel="stylesheet" href="/assets/css/pages/forum-topic-viewer.css">
HTML;

if (!$hgfvEmbedded) {
    echo "<!doctype html>\n<html lang='es'>\n<head>\n";
    echo "<meta charset='UTF-8'>\n<meta name='viewport' content='width=device-width, initial-scale=1.0'>\n<title>" . h($metaTitle) . "</title>\n";
    echo $hgfvAssets . "\n</head>\n<body>\n";
} elseif (function_exists('hg_page_register_stylesheet')) {
    hg_page_register_stylesheet('/assets/vendor/fonts/quicksand/quicksand.css');
    hg_page_register_stylesheet('/assets/css/hg-embeds.css');
    hg_page_register_stylesheet('/assets/css/pages/forum-topic-viewer.css');
} else {
    echo $hgfvAssets . "\n";
}
?>
<section class="hgfv-root">
    <div class="hgfv-wrap">
        <section class="hgfv-panel hgfv-top">
            <h1><?= h($panelTitle) ?></h1>
            <?php if (empty($savedTopics)): ?>
                <div class="hgfv-thread-head">No hay temas públicos autorizados para el visor.</div>
            <?php endif; ?>

            <?php if (!empty($savedTopics)): ?>
                <div class="hgfv-topic-browser<?= $topicId > 0 ? ' is-collapsed' : '' ?>" id="hgfv-topic-browser">
                    <div class="hgfv-topic-browser-head">
                        <div class="hgfv-topic-browser-summary">
                            <strong>Cambiar capítulo</strong>
                            <?php if ($topicId > 0): ?>
                                <span>Abre el catálogo solo cuando lo necesites.</span>
                            <?php else: ?>
                                <span>Busca y selecciona un capítulo para empezar.</span>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="hgfv-topic-browser-toggle" id="hgfv-topic-browser-toggle" aria-expanded="<?= $topicId > 0 ? 'false' : 'true' ?>">
                            <?= $topicId > 0 ? 'Cambiar capítulo' : 'Ver capítulos' ?>
                        </button>
                    </div>
                    <div class="hgfv-topic-browser-body">
                        <input class="hgfv-topic-search" id="hgfv-topic-search" type="search" placeholder="Buscar por título, episodio o agrupación">
                    <div class="hgfv-topic-groups" id="hgfv-topic-groups">
                        <?php foreach ($savedTopicsGrouped as $scopeGroup): ?>
                            <section class="hgfv-topic-group">
                                <div class="hgfv-topic-group-title"><?= h((string)($scopeGroup['title'] ?? 'Sin agrupación')) ?></div>
                                <div class="hgfv-topic-cards">
                                <?php foreach (($scopeGroup['items'] ?? []) as $topicRow): ?>
                                    <?php
                                        $tId = (int)($topicRow['topic_id'] ?? 0);
                                        if ($tId <= 0) { continue; }
                                        $tName = trim((string)($topicRow['topic_name'] ?? '')) ?: ('Tema #' . $tId);
                                        $chapterBadge = trim((string)($topicRow['chapter_badge'] ?? ''));
                                        $scopeTitle = trim((string)($topicRow['scope_group_title'] ?? 'Sin agrupación'));
                                        $topicSearch = strtolower($tName . ' ' . $chapterBadge . ' ' . $scopeTitle);
                                    ?>
                                    <a class="hgfv-topic-card<?= ($topicId === $tId) ? ' is-current' : '' ?>" href="/tools/forum-topic-viewer?id_topic=<?= $tId ?>" data-hgfv-topic data-hgfv-search="<?= h($topicSearch) ?>">
                                        <span class="hgfv-topic-card-title"><?= h($tName) ?></span>
                                        <span class="hgfv-topic-card-meta"><?= h($chapterBadge !== '' ? $chapterBadge : 'Sin episodio') ?></span>
                                    </a>
                                <?php endforeach; ?>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                        <p class="hgfv-topic-empty" id="hgfv-topic-empty" hidden>No hay temas que coincidan con la búsqueda.</p>
                    </div>
                </div>
            <?php elseif ($hasSavedTopicsTable): ?>
                <div class="hgfv-thread-head">No hay temas activos en `public_fact_tools_topic_viewer`.</div>
            <?php endif; ?>

            <?php if (is_array($selectedSavedTopic)): ?>
                <div class="hgfv-thread-head">
                    <?php
                        $chapterName = trim((string)($selectedSavedTopic['chapter_name'] ?? ''));
                        $seasonName = trim((string)($selectedSavedTopic['season_name'] ?? ''));
                        $chapterNumber = (int)($selectedSavedTopic['chapter_number'] ?? 0);
                        $scopeLabel = trim((string)($selectedSavedTopic['scope_label'] ?? ''));
                        $scopeName = trim((string)($selectedSavedTopic['scope_name'] ?? ''));
                        $chapterHref = trim((string)($selectedSavedTopic['chapter_href'] ?? ''));
                        $scopeHref = trim((string)($selectedSavedTopic['scope_href'] ?? ''));
                    ?>
                    <?php if ($chapterName !== ''): ?>
                        Episodio:
                        <?php if ($chapterHref !== ''): ?>
                            <a href="<?= h($chapterHref) ?>" target="_blank" rel="noopener noreferrer"><?= h($chapterName) ?></a>
                        <?php else: ?>
                            <strong><?= h($chapterName) ?></strong>
                        <?php endif; ?>
                        <?php if ($seasonName !== ''): ?> | Temporada: <?= h($seasonName) ?><?php endif; ?>
                        <?php if ($chapterNumber > 0): ?> | Nº episodio: <?= $chapterNumber ?><?php endif; ?>
                    <?php endif; ?>
                    <?php if ($scopeName !== '' && $scopeName !== 'Sin agrupación'): ?>
                        <br>
                        Agrupación:
                        <?php if ($scopeHref !== ''): ?>
                            <a href="<?= h($scopeHref) ?>" target="_blank" rel="noopener noreferrer"><?= h($scopeLabel . ' · ' . $scopeName) ?></a>
                        <?php else: ?>
                            <strong><?= h($scopeLabel . ' · ' . $scopeName) ?></strong>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="hgfv-error"><?= h($error) ?></div>
            <?php endif; ?>

            <?php if ($topicId > 0 && $error === ''): ?>
                <div class="hgfv-thread-head">
                    <?php /* Resultado para `id_topic=<?= $topicId ?>`: <?= count($messages) ?> mensaje(s), orden cronológico ascendente. */ ?>
                    Resultado: <?= count($messages) ?> mensaje(s), orden cronológico ascendente.
                </div>
                <?php if (!empty($messages)): ?>
                    <?php
                        $tocCount = count($messages);
                        $tocCompact = $tocCount > 8;
                        $tocHiddenCount = max(0, $tocCount - 8);
                    ?>
                    <div class="hgfv-reader-tools">
                        <a class="hgfv-last-message-link" href="<?= h($currentTopicUrl !== '' ? ($currentTopicUrl . '#msg-' . (int)($messages[count($messages) - 1]['message_id'] ?? 0)) : ('#msg-' . (int)($messages[count($messages) - 1]['message_id'] ?? 0))) ?>">Ir al último mensaje</a>
                        <span><?= $tocCount ?> mensajes</span>
                    </div>
                    <div class="hgfv-copy-row">
                        <button type="button" class="hgfv-copy-btn" id="hgfv-copy-all-btn" title="Copiar todo el hilo" aria-label="Copiar todo el hilo">📑</button>
                        <span class="hgfv-copy-status" id="hgfv-copy-status"></span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <?php if (!empty($messages)): ?>
        <div class="hgfv-reader-layout">
            <div class="hgfv-toc-popover" id="hgfv-toc-popover" hidden>
                <nav class="hgfv-toc<?= $tocCompact ? ' is-collapsed' : '' ?>" aria-label="Tabla de contenidos del hilo">
                    <div class="hgfv-toc-head">
                        <h2>Tabla de contenidos</h2>
                        <?php if ($tocCompact): ?>
                            <button type="button" class="hgfv-toc-toggle" aria-expanded="false" data-hidden-count="<?= $tocHiddenCount ?>">
                                Ver todos
                            </button>
                        <?php endif; ?>
                    </div>
                    <ul class="hgfv-toc-list">
                        <?php foreach ($messages as $tocIndex => $tocMsg): ?>
                            <?php
                                $tocMessageId = (int)($tocMsg['message_id'] ?? 0);
                                if ($tocMessageId <= 0) { continue; }
                                $tocSubject = trim((string)($tocMsg['subject'] ?? ''));
                                $tocPoster = trim((string)($tocMsg['poster_name'] ?? ''));
                                $tocPosterTime = (int)($tocMsg['poster_time'] ?? 0);
                                $tocHumanTime = $tocPosterTime > 0 ? hg_forum_format_post_time($tocPosterTime, 'Y-m-d H:i T') : 'Sin fecha';
                            ?>
                            <li>
                                <a href="<?= h($currentTopicUrl !== '' ? ($currentTopicUrl . '#msg-' . $tocMessageId) : ('#msg-' . $tocMessageId)) ?>" data-hgfv-toc-link>
                                    <span class="hgfv-toc-title"><?= ($tocIndex + 1) ?>. <?= h($tocSubject !== '' ? $tocSubject : '(Sin asunto)') ?></span>
                                    <span class="hgfv-toc-meta"><?= h($tocPoster !== '' ? $tocPoster : 'Desconocido') ?> · <?= h($tocHumanTime) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            </div>

            <div id="hgfv-messages-root">
            <?php foreach ($messages as $msg): ?>
                <?php
                    $messageId = (int)($msg['message_id'] ?? 0);
                    $subject = trim((string)($msg['subject'] ?? ''));
                    $poster = trim((string)($msg['poster_name'] ?? ''));
                    $posterAvatar = hgfv_normalize_author_avatar_url((string)($msg['poster_avatar'] ?? ''));
                    $posterInitial = hgfv_author_initial($poster);
                    $posterTime = (int)($msg['poster_time'] ?? 0);
                    $humanTime = $posterTime > 0 ? hg_forum_format_post_time($posterTime, 'Y-m-d H:i:s T') : 'Sin fecha';
                    $parsedBody = parse_forum_body($link, (string)($msg['body'] ?? ''));
                    $messageDomId = $messageId > 0 ? 'msg-' . $messageId : '';
                    $forumMessageHref = ($topicId > 0 && $messageId > 0)
                        ? 'https://naufragio-foros.duckdns.org/index.php/topic,' . $topicId . '.msg' . $messageId . '.html#new'
                        : '';
                ?>
                <?php if ($messageId > 0): ?>
                    <span class="hgfv-message-anchor" id="<?= $messageId ?>" aria-hidden="true"></span>
                <?php endif; ?>
                <article class="hgfv-message" data-copy-scope="message" data-author="<?= h($poster !== '' ? $poster : 'Desconocido') ?>" data-date="<?= h($humanTime) ?>"<?= $messageDomId !== '' ? ' id="' . h($messageDomId) . '" data-message-id="' . $messageId . '"' : '' ?>>
                    <div class="hgfv-message-head">
                        <h2><?= h($subject !== '' ? $subject : '(Sin asunto)') ?></h2>
                        <div class="hgfv-message-actions">
                            <?php if ($forumMessageHref !== ''): ?>
                                <a class="hgfv-forum-link" href="<?= h($forumMessageHref) ?>" target="_blank" rel="noopener noreferrer" title="Abrir mensaje en el foro" aria-label="Abrir mensaje en el foro">&#8599;</a>
                            <?php endif; ?>
                            <button type="button" class="hgfv-copy-btn hgfv-copy-one-btn" title="Copiar este mensaje" aria-label="Copiar este mensaje">📑</button>
                        </div>
                    </div>
                    <div class="hgfv-meta hgfv-meta-row">
                        <?php if ($posterAvatar !== ''): ?>
                            <img class="hgfv-author-avatar" src="<?= h($posterAvatar) ?>" alt="avatar de <?= h($poster !== '' ? $poster : 'autor') ?>">
                        <?php else: ?>
                            <span class="hgfv-author-fallback"><?= h($posterInitial) ?></span>
                        <?php endif; ?>
                        <span class="hgfv-meta-text">
                            <strong><?= h($poster !== '' ? $poster : 'Desconocido') ?></strong> |
                            <?php //unix: <?= $posterTime > 0 ? $posterTime : 'n/d' | ?>
                            <?= h($humanTime) ?>
                        </span>
                    </div>
                    <div class="hgfv-body"><?= $parsedBody ?></div>
                </article>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
        <?php if (!empty($messages)): ?>
        <nav class="hgfv-jump-nav" aria-label="Navegación entre mensajes">
            <button type="button" id="hgfv-prev-message" title="Mensaje anterior" aria-label="Mensaje anterior">&#8592;</button>
            <button type="button" class="hgfv-jump-status" id="hgfv-jump-status" aria-expanded="false" aria-controls="hgfv-toc-popover" title="Abrir índice de mensajes">1 / <?= count($messages) ?></button>
            <button type="button" id="hgfv-next-message" title="Mensaje siguiente" aria-label="Mensaje siguiente">&#8594;</button>
        </nav>
        <?php endif; ?><script>
var hgfvMetaTitle = <?= json_encode((string)$metaTitle, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE); ?>;
var hgfvMetaDescription = <?= json_encode((string)$metaDescription, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE); ?>;
(function(){
    if (typeof document === 'undefined') return;
    if (hgfvMetaTitle && String(hgfvMetaTitle).trim() !== '') {
        document.title = String(hgfvMetaTitle);
    }
    if (hgfvMetaDescription && String(hgfvMetaDescription).trim() !== '') {
        var metaDesc = document.querySelector('meta[name="description"]');
        if (!metaDesc) {
            metaDesc = document.createElement('meta');
            metaDesc.setAttribute('name', 'description');
            if (document.head) {
                document.head.appendChild(metaDesc);
            }
        }
        if (metaDesc) {
            metaDesc.setAttribute('content', String(hgfvMetaDescription));
        }
    }
})();

function getLuminance(r, g, b) {
    var a = [r, g, b].map(function(v) {
        v /= 255;
        return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2];
}

function detectAndApplyTextColor() {
    var boxes = document.querySelectorAll('.hgfv-root .hg-inline-message .msg_body');
    for (var i = 0; i < boxes.length; i++) {
        var style = getComputedStyle(boxes[i]);
        var bgColor = style.backgroundColor || '';
        var rgb = bgColor.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/);
        if (!rgb) {
            continue;
        }
        var lum = getLuminance(+rgb[1], +rgb[2], +rgb[3]);
        boxes[i].classList.add(lum < 0.5 ? 'dark-text' : 'light-text');
    }
}

window.addEventListener('load', detectAndApplyTextColor);

(function(){
    var previous = document.getElementById('hgfv-prev-message');
    var next = document.getElementById('hgfv-next-message');
    var status = document.getElementById('hgfv-jump-status');
    var messages = Array.prototype.slice.call(document.querySelectorAll('.hgfv-message'));
    if (!previous || !next || !messages.length) return;

    function activeIndex() {
        var best = 0;
        var bestDistance = Infinity;
        for (var i = 0; i < messages.length; i++) {
            var distance = Math.abs(messages[i].getBoundingClientRect().top - 110);
            if (distance < bestDistance) {
                bestDistance = distance;
                best = i;
            }
        }
        return best;
    }

    function updateNav() {
        var index = activeIndex();
        previous.disabled = index <= 0;
        next.disabled = index >= messages.length - 1;
        if (status) {
            var current = messages[index];
            var author = current ? String(current.getAttribute('data-author') || '') : '';
            status.textContent = (index + 1) + ' / ' + messages.length + (author ? ' · ' + author : '');
        }
        document.querySelectorAll('[data-hgfv-toc-link]').forEach(function(link){ link.classList.remove('is-active'); });
        var currentId = messages[index] ? messages[index].id : '';
        if (currentId) {
            var activeLink = document.querySelector('[data-hgfv-toc-link][href$="#' + currentId + '"]');
            if (activeLink) activeLink.classList.add('is-active');
        }
    }

    function move(step) {
        var index = activeIndex();
        var target = Math.max(0, Math.min(messages.length - 1, index + step));
        messages[target].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    previous.addEventListener('click', function(){ move(-1); });
    next.addEventListener('click', function(){ move(1); });
    window.addEventListener('scroll', updateNav, { passive: true });
    window.addEventListener('resize', updateNav);
    updateNav();
})();

(function(){
    var browser = document.getElementById('hgfv-topic-browser');
    var toggle = document.getElementById('hgfv-topic-browser-toggle');
    var search = document.getElementById('hgfv-topic-search');
    var empty = document.getElementById('hgfv-topic-empty');
    if (!browser || !search) return;

    if (toggle) {
        toggle.addEventListener('click', function(){
            var collapsed = browser.classList.toggle('is-collapsed');
            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            toggle.textContent = collapsed ? 'Cambiar capítulo' : 'Cerrar capítulos';
            if (!collapsed) {
                window.setTimeout(function(){ search.focus(); }, 50);
            }
        });
    }

    search.addEventListener('input', function(){
        var query = String(search.value || '').toLowerCase().trim();
        var visible = 0;
        Array.prototype.forEach.call(browser.querySelectorAll('[data-hgfv-topic]'), function(card){
            var show = !query || String(card.getAttribute('data-hgfv-search') || '').indexOf(query) !== -1;
            card.hidden = !show;
            if (show) visible++;
        });
        Array.prototype.forEach.call(browser.querySelectorAll('.hgfv-topic-group'), function(group){
            group.hidden = !group.querySelector('[data-hgfv-topic]:not([hidden])');
        });
        if (empty) empty.hidden = visible !== 0;
    });
})();

(function(){
    var toc = document.querySelector('.hgfv-toc');
    var toggle = toc ? toc.querySelector('.hgfv-toc-toggle') : null;
    var popover = document.getElementById('hgfv-toc-popover');
    var trigger = document.getElementById('hgfv-jump-status');

    if (toc && toggle) {
        toggle.addEventListener('click', function(){
            var collapsed = toc.classList.toggle('is-collapsed');
            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            toggle.textContent = collapsed ? 'Ver todos' : 'Ver recientes';
        });
    }

    function setPopover(open) {
        if (!popover || !trigger) return;
        popover.hidden = !open;
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            var active = popover.querySelector('[data-hgfv-toc-link].is-active');
            if (active && active.scrollIntoView) {
                window.setTimeout(function(){
                    active.scrollIntoView({ block: 'nearest' });
                }, 0);
            }
        }
    }

    if (trigger && popover) {
        trigger.addEventListener('click', function(event){
            event.stopPropagation();
            setPopover(popover.hidden);
        });

        popover.addEventListener('click', function(event){
            event.stopPropagation();
        });

        document.addEventListener('click', function(){
            if (!popover.hidden) setPopover(false);
        });

        document.addEventListener('keydown', function(event){
            if (event.key === 'Escape' && !popover.hidden) {
                setPopover(false);
                trigger.focus();
            }
        });

        document.querySelectorAll('[data-hgfv-toc-link]').forEach(function(link){
            link.addEventListener('click', function(){
                setPopover(false);
            });
        });
    }
})();

(function(){
    var button = document.getElementById('hgfv-copy-all-btn');
    var status = document.getElementById('hgfv-copy-status');
    var root = document.getElementById('hgfv-messages-root');
    if (!root) return;

    function setStatus(message, type) {
        if (!status) return;
        status.textContent = message || '';
        status.classList.remove('is-ok', 'is-error');
        if (type === 'ok') {
            status.classList.add('is-ok');
        } else if (type === 'error') {
            status.classList.add('is-error');
        }
    }

    function buildPlainTextFromArticles(articles) {
        var chunks = [];

        function youtubeWatchUrlFromEmbedSrc(src) {
            var value = String(src || '').trim();
            var match = value.match(/youtube(?:-nocookie)?\.com\/embed\/([a-zA-Z0-9_-]{6,20})/i);
            if (!match) {
                return '';
            }
            return 'https://www.youtube.com/watch?v=' + match[1];
        }

        function bodyPlainTextWithEmbeds(body) {
            if (!body) {
                return '';
            }

            var clone = body.cloneNode(true);
            var youtubeLinks = [];

            function insertBoundaryText(node, text, before) {
                if (!node || !node.parentNode) {
                    return;
                }
                var sibling = before ? node.previousSibling : node.nextSibling;
                if (sibling && sibling.nodeType === Node.TEXT_NODE && String(sibling.textContent || '').indexOf(text) !== -1) {
                    return;
                }
                node.parentNode.insertBefore(document.createTextNode(text), before ? node : node.nextSibling);
            }

            clone.querySelectorAll('.bb-youtube iframe').forEach(function(iframe) {
                var url = youtubeWatchUrlFromEmbedSrc(iframe.getAttribute('src'));
                if (url) {
                    youtubeLinks.push(url);
                }
            });

            clone.querySelectorAll('.bb-youtube').forEach(function(node) {
                node.parentNode.replaceChild(document.createTextNode(''), node);
            });

            clone.querySelectorAll('br').forEach(function(node) {
                node.parentNode.replaceChild(document.createTextNode('\n'), node);
            });

            clone.querySelectorAll([
                'blockquote',
                '.bb-quote-head',
                '.hg-inline-roll',
                '.hg-inline-message',
                '.roll-main-box',
                '.msg_main_box',
                '.msg_name_box',
                '.msg_container',
                '.hg-bb-spoiler',
                '.hg-bb-spoiler-body',
                '.hg-bb-align-left',
                '.hg-bb-align-center',
                '.hg-bb-align-right',
                'p',
                'div',
                'ul',
                'ol',
                'li',
                'hr'
            ].join(',')).forEach(function(node) {
                insertBoundaryText(node, '\n', true);
                insertBoundaryText(node, '\n', false);
            });

            var text = (clone.textContent || '')
                .replace(/\u00a0/g, ' ')
                .replace(/[ \t]+\n/g, '\n')
                .replace(/\n[ \t]+/g, '\n')
                .replace(/\n{3,}/g, '\n\n')
                .trim();

            if (youtubeLinks.length) {
                text += (text ? '\n\n' : '') + youtubeLinks.join('\n');
            }
            return text.trim();
        }

        articles.forEach(function(article) {
            var title = article.querySelector('h2');
            var meta = article.querySelector('.hgfv-meta-text');
            var body = article.querySelector('.hgfv-body');
            var parts = [];

            if (title) {
                parts.push((title.innerText || title.textContent || '').trim());
            }
            if (meta) {
                parts.push((meta.innerText || meta.textContent || '').replace(/\s+/g, ' ').trim());
            }
            if (body) {
                parts.push(bodyPlainTextWithEmbeds(body));
            }

            var block = parts.filter(Boolean).join('\n');
            if (block !== '') {
                chunks.push(block);
            }
        });

        return chunks.join('\n\n--------------------\n\n').trim();
    }

    async function copyText(text) {
        if (!text) {
            throw new Error('empty');
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
        } else {
            var temp = document.createElement('textarea');
            temp.value = text;
            temp.setAttribute('readonly', 'readonly');
            temp.style.position = 'absolute';
            temp.style.left = '-9999px';
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            document.body.removeChild(temp);
        }
    }

    function pulseButton(buttonNode, ok) {
        if (!buttonNode) return;
        var old = buttonNode.textContent;
        buttonNode.textContent = ok ? 'OK' : 'ERR';
        window.setTimeout(function() {
            buttonNode.textContent = old;
        }, 1000);
    }

    async function copyAllText() {
        try {
            await copyText(buildPlainTextFromArticles(root.querySelectorAll('.hgfv-message')));
            setStatus('Texto copiado al portapapeles.', 'ok');
        } catch (err) {
            setStatus(err && err.message === 'empty' ? 'No hay texto visible para copiar.' : 'No se pudo copiar automáticamente.', 'error');
        }
    }

    if (button) {
        button.addEventListener('click', copyAllText);
    }

    root.querySelectorAll('.hgfv-copy-one-btn').forEach(function(copyBtn) {
        copyBtn.addEventListener('click', async function() {
            var article = copyBtn.closest('.hgfv-message');
            try {
                await copyText(buildPlainTextFromArticles(article ? [article] : []));
                pulseButton(copyBtn, true);
                setStatus('Mensaje copiado al portapapeles.', 'ok');
            } catch (err) {
                pulseButton(copyBtn, false);
                setStatus(err && err.message === 'empty' ? 'No hay texto visible para copiar.' : 'No se pudo copiar automáticamente.', 'error');
            }
        });
    });
})();
</script>
<?php if (!$hgfvEmbedded): ?>
</body>
</html>
<?php endif; ?>
