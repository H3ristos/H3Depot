<?php

/**
 * Historique et statistiques des téléchargements (communs à tous les utilisateurs).
 * Ce fichier ne contient que des paramètres (aucune logique).
 */

// Dossier des données de téléchargement. Doit être inscriptible par PHP et rester hors de www/.
define('DOWNLOADS_PATH', ROOT_PATH . '/data/downloads');

// Historique complet : un téléchargement par ligne (JSON Lines). Source de vérité, jamais purgé.
define('DOWNLOADS_HISTORY_FILE', DOWNLOADS_PATH . '/history.jsonl');

// Statistiques cumulées : données dérivées de l'historique, reconstruites automatiquement si besoin.
define('DOWNLOADS_STATS_FILE', DOWNLOADS_PATH . '/statistics.json');

// Nombre de téléchargements affichés sur la page Accueil (n'a aucun effet sur l'enregistrement)
define('DOWNLOADS_DISPLAY_LIMIT', 10);

// Taille des blocs envoyés lors d'un téléchargement (octets)
define('DOWNLOADS_CHUNK_SIZE', 262144);
