<?php

/**
 * Thème Catppuccin Latte (clair : fond clair, texte foncé, accents doux).
 * Palette officielle Catppuccin v1.8.0 : valeurs reprises sans modification.
 *
 * Fichier autonome : il ne contient que des couleurs.
 *  - 'palette' : les 26 couleurs de la palette
 *  - 'ui'      : correspondance entre la palette et les variables de l'interface
 *                (chaque clé devient la variable CSS --color-<clé>)
 */

$palette = [
    'rosewater' => '#dc8a78',
    'flamingo' => '#dd7878',
    'pink'     => '#ea76cb',
    'mauve'    => '#8839ef',
    'red'      => '#d20f39',
    'maroon'   => '#e64553',
    'peach'    => '#fe640b',
    'yellow'   => '#df8e1d',
    'green'    => '#40a02b',
    'teal'     => '#179299',
    'sky'      => '#04a5e5',
    'sapphire' => '#209fb5',
    'blue'     => '#1e66f5',
    'lavender' => '#7287fd',
    'text'     => '#4c4f69',
    'subtext1' => '#5c5f77',
    'subtext0' => '#6c6f85',
    'overlay2' => '#7c7f93',
    'overlay1' => '#8c8fa1',
    'overlay0' => '#9ca0b0',
    'surface2' => '#acb0be',
    'surface1' => '#bcc0cc',
    'surface0' => '#ccd0da',
    'base'     => '#eff1f5',
    'mantle'   => '#e6e9ef',
    'crust'    => '#dce0e8',
];

return [

    // 'light' ou 'dark' : indique au navigateur le jeu de couleurs natif (barres de défilement, champs...)
    'scheme' => 'light',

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
