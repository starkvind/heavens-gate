<?php
/**
 * Read-only, editorially approved SMF posts for the Content API.
 *
 * The forum reader supports two trusted table locations. Detect the live one
 * before preparing SQL: under strict MySQLi, preparing a nonexistent table
 * throws rather than returning false, so a prepare-then-fallback never works.
 */
function hg_content_api_forum_table(mysqli $link): ?string
{
    require_once __DIR__ . '/../../helpers/schema_introspection.php';
    if (hg_table_exists($link, 'smf_messages')) return 'smf_messages';
    // The site's existing forum-activity adapter uses this same two-location
    // fallback. If the SMF schema is unavailable, prepare() is caught by
    // the caller and the request fails closed as forum_unavailable.
    return 'smf.smf_messages';
}

/** The table identifier is selected internally from two fixed names, never from request input. */
function hg_content_api_forum_messages_sql(string $table, bool $search): string
{
    if (!in_array($table, ['smf_messages', 'smf.smf_messages'], true)) {
        throw new InvalidArgumentException('Unexpected SMF table');
    }
    return 'SELECT sm.id_msg AS id, sm.id_topic AS topic_id, sm.subject, sm.poster_name, sm.poster_time, sm.body, sm.id_member'
        . ' FROM ' . $table . ' sm'
        . ' INNER JOIN public_fact_tools_topic_viewer ftv ON ftv.topic_id = sm.id_topic AND ftv.is_active = 1'
        . ' WHERE sm.id_topic = ? AND sm.approved = 1'
        . ($search ? ' AND (sm.body LIKE ? OR sm.subject LIKE ?)' : '')
        . ' ORDER BY sm.poster_time ASC, sm.id_msg ASC' . ($search ? '' : ' LIMIT ? OFFSET ?');
}

function hg_content_api_forum_fetch(mysqli $link, int $topicId, int $limit, int $offset, string $q): ?array
{
    $table = hg_content_api_forum_table($link);
    if ($table === null) return null;
    $stmt = $link->prepare(hg_content_api_forum_messages_sql($table, $q !== ''));
    if (!$stmt) return null;
    if ($q !== '') {
        $term = '%' . $q . '%';
        $stmt->bind_param('iss', $topicId, $term, $term);
    } else {
        $stmt->bind_param('iii', $topicId, $limit, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    if (!$result) { $stmt->close(); return null; }
    require_once __DIR__ . '/../spoilers/queries.php';
    $items = $q !== '' ? hg_spoilers_search_rows($link,$result,[$q],$limit,$offset,['body','subject']) : hg_spoilers_public_projection($link,$result->fetch_all(MYSQLI_ASSOC));
    $result->free();
    $stmt->close();
    return $items;
}
