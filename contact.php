<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$sent = false;
$error = null;
if (is_post()) {
    require_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $subject = trim((string) ($_POST['subject'] ?? 'General'));
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $message) {
        $safeSubject = preg_replace('/[^a-zA-Z0-9 \/\-]/', '', $subject) ?: 'General';
        $line = date('c')
            . " | $safeSubject | $name | $email | $phone | "
            . str_replace(["\r", "\n"], ' ', $message)
            . PHP_EOL;
        @file_put_contents(__DIR__ . '/uploads/contact_messages.log', $line, FILE_APPEND);
        $sent = true;
    } else {
        $error = 'Please fill all fields with a valid email.';
    }
}
$page = Database::connection()->prepare("SELECT * FROM pages WHERE slug = 'contact' LIMIT 1");
$page->execute();
$page = $page->fetch() ?: ['title' => 'Contact Us', 'content' => ''];
view('pages/contact', [
    'pageTitle' => 'Contact Us | JASFIT',
    'page' => $page,
    'sent' => $sent,
    'error' => $error,
]);
