<?php

@ini_set('memory_limit', '512M');
/**
 * Configuration générale de l'application.
 * Ce fichier ne contient que des paramètres (aucune logique métier).
 */

// Mode : 'development' (erreurs affichées) ou 'production' (erreurs journalisées uniquement)
define('APP_ENV', 'development');

// Identité de l'application
define('APP_TITLE', 'H3ristos Depot 😎');

/**
 * Logo de l'application (affiché dans le header).
 *  - type 'base64' : image encodée en Base64 dans config/logo.php (APP_LOGO_IMAGE) — recommandé
 *  - type 'image'  : value = URL d'une image (https://... ou data:image/...)
 *  - type 'icon'   : value = classes Font Awesome (ex : 'fa-solid fa-box-archive')
 *
 * 'fallback' : icône Font Awesome affichée si l'image est absente ou invalide (type 'base64' ou 'image').
 */
define('APP_LOGO', [
    'type'     => 'base64',
    'value' => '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',
    'fallback' => 'fa-solid fa-box-archive',
]);

// Fuseau horaire (dates affichées et enregistrées)
define('APP_TIMEZONE', 'Europe/Paris');

// Encodage et langue
define('APP_CHARSET', 'UTF-8');
define('APP_LANG', 'fr');

// Chargement centralisé de Font Awesome (6.5.2, hébergé dans www/assets/fontawesome/ : fonctionne sans internet).
// Une adresse https:// (CDN) est possible, mais il faut alors l'autoriser dans CSP_EXTRA (config/security.php).
define('FONT_AWESOME_URL', 'assets/fontawesome/css/all.min.css');

// Feuille de style principale (relative à www/)
define('APP_STYLESHEET', 'css/style.css');

// Chemins
define('ROOT_PATH', dirname(__DIR__));
define('PAGE_PATH', ROOT_PATH . '/page');
define('TEMPLATE_PATH', PAGE_PATH . '/template');

// Valeur de page par défaut pour le routage
define('DEFAULT_PAGE', 'home');
