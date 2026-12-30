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
$items = Database::connection()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([(int) $order['id']]);
$items = $items->fetchAll();

view('checkout/confirmation', [
    'pageTitle' => 'Order Confirmed | JASFIT',
    'order' => $order,
    'items' => $items,
]);
