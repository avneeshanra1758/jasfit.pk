<?php
$storeName = setting('store_name', 'JASFIT');
$pageTitle = $pageTitle ?? setting('seo_default_title', 'JASFIT');
$metaDescription = $metaDescription ?? setting('seo_default_description', '');
$cartCount = 0;
try { $cartCount = CartService::count(); } catch (Throwable $e) { $cartCount = 0; }
$categoryTree = [];
try { $categoryTree = Category::tree(); } catch (Throwable $e) { $categoryTree = []; }
$customer = current_customer();
$logoFile = 'assets/images/jsfit-logo.png';
if (!is_file(__DIR__ . '/../../assets/images/jsfit-logo.png')) {
    $logoFile = is_file(__DIR__ . '/../../assets/images/jsfit-logo.svg')
        ? 'assets/images/jsfit-logo.svg'
        : (string) setting('logo_path', 'assets/images/logo-header.png');
}
$logoUrl = str_starts_with($logoFile, 'http') ? $logoFile : base_url($logoFile);
$logoFs = __DIR__ . '/../../' . ltrim($logoFile, '/');
if (is_file($logoFs)) {
    $logoUrl .= (str_contains($logoUrl, '?') ? '&' : '?') . 'v=' . filemtime($logoFs);
}
$favicon = setting('favicon_path', 'logo.png');
$faviconUrl = str_starts_with((string)$favicon, 'http') ? $favicon : base_url($favicon);
$topCategories = array_values(array_filter($categoryTree, static fn($c) => empty($c['parent_id'])));
$scriptName = basename(parse_url($_SERVER['SCRIPT_NAME'] ?? '', PHP_URL_PATH) ?: '');
$navActive = [
    'home' => in_array($scriptName, ['index.php', ''], true),
    'shop' => $scriptName === 'shop.php' && empty($_GET['deal']),
    'deals' => $scriptName === 'shop.php' && !empty($_GET['deal']),
    'brands' => $scriptName === 'brands.php',
    'contact' => $scriptName === 'contact.php',
    'categories' => $scriptName === 'category.php',
];
$shipFree = money((float) setting('free_shipping_threshold', '4999'));
$marqueeItems = [
    ['icon' => 'fa-truck-fast', 'text' => 'Free shipping above ' . $shipFree],
    ['icon' => 'fa-shield-halved', 'text' => '100% authentic products'],
    ['icon' => 'fa-headset', 'text' => setting('store_phone', '+92 300 1234567')],
    ['icon' => 'fa-bolt', 'text' => 'Same-day dispatch on bestsellers'],
    ['icon' => 'fa-rotate-left', 'text' => 'Easy 7-day returns'],
    ['icon' => 'fa-fire', 'text' => 'Weekly deals live now'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDescription) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <link rel="canonical" href="<?= e($canonical ?? base_url(ltrim($_SERVER['REQUEST_URI'] ?? '', '/'))) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDescription) ?>">
  <meta property="og:type" content="website">
  <link rel="icon" href="<?= e($faviconUrl) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
  <?= $headExtra ?? '' ?>
</head>
<body>
  <div class="top-marquee" aria-label="Store highlights">
    <div class="top-marquee-track">
      <?php for ($loop = 0; $loop < 2; $loop++): ?>
        <div class="top-marquee-group"<?= $loop === 1 ? ' aria-hidden="true"' : '' ?>>
          <?php foreach ($marqueeItems as $item): ?>
            <span class="top-marquee-item">
              <i class="fa-solid <?= e($item['icon']) ?>" aria-hidden="true"></i>
              <?= e($item['text']) ?>
            </span>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <header class="site-header">
    <div class="container header-top">
      <div class="header-left">
        <button class="icon-btn hamburger" type="button" data-mobile-nav aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <a class="logo" href="<?= e(base_url()) ?>" aria-label="<?= e($storeName) ?>">
          <img src="<?= e($logoUrl) ?>" alt="<?= e($storeName) ?>" width="220" height="58" decoding="async">
        </a>
      </div>

      <form class="header-search" action="<?= e(base_url('shop.php')) ?>" method="get" role="search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" name="q" data-search-input placeholder="Search whey, creatine, pre-workout..." autocomplete="off" aria-label="Search products">
        <button type="submit" class="btn btn-primary btn-sm search-submit">Search</button>
        <div class="search-suggest" data-search-results hidden></div>
      </form>

      <div class="header-actions">
        <a class="header-account" href="<?= e(base_url($customer ? 'account.php' : 'login.php')) ?>">
          <i class="fa-regular fa-user" aria-hidden="true"></i>
          <span class="hide-md account-copy">
            <small><?= $customer ? 'Hello' : 'Account' ?></small>
            <strong><?= $customer ? e(explode(' ', (string)($customer['name'] ?? 'Athlete'))[0]) : 'Sign in' ?></strong>
          </span>
        </a>
        <a class="icon-btn" href="<?= e(base_url('wishlist.php')) ?>" aria-label="Wishlist" title="Wishlist"><i class="fa-regular fa-heart"></i></a>
        <a class="icon-btn cart-btn" href="<?= e(base_url('cart.php')) ?>" aria-label="Cart" title="Cart">
          <i class="fa-solid fa-bag-shopping"></i>
          <span class="badge-count" data-cart-count style="<?= $cartCount ? '' : 'display:none' ?>"><?= (int)$cartCount ?></span>
        </a>
      </div>
    </div>

    <nav class="nav-strip" aria-label="Primary">
      <div class="container nav-strip-inner">
        <a href="<?= e(base_url('shop.php')) ?>" class="nav-all<?= $navActive['shop'] ? ' is-active' : '' ?>"><i class="fa-solid fa-border-all" aria-hidden="true"></i><span>All Products</span></a>
        <ul class="nav-menu">
          <li><a class="<?= $navActive['home'] ? 'is-active' : '' ?>" href="<?= e(base_url()) ?>">Home</a></li>
          <li class="nav-item has-mega<?= $navActive['categories'] ? ' is-active' : '' ?>" data-mega>
            <button type="button" aria-expanded="false" aria-controls="mega-categories" data-mega-toggle class="<?= $navActive['categories'] ? 'is-active' : '' ?>">
              Categories <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="mega" id="mega-categories" role="menu" data-mega-panel>
              <div class="mega-inner">
                <div class="mega-top">
                  <div>
                    <p class="mega-kicker">Shop by category</p>
                    <h3>Find your performance essentials</h3>
                  </div>
                  <a class="mega-shopall" href="<?= e(base_url('shop.php')) ?>">
                    Shop All <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                  </a>
                </div>
                <div class="mega-cols">
                  <?php
                  $megaIcons = [
                    'protein' => 'fa-flask',
                    'performance' => 'fa-bolt',
                    'weight-management' => 'fa-fire-flame-curved',
                    'vitamins-health' => 'fa-capsules',
                    'gym-accessories' => 'fa-dumbbell',
                  ];
                  foreach ($categoryTree as $cat):
                    if (!empty($cat['parent_id']) || empty($cat['children'])) continue;
                    $icon = $megaIcons[$cat['slug'] ?? ''] ?? 'fa-layer-group';
                    $thumb = product_image_url($cat['image'] ?? null);
                  ?>
                  <div class="mega-col">
                    <a class="mega-col-head" href="<?= e(base_url('category.php?slug=' . urlencode($cat['slug']))) ?>">
                      <span class="mega-thumb" aria-hidden="true">
                        <img src="<?= e($thumb) ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
                      </span>
                      <span class="mega-col-copy">
                        <strong><?= e($cat['name']) ?></strong>
                        <em><i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i> <?= count($cat['children']) ?> collections</em>
                      </span>
                    </a>
                    <div class="mega-links">
                      <?php foreach (array_slice($cat['children'], 0, 6) as $child): ?>
                        <a href="<?= e(base_url('category.php?slug=' . urlencode($child['slug']))) ?>"><?= e($child['name']) ?></a>
                      <?php endforeach; ?>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php
                $megaCollections = array_values(array_filter(
                  $categoryTree,
                  static fn($c) => empty($c['parent_id']) && empty($c['children'])
                ));
                if ($megaCollections):
                ?>
                <div class="mega-collections">
                  <?php foreach ($megaCollections as $col): ?>
                    <a class="mega-chip" href="<?= e(base_url('category.php?slug=' . urlencode($col['slug']))) ?>">
                      <i class="fa-solid fa-fire" aria-hidden="true"></i>
                      <span><?= e($col['name']) ?></span>
                    </a>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </li>
          <li><a class="<?= $navActive['brands'] ? 'is-active' : '' ?>" href="<?= e(base_url('brands.php')) ?>">Brands</a></li>
          <li><a class="nav-deal<?= $navActive['deals'] ? ' is-active' : '' ?>" href="<?= e(base_url('shop.php?deal=1')) ?>">Deals</a></li>
          <li><a class="<?= $navActive['contact'] ? 'is-active' : '' ?>" href="<?= e(base_url('contact.php')) ?>">Contact</a></li>
        </ul>
        <div class="nav-quick" aria-label="Quick links">
          <?php foreach (array_slice($topCategories, 0, 3) as $cat): ?>
            <a href="<?= e(base_url('category.php?slug=' . urlencode($cat['slug']))) ?>"><?= e($cat['name']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </nav>
  </header>

  <div class="mobile-nav" id="mobile-nav">
    <div class="mobile-nav-panel">
      <div class="mobile-nav-head">
        <img class="brand-logo" src="<?= e($logoUrl) ?>" alt="<?= e($storeName) ?>" height="44" decoding="async">
        <button type="button" data-close-nav class="icon-btn" aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <a href="<?= e(base_url()) ?>">Home</a>
      <a href="<?= e(base_url('shop.php')) ?>">Shop All</a>
      <a href="<?= e(base_url('brands.php')) ?>">Brands</a>
      <a href="<?= e(base_url('shop.php?deal=1')) ?>">Deals</a>
      <a href="<?= e(base_url('contact.php')) ?>">Contact</a>
      <div class="mobile-nav-label">Categories</div>
      <div class="mobile-cats" data-mobile-cats>
        <?php foreach ($categoryTree as $cat):
          if (!empty($cat['parent_id'])) continue;
          $hasKids = !empty($cat['children']);
        ?>
          <?php if ($hasKids): ?>
            <div class="mobile-cat" data-mobile-cat>
              <button type="button" class="mobile-cat-toggle" data-mobile-cat-toggle aria-expanded="false">
                <span><?= e($cat['name']) ?></span>
                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
              </button>
              <div class="mobile-cat-panel" hidden>
                <a href="<?= e(base_url('category.php?slug=' . urlencode($cat['slug']))) ?>">View all <?= e($cat['name']) ?></a>
                <?php foreach ($cat['children'] as $child): ?>
                  <a href="<?= e(base_url('category.php?slug=' . urlencode($child['slug']))) ?>"><?= e($child['name']) ?></a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <a class="mobile-cat-link" href="<?= e(base_url('category.php?slug=' . urlencode($cat['slug']))) ?>"><?= e($cat['name']) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <main>
    <?php if ($msg = flash('success')): ?><div class="container" style="padding-top:1rem"><div class="alert alert-success"><?= e($msg) ?></div></div><?php endif; ?>
    <?php if ($msg = flash('error')): ?><div class="container" style="padding-top:1rem"><div class="alert alert-error"><?= e($msg) ?></div></div><?php endif; ?>
    <?= $content ?>
  </main>

  <footer class="site-footer">
    <div class="footer-trust">
      <div class="container footer-trust-grid">
        <div><i class="fa-solid fa-truck-fast"></i><div><strong>Fast Delivery</strong><span>Nationwide Pakistan shipping</span></div></div>
        <div><i class="fa-solid fa-certificate"></i><div><strong>Authentic Only</strong><span>Verified sports nutrition</span></div></div>
        <div><i class="fa-solid fa-rotate-left"></i><div><strong>Easy Returns</strong><span>7-day return window</span></div></div>
        <div><i class="fa-solid fa-lock"></i><div><strong>Secure Checkout</strong><span>COD · JazzCash · Bank</span></div></div>
      </div>
    </div>

    <div class="container footer-grid">
      <div class="footer-brand">
        <img class="brand-logo" src="<?= e($logoUrl) ?>" alt="<?= e($storeName) ?>" height="52" decoding="async">
        <div class="rich-text footer-about"><?= safe_html(setting('footer_about', 'Premium fitness supplements store.')) ?></div>
        <div class="socials">
          <a href="<?= e(setting('instagram_url', '#')) ?>" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
          <a href="<?= e(setting('facebook_url', '#')) ?>" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="<?= e(setting('youtube_url', '#')) ?>" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
        </div>
      </div>
      <div>
        <h4>Shop</h4>
        <a href="<?= e(base_url('category.php?slug=whey-protein')) ?>">Whey Protein</a>
        <a href="<?= e(base_url('category.php?slug=creatine')) ?>">Creatine</a>
        <a href="<?= e(base_url('category.php?slug=pre-workout')) ?>">Pre-Workout</a>
        <a href="<?= e(base_url('category.php?slug=bcaa')) ?>">BCAA</a>
        <a href="<?= e(base_url('category.php?slug=fat-burner')) ?>">Fat Burner</a>
        <a href="<?= e(base_url('shop.php')) ?>">All Products</a>
      </div>
      <div>
        <h4>Support</h4>
        <a href="<?= e(base_url('contact.php')) ?>">Contact</a>
        <a href="<?= e(base_url('page.php?slug=faq')) ?>">FAQ</a>
        <a href="<?= e(base_url('page.php?slug=shipping-policy')) ?>">Shipping Policy</a>
        <a href="<?= e(base_url('page.php?slug=return-policy')) ?>">Return Policy</a>
        <a href="<?= e(base_url('account.php')) ?>">My Account</a>
      </div>
      <div>
        <h4>Get in Touch</h4>
        <p class="footer-contact"><i class="fa-solid fa-envelope"></i> <?= e(setting('store_email')) ?></p>
        <p class="footer-contact"><i class="fa-solid fa-phone"></i> <?= e(setting('store_phone')) ?></p>
        <p class="footer-contact"><i class="fa-solid fa-location-dot"></i> <?= e(setting('store_address', 'Lahore, Pakistan')) ?></p>
        <div class="footer-payments">
          <span>COD</span><span>JazzCash</span><span>Cards</span><span>Bank</span>
        </div>
      </div>
    </div>
    <div class="container footer-bottom">
      <div>© <?= date('Y') ?> <?= e($storeName) ?>. All rights reserved.</div>
      <div class="footer-legal">
        <a href="<?= e(base_url('page.php?slug=privacy-policy')) ?>">Privacy</a>
        <a href="<?= e(base_url('page.php?slug=terms')) ?>">Terms</a>
      </div>
    </div>
  </footer>

  <div class="mobile-cart-bar">
    <a class="btn btn-primary btn-block" href="<?= e(base_url('cart.php')) ?>">View Cart (<span data-cart-count><?= (int)$cartCount ?></span>)</a>
  </div>
  <div class="toast" id="toast"></div>

  <script>
    window.JSFIT = {
      baseUrl: <?= json_encode(rtrim(base_url(), '/')) ?>,
      isLoggedIn: <?= $customer ? 'true' : 'false' ?>,
      currency: <?= json_encode(store_currency()) ?>
    };
  </script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
  <script src="<?= e(asset_url('js/app.js')) ?>"></script>
  <script src="<?= e(asset_url('js/animations.js')) ?>"></script>
  <?= $footerExtra ?? '' ?>
</body>
</html>
