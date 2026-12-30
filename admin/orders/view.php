<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) {
    flash('error', 'Order not found');
    redirect('admin/orders/index.php');
}

if (is_post()) {
    require_csrf();
    if (($_POST['action'] ?? '') === 'update') {
        $status = (string) $_POST['status'];
        $paymentStatus = (string) $_POST['payment_status'];
        $tracking = trim((string) $_POST['tracking_number']);
        $notes = trim((string) $_POST['notes']);

        $pdo->prepare('UPDATE orders SET status=?, payment_status=?, tracking_number=?, notes=? WHERE id=?')
            ->execute([$status, $paymentStatus, $tracking, $notes, $id]);

        $pay = $pdo->prepare('SELECT id FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $pay->execute([$id]);
        $paymentId = (int) ($pay->fetchColumn() ?: 0);
        if ($paymentId) {
            $pdo->prepare('UPDATE payments SET status = ? WHERE id = ?')->execute([$paymentStatus, $paymentId]);
        }

        flash('success', 'Order updated.');
        redirect('admin/orders/view.php?id=' . $id);
    }
}

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$items->execute([$id]);
$items = $items->fetchAll();

$payments = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC');
$payments->execute([$id]);
$payments = $payments->fetchAll();

if (isset($_GET['invoice'])) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<html><head><title>Invoice ' . $order['order_number'] . '</title><style>body{font-family:Arial;padding:24px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ddd;padding:8px}</style></head><body>';
    echo '<h1>JASFIT Invoice</h1><p>Order: ' . e($order['order_number']) . '<br>Date: ' . e($order['created_at']) . '</p>';
    echo '<p>Bill to: ' . e($order['shipping_name']) . '<br>' . e($order['shipping_address']) . ', ' . e($order['shipping_city']) . '</p>';
    echo '<table><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>';
    foreach ($items as $item) {
        echo '<tr><td>' . e($item['product_name']) . ' ' . e((string) $item['variant_label']) . '</td><td>' . (int) $item['quantity'] . '</td><td>' . e(money((float) $item['unit_price'])) . '</td><td>' . e(money((float) $item['line_total'])) . '</td></tr>';
    }
    echo '</table><h3>Total: ' . e(money((float) $order['total'])) . '</h3><script>window.print()</script></body></html>';
    exit;
}

$methodLabel = match ((string) ($order['payment_method'] ?? '')) {
    'cod' => 'Cash on Delivery',
    'upi' => 'UPI',
    'bank_transfer' => 'Bank Transfer',
    'razorpay' => 'Razorpay',
    default => (string) ($order['payment_method'] ?? '—'),
};

ob_start();
?>
<div class="toolbar">
  <a class="btn btn-ghost" href="<?= e(admin_url('orders/index.php')) ?>">← Orders</a>
  <a class="btn btn-ghost" href="?id=<?= $id ?>&invoice=1" target="_blank">Print Invoice</a>
</div>

<div class="admin-grid admin-grid-2">
  <div class="panel">
    <div class="panel-head">
      <div>
        <h3><?= e($order['order_number']) ?></h3>
        <div class="muted"><?= e($order['created_at']) ?></div>
      </div>
      <div class="badge-row">
        <span class="badge orange"><?= e($order['status']) ?></span>
        <span class="badge"><?= e($order['payment_status']) ?></span>
      </div>
    </div>
    <p><strong>Customer:</strong> <?= e($order['shipping_name']) ?><br>
      <?= e($order['shipping_email']) ?> · <?= e($order['shipping_phone']) ?></p>
    <p><strong>Address:</strong> <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_pincode']) ?>, <?= e($order['shipping_country']) ?></p>
    <p><strong>Payment method:</strong> <?= e($methodLabel) ?></p>

    <div class="table-wrap">
      <table>
        <tr><th>Item</th><th>Qty</th><th>Unit</th><th>Total</th></tr>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e($item['product_name']) ?><?= $item['variant_label'] ? ' · ' . e($item['variant_label']) : '' ?></td>
            <td><?= (int) $item['quantity'] ?></td>
            <td><?= e(money((float) $item['unit_price'])) ?></td>
            <td><?= e(money((float) $item['line_total'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <p style="margin-top:1rem">
      <strong>Subtotal:</strong> <?= e(money((float) $order['subtotal'])) ?> ·
      <strong>Discount:</strong> <?= e(money((float) $order['discount'])) ?> ·
      <strong>Shipping:</strong> <?= e(money((float) $order['shipping_fee'])) ?> ·
      <strong>Total:</strong> <?= e(money((float) $order['total'])) ?>
    </p>
  </div>

  <div class="stack-gap">
    <div class="panel">
      <h3>Update order</h3>
      <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="form-group"><label>Order Status</label>
          <select name="status">
            <?php foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'] as $s): ?>
              <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Payment Status</label>
          <select name="payment_status">
            <?php foreach (['pending', 'paid', 'failed', 'refunded', 'cod'] as $s): ?>
              <option value="<?= $s ?>" <?= $order['payment_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group full"><label>Tracking Number</label><input name="tracking_number" value="<?= e($order['tracking_number'] ?? '') ?>"></div>
        <div class="form-group full"><label>Notes</label><textarea name="notes" rows="3"><?= e($order['notes'] ?? '') ?></textarea></div>
        <div class="form-group full"><button class="btn btn-primary" type="submit">Update Order</button></div>
      </form>
    </div>

    <div class="panel">
      <h3>Payments</h3>
      <div class="table-wrap">
        <table>
          <tr><th>Method</th><th>Amount</th><th>Status</th><th>Txn / Gateway</th></tr>
          <?php if (!$payments): ?>
            <tr><td colspan="4" class="muted">No payment rows.</td></tr>
          <?php endif; ?>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><?= e($p['method']) ?></td>
              <td><?= e(money((float) $p['amount'])) ?></td>
              <td><span class="badge"><?= e($p['status']) ?></span></td>
              <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e((string) ($p['transaction_id'] ?? '—')) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Order Details';
include __DIR__ . '/../includes/layout.php';
