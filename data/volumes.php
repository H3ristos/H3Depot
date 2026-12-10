<?php

/**
 * Volumes physiques : identification et capacités.
 */

/**
 * Identifiant du volume physique contenant un chemin existant.
 *  - Windows : lettre de lecteur ou partage UNC.
 *  - Linux / macOS : numéro de périphérique (st_dev).
 */
function data_get_volume_key(string $realPath): string
{
    if (data_is_windows()) {
        if (preg_match('#^([A-Za-z]):/#', $realPath . '/', $m)) {
            return 'win:' . strtoupper($m[1]);
        }
        if (preg_match('#^//([^/]+)/([^/]+)#', $realPath, $m)) {
            return 'unc:' . strtolower($m[1] . '/' . $m[2]);
        }

        return 'path:' . strtolower($realPath);
    }

    $stat = @stat($realPath);
    if ($stat !== false && isset($stat['dev'])) {
        return 'dev:' . $stat['dev'];
    }

    return 'path:' . $realPath;
}

/**
 * Informations du volume : capacité totale et espace libre (null si indéterminable).
 */
function data_get_volume_info(string $realPath): array
{
    $total = @disk_total_space($realPath);
    $free  = @disk_free_space($realPath);

    return [
        'key'   => data_get_volume_key($realPath),
        'total' => ($total === false || $total <= 0) ? null : (float) $total,
        'free'  => $free === false ? null : (float) $free,
    ];
}

/**
 * Regroupe les volumes distincts d'une liste de chemins accessibles.
 * Deux chemins sur le même volume ne produisent qu'une seule entrée.
 */
function data_collect_volumes(array $pathInfos): array
{
    $volumes = [];
    foreach ($pathInfos as $info) {
        if ($info['volume'] !== null && !isset($volumes[$info['volume']['key']])) {
            $volumes[$info['volume']['key']] = $info['volume'];
        }
    }

    return $volumes;
}

/**
 * Somme d'une valeur ('total' ou 'free') sur des volumes.
 * Retourne null si la liste est vide ou si une valeur est indéterminable.
 */
function data_sum_volumes(array $volumes, string $field): ?float
{
    if ($volumes === []) {
        return null;
    }

    $sum = 0.0;
    foreach ($volumes as $volume) {
        if ($volume[$field] === null) {
            return null;
        }
        $sum += $volume[$field];
    }

    return $sum;
}
