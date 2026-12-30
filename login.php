<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$redirectTo = safe_redirect_path($_POST['redirect'] ?? $_GET['redirect'] ?? null, 'account.php');
$forCheckout = str_starts_with($redirectTo, 'checkout') || !empty($_SESSION['checkout_after_auth']);
if ($forCheckout) {
    $redirectTo = 'checkout.php';
}

if (current_customer()) {
    redirect($redirectTo);
}

$error = null;
if (is_post()) {
    require_csrf();
    $result = AuthService::loginCustomer((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
    if ($result['success']) {
        $summary = CartService::summary();
        if ($forCheckout && empty($summary['items'])) {
            flash('success', 'Welcome back. Your cart is empty — add products to continue.');
            redirect('shop.php');
        }
        redirect($redirectTo);
    }
    $error = $result['message'];
}

$cartSummary = $forCheckout ? CartService::summary() : null;

view('account/login', [
    'pageTitle' => ($forCheckout ? 'Login to Checkout' : 'Login') . ' | JASFIT',
    'error' => $error,
    'redirectTo' => $redirectTo,
    'forCheckout' => $forCheckout,
    'cartSummary' => $cartSummary,
]);
