<section class="page-hero">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= e(base_url()) ?>">Home</a> /
      <a href="<?= e(base_url('shop.php')) ?>">Shop</a> /
      <?= e($product['name']) ?>
    </div>
  </div>
</section>
<section class="container product-detail">
  <div>
    <div class="gallery-main">
      <img data-gallery-main src="<?= e(product_image_url($images[0]['image_path'] ?? $product['image'])) ?>" alt="<?= e($product['name']) ?>">
    </div>
    <div class="gallery-thumbs">
      <?php foreach ($images as $img): ?>
        <button type="button" data-thumb="<?= e(product_image_url($img['image_path'])) ?>">
          <img src="<?= e(product_image_url($img['image_path'])) ?>" alt="">
        </button>
      <?php endforeach; ?>
    </div>
  </div>
  <div>
    <div class="product-brand"><?= e($product['brand_name'] ?? '') ?></div>
    <h1 style="font-family:var(--font-display);font-size:clamp(2.2rem,4vw,3.4rem);margin:.2rem 0 0.6rem;line-height:1"><?= e($product['name']) ?></h1>
    <div class="product-rating">★ <?= number_format((float)$product['rating_avg'], 1) ?> (<?= (int)$product['rating_count'] ?> reviews)</div>
    <div class="product-short rich-text" style="color:#666"><?= safe_html($product['short_description'] ?? '') ?></div>
    <div class="price-row" style="margin:1rem 0">
      <div class="price" data-active-price><?= e(money(active_price($priceSource))) ?></div>
      <?php $cmp = (float)($priceSource['regular_price'] ?? 0); $act = active_price($priceSource); ?>
      <div class="price-old" data-compare-price style="<?= $act < $cmp ? '' : 'display:none' ?>"><?= e(money($cmp)) ?></div>
    </div>
    <p><strong>SKU:</strong> <?= e($product['sku'] ?? '—') ?></p>
    <p data-stock-label><?= ((int)($defaultVariant['stock'] ?? $product['stock']) > 0) ? 'In Stock' : 'Out of Stock' ?></p>

    <?php if ($variants): ?>
      <h3>Select Size / Flavor</h3>
      <div class="variant-options">
        <?php foreach ($variants as $i => $v):
          $vp = active_price($v);
          $vr = (float)$v['regular_price'];
        ?>
          <button type="button" data-variant="<?= (int)$v['id'] ?>"
            data-price="<?= e(money($vp)) ?>"
            data-compare="<?= $vp < $vr ? e(money($vr)) : '' ?>"
            data-stock="<?= (int)$v['stock'] ?>"
            class="<?= $i === 0 ? 'active' : '' ?>">
            <?= e($v['label']) ?>
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;margin:1rem 0">
      <div class="qty-box">
        <button type="button" data-qty-minus>−</button>
        <input data-qty-input type="number" min="1" value="1">
        <button type="button" data-qty-plus>+</button>
      </div>
      <button class="btn btn-primary" type="button" data-add-to-cart data-product-page
        data-product-id="<?= (int)$product['id'] ?>"
        data-variant-id="<?= (int)($defaultVariant['id'] ?? 0) ?: '' ?>">
        Add to Cart
      </button>
      <button class="btn btn-dark" type="button" id="buyNowBtn"
        data-product-id="<?= (int)$product['id'] ?>"
        data-variant-id="<?= (int)($defaultVariant['id'] ?? 0) ?: '' ?>">Buy Now</button>
      <button class="btn btn-outline" style="color:#111;border-color:#ddd" type="button" data-wishlist data-product-id="<?= (int)$product['id'] ?>">Wishlist</button>
    </div>
  </div>
</section>

<section class="container" style="padding-bottom:3rem">
  <div class="tabs">
    <button type="button" class="active" data-tab="desc">Description</button>
    <button type="button" data-tab="ingredients">Ingredients</button>
    <button type="button" data-tab="nutrition">Nutrition</button>
    <button type="button" data-tab="usage">Usage</button>
    <button type="button" data-tab="specs">Specifications</button>
    <button type="button" data-tab="reviews">Reviews</button>
  </div>
  <div class="tab-panel active rich-text" data-tab-panel="desc"><?= safe_html($product['description'] ?? '') ?: '<p>No description yet.</p>' ?></div>
  <div class="tab-panel rich-text" data-tab-panel="ingredients"><?= safe_html($product['ingredients'] ?? '') ?: '<p>See product label.</p>' ?></div>
  <div class="tab-panel rich-text" data-tab-panel="nutrition"><?= safe_html($product['nutrition_info'] ?? '') ?: '<p>Refer to packaging for exact nutrition facts.</p>' ?></div>
  <div class="tab-panel rich-text" data-tab-panel="usage"><?= safe_html($product['usage_info'] ?? '') ?: '<p>Follow label directions.</p>' ?></div>
  <div class="tab-panel rich-text" data-tab-panel="specs"><?= safe_html($product['specifications'] ?? '') ?: '<p>No specifications listed.</p>' ?></div>
  <div class="tab-panel" data-tab-panel="reviews">
    <?php if (!$reviews): ?><p>No approved reviews yet.</p><?php endif; ?>
    <?php foreach ($reviews as $review): ?>
      <article style="margin-bottom:1rem;padding-bottom:1rem;border-bottom:1px solid #eee">
        <strong><?= e($review['reviewer_name']) ?></strong> · <?= str_repeat('★', (int)$review['rating']) ?>
        <?= !empty($review['is_demo']) ? '<em>(Demo review)</em>' : '' ?>
        <p><?= e($review['comment']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($related): ?>
<section class="section section-light">
  <div class="container">
    <div class="section-head"><div><h2>Related Products</h2></div></div>
    <div class="product-grid">
      <?php foreach ($related as $product) { include __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
  </div>
</section>
<?php endif; ?>
