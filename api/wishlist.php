<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
if (request_method() !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}
require_csrf();
$customer = current_customer();
if (!$customer) {
    json_response(['success' => false, 'message' => 'Login required'], 401);
}
$payload = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
json_response(Wishlist::toggle((int) $customer['id'], (int) ($payload['product_id'] ?? 0)));
