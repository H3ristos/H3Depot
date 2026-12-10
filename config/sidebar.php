<?php

/**
 * Menu latéral : onglets affichables.
 * Ce fichier ne contient que des paramètres (aucune logique).
 *
 * Un onglet désactivé n'apparaît plus dans le menu latéral ; sa page (?page=home, ?page=recent)
 * et tout son code restent en place et fonctionnent toujours si on ouvre son adresse.
 * Les disques virtuels (config/disks.php) ne sont pas concernés.
 *
 * Valeurs : true = affiché, false = masqué. Un onglet absent de la liste ou une valeur invalide
 * est affiché. Le changement s'applique au prochain chargement de page.
 */
define('SIDEBAR_TABS', [
    'home'   => true,   // Accueil
    'recent' => true,   // Récent
]);
