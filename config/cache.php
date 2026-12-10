<?php

/**
 * Cache persistant et actualisation en arrière-plan.
 * Ce fichier ne contient que des paramètres (aucune logique).
 *
 * Le cache contient l'espace utilisé, la liste du contenu des dossiers consultés et les miniatures
 * des images. Il est stocké sur le serveur (jamais dans le navigateur) et survit aux redémarrages.
 */

// Dossier du cache. Doit être inscriptible par PHP et rester hors de www/.
// Il contient des chemins du serveur : ne jamais l'exposer (un .htaccess de secours y est fourni).
define('CACHE_PATH', ROOT_PATH . '/data/cache');

// Intervalle d'actualisation du cache, en secondes (3600 = toutes les heures).
// Minimum appliqué : 10 secondes.
define('CACHE_REFRESH_INTERVAL', 3600);

// true  : une visite lance l'actualisation en arrière-plan (processus PHP séparé, sans attente)
//         quand le cache est absent ou périmé. Aucune tâche planifiée nécessaire.
// false : l'actualisation n'est lancée que par bin/cache_worker.php (cron, planificateur, --daemon).
define('CACHE_AUTO_START', true);

// Exécutable PHP (CLI) qui lance bin/cache_worker.php. Laisser vide pour la détection automatique.
// À renseigner si le site tourne sous Apache/IIS et que la détection échoue
// (ex : 'C:/php/php.exe' ou '/usr/bin/php').
define('CACHE_PHP_BINARY', '');

// Durée maximale (en secondes) du parcours complet d'un disque par l'actualisation en arrière-plan.
// Au-delà, l'espace utilisé garde sa dernière valeur valide.
define('CACHE_SCAN_TIME_LIMIT', 3600);

// true  : la liste d'un dossier est recalculée dès que le dossier change (ajout, suppression,
//         renommage), vérifié par une simple lecture de sa date. Les modifications de contenu
//         d'un fichier existant attendent la prochaine actualisation.
// false : la liste n'est mise à jour que par l'actualisation périodique.
define('CACHE_VALIDATE_DIRECTORY_MTIME', true);

// Un dossier non consulté depuis ce délai (en secondes) est retiré du cache (7 jours).
define('CACHE_DIRECTORY_RETENTION', 7 * 86400);

// Nombre maximal de dossiers conservés dans le cache (les moins récemment consultés partent d'abord).
define('CACHE_MAX_DIRECTORIES', 2000);

// ---------------------------------------------------------------------------------------------
// Recherche (index de tous les fichiers, à la manière d'Everything)
// ---------------------------------------------------------------------------------------------
// L'index des noms de fichiers et dossiers est construit pendant l'actualisation en arrière-plan
// (le même parcours que l'espace utilisé : aucun parcours supplémentaire). Il est relu à chaque recherche.
// Un fichier créé après la dernière actualisation n'apparaît qu'à la suivante (voir CACHE_REFRESH_INTERVAL).

// Nombre maximal de résultats affichés (le total réel est tout de même compté)
define('SEARCH_MAX_RESULTS', 1000);

// Durée maximale d'une recherche dans l'index, en secondes
define('SEARCH_TIME_LIMIT', 8);

// Délai d'attente après la dernière touche tapée, en millisecondes, avant de lancer la recherche.
// Chaque nouvelle touche relance le décompte : on a le temps d'écrire plusieurs lettres.
// 0 = aucun délai : la recherche part à chaque touche. Entrée lance toujours la recherche tout de suite.
define('SEARCH_TYPING_DELAY', 300);

// Éléments considérés comme masqués dans l'index de recherche (l'option « Éléments masqués » les filtre).
// PHP ne lit pas l'attribut « masqué » de Windows pendant le parcours : on s'appuie sur les noms habituels.
// Sous Linux et macOS, les noms commençant par un point sont masqués. Un élément dans un dossier masqué l'est aussi.
// Noms exacts (sans tenir compte de la casse) et préfixes, sous Windows :
define('SEARCH_HIDDEN_NAMES', [
    'appdata', 'programdata', 'system volume information', 'recovery', 'config.msi', 'documents and settings',
    'pagefile.sys', 'hiberfil.sys', 'swapfile.sys', 'desktop.ini', 'thumbs.db', 'dumpstack.log', 'dumpstack.log.tmp',
]);
define('SEARCH_HIDDEN_PREFIXES', ['$', 'ntuser.dat']);
