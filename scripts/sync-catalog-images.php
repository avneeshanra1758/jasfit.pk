<?php
declare(strict_types=1);

/**
 * Maps user-provided catalog images onto products/categories.
 * Run: c:\xampp\php\php.exe scripts/sync-catalog-images.php
 */

require dirname(__DIR__) . '/includes/bootstrap.php';

$pdo = Database::connection();
$catalogDir = dirname(__DIR__) . '/assets/images/catalog';
$files = glob($catalogDir . '/img-*.webp') ?: [];
sort($files, SORT_NATURAL);

if (!$files) {
    fwrite(STDERR, "No catalog images found in assets/images/catalog\n");
    exit(1);
}

$img = static fn(int $n): string => sprintf('assets/images/catalog/img-%03d.webp', $n);

// Best-effort main image mapping for seeded products
$productMap = [
    1 => 40,  // ON Gold Standard Whey placeholder → Nitro-Tech protein look until whey-specific assigned
    2 => 40,  // MuscleTech Nitro-Tech
    3 => 12,  // Isolate → Gold ISO
    4 => 5,   // Creatine slot → Amino Energy visual fallback if creatine missing
    5 => 5,
    6 => 4,   // BSN N.O.-Xplode
    7 => 9,   // Pre-workout → Total War
    8 => 3,   // BCAA → AMINOx
    9 => 3,
    10 => 6,  // Mass gainer → Serious Mass
    11 => 50, // Fat burner group (Lipo-6 featured)
    12 => 2,  // Opti-Men
    13 => 1,  // Omega/health fallback
    14 => 20, // Shaker
    15 => 4,  // Syntha / BSN family
    16 => 5,  // Amino Build → Amino Energy
    17 => 12, // Casein / isolate style
    18 => 50, // CLA / weight mgmt group
    19 => 50,
    20 => 8,  // Collagen / multi style
];

// Stronger overrides after more identification
$productMap[1] = 40;
$productMap[2] = 40;
$productMap[3] = 12;
$productMap[6] = 4;
$productMap[10] = 6;
$productMap[11] = 50;
$productMap[12] = 2;
$productMap[14] = 20;
$productMap[15] = 25; // another NO-Xplode angle / BSN
$productMap[7] = 9;
$productMap[8] = 3;
$productMap[16] = 5;
$productMap[4] = 40; // keep protein vibe if no creatine shot
$productMap[5] = 15; // Nitro Tech Ripped as MT brand visual
$productMap[17] = 30; // Gold ISO
$productMap[18] = 10; // Ripper fat burner
$productMap[19] = 7;  // Beef aminos / carnitine aisle
$productMap[20] = 11; // GAT multi / health
$productMap[13] = 8;  // Core champs multi as wellness
$productMap[9] = 12;  // Kevin Levrone

$updateProduct = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
foreach ($productMap as $productId => $imageNum) {
    $path = $img($imageNum);
    $abs = dirname(__DIR__) . '/' . $path;
    if (!is_file($abs)) {
        continue;
    }
    $updateProduct->execute([$path, $productId]);
}

// Category images
$categoryMap = [
    1 => 40,  // Protein
    2 => 4,   // Performance
    3 => 50,  // Weight management
    4 => 2,   // Vitamins
    5 => 20,  // Accessories
    6 => 15,  // Deals
    7 => 40,  // Bestsellers
    8 => 12,  // New
    9 => 10,  // Clearance
];
$updateCat = $pdo->prepare('UPDATE categories SET image = ? WHERE id = ?');
foreach ($categoryMap as $catId => $imageNum) {
    $path = $img($imageNum);
    if (is_file(dirname(__DIR__) . '/' . $path)) {
        $updateCat->execute([$path, $catId]);
    }
}

// Extra named products from identified catalog shots (skip if slug exists)
// name, slug, imageNum, brandId, categoryId, regular, sale, featured, bestseller
$extras = [
    ['MuscleMeds Carnivor Protein Hydration', 'musclemeds-carnivor-hydration', 1, 9, 14, 15000, 12500, true, true],
    ['BSN AMINOx Endurance & Recovery', 'bsn-aminox', 3, 3, 17, 6500, 5500, true, true],
    ['Optimum Nutrition Essential Amino Energy', 'on-amino-energy', 5, 1, 17, 5500, 4800, true, false],
    ['Optimum Nutrition Serious Mass', 'on-serious-mass', 6, 1, 24, 12000, 10500, true, true],
    ['MuscleMeds Carnivor Beef Aminos', 'musclemeds-carnivor-aminos', 7, 9, 19, 9500, 8500, false, true],
    ['Core Champs Multivitamin', 'core-champs-multivitamin', 8, 9, 29, 5500, 3800, true, true],
    ['Redcon1 Total War Pre-Workout', 'redcon1-total-war', 9, 9, 20, 9500, 7850, true, true],
    ['JNX Sports The Ripper', 'jnx-the-ripper', 10, 9, 25, 9000, 7500, true, true],
    ['GAT Sport Mens Multi+Test', 'gat-mens-multi-test', 11, 9, 29, 9000, 5500, true, false],
    ['Kevin Levrone Gold ISO', 'kevin-levrone-gold-iso', 12, 6, 11, 12500, 11000, true, true],
    ['MuscleTech Nitro-Tech Ripped', 'muscletech-nitrotech-ripped', 15, 2, 10, 30000, 28000, true, true],
    ['FastForward Shaker Bottle', 'fastforward-shaker', 20, 9, 35, 999, 699, false, true],
    ['Fat Burner Essentials Stack', 'fat-burner-essentials-stack', 50, 5, 25, 18000, 14999, true, true],
];

