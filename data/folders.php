<?php

/**
 * Dossiers : disponibilité et taille réelle du contenu.
 * Aucune présentation (HTML) ici.
 */

/**
 * Taille d'un ou plusieurs dossiers réels (contenu de tous leurs sous-dossiers inclus).
 *
 * Retourne :
 *  - state : 'ok' si la taille est connue, 'pending' si elle n'a pas encore été calculée
 *            (premier calcul en arrière-plan), 'unavailable' sinon
 *            (aucun dossier, illisible, ou parcours trop long)
 *  - bytes : taille en octets (null si indisponible)
 *
 * Le parcours (data_get_used_space) ignore les fichiers inaccessibles et les liens symboliques,
 * compte une seule fois les hardlinks, et son résultat est mis en cache puis actualisé en arrière-plan
 * (voir config/cache.php).
 *
 * @param string[] $directories Chemins canoniques de dossiers accessibles
 */
function data_get_directories_size(array $directories): array
{
    if ($directories === []) {
        return ['state' => 'unavailable', 'bytes' => null];
    }

    $scan = data_get_used_space($directories);

    if (!empty($scan['pending'])) {
        return ['state' => 'pending', 'bytes' => null];
    }

    if ($scan['bytes'] === null) {
        return ['state' => 'unavailable', 'bytes' => null];
    }

    return ['state' => 'ok', 'bytes' => (float) $scan['bytes']];
}
