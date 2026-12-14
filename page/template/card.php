<?php
// Composants réutilisables : cartes, rangées, lignes de pistes

function section_title($title)
{
    echo '<h2 class="section-title">' . e($title) . '</h2>';
}

// Carte musicale standard (pochette, titre, artiste, pistes, actions au survol)
function card_album($album)
{
    $id = e($album['id']);
    echo '<article class="card glass">';
    echo '<div class="card-cover">' . cover($album);
    echo '<button class="cover-play" data-play-album="' . $id . '" aria-label="Lire">' . icon('play') . '</button>';
    echo '</div>';
    echo '<h3 class="card-title">' . e($album['title']) . '</h3>';
    echo '<p class="card-artist">' . e($album['artist']) . '</p>';
    echo '<div class="card-meta">';
    echo '<span>' . format_count($album['count']) . ' pistes</span>';
    echo '<span class="card-actions">';
    echo '<button data-play-album="' . $id . '">Lire</button>';
    echo '<button data-fav="' . $id . '">' . icon('plus') . 'Biblio</button>';
    echo '</span></div>';
    echo '</article>';
}

// Grande carte mise en avant (radios, playlists recommandées)
function card_feature($album)
{
    $id = e($album['id']);
    echo '<article class="feature glass">' . cover($album, 'fill');
    echo '<div class="feature-info">';
    echo '<h3>' . e($album['title']) . '</h3>';
    echo '<p>' . e($album['artist']) . '</p>';
    echo '<span class="card-actions">';
    echo '<button data-play-album="' . $id . '">Lire</button>';
    echo '<button data-fav="' . $id . '">' . icon('plus') . 'Biblio</button>';
    echo '</span></div></article>';
}

// Rangée horizontale défilante
function row_albums($albums)
{
    echo '<div class="row">';
    foreach ($albums as $album) {
        card_album($album);
    }
    echo '</div>';
}

// Grille de cartes
function grid_albums($albums)
{
    echo '<div class="grid">';
    foreach ($albums as $album) {
        card_album($album);
    }
    echo '</div>';
}

function format_duration($seconds)
{
    return floor($seconds / 60) . ':' . str_pad($seconds % 60, 2, '0', STR_PAD_LEFT);
}

// Liste de pistes
function list_tracks($tracks)
{
    echo '<div class="tracks glass">';
    foreach ($tracks as $number => $track) {
        echo '<div class="track-row">';
        echo '<span class="track-n">' . ($number + 1) . '</span>';
        echo '<div class="track-cover">' . cover($track) . '</div>';
        echo '<div class="track-text"><strong>' . e($track['title']) . '</strong><span>' . e($track['artist']) . '</span></div>';
        echo '<span class="track-album">' . e($track['album']) . '</span>';
        echo '<span class="track-time">' . format_duration($track['duration']) . '</span>';
        echo '<button class="round" data-play-track="' . e($track['id']) . '" aria-label="Lire">' . icon('play') . '</button>';
        echo '</div>';
    }
    echo '</div>';
}
