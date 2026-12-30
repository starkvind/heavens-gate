<?php
/** Bounded public atlas/music/timeline projections for the existing REST/MCP facade. */
require_once __DIR__.'/../../helpers/maps.php';
require_once __DIR__.'/../maps/queries.php';
require_once __DIR__.'/../timeline/queries.php';
require_once __DIR__.'/../search/queries.php';

/** Fixed projections only. Never accept SQL identifiers from requests. */
function hg_content_api_atlas_config(string $resource): ?array {
    $songFields = 's.id, s.context_title, s.title, s.artist, s.youtube_url, s.added_at';
    $linkJoins = "public_bridge_soundtrack_links b
        JOIN public_dim_soundtracks s ON s.id=b.soundtrack_id
        LEFT JOIN public_fact_characters ch ON b.object_type='personaje' AND ch.id=b.object_id
        LEFT JOIN public_dim_seasons se ON b.object_type='temporada' AND se.id=b.object_id
        LEFT JOIN public_dim_chapters ep ON b.object_type='episodio' AND ep.id=b.object_id";
    $validLink = " (ch.id IS NOT NULL OR se.id IS NOT NULL OR ep.id IS NOT NULL)";
    $cfg = [
        'maps'=>[
            'select'=>'m.id, m.name, m.slug, m.center_lat, m.center_lng, m.default_zoom, m.default_tile, m.bounds_sw_lat, m.bounds_sw_lng, m.bounds_ne_lat, m.bounds_ne_lng, m.min_zoom, m.max_zoom',
            'from'=>'dim_maps m', 'id'=>'m.id', 'fields'=>['m.name','m.slug'], 'order'=>'m.name,m.id'],
        'map_pois'=>[
            'select'=>'p.id, p.pretty_id, p.name, p.description, p.thumbnail, p.latitude, p.longitude, p.map_id, m.name AS map_name, m.slug AS map_slug, p.category_id, c.name AS category_name, c.color_hex',
            'from'=>'public_fact_map_pois p JOIN dim_maps m ON m.id=p.map_id LEFT JOIN dim_map_categories c ON c.id=p.category_id',
            'id'=>'p.id','fields'=>['p.name','p.pretty_id','p.description','m.name','m.slug','c.name'],'order'=>'p.name,p.id',
            'filters'=>['map_id'=>'p.map_id','category_id'=>'p.category_id']],
        'map_areas'=>[
            'select'=>"a.id, a.name, a.description, a.map_id, m.name AS map_name, m.slug AS map_slug, a.category_id, c.name AS category_name, COALESCE(a.color_hex,c.color_hex,'#2ecc71') AS color_hex, a.geometry",
            'from'=>'fact_map_areas a JOIN dim_maps m ON m.id=a.map_id LEFT JOIN dim_map_categories c ON c.id=a.category_id',
            'id'=>'a.id','fields'=>['a.name','a.description','m.name','m.slug','c.name'],'order'=>'a.name,a.id',
            'where'=>["CASE WHEN JSON_VALID(a.geometry) THEN JSON_UNQUOTE(JSON_EXTRACT(a.geometry,'$.type')) ELSE NULL END NOT IN ('','null','false','0')"],
            'filters'=>['map_id'=>'a.map_id','category_id'=>'a.category_id']],
        'map_categories'=>[
            'select'=>'c.id,c.name,c.color_hex,c.sort_order','from'=>'dim_map_categories c',
            'id'=>'c.id','fields'=>['c.name'],'order'=>'c.sort_order,c.name,c.id',
            'where'=>['(EXISTS (SELECT 1 FROM public_fact_map_pois p JOIN dim_maps m ON m.id=p.map_id WHERE p.category_id=c.id) OR EXISTS (SELECT 1 FROM fact_map_areas a JOIN dim_maps m ON m.id=a.map_id WHERE a.category_id=c.id))']],
        'soundtracks'=>[
            'select'=>$songFields,'from'=>'public_dim_soundtracks s','id'=>'s.id','fields'=>['s.context_title','s.title','s.artist'],'order'=>'s.context_title,s.title,s.id'],
        'soundtrack_links'=>[
            'select'=>'b.id,b.soundtrack_id,b.object_type,b.object_id,COALESCE(ch.name,se.name,ep.name) AS object_name,s.context_title,s.title,s.artist,s.youtube_url',
            'from'=>$linkJoins,'id'=>'b.id','fields'=>['s.context_title','s.title','s.artist','ch.name','se.name','ep.name'],'order'=>'s.context_title,s.title,b.id',
            'where'=>[$validLink],'filters'=>['soundtrack_id'=>'b.soundtrack_id','object_id'=>'b.object_id','object_type'=>'b.object_type']],
        'timeline'=>[
            'select'=>'e.id,e.pretty_id,e.title,e.description,e.event_date,e.sort_date,e.date_precision,e.date_note,e.location,t.name AS type_name',
            'from'=>'public_fact_timeline_events e LEFT JOIN dim_timeline_events_types t ON t.id=e.event_type_id',
            'id'=>'e.id','fields'=>['e.title','e.description','e.location','t.name'],'order'=>'COALESCE(e.sort_date,e.event_date),e.id',
            'where'=>['e.is_active=1']],
    ];
    return $cfg[$resource]??null;
}

