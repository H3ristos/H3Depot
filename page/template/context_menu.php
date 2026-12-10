<?php

/**
 * Menu contextuel (clic droit) des dossiers et fichiers.
 *
 * Les options viennent de l'attribut data-actions de chaque élément (voir control_decorate_entry) :
 * le serveur décide quelles actions conviennent au type de fichier ; le script www/js/context-menu.js
 * (chargé par head.php) ne fait que les afficher.
 */


echo '<div class="context-menu" id="context-menu" role="menu" hidden></div>';
echo '<div class="context-toast" id="context-toast" role="status" aria-live="polite" hidden></div>';
