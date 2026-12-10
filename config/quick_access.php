<?php

/**
 * Accès rapide : dossiers affichés sous forme de tuiles sur la page Accueil.
 *
 * Chaque tuile ouvre un dossier d'un disque virtuel (config/disks.php) dans l'explorateur de fichiers :
 * navigation, tri, miniatures, recherche et téléchargements fonctionnent donc exactement comme sur la page du disque.
 *
 * Pour ajouter, modifier ou supprimer un accès rapide : modifier uniquement cette liste.
 *
 * Champs :
 *  - id   : identifiant unique (lettres, chiffres, _ et - uniquement)
 *  - name : nom affiché sur la tuile
 *  - disk : identifiant d'un disque virtuel de config/disks.php (« storage_01 »...)
 *  - path : chemin du dossier DANS ce disque, avec des « / » et sans « / » au début (« Users/Moi/Documents ») ;
 *           vide ('') = la racine du disque
 *
 * Une entrée dont le disque n'existe pas est ignorée (et journalisée) ; un dossier introuvable reste affiché
 * avec la mention « Indisponible ».
 */

define('QUICK_ACCESS', [

    [
        'id'   => 'documents',
        'name' => 'Documents',
        'disk' => 'storage_01',
        'path' => 'Users/H3ristos/Documents',
    ],

    [
        'id'   => 'games',
        'name' => 'Jeux',
        'disk' => 'rom',
        'path' => '',
    ],

    [
        'id'   => 'images',
        'name' => 'Images',
        'disk' => 'storage_01',
        'path' => 'Users/H3ristos/Pictures',
    ],

]);
