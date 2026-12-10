<?php

/**
 * Préférences utilisateur : identification du visiteur, thème choisi, sauvegarde.
 */

// URL de l'action d'enregistrement du thème (appelée en POST par la popup)
const PREFERENCES_THEME_ACTION = '?page=save_theme';
const PREFERENCES_STRUCTURE_ACTION = '?page=save_structure';

/**
 * Normalise et valide une adresse IP (null si invalide).
 * Les adresses IPv6 sont mises sous forme canonique ; les adresses IPv4-mappées (::ffff:a.b.c.d)
 * sont ramenées à leur forme IPv4 pour qu'un visiteur n'ait qu'un seul fichier.
 */
function control_normalize_ip(string $value): ?string
{
    $value = trim($value);
    if (filter_var($value, FILTER_VALIDATE_IP) === false) {
        return null;
    }

    $packed = @inet_pton($value);
    if ($packed === false) {
        return null;
    }

    $ip = inet_ntop($packed);
    if ($ip === false) {
        return null;
    }

    if (str_starts_with($ip, '::ffff:') && filter_var(substr($ip, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
        return substr($ip, 7);
    }

    return $ip;
}

/**
 * Adresse IP du visiteur, déterminée côté serveur (null si indéterminable).
 *
 * Seule REMOTE_ADDR (l'adresse de la connexion TCP, non falsifiable par le visiteur) fait foi.
 * X-Forwarded-For n'est lu que si REMOTE_ADDR est un proxy déclaré dans TRUSTED_PROXIES ;
 * on prend alors, en remontant la chaîne depuis la droite, la première adresse qui n'est
 * pas un proxy de confiance.
 */
function control_get_client_ip(): ?string
{
    $remote = control_normalize_ip((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($remote === null) {
        return null;
    }

    $trusted = array_filter(array_map(
        fn($proxy): ?string => is_string($proxy) ? control_normalize_ip($proxy) : null,
        TRUSTED_PROXIES
    ));

    if ($trusted === [] || !in_array($remote, $trusted, true)) {
        return $remote;
    }

    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (!is_string($forwarded) || $forwarded === '') {
        return $remote;
    }

    foreach (array_reverse(explode(',', $forwarded)) as $candidate) {
        $ip = control_normalize_ip($candidate);
        if ($ip === null) {
            return $remote; // chaîne mal formée : on ne lui fait pas confiance
        }
        if (!in_array($ip, $trusted, true)) {
            return $ip;
        }
    }

    return $remote;
}

/**
 * Thème enregistré pour le visiteur, ou null (aucune préférence, fichier absent ou invalide,
 * thème qui n'est plus autorisé).
 */
function control_get_saved_theme(): ?string
{
    return control_get_saved_choice('theme', 'data_theme_exists');
}

/**
 * Structure enregistrée pour l'adresse IP du visiteur (null s'il n'en a pas choisi ou si elle n'existe plus).
 */
function control_get_saved_structure(): ?string
{
    return control_get_saved_choice('structure', 'data_structure_exists');
}

/**
 * Choix enregistré (thème, structure...) pour l'adresse IP du visiteur.
 *
 * @param callable $exists Indique si la valeur lue correspond encore à un choix déclaré
 */
function control_get_saved_choice(string $key, callable $exists): ?string
{
    $ip = control_get_client_ip();
    if ($ip === null) {
        return null;
    }

    $value = (data_read_preferences($ip) ?? [])[$key] ?? null;

    return is_string($value) && $exists($value) ? $value : null;
}

/**
 * Enregistre un choix (thème, structure...) du visiteur courant ; la valeur doit être déclarée.
 */
function control_save_choice(string $key, string $value, callable $exists): bool
{
    $ip = control_get_client_ip();
    if ($ip === null || !$exists($value)) {
        return false;
    }

    return data_write_preference($ip, $key, $value);
}

/**
 * Enregistre le thème du visiteur courant (le thème doit être autorisé).
 */
function control_save_theme(string $theme): bool
{
    return control_save_choice('theme', $theme, 'data_theme_exists');
}

/**
 * Enregistre la structure du visiteur courant (la structure doit être déclarée).
 */
function control_save_structure(string $structure): bool
{
    return control_save_choice('structure', $structure, 'data_structure_exists');
}

/**
 * Démarre la session de façon sécurisée (cookie HttpOnly, SameSite, mode strict).
 */
function control_start_session(): bool
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return true;
    }

    if (headers_sent()) {
        return false;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('depot_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!@session_start()) {
        error_log('Depot : session impossible à démarrer.');
        return false;
    }

    return true;
}

/**
 * Jeton CSRF de la session (créé si besoin). Chaîne vide si la session est indisponible.
 * La session est refermée aussitôt pour ne pas bloquer les requêtes parallèles.
 */
function control_csrf_token(): string
{
    if (!control_start_session()) {
        return '';
    }

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    $token = $_SESSION['csrf_token'];
    session_write_close();

    return $token;
}

/**
 * Vérifie un jeton CSRF reçu.
 */
function control_csrf_is_valid(mixed $received): bool
{
    if (!is_string($received) || $received === '' || !control_start_session()) {
        return false;
    }

    $expected = $_SESSION['csrf_token'] ?? '';
    session_write_close();

    return is_string($expected) && $expected !== '' && hash_equals($expected, $received);
}

/**
 * Aperçus des thèmes pour la popup : pour chaque thème autorisé et valide,
 * nom, état « sélectionné » et quelques couleurs.
 */
function control_build_theme_choices(string $currentId): array
{
    $choices = [];

    foreach (data_get_available_themes() as $id => $declared) {
        $theme = control_load_valid_theme($id);
        if ($theme === null) {
            continue;
        }

        $choices[] = [
            'id'       => $id,
            'label'    => $declared['label'],
            'selected' => $id === $currentId,
            'colors'   => [
                'background' => $theme['ui']['background'],
                'sidebar'    => $theme['ui']['sidebar'],
                'accent'     => $theme['ui']['accent'],
                'text'       => $theme['ui']['text-secondary'],
                'border'     => $theme['ui']['border'],
            ],
        ];
    }

    return $choices;
}

/**
 * Données de la popup des paramètres.
 */
function control_build_settings(string $currentThemeId, string $currentStructureId): array
{
    return [
        'themes'               => control_build_theme_choices($currentThemeId),
        'structures'           => control_build_structure_choices($currentStructureId),
        'csrf_token'           => control_csrf_token(),
        'action_url'           => PREFERENCES_THEME_ACTION,
        'structure_action_url' => PREFERENCES_STRUCTURE_ACTION,
    ];
}

/**
 * Vérifie qu'une action est appelée en POST avec un jeton CSRF valide.
 * Sinon, envoie l'erreur JSON (405 ou 403) et retourne false : l'action doit alors s'arrêter.
 */
function control_require_post_csrf(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        control_send_json(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
        return false;
    }

    if (!control_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        control_send_json(['ok' => false, 'error' => 'Session expirée : rechargez la page.'], 403);
        return false;
    }

    return true;
}

/**
 * Action POST : enregistre le thème choisi par le visiteur et renvoie le CSS à appliquer (JSON).
 */
function control_save_theme_action(): void
{
    if (!control_require_post_csrf()) {
        return;
    }

    $requested = $_POST['theme'] ?? null;
    $theme     = is_string($requested) && data_theme_exists($requested)
        ? control_load_valid_theme($requested)
        : null;

    if ($theme === null) {
        control_send_json(['ok' => false, 'error' => 'Thème inconnu.'], 422);
        return;
    }

    if (control_get_client_ip() === null) {
        control_send_json(['ok' => false, 'error' => 'Adresse IP indéterminable : préférence non enregistrée.'], 400);
        return;
    }

    if (!control_save_theme($requested)) {
        control_send_json(['ok' => false, 'error' => 'Impossible d\'enregistrer la préférence.'], 500);
        return;
    }

    control_send_json(['ok' => true, 'theme' => $requested, 'css' => control_build_theme_css($theme)]);
}
