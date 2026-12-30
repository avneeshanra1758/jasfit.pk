<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$summary = CartService::summary();
view('cart/index', [
    'pageTitle' => 'Cart | JASFIT',
    'summary' => $summary,
]);
