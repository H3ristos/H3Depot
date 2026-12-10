<?php

/**
 * Actualisation du cache en arrière-plan.
 *
 * Qui fait le travail : le script bin/cache_worker.php (processus PHP séparé, sans limite de durée
 * liée à une requête web). Il peut être lancé par une tâche planifiée, en continu (--daemon), ou
 * automatiquement par une visite quand le cache est absent ou périmé (CACHE_AUTO_START) : la visite
 * ne l'attend jamais.
 *
 * Garanties :
 *  - un seul calcul à la fois (verrou flock : un second worker s'arrête aussitôt) ;
 *  - le cache existant reste utilisé pendant la mise à jour (écritures atomiques) ;
 *  - en cas d'erreur ou de parcours incomplet, la dernière valeur valide est conservée.
 */

// Délai minimal entre deux lancements automatiques depuis les visites (évite d'en lancer à chaque page)
const REFRESH_RETRY_DELAY = 120;

function data_refresh_interval(): int
{
    return max(10, (int) CACHE_REFRESH_INTERVAL);
}

function data_refresh_state_file(): string
{
    return data_cache_base_dir() . '/state.json';
}

/**
 * État de l'actualisation : last_success, last_attempt, last_start (timestamps ou null),
 * last_error, duration, report. Lu une fois par requête (use $reload pour relire).
 */
function data_refresh_read_state(bool $reload = false): array
{
    static $state = null;

    if ($state !== null && !$reload) {
        return $state;
    }

    $state = ['last_success' => null, 'last_attempt' => null, 'last_start' => null, 'last_error' => null,
              'duration' => null, 'report' => null];

    $raw     = @file_get_contents(data_refresh_state_file());
    $decoded = $raw === false ? null : json_decode($raw, true);

    if (is_array($decoded)) {
        foreach (array_keys($state) as $key) {
            if (array_key_exists($key, $decoded)) {
                $state[$key] = $decoded[$key];
            }
        }
    }

    return $state;
}

/**
 * Modifie quelques champs de l'état (les autres sont conservés).
 */
function data_refresh_write_state(array $changes): bool
{
    $state = array_merge(data_refresh_read_state(true), $changes);
    $json  = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $saved = $json !== false && data_cache_write_atomic(data_refresh_state_file(), $json);

    data_refresh_read_state(true);

    return $saved;
}

function data_refresh_is_due(array $state): bool
{
    $last = $state['last_success'];

    return !is_int($last) || time() - $last >= data_refresh_interval();
}

/**
 * Ouvre le verrou de l'actualisation. Retourne la ressource si le verrou est obtenu
 * (personne d'autre ne calcule), null s'il est déjà tenu ou si le cache est inaccessible.
 *
 * @return resource|null
 */
function data_refresh_acquire_lock()
{
    if (!data_cache_prepare_dir(data_cache_base_dir())) {
        return null;
    }

    $handle = @fopen(data_cache_base_dir() . '/refresh.lock', 'c');
    if ($handle === false) {
        return null;
    }

    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);
        return null;
    }

    return $handle;
}

function data_refresh_release_lock($handle): void
{
    flock($handle, LOCK_UN);
    fclose($handle);
}

function data_refresh_is_running(): bool
{
    $handle = data_refresh_acquire_lock();
    if ($handle === null) {
        return is_dir(data_cache_base_dir()); // verrou tenu par un worker en cours de calcul
    }

    data_refresh_release_lock($handle);

    return false;
}

/**
 * Exécutable PHP (CLI) pour lancer le worker, ou null s'il est introuvable.
 * Sous Apache ou PHP-FPM, PHP_BINARY désigne le serveur et non « php » : on cherche à côté.
 */
