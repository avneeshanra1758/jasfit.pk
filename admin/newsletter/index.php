<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$rows = Database::connection()->query('SELECT * FROM newsletter_subscribers ORDER BY id DESC')->fetchAll();
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="newsletter.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['email', 'active', 'created_at']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['email'], $r['is_active'], $r['created_at']]);
    }
    fclose($out);
    exit;
}
ob_start();
?>
<div class="toolbar">
  <div class="muted"><?= count($rows) ?> subscribers</div>
  <div class="toolbar-actions">
    <a class="btn btn-primary" href="?export=1">Export CSV</a>
  </div>
</div>
<div class="panel">
  <div class="table-wrap">
    <table>
      <tr><th>Email</th><th>Active</th><th>Subscribed</th></tr>
      <?php if (!$rows): ?>
        <tr><td colspan="3" class="muted">No subscribers yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['email']) ?></td>
          <td><?= (int)$r['is_active'] ? '<span class="badge green">Yes</span>' : '<span class="badge red">No</span>' ?></td>
          <td><?= e($r['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Newsletter';
include __DIR__ . '/../includes/layout.php';
