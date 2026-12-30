<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_customer();

$id = (int) ($_GET['id'] ?? 0);
$stmt = Database::connection()->prepare('SELECT * FROM orders WHERE id = ? AND customer_id = ?');
$stmt->execute([$id, current_customer()['id']]);
$order = $stmt->fetch();
if (!$order) {
    flash('error', 'Order not found.');
    redirect('account.php?tab=orders');
}
$items = Database::connection()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

view('account/order', [
    'pageTitle' => 'Order ' . $order['order_number'] . ' | JASFIT',
    'order' => $order,
    'items' => $items,
]);
