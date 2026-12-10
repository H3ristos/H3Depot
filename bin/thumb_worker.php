<?php

/**
 * Crée en arrière-plan les miniatures de vidéos demandées par le site (dossier thumbs-queue du cache).
 *
 * Lancé tout seul quand une vidéo sans miniature est affichée ; un seul à la fois (verrou), il traite
 * les demandes une par une (les plus récentes d'abord) puis s'arrête. Ainsi le site reste fluide même
 * avec des dizaines de films dans un dossier : l'icône est remplacée par l'image dès qu'elle est prête.
 *
 * Usage : php bin/thumb_worker.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Configuration et fonctions de données (voir bootstrap.php)
require_once __DIR__ . '/../bootstrap.php';
depot_bootstrap('cli');

set_time_limit(0);

$lock = data_video_worker_acquire();
if ($lock === null) {
    exit(0); // déjà en cours
}

$deadline = time() + 900; // 15 minutes au plus, puis le site en relance un si besoin
$done     = 0;

while (time() < $deadline) {
    clearstatcache();
    $jobs = @glob(data_video_queue_dir() . '/*.json') ?: [];
    if ($jobs === []) {
        break;
    }

    // Les demandes les plus récentes d'abord : ce sont celles du dossier actuellement ouvert
    usort($jobs, static fn(string $a, string $b): int => (int) @filemtime($b) <=> (int) @filemtime($a));

    foreach ($jobs as $jobFile) {
        $job = json_decode((string) @file_get_contents($jobFile), true);
        @unlink($jobFile);

        if (!is_array($job) || !is_string($job['file'] ?? null) || !is_file($job['file'])
            || !in_array($job['size'] ?? null, THUMBNAIL_SIZES, true)
            || !data_is_video_extension(data_get_file_extension($job['file']))) {
            continue;
        }

        try {
            data_get_video_thumbnail($job['file'], (int) $job['size'], true);
            $done++;
        } catch (\Throwable $error) {
            echo '[' . date('H:i:s') . '] ' . $error->getMessage() . PHP_EOL;
        }

        if (time() >= $deadline) {
            break;
        }
    }
}

echo '[' . date('Y-m-d H:i:s') . '] Miniatures de vidéos traitées : ' . $done . PHP_EOL;
