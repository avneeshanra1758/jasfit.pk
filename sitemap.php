<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$base = rtrim(base_url(), '/');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc><?= htmlspecialchars($base) ?>/</loc></url>
  <url><loc><?= htmlspecialchars($base) ?>/shop.php</loc></url>
<?php
try {
    foreach (Database::connection()->query('SELECT slug, updated_at FROM products WHERE is_visible=1') as $p) {
        echo '<url><loc>' . htmlspecialchars($base . '/product.php?slug=' . urlencode($p['slug'])) . '</loc></url>';
    }
    foreach (Database::connection()->query('SELECT slug FROM categories WHERE is_active=1') as $c) {
        echo '<url><loc>' . htmlspecialchars($base . '/category.php?slug=' . urlencode($c['slug'])) . '</loc></url>';
    }
} catch (Throwable $e) {}
?>
</urlset>
