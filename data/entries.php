<?php

/**
 * Contenu des dossiers : liste des fichiers et sous-dossiers.
 * Aucune présentation (HTML) ici.
 */

/**
 * Nom d'élément en UTF-8 (certains systèmes Windows renvoient l'encodage ANSI).
 */
function data_name_to_utf8(string $name): string
{
    if (preg_match('//u', $name) === 1) {
        return $name;
    }

    if (function_exists('mb_convert_encoding')) {
        return data_convert_encoding($name, 'UTF-8', 'Windows-1252');
    }

    return $name;
}

/**
 * Liste le contenu direct de plusieurs dossiers (un disque virtuel peut en avoir plusieurs).
 *
 * Chaque élément : name, is_dir, size (octets, null pour un dossier), modified (timestamp),
 * hidden et system (attributs Windows, voir data/attributes.php).
 * Aucun élément n'est écarté ici, même masqué : le filtrage se fait à l'affichage (control/explorer.php),
 * ce qui permet de réafficher les éléments masqués sans relire le disque.
 * Les liens symboliques et les éléments illisibles sont ignorés.
 * Un même nom présent dans deux dossiers n'est listé qu'une fois.
 *
 * @param string[] $directories Chemins canoniques de dossiers accessibles
 * @return array{entries: array[], truncated: bool, errors: int} errors : nombre de dossiers illisibles
 */
function data_list_directory_entries(array $directories, int $limit): array
{
    $entries   = [];
    $seen      = [];
    $truncated = false;
    $errors    = 0;

    foreach ($directories as $directory) {
        $names = @scandir($directory);
        if ($names === false) {
            error_log('Depot : dossier illisible lors du listage.');
            $errors++;
            continue;
        }

        $prefix = rtrim($directory, '/') . '/';
        $first  = count($entries); // les éléments de ce dossier commencent ici

        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $stat = @lstat($prefix . $name);
            if ($stat === false) {
                continue;
            }

            $type  = $stat['mode'] & 0170000;
            $isDir = $type === 0040000;
            if (!$isDir && $type !== 0100000) {
                continue; // lien symbolique ou fichier spécial
            }

            $name = data_name_to_utf8($name);
            $key  = ($isDir ? 'd|' : 'f|') . (data_is_windows() ? strtolower($name) : $name);
            if (isset($seen[$key])) {
                continue;
            }

            if (count($entries) >= $limit) {
                $truncated = true;
                break;
            }

            $seen[$key] = true;
            $entries[]  = [
                'name'     => $name,
                'is_dir'   => $isDir,
                'size'     => $isDir ? null : (int) $stat['size'],
                'modified' => (int) $stat['mtime'],
                'hidden'   => false,
                'system'   => false,
            ];
        }

        // Attributs « masqué » / « système » des éléments de ce dossier (une seule lecture par dossier)
        $added = array_slice($entries, $first);
        if ($added !== []) {
            $attributes = data_get_entry_attributes($directory, array_column($added, 'name'));

            foreach ($added as $offset => $item) {
                $entries[$first + $offset]['hidden'] = $attributes[$item['name']]['hidden'] ?? false;
                $entries[$first + $offset]['system'] = $attributes[$item['name']]['system'] ?? false;
            }
        }

        if ($truncated) {
            break;
        }
    }

    return ['entries' => $entries, 'truncated' => $truncated, 'errors' => $errors];
}

/**
 * Clé de cache de la liste d'un ensemble de dossiers (indépendante de l'ordre).
 *
 * @param string[] $directories
 */
function data_directory_cache_key(array $directories, int $limit): string
{
    $keys = array_map('data_path_compare_key', $directories);
    sort($keys);

    return 'dir|' . $limit . '|' . implode('|', $keys);
}

/**
 * Un élément du cache a-t-il la forme attendue ? (une entrée abîmée est ignorée, jamais affichée)
 */
function data_directory_entry_is_valid(mixed $entry): bool
{
    return is_array($entry)
        && is_string($entry['name'] ?? null) && $entry['name'] !== ''
        && is_bool($entry['is_dir'] ?? null)
        && (is_int($entry['size'] ?? null) || ($entry['is_dir'] && array_key_exists('size', $entry) && $entry['size'] === null))
        && is_int($entry['modified'] ?? null)
        && is_bool($entry['hidden'] ?? null)  // absent d'un cache ancien : la liste est alors relue (et les attributs ajoutés)
        && is_bool($entry['system'] ?? null);
}

/**
 * Enregistre la liste d'un ensemble de dossiers dans le cache.
 *
 * @param string[] $directories
 */
function data_store_directory_listing(array $directories, int $limit, array $listing, ?int $accessedAt = null): bool
{
    $mtimes = [];
    foreach ($directories as $directory) {
        $mtimes[data_path_compare_key($directory)] = (int) @filemtime($directory);
    }

    return data_cache_write('dirs', data_directory_cache_key($directories, $limit), [
        'dirs'        => array_values($directories),
        'limit'       => $limit,
        'mtimes'      => $mtimes,
        'entries'     => $listing['entries'],
        'truncated'   => $listing['truncated'],
        'accessed_at' => $accessedAt ?? time(),
    ]);
}