function data_refresh_php_binary(): ?string
{
    if (CACHE_PHP_BINARY !== '') {
        return is_file(CACHE_PHP_BINARY) ? CACHE_PHP_BINARY : null;
    }

    if ((PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server') && PHP_BINARY !== '' && is_file(PHP_BINARY)) {
        return PHP_BINARY;
    }

    $candidate = rtrim(PHP_BINDIR, '/\\') . DIRECTORY_SEPARATOR . (data_is_windows() ? 'php.exe' : 'php');

    return is_file($candidate) ? $candidate : null;
}

/**
 * Le lancement du worker par une visite est-il possible sur ce serveur ?
 */
function data_refresh_can_spawn(): bool
{
    if (!CACHE_AUTO_START || data_refresh_php_binary() === null) {
        return false;
    }

    return function_exists(data_is_windows() ? 'popen' : 'exec');
}

/**
 * Lance bin/cache_worker.php en arrière-plan, détaché de la requête (la page n'attend pas).
 * La commande n'est composée que de valeurs de configuration : rien ne vient du visiteur.
 */
function data_refresh_spawn(bool $force = false, string $worker = 'cache_worker.php'): bool
{
    $php    = data_refresh_php_binary();
    $script = ROOT_PATH . '/bin/' . $worker;

    if ($php === null || !is_file($script)) {
        return false;
    }

    if (data_is_windows()) {
        if (preg_match('/["%!^&|<>]/', $php . $script) === 1) {
            error_log('Depot : chemin incompatible avec le lancement automatique de l\'actualisation.');
            return false;
        }

        $handle = @popen('start "" /B "' . $php . '" "' . $script . '"' . ($force ? ' --force' : '') . ' > NUL 2>&1', 'r');
        if ($handle === false) {
            return false;
        }
        pclose($handle);

        return true;
    }

    @exec(escapeshellarg($php) . ' ' . escapeshellarg($script) . ($force ? ' --force' : '') . ' > /dev/null 2>&1 &', $output, $code);

    return $code === 0;
}

/**
 * L'actualisation se fait-elle en arrière-plan sur ce serveur ? Si oui, les visites ne calculent
 * jamais rien de long ; si non (lancement impossible), repli sur un calcul dans la requête.
 */
function data_refresh_background_available(): bool
{
    static $available = null;

    if ($available !== null) {
        return $available;
    }

    if (!data_cache_prepare_dir(data_cache_base_dir())) {
        return $available = false; // cache inaccessible : rien ne peut être conservé
    }

    $state = data_refresh_read_state();

    // Un worker a déjà tourné (tâche planifiée, --daemon ou lancement automatique) : il fonctionne
    if (is_int($state['last_start']) && time() - $state['last_start'] < 3 * max(data_refresh_interval(), 3600)) {
        return $available = true;
    }

    if (!data_refresh_can_spawn()) {
        return $available = data_refresh_is_running();
    }

    // Lancement tenté il y a longtemps mais le worker n'a jamais démarré : le lancement ne marche pas ici
    $attempt = $state['last_attempt'];
    if (is_int($attempt) && time() - $attempt > 180 && (int) $state['last_start'] < $attempt && !data_refresh_is_running()) {
        error_log('Depot : l\'actualisation du cache en arrière-plan ne démarre pas (voir config/cache.php).');
        return $available = false;
    }

    return $available = true;
}

/**
 * Lance l'actualisation en arrière-plan si elle est due et qu'aucune n'est en cours.
 * Ne bloque jamais : au pire, une visite lance un worker de trop, qui s'arrête aussitôt (verrou).
 *
 * @param bool $force true : sans attendre l'échéance (une donnée affichée manque dans le cache,
 *                    par exemple un disque ajouté à la configuration) ; la limite de fréquence reste appliquée
 */
function data_refresh_maybe_start(bool $force = false): void
{
    if (!CACHE_AUTO_START || !data_refresh_can_spawn() || !data_cache_prepare_dir(data_cache_base_dir())) {
        return;
    }

    $state = data_refresh_read_state();

    if (!$force && !data_refresh_is_due($state)) {
        return;
    }

    if (is_int($state['last_attempt']) && time() - $state['last_attempt'] < min(REFRESH_RETRY_DELAY, data_refresh_interval())) {
        return;
    }

    if (data_refresh_is_running()) {
        return;
    }

    data_refresh_write_state(['last_attempt' => time()]);
    data_refresh_spawn($force);
}

// ---------------------------------------------------------------------------------------------
// Tâche d'actualisation (exécutée par bin/cache_worker.php)
// ---------------------------------------------------------------------------------------------

/**
 * Ensembles de chemins dont l'espace utilisé est affiché : chaque disque virtuel (ses emplacements
 * accessibles) et chaque dossier d'accès rapide.
 *
 * @return array[] Liste de ['roots' => chemins canoniques (dédoublonnés), 'disk' => id du disque ou null]
 */
function data_refresh_used_space_targets(): array
{
    $targets = [];

    foreach (data_get_disks() as $disk) {
        $reals = array_column(array_filter(
            data_get_disk_info($disk)['paths'],
            fn(array $path): bool => $path['status'] === 'ok'
        ), 'real');

        if ($reals !== []) {
            $targets[] = ['roots' => data_reduce_paths($reals), 'disk' => $disk['id']];
        }
    }

    foreach (data_get_quick_access() as $entry) {
        $directories = data_get_quick_access_directories($entry);
        if ($directories !== []) {
            $targets[] = ['roots' => data_reduce_paths($directories), 'disk' => null];
        }
    }

    return $targets;
}

/**
 * Recalcule l'espace utilisé de tous les disques et dossiers d'accès rapide.
 * Un parcours incomplet ou en erreur ne remplace pas la dernière valeur valide.
 */
function data_refresh_used_space(array &$report): void
{
    $report['used_space'] = ['updated' => 0, 'kept' => 0];
    $report['index']      = ['disks' => 0, 'entries' => 0, 'kept' => 0];

    foreach (data_refresh_used_space_targets() as $target) {
        $roots  = $target['roots'];
        $writer = $target['disk'] === null ? null : data_index_begin($target['disk']);

        try {
            // Le même parcours calcule l'espace utilisé et construit l'index de recherche du disque
            $onEntry = $writer === null ? null : static function (string $root, string $full, bool $isDir, array $stat) use (&$writer): void {
                data_index_write($writer, $root, $full, $isDir, $stat);
            };

            $result = data_scan_paths($roots, (float) CACHE_SCAN_TIME_LIMIT, $onEntry);
            $old    = data_cache_read('used', data_used_space_key($roots));

            if ($writer !== null) {
                if ($result['complete'] && data_index_commit($writer)) {
                    $report['index']['disks']++;
                    $report['index']['entries'] += $writer['count'];
                } else {
                    data_index_abort($writer); // parcours incomplet : l'ancien index reste en place
                    $report['index']['kept']++;
                }
            }

            if ($result['complete']) {
                data_store_used_space($roots, $result);
                $report['used_space']['updated']++;
            } else {
                // Incomplet : on garde l'ancienne valeur ; sans ancienne valeur, on note l'échec (« Indisponible »)
                if ($old === null) {
                    data_store_used_space($roots, $result);
                }
                $report['used_space']['kept']++;
            }
        } catch (\Throwable $error) {
            if ($writer !== null) {
                data_index_abort($writer);
            }
            $report['errors'][] = 'Espace utilisé : ' . $error->getMessage();
            $report['used_space']['kept']++;
        }
    }
}

/**
 * Premier chemin réel d'un fichier parmi les dossiers d'une liste (comme data_find_file).
 *
 * @param string[] $directories
 */
function data_refresh_locate_file(array $directories, string $name): ?string
{
    foreach ($directories as $directory) {
        $candidate = rtrim($directory, '/') . '/' . $name;
        if (is_file($candidate)) {
            return $candidate;
        }
    }

    return null;
}

/**
 * Relit les dossiers du cache (ceux qui ont été consultés), retire les dossiers abandonnés ou
 * disparus et prépare à l'avance des miniatures (dans la limite de THUMBNAIL_PREGENERATE_*).
 */
function data_refresh_directories(array &$report): void
{
    $report['directories'] = ['updated' => 0, 'removed' => 0, 'kept' => 0];
    $report['thumbnails']  = 0;

    $files = data_cache_list('dirs');
    $items = [];

    foreach ($files as $file) {
        $entry = data_cache_read_file($file);
        $value = $entry['value'] ?? null;

        if (!is_array($value) || !is_array($value['dirs'] ?? null) || !is_int($value['limit'] ?? null)) {
            @unlink($file); // entrée invalide
            $report['directories']['removed']++;
            continue;
        }

        $items[] = ['file' => $file, 'value' => $value, 'accessed' => (int) ($value['accessed_at'] ?? 0)];
    }

    // Les plus récemment consultés d'abord ; les plus anciens au-delà du maximum sont retirés
    usort($items, fn(array $a, array $b): int => $b['accessed'] <=> $a['accessed']);

    $deadline  = microtime(true) + THUMBNAIL_PREGENERATE_TIME;
    $remaining      = THUMBNAIL_PREGENERATE_LIMIT;
    $videoRemaining = THUMBNAIL_VIDEO_PREGENERATE_LIMIT;
    $size      = THUMBNAIL_MODE_SIZES[EXPLORER_DEFAULTS['view_mode']] ?? 64;

    foreach ($items as $index => $item) {
        $directories = array_values(array_filter($item['value']['dirs'], 'is_string'));
        $tooOld      = $item['accessed'] < time() - CACHE_DIRECTORY_RETENTION;
        $alive       = $directories !== [] && array_filter($directories, 'is_dir') === $directories;

        if ($tooOld || $index >= CACHE_MAX_DIRECTORIES || !$alive) {
            @unlink($item['file']);
            $report['directories']['removed']++;
            continue;
        }

        try {
            $listing = data_list_directory_entries($directories, $item['value']['limit']);

            if ($listing['errors'] > 0) {
                $report['directories']['kept']++; // dossier illisible : on garde la dernière liste valide
                continue;
            }

            data_store_directory_listing($directories, $item['value']['limit'], $listing, $item['accessed']);
            $report['directories']['updated']++;

            // Miniatures préparées à l'avance (sinon créées à la première demande)
            foreach ($listing['entries'] as $entry) {
                if (microtime(true) > $deadline || ($remaining <= 0 && $videoRemaining <= 0)) {
                    break;
                }

                if ($entry['is_dir']) {
                    continue;
                }

                $extension = data_get_file_extension($entry['name']);
                $isImage   = in_array($extension, THUMBNAIL_TYPES, true);
                $isVideo   = data_is_video_extension($extension) && data_video_enabled();

                if (($isImage && $remaining <= 0) || ($isVideo && $videoRemaining <= 0) || (!$isImage && !$isVideo)) {
                    continue;
                }

                // Seules les miniatures réellement créées entament le quota (les existantes ne coûtent presque rien)
                $real = data_refresh_locate_file($directories, $entry['name']);
                if ($real === null) {
                    continue;
                }

                $thumbnail = $isVideo ? data_get_video_thumbnail($real, $size, true) : data_get_thumbnail($real, $size);
                if ($thumbnail !== null && ($thumbnail['created'] ?? false)) {
                    $report['thumbnails']++;
                    $isVideo ? $videoRemaining-- : $remaining--;
                }
            }
        } catch (\Throwable $error) {
            $report['errors'][] = 'Dossier : ' . $error->getMessage();
            $report['directories']['kept']++;
        }
    }
}

/**
 * Actualise tout le cache. Le verrou doit être tenu par l'appelant.
 * Retourne le rapport (compteurs et erreurs) ; les erreurs isolées n'interrompent pas le reste.
 */
function data_refresh_run(): array
{
    $report = ['errors' => []];

    data_refresh_used_space($report);
    data_refresh_directories($report);

    $report['thumbnails_removed'] = data_thumbnail_prune();

    return $report;
}
