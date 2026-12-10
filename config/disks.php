<?php

/**
 * Configuration des disques virtuels : seule source de définition.
 *
 * Un disque virtuel est un espace logique composé d'un ou plusieurs chemins physiques,
 * éventuellement situés sur des disques ou partitions différents.
 *
 * Pour ajouter, modifier ou supprimer un disque : modifier uniquement cette liste.
 *
 * Champs :
 *  - id    : identifiant unique (lettres, chiffres, _ et - uniquement)
 *  - name  : nom affiché dans le menu
 *  - capacity : capacité virtuelle du disque, en Go (nombre strictement positif).
 *            Définie manuellement : elle ne dépend pas de la taille des disques physiques.
 *            La capacité globale affichée est la somme de ces valeurs.
 *  - paths : liste de chemins de dossiers (Windows « C:/ici », « D:\data », UNC « //serveur/partage »,
 *            ou chemins Linux « /mnt/stockage »)
 */

define('VIRTUAL_DISKS', [

    [
        'id'       => 'storage_01',
        'name'     => 'Mon stockage',
        'capacity' => 1000, // Capacité virtuelle en Go
        'paths'    => [
            'C:/',
        ],
    ],
    [
        'id'       => 'rom',
        'name'     => 'Rom',
        'capacity' => 8000, // Capacité virtuelle en Go
        'paths'    => [
            'E:/',
        ],
    ],

]);
