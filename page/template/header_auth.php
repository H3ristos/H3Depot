<?php
// Document minimal pour les pages de connexion et d'inscription
echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">';
echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
echo '<title>' . e($page_title) . '</title>';
echo '<link rel="stylesheet" href="css/style.css">';
echo '</head><body>';
echo '<iframe class="bg" src="assets/background.html" title="" tabindex="-1" aria-hidden="true"></iframe>';
echo '<main class="auth-wrap">';
echo '<a class="brand" href="' . page_url('login') . '"><span class="brand-logo">' . icon('play') . '</span>' . APP_NAME . '</a>';
