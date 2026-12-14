<?php
// Accès aux données : albums, playlists, pistes
// Pour brancher une vraie source (base de données, fichiers audio), il suffit
// de modifier ce fichier : renseigner 'src' dans les pistes ou lire une base.

function get_albums()
{
    static $albums = null;
    if ($albums !== null) {
        return $albums;
    }
    $albums = array(
        array('id' => 'zelda', 'title' => 'The Legend of Zelda: Tears of the Kingdom', 'subtitle' => 'Orchestral Suite', 'artist' => 'Nintendo Sound Team', 'type' => 'Album', 'count' => 22, 'short' => 'ZELDA', 'c1' => '#3aa0e8', 'c2' => '#12385e', 'titles' => array('Hyrule Awakens', 'Sky Islands', 'Depths Below', 'Zonai Ruins', 'Tears of the Kingdom')),
        array('id' => 'live', 'title' => 'Nintendo Soundtracks Live', 'subtitle' => 'Radio en direct', 'artist' => 'Nintendo Soundtracks, Umtitracks Live', 'type' => 'Radio', 'count' => 40, 'short' => 'LIVE', 'c1' => '#d6334f', 'c2' => '#3a0d1f', 'titles' => array('Opening Medley', 'Overworld Mix', 'Boss Rush', 'Victory Fanfare')),
        array('id' => 'odyssey-jazz', 'title' => 'Super Mario Odyssey: Jazz & Swing Live', 'subtitle' => 'Featured Playlist', 'artist' => 'Nintendo Sound Team', 'type' => 'Playlist', 'count' => 18, 'short' => 'MARIO JAZZ', 'c1' => '#e8433f', 'c2' => '#2a2f6b', 'titles' => array('Jump Up, Super Star! (Swing)', 'Steam Gardens (Jazz)', 'Bonneton Blues', 'Fossil Falls Groove')),
        array('id' => 'wonder', 'title' => 'Super Mario Bros. Wonder – Original Soundtrack', 'subtitle' => 'Bande originale', 'artist' => 'Nintendo Sound Team', 'type' => 'Album', 'count' => 22, 'short' => 'WONDER', 'c1' => '#f2b134', 'c2' => '#7a2a8c', 'titles' => array('Flower Kingdom', 'Wonder Effect', 'Piranha Plant Parade', 'Bowser Showdown')),
        array('id' => 'crossing', 'title' => 'Animal Crossing: Chill Lofi Beats & Rain', 'subtitle' => 'Lofi', 'artist' => 'Nintendo Lofi', 'type' => 'Playlist', 'count' => 24, 'short' => 'ANIMAL CROSSING', 'c1' => '#5cc9a7', 'c2' => '#1d4f6b', 'titles' => array('Island Morning', 'Rain on the Roof', 'Museum Hours', 'Evening Chimes')),
        array('id' => 'kart', 'title' => 'Mario Kart 8 Deluxe – Grand Prix Orchestre', 'subtitle' => 'Orchestre', 'artist' => 'Nintendo Sound Team', 'type' => 'Album', 'count' => 22, 'short' => 'MARIO KART', 'c1' => '#ef5b3a', 'c2' => '#3b1e6e', 'titles' => array('Rainbow Road', 'Mute City', 'Cloudtop Cruise', 'Sunshine Airport')),
        array('id' => 'metroid', 'title' => 'Metroid Prime Remastered – Synth & Ambience', 'subtitle' => 'Synth & Ambience', 'artist' => 'Kenji Yamamoto', 'type' => 'Album', 'count' => 23, 'short' => 'METROID', 'c1' => '#e2862b', 'c2' => '#2b1a10', 'titles' => array('Phendrana Drifts', 'Magmoor Caverns', 'Tallon Overworld', 'Chozo Ruins')),
        array('id' => 'smash', 'title' => 'Super Smash Bros. Ultimate – Complete Collection', 'subtitle' => 'Collection complète', 'artist' => 'Various Artists', 'type' => 'Album', 'count' => 1118, 'short' => 'SMASH ULTIMATE', 'c1' => '#e4573d', 'c2' => '#1f2f6e', 'titles' => array('Lifelight', 'Fountain of Dreams', 'Dragon Roost Island', 'Master Hand')),
        array('id' => 'zelda-lofi', 'title' => 'Zelda Lo-Fi Chill Hop – Curated by YouTube Music', 'subtitle' => 'Lo-Fi', 'artist' => 'YouTube Music', 'type' => 'Playlist', 'count' => 22, 'short' => 'ZELDA LO-FI', 'c1' => '#7fb4d8', 'c2' => '#243a52', 'titles' => array('Lost Woods Lofi', 'Kakariko Rain', 'Epona’s Song Chill', 'Gerudo Night')),
        array('id' => 'odyssey', 'title' => 'Super Mario Odyssey – Original Soundtrack', 'subtitle' => 'Bande originale', 'artist' => 'Nintendo Sound Team feat. Pauline', 'type' => 'Album', 'count' => 28, 'short' => 'ODYSSEY', 'c1' => '#d94b3f', 'c2' => '#1c3b7a', 'titles' => array('Jump Up, Super Star!', 'Steam Gardens', 'Bonneton', 'Fossil Falls')),
        array('id' => 'splatoon', 'title' => 'Splatoon 3 – Splatfest Live', 'subtitle' => 'Nouveauté', 'artist' => 'Deep Cut', 'type' => 'Album', 'count' => 31, 'short' => 'SPLATOON', 'c1' => '#c6f03a', 'c2' => '#6a1fb0', 'titles' => array('Tableturf Battle', 'Big Man', 'Shell Shock', 'Ink Me Up')),
        array('id' => 'kirby', 'title' => 'Kirby and the Forgotten Land – Selection', 'subtitle' => 'Nouveauté', 'artist' => 'Jun Ishikawa', 'type' => 'Album', 'count' => 26, 'short' => 'KIRBY', 'c1' => '#f58ab5', 'c2' => '#3a5fa8', 'titles' => array('Forgotten Land', 'Wondaria', 'Everbay Coast', 'Another Dimension')),
        array('id' => 'pikmin', 'title' => 'Pikmin 4 – Dandori Sessions', 'subtitle' => 'Nouveauté', 'artist' => 'Nintendo Sound Team', 'type' => 'Playlist', 'count' => 19, 'short' => 'PIKMIN', 'c1' => '#9bd35a', 'c2' => '#1c4a3a', 'titles' => array('Dandori Dawn', 'Sunseed Berry', 'Night Expedition', 'Onion Lullaby'))
    );
    foreach ($albums as $key => $album) {
        $albums[$key]['img'] = '';
        if (file_exists(ROOT_PATH . '/www/img/covers/' . $album['id'] . '.jpg')) {
            $albums[$key]['img'] = 'img/covers/' . $album['id'] . '.jpg';
        }
    }
    return $albums;
}

