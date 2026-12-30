<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$status = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="jsfit-orders.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['order_number','customer','email','total','status','payment_status','created_at']);
    foreach ($pdo->query('SELECT * FROM orders ORDER BY id DESC') as $o) {
        fputcsv($out, [$o['order_number'],$o['shipping_name'],$o['shipping_email'],$o['total'],$o['status'],$o['payment_status'],$o['created_at']]);
    }
    fclose($out);
    exit;
}

$sql = 'SELECT * FROM orders WHERE 1=1';
$params = [];
if ($status !== '') { $sql .= ' AND status = ?'; $params[] = $status; }
if ($q !== '') { $sql .= ' AND (order_number LIKE ? OR shipping_name LIKE ? OR shipping_email LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
$sql .= ' ORDER BY id DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
ob_start();
?>
<div class="toolbar">
  <form method="get" class="toolbar-filters">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search orders">
    <select name="status">
      <option value="">All statuses</option>
      <?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled','refunded'] as $s): ?>
        <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit">Filter</button>
  </form>
  <div class="toolbar-actions">
    <a class="btn btn-primary" href="?export=csv">Export CSV</a>
  </div>
</div>
<div class="panel">
  <div class="table-wrap">
    <table>
      <tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr>
      <?php if (!$orders): ?>
        <tr><td colspan="7" class="muted">No orders found.</td></tr>
      <?php endif; ?>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><strong><?= e($o['order_number']) ?></strong></td>
          <td><?= e($o['shipping_name']) ?></td>
          <td><?= e(money((float)$o['total'])) ?></td>
          <td><?= e($o['payment_method']) ?> / <?= e($o['payment_status']) ?></td>
          <td><span class="badge orange"><?= e($o['status']) ?></span></td>
          <td><?= e(date('d M Y', strtotime((string)$o['created_at']))) ?></td>
          <td><a class="btn btn-ghost btn-sm" href="<?= e(admin_url('orders/view.php?id='.(int)$o['id'])) ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Orders';
include __DIR__ . '/../includes/layout.php';
