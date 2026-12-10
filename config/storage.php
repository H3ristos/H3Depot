<?php

/**
 * Paramètres de l'analyse du système de fichiers.
 * Le cache (dossier, intervalle d'actualisation) se règle dans config/cache.php.
 */

// Durée maximale (en secondes) d'un calcul de l'espace utilisé fait pendant une visite.
// Ce calcul n'a lieu que si l'actualisation en arrière-plan est impossible (voir config/cache.php) ;
// sinon le parcours est fait en arrière-plan (CACHE_SCAN_TIME_LIMIT). Si la durée est dépassée,
// l'espace utilisé est affiché comme « Indisponible ».
define('STORAGE_SCAN_TIME_LIMIT', 15);
