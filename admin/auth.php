<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/db.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    'cookie_secure'   => !empty($_SERVER['HTTPS']),
]);

/** Returns true when the admin is logged in. */
function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}

/** Redirects to login if the admin is not signed in. */
function require_admin(): void
{
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

/** Creates (once per session) and returns the CSRF token. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Stops the request if the submitted CSRF token is wrong. */
function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)$sent)) {
        http_response_code(419);
        exit('Invalid or expired form. Please go back and try again.');
    }
}

/** Escapes output for HTML. Use this for every value you print. */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}