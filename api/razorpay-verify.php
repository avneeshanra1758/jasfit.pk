<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (request_method() !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$payload = json_decode(file_get_contents('php://input') ?: '[]', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$token = (string) ($payload['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$key = (string) app_config('csrf_key');
if ($token === '' || empty($_SESSION[$key]) || !hash_equals((string) $_SESSION[$key], $token)) {
    json_response(['success' => false, 'message' => 'Invalid CSRF token'], 419);
}

$orderNumber = trim((string) ($payload['order_number'] ?? ''));
$rzOrderId = trim((string) ($payload['razorpay_order_id'] ?? ''));
$rzPaymentId = trim((string) ($payload['razorpay_payment_id'] ?? ''));
$signature = trim((string) ($payload['razorpay_signature'] ?? ''));

if ($orderNumber === '' || $rzOrderId === '' || $rzPaymentId === '' || $signature === '') {
    json_response(['success' => false, 'message' => 'Missing payment fields'], 400);
}

$stmt = Database::connection()->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();
if (!$order) {
    json_response(['success' => false, 'message' => 'Order not found'], 404);
}

if (($order['payment_status'] ?? '') === 'paid') {
    json_response(['success' => true, 'message' => 'Already paid']);
}

if (!RazorpayService::verifyPaymentSignature($rzOrderId, $rzPaymentId, $signature)) {
    RazorpayService::markFailed((int) $order['id'], [
        'razorpay_order_id' => $rzOrderId,
        'razorpay_payment_id' => $rzPaymentId,
        'error' => 'signature_mismatch',
    ]);
    json_response(['success' => false, 'message' => 'Payment signature mismatch'], 400);
}

RazorpayService::markPaid((int) $order['id'], $rzPaymentId, [
    'razorpay_order_id' => $rzOrderId,
    'razorpay_payment_id' => $rzPaymentId,
    'razorpay_signature' => $signature,
]);

json_response(['success' => true, 'message' => 'Payment verified']);
