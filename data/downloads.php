<?php

/**
 * Historique complet et statistiques des téléchargements.
 *
 *  - data/downloads/history.jsonl  : une ligne JSON par téléchargement, ajoutée à la fin, jamais modifiée
 *                                    ni purgée. C'est la SOURCE DE VÉRITÉ.
 *  - data/downloads/statistics.json : compteurs cumulés, DÉRIVÉS de l'historique. Absents, invalides ou
 *                                    incohérents, ils sont reconstruits à partir de l'historique.
 *
 * Tous les visiteurs partagent ces fichiers (aucun filtrage par adresse IP).
 * Aucun HTML ici.
 *
 * Cohérence : statistics.json mémorise la taille de history.jsonl qu'il a prise en compte
 * (« history_bytes »). Si elle diffère de la taille réelle du fichier, les statistiques sont obsolètes
 * et sont reconstruites. Toute écriture se fait sous un verrou exclusif (flock) de history.jsonl.
 */

const DOWNLOAD_STATUSES    = ['success', 'failed'];
const DOWNLOAD_TAIL_BYTES  = 262144;  // fenêtre de lecture en fin d'historique (détection des doublons)
const DOWNLOAD_STATS_VERSION = 1;

/**
 * Valide et normalise une entrée d'historique (null si invalide).
 * Sert à la fois avant l'écriture et à la lecture de chaque ligne.
 */
function data_normalize_download_entry(mixed $entry): ?array
{
    if (!is_array($entry)) {
        return null;
    }

    $id        = $entry['id'] ?? null;
    $name      = $entry['name'] ?? null;
    $path      = $entry['path'] ?? null;
    $extension = $entry['extension'] ?? null;
    $size      = $entry['size'] ?? null;
    $date      = $entry['date'] ?? null;
    $ip        = $entry['ip'] ?? null;
    $status    = $entry['status'] ?? null;
    $sent      = $entry['bytes_sent'] ?? 0;
    $reason    = $entry['reason'] ?? null;

    $valid = is_string($id) && preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id)
        && is_string($name) && $name !== '' && strlen($name) <= 255
        && is_string($path) && strlen($path) <= 2048
        && is_string($extension) && preg_match('/^[a-z0-9]{0,16}$/', $extension)
        && is_int($size) && $size >= 0
        && is_string($date) && DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date) !== false
        && ($ip === null || (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false))
        && in_array($status, DOWNLOAD_STATUSES, true)
        && is_int($sent) && $sent >= 0
        && ($reason === null || (is_string($reason) && preg_match('/^[a-z_]{1,32}$/', $reason)));

    if (!$valid) {
        return null;
    }

    return [
        'id'         => $id,
        'name'       => $name,
        'path'       => $path,
        'extension'  => $extension,
        'size'       => $size,
        'date'       => $date,
        'ip'         => $ip,
        'status'     => $status,
        'bytes_sent' => $sent,
        'reason'     => $reason,
    ];
}

/* ------------------------------------------------------------------ */
/* Statistiques                                                        */
/* ------------------------------------------------------------------ */

/**
 * Statistiques vides.
 */
function data_empty_download_statistics(): array
{
    return [
        'version'         => DOWNLOAD_STATS_VERSION,
        'success_count'   => 0,
        'failed_count'    => 0,
        'total_bytes'     => 0,
        'unique_files'    => 0,
        'by_extension'    => [],
        'by_day'          => [],
        'by_month'        => [],
        'last_download'   => null,
        'history_bytes'   => 0,
        'file_keys'       => [], // empreintes des chemins déjà téléchargés (pour compter les fichiers différents)
    ];
}

/**
 * Ajoute une entrée aux statistiques (utilisé pour la mise à jour incrémentale et la reconstruction).
 * Les téléchargements échoués ne comptent que dans « failed_count » : ni volume, ni fichiers, ni dates.
 */
