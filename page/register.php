<?php
// Page d'inscription
$name = isset($_POST['name']) ? $_POST['name'] : '';
$email = isset($_POST['email']) ? $_POST['email'] : '';

echo '<section class="auth-card glass">';
echo '<h1>Créer un compte</h1>';
if ($error !== '') {
    echo '<p class="auth-error">' . e($error) . '</p>';
}
echo '<form method="post" action="' . page_url('register') . '">';
echo '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
echo '<label>Nom<input type="text" name="name" value="' . e($name) . '" required autofocus></label>';
echo '<label>E-mail<input type="email" name="email" value="' . e($email) . '" required></label>';
echo '<label>Mot de passe<input type="password" name="password" minlength="8" required></label>';
echo '<label>Confirmer le mot de passe<input type="password" name="confirm" minlength="8" required></label>';
echo '<button type="submit" class="auth-submit">S’inscrire</button>';
echo '</form>';
echo '<p class="auth-link">Déjà inscrit ? <a href="' . page_url('login') . '">Se connecter</a></p>';
echo '</section>';
