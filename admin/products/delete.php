<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    flash('error', 'Invalid delete request.');
    redirect('admin/products/index.php');
}

require_csrf();
$id = (int) ($_POST['id'] ?? 0);
$ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
if ($id > 0) {
    $ids[] = $id;
}
$ids = array_values(array_unique($ids));

if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    Database::connection()->prepare("DELETE FROM products WHERE id IN ($in)")->execute($ids);
    flash('success', count($ids) . ' product(s) deleted.');
}

redirect('admin/products/index.php');
