<?php

/**
 * Miniatures des images : création, stockage dans le cache et nettoyage.
 * Aucune présentation (HTML) ici. Les fichiers d'origine ne sont jamais modifiés.
 */

/**
 * Fonction GD qui sait lire une extension (null si GD ne sait pas la lire).
 */
function data_thumbnail_loader(string $extension): ?string
{
    $loader = match ($extension) {
        'png'         => 'imagecreatefrompng',
        'jpg', 'jpeg' => 'imagecreatefromjpeg',
        'webp'        => 'imagecreatefromwebp',
        'gif'         => 'imagecreatefromgif',
        'bmp'         => 'imagecreatefrombmp',
        default       => null,
    };

    return ($loader !== null && function_exists($loader) && function_exists('imagecreatetruecolor')
        && function_exists('imagecopyresampled')) ? $loader : null;
}

/**
 * Format des miniatures créées : WebP si GD le sait (transparence et bonne qualité),
 * sinon PNG pour les images à transparence, JPEG pour les photos.
 *
 * @return array{0: string, 1: string, 2: string} [format, extension de fichier, type MIME]
 */
function data_thumbnail_format(string $sourceExtension): array
{
    if (function_exists('imagewebp')) {
        return ['webp', 'webp', 'image/webp'];
    }

    return in_array($sourceExtension, ['jpg', 'jpeg'], true)
        ? ['jpeg', 'jpg', 'image/jpeg']
        : ['png', 'png', 'image/png'];
}

/**
 * Chemin de la miniature d'une image à une taille donnée. Il dépend du chemin, de la date et de la
 * taille du fichier : une image modifiée obtient automatiquement une nouvelle miniature.
 */
function data_thumbnail_path(string $realFile, int $mtime, int $bytes, int $size, string $fileExtension): string
{
    $hash = hash('sha256', data_path_compare_key($realFile) . '|' . $mtime . '|' . $bytes . '|' . $size . '|' . $fileExtension);

    return data_cache_base_dir() . '/thumbs/' . substr($hash, 0, 2) . '/' . $hash . '.' . $fileExtension;
}

/**
 * Mémoire PHP encore disponible, en octets (null = illimitée).
 */
function data_memory_available(): ?int
{
    $limit = trim((string) ini_get('memory_limit'));
    if ($limit === '' || $limit === '-1') {
        return null;
    }

    $value = (int) $limit;
    $unit  = strtolower(substr($limit, -1));
    $value *= match ($unit) {
        'g'     => 1024 ** 3,
        'm'     => 1024 ** 2,
        'k'     => 1024,
        default => 1,
    };

    return max(0, $value - memory_get_usage(true));
}

/**
 * Applique l'orientation EXIF d'une photo (les appareils photo enregistrent souvent l'image couchée).
 * Sans cela, la miniature serait tournée par rapport à l'image affichée par le navigateur.
 */
function data_thumbnail_apply_orientation(\GdImage $image, string $file): \GdImage
{
    if (!function_exists('exif_read_data')) {
        return $image;
    }

    $exif        = @exif_read_data($file, 'IFD0');
    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

    // Miroir éventuel (2, 4, 5, 7) puis rotation (3 : 180°, 5 et 6 : 90° horaire, 7 et 8 : 90° anti-horaire)
    if (in_array($orientation, [2, 5], true)) {
        imageflip($image, IMG_FLIP_HORIZONTAL);
    } elseif (in_array($orientation, [4, 7], true)) {
        imageflip($image, IMG_FLIP_VERTICAL);
    }

    $angle = match ($orientation) {
        3       => 180,
        5, 6    => -90,
        7, 8    => 90,
        default => 0,
    };

    if ($angle !== 0) {
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated !== false) {
            return $rotated;
        }
    }

    return $image;
}

/**
 * Crée la miniature d'une image (côté le plus long = $size, proportions conservées, transparence gardée).
 * Retourne false en cas d'échec (image illisible, trop lourde pour la mémoire, écriture impossible).
 */
