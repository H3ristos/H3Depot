<?php
// Gestion de la navigation

function current_page()
{
    $page = isset($_GET['page']) ? $_GET['page'] : DEFAULT_PAGE;
    if (!isset(MENU[$page]) && !in_array($page, AUTH_PAGES)) {
        return DEFAULT_PAGE;
    }
    return $page;
}

// Requête partielle : seul le contenu de la page est renvoyé (navigation sans rechargement)
function is_partial_request()
{
    return isset($_GET['partial']);
}
