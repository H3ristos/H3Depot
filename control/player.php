<?php
// Contrôle du lecteur : données transmises au JavaScript

function player_data()
{
    $data = array(
        'tracks' => get_all_tracks(),
        'start'  => 'odyssey-0'
    );
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}