function data_thumbnail_generate(string $realFile, string $extension, int $width, int $height, int $size, string $target): bool
{
    $loader = data_thumbnail_loader($extension);
    if ($loader === null) {
        return false;
    }

    // Une image décompressée occupe ~4 octets par pixel (+ marge) : refusée si elle ne tient pas en mémoire
    $available = data_memory_available();
    if ($width * $height > THUMBNAIL_MAX_PIXELS || ($available !== null && $width * $height * 5 > $available)) {
        return false;
    }

    $source = @$loader($realFile);
    if ($source === false) {
        return false;
    }

    $isJpeg = in_array($extension, ['jpg', 'jpeg'], true);
    if ($isJpeg) {
        $source = data_thumbnail_apply_orientation($source, $realFile);
    }

    $sourceWidth  = imagesx($source);
    $sourceHeight = imagesy($source);
    $scale        = $size / max($sourceWidth, $sourceHeight);
    $newWidth     = max(1, (int) round($sourceWidth * $scale));
    $newHeight    = max(1, (int) round($sourceHeight * $scale));

    $thumb = imagecreatetruecolor($newWidth, $newHeight);
    if ($thumb === false) {
        return false;
    }

    // Fond transparent : la transparence des PNG et WebP est conservée
    imagealphablending($thumb, false);
    imagesavealpha($thumb, true);
    imagefill($thumb, 0, 0, (int) imagecolorallocatealpha($thumb, 0, 0, 0, 127));

    // Réduction par moyenne des pixels d'origine (pas de crénelage, contrairement à une simple sélection)
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $sourceWidth, $sourceHeight);

    [$format] = data_thumbnail_format($extension);
    $dir      = dirname($target);
    if (!data_cache_prepare_dir($dir)) {
        return false;
    }

    $tmp = @tempnam($dir, 'tmp_');
    if ($tmp === false) {
        return false;
    }

    $saved = match ($format) {
        'webp'  => @imagewebp($thumb, $tmp, THUMBNAIL_QUALITY),
        'jpeg'  => @imagejpeg($thumb, $tmp, THUMBNAIL_QUALITY),
        default => @imagepng($thumb, $tmp, 6),
    };

    if (!$saved || !@rename($tmp, $target)) {
        @unlink($tmp);
        return false;
    }

    @chmod($target, 0600);

    return true;
}

/**
 * Miniature d'une image.
 *
 * Retourne :
 *  - ['type' => 'file', 'file' => chemin, 'mime' => ..., 'key' => ..., 'created' => true si créée à cet appel] : miniature prête ;
 *  - ['type' => 'original'] : envoyer l'image telle quelle (image déjà plus petite que la miniature,
 *    qui ne doit jamais être agrandie ni retraitée ; ou GD indisponible) ;
 *  - null : pas de miniature possible (image illisible ou trop lourde) : l'icône classique sera utilisée.
 */
function data_get_thumbnail(string $realFile, int $size): ?array
{
    $extension = data_get_file_extension($realFile) ?? '';
    $loader    = data_thumbnail_loader($extension);

    if ($loader === null) {
        return ['type' => 'original'];
    }

    clearstatcache(true, $realFile);
    $mtime = @filemtime($realFile);
    $bytes = @filesize($realFile);
    $dims  = @getimagesize($realFile); // lit seulement l'en-tête du fichier

    if ($mtime === false || $bytes === false || $dims === false || $dims[0] < 1 || $dims[1] < 1) {
        return null;
    }

    if (max($dims[0], $dims[1]) <= $size) {
        return ['type' => 'original'];
    }

    [, $fileExtension, $mime] = data_thumbnail_format($extension);
    $target = data_thumbnail_path($realFile, $mtime, $bytes, $size, $fileExtension);
    $result = ['type' => 'file', 'file' => $target, 'mime' => $mime, 'key' => basename($target)];

    if (is_file($target)) {
        // Date d'utilisation (sert au nettoyage des miniatures abandonnées) : mise à jour au plus 1 fois par jour
        if (@filemtime($target) < time() - 86400) {
            @touch($target);
        }

        return $result;
    }

    if (data_thumbnail_generate($realFile, $extension, $dims[0], $dims[1], $size, $target)) {
        $result['created'] = true;
        return $result;
    }

    // Échec : une petite image (ex : WebP animé que GD ne lit pas) reste affichable telle quelle
    return $bytes <= 5 * 1024 * 1024 ? ['type' => 'original'] : null;
}

// ---------------------------------------------------------------------------------------------
// Miniatures des vidéos (image au hasard extraite par ffmpeg)
// ---------------------------------------------------------------------------------------------

/**
 * Cette extension est-elle une vidéo dont on fait une miniature ?
 */
