<?php

/**
 * Liens de téléchargement courts et temporaires.
 */

/**
 * Durée lisible : « 72 h », « 90 min »...
 */
function control_format_duration(int $seconds): string
{
    if ($seconds >= 3600 && $seconds % 3600 === 0) {
        return ($seconds / 3600) . ' h';
    }

    return $seconds >= 3600 ? round($seconds / 3600, 1) . ' h' : max(1, (int) round($seconds / 60)) . ' min';
}

/**
 * Action POST « share_link » : crée un lien court pour un fichier (disque + chemin) et retourne son adresse.
 * Protégée par le jeton CSRF ; le fichier doit exister dans le disque.
 */
function control_create_share_link_action(): void
{
    if (!control_require_post_csrf()) {
        return;
    }

    $diskId = $_POST['disk'] ?? '';
    $path   = $_POST['path'] ?? '';
    $path   = is_string($path) ? trim($path, '/') : '';

    if (!is_string($diskId) || control_find_requested_file($diskId, $path) === null) {
        control_send_json(['ok' => false, 'error' => 'Fichier introuvable.'], 404);
        return;
    }

    $link = data_share_create($diskId, $path);
    if ($link === null) {
        control_send_json(['ok' => false, 'error' => 'Création du lien impossible.'], 500);
        return;
    }

    control_send_json([
        'ok'      => true,
        'url'     => '?page=s&id=' . $link['code'],
        'ttl'     => control_format_duration(data_share_ttl()),
        'expires' => date('d/m/Y H:i', $link['expires']),
    ]);
}

/**
 * Action « s » : télécharge le fichier d'un lien court (enregistré dans l'historique des téléchargements).
 */
function control_share_download(string $code): void
{
    $status = data_share_status($code);

    if ($status['state'] === 'expired') {
        http_response_code(410);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Ce lien de téléchargement a expiré.';
        return;
    }

    $record = $status['record'];
    $file   = $record === null ? null : control_find_requested_file($record['disk'], $record['path']);

    if ($file === null) {
        control_404();
        return;
    }

    control_stream_download($file, $record['path']);
}
