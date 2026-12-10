<?php

/**
 * Icônes de fichiers par extension.
 * Ce fichier ne contient que des paramètres (aucune logique).
 *
 * Les icônes sont les fichiers « <extension>.webp » / « <extension>.png » placés dans
 * www/assets/icon/. Pour ajouter l'icône d'une extension, déposer simplement le fichier
 * dans ce dossier (le WebP est préféré au PNG s'ils existent tous les deux).
 */

// Dossier des icônes (chemin disque)
define('ICONS_PATH', ROOT_PATH . '/www/assets/icon');

// Dossier des icônes (URL relative à www/)
define('ICONS_URL', 'assets/icon');

// Icône (Font Awesome) utilisée pour un fichier sans icône dédiée
define('FILE_ICON_FALLBACK', 'fa-solid fa-file');

// Icône (Font Awesome) des dossiers
define('FOLDER_ICON', 'fa-solid fa-folder');
