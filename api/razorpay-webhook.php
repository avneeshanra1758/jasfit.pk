<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (request_method() !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

$body = file_get_contents('php://input') ?: '';
$signature = (string) ($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
$webhookSecret = trim((string) (setting('razorpay_webhook_secret', '') ?: getenv('RAZORPAY_WEBHOOK_SECRET') ?: ''));

// If webhook secret is configured, verify it. Otherwise accept only when keys exist (local/dev).
if ($webhookSecret !== '') {
    if (!RazorpayService::verifyWebhookSignature($body, $signature, $webhookSecret)) {
        http_response_code(400);
        echo 'Invalid signature';
        exit;
    }
} elseif (!razorpay_keys_present()) {
    http_response_code(400);
    echo 'Webhook not configured';
    exit;
}

$event = json_decode($body, true);
if (!is_array($event)) {
    http_response_code(400);
    echo 'Invalid payload';
    exit;
}

$eventName = (string) ($event['event'] ?? '');
$paymentEntity = $event['payload']['payment']['entity'] ?? null;

if ($eventName === 'payment.captured' && is_array($paymentEntity)) {
    $rzOrderId = (string) ($paymentEntity['order_id'] ?? '');
    $rzPaymentId = (string) ($paymentEntity['id'] ?? '');
    $orderId = $rzOrderId !== '' ? RazorpayService::findOrderIdByRazorpayOrder($rzOrderId) : null;
    if ($orderId && $rzPaymentId !== '') {
        RazorpayService::markPaid($orderId, $rzPaymentId, $paymentEntity);
    }
}

if ($eventName === 'payment.failed' && is_array($paymentEntity)) {
    $rzOrderId = (string) ($paymentEntity['order_id'] ?? '');
    $orderId = $rzOrderId !== '' ? RazorpayService::findOrderIdByRazorpayOrder($rzOrderId) : null;
    if ($orderId) {
        RazorpayService::markFailed($orderId, $paymentEntity);
    }
}

http_response_code(200);
echo 'ok';
