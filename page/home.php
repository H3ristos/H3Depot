<?php
// Page d'accueil : affichage uniquement
$hero = get_album('zelda');

echo '<section class="featured">';

// 1. Reprendre l'écoute
echo '<article class="hero glass">' . cover($hero, 'fill');
echo '<div class="hero-shade"></div>';
echo '<div class="hero-body">';
echo '<span class="badge">NINTENDO</span>';
echo '<p class="eyebrow">À L’ÉCOUTE / FEATURED SOUNDTRACK</p>';
echo '<h1>' . e($hero['title']) . '</h1>';
echo '<p class="hero-sub">' . e($hero['subtitle']) . '</p>';
echo '<div class="hero-actions">';
echo '<button class="hero-play" data-play-album="' . e($hero['id']) . '" aria-label="Lire">' . icon('play') . '</button>';
echo '<span class="pill">0:23:16</span>';
echo '<button class="pill" data-play-album="' . e($hero['id']) . '">Écouter maintenant</button>';
echo '<button class="pill" data-fav="' . e($hero['id']) . '">Ajouter à la bibliothèque</button>';
echo '</div></div></article>';

// 2. Contenus mis en avant
card_feature(get_album('live'));
card_feature(get_album('odyssey-jazz'));
echo '</section>';

// 3. Activité musicale
section_title('Activité musicale');
row_albums(get_activity_albums());

// 4. Récemment écoutés
section_title('Récemment écoutés');
row_albums(get_recent_albums());

// 5. Nouveautés
section_title('Nouveautés');
row_albums(get_new_albums());
