<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();

if (is_post()) {
    require_csrf();
    $productId = (int) ($_POST['product_id'] ?? 0);
    $variantId = (int) ($_POST['variant_id'] ?? 0) ?: null;
    $change = (int) ($_POST['change_qty'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? 'Manual adjustment'));
    if ($productId <= 0 || $change === 0) {
        flash('error', 'Select a product and enter a non-zero quantity change.');
        redirect('admin/inventory/index.php');
    }

    try {
        $pdo->beginTransaction();
        if ($variantId) {
            $stmt = $pdo->prepare('SELECT id, product_id, stock FROM product_variants WHERE id = ? AND product_id = ? FOR UPDATE');
            $stmt->execute([$variantId, $productId]);
            $variant = $stmt->fetch();
            if (!$variant) {
                throw new RuntimeException('Variant not found.');
            }
            $newStock = max(0, (int) $variant['stock'] + $change);
            $pdo->prepare('UPDATE product_variants SET stock = ? WHERE id = ?')->execute([$newStock, $variantId]);
            // Keep parent product stock loosely in sync when adjusting a variant
            $pdo->prepare('UPDATE products SET stock = GREATEST(stock + ?, 0) WHERE id = ?')->execute([$change, $productId]);
        } else {
            $stmt = $pdo->prepare('SELECT id, stock FROM products WHERE id = ? FOR UPDATE');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if (!$product) {
                throw new RuntimeException('Product not found.');
            }
            $newStock = max(0, (int) $product['stock'] + $change);
            $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$newStock, $productId]);
        }
        $pdo->prepare(
            'INSERT INTO inventory_logs (product_id, variant_id, change_qty, reason, reference_type, reference_id) VALUES (?,?,?,?,?,?)'
        )->execute([$productId, $variantId, $change, $reason !== '' ? $reason : 'Manual adjustment', 'admin', current_admin()['id'] ?? null]);
        $pdo->commit();
        flash('success', 'Stock updated.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $e->getMessage());
    }
    redirect('admin/inventory/index.php');
}

$low = $pdo->query('SELECT id, name, sku, stock, low_stock_threshold FROM products WHERE stock <= low_stock_threshold ORDER BY stock ASC')->fetchAll();
$out = $pdo->query('SELECT id, name, sku, stock FROM products WHERE stock <= 0 ORDER BY name')->fetchAll();
$logs = $pdo->query('SELECT l.*, p.name AS product_name FROM inventory_logs l LEFT JOIN products p ON p.id = l.product_id ORDER BY l.id DESC LIMIT 50')->fetchAll();
$variants = $pdo->query('SELECT pv.*, p.name AS product_name FROM product_variants pv JOIN products p ON p.id = pv.product_id ORDER BY pv.stock ASC LIMIT 100')->fetchAll();
$products = $pdo->query('SELECT id, name, sku, stock FROM products ORDER BY name ASC LIMIT 500')->fetchAll();

ob_start();
?>
<div class="cards">
  <div class="card"><h3>Low Stock Products</h3><div class="num"><?= count($low) ?></div></div>
  <div class="card"><h3>Out of Stock</h3><div class="num"><?= count($out) ?></div></div>
  <div class="card"><h3>Tracked Variants</h3><div class="num"><?= count($variants) ?></div></div>
</div>

<div class="admin-grid admin-grid-2">
  <div class="panel">
    <h3>Adjust stock</h3>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <div class="form-group full">
        <label>Product</label>
        <select name="product_id" id="invProduct" required>
          <option value="">Select product</option>
          <?php foreach ($products as $p): ?>
            <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['stock'] ?>"><?= e($p['name']) ?> (<?= (int) $p['stock'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group full">
        <label>Variant (optional)</label>
        <select name="variant_id" id="invVariant">
          <option value="">Product-level stock</option>
          <?php foreach ($variants as $v): ?>
            <option value="<?= (int) $v['id'] ?>" data-product="<?= (int) $v['product_id'] ?>" data-stock="<?= (int) $v['stock'] ?>">
              <?= e($v['product_name']) ?> · <?= e($v['label']) ?> (<?= (int) $v['stock'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Change qty (+/-)</label><input type="number" name="change_qty" required placeholder="e.g. 10 or -3"></div>
      <div class="form-group"><label>Reason</label><input name="reason" value="Manual adjustment"></div>
      <div class="form-group full"><button class="btn btn-primary" type="submit">Apply Adjustment</button></div>
    </form>
  </div>

  <div class="panel">
    <h3>Low stock</h3>
    <div class="table-wrap">
      <table>
        <tr><th>Product</th><th>SKU</th><th>Stock</th><th>Threshold</th><th></th></tr>
        <?php if (!$low): ?><tr><td colspan="5" class="muted">All good — no low stock items.</td></tr><?php endif; ?>
        <?php foreach ($low as $p): ?>
          <tr>
            <td><?= e($p['name']) ?></td>
            <td><?= e($p['sku'] ?? '') ?></td>
            <td><?= (int) $p['stock'] ?></td>
            <td><?= (int) $p['low_stock_threshold'] ?></td>
            <td><a class="btn btn-ghost btn-sm" href="<?= e(admin_url('products/edit.php?id=' . (int) $p['id'])) ?>">Edit</a></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>

<div class="panel" style="margin-top:1rem">
  <h3>Variant stock</h3>
  <div class="table-wrap">
    <table>
      <tr><th>Product</th><th>Variant</th><th>Stock</th></tr>
      <?php foreach ($variants as $v): ?>
        <tr>
          <td><?= e($v['product_name']) ?></td>
          <td><?= e($v['label']) ?></td>
          <td><?= (int) $v['stock'] ?><?php if ((int) $v['stock'] <= 0): ?> <span class="badge red">Out</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>

<div class="panel" style="margin-top:1rem">
  <h3>Recent stock changes</h3>
  <div class="table-wrap">
    <table>
      <tr><th>Product</th><th>Variant</th><th>Change</th><th>Reason</th><th>When</th></tr>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= e($l['product_name'] ?? ('#' . (int) $l['product_id'])) ?></td>
          <td><?= e((string) ($l['variant_id'] ?? '—')) ?></td>
          <td><?= (int) $l['change_qty'] ?></td>
          <td><?= e($l['reason'] ?? '') ?></td>
          <td><?= e($l['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<script>
(function () {
  var product = document.getElementById('invProduct');
  var variant = document.getElementById('invVariant');
  if (!product || !variant) return;
  function filterVariants() {
    var pid = product.value;
    Array.prototype.forEach.call(variant.options, function (opt, i) {
      if (i === 0) { opt.hidden = false; return; }
      opt.hidden = pid !== '' && opt.getAttribute('data-product') !== pid;
    });
    if (variant.selectedOptions[0] && variant.selectedOptions[0].hidden) variant.value = '';
  }
  product.addEventListener('change', filterVariants);
  filterVariants();
})();
</script>
<?php
$content = ob_get_clean();
$pageTitle = 'Inventory';
include __DIR__ . '/../includes/layout.php';
