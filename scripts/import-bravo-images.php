<?php
declare(strict_types=1);

/**
 * Download matching product/category images from bravonutrition.pk
 * Run: c:\xampp\php\php.exe -d memory_limit=1G scripts/import-bravo-images.php
 */

require dirname(__DIR__) . '/includes/bootstrap.php';

$root = dirname(__DIR__);
$outDir = $root . '/assets/images/catalog/bravo';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

$pdo = Database::connection();

function http_get(string $url, int $timeout = 40): string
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

function normalize_name(string $name): string
{
    $name = strtolower($name);
    $name = str_replace(['|', '/', '-'], ' ', $name);
    $name = preg_replace('/[^a-z0-9]+/', ' ', $name) ?? $name;
    $name = trim(preg_replace('/\s+/', ' ', $name) ?? $name);
    $noise = [
        'by', 'the', 'and', 'with', 'powder', 'pakistan', 'supplement', 'supplements',
        'sports', 'research', 'nutrition', 'original', 'ml', 'servings', 'dna', '100',
    ];
    $parts = array_values(array_filter(
        explode(' ', $name),
        static fn($w) => $w !== '' && !in_array($w, $noise, true) && strlen($w) > 1
    ));
    return implode(' ', $parts);
}

function name_score(string $a, string $b): float
{
    $a = normalize_name($a);
    $b = normalize_name($b);
    if ($a === '' || $b === '') {
        return 0.0;
    }
    if ($a === $b || str_contains($a, $b) || str_contains($b, $a)) {
        return 95.0;
    }
    similar_text($a, $b, $pct);
    $ta = array_unique(explode(' ', $a));
    $tb = array_unique(explode(' ', $b));
    $inter = count(array_intersect($ta, $tb));
    $union = max(1, count(array_unique(array_merge($ta, $tb))));
    $jaccard = ($inter / $union) * 100;
    // bonus if brand+core token overlap
    $bonus = $inter >= 2 ? 12 : 0;
    return max($pct, $jaccard) + $bonus;
}

function extract_listing_products(string $html): array
{
    $items = [];
    // product card blocks
    if (!preg_match_all('/<li[^>]*class="[^"]*product[^"]*"[^>]*>([\s\S]*?)<\/li>/i', $html, $blocks)) {
        // fallback broader
        preg_match_all('/class="[^"]*product[^"]*"[\s\S]{0,1200}?href="(https?:\/\/www\.bravonutrition\.pk\/product\/[^"]+)"/i', $html, $hrefs);
        foreach ($hrefs[1] ?? [] as $url) {
            $url = html_entity_decode($url);
            $slug = basename(rtrim(parse_url($url, PHP_URL_PATH) ?: '', '/'));
            $items[$url] = [
                'url' => $url,
                'slug' => $slug,
                'title' => ucwords(str_replace('-', ' ', $slug)),
                'image' => '',
            ];
        }
        return array_values($items);
    }

    foreach ($blocks[1] as $block) {
        if (!preg_match('/href="(https?:\/\/www\.bravonutrition\.pk\/product\/[^"]+)"/i', $block, $um)) {
            continue;
        }
        $url = html_entity_decode($um[1]);
        $slug = basename(rtrim(parse_url($url, PHP_URL_PATH) ?: '', '/'));
        $title = ucwords(str_replace('-', ' ', $slug));
        if (preg_match('/woocommerce-loop-product__title[^>]*>(.*?)<\//is', $block, $tm)) {
            $title = trim(html_entity_decode(strip_tags($tm[1])));
        } elseif (preg_match('/<h2[^>]*>(.*?)<\/h2>/is', $block, $tm)) {
            $title = trim(html_entity_decode(strip_tags($tm[1])));
        } elseif (preg_match('/<h3[^>]*>(.*?)<\/h3>/is', $block, $tm)) {
            $title = trim(html_entity_decode(strip_tags($tm[1])));
        }
        $image = '';
        if (preg_match('/(?:data-src|data-lazy-src|src)="(https?:\/\/www\.bravonutrition\.pk\/wp-content\/uploads\/[^"]+\.(?:jpg|jpeg|png|webp))"/i', $block, $im)) {
            $image = html_entity_decode($im[1]);
        }
        $items[$url] = compact('url', 'slug', 'title', 'image');
    }
    return array_values($items);
}

