<?php
declare(strict_types=1);
require __DIR__ . '/includes/auth.php';
$pdo = Database::connection();

$stats = [
    'sales' => (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('cancelled','refunded')")->fetchColumn(),
    'orders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'customers' => (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'pending' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'completed' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn(),
    'low_stock' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= low_stock_threshold')->fetchColumn(),
];
$recent = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();
$best = $pdo->query('SELECT name, sold_count, stock FROM products ORDER BY sold_count DESC LIMIT 6')->fetchAll();
$chart = $pdo->query("SELECT DATE(created_at) d, COALESCE(SUM(total),0) t FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();

$statusClass = static function (string $status): string {
    return match ($status) {
        'delivered', 'confirmed' => 'green',
        'cancelled', 'refunded' => 'red',
        'shipped', 'processing' => 'blue',
        default => 'amber',
    };
};

ob_start();
?>
<div class="quick-links">
  <a class="btn btn-primary btn-sm" href="<?= e(admin_url('products/edit.php')) ?>">Add Product</a>
  <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('orders/index.php')) ?>">Orders</a>
  <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('settings/index.php?tab=payments')) ?>">Payments</a>
  <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('inventory/index.php')) ?>">Inventory</a>
</div>

<div class="cards">
  <div class="card">
    <h3>Total Sales</h3>
    <div class="num"><span><?= e((string) setting('currency_symbol', 'PKR')) ?></span><?= number_format($stats['sales'], 0) ?></div>
    <div class="card-meta">Excludes cancelled / refunded</div>
  </div>
  <div class="card">
    <h3>Orders</h3>
    <div class="num"><?= $stats['orders'] ?></div>
    <div class="card-meta"><?= (int) $stats['pending'] ?> pending</div>
  </div>
  <div class="card">
    <h3>Products</h3>
    <div class="num"><?= $stats['products'] ?></div>
    <div class="card-meta"><?= (int) $stats['low_stock'] ?> low stock</div>
  </div>
  <div class="card">
    <h3>Customers</h3>
    <div class="num"><?= $stats['customers'] ?></div>
    <div class="card-meta">Registered accounts</div>
  </div>
</div>
<div class="cards">
  <div class="card">
    <h3>Pending</h3>
    <div class="num"><?= $stats['pending'] ?></div>
    <div class="card-meta">Needs attention</div>
  </div>
  <div class="card">
    <h3>Delivered</h3>
    <div class="num"><?= $stats['completed'] ?></div>
    <div class="card-meta">Completed orders</div>
  </div>
  <div class="card">
    <h3>Low Stock</h3>
    <div class="num"><?= $stats['low_stock'] ?></div>
    <div class="card-meta"><a href="<?= e(admin_url('inventory/index.php')) ?>">Manage inventory →</a></div>
  </div>
  <div class="card">
    <h3>Storefront</h3>
    <div class="num" style="font-size:1.15rem;padding-top:.35rem"><a href="<?= e(base_url()) ?>" target="_blank" rel="noopener">Open store →</a></div>
    <div class="card-meta">Preview customer site</div>
  </div>
</div>

<div class="dash-grid">
  <div class="panel">
    <div class="panel-head">
      <h3>Sales · Last 14 Days</h3>
    </div>
    <canvas id="salesChart" height="120"></canvas>
  </div>
  <div class="panel">
    <div class="panel-head">
      <h3>Best Sellers</h3>
      <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('products/index.php')) ?>">View all</a>
    </div>
    <div class="table-wrap">
      <table>
        <tr><th>Product</th><th>Sold</th><th>Stock</th></tr>
        <?php if (!$best): ?>
          <tr><td colspan="3" class="muted">No sales data yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($best as $b): ?>
          <tr>
            <td><?= e($b['name']) ?></td>
            <td><?= (int) $b['sold_count'] ?></td>
            <td><?= (int) $b['stock'] ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>

<div class="panel" style="margin-top:1rem">
  <div class="panel-head">
    <h3>Recent Orders</h3>
    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('orders/index.php')) ?>">All orders</a>
  </div>
  <div class="table-wrap">
    <table>
      <tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Payment</th><th>Date</th></tr>
      <?php if (!$recent): ?>
        <tr><td colspan="6" class="muted">No orders yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($recent as $o): ?>
        <tr>
          <td><a href="<?= e(admin_url('orders/view.php?id=' . (int) $o['id'])) ?>"><strong><?= e($o['order_number']) ?></strong></a></td>
          <td><?= e($o['shipping_name']) ?></td>
          <td><?= e(money((float) $o['total'])) ?></td>
          <td><span class="badge <?= e($statusClass((string) $o['status'])) ?>"><?= e($o['status']) ?></span></td>
          <td><span class="badge"><?= e($o['payment_status'] ?? '—') ?></span></td>
          <td><?= e(date('d M Y', strtotime((string) $o['created_at']))) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const labels = <?= json_encode(array_column($chart, 'd')) ?>;
const values = <?= json_encode(array_map('floatval', array_column($chart, 't'))) ?>;
new Chart(document.getElementById('salesChart'), {
  type: 'line',
  data: {
    labels,
    datasets: [{
      label: 'Sales (<?= e((string) setting('currency', 'PKR')) ?>)',
      data: values,
      borderColor: '#FF4B0B',
      backgroundColor: 'rgba(255,75,11,.15)',
      fill: true,
      tension: .35,
      pointRadius: 3,
      pointBackgroundColor: '#FF4B0B'
    }]
  },
  options: {
    plugins: { legend: { labels: { color: '#ccc' } } },
    scales: {
      x: { ticks: { color: '#888' }, grid: { color: 'rgba(255,255,255,.04)' } },
      y: { ticks: { color: '#888' }, grid: { color: 'rgba(255,255,255,.04)' } }
    }
  }
});
</script>
<?php
$content = ob_get_clean();
$pageTitle = 'Dashboard';
include __DIR__ . '/includes/layout.php';
