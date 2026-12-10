<?php

/**
 * Calcul de l'espace réellement utilisé par les fichiers des chemins configurés.
 */

/**
 * Parcourt des dossiers racines et additionne la taille des fichiers.
 *
 * Règles :
 *  - les liens symboliques ne sont pas suivis ni comptés ;
 *  - les hardlinks (même fichier physique) ne sont comptés qu'une fois ;
 *  - sous Linux/macOS, un sous-dossier situé sur un autre volume (point de montage) n'est pas traversé ;
 *  - les éléments illisibles sont ignorés ;
 *  - si la durée maximale est dépassée, le résultat est « incomplet » (bytes = null).
 *
 * @param string[]      $roots   Chemins canoniques, déjà dédoublonnés (voir data_reduce_paths)
 * @param callable|null $onEntry Appelée pour chaque dossier et fichier rencontré : ($racine, $chemin, $estDossier, $stat)
 *                               (sert à construire l'index de recherche pendant le même parcours)
 */
function data_scan_paths(array $roots, float $timeLimit, ?callable $onEntry = null): array
{
    $deadline    = microtime(true) + $timeLimit;
    $bytes       = 0;
    $files       = 0;
    $unreadable  = 0;
    $hardlinks   = [];
    $counter     = 0;
    $isWindows   = data_is_windows();

    foreach ($roots as $root) {
        $rootStat = @stat($root);
        $rootDev  = (!$isWindows && $rootStat !== false) ? $rootStat['dev'] : null;
        $stack    = [$root];

        while ($stack !== []) {
            $dir    = array_pop($stack);
            $handle = @opendir($dir);

            if ($handle === false) {
                $unreadable++;
                continue;
            }

            $prefix = rtrim($dir, '/') . '/';

            while (($entry = readdir($handle)) !== false) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                if ((++$counter % 1000) === 0 && microtime(true) > $deadline) {
                    closedir($handle);
                    return ['bytes' => null, 'files' => $files, 'unreadable' => $unreadable, 'complete' => false];
                }

                $full = $prefix . $entry;
                $stat = @lstat($full);
                if ($stat === false) {
                    $unreadable++;
                    continue;
                }

                $type = $stat['mode'] & 0170000;

                if ($type === 0120000) {            // lien symbolique
                    continue;
                }

                if ($type === 0040000) {            // dossier
                    if ($onEntry !== null) {
                        $onEntry($root, $full, true, $stat);
                    }

                    if ($rootDev === null || $stat['dev'] === $rootDev) {
                        $stack[] = $full;
                    }
                    continue;
                }

                if ($type === 0100000) {            // fichier
                    if ($onEntry !== null) {
                        $onEntry($root, $full, false, $stat);
                    }

                    if ($stat['nlink'] > 1 && $stat['ino'] > 0) {
                        $id = $stat['dev'] . ':' . $stat['ino'];
                        if (isset($hardlinks[$id])) {
                            continue;
                        }
                        $hardlinks[$id] = true;
                    }

                    $bytes += $stat['size'];
                    $files++;
                }
            }

            closedir($handle);

            if (microtime(true) > $deadline) {
                return ['bytes' => null, 'files' => $files, 'unreadable' => $unreadable, 'complete' => false];
            }
        }
    }

    return ['bytes' => $bytes, 'files' => $files, 'unreadable' => $unreadable, 'complete' => true];
}

/**
 * Clé de cache de l'espace utilisé par un ensemble de chemins (indépendante de l'ordre).
 *
 * @param string[] $roots Chemins canoniques déjà dédoublonnés (voir data_reduce_paths)
 */
function data_used_space_key(array $roots): string
{
    $keys = array_map('data_path_compare_key', $roots);
    sort($keys);

    return 'used_space|' . implode('|', $keys);
}

/**
 * Enregistre le résultat d'un parcours dans le cache (avec sa date de calcul).
 */
function data_store_used_space(array $roots, array $result): bool
{
    $result['computed_at'] = time();

    return data_cache_write('used', data_used_space_key($roots), $result);
}

/**
 * Espace utilisé par l'ensemble de chemins donnés, sans double comptage
 * (chemins identiques ou imbriqués fusionnés).
 *
 * Le parcours est long : il est fait en arrière-plan (data/refresh.php), jamais pendant une visite.
 *  - Résultat en cache : retourné tel quel, même s'il est ancien (il est actualisé en arrière-plan).
 *  - Aucun résultat : 'pending' => true (« calcul en cours ») ; l'actualisation a été demandée.
 *  - Seulement si l'arrière-plan est impossible : parcours dans la requête, limité à
 *    STORAGE_SCAN_TIME_LIMIT, et refait quand il a plus de CACHE_REFRESH_INTERVAL secondes.
 *
 * @param string[] $realPaths Chemins canoniques accessibles
 */
function data_get_used_space(array $realPaths): array
{
    $roots = data_reduce_paths($realPaths);
    $entry = data_cache_read('used', data_used_space_key($roots));

    if (data_refresh_background_available()) {
        if ($entry !== null) {
            return $entry['value'];
        }

        // Valeur absente (premier lancement, cache effacé, disque ajouté) : calcul demandé tout de suite, en arrière-plan
        data_refresh_maybe_start(true);

        return ['bytes' => null, 'files' => 0, 'unreadable' => 0, 'complete' => false, 'pending' => true];
    }

    if ($entry !== null && $entry['stored_at'] + data_refresh_interval() >= time()) {
        return $entry['value'];
    }

    @set_time_limit((int) STORAGE_SCAN_TIME_LIMIT + 15);
    $result = data_scan_paths($roots, (float) STORAGE_SCAN_TIME_LIMIT);

    // Un parcours incomplet ne remplace jamais le dernier résultat valide
    if ($result['complete'] || $entry === null) {
        data_store_used_space($roots, $result);
        return $result;
    }

    return $entry['value'];
}
