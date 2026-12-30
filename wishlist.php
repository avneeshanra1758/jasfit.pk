<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require_customer();
$items = Wishlist::forCustomer((int) current_customer()['id']);
$wishlistIds = array_map(static fn($p) => (int) $p['id'], $items);
view('account/wishlist', [
    'pageTitle' => 'Wishlist | JASFIT',
    'items' => $items,
    'wishlistIds' => $wishlistIds,
]);
