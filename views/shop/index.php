<?php
$total = (int) ($result['total'] ?? 0);
$isDeal = !empty($filters['deal']);
$q = trim((string) ($filters['q'] ?? ''));
$activeCategoryId = (int) ($filters['category_id'] ?? 0);
$activeBrandIds = array_map('intval', $filters['brand_ids'] ?? []);
if (!empty($filters['brand_id'])) {
    $activeBrandIds[] = (int) $filters['brand_id'];
}
$activeBrandIds = array_values(array_unique(array_filter($activeBrandIds)));

$activeCategoryName = '';
if ($activeCategoryId) {
    foreach ($categories as $cat) {
        if ((int) $cat['id'] === $activeCategoryId) {
            $activeCategoryName = (string) $cat['name'];
            break;
        }
        foreach ($cat['children'] as $child) {
            if ((int) $child['id'] === $activeCategoryId) {
                $activeCategoryName = (string) $child['name'];
                break 2;
            }
        }
    }
}

$heroTitle = $isDeal ? 'Deals' : 'Shop';
$heroAccent = $isDeal ? 'Of The Week' : 'All Products';
$heroCopy = $isDeal
    ? 'Limited-time savings on performance essentials.'
    : 'Protein, creatine, pre-workout and recovery — curated for serious training.';
if ($q !== '') {
    $heroTitle = 'Results';
    $heroAccent = 'For “' . $q . '”';
    $heroCopy = $total . ' product' . ($total === 1 ? '' : 's') . ' matched your search.';
} elseif ($activeCategoryName !== '') {
    $heroTitle = 'Shop';
    $heroAccent = $activeCategoryName;
    $heroCopy = $total . ' product' . ($total === 1 ? '' : 's') . ' in this collection.';
}

$activeChips = [];
if ($q !== '') {
    $activeChips[] = ['label' => 'Search: ' . $q, 'remove' => ['q']];
}
if ($activeCategoryId) {
    $catName = 'Category';
    foreach ($categories as $cat) {
        if ((int) $cat['id'] === $activeCategoryId) {
            $catName = $cat['name'];
            break;
        }
        foreach ($cat['children'] as $child) {
            if ((int) $child['id'] === $activeCategoryId) {
                $catName = $child['name'];
                break 2;
            }
        }
    }
    $activeChips[] = ['label' => $catName, 'remove' => ['category']];
}
foreach ($brands as $brand) {
    if (in_array((int) $brand['id'], $activeBrandIds, true)) {
        $activeChips[] = ['label' => $brand['name'], 'remove' => ['brands', (int) $brand['id']]];
    }
}
if (!empty($filters['in_stock'])) {
    $activeChips[] = ['label' => 'In stock', 'remove' => ['in_stock']];
}
if (!empty($filters['on_sale'])) {
    $activeChips[] = ['label' => 'On discount', 'remove' => ['on_sale']];
}
if ($isDeal) {
    $activeChips[] = ['label' => 'Deals', 'remove' => ['deal']];
}

$chipUrl = static function (array $remove) use ($filters, $activeBrandIds): string {
    $qs = $_GET;
    unset($qs['page']);
    $key = $remove[0];
    if ($key === 'brands' && isset($remove[1])) {
        $ids = array_values(array_filter($activeBrandIds, static fn($id) => $id !== (int) $remove[1]));
        unset($qs['brands'], $qs['brand']);
        if ($ids) {
            $qs['brands'] = $ids;
        }
    } else {
        unset($qs[$key]);
        if ($key === 'category') {
            unset($qs['category']);
        }
    }
    return base_url('shop.php' . ($qs ? '?' . http_build_query($qs) : ''));
};

