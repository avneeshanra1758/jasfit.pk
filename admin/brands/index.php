<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) $_POST['name']);
    $slug = trim((string) ($_POST['slug'] ?: slugify($name)));
    $desc = trim((string) $_POST['description']);
    $active = isset($_POST['is_active']) ? 1 : 0;
    $logo = null;
    if (!empty($_FILES['logo']['name'])) $logo = safe_upload($_FILES['logo'], 'brands');
    if ($id) {
        if ($logo) $pdo->prepare('UPDATE brands SET name=?, slug=?, description=?, logo=?, is_active=? WHERE id=?')->execute([$name,$slug,$desc,$logo,$active,$id]);
        else $pdo->prepare('UPDATE brands SET name=?, slug=?, description=?, is_active=? WHERE id=?')->execute([$name,$slug,$desc,$active,$id]);
    } else {
        $pdo->prepare('INSERT INTO brands (name, slug, description, logo, is_active) VALUES (?,?,?,?,?)')->execute([$name,$slug,$desc,$logo,$active]);
    }
    flash('success', 'Brand saved.');
    redirect('admin/brands/index.php');
}
if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM brands WHERE id=?')->execute([(int)$_GET['delete']]);
    flash('success', 'Brand deleted.');
    redirect('admin/brands/index.php');
}
$brands = Brand::all(false);
$edit = null;
if (!empty($_GET['edit'])) {
    $edit = Brand::find((int)$_GET['edit']);
}
ob_start();
?>
<div class="admin-grid admin-grid-2">
  <div class="panel">
    <h3><?= $edit ? 'Edit brand' : 'Add brand' ?></h3>
    <form method="post" enctype="multipart/form-data" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-group"><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="form-group"><label>Slug</label><input name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div>
      <div class="form-group"><label>Description</label><textarea name="description" class="js-editor" rows="5"><?= e($edit['description'] ?? '') ?></textarea></div>
      <div class="form-group"><label>Logo</label><input type="file" name="logo" accept="image/*"></div>
      <label class="inline-check"><input type="checkbox" name="is_active" <?= !isset($edit['is_active']) || !empty($edit['is_active'])?'checked':'' ?>> Active</label>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save Brand</button>
        <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(admin_url('brands/index.php')) ?>">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>All brands</h3></div>
    <div class="table-wrap">
      <table>
        <tr><th>Brand</th><th>Active</th><th></th></tr>
        <?php foreach ($brands as $b): ?>
          <tr>
            <td><?= e($b['name']) ?></td>
            <td><?= (int)$b['is_active']?'<span class="badge green">Yes</span>':'<span class="badge red">No</span>' ?></td>
            <td class="row-actions">
              <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$b['id'] ?>">Edit</a>
              <a class="btn btn-danger btn-sm" href="?delete=<?= (int)$b['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Brands';
include __DIR__ . '/../includes/layout.php';
