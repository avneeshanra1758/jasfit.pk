<section class="page-hero"><div class="container"><h1>Order <?= e($order['order_number']) ?></h1></div></section>
<section class="container" style="padding:2rem 0 4rem;max-width:900px">
  <div class="panel-card">
    <p><strong>Status:</strong> <?= e($order['status']) ?></p>
    <p><strong>Payment:</strong> <?= e($order['payment_method']) ?> / <?= e($order['payment_status']) ?></p>
    <p><strong>Tracking:</strong> <?= e($order['tracking_number'] ?: 'Not shipped yet') ?></p>
    <p><strong>Ship to:</strong> <?= e($order['shipping_name']) ?>, <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_pincode']) ?></p>
    <h3>Items</h3>
    <?php foreach ($items as $item): ?>
      <div style="display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid #eee">
        <span><?= e($item['product_name']) ?> <?= $item['variant_label'] ? '(' . e($item['variant_label']) . ')' : '' ?> × <?= (int)$item['quantity'] ?></span>
        <span><?= e(money((float)$item['line_total'])) ?></span>
      </div>
    <?php endforeach; ?>
    <p style="margin-top:1rem"><strong>Total:</strong> <?= e(money((float)$order['total'])) ?></p>
  </div>
</section>
