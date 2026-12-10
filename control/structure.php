<?php

/**
 * Structures : sélection, validation et préparation des variables CSS.
 *
 * Une structure règle les formes, espacements, la typographie, le mouvement et la disposition : jamais les couleurs
 * (voir control/theme.php). Les deux sont indépendants et se combinent.
 */

// Structure de repli si la structure demandée est invalide ou absente
const STRUCTURE_FALLBACK = 'classic';

// Piles de polices autorisées (polices du système uniquement : rien à télécharger, compatible avec la CSP).
// Pas de guillemets : la valeur est écrite telle quelle dans une balise <style>.
const STRUCTURE_FONTS = [
    'system'   => 'system-ui, -apple-system, Segoe UI, Roboto, sans-serif',
    'humanist' => 'Segoe UI, Candara, Gill Sans, Optima, Seravek, Trebuchet MS, sans-serif',
    'serif'    => 'ui-serif, Georgia, Cambria, Times New Roman, serif',
    'mono'     => 'ui-monospace, Cascadia Code, SFMono-Regular, Menlo, Consolas, monospace',
];

// Ombres autorisées : dérivées des couleurs du thème (aucune couleur propre à la structure)
const STRUCTURE_ELEVATIONS = [
    'none'   => 'none',
    'border' => '0 6px 16px var(--color-border)',
    'soft'   => '0 2px 8px color-mix(in srgb, var(--color-text) 10%, transparent)',
    'medium' => '0 6px 18px color-mix(in srgb, var(--color-text) 16%, transparent)',
    'strong' => '0 12px 32px color-mix(in srgb, var(--color-text) 26%, transparent)',
    'hard'   => '4px 4px 0 var(--color-text-secondary)',
];

// Fonds de carte autorisés : des couleurs existantes du thème
const STRUCTURE_FILLS = [
    'sidebar'     => 'var(--color-sidebar)',
    'surface'     => 'var(--color-surface)',
    'background'  => 'var(--color-background)',
    'transparent' => 'transparent',
];

/*
 * Réglages obligatoires de chaque structure (section 'tokens') :
 *   clé => type, variable CSS produite (ou attribut de <html> pour la disposition) et valeurs admises.
 * Types : length (px, rem, em, %), time (s, ms), number (min/max), enum (liste fermée, éventuellement traduite en CSS).
 */
const STRUCTURE_TOKENS = [
    'radius'          => ['type' => 'length', 'var' => '--radius'],
    'radius-card'     => ['type' => 'length', 'var' => '--radius-card'],
    'radius-popup'    => ['type' => 'length', 'var' => '--radius-popup'],
    'radius-pill'     => ['type' => 'length', 'var' => '--radius-pill'],
    'radius-round'    => ['type' => 'length', 'var' => '--radius-round'],
    'border-width'    => ['type' => 'length', 'var' => '--border-width'],
    'active-bar'      => ['type' => 'length', 'var' => '--active-bar-width'],
    'header-height'   => ['type' => 'length', 'var' => '--header-height'],
    'sidebar-width'   => ['type' => 'length', 'var' => '--sidebar-width'],
    'search-width'    => ['type' => 'length', 'var' => '--search-width'],
    'content-padding' => ['type' => 'length', 'var' => '--content-padding'],
    'tile-min-width'  => ['type' => 'length', 'var' => '--tile-min-width'],
    'tile-icon-size'  => ['type' => 'length', 'var' => '--tile-icon-size'],
    'density'         => ['type' => 'number', 'var' => '--density', 'min' => 0.5, 'max' => 1.6],
    'font'            => ['type' => 'enum', 'var' => '--font-family', 'values' => STRUCTURE_FONTS],
    'font-size'       => ['type' => 'length', 'var' => '--font-size'],
    'label-transform' => ['type' => 'enum', 'var' => '--label-transform', 'values' => ['uppercase' => 'uppercase', 'none' => 'none']],
    'label-spacing'   => ['type' => 'length', 'var' => '--label-spacing'],
    'motion'          => ['type' => 'time', 'var' => '--motion'],
    'card-fill'       => ['type' => 'enum', 'var' => '--card-fill', 'values' => STRUCTURE_FILLS],
    'shadow-card'     => ['type' => 'enum', 'var' => '--shadow-card', 'values' => STRUCTURE_ELEVATIONS],
    'shadow-popup'    => ['type' => 'enum', 'var' => '--shadow-popup', 'values' => STRUCTURE_ELEVATIONS],
    'sidebar-side'    => ['type' => 'enum', 'attribute' => 'data-sidebar', 'values' => ['left' => 'left', 'right' => 'right']],

    // Formes : sidebar (menu latéral), rail (icônes seules), top (barre horizontale), dock (barre flottante en bas), floating (panneaux)
    'nav'             => ['type' => 'enum', 'attribute' => 'data-nav', 'values' => ['sidebar' => 'sidebar', 'rail' => 'rail', 'top' => 'top', 'dock' => 'dock', 'floating' => 'floating']],
    'header-style'    => ['type' => 'enum', 'attribute' => 'data-header', 'values' => ['bar' => 'bar', 'flat' => 'flat']],
    'tile-layout'     => ['type' => 'enum', 'attribute' => 'data-tiles', 'values' => ['row' => 'row', 'stack' => 'stack']],
    'content-max-width' => ['type' => 'length', 'var' => '--content-max-width'],
    'row-style'       => ['type' => 'enum', 'attribute' => 'data-rows', 'values' => ['plain' => 'plain', 'striped' => 'striped', 'bordered' => 'bordered']],
];

