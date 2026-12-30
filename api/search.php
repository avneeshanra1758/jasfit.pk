<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 2) {
    json_response(['items' => []]);
}
$result = Product::query(['q' => $q], 1, 8);
json_response(['items' => array_map(static fn($p) => [
    'id' => (int) $p['id'],
    'name' => $p['name'],
    'slug' => $p['slug'],
], $result['items'])]);