function data_is_video_extension(?string $extension): bool
{
    return $extension !== null && in_array($extension, THUMBNAIL_VIDEO_TYPES, true);
}

/**
 * Chemin de ffmpeg (null si introuvable).
 */
function data_ffmpeg_binary(): ?string
{
    static $binary = false;

    if ($binary !== false) {
        return $binary;
    }

    $name = data_is_windows() ? 'ffmpeg.exe' : 'ffmpeg';

    if (THUMBNAIL_FFMPEG !== '') {
        return $binary = (is_file(THUMBNAIL_FFMPEG) ? THUMBNAIL_FFMPEG : null);
    }

    $dirs = explode(PATH_SEPARATOR, (string) getenv('PATH'));
    if (data_is_windows()) {
        array_push($dirs, 'C:/ffmpeg/bin', 'C:/Program Files/ffmpeg/bin', 'C:/Program Files (x86)/ffmpeg/bin', ROOT_PATH . '/bin');
    } else {
        array_push($dirs, '/usr/local/bin', '/usr/bin', '/opt/homebrew/bin');
    }

    foreach ($dirs as $dir) {
        $candidate = rtrim($dir, '/\\') . '/' . $name;
        if ($dir !== '' && @is_file($candidate)) {
            return $binary = $candidate;
        }
    }

    return $binary = null;
}

/**
 * Les miniatures de vidéos sont-elles utilisables sur ce serveur ?
 */
function data_video_enabled(): bool
{
    static $enabled = null;

    return $enabled ??= THUMBNAIL_VIDEO_ENABLED && function_exists('proc_open') && data_ffmpeg_binary() !== null;
}

/**
 * Exécute un programme (sans shell) avec une durée maximale.
 *
 * @return array{code: int, stderr: string, timeout: bool}|null null si le programme ne démarre pas
 */
function data_video_run(array $command, float $timeout): ?array
{
    $process = @proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        return null;
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $deadline = microtime(true) + $timeout;
    $stderr   = '';
    $code     = -1;
    $timedOut = false;

    while (true) {
        stream_get_contents($pipes[1]); // sortie standard inutile : lue pour ne jamais bloquer le programme
        $stderr .= (string) stream_get_contents($pipes[2]);
        $stderr  = substr($stderr, -65536);

        $status = proc_get_status($process);
        if (!$status['running']) {
            $code = (int) $status['exitcode'];
            break;
        }

        if (microtime(true) > $deadline) {
            $timedOut = true;
            proc_terminate($process);
            usleep(200000);
            break;
        }

        usleep(15000);
    }

    $stderr .= (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);

    return ['code' => $code, 'stderr' => $stderr, 'timeout' => $timedOut];
}

/**
 * Durée d'une vidéo en secondes (null si ffmpeg ne la donne pas).
 */
function data_video_duration(string $file): ?float
{
    $result = data_video_run([data_ffmpeg_binary(), '-hide_banner', '-nostdin', '-i', $file], 10.0);

    if ($result !== null && preg_match('/Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)/', $result['stderr'], $m) === 1) {
        return (int) $m[1] * 3600 + (int) $m[2] * 60 + (float) $m[3];
    }

    return null;
}

/**
 * Extrait une image à l'instant donné, déjà réduite (côté le plus long = $size au maximum, jamais agrandie).
 * La vidéo n'est jamais décodée en pleine taille par PHP : ffmpeg ne produit que la petite image.
 */
function data_video_extract_frame(string $file, float $seconds, int $size, string $output): bool
{
    $filter = "scale=w='min($size,iw)':h='min($size,ih)':force_original_aspect_ratio=decrease";

    $result = data_video_run([
        data_ffmpeg_binary(), '-hide_banner', '-loglevel', 'error', '-nostdin', '-y',
        '-ss', sprintf('%.3f', max(0.0, $seconds)), '-i', $file,   // -ss avant -i : saut direct, sans lire tout le début
        '-frames:v', '1', '-an', '-sn', '-vf', $filter,
        '-pix_fmt', 'yuvj420p', '-q:v', '4', '-f', 'mjpeg', $output,
    ], (float) THUMBNAIL_VIDEO_TIMEOUT);

    clearstatcache(true, $output);

    return $result !== null && $result['code'] === 0 && (int) @filesize($output) > 0;
}