function fetch_product_detail(string $url): array
{
    $html = http_get($url);
    if ($html === '') {
        return [];
    }
    $title = '';
    if (preg_match('/<h1[^>]*class="[^"]*product_title[^"]*"[^>]*>(.*?)<\/h1>/is', $html, $m)) {
        $title = trim(html_entity_decode(strip_tags($m[1])));
    }
    $image = '';
    if (preg_match('/property="og:image"\s+content="(https?:\/\/[^"]+)"/i', $html, $og)) {
        $image = html_entity_decode($og[1]);
    } elseif (preg_match('/(?:data-large_image|data-src)="(https?:\/\/www\.bravonutrition\.pk\/wp-content\/uploads\/[^"]+\.(?:jpg|jpeg|png|webp))"/i', $html, $im)) {
        $image = html_entity_decode($im[1]);
    }
    $slug = basename(rtrim(parse_url($url, PHP_URL_PATH) ?: '', '/'));
    return [
        'url' => $url,
        'slug' => $slug,
        'title' => $title ?: ucwords(str_replace('-', ' ', $slug)),
        'image' => $image,
    ];
}

// Manual high-confidence URL map for local products (Bravo slugs)
$manualMap = [
    'optimum-gold-standard-whey' => 'https://www.bravonutrition.pk/product/optimum-nutrition-whey-protein-5-lb-pakistan/',
    'muscletech-nitrotech-whey' => 'https://www.bravonutrition.pk/product/muscletech-nitro-tech-pakistan/',
    'muscletech-nitrotech-ripped' => 'https://www.bravonutrition.pk/product/muscletech-nitro-tech-ripped-pakistan/',
    'bsn-noxplode' => 'https://www.bravonutrition.pk/product/bsn-no-xplode-pakistan/',
    'bsn-aminox' => 'https://www.bravonutrition.pk/product/bsn-aminox-pakistan/',
    'bsn-syntha6' => 'https://www.bravonutrition.pk/product/bsn-syntha-6-in-pakistan/',
    'redcon1-total-war' => 'https://www.bravonutrition.pk/product/redcon1-total-war-pakistan/',
    'jnx-the-ripper' => 'https://www.bravonutrition.pk/product/jnx-sports-the-ripper-pakistan/',
    'kevin-levrone-gold-iso' => 'https://www.bravonutrition.pk/product/kevin-levrone-gold-iso-pakistan/',
    'on-serious-mass' => 'https://www.bravonutrition.pk/product/optimum-nutrition-serious-mass-pakistan/',
    'on-amino-energy' => 'https://www.bravonutrition.pk/product/optimum-nutrition-amino-energy-pakistan/',
    'on-optimen' => 'https://www.bravonutrition.pk/product/optimum-nutrition-optimen-pakistan/',
    'on-gold-standard-casein' => 'https://www.bravonutrition.pk/product/optimum-nutrition-gold-standard-casein-pakistan/',
    'nutrex-lipo6-black' => 'https://www.bravonutrition.pk/product/nutrex-lipo-6-black-ultra-concentrate-pakistan/',
    'core-champs-multivitamin' => 'https://www.bravonutrition.pk/product/core-champs-multivitamin-pakistan/',
    'musclemeds-carnivor-hydration' => 'https://www.bravonutrition.pk/product/musclemeds-carnivor-protein-hydration-pakistan/',
    'musclemeds-carnivor-aminos' => 'https://www.bravonutrition.pk/product/musclemeds-carnivor-beef-aminos-pakistan/',
    'gat-mens-multi-test' => 'https://www.bravonutrition.pk/product/gat-sport-mens-multi-test-pakistan/',
    'fastforward-shaker' => 'https://www.bravonutrition.pk/product/bravo-shaker-bottle-pakistan/',
    'jsfit-pro-shaker-700ml' => 'https://www.bravonutrition.pk/product/hydra-cup-og-shaker-bottle-pakistan/',
    'bpi-best-bcaa' => 'https://www.bravonutrition.pk/product/bpi-sports-best-bcaa-pakistan/',
    'nutrex-outlift' => 'https://www.bravonutrition.pk/product/nutrex-research-outlift-burn-pakistan/',
    'on-micronized-creatine' => 'https://www.bravonutrition.pk/product/optimum-nutrition-creatine-pakistan/',
    'muscletech-platinum-creatine' => 'https://www.bravonutrition.pk/product/muscletech-platinum-creatine-pakistan/',
    'universal-animal-mass' => 'https://www.bravonutrition.pk/product/kevin-levrone-anabolic-mass-pakistan/',
    'jsfit-omega3' => 'https://www.bravonutrition.pk/product/optimum-nutrition-fish-oil-pakistan/',
    'bpi-liquid-carnitine' => 'https://www.bravonutrition.pk/product/kevin-levrone-gold-l-carnitine-1000-pakistan/',
    'jsfit-cla' => 'https://www.bravonutrition.pk/product/bpi-sports-cla-carnitine-pakistan/',
    'kevin-levrone-levrobcaa' => 'https://www.bravonutrition.pk/product/kevin-levrone-anabolic-ice-eaa-pakistan/',
    'muscletech-amino-build' => 'https://www.bravonutrition.pk/product/muscletech-amino-build-pakistan/',
    'dymatize-iso100' => 'https://www.bravonutrition.pk/product/dymatize-iso100-hydrolyzed-stevia-6lbs-pakistan/',
    'fat-burner-essentials-stack' => 'https://www.bravonutrition.pk/product/nutrex-lipo-6-black-ultra-concentrate-pakistan/',
];

