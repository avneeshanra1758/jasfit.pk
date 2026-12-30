<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
if (isset($_GET['status'], $_GET['id'])) {
    $pdo->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$_GET['status'], (int)$_GET['id']]);
    $rid = (int)$_GET['id'];
    $pid = $pdo->prepare('SELECT product_id FROM reviews WHERE id=?');
    $pid->execute([$rid]);
    $productId = (int)$pid->fetchColumn();
    if ($productId) {
        $agg = $pdo->prepare("SELECT AVG(rating), COUNT(*) FROM reviews WHERE product_id=? AND status='approved'");
        $agg->execute([$productId]);
        [$avg, $cnt] = $agg->fetch(PDO::FETCH_NUM);
        $pdo->prepare('UPDATE products SET rating_avg=?, rating_count=? WHERE id=?')->execute([(float)$avg, (int)$cnt, $productId]);
    }
    flash('success', 'Review updated.');
    redirect('admin/reviews/index.php');
}
$reviews = $pdo->query('SELECT r.*, p.name AS product_name FROM reviews r JOIN products p ON p.id=r.product_id ORDER BY r.id DESC')->fetchAll();
ob_start();
?>
<div class="panel">
  <div class="panel-head"><h3><?= count($reviews) ?> reviews</h3></div>
  <div class="table-wrap">
    <table>
      <tr><th>Product</th><th>Reviewer</th><th>Rating</th><th>Comment</th><th>Status</th><th></th></tr>
      <?php if (!$reviews): ?>
        <tr><td colspan="6" class="muted">No reviews yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td><?= e($r['product_name']) ?></td>
          <td><?= e($r['reviewer_name']) ?><?= !empty($r['is_demo']) ? ' <span class="badge">demo</span>' : '' ?></td>
          <td><?= (int)$r['rating'] ?>/5</td>
          <td><?= e(truncate($r['comment'], 80)) ?></td>
          <td><span class="badge <?= $r['status']==='approved'?'green':($r['status']==='rejected'?'red':'amber') ?>"><?= e($r['status']) ?></span></td>
          <td class="row-actions">
            <a class="btn btn-ghost btn-sm" href="?id=<?= (int)$r['id'] ?>&status=approved">Approve</a>
            <a class="btn btn-ghost btn-sm" href="?id=<?= (int)$r['id'] ?>&status=rejected">Reject</a>
            <a class="btn btn-danger btn-sm" href="?id=<?= (int)$r['id'] ?>&status=hidden">Hide</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'Reviews';
include __DIR__ . '/../includes/layout.php';
