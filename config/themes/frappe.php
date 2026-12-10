<?php

/**
 * Thème Catppuccin Frappé (sombre bleuté, texte clair).
 * Palette officielle Catppuccin v1.8.0 : valeurs reprises sans modification.
 *
 * Fichier autonome : il ne contient que des couleurs.
 *  - 'palette' : les 26 couleurs de la palette
 *  - 'ui'      : correspondance entre la palette et les variables de l'interface
 *                (chaque clé devient la variable CSS --color-<clé>)
 */

$palette = [
    'rosewater' => '#f2d5cf',
    'flamingo' => '#eebebe',
    'pink'     => '#f4b8e4',
    'mauve'    => '#ca9ee6',
    'red'      => '#e78284',
    'maroon'   => '#ea999c',
    'peach'    => '#ef9f76',
    'yellow'   => '#e5c890',
    'green'    => '#a6d189',
    'teal'     => '#81c8be',
    'sky'      => '#99d1db',
    'sapphire' => '#85c1dc',
    'blue'     => '#8caaee',
    'lavender' => '#babbf1',
    'text'     => '#c6d0f5',
    'subtext1' => '#b5bfe2',
    'subtext0' => '#a5adce',
    'overlay2' => '#949cbb',
    'overlay1' => '#838ba7',
    'overlay0' => '#737994',
    'surface2' => '#626880',
    'surface1' => '#51576d',
    'surface0' => '#414559',
    'base'     => '#303446',
    'mantle'   => '#292c3c',
    'crust'    => '#232634',
];

return [

    // 'light' ou 'dark' : indique au navigateur le jeu de couleurs natif (barres de défilement, champs...)
    'scheme' => 'dark',

    'palette' => $palette,

    'ui' => [
        'background'     => $palette['base'],       // fond général
        'header'         => $palette['mantle'],     // fond du header
        'sidebar'        => $palette['mantle'],     // fond du menu latéral
        'surface'        => $palette['base'],       // surfaces secondaires (champ de recherche...)
        'surface-hover'  => $palette['surface0'],   // survol
        'surface-active' => $palette['surface1'],   // élément sélectionné
        'text'           => $palette['text'],       // texte principal
        'text-secondary' => $palette['subtext0'],   // texte secondaire
        'icon'           => $palette['overlay2'],   // icônes normales
        'icon-active'    => $palette['mauve'],      // icônes sélectionnées
        'accent'         => $palette['mauve'],      // couleur d'accentuation
        'border'         => $palette['surface1'],   // séparateurs et bordures
        'progress-track' => $palette['surface1'],   // fond de la barre de progression
        'progress-fill'  => $palette['mauve'],      // progression de l'espace disque
        'danger'         => $palette['red'],        // alerte (espace presque plein, indisponibilité)
    ],

];
