<?php
// Lecteur musical flottant : composant commun, jamais recréé par les pages
$first = get_track('odyssey-0');

echo '<footer class="player glass" id="player">';

echo '<div class="player-info">';
echo '<div class="cover" id="p-cover" style="--c1:' . e($first['c1']) . ';--c2:' . e($first['c2']) . '">' . ($first['img'] !== '' ? '<img src="' . e($first['img']) . '" alt="">' : '') . '</div>';
echo '<div class="player-text"><strong id="p-title">' . e($first['title']) . '</strong><span id="p-artist">' . e($first['artist']) . '</span></div>';
echo '</div>';

echo '<div class="player-center">';
echo '<div class="controls">';
echo '<button id="btn-prev" aria-label="Précédent">' . icon('prev') . '</button>';
echo '<button id="btn-play" class="play-main" aria-label="Lecture / pause"><span class="ico-play">' . icon('play') . '</span><span class="ico-pause">' . icon('pause') . '</span></button>';
echo '<button id="btn-next" aria-label="Suivant">' . icon('next') . '</button>';
echo '<button id="btn-repeat" aria-label="Répéter">' . icon('repeat') . '</button>';
echo '<button id="btn-shuffle" aria-label="Aléatoire">' . icon('shuffle') . '</button>';
echo '</div>';
echo '<div class="progress">';
echo '<span id="time-now">0:00</span>';
echo '<div class="line" id="line"><div class="line-fill" id="line-fill"></div></div>';
echo '<span id="time-total">0:00</span>';
echo '</div>';
echo '</div>';

echo '<div class="player-right">';
echo '<button data-output aria-label="Sortie audio">' . icon('headphones') . '</button>';
echo '<input type="range" id="volume" min="0" max="100" value="80" aria-label="Volume">';
echo '<button id="btn-queue" class="queue-btn glass">' . icon('list') . '<span>File d’attente</span></button>';
echo '</div>';

echo '</footer>';
