<?php
/** @var array|null $cartSummary */
if (empty($cartSummary['items'])) {
    return;
}
$holdCount = 0;
foreach ($cartSummary['items'] as $it) {
    $holdCount += (int) $it['quantity'];
}
?>
<aside class="auth-cart-hold" aria-label="Your cart is saved">
  <div class="auth-cart-hold-head">
    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
    <div>
      <strong>Your cart is saved</strong>
      <span><?= (int) $holdCount ?> item<?= $holdCount === 1 ? '' : 's' ?> · restored after account</span>
    </div>
  </div>
  <ul class="auth-cart-hold-list">
    <?php foreach ($cartSummary['items'] as $item): ?>
      <li>
        <img src="<?= e(product_image_url($item['image'] ?? null)) ?>" alt="">
        <div>
          <strong><?= e($item['name']) ?></strong>
          <span>Qty <?= (int) $item['quantity'] ?> · <?= e(money((float) $item['unit_price'] * (int) $item['quantity'])) ?></span>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="auth-cart-hold-total">
    <span>Order total</span>
    <strong><?= e(money((float) $cartSummary['total'])) ?></strong>
  </div>
</aside>
