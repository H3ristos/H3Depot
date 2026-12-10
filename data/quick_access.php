<?php

/**
 * Accès rapide : lecture de la configuration et résolution des dossiers.
 * Aucune présentation (HTML) ici.
 *
 * Un accès rapide désigne un dossier d'un disque virtuel (identifiant du disque + chemin relatif) :
 * il est résolu avec les mêmes règles de sécurité que la navigation (data_find_directories).
 */

/**
 * Retourne les accès rapides valides définis dans config/quick_access.php.
 * Les entrées mal formées, en double ou dont le disque n'existe pas sont ignorées (et journalisées).
 *
 * Chaque entrée : id, name, disk (identifiant du disque), path (chemin relatif normalisé, '' = racine),
 * segments (le chemin découpé, voir data_parse_relative_path).
 */
function data_get_quick_access(): array
{
    $entries = [];
    $ids     = [];

    foreach (QUICK_ACCESS as $entry) {
        $id   = $entry['id'] ?? null;
        $name = $entry['name'] ?? null;
        $disk = $entry['disk'] ?? null;
        $path = $entry['path'] ?? null;

        $segments = is_string($path) ? data_parse_relative_path($path) : null;

        $valid = is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)
            && is_string($name) && trim($name) !== ''
            && is_string($disk) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $disk)
            && $segments !== null;

        if (!$valid) {
            error_log('Depot : accès rapide ignoré (configuration invalide).');
            continue;
        }

        if (isset($ids[$id])) {
            error_log('Depot : identifiant d\'accès rapide en double ignoré : ' . $id);
            continue;
        }

        if (data_get_disk_by_id($disk) === null) {
            error_log('Depot : accès rapide « ' . $id . ' » ignoré : le disque « ' . $disk . ' » n\'existe pas (config/disks.php).');
            continue;
        }

        $ids[$id]  = true;
        $entries[] = [
            'id'       => $id,
            'name'     => $name,
            'disk'     => $disk,
            'path'     => implode('/', $segments),
            'segments' => $segments,
        ];
    }

    return $entries;
}

/**
 * Retourne un accès rapide par son identifiant, ou null s'il n'existe pas.
 */
function data_get_quick_access_by_id(string $id): ?array
{
    foreach (data_get_quick_access() as $entry) {
        if ($entry['id'] === $id) {
            return $entry;
        }
    }

    return null;
}

/**
 * Dossiers réels (chemins canoniques) d'un accès rapide : un par emplacement du disque où le dossier existe.
 * Liste vide si le dossier est introuvable ou n'est pas un dossier.
 *
 * @return string[]
 */
function data_get_quick_access_directories(array $entry): array
{
    $disk = data_get_disk_by_id($entry['disk']);
    if ($disk === null) {
        return [];
    }

    return data_find_directories(data_get_disk_roots($disk), $entry['segments']);
}
