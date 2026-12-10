<?php

/**
 * Liens de téléchargement courts : un fichier JSON par lien dans SHARE_PATH
 * (code, disque, chemin, date d'expiration). Aucune base de données, aucun HTML.
 */

function data_share_ttl(): int
{
    return max(60, (int) SHARE_LINK_TTL);
}

function data_share_code_length(): int
{
    return min(32, max(8, (int) SHARE_CODE_LENGTH));
}

/**
 * Un code est-il bien formé ? (jamais utilisé dans un chemin sans cette vérification)
 */
function data_share_code_is_valid(string $code): bool
{
    return preg_match('/^[A-Za-z0-9]{8,32}$/', $code) === 1;
}

function data_share_file(string $code): string
{
    return rtrim(SHARE_PATH, '/\\') . '/' . $code . '.json';
}

/**
 * Supprime les liens expirés (au plus 200 fichiers examinés par appel).
 */
function data_share_purge_expired(): void
{
    $names = @scandir(SHARE_PATH);
    if ($names === false) {
        return;
    }

    $checked = 0;
    foreach ($names as $name) {
        if (preg_match('/^([A-Za-z0-9]{8,32})\.json$/', $name, $m) !== 1) {
            continue;
        }
        if (++$checked > 200) {
            break;
        }
        data_share_read($m[1]); // supprime le fichier s'il est expiré ou illisible
    }
}

/**
 * Crée un lien court pour un fichier d'un disque. Retourne ['code' => ..., 'expires' => timestamp] ou null.
 */
function data_share_create(string $diskId, string $path): ?array
{
    $dir = rtrim(SHARE_PATH, '/\\');
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        error_log('Depot : dossier des liens de téléchargement inaccessible.');
        return null;
    }

    data_share_purge_expired();

    $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $expires  = time() + data_share_ttl();
    $record   = json_encode(['disk' => $diskId, 'path' => $path, 'expires' => $expires], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $code = '';
        for ($i = 0, $n = data_share_code_length(); $i < $n; $i++) {
            $code .= $alphabet[random_int(0, 61)];
        }

        // Mode « x » : échoue si le code existe déjà (jamais d'écrasement)
        $handle = @fopen(data_share_file($code), 'xb');
        if ($handle === false) {
            continue;
        }

        $written = fwrite($handle, (string) $record) === strlen((string) $record);
        fclose($handle);

        if (!$written) {
            @unlink(data_share_file($code));
            return null;
        }

        @chmod(data_share_file($code), 0600);

        return ['code' => $code, 'expires' => $expires];
    }

    return null;
}

/**
 * Lit un lien : ['disk' => ..., 'path' => ..., 'expires' => ...], ou null s'il n'existe pas.
 * Un lien expiré est supprimé et retourne null aussi ; 'expired' => true l'indique via data_share_status().
 */
function data_share_read(string $code): ?array
{
    $status = data_share_status($code);

    return $status['record'];
}

/**
 * @return array{state: string, record: ?array} state : 'ok', 'expired' ou 'missing'
 */
function data_share_status(string $code): array
{
    if (!data_share_code_is_valid($code)) {
        return ['state' => 'missing', 'record' => null];
    }

    $file = data_share_file($code);
    $raw  = is_file($file) ? @file_get_contents($file) : false;
    if ($raw === false) {
        return ['state' => 'missing', 'record' => null];
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || !is_string($data['disk'] ?? null) || !is_string($data['path'] ?? null) || !is_int($data['expires'] ?? null)) {
        @unlink($file);
        return ['state' => 'missing', 'record' => null];
    }

    if ($data['expires'] < time()) {
        @unlink($file);
        return ['state' => 'expired', 'record' => null];
    }

    return ['state' => 'ok', 'record' => $data];
}
