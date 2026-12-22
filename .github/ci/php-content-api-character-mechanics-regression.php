<?php
require_once __DIR__ . '/../../app/domains/characters/queries.php';
require_once __DIR__ . '/../../app/domains/api/content_details.php';

function character_mechanics_check(string $label, bool $ok): void {
    if (!$ok) {
        fwrite(STDERR, 'FAIL: ' . $label . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

character_mechanics_check('null is not zero for API', hg_characters_resource_value(null,true) === null);
character_mechanics_check('stored zero is preserved', hg_characters_resource_value('0',true) === 0);
character_mechanics_check('stored numeric value is an integer', hg_characters_resource_value('6',true) === 6);
character_mechanics_check('legacy web caller unchanged', hg_characters_resource_value(null) === 0);
$garou=['estado'=>[['id'=>1,'name'=>'Rabia','perm'=>6,'temp'=>0],['id'=>2,'name'=>'Gnosis','perm'=>null,'temp'=>3]],'renombre'=>[['id'=>3,'name'=>'Gloria','perm'=>1,'temp'=>4]]];
$g=hg_content_api_character_mechanics(['character_kind'=>'pj','rank'=>'Adren','system_id'=>1],$garou);
character_mechanics_check('Garou resource groups and stored rank', $g['rank']==='Adren' && $g['resources']['estado']===$garou['estado'] && $g['resources']['renombre']===$garou['renombre'] && $g['resources']['exp']===[]);
$vampire=['estado'=>[['id'=>12,'name'=>'Sangre','perm'=>10,'temp'=>4]],'virtudes'=>[['id'=>13,'name'=>'Ejemplo','perm'=>0,'temp'=>null]]];
$v=hg_content_api_character_mechanics(['character_kind'=>'PJ','rank'=>'','system_id'=>2],$vampire);
character_mechanics_check('arbitrary resource kind and non-Garou system', $v['rank']===null && $v['resources']['estado']===$vampire['estado'] && $v['resources']['virtudes']===$vampire['virtudes'] && $v['resources']['renombre']===[]);
$mage=['estado'=>[['id'=>22,'name'=>'Quintaesencia','perm'=>null,'temp'=>0]]];
$m=hg_content_api_character_mechanics(['kind'=>'pj','rank'=>null],$mage);
character_mechanics_check('mage and legacy sheet kind', $m['rank']===null && $m['resources']['estado']===$mage['estado']);
$empty=hg_content_api_character_mechanics(['character_kind'=>'pj','rank'=>'0'],[]);
character_mechanics_check('no synthesized rows or rank conversion', $empty===['rank'=>'0','resources'=>['renombre'=>[],'estado'=>[],'exp'=>[]]]);
$monster=hg_content_api_character_mechanics(['character_kind'=>'monster','rank'=>'secret'],$garou);
character_mechanics_check('monster public state only', $monster['rank']===null && $monster['resources']['estado']===$garou['estado'] && $monster['resources']['renombre']===[]);
$hidden=hg_content_api_character_mechanics(['character_kind'=>'pnj','rank'=>'secret'],$garou);
character_mechanics_check('no new disclosure outside public sheet', $hidden===['rank'=>null,'resources'=>['renombre'=>[],'estado'=>[],'exp'=>[]]]);

character_mechanics_check('public sheet kind PJ', hg_content_api_public_character_kind(['character_kind'=>'PJ'])==='pj');
character_mechanics_check('public sheet kind PNJ', hg_content_api_public_character_kind(['character_kind'=>'pnj'])==='pnj');
character_mechanics_check('public sheet kind legacy monster', hg_content_api_public_character_kind(['kind'=>'monster'])==='mon');
character_mechanics_check('public sheet kind unknown is not inferred', hg_content_api_public_character_kind([])===null && hg_content_api_public_character_kind(['kind'=>'unexpected'])===null);
