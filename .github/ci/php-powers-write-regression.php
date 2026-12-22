<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/domains/powers/admin.php';

function power_check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$options = getopt('', ['config:', 'setup-fixture']);
$path = $options['config'] ?? '';
power_check(is_string($path) && is_file($path), 'Explicit fixture config required');
$env = parse_ini_file($path, false, INI_SCANNER_RAW);
power_check(is_array($env) && str_starts_with($env['MYSQL_BDD'] ?? '', 'hg_cert_'), 'Use a dedicated hg_cert_ fixture database');
$db = new mysqli($env['MYSQL_HOST'], $env['MYSQL_USER'], $env['MYSQL_PWD'], $env['MYSQL_BDD']);
unset($env);
$db->set_charset('utf8mb4');
if (array_key_exists('setup-fixture', $options)) {
    $sql = file_get_contents(__DIR__ . '/fixtures/powers-write-regression.sql.fixture');
    power_check(is_string($sql), 'Fixture SQL unavailable');
    $sql = preg_replace('/^DELIMITER .*$/m', '', $sql);
    $sql = str_replace('END//', 'END;', $sql);
    power_check($db->multi_query($sql), 'Fixture setup failed');
    do {
        $result = $db->store_result();
        if ($result instanceof mysqli_result) $result->free();
        if (!$db->more_results()) break;
        power_check($db->next_result(), 'Fixture setup statement failed');
    } while (true);
}
$tables = ['fact_gifts', 'fact_rites', 'dim_totems', 'fact_discipline_powers'];
foreach ([MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT, MYSQLI_REPORT_OFF] as $mode) {
    mysqli_report($mode);
    foreach ($tables as $table) {
        $db->query('DELETE FROM ' . $table);
        $db->query('ALTER TABLE ' . $table . ' AUTO_INCREMENT=1');
        $db->query("INSERT INTO ".$table." (id,name,description,pretty_id) VALUES (1,'Same','original','legacy-1'),(2,'Same','other','same')");
        $meta = ['table'=>$table,'pk'=>'id','name_col'=>'name',
            'fields'=>[['k'=>'name','db'=>'s'],['k'=>'description','db'=>'s']]];
        $result = hg_powers_admin_update($db, $meta, ['name'=>'Same','description'=>'edited'], 1);
        power_check(!empty($result['ok']), 'Unchanged duplicate name failed');
        $row = $db->query('SELECT description,pretty_id FROM '.$table.' WHERE id=1')->fetch_assoc();
        power_check($row['pretty_id']==='legacy-1' && $row['description']==='edited', 'Existing permalink not preserved');
        $a = hg_powers_admin_create($db,$meta,['name'=>'Same','description'=>'new']);
        $b = hg_powers_admin_create($db,$meta,['name'=>'Same','description'=>'newer']);
        power_check(!empty($a['ok']) && !empty($b['ok']), 'Duplicate names must be creatable');
        $slugs = $db->query('SELECT pretty_id FROM '.$table.' WHERE id IN (2,'.(int)$a['id'].','.(int)$b['id'].')')->fetch_all(MYSQLI_ASSOC);
        power_check(count(array_unique(array_column($slugs,'pretty_id')))===3, 'Duplicate slugs assigned');
        $rename = hg_powers_admin_update($db,$meta,['name'=>'Same','description'=>'renamed'],2);
        power_check(!empty($rename['ok']), 'Existing canonical slug rejected');
        $rename = hg_powers_admin_update($db,$meta,['name'=>'Other','description'=>'renamed'],1);
        power_check(!empty($rename['ok']), 'Rename failed');
        $rename = hg_powers_admin_update($db,$meta,['name'=>'Other','description'=>'renamed'],2);
        power_check(!empty($rename['ok']), 'Rename collision failed');
        $before=$db->query('SELECT name,description,pretty_id FROM '.$table.' WHERE id=1')->fetch_assoc();
        $failure=hg_powers_admin_update($db,$meta,['name'=>'Reject update','description'=>'must roll back'],1);
        power_check(empty($failure['ok']), 'Forced slug failure was accepted');
        power_check($before===$db->query('SELECT name,description,pretty_id FROM '.$table.' WHERE id=1')->fetch_assoc(), 'Partial update survived failure');
        $count=(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetch_row()[0];
        $failure=hg_powers_admin_create($db,$meta,['name'=>'Reject create','description'=>'must roll back']);
        power_check(empty($failure['ok']) && $count===(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetch_row()[0], 'Partial insert survived failure');
        $long=str_repeat('a',250);
        $a=hg_powers_admin_create($db,$meta,['name'=>$long,'description'=>'long']);
        $b=hg_powers_admin_create($db,$meta,['name'=>$long,'description'=>'long']);
        power_check(!empty($a['ok'])&&!empty($b['ok']), 'Long slug collision failed');
        foreach($db->query('SELECT pretty_id FROM '.$table.' WHERE id IN ('.(int)$a['id'].','.(int)$b['id'].')')->fetch_all(MYSQLI_ASSOC) as $r) {
            power_check(strlen($r['pretty_id'])<=190,'Slug exceeds schema limit');
        }
        for($attempt=0;$attempt<32;$attempt++){
            $slug=$attempt===0?'exhausted':'exhausted-532'.($attempt===1?'':'-'.$attempt);
            $st=$db->prepare('INSERT INTO '.$table.' (id,name,description,pretty_id) VALUES (?, ?, ?, ?)');
            $id=500+$attempt;$name='Reserved';$desc='fixture';$st->bind_param('isss',$id,$name,$desc,$slug);$st->execute();$st->close();
        }
        $count=(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetch_row()[0];
        $failure=hg_powers_admin_create($db,$meta,['name'=>'Exhausted','description'=>'must roll back']);
        power_check(empty($failure['ok'])&&$count===(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetch_row()[0], 'Exhausted slug allocation persisted an insert');
        echo $table, ': strict=', $mode===MYSQLI_REPORT_OFF?'off':'on', ' preservation/collisions/rename/rollback/length/exhaustion OK', PHP_EOL;
    }
}
echo "Power write regression: OK\n";