/**
 * Identifiant de la structure active : celle enregistrée pour l'adresse IP du visiteur,
 * sinon la structure par défaut de config/structures.php.
 */
function control_get_active_structure_name(): string
{
    return control_resolve_structure_name(control_get_saved_structure() ?? DEFAULT_STRUCTURE);
}

/**
 * Valide un identifiant de structure : retourne la structure de repli s'il n'est pas déclaré.
 */
function control_resolve_structure_name(?string $requested): string
{
    if ($requested !== null && data_structure_exists($requested)) {
        return $requested;
    }

    return STRUCTURE_FALLBACK;
}

/**
 * Indique si une valeur est acceptée pour un réglage (contrôle strict : la valeur finit dans du CSS).
 */
function control_is_valid_structure_value(array $spec, mixed $value): bool
{
    switch ($spec['type']) {
        case 'length':
            return is_string($value) && preg_match('/^(?:0|\d{1,4}(?:\.\d{1,3})?(?:px|rem|em|%))$/', $value) === 1;

        case 'time':
            return is_string($value) && preg_match('/^\d(?:\.\d{1,3})?m?s$/', $value) === 1;

        case 'number':
            return (is_int($value) || is_float($value)) && $value >= $spec['min'] && $value <= $spec['max'];

        case 'enum':
            return is_string($value) && array_key_exists($value, $spec['values']);
    }

    return false;
}

/**
 * Charge une structure et vérifie qu'elle est complète et valide (null sinon).
 * Retourne le tableau des réglages (clé => valeur validée).
 */
function control_load_valid_structure(string $id): ?array
{
    $structure = data_load_structure($id);
    if ($structure === null || !isset($structure['tokens']) || !is_array($structure['tokens'])) {
        return null;
    }

    foreach (STRUCTURE_TOKENS as $key => $spec) {
        if (!array_key_exists($key, $structure['tokens']) || !control_is_valid_structure_value($spec, $structure['tokens'][$key])) {
            error_log('Depot : structure « ' . $id . ' » invalide (réglage manquant ou incorrect : ' . $key . ').');
            return null;
        }
    }

    return $structure['tokens'];
}

/**
 * Valeur CSS d'un réglage (les valeurs d'énumération sont traduites par leur table).
 */
function control_structure_css_value(array $spec, mixed $value): string
{
    if ($spec['type'] === 'enum') {
        return $spec['values'][$value];
    }

    return (string) $value;
}

