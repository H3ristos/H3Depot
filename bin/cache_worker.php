<?php

/**
 * Actualise le cache en arrière-plan (espace utilisé, listes de dossiers, miniatures).
 *
 * Usage (depuis la racine du projet) :
 *   php bin/cache_worker.php             actualise une fois, seulement si le cache est périmé
 *   php bin/cache_worker.php --force     actualise une fois, même si le cache est récent
 *   php bin/cache_worker.php --daemon    reste actif et actualise à chaque intervalle (CACHE_REFRESH_INTERVAL)
 *
 * Indépendant des visites : à lancer par une tâche planifiée (cron, Planificateur de tâches Windows),
 * ou en continu avec --daemon. Sans cela, une visite le lance toute seule quand le cache est périmé
 * (CACHE_AUTO_START). Un seul calcul à la fois : un second lancement simultané s'arrête aussitôt.
 *
 * À lancer avec le même utilisateur que le serveur web (sinon le site ne pourra pas lire le cache).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Configuration et fonctions de données (voir bootstrap.php)
require_once __DIR__ . '/../bootstrap.php';
depot_bootstrap('cli');

set_time_limit(0);

function worker_log(string $message): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
}

/**
 * Une actualisation, sous verrou. Retourne false si une autre est déjà en cours ou si elle a échoué.
 */
function worker_run_once(bool $force, bool $quiet = false): bool
{
    clearstatcache(); // en mode continu, PHP ne doit pas réutiliser les dates et tailles du passage précédent

    $lock = data_refresh_acquire_lock();
    if ($lock === null) {
        if (is_dir(data_cache_base_dir()) && is_writable(data_cache_base_dir())) {
            $quiet || worker_log('Actualisation déjà en cours : rien à faire.'); // pas une erreur (cron)
            return true;
        }

        worker_log('Erreur : dossier du cache inaccessible en écriture : ' . data_cache_base_dir());
        return false;
    }

    try {
        // Un autre worker vient peut-être de terminer pendant l'attente du verrou
        if (!$force && !data_refresh_is_due(data_refresh_read_state(true))) {
            $quiet || worker_log('Cache à jour : rien à faire.');
            return true;
        }

        $start = microtime(true);
        data_refresh_write_state(['last_start' => time(), 'last_attempt' => time()]);
        worker_log('Actualisation du cache…');

        try {
            $report = data_refresh_run();
        } catch (\Throwable $error) {
            // Le cache existant n'a pas été touché : la dernière valeur valide reste utilisée
            data_refresh_write_state(['last_error' => date('c') . ' ' . $error->getMessage()]);
            worker_log('Échec : ' . $error->getMessage());
            return false;
        }

        $duration = round(microtime(true) - $start, 1);
        data_refresh_write_state([
            'last_success' => time(),
            'last_error'   => $report['errors'] === [] ? null : date('c') . ' ' . implode(' | ', array_slice($report['errors'], 0, 5)),
            'duration'     => $duration,
            'report'       => $report,
        ]);

        worker_log('Terminé en ' . $duration . ' s : ' . json_encode($report, JSON_UNESCAPED_UNICODE));
        foreach ($report['errors'] as $message) {
            worker_log('Erreur : ' . $message);
        }

        return true;
    } finally {
        data_refresh_release_lock($lock);
    }
}

$arguments = array_slice($argv, 1);
$force     = in_array('--force', $arguments, true);

if (!in_array('--daemon', $arguments, true)) {
    exit(worker_run_once($force) ? 0 : 1);
}

worker_log('Mode continu : actualisation toutes les ' . data_refresh_interval() . ' s (Ctrl+C pour arrêter).');

while (true) {
    worker_run_once($force, true);
    $force = false;
    sleep(30); // le prochain passage n'agit que lorsque l'intervalle est écoulé
}
