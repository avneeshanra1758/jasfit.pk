<?php
require __DIR__ . '/../includes/bootstrap.php';
$pdo = Database::connection();
echo "PRODUCTS\n";
foreach ($pdo->query('SELECT id, name, slug, image FROM products ORDER BY id') as $r) {
    echo $r['id'] . '|' . $r['slug'] . '|' . $r['image'] . '|' . $r['name'] . "\n";
}
echo "CATEGORIES\n";
foreach ($pdo->query('SELECT id, name, slug, image FROM categories ORDER BY id') as $r) {
    echo $r['id'] . '|' . $r['slug'] . '|' . ($r['image'] ?? '') . '|' . $r['name'] . "\n";
}
