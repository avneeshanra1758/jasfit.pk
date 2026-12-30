<?php
$heroBanner = 'assets/images/banners/hero-pro.jpg';
if (!is_file(__DIR__ . '/../../' . $heroBanner)) {
    $heroBanner = is_file(__DIR__ . '/../../assets/images/banners/hero-athlete.jpg')
        ? 'assets/images/banners/hero-athlete.jpg'
        : setting('hero_image', 'assets/images/banners/hero-banner.webp');
}
$heroUrl = product_image_url($heroBanner);
$heroVersion = @filemtime(__DIR__ . '/../../' . ltrim($heroBanner, '/')) ?: time();
$heroUrl .= (str_contains($heroUrl, '?') ? '&' : '?') . 'v=' . $heroVersion;

$heroVideo = 'assets/videos/hero.mp4';
$heroVideoUrl = null;
$heroVideoFs = __DIR__ . '/../../' . $heroVideo;
if (is_file($heroVideoFs)) {
    $heroVideoUrl = base_url($heroVideo) . '?v=' . filemtime($heroVideoFs);
}

$heroQuickNav = $heroQuickNav ?? [];
$heroFloatMap = [
    'whey-protein' => 'assets/images/categories/float-whey.png',
    'creatine' => 'assets/images/categories/float-creatine.png',
    'pre-workout' => 'assets/images/categories/float-preworkout.png',
    'multivitamins' => 'assets/images/categories/float-vitamins.png',
    'vitamins-health' => 'assets/images/categories/float-vitamins.png',
    'shaker-bottles' => 'assets/images/categories/float-shaker.png',
    'bcaa' => 'assets/images/categories/float-creatine.png',
];
?>
<section class="hero hero-pro<?= $heroVideoUrl ? ' hero-has-video' : '' ?>" aria-label="JASFIT hero banner">
  <div class="hero-media" aria-hidden="true">
    <?php if ($heroVideoUrl): ?>
      <video
        class="hero-banner-video"
        autoplay
        muted
        loop
        playsinline
        preload="metadata"
        poster="<?= e($heroUrl) ?>"
        data-hero-video
      >
        <source src="<?= e($heroVideoUrl) ?>" type="video/mp4">
      </video>
    <?php endif; ?>
    <img
      class="hero-banner-img<?= $heroVideoUrl ? ' hero-banner-fallback' : '' ?>"
      src="<?= e($heroUrl) ?>"
      alt=""
      width="1920"
      height="900"
      fetchpriority="high"
      decoding="async"
    >
    <div class="hero-shade"></div>
    <div class="hero-streak hero-streak-l"></div>
  </div>

  <div class="container hero-content">
    <div class="hero-main">
      <div class="hero-copy-block">
        <p class="hero-kicker">Stronger &bull; Healthier &bull; Happier</p>
        <h1>
          <span class="hero-line">Fuel Your</span>
          <span class="hero-line hero-accent">Fitness Journey</span>
        </h1>
        <p class="hero-copy">JASFIT brings premium sports nutrition for muscle, performance, and recovery — authentic products, delivered fast across Pakistan.</p>
        <div class="hero-actions">
          <a class="btn btn-primary hero-btn-shop" href="<?= e(base_url('shop.php')) ?>">
            Shop Now <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
          </a>
          <a class="btn hero-btn-video" href="<?= e(base_url('shop.php?sort=popularity')) ?>">
            <span class="play-ico" aria-hidden="true"><i class="fa-solid fa-fire"></i></span>
            Best Sellers
          </a>
        </div>
      </div>

      <ul class="hero-features" aria-label="Why JASFIT">
        <li>
          <span class="feat-ico" aria-hidden="true"><i class="fa-solid fa-gem"></i></span>
          <span>100% Authentic Products</span>
        </li>
        <li>
          <span class="feat-ico" aria-hidden="true"><i class="fa-solid fa-bolt"></i></span>
          <span>Fast &amp; Secure Delivery</span>
        </li>
        <li>
          <span class="feat-ico" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
          <span>Trusted by Fitness Enthusiasts</span>
        </li>
      </ul>
    </div>
  </div>

  <div class="hero-quicknav-wrap">
    <div class="container">
      <nav class="hero-quicknav" aria-label="Popular categories">
        <?php foreach ($heroQuickNav as $chip):
          $slug = (string) ($chip['slug'] ?? '');
          $chipPath = $heroFloatMap[$slug] ?? (string) ($chip['image'] ?? '');
          if ($chipPath === '' || (!str_starts_with($chipPath, 'http') && !is_file(__DIR__ . '/../../' . ltrim($chipPath, '/')))) {
              $chipPath = (string) ($chip['image'] ?? 'assets/images/products/placeholder.svg');
          }
          $chipImg = product_image_url($chipPath);
          $chipFs = __DIR__ . '/../../' . ltrim($chipPath, '/');
          if (is_file($chipFs)) {
              $chipImg .= (str_contains($chipImg, '?') ? '&' : '?') . 'v=' . filemtime($chipFs);
          }
        ?>
          <a class="hero-chip" href="<?= e(base_url('category.php?slug=' . urlencode($slug))) ?>">
            <span class="hero-chip-product">
              <img src="<?= e($chipImg) ?>" alt="" width="180" height="180" loading="lazy" decoding="async">
            </span>
            <span class="hero-chip-panel">
              <span class="hero-chip-label"><?= e($chip['name']) ?></span>
              <span class="hero-chip-arrow" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
            </span>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
