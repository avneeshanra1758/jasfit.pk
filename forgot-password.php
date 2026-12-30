<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$message = null;
$resetUrl = null;
if (is_post()) {
    require_csrf();
    $result = AuthService::requestPasswordReset((string) ($_POST['email'] ?? ''));
    $message = $result['message'];
    $resetUrl = $result['reset_url'] ?? null; // shown locally when mail is not configured
}
view('account/forgot', ['pageTitle' => 'Forgot Password | JASFIT', 'message' => $message, 'resetUrl' => $resetUrl]);
