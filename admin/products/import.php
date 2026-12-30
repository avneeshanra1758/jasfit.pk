<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$report = null;

if (is_post()) {
    require_csrf();
    if (!empty($_FILES['csv']['tmp_name'])) {
        $fh = fopen($_FILES['csv']['tmp_name'], 'r');
        $header = fgetcsv($fh);
        $count = 0;
        while (($row = fgetcsv($fh)) !== false) {
            $data = array_combine($header, $row);
            if (!$data || empty($data['name'])) continue;
            $slug = slugify($data['slug'] ?? $data['name']);
            $brandId = null;
            if (!empty($data['brand'])) {
                $b = $pdo->prepare('SELECT id FROM brands WHERE name = ?');
                $b->execute([trim($data['brand'])]);
                $brandId = $b->fetchColumn() ?: null;
            }
            $catId = null;
            if (!empty($data['category_slug'])) {
                $c = $pdo->prepare('SELECT id FROM categories WHERE slug = ?');
                $c->execute([trim($data['category_slug'])]);
                $catId = $c->fetchColumn() ?: null;
            }
            $pdo->prepare('INSERT INTO products (brand_id, category_id, name, slug, sku, short_description, description, regular_price, sale_price, stock, image, is_visible)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,1)
                ON DUPLICATE KEY UPDATE name=VALUES(name), regular_price=VALUES(regular_price), sale_price=VALUES(sale_price), stock=VALUES(stock)')
                ->execute([
                    $brandId, $catId, trim($data['name']), $slug, $data['sku'] ?? null,
                    $data['short_description'] ?? null, $data['description'] ?? null,
                    (float) ($data['regular_price'] ?? 0),
                    ($data['sale_price'] ?? '') !== '' ? (float) $data['sale_price'] : null,
                    (int) ($data['stock'] ?? 0),
                    $data['image'] ?? 'assets/images/products/placeholder.svg',
                ]);
            $count++;
        }
        fclose($fh);
        $report = "Imported/updated {$count} rows.";
        flash('success', $report);
    }
}

ob_start();
?>
<div class="panel">
  <p>Upload a CSV with headers: <code>name,slug,sku,brand,category_slug,short_description,description,regular_price,sale_price,stock,image</code></p>
  <p><a class="btn btn-ghost" href="<?= e(base_url('database/sample-products.csv')) ?>">Download sample CSV</a></p>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="file" name="csv" accept=".csv,text/csv" required>
    <button class="btn btn-primary" type="submit">Import CSV</button>
  </form>
</div>
<?php
$content = ob_get_clean();
$pageTitle = 'CSV Import';
include __DIR__ . '/../includes/layout.php';
