<?php
// Configuration générale de Nmusic

date_default_timezone_set('Europe/Paris');

define('APP_NAME', 'Nmusic');
define('ROOT_PATH', dirname(__DIR__));
define('PAGE_PATH', ROOT_PATH . '/page');
define('TEMPLATE_PATH', PAGE_PATH . '/template');
define('DEFAULT_PAGE', 'home');
define('USERS_PATH', ROOT_PATH . '/data/users.json');

// Pages d'authentification (hors menu)
define('AUTH_PAGES', array('login', 'register', 'logout'));

// Menu : clé de la page => (libellé, icône)
define('MENU', array(
    'home'      => array('Accueil', 'home'),
    'discover'  => array('Découvrir', 'compass'),
    'library'   => array('Bibliothèque', 'library'),
    'playlists' => array('Playlists', 'list'),
    'search'    => array('Recherche', 'search')
));
