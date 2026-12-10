<?php

/**
 * Liens de téléchargement courts et temporaires (menu clic droit : « Copier le lien de téléchargement »).
 * Ce fichier ne contient que des paramètres (aucune logique).
 *
 * Un lien court (?page=s&id=<code>) télécharge un fichier sans révéler son chemin, jusqu'à son expiration.
 * Après expiration le lien répond « 410 Lien expiré » ; le fichier n'est jamais touché.
 * Le « lien de téléchargement brut » (?page=download&id=<disque>&path=<chemin>) n'expire jamais.
 */

// Durée de validité d'un lien court, en secondes (72 h = 72 * 3600). Minimum appliqué : 60 secondes.
define('SHARE_LINK_TTL', 72 * 3600);

// Dossier des liens (un petit fichier JSON par lien). Doit être inscriptible par PHP et rester hors de www/.
define('SHARE_PATH', ROOT_PATH . '/data/share');

// Longueur du code du lien (lettres et chiffres) : plus long = plus difficile à deviner. Entre 8 et 32.
define('SHARE_CODE_LENGTH', 10);

// Action (POST) qui crée un lien court
define('SHARE_CREATE_ACTION', '?page=share_link');
