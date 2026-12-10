<?php

/**
 * Structure Angulaire : angles droits, bordures épaisses, ombres franches, filets.
 *
 * Fichier autonome : il ne contient que des réglages de structure (aucune couleur).
 * Tous les réglages doivent être présents ; voir config/doc.md pour le rôle de chacun.
 */

return [

    'tokens' => [
        'radius'              => '0px', // Coins des boutons, lignes et champs
        'radius-card'         => '0px', // Coins des cartes (tuiles, blocs, fenêtre des paramètres)
        'radius-popup'        => '0px', // Coins des menus déroulants et du clic droit
        'radius-pill'         => '0px', // Coins de la barre de recherche et des barres de progression
        'radius-round'        => '0px', // Coins des boutons ronds (burger, paramètres, retour)
        'border-width'        => '2px', // Épaisseur des bordures et séparateurs
        'active-bar'          => '4px', // Trait de l'élément actif du menu (0 = aucun)
        'header-height'       => '60px', // Hauteur du header
        'sidebar-width'       => '260px', // Largeur du menu latéral ou du rail (ordinateur)
        'search-width'        => '520px', // Largeur maximale de la barre de recherche
        'content-padding'     => '24px', // Marge intérieure du contenu (ordinateur)
        'content-max-width'   => '100%', // Largeur maximale de la colonne de contenu (100% = toute la page)
        'tile-min-width'      => '260px', // Largeur minimale d'une tuile
        'tile-icon-size'      => '52px', // Taille de l'icône des tuiles de l'Accueil
        'density'             => 1, // Multiplicateur des espacements (1 = normal, 0.5 à 1.6)
        'font'                => 'system', // Police : system, humanist, serif ou mono
        'font-size'           => '15px', // Taille du texte de base
        'label-transform'     => 'uppercase', // Petits titres : uppercase ou none
        'label-spacing'       => '0.1em', // Espacement des lettres des petits titres
        'motion'              => '0s', // Durée des transitions (0s = aucune animation)
        'card-fill'           => 'transparent', // Fond des cartes : sidebar, surface, background ou transparent
        'shadow-card'         => 'hard', // Ombre des cartes : none, border, soft, medium, strong ou hard
        'shadow-popup'        => 'hard', // Ombre des menus : none, border, soft, medium, strong ou hard
        'nav'                 => 'sidebar', // Navigation : sidebar, rail, top, dock ou floating
        'sidebar-side'        => 'left', // Côté du menu : left ou right
        'header-style'        => 'bar', // En-tête : bar (avec fond et bordure) ou flat
        'tile-layout'         => 'row', // Tuiles de l'Accueil : row (icône à gauche) ou stack (icône au-dessus)
        'row-style'           => 'bordered', // Lignes de l'explorateur : plain, striped (zébré) ou bordered (filets)
    ],

];
