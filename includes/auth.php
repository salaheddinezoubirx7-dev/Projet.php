<?php
declare(strict_types=1);

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => rtrim(BASE_URL, '/') . '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function current_user(bool $refresh = false): ?array
{
    static $user = null;
    static $loaded = false;
    if ($refresh) {
        $loaded = false;
    }
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id <= 0) {
        $user = null;
        return null;
    }
    $found = utilisateur_par_id($id);
    if ($found === null || (int) $found['actif'] !== 1) {
        unset($_SESSION['user_id']);
        $user = null;
        return null;
    }
    unset($found['mot_de_passe']);
    $user = $found;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function attempt_login(string $email, string $password): array
{
    $user = utilisateur_par_email(mb_strtolower(trim($email)));
    if ($user === null || !password_verify($password, (string) $user['mot_de_passe'])) {
        return ['ok' => false, 'error' => COPY['login_failed']];
    }
    if ((int) $user['actif'] !== 1) {
        return ['ok' => false, 'error' => COPY['login_inactive']];
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    current_user(true);
    return ['ok' => true];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
    app_session_start();
}

function require_login(): void
{
    if (is_logged_in()) {
        return;
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $target = basename($script);
    if (str_contains($script, '/admin/')) {
        $target = 'admin/' . $target;
    }
    flash('info', COPY['login_need']);
    redirect('login.php?redirect=' . rawurlencode($target));
}

function require_admin(): void
{
    if (!is_logged_in()) {
        flash('info', COPY['login_need']);
        redirect('login.php?redirect=' . rawurlencode('admin/index.php'));
    }
    if (!is_admin()) {
        flash('error', COPY['admin_forbidden']);
        redirect('index.php');
    }
}

app_session_start();
