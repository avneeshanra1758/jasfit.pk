<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$editId = (int) ($_GET['edit'] ?? 0);

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM coupons WHERE id=?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('success', 'Coupon deleted.');
        redirect('admin/coupons/index.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $data = [
        strtoupper(trim((string) $_POST['code'])),
        (string) $_POST['type'],
        (float) $_POST['value'],
        (float) $_POST['min_cart_value'],
        $_POST['max_discount'] !== '' ? (float) $_POST['max_discount'] : null,
        $_POST['usage_limit'] !== '' ? (int) $_POST['usage_limit'] : null,
        $_POST['expires_at'] !== '' ? str_replace('T', ' ', (string) $_POST['expires_at']) : null,
        isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($id > 0) {
        $pdo->prepare('UPDATE coupons SET code=?, type=?, value=?, min_cart_value=?, max_discount=?, usage_limit=?, expires_at=?, is_active=? WHERE id=?')
            ->execute([...$data, $id]);
        flash('success', 'Coupon updated.');
        redirect('admin/coupons/index.php?edit=' . $id);
    }

    $pdo->prepare('INSERT INTO coupons (code, type, value, min_cart_value, max_discount, usage_limit, expires_at, is_active) VALUES (?,?,?,?,?,?,?,?)')
        ->execute($data);
    flash('success', 'Coupon created.');
    redirect('admin/coupons/index.php');
}

$edit = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}
$coupons = $pdo->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();

$expiresVal = '';
if ($edit && !empty($edit['expires_at'])) {
    $expiresVal = date('Y-m-d\TH:i', strtotime((string) $edit['expires_at']));
}

ob_start();
?>
<div class="admin-grid admin-grid-2">
  <div class="panel">
    <h3><?= $edit ? 'Edit coupon' : 'Create coupon' ?></h3>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <div class="form-group"><label>Code</label><input name="code" required value="<?= e($edit['code'] ?? '') ?>"></div>
      <div class="form-group"><label>Type</label>
        <select name="type">
          <option value="percent" <?= (($edit['type'] ?? '') === 'percent') ? 'selected' : '' ?>>Percent</option>
          <option value="fixed" <?= (($edit['type'] ?? '') === 'fixed') ? 'selected' : '' ?>>Fixed</option>
        </select>
      </div>
      <div class="form-group"><label>Value</label><input type="number" step="0.01" name="value" required value="<?= e((string) ($edit['value'] ?? '')) ?>"></div>
      <div class="form-group"><label>Min Cart Value</label><input type="number" step="0.01" name="min_cart_value" value="<?= e((string) ($edit['min_cart_value'] ?? '0')) ?>"></div>
      <div class="form-group"><label>Max Discount</label><input type="number" step="0.01" name="max_discount" value="<?= e((string) ($edit['max_discount'] ?? '')) ?>"></div>
      <div class="form-group"><label>Usage Limit</label><input type="number" name="usage_limit" value="<?= e((string) ($edit['usage_limit'] ?? '')) ?>"></div>
      <div class="form-group full"><label>Expires At</label><input type="datetime-local" name="expires_at" value="<?= e($expiresVal) ?>"></div>
      <div class="form-group full">
        <label class="checkbox-row"><input type="checkbox" name="is_active" <?= !isset($edit['is_active']) || (int) ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
      </div>
      <div class="form-group full row-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Update Coupon' : 'Create Coupon' ?></button>
        <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(admin_url('coupons/index.php')) ?>">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="panel">
    <h3>All coupons</h3>
    <div class="table-wrap">
      <table>
        <tr><th>Code</th><th>Type</th><th>Value</th><th>Used</th><th>Status</th><th></th></tr>
        <?php foreach ($coupons as $c): ?>
          <tr>
            <td><strong><?= e($c['code']) ?></strong></td>
            <td><?= e($c['type']) ?></td>
            <td><?= e((string) $c['value']) ?></td>
            <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] !== null ? ' / ' . (int) $c['usage_limit'] : '' ?></td>
            <td><?= (int) $c['is_active'] ? '<span class="badge green">Active</span>' : '<span class="badge red">Off</span>' ?></td>
            <td class="row-actions">
              <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $c['id'] ?>">Edit</a>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete coupon?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Coupons';
include __DIR__ . '/../includes/layout.php';
