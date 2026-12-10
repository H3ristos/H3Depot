<?php

/**
 * Thèmes : lecture de la configuration et chargement des fichiers de thème.
 * Aucune présentation (HTML) ici.
 */

/**
 * Retourne les thèmes déclarés dans config/themes.php (entrées valides uniquement).
 * Format : id => ['id' => ..., 'label' => ..., 'file' => ...]
 */
function data_get_available_themes(): array
{
    $themes = [];

    foreach (AVAILABLE_THEMES as $id => $theme) {
        $id    = (string) $id;
        $label = $theme['label'] ?? null;
        $file  = $theme['file'] ?? null;

        $valid = preg_match('/^[a-z0-9_-]{1,32}$/', $id)
            && is_string($label) && $label !== ''
            && is_string($file) && preg_match('/^[A-Za-z0-9_-]+\.php$/', $file);

        if (!$valid) {
            error_log('Depot : thème ignoré (déclaration invalide) : ' . $id);
            continue;
        }

        $themes[$id] = ['id' => $id, 'label' => $label, 'file' => $file];
    }

    return $themes;
}

/**
 * Indique si un identifiant correspond à un thème déclaré.
 */
function data_theme_exists(string $id): bool
{
    return isset(data_get_available_themes()[$id]);
}

/**
 * Charge le contenu brut d'un thème déclaré (null si inconnu, absent ou illisible).
 *
 * Le chemin du fichier ne provient jamais de l'identifiant demandé : il est lu dans
 * la liste déclarée dans config/themes.php, puis vérifié.
 */
function data_load_theme(string $id): ?array
{
    $themes = data_get_available_themes();
    if (!isset($themes[$id])) {
        return null;
    }

    return data_include_config_file(THEMES_PATH, $themes[$id]['file']);
}

/**
 * Inclut un fichier de configuration déclaré (thème, structure...) et retourne le tableau qu'il renvoie
 * (null si le fichier est absent, hors de son dossier ou ne renvoie pas un tableau).
 *
 * Inclusion dans une portée isolée : aucune variable du fichier ne fuit dans l'application.
 */
function data_include_config_file(string $directory, string $file): ?array
{
    $real = @realpath($directory . '/' . $file);
    $dir  = @realpath($directory);

    if ($real === false || $dir === false || dirname($real) !== $dir || !is_file($real)) {
        error_log('Depot : fichier de configuration introuvable : ' . $file);
        return null;
    }

    $data = (static function (string $path) {
        return require $path;
    })($real);

    return is_array($data) ? $data : null;
}
