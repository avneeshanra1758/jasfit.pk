<section class="page-hero"><div class="container"><h1>Order Confirmed</h1></div></section>
<section class="container" style="padding:2rem 0 4rem;max-width:860px">
  <div class="panel-card">
    <div class="alert alert-success">Thank you! Your order has been placed successfully.</div>
    <p><strong>Order Number:</strong> <?= e($order['order_number']) ?></p>
    <p><strong>Payment:</strong> <?= e(strtoupper($order['payment_method'])) ?> · <?= e($order['payment_status']) ?></p>
    <p><strong>Status:</strong> <?= e($order['status']) ?></p>
    <p><strong>Total:</strong> <?= e(money((float)$order['total'])) ?></p>
    <h3>Items</h3>
    <?php foreach ($items as $item): ?>
      <div style="display:flex;justify-content:space-between;padding:.4rem 0;border-bottom:1px solid #eee">
        <span><?= e($item['product_name']) ?><?= $item['variant_label'] ? ' · ' . e($item['variant_label']) : '' ?> × <?= (int)$item['quantity'] ?></span>
        <span><?= e(money((float)$item['line_total'])) ?></span>
      </div>
    <?php endforeach; ?>
    <div style="margin-top:1.2rem;display:flex;gap:.6rem;flex-wrap:wrap">
      <a class="btn btn-primary" href="<?= e(base_url('shop.php')) ?>">Continue Shopping</a>
      <a class="btn btn-dark" href="<?= e(base_url('account.php?tab=orders')) ?>">My Orders</a>
    </div>
  </div>
</section>
