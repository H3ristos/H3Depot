<?php

// Chargement de la configuration, des fonctions de données et des contrôleurs (voir bootstrap.php)
require_once __DIR__ . '/../bootstrap.php';
depot_bootstrap('web');

// En-têtes de sécurité (dont la politique de contenu CSP, voir config/security.php)
data_send_security_headers();

// Paramètres de navigation (validés)
$page = $_GET['page'] ?? DEFAULT_PAGE;
if (!is_string($page) || !preg_match('/^[a-z_]{1,32}$/', $page)) {
    $page = '';
}

$path = $_GET['path'] ?? '';
if (!is_string($path)) {
    $path = '';
}

$itemId = $_GET['id'] ?? '';
if (!is_string($itemId) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $itemId)) {
    $itemId = '';
}

// Cache : si l'actualisation est due (cache absent ou périmé), elle est lancée en arrière-plan
// dans un processus séparé. Cet appel ne bloque jamais la page.
if (in_array($page, ['home', 'tab', 'disk', 'recent'], true)) {
    data_refresh_maybe_start();
}

// Recherche : si l'index n'existe pas encore, sa construction est demandée sans attendre l'échéance
if ($page === 'search' && !data_index_is_ready()) {
    data_refresh_maybe_start(true);
}

// Routage principal
switch ($page) {

    case 'home':
        control_home();
        break;

    case 'disk':
        control_disk($itemId, $path);
        break;

    case 'file':
        control_open_file($itemId, $path);
        break;

    case 'download':
        control_download_file($itemId, $path);
        break;

    case 's':
        control_share_download($itemId);
        break;

    case 'share_link':
        control_create_share_link_action();
        break;

    case 'thumb':
        control_serve_thumbnail($itemId, $path);
        break;

    case 'folder':
        control_folder($itemId);
        break;

    case 'recent':
        control_tab('recent');
        break;

    case 'tab':
        control_tab($itemId);
        break;

    case 'search':
        control_search();
        break;

    case 'save_theme':
        control_save_theme_action();
        break;

    case 'save_structure':
        control_save_structure_action();
        break;

    case 'save_view':
        control_save_view_action();
        break;

    default:
        control_404();
        break;
}
