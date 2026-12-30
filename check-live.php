<?php
/**
 * Temporary live checker. Open: https://jasfit.pk/check-live.php
 * DELETE this file after site works.
 */
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

$credPath = __DIR__ . '/config/credentials.php';
$envPath = __DIR__ . '/.env';

echo "PHP: " . PHP_VERSION . "\n";
echo "HOST: " . ($_SERVER['HTTP_HOST'] ?? '(none)') . "\n";
echo "credentials.php path: " . $credPath . "\n";
echo "credentials.php exists: " . (is_file($credPath) ? 'YES' : 'NO') . "\n";
echo ".env exists: " . (is_file($envPath) ? 'YES (delete this on live if it has localhost/root)' : 'NO') . "\n";
echo "bootstrap.php exists: " . (is_file(__DIR__ . '/includes/bootstrap.php') ? 'YES' : 'NO') . "\n";
echo "---\n";

require __DIR__ . '/includes/bootstrap.php';

$db = require __DIR__ . '/config/database.php';

echo "APP_URL env: " . (string) env_value('JSFIT_APP_URL', '(missing)') . "\n";
echo "app_config url: " . (string) app_config('url') . "\n";
echo "base_url(): " . base_url() . "\n";
echo "Resolved DB host: {$db['host']}\n";
echo "Resolved DB name: {$db['name']}\n";
echo "Resolved DB user: {$db['user']}\n";
echo "Resolved DB pass set: " . ($db['pass'] !== '' ? 'YES' : 'NO') . "\n";
$bad = str_contains((string) app_config('url'), 'localhost') || str_contains(base_url(), 'localhost');
echo "localhost leak: " . ($bad ? 'YES — FIX APP_URL / delete bad .env' : 'NO') . "\n";
echo "---\n";

try {
    $pdo = Database::connection();
    echo "DB CONNECT: OK\n";
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "TABLES: " . count($tables) . "\n";
} catch (Throwable $e) {
    echo "DB CONNECT: FAIL\n";
    echo $e->getMessage() . "\n";
}
