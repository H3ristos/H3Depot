<?php

/**
 * Structure Dock flottant : barre d'icônes flottante en bas de page, contenu centré, très arrondi.
 *
 * Fichier autonome : il ne contient que des réglages de structure (aucune couleur).
 * Tous les réglages doivent être présents ; voir config/doc.md pour le rôle de chacun.
 */

return [

    'tokens' => [
        'radius'              => '12px', // Coins des boutons, lignes et champs
        'radius-card'         => '22px', // Coins des cartes (tuiles, blocs, fenêtre des paramètres)
        'radius-popup'        => '18px', // Coins des menus déroulants et du clic droit
        'radius-pill'         => '999px', // Coins de la barre de recherche et des barres de progression
        'radius-round'        => '50%', // Coins des boutons ronds (burger, paramètres, retour)
        'border-width'        => '1px', // Épaisseur des bordures et séparateurs
        'active-bar'          => '4px', // Trait de l'élément actif du menu (0 = aucun)
        'header-height'       => '64px', // Hauteur du header
        'sidebar-width'       => '270px', // Largeur du menu latéral ou du rail (ordinateur)
        'search-width'        => '520px', // Largeur maximale de la barre de recherche
        'content-padding'     => '28px', // Marge intérieure du contenu (ordinateur)
        'content-max-width'   => '1100px', // Largeur maximale de la colonne de contenu (100% = toute la page)
        'tile-min-width'      => '230px', // Largeur minimale d'une tuile
        'tile-icon-size'      => '64px', // Taille de l'icône des tuiles de l'Accueil
        'density'             => 1.1, // Multiplicateur des espacements (1 = normal, 0.5 à 1.6)
        'font'                => 'humanist', // Police : system, humanist, serif ou mono
        'font-size'           => '15px', // Taille du texte de base
        'label-transform'     => 'none', // Petits titres : uppercase ou none
        'label-spacing'       => '0em', // Espacement des lettres des petits titres
        'motion'              => '0.2s', // Durée des transitions (0s = aucune animation)
        'card-fill'           => 'sidebar', // Fond des cartes : sidebar, surface, background ou transparent
        'shadow-card'         => 'soft', // Ombre des cartes : none, border, soft, medium, strong ou hard
        'shadow-popup'        => 'strong', // Ombre des menus : none, border, soft, medium, strong ou hard
        'nav'                 => 'dock', // Navigation : sidebar, rail, top, dock ou floating
        'sidebar-side'        => 'left', // Côté du menu : left ou right
        'header-style'        => 'flat', // En-tête : bar (avec fond et bordure) ou flat
        'tile-layout'         => 'stack', // Tuiles de l'Accueil : row (icône à gauche) ou stack (icône au-dessus)
        'row-style'           => 'plain', // Lignes de l'explorateur : plain, striped (zébré) ou bordered (filets)
    ],

];
