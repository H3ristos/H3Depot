<?php

/**
 * Préférences utilisateur : lecture et écriture des fichiers « data/preferences/<ip>.txt ».
 *
 * Format d'un fichier : une ligne « clé=valeur » par préférence (ex : « theme=mocha »).
 * Un fichier par adresse IP ; chaque visiteur ne lit et n'écrit que le sien.
 * Aucun HTML ici. La validité du thème est vérifiée par le contrôleur.
 */

/**
 * Chemin du fichier de préférences d'une adresse IP, ou null si l'IP est invalide.
 *
 * Le nom de fichier est dérivé uniquement d'une IP validée par filter_var() :
 * il ne peut contenir ni « / », ni « \ », ni « .. ».
 * Les « : » des adresses IPv6 sont remplacés par « _ » (interdits dans les noms de fichiers Windows).
 */
function data_preferences_file(string $ip): ?string
{
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return null;
    }

    $name = str_replace(':', '_', strtolower($ip));
    if (!preg_match('/^[0-9a-f._]{1,64}$/', $name)) {
        return null;
    }

    return rtrim(PREFERENCES_PATH, '/\\') . '/' . $name . '.txt';
}

/**
 * Valide une clé et une valeur de préférence (jamais de retour à la ligne ni de « = » parasite).
 */
function data_is_valid_preference(string $key, string $value): bool
{
    return preg_match('/^[a-z_]{1,32}$/', $key) === 1
        && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1;
}

/**
 * Transforme le contenu d'un fichier en tableau clé => valeur (lignes invalides ignorées).
 */
function data_parse_preferences(string $content): array
{
    $preferences = [];

    foreach (preg_split('/\R/', $content) as $line) {
        $parts = explode('=', trim($line), 2);
        if (count($parts) === 2 && data_is_valid_preference($parts[0], $parts[1])) {
            $preferences[$parts[0]] = $parts[1];
        }
    }

    return $preferences;
}

/**
 * Lit toutes les préférences d'une adresse IP.
 *
 * Retourne un tableau vide si aucune préférence n'existe, et null en cas d'erreur
 * (IP invalide, fichier illisible) : l'appelant applique alors ses valeurs par défaut.
 */
function data_read_preferences(string $ip): ?array
{
    $file = data_preferences_file($ip);
    if ($file === null) {
        return null;
    }

    if (!is_file($file)) {
        return [];
    }

    $handle = @fopen($file, 'rb');
    if ($handle === false) {
        error_log('Depot : fichier de préférences illisible.');
        return null;
    }

    if (!flock($handle, LOCK_SH)) {
        fclose($handle);
        error_log('Depot : verrou de lecture des préférences impossible.');
        return null;
    }

    $content = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    if ($content === false) {
        error_log('Depot : lecture des préférences impossible.');
        return null;
    }

    return data_parse_preferences($content);
}

/**
 * Enregistre une préférence d'une adresse IP.
 *
 * Seule la clé demandée est modifiée (ou ajoutée) : les autres préférences de cette IP
 * sont conservées, et les fichiers des autres IP ne sont jamais ouverts.
 * La lecture et l'écriture se font sous un même verrou exclusif (flock) : deux changements
 * simultanés ne peuvent pas s'écraser.
 */
function data_write_preference(string $ip, string $key, string $value): bool
{
    $file = data_preferences_file($ip);
    if ($file === null || !data_is_valid_preference($key, $value)) {
        return false;
    }

    $dir = dirname($file);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log('Depot : dossier de préférences inaccessible.');
        return false;
    }

    $handle = @fopen($file, 'c+b'); // crée le fichier s'il n'existe pas, sans le tronquer
    if ($handle === false) {
        error_log('Depot : fichier de préférences non inscriptible.');
        return false;
    }

    $saved = false;

    if (flock($handle, LOCK_EX)) {
        $content = stream_get_contents($handle);
        $preferences = data_parse_preferences($content === false ? '' : $content);
        $preferences[$key] = $value;

        $lines = [];
        foreach ($preferences as $k => $v) {
            $lines[] = $k . '=' . $v;
        }
        $output = implode("\n", $lines) . "\n";

        $saved = rewind($handle)
            && ftruncate($handle, 0)
            && fwrite($handle, $output) === strlen($output)
            && fflush($handle);

        flock($handle, LOCK_UN);
    } else {
        error_log('Depot : verrou d\'écriture des préférences impossible.');
    }

    fclose($handle);

    if (!$saved) {
        error_log('Depot : écriture des préférences échouée.');
        return false;
    }

    @chmod($file, 0600);

    return true;
}
