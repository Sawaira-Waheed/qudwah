<?php
declare(strict_types=1);

/**
 * Returns the app configuration from api/config.php.
 */
function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/config.php';
        if (!file_exists($file)) {
            http_response_code(500);
            exit('Server not configured: api/config.php is missing.');
        }
        $cfg = require $file;
    }
    return $cfg;
}

/**
 * Returns one shared PDO database connection.
 * Prepared statements are used everywhere to prevent SQL injection.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db  = config()['db'];
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $db['host'], $db['name'], $db['charset']);

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}