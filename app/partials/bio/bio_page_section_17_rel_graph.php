<?php
/* app/partials/bio/bio_page_section_17_rel_graph.php
   Mini grafo de relaciones para la pagina de biografia */

if (!isset($characterId) || !$characterId || !isset($relaciones) || !is_array($relaciones)) {
    echo "<div class='bio-rel-error'>Error: datos insuficientes para mostrar la grafica.</div>";
    return;
}

$mainName = isset($bioName) ? (string)$bioName : '';
$mainPhoto = isset($bioPhoto) && $bioPhoto !== '' ? (string)$bioPhoto : '/img/ui/icons/default.webp';

// Normalizar relaciones
$nodes = [];
$edges = [];
$nodes[$characterId] = [
    'id' => (int)$characterId,
    'label' => $mainName,
    'image' => $mainPhoto,
    'url' => pretty_url($link, 'public_fact_characters', '/characters', (int)$characterId),
    'size' => 24,
    'fontSize' => 16,
];

foreach ($relaciones as $r) {
    $relatedId = ($r['direction'] === 'outgoing') ? (int)$r['target_id'] : (int)$r['source_id'];
    if ($relatedId <= 0) { continue; }

    if (!isset($nodes[$relatedId])) {
        $nodes[$relatedId] = [
            'id' => $relatedId,
            'label' => (string)($r['other_name'] ?? $r['name'] ?? ''),
            'image' => (string)($r['image_url'] ?? ($r['img'] ?? '/img/ui/icons/default.webp')),
            'url' => pretty_url($link, 'public_fact_characters', '/characters', $relatedId),
            'size' => 20,
            'fontSize' => 12,
        ];
    }

    $from = ($r['direction'] === 'outgoing') ? (int)$characterId : (int)$r['source_id'];
    $to   = ($r['direction'] === 'outgoing') ? (int)$r['target_id'] : (int)$characterId;

    $tag = strtolower((string)($r['tag'] ?? ''));
    $color = '#bdc3c7';
    if ($tag === 'conflicto') $color = '#e74c3c';
    elseif ($tag === 'amistad') $color = '#2ecc71';
    elseif ($tag === 'alianza') $color = '#3498db';
    elseif ($tag === 'familia') $color = '#f1c40f';

    $edges[] = [
        'from' => $from,
        'to' => $to,
        'arrows' => (string)($r['arrows'] ?? ''),
        'label' => (string)($r['relation_type'] ?? ''),
        'color' => $color,
    ];
}
?>

<div class="bio-rel-mini-wrap">
    <div id="mini-network" class="bio-rel-mini-network"></div>
</div>

<script src="/assets/vendor/vis/vis-network.min.10.0.2.js"></script>
<script>
(function(){
    var container = document.getElementById('mini-network');
    if (!container || typeof vis === 'undefined') return;

    var nodes = new vis.DataSet([
        <?php foreach ($nodes as $n): ?>
        {
            id: <?= json_encode((int)$n['id']) ?>,
            label: <?= json_encode((int)$n['id'] === (int)$characterId ? (string)$n['label'] : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            shape: 'circularImage',
            image: <?= json_encode((string)$n['image']) ?>,
            url: <?= json_encode((string)$n['url']) ?>,
            size: <?= (int)$n['size'] ?>,
            font: { color: '#fff', size: <?= (int)$n['fontSize'] ?>, strokeWidth: 3, strokeColor: '#000' }
        },
        <?php endforeach; ?>
    ]);

    var edges = new vis.DataSet([
        <?php foreach ($edges as $e): ?>
        {
            from: <?= json_encode((int)$e['from']) ?>,
            to: <?= json_encode((int)$e['to']) ?>,
            arrows: <?= json_encode((string)$e['arrows']) ?>,
            label: <?= json_encode((string)$e['label']) ?>,
            color: { color: <?= json_encode((string)$e['color']) ?> },
            font: { align: 'middle', color: '#fff', size: 10, strokeWidth: 3, strokeColor: '#000' }
        },
        <?php endforeach; ?>
    ]);

    var data = { nodes: nodes, edges: edges };
    var options = {
        layout: { improvedLayout: true },
        interaction: {
            dragNodes: true,
            dragView: true,
            zoomView: true,
            hover: true
        },
        nodes: {
            borderWidth: 2,
            shadow: true,
            shape: 'circularImage',
            size: 20,
            font: { color: '#fff', size: 12, strokeWidth: 3, strokeColor: '#000' },
            widthConstraint: { minimum: 60 },
            scaling: { label: { enabled: true, min: 12, max: 12 } }
        },
        edges: {
            smooth: { type: 'dynamic', roundness: 0.3 },
            arrowStrikethrough: false
        },
        physics: {
            enabled: true,
            solver: 'forceAtlas2Based',
            forceAtlas2Based: {
                gravitationalConstant: -50,
                springLength: 120,
                springConstant: 0.02
            },
            minVelocity: 0.5
        }
    };

    var network = new vis.Network(container, data, options);
    window.__bioRelNetwork = network;
    var fitTimer = null;

    function refreshRelGraph() {
        var w = container.clientWidth || 0;
        var h = container.clientHeight || 0;
        if (!w || !h) {
            setTimeout(refreshRelGraph, 120);
            return;
        }
        try {
            network.setSize('100%', '100%');
            network.redraw();
            if (fitTimer) clearTimeout(fitTimer);
            fitTimer = setTimeout(function () {
                try {
                    network.fit({
                        animation: { duration: 220, easingFunction: 'easeInOutQuad' }
                    });
                } catch (e) {}
            }, 120);
        } catch (e) {}
    }

    window.__bioRelNetworkRefresh = function(){
        refreshRelGraph();
    };

    network.once('stabilized', function(){
        refreshRelGraph();
    });

    setTimeout(refreshRelGraph, 80);

    var hoveredNode = null;
    var tooltipOwner = {};
    var dragging = false;
    var lastPointer = null;
    container.addEventListener('mousemove', function(event) {
        lastPointer = { clientX: event.clientX, clientY: event.clientY };
    }, true);

    function hideNodeTooltip() {
        hoveredNode = null;
        if (window.HGTooltip) window.HGTooltip.hide(tooltipOwner);
    }

    network.on('hoverNode', function(params) {
        if (dragging || String(params.node) === <?= json_encode((string)$characterId) ?>) {
            hideNodeTooltip();
            return;
        }
        if (hoveredNode === params.node) return;
        hoveredNode = params.node;
        if (window.HGTooltip) window.HGTooltip.show('character', params.node, tooltipOwner, lastPointer);
    });
    network.on('blurNode', function(params) {
        if (hoveredNode === params.node) hideNodeTooltip();
    });
    network.on('dragStart', function() { dragging = true; hideNodeTooltip(); });
    network.on('dragEnd', function() { dragging = false; });
    network.on('zoom', hideNodeTooltip);
    container.addEventListener('mouseleave', hideNodeTooltip);
    document.addEventListener('click', function(event) {
        if (event.target.closest('#toggleRelaciones, .hgTabBtn, .bioTabBtn, .bioSideNav a[data-tab]')) hideNodeTooltip();
    });

    network.on('doubleClick', function(params){
        hideNodeTooltip();
        if (params.nodes.length === 1) {
            var nodeId = String(params.nodes[0]);
            if (nodeId !== <?= json_encode((string)$characterId) ?>) {
                var node = nodes.get(params.nodes[0]);
                if (node && node.url) window.open(node.url, '_blank');
            }
        }
    });
})();
</script>


