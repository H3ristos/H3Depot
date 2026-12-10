<?php

/**
 * Préparation des données communes à toutes les pages
 * (header, menu latéral, barre d'utilisation de l'espace).
 */

/**
 * Formate une taille en octets (« 245 Go »). Retourne « Indisponible » si null.
 */
function control_format_bytes(?float $bytes): string
{
    if ($bytes === null) {
        return 'Indisponible';
    }

    $units = ['o', 'Ko', 'Mo', 'Go', 'To', 'Po'];
    $index = 0;
    while ($bytes >= 1024 && $index < count($units) - 1) {
        $bytes /= 1024;
        $index++;
    }

    $decimals = ($index === 0 || $bytes >= 100) ? 0 : 1;
    $text     = number_format($bytes, $decimals, ',', ' ');
    if ($decimals > 0) {
        $text = rtrim(rtrim($text, '0'), ',');
    }

    return $text . ' ' . $units[$index];
}

/**
 * Texte décrivant l'état d'un disque virtuel (vide si tout est disponible).
 */
function control_disk_status_label(array $diskInfo): string
{
    return match ($diskInfo['state']) {
        'unavailable' => 'Disque indisponible : aucun emplacement accessible',
        'partial'     => $diskInfo['unavailable'] . ' emplacement(s) indisponible(s)',
        default       => '',
    };
}

/**
 * Calcule les totaux de la barre globale à partir des disques virtuels.
 *
 * Règles :
 *  - capacité totale = somme des capacités configurées (valides uniquement) ;
 *  - utilisé         = somme des espaces réellement utilisés dans les chemins configurés ;
 *  - restant         = max(0, capacité - utilisé) ;
 *  - pourcentage     = utilisé / capacité × 100, plafonné à 100 pour la barre ;
 *  - utilisé inconnu (parcours incomplet) => utilisé, restant et pourcentage indéterminés.
 *
 * @param array[] $diskInfos Résultats de data_get_disk_info() avec l'espace utilisé
 * @return array{capacity: ?float, used: ?float, remaining: ?float, percent: ?float, unavailable: int, pending: bool}
 */
function control_compute_storage_totals(array $diskInfos): array
{
    $capacity    = 0.0;
    $used        = 0.0;
    $usedKnown   = true;
    $pending     = false;
    $unavailable = 0;

    foreach ($diskInfos as $info) {
        $diskCapacity = $info['capacity'] ?? null;
        if (is_float($diskCapacity) || is_int($diskCapacity)) {
            if ($diskCapacity > 0) {
                $capacity += $diskCapacity;
            }
        }

        $unavailable += (int) $info['unavailable'];

        if ($info['state'] === 'unavailable') {
            continue; // aucun chemin accessible : rien d'utilisé
        }

        if ($info['used'] === null) {
            $usedKnown = false;
            $pending   = $pending || !empty($info['pending']);
        } else {
            $used += max(0.0, (float) $info['used']);
        }
    }

    $hasCapacity = $capacity > 0;

    return [
        'capacity'    => $hasCapacity ? $capacity : null,
        'used'        => $usedKnown ? $used : null,
        'remaining'   => ($hasCapacity && $usedKnown) ? max(0.0, $capacity - $used) : null,
        'percent'     => ($hasCapacity && $usedKnown) ? min(100.0, max(0.0, ($used / $capacity) * 100)) : null,
        'unavailable' => $unavailable,
        'pending'     => $pending,
    ];
}

/**
 * Prépare les données de la barre globale d'utilisation de l'espace.
 *
 * @param array[] $diskInfos Résultats de data_get_disk_info() avec l'espace utilisé
 */
