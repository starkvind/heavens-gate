<?php
require_once __DIR__ . '/registry.php';
require_once __DIR__ . '/publication.php';
/**
 * Public read model for editorial revelation layers.
 *
 * Two-level visibility gate: a layer must be published AND each text field or
 * relation must be published on its own. Hidden records must never reach public
 * controllers, templates, exports, API responses, maps, tooltips, search
 * endpoints or JavaScript. The spoiler tables are separate from the legacy
 * public relationship table by design.
 *
 * A missing/unavailable schema fails closed: [] is returned, never a draft.
 */

if (!function_exists('hg_spoilers_public_layers')) {
    function hg_spoilers_public_layers(mysqli $link, string $entityKind, int $entityId): array
    {
        if ($entityId <= 0 || !hg_spoilers_entity_is_public($link, $entityKind, $entityId)) return [];
        try {
            $stmt = $link->prepare(
                "SELECT id, title, content_text
                   FROM fact_spoiler_layers
                  WHERE entity_kind = ? AND entity_id = ? AND is_published = 1
                  ORDER BY id ASC"
            );
            if (!$stmt) return [];
            $stmt->bind_param('si', $entityKind, $entityId);
            if (!$stmt->execute()) { $stmt->close(); return []; }
            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
            $stmt->close();
            if (!$rows) return [];
            $ids = array_map(static fn(array $row): int => (int)$row['id'], $rows);
            $layerIdList = implode(',', $ids);
            $fieldStmt = $link->prepare("SELECT t.layer_id, t.field_key, t.field_label, t.content_text, t.sort_order
                                           FROM fact_spoiler_layer_texts t
                                          WHERE t.layer_id IN ($layerIdList)
                                            AND t.is_published = 1
                                          ORDER BY t.layer_id, t.sort_order, t.id");
            if (!$fieldStmt) return [];
            if (!$fieldStmt->execute()) { $fieldStmt->close(); return []; }
            $fieldResult = $fieldStmt->get_result();
            if (!$fieldResult) { $fieldStmt->close(); return []; }
            $fieldsByLayer = [];
            while ($field = $fieldResult->fetch_assoc()) {
                $layerId = (int)$field['layer_id'];
                unset($field['layer_id']);
                $fieldsByLayer[$layerId][] = $field;
            }
            $fieldStmt->close();
            $visibleRows = [];
            foreach ($rows as $row) {
                $fields = $fieldsByLayer[(int)$row['id']] ?? [];
                if (trim((string)$row['content_text']) === '' && !$fields) continue;
                $row['text_fields'] = $fields;
                $visibleRows[] = $row;
            }
            return $visibleRows;
        } catch (Throwable $error) {
            error_log('hg_spoilers_public_layers: spoiler data unavailable');
            return [];
        }
    }
}

if (!function_exists('hg_spoilers_public_character_relations')) {
    function hg_spoilers_public_character_relations(mysqli $link, int $characterId, string $excludedChronicles = ''): array
    {
        if ($characterId <= 0) return [];
        // The existing domain helper normalizes chronicle IDs; do not interpolate request data.
        $condition = function_exists('hg_characters_chronicle_condition')
            ? hg_characters_chronicle_condition('p2', $excludedChronicles)
            : '1=1';
        $scope = $condition === '1=1' ? '' : ' AND ' . $condition;
        $rows = [];
        foreach (['outgoing' => ['source_id', 'target_id'], 'incoming' => ['target_id', 'source_id']] as $direction => $keys) {
            [$match, $other] = $keys;
            // A layer always belongs to the source character of its guarded relations.
            $sql = "SELECT -sr.id AS id, sr.source_id, sr.target_id, sr.relation_type,
                           sr.tag, sr.importance, sr.description, sr.arrows,
                           p2.id AS other_id, p2.name, p2.name AS other_name,
                           p2.alias, p2.alias AS other_alias, p2.image_url, p2.gender,
                           '" . $direction . "' AS direction
                      FROM bridge_spoiler_character_relations sr
                      INNER JOIN fact_spoiler_layers sl ON sl.id = sr.layer_id
                      INNER JOIN public_fact_characters owner ON owner.id = sr.source_id
                      INNER JOIN public_fact_characters target ON target.id = sr.target_id
                      INNER JOIN public_fact_characters p2 ON p2.id = sr." . $other . "
                     WHERE sr." . $match . " = ?
                       AND sl.entity_kind = 'character'
                       AND sl.entity_id = sr.source_id
                       AND sl.is_published = 1
                       AND sr.is_published = 1" . $scope;
            try {
                $stmt = $link->prepare($sql);
                if (!$stmt) return [];
                $stmt->bind_param('i', $characterId);
                if (!$stmt->execute()) { $stmt->close(); return []; }
                $result = $stmt->get_result();
                if (!$result) { $stmt->close(); return []; }
                $rows = array_merge($rows, $result->fetch_all(MYSQLI_ASSOC));
                $stmt->close();
            } catch (Throwable $error) {
                error_log('hg_spoilers_public_character_relations: spoiler data unavailable');
                return [];
            }
        }
        return $rows;
    }
}

if (!function_exists('hg_spoilers_public_graph_relations')) {
    function hg_spoilers_public_graph_relations(mysqli $link): array
    {
        try {
            $result = $link->query(
                "SELECT -sr.id AS id, sr.source_id, sr.target_id, sr.relation_type,
                        sr.tag, sr.importance, sr.description, sr.arrows
                   FROM bridge_spoiler_character_relations sr
                   INNER JOIN fact_spoiler_layers sl ON sl.id = sr.layer_id
                   INNER JOIN public_fact_characters owner ON owner.id = sr.source_id
                   INNER JOIN public_fact_characters target ON target.id = sr.target_id
                  WHERE sl.entity_kind = 'character'
                    AND sl.entity_id = sr.source_id
                    AND sl.is_published = 1
                    AND sr.is_published = 1"
            );
            if (!$result) return [];
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
            return $rows;
        } catch (Throwable $error) {
            error_log('hg_spoilers_public_graph_relations: spoiler data unavailable');
            return [];
        }
    }
}

/** Resolve structured references without revealing whether a hidden owner exists. */
function hg_spoilers_reference_is_public(?mysqli $link, string $kind, string $reference): bool
{
    $aliases = ['episode'=>'chapter','doc'=>'document','items'=>'item','fact_items'=>'item','poi'=>'map_poi','event'=>'timeline_event'];
    $kind = $aliases[$kind] ?? $kind;
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec) return true;
    if (!$link) return false;
    if (ctype_digit($reference)) return hg_spoilers_entity_is_public($link, $kind, (int)$reference);
    $table = hg_spoilers_public_table($spec[0]);
    try {
        $stmt = $link->prepare("SELECT id FROM `$table` WHERE pretty_id=? LIMIT 1");
        if (!$stmt) return false;
        $stmt->bind_param('s', $reference);
        $row = $stmt->execute() ? $stmt->get_result()?->fetch_assoc() : null;
        $stmt->close();
        return $row && hg_spoilers_entity_is_public($link, $kind, (int)$row['id']);
    } catch (Throwable $error) { return false; }
}

