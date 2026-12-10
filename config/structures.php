<?php

/**
 * Structures de l'application : formes, espacements, typographie, mouvement et disposition.
 *
 * Une structure ne contient AUCUNE couleur : les couleurs viennent du thème (config/themes.php). Les deux se
 * choisissent séparément dans la popup des paramètres, et se combinent librement (couleur × structure).
 *
 * Pour changer la structure de toute l'application : modifier DEFAULT_STRUCTURE.
 * Si la structure est invalide ou son fichier absent, Depot revient automatiquement à « classic ».
 *
 * Pour ajouter une structure :
 *  1. copier config/structures/classic.php sous un nouveau nom (tous les réglages doivent être présents) ;
 *  2. la déclarer dans AVAILABLE_STRUCTURES ci-dessous.
 * Aucune modification CSS ou de template n'est nécessaire.
 */

// Structure active par défaut (clé de AVAILABLE_STRUCTURES)
define('DEFAULT_STRUCTURE', 'classic');
// (Chaque visiteur peut choisir sa structure dans la popup des paramètres : son choix est enregistré
//  par adresse IP dans data/preferences/. DEFAULT_STRUCTURE s'applique tant qu'il n'a rien choisi.)

// Dossier des fichiers de structure
define('STRUCTURES_PATH', __DIR__ . '/structures');

// Structures disponibles : identifiant => nom affiché, description courte et fichier (dans STRUCTURES_PATH)
define('AVAILABLE_STRUCTURES', [
    'classic'    => ['label' => 'Classique'           , 'description' => 'Le design historique de Depot.', 'file' => 'classic.php'],
    'compact'    => ['label' => 'Compact'             , 'description' => 'Plus d\'éléments à l\'écran, marges serrées.', 'file' => 'compact.php'],
    'airy'       => ['label' => 'Aéré'                , 'description' => 'Grands espaces, coins arrondis, ombres douces.', 'file' => 'airy.php'],
    'soft'       => ['label' => 'Doux'                , 'description' => 'Sans bordures, tuiles empilées, très arrondi.', 'file' => 'soft.php'],
    'angular'    => ['label' => 'Angulaire'           , 'description' => 'Angles droits, bordures épaisses, ombres franches.', 'file' => 'angular.php'],
    'console'    => ['label' => 'Console'             , 'description' => 'Police à chasse fixe, dense, lignes zébrées.', 'file' => 'console.php'],
    'right'      => ['label' => 'Menu à droite'       , 'description' => 'Comme Classique, avec le menu du côté droit.', 'file' => 'right.php'],
    'rail'       => ['label' => 'Rail d\'icônes'      , 'description' => 'Menu réduit à une colonne d\'icônes.', 'file' => 'rail.php'],
    'topbar'     => ['label' => 'Barre du haut'       , 'description' => 'Navigation horizontale, contenu centré.', 'file' => 'topbar.php'],
    'dock'       => ['label' => 'Dock flottant'       , 'description' => 'Barre d\'icônes flottante en bas de page.', 'file' => 'dock.php'],
    'panels'     => ['label' => 'Panneaux flottants'  , 'description' => 'Menu et contenu en deux cartes séparées.', 'file' => 'panels.php'],
    'editorial'  => ['label' => 'Éditorial'           , 'description' => 'Police à empattements, colonne de lecture centrée.', 'file' => 'editorial.php'],
]);