function control_build_storage(array $diskInfos): array
{
    $totals  = control_compute_storage_totals($diskInfos);
    $percent = $totals['percent'];

    $notice = '';
    if ($totals['pending']) {
        $notice = 'Calcul de l\'espace utilisé en cours…';
    } elseif ($totals['unavailable'] > 0) {
        $notice = $totals['unavailable'] === 1
            ? '1 emplacement indisponible'
            : $totals['unavailable'] . ' emplacements indisponibles';
    }

    return [
        'used_label'      => $totals['pending'] ? 'En cours…' : control_format_bytes($totals['used']),
        'available_label' => $totals['pending'] ? 'En cours…' : control_format_bytes($totals['remaining']),
        'capacity_label'  => control_format_bytes($totals['capacity']),
        'percent'         => $percent === null ? 0 : round($percent, 2),
        'percent_label'   => $percent === null ? ($totals['pending'] ? 'En cours…' : 'Indisponible') : number_format($percent, 2, ',', ' ') . ' %',
        'is_available'    => $percent !== null,
        'level'           => ($percent !== null && $percent >= 90) ? 'danger' : 'normal',
        'notice'          => $notice,
    ];
}

/**
 * Sections du menu latéral pour les onglets d'une position ('top' ou 'bottom').
 * Les onglets activés de même titre de section sont regroupés, dans l'ordre de config/tabs.php.
 *
 * @return array<int, array{title: string, items: array[]}>
 */
function control_build_tab_menu(string $position, string $activeKey): array
{
    $sections = [];

    foreach (data_get_tabs() as $tab) {
        if (!$tab['enabled'] || $tab['position'] !== $position) {
            continue;
        }

        $key = $tab['section'];
        if (!isset($sections[$key])) {
            $sections[$key] = ['title' => $tab['section'], 'items' => []];
        }

        $sections[$key]['items'][] = [
            'label'  => $tab['label'],
            'icon'   => $tab['icon'],
            'url'    => data_get_tab_url($tab['id']),
            'active' => $activeKey === 'tab:' . $tab['id'],
        ];
    }

    return array_values($sections);
}

/**
 * Construit les données du logo à partir de la configuration (config/app.php et config/logo.php).
 *
 * Retourne ['type' => 'image', 'value' => <URL de l'image>] ou ['type' => 'icon', 'value' => <classes Font Awesome>].
 * Si l'image configurée est absente ou invalide, l'icône de secours est utilisée.
 */
function control_build_logo(): array
{
    $logo     = APP_LOGO;
    $type     = (string) ($logo['type'] ?? 'icon');
    $value    = trim((string) ($logo['value'] ?? ''));
    $fallback = trim((string) ($logo['fallback'] ?? ''));

    if ($type === 'base64') {
        $image = data_get_logo_image();
        if ($image !== null) {
            return ['type' => 'image', 'value' => $image];
        }
    } elseif ($type === 'image' && $value !== '') {
        return ['type' => 'image', 'value' => $value];
    } elseif ($type === 'icon' && $value !== '') {
        return ['type' => 'icon', 'value' => $value];
    }

    return ['type' => 'icon', 'value' => $fallback !== '' ? $fallback : 'fa-solid fa-box-archive'];
}

/**
 * Construit toutes les données de mise en page.
 *
 * @param string $activeKey Clé de l'élément de menu actif ('tab:<id>' pour un onglet, ou l'id d'un disque)
 */
function control_build_layout(string $activeKey): array
{
    $diskItems = [];
    foreach (data_get_disks() as $disk) {
        $info = data_get_disk_info($disk);

        $diskItems[] = [
            'label'        => $disk['name'],
            'icon'         => 'fa-solid fa-hard-drive',
            'url'          => '?page=disk&id=' . rawurlencode($disk['id']),
            'active'       => $activeKey === $disk['id'],
            'state'        => $info['state'],
            'status_label' => control_disk_status_label($info),
        ];
    }

    $theme     = control_build_theme();
    $structure = control_build_structure();

    return [
        'app' => [
            'title' => APP_TITLE,
            'logo'  => control_build_logo(),
        ],
        'menu' => [
            'top'    => control_build_tab_menu('top', $activeKey),
            'disks'  => $diskItems,
            'bottom' => control_build_tab_menu('bottom', $activeKey),
        ],
        'storage' => control_build_storage(data_get_all_disk_infos()),
        'theme'     => $theme,
        'structure' => $structure,
        'settings'  => control_build_settings($theme['id'], $structure['id']),
    ];
}
