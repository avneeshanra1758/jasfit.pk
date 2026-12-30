<?php
declare(strict_types=1);

/**
 * Fix wrong/skipped Bravo product image mappings + fill empty categories.
 * Run: c:\xampp\php\php.exe scripts/rematch-bravo.php
 */

require dirname(__DIR__) . '/includes/bootstrap.php';

$root = dirname(__DIR__);
$outDir = $root . '/assets/images/catalog/bravo';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

$pdo = Database::connection();

function http_get(string $url, int $timeout = 45): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/121.0.0.0 Safari/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_ENCODING => '',
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $code >= 400) {
        return '';
    }
    return (string) $body;
}

function download_image(string $url, string $destPath): bool
{
    $bin = http_get($url, 60);
    if ($bin === '' || strlen($bin) < 1200 || str_starts_with(ltrim($bin), '<')) {
        return false;
    }
    return file_put_contents($destPath, $bin) !== false;
}

function fetch_og_image(string $url): array
{
    $html = http_get($url);
    if ($html === '') {
        return ['title' => '', 'image' => '', 'ok' => false];
    }
    $title = '';
    if (preg_match('/<h1[^>]*class="[^"]*product_title[^"]*"[^>]*>(.*?)<\/h1>/is', $html, $m)) {
        $title = trim(html_entity_decode(strip_tags($m[1])));
    } elseif (preg_match('/property="og:title"\s+content="([^"]+)"/i', $html, $m)) {
        $title = trim(html_entity_decode($m[1]));
    }
    $image = '';
    if (preg_match('/property="og:image"\s+content="(https?:\/\/[^"]+)"/i', $html, $og)) {
        $image = html_entity_decode($og[1]);
    }
    return ['title' => $title, 'image' => $image, 'ok' => $image !== ''];
}

echo "Loading product sitemap...\n";
$sitemap = http_get('https://www.bravonutrition.pk/product-sitemap.xml');
$allUrls = [];
if ($sitemap && preg_match_all('#<loc>(https://www\.bravonutrition\.pk/product/[^<]+)</loc>#i', $sitemap, $mm)) {
    $allUrls = $mm[1];
}
echo 'Sitemap products: ' . count($allUrls) . "\n";

// Resolve best URL from candidates (first that returns 200 + og:image)
function resolve_url(array $candidates, array $allUrls): string
{
    foreach ($candidates as $c) {
        if (str_starts_with($c, 'http')) {
            return $c;
        }
        // slug fragment search
        foreach ($allUrls as $u) {
            if (stripos($u, $c) !== false) {
                return $u;
            }
        }
    }
    return '';
}

