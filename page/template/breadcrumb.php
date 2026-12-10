<?php

/**
 * Fil d'Ariane du disque : bouton « dossier parent » puis chemin cliquable.
 *
 * Variable attendue : $breadcrumb (voir control_build_breadcrumb).
 */

echo '<nav class="breadcrumb" aria-label="Fil d\'Ariane">';

// Dossier parent
if ($breadcrumb['parent_url'] === null) {
    echo '<span class="breadcrumb-up is-disabled" aria-hidden="true"><i class="fa-solid fa-arrow-up"></i></span>';
} else {
    echo '<a class="breadcrumb-up" href="' . e($breadcrumb['parent_url']) . '" title="Dossier parent" aria-label="Dossier parent">';
    echo '<i class="fa-solid fa-arrow-up"></i>';
    echo '</a>';
}

// Chemin
echo '<ol class="breadcrumb-list">';

foreach ($breadcrumb['items'] as $index => $item) {
    echo '<li class="breadcrumb-item">';

    if ($index > 0) {
        echo '<i class="breadcrumb-separator fa-solid fa-chevron-right" aria-hidden="true"></i>';
    }

    if ($item['url'] === null) {
        echo '<span class="breadcrumb-current" aria-current="page" title="' . e($item['label']) . '">' . e($item['label']) . '</span>';
    } else {
        echo '<a class="breadcrumb-link" href="' . e($item['url']) . '" title="' . e($item['label']) . '">' . e($item['label']) . '</a>';
    }

    echo '</li>';
}

echo '</ol>';
echo '</nav>';
