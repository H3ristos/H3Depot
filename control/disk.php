<?php

/**
 * Affiche la page d'un disque virtuel : barre d'outils, fil d'Ariane et contenu du dossier.
 *
 * @param string $path Chemin du dossier dans le disque (« Documents/Images ») ; vide = racine
 */
function control_disk(string $diskId, string $path = ''): void
{
    $disk     = data_get_disk_by_id($diskId);
    $segments = data_parse_relative_path($path);

    if ($disk === null || $segments === null) {
        control_404();
        return;
    }

    $preferences = control_get_explorer_preferences();
    $explorer    = control_build_explorer($disk, $preferences, $segments);

    if ($explorer['state'] === 'not_found') {
        control_404();
        return;
    }

    $title      = $segments === [] ? $disk['name'] : $segments[count($segments) - 1];
    $layout     = control_build_layout($disk['id']);
    $tools      = control_build_tools($disk['id'], implode('/', $segments), $preferences, $layout['settings']['csrf_token']);
    $breadcrumb = control_build_breadcrumb($disk, $segments);

    require PAGE_PATH . '/disk.php';
}