/** Both declared mention identity and its destination must remain visible. */
function hg_spoilers_href_references(string $href): array
{
            $url = parse_url(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($url === false) return [];
            $host = strtolower((string)($url['host'] ?? ''));
            if ($host !== '' && !in_array($host, ['naufragio-heavensgate.duckdns.org', 'heavensgate.duckdns.org'], true)) return [];
            $path = (string)($url['path'] ?? '');
            $paths = ['characters'=>'character','groups'=>'group','organizations'=>'organization','chapters'=>'chapter','seasons'=>'season','chronicles'=>'chronicle','documents'=>'document'];
            if (preg_match('~^/(characters|groups|organizations|chapters|seasons|chronicles|documents)/([^/?#]+)(?:/([^/?#]+))?/?$~', $path, $match)) {
                $kind = $paths[$match[1]];
                if ($match[1] === 'groups' && isset($match[3])) return [['organization',rawurldecode($match[2])],['group',rawurldecode($match[3])]];
                $reference = rawurldecode($match[1] === 'chronicles' ? $match[2] : ($match[3] ?? $match[2]));
            } elseif (preg_match('~^/(maps/poi|timeline/event)/([^/?#]+)/?$~', $path, $match)) {
                $kind = $match[1] === 'maps/poi' ? 'map_poi' : 'timeline_event';
                $reference = rawurldecode($match[2]);
            } elseif (preg_match('~^/inventory/(?:items/|[^/]+/)([^/?#]+)/?$~', $path, $match)) {
                $kind = 'item'; $reference = rawurldecode($match[1]);
            } else {
                $query = []; parse_str((string)($url['query'] ?? ''), $query);
                $legacy = ['chronicles'=>['chronicle','t'],'bio_chronicles'=>['chronicle','t'],'chronicle_image'=>['chronicle','t'],'muestrabio'=>['character','b'],'seechapter'=>['chapter','t'],'temp'=>['season','t'],'verdoc'=>['document','b'],'verobj'=>['item','b'],'maps_detail'=>['map_poi','id'],'timeline_event'=>['timeline_event','t']];
                if (($query['p'] ?? '') === 'seegroup') {
                    $legacy['seegroup'] = [(string)($query['t'] ?? '') === '2' ? 'organization' : 'group','b'];
                }
                $target = $legacy[(string)($query['p'] ?? '')] ?? null;
                if (!$target) return [];
                [$kind,$param] = $target; $reference = is_scalar($query[$param] ?? null) ? (string)$query[$param] : '';
            }
    return [[$kind, $reference]];
}

/** Server-side removal of identified entity references; never edits stored text.
 * Unstructured prose, static media and the external SMF site require editorial
 * review. This function deliberately does not guess identities from names.
 */
function hg_spoilers_public_markup(?mysqli $link, string $text): string
{
    $text = preg_replace_callback('/\[@([a-z_]+):([^\]\s]+)\]/i',
        static fn($m): string => hg_spoilers_reference_is_public($link, strtolower($m[1]), $m[2]) ? $m[0] : '', $text) ?? '';
    $text = preg_replace_callback('/\[hg_avatar\s*=\s*([0-9]+)(?:\:[a-z0-9_-]+)?(?:\s*,[^\]]*)?\s*\].*?\[\/hg_avatar\]/is',
        static fn($m): string => hg_spoilers_reference_is_public($link, 'character', $m[1]) ? $m[0] : '', $text) ?? '';
    $text = preg_replace_callback('/\[hg_item\]\s*([0-9]+)\s*\[\/hg_item\]/i',
        static fn($m): string => hg_spoilers_reference_is_public($link, 'item', $m[1]) ? $m[0] : '', $text) ?? '';
    if (!str_contains($text, '<')) return $text;
    if (!class_exists(DOMDocument::class)) return '';
    $dom = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    try {
        $ok = $dom->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $text . '</body></html>', LIBXML_NONET);
    } finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    if (!$ok) return '';
    $body = $dom->getElementsByTagName('body')->item(0);
    if (!$body) return '';
    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('.//*[@data-type and @data-id] | .//a[@href]', $body);
    if ($nodes === false) return '';
    foreach (iterator_to_array($nodes) as $node) {
        $references = hg_spoilers_href_references($node->getAttribute('href'));
        $kind = strtolower($node->getAttribute('data-type'));
        $reference = $node->getAttribute('data-id');
        if ($kind !== '' && $reference !== '') $references[] = [$kind,$reference];
        foreach ($references as [$kind,$reference]) {
            if (!hg_spoilers_reference_is_public($link, $kind, $reference)) {
                $node->parentNode?->removeChild($node);
                break;
            }
        }
    }
    $result = '';
    foreach ($body->childNodes as $child) $result .= $dom->saveHTML($child);
    return $result;
}