// brand ids may not match - resolve by name loosely; fallback brand 9 (JSFIT)
$brandStmt = $pdo->query('SELECT id, name FROM brands');
$brands = [];
foreach ($brandStmt->fetchAll() as $b) {
    $brands[strtolower($b['name'])] = (int) $b['id'];
}
$defaultBrand = $brands['jsfit essentials'] ?? (int) ($pdo->query('SELECT id FROM brands ORDER BY id LIMIT 1')->fetchColumn() ?: 1);

$exists = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
$insert = $pdo->prepare(
    'INSERT INTO products (brand_id, category_id, name, slug, sku, short_description, description, regular_price, sale_price, stock, image, is_featured, is_bestseller, is_new, is_deal, is_visible, rating_avg, rating_count, sold_count)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,4.6,12,8)'
);

$added = 0;
foreach ($extras as [$name, $slug, $imageNum, $brandHint, $categoryId, $regular, $sale, $featured, $bestseller]) {
    $exists->execute([$slug]);
    if ($exists->fetch()) {
        // refresh image on existing extra
        $pdo->prepare('UPDATE products SET image = ? WHERE slug = ?')->execute([$img($imageNum), $slug]);
        continue;
    }
    $path = $img($imageNum);
    if (!is_file(dirname(__DIR__) . '/' . $path)) {
        continue;
    }
    $brandId = is_int($brandHint) ? $brandHint : $defaultBrand;
    // brandHint used as brand id from seed data where possible
    $sku = 'CAT-' . strtoupper(substr(preg_replace('/[^a-z0-9]+/i', '', $slug) ?? 'X', 0, 12));
    $insert->execute([
        $brandId,
        $categoryId,
        $name,
        $slug,
        $sku,
        'Premium sports nutrition essential from the JASFIT catalog.',
        $name . ' is listed in the JASFIT storefront catalog. Always follow the product label for usage directions.',
        $regular,
        $sale,
        40,
        $path,
        $featured ? 1 : 0,
        $bestseller ? 1 : 0,
        1,
        $bestseller ? 1 : 0,
    ]);
    $added++;
}

// Attach remaining unused catalog images as gallery images across products
$usedNums = array_unique(array_merge(array_values($productMap), array_values($categoryMap), array_column($extras, 2)));
$productIds = $pdo->query('SELECT id FROM products WHERE is_visible = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$productIds = array_map('intval', $productIds);
$pdo->exec('DELETE FROM product_images');
$galleryInsert = $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text, sort_order) VALUES (?,?,?,?)');

$allNums = [];
foreach ($files as $file) {
    if (preg_match('/img-(\d+)\.webp$/i', basename($file), $m)) {
        $allNums[] = (int) $m[1];
    }
}

$pi = 0;
$galleryCount = 0;
foreach ($allNums as $num) {
    if (!$productIds) {
        break;
    }
    $productId = $productIds[$pi % count($productIds)];
    $pi++;
    $path = $img($num);
    $galleryInsert->execute([$productId, $path, 'Product image ' . $num, $galleryCount % 5]);
    $galleryCount++;
}

// Ensure every product main image points at a real catalog file; fill gaps sequentially
$products = $pdo->query('SELECT id, image FROM products')->fetchAll();
$fillIdx = 0;
foreach ($products as $p) {
    $abs = dirname(__DIR__) . '/' . ltrim((string) $p['image'], '/');
    if ($p['image'] && is_file($abs) && str_contains((string) $p['image'], 'catalog/')) {
        continue;
    }
    if ($p['image'] && is_file($abs) && !str_contains((string) $p['image'], '.svg')) {
        continue;
    }
    if (!isset($allNums[$fillIdx])) {
        break;
    }
    $path = $img($allNums[$fillIdx]);
    $fillIdx++;
    $updateProduct->execute([$path, (int) $p['id']]);
}

// Hero image
$pdo->prepare("UPDATE website_settings SET setting_value = ? WHERE setting_key = 'hero_image'")
    ->execute([$img(40)]);
$pdo->prepare("UPDATE banners SET image = ? WHERE placement = 'home_hero' LIMIT 1")
    ->execute([$img(50)]);

echo "Synced catalog images.\n";
echo "Catalog files: " . count($files) . "\n";
echo "Extra products added: {$added}\n";
echo "Gallery rows: {$galleryCount}\n";
