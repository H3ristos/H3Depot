<?php

/**
 * Contenu du dossier : sous-dossiers et fichiers, présentés selon le mode d'affichage choisi.
 *
 * Variables attendues : $tools (mode d'affichage), $explorer (voir control_build_explorer).
 * Images : une miniature remplace l'icône (page/template/thumbnails_script.php gère l'affichage net).
 *
 * Chaque élément est un lien (dossier : ouvre le dossier ; fichier : l'ouvre ou le télécharge selon
 * son type). Ses attributs data-* servent au menu contextuel (page/template/context_menu.php).
 */

if ($explorer['state'] === 'unavailable') {
    echo '<p class="explorer-message is-error">Ce disque est indisponible : aucun emplacement accessible.</p>';
} elseif ($explorer['state'] === 'empty') {
    echo '<p class="explorer-message">' . ($explorer['is_root'] ? 'Ce disque est vide.' : 'Ce dossier est vide.') . '</p>';
} else {
    $hasLocation = isset($explorer['entries'][0]['location']); // résultats de recherche : dossier d'origine affiché

    echo '<section class="explorer is-view-' . e($tools['view_mode']) . ($hasLocation ? ' has-location' : '') . '" aria-label="Contenu du dossier"'
        . ' data-disk="' . e($tools['disk_id']) . '" data-csrf="' . e($tools['csrf_token']) . '"'
        . ' data-share-url="' . e($tools['share_url']) . '"'
        . ' data-right-click-download="' . (EXPLORER_RIGHT_CLICK_DOWNLOAD ? '1' : '0') . '">';

    // En-tête des colonnes (visible uniquement en mode Détails)
    echo '<div class="explorer-head" aria-hidden="true">';
    echo '<span></span>';
    echo '<span class="file-item-name">Nom</span>';
    echo '<span class="file-item-date">Date de modification</span>';
    echo '<span class="file-item-type">Type</span>';
    echo '<span class="file-item-size">Taille</span>';
    echo '</div>';

    echo '<div class="explorer-list">';

    foreach ($explorer['entries'] as $entry) {
        $tag = $entry['url'] === null ? 'div' : 'a';

        $attributes = ' class="file-item ' . ($entry['is_dir'] ? 'is-folder' : 'is-file') . '"'
            . ' title="' . e(isset($entry['location']) ? rtrim($entry['location'], '/') . '/' . $entry['name'] : $entry['name']) . '"'
            . ' data-name="' . e($entry['name']) . '"'
            . ' data-path="' . e($entry['display_path']) . '"'
            . (isset($entry['disk_id']) ? ' data-disk="' . e($entry['disk_id']) . '"' : '')
            . ' data-actions="' . e(implode(' ', $entry['actions'])) . '"';

        if ($entry['url'] !== null) {
            $attributes .= ' href="' . e($entry['url']) . '" data-url="' . e($entry['url']) . '"';
        }
        if ($entry['new_tab']) {
            $attributes .= ' target="_blank" rel="noopener"';
        }
        if ($entry['download_url'] !== '') {
            $attributes .= ' data-download-url="' . e($entry['download_url']) . '"';
        }

        echo '<' . $tag . $attributes . '>';

        echo '<span class="file-item-icon">';
        $icon = $entry['icon'];

        if ($entry['thumb_url'] !== '') {
            // Image : miniature à la place de l'icône ; si elle ne charge pas, l'icône classique la remplace (script ci-dessous)
            echo '<img class="file-icon file-thumb" src="' . e($entry['thumb_url']) . '" alt="" loading="lazy" decoding="async"'
                . (!empty($entry['thumb_video']) ? ' data-video-thumb="1"' : '')
                . ($icon['type'] === 'image'
                    ? ' data-fallback-src="' . e($icon['url']) . '"'
                    : ' data-fallback-class="' . e($icon['value']) . '"')
                . '>';
        } else {
            require TEMPLATE_PATH . '/file_icon.php';
        }

        echo '</span>';

        echo '<span class="file-item-name">' . e($entry['display_name'])
            . (isset($entry['location']) ? '<span class="file-item-location">' . e($entry['location']) . '</span>' : '')
            . '</span>';
        echo '<span class="file-item-date">' . e($entry['date_label']) . '</span>';
        echo '<span class="file-item-type">' . e($entry['type_label']) . '</span>';
        echo '<span class="file-item-size">' . e($entry['size_label']) . '</span>';

        echo '</' . $tag . '>';
    }

    echo '</div>';

    if ($explorer['truncated']) {
        echo '<p class="explorer-message">Affichage limité aux ' . e(EXPLORER_MAX_ENTRIES) . ' premiers éléments.</p>';
    }

    echo '</section>';

    // Scripts de la liste (la page de recherche les charge elle-même, une seule fois)
    if (empty($skip_assets)) {
                require TEMPLATE_PATH . '/context_menu.php';
    }
}
