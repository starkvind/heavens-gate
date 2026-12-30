<?php
require_once __DIR__ . '/../spoilers/queries.php';

if (!function_exists('hg_soundtracks_fetch_for_object')) {
    function hg_soundtracks_fetch_for_object(mysqli $link, string $objectType, int $objectId): ?array
    {
        if ($objectId <= 0 || !in_array($objectType, ['personaje', 'temporada', 'episodio'], true)) {
            return [];
        }

        $stmt = mysqli_prepare(
            $link,
            "SELECT bs.context_title, bs.title AS titulo_real, bs.artist, bs.youtube_url AS enlace
             FROM public_bridge_soundtrack_links br
             JOIN public_dim_soundtracks bs ON bs.id = br.soundtrack_id
             WHERE br.object_type = ? AND br.object_id = ?
             ORDER BY bs.added_at DESC"
        );
        if (!$stmt) {
            return null;
        }

        mysqli_stmt_bind_param($stmt, 'si', $objectType, $objectId);
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return null;
        }

        $result = mysqli_stmt_get_result($stmt);
        if (!$result) {
            mysqli_stmt_close($stmt);
            return null;
        }

        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return hg_spoilers_public_projection($link, $rows);
    }
}

if (!function_exists('hg_soundtracks_fetch_catalog')) {
    function hg_soundtracks_fetch_catalog(mysqli $link, bool $stableSecondaryOrder = false): ?array
    {
        $order = $stableSecondaryOrder
            ? 'context_title ASC, title ASC, id ASC'
            : 'context_title ASC';
        $result = mysqli_query(
            $link,
            "SELECT id, context_title, artist, youtube_url, title, added_at
             FROM public_dim_soundtracks
             ORDER BY {$order}"
        );
        if (!$result) {
            return null;
        }

        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_free_result($result);
        return hg_spoilers_public_projection($link, $rows);
    }
}
