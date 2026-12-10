<?php

/**
 * Onglets et blocs configurés (config/tabs.php) : lecture et validation. Aucune présentation (HTML) ici.
 * Un élément invalide est ignoré (et journalisé) : il ne casse jamais le reste du site.
 */

/**
 * Largeurs de bloc acceptées, en colonnes sur 12.
 */
const TAB_BLOCK_WIDTHS = ['full' => 12, 'two_thirds' => 8, 'half' => 6, 'third' => 4, 'quarter' => 3];

/**
 * Valeur booléenne tolérante (true/false, 1/0, 'oui'/'non'...), $default si illisible.
 */
function data_tab_bool(mixed $value, bool $default): bool
{
    return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
}

/**
 * Classes Font Awesome valides (lettres, chiffres, espaces et tirets), ou $default.
 */
function data_tab_icon(mixed $value, string $default): string
{
    $value = is_string($value) ? trim($value) : '';

    return preg_match('/^[a-z0-9 -]{1,64}$/i', $value) === 1 ? $value : $default;
}

/**
 * Normalise un bloc : retourne null s'il est invalide.
 * Le type est vérifié plus tard, par control/blocks.php (liste des blocs existants).
 */
function data_normalize_tab_block(mixed $block, string $tabId): ?array
{
    if (!is_array($block) || !is_string($block['type'] ?? null) || preg_match('/^[a-z_]{1,32}$/', $block['type']) !== 1) {
        error_log('Depot : bloc ignoré dans l\'onglet « ' . $tabId . ' » (type absent ou invalide dans config/tabs.php).');
        return null;
    }

    if (!data_tab_bool($block['enabled'] ?? true, true)) {
        return null;
    }

    $width = $block['width'] ?? 'full';
    if (!is_string($width) || !isset(TAB_BLOCK_WIDTHS[$width])) {
        error_log('Depot : largeur de bloc invalide dans l\'onglet « ' . $tabId . ' », « full » utilisé.');
        $width = 'full';
    }

    return [
        'type'    => $block['type'],
        'title'   => is_string($block['title'] ?? null) ? trim($block['title']) : null, // null = titre par défaut
        'span'    => TAB_BLOCK_WIDTHS[$width],
        'options' => $block,
    ];
}

/**
 * Tous les onglets valides, dans l'ordre de config/tabs.php.
 *
 * @return array<int, array{id: string, label: string, icon: string, enabled: bool, position: string, section: string, title: string, blocks: array[]}>
 */
function data_get_tabs(): array
{
    static $tabs = null;

    if ($tabs !== null) {
        return $tabs;
    }

    $tabs = [];
    $seen = [];

    foreach (defined('TABS') && is_array(TABS) ? TABS : [] as $id => $config) {
        $id = (string) $id;

        if (preg_match('/^[a-z0-9_-]{1,32}$/', $id) !== 1 || isset($seen[$id]) || !is_array($config)) {
            error_log('Depot : onglet ignoré dans config/tabs.php (identifiant ou contenu invalide).');
            continue;
        }
        $seen[$id] = true;

        $label    = is_string($config['label'] ?? null) && trim($config['label']) !== '' ? trim($config['label']) : $id;
        $position = ($config['position'] ?? 'top') === 'bottom' ? 'bottom' : 'top';

        $blocks = [];
        foreach (is_array($config['blocks'] ?? null) ? $config['blocks'] : [] as $block) {
            $block = data_normalize_tab_block($block, $id);
            if ($block !== null) {
                $blocks[] = $block;
            }
        }

        $tabs[] = [
            'id'       => $id,
            'label'    => $label,
            'icon'     => data_tab_icon($config['icon'] ?? null, 'fa-solid fa-table-cells-large'),
            'enabled'  => data_tab_bool($config['enabled'] ?? true, true),
            'position' => $position,
            'section'  => is_string($config['section'] ?? null) ? trim($config['section']) : 'Navigation',
            'title'    => is_string($config['title'] ?? null) && trim($config['title']) !== '' ? trim($config['title']) : $label,
            'blocks'   => $blocks,
        ];
    }

    return $tabs;
}

/**
 * Un onglet par son identifiant (activé ou non), ou null.
 */
function data_get_tab_by_id(string $id): ?array
{
    foreach (data_get_tabs() as $tab) {
        if ($tab['id'] === $id) {
            return $tab;
        }
    }

    return null;
}

/**
 * Adresse d'un onglet. « home » et « recent » gardent leurs adresses historiques.
 */
function data_get_tab_url(string $id): string
{
    return in_array($id, ['home', 'recent'], true) ? '?page=' . $id : '?page=tab&id=' . rawurlencode($id);
}
