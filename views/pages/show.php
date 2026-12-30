<section class="page-hero"><div class="container"><h1><?= e($page['title']) ?></h1></div></section>
<section class="container" style="padding:2rem 0 4rem">
  <div class="panel-card content-page rich-text"><?= safe_html($page['content'] ?? '') ?></div>
</section>
