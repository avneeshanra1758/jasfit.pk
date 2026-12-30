<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();

if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) $_POST['name']);
    $slug = trim((string) ($_POST['slug'] ?: slugify($name)));
    $parent = (int) ($_POST['parent_id'] ?: 0) ?: null;
    $desc = trim((string) $_POST['description']);
    $tagline = trim((string) ($_POST['tagline'] ?? ''));
    $active = isset($_POST['is_active']) ? 1 : 0;
    $showHome = isset($_POST['show_on_home']) ? 1 : 0;
    $showHero = isset($_POST['show_in_hero']) ? 1 : 0;
    $showSection = isset($_POST['show_as_section']) ? 1 : 0;
    $sort = (int) ($_POST['sort_order'] ?? 0);
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $image = safe_upload($_FILES['image'], 'categories');
    }
    if ($id) {
        if ($image) {
            $pdo->prepare('UPDATE categories SET parent_id=?, name=?, slug=?, description=?, tagline=?, image=?, is_active=?, show_on_home=?, show_in_hero=?, show_as_section=?, sort_order=? WHERE id=?')
                ->execute([$parent,$name,$slug,$desc,$tagline,$image,$active,$showHome,$showHero,$showSection,$sort,$id]);
        } else {
            $pdo->prepare('UPDATE categories SET parent_id=?, name=?, slug=?, description=?, tagline=?, is_active=?, show_on_home=?, show_in_hero=?, show_as_section=?, sort_order=? WHERE id=?')
                ->execute([$parent,$name,$slug,$desc,$tagline,$active,$showHome,$showHero,$showSection,$sort,$id]);
        }
    } else {
        $pdo->prepare('INSERT INTO categories (parent_id, name, slug, description, tagline, image, is_active, show_on_home, show_in_hero, show_as_section, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$parent,$name,$slug,$desc,$tagline,$image,$active,$showHome,$showHero,$showSection,$sort]);
    }
    flash('success', 'Category saved.');
    redirect('admin/categories/index.php');
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_GET['delete']]);
    flash('success', 'Category deleted.');
    redirect('admin/categories/index.php');
}

$categories = $pdo->query('SELECT c.*, p.name AS parent_name FROM categories c LEFT JOIN categories p ON p.id = c.parent_id ORDER BY c.sort_order, c.name')->fetchAll();
$edit = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
ob_start();
?>
<div class="admin-grid admin-grid-2">
  <div class="panel">
    <h3><?= $edit ? 'Edit' : 'Add' ?> Category</h3>
    <form method="post" enctype="multipart/form-data" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
      <div class="form-group"><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
      <div class="form-group"><label>Slug</label><input name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div>
      <div class="form-group"><label>Parent</label>
        <select name="parent_id"><option value="">None (top level)</option>
          <?php foreach ($categories as $c): if ($edit && (int)$c['id']===(int)$edit['id']) continue; ?>
            <option value="<?= (int)$c['id'] ?>" <?= ((int)($edit['parent_id'] ?? 0)===(int)$c['id'])?'selected':'' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Tagline (homepage card)</label><input name="tagline" value="<?= e($edit['tagline'] ?? '') ?>" placeholder="e.g. Build Muscle Faster"></div>
      <div class="form-group"><label>Description</label><textarea name="description" class="js-editor" rows="5"><?= e($edit['description'] ?? '') ?></textarea></div>
      <div class="form-group"><label>Image</label><input type="file" name="image" accept="image/*"></div>
      <div class="form-group"><label>Sort Order</label><input type="number" name="sort_order" value="<?= e((string)($edit['sort_order'] ?? 0)) ?>"></div>
      <label class="inline-check"><input type="checkbox" name="is_active" <?= !isset($edit['is_active']) || !empty($edit['is_active']) ? 'checked' : '' ?>> Active</label>
      <label class="inline-check"><input type="checkbox" name="show_in_hero" <?= !empty($edit['show_in_hero']) ? 'checked' : '' ?>> Show in hero chips</label>
      <label class="inline-check"><input type="checkbox" name="show_on_home" <?= !empty($edit['show_on_home']) ? 'checked' : '' ?>> Show in Shop by Category</label>
      <label class="inline-check"><input type="checkbox" name="show_as_section" <?= !empty($edit['show_as_section']) ? 'checked' : '' ?>> Show as home product row</label>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save</button>
        <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(admin_url('categories/index.php')) ?>">Cancel</a><?php endif; ?>
      </div>
    </form>
  </div>
  <div class="panel">
    <div class="panel-head"><h3>All categories</h3></div>
    <div class="table-wrap">
      <table>
        <tr><th>Name</th><th>Parent</th><th>Active</th><th></th></tr>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['parent_name'] ?? '—') ?></td>
            <td><?= (int)$c['is_active'] ? '<span class="badge green">Yes</span>' : '<span class="badge red">No</span>' ?></td>
            <td class="row-actions">
              <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$c['id'] ?>">Edit</a>
              <a class="btn btn-danger btn-sm" href="?delete=<?= (int)$c['id'] ?>" onclick="return confirm('Delete?')">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Categories';
include __DIR__ . '/../includes/layout.php';
