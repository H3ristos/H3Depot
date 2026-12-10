<?php

/**
 * Structures : lecture de la configuration et chargement des fichiers de structure.
 * Aucune présentation (HTML) ici.
 */

/**
 * Retourne les structures déclarées dans config/structures.php (entrées valides uniquement).
 * Format : id => ['id' => ..., 'label' => ..., 'description' => ..., 'file' => ...]
 */
function data_get_available_structures(): array
{
    $structures = [];

    foreach (AVAILABLE_STRUCTURES as $id => $structure) {
        $id          = (string) $id;
        $label       = $structure['label'] ?? null;
        $description = $structure['description'] ?? '';
        $file        = $structure['file'] ?? null;

        $valid = preg_match('/^[a-z0-9_-]{1,32}$/', $id)
            && is_string($label) && $label !== ''
            && is_string($description)
            && is_string($file) && preg_match('/^[A-Za-z0-9_-]+\.php$/', $file);

        if (!$valid) {
            error_log('Depot : structure ignorée (déclaration invalide) : ' . $id);
            continue;
        }

        $structures[$id] = ['id' => $id, 'label' => $label, 'description' => $description, 'file' => $file];
    }

    return $structures;
}

/**
 * Indique si un identifiant correspond à une structure déclarée.
 */
function data_structure_exists(string $id): bool
{
    return isset(data_get_available_structures()[$id]);
}

/**
 * Charge le contenu brut d'une structure déclarée (null si inconnue, absente ou illisible).
 * Le chemin du fichier est lu dans la liste déclarée, jamais construit à partir de l'identifiant demandé.
 */
function data_load_structure(string $id): ?array
{
    $structures = data_get_available_structures();
    if (!isset($structures[$id])) {
        return null;
    }

    return data_include_config_file(STRUCTURES_PATH, $structures[$id]['file']);
}
