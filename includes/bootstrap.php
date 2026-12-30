<?php
declare(strict_types=1);

$applyEnv = static function (string $k, string $v): void {
    $_ENV[$k] = $v;
    $_SERVER[$k] = $v;
    if (function_exists('putenv')) {
        @putenv($k . '=' . $v);
    }
};

$httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$httpHost = explode(':', $httpHost)[0]; // strip port
$projectRoot = strtolower(str_replace('\\', '/', dirname(__DIR__)));
$isXamppLocal = str_contains($projectRoot, '/xampp/htdocs/') || str_contains($projectRoot, '/xampp/htdocs');
$isPrivateLan = (bool) preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/', $httpHost);
$isLiveDomain = $httpHost === 'jasfit.pk'
    || $httpHost === 'www.jasfit.pk'
    || str_ends_with($httpHost, '.jasfit.pk');
$isLocalDev = !$isLiveDomain && (
    $isXamppLocal
    || $httpHost === ''
    || $httpHost === 'localhost'
    || $httpHost === '127.0.0.1'
    || $isPrivateLan
);

// 1) .env (local XAMPP / optional — ignored for APP_URL on live)
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        if ($k === '') {
            continue;
        }
        $applyEnv($k, $v);
    }
}

// 2) On LIVE hosting, credentials.php ALWAYS wins (ignores a wrongly uploaded local .env)
$credFile = dirname(__DIR__) . '/config/credentials.php';
if (($isLiveDomain || !$isLocalDev) && is_file($credFile)) {
    $creds = require $credFile;
    if (is_array($creds)) {
        foreach ($creds as $k => $v) {
            $applyEnv((string) $k, (string) $v);
        }
    }
}

// 3) Hard-lock live domain — never leak localhost /jsfit URLs in HTML
if ($isLiveDomain) {
    $applyEnv('JSFIT_APP_URL', 'https://jasfit.pk');
    $applyEnv('JSFIT_DEBUG', '0');
}

/**
 * Read config from .env / environment reliably.
 */
function env_value(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== '') {
        return (string) $_SERVER[$key];
    }
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return (string) $v;
    }
    // Allow intentional empty password from .env
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    return $default;
}

$config = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($config['timezone']);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    || str_starts_with((string) ($config['url'] ?? ''), 'https://');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    $paths = [
        dirname(__DIR__) . '/models/' . $class . '.php',
        dirname(__DIR__) . '/controllers/' . $class . '.php',
        dirname(__DIR__) . '/includes/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

if (!empty($config['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}
