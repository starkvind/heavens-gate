<?php
require_once __DIR__ . '/queries.php';
require_once __DIR__ . '/publication.php';

/** Additional published prose for a public entity; never serializes drafts. */
function hg_spoilers_public_html(mysqli $link, string $kind, int $id): string
{
    if (!hg_spoilers_entity_is_public($link, $kind, $id)) return '';
    $layers = hg_spoilers_public_layers($link, $kind, $id);
    if (!$layers) return '';
    if (function_exists('hg_page_register_stylesheet')) {
        hg_page_register_stylesheet('/assets/css/hg-spoilers.css');
    }
    $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<div class="hg-revelations">';
    foreach ($layers as $layer) {
        $html .= '<div class="hg-revelation">';
        if (trim((string)$layer['content_text']) !== '') {
            $html .= '<p>' . nl2br($escape($layer['content_text'])) . '</p>';
        }
        foreach ($layer['text_fields'] as $field) {
            $html .= '<p>' . nl2br($escape($field['content_text'])) . '</p>';
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}
