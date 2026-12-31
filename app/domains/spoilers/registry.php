<?php
/** Explicit domain adapters for editorial layers. Never accept a table name from a request. */
function hg_spoilers_entity_specs(): array
{
    return [
        'character' => ['fact_characters', 'name', 'Personajes'],
        'map' => ['dim_maps', 'name', 'Mapas'],
        'map_poi' => ['fact_map_pois', 'name', 'Localizaciones'],
        'map_area' => ['fact_map_areas', 'name', 'Áreas de mapas'],
        'map_category' => ['dim_map_categories', 'name', 'Categorías de mapas'],
        'timeline_event' => ['fact_timeline_events', 'title', 'Eventos'],
        'document' => ['fact_docs', 'title', 'Documentos'],
        'chapter' => ['dim_chapters', 'name', 'Episodios'],
        'season' => ['dim_seasons', 'name', 'Temporadas'],
        'chronicle' => ['dim_chronicles', 'name', 'Crónicas'],
        'item' => ['fact_items', 'name', 'Objetos'],
        'organization' => ['dim_organizations', 'name', 'Organizaciones'],
        'group' => ['dim_groups', 'name', 'Grupos'],
        'soundtrack' => ['dim_soundtracks', 'title', 'Canciones'],
        'system' => ['dim_systems', 'name', 'Sistemas'],
        'resource' => ['dim_systems_resources', 'name', 'Recursos de sistema'],
        'breed' => ['dim_breeds', 'name', 'Razas'],
        'auspice' => ['dim_auspices', 'name', 'Auspicios'],
        'tribe' => ['dim_tribes', 'name', 'Tribus'],
        'gift' => ['fact_gifts', 'name', 'Dones'],
        'rite' => ['fact_rites', 'name', 'Rituales'],
        'totem' => ['dim_totems', 'name', 'Tótems'],
        'discipline' => ['fact_discipline_powers', 'name', 'Disciplinas'],
        'trait' => ['dim_traits', 'name', 'Rasgos'],
        'merit_flaw' => ['dim_merits_flaws', 'name', 'Méritos y defectos'],
        'action' => ['fact_actions', 'name', 'Acciones'],
        'maneuver' => ['fact_combat_maneuvers', 'name', 'Maniobras'],
        'condition' => ['dim_character_conditions', 'name', 'Condiciones'],
        'archetype' => ['dim_archetypes', 'name', 'Arquetipos'],
        'form' => ['dim_forms', 'form', 'Formas'],
        'system_detail' => ['fact_misc_systems', 'name', 'Detalles de sistemas'],
        'reality' => ['dim_realities', 'name', 'Realidades'],
    ];
}

function hg_spoilers_entity_spec(string $kind): ?array
{
    // Relationships have publication state, but are not revelation-layer owners.
    if ($kind === 'character_relation') return ['bridge_characters_relations', 'relation_type', 'Relaciones'];
    return hg_spoilers_entity_specs()[$kind] ?? null;
}

function hg_spoilers_kind_for_table(string $table): ?string
{
    foreach (hg_spoilers_entity_specs() as $kind => $spec) {
        if ($spec[0] === $table) return $kind;
    }
    return null;
}

function hg_spoilers_entity_exists(mysqli $link, string $kind, int $id): bool
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec || $id <= 0) return false;
    try {
        $stmt = $link->prepare("SELECT id FROM `{$spec[0]}` WHERE id = ? LIMIT 1");
        if (!$stmt) return false;
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $found = $ok && (bool)$stmt->get_result()?->fetch_assoc();
        $stmt->close();
        return $found;
    } catch (Throwable $error) {
        return false;
    }
}

function hg_spoilers_entity_options(mysqli $link, string $kind): array
{
    $spec = hg_spoilers_entity_spec($kind);
    if (!$spec) return [];
    try {
        $result = $link->query("SELECT id, `{$spec[1]}` AS label FROM `{$spec[0]}` ORDER BY `{$spec[1]}`, id LIMIT 1000");
        if (!$result) return [];
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        return $rows;
    } catch (Throwable $error) {
        return [];
    }
}

function hg_spoilers_api_kind(string $resource): ?string
{
    static $kinds = [
        'biografias'=>'character', 'episodios'=>'chapter', 'temporadas'=>'season',
        'cronicas'=>'chronicle', 'escritos'=>'document', 'objetos'=>'item',
        'sistemas'=>'system', 'razas'=>'breed', 'auspicios'=>'auspice',
        'tribus'=>'tribe', 'misc_sistemas'=>'system_detail', 'habilidades'=>'trait',
        'merydef'=>'merit_flaw', 'dones'=>'gift', 'rites'=>'rite',
        'totems'=>'totem', 'disciplines'=>'discipline', 'maneuvers'=>'maneuver',
        'actions'=>'action', 'conditions'=>'condition', 'archetypes'=>'archetype',
        'forms'=>'form', 'maps'=>'map', 'map_pois'=>'map_poi',
        'map_areas'=>'map_area', 'map_categories'=>'map_category',
        'soundtracks'=>'soundtrack', 'timeline'=>'timeline_event',
        'organizations'=>'organization', 'groups'=>'group', 'resources'=>'resource',
    ];
    return $kinds[$resource] ?? null;
}

/** Fixed public SQL names for dynamic readers (pretty IDs and lookups).
 * Missing views must fail in SQL; callers must never retry the storage table.
 */
function hg_spoilers_public_table(string $table): string
{
    static $tables = [
        'fact_characters', 'dim_groups', 'dim_organizations', 'dim_chapters',
        'dim_seasons', 'dim_chronicles', 'fact_map_pois', 'fact_items', 'fact_timeline_events', 'fact_docs',
        'bridge_characters_relations',
    ];
    return in_array($table, $tables, true) ? 'public_' . $table : $table;
}
