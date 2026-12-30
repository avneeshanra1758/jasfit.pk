<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$viewId = (int) ($_GET['id'] ?? 0);

if (is_post()) {
    require_csrf();
    $cid = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'toggle' && $cid) {
        $pdo->prepare('UPDATE customers SET is_active = 1 - is_active WHERE id = ?')->execute([$cid]);
        flash('success', 'Customer status updated.');
        redirect('admin/customers/index.php' . ($viewId ? ('?id=' . $cid) : ''));
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT * FROM customers';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE name LIKE ? OR email LIKE ? OR phone LIKE ?';
    $params = ["%$q%", "%$q%", "%$q%"];
}
$sql .= ' ORDER BY id DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$detail = null;
$orders = [];
if ($viewId) {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([$viewId]);
    $detail = $stmt->fetch() ?: null;
    if ($detail) {
        $ostmt = $pdo->prepare('SELECT id, order_number, total, status, payment_status, created_at FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT 20');
        $ostmt->execute([$viewId]);
        $orders = $ostmt->fetchAll();
    }
}

ob_start();
?>
<div class="toolbar">
  <form method="get" class="toolbar-filters">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search customers">
    <button class="btn btn-ghost" type="submit">Search</button>
  </form>
</div>

<div class="<?= $detail ? 'admin-grid admin-grid-2' : '' ?>">
  <div class="panel">
    <h3>Customers</h3>
    <div class="table-wrap">
      <table>
        <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th></th></tr>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><?= (int) $c['id'] ?></td>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['email']) ?></td>
            <td><?= e($c['phone'] ?? '') ?></td>
            <td><?= (int) $c['is_active'] ? '<span class="badge green">Active</span>' : '<span class="badge red">Disabled</span>' ?></td>
            <td class="row-actions">
              <a class="btn btn-ghost btn-sm" href="?id=<?= (int) $c['id'] ?>">View</a>
              <form method="post" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $c['is_active'] ? 'Disable' : 'Enable' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>

  <?php if ($detail): ?>
    <div class="panel">
      <div class="panel-head">
        <h3><?= e($detail['name']) ?></h3>
        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('customers/index.php')) ?>">Close</a>
      </div>
      <p><strong>Email:</strong> <?= e($detail['email']) ?><br>
        <strong>Phone:</strong> <?= e($detail['phone'] ?? '—') ?><br>
        <strong>Joined:</strong> <?= e($detail['created_at'] ?? '—') ?><br>
        <strong>Status:</strong> <?= (int) $detail['is_active'] ? 'Active' : 'Disabled' ?></p>

      <h3 style="margin-top:1.2rem">Recent orders</h3>
      <div class="table-wrap">
        <table>
          <tr><th>Order</th><th>Total</th><th>Status</th><th>Payment</th><th>Date</th></tr>
          <?php if (!$orders): ?>
            <tr><td colspan="5" class="muted">No orders for this customer.</td></tr>
          <?php endif; ?>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="<?= e(admin_url('orders/view.php?id=' . (int) $o['id'])) ?>"><?= e($o['order_number']) ?></a></td>
              <td><?= e(money((float) $o['total'])) ?></td>
              <td><span class="badge"><?= e($o['status']) ?></span></td>
              <td><span class="badge"><?= e($o['payment_status']) ?></span></td>
              <td><?= e(date('d M Y', strtotime((string) $o['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Customers';
include __DIR__ . '/../includes/layout.php';
