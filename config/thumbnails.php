<?php

/**
 * Miniatures des images et des vidéos. Ce fichier ne contient que des paramètres (aucune logique).
 *
 * Les miniatures sont créées par la bibliothèque GD (extension PHP « gd »). Sans GD, l'image
 * originale est affichée à la place (le navigateur la réduit lui-même, plus lentement).
 */

// Extensions pour lesquelles une miniature remplace l'icône
define('THUMBNAIL_TYPES', ['png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp']);

// Côtés maximaux (en pixels) des miniatures générées. Une image plus petite que la taille demandée
// n'est jamais agrandie ni retraitée : elle est envoyée telle quelle.
define('THUMBNAIL_SIZES', [64, 128, 256]);

// Taille demandée selon le mode d'affichage (≈ 2 × la taille de l'icône, pour les écrans haute densité).
// Chaque valeur doit figurer dans THUMBNAIL_SIZES.
define('THUMBNAIL_MODE_SIZES', [
    'extra_large' => 256,
    'large'       => 256,
    'medium'      => 128,
    'small'       => 64,
    'list'        => 64,
    'details'     => 64,
    'tiles'       => 128,
    'content'     => 128,
]);

// Qualité de compression (WebP ou JPEG), de 1 à 100
define('THUMBNAIL_QUALITY', 88);

// Images refusées au-delà de ce nombre de pixels (protège la mémoire du serveur)
define('THUMBNAIL_MAX_PIXELS', 80000000);

// Nombre maximal de miniatures préparées à l'avance par actualisation, et durée maximale (secondes)
define('THUMBNAIL_PREGENERATE_LIMIT', 500);
define('THUMBNAIL_PREGENERATE_TIME', 300);

// Une miniature non utilisée depuis ce délai (en secondes) est supprimée (30 jours)
define('THUMBNAIL_RETENTION', 30 * 86400);

// ---------------------------------------------------------------------------------------------
// Miniatures des vidéos
// ---------------------------------------------------------------------------------------------
// Une image prise au hasard dans le film remplace l'icône. Elle est extraite par ffmpeg (programme
// externe, à installer : https://ffmpeg.org) directement à la taille de la miniature (jamais en 4K),
// puis gardée dans le cache : elle ne change plus tant que la vidéo n'est pas modifiée.
// Sans ffmpeg, les vidéos gardent leur icône.

define('THUMBNAIL_VIDEO_ENABLED', true);

// Extensions des vidéos concernées
define('THUMBNAIL_VIDEO_TYPES', ['mp4', 'mkv', 'avi', 'mov', 'webm', 'm4v', 'wmv', 'flv', 'mpg', 'mpeg']);

// Chemin complet de ffmpeg (ex : 'C:/ffmpeg/bin/ffmpeg.exe'). Vide = détection automatique (PATH, dossiers usuels).
define('THUMBNAIL_FFMPEG', '');

// Zone de la vidéo où l'image est choisie, en fraction de la durée (0.10 = on évite les 10 % du début
// et les 10 % de la fin : génériques, logos)
define('THUMBNAIL_VIDEO_RANGE', [0.10, 0.90]);

// Luminosité minimale de l'image choisie (0 = noir, 255 = blanc ; ~45 écarte les scènes trop sombres).
// Si aucune image n'atteint ce seuil, la plus claire des essais est gardée.
define('THUMBNAIL_VIDEO_MIN_BRIGHTNESS', 45);

// Nombre d'images tirées au hasard au maximum pour trouver une image assez claire
define('THUMBNAIL_VIDEO_ATTEMPTS', 8);

// Durée maximale d'une extraction, en secondes (au-delà, l'icône est gardée)
define('THUMBNAIL_VIDEO_TIMEOUT', 20);

// Nombre maximal de miniatures de vidéos préparées à l'avance par actualisation
// (une vidéo coûte bien plus qu'une image : les autres sont créées à la première demande)
define('THUMBNAIL_VIDEO_PREGENERATE_LIMIT', 40);
