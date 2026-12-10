<?php

/**
 * Explorateur de fichiers : préférences d'affichage, tri et préparation des éléments.
 */

/**
 * Valeurs acceptées pour chaque préférence d'affichage.
 */
function control_explorer_allowed_values(): array
{
    return [
        'view_mode'       => array_keys(EXPLORER_VIEW_MODES),
        'show_extensions' => ['0', '1'],
        'show_hidden'     => ['0', '1'],
        'sort_by'         => array_keys(EXPLORER_SORT_CRITERIA),
        'sort_order'      => array_keys(EXPLORER_SORT_ORDERS),
    ];
}

/**
 * Encode un chemin pour une URL (les « / » sont conservés).
 */
function control_encode_path(string $path): string
{
    return str_replace('%2F', '/', rawurlencode($path));
}

/**
 * URL d'un dossier d'un disque (sans chemin : la racine du disque).
 */
function control_disk_url(string $diskId, string $path = ''): string
{
    $url = '?page=disk&id=' . rawurlencode($diskId);

    return $path === '' ? $url : $url . '&path=' . control_encode_path($path);
}

/**
 * URL d'un fichier : $page vaut 'file' (affichage dans le navigateur) ou 'download' (téléchargement).
 */
function control_file_url(string $page, string $diskId, string $path): string
{
    return '?page=' . $page . '&id=' . rawurlencode($diskId) . '&path=' . control_encode_path($path);
}

/**
 * Préférences d'affichage du visiteur (valeurs par défaut si absentes ou invalides).
 */
function control_get_explorer_preferences(): array
{
    $preferences = EXPLORER_DEFAULTS;

    $ip = control_get_client_ip();
    if ($ip === null) {
        return $preferences;
    }

    $saved = data_read_preferences($ip) ?? [];

    foreach (control_explorer_allowed_values() as $key => $allowed) {
        if (isset($saved[$key]) && in_array($saved[$key], $allowed, true)) {
            $preferences[$key] = $saved[$key];
        }
    }

    return $preferences;
}

/**
 * Sépare un nom de fichier en nom et extension (avec le point).
 * Un fichier comme « .gitignore » n'a pas d'extension.
 *
 * @return array{0: string, 1: string}
 */
function control_split_file_name(string $name): array
{
    $dot = strrpos($name, '.');

    if ($dot !== false && $dot > 0 && data_get_file_extension($name) !== null) {
        return [substr($name, 0, $dot), substr($name, $dot)];
    }

    return [$name, ''];
}

/**
 * Compare deux éléments : les dossiers d'abord, puis le critère choisi.
 * À critère égal, le nom (croissant) départage.
 */
function control_compare_entries(array $a, array $b, string $sortBy, int $direction): int
{
    if ($a['is_dir'] !== $b['is_dir']) {
        return $a['is_dir'] ? -1 : 1;
    }

    $result = match ($sortBy) {
        'date'  => $a['modified'] <=> $b['modified'],
        'size'  => $a['size'] <=> $b['size'],
        'type'  => strcmp($a['type_key'], $b['type_key']),
        default => strnatcasecmp($a['name'], $b['name']),
    };

    if ($result !== 0) {
        return $result * $direction;
    }

    return strnatcasecmp($a['name'], $b['name']);
}

/**
 * Un élément est-il affiché ? Mêmes règles que l'Explorateur Windows (voir config/explorer.php) :
 *  - Hidden + System : affiché seulement si « Éléments masqués » est coché ET que les fichiers protégés
 *    du système sont autorisés (EXPLORER_SHOW_PROTECTED_SYSTEM_FILES) ;
 *  - Hidden seul     : affiché seulement si « Éléments masqués » est coché ;
 *  - System seul ou aucun attribut : toujours affiché.
 * L'élément n'est jamais supprimé : seule sa présence dans la liste affichée change.
 */
function control_entry_is_visible(array $entry, bool $showHidden): bool
{
    $hidden = (bool) ($entry['hidden'] ?? false);
    $system = (bool) ($entry['system'] ?? false);

    if ($hidden && $system) {
        return $showHidden && EXPLORER_SHOW_PROTECTED_SYSTEM_FILES;
    }

    return $hidden ? $showHidden : true;
}

