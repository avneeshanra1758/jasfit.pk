<?php
declare(strict_types=1);
/**
 * One-time setup: create database, import schema/seed, set credentials.
 * Visit: http://localhost/jsfit/setup.php
 * Delete this file after successful setup on live.
 */

// Soft-load .env so live (JSFIT_DEBUG=0) cannot re-run installer
$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim($v, "\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv($k . '=' . $v);
        }
    }
}
$setupHost = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
$isLiveHost = $setupHost === 'jasfit.pk' || $setupHost === 'www.jasfit.pk' || str_ends_with($setupHost, '.jasfit.pk');
if ($isLiveHost || ((getenv('JSFIT_DEBUG') ?: '1') !== '1' && is_file(__DIR__ . '/.env'))) {
    http_response_code(403);
    exit('Setup is disabled on live. Delete setup.php from the server.');
}

$messages = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['db_host'] ?? '127.0.0.1';
    $user = $_POST['db_user'] ?? 'root';
    $pass = $_POST['db_pass'] ?? '';
    $name = $_POST['db_name'] ?? 'jsfit_db';
    $adminPass = $_POST['admin_pass'] ?? 'Admin@123';
    $customerPass = $_POST['customer_pass'] ?? 'Customer@123';

    try {
        $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");

        $sqlFile = __DIR__ . '/database/database.sql';
        $sql = file_get_contents($sqlFile);
        // Remove CREATE DATABASE / USE lines already handled
        $sql = preg_replace('/CREATE DATABASE.*?;/is', '', $sql);
        $sql = preg_replace('/USE\s+\w+\s*;/i', '', $sql);

        // Split on semicolons carefully enough for seed file
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement === '' || str_starts_with($statement, '--')) {
                continue;
            }
            $pdo->exec($statement);
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

        $adminHash = password_hash($adminPass, PASSWORD_DEFAULT);
        $custHash = password_hash($customerPass, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE admins SET password = ? WHERE email = ?')->execute([$adminHash, 'admin@jsfit.com']);
        $pdo->prepare('UPDATE customers SET password = ? WHERE email = ?')->execute([$custHash, 'customer@jsfit.com']);

        $env = "JSFIT_APP_URL=http://localhost/jsfit\nJSFIT_DEBUG=1\nJSFIT_DB_HOST={$host}\nJSFIT_DB_PORT=3306\nJSFIT_DB_NAME={$name}\nJSFIT_DB_USER={$user}\nJSFIT_DB_PASS={$pass}\nRAZORPAY_KEY_ID=\nRAZORPAY_KEY_SECRET=\n";
        file_put_contents(__DIR__ . '/.env', $env);

        $messages[] = 'Database imported successfully.';
        $messages[] = 'Admin: admin@jsfit.com / ' . $adminPass;
        $messages[] = 'Customer: customer@jsfit.com / ' . $customerPass;
        $messages[] = 'Delete setup.php after login.';
        $done = true;
    } catch (Throwable $e) {
        $messages[] = 'Setup failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>JASFIT Setup</title>
  <style>
    body{font-family:Manrope,Segoe UI,sans-serif;background:#080808;color:#fff;display:grid;place-items:center;min-height:100vh;margin:0}
    .card{width:min(480px,92vw);background:#141414;border:1px solid rgba(255,255,255,.08);border-radius:18px;padding:1.5rem}
    label{display:block;margin:.7rem 0 .3rem;color:#bbb;font-weight:700}
    input{width:100%;padding:.7rem;border-radius:10px;border:1px solid #333;background:#0d0d0d;color:#fff}
    button{margin-top:1rem;width:100%;padding:.85rem;border:0;border-radius:999px;background:linear-gradient(135deg,#FF4B0B,#ff6a2b);color:#fff;font-weight:800;cursor:pointer}
    .msg{background:#102418;color:#8dffb0;padding:.8rem;border-radius:10px;margin-bottom:.6rem}
    .err{background:#2a1212;color:#ffb4b4}
  </style>
</head>
<body>
  <div class="card">
    <img src="assets/images/jsfit-logo.png" alt="JASFIT" style="height:52px;border-radius:12px">
    <h1>JASFIT Setup</h1>
    <?php foreach ($messages as $m): ?>
      <div class="msg <?= str_contains($m, 'failed') ? 'err' : '' ?>"><?= htmlspecialchars($m) ?></div>
    <?php endforeach; ?>
    <?php if (!$done): ?>
    <form method="post">
      <label>DB Host</label><input name="db_host" value="127.0.0.1">
      <label>DB User</label><input name="db_user" value="root">
      <label>DB Password</label><input name="db_pass" value="">
      <label>DB Name</label><input name="db_name" value="jsfit_db">
      <label>Admin Password</label><input name="admin_pass" value="Admin@123">
      <label>Demo Customer Password</label><input name="customer_pass" value="Customer@123">
      <button type="submit">Install Database & Seed</button>
    </form>
    <?php else: ?>
      <p><a href="index.php" style="color:#FF4B0B">Open Storefront</a> · <a href="admin/login.php" style="color:#FF4B0B">Open Admin</a></p>
    <?php endif; ?>
  </div>
</body>
</html>
