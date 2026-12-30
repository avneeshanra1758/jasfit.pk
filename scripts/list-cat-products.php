<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$pdo = Database::connection();
$slugs = ['whey-protein','creatine','pre-workout','bcaa','fat-burner','multivitamins','weight-gainer','shaker-bottles'];
foreach ($slugs as $s) {
    $c = $pdo->prepare('SELECT id, name, slug, image FROM categories WHERE slug=?');
    $c->execute([$s]);
    $cat = $c->fetch(PDO::FETCH_ASSOC);
    if (!$cat) {
        echo "=== {$s} MISSING\n";
        continue;
    }
    $p = $pdo->prepare(
        'SELECT id, name, image FROM products
         WHERE category_id=? AND is_visible=1 AND image IS NOT NULL AND image<>""
         ORDER BY is_bestseller DESC, sold_count DESC, id ASC LIMIT 4'
    );
    $p->execute([(int)$cat['id']]);
    echo "=== {$s} (#{$cat['id']}) cat={$cat['image']}\n";
    foreach ($p->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        echo "  - #{$pr['id']} {$pr['name']} | {$pr['image']}\n";
    }
}
