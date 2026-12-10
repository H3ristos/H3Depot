<?php

/**
 * Sécurité : en-têtes HTTP envoyés par l'application.
 * Ce fichier ne contient que des paramètres (aucune logique).
 */

// Politique de sécurité du contenu (CSP) des pages de l'application.
// Les scripts ne peuvent venir que de www/js/ (aucun script inline) : une balise <script> injectée serait ignorée.
// false : n'envoie pas d'en-tête CSP (déconseillé).
define('CSP_ENABLED', true);

// Sources supplémentaires autorisées, par directive (séparées par des espaces). Vide par défaut :
// tout vient de www/ (Font Awesome compris, voir FONT_AWESOME_URL dans config/app.php).
// Exemples :
//   'img-src'   => 'https://exemple.org'                     (logo APP_LOGO de type 'image' hébergé ailleurs)
//   'style-src' => 'https://cdnjs.cloudflare.com'            (Font Awesome chargé depuis un CDN)
//   'font-src'  => 'https://cdnjs.cloudflare.com'
define('CSP_EXTRA', [
    'img-src'   => '',
    'style-src' => '',
    'font-src'  => '',
]);

// Politique des fichiers affichés dans le navigateur (images, vidéos, audio, texte) : « sandbox » empêche
// tout script de s'exécuter, même si un fichier se faisait passer pour une page. Les PDF en sont exclus
// (le lecteur PDF de Chrome est bloqué par « sandbox » ; leur type MIME fixe et « nosniff » suffisent).
define('FILE_CSP', 'sandbox');
