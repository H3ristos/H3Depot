<?php
// Lecteur, file d'attente, scripts et fin du document
include TEMPLATE_PATH . '/player.php';

echo '<aside class="queue glass" id="queue"><h4>File d’attente</h4><ol id="queue-list"></ol></aside>';
echo '<div class="toast" id="toast"></div>';
echo '<script>window.NMUSIC = ' . player_data() . ';</script>';
echo '<script src="js/app.js"></script>';
echo '</body></html>';
