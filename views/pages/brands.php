<?php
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
<section class="shop-hero">
  <div class="shop-hero-bg" aria-hidden="true"></div>
  <div class="container shop-hero-inner">
    <div class="breadcrumb shop-breadcrumb">
      <a href="<?= e(base_url()) ?>">Home</a>
      <span>/</span>
      <span>Brands</span>
    </div>
    <h1>
      <span>Shop By</span>
      <strong>Brand</strong>
    </h1>
    <p class="shop-hero-copy">Browse formulas from recognized sports nutrition brands stocked at JASFIT.</p>
  </div>
</section>

<section class="brand-showcase brand-page">
  <div class="brand-showcase-accents" aria-hidden="true"></div>
  <div class="container brand-showcase-inner">
    <div class="brand-row brand-row-page">
      <?php foreach ($brands as $brand):
        $mark = $brandMarks[$brand['name']] ?? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $brand['name']) ?: 'BR', 0, 2));
        $logo = trim((string) ($brand['logo'] ?? ''));
      ?>
        <a class="brand-chip" href="<?= e(base_url('shop.php?brand=' . (int) $brand['id'])) ?>">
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
