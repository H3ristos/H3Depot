<?php

/**
 * Disques virtuels : lecture de la configuration et agrégation des informations.
 * Aucune présentation (HTML) ici.
 */

/**
 * Convertit la capacité configurée (en Go) en octets.
 * Retourne null si la valeur est absente, non numérique, non finie ou non strictement positive.
 */
function data_parse_capacity(mixed $value): ?float
{
    if (is_string($value)) {
        $value = trim($value);
    }

    if (is_bool($value) || !is_numeric($value)) {
        return null;
    }

    $gigabytes = (float) $value;
    if (!is_finite($gigabytes) || $gigabytes <= 0) {
        return null;
    }

    return $gigabytes * 1024 ** 3;
}

/**
 * Retourne les disques virtuels valides définis dans config/disks.php.
 * Les entrées mal formées ou en double sont ignorées (et journalisées).
 */
function data_get_disks(): array
{
    $disks = [];
    $ids   = [];

    foreach (VIRTUAL_DISKS as $disk) {
        $id    = $disk['id'] ?? null;
        $name  = $disk['name'] ?? null;
        $paths = $disk['paths'] ?? null;

        $valid = is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)
            && is_string($name) && trim($name) !== ''
            && is_array($paths);

        if (!$valid) {
            error_log('Depot : disque virtuel ignoré (configuration invalide).');
            continue;
        }

        if (isset($ids[$id])) {
            error_log('Depot : identifiant de disque en double ignoré : ' . $id);
            continue;
        }
        $ids[$id] = true;

        $paths = array_values(array_filter(
            $paths,
            fn($path): bool => is_string($path) && trim($path) !== ''
        ));

        $capacity = data_parse_capacity($disk['capacity'] ?? null);
        if ($capacity === null) {
            error_log('Depot : capacité absente ou invalide (nombre positif attendu, en Go) pour le disque : ' . $id);
        }

        // 'capacity' en octets (null si invalide : le disque reste listé mais ne compte pas dans le total)
        $disks[] = ['id' => $id, 'name' => $name, 'capacity' => $capacity, 'paths' => $paths];
    }

    return $disks;
}

/**
 * Retourne un disque virtuel par son identifiant, ou null s'il n'existe pas.
 */
function data_get_disk_by_id(string $id): ?array
{
    foreach (data_get_disks() as $disk) {
        if ($disk['id'] === $id) {
            return $disk;
        }
    }

    return null;
}

/**
 * Informations d'un disque virtuel (ou de tout ensemble de chemins).
 *
 * Valeurs retournées :
 *  - state       : 'ok' (tous les chemins accessibles), 'partial', 'unavailable'
 *  - paths       : détail de chaque chemin (statut, volume...)
 *  - unavailable : nombre de chemins indisponibles
 *  - capacity    : capacité virtuelle configurée, en octets (null si absente ou invalide)
 *  - used        : espace occupé par les fichiers des chemins configurés (null si non demandé ou indéterminable)
 *  - pending     : true si l'espace utilisé n'a pas encore été calculé (premier calcul en arrière-plan)
 *
 * @param bool $withUsage Lance (ou lit en cache) le calcul de l'espace utilisé, plus coûteux
 */
function data_get_disk_info(array $disk, bool $withUsage = false): array
{
    $paths = [];
    $seen  = [];

    foreach ($disk['paths'] as $configured) {
        $info = data_get_path_info($configured);
        $key  = data_path_compare_key($info['real'] ?? $info['path']);

        if (isset($seen[$key])) {
            continue; // même chemin déclaré deux fois
        }
        $seen[$key] = true;
        $paths[]    = $info;
    }

    $accessible  = array_values(array_filter($paths, fn(array $p): bool => $p['status'] === 'ok'));
    $unavailable = count($paths) - count($accessible);

    if ($paths === [] || $accessible === []) {
        $state = 'unavailable';
    } elseif ($unavailable > 0) {
        $state = 'partial';
    } else {
        $state = 'ok';
    }

    $used    = null;
    $pending = false;
    if ($withUsage && $accessible !== []) {
        $scan    = data_get_used_space(array_column($accessible, 'real'));
        $used    = $scan['bytes'];
        $pending = !empty($scan['pending']);
    }

    return [
        'id'          => $disk['id'],
        'name'        => $disk['name'],
        'state'       => $state,
        'paths'       => $paths,
        'unavailable' => $unavailable,
        'capacity'    => $disk['capacity'] ?? null,
        'used'        => $used,
        'pending'     => $pending,
    ];
}

/**
 * Informations de tous les disques virtuels, espace utilisé inclus.
 * Les totaux (capacité, utilisé, restant, pourcentage) sont calculés par le contrôleur.
 */
function data_get_all_disk_infos(): array
{
    return array_map(
        fn(array $disk): array => data_get_disk_info($disk, true),
        data_get_disks()
    );
}
