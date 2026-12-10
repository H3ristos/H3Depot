<?php

/**
 * Thèmes de l'application.
 *
 * Pour changer le thème de toute l'application : modifier DEFAULT_THEME.
 * Si le thème est invalide ou son fichier absent, Depot revient automatiquement au thème « default ».
 *
 * Pour ajouter un thème :
 *  1. créer config/themes/mon_theme.php (copier un thème existant) ;
 *  2. le déclarer dans AVAILABLE_THEMES ci-dessous.
 * Aucune modification CSS ou de template n'est nécessaire.
 */

// Thème actif par défaut (clé de AVAILABLE_THEMES)
define('DEFAULT_THEME', 'default');
// (Chaque visiteur peut choisir son thème dans la popup des paramètres : son choix est enregistré
//  par adresse IP dans data/preferences/. DEFAULT_THEME s'applique tant qu'il n'a rien choisi.)

// Dossier des fichiers de thème
define('THEMES_PATH', __DIR__ . '/themes');

// Thèmes disponibles : identifiant => nom affiché et fichier (dans THEMES_PATH)
define('AVAILABLE_THEMES', [
    'default'   => ['label' => 'Default',   'file' => 'default.php'],
    'latte'     => ['label' => 'Catppuccin Latte',     'file' => 'latte.php'],
    'frappe'    => ['label' => 'Catppuccin Frappé',    'file' => 'frappe.php'],
    'macchiato' => ['label' => 'Catppuccin Macchiato', 'file' => 'macchiato.php'],
    'mocha'     => ['label' => 'Catppuccin Mocha',     'file' => 'mocha.php'],
    'johann'    => ['label' => 'Johann',     'file' => 'johann.php'],
]);