</section>

<section class="shop-category-pro" aria-labelledby="scp-heading">
  <div class="scp-banner reveal">
    <div class="container scp-banner-copy">
      <span class="scp-icon" aria-hidden="true"><i class="fa-solid fa-dumbbell"></i></span>
      <h2 id="scp-heading">Shop By <span>Category</span></h2>
      <p>Explore premium essentials across protein, performance, and recovery.</p>
      <a class="scp-viewall" href="<?= e(base_url('shop.php')) ?>">
        View All
        <span class="scp-viewall-arrow" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
      </a>
    </div>
  </div>

  <div class="container scp-grid-wrap">
    <div class="category-grid category-grid-pro">
      <?php foreach (($categories ?? []) as $cat):
        $slug = (string)($cat['slug'] ?? '');
        $img = (string)($cat['image'] ?? '');
        $proFallback = 'assets/images/categories/home-cat-' . $slug . '.webp';
        if ($img === '' || (!str_starts_with($img, 'http') && !is_file(__DIR__ . '/../../' . ltrim($img, '/')))) {
            if (is_file(__DIR__ . '/../../' . $proFallback)) {
                $img = $proFallback;
            }
        }
        $tagline = trim((string)($cat['tagline'] ?? '')) ?: 'Shop essentials';
        $imgUrl = product_image_url($img !== '' ? $img : null);
        $imgFs = $img !== '' ? (__DIR__ . '/../../' . ltrim($img, '/')) : null;
        if ($imgFs && is_file($imgFs)) {
            $imgUrl .= (str_contains($imgUrl, '?') ? '&' : '?') . 'v=' . filemtime($imgFs);
        }
      ?>
        <a
          class="cat-pro-card category-card"
          href="<?= e(base_url('category.php?slug=' . urlencode($slug))) ?>"
          data-cat="<?= e($slug) ?>"
        >
          <img class="cat-pro-photo" src="<?= e($imgUrl) ?>" alt="<?= e($cat['name']) ?>" loading="lazy" width="920" height="700" decoding="async">
          <div class="cat-pro-body">
            <div class="cat-pro-copy">
              <h3><?= e($cat['name']) ?></h3>
              <p><?= e($tagline) ?></p>
            </div>
            <span class="cat-pro-go" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (!empty($bestsellers)): ?>
