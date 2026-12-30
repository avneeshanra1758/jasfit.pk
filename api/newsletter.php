<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
if (request_method() !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf();
$payload = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$email = strtolower(trim((string) ($payload['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['success' => false, 'message' => 'Enter a valid email.'], 422);
}
try {
    Database::connection()->prepare('INSERT INTO newsletter_subscribers (email) VALUES (?)')->execute([$email]);
} catch (Throwable $e) {
    json_response(['success' => true, 'message' => 'You are already subscribed.']);
}
json_response(['success' => true, 'message' => 'Subscribed successfully.']);
