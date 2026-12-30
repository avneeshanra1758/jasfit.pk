<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));

    if ($action === 'toggle_visibility' && !empty($_POST['id'])) {
        $pid = (int) $_POST['id'];
        $pdo->prepare('UPDATE products SET is_visible = IF(is_visible=1,0,1) WHERE id = ?')->execute([$pid]);
        flash('success', 'Visibility updated.');
        redirect('admin/products/index.php?' . http_build_query(array_filter([
            'q' => $_GET['q'] ?? null,
            'brand' => $_GET['brand'] ?? null,
            'category' => $_GET['category'] ?? null,
            'visible' => $_GET['visible'] ?? null,
            'stock' => $_GET['stock'] ?? null,
            'sort' => $_GET['sort'] ?? null,
            'page' => $_GET['page'] ?? null,
        ], static fn($v) => $v !== null && $v !== '')));
    }

    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($action === 'show') {
            $pdo->prepare("UPDATE products SET is_visible = 1 WHERE id IN ($in)")->execute($ids);
            flash('success', count($ids) . ' product(s) shown.');
        } elseif ($action === 'hide') {
            $pdo->prepare("UPDATE products SET is_visible = 0 WHERE id IN ($in)")->execute($ids);
            flash('success', count($ids) . ' product(s) hidden.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM products WHERE id IN ($in)")->execute($ids);
            flash('success', count($ids) . ' product(s) deleted.');
        }
    }
    redirect('admin/products/index.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$brandId = (int) ($_GET['brand'] ?? 0);
$categoryId = (int) ($_GET['category'] ?? 0);
$visible = (string) ($_GET['visible'] ?? '');
$stock = (string) ($_GET['stock'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 24;

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($brandId > 0) {
    $where[] = 'p.brand_id = ?';
    $params[] = $brandId;
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($visible === '1' || $visible === '0') {
    $where[] = 'p.is_visible = ?';
    $params[] = (int) $visible;
}
if ($stock === 'low') {
    $where[] = 'p.stock > 0 AND p.stock <= p.low_stock_threshold';
} elseif ($stock === 'out') {
    $where[] = 'p.stock <= 0';
} elseif ($stock === 'in') {
    $where[] = 'p.stock > p.low_stock_threshold';
}

$orderBy = match ($sort) {
    'name' => 'p.name ASC',
    'price_asc' => 'p.regular_price ASC',
    'price_desc' => 'p.regular_price DESC',
    'stock' => 'p.stock ASC',
    'oldest' => 'p.id ASC',
    default => 'p.id DESC',
};

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.*, b.name AS brand_name, c.name AS category_name
        FROM products p
        LEFT JOIN brands b ON b.id = p.brand_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$brands = Brand::all(false);
$categories = $pdo->query('SELECT id, name, parent_id FROM categories ORDER BY parent_id IS NOT NULL, name')->fetchAll();

$queryBase = array_filter([
    'q' => $q !== '' ? $q : null,
    'brand' => $brandId ?: null,
    'category' => $categoryId ?: null,
    'visible' => $visible !== '' ? $visible : null,
    'stock' => $stock !== '' ? $stock : null,
    'sort' => $sort !== 'newest' ? $sort : null,
], static fn($v) => $v !== null);

ob_start();
?>
<div class="toolbar">
  <div class="muted"><?= $total ?> products in catalog</div>
  <div class="toolbar-actions">
    <a class="btn btn-ghost" href="<?= e(admin_url('products/import.php')) ?>">CSV Import</a>
    <a class="btn btn-primary" href="<?= e(admin_url('products/edit.php')) ?>">Add Product</a>
  </div>
</div>
<form method="get" class="panel filter-panel">
  <div class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or SKU">
    <select name="brand">
      <option value="">All brands</option>
      <?php foreach ($brands as $b): ?>
        <option value="<?= (int) $b['id'] ?>" <?= $brandId === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="category">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>><?= !empty($c['parent_id']) ? '— ' : '' ?><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="visible">
      <option value="">Visibility</option>
      <option value="1" <?= $visible === '1' ? 'selected' : '' ?>>Visible</option>
      <option value="0" <?= $visible === '0' ? 'selected' : '' ?>>Hidden</option>
    </select>
    <select name="stock">
      <option value="">Stock</option>
      <option value="in" <?= $stock === 'in' ? 'selected' : '' ?>>In stock</option>
      <option value="low" <?= $stock === 'low' ? 'selected' : '' ?>>Low stock</option>
      <option value="out" <?= $stock === 'out' ? 'selected' : '' ?>>Out of stock</option>
    </select>
    <select name="sort">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
      <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
      <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
      <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price ↑</option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price ↓</option>
      <option value="stock" <?= $sort === 'stock' ? 'selected' : '' ?>>Stock</option>
    </select>
    <button class="btn btn-ghost" type="submit">Filter</button>
  </div>
</form>

<form method="post" id="bulkForm">
  <?= csrf_field() ?>
  <div class="bulk-bar" id="bulkBar" hidden>
    <strong><span id="bulkCount">0</span> selected</strong>
    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="show">Show</button>
    <button class="btn btn-ghost btn-sm" type="submit" name="action" value="hide">Hide</button>
    <button class="btn btn-danger btn-sm" type="submit" name="action" value="delete" onclick="return confirm('Delete selected products?')">Delete</button>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h3><?= $total ?> product<?= $total === 1 ? '' : 's' ?></h3>
    </div>
    <?php if (!$products): ?>
      <div class="empty-state">
        <strong>No products found</strong>
        Try clearing filters or add a new product.
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <tr>
            <th><input type="checkbox" id="checkAll" aria-label="Select all"></th>
            <th>Product</th>
            <th>Brand</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Status</th>
            <th></th>
          </tr>
          <?php foreach ($products as $p):
            $img = !empty($p['image']) ? product_image_url($p['image']) : '';
            $low = (int) $p['stock'] <= (int) ($p['low_stock_threshold'] ?? 5);
          ?>
            <tr>
              <td><input type="checkbox" class="row-check" name="ids[]" value="<?= (int) $p['id'] ?>"></td>
              <td>
                <div class="product-cell">
                  <?php if ($img): ?>
                    <img class="product-thumb" src="<?= e($img) ?>" alt="">
                  <?php else: ?>
                    <span class="product-thumb placeholder">N/A</span>
                  <?php endif; ?>
                  <div>
                    <div class="name"><?= e($p['name']) ?></div>
                    <div class="sku"><?= e($p['sku'] ?: 'No SKU') ?></div>
                    <div class="badge-row">
                      <?php if (!empty($p['is_featured'])): ?><span class="badge orange">Featured</span><?php endif; ?>
                      <?php if (!empty($p['is_deal'])): ?><span class="badge amber">Deal</span><?php endif; ?>
                      <?php if (!empty($p['is_bestseller'])): ?><span class="badge blue">Bestseller</span><?php endif; ?>
                      <?php if (!empty($p['sale_price'])): ?><span class="badge green">Sale</span><?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td><?= e($p['brand_name'] ?? '—') ?></td>
              <td><?= e($p['category_name'] ?? '—') ?></td>
              <td><?= e(money(active_price($p))) ?></td>
              <td>
                <?= (int) $p['stock'] ?>
                <?php if ((int) $p['stock'] <= 0): ?>
                  <span class="badge red">Out</span>
                <?php elseif ($low): ?>
                  <span class="badge amber">Low</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int) $p['is_visible']): ?>
                  <span class="badge green">Visible</span>
                <?php else: ?>
                  <span class="badge red">Hidden</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="row-actions">
                  <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('products/edit.php?id=' . (int) $p['id'])) ?>">Edit</a>
                  <button class="btn btn-ghost btn-sm" type="submit" name="action" value="toggle_visibility" formaction="<?= e(admin_url('products/index.php')) ?>" onclick="this.form.querySelector('[name=id]')?.remove(); var i=document.createElement('input'); i.type='hidden'; i.name='id'; i.value='<?= (int) $p['id'] ?>'; this.form.appendChild(i);">
                    <?= (int) $p['is_visible'] ? 'Hide' : 'Show' ?>
                  </button>
                  <button class="btn btn-danger btn-sm" type="submit" name="action" value="delete" formaction="<?= e(admin_url('products/delete.php')) ?>" onclick="this.form.querySelector('[name=id]')?.remove(); var i=document.createElement('input'); i.type='hidden'; i.name='id'; i.value='<?= (int) $p['id'] ?>'; this.form.appendChild(i); return confirm('Delete this product?');">Delete</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <?php if ($pages > 1): ?>
        <div class="pagination">
          <?php for ($i = 1; $i <= $pages; $i++):
            $qs = http_build_query($queryBase + ['page' => $i]);
          ?>
            <?php if ($i === $page): ?>
              <span class="current"><?= $i ?></span>
            <?php else: ?>
              <a href="?<?= e($qs) ?>"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</form>
<script>
(function () {
  var checkAll = document.getElementById('checkAll');
  var checks = Array.prototype.slice.call(document.querySelectorAll('.row-check'));
  var bar = document.getElementById('bulkBar');
  var count = document.getElementById('bulkCount');
  function refresh() {
    var n = checks.filter(function (c) { return c.checked; }).length;
    if (count) count.textContent = String(n);
    if (bar) bar.hidden = n === 0;
    if (checkAll) checkAll.checked = n > 0 && n === checks.length;
  }
  if (checkAll) checkAll.addEventListener('change', function () {
    checks.forEach(function (c) { c.checked = checkAll.checked; });
    refresh();
  });
  checks.forEach(function (c) { c.addEventListener('change', refresh); });
})();
</script>
<?php
$content = ob_get_clean();
$pageTitle = 'Products';
include __DIR__ . '/../includes/layout.php';
