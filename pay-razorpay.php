<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$orderNumber = trim((string) ($_GET['order'] ?? ''));
$stmt = Database::connection()->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Order not found.');
    redirect('shop.php');
}

if (($order['payment_method'] ?? '') !== 'razorpay') {
    redirect('order-confirmation.php?order=' . urlencode($orderNumber));
}

if (($order['payment_status'] ?? '') === 'paid') {
    redirect('order-confirmation.php?order=' . urlencode($orderNumber));
}

if (!razorpay_configured()) {
    flash('error', 'Online payment is not available right now.');
    redirect('order-confirmation.php?order=' . urlencode($orderNumber));
}

$rz = RazorpayService::createOrder((int) $order['id'], (string) $order['order_number'], (float) $order['total']);
if (!$rz['success']) {
    RazorpayService::markFailed((int) $order['id'], ['error' => $rz['message'] ?? 'create failed']);
    flash('error', $rz['message'] ?? 'Could not start Razorpay payment.');
    redirect('order-confirmation.php?order=' . urlencode($orderNumber));
}

view('checkout/pay-razorpay', [
    'pageTitle' => 'Complete Payment | JASFIT',
    'order' => $order,
    'rz' => $rz,
]);