/** Validate only the optional filters owned by these resources. */
function hg_content_api_atlas_filters(string $resource, int $id, array $request): ?array {
    $allowed = [
        'map_pois'=>['map_id','category_id'], 'map_areas'=>['map_id','category_id'],
        'map_categories'=>['map_id'], 'soundtracks'=>['object_type','object_id'],
        'soundtrack_links'=>['soundtrack_id','object_type','object_id'],
    ][$resource]??[];
    $filters=[];
    foreach (['map_id','category_id','soundtrack_id','object_type','object_id'] as $key) {
        $raw=hg_request_query_value($request,$key,'');
        if ($raw==='') continue;
        if ($id || !in_array($key,$allowed,true)) return null;
        if ($key==='object_type') {
            if (!in_array($raw,['personaje','temporada','episodio'],true)) return null;
            $filters[$key]=$raw;
        } else {
            $value=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if ($value===false) return null;
            $filters[$key]=(int)$value;
        }
    }
    if (isset($filters['object_id']) && !isset($filters['object_type'])) return null;
    return $filters;
}

/** Reuse the public search WHERE builder and bind all data, including page bounds. */
function hg_content_api_atlas_plan(string $resource,int $id,string $q,int $limit,int $offset,array $filters): array {
    $cfg=hg_content_api_atlas_config($resource);
    if (!$cfg) throw new InvalidArgumentException('Unknown resource');
    $where=$cfg['where']??[]; $params=[]; $types='';
    if ($id) {
        $where[]=$cfg['id'].' = ?'; $types.='i'; $params[]=$id;
    } elseif ($q!=='') {
        $where[]=hg_search_query_build_where($cfg['fields'],[$q],$params,$types);
    }
    foreach ($cfg['filters']??[] as $key=>$column) {
        if (!isset($filters[$key])) continue;
        $where[]=$column.' = ?'; $types.=($key==='object_type'?'s':'i'); $params[]=$filters[$key];
    }
    if ($resource==='map_categories' && isset($filters['map_id'])) {
        $where[]='(EXISTS (SELECT 1 FROM public_fact_map_pois p WHERE p.category_id=c.id AND p.map_id=?) OR EXISTS (SELECT 1 FROM fact_map_areas a WHERE a.category_id=c.id AND a.map_id=?))';
        $types.='ii'; $params[]=$filters['map_id']; $params[]=$filters['map_id'];
    }
    if ($resource==='soundtracks' && isset($filters['object_type'])) {
        $table=['personaje'=>'public_fact_characters','temporada'=>'public_dim_seasons','episodio'=>'public_dim_chapters'][$filters['object_type']];
        $sub="EXISTS (SELECT 1 FROM public_bridge_soundtrack_links b JOIN {$table} o ON o.id=b.object_id WHERE b.soundtrack_id=s.id AND b.object_type=?";
        $types.='s'; $params[]=$filters['object_type'];
        if (isset($filters['object_id'])) { $sub.=' AND b.object_id=?'; $types.='i'; $params[]=$filters['object_id']; }
        $where[]=$sub.')';
    }
    $searching=!$id && $q!=='';
    $sql='SELECT '.$cfg['select'].($searching?hg_spoilers_search_select($cfg['fields']):'').' FROM '.$cfg['from'];
    if ($where) $sql.=' WHERE '.implode(' AND ',$where);
    $sql.=' ORDER BY '.$cfg['order'];
    if (!$searching) { $sql.=' LIMIT ? OFFSET ?'; $types.='ii'; $params[]=$id?1:$limit+1; $params[]=$id?0:$offset; }
    return [$sql,$types,$params];
}

