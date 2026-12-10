<?php

/**
 * Logo de l'application : lecture et validation de l'image Base64 de config/logo.php.
 * Aucune présentation (HTML) ici.
 */

/**
 * Types d'image acceptés pour le logo.
 */
const LOGO_ALLOWED_MIME_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif', 'image/svg+xml'];

/**
 * Taille maximale (en octets, une fois décodée) de l'image du logo.
 */
const LOGO_MAX_BYTES = 1048576;

/**
 * Image du logo sous forme d'URL « data: » prête pour un attribut src, ou null si l'image
 * de config/logo.php est absente ou invalide (la raison est journalisée).
 *
 * Contrôles : type MIME autorisé, Base64 strict, taille raisonnable, et pour les images matricielles
 * le contenu décodé doit être réellement une image du type annoncé. Une balise <img> n'exécute jamais
 * de script, y compris pour un SVG.
 */
function data_get_logo_image(): ?string
{
    static $resolved = false, $result = null;

    if ($resolved) {
        return $result;
    }
    $resolved = true;

    $config = defined('APP_LOGO_IMAGE') ? APP_LOGO_IMAGE : null;
    $mime   = is_array($config) ? strtolower(trim((string) ($config['mime'] ?? ''))) : '';
    $base64 = is_array($config) ? preg_replace('/\s+/', '', (string) ($config['base64'] ?? '')) : '';

    // Un préfixe « data:image/png;base64, » collé par erreur est toléré
    if (preg_match('#^data:([a-z0-9.+/-]+);base64,#i', $base64, $m) === 1) {
        $mime   = $mime === '' ? strtolower($m[1]) : $mime;
        $base64 = substr($base64, strlen($m[0]));
    }

    if ($base64 === '') {
        return null; // aucun logo image configuré : l'icône de secours est utilisée
    }

    if (!in_array($mime, LOGO_ALLOWED_MIME_TYPES, true)) {
        error_log('Depot : logo ignoré (type d\'image non autorisé dans config/logo.php).');
        return null;
    }

    $binary = base64_decode($base64, true);
    if ($binary === false || $binary === '' || strlen($binary) > LOGO_MAX_BYTES) {
        error_log('Depot : logo ignoré (Base64 invalide ou trop volumineux dans config/logo.php).');
        return null;
    }

    if ($mime === 'image/svg+xml') {
        if (stripos($binary, '<svg') === false) {
            error_log('Depot : logo ignoré (le contenu n\'est pas un SVG).');
            return null;
        }
    } elseif (function_exists('getimagesizefromstring')) {
        $info = @getimagesizefromstring($binary);
        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            // AVIF : selon la version de PHP, la détection peut manquer ; on ne refuse que si elle répond autre chose
            if (!($mime === 'image/avif' && $info === false)) {
                error_log('Depot : logo ignoré (le contenu ne correspond pas au type d\'image annoncé).');
                return null;
            }
        }
    }

    $result = 'data:' . $mime . ';base64,' . base64_encode($binary);

    return $result;
}