<section class="section section-light">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <h2>Best Sellers</h2>
        <p>Top picks customers keep coming back for.</p>
      </div>
      <a class="btn btn-dark btn-sm section-cta" href="<?= e(base_url('shop.php?sort=popularity')) ?>">
        <span class="section-cta-full">View all</span>
        <span class="section-cta-short">View all</span>
        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
      </a>
    </div>
    <div class="product-grid">
      <?php foreach ($bestsellers as $product) { include __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php foreach (($homeSections ?? []) as $section):
  if (empty($section['items'])) continue;
  $sectionBlurb = trim((string)($section['tagline'] ?? ''));
  if ($sectionBlurb === '') {
      $sectionBlurb = 'Curated ' . strtolower((string)$section['title']) . ' products from the JASFIT catalog.';
  }
?>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <h2><?= e($section['title']) ?></h2>
        <p><?= e($sectionBlurb) ?></p>
      </div>
      <a class="btn btn-dark btn-sm section-cta" href="<?= e(base_url('category.php?slug=' . urlencode($section['slug']))) ?>">
        <span class="section-cta-full">Shop <?= e($section['title']) ?></span>
        <span class="section-cta-short">Shop all</span>
        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
      </a>
    </div>
    <div class="product-grid">
      <?php foreach ($section['items'] as $product) { include __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php
$deal = $deal ?? null;
$dealTitle = (string)($deal['title'] ?? 'Deals of the Week');
$dealSubtitle = (string)($deal['subtitle'] ?? 'Limited-time savings on selected performance essentials.');
$dealButton = (string)($deal['button_text'] ?? 'Shop Deals');
$dealLink = (string)($deal['link_url'] ?? 'shop.php?deal=1');
if ($dealLink !== '' && !preg_match('#^https?://#i', $dealLink)) {
    $dealLink = base_url(ltrim($dealLink, '/'));
} elseif ($dealLink === '') {
    $dealLink = base_url('shop.php?deal=1');
}
$dealBg = (string)($deal['image'] ?? 'assets/images/banners/deals-panel-bg.jpg');
if ($dealBg === '' || (!str_starts_with($dealBg, 'http') && !is_file(__DIR__ . '/../../' . ltrim($dealBg, '/')))) {
    $dealBg = 'assets/images/banners/deals-panel-bg.jpg';
}
$dealProps = is_file(__DIR__ . '/../../assets/images/banners/deals-props.png')
  ? 'assets/images/banners/deals-props.png'
  : 'assets/images/banners/deals-props.jpg';
$dealBgUrl = product_image_url($dealBg);
$dealPropsUrl = product_image_url($dealProps);
$dealBgFs = __DIR__ . '/../../' . ltrim($dealBg, '/');
$dealPropsFs = __DIR__ . '/../../' . $dealProps;
if (is_file($dealBgFs)) {
    $dealBgUrl .= (str_contains($dealBgUrl, '?') ? '&' : '?') . 'v=' . filemtime($dealBgFs);
}
if (is_file($dealPropsFs)) {
    $dealPropsUrl .= (str_contains($dealPropsUrl, '?') ? '&' : '?') . 'v=' . filemtime($dealPropsFs);
}
$dealCountdown = !empty($dealEnds) ? date('c', strtotime((string)$dealEnds) ?: time()) : date('c', strtotime('next sunday 23:59:59'));
// Split title for accent styling: last word becomes orange "Week"
$dealTitleParts = preg_split('/\s+/', trim($dealTitle)) ?: ['Deals', 'of', 'the', 'Week'];
$dealTitleTail = array_pop($dealTitleParts);
$dealTitleHead = trim(implode(' ', $dealTitleParts));
?>
<?php if (!empty($deal['is_active']) || $deal === null): ?>
<section id="deals" class="section deals-section">
  <div class="deals-section-bg" aria-hidden="true"></div>
  <div class="container deals-wrap">
    <aside class="deal-panel reveal">
      <div class="deal-panel-media" aria-hidden="true">
        <img class="deal-panel-bg" src="<?= e($dealBgUrl) ?>" alt="" width="720" height="960" loading="lazy" decoding="async">
        <div class="deal-panel-shade"></div>
      </div>
      <div class="deal-panel-copy">
        <h2>
          <?php if ($dealTitleHead !== ''): ?><span><?= e($dealTitleHead) ?></span><?php endif; ?>
          <strong><?= e($dealTitleTail ?: 'Week') ?></strong>
        </h2>
        <p class="deal-ends-label">Offer ends in</p>
        <div class="countdown countdown-prime" data-countdown="<?= e($dealCountdown) ?>">
          <div><strong data-d>00</strong><span>Days</span></div>
          <div><strong data-h>00</strong><span>Hrs</span></div>
          <div><strong data-m>00</strong><span>Min</span></div>
          <div><strong data-s>00</strong><span>Sec</span></div>
        </div>
        <a class="deal-cta" href="<?= e($dealLink) ?>">
          <?= e($dealButton ?: 'Shop deals') ?>
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </aside>
    <?php
      $product = $dealProduct ?? (($deals[0] ?? null));
      if ($product):
        $price = active_price($product);
        $regular = (float) ($product['regular_price'] ?? 0);
        $disc = discount_percent($regular, $price);
        $blurb = trim(html_entity_decode(strip_tags((string) ($product['short_description'] ?? '')), ENT_QUOTES, 'UTF-8'));
        if ($blurb === '') {
            $blurb = 'Limited-time prime deal — authentic performance nutrition at a sharper price.';
        }
        $wishlistIds = $wishlistIds ?? [];
        $inWish = in_array((int) $product['id'], $wishlistIds, true);
        $productUrl = base_url('product.php?slug=' . urlencode((string) $product['slug']));
        $brandRaw = (string) ($product['brand_name'] ?? 'JASFIT');
        $brandSpaced = strtoupper(trim(preg_replace('/\s+/', ' ', $brandRaw)));
        $rating = (float) ($product['rating_avg'] ?? 0);
        $ratingCount = (int) ($product['rating_count'] ?? 0);
        $fullStars = max(0, min(5, (int) round($rating)));
    ?>
    <article class="deal-prime reveal">
      <div class="deal-prime-stripes" aria-hidden="true"></div>
      <div class="deal-prime-top">
        <span class="deal-prime-badge"><i class="fa-solid fa-fire" aria-hidden="true"></i> Prime deal</span>
        <button
          class="wish-btn deal-prime-wish <?= $inWish ? 'active' : '' ?>"
          type="button"
          data-wishlist
          data-product-id="<?= (int) $product['id'] ?>"
          aria-label="Wishlist"
        >
          <i class="fa-regular fa-heart" aria-hidden="true"></i>
        </button>
      </div>

      <div class="deal-prime-layout">
        <a class="deal-prime-media" href="<?= e($productUrl) ?>">
          <img
            src="<?= e(product_image_url($product['image'] ?? null)) ?>"
            alt="<?= e($product['name']) ?>"
            width="640"
            height="640"
            loading="lazy"
            decoding="async"
          >
        </a>
        <div class="deal-prime-body">
          <div class="deal-prime-brand"><?= e($brandSpaced) ?></div>
          <h3 class="deal-prime-title">
            <a href="<?= e($productUrl) ?>"><?= e($product['name']) ?></a>
          </h3>
          <div class="deal-prime-rating" aria-label="<?= number_format($rating, 1) ?> out of 5">
            <span class="deal-prime-stars" aria-hidden="true">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <i class="<?= $s <= $fullStars ? 'fa-solid' : 'fa-regular' ?> fa-star"></i>
              <?php endfor; ?>
            </span>
            <strong><?= number_format($rating, 1) ?></strong>
            <span>(<?= $ratingCount ?> reviews)</span>
          </div>
          <p class="deal-prime-copy"><?= e(truncate($blurb, 110)) ?></p>
          <div class="deal-prime-price">
            <div class="deal-prime-price-main">
              <strong><?= e(money($price)) ?></strong>
              <?php if ($disc > 0): ?>
                <span class="deal-prime-off"><?= (int) $disc ?>% OFF</span>
              <?php endif; ?>
            </div>
            <?php if ($disc > 0): ?>
              <span class="deal-prime-was"><?= e(money($regular)) ?></span>
            <?php endif; ?>
          </div>
          <div class="deal-prime-actions">
            <button
              class="deal-prime-atc"
              type="button"
              data-add-to-cart
              data-product-id="<?= (int) $product['id'] ?>"
            >
              <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
              Add to cart
            </button>
            <a class="deal-prime-view" href="<?= e($productUrl) ?>">
              View product <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
          <ul class="deal-prime-perks" aria-label="Deal highlights">
            <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> 100% Authentic</li>
            <li class="deal-prime-perk-divider" aria-hidden="true"></li>
            <li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Fast Delivery</li>
          </ul>
        </div>
      </div>
    </article>
    <?php else: ?>
      <div class="deal-prime deal-prime-empty">
        <p>No prime deal product selected yet. Pick one in Admin → Homepage → Deals.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php
$whyBgPath = 'assets/images/banners/why-section-bg.jpg';
$brandBgPath = 'assets/images/banners/brand-showcase-bg.jpg';
$whyBgUrl = product_image_url($whyBgPath);
$brandBgUrl = product_image_url($brandBgPath);
foreach ([
  [$whyBgPath, &$whyBgUrl],
  [$brandBgPath, &$brandBgUrl],
] as [$rel, &$url]) {
  $fs = __DIR__ . '/../../' . $rel;
  if (is_file($fs)) {
    $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . filemtime($fs);
  }
}
$brandMarks = [
  'Optimum Nutrition' => 'ON',
  'MuscleTech' => 'MT',
  'BSN' => 'BSN',
  'BPI Sports' => 'BPI',
  'Nutrex Research' => 'NX',
  'Kevin Levrone' => 'KL',
  'Dymatize' => 'DZ',
  'Universal Nutrition' => 'UN',
  'JASFIT Essentials' => 'JA',
];
?>
<section class="why-brand-stack">
  <section class="why-section">
    <div class="why-section-bg" aria-hidden="true">
      <img class="why-section-bg-img" src="<?= e($whyBgUrl) ?>" alt="" width="1920" height="1080" loading="lazy" decoding="async">
    </div>
    <div class="container">
      <div class="section-head why-head reveal">
        <div>
          <h2>Why Choose <span>JASFIT?</span></h2>
          <p>JASFIT is built for clarity, convenience, and support — from browse to doorstep.</p>
        </div>
      </div>
      <div class="why-grid">
        <?php
        $why = [
          ['fa-solid fa-shield-halved', 'Quality-Focused Products', 'Carefully listed sports nutrition essentials with clear product information.'],
          ['fa-solid fa-dumbbell', 'Fitness Essentials', 'Protein, performance, recovery and accessories in one store.'],
          ['fa-solid fa-lock', 'Secure Checkout', 'Protected sessions, validated pricing, and encrypted password storage.'],
          ['fa-solid fa-headset', 'Reliable Customer Support', 'Help with orders, shipping questions, and product guidance.'],
          ['fa-solid fa-cart-shopping', 'Convenient Shopping', 'Fast filters, wishlist, and smooth cart updates.'],
        ];
        foreach ($why as [$icon, $title, $text]): ?>
          <article class="why-card reveal">
            <span class="why-ico" aria-hidden="true"><i class="<?= e($icon) ?>"></i></span>
            <h3><?= e($title) ?></h3>
            <p><?= e($text) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section id="brands" class="brand-showcase">
    <div class="brand-showcase-bg" aria-hidden="true">
      <img class="brand-showcase-bg-img" src="<?= e($brandBgUrl) ?>" alt="" width="1920" height="1080" loading="lazy" decoding="async">
    </div>
    <div class="brand-showcase-accents" aria-hidden="true"></div>
    <div class="container brand-showcase-inner">
      <div class="section-head brand-head reveal">
        <div>
          <h2><span class="brand-title-light">Brand</span> <span class="brand-title-accent">Showcase</span></h2>
          <p>Shop formulas from recognized sports nutrition brands.</p>
        </div>
      </div>
      <div class="brand-row">
        <?php foreach ($brands as $brand):
          $mark = $brandMarks[$brand['name']] ?? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $brand['name']) ?: 'BR', 0, 2));
          $logo = trim((string) ($brand['logo'] ?? ''));
        ?>
          <a class="brand-chip reveal" href="<?= e(base_url('shop.php?brand=' . (int)$brand['id'])) ?>">
            <span class="brand-logo" aria-hidden="true">
              <?php if ($logo !== ''): ?>
                <img src="<?= e(product_image_url($logo)) ?>" alt="" width="72" height="40" loading="lazy" decoding="async">
              <?php else: ?>
                <span class="brand-mark"><?= e($mark) ?></span>
              <?php endif; ?>
            </span>
            <span class="brand-divider" aria-hidden="true"></span>
            <span class="brand-name"><?= e($brand['name']) ?></span>
            <span class="brand-go" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</section>