function data_apply_download_to_statistics(array &$stats, array $entry): void
{
    if ($entry['status'] !== 'success') {
        $stats['failed_count']++;
        return;
    }

    $stats['success_count']++;
    $stats['total_bytes'] += $entry['size'];

    $key = substr(sha1($entry['path']), 0, 16);
    if (!isset($stats['file_keys'][$key])) {
        $stats['file_keys'][$key] = 1;
        $stats['unique_files']++;
    }

    $extension = $entry['extension'] === '' ? '-' : $entry['extension'];
    $day       = substr($entry['date'], 0, 10);
    $month     = substr($entry['date'], 0, 7);

    $stats['by_extension'][$extension] = ($stats['by_extension'][$extension] ?? 0) + 1;
    $stats['by_day'][$day]             = ($stats['by_day'][$day] ?? 0) + 1;
    $stats['by_month'][$month]         = ($stats['by_month'][$month] ?? 0) + 1;

    if ($stats['last_download'] === null || strcmp($entry['date'], $stats['last_download']) > 0) {
        $stats['last_download'] = $entry['date'];
    }
}

/**
 * Vérifie la structure de statistiques lues dans le fichier (false : à reconstruire).
 */
function data_statistics_are_valid(mixed $stats): bool
{
    if (!is_array($stats) || ($stats['version'] ?? null) !== DOWNLOAD_STATS_VERSION) {
        return false;
    }

    foreach (['success_count', 'failed_count', 'total_bytes', 'unique_files', 'history_bytes'] as $key) {
        if (!isset($stats[$key]) || !is_int($stats[$key]) || $stats[$key] < 0) {
            return false;
        }
    }

    foreach (['by_extension', 'by_day', 'by_month', 'file_keys'] as $key) {
        if (!isset($stats[$key]) || !is_array($stats[$key])) {
            return false;
        }
    }

    return array_key_exists('last_download', $stats)
        && ($stats['last_download'] === null || is_string($stats['last_download']));
}

/**
 * Lit statistics.json (null si absent, illisible ou invalide).
 */
function data_load_download_statistics(): ?array
{
    $raw = @file_get_contents(DOWNLOADS_STATS_FILE);
    if ($raw === false) {
        return null;
    }

    $stats = json_decode($raw, true);

    return data_statistics_are_valid($stats) ? $stats : null;
}

/**
 * Écrit statistics.json de façon atomique (fichier temporaire puis renommage).
 * Un échec n'affecte jamais l'historique : les statistiques seront simplement reconstruites.
 */
function data_save_download_statistics(array $stats): bool
{
    $tmp = @tempnam(DOWNLOADS_PATH, 'stats_');
    if ($tmp === false) {
        return false;
    }

    $json = json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    if ($json === false || @file_put_contents($tmp, $json) === false || !@rename($tmp, DOWNLOADS_STATS_FILE)) {
        @unlink($tmp);
        return false;
    }

    @chmod(DOWNLOADS_STATS_FILE, 0600);

    return true;
}

/**
 * Reconstruit les statistiques en relisant tout l'historique (flux ouvert, déjà verrouillé par l'appelant).
 * Les lignes invalides sont ignorées. Un même identifiant n'est compté qu'une fois.
 */
function data_compute_statistics_from_history($handle): array
{
    $stats = data_empty_download_statistics();
    $seen  = [];

    rewind($handle);
    while (($line = fgets($handle)) !== false) {
        $entry = data_normalize_download_entry(json_decode($line, true));
        if ($entry === null || isset($seen[$entry['id']])) {
            continue;
        }
        $seen[$entry['id']] = true;
        data_apply_download_to_statistics($stats, $entry);
    }

    $stats['history_bytes'] = (int) (fstat($handle)['size'] ?? 0);

    return $stats;
}

/**
 * Ouvre l'historique en lecture/ajout et prend le verrou exclusif (null en cas d'échec).
 * Crée le dossier et le fichier s'ils n'existent pas.
 *
 * @return resource|null
 */
