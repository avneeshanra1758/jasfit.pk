<?php
/** @var array $product */
$price = active_price($product);
$regular = (float) $product['regular_price'];
$disc = discount_percent($regular, $price);
$wishlistIds = $wishlistIds ?? [];
?>
<article class="product-card">
  <div class="product-media">
    <a href="<?= e(base_url('product.php?slug=' . urlencode($product['slug']))) ?>">
      <img src="<?= e(product_image_url($product['image'] ?? null)) ?>" alt="<?= e($product['name']) ?>" loading="lazy" width="600" height="600" decoding="async">
    </a>
    <div class="product-badges">
      <?php if ($disc > 0): ?><span class="pill">-<?= $disc ?>%</span><?php endif; ?>
      <?php if (!empty($product['is_bestseller'])): ?><span class="pill dark">Best Seller</span><?php endif; ?>
      <?php if (!empty($product['is_new'])): ?><span class="pill dark">New</span><?php endif; ?>
    </div>
    <button class="wish-btn <?= in_array((int)$product['id'], $wishlistIds, true) ? 'active' : '' ?>" type="button" data-wishlist data-product-id="<?= (int)$product['id'] ?>" aria-label="Wishlist">
      <i class="fa-regular fa-heart"></i>
    </button>
  </div>
  <div class="product-body">
    <div class="product-brand"><?= e($product['brand_name'] ?? 'JASFIT') ?></div>
    <a class="product-title" href="<?= e(base_url('product.php?slug=' . urlencode($product['slug']))) ?>" title="<?= e($product['name']) ?>"><?= e($product['name']) ?></a>
    <div class="product-rating">
      <i class="fa-solid fa-star" aria-hidden="true"></i>
      <?= number_format((float)($product['rating_avg'] ?? 0), 1) ?>
      <span>(<?= (int)($product['rating_count'] ?? 0) ?>)</span>
    </div>
    <div class="price-row">
      <div class="price"><?= e(money($price)) ?></div>
      <?php if ($disc > 0): ?><div class="price-old"><?= e(money($regular)) ?></div><?php endif; ?>
    </div>
    <div class="product-actions">
      <button class="btn btn-dark btn-sm product-atc" type="button" data-add-to-cart data-product-id="<?= (int)$product['id'] ?>">
        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
        <span>Add to Cart</span>
      </button>
      <a class="btn btn-sm btn-outline product-qv" href="<?= e(base_url('product.php?slug=' . urlencode($product['slug']))) ?>">
        <i class="fa-regular fa-eye" aria-hidden="true"></i>
        <span>Quick View</span>
      </a>
    </div>
  </div>
</article>
