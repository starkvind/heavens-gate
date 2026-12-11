<?php
require_once __DIR__ . '/../../helpers/admin_auth.php';
if (!hg_admin_is_authenticated()) return;
require_once __DIR__ . '/../../domains/maps/telemetry.php';
$mapUsage = hg_map_telemetry_report(hg_map_telemetry_directory(), $windowDays, time());
$mapTotal = $mapUsage['total'];
?>
<h3>Uso cartográfico · OpenStreetMap · <?= (int)$mapUsage['days'] ?> días (UTC)</h3>
<p class="adm-note">Estimación basada en eventos de Leaflet. Las solicitudes incluyen caché local: no equivalen a peticiones HTTP recibidas por OSM. No registra personas, coordenadas ni URLs. Los envíos fallidos o bloqueados pueden quedar fuera. Conservación: 120 días, limpieza al escribir o consultar.</p>
<?php if (!$mapUsage['ready']): ?>
<p class="adm-callout">Sin registro de mapas disponible. Se inicializa con el primer lote válido si el directorio privado de auditoría está operativo.</p>
<?php else: ?>
<?php if ($mapUsage['capped_days']): ?><p class="adm-callout">Hay días con posible saturación del registro. Las cifras pueden ser incompletas.</p><?php endif; ?>
<div class="adm-usage-summary">
<?php foreach (['opens'=>'Aperturas de capa','started'=>'Teselas iniciadas','loaded'=>'Teselas cargadas','errors'=>'Errores de tesela','aborted'=>'Cancelaciones'] as $mapKey=>$mapLabel): ?>
<div class="adm-usage-card"><strong><?= (int)$mapTotal[$mapKey] ?></strong><span><?= htmlspecialchars($mapLabel, ENT_QUOTES, 'UTF-8') ?></span></div>
<?php endforeach; ?>
</div>
<p class="adm-note">Teselas iniciadas: público <?= (int)$mapUsage['public']['started'] ?> · Admin <?= (int)$mapUsage['admin']['started'] ?>. Los eventos de una misma tesela pueden caer en días distintos.</p>
<div class="adm-table-scroll"><table class="table adm-wide-table"><thead><tr><th>Día UTC</th><th>Aperturas</th><th>Iniciadas</th><th>Cargadas</th><th>Errores</th><th>Canceladas</th></tr></thead><tbody>
<?php foreach ($mapUsage['daily'] as $mapDay=>$mapCounts): ?>
<tr><td><?= htmlspecialchars($mapDay, ENT_QUOTES, 'UTF-8') ?></td><?php foreach (HG_MAP_TELEMETRY_FIELDS as $mapKey): ?><td><?= (int)$mapCounts[$mapKey] ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
<?php if (!$mapUsage['daily']): ?><tr><td colspan="6">Todavía no hay actividad registrada.</td></tr><?php endif; ?>
</tbody></table></div>
<?php endif; ?>
<hr>