/**
 * Génère le bloc CSS des variables d'une structure.
 */
function control_build_structure_css(array $tokens): string
{
    $lines = [':root {'];

    foreach (STRUCTURE_TOKENS as $key => $spec) {
        if (isset($spec['var'])) {
            $lines[] = '    ' . $spec['var'] . ': ' . control_structure_css_value($spec, $tokens[$key]) . ';';
        }
    }

    $lines[] = '}';

    return implode("\n", $lines);
}

/**
 * Attributs à poser sur <html> (disposition) : nom d'attribut => valeur.
 */
function control_build_structure_attributes(array $tokens): array
{
    $attributes = [];

    foreach (STRUCTURE_TOKENS as $key => $spec) {
        if (isset($spec['attribute'])) {
            $attributes[$spec['attribute']] = control_structure_css_value($spec, $tokens[$key]);
        }
    }

    return $attributes;
}

/**
 * Prépare la structure active pour les vues : identifiant, CSS des variables et attributs de <html>.
 * En cas de problème, retombe sur la structure « classic ».
 */
function control_build_structure(): array
{
    $id     = control_get_active_structure_name();
    $tokens = control_load_valid_structure($id);

    if ($tokens === null && $id !== STRUCTURE_FALLBACK) {
        $id     = STRUCTURE_FALLBACK;
        $tokens = control_load_valid_structure($id);
    }

    if ($tokens === null) {
        error_log('Depot : aucune structure utilisable.');
        return [
            'id'         => $id,
            'css'        => '',
            'attributes' => ['data-sidebar' => 'left', 'data-nav' => 'sidebar', 'data-header' => 'bar', 'data-tiles' => 'row', 'data-rows' => 'plain'],
        ];
    }

    return [
        'id'         => $id,
        'css'        => control_build_structure_css($tokens),
        'attributes' => control_build_structure_attributes($tokens),
    ];
}

/**
 * Aperçus des structures pour la popup : pour chaque structure déclarée et valide,
 * nom, description, état « sélectionné » et quelques réglages pour dessiner la miniature.
 */
function control_build_structure_choices(string $currentId): array
{
    $choices = [];

    foreach (data_get_available_structures() as $id => $declared) {
        $tokens = control_load_valid_structure($id);
        if ($tokens === null) {
            continue;
        }

        $choices[] = [
            'id'          => $id,
            'label'       => $declared['label'],
            'description' => $declared['description'],
            'selected'    => $id === $currentId,
            'preview'     => [
                'radius' => $tokens['radius-card'],
                'border' => $tokens['border-width'],
                'gap'    => (string) round(3 * $tokens['density'], 1) . 'px',
                'side'   => $tokens['sidebar-side'],
                'nav'    => $tokens['nav'],
            ],
        ];
    }

    return $choices;
}

/**
 * Action POST « save_structure » : enregistre la structure choisie par le visiteur et renvoie le CSS
 * et les attributs à appliquer (JSON).
 */
function control_save_structure_action(): void
{
    if (!control_require_post_csrf()) {
        return;
    }

    $requested = $_POST['structure'] ?? null;
    $tokens    = is_string($requested) && data_structure_exists($requested)
        ? control_load_valid_structure($requested)
        : null;

    if ($tokens === null) {
        control_send_json(['ok' => false, 'error' => 'Structure inconnue.'], 422);
        return;
    }

    if (control_get_client_ip() === null) {
        control_send_json(['ok' => false, 'error' => 'Adresse IP indéterminable : préférence non enregistrée.'], 400);
        return;
    }

    if (!control_save_structure($requested)) {
        control_send_json(['ok' => false, 'error' => 'Impossible d\'enregistrer la préférence.'], 500);
        return;
    }

    control_send_json([
        'ok'         => true,
        'structure'  => $requested,
        'css'        => control_build_structure_css($tokens),
        'attributes' => control_build_structure_attributes($tokens),
    ]);
}
