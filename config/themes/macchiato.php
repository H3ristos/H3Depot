<?php

/**
 * Thème Catppuccin Macchiato (sombre, texte clair).
 * Palette officielle Catppuccin v1.8.0 : valeurs reprises sans modification.
 *
 * Fichier autonome : il ne contient que des couleurs.
 *  - 'palette' : les 26 couleurs de la palette
 *  - 'ui'      : correspondance entre la palette et les variables de l'interface
 *                (chaque clé devient la variable CSS --color-<clé>)
 */

$palette = [
    'rosewater' => '#f4dbd6',
    'flamingo' => '#f0c6c6',
    'pink'     => '#f5bde6',
    'mauve'    => '#c6a0f6',
    'red'      => '#ed8796',
    'maroon'   => '#ee99a0',
    'peach'    => '#f5a97f',
    'yellow'   => '#eed49f',
    'green'    => '#a6da95',
    'teal'     => '#8bd5ca',
    'sky'      => '#91d7e3',
    'sapphire' => '#7dc4e4',
    'blue'     => '#8aadf4',
    'lavender' => '#b7bdf8',
    'text'     => '#cad3f5',
    'subtext1' => '#b8c0e0',
    'subtext0' => '#a5adcb',
    'overlay2' => '#939ab7',
    'overlay1' => '#8087a2',
    'overlay0' => '#6e738d',
    'surface2' => '#5b6078',
    'surface1' => '#494d64',
    'surface0' => '#363a4f',
    'base'     => '#24273a',
    'mantle'   => '#1e2030',
    'crust'    => '#181926',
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
