<?php

/**
 * Explorateur de fichiers : options de la barre d'outils et valeurs par défaut.
 * Ce fichier ne contient que des paramètres (aucune logique).
 */

// Modes d'affichage : identifiant => libellé
define('EXPLORER_VIEW_MODES', [
    'extra_large' => 'Très grandes icônes',
    'large'       => 'Grandes icônes',
    'medium'      => 'Icônes moyennes',
    'small'       => 'Petites icônes',
    'list'        => 'Liste',
    'details'     => 'Détails',
    'tiles'       => 'Mosaïques',
    'content'     => 'Contenu',
]);

// Critères de tri : identifiant => libellé
define('EXPLORER_SORT_CRITERIA', [
    'name' => 'Nom',
    'date' => 'Date',
    'type' => 'Type',
    'size' => 'Taille',
]);

// Ordres de tri : identifiant => libellé
define('EXPLORER_SORT_ORDERS', [
    'asc'  => 'Croissant',
    'desc' => 'Décroissant',
]);

// Préférences par défaut (visiteur sans préférence enregistrée)
// show_extensions : '1' = afficher les extensions, '0' = les masquer
// show_hidden     : '1' = afficher les éléments masqués (attribut Windows « Hidden »), '0' = les masquer
//                   (comme l'Explorateur Windows : case « Éléments masqués »)
define('EXPLORER_DEFAULTS', [
    'view_mode'       => 'details',
    'show_extensions' => '1',
    'show_hidden'     => '0',
    'sort_by'         => 'name',
    'sort_order'      => 'asc',
]);

/**
 * Fichiers et dossiers masqués (comportement de l'Explorateur Windows).
 *
 * Ces éléments ne sont jamais supprimés : ils sont seulement retirés de l'affichage.
 * Ils restent comptés dans l'espace utilisé et, si leur adresse est connue, accessibles par URL.
 *
 * Règles (celles de l'Explorateur Windows) :
 *  - attribut « Hidden »            : masqué tant que « Éléments masqués » n'est pas coché ;
 *  - attributs « Hidden » + « System » (fichiers protégés du système d'exploitation : $RECYCLE.BIN,
 *    System Volume Information, pagefile.sys, desktop.ini...) : masqués, même avec « Éléments masqués »,
 *    tant que EXPLORER_SHOW_PROTECTED_SYSTEM_FILES vaut false ;
 *  - attribut « System » seul       : affiché (Windows ne le masque pas).
 */

// true : affiche aussi les fichiers protégés du système (équivalent de « Masquer les fichiers protégés du
// système d'exploitation » décoché), mais seulement quand « Éléments masqués » est coché.
define('EXPLORER_SHOW_PROTECTED_SYSTEM_FILES', false);

// Noms toujours traités comme « protégés du système » (Hidden + System), en plus des attributs Windows lus
// sur le disque. Garantit qu'ils sont masqués même si la lecture des attributs échoue, et hors Windows.
// Comparaison insensible à la casse. Ajouter ici tout nom à masquer systématiquement.
define('EXPLORER_FALLBACK_SYSTEM_NAMES', [
    '$RECYCLE.BIN',
    'System Volume Information',
    'desktop.ini',
    'Thumbs.db',
    'pagefile.sys',
    'hiberfil.sys',
    'swapfile.sys',
    'DumpStack.log.tmp',
]);

// Nombre maximal d'éléments affichés pour un disque (protège les très gros dossiers)
define('EXPLORER_MAX_ENTRIES', 5000);

// Action (POST) qui enregistre une préférence d'affichage
define('EXPLORER_SAVE_ACTION', '?page=save_view');

// Clic droit sur un fichier : false = menu contextuel (avec l'option « Télécharger »),
// true = téléchargement direct (le menu reste disponible pour les dossiers).
define('EXPLORER_RIGHT_CLICK_DOWNLOAD', false);

/**
 * Fichiers qui peuvent être affichés directement par le navigateur (clic gauche, « Ouvrir »).
 * extension => [type, type MIME envoyé]
 *
 * Seuls les formats listés ici sont envoyés « en ligne » : tout le reste est téléchargé.
 * N'y ajouter ni HTML, ni SVG, ni JavaScript : ils s'exécuteraient dans le site.
 * Types : image, video, audio, pdf, text.
 */
define('EXPLORER_PREVIEW_TYPES', [
    'png'  => ['image', 'image/png'],
    'jpg'  => ['image', 'image/jpeg'],
    'jpeg' => ['image', 'image/jpeg'],
    'gif'  => ['image', 'image/gif'],
    'webp' => ['image', 'image/webp'],
    'bmp'  => ['image', 'image/bmp'],
    'avif' => ['image', 'image/avif'],
    'ico'  => ['image', 'image/x-icon'],

    'mp4'  => ['video', 'video/mp4'],
    'webm' => ['video', 'video/webm'],
    'mkv'  => ['video', 'video/x-matroska'],
    'mov'  => ['video', 'video/quicktime'],

    'mp3'  => ['audio', 'audio/mpeg'],
    'wav'  => ['audio', 'audio/wav'],
    'ogg'  => ['audio', 'audio/ogg'],
    'flac' => ['audio', 'audio/flac'],
    'm4a'  => ['audio', 'audio/mp4'],

    'pdf'  => ['pdf', 'application/pdf'],

    'txt'  => ['text', 'text/plain; charset=UTF-8'],
    'md'   => ['text', 'text/plain; charset=UTF-8'],
    'log'  => ['text', 'text/plain; charset=UTF-8'],
    'csv'  => ['text', 'text/plain; charset=UTF-8'],
    'json' => ['text', 'text/plain; charset=UTF-8'],
    'xml'  => ['text', 'text/plain; charset=UTF-8'],
    'ini'  => ['text', 'text/plain; charset=UTF-8'],
    'yml'  => ['text', 'text/plain; charset=UTF-8'],
    'yaml' => ['text', 'text/plain; charset=UTF-8'],
]);
