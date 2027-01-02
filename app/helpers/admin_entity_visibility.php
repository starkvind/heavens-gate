<?php
/** Native Admin controls; the only storage owner remains spoilers/entity_admin. */
require_once __DIR__.'/admin_ajax.php';
require_once __DIR__.'/../domains/spoilers/entity_admin.php';
require_once __DIR__.'/../domains/spoilers/publication.php';

function hg_admin_entity_visibility_kinds(string $section): array
{
    return [
        'admin_relations'=>['character_relation'], 'admin_characters'=>['character'], 'admin_groups'=>['group','organization'],
        'admin_organizations'=>['organization'], 'admin_chapters'=>['chapter'],
        'admin_chronicles'=>['chronicle'], 'admin_seasons'=>['season'], 'admin_items'=>['item'], 'admin_docs'=>['document'],
        'admin_pois'=>['map_poi'], 'admin_timelines'=>['timeline_event'],
    ][$section] ?? [];
}

/** The spoiler editor may read recent history across its publication domains, without widening write routes. */
function hg_admin_entity_visibility_history_kinds(string $section): array
{
    return $section === 'admin_spoilers' ? hg_spoilers_entity_publication_kinds() : hg_admin_entity_visibility_kinds($section);
}

function hg_admin_entity_visibility_dispatch(mysqli $link,array $request,string $section): void
{
    $action=hg_request_body_value($request,'entity_visibility_action');
    if ($action==='') return;
    if (!hg_admin_require_session(true)) return;
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') hg_admin_json_error('Método no permitido.',405);
    if (!hg_admin_csrf_valid(hg_request_body_value($request,'csrf'),'csrf_admin_entity_visibility')) hg_admin_json_error('CSRF inválido. Recarga la página.',403);
    $kind=hg_request_body_value($request,'entity_kind');
    $kinds = $action === 'history' ? hg_admin_entity_visibility_history_kinds($section) : hg_admin_entity_visibility_kinds($section);
    if (!in_array($kind,$kinds,true)) hg_admin_json_error('Tipo no admitido.',400);
    if ($action === 'history') {
        $id = filter_var(hg_request_body_value($request,'entity_id'), FILTER_VALIDATE_INT,
            ['options'=>['min_range'=>$section === 'admin_spoilers' ? 0 : 1]]);
        if ($id === false) hg_admin_json_error('Identificador inválido.',400);
        $history = hg_spoilers_entity_admin_publication_history($link,$kind,$id);
        if ($history === null) hg_admin_json_error('No se pudo consultar el historial.',503);
        // Only the existing audit projection; not entity content or spoiler layers.
        $events = [];
        foreach ($history as $event) $events[] = [
            'entity_id'=>(int)$event['entity_id'], 'label'=>(string)$event['label'],
            'action'=>(string)$event['action'], 'actor'=>(string)$event['actor'], 'changed_at'=>(string)$event['changed_at'],
        ];
        hg_admin_json_success($events);
    }
    if ($action==='read') {
        $raw=hg_request_body_value($request,'entity_ids');
        if (!preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*){0,199}$/D',$raw)) hg_admin_json_error('Identificadores inválidos.',400);
        $ids=array_map('intval',explode(',',$raw));
    } elseif ($action==='set') {
        $id=filter_var(hg_request_body_value($request,'entity_id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $state=hg_request_body_value($request,'is_published');
        if (!$id || !in_array($state,['0','1'],true)) hg_admin_json_error('Estado inválido.',400);
        if (!hg_spoilers_entity_admin_visibility_update($link,$kind,$id,$state==='1')) hg_admin_json_error('No se pudo cambiar la visibilidad.',503);
        $ids=[$id];
    } else hg_admin_json_error('Operación no admitida.',400);
    $rows=hg_spoilers_entity_admin_states($link,$kind,0,$ids);
    if ($rows===null) hg_admin_json_error('Estado no disponible. Recarga la página.',503);
    // Return only state, never entity names, content or other editor metadata.
    $states=[];
    foreach ($rows as $row) $states[]=['id'=>(int)$row['id'],'editorial_public'=>(bool)$row['editorial_public'],
        'effective_public'=>(bool)$row['effective_public'],'inherited_hidden'=>(bool)$row['inherited_hidden'],'inherited_from'=>(string)$row['inherited_from']];
    hg_admin_json_success($states,$action==='set'?'Visibilidad guardada.':'OK');
}

function hg_admin_entity_visibility_switch(string $kind,int $id): string
{
    if ($id<=0 || !in_array($kind,hg_spoilers_entity_publication_kinds(),true)) return '';
    return '<span class="hg-entity-visibility" data-entity-visibility="'.htmlspecialchars($kind,ENT_QUOTES,'UTF-8').'" data-entity-id="'.$id.'"></span>';
}

function hg_admin_entity_visibility_assets(string $section): void
{
    if (!hg_admin_entity_visibility_history_kinds($section)) return;
    $csrf=hg_admin_ensure_csrf_token('csrf_admin_entity_visibility');
    $config=['endpoint'=>'/talim?s='.rawurlencode($section).'&ajax=1','csrf'=>$csrf];
    if (function_exists('hg_page_register_stylesheet')) hg_page_register_stylesheet('/assets/css/admin/entity-visibility.css');
    echo '<script type="application/json" id="hgEntityVisibilityConfig">'.json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
    echo '<script src="/assets/js/admin/entity-visibility.js?v='.(int)filemtime(__DIR__.'/../../assets/js/admin/entity-visibility.js').'"></script>';
}