echo "Loading sitemap URLs...\n";
$sitemap = http_get('https://www.bravonutrition.pk/product-sitemap.xml');
$allUrls = [];
if ($sitemap && preg_match_all('#<loc>(https://www\.bravonutrition\.pk/product/[^<]+)</loc>#i', $sitemap, $mm)) {
    $allUrls = $mm[1];
}
echo 'Sitemap count: ' . count($allUrls) . "\n";

// Build remote catalog from shop pages (paginated)
$remote = [];
for ($page = 1; $page <= 12; $page++) {
    $url = $page === 1
        ? 'https://www.bravonutrition.pk/shop/'
        : 'https://www.bravonutrition.pk/shop/page/' . $page . '/';
    echo "Shop page $page\n";
    $html = http_get($url);
    if ($html === '') {
        echo "  fail\n";
        break;
    }
    $cards = extract_listing_products($html);
    echo '  products=' . count($cards) . "\n";
    if (!$cards) {
        break;
    }
    foreach ($cards as $c) {
        $remote[$c['url']] = $c;
    }
    usleep(150000);
}
echo 'Listing products with data: ' . count($remote) . "\n";

$localProducts = $pdo->query('SELECT id, name, slug, image FROM products ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$updateProduct = $pdo->prepare('UPDATE products SET image = ? WHERE id = ?');
$mapped = 0;

foreach ($localProducts as $lp) {
    $chosen = null;
    $score = 0.0;

    // 1) manual URL
    if (!empty($manualMap[$lp['slug']])) {
        $detail = fetch_product_detail($manualMap[$lp['slug']]);
        if ($detail && $detail['image']) {
            $chosen = $detail;
            $score = 99;
        }
    }

    // 2) fuzzy match against listing
    if (!$chosen) {
        foreach ($remote as $rp) {
            $s = max(
                name_score($lp['name'], $rp['title']),
                name_score($lp['slug'], $rp['slug']),
                name_score($lp['name'], $rp['slug'])
            );
            if ($s > $score) {
                $score = $s;
                $chosen = $rp;
            }
        }
        if ($chosen && $score >= 48 && empty($chosen['image'])) {
            $detail = fetch_product_detail($chosen['url']);
            if ($detail) {
                $chosen = $detail;
            }
        }
    }

    // 3) sitemap slug contains search
    if ((!$chosen || $score < 48) && $allUrls) {
        $needle = normalize_name($lp['name']);
        $tokens = array_values(array_filter(explode(' ', $needle), static fn($t) => strlen($t) > 3));
        $bestUrl = null;
        $bestHit = 0;
        foreach ($allUrls as $u) {
            $slug = normalize_name(basename(rtrim(parse_url($u, PHP_URL_PATH) ?: '', '/')));
            $hits = 0;
            foreach ($tokens as $t) {
                if (str_contains($slug, $t)) {
                    $hits++;
                }
            }
            if ($hits > $bestHit) {
                $bestHit = $hits;
                $bestUrl = $u;
            }
        }
        if ($bestUrl && $bestHit >= 2) {
            $detail = fetch_product_detail($bestUrl);
            if ($detail && $detail['image']) {
                $chosen = $detail;
                $score = 50 + ($bestHit * 8);
            }
        }
    }

    if (!$chosen || empty($chosen['image']) || $score < 45) {
        echo "SKIP {$lp['slug']} score={$score}\n";
        continue;
    }

    $ext = strtolower(pathinfo(parse_url($chosen['image'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'jpg');
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $ext = 'jpg';
    }
    $file = sprintf('p%02d-%s.%s', (int) $lp['id'], preg_replace('/[^a-z0-9]+/', '-', strtolower($lp['slug'])), $ext);
    $abs = $outDir . '/' . $file;
    $rel = 'assets/images/catalog/bravo/' . $file;

    echo sprintf("OK %-32s <= %-42s (%.0f)\n", $lp['slug'], mb_substr($chosen['title'], 0, 42), $score);
    if (!download_image($chosen['image'], $abs)) {
        echo "  download fail\n";
        continue;
    }
    $updateProduct->execute([$rel, (int) $lp['id']]);
    $mapped++;
    usleep(80000);
}

echo "Products updated: $mapped / " . count($localProducts) . "\n";

// Categories: use first strong product image in that category, else scrape category page
$catTargets = [
    'whey-protein' => ['https://www.bravonutrition.pk/product-category/whey-protein/', 'optimum-gold-standard-whey', 'muscletech-nitrotech-whey'],
    'pre-workout' => ['https://www.bravonutrition.pk/product-category/pre-workout/', 'bsn-noxplode', 'redcon1-total-war'],
    'creatine' => ['https://www.bravonutrition.pk/product-category/creatine/', 'on-micronized-creatine', 'muscletech-platinum-creatine'],
    'bcaa' => ['https://www.bravonutrition.pk/product-category/bcaa/', 'bpi-best-bcaa', 'bsn-aminox'],
    'fat-burner' => ['https://www.bravonutrition.pk/product-category/fat-burner/', 'nutrex-lipo6-black', 'jnx-the-ripper'],
    'multivitamins' => ['https://www.bravonutrition.pk/product-category/multivitamins/', 'on-optimen', 'core-champs-multivitamin'],
    'weight-gainer' => ['https://www.bravonutrition.pk/product-category/weight-gainer/', 'on-serious-mass', 'universal-animal-mass'],
    'shaker-bottles' => ['https://www.bravonutrition.pk/product-category/shaker-bottle/', 'fastforward-shaker', 'jsfit-pro-shaker-700ml'],
];

$updateCat = $pdo->prepare('UPDATE categories SET image = ? WHERE slug = ?');
$getProductImg = $pdo->prepare('SELECT image FROM products WHERE slug = ? LIMIT 1');
$catCount = 0;

foreach ($catTargets as $slug => [$page, $p1, $p2]) {
    $imgPath = null;
    foreach ([$p1, $p2] as $ps) {
        $getProductImg->execute([$ps]);
        $imgPath = $getProductImg->fetchColumn() ?: null;
        if ($imgPath) {
            break;
        }
    }
    if (!$imgPath) {
        $html = http_get($page);
        $cards = $html ? extract_listing_products($html) : [];
        if ($cards) {
            foreach ($cards as $c) {
                if (empty($c['image'])) {
                    $c = fetch_product_detail($c['url']);
                }
                if (!empty($c['image'])) {
                    $ext = strtolower(pathinfo(parse_url($c['image'], PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'jpg');
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $ext = 'jpg';
                    }
                    $file = 'cat-' . $slug . '.' . $ext;
                    $abs = $outDir . '/' . $file;
                    if (download_image($c['image'], $abs)) {
                        $imgPath = 'assets/images/catalog/bravo/' . $file;
                    }
                    break;
                }
            }
        }
    }
    if ($imgPath) {
        $updateCat->execute([$imgPath, $slug]);
        // refresh homepage category art copies
        $srcAbs = $root . '/' . ltrim($imgPath, '/');
        $homeDest = $root . '/assets/images/categories/home-cat-' . $slug . '.webp';
        if (is_file($srcAbs)) {
            // keep original format as fallback jpg/png copy too
            $copyDest = $root . '/assets/images/categories/home-cat-' . $slug . '.' . pathinfo($srcAbs, PATHINFO_EXTENSION);
            @copy($srcAbs, $copyDest);
            // also overwrite webp path with same binary if conversion unavailable
            if (!function_exists('imagewebp')) {
                @copy($srcAbs, $homeDest);
            }
        }
        echo "CAT $slug <= $imgPath\n";
        $catCount++;
    } else {
        echo "CAT skip $slug\n";
    }
}

$parentMap = [
    'protein' => 'whey-protein',
    'performance' => 'pre-workout',
    'weight-management' => 'fat-burner',
    'vitamins-health' => 'multivitamins',
    'gym-accessories' => 'shaker-bottles',
    'best-sellers' => 'whey-protein',
    'deals-of-the-week' => 'pre-workout',
    'new-arrivals' => 'creatine',
    'clearance-sale' => 'fat-burner',
];
foreach ($parentMap as $parent => $child) {
    $get = $pdo->prepare('SELECT image FROM categories WHERE slug = ?');
    $get->execute([$child]);
    $img = $get->fetchColumn();
    if ($img) {
        $updateCat->execute([$img, $parent]);
    }
}

echo "Categories updated: $catCount\n";
echo "DONE\n";