// Correct high-confidence mappings (verified against live sitemap)
$fixes = [
    'optimum-gold-standard-whey' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-whey-protein-5-lb-pakistan/',
        'optimum-nutrition-whey-protein',
    ],
    'on-micronized-creatine' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-creatine-pakistan/',
        'optimum-nutrition-creatine',
    ],
    'bsn-syntha6' => [
        'https://www.bravonutrition.pk/product/bsn-syntha-6-in-pakistan/',
        'bsn-syntha-6-in-pakistan',
        'bsn-syntha-6',
    ],
    'nutrex-outlift' => [
        'nutrex-research-outlift',
        'nutrex-outlift',
        'https://www.bravonutrition.pk/product/nutrex-research-outlift-burn-pakistan/',
    ],
    'kevin-levrone-levrobcaa' => [
        'levro-bcaa',
        'levrobcaa',
        'kevin-levrone-anabolic-ice-eaa',
        'https://www.bravonutrition.pk/product/kevin-levrone-anabolic-ice-eaa-pakistan/',
    ],
    'universal-animal-mass' => [
        'animal-mass',
        'universal-animal-mass',
        'kevin-levrone-anabolic-mass',
        'https://www.bravonutrition.pk/product/kevin-levrone-anabolic-mass-pakistan/',
    ],
    'fat-burner-essentials-stack' => [
        'lipo-6-black',
        'https://www.bravonutrition.pk/product/nutrex-lipo-6-black-ultra-concentrate-pakistan/',
    ],
    'jsfit-collagen' => [
        'collagen',
        'kevin-levrone-gold-collagen',
    ],
    'jsfit-cla' => [
        'cla',
        'bpi-sports-cla',
    ],
    'jsfit-omega3' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-fish-oil-pakistan/',
        'fish-oil',
    ],
    'bpi-liquid-carnitine' => [
        'liquid-carnitine',
        'l-carnitine',
        'kevin-levrone-gold-l-carnitine',
        'https://www.bravonutrition.pk/product/kevin-levrone-gold-l-carnitine-1000-pakistan/',
    ],
    'dymatize-iso100' => [
        'dymatize-iso100',
        'https://www.bravonutrition.pk/product/dymatize-iso100-hydrolyzed-stevia-6lbs-pakistan/',
    ],
    'muscletech-amino-build' => [
        'amino-build',
        'muscletech-amino',
    ],
    'muscletech-platinum-creatine' => [
        'https://www.bravonutrition.pk/product/muscletech-platinum-creatine-pakistan/',
        'muscletech-platinum-creatine',
    ],
    'muscletech-nitrotech-whey' => [
        'https://www.bravonutrition.pk/product/muscletech-nitro-tech-pakistan/',
    ],
    'bsn-noxplode' => [
        'bsn-no-xplode',
        'noxplode',
        'no-xplode',
    ],
    'nutrex-lipo6-black' => [
        'lipo-6-black',
        'lipo6',
    ],
    'on-optimen' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-optimen-pakistan/',
    ],
    'on-gold-standard-casein' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-gold-standard-casein-pakistan/',
    ],
    'on-serious-mass' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-serious-mass-pakistan/',
    ],
    'on-amino-energy' => [
        'https://www.bravonutrition.pk/product/optimum-nutrition-amino-energy-pakistan/',
    ],
    'bsn-aminox' => [
        'bsn-aminox',
        'aminox',
    ],
    'bpi-best-bcaa' => [
        'https://www.bravonutrition.pk/product/bpi-sports-best-bcaa-pakistan/',
    ],
    'kevin-levrone-gold-iso' => [
        'https://www.bravonutrition.pk/product/kevin-levrone-gold-iso-pakistan/',
    ],
    'muscletech-nitrotech-ripped' => [
        'https://www.bravonutrition.pk/product/muscletech-nitro-tech-ripped-pakistan/',
    ],
    'redcon1-total-war' => [
        'total-war',
        'redcon1-total-war',
    ],
    'jnx-the-ripper' => [
        'the-ripper',
        'jnx-sports-the-ripper',
    ],
    'gat-mens-multi-test' => [
        'mens-multi-test',
        'gat-sport-mens-multi',
    ],
    'core-champs-multivitamin' => [
        'core-champs-multivitamin',
        'core-champs',
    ],
    'musclemeds-carnivor-hydration' => [
        'carnivor-protein-hydration',
        'carnivor',
    ],
    'musclemeds-carnivor-aminos' => [
        'carnivor-beef-aminos',
        'carnivor-aminos',
    ],
    'fastforward-shaker' => [
        'https://www.bravonutrition.pk/product/bravo-shaker-bottle-pakistan/',
    ],
    'jsfit-pro-shaker-700ml' => [
        'https://www.bravonutrition.pk/product/hydra-cup-og-shaker-bottle-pakistan/',
        'bravo-shaker-bottle',
    ],
];

// Dump useful missing candidates for animal/outlift/bcaa/collagen/cla
echo "\n--- candidate dump ---\n";
foreach ($allUrls as $u) {
    if (preg_match('/animal|outlift|levro.*bcaa|bcaa.*levro|collagen|cla-|cla_|\/cla|syntha|whey-protein-5|mass(?!-)/i', $u)) {
        echo $u . "\n";
    }
}
echo "--- end dump ---\n\n";

