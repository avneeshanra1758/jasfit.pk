<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$wishlistIds = current_customer() ? Wishlist::ids((int) current_customer()['id']) : [];

$heroQuickNav = Category::heroNav(8);
$categories = Category::featuredCards(12);
$bestsellers = Product::byFlag('bestseller', 8);
if (!$bestsellers) {
    $bestsellers = Product::query(['sort' => 'popularity'], 1, 8)['items'] ?? [];
}

$homeSections = [];
foreach (Category::homeSections(8) as $cat) {
    $items = Product::byCategorySlug((string) $cat['slug'], 4);
    if (!$items) {
        continue;
    }
    $homeSections[] = [
        'title' => (string) $cat['name'],
        'slug' => (string) $cat['slug'],
        'tagline' => (string) ($cat['tagline'] ?? ''),
        'items' => $items,
    ];
}

$dealRow = null;
try {
    $dealRow = Database::connection()->query(
        'SELECT * FROM deals WHERE is_active = 1 ORDER BY id DESC LIMIT 1'
    )->fetch() ?: null;
} catch (Throwable $e) {
    $dealRow = null;
}

// Homepage deals panel features ONE prime product
$deals = Product::byFlag('deal', 1);
if (!$deals) {
    $priced = Product::query(['on_sale' => 1, 'sort' => 'popularity'], 1, 12)['items'] ?? [];
    $priced = array_values(array_filter($priced, static fn(array $p): bool => (float) ($p['regular_price'] ?? 0) > 0));
    $deals = $priced ? [array_shift($priced)] : [];
}
$dealProduct = $deals[0] ?? null;

$brands = Brand::all();

$reviews = [];
try {
    $reviews = Database::connection()->query(
        "SELECT * FROM reviews WHERE status = 'approved' ORDER BY created_at DESC LIMIT 12"
    )->fetchAll();
} catch (Throwable $e) {
}

view('home/index', [
    'pageTitle' => setting('seo_default_title', 'JSFIT | Premium Fitness Supplements'),
    'metaDescription' => setting('seo_default_description'),
    'heroQuickNav' => $heroQuickNav,
    'categories' => $categories,
    'bestsellers' => $bestsellers,
    'homeSections' => $homeSections,
    'deals' => $deals,
    'dealProduct' => $dealProduct,
    'deal' => $dealRow,
    'brands' => $brands,
    'dealEnds' => $dealRow['ends_at'] ?? null,
    'reviews' => $reviews,
    'wishlistIds' => $wishlistIds,
]);
