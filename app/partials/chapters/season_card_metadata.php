<?php
// The desktop and mobile catalogue cards share this presentation.
require_once(__DIR__ . '/../../helpers/character_avatar.php');

if (!function_exists('hg_season_card_date')) {
    function hg_season_card_date($value): string
    {
        $raw = (string)$value;
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $raw, $parts)) return '';
        if (!checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) return '';
        return $parts[3] . '/' . $parts[2] . '/' . $parts[1];
    }
}

if (!function_exists('hg_season_card_h')) {
    function hg_season_card_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

$seasonCardCast = $row['protagonists'] ?? null;
$seasonCardStart = hg_season_card_date($row['first_played_date'] ?? '');
$seasonCardEnd = hg_season_card_date($row['last_played_date'] ?? '');
?>
<?php if (is_array($seasonCardCast)): ?>
    <div class="hg-season-card-cast">
        <span class="hg-season-card-cast-count"><?= count($seasonCardCast) ?> <?= count($seasonCardCast) === 1 ? 'protagonista' : 'protagonistas' ?></span>
        <?php if ($seasonCardCast): ?>
            <div class="hg-season-card-avatars">
                <?php foreach ($seasonCardCast as $seasonCardCharacter): ?>
                    <img src="<?= hg_season_card_h(hg_character_avatar_url($seasonCardCharacter['image_url'] ?? '', $seasonCardCharacter['gender'] ?? '')) ?>"
                         alt="<?= hg_season_card_h($seasonCardCharacter['name'] ?? '') ?>"
                         title="<?= hg_season_card_h($seasonCardCharacter['name'] ?? '') ?>"
                         width="36" height="36" loading="lazy" decoding="async">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($seasonCardStart !== '' || $seasonCardEnd !== ''): ?>
    <div class="hg-season-card-dates">
        <?php if ($seasonCardStart !== ''): ?>
            <span title="Comienzo de la temporada">Inicio: <time datetime="<?= hg_season_card_h($row['first_played_date']) ?>"><?= $seasonCardStart ?></time></span>
        <?php endif; ?>
        <?php if ($seasonCardEnd !== ''): ?>
            <span title="<?= (int)($row['finished'] ?? 0) === 1 ? 'Fin de la temporada' : 'Último episodio' ?>"><?= (int)($row['finished'] ?? 0) === 1 ? 'Fin' : 'Último' ?>: <time datetime="<?= hg_season_card_h($row['last_played_date']) ?>"><?= $seasonCardEnd ?></time></span>
        <?php endif; ?>
    </div>
<?php endif; ?>
