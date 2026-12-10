<?php

/**
 * Thèmes : sélection, validation et préparation des variables CSS.
 */

// Thème de repli si le thème demandé est invalide ou absent
const THEME_FALLBACK = 'default';

// Variables d'interface obligatoires dans la section 'ui' de chaque thème
const THEME_UI_KEYS = [
    'background', 'header', 'sidebar', 'surface', 'surface-hover', 'surface-active',
    'text', 'text-secondary', 'icon', 'icon-active', 'accent',
    'border', 'progress-track', 'progress-fill', 'danger',
];

/**
 * Retourne l'identifiant du thème actif : le thème enregistré pour l'adresse IP du visiteur
 * (voir control/preferences.php), sinon le thème par défaut de config/themes.php.
 */
function control_get_active_theme_name(): string
{
    return control_resolve_theme_name(control_get_saved_theme() ?? DEFAULT_THEME);
}

/**
 * Valide un identifiant de thème : retourne le thème de repli s'il n'est pas déclaré.
 */
function control_resolve_theme_name(?string $requested): string
{
    if ($requested !== null && data_theme_exists($requested)) {
        return $requested;
    }

    return THEME_FALLBACK;
}

/**
 * Indique si une valeur est une couleur CSS acceptée (hexadécimal, rgb[a], hsl[a]).
 */
function control_is_valid_color(mixed $value): bool
{
    if (!is_string($value)) {
        return false;
    }

    return (bool) preg_match('/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value)
        || (bool) preg_match('/^(?:rgb|rgba|hsl|hsla)\(\s*[0-9.,%\s\/]+\)$/i', $value);
}

/**
 * Charge un thème et vérifie qu'il est complet et valide (null sinon).
 */
function control_load_valid_theme(string $id): ?array
{
    $theme = data_load_theme($id);
    if ($theme === null || !isset($theme['ui']) || !is_array($theme['ui'])) {
        return null;
    }

    foreach (THEME_UI_KEYS as $key) {
        if (!isset($theme['ui'][$key]) || !control_is_valid_color($theme['ui'][$key])) {
            error_log('Depot : thème « ' . $id . ' » invalide (couleur manquante ou incorrecte : ' . $key . ').');
            return null;
        }
    }

    $theme['scheme'] = (($theme['scheme'] ?? 'light') === 'dark') ? 'dark' : 'light';

    return $theme;
}

/**
 * Génère le bloc CSS des variables à partir des couleurs d'interface d'un thème.
 */
function control_build_theme_css(array $theme): string
{
    $lines = [':root {', '    color-scheme: ' . $theme['scheme'] . ';'];

    foreach (THEME_UI_KEYS as $key) {
        $lines[] = '    --color-' . $key . ': ' . $theme['ui'][$key] . ';';
    }

    $lines[] = '}';

    return implode("\n", $lines);
}

/**
 * Prépare le thème actif pour les vues : identifiant et CSS des variables.
 * En cas de problème, retombe sur le thème « default ».
 */
function control_build_theme(): array
{
    $id    = control_get_active_theme_name();
    $theme = control_load_valid_theme($id);

    if ($theme === null && $id !== THEME_FALLBACK) {
        $id    = THEME_FALLBACK;
        $theme = control_load_valid_theme($id);
    }

    if ($theme === null) {
        error_log('Depot : aucun thème utilisable.');
        return ['id' => $id, 'css' => ''];
    }

    return ['id' => $id, 'css' => control_build_theme_css($theme)];
}
