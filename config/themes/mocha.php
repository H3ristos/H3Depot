<?php

/**
 * Thème Catppuccin Mocha (très sombre, texte clair).
 * Palette officielle Catppuccin v1.8.0 : valeurs reprises sans modification.
 *
 * Fichier autonome : il ne contient que des couleurs.
 *  - 'palette' : les 26 couleurs de la palette
 *  - 'ui'      : correspondance entre la palette et les variables de l'interface
 *                (chaque clé devient la variable CSS --color-<clé>)
 */

$palette = [
    'rosewater' => '#f5e0dc',
    'flamingo' => '#f2cdcd',
    'pink'     => '#f5c2e7',
    'mauve'    => '#cba6f7',
    'red'      => '#f38ba8',
    'maroon'   => '#eba0ac',
    'peach'    => '#fab387',
    'yellow'   => '#f9e2af',
    'green'    => '#a6e3a1',
    'teal'     => '#94e2d5',
    'sky'      => '#89dceb',
    'sapphire' => '#74c7ec',
    'blue'     => '#89b4fa',
    'lavender' => '#b4befe',
    'text'     => '#cdd6f4',
    'subtext1' => '#bac2de',
    'subtext0' => '#a6adc8',
    'overlay2' => '#9399b2',
    'overlay1' => '#7f849c',
    'overlay0' => '#6c7086',
    'surface2' => '#585b70',
    'surface1' => '#45475a',
    'surface0' => '#313244',
    'base'     => '#1e1e2e',
    'mantle'   => '#181825',
    'crust'    => '#11111b',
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
