<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_customer('account.php', 'Please login to view your account.');
$customer = current_customer();
$allowedTabs = ['profile', 'orders', 'addresses'];
$tab = (string) ($_GET['tab'] ?? 'profile');
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'profile';
}

if (is_post() && ($_POST['action'] ?? '') === 'profile') {
    require_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    if ($name !== '') {
        Database::connection()->prepare('UPDATE customers SET name = ?, phone = ? WHERE id = ?')
            ->execute([$name, $phone, $customer['id']]);
        $_SESSION['customer']['name'] = $name;
        $_SESSION['customer']['phone'] = $phone;
        flash('success', 'Profile updated.');
        redirect('account.php?tab=profile');
    }
}

$pdo = Database::connection();
$ordersStmt = $pdo->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC');
$ordersStmt->execute([(int) $customer['id']]);
$orders = $ordersStmt->fetchAll();

$addressesStmt = $pdo->prepare('SELECT * FROM addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
$addressesStmt->execute([(int) $customer['id']]);
$addresses = $addressesStmt->fetchAll();

$wishlistCount = count(Wishlist::ids((int) $customer['id']));
$openOrders = 0;
$deliveredOrders = 0;
foreach ($orders as $order) {
    $status = (string) ($order['status'] ?? '');
    if (in_array($status, ['pending', 'confirmed', 'processing', 'shipped'], true)) {
        $openOrders++;
    }
    if ($status === 'delivered') {
        $deliveredOrders++;
    }
}

view('account/index', [
    'pageTitle' => 'My Account | JASFIT',
    'customer' => $customer,
    'tab' => $tab,
    'orders' => $orders,
    'addresses' => $addresses,
    'wishlistCount' => $wishlistCount,
    'openOrders' => $openOrders,
    'deliveredOrders' => $deliveredOrders,
]);
