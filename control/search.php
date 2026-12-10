<?php

/**
 * Recherche à la manière d'Everything : dès la première lettre, le texte tapé est cherché n'importe où
 * dans le nom des fichiers et dossiers du disque (voir data/search_index.php pour la syntaxe).
 *
 * Source : l'index complet construit en arrière-plan. Tant qu'il n'existe pas (premier lancement),
 * repli sur les dossiers déjà ouverts (cache), avec un message.
 */

/**
 * Repli sans index : correspondances dans les listes de dossiers déjà consultées (cache).
 *
 * @return array{results: array[], total: int, complete: bool}
 */
function search_from_cache(string $query, int $limit, float $timeLimit, bool $includeHidden = true): array
{
    $terms = data_index_parse_query($query);
    if ($terms['include'] === []) {
        return ['results' => [], 'total' => 0, 'complete' => true];
    }

    $deadline  = microtime(true) + $timeLimit;
    $complete  = true;
    $results   = [];
    $seen      = [];
    $total     = 0;
    $diskRoots = [];

    foreach (data_get_disks() as $disk) {
        foreach (data_get_disk_info($disk, false)['paths'] as $p) {
            if ($p['status'] === 'ok' && !empty($p['real'])) {
                $root = rtrim(data_normalize_path($p['real']), '/');
                $diskRoots[] = ['id' => $disk['id'], 'root' => $root, 'key' => rtrim(data_path_compare_key($root), '/')];
            }
        }
    }

    foreach (data_cache_list('dirs') as $cacheFile) {
        if (microtime(true) > $deadline) {
            $complete = false;
            break;
        }

        $value = data_cache_read_file($cacheFile)['value'] ?? null;
        if (!is_array($value)) {
            continue;
        }

        foreach (is_array($value['entries'] ?? null) ? $value['entries'] : [] as $entry) {
            if (!is_array($entry) || !is_string($entry['name'] ?? null)) {
                continue;
            }

            if (!$includeHidden && (!empty($entry['hidden']) || !empty($entry['system']))) {
                continue;
            }

            foreach (is_array($value['dirs'] ?? null) ? $value['dirs'] : [] as $dirPath) {
                $full = rtrim(data_normalize_path((string) $dirPath), '/') . '/' . $entry['name'];
                $key  = data_path_compare_key($full);

                foreach ($diskRoots as $dr) {
                    if (!data_key_is_inside($key, $dr['key'])) {
                        continue;
                    }

                    $rel      = ltrim(substr($full, strlen($dr['root'])), '/');
                    $name     = data_search_normalize($entry['name']);
                    $relative = static fn(): string => $rel;

                    foreach ($terms['include'] as $term) {
                        if (!data_index_term_matches($term, $name, $relative)) {
                            continue 3;
                        }
                    }
                    foreach ($terms['exclude'] as $term) {
                        if (data_index_term_matches($term, $name, $relative)) {
                            continue 3;
                        }
                    }

                    $dedup = $dr['id'] . '|' . $key;
                    if (isset($seen[$dedup])) {
                        continue 3;
                    }
                    $seen[$dedup] = true;
                    $total++;

                    if (count($results) < $limit) {
                        $isDir     = (bool) ($entry['is_dir'] ?? false);
                        $results[] = [
                            'disk_id'  => $dr['id'],
                            'rel_path' => $rel,
                            'entry'    => [
                                'name'     => $entry['name'],
                                'is_dir'   => $isDir,
                                'size'     => $isDir ? null : (int) ($entry['size'] ?? 0),
                                'modified' => (int) ($entry['modified'] ?? 0),
                                'hidden'   => (bool) ($entry['hidden'] ?? false),
                                'system'   => (bool) ($entry['system'] ?? false),
                            ],
                        ];
                    }

                    continue 3;
                }
            }
        }
    }

    return ['results' => $results, 'total' => $total, 'complete' => $complete];
}

function control_search(): void
{
    $rawQuery = $_GET['q'] ?? '';
    $query    = is_string($rawQuery) ? trim($rawQuery) : '';
    $error    = null;
    $found    = ['results' => [], 'total' => 0, 'complete' => true];
    $limit    = min((int) SEARCH_MAX_RESULTS, (int) EXPLORER_MAX_ENTRIES);
    $disks    = data_get_disks();
    $indexed  = data_index_is_ready();

    $preferences = control_get_explorer_preferences();
    $showHidden  = ($preferences['show_hidden'] ?? '0') === '1';

    if ($query !== '') {
        $timeLimit = (float) SEARCH_TIME_LIMIT;
        $found     = $indexed
            ? data_index_search($query, $limit, $timeLimit, $showHidden)
            : search_from_cache($query, $limit, $timeLimit, $showHidden);

        if (data_index_parse_query($query)['include'] === []) {
            $error = 'Saisissez au moins un mot à chercher (un mot précédé de ! sert seulement à exclure).';
        }
    }

    // Même présentation que la page d'un disque : préférences, barre d'outils, liste des éléments
    $showExtensions = $preferences['show_extensions'] === '1';
    $thumbSize      = THUMBNAIL_MODE_SIZES[$preferences['view_mode']] ?? 64;

    $entries = [];
    foreach ($found['results'] as $result) {
        if (!control_entry_is_visible($result['entry'], $showHidden)) {
            continue;
        }

        $segments = explode('/', $result['rel_path']);
        array_pop($segments); // dossier parent de l'élément

        $item             = control_decorate_entry($result['entry'], $showExtensions, $result['disk_id'], $segments, $thumbSize);
        $item['disk_id']  = $result['disk_id'];
        $item['location'] = '/' . implode('/', $segments); // dossier qui contient l'élément ('/' = racine du disque)
        $entries[]       = $item;
    }

    $direction = $preferences['sort_order'] === 'desc' ? -1 : 1;
    usort($entries, fn(array $a, array $b): int => control_compare_entries($a, $b, $preferences['sort_by'], $direction));

    $explorer = [
        'state'     => $entries === [] ? 'empty' : 'ok',
        'is_root'   => false,
        'entries'   => $entries,
        'truncated' => false, // message propre à la recherche (voir page/search.php)
    ];

    $search = [
        'query'    => $query,
        'error'    => $error,
        'indexed'  => $indexed,
        'total'    => $found['total'],
        'shown'    => count($entries),
        'complete' => $found['complete'],
        'limit'    => $limit,
        'built_at' => $indexed ? data_index_built_at() : null,
    ];

    $title  = $query === '' ? 'Recherche' : 'Recherche : ' . $query;
    $layout = control_build_layout('search');
    $tools  = control_build_tools($disks[0]['id'] ?? '', '', $preferences, $layout['settings']['csrf_token']);
    $tools['search_query'] = $query;

    // Mise à jour pendant la frappe : seul le résultat est renvoyé (voir le script de page/template/header.php)
    if (($_GET['partial'] ?? '') === '1') {
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        require TEMPLATE_PATH . '/search_results.php';
        return;
    }

    require PAGE_PATH . '/search.php';
}
