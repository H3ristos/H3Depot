<?php

/**
 * Chemins : normalisation, comparaison et vérification d'accès.
 */

function data_is_windows(): bool
{
    return PHP_OS_FAMILY === 'Windows';
}

/**
 * Normalise un chemin : séparateurs « / », pas de doublons, pas de « / » final
 * (sauf racine), lettre de lecteur en majuscule.
 */
function data_normalize_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }

    if (data_is_windows()) {
        $path = str_replace('\\', '/', $path);
    }

    $isUnc = data_is_windows() && str_starts_with($path, '//');
    $path  = preg_replace('#/+#', '/', $path);
    if ($isUnc) {
        $path = '/' . $path;
    }

    if (preg_match('#^[A-Za-z]:$#', $path)) {
        $path .= '/';
    }
    if (preg_match('#^[A-Za-z]:/#', $path)) {
        $path[0] = strtoupper($path[0]);
    }
    if ($path !== '/' && !preg_match('#^[A-Za-z]:/$#', $path)) {
        $path = rtrim($path, '/');
    }

    return $path;
}

/**
 * Résout un chemin existant en chemin canonique normalisé (null si introuvable).
 */
function data_resolve_path(string $path): ?string
{
    $real = @realpath($path);

    return $real === false ? null : data_normalize_path($real);
}

/**
 * Clé de comparaison d'un chemin (insensible à la casse sous Windows).
 */
function data_path_compare_key(string $path): string
{
    $normalized = data_normalize_path($path);

    return data_is_windows() ? strtolower($normalized) : $normalized;
}

/**
 * Indique si une clé de chemin est identique ou située à l'intérieur d'une autre clé.
 */
function data_key_is_inside(string $childKey, string $parentKey): bool
{
    return $childKey === $parentKey
        || str_starts_with($childKey, rtrim($parentKey, '/') . '/');
}

/**
 * Supprime les doublons et les chemins imbriqués dans un autre chemin de la liste.
 * Ne reste que les chemins « racines » : leurs descendants sont déjà couverts.
 */
function data_reduce_paths(array $paths): array
{
    $unique = [];
    foreach ($paths as $path) {
        $unique[data_path_compare_key($path)] = $path;
    }

    // Un parent est toujours plus court que ses descendants.
    uksort($unique, fn(string $a, string $b): int => strlen($a) <=> strlen($b));

    $kept = [];
    foreach ($unique as $key => $path) {
        $nested = false;
        foreach ($kept as $keptKey => $keptPath) {
            if (data_key_is_inside($key, $keptKey)) {
                $nested = true;
                break;
            }
        }
        if (!$nested) {
            $kept[$key] = $path;
        }
    }

    return array_values($kept);
}

/**
 * Analyse un chemin configuré.
 *
 * Statuts : ok, invalid, not_found, not_directory, not_readable
 */
function data_get_path_info(string $configuredPath): array
{
    $info = [
        'configured' => $configuredPath,
        'path'       => data_normalize_path($configuredPath),
        'real'       => null,
        'status'     => 'not_found',
        'volume'     => null,
    ];

    if ($info['path'] === '') {
        $info['status'] = 'invalid';
        return $info;
    }

    if (!@file_exists($info['path'])) {
        return $info;
    }

    if (!@is_dir($info['path'])) {
        $info['status'] = 'not_directory';
        return $info;
    }

    $real = data_resolve_path($info['path']);
    if ($real === null) {
        return $info;
    }

    $handle = @opendir($real);
    if ($handle === false) {
        $info['status'] = 'not_readable';
        return $info;
    }
    closedir($handle);

    $info['real']   = $real;
    $info['status'] = 'ok';
    $info['volume'] = data_get_volume_info($real);

    return $info;
}

/**
 * Convertit un texte d'un encodage à un autre. Utilise mbstring si l'extension est active,
 * sinon iconv ; sans aucune des deux, le texte est rendu tel quel (jamais d'erreur fatale).
 */
function data_convert_encoding(string $value, string $to, string $from): string
{
    if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($value, $to, $from);
    }

    if (function_exists('iconv')) {
        $converted = @iconv($from, $to . '//IGNORE', $value);
        if ($converted !== false) {
            return $converted;
        }
    }

    return $value;
}
