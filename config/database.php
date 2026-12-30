<?php
declare(strict_types=1);

$host = function_exists('env_value') ? env_value('JSFIT_DB_HOST', '127.0.0.1') : (getenv('JSFIT_DB_HOST') ?: '127.0.0.1');
$port = function_exists('env_value') ? env_value('JSFIT_DB_PORT', '3306') : (getenv('JSFIT_DB_PORT') ?: '3306');
$name = function_exists('env_value') ? env_value('JSFIT_DB_NAME', 'jasf_jasfit') : (getenv('JSFIT_DB_NAME') ?: 'jasf_jasfit');
$user = function_exists('env_value') ? env_value('JSFIT_DB_USER', 'jasf_admin') : (getenv('JSFIT_DB_USER') ?: 'jasf_admin');
$pass = function_exists('env_value') ? (string) env_value('JSFIT_DB_PASS', '') : (string) (getenv('JSFIT_DB_PASS') !== false ? getenv('JSFIT_DB_PASS') : '');

// Hard override on live: read credentials.php directly (survives old bootstrap / bad .env)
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
$credFile = __DIR__ . '/credentials.php';
if (($isLiveDomain || !$isLocalDev) && is_file($credFile)) {
    $creds = require $credFile;
    if (is_array($creds)) {
        $host = (string) ($creds['JSFIT_DB_HOST'] ?? $host);
        $port = (string) ($creds['JSFIT_DB_PORT'] ?? $port);
        $name = (string) ($creds['JSFIT_DB_NAME'] ?? $name);
        $user = (string) ($creds['JSFIT_DB_USER'] ?? $user);
        $pass = (string) ($creds['JSFIT_DB_PASS'] ?? $pass);
    }
}

// "localhost" uses a Unix socket and often fails with SQLSTATE[HY000] [2002]
if (strtolower($host) === 'localhost') {
    $host = '127.0.0.1';
}

return [
    'host' => $host,
    'port' => $port,
    'name' => $name,
    'user' => $user,
    'pass' => $pass,
    'charset' => 'utf8mb4',
];
