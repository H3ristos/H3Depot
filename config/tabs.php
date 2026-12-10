<?php

/**
 * Onglets du menu latéral et blocs qu'ils contiennent. Ce fichier ne contient que des paramètres.
 *
 * Un onglet est une page du site : il apparaît dans le menu latéral et affiche une série de BLOCS.
 * Pour créer un onglet, ajouter une entrée à TABS ; pour le retirer du menu, mettre 'enabled' => false.
 * Les disques virtuels (config/disks.php) ont leur propre section du menu et ne sont pas concernés.
 *
 * ── Un onglet ────────────────────────────────────────────────────────────────────────────────────
 *  clé        identifiant : minuscules, chiffres, _ et - (32 max), unique. Adresse : ?page=tab&id=<clé>
 *             (les onglets « home » et « recent » gardent ?page=home et ?page=recent).
 *  label      nom affiché dans le menu.
 *  icon       classes Font Awesome (ex : 'fa-solid fa-house').
 *  enabled    true = dans le menu ; false = retiré du menu (la page reste accessible par son adresse).
 *  position   'top' = au-dessus des disques virtuels ; 'bottom' = en dessous.
 *  section    titre de la section du menu ('' = sans titre). Les onglets de même position et de même
 *             titre sont regroupés dans une même section.
 *  title      titre de la page (par défaut : label).
 *  blocks     liste des blocs affichés, de haut en bas (voir ci-dessous). Liste vide = page vide.
 *
 * ── Un bloc ──────────────────────────────────────────────────────────────────────────────────────
 *  type       un des blocs proposés (liste ci-dessous).
 *  title      titre du bloc ; '' = pas de titre ; absent = titre par défaut du type.
 *  width      largeur : 'full' (défaut), 'two_thirds', 'half', 'third' ou 'quarter'. Les blocs se placent
 *             côte à côte tant qu'il reste de la place sur la ligne ; sur petit écran ils s'empilent.
 *  enabled    false = bloc non affiché, sans le supprimer de la configuration.
 *  + les options propres au type.
 *
 * ── Blocs proposés ───────────────────────────────────────────────────────────────────────────────
 *  quick_access      Tuiles des dossiers d'accès rapide (config/quick_access.php).
 *                    ids : liste d'identifiants à afficher (défaut : tous), ex : ['documents', 'images'].
 *  recent_downloads  Tableau des derniers fichiers téléchargés.
 *                    limit : nombre de lignes, 1 à 100 (défaut : DOWNLOADS_DISPLAY_LIMIT).
 *  disks             Tuiles des disques virtuels avec l'espace utilisé.
 *                    ids : liste d'identifiants de disques à afficher (défaut : tous).
 *  storage           Barre d'utilisation de l'espace (tous les disques réunis).
 *  download_stats    Statistiques de téléchargement : nombre, volume, fichiers différents, dernier.
 *  text              Texte libre (annonce, consigne...). text : le texte (retours à la ligne conservés).
 *  links             Liens personnalisés. items : liste de ['label' => ..., 'url' => ...] ;
 *                    options d'un lien : 'icon' (classes Font Awesome), 'description', 'new_tab' (true/false).
 *                    url : https://..., http://... ou interne (?page=...).
 *
 * Une erreur de configuration (onglet ou bloc invalide) ignore l'élément concerné et est écrite dans
 * le journal PHP ; le reste du site continue de fonctionner. Un changement s'applique au prochain
 * chargement de page.
 */
define('TABS', [

    // Accueil : adresse ?page=home (page ouverte par défaut, voir DEFAULT_PAGE dans config/app.php)
    'home' => [
        'label'    => 'Accueil',
        'icon'     => 'fa-solid fa-house',
        'enabled'  => true,
        'position' => 'top',
        'section'  => 'Navigation',
        'blocks'   => [
            ['type' => 'quick_access',     'title' => 'Accès rapide'],
            ['type' => 'recent_downloads', 'title' => 'Derniers fichiers téléchargés'],
        ],
    ],

    'test' => [
        'label'    => 'Test',
        'icon'     => 'fa-solid fa-icons',
        'enabled'  => true,
        'position' => 'top',
        'section'  => 'Navigation',
        'blocks'   => [
             ['type' => 'text',           'title' => '', 'text' => "Bienvenue sur Depot.\nLes fichiers sont mis à jour chaque jour."],
             ['type' => 'storage',        'title' => 'Espace',       'width' => 'half'],
             ['type' => 'download_stats', 'title' => 'Statistiques', 'width' => 'half'],
             ['type' => 'disks'],
             ['type' => 'links', 'title' => 'Liens utiles', 'items' => [
                 ['label' => 'Documentation', 'url' => 'https://example.com', 'icon' => 'fa-solid fa-book', 'new_tab' => true],
             ]],
         ],
    ],

    // Récents : adresse ?page=recent
    'recent' => [
        'label'    => 'Récents',
        'icon'     => 'fa-solid fa-clock',
        'enabled'  => true,
        'position' => 'bottom',
        'section'  => '',
        'blocks'   => [],
    ],

    // Exemple d'onglet personnalisé (à décommenter puis adapter) :
    //
    // 'activite' => [
    //     'label'    => 'Activité',
    //     'icon'     => 'fa-solid fa-chart-line',
    //     'enabled'  => true,
    //     'position' => 'top',
    //     'section'  => 'Navigation',
    //     'blocks'   => [
    //         ['type' => 'text',           'title' => '', 'text' => "Bienvenue sur Depot.\nLes fichiers sont mis à jour chaque jour."],
    //         ['type' => 'storage',        'title' => 'Espace',       'width' => 'half'],
    //         ['type' => 'download_stats', 'title' => 'Statistiques', 'width' => 'half'],
    //         ['type' => 'disks'],
    //         ['type' => 'links', 'title' => 'Liens utiles', 'items' => [
    //             ['label' => 'Documentation', 'url' => 'https://example.com', 'icon' => 'fa-solid fa-book', 'new_tab' => true],
    //         ]],
    //     ],
    // ],

]);
