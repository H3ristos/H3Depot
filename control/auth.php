<?php
// Authentification : session, inscription, connexion, déconnexion

function start_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function is_logged_in()
{
    return isset($_SESSION['user']);
}

function current_user()
{
    return $_SESSION['user'];
}

function csrf_token()
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid()
{
    return isset($_POST['csrf']) && hash_equals(csrf_token(), $_POST['csrf']);
}

function open_session($user)
{
    session_regenerate_id(true);
    $_SESSION['user'] = array('id' => $user['id'], 'name' => $user['name']);
}

function logout_user()
{
    $_SESSION = array();
    session_destroy();
}

// Retourne un message d'erreur, ou redirige vers l'accueil si tout est bon
function handle_register()
{
    if (!csrf_valid()) {
        return 'Session expirée, réessaie.';
    }
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    if (strlen($name) < 2 || strlen($name) > 30) {
        return 'Le nom doit faire entre 2 et 30 caractères.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Adresse e-mail invalide.';
    }
    if (strlen($password) < 8) {
        return 'Le mot de passe doit faire au moins 8 caractères.';
    }
    if ($password !== $confirm) {
        return 'Les mots de passe ne correspondent pas.';
    }
    if (find_user_by_name($name)) {
        return 'Ce nom est déjà utilisé.';
    }
    if (find_user_by_email($email)) {
        return 'Cette adresse e-mail est déjà utilisée.';
    }

    $id = create_user($name, $email, password_hash($password, PASSWORD_DEFAULT));
    open_session(array('id' => $id, 'name' => $name));
    redirect(page_url('home'));
}

function handle_login()
{
    if (!csrf_valid()) {
        return 'Session expirée, réessaie.';
    }
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    $user = find_user_by_email($email);
    if (!$user || !password_verify($password, $user['password'])) {
        return 'E-mail ou mot de passe incorrect.';
    }

    open_session($user);
    redirect(page_url('home'));
}
