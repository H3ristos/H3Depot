<?php

/**
 * Blocs affichables dans les onglets (config/tabs.php).
 *
 * Chaque type de bloc a :
 *  - un constructeur ici : control_block_<type>(array $options, array $layout): ?array
 *    (retourne les données du bloc, ou null pour ne rien afficher) ;
 *  - un modèle HTML : page/blocks/<type>.php.
 * Pour ajouter un bloc : écrire ces deux éléments et l'inscrire dans control_block_types().
 */

/**
 * Types de blocs existants : type => titre par défaut.
 */
function control_block_types(): array
{
    return [
        'quick_access'     => 'Accès rapide',
        'recent_downloads' => 'Derniers fichiers téléchargés',
        'disks'            => 'Disques virtuels',
        'storage'          => 'Stockage',
        'download_stats'   => 'Statistiques de téléchargement',
        'text'             => '',
        'links'            => 'Liens',
    ];
}

/**
 * Liste d'identifiants (option « ids ») : null = tous.
 */
function control_block_ids(array $options): ?array
{
    if (!isset($options['ids']) || !is_array($options['ids'])) {
        return null;
    }

    return array_values(array_filter($options['ids'], 'is_string'));
}

/**
 * Prépare les tuiles de la section « Accès rapide » : nom, lien et taille lisible de chaque dossier.
 *
 * @param string[]|null $ids Identifiants à afficher (null : tous)
 */
function control_build_quick_access(?array $ids = null): array
{
    $tiles = [];

    foreach (data_get_quick_access() as $entry) {
        if ($ids !== null && !in_array($entry['id'], $ids, true)) {
            continue;
        }

        $size = data_get_directories_size(data_get_quick_access_directories($entry));

        $tiles[] = [
            'name'         => $entry['name'],
            'url'          => control_disk_url($entry['disk'], $entry['path']),
            'icon'         => FOLDER_ICON,
            'size_label'   => $size['state'] === 'pending' ? 'Calcul en cours…' : control_format_bytes($size['bytes']),
            'is_available' => $size['state'] !== 'unavailable',
        ];
    }

    return $tiles;
}

function control_block_quick_access(array $options, array $layout): array
{
    return ['tiles' => control_build_quick_access(control_block_ids($options))];
}

function control_block_recent_downloads(array $options, array $layout): array
{
    $limit = is_int($options['limit'] ?? null) ? min(100, max(1, $options['limit'])) : DOWNLOADS_DISPLAY_LIMIT;

    return ['downloads' => control_build_recent_downloads($limit)];
}

function control_block_disks(array $options, array $layout): array
{
    $ids   = control_block_ids($options);
    $tiles = [];

    foreach (data_get_disks() as $disk) {
        if ($ids !== null && !in_array($disk['id'], $ids, true)) {
            continue;
        }

        $info     = data_get_disk_info($disk, true);
        $capacity = $info['capacity'] ?? null;

        if ($info['state'] === 'unavailable') {
            $label = control_disk_status_label($info);
        } elseif ($info['used'] === null) {
            $label = 'Calcul en cours…';
        } else {
            $label = control_format_bytes((float) $info['used']) . ($capacity ? ' utilisés sur ' . control_format_bytes((float) $capacity) : ' utilisés');
        }

        $tiles[] = [
            'name'         => $disk['name'],
            'url'          => '?page=disk&id=' . rawurlencode($disk['id']),
            'icon'         => 'fa-solid fa-hard-drive',
            'size_label'   => $label,
            'is_available' => $info['state'] !== 'unavailable',
        ];
    }

    return ['tiles' => $tiles];
}

function control_block_storage(array $options, array $layout): array
{
    return ['storage' => $layout['storage']];
}

function control_block_download_stats(array $options, array $layout): array
{
    $stats = data_get_download_statistics();
    $last  = is_string($stats['last_download']) ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $stats['last_download']) : false;

    return ['rows' => [
        ['label' => 'Téléchargements',          'value' => number_format((int) $stats['success_count'], 0, ',', ' ')],
        ['label' => 'Volume téléchargé',        'value' => control_format_bytes((float) $stats['total_bytes'])],
        ['label' => 'Fichiers différents',      'value' => number_format((int) $stats['unique_files'], 0, ',', ' ')],
        ['label' => 'Dernier téléchargement',   'value' => $last === false ? '—' : $last->format('d/m/Y H:i')],
    ]];
}

function control_block_text(array $options, array $layout): ?array
{
    $text = is_string($options['text'] ?? null) ? trim($options['text']) : '';

    return $text === '' ? null : ['text' => $text];
}

function control_block_links(array $options, array $layout): ?array
{
    $tiles = [];

    foreach (is_array($options['items'] ?? null) ? $options['items'] : [] as $item) {
        $label = is_array($item) && is_string($item['label'] ?? null) ? trim($item['label']) : '';
        $url   = is_array($item) && is_string($item['url'] ?? null) ? trim($item['url']) : '';

        // Seules les adresses http(s) et internes (?page=...) sont acceptées : jamais « javascript: »
        if ($label === '' || preg_match('~^(https?://[^\s]+|\?page=[A-Za-z0-9_=&%.-]+)$~i', $url) !== 1) {
            error_log('Depot : lien ignoré dans un bloc « links » (nom ou adresse invalide dans config/tabs.php).');
            continue;
        }

        $tiles[] = [
            'name'         => $label,
            'url'          => $url,
            'icon'         => data_tab_icon($item['icon'] ?? null, 'fa-solid fa-link'),
            'size_label'   => is_string($item['description'] ?? null) ? trim($item['description']) : '',
            'is_available' => true,
            'external'     => data_tab_bool($item['new_tab'] ?? false, false) && $url[0] !== '?',
        ];
    }

    return $tiles === [] ? null : ['tiles' => $tiles];
}

/**
 * Construit les blocs d'un onglet, prêts à afficher : type, titre, largeur (colonnes sur 12) et données.
 * Un bloc de type inconnu, ou sans contenu, est ignoré.
 */
function control_build_tab_blocks(array $tab, array $layout): array
{
    $types  = control_block_types();
    $blocks = [];

    foreach ($tab['blocks'] as $block) {
        $type = $block['type'];

        if (!isset($types[$type]) || !function_exists('control_block_' . $type)) {
            error_log('Depot : type de bloc inconnu « ' . $type . ' » dans l\'onglet « ' . $tab['id'] . ' ».');
            continue;
        }

        $data = ('control_block_' . $type)($block['options'], $layout);
        if ($data === null) {
            continue;
        }

        $blocks[] = [
            'type'  => $type,
            'title' => $block['title'] ?? $types[$type],
            'span'  => $block['span'],
            'data'  => $data,
        ];
    }

    return $blocks;
}
