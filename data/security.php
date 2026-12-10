<?php

/**
 * En-têtes de sécurité HTTP. Aucune présentation (HTML) ici.
 */

/**
 * Valeur de l'en-tête Content-Security-Policy des pages de l'application.
 *
 *  - script-src 'self'  : seuls les fichiers de www/js/ s'exécutent (aucun script inline, aucun eval) ;
 *  - style-src          : feuilles de www/css/ ; 'unsafe-inline' pour la feuille des variables du thème et
 *                         les quelques attributs style="" (valeurs validées côté serveur) ;
 *  - img-src data:      : logo en Base64 (config/logo.php) ;
 *  - frame-ancestors    : la page ne peut être affichée dans un cadre que par elle-même.
 */
function data_build_csp(): string
{
    $extra = static function (string $directive): string {
        $value = is_array(CSP_EXTRA) && is_string(CSP_EXTRA[$directive] ?? null) ? trim(CSP_EXTRA[$directive]) : '';

        // Une source ne contient ni point-virgule ni retour à la ligne (pas d'injection d'une autre directive)
        return preg_match('/^[^;,\r\n]*$/', $value) === 1 && $value !== '' ? ' ' . $value : '';
    };

    return implode('; ', [
        "default-src 'none'",
        "script-src 'self'",
        "style-src 'self' 'unsafe-inline'" . $extra('style-src'),
        "img-src 'self' data:" . $extra('img-src'),
        "font-src 'self'" . $extra('font-src'),
        "media-src 'self'",
        "connect-src 'self'",
        "form-action 'self'",
        "base-uri 'none'",
        "object-src 'none'",
        "frame-ancestors 'self'",
    ]);
}

/**
 * Envoie les en-têtes de sécurité communs à toutes les réponses.
 */
function data_send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');

    if (CSP_ENABLED) {
        header('Content-Security-Policy: ' . data_build_csp());
    }
}
