<?php

/**
 * Ancienne adresse d'un accès rapide (?page=folder&id=...) : redirige vers le dossier dans l'explorateur
 * du disque (?page=disk&id=...&path=...), pour que les liens déjà enregistrés continuent de fonctionner.
 */
function control_folder(string $folderId): void
{
    $entry = data_get_quick_access_by_id($folderId);

    if ($entry === null) {
        control_404();
        return;
    }

    header('Location: ' . control_disk_url($entry['disk'], $entry['path']), true, 302);
}