<section class="section section-light reviews-section">
  <div class="container">
    <div class="section-head reviews-head reveal">
      <div>
        <h2>Customer <span>Reviews</span></h2>
        <p>Approved customer feedback. Demo reviews are clearly labeled.</p>
      </div>
      <?php if (count($reviews) > 1): ?>
      <div class="reviews-nav" aria-label="Review slider controls">
        <button type="button" class="reviews-btn" data-reviews-prev aria-label="Previous reviews">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </button>
        <button type="button" class="reviews-btn" data-reviews-next aria-label="Next reviews">
          <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </button>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($reviews): ?>
    <div class="reviews-slider" data-reviews-slider>
      <div class="reviews-viewport">
        <div class="reviews-track" data-reviews-track>
          <?php foreach ($reviews as $review):
            $initial = strtoupper(substr(trim((string)($review['reviewer_name'] ?? 'C')), 0, 1));
            $rating = max(1, min(5, (int)($review['rating'] ?? 5)));
          ?>
          <article class="review-card">
            <div class="review-card-top">
              <div class="review-avatar" aria-hidden="true"><?= e($initial) ?></div>
              <div class="review-meta">
                <strong><?= e($review['reviewer_name'] ?: 'Customer') ?></strong>
                <span><?= !empty($review['is_demo']) ? 'Demo review' : 'Verified buyer' ?></span>
              </div>
            </div>
            <div class="stars" aria-label="<?= $rating ?> out of 5 stars">
              <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="<?= $i <= $rating ? 'fa-solid' : 'fa-regular' ?> fa-star" aria-hidden="true"></i>
              <?php endfor; ?>
            </div>
            <h3><?= e($review['title'] ?: 'Customer review') ?></h3>
            <p><?= e($review['comment']) ?></p>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="reviews-dots" data-reviews-dots role="tablist" aria-label="Review slides"></div>
    </div>
    <?php else: ?>
      <p class="reviews-empty">No approved reviews yet.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="newsletter reveal">
      <div>
        <h2 style="font-family:var(--font-display);font-size:clamp(2.2rem,4vw,2.8rem);margin:0">Stay in the Loop</h2>
        <p style="color:#bbb">New arrivals, weekly deals, and training essentials — no spam.</p>
      </div>
      <form id="newsletter-form">
        <input type="email" name="email" required placeholder="Enter your email">
        <button class="btn btn-primary" type="submit">Subscribe</button>
      </form>
    </div>
  </div>
</section>
