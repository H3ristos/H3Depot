<?php

/**
 * Icônes de fichiers : choix de l'icône à afficher pour un fichier.
 *
 * Fonction réutilisable par toutes les pages (futur explorateur de fichiers).
 */

/**
 * Icône d'un fichier à partir de son nom ou de son chemin.
 *
 * Retourne :
 *  - ['type' => 'image', 'url' => ..., 'extension' => ...] si une icône existe pour l'extension
 *    (WebP de préférence, sinon PNG) ;
 *  - ['type' => 'icon',  'value' => <classes Font Awesome>] sinon (icône générique).
 *
 * Exemples : « document.pdf », « C:\Dossier\image.PNG », « /mnt/data/script.php ».
 */
function control_get_file_icon(string $nameOrPath): array
{
    $extension = data_get_file_extension($nameOrPath);
    $icons     = data_get_available_icons();

    if ($extension !== null && isset($icons[$extension])) {
        return [
            'type'      => 'image',
            'url'       => ICONS_URL . '/' . rawurlencode($icons[$extension]),
            'extension' => $extension,
        ];
    }

    return ['type' => 'icon', 'value' => FILE_ICON_FALLBACK];
}
