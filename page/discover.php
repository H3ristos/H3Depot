<?php
// Page Découvrir
section_title('Radios et playlists');
row_albums(get_playlists());

section_title('Albums à découvrir');
grid_albums(get_albums());
