<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$category = $slug ? Category::findBySlug($slug) : null;
if (!$category) {
    http_response_code(404);
    view('pages/404', ['pageTitle' => 'Category Not Found | JASFIT']);
    exit;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$ids = Category::childrenIds((int) $category['id']);
$result = Product::query([
    'category_ids' => $ids,
    'sort' => (string) ($_GET['sort'] ?? 'popularity'),
], $page, 12);
$wishlistIds = current_customer() ? Wishlist::ids((int) current_customer()['id']) : [];

view('shop/category', [
    'pageTitle' => ($category['meta_title'] ?: $category['name']) . ' | JASFIT',
    'metaDescription' => $category['meta_description'] ?: ($category['description'] ?? ''),
    'category' => $category,
    'result' => $result,
    'wishlistIds' => $wishlistIds,
]);
