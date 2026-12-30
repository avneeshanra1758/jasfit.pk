<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$page = max(1, (int) ($_GET['page'] ?? 1));
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'sort' => (string) ($_GET['sort'] ?? 'popularity'),
    'min_price' => $_GET['min_price'] ?? '',
    'max_price' => $_GET['max_price'] ?? '',
    'in_stock' => !empty($_GET['in_stock']),
    'on_sale' => !empty($_GET['on_sale']),
    'deal' => !empty($_GET['deal']),
];
if (!empty($_GET['brand'])) {
    $filters['brand_id'] = (int) $_GET['brand'];
}
if (!empty($_GET['brands']) && is_array($_GET['brands'])) {
    $filters['brand_ids'] = $_GET['brands'];
}
if (!empty($_GET['category'])) {
    $filters['category_id'] = (int) $_GET['category'];
}
if (!empty($filters['deal'])) {
    $filters['deal'] = 1;
}

$result = Product::query($filters, $page, (int) app_config('items_per_page', 12));
$categories = Category::tree();
$brands = Brand::all();
$wishlistIds = current_customer() ? Wishlist::ids((int) current_customer()['id']) : [];

view('shop/index', [
    'pageTitle' => 'Shop Supplements | JASFIT',
    'metaDescription' => 'Browse protein, creatine, pre-workout and more at JSFIT.',
    'result' => $result,
    'filters' => $filters,
    'categories' => $categories,
    'brands' => $brands,
    'wishlistIds' => $wishlistIds,
]);
