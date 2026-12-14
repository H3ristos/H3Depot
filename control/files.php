<?php

/**
 * Accès aux fichiers : affichage dans le navigateur et téléchargement.
 *
 * Le fichier demandé est toujours cherché dans les emplacements du disque virtuel
 * (data_find_file) : aucun chemin du visiteur n'est utilisé tel quel.
 */

/**
 * Chemin réel du fichier demandé (disque + chemin relatif), ou null s'il est refusé ou introuvable.
 */
function control_find_requested_file(string $diskId, string $path): ?string
{
    $disk     = data_get_disk_by_id($diskId);
    $segments = data_parse_relative_path($path);

    if ($disk === null || $segments === null || $segments === []) {
        return null;
    }

    return data_find_file(data_get_disk_roots($disk), $segments);
}

/**
 * Envoie le contenu d'un fichier ouvert, par blocs de DOWNLOADS_CHUNK_SIZE octets (boucle commune à
 * l'affichage en ligne et au téléchargement).
 *
 * Les en-têtes doivent déjà être envoyés. S'arrête dès que le visiteur ferme la connexion.
 *
 * @param resource $handle Fichier ouvert en lecture
 * @param int      $start  Position du premier octet à envoyer
 * @param int      $length Nombre d'octets à envoyer
 * @return array{sent: int, reason: ?string} octets réellement envoyés ; cause de l'arrêt anticipé
 *                                           (null = tout envoyé, 'aborted', 'incomplete', 'unreadable')
 */
function control_send_stream($handle, int $start, int $length): array
{
    if ($start > 0 && fseek($handle, $start) !== 0) {
        return ['sent' => 0, 'reason' => 'unreadable'];
    }

    $sent   = 0;
    $reason = null;

    while ($sent < $length) {
        $chunk = feof($handle) ? false : fread($handle, min(DOWNLOADS_CHUNK_SIZE, $length - $sent));
        if ($chunk === false || $chunk === '') {
            $reason = 'incomplete';
            break;
        }

        echo $chunk;
        flush();

        if (connection_aborted()) {
            $reason = 'aborted';
            break;
        }

        $sent += strlen($chunk);
    }

    return ['sent' => $sent, 'reason' => $reason];
}

/**
 * En-têtes communs d'un envoi de fichier (affichage en ligne ou pièce jointe) ; vide aussi les tampons de sortie.
 *
 * @param string $disposition 'inline' ou 'attachment'
 */
function control_send_file_headers(string $disposition, string $name, string $mime, int $length, string $cacheControl): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);

    header('Content-Type: ' . $mime);
    header('Content-Disposition: ' . $disposition . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . $length);
    header('Cache-Control: ' . $cacheControl);
    header('X-Content-Type-Options: nosniff');

    if ($disposition !== 'inline') {
        return;
    }

    // Fichier affiché tel quel : « sandbox » (FILE_CSP) remplace la politique des pages, qui n'a pas de sens ici.
    // Pas pour les PDF : le lecteur de Chrome refuse de s'afficher sous « sandbox » (et sous la politique des pages).
    // CORS : permet de lire médias et images depuis une page d'une autre origine (y compris origine « null »,
    // fichier local ou iframe sandboxée), avec lecture partielle (Range) pour avancer dans la vidéo.
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Expose-Headers: Content-Length, Content-Range, Accept-Ranges, Content-Type');
    header('Cross-Origin-Resource-Policy: cross-origin');

    header_remove('Content-Security-Policy');
    if (FILE_CSP !== '' && $mime !== 'application/pdf') {
        header('Content-Security-Policy: ' . FILE_CSP);
    }
}

/**
 * Envoie un fichier pour un affichage dans le navigateur (images, vidéos, PDF, texte...).
 * Prend en charge les requêtes « Range » (lecture et déplacement dans une vidéo).
 * Ce n'est pas un téléchargement : il n'est pas enregistré dans l'historique.
 *
 * @param string $cacheControl En-tête Cache-Control (les miniatures y mettent un cache long)
 */
function control_stream_inline(string $filePath, string $mime, string $cacheControl = 'private, no-cache'): void
{
    $size   = is_file($filePath) ? @filesize($filePath) : false;
    $handle = $size === false ? false : @fopen($filePath, 'rb');

    if ($handle === false) {
        control_404();
        return;
    }

    $start  = 0;
    $end    = $size - 1;
    $status = 200;
    $range  = $_SERVER['HTTP_RANGE'] ?? '';

    // Une seule plage « bytes=début-fin » est acceptée ; sinon le fichier entier est envoyé
    if ($size > 0 && is_string($range) && preg_match('/^bytes=(\d*)-(\d*)$/', $range, $m) === 1 && ($m[1] !== '' || $m[2] !== '')) {
        if ($m[1] === '') {
            $start = max(0, $size - (int) $m[2]);
        } else {
            $start = (int) $m[1];
            if ($m[2] !== '') {
                $end = min($end, (int) $m[2]);
            }
        }

        if ($start > $end) {
            fclose($handle);
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            return;
        }

        $status = 206;
    }

    $length = $size > 0 ? $end - $start + 1 : 0;

    // Lecture d'un gros film : pas de limite de temps (sinon PHP coupe le flux en cours de lecture),
    // pas de compression ni de mise en tampon par le serveur web, et la session ne bloque rien.
    @set_time_limit(0);
    @ini_set('zlib.output_compression', '0');
    if (function_exists('apache_setenv')) {
        @apache_setenv('no-gzip', '1');
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('X-Accel-Buffering: no');

    http_response_code($status);
    control_send_file_headers('inline', basename($filePath), $mime, $length, $cacheControl);
    header('Accept-Ranges: bytes');
    if ($status === 206) {
        header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
    }

    if ($length > 0) {
        control_send_stream($handle, $start, $length);
    }

    fclose($handle);
}

/**
 * Action « file » : affiche le fichier dans le navigateur s'il est d'un type sûr
 * (config/explorer.php), sinon le propose en téléchargement.
 */
function control_open_file(string $diskId, string $path): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
        header('Access-Control-Allow-Headers: Range, Content-Type');
        header('Access-Control-Max-Age: 86400');
        return;
    }

    $file = control_find_requested_file($diskId, $path);

    if ($file === null) {
        control_404();
        return;
    }

    $extension = data_get_file_extension($file) ?? '';
    $type      = EXPLORER_PREVIEW_TYPES[$extension] ?? null;

    if ($type === null) {
        control_stream_download($file, $path);
        return;
    }

    control_stream_inline($file, $type[1]);
}

/**
 * Action « download » : télécharge le fichier (enregistré dans l'historique des téléchargements).
 */
function control_download_file(string $diskId, string $path): void
{
    $file = control_find_requested_file($diskId, $path);

    if ($file === null) {
        control_404();
        return;
    }

    control_stream_download($file, $path);
}
