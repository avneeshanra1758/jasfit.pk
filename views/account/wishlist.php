<section class="page-hero"><div class="container"><h1>Wishlist</h1></div></section>
<section class="container" style="padding:2rem 0 4rem">
  <?php if (!$items): ?>
    <div class="panel-card"><p>Your wishlist is empty.</p><a class="btn btn-primary" href="<?= e(base_url('shop.php')) ?>">Browse Products</a></div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($items as $product) { include __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
  <?php endif; ?>
</section>
