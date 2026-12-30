<section class="page-hero"><div class="container"><h1>Your Cart</h1></div></section>
<section class="container cart-layout">
  <div>
    <?php if (empty($summary['items'])): ?>
      <div class="panel-card">
        <p>Your cart is empty.</p>
        <a class="btn btn-primary" href="<?= e(base_url('shop.php')) ?>">Continue Shopping</a>
      </div>
    <?php else: foreach ($summary['items'] as $item): ?>
      <div class="cart-item">
        <img src="<?= e(product_image_url($item['image'])) ?>" alt="">
        <div>
          <strong><?= e($item['name']) ?></strong>
          <?php if (!empty($item['variant_label'])): ?><div style="color:#777"><?= e($item['variant_label']) ?></div><?php endif; ?>
          <div><?= e(money((float)$item['unit_price'])) ?></div>
          <input class="form-control" style="width:90px;margin-top:.5rem" type="number" min="1" value="<?= (int)$item['quantity'] ?>" data-cart-update data-item-id="<?= (int)$item['id'] ?>">
        </div>
        <div class="actions">
          <div style="font-weight:800;margin-bottom:.5rem"><?= e(money((float)$item['unit_price'] * (int)$item['quantity'])) ?></div>
          <button class="btn btn-sm btn-dark" type="button" data-cart-remove data-item-id="<?= (int)$item['id'] ?>">Remove</button>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <aside class="summary-card">
    <h3 style="margin-top:0">Order Summary</h3>
    <div class="summary-row"><span>Subtotal</span><span><?= e(money($summary['subtotal'])) ?></span></div>
    <div class="summary-row"><span>Discount</span><span>-<?= e(money($summary['discount'])) ?></span></div>
    <div class="summary-row"><span>Shipping</span><span><?= e(money($summary['shipping'])) ?></span></div>
    <div class="summary-row"><span>Tax</span><span><?= e(money($summary['tax'])) ?></span></div>
    <div class="summary-row total"><span>Total</span><span><?= e(money($summary['total'])) ?></span></div>
    <form id="coupon-form" style="display:flex;gap:.4rem;margin:1rem 0">
      <input class="form-control" name="code" placeholder="Coupon code" value="<?= e((string)$summary['coupon']) ?>">
      <button class="btn btn-primary btn-sm" type="submit">Apply</button>
    </form>
    <p style="color:#999;font-size:.85rem">Free shipping above <?= e(money($summary['free_shipping_threshold'])) ?></p>
    <?php if (current_customer()): ?>
      <a class="btn btn-primary btn-block" href="<?= e(base_url('checkout.php')) ?>">Checkout</a>
    <?php else: ?>
      <a class="btn btn-primary btn-block" href="<?= e(base_url('register.php?redirect=' . rawurlencode('checkout.php'))) ?>">
        Create Account & Checkout
      </a>
      <p class="cart-auth-note">
        An account is required to checkout.
        <a href="<?= e(base_url('login.php?redirect=' . rawurlencode('checkout.php'))) ?>">Already have one? Login</a>
      </p>
    <?php endif; ?>
  </aside>
</section>
