<?php

/**
 * Thème Default : le design historique de Depot (chaleureux, sobre).
 *
 * Fichier autonome : il ne contient que des couleurs.
 * Chaque clé de 'ui' devient la variable CSS --color-<clé>.
 */

return [

    // 'light' ou 'dark' : indique au navigateur le jeu de couleurs natif (barres de défilement, champs...)
    'scheme' => 'light',

    'ui' => [
        'background'     => '#f6f6f1',                 // fond général
        'header'         => '#f1ede3',                 // fond du header
        'sidebar'        => '#f1ede3',                 // fond du menu latéral
        'surface'        => '#f6f6f1',                 // surfaces secondaires (champ de recherche...)
        'surface-hover'  => 'rgba(125, 115, 92, 0.10)', // survol
        'surface-active' => 'rgba(96, 80, 58, 0.10)',   // élément sélectionné
        'text'           => '#60503a',                 // texte principal
        'text-secondary' => '#7d735c',                 // texte secondaire
        'icon'           => '#7d735c',                 // icônes normales
        'icon-active'    => '#60503a',                 // icônes sélectionnées
        'accent'         => '#60503a',                 // couleur d'accentuation
        'border'         => 'rgba(125, 115, 92, 0.18)', // séparateurs et bordures
        'progress-track' => 'rgba(125, 115, 92, 0.22)', // fond de la barre de progression
        'progress-fill'  => '#60503a',                 // progression de l'espace disque
        'danger'         => '#b3402a',                 // alerte (espace presque plein, indisponibilité)
    ],

];
