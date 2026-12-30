<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
if (current_admin()) {
    redirect('admin/index.php');
}
$error = null;
if (is_post()) {
    require_csrf();
    $result = AuthService::loginAdmin((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
    if ($result['success']) {
        redirect('admin/index.php');
    }
    $error = $result['message'];
}
$logoSrc = is_file(__DIR__ . '/../assets/images/jsfit-logo.png') ? 'assets/images/jsfit-logo.png' : 'logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login · JASFIT</title>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('admin/assets/css/admin.css')) ?>">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <img class="login-logo" src="<?= e(base_url($logoSrc)) ?>" alt="JASFIT">
    <h1>Admin Login</h1>
    <p class="login-sub">Manage catalog, orders, payments, and storefront content.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" required value="admin@jsfit.com" autocomplete="username">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary btn-block" type="submit">Sign In</button>
    </form>
  </div>
</div>
</body>
</html>
