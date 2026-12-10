<?php

/**
 * Index de recherche de tous les fichiers et dossiers d'un disque virtuel (principe d'Everything).
 *
 * Construction : pendant l'actualisation en arrière-plan (data/refresh.php), au cours du parcours
 * déjà fait pour l'espace utilisé. Le fichier est écrit à part puis renommé : une recherche voit
 * toujours un index complet (l'ancien tant que le nouveau n'est pas terminé).
 *
 * Fichier : CACHE_PATH/index/<id du disque>.idx, une ligne par élément (UTF-8) :
 *   nom normalisé \t d|f[h] \t taille \t date \t chemin relatif (casse d'origine) \n
 * (d = dossier, f = fichier, h ajouté si l'élément est masqué : voir SEARCH_HIDDEN_NAMES)
 * Le nom est en minuscules et sans accents : « é » est trouvé en tapant « e ».
 *
 * Recherche : comme Everything, le texte tapé est cherché dans le NOM (n'importe où) :
 *   - plusieurs mots = tous doivent être présents (« rapport 2024 ») ;
 *   - "entre guillemets" = expression exacte ;
 *   - !mot = exclut les noms contenant ce mot ;
 *   - * et ? = jokers sur le nom entier (« *.pdf », « photo??.jpg ») ;
 *   - un mot contenant / ou \ est cherché dans le chemin complet (« documents/factures »).
 */

/**
 * Minuscules et sans accents, pour comparer sans tenir compte de la casse ni des accents.
 */
function data_search_normalize(string $value): string
{
    static $map = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
        'œ' => 'oe', 'æ' => 'ae',
    ];

    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);

    return strtr($value, $map);
}

function data_index_dir(): string
{
    return data_cache_base_dir() . '/index';
}

function data_index_file(string $diskId): string
{
    return data_index_dir() . '/' . preg_replace('/[^A-Za-z0-9_-]/', '_', $diskId) . '.idx';
}

/**
 * Fichiers d'index existants.
 *
 * @return string[]
 */
function data_index_files(): array
{
    $files = [];
    foreach (data_get_disks() as $disk) {
        $file = data_index_file($disk['id']);
        if (is_file($file)) {
            $files[$disk['id']] = $file;
        }
    }

    return $files;
}

function data_index_is_ready(): bool
{
    return data_index_files() !== [];
}

/**
 * Date de la dernière construction de l'index (la plus ancienne parmi les disques), ou null.
 */
function data_index_built_at(): ?int
{
    $times = array_map('filemtime', data_index_files());

    return $times === [] ? null : (int) min($times);
}

// ---------------------------------------------------------------------------------------------
// Construction
// ---------------------------------------------------------------------------------------------

/**
 * Ouvre l'écriture d'un nouvel index (fichier temporaire). Retourne null si impossible.
 *
 * @return array{handle: resource, tmp: string, final: string, count: int, hidden_dirs: array}|null
 */
function data_index_begin(string $diskId): ?array
{
    if (!data_cache_prepare_dir(data_index_dir())) {
        return null;
    }

    $final  = data_index_file($diskId);
    $tmp    = $final . '.tmp';
    $handle = @fopen($tmp, 'wb');

    return $handle === false ? null : ['handle' => $handle, 'tmp' => $tmp, 'final' => $final, 'count' => 0, 'hidden_dirs' => []];
}

/**
 * Ajoute un élément (appelée par data_scan_paths pour chaque dossier et fichier).
 */
function data_index_write(?array &$writer, string $root, string $full, bool $isDir, array $stat): void
{
    if ($writer === null) {
        return;
    }

    $relative = ltrim(substr($full, strlen(rtrim($root, '/'))), '/');
    if ($relative === '' || strpbrk($relative, "\t\n\r") !== false) {
        return; // nom impossible à stocker sur une ligne (très rare, Linux uniquement)
    }

    $relative = data_name_to_utf8($relative);
    $slash    = strrpos($relative, '/');
    $name     = $slash === false ? $relative : substr($relative, $slash + 1);
    $parent   = $slash === false ? '' : substr($relative, 0, $slash);

    // Masqué : par son nom, ou parce que son dossier parent l'est (le parcours voit toujours le parent d'abord)
    $hidden = data_index_name_is_hidden($name) || ($parent !== '' && isset($writer['hidden_dirs'][$parent]));
    if ($hidden && $isDir) {
        $writer['hidden_dirs'][$relative] = true;
    }

    fwrite($writer['handle'], data_search_normalize($name) . "\t" . ($isDir ? 'd' : 'f') . ($hidden ? 'h' : '') . "\t"
        . ($isDir ? 0 : (int) $stat['size']) . "\t" . (int) $stat['mtime'] . "\t" . $relative . "\n");

    $writer['count']++;
}

/**
 * Ce nom est-il celui d'un élément masqué ? (voir SEARCH_HIDDEN_NAMES)
 */
function data_index_name_is_hidden(string $name): bool
{
    if (!data_is_windows()) {
        return $name !== '' && $name[0] === '.';
    }

    $lower = strtolower($name);
    if (in_array($lower, SEARCH_HIDDEN_NAMES, true)) {
        return true;
    }

    foreach (SEARCH_HIDDEN_PREFIXES as $prefix) {
        if (str_starts_with($lower, $prefix)) {
            return true;
        }
    }

    return false;
}

/**
 * Termine l'écriture : le nouvel index remplace l'ancien d'un seul coup.
 */
