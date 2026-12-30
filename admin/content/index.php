<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
if (is_post()) {
    require_csrf();
    $pdo->prepare('UPDATE pages SET title=?, content=?, meta_title=?, meta_description=?, is_active=? WHERE id=?')
        ->execute([
            trim($_POST['title']), $_POST['content'], trim($_POST['meta_title']),
            trim($_POST['meta_description']), isset($_POST['is_active'])?1:0, (int)$_POST['id']
        ]);
    if (!empty($_POST['deal_ends_at'])) {
        $dealId = (int) $pdo->query('SELECT id FROM deals WHERE is_active=1 ORDER BY id DESC LIMIT 1')->fetchColumn();
        if ($dealId) {
            $pdo->prepare('UPDATE deals SET ends_at=?, title=? WHERE id=?')
                ->execute([$_POST['deal_ends_at'], trim($_POST['deal_title'] ?? 'Deals of the Week'), $dealId]);
        } else {
            $pdo->prepare('INSERT INTO deals (title, ends_at, is_active) VALUES (?,?,1)')
                ->execute([trim($_POST['deal_title'] ?? 'Deals of the Week'), $_POST['deal_ends_at']]);
        }
    }
    flash('success', 'Content saved.');
    redirect('admin/content/index.php?id=' . (int) $_POST['id']);
}
$pages = $pdo->query('SELECT * FROM pages ORDER BY title')->fetchAll();
$edit = null;
if (!empty($_GET['id'])) {
    $s = $pdo->prepare('SELECT * FROM pages WHERE id=?');
    $s->execute([(int)$_GET['id']]);
    $edit = $s->fetch();
}
$deal = $pdo->query('SELECT * FROM deals WHERE is_active=1 ORDER BY id DESC LIMIT 1')->fetch() ?: null;
ob_start();
?>
<div class="admin-grid admin-grid-sidebar">
  <div class="stack">
    <div class="panel">
      <h3>Pages</h3>
      <div class="list-links">
        <?php foreach ($pages as $p): ?>
          <a class="<?= $edit && (int)$edit['id'] === (int)$p['id'] ? 'active' : '' ?>" href="?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="panel">
      <h3>Deals countdown</h3>
      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? ($pages[0]['id'] ?? 0)) ?>">
        <?php if (!$edit): ?>
          <input type="hidden" name="title" value="<?= e($pages[0]['title'] ?? 'About Us') ?>">
          <input type="hidden" name="content" value="<?= e($pages[0]['content'] ?? '') ?>">
          <input type="hidden" name="meta_title" value="<?= e($pages[0]['meta_title'] ?? '') ?>">
          <input type="hidden" name="meta_description" value="<?= e($pages[0]['meta_description'] ?? '') ?>">
          <input type="hidden" name="is_active" value="1">
        <?php else: ?>
          <input type="hidden" name="title" value="<?= e($edit['title']) ?>">
          <input type="hidden" name="content" value="<?= e($edit['content']) ?>">
          <input type="hidden" name="meta_title" value="<?= e($edit['meta_title'] ?? '') ?>">
          <input type="hidden" name="meta_description" value="<?= e($edit['meta_description'] ?? '') ?>">
          <?php if (!empty($edit['is_active'])): ?><input type="hidden" name="is_active" value="1"><?php endif; ?>
        <?php endif; ?>
        <div class="form-group"><label>Deal Title</label><input name="deal_title" value="<?= e($deal['title'] ?? 'Deals of the Week') ?>"></div>
        <div class="form-group"><label>Ends At</label><input type="datetime-local" name="deal_ends_at" value="<?= e($deal ? date('Y-m-d\TH:i', strtotime($deal['ends_at'])) : '') ?>"></div>
        <button class="btn btn-primary" type="submit">Save Deal</button>
      </form>
    </div>
  </div>

  <div class="panel">
    <?php if ($edit): ?>
      <div class="panel-head">
        <h3>Edit · <?= e($edit['title']) ?></h3>
      </div>
      <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
        <input type="hidden" name="deal_title" value="<?= e($deal['title'] ?? 'Deals of the Week') ?>">
        <input type="hidden" name="deal_ends_at" value="<?= e($deal ? date('Y-m-d\TH:i', strtotime($deal['ends_at'])) : '') ?>">
        <div class="form-group"><label>Title</label><input name="title" value="<?= e($edit['title']) ?>"></div>
        <div class="form-group"><label>Content</label><textarea name="content" class="js-editor" rows="14"><?= e($edit['content']) ?></textarea></div>
        <div class="form-group"><label>Meta Title</label><input name="meta_title" value="<?= e($edit['meta_title'] ?? '') ?>"></div>
        <div class="form-group"><label>Meta Description</label><textarea name="meta_description" rows="2"><?= e($edit['meta_description'] ?? '') ?></textarea></div>
        <label class="inline-check"><input type="checkbox" name="is_active" <?= !empty($edit['is_active'])?'checked':'' ?>> Active</label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save Page</button></div>
      </form>
    <?php else: ?>
      <div class="empty-state">
        <strong>Select a page</strong>
        Choose a page on the left to edit FAQ, policies, and other CMS content.
      </div>
    <?php endif; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Pages & Content';
include __DIR__ . '/../includes/layout.php';