/**
 * Liste le contenu de dossiers en passant par le cache.
 *
 * La liste en cache est utilisée tant que les dossiers n'ont pas changé (une seule lecture de leur
 * date, voir CACHE_VALIDATE_DIRECTORY_MTIME) ; elle est aussi actualisée en arrière-plan.
 * Sinon elle est relue sur le disque (ce dossier seulement) et enregistrée.
 * Le résultat a la même forme que data_list_directory_entries().
 *
 * @param string[] $directories Chemins canoniques de dossiers accessibles
 */
function data_get_directory_listing(array $directories, int $limit): array
{
    $key   = data_directory_cache_key($directories, $limit);
    $entry = data_cache_read('dirs', $key);

    if ($entry !== null) {
        $value = $entry['value'];
        $valid = is_array($value['entries'] ?? null) && is_array($value['mtimes'] ?? null)
            && ($value['truncated'] ?? null) !== null;

        if ($valid && CACHE_VALIDATE_DIRECTORY_MTIME) {
            foreach ($directories as $directory) {
                if (($value['mtimes'][data_path_compare_key($directory)] ?? null) !== (int) @filemtime($directory)) {
                    $valid = false;
                    break;
                }
            }
        }

        if ($valid) {
            foreach ($value['entries'] as $item) {
                if (!data_directory_entry_is_valid($item)) {
                    $valid = false;
                    break;
                }
            }
        }

        if ($valid) {
            // La date de dernière consultation sert à retirer les dossiers abandonnés : mise à jour au plus 1 fois par heure
            if (($value['accessed_at'] ?? 0) < time() - 3600) {
                data_store_directory_listing($directories, $limit, $value);
            }

            return ['entries' => $value['entries'], 'truncated' => (bool) $value['truncated'], 'errors' => 0];
        }
    }

    $listing = data_list_directory_entries($directories, $limit);

    // Une liste incomplète (dossier illisible) n'est pas gardée
    if ($listing['errors'] === 0) {
        data_store_directory_listing($directories, $limit, $listing);
    }

    return $listing;
}

/**
 * Découpe un chemin relatif à un disque (« Documents/Images ») en segments validés.
 *
 * Retourne [] pour la racine et null si le chemin est refusé. Sont refusés :
 * les segments vides, « . » et « .. » (remontée de dossier), les séparateurs « \ »,
 * les caractères de contrôle, un nom finissant par un point ou un espace, et sous Windows
 * les caractères interdits (« : » ouvre un flux alternatif) et les noms réservés (CON, NUL...).
 *
 * @return string[]|null
 */
function data_parse_relative_path(string $path): ?array
{
    $path = trim($path, '/');
    if ($path === '') {
        return [];
    }

    if (strlen($path) > 1024 || preg_match('//u', $path) !== 1 || preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1) {
        return null;
    }

    $segments = explode('/', $path);
    if (count($segments) > 64) {
        return null;
    }

    foreach ($segments as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..') {
            return null;
        }

        if (strlen($segment) > 255 || str_ends_with($segment, '.') || str_ends_with($segment, ' ')) {
            return null;
        }

        if (data_is_windows()) {
            if (preg_match('/[:<>"|?*]/', $segment) === 1) {
                return null;
            }
            if (preg_match('/^(con|prn|aux|nul|com[0-9]|lpt[0-9])(\..*)?$/i', $segment) === 1) {
                return null;
            }
        }
    }

    return $segments;
}

/**
 * Dossiers racines accessibles d'un disque virtuel (chemins canoniques).
 *
 * @return string[]
 */
function data_get_disk_roots(array $disk): array
{
    $roots = [];

    foreach (data_get_disk_info($disk)['paths'] as $path) {
        if ($path['status'] === 'ok') {
            $roots[] = $path['real'];
        }
    }

    return $roots;
}

/**
 * Cherche un chemin relatif à l'intérieur de chaque racine.
 *
 * Protection contre la sortie du répertoire autorisé : le chemin est d'abord validé
 * (data_parse_relative_path), puis résolu avec realpath() — qui suit les liens symboliques —
 * et le résultat doit rester à l'intérieur de la racine. Seuls des chemins réels existants
 * et contenus dans une racine sont retournés.
 *
 * @param string[] $roots
 * @param string[] $segments Segments déjà validés
 * @return string[]
 */
function data_find_in_roots(array $roots, array $segments): array
{
    $found = [];

    foreach ($roots as $root) {
        $candidate = $segments === [] ? $root : rtrim($root, '/') . '/' . implode('/', $segments);
        $real      = data_resolve_path($candidate);

        if ($real === null) {
            continue;
        }

        if (!data_key_is_inside(data_path_compare_key($real), data_path_compare_key($root))) {
            continue;
        }

        $found[] = $real;
    }

    return $found;
}

/**
 * Dossiers correspondant à un chemin relatif (un par racine où il existe).
 *
 * @return string[]
 */
function data_find_directories(array $roots, array $segments): array
{
    return array_values(array_filter(
        data_find_in_roots($roots, $segments),
        fn(string $path): bool => is_dir($path)
    ));
}

/**
 * Fichier correspondant à un chemin relatif (le premier trouvé), ou null.
 */
function data_find_file(array $roots, array $segments): ?string
{
    foreach (data_find_in_roots($roots, $segments) as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}
