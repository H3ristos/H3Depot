<?php

/**
 * Diagnostic des miniatures de vidéos. TEMPORAIRE : à SUPPRIMER après usage.
 *
 * Utilisation : https://ton-site/diag_miniatures.php?key=CHANGE_MOI
 * Options     : &disk=disk_movies&path=Film%20Fantastique/MonFilm.mp4   (teste la création sur un vrai film)
 *               &reset=1   (supprime les échecs mis en cache : les miniatures seront retentées)
 * Changer la clé ci-dessous avant de l'envoyer sur le serveur.
 */

const DIAG_KEY = 'CHANGE_MOI';

require_once __DIR__ . '/../bootstrap.php';
depot_bootstrap('web');

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

if (DIAG_KEY === 'CHANGE_MOI' || !hash_equals(DIAG_KEY, (string) ($_GET['key'] ?? ''))) {
    http_response_code(403);
    echo "Acces refuse : modifie DIAG_KEY dans le fichier puis ajoute ?key=ta_cle a l'adresse.\n";
    exit;
}

function diag(string $label, $value, ?bool $ok = null): void
{
    $mark = $ok === null ? '  ' : ($ok ? 'OK' : '!!');
    echo str_pad($mark, 3) . str_pad($label, 38) . (is_bool($value) ? ($value ? 'oui' : 'non') : (string) $value) . "\n";
}

echo "=== Environnement ===\n";
diag('PHP', PHP_VERSION . ' (' . PHP_SAPI . ')');
diag('Utilisateur', function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? '?') : get_current_user());
diag('Extension GD', function_exists('imagecreatefromjpeg'), function_exists('imagecreatefromjpeg'));
diag('proc_open disponible', function_exists('proc_open'), function_exists('proc_open'));
diag('disable_functions', ini_get('disable_functions') ?: '(vide)');
diag('open_basedir', ini_get('open_basedir') ?: '(vide)');
diag('THUMBNAIL_VIDEO_ENABLED', THUMBNAIL_VIDEO_ENABLED, THUMBNAIL_VIDEO_ENABLED);

echo "\n=== ffmpeg ===\n";
$ffmpeg = data_ffmpeg_binary();
diag('ffmpeg trouve', $ffmpeg ?? 'NON : renseigne THUMBNAIL_FFMPEG', $ffmpeg !== null);
if ($ffmpeg !== null && function_exists('proc_open')) {
    $run = data_video_run([$ffmpeg, '-version'], 10.0);
    diag('ffmpeg se lance', $run === null ? 'NON (proc_open refuse)' : 'code ' . $run['code'], $run !== null && $run['code'] === 0);
    if ($run !== null && $run['stderr'] !== '') {
        echo "   " . trim(substr($run['stderr'], 0, 300)) . "\n";
    }
}
diag('Miniatures video utilisables', data_video_enabled(), data_video_enabled());

echo "\n=== Cache et arriere-plan ===\n";
$cache = data_cache_base_dir();
diag('Dossier cache', $cache);
diag('Cache accessible en ecriture', data_cache_prepare_dir($cache), data_cache_prepare_dir($cache));
$php = data_refresh_php_binary();
diag('Binaire php CLI (arriere-plan)', $php ?? 'introuvable : renseigne CACHE_PHP_BINARY', $php !== null);
diag('Lancement automatique possible', data_refresh_can_spawn(), data_refresh_can_spawn());
diag('Arriere-plan disponible', data_refresh_background_available());

$fails = @glob($cache . '/thumbs/*/*.fail') ?: [];
$thumbs = @glob($cache . '/thumbs/*/*.jpg') ?: [];
$queue = @glob(data_video_queue_dir() . '/*.json') ?: [];
diag('Miniatures video en cache', count($thumbs));
diag('Echecs memorises (24 h)', count($fails), count($fails) === 0);
diag('Travaux en attente', count($queue));

if (!empty($_GET['reset'])) {
    foreach ($fails as $f) {
        @unlink($f);
    }
    echo "   -> " . count($fails) . " echec(s) supprime(s).\n";
}

if (isset($_GET['disk'], $_GET['path'])) {
    echo "\n=== Test sur un film ===\n";
    $file = control_find_requested_file((string) $_GET['disk'], (string) $_GET['path']);
    diag('Fichier trouve', $file ?? 'NON : disque ou chemin incorrect', $file !== null);
    if ($file !== null) {
        diag('Taille', control_format_bytes((float) filesize($file)));
        @set_time_limit(120);
        $start = microtime(true);
        $r = data_get_video_thumbnail($file, 128, true);
        $secs = round(microtime(true) - $start, 1);
        if ($r !== null && ($r['type'] ?? '') === 'file') {
            diag('Creation de la miniature', "reussie en {$secs}s", true);
            diag('Luminosite', round((float) data_video_frame_brightness($r['file']), 1) . ' / 255 (seuil ' . THUMBNAIL_VIDEO_MIN_BRIGHTNESS . ')');
        } else {
            diag('Creation de la miniature', "ECHEC apres {$secs}s", false);
            $d = data_video_duration($file);
            diag('Duree lue par ffmpeg', $d === null ? 'illisible' : round($d) . ' s', $d !== null);
            $try = data_video_run([$ffmpeg ?? 'ffmpeg', '-hide_banner', '-loglevel', 'error', '-nostdin', '-ss', '60', '-i', $file, '-frames:v', '1', '-f', 'null', '-'], 30.0);
            echo "   ffmpeg : " . ($try === null ? 'ne demarre pas' : ($try['timeout'] ? 'delai de 30 s depasse (fichier lent a lire ?)' : (trim(substr($try['stderr'], 0, 400)) ?: 'code ' . $try['code']))) . "\n";
        }
    }
}

echo "\nPense a SUPPRIMER ce fichier du serveur apres usage.\n";
