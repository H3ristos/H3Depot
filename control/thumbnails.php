<?php

/**
 * Action « thumb » : envoie la miniature d'une image ou d'une vidéo (image prise au hasard dans le film).
 *
 * ?page=thumb&id=<disque>&path=<chemin de l'image>&size=<64|128|256>&v=<date de l'image>
 *
 * Le fichier est cherché dans les emplacements du disque (control_find_requested_file) : aucun chemin
 * du visiteur n'est utilisé tel quel. Seules les extensions de THUMBNAIL_TYPES et les tailles de
 * THUMBNAIL_SIZES sont acceptées. « v » ne sert qu'à changer l'adresse quand l'image est modifiée :
 * la miniature peut alors être gardée un an par le navigateur.
 *
 * Réponses sans page HTML : cette action est appelée pour chaque image d'un dossier.
 */
function control_serve_thumbnail(string $diskId, string $path): void
{
    $file      = control_find_requested_file($diskId, $path);
    $extension = $file === null ? null : data_get_file_extension($file);
    $size      = filter_var($_GET['size'] ?? null, FILTER_VALIDATE_INT);

    $isVideo = data_is_video_extension($extension);

    if ($file === null || (!$isVideo && !in_array($extension, THUMBNAIL_TYPES, true)) || !in_array($size, THUMBNAIL_SIZES, true)) {
        http_response_code(404);
        return;
    }

    @set_time_limit(60);
    $thumbnail = $isVideo ? data_get_video_thumbnail($file, $size) : data_get_thumbnail($file, $size);

    // Vidéo en cours de préparation (arrière-plan) : la page réessaie dans quelques secondes
    if ($thumbnail !== null && $thumbnail['type'] === 'pending') {
        http_response_code(202);
        header('Retry-After: 3');
        header('Cache-Control: no-store');
        return;
    }

    if ($thumbnail === null) {
        http_response_code(404); // le navigateur garde l'icône classique
        return;
    }

    $cache = 'private, max-age=31536000, immutable';

    // Image plus petite que la miniature (ou GD absent) : envoyée telle quelle
    if ($thumbnail['type'] === 'original') {
        control_stream_inline($file, EXPLORER_PREVIEW_TYPES[$extension][1], $cache);
        return;
    }

    $etag = '"' . $thumbnail['key'] . '"';
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        header('ETag: ' . $etag);
        header('Cache-Control: ' . $cache);
        return;
    }

    $length = @filesize($thumbnail['file']);
    if ($length === false) {
        http_response_code(404);
        return;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $thumbnail['mime']);
    header('Content-Length: ' . $length);
    header('Cache-Control: ' . $cache);
    header('ETag: ' . $etag);
    header('X-Content-Type-Options: nosniff');

    readfile($thumbnail['file']);
}
