<?php
// Page Bibliothèque
section_title('Tous les albums');
grid_albums(get_albums());

section_title('Titres');
list_tracks(array_slice(get_all_tracks(), 0, 12));