function data_index_commit(array &$writer): bool
{
    $ok = fclose($writer['handle']);
    $writer['handle'] = null;

    if ($ok && @rename($writer['tmp'], $writer['final'])) {
        @chmod($writer['final'], 0600);
        return true;
    }

    @unlink($writer['tmp']);

    return false;
}

/**
 * Abandonne l'écriture (l'ancien index est conservé).
 */
function data_index_abort(array &$writer): void
{
    if (is_resource($writer['handle'] ?? null)) {
        fclose($writer['handle']);
    }
    $writer['handle'] = null;
    @unlink($writer['tmp']);
}

// ---------------------------------------------------------------------------------------------
// Recherche
// ---------------------------------------------------------------------------------------------

/**
 * Analyse la requête : mots à trouver, mots exclus, jokers, chemins.
 *
 * @return array{include: array[], exclude: array[]} chaque terme : kind (text|wild|path), value (texte ou regex)
 */
function data_index_parse_query(string $query): array
{
    $terms = ['include' => [], 'exclude' => []];

    preg_match_all('/(!?)(?:"([^"]*)"|(\S+))/u', $query, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) {
        $text = ($match[2] ?? '') !== '' ? $match[2] : ($match[3] ?? '');
        $text = data_search_normalize(trim($text));
        if ($text === '') {
            continue;
        }

        $text = str_replace('\\', '/', $text);

        if (str_contains($text, '/')) {
            $term = ['kind' => 'path', 'value' => $text];
        } elseif (strpbrk($text, '*?') !== false) {
            $regex = '#^' . str_replace(['\*', '\?'], ['.*', '.'], preg_quote($text, '#')) . '$#us';
            $term  = ['kind' => 'wild', 'value' => $regex];
        } else {
            $term = ['kind' => 'text', 'value' => $text];
        }

        $terms[$match[1] === '!' ? 'exclude' : 'include'][] = $term;
    }

    return $terms;
}

/**
 * Un terme correspond-il à cette ligne ? $name = nom normalisé ; $relative = chemin relatif (calculé à la demande).
 */
function data_index_term_matches(array $term, string $name, callable $relative): bool
{
    return match ($term['kind']) {
        'text'  => str_contains($name, $term['value']),
        'wild'  => preg_match($term['value'], $name) === 1,
        default => str_contains(data_search_normalize($relative()), $term['value']),
    };
}

/**
 * Cherche dans l'index de tous les disques.
 *
 * @return array{results: array[], total: int, complete: bool}
 *   results : au plus $limit éléments [disk_id, rel_path, entry => [name, is_dir, size, modified, hidden, system]]
 *   total   : nombre de correspondances (compté même au-delà de $limit)
 *   complete: false si la durée maximale a été atteinte avant la fin de l'index
 * $includeHidden : false = les éléments masqués ne sont ni listés ni comptés
 */
function data_index_search(string $query, int $limit, float $timeLimit, bool $includeHidden = true): array
{
    $terms    = data_index_parse_query($query);
    $results  = [];
    $seen     = [];
    $total    = 0;
    $complete = true;
    $deadline = microtime(true) + $timeLimit;
    $line     = '';
    $fields   = null;
    $relative = static function () use (&$line, &$fields): string {
        $fields ??= explode("\t", rtrim($line, "\n"), 5);

        return $fields[4] ?? '';
    };

    if ($terms['include'] === []) {
        return ['results' => [], 'total' => 0, 'complete' => true];
    }

    foreach (data_index_files() as $diskId => $file) {
        $handle = @fopen($file, 'rb');
        if ($handle === false) {
            continue;
        }

        $lines = 0;

        while (($line = fgets($handle)) !== false) {
            if ((++$lines & 0x3FFF) === 0 && microtime(true) > $deadline) {
                $complete = false;
                break;
            }

            $tab = strpos($line, "\t");
            if ($tab === false) {
                continue;
            }

            // Éléments masqués : « h » juste après le type (d ou f), voir data_index_write
            if (!$includeHidden && ($line[$tab + 2] ?? '') === 'h') {
                continue;
            }

            $name   = substr($line, 0, $tab);
            $fields = null;

            $match = true;
            foreach ($terms['include'] as $term) {
                if (!data_index_term_matches($term, $name, $relative)) {
                    $match = false;
                    break;
                }
            }
            if (!$match) {
                continue;
            }

            foreach ($terms['exclude'] as $term) {
                if (data_index_term_matches($term, $name, $relative)) {
                    $match = false;
                    break;
                }
            }
            if (!$match) {
                continue;
            }

            $total++;

            if (count($results) >= $limit) {
                continue; // on continue seulement pour compter
            }

            $fields ??= explode("\t", rtrim($line, "\n"), 5);
            if (count($fields) < 5) {
                continue;
            }

            [, $flag, $size, $modified, $rel] = $fields;

            $key = $diskId . '|' . $flag . '|' . $rel;
            if (isset($seen[$key])) {
                $total--; // même élément présent dans deux emplacements du disque
                continue;
            }
            $seen[$key] = true;

            $slash     = strrpos($rel, '/');
            $results[] = [
                'disk_id'  => $diskId,
                'rel_path' => $rel,
                'entry'    => [
                    'name'     => $slash === false ? $rel : substr($rel, $slash + 1),
                    'is_dir'   => $flag[0] === 'd',
                    'size'     => $flag[0] === 'd' ? null : (int) $size,
                    'modified' => (int) $modified,
                    'hidden'   => str_contains($flag, 'h'),
                    'system'   => false,
                ],
            ];
        }

        fclose($handle);

        if (!$complete) {
            break;
        }
    }

    return ['results' => $results, 'total' => $total, 'complete' => $complete];
}
