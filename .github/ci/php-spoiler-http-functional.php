<?php
/** Real HTTP acceptance, reusing only the disposable integration fixture. */
function hg_spoiler_test_http(mysqli $link, array $markers, callable $assert, string $referenceMarker): void
{
    $root=dirname(__DIR__,2);
    $temporary=sys_get_temp_dir().'/hg-spoiler-http-'.bin2hex(random_bytes(6));
    if (!mkdir($temporary,0700)) throw new RuntimeException('HTTP fixture directory');
    foreach (['sessions','tmp','audit'] as $directory) mkdir($temporary.'/'.$directory,0700);
    $socket=stream_socket_server('tcp://127.0.0.1:0',$error,$message);
    if (!$socket) throw new RuntimeException('HTTP fixture port');
    $port=(int)substr(strrchr(stream_socket_get_name($socket,false),':'),1);fclose($socket);
    $apiToken=bin2hex(random_bytes(24)); $adminPassword=bin2hex(random_bytes(20));
    $hash=password_hash($adminPassword,PASSWORD_DEFAULT);
    $stmt=$link->prepare("INSERT INTO dim_web_configuration (config_name,config_value) VALUES ('rel_pwd',?)");
    $stmt->bind_param('s',$hash);$stmt->execute();$stmt->close();
    require_once $root.'/app/domains/player_access/admin.php';
    $credential=hg_player_access_create($link,900000,'Synthetic HTTP',null,['player:me'],'synthetic-test');
    $assert(!empty($credential['ok']),'HTTP fixture player credential');
    $playerToken=$credential['token'];
    $environment=getenv();
    $environment['HG_CONTENT_API_TOKEN']=$apiToken;
    $environment['HG_API_AUDIT_DIR']=$temporary.'/audit';
    $environment['TMPDIR']=$temporary.'/tmp';
    $router=__DIR__.'/fixtures/spoiler-http-router.php';
    $command=[PHP_BINARY,'-d','display_errors=0','-d','log_errors=1','-d','error_log='.$temporary.'/php-errors.log',
              '-d','session.save_path='.$temporary.'/sessions','-d','sys_temp_dir='.$temporary.'/tmp',
              '-d','open_basedir='.$root.PATH_SEPARATOR.$temporary,
              '-S','127.0.0.1:'.$port,'-t',$root,$router];
    $process=proc_open($command,[0=>['pipe','r'],1=>['file',$temporary.'/server.log','a'],2=>['file',$temporary.'/server.log','a']],$pipes,$root,$environment);
    if (!is_resource($process)) throw new RuntimeException('HTTP fixture process');
    fclose($pipes[0]);
    $makeClient=static function () use ($port): Closure {
        $cookies=[];
        return static function (string $path, string $method='GET', string $body='', array $headers=[]) use ($port,&$cookies): array {
            for ($redirect=0;$redirect<6;$redirect++) {
                $requestHeaders=$headers;
                if ($cookies) $requestHeaders[]='Cookie: '.implode('; ',array_map(static fn($k,$v)=>$k.'='.$v,array_keys($cookies),array_values($cookies)));
                $context=stream_context_create(['http'=>['method'=>$method,'content'=>$body,'header'=>implode("\r\n",$requestHeaders),
                    'ignore_errors'=>true,'follow_location'=>0,'timeout'=>10]]);
                $response=@file_get_contents('http://127.0.0.1:'.$port.$path,false,$context);
                $responseHeaders=$http_response_header ?? [];
                $status=0;if(isset($responseHeaders[0]) && preg_match('~HTTP/\S+ (\d+)~',$responseHeaders[0],$match))$status=(int)$match[1];
                $location='';
                foreach($responseHeaders as $header) {
                    if(preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i',$header,$match))$cookies[$match[1]]=$match[2];
                    if(preg_match('/^Location: (.+)/i',$header,$match))$location=trim($match[1]);
                }
                if(in_array($status,[301,302,303],true) && $location!=='') {
                    if(str_starts_with($location,'http'))$location=(string)parse_url($location,PHP_URL_PATH).(($q=parse_url($location,PHP_URL_QUERY))?'?'.$q:'');
                    if(!str_starts_with($location,'/'))throw new RuntimeException('Unexpected fixture redirect');
                    $path=$location;$method='GET';$body='';continue;
                }
                return [$status,$responseHeaders,$response===false?'':$response];
            }
            throw new RuntimeException('Fixture redirect loop: '.$path);
        };
    };
    $public=$makeClient();$admin=$makeClient();
    try {
        $ready=false;
        for($attempt=0;$attempt<50;$attempt++) {
            $probe=@stream_socket_client('tcp://127.0.0.1:'.$port,$error,$message,0.1);
            if($probe){fclose($probe);$ready=true;break;}usleep(100000);
        }
        $assert($ready,'HTTP fixture starts on loopback');
        $paths=['chronicle'=>'chronicles','character'=>'characters','group'=>'groups','organization'=>'organizations','chapter'=>'chapters','season'=>'seasons',
                'document'=>'documents','item'=>'inventory/items','map_poi'=>'maps/poi','timeline_event'=>'timeline/event'];
        $legacy=['chronicle'=>'p=chronicles&t=','character'=>'p=muestrabio&b=','group'=>'p=seegroup&t=1&b=','organization'=>'p=seegroup&t=2&b=',
                 'chapter'=>'p=seechapter&t=','season'=>'p=temp&t=','document'=>'p=verdoc&b=','item'=>'p=verobj&b=',
                 'map_poi'=>'p=maps_detail&id=','timeline_event'=>'p=timeline_event&t='];
        $resources=['chronicle'=>'cronicas','character'=>'biografias','group'=>'groups','organization'=>'organizations','chapter'=>'episodios',
                    'season'=>'temporadas','document'=>'escritos','item'=>'objetos','map_poi'=>'map_pois','timeline_event'=>'timeline'];
        $hiddenMarkers=array_map(static fn($m)=>$m['hidden'],$markers);
        $hiddenMarkers[]=$referenceMarker;
        foreach($paths as $kind=>$path) {
            foreach(['?view=desktop','?view=mobile'] as $view) {
                foreach(['/'. $path.'/900002'.$view,'/'.$path.'/'.$markers[$kind]['hidden'].$view,
                         '/index.php?'.$legacy[$kind].'900002'.str_replace('?', '&', $view)] as $url) {
                    [$status,$headers,$body]=$public($url);
                    $assert($status===404,"$kind hidden HTTP 404 ($url; got $status)");
                    if (in_array($kind,['group','organization'],true) && $view==='?view=desktop' && str_starts_with($url,'/index.php?')) $assert(str_contains($body,'hg-public-state'),"$kind legacy 404 completes its error body and navigation");
                    foreach($hiddenMarkers as $marker)$assert(!str_contains($body,$marker),"$kind HTML/metadata/JS marker excluded ($url; $marker)");
                }
                [$status,$headers,$body]=$public('/'.$path.'/900001'.$view);
                $assert($status===200 && str_contains($body,$markers[$kind]['visible']),"$kind visible HTTP detail ($view; got $status)");
                foreach($hiddenMarkers as $marker)$assert(!str_contains($body,$marker),"$kind visible HTML excludes hidden structured reference ($view; $marker)");
                $assert(str_contains(strtolower(implode(' ',$headers)),'no-store'),"$kind HTML response cannot be cached");
            }
            [$status,$headers,$body]=$public('/api/v1/content?resource='.$resources[$kind].'&id=900002','GET','',['Authorization: Bearer '.$apiToken]);
            $assert($status===404 && (json_decode($body,true)['error']??'')==='not_found',"$kind real REST not_found");
            $rpc=json_encode(['jsonrpc'=>'2.0','id'=>1,'method'=>'tools/call','params'=>['name'=>'heavens_gate_content','arguments'=>['resource'=>$resources[$kind],'id'=>900002]]]);
            [$status,$headers,$body]=$public('/mcp','POST',$rpc,['Authorization: Bearer '.$apiToken,'Content-Type: application/json']);
            $data=json_decode($body,true);
            $assert($status===200 && ($data['result']['isError']??false)===true,"$kind MCP hides global entity");
            foreach($hiddenMarkers as $marker)$assert(!str_contains($body,$marker),"$kind MCP marker excluded");
        }
        foreach (['/home','/characters','/groups','/organizations','/seasons','/chapters','/documents','/inventory','/timeline',
                  '/search/results?q=HG_SYN&section=all','/index.php?p=nebula_character','/index.php?p=nebula_groups','/index.php?p=season_order'] as $path) {
            foreach (['desktop','mobile'] as $view) {
                $url=$path.(str_contains($path,'?')?'&':'?').'view='.$view;
                [$status,$headers,$body]=$public($url);
                $assert($status===200,"public inventory HTTP ($url; got $status)");
                foreach($hiddenMarkers as $marker)$assert(!str_contains($body,$marker),"catalog/graph/search HTML marker excluded ($url; $marker)");
            }
        }
        foreach (['character','episode','season','organization','group','item','document'] as $kind) {
            [$status,$headers,$body]=$public('/index.php?p=mentions&type='.$kind.'&q=HG_SYN');
            $assert($status===200 && is_array(json_decode($body,true)),"mention JSON $kind");
            foreach($hiddenMarkers as $marker)$assert(!str_contains($body,$marker),"mention marker excluded $kind");
        }
        foreach (['character','group','organization','chapter','item','fact_items','dim_chapters','fact_timeline_events','chronicle','dim_chronicles'] as $kind) {
            [$status,$headers,$body]=$public('/index.php?p=tooltip&type='.$kind.'&id=900002');
            $assert($status<500,"tooltip $kind remains available");
            foreach($hiddenMarkers as $marker)$assert(!str_contains($body,$marker),"tooltip marker excluded $kind");
        }
        [$status,$headers,$body]=$public('/api/v1/player/me','GET','',['Authorization: Bearer '.$playerToken]);
        $assert($status===200 && !str_contains($body,$markers['character']['hidden']) && str_contains($body,$markers['character']['visible']),'real player identity obeys publication');
        [$status]=$public('/api/v1/content?resource=biografias&id=900002','GET','',['Authorization: Bearer '.$playerToken]);
        $assert($status===401,'player credentials gain no Content API permission');
        [$status]=$public('/mcp','POST','{}',['Authorization: Bearer '.$playerToken,'Content-Type: application/json']);
        $assert($status===401,'player credentials gain no MCP permission');
        [$status,$headers,$body]=$public('/talim?s=admin_spoilers');
        $assert(!str_contains($body,$markers['character']['hidden']),'anonymous Admin request cannot disclose hidden content');
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers','POST',http_build_query(['admin_pass'=>$adminPassword,'return_to'=>'/talim?s=admin_spoilers']),['Content-Type: application/x-www-form-urlencoded']);
        $assert($status===200 && str_contains($body,$markers['character']['hidden']),'real administrative login retains hidden character access');
        if(!preg_match('/name="csrf" value="([^"]+)"/',$body,$match))throw new RuntimeException('Admin CSRF missing');
        $csrf=$match[1];
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers','POST',http_build_query(['action'=>'hide_entity','entity_id'=>900001,'csrf'=>'invalid']),['Content-Type: application/x-www-form-urlencoded']);
        $assert(hg_spoilers_entity_is_public($link,'character',900001),'invalid CSRF cannot withdraw a character');
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers','POST',http_build_query(['action'=>'hide_entity','entity_id'=>900001,'csrf'=>$csrf]),['Content-Type: application/x-www-form-urlencoded']);
        $assert(!hg_spoilers_entity_is_public($link,'character',900001),'character spoiler editor hides whole character');
        [$status,$headers,$body]=$public('/characters/900001');
        $assert($status===404 && !str_contains($body,$markers['character']['visible']),'newly withdrawn character cannot survive a previous HTTP read');
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers','POST',http_build_query(['action'=>'publish_entity','entity_id'=>900001,'csrf'=>$csrf]),['Content-Type: application/x-www-form-urlencoded']);
        $assert(hg_spoilers_entity_is_public($link,'character',900001),'character editor can republish without changing layers');
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers&kind=season','POST',http_build_query(['entity_action'=>'hide_entity','entity_id'=>900001,'csrf'=>$csrf]),['Content-Type: application/x-www-form-urlencoded']);
        $assert(!hg_spoilers_entity_is_public($link,'chapter',900001),'common editor applies inherited season visibility');
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers&kind=chapter');
        $assert($status===200 && str_contains($body,'Oculta por temporada'),'Admin identifies inherited episode concealment');
        [$status]=$public('/chapters/900001');$assert($status===404,'season inheritance enforced on direct HTTP chapter');
        [$status]=$admin('/talim?s=admin_spoilers&kind=season','POST',http_build_query(['entity_action'=>'publish_entity','entity_id'=>900001,'csrf'=>$csrf]),['Content-Type: application/x-www-form-urlencoded']);
        $assert(hg_spoilers_entity_is_public($link,'chapter',900001) && !hg_spoilers_entity_is_public($link,'chapter',900002),'HTTP season republish respects individual editorial decisions');
        $native=['chronicle'=>'admin_chronicles','character'=>'admin_characters','group'=>'admin_groups','organization'=>'admin_organizations','chapter'=>'admin_chapters',
                 'season'=>'admin_seasons','item'=>'admin_items','document'=>'admin_docs','map_poi'=>'admin_pois','timeline_event'=>'admin_timelines'];
        foreach($native as $kind=>$section) {
            $url='/talim?s='.$section;
            [$status,$headers,$body]=$admin($url);
            $assert($status===200 && str_contains($body,'hgEntityVisibilityConfig'),"$kind native editor contains shared switch setup ($status)");
            if (in_array($kind,['document','chronicle'],true)) $assert(str_contains($body,'data-entity-visibility="'.$kind.'" data-entity-id="900001"'),'document switch is available on initial server-rendered page before AJAX');
            if(!preg_match('~id="hgEntityVisibilityConfig">(.*?)</script>~s',$body,$match))throw new RuntimeException('Native switch setup missing');
            $setup=json_decode($match[1],true);$nativeCsrf=$setup['csrf'];
            $values=['entity_visibility_action'=>'read','entity_kind'=>$kind,'entity_ids'=>'900001,900002','csrf'=>$nativeCsrf];
            [$status,$headers,$body]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $data=json_decode($body,true);$states=$data['data']??[];
            $assert($status===200 && count($states)===2,"$kind native state read is authenticated and scoped");
            $assert(count(array_filter($states,static fn($r)=>$r['id']===900002 && !$r['editorial_public']))===1,"$kind native editor identifies hidden entities");
            $values=['entity_visibility_action'=>'set','entity_kind'=>$kind,'entity_id'=>'900001','is_published'=>'0','csrf'=>'invalid'];
            [$status]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $assert($status===403 && hg_spoilers_entity_is_public($link,$kind,900001),"$kind native switch rejects invalid CSRF");
            $values['csrf']=$nativeCsrf;
            [$status]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $assert($status===200 && !hg_spoilers_entity_is_public($link,$kind,900001),"$kind native switch hides through existing publication transaction");
            $values['is_published']='1';
            [$status]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $assert($status===200 && hg_spoilers_entity_is_public($link,$kind,900001),"$kind native switch republishes");
            $historyValues=['entity_visibility_action'=>'history','entity_kind'=>$kind,'entity_id'=>'900001','csrf'=>$nativeCsrf];
            [$status,$headers,$body]=$admin($setup['endpoint'],'POST',http_build_query($historyValues),['Content-Type: application/x-www-form-urlencoded']);
            $events=json_decode($body,true)['data']??[];
            $assert($status===200 && count($events)>=2 && $events[0]['action']==='publish' && $events[1]['action']==='hide',"$kind history returns latest editorial decisions");
            $assert(count(array_filter($events,static fn($r)=>$r['entity_id']!==900001 || array_keys($r)!==['entity_id','label','action','actor','changed_at']))===0,"$kind history is scoped to the selected entity and the audit fields");
            $assert(count(array_filter($headers,static fn($header)=>stripos($header,'Cache-Control:')===0 && str_contains(strtolower($header),'no-store')))>0,"$kind history response is non-cacheable");
        }
        // Relationship switches use the native menu, never the layer editor.
        $relationId=(int)$link->query('SELECT MIN(id) FROM bridge_characters_relations')->fetch_row()[0];
        foreach (['desktop','mobile'] as $view) {
            [$status,$headers,$body]=$admin('/talim?s=admin_relations&view='.$view);
            $assert($status===200 && str_contains($body,'data-entity-visibility="character_relation"'), "relationship switch rendered in $view Admin");
            preg_match('~id="hgEntityVisibilityConfig">(.*?)</script>~s',$body,$match);
            $setup=json_decode($match[1],true);
            $values=['entity_visibility_action'=>'set','entity_kind'=>'character_relation','entity_id'=>$relationId,'is_published'=>'0','csrf'=>'invalid'];
            [$status]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $assert($status===403, 'relationship switch rejects invalid CSRF');
            $values['csrf']=$setup['csrf'];
            [$status,$headers,$body]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $states=json_decode($body,true)['data']??[];
            $assert($status===200 && count($states)===1 && !$states[0]['editorial_public'], 'relationship hide returns confirmed own state');
            $values['is_published']='1';
            [$status,$headers,$body]=$admin($setup['endpoint'],'POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
            $states=json_decode($body,true)['data']??[];
            $assert($status===200 && $states[0]['editorial_public'] && !$states[0]['effective_public'] && $states[0]['inherited_from']==='character', 'relationship republish preserves hidden endpoint gate');
        }
        [$status,$headers,$body]=$admin('/talim?s=admin_relations&visibility_entity='.$relationId);
        $assert($status===200 && str_contains($body,'relationVisibilityHistory') && str_contains($body,'data-entity-visibility-history-fallback="character_relation"'), 'old relationship history URL remains a progressive-enhancement fallback');
        $historyValues=['entity_visibility_action'=>'history','entity_kind'=>'character_relation','entity_id'=>$relationId,'csrf'=>$nativeCsrf];
        [$status,$headers,$body]=$admin('/talim?s=admin_relations&ajax=1','POST',http_build_query($historyValues),['Content-Type: application/x-www-form-urlencoded']);
        $events=json_decode($body,true)['data']??[];
        $assert($status===200 && count($events)>=2 && $events[0]['entity_id']===$relationId && $events[0]['action']==='publish','relationship popup history uses native route');
        [$status,$headers,$body]=$public('/talim?s=admin_relations&ajax=1','POST',http_build_query($historyValues),['Content-Type: application/x-www-form-urlencoded']);
        $assert($status===403 && !str_contains($body,'changed_at'),'anonymous history request cannot disclose audit data');
        foreach ([['csrf'=>'invalid','expected'=>403],['entity_kind'=>'character','expected'=>400],['entity_id'=>'0','expected'=>400],['entity_id'=>'-1','expected'=>400],['entity_id'=>'bad','expected'=>400]] as $invalid) {
            $expected=$invalid['expected'];unset($invalid['expected']);
            [$status,$headers,$body]=$admin('/talim?s=admin_relations&ajax=1','POST',http_build_query(array_replace($historyValues,$invalid)),['Content-Type: application/x-www-form-urlencoded']);
            $assert($status===$expected && !str_contains($body,'changed_at'),'history rejects invalid token, kind or ID');
        }
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers&kind=chapter');
        $assert($status===200 && str_contains($body,'hgEntityVisibilityConfig') && str_contains($body,'data-entity-visibility-history="chapter"') && !str_contains($body,'data-entity-visibility-history-fallback='),'spoiler editor opens history without an inline history panel');
        $recentValues=['entity_visibility_action'=>'history','entity_kind'=>'chapter','entity_id'=>'0','csrf'=>$nativeCsrf];
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers&ajax=1','POST',http_build_query($recentValues),['Content-Type: application/x-www-form-urlencoded']);
        $events=json_decode($body,true)['data']??[];
        $assert($status===200 && count($events)>0 && count($events)<=100,'spoiler editor can read recent history through read-only route');
        [$status]=$admin('/talim?s=admin_spoilers&ajax=1','POST',http_build_query(array_replace($recentValues,['entity_visibility_action'=>'set','entity_id'=>'900001','is_published'=>'0'])),['Content-Type: application/x-www-form-urlencoded']);
        $assert($status===400 && hg_spoilers_entity_is_public($link,'chapter',900001),'history support does not extend native mutation privileges to the spoiler editor');
        [$status]=$public('/talim?s=admin_relations&ajax=1','POST',http_build_query($values),['Content-Type: application/x-www-form-urlencoded']);
        $assert($status===403, 'relationship writes require an Admin session');
        foreach (['900002',$markers['chronicle']['hidden'],'999999'] as $reference) {
            [$status,$headers,$body]=$public('/chronicles/'.$reference.'/image');
            $assert($status===404 && !str_contains($body,$markers['chronicle']['hidden']), 'hidden/missing chronicle image endpoint returns indistinguishable 404');
        }
        $assert(hg_spoilers_entity_set_public($link,'chronicle',900000,false), 'HTTP fixture withdraws parent chronicle');
        foreach (['seasons','chapters'] as $path) foreach (['desktop','mobile'] as $view) {
            [$status,$headers,$body]=$public('/'.$path.'/900001?view='.$view);
            $assert($status===404, "$path direct HTTP closes inherited chronicle visibility ($view)");
            foreach ([$markers['chapter']['visible'],$markers['season']['visible']] as $marker) $assert(!str_contains($body,$marker), "$path inherited secret excluded from HTML/metadata/JS");
        }
        foreach (['episodios','temporadas'] as $resource) {
            [$status,$headers,$body]=$public('/api/v1/content?resource='.$resource.'&id=900001','GET','',['Authorization: Bearer '.$apiToken]);
            $assert($status===404, "$resource authenticated API cannot bypass chronicle inheritance");
        }
        foreach (['desktop','mobile'] as $view) {
            [$status,$headers,$body]=$public('/characters/900001?view='.$view);
            $assert($status===200 && str_contains($body,$markers['character']['visible']) && !str_contains($body,'Synthetic chronicle'), "independent character remains visible without chronicle metadata ($view)");
        }
        [$status,$headers,$body]=$admin('/talim?s=admin_spoilers&kind=chapter');
        $assert($status===200 && str_contains($body,'Oculta por crónica'), 'Admin labels chronicle inheritance');
        $assert(hg_spoilers_entity_set_public($link,'chronicle',900000,true), 'HTTP fixture republishes parent chronicle');
        $link->query("CREATE TRIGGER hg_test_native_failure BEFORE INSERT ON fact_spoiler_entity_publication_history FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic native write failure'");
        [$status]=$admin('/talim?s=admin_timelines&ajax=1','POST',http_build_query(['entity_visibility_action'=>'set','entity_kind'=>'timeline_event','entity_id'=>'900001','is_published'=>'0','csrf'=>$nativeCsrf]),['Content-Type: application/x-www-form-urlencoded']);
        $assert($status===503 && hg_spoilers_entity_is_public($link,'timeline_event',900001),'native switch reports atomic storage failure without changing publication');
        $link->query('DROP TRIGGER hg_test_native_failure');
        [$status]=$public('/talim?s=admin_characters&ajax=1','POST',http_build_query(['entity_visibility_action'=>'read','entity_kind'=>'character','entity_ids'=>'900002']),['Content-Type: application/x-www-form-urlencoded']);
        $assert($status===403,'anonymous native switch endpoint cannot disclose states');
        foreach(glob($temporary.'/audit/*.jsonl')?:[] as $log) {
            $logged=file_get_contents($log);
            $assert(!str_contains($logged,$apiToken) && !str_contains($logged,$playerToken),'HTTP audit never records bearer credentials');
        }
    } catch (Throwable $error) {
        // Only this disposable, synthetic server's PHP diagnostics; never credentials.
        $diagnostic = @file_get_contents($temporary.'/php-errors.log') ?: '';
        $diagnostic = str_replace([$apiToken,$playerToken,$adminPassword], '[fixture-secret]', $diagnostic);
        fwrite(STDERR, substr($diagnostic, -8000));
        throw $error;
    } finally {
        proc_terminate($process);proc_close($process);
        $link->query('DELETE FROM fact_player_api_credentials WHERE id='.(int)$credential['id']);
        $link->query("DELETE FROM dim_web_configuration WHERE config_name='rel_pwd'");
        // Every path is inside the freshly created private fixture directory.
        foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());
        }
        rmdir($temporary);
    }
}
