<?php
$itemCount = 0;
foreach ($summary['items'] as $it) {
    $itemCount += (int) $it['quantity'];
}
$payIcons = [
    'cod' => 'fa-hand-holding-dollar',
    'upi' => 'fa-mobile-screen-button',
    'bank_transfer' => 'fa-building-columns',
    'razorpay' => 'fa-credit-card',
];
?>
<section class="checkout-hero">
  <div class="checkout-hero-bg" aria-hidden="true"></div>
  <div class="container checkout-hero-inner">
    <p class="checkout-kicker">Secure checkout</p>
    <h1>
      <span>Complete</span>
      <strong>Your Order</strong>
    </h1>
    <p class="checkout-lead">Confirm shipping, pick a payment method, and place your order in PKR.</p>
    <ol class="checkout-steps" aria-label="Checkout progress">
      <li class="done"><span>1</span> Cart</li>
      <li class="done"><span>2</span> Account</li>
      <li class="active"><span>3</span> Checkout</li>
    </ol>
  </div>
</section>

<section class="container checkout-layout">
  <div class="checkout-main">
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" id="checkoutForm" class="checkout-form">
      <?= csrf_field() ?>

      <section class="checkout-panel">
        <header class="checkout-panel-head">
          <div>
            <p class="checkout-step-label">Step 1</p>
            <h2>Shipping details</h2>
          </div>
          <span class="checkout-panel-note">Delivered across Pakistan</span>
        </header>
        <div class="form-grid">
          <div class="form-group">
            <label for="full_name">Full Name</label>
            <input class="form-control" id="full_name" name="full_name" required autocomplete="name" placeholder="Your full name" value="<?= e($customer['name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" id="email" type="email" name="email" required autocomplete="email" placeholder="you@email.com" value="<?= e($customer['email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="phone">Phone</label>
            <input class="form-control" id="phone" name="phone" required autocomplete="tel" placeholder="+92 300 1234567" value="<?= e($customer['phone'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="city">City</label>
            <input class="form-control" id="city" name="city" required autocomplete="address-level2" placeholder="Lahore">
          </div>
          <div class="form-group full">
            <label for="address">Street Address</label>
            <textarea class="form-control" id="address" name="address" rows="3" required autocomplete="street-address" placeholder="House / street / area"></textarea>
          </div>
          <div class="form-group">
            <label for="state">Province / State</label>
            <input class="form-control" id="state" name="state" required autocomplete="address-level1" placeholder="Punjab">
          </div>
          <div class="form-group">
            <label for="pincode">Postal Code</label>
            <input class="form-control" id="pincode" name="pincode" required autocomplete="postal-code" placeholder="54000">
          </div>
          <div class="form-group">
            <label for="country">Country</label>
            <input class="form-control" id="country" name="country" value="<?= e(store_country()) ?>" required>
          </div>
          <div class="form-group full">
            <label for="notes">Order Notes <em>(optional)</em></label>
            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Delivery instructions, preferred time…"></textarea>
          </div>
        </div>
      </section>

      <section class="checkout-panel">
        <header class="checkout-panel-head">
          <div>
            <p class="checkout-step-label">Step 2</p>
            <h2>Payment method</h2>
          </div>
        </header>
        <div class="checkout-pay-options">
          <?php
            $methods = [];
            if (setting('payment_cod', '1') === '1') $methods[] = ['cod', 'Cash on Delivery', 'Pay when your order arrives'];
            if (setting('payment_upi', '1') === '1') $methods[] = ['upi', 'JazzCash / EasyPaisa', $upiId ? ('Pay to ' . $upiId) : 'Share JazzCash/EasyPaisa reference after payment'];
            if (setting('payment_bank', '1') === '1') $methods[] = ['bank_transfer', 'Bank Transfer', 'Use the bank details shown below'];
            if (!empty($razorpayConfigured)) $methods[] = ['razorpay', 'Pay Online', 'Cards, JazzCash, wallets & netbanking'];
            $first = true;
          ?>
          <?php if (!$methods): ?>
            <p class="muted">No payment methods are enabled. Please contact the store.</p>
          <?php endif; ?>
          <?php foreach ($methods as [$value, $label, $hint]): ?>
            <label class="checkout-pay-card">
              <input type="radio" name="payment_method" value="<?= e($value) ?>" <?= $first ? 'checked' : '' ?>>
              <span class="checkout-pay-icon" aria-hidden="true"><i class="fa-solid <?= e($payIcons[$value] ?? 'fa-wallet') ?>"></i></span>
              <span class="checkout-pay-copy">
                <strong><?= e($label) ?></strong>
                <small><?= e($hint) ?></small>
              </span>
              <span class="checkout-pay-check" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
            </label>
            <?php $first = false; ?>
          <?php endforeach; ?>
        </div>

        <?php if (setting('payment_razorpay', '0') === '1' && empty($razorpayConfigured)): ?>
          <p class="muted checkout-inline-note">Online payment is enabled but API keys are missing. Add them in Admin → Settings → Payments.</p>
        <?php endif; ?>

        <div class="form-group checkout-upi-ref" data-upi-ref-wrap>
          <label for="upi_ref">JazzCash / EasyPaisa Reference <em>(optional)</em></label>
          <input class="form-control" id="upi_ref" name="upi_ref" placeholder="Transaction ID if you already paid">
        </div>

      </section>

      <div class="checkout-submit-bar">
        <a class="checkout-back" href="<?= e(base_url('cart.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to cart</a>
        <button class="btn btn-primary checkout-place" type="submit">
          Place Order · <?= e(money($summary['total'])) ?>
        </button>
      </div>
    </form>
  </div>

  <aside class="summary-card checkout-summary">
    <div class="checkout-summary-head">
      <h3>Your Order</h3>
      <span><?= (int) $itemCount ?> item<?= $itemCount === 1 ? '' : 's' ?></span>
    </div>

    <div class="checkout-summary-items">
      <?php foreach ($summary['items'] as $item): ?>
        <div class="checkout-summary-item">
          <img src="<?= e(product_image_url($item['image'] ?? null)) ?>" alt="">
          <div class="checkout-summary-meta">
            <strong><?= e($item['name']) ?></strong>
            <?php if (!empty($item['variant_label'])): ?>
              <span><?= e($item['variant_label']) ?></span>
            <?php endif; ?>
            <span>Qty <?= (int) $item['quantity'] ?></span>
          </div>
          <div class="checkout-summary-price"><?= e(money((float) $item['unit_price'] * (int) $item['quantity'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="summary-row"><span>Subtotal</span><span><?= e(money($summary['subtotal'])) ?></span></div>
    <div class="summary-row"><span>Discount</span><span>-<?= e(money($summary['discount'])) ?></span></div>
    <div class="summary-row"><span>Shipping</span><span><?= e(money($summary['shipping'])) ?></span></div>
    <div class="summary-row total"><span>Total</span><span><?= e(money($summary['total'])) ?></span></div>

    <ul class="checkout-trust">
      <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Secure checkout</li>
      <li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Nationwide Pakistan delivery</li>
      <li><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Easy 7-day returns</li>
    </ul>
  </aside>
</section>