function hg_content_api_atlas_project(string $resource,array $row): ?array {
    if ($resource==='map_pois') return hg_maps_prepare_poi_row($row);
    if ($resource==='map_areas') {
        $area=hg_maps_prepare_area_row($row);
        if ($area===null) return null;
        return $area+['map_name'=>$row['map_name'],'map_slug'=>$row['map_slug']];
    }
    if ($resource==='maps') {
        $row['bounds']=hg_maps_map_bounds($row);
        $row['slug']=(string)($row['slug']?:hg_maps_slugify((string)$row['name']));
    }
    if ($resource==='map_categories') $row['color_hex']=hg_maps_safe_color((string)$row['color_hex']);
    foreach (['id','map_id','category_id','soundtrack_id','object_id','default_zoom','min_zoom','max_zoom','sort_order'] as $key) {
        if (isset($row[$key])) $row[$key]=(int)$row[$key];
    }
    foreach (['center_lat','center_lng','bounds_sw_lat','bounds_sw_lng','bounds_ne_lat','bounds_ne_lng'] as $key) {
        if (isset($row[$key])) $row[$key]=(float)$row[$key];
    }
    return $row;
}

function hg_content_api_atlas_handle(mysqli $link,string $resource,int $id,string $q,int $limit,int $offset,int $page,array $request,callable $send): void {
    $filters=hg_content_api_atlas_filters($resource,$id,$request);
    if ($filters===null || (!$id && hg_request_query_value($request,'id','')!=='') || hg_request_query_value($request,'topic_id','')!=='') {
        $send(['ok'=>false,'error'=>'invalid_resource_filter'],400); return;
    }
    try {
        [$sql,$types,$params]=hg_content_api_atlas_plan($resource,$id,$q,$limit,$offset,$filters);
        $stmt=$link->prepare($sql);
        if (!$stmt) throw new RuntimeException('Prepare failed');
        try {
            if (!$stmt->bind_param($types,...$params) || !$stmt->execute()) throw new RuntimeException('Query failed');
            $result=$stmt->get_result();
            if (!$result) throw new RuntimeException('Result unavailable');
            $rows=!$id && $q!=='' ? hg_spoilers_search_rows($link,$result,[$q],$limit+1,$offset) : hg_spoilers_public_projection($link,$result->fetch_all(MYSQLI_ASSOC));
            $result->free();
        } finally { $stmt->close(); }
        $more=!$id && count($rows)>$limit;
        $items=[];
        foreach (array_slice($rows,0,$id?1:$limit) as $row) {
            $item=hg_content_api_atlas_project($resource,$row);
            if ($item!==null) $items[]=$item;
        }
        if ($id) {
            if (!$items) { $send(['ok'=>false,'error'=>'not_found'],404); return; }
            $item=$items[0];
            if ($resource==='map_pois') {
                // Match the existing public detail projection, including the map view context.
                $detail=hg_maps_query_fetch_poi_detail($link,hg_maps_query_schema_info($link),$id);
                if (!$detail) { $send(['ok'=>false,'error'=>'not_found'],404); return; }
                $item=$detail;
            }
            if ($resource==='timeline') {
                // Reuse public event relations after the active-event gate.
                foreach (['characters'=>'hg_timeline_fetch_event_participants','episodes'=>'hg_timeline_fetch_event_chapters','chronicles'=>'hg_timeline_fetch_event_chronicles','realities'=>'hg_timeline_fetch_event_realities'] as $key=>$fetch) {
                    $related=$fetch($link,$id);
                    if ($related===null) throw new RuntimeException('Event relationship unavailable');
                    $item[$key]=array_slice($related,0,100);
                    if (count($related)>100) $item[$key.'_has_more']=true;
                }
            }
            require_once __DIR__.'/../spoilers/queries.php';
            $spoilerKind=hg_spoilers_api_kind($resource);
            if ($spoilerKind !== null) $item['revelations']=hg_spoilers_public_layers($link,$spoilerKind,$id);
            $send(['ok'=>true,'resource'=>$resource,'item'=>$item]); return;
        }
        $send(['ok'=>true,'resource'=>$resource,'items'=>$items,'page'=>$page,'limit'=>$limit,'has_more'=>$more]);
    } catch (Throwable $e) {
        error_log('content_api.atlas_music: '.$e->getMessage());
        $send(['ok'=>false,'error'=>'query_unavailable'],503);
    }
}
