<?php

/**
 * Chargement de l'application : fichiers de configuration, fonctions de données et (pour le site) contrôleurs.
 *
 * Point d'entrée unique, utilisé par www/index.php et par les scripts de bin/ : ajouter un fichier à l'application
 * = l'ajouter dans la liste correspondante ci-dessous (l'ordre est celui du chargement).
 *
 *   require_once __DIR__ . '/../bootstrap.php';
 *   depot_bootstrap('web');   // site : configuration + données + contrôleurs
 *   depot_bootstrap('cli');   // scripts en ligne de commande (workers, diagnostics) : configuration + données
 */

// Configuration (config/<nom>.php) : « app » d'abord, il définit ROOT_PATH utilisé par les autres.
const DEPOT_CONFIG_FILES = [
    'app', 'storage', 'disks', 'themes', 'preferences', 'icons', 'downloads', 'quick_access',
    'tabs', 'logo', 'share', 'explorer', 'cache', 'thumbnails', 'security', 'structures',
];

// Fonctions de données (data/<nom>.php) : aucun HTML.
const DEPOT_DATA_FILES = [
    'paths', 'volumes', 'cache', 'scan', 'search_index', 'disks', 'themes', 'preferences', 'icons', 'logo',
    'share', 'downloads', 'folders', 'quick_access', 'tabs', 'attributes', 'entries', 'thumbnails', 'refresh',
    'security', 'structures',
];

// Contrôleurs (control/<nom>.php) : uniquement pour le site.
const DEPOT_CONTROL_FILES = [
    'view', 'theme', 'structure', 'preferences', 'layout', 'icons', 'downloads', 'blocks', 'tab', 'folder', 'explorer',
    'files', 'share', 'thumbnails', 'disk', 'search', 'error',
];

/**
 * Charge l'application.
 *
 * @param string $mode 'web' (site) ou 'cli' (scripts de bin/)
 */
function depot_bootstrap(string $mode = 'web'): void
{
    $load = static function (string $directory, array $names): void {
        foreach ($names as $name) {
            require_once __DIR__ . '/' . $directory . '/' . $name . '.php';
        }
    };

    $load('config', DEPOT_CONFIG_FILES);

    // Fuseau horaire : dates et heures de l'historique des téléchargements
    date_default_timezone_set(APP_TIMEZONE);

    // Erreurs : affichées en développement (et toujours en ligne de commande), journalisées en production
    error_reporting(E_ALL);
    ini_set('display_errors', $mode === 'cli' || APP_ENV === 'development' ? '1' : '0');
    ini_set('log_errors', '1');

    $load('data', DEPOT_DATA_FILES);

    if ($mode === 'web') {
        $load('control', DEPOT_CONTROL_FILES);
    }
}
