<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><a href="<?= e(base_url()) ?>">Home</a> / <a href="<?= e(base_url('shop.php')) ?>">Shop</a> / <?= e($category['name']) ?></div>
    <h1><?= e($category['name']) ?></h1>
    <div class="rich-text" style="color:#aaa;max-width:60ch"><?= safe_html($category['description'] ?? '') ?></div>
  </div>
</section>
<section class="container" style="padding:2rem 0 4rem">
  <div class="product-grid">
    <?php if (empty($result['items'])): ?>
      <p>No products in this category yet.</p>
    <?php else: foreach ($result['items'] as $product) { include __DIR__ . '/../partials/product-card.php'; } endif; ?>
  </div>
</section>
