<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
if (request_method() !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf();
$payload = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$action = $payload['action'] ?? '';

$result = match ($action) {
    'add' => CartService::add((int) ($payload['product_id'] ?? 0), !empty($payload['variant_id']) ? (int) $payload['variant_id'] : null, (int) ($payload['quantity'] ?? 1)),
    'update' => CartService::update((int) ($payload['item_id'] ?? 0), (int) ($payload['quantity'] ?? 1)),
    'remove' => CartService::remove((int) ($payload['item_id'] ?? 0)),
    'coupon' => CartService::applyCoupon((string) ($payload['code'] ?? '')),
    default => ['success' => false, 'message' => 'Unknown action'],
};
json_response($result, $result['success'] ? 200 : 400);