/**
 * Ajoute à un élément brut tout ce dont la page a besoin pour l'afficher et interagir avec lui :
 * nom affiché, icône, liens (ouverture, téléchargement) et actions du menu contextuel.
 *
 * @param string[] $parentSegments Segments du dossier affiché
 * @param int      $thumbSize      Taille des miniatures d'images (voir THUMBNAIL_MODE_SIZES)
 */
function control_decorate_entry(array $entry, bool $showExtensions, string $diskId, array $parentSegments, int $thumbSize): array
{
    [$base, $extension] = $entry['is_dir'] ? [$entry['name'], ''] : control_split_file_name($entry['name']);
    $typeKey            = strtolower(ltrim($extension, '.'));

    if ($entry['is_dir']) {
        $icon      = ['type' => 'icon', 'value' => FOLDER_ICON];
        $typeLabel = 'Dossier';
    } else {
        $icon      = control_get_file_icon($entry['name']);
        $typeLabel = $typeKey === '' ? 'Fichier' : 'Fichier ' . strtoupper($typeKey);
    }

    $path = implode('/', array_merge($parentSegments, [$entry['name']]));

    // Liens et actions (aucun si le nom ne peut pas être demandé dans l'URL)
    $url         = null;
    $downloadUrl = '';
    $thumbUrl    = '';
    $isVideoThumb = false;
    $newTab      = false;
    $actions     = [];

    if (data_parse_relative_path($path) !== null) {
        if ($entry['is_dir']) {
            $url     = control_disk_url($diskId, $path);
            $actions = ['open', 'new_tab', 'copy_name', 'copy_path'];
        } else {
            $downloadUrl = control_file_url('download', $diskId, $path);
            $previewKind = EXPLORER_PREVIEW_TYPES[$typeKey][0] ?? null;

            if ($previewKind === null) {
                $url     = $downloadUrl; // pas affichable dans le navigateur : l'action normale est le téléchargement
                $actions = ['download', 'copy_name', 'copy_path', 'copy_link', 'copy_download_link', 'copy_download_link_raw'];
            } else {
                $url     = control_file_url('file', $diskId, $path);
                $newTab  = true;
                $verb    = in_array($previewKind, ['image', 'video', 'audio'], true) ? 'preview' : 'open';
                $actions = [$verb, 'download', 'copy_name', 'copy_path', 'copy_link', 'copy_download_link', 'copy_download_link_raw'];
            }

            // Image : miniature à la place de l'icône (« v » = date de l'image : nouvelle adresse si elle change)
            $isVideoThumb = data_is_video_extension($typeKey) && data_video_enabled();
            if ($isVideoThumb || in_array($typeKey, THUMBNAIL_TYPES, true)) {
                $thumbUrl = control_file_url('thumb', $diskId, $path) . '&size=' . $thumbSize . '&v=' . $entry['modified'];
            }
        }
    }

    $entry['type_key']     = $typeKey;
    $entry['type_label']   = $typeLabel;
    $entry['display_name'] = $showExtensions ? $entry['name'] : $base;
    $entry['date_label']   = date('d/m/Y H:i', $entry['modified']);
    $entry['size_label']   = $entry['is_dir'] ? '' : control_format_bytes((float) $entry['size']);
    $entry['icon']         = $icon;
    $entry['display_path'] = '/' . $path;
    $entry['url']          = $url;
    $entry['download_url'] = $downloadUrl;
    $entry['thumb_url']    = $thumbUrl;
    $entry['thumb_video']  = $isVideoThumb;
    $entry['new_tab']      = $newTab;
    $entry['actions']      = $actions;

    return $entry;
}

/**
 * Prépare le contenu à afficher pour un dossier d'un disque virtuel, trié selon les préférences.
 *
 * @param string[] $segments Chemin du dossier dans le disque (validé ; [] = racine)
 * @return array{state: string, is_root: bool, entries: array[], truncated: bool}
 *         state : 'ok', 'empty', 'unavailable' (disque sans emplacement accessible)
 *         ou 'not_found' (le dossier n'existe pas)
 */
