<?php
include_once(__DIR__ . '/../../helpers/character_avatar.php');
require_once(__DIR__ . '/../../domains/inventory/queries.php');
require_once(__DIR__ . '/../../helpers/html_sanitizer.php');

$itemPageID = hg_request_param($hgRequest, 'item');
$itemId = (int)$itemPageID;
$resultQueryItem = hg_inventory_fetch_item($link, $itemId);
if (!$resultQueryItem) {
    http_response_code(404);
    echo '<p>Objeto no encontrado.</p>';
    return;
}

// ================================================================== //
if ($resultQueryItem) { // Si encontramos el Objeto en la BDD...

    // ================================================================== //
    // DATOS BÁSICOS
    $itemID     = htmlspecialchars($resultQueryItem["id"]);
    $itemName   = htmlspecialchars($resultQueryItem["name"]);
    $itemType   = (int)$resultQueryItem["item_type_id"];
    $itemSkill  = htmlspecialchars($resultQueryItem["skill_name"]);
    $itemLevel  = (int)$resultQueryItem["level"];
    $itemGnosis = (int)$resultQueryItem["gnosis"];
    $itemValue  = htmlspecialchars($resultQueryItem["rating"]);
    $itemBonus  = (int)$resultQueryItem["bonus"];
    $itemDamage = htmlspecialchars(strtolower($resultQueryItem["damage_type"]));
    $itemMetal  = (int)$resultQueryItem["metal"];
    $itemSTR    = (int)$resultQueryItem["strength_req"];
    $itemDEX    = (int)$resultQueryItem["dexterity_req"];
    $itemImg    = htmlspecialchars($resultQueryItem["image_url"]);
    $itemInfo   = hg_render_rich_html((string)($resultQueryItem["description"] ?? ""));
    $itemOrig   = (int)$resultQueryItem["bibliography_id"];
    $itemOriginName = htmlspecialchars((string)($resultQueryItem['bibliography_name'] ?? '-'));
    if ($itemOriginName === '') $itemOriginName = '-';
    
    // ================================================================== //
    // Preparar Tipo (preferir dim_item_types)
    $nameTypeItem = trim((string)($resultQueryItem['item_type_name'] ?? ''));
    $nameTypeBack = $nameTypeItem;
    if ($nameTypeItem === "") {
        switch ($itemType) {
            case 1:
                $nameTypeItem = "Arma";
                $nameTypeBack = "Armamento";
                break;
            case 2:
                $nameTypeItem = "Protector";
                $nameTypeBack = "Protectores";
                break;
            case 3:
                $nameTypeItem = "Objeto mágico";
                $nameTypeBack = "Objetos mágicos";
                break;
            case 5:
                $nameTypeItem = "Amuleto";
                $nameTypeBack = "Amuletos";
                break;
            default:
                $nameTypeItem = "Objeto";
                $nameTypeBack = "Objetos";
                break;
        }
    }

// ================================================================== //
    // Preparar daño
    switch ($itemMetal) {
        case 1:
            $metalText = " y de plata";
            break;
        case 2:
            $metalText = " y de oro";
            break;
        default:
            $metalText = "";
            break;          
    }

    switch ($itemSkill) {
        case "Cuerpo a Cuerpo":
        case "Pelea":
        case "Arrojar":
            $damageText = "Fuerza + $itemBonus";
            break;
        default:
            $damageText = "$itemBonus dados";
            break;
    }

    // ================================================================== //
    // Imágenes y título
    $pageSect = "Objeto"; // Título de la página ( #$itemID )
    $pageTitle2 = $itemName;
    if (function_exists("setMetaFromPage")) setMetaFromPage($itemName . " | Objetos | Heaven's Gate", meta_excerpt($itemInfo), null, 'article');
    if (empty($itemImg)) {
        $itemImg = "img/inv/no-photo.webp";
    }

    if (function_exists('hg_page_register_stylesheet')) {
        hg_page_register_stylesheet('/assets/css/hg-inventory.css');
    } else {
        echo '<link rel="stylesheet" href="/assets/css/hg-inventory.css">';
    }

    // ================================================================== //
    /* MODERNO NUEVO */
    if (!defined("HG_MOBILE_DESKTOP_EMBED") || !HG_MOBILE_DESKTOP_EMBED) include("app/partials/main_nav_bar.php"); // Barra de navegación
    //echo "<h2>$itemName</h2>"; // Encabezado de página

    ob_start();

    echo "<div class='power-card power-card--item'>";
    echo "  <div class='power-card__banner'>";
    echo "    <span class='power-card__title'>" . $itemName . "</span>";
    echo "  </div>";

    echo "  <div class='power-card__body'>";
    echo "    <div class='power-card__media'>";
    echo "      <div class='power-card__img-wrap'>";
    echo "        <img class='power-card__img' src='$itemImg' alt='$itemName'/>";
    echo "      </div>";
    echo "    </div>";

    echo "    <div class='power-card__stats'>";

    echo "<div class='power-stat'><div class='power-stat__label'>Tipo</div><div class='power-stat__value'>$nameTypeItem</div></div>";

    if (!empty($itemSkill)) {
        echo "<div class='power-stat'><div class='power-stat__label'>Habilidad</div><div class='power-stat__value'>$itemSkill</div></div>";
    }

    if (!empty($itemDamage)) {
        echo "<div class='power-stat'><div class='power-stat__label'>Da&ntilde;o</div><div class='power-stat__value'>$damageText, $itemDamage$metalText</div></div>";
    }

    if ($itemBonus != 0 && empty($itemSkill)) {
        echo "<div class='power-stat'><div class='power-stat__label'>Bonificaci&oacute;n</div><div class='power-stat__value'>+$itemBonus de absorci&oacute;n</div></div>";
    }

    if ($itemLevel != 0) {
        echo "<div class='power-stat'><div class='power-stat__label'>Nivel</div><div class='power-stat__value'><img class='hg-inventory-gem' src='img/ui/gems/pwr/gem-pwr-0$itemLevel.webp'/></div></div>";
        if ($itemGnosis != 0) {
            echo "<div class='power-stat'><div class='power-stat__label'>Gnosis</div><div class='power-stat__value'><img class='hg-inventory-gem' src='img/ui/gems/pwr/gem-pwr-0$itemGnosis.webp'/></div></div>";
        }
    }

    if ($itemGnosis != 0 && $itemLevel == 0 && $itemType == 5) {
        echo "<div class='power-stat'><div class='power-stat__label'>Gnosis</div><div class='power-stat__value'><img class='hg-inventory-gem' src='img/ui/gems/pwr/gem-pwr-0$itemGnosis.webp'/></div></div>";
    }

    if ($itemSTR != 0) {
        echo "<div class='power-stat'><div class='power-stat__label'>Requiere</div><div class='power-stat__value'>Fuerza $itemSTR m&iacute;nimo</div></div>";
    }

    if ($itemDEX != 0) {
        echo "<div class='power-stat'><div class='power-stat__label'>Penalizaci&oacute;n</div><div class='power-stat__value'>Destreza -$itemDEX</div></div>";
    }

    echo "<div class='power-stat'><div class='power-stat__label'>Origen</div><div class='power-stat__value'>$itemOriginName</div></div>";

    echo "    </div>";
    echo "  </div>";

    require_once __DIR__ . '/../../domains/spoilers/presentation.php';
    $itemSpoilers = hg_spoilers_public_html($link, 'item', $itemId);
    if (!empty($itemInfo) || $itemSpoilers !== '') {
        echo "  <div class='power-card__desc'>";
        echo "    <div class='power-card__desc-title'>Descripci&oacute;n</div>";
        echo "    <div class='power-card__desc-body'>$itemInfo";
        echo $itemSpoilers;
        echo "</div>";
            $embedCodeRaw = "[hg_item]" . (int)$itemPageID . "[/hg_item]";
            $embedCodeEsc = htmlspecialchars($embedCodeRaw, ENT_QUOTES, 'UTF-8');
            echo "<div class='hg-inventory-embed'>";
            echo "<div class='power-card__desc-title' style='margin-bottom:1.5em;'>Embeber en el foro</div>";
            echo "<div class='hg-inventory-embed__code'>
                <code>{$embedCodeEsc}</code>
                <button type='button' class='hg-inventory-embed__copy js-copy-roll' data-copy='{$embedCodeEsc}' title='Copiar codigo'>&#128203;</button>
                </div>";
            echo "</div>";
        echo "  </div>";
    }

    echo "</div>";

    $infoHtml = ob_get_clean();

    // ================================================================== //
    // Portadores
    $excludeChroniclesValue = isset($excludeChronicles) ? $excludeChronicles : '';
    $itemOwners = hg_inventory_fetch_owners($link, (int)$itemPageID, $excludeChroniclesValue);
    $hasOwners = count($itemOwners) > 0;

    if ($hasOwners) {
        echo "<div class='hg-tabs'>";
        echo "<button class='hgTabBtn' data-tab='info'>Informaci&oacute;n</button>";
        echo "<button class='hgTabBtn' data-tab='owners'>Portadores</button>";
        echo "</div>";

        echo "<section class='hg-tab-panel' data-tab='info'>$infoHtml</section>";

        echo "<section class='hg-tab-panel' data-tab='owners'>";
        echo "<div class='hg-inventory-owners'><div class='hg-affiliation-content'>";
        foreach ($itemOwners as $o) {
            $oid = (int)($o['id'] ?? 0);
            $name = (string)($o['name'] ?? '');
            $alias = (string)($o['alias'] ?? '');
            $href = pretty_url($link, 'public_fact_characters', '/characters', $oid);
            hg_render_character_avatar_tile([
                'href' => $href,
                'title' => $name,
                'name' => $name,
                'alias' => $alias,
                'character_id' => $oid,
                'image_url' => (string)($o['image_url'] ?? ''),
                'gender' => (string)($o['gender'] ?? ''),
                'status' => (string)($o['status'] ?? ''),
                'character_kind' => hg_character_kind_from_row($o),
                'target_blank' => true,
            ]);
        }
        echo "</div></div>";
        echo "<p align='right'>Personajes: " . count($itemOwners) . "</p>";
        echo "</section>";

    } else {
        echo $infoHtml;
    }
    /* =========== */
} // Fin comprobación

?>

<script>
document.addEventListener('click', async (event) => {
    const btn = event.target.closest('.js-copy-roll');
    if (!btn) return;
    const text = String(btn.getAttribute('data-copy') || '');
    if (!text) return;
    const old = btn.innerHTML;
    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
        btn.innerHTML = '&#9989;';
    } catch (e) {
        btn.innerHTML = '&#10060;';
    }
    setTimeout(() => { btn.innerHTML = old; }, 1400);
});
</script>
<?php
?>