function get_album($id)
{
    foreach (get_albums() as $album) {
        if ($album['id'] === $id) {
            return $album;
        }
    }
    return null;
}

function get_albums_by_ids($ids)
{
    $list = array();
    foreach ($ids as $id) {
        $album = get_album($id);
        if ($album !== null) {
            $list[] = $album;
        }
    }
    return $list;
}

function get_recent_albums()
{
    return get_albums_by_ids(array('kart', 'smash', 'metroid', 'crossing', 'zelda-lofi', 'wonder', 'odyssey'));
}

function get_new_albums()
{
    return get_albums_by_ids(array('splatoon', 'kirby', 'pikmin', 'zelda', 'wonder', 'live'));
}

function get_activity_albums()
{
    return get_albums_by_ids(array('odyssey', 'crossing', 'kart', 'metroid', 'smash', 'zelda-lofi', 'odyssey-jazz'));
}

function get_playlists()
{
    $list = array();
    foreach (get_albums() as $album) {
        if ($album['type'] !== 'Album') {
            $list[] = $album;
        }
    }
    return $list;
}

function get_all_tracks()
{
    static $tracks = null;
    if ($tracks !== null) {
        return $tracks;
    }
    $tracks = array();
    foreach (get_albums() as $album) {
        foreach ($album['titles'] as $index => $title) {
            $id = $album['id'] . '-' . $index;
            $tracks[] = array(
                'id'       => $id,
                'title'    => $title,
                'artist'   => $album['artist'],
                'album'    => $album['title'],
                'album_id' => $album['id'],
                'duration' => 150 + (crc32($id) % 150),
                'src'      => '',
                'img'      => $album['img'],
                'c1'       => $album['c1'],
                'c2'       => $album['c2']
            );
        }
    }
    return $tracks;
}

function get_track($id)
{
    foreach (get_all_tracks() as $track) {
        if ($track['id'] === $id) {
            return $track;
        }
    }
    return null;
}

function search_music($query)
{
    $result = array('albums' => array(), 'tracks' => array());
    if ($query === '') {
        return $result;
    }
    foreach (get_albums() as $album) {
        $text = $album['title'] . ' ' . $album['artist'];
        if (stripos($text, $query) !== false) {
            $result['albums'][] = $album;
        }
    }
    foreach (get_all_tracks() as $track) {
        $text = $track['title'] . ' ' . $track['artist'] . ' ' . $track['album'];
        if (stripos($text, $query) !== false) {
            $result['tracks'][] = $track;
        }
    }
    return $result;
}