/**
 * Luminosité moyenne (0 à 255) d'une image JPEG, pour écarter les images noires (null si GD absent).
 */
function data_video_frame_brightness(string $jpeg): ?float
{
    if (!function_exists('imagecreatefromjpeg')) {
        return null;
    }

    $image = @imagecreatefromjpeg($jpeg);
    if ($image === false) {
        return null;
    }

    $width  = imagesx($image);
    $height = imagesy($image);
    $sum    = 0.0;
    $count  = 0;

    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $rgb    = imagecolorat($image, (int) (($x + 0.5) * $width / 8), (int) (($y + 0.5) * $height / 8));
            $sum   += 0.299 * (($rgb >> 16) & 255) + 0.587 * (($rgb >> 8) & 255) + 0.114 * ($rgb & 255);
            $count++;
        }
    }

    return $sum / $count;
}

/**
 * Crée la miniature d'une vidéo : une image prise au hasard dans la zone THUMBNAIL_VIDEO_RANGE.
 * Jusqu'à THUMBNAIL_VIDEO_ATTEMPTS essais si l'image est trop sombre ; on garde alors la plus claire.
 */
function data_video_generate(string $file, int $size, string $target): bool
{
    $dir = dirname($target);
    if (!data_cache_prepare_dir($dir)) {
        return false;
    }

    $duration = data_video_duration($file);
    [$low, $high] = THUMBNAIL_VIDEO_RANGE;

    $best       = null;
    $bestLevel  = -1.0;

    for ($attempt = 0; $attempt < THUMBNAIL_VIDEO_ATTEMPTS; $attempt++) {
        if ($duration !== null && $duration > 1.0) {
            $seconds = $duration * ($low + (random_int(0, 10000) / 10000) * ($high - $low));
        } else {
            $seconds = $attempt === 0 && $duration === null ? 10.0 : 0.0; // durée inconnue ou très courte
        }

        $tmp = @tempnam($dir, 'tmp_');
        if ($tmp === false) {
            break;
        }

        if (!data_video_extract_frame($file, $seconds, $size, $tmp)) {
            @unlink($tmp);
            if ($duration === null && $attempt === 0) {
                continue; // 10 s dépassent peut-être la fin : nouvel essai sur la première image
            }
            if ($seconds === 0.0) {
                break;
            }
            continue;
        }

        $level = data_video_frame_brightness($tmp);
        if ($level === null || $level >= THUMBNAIL_VIDEO_MIN_BRIGHTNESS) {
            if ($best !== null) {
                @unlink($best);
            }
            $best = $tmp;
            break;
        }

        if ($level > $bestLevel) { // image sombre : gardée seulement si c'est la meilleure jusqu'ici
            if ($best !== null) {
                @unlink($best);
            }
            $best      = $tmp;
            $bestLevel = $level;
        } else {
            @unlink($tmp);
        }
    }

    if ($best === null) {
        return false;
    }

    if (!@rename($best, $target)) {
        @unlink($best);
        return false;
    }

    @chmod($target, 0600);

    return true;
}

function data_video_thumbnail_path(string $realFile, int $mtime, int $bytes, int $size, string $extension = 'jpg'): string
{
    $hash = hash('sha256', data_path_compare_key($realFile) . '|' . $mtime . '|' . $bytes . '|' . $size . '|video');

    return data_cache_base_dir() . '/thumbs/' . substr($hash, 0, 2) . '/' . $hash . '.' . $extension;
}

function data_video_queue_dir(): string
{
    return data_cache_base_dir() . '/thumbs-queue';
}

/**
 * Verrou du générateur en arrière-plan : un seul à la fois. Retourne la ressource du verrou, ou null s'il tourne déjà.
 *
 * @return resource|null
 */
function data_video_worker_acquire()
{
    if (!data_cache_prepare_dir(data_video_queue_dir())) {
        return null;
    }

    $handle = @fopen(data_video_queue_dir() . '/worker.lock', 'c');
    if ($handle === false) {
        return null;
    }

    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);
        return null;
    }

    return $handle;
}

/**
 * Demande la création d'une miniature de vidéo en arrière-plan (sans bloquer la page) et
 * s'assure que le générateur tourne. Retourne false si l'arrière-plan est impossible.
 */
