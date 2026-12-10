<?php

/**
 * Page d'un onglet : titre et blocs définis dans config/tabs.php.
 */

/**
 * Affiche un onglet par son identifiant ; 404 s'il n'existe pas.
 * Un onglet désactivé (retiré du menu) reste accessible par son adresse.
 */
function control_tab(string $tabId): void
{
    $tab = data_get_tab_by_id($tabId);

    if ($tab === null) {
        control_404();
        return;
    }

    $title  = $tab['title'];
    $layout = control_build_layout('tab:' . $tab['id']);
    $blocks = control_build_tab_blocks($tab, $layout);

    require PAGE_PATH . '/tab.php';
}

/**
 * Page d'accueil du site (?page=home). Si l'onglet « home » n'existe pas dans config/tabs.php,
 * le premier onglet du menu est ouvert à sa place.
 */
function control_home(): void
{
    if (data_get_tab_by_id('home') !== null) {
        control_tab('home');
        return;
    }

    foreach (data_get_tabs() as $tab) {
        if ($tab['enabled']) {
            control_tab($tab['id']);
            return;
        }
    }

    control_404();
}
