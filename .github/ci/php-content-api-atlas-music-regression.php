<?php
require_once __DIR__.'/../../app/domains/api/content_atlas_music.php';
require_once __DIR__.'/../../app/domains/api/mcp_protocol.php';
require_once __DIR__.'/../../app/domains/api/audit.php';
require_once __DIR__.'/../../app/http/request_context.php';
function checkAtlas(bool $ok,string $label): void {
    if (!$ok) { fwrite(STDERR,"FAIL: $label\n"); exit(1); }
}
foreach (['maps','map_pois','map_areas','map_categories','soundtracks','soundtrack_links','timeline'] as $r) {
    [$sql,$types,$params]=hg_content_api_atlas_plan($r,0,"Arco de Corocotta' OR 1=1",2,4,[]);
    checkAtlas(str_starts_with($sql,'SELECT ') && !str_contains($sql,"OR 1=1") && substr_count($sql,'?')===count($params) && strlen($types)===count($params) && !str_contains($sql,'LIMIT') && str_contains($sql,' AS _hg_search_0') && count(array_filter($params,static fn($value)=>$value!=="%Arco de Corocotta' OR 1=1%"))===0,$r.' safe search candidates before redacted paging');
    [$sql,$types,$params]=hg_content_api_atlas_plan($r,0,'',2,4,[]);
    checkAtlas(array_slice($params,-2)===[3,4] && str_contains($sql,'LIMIT ? OFFSET ?'),$r.' bounded unsearched paging');
    [$sql,$types,$params]=hg_content_api_atlas_plan($r,8,'',2,4,[]);
    checkAtlas($params===[8,1,0] && $types==='iii',$r.' bounded detail');
}
[$sql,$types,$params]=hg_content_api_atlas_plan('map_pois',0,'',25,0,['map_id'=>8,'category_id'=>2]);
checkAtlas(str_contains($sql,'p.map_id = ?') && str_contains($sql,'p.category_id = ?') && $params===[8,2,26,0],'map filters');
[$sql,$types,$params]=hg_content_api_atlas_plan('soundtracks',0,'',10,0,['object_type'=>'personaje','object_id'=>9]);
checkAtlas(str_contains($sql,'JOIN public_fact_characters') && $params===['personaje',9,11,0],'song reverse links');
[$sql]=hg_content_api_atlas_plan('timeline',1,'',10,0,[]);
checkAtlas(str_contains($sql,'e.is_active=1'),'inactive event gate');
checkAtlas(hg_content_api_atlas_filters('maps',0,['query'=>['map_id'=>'8']])===null,'incompatible filter');
checkAtlas(hg_content_api_atlas_filters('soundtracks',0,['query'=>['object_id'=>'9']])===null,'missing object type');
checkAtlas(hg_content_api_atlas_filters('soundtrack_links',0,['query'=>['object_type'=>'admin']])===null,'invalid object type');
checkAtlas(hg_content_api_atlas_filters('map_areas',0,['query'=>['map_id'=>'8']])===['map_id'=>8],'valid map filter');
$poi=hg_content_api_atlas_project('map_pois',['id'=>1,'map_id'=>8,'name'=>'Test','latitude'=>43.1,'longitude'=>-4.1]);
checkAtlas($poi['map_id']===8 && $poi['latitude']===43.1,'map identity');
$area=hg_content_api_atlas_project('map_areas',['id'=>2,'map_id'=>8,'map_name'=>'Test','map_slug'=>'test','geometry'=>'{"type":"Polygon","coordinates":[]}']);
checkAtlas($area['geometry']['type']==='Polygon' && $area['map_id']===8,'area geometry');
$read=static fn(array $args):array=>['ok'=>true,'args'=>$args];
$response=hg_mcp_dispatch(['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>'heavens_gate_content','arguments'=>['resource'=>'map_pois','map_id'=>8]]],$read);
checkAtlas(($response['result']['structuredContent']['args']['map_id']??null)==='8','MCP forwards map filter');
$audit=hg_api_audit_query(['resource'=>'soundtrack_links','object_id'=>'9','q'=>'private']);
checkAtlas($audit['resource']==='soundtrack_links' && !str_contains(json_encode($audit),'private') && !str_contains(json_encode($audit),'9'),'audit excludes values');
echo "Atlas/music/timeline regression passed\n";
