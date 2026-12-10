<?php

/**
 * Téléchargements : envoi d'un fichier au visiteur, enregistrement du résultat, affichage de l'Accueil.
 */

/**
 * Identifiant unique d'un téléchargement (créé une fois par opération).
 */
function control_new_download_id(): string
{
    return 'dl_' . date('YmdHis') . '_' . bin2hex(random_bytes(8));
}

/**
 * Enregistre dans l'historique global le résultat d'un téléchargement.
 *
 * @param string      $id          Identifiant de l'opération (évite de la compter deux fois)
 * @param string      $filePath    Chemin réel du fichier
 * @param string      $displayPath Chemin du fichier dans Depot (ex : « Documents/document.pdf »)
 * @param int         $size        Taille du fichier en octets
 * @param string      $status      'success' ou 'failed'
 * @param int         $bytesSent   Octets réellement envoyés
 * @param string|null $reason      Cause de l'échec (ex : 'aborted', 'incomplete', 'unreadable')
 */
function control_record_download(
    string $id,
    string $filePath,
    string $displayPath,
    int $size,
    string $status,
    int $bytesSent,
    ?string $reason = null
): bool {
    $result = data_append_download([
        'id'         => $id,
        'name'       => basename($filePath),
        'path'       => $displayPath,
        'extension'  => data_get_file_extension($filePath) ?? '',
        'size'       => $size,
        'date'       => date('Y-m-d H:i:s'),
        'ip'         => control_get_client_ip(),
        'status'     => $status,
        'bytes_sent' => $bytesSent,
        'reason'     => $reason,
    ]);

    return $result !== 'error';
}

/**
 * Envoie un fichier en téléchargement et enregistre son résultat une fois le transfert terminé.
 *
 * Le téléchargement n'est noté « success » que si tous les octets ont été envoyés et que le visiteur
 * est resté connecté jusqu'au bout ; sinon il est noté « failed » (la cause est conservée).
 * Un simple affichage ou une liste de fichiers n'est jamais un téléchargement.
 *
 * À appeler par l'action de téléchargement, après avoir validé que le fichier est autorisé.
 *
 * @param string $filePath    Chemin réel d'un fichier déjà validé
 * @param string $displayPath Chemin du fichier dans Depot
 */
function control_stream_download(string $filePath, string $displayPath): void
{
    $id = control_new_download_id();

    $size   = is_file($filePath) ? @filesize($filePath) : false;
    $handle = $size === false ? false : @fopen($filePath, 'rb');

    if ($handle === false) {
        control_record_download($id, $filePath, $displayPath, 0, 'failed', 0, 'unreadable');
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Fichier indisponible.';
        return;
    }

    // Le script continue même si le visiteur ferme la connexion : le résultat doit être enregistré.
    ignore_user_abort(true);
    @set_time_limit(0);

    control_send_file_headers('attachment', basename($filePath), 'application/octet-stream', (int) $size, 'private, no-store');

    $result = control_send_stream($handle, 0, (int) $size);
    fclose($handle);

    $sent   = $result['sent'];
    $reason = $result['reason'];

    control_record_download(
        $id,
        $filePath,
        $displayPath,
        (int) $size,
        $reason === null ? 'success' : 'failed',
        $sent,
        $reason
    );
}

/**
 * Prépare les lignes du tableau « Derniers fichiers téléchargés » : les 10 plus récents de l'historique
 * complet, tous utilisateurs confondus. La limite ne concerne que l'affichage.
 *
 * @param int|null $limit Nombre de lignes (défaut : DOWNLOADS_DISPLAY_LIMIT)
 */
function control_build_recent_downloads(?int $limit = null): array
{
    $limit   = $limit ?? DOWNLOADS_DISPLAY_LIMIT;
    $entries = data_read_recent_downloads($limit);

    // Tri par date décroissante ; à date égale, la plus récemment ajoutée d'abord
    $entries = array_reverse($entries);
    usort($entries, fn(array $a, array $b): int => strcmp($b['date'], $a['date']));

    $rows = [];
    foreach (array_slice($entries, 0, $limit) as $entry) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $entry['date']);

        $rows[] = [
            'icon'       => control_get_file_icon($entry['name']),
            'name'       => $entry['name'],
            'date_label' => $date === false ? '' : $date->format('d/m/Y H:i'),
            'size_label' => control_format_bytes((float) $entry['size']),
        ];
    }

    return $rows;
}