$quickCats = [];
foreach ($categories as $cat) {
    if (!empty($cat['parent_id'])) {
        continue;
    }
    if (in_array($cat['slug'], ['deals-of-the-week', 'best-sellers', 'new-arrivals', 'clearance-sale'], true)) {
        continue;
    }
    $quickCats[] = $cat;
    if (count($quickCats) >= 6) {
        break;
    }
}
?>
<section class="shop-hero<?= $isDeal ? ' is-deal' : '' ?>">
  <div class="shop-hero-bg" aria-hidden="true"></div>
  <div class="container shop-hero-inner">
    <div class="breadcrumb shop-breadcrumb">
      <a href="<?= e(base_url()) ?>">Home</a>
      <span>/</span>
      <span><?= $isDeal ? 'Deals' : 'Shop' ?></span>
    </div>
    <h1>
      <span><?= e($heroTitle) ?></span>
      <strong><?= e($heroAccent) ?></strong>
    </h1>
    <p class="shop-hero-copy"><?= e($heroCopy) ?></p>
    <?php if ($quickCats): ?>
      <div class="shop-quick-cats" aria-label="Popular categories">
        <a class="shop-quick-chip<?= !$activeCategoryId && !$isDeal ? ' is-active' : '' ?>" href="<?= e(base_url('shop.php')) ?>">All</a>
        <?php foreach ($quickCats as $cat):
          $childIds = array_map(static fn($c) => (int) $c['id'], $cat['children'] ?? []);
          $isQuickActive = !$isDeal && (
              $activeCategoryId === (int) $cat['id']
              || in_array($activeCategoryId, $childIds, true)
          );
        ?>
          <a class="shop-quick-chip<?= $isQuickActive ? ' is-active' : '' ?>" href="<?= e(base_url('shop.php?category=' . (int) $cat['id'])) ?>">
            <?= e($cat['name']) ?>
          </a>
        <?php endforeach; ?>
        <a class="shop-quick-chip<?= $isDeal ? ' is-active' : '' ?>" href="<?= e(base_url('shop.php?deal=1')) ?>">Deals</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="shop-section">
  <div class="container shop-layout">
    <div class="shop-filter-backdrop" data-filter-close hidden></div>

    <aside class="filter-panel" id="shop-filter-panel" data-filter-panel>
      <div class="filter-panel-head">
        <div>
          <p class="shop-kicker">Refine</p>
          <h2>Filters</h2>
        </div>
        <button type="button" class="filter-close" data-filter-close aria-label="Close filters">
          <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
      </div>

      <form id="shop-filters" method="get">
        <?php if (!empty($filters['sort'])): ?>
          <input type="hidden" name="sort" value="<?= e((string) $filters['sort']) ?>">
        <?php endif; ?>

        <div class="filter-group">
          <h3>Search</h3>
          <div class="filter-search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input class="form-control" type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Search products" aria-label="Search products">
          </div>
        </div>

        <div class="filter-group">
          <h3>Categories</h3>
          <div class="filter-scroll">
            <label class="filter-check">
              <input type="radio" name="category" value="" <?= !$activeCategoryId ? 'checked' : '' ?>>
              <span>All categories</span>
            </label>
            <?php foreach ($categories as $cat): ?>
              <label class="filter-check is-parent">
                <input type="radio" name="category" value="<?= (int) $cat['id'] ?>" <?= $activeCategoryId === (int) $cat['id'] ? 'checked' : '' ?>>
                <span><?= e($cat['name']) ?></span>
              </label>
              <?php foreach ($cat['children'] as $child): ?>
                <label class="filter-check is-child">
                  <input type="radio" name="category" value="<?= (int) $child['id'] ?>" <?= $activeCategoryId === (int) $child['id'] ? 'checked' : '' ?>>
                  <span><?= e($child['name']) ?></span>
                </label>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-group">
          <h3>Brands</h3>
          <div class="filter-scroll filter-scroll-sm">
            <?php foreach ($brands as $brand): ?>
              <label class="filter-check">
                <input type="checkbox" name="brands[]" value="<?= (int) $brand['id'] ?>" <?= in_array((int) $brand['id'], $activeBrandIds, true) ? 'checked' : '' ?>>
                <span><?= e($brand['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="filter-group">
          <h3>Price (PKR)</h3>
          <div class="filter-price">
            <input class="form-control" type="number" name="min_price" min="0" step="1" placeholder="Min" value="<?= e((string) ($filters['min_price'] ?? '')) ?>" aria-label="Minimum price">
            <span>to</span>
            <input class="form-control" type="number" name="max_price" min="0" step="1" placeholder="Max" value="<?= e((string) ($filters['max_price'] ?? '')) ?>" aria-label="Maximum price">
          </div>
        </div>

        <div class="filter-group">
          <h3>Availability</h3>
          <label class="filter-check">
            <input type="checkbox" name="in_stock" value="1" <?= !empty($filters['in_stock']) ? 'checked' : '' ?>>
            <span>In stock</span>
          </label>
          <label class="filter-check">
            <input type="checkbox" name="on_sale" value="1" <?= !empty($filters['on_sale']) ? 'checked' : '' ?>>
            <span>On discount</span>
          </label>
          <label class="filter-check">
            <input type="checkbox" name="deal" value="1" <?= $isDeal ? 'checked' : '' ?>>
            <span>Deals only</span>
          </label>
        </div>

        <div class="filter-actions">
          <button class="btn btn-primary btn-block" type="submit">Apply Filters</button>
          <a class="btn btn-outline btn-block filter-reset" href="<?= e(base_url('shop.php')) ?>">Reset</a>
        </div>
      </form>
    </aside>

    <div class="shop-main">
      <div class="shop-toolbar">
        <div class="shop-toolbar-left">
          <button type="button" class="btn btn-dark filter-drawer-btn" data-filter-open>
            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
            Filters
            <?php if ($activeChips): ?><em><?= count($activeChips) ?></em><?php endif; ?>
          </button>
          <div class="shop-count">
            <strong><?= $total ?></strong>
            <span>product<?= $total === 1 ? '' : 's' ?></span>
          </div>
        </div>
        <form class="shop-sort" method="get">
          <?php foreach ($_GET as $k => $v):
            if ($k === 'sort' || $k === 'page') {
                continue;
            }
            if (is_array($v)):
              foreach ($v as $vv): ?>
                <input type="hidden" name="<?= e($k) ?>[]" value="<?= e((string) $vv) ?>">
              <?php endforeach;
              continue;
            endif; ?>
            <input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $v) ?>">
          <?php endforeach; ?>
          <label for="shop-sort">Sort</label>
          <select id="shop-sort" name="sort" onchange="this.form.submit()">
            <option value="popularity" <?= ($filters['sort'] ?? '') === 'popularity' ? 'selected' : '' ?>>Popularity</option>
            <option value="latest" <?= ($filters['sort'] ?? '') === 'latest' ? 'selected' : '' ?>>Latest</option>
            <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
            <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
            <option value="rating" <?= ($filters['sort'] ?? '') === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
          </select>
        </form>
      </div>

      <?php if ($activeChips): ?>
        <div class="shop-active-filters" aria-label="Active filters">
          <?php foreach ($activeChips as $chip): ?>
            <a class="shop-active-chip" href="<?= e($chipUrl($chip['remove'])) ?>">
              <?= e($chip['label']) ?>
              <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </a>
          <?php endforeach; ?>
          <a class="shop-clear-all" href="<?= e(base_url('shop.php')) ?>">Clear all</a>
        </div>
      <?php endif; ?>

      <?php if (empty($result['items'])): ?>
        <div class="shop-empty">
          <div class="shop-empty-icon" aria-hidden="true"><i class="fa-solid fa-box-open"></i></div>
          <h3>No products matched</h3>
          <p>Try clearing filters or browse the full catalog.</p>
          <a class="btn btn-primary" href="<?= e(base_url('shop.php')) ?>">View all products</a>
        </div>
      <?php else: ?>
        <div class="product-grid shop-product-grid">
          <?php foreach ($result['items'] as $product) {
              include __DIR__ . '/../partials/product-card.php';
          } ?>
        </div>
      <?php endif; ?>

      <?php if (($result['pages'] ?? 1) > 1): ?>
        <nav class="pagination" aria-label="Shop pagination">
          <?php
          $current = (int) $result['page'];
          $pages = (int) $result['pages'];
          $window = 2;
          $start = max(1, $current - $window);
          $end = min($pages, $current + $window);
          if ($current > 1):
              $qs = $_GET;
              $qs['page'] = $current - 1;
          ?>
            <a class="pagination-nav" href="?<?= e(http_build_query($qs)) ?>" aria-label="Previous page">
              <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            </a>
          <?php endif; ?>
          <?php if ($start > 1):
              $qs = $_GET;
              $qs['page'] = 1; ?>
            <a href="?<?= e(http_build_query($qs)) ?>">1</a>
            <?php if ($start > 2): ?><span class="pagination-gap">…</span><?php endif; ?>
          <?php endif; ?>
          <?php for ($i = $start; $i <= $end; $i++):
              $qs = $_GET;
              $qs['page'] = $i; ?>
            <a class="<?= $i === $current ? 'active' : '' ?>" href="?<?= e(http_build_query($qs)) ?>" <?= $i === $current ? 'aria-current="page"' : '' ?>><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($end < $pages):
              $qs = $_GET;
              $qs['page'] = $pages; ?>
            <?php if ($end < $pages - 1): ?><span class="pagination-gap">…</span><?php endif; ?>
            <a href="?<?= e(http_build_query($qs)) ?>"><?= $pages ?></a>
          <?php endif; ?>
          <?php if ($current < $pages):
              $qs = $_GET;
              $qs['page'] = $current + 1;
          ?>
            <a class="pagination-nav" href="?<?= e(http_build_query($qs)) ?>" aria-label="Next page">
              <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</section>
