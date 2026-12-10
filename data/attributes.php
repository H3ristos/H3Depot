<?php

/**
 * Attributs Windows des fichiers et dossiers : « Hidden » (masqué) et « System » (système).
 * Aucune présentation (HTML) ici. Le filtrage à l'affichage est fait par control/explorer.php.
 *
 * PHP ne sait pas lire ces attributs (stat() ne les expose pas). Sous Windows, ils sont lus avec la
 * commande « dir /a:h » et « dir /a:s » de cmd.exe, une fois par dossier listé : le résultat est
 * ensuite gardé dans le cache de la liste du dossier (voir data/entries.php).
 *
 * Sécurité : le dossier est donné à cmd.exe comme répertoire courant du processus ; aucun nom ni
 * chemin n'est jamais placé dans la ligne de commande (pas d'injection possible).
 */

/**
 * Noms des éléments d'un dossier qui ont un attribut donné (« dir /a:<attribut> /b »).
 *
 * @param string $attribute 'h' (masqué) ou 's' (système)
 * @return string[]|null Noms en UTF-8 ; null si cmd.exe n'a pas pu être lancé
 */
function data_windows_attribute_names(string $directory, string $attribute): ?array
{
    if (!in_array($attribute, ['h', 's'], true) || !function_exists('proc_open')) {
        return null;
    }

    $shell = getenv('COMSPEC');
    if (!is_string($shell) || $shell === '') {
        $shell = 'cmd.exe';
    }

    // /u : sortie en UTF-16 (les noms accentués ne dépendent pas de la page de code de la console)
    // /d : ignore les commandes AutoRun du registre
    $command = [$shell, '/u', '/d', '/c', 'dir', '/a:' . $attribute, '/b'];
    $null    = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';

    $process = @proc_open(
        $command,
        [0 => ['file', $null, 'r'], 1 => ['pipe', 'w'], 2 => ['file', $null, 'w']],
        $pipes,
        $directory,
        null,
        ['bypass_shell' => true]
    );

    if (!is_resource($process)) {
        return null;
    }

    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process); // code de sortie 1 = aucun élément : ce n'est pas une erreur

    if ($output === false) {
        return null;
    }

    return data_parse_utf16_name_list($output);
}

/**
 * Convertit la sortie UTF-16 (little endian) de « dir /b » en liste de noms UTF-8.
 *
 * @return string[]
 */
function data_parse_utf16_name_list(string $output): array
{
    if (str_starts_with($output, "\xFF\xFE")) {
        $output = substr($output, 2); // BOM
    }

    if (strlen($output) % 2 === 1) {
        $output = substr($output, 0, -1);
    }

    $text = function_exists('mb_convert_encoding')
        ? data_convert_encoding($output, 'UTF-8', 'UTF-16LE')
        : (function_exists('iconv') ? (string) iconv('UTF-16LE', 'UTF-8//IGNORE', $output) : '');

    $names = [];
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
        $line = trim($line, "\r\n");
        if ($line !== '') {
            $names[] = $line;
        }
    }

    return $names;
}

/**
 * Clé de comparaison d'un nom (Windows ne distingue pas les majuscules des minuscules).
 */
function data_attribute_name_key(string $name): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
}

/**
 * Attributs « masqué » et « système » des éléments d'un dossier.
 *
 * Sous Windows, ils viennent du système de fichiers (dir /a:h et dir /a:s). En plus, les noms de
 * EXPLORER_FALLBACK_SYSTEM_NAMES ($RECYCLE.BIN, System Volume Information, desktop.ini...) sont
 * TOUJOURS considérés comme masqués + système, même si la lecture des attributs échoue ou renvoie
 * une liste vide : ce sont des éléments système qui ne doivent jamais apparaître.
 * Hors Windows, seule cette liste de noms s'applique (il n'y a pas d'attributs à lire).
 *
 * @param string   $directory Chemin canonique du dossier
 * @param string[] $names     Noms (UTF-8) des éléments du dossier
 * @return array<string, array{hidden: bool, system: bool}> Indexé par nom
 */
function data_get_entry_attributes(string $directory, array $names): array
{
    $hiddenSet = [];
    $systemSet = [];

    foreach (EXPLORER_FALLBACK_SYSTEM_NAMES as $name) {
        if (is_string($name)) {
            $hiddenSet[data_attribute_name_key($name)] = true;
            $systemSet[data_attribute_name_key($name)] = true;
        }
    }

    if (data_is_windows()) {
        $hiddenNames = data_windows_attribute_names($directory, 'h');
        $systemNames = $hiddenNames === null ? null : data_windows_attribute_names($directory, 's');

        if ($hiddenNames === null || $systemNames === null) {
            error_log('Depot : attributs Windows illisibles (cmd.exe), liste de noms système seule utilisée.');
        } else {
            foreach ($hiddenNames as $name) {
                $hiddenSet[data_attribute_name_key($name)] = true;
            }
            foreach ($systemNames as $name) {
                $systemSet[data_attribute_name_key($name)] = true;
            }
        }
    }

    $attributes = [];
    foreach ($names as $name) {
        $key = data_attribute_name_key($name);
        $attributes[$name] = [
            'hidden' => isset($hiddenSet[$key]),
            'system' => isset($systemSet[$key]),
        ];
    }

    return $attributes;
}
