<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$editId = (int) ($_GET['edit'] ?? 0);
$placements = ['home_hero', 'home_mid', 'shop_banner', 'category_banner', 'promo_strip'];

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM banners WHERE id=?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('success', 'Banner deleted.');
        redirect('admin/banners/index.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $existing = null;
    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch() ?: null;
    }

    $image = $existing['image'] ?? null;
    if (!empty($_FILES['image']['name'])) {
        $uploaded = safe_upload($_FILES['image'], 'banners');
        if ($uploaded) {
            $image = $uploaded;
        }
    }

    $fields = [
        trim((string) $_POST['title']),
        trim((string) $_POST['subtitle']),
        $image,
        trim((string) $_POST['link_url']),
        trim((string) $_POST['button_text']),
        trim((string) $_POST['placement']),
        isset($_POST['is_active']) ? 1 : 0,
        (int) $_POST['sort_order'],
    ];

    if ($id > 0) {
        $pdo->prepare('UPDATE banners SET title=?, subtitle=?, image=?, link_url=?, button_text=?, placement=?, is_active=?, sort_order=? WHERE id=?')
            ->execute([...$fields, $id]);
        flash('success', 'Banner updated.');
        redirect('admin/banners/index.php?edit=' . $id);
    }

    $pdo->prepare('INSERT INTO banners (title, subtitle, image, link_url, button_text, placement, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?)')
        ->execute($fields);
    flash('success', 'Banner added.');
    redirect('admin/banners/index.php');
}

$edit = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM banners WHERE id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}
$banners = $pdo->query('SELECT * FROM banners ORDER BY sort_order, id DESC')->fetchAll();

ob_start();
?>
<div class="admin-grid admin-grid-2">
  <div class="panel">
    <h3><?= $edit ? 'Edit banner' : 'Add banner' ?></h3>
    <form method="post" enctype="multipart/form-data" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <div class="form-group full"><label>Title</label><input name="title" required value="<?= e($edit['title'] ?? '') ?>"></div>
      <div class="form-group full"><label>Subtitle</label><input name="subtitle" value="<?= e($edit['subtitle'] ?? '') ?>"></div>
      <div class="form-group"><label>Link</label><input name="link_url" value="<?= e($edit['link_url'] ?? 'shop.php') ?>"></div>
      <div class="form-group"><label>Button</label><input name="button_text" value="<?= e($edit['button_text'] ?? 'Shop Now') ?>"></div>
      <div class="form-group"><label>Placement</label>
        <select name="placement">
          <?php foreach ($placements as $p): ?>
            <option value="<?= e($p) ?>" <?= (($edit['placement'] ?? 'home_hero') === $p) ? 'selected' : '' ?>><?= e($p) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Sort</label><input type="number" name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? '0')) ?>"></div>
      <div class="form-group full">
        <label>Image</label>
        <input type="file" name="image" accept="image/*">
        <?php if (!empty($edit['image'])): ?>
          <img src="<?= e(product_image_url($edit['image'])) ?>" alt="" style="width:120px;margin-top:.6rem;border-radius:10px">
        <?php endif; ?>
      </div>
      <div class="form-group full">
        <label class="checkbox-row"><input type="checkbox" name="is_active" <?= !isset($edit['is_active']) || (int) ($edit['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label>
      </div>
      <div class="form-group full row-actions">
        <button class="btn btn-primary" type="submit"><?= $edit ? 'Update Banner' : 'Add Banner' ?></button>
        <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(admin_url('banners/index.php')) ?>">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="panel">
    <h3>All banners</h3>
    <div class="table-wrap">
      <table>
        <tr><th>Preview</th><th>Title</th><th>Placement</th><th>Status</th><th></th></tr>
        <?php foreach ($banners as $b): ?>
          <tr>
            <td>
              <?php if (!empty($b['image'])): ?>
                <img class="product-thumb" src="<?= e(product_image_url($b['image'])) ?>" alt="">
              <?php else: ?>
                <span class="product-thumb placeholder">—</span>
              <?php endif; ?>
            </td>
            <td><?= e($b['title']) ?></td>
            <td><span class="badge"><?= e($b['placement']) ?></span></td>
            <td><?= (int) $b['is_active'] ? '<span class="badge green">Active</span>' : '<span class="badge red">Off</span>' ?></td>
            <td class="row-actions">
              <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $b['id'] ?>">Edit</a>
              <form method="post" style="display:inline" onsubmit="return confirm('Delete banner?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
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
$pageTitle = 'Banners';
include __DIR__ . '/../includes/layout.php';
