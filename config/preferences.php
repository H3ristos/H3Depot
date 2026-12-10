<?php

/**
 * Préférences utilisateur (une par adresse IP).
 * Ce fichier ne contient que des paramètres (aucune logique).
 */

// Dossier des fichiers de préférences : un fichier « <ip>.txt » par visiteur.
// Doit être inscriptible par PHP et rester hors de www/.
define('PREFERENCES_PATH', ROOT_PATH . '/data/preferences');

/**
 * Adresses IP des reverse proxies de confiance (Nginx, Cloudflare, load balancer...).
 *
 * Par défaut la liste est vide : seule l'adresse de connexion (REMOTE_ADDR) est utilisée et
 * l'en-tête X-Forwarded-For est ignoré, car n'importe quel visiteur peut le falsifier.
 * Si Depot est derrière un proxy, y indiquer l'IP de ce proxy : X-Forwarded-For n'est alors
 * lu que pour les requêtes venant de lui.
 * Exemple : ['127.0.0.1', '10.0.0.5']
 */
define('TRUSTED_PROXIES', []);