$updateProduct = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
$products = $pdo->query('SELECT id, name, slug, image FROM products ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$mapped = 0;

foreach ($products as $lp) {
    $slug = $lp['slug'];
    if (!isset($fixes[$slug])) {
        // Keep existing Bravo image if already good
        if (!empty($lp['image']) && str_contains((string) $lp['image'], '/bravo/')) {
            echo "KEEP {$slug}\n";
            continue;
        }
        echo "NOMAP {$slug}\n";
        continue;
    }

    $url = resolve_url($fixes[$slug], $allUrls);
    if ($url === '') {
        echo "MISS {$slug} (no URL)\n";
        continue;
    }

    $detail = fetch_og_image($url);
    if (!$detail['ok']) {
        echo "FAIL {$slug} <= {$url}\n";
        continue;
    }

    $ext = strtolower(pathinfo(parse_url($detail['image'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'jpg');
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $ext = 'jpg';
    }
    $file = sprintf('p%02d-%s.%s', (int) $lp['id'], preg_replace('/[^a-z0-9]+/', '-', strtolower($slug)), $ext);
    $abs = $outDir . '/' . $file;
    $rel = 'assets/images/catalog/bravo/' . $file;

    if (!download_image($detail['image'], $abs)) {
        echo "DLFAIL {$slug}\n";
        continue;
    }

    $updateProduct->execute([$rel, (int) $lp['id']]);
    echo sprintf("OK %-34s <= %s\n", $slug, mb_substr($detail['title'] ?: basename($url), 0, 55));
    $mapped++;
    usleep(100000);
}

echo "\nProducts rematched: {$mapped}\n";

// Category image fill: map every category slug to a product image or Bravo category page product
$catProductMap = [
    'protein' => 'optimum-gold-standard-whey',
    'whey-protein' => 'optimum-gold-standard-whey',
    'whey-protein-isolate' => 'kevin-levrone-gold-iso',
    'hydrolyzed-whey-protein' => 'dymatize-iso100',
    'casein-protein' => 'on-gold-standard-casein',
    'beef-protein' => 'musclemeds-carnivor-aminos',
    'protein-bars' => 'jsfit-cla', // fallback until bar found
    'performance' => 'bsn-noxplode',
    'pre-workout' => 'bsn-noxplode',
    'creatine' => 'on-micronized-creatine',
    'bcaa' => 'bpi-best-bcaa',
    'eaa' => 'muscletech-amino-build',
    'amino-acids' => 'on-amino-energy',
    'l-arginine' => 'on-amino-energy',
    'l-glutamine' => 'on-amino-energy',
    'testosterone-booster' => 'gat-mens-multi-test',
    'weight-management' => 'nutrex-lipo6-black',
    'weight-management-products' => 'nutrex-lipo6-black',
    'weight-gainer' => 'on-serious-mass',
    'fat-burner' => 'nutrex-lipo6-black',
    'cla' => 'jsfit-cla',
    'carnitine' => 'bpi-liquid-carnitine',
    'vitamins-health' => 'on-optimen',
    'multivitamins' => 'on-optimen',
    'fish-oil' => 'jsfit-omega3',
    'omega-3' => 'jsfit-omega3',
    'zma' => 'on-optimen',
    'collagen' => 'jsfit-collagen',
    'gummies' => 'core-champs-multivitamin',
    'gym-accessories' => 'fastforward-shaker',
    'gym-accessories-items' => 'fastforward-shaker',
    'shaker-bottles' => 'fastforward-shaker',
    'deals-of-the-week' => 'bsn-noxplode',
    'best-sellers' => 'optimum-gold-standard-whey',
    'new-arrivals' => 'on-micronized-creatine',
    'clearance-sale' => 'nutrex-lipo6-black',
];

// Try to get better protein-bar / collagen / glutamine / arginine from sitemap
$extraCatDownloads = [
    'protein-bars' => ['protein-bar', 'deluxe-protein-bar'],
    'collagen' => ['collagen'],
    'l-glutamine' => ['glutamine'],
    'l-arginine' => ['arginine', 'l-arginine'],
    'zma' => ['zma'],
    'gummies' => ['gummies', 'gummy'],
    'cla' => ['cla'],
];

$updateCat = $pdo->prepare('UPDATE categories SET image = ? WHERE slug = ?');
$getProductImg = $pdo->prepare('SELECT image FROM products WHERE slug = ? LIMIT 1');
$catCount = 0;

foreach ($extraCatDownloads as $catSlug => $needles) {
    $url = '';
    foreach ($needles as $n) {
        foreach ($allUrls as $u) {
            if (stripos($u, $n) !== false) {
                $url = $u;
                break 2;
            }
        }
    }
    if ($url === '') {
        continue;
    }
    $detail = fetch_og_image($url);
    if (!$detail['ok']) {
        continue;
    }
    $ext = strtolower(pathinfo(parse_url($detail['image'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'jpg');
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $ext = 'jpg';
    }
    $file = 'cat-' . $catSlug . '.' . $ext;
    $abs = $outDir . '/' . $file;
    if (download_image($detail['image'], $abs)) {
        $rel = 'assets/images/catalog/bravo/' . $file;
        $updateCat->execute([$rel, $catSlug]);
        echo "CATDL {$catSlug} <= " . basename($url) . "\n";
        $catCount++;
        unset($catProductMap[$catSlug]); // already set
    }
    usleep(80000);
}

foreach ($catProductMap as $catSlug => $productSlug) {
    $getProductImg->execute([$productSlug]);
    $img = $getProductImg->fetchColumn();
    if (!$img) {
        echo "CATMISS {$catSlug} (no product {$productSlug})\n";
        continue;
    }
    $updateCat->execute([$img, $catSlug]);

    $srcAbs = $root . '/' . ltrim((string) $img, '/');
    if (is_file($srcAbs)) {
        $ext = pathinfo($srcAbs, PATHINFO_EXTENSION);
        @copy($srcAbs, $root . '/assets/images/categories/home-cat-' . $catSlug . '.' . $ext);
        @copy($srcAbs, $root . '/assets/images/categories/home-cat-' . $catSlug . '.webp');
    }
    echo "CAT {$catSlug} <= {$img}\n";
    $catCount++;
}

echo "Categories updated: {$catCount}\n";
echo "DONE\n";