function data_video_enqueue(string $realFile, int $size, string $target): bool
{
    if (!data_refresh_background_available() || !data_cache_prepare_dir(data_video_queue_dir())) {
        return false;
    }

    $job = data_video_queue_dir() . '/' . basename($target, '.jpg') . '.json';
    if (!is_file($job)) {
        data_cache_write_atomic($job, json_encode(['file' => $realFile, 'size' => $size], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    // Le générateur est-il déjà actif ? (verrou pris = oui)
    $lock = data_video_worker_acquire();
    if ($lock !== null) {
        flock($lock, LOCK_UN);
        fclose($lock);

        return data_refresh_spawn(false, 'thumb_worker.php');
    }

    return true;
}

/**
 * Miniature d'une vidéo.
 *
 * Retourne :
 *  - ['type' => 'file', 'file' => ..., 'mime' => 'image/jpeg', 'key' => ..., 'created' => bool] : prête ;
 *  - ['type' => 'pending'] : demandée, le générateur d'arrière-plan s'en occupe (réessayer dans quelques secondes) ;
 *  - null : impossible (ffmpeg absent, vidéo illisible) : l'icône classique est gardée.
 *
 * $now = true : création immédiate dans ce processus (générateur d'arrière-plan, actualisation du cache).
 */
function data_get_video_thumbnail(string $realFile, int $size, bool $now = false): ?array
{
    if (!data_video_enabled()) {
        return null;
    }

    clearstatcache(true, $realFile);
    $mtime = @filemtime($realFile);
    $bytes = @filesize($realFile);
    if ($mtime === false || $bytes === false) {
        return null;
    }

    $target = data_video_thumbnail_path($realFile, $mtime, $bytes, $size);
    $failed = data_video_thumbnail_path($realFile, $mtime, $bytes, $size, 'fail');
    $result = ['type' => 'file', 'file' => $target, 'mime' => 'image/jpeg', 'key' => basename($target)];

    if (is_file($target)) {
        if (@filemtime($target) < time() - 86400) {
            @touch($target); // date d'utilisation (nettoyage des miniatures abandonnées)
        }

        return $result;
    }

    // Échec récent : on ne recommence pas à chaque visite (réessai le lendemain)
    if (is_file($failed) && @filemtime($failed) > time() - 86400) {
        return null;
    }

    if (!$now) {
        if (data_video_enqueue($realFile, $size, $target)) {
            return ['type' => 'pending'];
        }

        // Arrière-plan impossible : création dans la requête, une seule à la fois sur le serveur
        $guard = data_video_worker_acquire();
        if ($guard === null) {
            return ['type' => 'pending'];
        }

        try {
            return data_get_video_thumbnail($realFile, $size, true);
        } finally {
            flock($guard, LOCK_UN);
            fclose($guard);
        }
    }

    if (data_video_generate($realFile, $size, $target)) {
        $result['created'] = true;

        return $result;
    }

    if (data_cache_prepare_dir(dirname($failed))) {
        @file_put_contents($failed, '1');
        @chmod($failed, 0600);
    }

    return null;
}

/**
 * Supprime les miniatures non utilisées depuis THUMBNAIL_RETENTION secondes et les fichiers
 * temporaires abandonnés. Retourne le nombre de fichiers supprimés.
 */
function data_thumbnail_prune(): int
{
    $root    = data_cache_base_dir() . '/thumbs';
    $removed = 0;

    foreach (@scandir($root) ?: [] as $sub) {
        if (preg_match('/^[0-9a-f]{2}$/', $sub) !== 1) {
            continue;
        }

        foreach (@scandir($root . '/' . $sub) ?: [] as $name) {
            $file = $root . '/' . $sub . '/' . $name;
            if (!is_file($file)) {
                continue;
            }

            $age = time() - (int) @filemtime($file);
            if (($age > THUMBNAIL_RETENTION && preg_match('/^[0-9a-f]{64}\.(webp|png|jpg)$/', $name) === 1)
                || ($age > 86400 && preg_match('/^[0-9a-f]{64}\.fail$/', $name) === 1)
                || (str_starts_with($name, 'tmp_') && $age > 3600)) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }
    }

    // Demandes de miniatures de vidéos restées sans réponse (générateur arrêté, vidéo supprimée)
    foreach (@glob(data_video_queue_dir() . '/*.json') ?: [] as $job) {
        if (time() - (int) @filemtime($job) > 3600 && @unlink($job)) {
            $removed++;
        }
    }

    return $removed;
}