function control_build_explorer(array $disk, array $preferences, array $segments): array
{
    $result = ['state' => 'ok', 'is_root' => $segments === [], 'entries' => [], 'truncated' => false];

    $roots = data_get_disk_roots($disk);
    if ($roots === []) {
        $result['state'] = 'unavailable';
        return $result;
    }

    $directories = data_find_directories($roots, $segments);
    if ($directories === []) {
        $result['state'] = 'not_found';
        return $result;
    }

    // Liste lue dans le cache (relue sur le disque seulement si le dossier a changé)
    $listing        = data_get_directory_listing($directories, EXPLORER_MAX_ENTRIES);
    $showExtensions = $preferences['show_extensions'] === '1';
    $showHidden     = ($preferences['show_hidden'] ?? '0') === '1';
    $thumbSize      = THUMBNAIL_MODE_SIZES[$preferences['view_mode']] ?? 64;

    $entries = [];
    foreach ($listing['entries'] as $entry) {
        if (!control_entry_is_visible($entry, $showHidden)) {
            continue;
        }

        $entries[] = control_decorate_entry($entry, $showExtensions, $disk['id'], $segments, $thumbSize);
    }

    $direction = $preferences['sort_order'] === 'desc' ? -1 : 1;
    usort($entries, fn(array $a, array $b): int => control_compare_entries($a, $b, $preferences['sort_by'], $direction));

    $result['state']     = $entries === [] ? 'empty' : 'ok';
    $result['entries']   = $entries;
    $result['truncated'] = $listing['truncated'];

    return $result;
}

/**
 * Fil d'Ariane : le disque, puis chaque dossier du chemin. Le dernier élément (dossier courant)
 * n'a pas de lien. parent_url est le lien du dossier parent (null à la racine).
 *
 * @param string[] $segments
 */
function control_build_breadcrumb(array $disk, array $segments): array
{
    $items   = [['label' => $disk['name'], 'url' => control_disk_url($disk['id'])]];
    $current = [];

    foreach ($segments as $segment) {
        $current[] = $segment;
        $items[]   = ['label' => $segment, 'url' => control_disk_url($disk['id'], implode('/', $current))];
    }

    $last      = count($items) - 1;
    $parentUrl = $last > 0 ? $items[$last - 1]['url'] : null;
    $items[$last]['url'] = null;

    return ['items' => $items, 'parent_url' => $parentUrl];
}

/**
 * Données de la barre d'outils (page/template/tools.php).
 */
function control_build_tools(string $diskId, string $path, array $preferences, string $csrfToken): array
{
    return [
        'action_url'      => EXPLORER_SAVE_ACTION,
        'csrf_token'      => $csrfToken,
        'share_url'       => SHARE_CREATE_ACTION,
        'disk_id'         => $diskId,
        'path'            => $path,
        'view_modes'      => EXPLORER_VIEW_MODES,
        'sort_criteria'   => EXPLORER_SORT_CRITERIA,
        'sort_orders'     => EXPLORER_SORT_ORDERS,
        'view_mode'       => $preferences['view_mode'],
        'show_extensions' => $preferences['show_extensions'] === '1',
        'show_hidden'     => ($preferences['show_hidden'] ?? '0') === '1',
        'sort_by'         => $preferences['sort_by'],
        'sort_order'      => $preferences['sort_order'],
    ];
}

/**
 * Action POST : enregistre une ou plusieurs préférences d'affichage, puis revient au dossier affiché.
 */
function control_save_view_action(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        control_404();
        return;
    }

    if (!control_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo 'Session expirée : rechargez la page.';
        return;
    }

    $diskId = $_POST['disk'] ?? '';
    $disk   = is_string($diskId) ? data_get_disk_by_id($diskId) : null;
    if ($disk === null) {
        control_404();
        return;
    }

    $ip = control_get_client_ip();
    if ($ip === null) {
        error_log('Depot : adresse IP indéterminable, préférence d\'affichage non enregistrée.');
    } else {
        foreach (control_explorer_allowed_values() as $key => $allowed) {
            $value = $_POST[$key] ?? null;
            if (is_string($value) && in_array($value, $allowed, true)) {
                data_write_preference($ip, $key, $value);
            }
        }
    }

    // Retour sur la recherche si l'action vient de la page de recherche
    $searchQuery = $_POST['q'] ?? '';
    if (is_string($searchQuery) && trim($searchQuery) !== '') {
        header('Location: ?page=search&q=' . rawurlencode(trim($searchQuery)), true, 303);
        return;
    }

    // Retour dans le dossier affiché (chemin validé, sinon racine du disque)
    $path     = $_POST['path'] ?? '';
    $segments = is_string($path) ? data_parse_relative_path($path) : null;

    header('Location: ' . control_disk_url($disk['id'], implode('/', $segments ?? [])), true, 303);
}
