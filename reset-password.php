<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$email = (string) ($_GET['email'] ?? $_POST['email'] ?? '');
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$error = null;
$success = null;
if (is_post()) {
    require_csrf();
    $result = AuthService::resetPassword($email, $token, (string) ($_POST['password'] ?? ''));
    if ($result['success']) {
        flash('success', $result['message']);
        redirect('login.php');
    }
    $error = $result['message'];
}
view('account/reset', compact('email', 'token', 'error') + ['pageTitle' => 'Reset Password | JASFIT']);
