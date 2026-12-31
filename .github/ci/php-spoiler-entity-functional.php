<?php
/** MariaDB integration contract. Owns only a disposable staging database. */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (getenv('HG_SPOILER_TEST_ENV') !== 'staging') {
    fwrite(STDERR, "Explicit staging environment required\n"); exit(2);
}
$dbName = getenv('HG_SPOILER_TEST_DB_NAME') ?: 'hg_staging_spoiler_ci';
if (!preg_match('/^hg_staging_spoiler_[a-z0-9_]{1,30}$/D', $dbName)) {
    fwrite(STDERR, "Refusing non-staging fixture database\n"); exit(2);
}
$link = new mysqli(getenv('HG_SPOILER_TEST_DB_HOST') ?: '127.0.0.1',
    getenv('HG_SPOILER_TEST_DB_USER') ?: 'root',
    getenv('HG_SPOILER_TEST_DB_PASSWORD') === false ? 'root' : getenv('HG_SPOILER_TEST_DB_PASSWORD'),
    '', (int)(getenv('HG_SPOILER_TEST_DB_PORT') ?: 3306));
$link->set_charset('utf8mb4');
// Refuse to reset any pre-existing database, even one with the staging prefix.
$link->query("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$link->select_db($dbName);
$checks = 0;
$assert = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) throw new RuntimeException($message);
    $checks++;
};
$scalar = static function (string $sql) use ($link): string {
    return (string)($link->query($sql)->fetch_row()[0] ?? '');
};
$apply = static function (string $file) use ($link): void {
    $buffer = ''; $delimiter = ';';
    $lines = file($file);
    if ($lines === false) throw new RuntimeException('Missing fixture: ' . $file);
    foreach ($lines as $line) {
        if (preg_match('/^DELIMITER (.+)$/', trim($line), $match)) { $delimiter = $match[1]; continue; }
        if (str_starts_with(ltrim($line), '--') || trim($line) === '' || str_contains($line, 'enable the sandbox mode')) continue;
        $buffer .= $line;
        if (str_ends_with(trim($buffer), $delimiter)) {
            $sql = substr(trim($buffer), 0, -strlen($delimiter));
            // MariaDB dump's CLI sandbox directive is not SQL.
            if (!str_contains($sql, 'enable the sandbox mode')) $link->query($sql);
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') throw new RuntimeException('Incomplete fixture SQL: ' . $file);
};
$fixtureDir = __DIR__ . '/fixtures/';
$failure = null;
try {
    foreach (['spoiler-schema.sql','spoiler-publication-schema.sql','spoiler-public-views.sql','spoiler-editorial-cleanup.sql','spoiler-chronicle-publication.sql','spoiler-relation-publication.sql'] as $fixture) $apply($fixtureDir . $fixture);
    require_once __DIR__ . '/../../app/domains/spoilers/entity_admin.php';
    require_once __DIR__ . '/../../app/domains/spoilers/publication.php';
    require_once __DIR__ . '/../../app/domains/spoilers/presentation.php';
    require_once __DIR__ . '/../../app/domains/characters/detail_queries.php';
    require_once __DIR__ . '/../../app/domains/relationships/queries.php';
    require_once __DIR__ . '/../../app/domains/relationships/mobile_queries.php';
    require_once __DIR__ . '/../../app/domains/chapters/queries.php';
    require_once __DIR__ . '/../../app/domains/home/queries.php';
    require_once __DIR__ . '/../../app/domains/api/content_queries.php';
    require_once __DIR__ . '/../../app/domains/api/content_details.php';
    require_once __DIR__ . '/../../app/domains/player_access/queries.php';
    require_once __DIR__ . '/../../app/helpers/search_catalog.php';
    require_once __DIR__ . '/../../app/domains/search/queries.php';
    require_once __DIR__ . '/../../app/helpers/tool_api.php';
    require_once __DIR__ . '/../../app/helpers/character_avatar.php';
    require_once __DIR__ . '/../../app/helpers/mentions.php';
    require_once __DIR__ . '/../../app/helpers/public_status.php';
    require_once __DIR__ . '/../../app/helpers/recent_content.php';
    require_once __DIR__ . '/../../app/http/request_context.php';
    $assert(count(hg_spoilers_entity_publication_kinds()) === 11, 'eleven publication domains including character relationships');
    $assert($scalar('SELECT @@FOREIGN_KEY_CHECKS') === '1', 'fixtures enforce foreign keys');
    $assert(count(hg_spoilers_entity_specs()) === 32, 'layer registry must retain 32 domains');
    $assert(hg_spoilers_admin_schema_ready($link), 'administration must accept migrated schema');
    $link->query("INSERT INTO dim_chronicles (id,pretty_id,name,description) VALUES (900000,'synthetic-chronicle','Synthetic chronicle','')");
    $link->query("INSERT INTO dim_players (id,name,surname,picture,description,show_in_catalog) VALUES (900000,'Synthetic','Player','','',1)");
    $link->query("INSERT INTO dim_realities (id,name,description) VALUES (900000,'Synthetic reality','')");
    $link->query("INSERT INTO dim_maps (id,name,slug,center_lat,center_lng) VALUES (900000,'Synthetic map','synthetic-map',0,0)");
    $link->query("INSERT INTO dim_map_categories (id,name,slug) VALUES (900000,'Synthetic category','synthetic-category')");
    $defs = [
        'chronicle'=>['dim_chronicles','name',"description=''"],
        'character'=>['fact_characters','name',"alias='',garou_name='',concept='',chronicle_id=900000,reality_id=900000,player_id=900000,character_kind='pnj',character_type_id=1,breed_id=1,auspice_id=1,tribe_id=1,image_url='',notes=''"],
        'group'=>['dim_groups','name',"chronicle_id=900000,description=''"],
        'organization'=>['dim_organizations','name',"sort_order=0,is_npc=0,description=''"],
        'season'=>['dim_seasons','name',"season_number=1,description='',chronicle_id=900000"],
        'chapter'=>['dim_chapters','name',"chapter_number=1,synopsis='',season_id=900001"],
        'map_poi'=>['fact_map_pois','name',"map_id=900000,category_id=900000,latitude=0,longitude=0"],
        'item'=>['fact_items','name',"item_type_id=1,level=0,gnosis=0,skill_name='',damage_type='',rating=0,bonus=0,strength_req=0,dexterity_req=0,image_url=''"],
        'document'=>['fact_docs','title',"section_id=1,content='',source=''"],
        'timeline_event'=>['fact_timeline_events','title',"event_date='2000-01-01'"],
    ];
    $suffix = bin2hex(random_bytes(4));
    $markers = []; $layers = [];
    foreach ($defs as $kind=>[$table,$label,$values]) {
        foreach ([900001=>'visible',900002=>'hidden'] as $id=>$state) {
            $marker = 'HG_SYN_' . $kind . '_' . $state . '_' . $suffix;
            $markers[$kind][$state] = $marker;
            $link->query("INSERT INTO `$table` SET id=$id, `$label`='$marker', pretty_id='$marker', $values");
            $link->query("INSERT INTO fact_spoiler_layers (entity_kind,entity_id,title,content_text,is_published) VALUES ('$kind',$id,'Layer','$marker',1)");
            $layerId = (int)$link->insert_id; $layers[$kind][$id] = $layerId;
            $link->query("INSERT INTO fact_spoiler_layer_texts (layer_id,field_key,field_label,content_text,is_published) VALUES ($layerId,'secret','Field','$marker',1)");
        }
        // Test the read contract before enabling mutations for a new domain.
        $link->query("INSERT INTO fact_spoiler_entity_publication (entity_kind,entity_id,is_published) VALUES ('$kind',900002,0)");
    }
    $link->query('UPDATE dim_chapters SET chapter_number=2 WHERE id=900002');
    $link->query("INSERT INTO bridge_characters_relations (source_id,target_id,relation_type,description) VALUES (900001,900002,'synthetic','hidden edge'),(900002,900001,'synthetic','hidden incoming')");
    $link->query("INSERT INTO bridge_spoiler_character_relations (layer_id,source_id,target_id,relation_type,description,is_published) VALUES ({$layers['character'][900001]},900001,900002,'synthetic','hidden protected',1),({$layers['character'][900002]},900002,900001,'synthetic','hidden incoming protected',1)");
    $link->query('INSERT INTO bridge_characters_groups (character_id,group_id) VALUES (900001,900001),(900001,900002),(900002,900001)');
    $link->query('INSERT INTO bridge_organizations_groups (organization_id,group_id) VALUES (900001,900001),(900002,900001)');
    $link->query('INSERT INTO bridge_characters_organizations (character_id,organization_id) VALUES (900001,900002),(900002,900001)');
    $link->query("INSERT INTO bridge_chapters_characters (chapter_id,character_id,participation_role) VALUES (900001,900001,'player'),(900001,900002,'player'),(900002,900001,'player')");
    $link->query('INSERT INTO bridge_characters_items (character_id,item_id) VALUES (900001,900001),(900002,900001),(900001,900002)');
    $link->query('INSERT INTO bridge_characters_docs (character_id,doc_id) VALUES (900001,900001),(900002,900001),(900001,900002)');
    $link->query('INSERT INTO bridge_timeline_events_characters (event_id,character_id) VALUES (900001,900001),(900001,900002)');
    $link->query('INSERT INTO bridge_timeline_events_chapters (event_id,chapter_id) VALUES (900001,900001),(900001,900002)');
    $link->query("INSERT INTO fact_character_avatar_variants (character_id,variant_code,image_url) VALUES (900002,'secret','/img/synthetic-secret.webp')");
    $link->query("INSERT INTO fact_tools_topic_viewer (id,topic_name,topic_id,chapter_id) VALUES (900001,'Visible topic',900001,900001),(900002,'Hidden chapter topic',900002,900002)");
    $link->query("INSERT INTO fact_tools_topic_viewer (id,topic_name,topic_id,link_scope_type,link_scope_id) VALUES (900003,'Hidden character topic',900003,'character',900002),(900004,'Hidden group topic',900004,'group',900002),(900005,'Hidden organization topic',900005,'organization',900002)");
    // Independently hide a legacy relationship without hiding either character.
    require_once __DIR__ . '/../../app/domains/relationships/admin.php';
    $relationId = (int)$scalar('SELECT MIN(id) FROM bridge_characters_relations');
    $assert(hg_spoilers_entity_admin_states($link, 'character_relation', 0, [$relationId])[0]['inherited_from'] === 'character', 'relation inherits hidden endpoint');
    $link->query("UPDATE fact_spoiler_entity_publication SET is_published=1 WHERE entity_kind='character' AND entity_id=900002");
    $assert($scalar("SELECT COUNT(*) FROM public_bridge_characters_relations WHERE id=$relationId") === '1', 'legacy relation remains public by default');
    $assert(hg_spoilers_entity_set_public($link, 'character_relation', $relationId, false, 'relation-fixture'), 'hide relationship');
    $assert($scalar("SELECT COUNT(*) FROM public_bridge_characters_relations WHERE id=$relationId") === '0', 'hidden relationship removed from public view');
    $assert(count(hg_relationships_fetch_character_relations($link)) === 3, 'graph retains reverse legacy and both protected edges');
    foreach ([900001,900002] as $endpoint) {
        $assert(count(array_filter(hg_characters_fetch_relations($link,$endpoint),static fn($r)=>(int)$r['id']===$relationId && ($r['relation_type']??'')==='synthetic' && ($r['description']??'')==='hidden edge')) === 0, 'incoming and outgoing character sheets exclude hidden edge');
    }
    $states = hg_spoilers_entity_admin_states($link,'character_relation',0,[$relationId]);
    $assert(count($states)===1 && !(bool)$states[0]['editorial_public'] && !(bool)$states[0]['effective_public'], 'native switch confirms own and effective state');
    $assert(hg_relationships_admin_update($link,$relationId,900001,900002,'synthetic','',3,'hidden edge','to'), 'edit hidden relation');
    $assert($scalar("SELECT COUNT(*) FROM public_bridge_characters_relations WHERE id=$relationId") === '0', 'edit never republishes hidden relation');
    $assert(hg_spoilers_entity_set_public($link,'character_relation',$relationId,true,'relation-fixture'), 'republish relationship');
    $assert($scalar("SELECT COUNT(*) FROM public_bridge_characters_relations WHERE id=$relationId") === '1', 'republished relationship restored');
    $history = hg_spoilers_entity_admin_publication_history($link,'character_relation',$relationId);
    $assert(count($history)===2 && $history[0]['actor']==='relation-fixture', 'relationship history is attributed');
    $assert($scalar("SELECT COUNT(*) FROM fact_content_updates WHERE entity_type='character' AND entity_id IN (900001,900002)") === '2', 'both endpoints activity updated');
    $link->query("UPDATE fact_spoiler_entity_publication SET is_published=0 WHERE entity_kind='character' AND entity_id=900002");
    $states=hg_spoilers_entity_admin_states($link,'character_relation',0,[$relationId]);
    $assert((bool)$states[0]['editorial_public'] && !(bool)$states[0]['effective_public'] && $states[0]['inherited_from']==='character', 'endpoint hiding preserves relationship decision');
    $newRelationId=hg_relationships_admin_create($link,900001,900002,'fixture-delete','',1,'','');
    $assert(hg_spoilers_entity_set_public($link,'character_relation',$newRelationId,false,'relation-fixture'), 'temporary deletion fixture hidden');
    $assert(hg_relationships_admin_delete($link,$newRelationId), 'delete relationship');
    $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication WHERE entity_kind='character_relation' AND entity_id=$newRelationId") === '0', 'deleted relationship state cleaned');
    $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication_history WHERE entity_kind='character_relation' AND entity_id=$newRelationId") === '0', 'deleted relationship history cleaned');
    $assert(!hg_spoilers_entity_set_public($link,'character_relation',$newRelationId,true), 'nonexistent relationship cannot be published');
    $api = static function (array $query) use ($link): array {
        $response = []; $status = 0;
        hg_content_api_handle($link, ['query'=>$query], static function (array $data, int $code=200) use (&$response,&$status): void { $response=$data; $status=$code; });
        return [$status,$response];
    };
    $apiResources = ['chronicle'=>'cronicas','character'=>'biografias','group'=>'groups','organization'=>'organizations','season'=>'temporadas','chapter'=>'episodios','map_poi'=>'map_pois','item'=>'objetos','document'=>'escritos','timeline_event'=>'timeline'];
    foreach ($defs as $kind=>[$table,$label]) {
        $view='public_'.$table;
        $assert($scalar("SELECT COUNT(*) FROM `$view`")===($kind==='chronicle'?'2':'1'), "$kind filtered count");
        $assert($scalar("SELECT COUNT(*) FROM `$view` WHERE id=900002")==='0', "$kind hidden numeric ID");
        $hidden=$markers[$kind]['hidden'];
        $assert($scalar("SELECT COUNT(*) FROM `$view` WHERE pretty_id='$hidden'")==='0', "$kind hidden pretty ID");
        $assert(resolve_pretty_id($link,$table,$hidden)===null, "$kind pretty resolver");
        $assert(resolve_pretty_id($link,$table,'900002')===null, "$kind numeric resolver");
        $assert(get_pretty_id($link,$table,900002)===null, "$kind cannot disclose slug");
        $assert(count(hg_spoilers_public_layers($link,$kind,900001))===1, "$kind existing publication preserved");
        $assert(hg_spoilers_public_layers($link,$kind,900002)===[], "$kind global layer gate");
        $assert(hg_spoilers_public_html($link,$kind,900002)==='', "$kind hidden HTML");
        $options=hg_spoilers_entity_options($link,$kind);
        $assert(count($options)===($kind==='chronicle'?3:2), "$kind administrative owners remain accessible");
        $states=hg_spoilers_entity_admin_states($link,$kind);
        $assert(count(array_filter($states ?? [],static fn($r)=>(int)$r['id']===900002 && !(int)$r['editorial_public'] && !(int)$r['effective_public']))===1, "$kind own/effective state");
        [$status,$data]=$api(['resource'=>$apiResources[$kind],'id'=>'900002']);
        [$missingStatus,$missingData]=$api(['resource'=>$apiResources[$kind],'id'=>'999999']);
        $assert($status===404 && $data===$missingData && $status===$missingStatus, "$kind indistinguishable API not_found");
        [$status,$data]=$api(['resource'=>$apiResources[$kind],'q'=>$hidden,'limit'=>'1']);
        $assert($status===200 && ($data['items']??null)===[], "$kind hidden search and pagination");
        [$status,$data]=$api(['resource'=>$apiResources[$kind],'id'=>'900001']);
        $assert($status===200, "$kind positive API detail");
        $assert(!str_contains(json_encode($data),$hidden), "$kind negative JSON marker");
    }
    // Structured mentions, direct links and forum embeds must not retain names,
    // IDs, titles, images or dialogue belonging to hidden owners.
    $secretMarker='HG_SYN_REFERENCE_' . $suffix;
    $markup='<p>Public prefix <a class="hg-mention" data-type="character" data-id="900002" href="/characters/900002"><img src="/' . $secretMarker . '.webp">' . $secretMarker . '</a> public suffix</p>';
    $clean=hg_spoilers_public_markup($link,$markup);
    $assert(!str_contains($clean,$secretMarker) && !str_contains($clean,'900002'), 'hidden mention subtree removed');
    $assert(str_contains($clean,'Public prefix') && str_contains($clean,'public suffix'), 'surrounding public prose preserved');
    foreach (['characters'=>'character','groups'=>'group','organizations'=>'organization','chapters'=>'chapter','seasons'=>'season','documents'=>'document'] as $path=>$kind) {
        $reference=$markers[$kind]['hidden'];
        $assert(!str_contains(hg_spoilers_public_markup($link,'<a href="/'.$path.'/'.$reference.'">'.$secretMarker.'</a>'),$secretMarker), "$kind direct structured link removed");
    }
    $assert(hg_spoilers_public_markup($link,'[hg_avatar=900002]' . $secretMarker . '[/hg_avatar]')==='', 'hidden forum dialogue embed removed');
    $assert(hg_spoilers_public_markup($link,'[@character:900002]')==='', 'hidden mention token removed');
    $assert(hg_spoilers_public_markup($link,'<a data-type="character" data-id="900001" href="/characters/900002">Secret mismatch</a>')==='', 'visible declared identity cannot bypass hidden href');
    $assert(hg_spoilers_public_markup($link,'<a href="/groups/900002/900001">Secret membership</a>')==='', 'composite href cannot disclose hidden organization');
    $assert(hg_spoilers_public_markup($link,'[hg_item]900002[/hg_item]')==='', 'hidden item forum reference removed');
    $textStmt=$link->prepare('UPDATE fact_characters SET info_text=? WHERE id=900001');
    $textStmt->bind_param('s',$markup); $textStmt->execute(); $textStmt->close();
    [$status,$data]=$api(['resource'=>'biografias','id'=>'900001']);
    $assert($status===200 && !str_contains(json_encode($data),$secretMarker), 'API/JSON strips identified hidden references');
    $publicRow=hg_characters_fetch_detail_row($link,900001)['row'];
    $assert(!str_contains(json_encode($publicRow),$secretMarker), 'server read model strips references before desktop/mobile/JS');
    $assert(str_contains($scalar('SELECT info_text FROM fact_characters WHERE id=900001'),$secretMarker), 'redaction never destroys authoritative text');
    $assert(hg_characters_fetch_relations($link,900001,'')===[], 'incoming/outgoing hidden relationships');
    $assert(hg_spoilers_public_character_relations($link,900002,'')===[], 'hidden root guarded relationships');
    $assert(hg_relationships_fetch_character_relations($link)===[], 'hidden graph edges');
    $aff=hg_characters_fetch_primary_affiliations($link,900001);
    $assert($aff['group_id']===900001 && $aff['organization_id']===900001, 'hidden group and organization membership redacted');
    $assert(count(hg_player_access_fetch_characters($link,900000))===1, 'player identity cannot bypass global character gate');
    $assert(count(hg_chapters_fetch_chapter_participants($link,900001,'')??[])===1, 'hidden character excluded before cast count');
    $assert($scalar('SELECT COUNT(*) FROM public_fact_tools_topic_viewer')==='1', 'chapter and all scope gates on forum topics');
    $assert(hg_character_avatar_variant_image_url($link,900002,'secret')==='', 'hidden avatar variant');
    $assert(hg_home_query_counts($link)['characters']===1, 'home excludes hidden characters');
    $assert(hg_home_query_counts($link)['chapters']===1, 'home excludes hidden episodes');
    $link->query("INSERT INTO fact_pretty_id_aliases (table_name,entity_id,old_pretty_id,new_pretty_id,source) VALUES ('fact_characters',900001,'legacy-visible','new-visible','test'),('fact_characters',900002,'legacy-hidden','new-hidden','test')");
    $assert(resolve_pretty_id($link,'fact_characters','legacy-visible')===900001, 'visible legacy alias preserved');
    $assert(resolve_pretty_id($link,'fact_characters','legacy-hidden')===null, 'hidden legacy alias denied');
    foreach (['chronicle'=>'description','character'=>'info_text','group'=>'description','organization'=>'description','season'=>'description','chapter'=>'synopsis','map_poi'=>'description','item'=>'description','document'=>'content','timeline_event'=>'description'] as $kind=>$column) {
        $table=$defs[$kind][0];
        $stmt=$link->prepare("UPDATE `$table` SET `$column`=? WHERE id=900001");
        $stmt->bind_param('s',$markup);$stmt->execute();$stmt->close();
        [$status,$data]=$api(['resource'=>$apiResources[$kind],'id'=>'900001']);
        $assert($status===200 && !str_contains(json_encode($data),$secretMarker), "$kind public data excludes hidden structured reference");
        [$status,$data]=$api(['resource'=>$apiResources[$kind],'q'=>$secretMarker,'limit'=>'1']);
        $assert($status===200 && ($data['items']??null)===[] && empty($data['has_more']), "$kind hidden reference cannot influence search/pagination");

    }
    // A redacted candidate must not consume the first result or a page slot.
    $stmt=$link->prepare("INSERT INTO fact_docs (id,title,section_id,content,source) VALUES (900003,'Synthetic searchable document',1,?,'')");
    $stmt->bind_param('s',$secretMarker);$stmt->execute();$stmt->close();
    [$status,$data]=$api(['resource'=>'escritos','q'=>$secretMarker,'limit'=>'1']);
    $assert($status===200 && (int)($data['items'][0]['id']??0)===900003 && !$data['has_more'], 'search redaction precedes API pagination and has_more');
    [$status,$data]=$api(['resource'=>'escritos','q'=>$secretMarker,'limit'=>'1','page'=>'2']);
    $assert($status===200 && $data['items']===[] && !$data['has_more'], 'redacted candidates do not create a second page');
    $catalog=hg_search_catalog($link);
    $search=hg_search_query_fetch_section($link,$catalog['escritos'],[$secretMarker],1);
    $assert(count($search)===1 && (int)$search[0]['result_id']===900003, 'desktop/mobile search limit follows redaction');
    $link->query('DELETE FROM fact_docs WHERE id=900003');
    require_once __DIR__.'/../../app/domains/api/content_forum.php';
    $link->query('CREATE TABLE smf_messages (id_msg INT PRIMARY KEY,id_topic INT,subject TEXT,poster_name TEXT,poster_time INT,body TEXT,id_member INT,approved INT) ENGINE=InnoDB');
    $stmt=$link->prepare("INSERT INTO smf_messages VALUES (900001,900001,'Synthetic subject','Synthetic author',1,?,1,1),(900002,900001,'Synthetic subject','Synthetic author',2,?,1,1)");
    $hiddenDialogue='[hg_avatar=900002]'.$secretMarker.'[/hg_avatar]';
    $stmt->bind_param('ss',$hiddenDialogue,$secretMarker);$stmt->execute();$stmt->close();
    $messages=hg_content_api_forum_fetch($link,900001,1,0,$secretMarker);
    $assert(count($messages)===1 && (int)$messages[0]['id']===900002, 'forum structured redaction precedes search pagination');
    $link->query('DELETE FROM smf_messages');
    require_once __DIR__ . '/php-spoiler-http-functional.php';
    hg_spoiler_test_http($link,$markers,$assert,$secretMarker);
    $ownBefore=$scalar("SELECT GROUP_CONCAT(CONCAT(entity_kind,':',entity_id,':',is_published) ORDER BY entity_kind,entity_id) FROM fact_spoiler_entity_publication WHERE entity_kind IN ('chapter','season')");
    $assert(hg_spoilers_entity_set_public($link,'chronicle',900000,false), 'chronicle can be hidden');
    $assert($scalar('SELECT COUNT(*) FROM public_dim_seasons')==='0' && $scalar('SELECT COUNT(*) FROM public_dim_chapters')==='0', 'chronicle inheritance removes seasons and episodes');
    $assert($scalar('SELECT COUNT(*) FROM public_fact_characters')==='1' && $scalar('SELECT COUNT(*) FROM public_dim_groups')==='1', 'chronicle never hides independent characters or groups');
    $assert($scalar('SELECT chronicle_id IS NULL FROM public_fact_characters WHERE id=900001')==='1' && $scalar('SELECT chronicle_id IS NULL FROM public_dim_groups WHERE id=900001')==='1', 'chronicle membership identifiers redacted at SQL boundary');
    foreach (['chapter','season'] as $childKind) {
        $states=hg_spoilers_entity_admin_states($link,$childKind,0,[900001]);
        $assert(count($states??[])===1 && $states[0]['editorial_public'] && !$states[0]['effective_public'] && $states[0]['inherited_from']==='chronicle', "$childKind admin preserves own state and identifies chronicle inheritance");
        $assert(hg_spoilers_public_layers($link,$childKind,900001)===[], "$childKind inherited hidden layers");
    }
    [$status,$data]=$api(['resource'=>'biografias','id'=>'900001']);
    $assert($status===200 && $data['item']['chronicle_id']===null && ($data['item']['chronicle_name']??'')==='', 'character API preserves biography and redacts chronicle identity');
    $assert(hg_spoilers_entity_set_public($link,'chronicle',900000,true), 'chronicle can be republished');
    $assert($scalar('SELECT COUNT(*) FROM public_dim_seasons')==='1' && $scalar('SELECT COUNT(*) FROM public_dim_chapters')==='1', 'chronicle reopening respects individual season and chapter decisions');
    $assert($ownBefore===$scalar("SELECT GROUP_CONCAT(CONCAT(entity_kind,':',entity_id,':',is_published) ORDER BY entity_kind,entity_id) FROM fact_spoiler_entity_publication WHERE entity_kind IN ('chapter','season')"), 'chronicle never changes child editorial states');
    try { $link->query('DELETE FROM dim_chronicles WHERE id=900000'); $assert(false,'chronicle deletion must refuse implicit child reparenting'); }
    catch (mysqli_sql_exception $expected) { $assert($expected->getSqlState()==='45000','explicit chronicle deletion protection'); }
    // Inheritance is computed, never materialized into the child's editorial row.
    $link->query("INSERT INTO fact_spoiler_entity_publication (entity_kind,entity_id,is_published) VALUES ('season',900001,0) ON DUPLICATE KEY UPDATE is_published=0");
    $assert($scalar('SELECT COUNT(*) FROM public_dim_chapters')==='0', 'hidden season gates all episodes');
    $assert($scalar("SELECT is_published FROM fact_spoiler_entity_publication WHERE entity_kind='chapter' AND entity_id=900002")==='0', 'season withdrawal preserves child decision');
    $assert(hg_spoilers_public_layers($link,'chapter',900001)===[], 'inherited layer gate');
    $states=hg_spoilers_entity_admin_states($link,'chapter');
    $assert(count(array_filter($states,static fn($r)=>(int)$r['id']===900001 && (int)$r['editorial_public']===1 && (int)$r['effective_public']===0 && (int)$r['inherited_hidden']===1))===1, 'inherited admin state distinguished');
    $assert($scalar('SELECT COUNT(*) FROM public_fact_tools_topic_viewer')==='0', 'season withdrawal gates forum metadata');
    $assert(count(hg_player_access_fetch_characters($link,900000))===1, 'season withdrawal does not hide characters');
    $link->query("UPDATE fact_spoiler_entity_publication SET is_published=1 WHERE entity_kind='season' AND entity_id=900001");
    $assert($scalar('SELECT COUNT(*) FROM public_dim_chapters')==='1', 'season republish respects individual episodes');
    // Test mutations for every enabled domain; newly adapted domains are enabled
    // only after the read-contract checks above pass in staging.
    foreach (array_intersect(hg_spoilers_entity_publication_kinds(), array_keys($defs)) as $kind) {
        $ownLayer=$layers[$kind][900001];
        $before=$scalar("SELECT CONCAT(is_published,':',content_text) FROM fact_spoiler_layers WHERE id=$ownLayer");
        $assert(hg_spoilers_entity_set_public($link,$kind,900001,false,'synthetic-admin'), "$kind hide mutation");
        $assert(!hg_spoilers_entity_is_public($link,$kind,900001), "$kind read after hide has no stale cache");
        $assert(get_pretty_id($link,$defs[$kind][0],900001)===null, "$kind slug after hide has no stale cache");
        $assert($before===$scalar("SELECT CONCAT(is_published,':',content_text) FROM fact_spoiler_layers WHERE id=$ownLayer"), "$kind mutation preserves layer publication");
        $assert($scalar("SELECT is_published FROM fact_spoiler_layer_texts WHERE layer_id=$ownLayer")==='1', "$kind mutation preserves field publication");
        $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication_history WHERE entity_kind='$kind' AND entity_id=900001 AND actor='synthetic-admin'")!=='0', "$kind attributed audit history");
        $assert($scalar("SELECT COUNT(*) FROM fact_content_updates WHERE entity_type='$kind' AND entity_id=900001")==='1', "$kind activity projection touched");
        $assert(hg_spoilers_entity_set_public($link,$kind,900001,true), "$kind publish mutation");
        $assert(hg_spoilers_entity_is_public($link,$kind,900001), "$kind published after withdrawal");
    }
    $link->query("UPDATE fact_content_updates SET updated_at='2000-01-01 00:00:00'");
    $assert(hg_spoilers_entity_set_public($link,'character',900001,false), 'dependent invalidation mutation');
    foreach (['character'=>900002,'group'=>900001,'organization'=>900001,'chapter'=>900001,'season'=>900001,'item'=>900001,'document'=>900001,'timeline_event'=>900001] as $kind=>$relatedId) {
        $assert($scalar("SELECT COUNT(*) FROM fact_content_updates WHERE entity_type='$kind' AND entity_id=$relatedId AND updated_at>'2000-01-01'")==='1', "$kind dependent projection invalidated");
    }
    $assert(hg_spoilers_entity_set_public($link,'character',900001,true), 'dependent invalidation restored');
    $beforeDecisions=$scalar("SELECT GROUP_CONCAT(CONCAT(entity_kind,':',entity_id,':',is_published) ORDER BY entity_kind,entity_id) FROM fact_spoiler_entity_publication");
    foreach (['spoiler-publication-schema.sql','spoiler-public-views.sql','spoiler-editorial-cleanup.sql','spoiler-chronicle-publication.sql','spoiler-relation-publication.sql'] as $fixture) $apply($fixtureDir.$fixture);
    $assert($beforeDecisions===$scalar("SELECT GROUP_CONCAT(CONCAT(entity_kind,':',entity_id,':',is_published) ORDER BY entity_kind,entity_id) FROM fact_spoiler_entity_publication"), 'repeated migrations preserve every existing editorial decision');
    $link->query("CREATE TRIGGER hg_test_history_failure BEFORE INSERT ON fact_spoiler_entity_publication_history FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic history failure'");
    $assert(!hg_spoilers_entity_set_public($link,'item',900001,false), 'history failure rejects mutation');
    $assert(hg_spoilers_entity_is_public($link,'item',900001), 'history failure rolls back visibility');
    $link->query('DROP TRIGGER hg_test_history_failure');
    $link->query("CREATE TRIGGER hg_test_touch_failure BEFORE INSERT ON fact_content_updates FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic projection failure'");
    $assert(!hg_spoilers_entity_set_public($link,'item',900001,false), 'projection failure rejects mutation');
    $assert(hg_spoilers_entity_is_public($link,'item',900001), 'projection failure rolls back visibility');
    $link->query('DROP TRIGGER hg_test_touch_failure');
    $link->query('RENAME TABLE fact_spoiler_entity_publication TO hg_test_missing_publication');
    $assert(hg_spoilers_public_layers($link,'character',900001)===[], 'missing publication schema closes layers');
    [$status,$data]=$api(['resource'=>'biografias','id'=>'900001']);
    $assert($status>=400 && !str_contains(json_encode($data),$markers['character']['visible']), 'missing publication storage closes API');
    $link->query('RENAME TABLE hg_test_missing_publication TO fact_spoiler_entity_publication');
    $link->query('RENAME TABLE public_dim_chronicles TO hg_test_missing_chronicle_view');
    $assert(!hg_spoilers_entity_is_public($link,'chronicle',900001), 'missing chronicle view fails closed');
    [$status,$data]=$api(['resource'=>'cronicas','id'=>'900001']);
    $assert($status>=400 && !str_contains(json_encode($data),$markers['chronicle']['visible']), 'missing chronicle view never falls back to storage');
    $link->query('RENAME TABLE hg_test_missing_chronicle_view TO public_dim_chronicles');
    $link->query('RENAME TABLE public_fact_characters TO hg_test_missing_character_view');
    [$status,$data]=$api(['resource'=>'biografias','id'=>'900001']);
    $assert($status>=400 && !str_contains(json_encode($data),$markers['character']['visible']), 'missing filtered view never falls back to source');
    $link->query('RENAME TABLE hg_test_missing_character_view TO public_fact_characters');
    // BEFORE DELETE cleanup is atomic with a permanent entity deletion. A
    // populated season is protected against implicit release of its children.
    try { $link->query('DELETE FROM dim_seasons WHERE id=900001'); $assert(false,'season deletion must refuse implicit child reparenting'); }
    catch (mysqli_sql_exception $expected) { $assert($expected->getSqlState()==='45000','explicit season deletion protection'); }
    foreach (['chapter','character','group','organization','season','map_poi','item','document','timeline_event','chronicle'] as $kind) {
        $table=$defs[$kind][0];
        $link->query("DELETE FROM `$table` WHERE id=900002");
        $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_layers WHERE entity_kind='$kind' AND entity_id=900002")==='0', "$kind permanent deletion removes layers");
        $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication WHERE entity_kind='$kind' AND entity_id=900002")==='0', "$kind permanent deletion removes state");
        $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication_history WHERE entity_kind='$kind' AND entity_id=900002")==='0', "$kind permanent deletion removes history");
        if ($kind === 'character') {
            $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication WHERE entity_kind='character_relation'")==='0', 'character deletion clears cascaded relationship states');
            $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication_history WHERE entity_kind='character_relation'")==='0', 'character deletion clears cascaded relationship history');
        }
        [, $label,$values]=$defs[$kind];
        $link->query("INSERT INTO `$table` SET id=900002, `$label`='Synthetic replacement', pretty_id='synthetic-replacement', $values");
        $assert(hg_spoilers_entity_is_public($link,$kind,900002), "$kind reused identity cannot inherit a hidden state");
    }
    // Repair historical orphans without touching any valid decision or layer.
    $validLayerCount=$scalar('SELECT COUNT(*) FROM fact_spoiler_layers');
    $link->query("INSERT INTO fact_spoiler_layers (entity_kind,entity_id,title,content_text) VALUES ('character',990000,'Orphan','Synthetic orphan')");
    $orphanLayer=(int)$link->insert_id;
    $link->query("INSERT INTO fact_spoiler_layer_texts (layer_id,field_key,field_label,content_text) VALUES ($orphanLayer,'orphan','Orphan','Synthetic orphan')");
    $link->query("INSERT INTO fact_spoiler_entity_publication (entity_kind,entity_id,is_published) VALUES ('character',990000,0)");
    $apply($fixtureDir . 'spoiler-repair-orphans.sql');
    $assert($scalar('SELECT COUNT(*) FROM fact_spoiler_layers')===$validLayerCount, 'orphan repair preserves valid layers');
    $assert($scalar('SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id='.$orphanLayer)==='0', 'orphan repair removes fields');
    $assert($scalar("SELECT COUNT(*) FROM fact_spoiler_entity_publication WHERE entity_kind='character' AND entity_id=990000")==='0', 'orphan repair removes invalid decisions');
    echo "PASS: $checks global entity visibility assertions (" . count($defs) . " domains)\n";
} catch (Throwable $error) {
    $failure=$error;
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . ' at ' . $error->getFile() . ':' . $error->getLine() . "\n");
} finally {
    // The test created this exact database successfully; it never resets or
    // drops an existing staging database, and fixtures cannot survive failure.
    $link->select_db('information_schema');
    $link->query("DROP DATABASE `$dbName`");
    $link->close();
}
if ($failure) exit(1);