function data_open_download_history()
{
    if (!is_dir(DOWNLOADS_PATH) && !@mkdir(DOWNLOADS_PATH, 0700, true) && !is_dir(DOWNLOADS_PATH)) {
        error_log('Depot : dossier des téléchargements inaccessible.');
        return null;
    }

    $handle = @fopen(DOWNLOADS_HISTORY_FILE, 'a+b'); // ajout uniquement : jamais de troncature
    if ($handle === false) {
        error_log('Depot : historique des téléchargements inaccessible.');
        return null;
    }

    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        error_log('Depot : verrou de l\'historique des téléchargements impossible.');
        return null;
    }

    return $handle;
}

/**
 * Reconstruit statistics.json à partir de history.jsonl (source de vérité) et retourne les statistiques.
 */
function data_rebuild_download_statistics(): array
{
    $handle = data_open_download_history();
    if ($handle === null) {
        return data_empty_download_statistics();
    }

    $stats = data_compute_statistics_from_history($handle);

    if (!data_save_download_statistics($stats)) {
        error_log('Depot : statistiques des téléchargements non enregistrables (recalculées à la volée).');
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    return $stats;
}

/**
 * Statistiques globales cumulées. Reconstruites si le fichier est absent, invalide ou incohérent
 * avec l'historique.
 */
function data_get_download_statistics(): array
{
    clearstatcache(true, DOWNLOADS_HISTORY_FILE);
    $historyBytes = is_file(DOWNLOADS_HISTORY_FILE) ? (int) @filesize(DOWNLOADS_HISTORY_FILE) : 0;

    $stats = data_load_download_statistics();
    if ($stats !== null && $stats['history_bytes'] === $historyBytes) {
        return $stats;
    }

    if ($historyBytes === 0 && !is_file(DOWNLOADS_HISTORY_FILE)) {
        return data_empty_download_statistics(); // aucun téléchargement encore
    }

    return data_rebuild_download_statistics();
}

/* ------------------------------------------------------------------ */
/* Historique                                                          */
/* ------------------------------------------------------------------ */

/**
 * Ajoute un téléchargement à l'historique, puis met à jour les statistiques.
 *
 * Retourne :
 *  - 'recorded'  : entrée ajoutée ;
 *  - 'duplicate' : cet identifiant est déjà dans l'historique (opération non comptée deux fois) ;
 *  - 'error'     : entrée invalide ou écriture impossible (rien n'est modifié).
 *
 * L'historique est écrit EN PREMIER ; une erreur lors de la mise à jour des statistiques ne le
 * compromet jamais (les statistiques sont alors reconstruites à la prochaine lecture).
 */
function data_append_download(array $entry): string
{
    $entry = data_normalize_download_entry($entry);
    if ($entry === null) {
        error_log('Depot : entrée de téléchargement invalide, non enregistrée.');
        return 'error';
    }

    $line = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($line === false) {
        return 'error';
    }

    $handle = data_open_download_history();
    if ($handle === null) {
        return 'error';
    }

    $result = 'error';

    try {
        $sizeBefore = (int) (fstat($handle)['size'] ?? 0);

        // Protection contre les doubles enregistrements : l'identifiant est-il déjà dans les dernières lignes ?
        if ($sizeBefore > 0) {
            fseek($handle, max(0, $sizeBefore - DOWNLOAD_TAIL_BYTES));
            $tail = stream_get_contents($handle);
            if (is_string($tail) && str_contains($tail, '"id":"' . $entry['id'] . '"')) {
                return 'duplicate';
            }
        }

        // Si la dernière ligne a été coupée (arrêt brutal), on la termine pour ne pas la souder à la nouvelle.
        $prefix = '';
        if ($sizeBefore > 0) {
            fseek($handle, $sizeBefore - 1);
            if (fread($handle, 1) !== "\n") {
                $prefix = "\n";
            }
        }

        $output = $prefix . $line . "\n";
        if (fwrite($handle, $output) !== strlen($output) || !fflush($handle)) {
            error_log('Depot : écriture de l\'historique des téléchargements échouée.');
            return 'error';
        }

        $result = 'recorded';
        @chmod(DOWNLOADS_HISTORY_FILE, 0600);

        // Statistiques : mise à jour incrémentale si elles correspondaient à l'historique d'avant, sinon reconstruction.
        $sizeAfter = (int) (fstat($handle)['size'] ?? 0);
        $stats     = data_load_download_statistics();

        if ($stats !== null && $stats['history_bytes'] === $sizeBefore) {
            data_apply_download_to_statistics($stats, $entry);
            $stats['history_bytes'] = $sizeAfter;
        } else {
            $stats = data_compute_statistics_from_history($handle);
        }

        if (!data_save_download_statistics($stats)) {
            error_log('Depot : statistiques des téléchargements non mises à jour (historique conservé).');
            @unlink(DOWNLOADS_STATS_FILE); // forcera la reconstruction
        }
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    return $result;
}

/**
 * Derniers téléchargements RÉUSSIS, extraits de l'historique complet (les plus récents en dernier).
 * Seule la fin du fichier est lue (fenêtre agrandie au besoin) : l'historique reste intact et complet.
 * Lignes invalides ignorées ; fichier absent ou illisible : tableau vide.
 */
function data_read_recent_downloads(int $limit): array
{
    if ($limit < 1 || !is_file(DOWNLOADS_HISTORY_FILE)) {
        return [];
    }

    $handle = @fopen(DOWNLOADS_HISTORY_FILE, 'rb');
    if ($handle === false) {
        error_log('Depot : historique des téléchargements illisible.');
        return [];
    }

    if (!flock($handle, LOCK_SH)) {
        fclose($handle);
        error_log('Depot : verrou de lecture de l\'historique impossible.');
        return [];
    }

    $size   = (int) (fstat($handle)['size'] ?? 0);
    $window = DOWNLOAD_TAIL_BYTES;
    $found  = [];

    while (true) {
        $offset = max(0, $size - $window);
        $chunk  = ($size > 0 && fseek($handle, $offset) === 0) ? stream_get_contents($handle) : '';
        $found  = [];

        if (is_string($chunk) && $chunk !== '') {
            $lines = preg_split('/\R/', $chunk, -1, PREG_SPLIT_NO_EMPTY);
            if ($offset > 0) {
                array_shift($lines); // première ligne probablement coupée
            }

            foreach (array_reverse($lines) as $line) {
                $entry = data_normalize_download_entry(json_decode($line, true));
                if ($entry !== null && $entry['status'] === 'success') {
                    $found[] = $entry;
                    if (count($found) >= $limit) {
                        break;
                    }
                }
            }
        }

        if (count($found) >= $limit || $offset === 0) {
            break;
        }
        $window *= 4; // pas assez de téléchargements réussis dans la fenêtre : on remonte plus loin
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    return array_reverse($found);
}

/**
 * Contrôle complet : recalcule les statistiques depuis l'historique et les compare à statistics.json.
 * Si elles diffèrent (ou si le fichier est absent/invalide), statistics.json est réécrit.
 * Parcourt tout l'historique : à réserver à une vérification ponctuelle, pas à chaque page.
 *
 * Retourne true si les statistiques étaient déjà cohérentes, false si elles ont dû être corrigées.
 */
function data_verify_download_statistics(): bool
{
    $handle = data_open_download_history();
    if ($handle === null) {
        return false;
    }

    $computed = data_compute_statistics_from_history($handle);
    $stored   = data_load_download_statistics();
    $same     = $stored !== null && $stored == $computed;

    if (!$same && !data_save_download_statistics($computed)) {
        error_log('Depot : statistiques des téléchargements non corrigeables.');
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    return $same;
}
