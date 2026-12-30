<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$summary = CartService::summary();
if (empty($summary['items'])) {
    flash('error', 'Your cart is empty.');
    redirect('cart.php');
}

// Guest → account pehle, cart save rahega, baad mein wapas checkout
if (!current_customer()) {
    $_SESSION['checkout_after_auth'] = 1;
    $_SESSION['checkout_cart_count'] = (int) ($summary['count'] ?? count($summary['items']));
    flash('success', 'Please create an account or log in. Your cart will be saved, then you can continue checkout.');
    redirect('register.php?redirect=' . rawurlencode('checkout.php'));
}

$customer = current_customer();
$error = null;

if (is_post()) {
    require_csrf();
    if (!current_customer()) {
        flash('error', 'Please login to place your order.');
        redirect('login.php?redirect=' . rawurlencode('checkout.php'));
    }
    $result = OrderService::place([
        'full_name' => $_POST['full_name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'address' => $_POST['address'] ?? '',
        'city' => $_POST['city'] ?? '',
        'state' => $_POST['state'] ?? '',
        'pincode' => $_POST['pincode'] ?? '',
        'country' => $_POST['country'] ?? store_country(),
        'payment_method' => $_POST['payment_method'] ?? '',
        'notes' => $_POST['notes'] ?? '',
        'upi_ref' => $_POST['upi_ref'] ?? null,
    ]);
    if ($result['success']) {
        unset($_SESSION['checkout_after_auth'], $_SESSION['checkout_cart_count']);
        $_SESSION['last_order'] = $result;
        if (($result['payment_method'] ?? '') === 'razorpay') {
            redirect('pay-razorpay.php?order=' . urlencode($result['order_number']));
        }
        redirect('order-confirmation.php?order=' . urlencode($result['order_number']));
    }
    $error = $result['message'] ?? 'Checkout failed.';
}

view('checkout/index', [
    'pageTitle' => 'Checkout | JASFIT',
    'summary' => $summary,
    'customer' => $customer,
    'error' => $error,
    'razorpayConfigured' => razorpay_configured(),
    'upiId' => (string) setting('upi_id', ''),
]);
