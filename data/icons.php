<?php

/**
 * Icônes de fichiers : extension d'un fichier et icônes disponibles sur le disque.
 * Aucune présentation (HTML) ici.
 */

/**
 * Extension d'un nom ou d'un chemin de fichier, en minuscules (null si absente ou invalide).
 * Accepte les séparateurs « / » et « \ ». Seuls lettres et chiffres sont acceptés.
 */
function data_get_file_extension(string $nameOrPath): ?string
{
    $base = basename(str_replace('\\', '/', $nameOrPath));
    $dot  = strrpos($base, '.');

    if ($dot === false || $dot === strlen($base) - 1) {
        return null;
    }

    $extension = strtolower(substr($base, $dot + 1));

    return preg_match('/^[a-z0-9]{1,16}$/', $extension) === 1 ? $extension : null;
}

/**
 * Icônes réellement présentes dans le dossier des icônes : extension => nom du fichier.
 * Le WebP est préféré au PNG. Le dossier n'est lu qu'une fois par requête.
 *
 * Le chemin d'une icône ne provient jamais d'une extension fournie par l'appelant :
 * on ne retourne que des noms de fichiers trouvés dans le dossier.
 */
function data_get_available_icons(): array
{
    static $icons = null;

    if ($icons !== null) {
        return $icons;
    }

    $icons   = [];
    $entries = @scandir(ICONS_PATH);

    if ($entries === false) {
        error_log('Depot : dossier des icônes illisible.');
        return $icons;
    }

    foreach (['png', 'webp'] as $format) { // webp en dernier : il remplace le png
        foreach ($entries as $entry) {
            if (preg_match('/^([a-z0-9]{1,16})\.' . $format . '$/', $entry, $m) && is_file(ICONS_PATH . '/' . $entry)) {
                $icons[$m[1]] = $entry;
            }
        }
    }

    return $icons;
}
