<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$product = $slug ? Product::findBySlug($slug) : null;
if (!$product) {
    http_response_code(404);
    view('pages/404', ['pageTitle' => 'Product Not Found | JASFIT'], 'layouts/main');
    exit;
}

$variants = Product::variants((int) $product['id']);
$images = Product::images((int) $product['id']);
if (!$images) {
    $images = [['image_path' => $product['image'], 'alt_text' => $product['name']]];
}
$related = Product::related((int) $product['category_id'], (int) $product['id'], 4);
$wishlistIds = current_customer() ? Wishlist::ids((int) current_customer()['id']) : [];

$reviews = Database::connection()->prepare(
    "SELECT * FROM reviews WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC"
);
$reviews->execute([(int) $product['id']]);
$reviews = $reviews->fetchAll();

$defaultVariant = $variants[0] ?? null;
$priceSource = $defaultVariant ?: $product;

view('product/show', [
    'pageTitle' => ($product['meta_title'] ?: $product['name']) . ' | JASFIT',
    'metaDescription' => $product['meta_description'] ?: ($product['short_description'] ?? ''),
    'product' => $product,
    'variants' => $variants,
    'images' => $images,
    'related' => $related,
    'reviews' => $reviews,
    'wishlistIds' => $wishlistIds,
    'defaultVariant' => $defaultVariant,
    'priceSource' => $priceSource,
    'headExtra' => '<script type="application/ld+json">' . json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product['name'],
        'image' => product_image_url($product['image']),
        'description' => $product['short_description'] ?? '',
        'sku' => $product['sku'] ?? '',
        'brand' => ['@type' => 'Brand', 'name' => $product['brand_name'] ?? 'JASFIT'],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => store_currency(),
            'price' => active_price($priceSource),
            'availability' => ((int)$product['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'),
        ],
    ], JSON_UNESCAPED_SLASHES) . '</script>',
]);
