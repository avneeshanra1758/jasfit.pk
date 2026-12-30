<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            try {
                self::$pdo->query('SELECT 1');
                return self::$pdo;
            } catch (PDOException) {
                // Stale connection ("MySQL server has gone away") — reconnect
                self::$pdo = null;
            }
        }

        $config = require __DIR__ . '/../config/database.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );

        try {
            self::$pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            // Keep connection alive longer on idle local/dev sessions
            self::$pdo->exec('SET SESSION wait_timeout=28800');
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Database connection failed.\n";
            echo "Host: {$config['host']} | DB: {$config['name']} | User: {$config['user']}\n";
            echo "Error: " . $e->getMessage() . "\n\n";
            if (str_contains($e->getMessage(), '2002') || str_contains($e->getMessage(), '2006')) {
                echo "Tip: use host 127.0.0.1 (not localhost), and ensure MySQL is running in XAMPP.\n";
            } else {
                echo "Fix: check .env (local) or config/credentials.php (live), and import jasf_jasfit.sql.\n";
            }
            exit;
        }

        return self::$pdo;
    }
}