function hg_spoilers_public_projection(mysqli $link, mixed $data): mixed
{
    if (!is_array($data)) return $data;
    foreach ($data as $key=>$value) {
        if (is_array($value)) $data[$key] = hg_spoilers_public_projection($link, $value);
        elseif (is_string($value) && preg_match('/<\/?[a-z][^>]*>|\[@|\[hg_/i', $value)) {
            $data[$key] = hg_spoilers_public_markup($link, $value);
        }
    }
    return $data;
}

/** Shared presentation excerpts keep the same reference gate as HTML/JSON. */
function hg_spoilers_public_text(string $text): string
{
    if (!str_contains($text, '<') && !str_contains($text, '[@') && !str_contains($text, '[hg_')) return $text;
    global $link;
    return hg_spoilers_public_markup(isset($link) && $link instanceof mysqli ? $link : null, $text);
}

/** Search fields are trusted catalog expressions, never request identifiers. */
function hg_spoilers_search_select(array $fields): string
{
    $sql='';
    foreach (array_values($fields) as $index=>$field) $sql.=", $field AS _hg_search_$index";
    return $sql;
}

/** Redact candidate fields before matching, counting or applying page bounds.
 * SQL remains the indexed candidate filter. Hidden reference labels must not
 * become an oracle through an otherwise visible record's search membership.
 */
function hg_spoilers_search_rows(mysqli $link, mysqli_result $result, array $terms, int $limit, int $offset=0, array $keys=[]): array
{
    $rows=[]; $matched=0;
    $normalize=static function(string $text): string {
        $text=html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8');
        $ascii=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$text);
        if (is_string($ascii) && !str_contains($ascii,'?')) $text=$ascii;
        return mb_strtolower($text,'UTF-8');
    };
    while ($raw=$result->fetch_assoc()) {
        $row=hg_spoilers_public_projection($link,$raw);
        $searchKeys=$keys ?: array_values(array_filter(array_keys($row),static fn($key)=>str_starts_with($key,'_hg_search_')));
        $changed=false; $search=[];
        foreach ($searchKeys as $key) {
            if (($raw[$key]??null)!==($row[$key]??null)) $changed=true;
            $search[]=$normalize((string)($row[$key]??''));
        }
        if ($changed) {
            foreach ($terms as $term) {
                $needle=$normalize((string)$term); $found=false;
                foreach ($search as $text) if (str_contains($text,$needle)) { $found=true; break; }
                if (!$found) continue 2;
            }
        }
        foreach (array_keys($row) as $key) if (str_starts_with($key,'_hg_search_')) unset($row[$key]);
        if ($matched++ < $offset) continue;
        $rows[]=$row;
        if (count($rows)>=max(1,$limit)) break;
    }
    return $rows;
}
