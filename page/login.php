<?php
// Page de connexion
echo '<section class="auth-card glass">';
echo '<h1>Connexion</h1>';
if ($error !== '') {
    echo '<p class="auth-error">' . e($error) . '</p>';
}
echo '<form method="post" action="' . page_url('login') . '">';
echo '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
echo '<label>E-mail<input type="email" name="email" required autofocus></label>';
echo '<label>Mot de passe<input type="password" name="password" required></label>';
echo '<button type="submit" class="auth-submit">Se connecter</button>';
echo '</form>';
echo '<p class="auth-link">Pas encore de compte ? <a href="' . page_url('register') . '">Créer un compte</a></p>';
echo '</section>';
