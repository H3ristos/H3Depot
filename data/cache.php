<?php

/**
 * Cache persistant sur système de fichiers (JSON, sans base de données).
 *
 * Organisation de CACHE_PATH :
 *   <espace de noms>/<sha256 de la clé>.json   entrées (used, dirs)
 *   thumbs/xx/<sha256>.<ext>                   miniatures (voir data/thumbnails.php)
 *   state.json, refresh.lock                   état et verrou de l'actualisation (voir data/refresh.php)
 *
 * Sécurité : dossier hors de www/ (0700), fichiers en 0600, JSON uniquement (jamais unserialize),
 * noms de fichiers dérivés d'un hachage (aucun chemin fourni par un visiteur), écriture atomique.
 * Une entrée illisible ou invalide est simplement ignorée : un échec du cache n'est jamais bloquant.
 */

// Version du format des entrées : une entrée d'une autre version est ignorée (puis recalculée)
const CACHE_FORMAT_VERSION = 1;

function data_cache_base_dir(): string
{
    return rtrim(CACHE_PATH, '/\\');
}

/**
 * Crée un dossier du cache (0700) ; le dossier de base reçoit aussi un .htaccess de secours.
 */
function data_cache_prepare_dir(string $dir): bool
{
    if (is_dir($dir)) {
        return is_writable($dir);
    }

    if (!@mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log('Depot : dossier de cache inaccessible : ' . $dir);
        return false;
    }

    $base = data_cache_base_dir();
    if (!is_file($base . '/.htaccess')) {
        @file_put_contents(
            $base . '/.htaccess',
            "# Le cache ne doit jamais être servi par le serveur web.\n"
            . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n"
        );
    }

    return true;
}

/**
 * Écrit un fichier de façon atomique (fichier temporaire puis renommage) : un lecteur voit
 * toujours l'ancienne version complète ou la nouvelle, jamais un fichier à moitié écrit.
 */
function data_cache_write_atomic(string $file, string $data): bool
{
    $dir = dirname($file);
    if (!data_cache_prepare_dir($dir)) {
        return false;
    }

    $tmp = @tempnam($dir, 'tmp_');
    if ($tmp === false) {
        return false;
    }

    if (@file_put_contents($tmp, $data) !== strlen($data) || !@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }

    @chmod($file, 0600);

    return true;
}

/**
 * Fichier d'une entrée. L'espace de noms est une valeur du code ; la clé est hachée.
 */
function data_cache_file(string $namespace, string $key): string
{
    return data_cache_base_dir() . '/' . $namespace . '/' . hash('sha256', $key) . '.json';
}

/**
 * Lit un fichier d'entrée : ['stored_at' => int, 'value' => array], ou null (absent ou invalide).
 */
function data_cache_read_file(string $file): ?array
{
    $raw = @file_get_contents($file);
    if ($raw === false) {
        return null;
    }

    $decoded = json_decode($raw, true);

    if (!is_array($decoded)
        || ($decoded['v'] ?? null) !== CACHE_FORMAT_VERSION
        || !is_int($decoded['stored_at'] ?? null)
        || !is_array($decoded['value'] ?? null)) {
        return null;
    }

    return ['stored_at' => $decoded['stored_at'], 'value' => $decoded['value']];
}

/**
 * Écrit un fichier d'entrée (la valeur précédente reste en place si l'écriture échoue).
 */
function data_cache_write_file(string $file, array $value): bool
{
    $json = json_encode(
        ['v' => CACHE_FORMAT_VERSION, 'stored_at' => time(), 'value' => $value],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    return $json !== false && data_cache_write_atomic($file, $json);
}

/**
 * Lit une entrée du cache, quel que soit son âge : le rafraîchissement est fait en arrière-plan,
 * une valeur ancienne reste utilisable pendant sa mise à jour.
 */
function data_cache_read(string $namespace, string $key): ?array
{
    return data_cache_read_file(data_cache_file($namespace, $key));
}

function data_cache_write(string $namespace, string $key, array $value): bool
{
    return data_cache_write_file(data_cache_file($namespace, $key), $value);
}

/**
 * Fichiers d'entrées d'un espace de noms.
 *
 * @return string[]
 */
function data_cache_list(string $namespace): array
{
    $dir   = data_cache_base_dir() . '/' . $namespace;
    $names = @scandir($dir);
    $files = [];

    foreach ($names === false ? [] : $names as $name) {
        if (preg_match('/^[0-9a-f]{64}\.json$/', $name) === 1) {
            $files[] = $dir . '/' . $name;
        }
    }

    return $files;
}
