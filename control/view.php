<?php

/**
 * Utilitaires de vue partagés.
 */

/**
 * Échappe une valeur pour un affichage HTML sécurisé.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, APP_CHARSET);
}

/**
 * Envoie une réponse JSON (jamais mise en cache) et fixe le code HTTP.
 */
function control_send_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
