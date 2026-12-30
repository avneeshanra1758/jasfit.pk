<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();

$tab = preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? 'categories')) ?: 'categories';

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_category') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        if ($name === '') {
            flash('error', 'Category name is required.');
            redirect('admin/homepage/index.php?tab=categories');
        }
        if ($slug === '') {
            $slug = slugify($name);
        } else {
            $slug = slugify($slug);
        }
        $baseSlug = $slug !== '' ? $slug : 'category';
        $slug = $baseSlug;
        $n = 2;
        $check = $pdo->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
        while (true) {
            $check->execute([$slug]);
            if (!$check->fetch()) {
                break;
            }
            $slug = $baseSlug . '-' . $n;
            $n++;
        }

        $maxSort = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn();
        $image = null;
        if (!empty($_FILES['image']['name'])) {
            $image = safe_upload($_FILES['image'], 'categories');
        }

        $pdo->prepare(
            'INSERT INTO categories (parent_id, name, slug, tagline, image, is_active, show_on_home, show_in_hero, show_as_section, sort_order)
             VALUES (NULL,?,?,?,?,1,?,?,?,?)'
        )->execute([
            $name,
            $slug,
            $tagline !== '' ? $tagline : null,
            $image,
            isset($_POST['show_on_home']) ? 1 : 0,
            isset($_POST['show_in_hero']) ? 1 : 0,
            isset($_POST['show_as_section']) ? 1 : 0,
            $maxSort + 1,
        ]);

        flash('success', 'Category added.');
        redirect('admin/homepage/index.php?tab=categories');
    }

    if ($action === 'delete_category') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('error', 'Invalid category.');
            redirect('admin/homepage/index.php?tab=categories');
        }
        $pdo->prepare('UPDATE categories SET parent_id = NULL WHERE parent_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        flash('success', 'Category deleted.');
        redirect('admin/homepage/index.php?tab=categories');
    }

    if ($action === 'save_categories') {
        $ids = array_map('intval', (array) ($_POST['cat_id'] ?? []));
        $upd = $pdo->prepare(
            'UPDATE categories SET name=?, slug=?, tagline=?, show_in_hero=?, show_on_home=?, show_as_section=?, sort_order=?, is_active=? WHERE id=?'
        );
        foreach ($ids as $index => $id) {
            if ($id <= 0) {
                continue;
            }
            $name = trim((string) ($_POST['name'][$id] ?? ''));
            $slug = trim((string) ($_POST['slug'][$id] ?? ''));
            if ($name === '') {
                continue;
            }
            if ($slug === '') {
                $slug = slugify($name);
            } else {
                $slug = slugify($slug);
            }
            // Keep slug unique if another row owns it
            $dup = $pdo->prepare('SELECT id FROM categories WHERE slug = ? AND id <> ? LIMIT 1');
            $dup->execute([$slug, $id]);
            if ($dup->fetch()) {
                $slug = $slug . '-' . $id;
            }

            $tagline = trim((string) ($_POST['tagline'][$id] ?? ''));
            $sort = (int) ($_POST['sort_order'][$id] ?? ($index + 1));
            $hero = isset($_POST['show_in_hero'][$id]) ? 1 : 0;
            $home = isset($_POST['show_on_home'][$id]) ? 1 : 0;
            $section = isset($_POST['show_as_section'][$id]) ? 1 : 0;
            $active = isset($_POST['is_active'][$id]) ? 1 : 0;
            $upd->execute([$name, $slug, $tagline, $hero, $home, $section, $sort, $active, $id]);

            $fileKey = 'image_' . $id;
            if (!empty($_FILES[$fileKey]['name'])) {
                $image = safe_upload($_FILES[$fileKey], 'categories');
                if ($image) {
                    $pdo->prepare('UPDATE categories SET image=? WHERE id=?')->execute([$image, $id]);
                }
            }
        }
        flash('success', 'Homepage categories saved.');
        redirect('admin/homepage/index.php?tab=categories');
    }

    if ($action === 'save_deals') {
        $title = trim((string) ($_POST['deal_title'] ?? 'Deals of the Week'));
        $subtitle = trim((string) ($_POST['deal_subtitle'] ?? ''));
        $endsAt = trim((string) ($_POST['deal_ends_at'] ?? ''));
        $button = trim((string) ($_POST['deal_button_text'] ?? 'Shop Deals')) ?: 'Shop Deals';
        $link = trim((string) ($_POST['deal_link_url'] ?? 'shop.php?deal=1')) ?: 'shop.php?deal=1';
        $active = isset($_POST['deal_is_active']) ? 1 : 0;

        if ($endsAt === '') {
            flash('error', 'Deal end date is required.');
            redirect('admin/homepage/index.php?tab=deals');
        }
        $endsAtSql = date('Y-m-d H:i:s', strtotime($endsAt) ?: time());

        $dealId = (int) $pdo->query('SELECT id FROM deals ORDER BY id DESC LIMIT 1')->fetchColumn();
        $image = null;
        if (!empty($_FILES['deal_image']['name'])) {
            $image = safe_upload($_FILES['deal_image'], 'banners');
        }

        if ($dealId) {
            if ($image) {
                $pdo->prepare('UPDATE deals SET title=?, subtitle=?, image=?, button_text=?, link_url=?, ends_at=?, is_active=? WHERE id=?')
                    ->execute([$title, $subtitle, $image, $button, $link, $endsAtSql, $active, $dealId]);
            } else {
                $pdo->prepare('UPDATE deals SET title=?, subtitle=?, button_text=?, link_url=?, ends_at=?, is_active=? WHERE id=?')
                    ->execute([$title, $subtitle, $button, $link, $endsAtSql, $active, $dealId]);
            }
        } else {
            $pdo->prepare('INSERT INTO deals (title, subtitle, image, button_text, link_url, ends_at, is_active) VALUES (?,?,?,?,?,?,?)')
                ->execute([$title, $subtitle, $image ?: 'assets/images/banners/deals-panel-bg.jpg', $button, $link, $endsAtSql, $active]);
        }

        $dealProductId = (int) ($_POST['deal_product_id'] ?? 0);
        $pdo->exec('UPDATE products SET is_deal = 0');
        if ($dealProductId > 0) {
            $pdo->prepare('UPDATE products SET is_deal = 1 WHERE id = ?')->execute([$dealProductId]);
        }

        flash('success', 'Deals of the Week saved.');
        redirect('admin/homepage/index.php?tab=deals');
    }

    if ($action === 'save_products') {
        $bestIds = array_map('intval', (array) ($_POST['bestseller_products'] ?? []));
        $pdo->exec('UPDATE products SET is_bestseller = 0');
        if ($bestIds) {
            $in = implode(',', array_fill(0, count($bestIds), '?'));
            $stmt = $pdo->prepare("UPDATE products SET is_bestseller = 1 WHERE id IN ($in)");
            $stmt->execute($bestIds);
        }
        flash('success', 'Bestsellers updated.');
        redirect('admin/homepage/index.php?tab=products');
    }

    flash('error', 'Unknown action.');
    redirect('admin/homepage/index.php');
}

$categories = $pdo->query(
    'SELECT c.*,
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_visible = 1) AS product_count
     FROM categories c
     ORDER BY c.sort_order ASC, c.name ASC'
)->fetchAll();

$deal = $pdo->query('SELECT * FROM deals ORDER BY id DESC LIMIT 1')->fetch() ?: null;
$products = $pdo->query(
    'SELECT id, name, image, is_bestseller, is_deal, is_visible, regular_price, sale_price
     FROM products WHERE is_visible = 1 ORDER BY name ASC'
)->fetchAll();

$glowCycles = ['glow-orange', 'glow-teal', 'glow-red', 'glow-yellow', 'glow-purple', 'glow-blue'];
$catCount = count($categories);
$bestCount = count(array_filter($products, static fn(array $p): bool => !empty($p['is_bestseller'])));

ob_start();
?>
<section class="hs-page">
  <div class="hs-hero">
    <div>
      <p class="hs-crumb">Admin <span>/</span> Storefront</p>
      <h2 class="hs-title">Homepage Sections</h2>
    </div>
    <a class="hs-preview" href="<?= e(base_url()) ?>" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
      Preview homepage
    </a>
  </div>

  <nav class="hs-tabs" aria-label="Homepage sections">
    <a class="hs-tab <?= $tab === 'categories' ? 'active' : '' ?>" href="?tab=categories">
      <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
      Categories &amp; Hero
    </a>
    <a class="hs-tab <?= $tab === 'deals' ? 'active' : '' ?>" href="?tab=deals">
      <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v18"/><path d="M5 8h10a3 3 0 0 1 0 6H8a3 3 0 0 0 0 6h11"/></svg>
      Deals of the Week
    </a>
    <a class="hs-tab <?= $tab === 'products' ? 'active' : '' ?>" href="?tab=products">
      <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 3 2.2 5.4L20 9.3l-4 3.9.9 5.8L12 16.2 7.1 19l.9-5.8-4-3.9 5.8-.9L12 3Z"/></svg>
      Bestsellers
    </a>
  </nav>

<?php if ($tab === 'categories'): ?>
  <div class="hs-card hs-add-card" id="hsAddCard">
    <div class="hs-card-head">
      <div>
        <div class="hs-card-title-row"><h3>Add category</h3></div>
        <p>Create a new category for hero chips, shop grid, or product rows.</p>
      </div>
      <button type="button" class="btn btn-ghost hs-toggle-add" id="hsToggleAdd">+ Add category</button>
    </div>
    <form method="post" enctype="multipart/form-data" class="hs-add-form" id="hsAddForm" hidden>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_category">
      <div class="hs-add-grid">
        <div class="form-group">
          <label>Name</label>
          <input name="name" required placeholder="e.g. Whey Protein">
        </div>
        <div class="form-group">
          <label>Slug</label>
          <input name="slug" placeholder="auto from name">
        </div>
        <div class="form-group">
          <label>Tagline</label>
          <input name="tagline" placeholder="Build Muscle Faster">
        </div>
        <div class="form-group">
          <label>Image</label>
          <input type="file" name="image" accept="image/*">
        </div>
      </div>
      <div class="hs-add-toggles">
        <label class="hs-switch-inline"><span class="hs-switch"><input type="checkbox" name="show_in_hero"><span></span></span> Hero</label>
        <label class="hs-switch-inline"><span class="hs-switch"><input type="checkbox" name="show_on_home" checked><span></span></span> Shop Grid</label>
        <label class="hs-switch-inline"><span class="hs-switch"><input type="checkbox" name="show_as_section"><span></span></span> Product Row</label>
      </div>
      <div class="hs-add-actions">
        <button class="btn btn-primary" type="submit">Add category</button>
        <button class="btn btn-ghost" type="button" id="hsCancelAdd">Cancel</button>
      </div>
    </form>
  </div>

  <form method="post" enctype="multipart/form-data" class="hs-card" id="hsCatForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_categories">

    <div class="hs-card-head">
      <div>
        <div class="hs-card-title-row">
          <h3>Homepage categories</h3>
          <span class="hs-count"><?= (int) $catCount ?></span>
        </div>
        <p>Manage category images, taglines and homepage visibility.</p>
      </div>
      <button class="btn btn-primary hs-save" type="submit">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
        Save changes
      </button>
    </div>

    <div class="hs-table-wrap">
      <table class="hs-table">
        <thead>
          <tr>
            <th class="col-order">Order</th>
            <th>Category</th>
            <th>Tagline</th>
            <th class="col-tog">Hero</th>
            <th class="col-tog">Shop Grid</th>
            <th class="col-tog">Product Row</th>
            <th class="col-tog">Active</th>
            <th class="col-prod">Products</th>
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody id="hsCatBody">
          <?php foreach ($categories as $i => $c):
            $id = (int) $c['id'];
            $img = (string) ($c['image'] ?? '');
            $inputId = 'cat_img_' . $id;
            $glow = $glowCycles[$i % count($glowCycles)];
            $order = (int) ($c['sort_order'] ?: ($i + 1));
          ?>
            <tr draggable="true" data-id="<?= $id ?>">
              <td class="col-order">
                <input type="hidden" name="cat_id[]" value="<?= $id ?>">
                <input type="hidden" class="hs-sort-input" name="sort_order[<?= $id ?>]" value="<?= $order ?>">
                <span class="hs-drag" title="Drag to reorder" aria-hidden="true">⋮⋮</span>
                <span class="hs-order-num"><?= $i + 1 ?></span>
              </td>
              <td>
                <div class="hs-cat">
                  <label class="hs-thumb <?= e($glow) ?>" for="<?= e($inputId) ?>" title="Change image">
                    <?php if ($img !== ''): ?>
                      <img src="<?= e(product_image_url($img)) ?>" alt="" loading="lazy">
                    <?php else: ?>
                      <span class="hs-thumb-empty">+</span>
                    <?php endif; ?>
                    <span class="hs-thumb-edit" aria-hidden="true">
                      <svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                    <input id="<?= e($inputId) ?>" class="hs-file" type="file" name="image_<?= $id ?>" accept="image/*" data-premium-skip="1">
                  </label>
                  <div class="hs-cat-fields">
                    <input class="hs-name-input" name="name[<?= $id ?>]" value="<?= e($c['name']) ?>" required>
                    <input class="hs-slug-input" name="slug[<?= $id ?>]" value="<?= e($c['slug']) ?>" placeholder="slug">
                  </div>
                </div>
              </td>
              <td>
                <input class="hs-input" name="tagline[<?= $id ?>]" value="<?= e((string) ($c['tagline'] ?? '')) ?>" placeholder="Build Muscle Faster">
              </td>
              <td class="col-tog">
                <label class="hs-switch">
                  <input type="checkbox" name="show_in_hero[<?= $id ?>]" <?= !empty($c['show_in_hero']) ? 'checked' : '' ?>>
                  <span></span>
                </label>
              </td>
              <td class="col-tog">
                <label class="hs-switch">
                  <input type="checkbox" name="show_on_home[<?= $id ?>]" <?= !empty($c['show_on_home']) ? 'checked' : '' ?>>
                  <span></span>
                </label>
              </td>
              <td class="col-tog">
                <label class="hs-switch">
                  <input type="checkbox" name="show_as_section[<?= $id ?>]" <?= !empty($c['show_as_section']) ? 'checked' : '' ?>>
                  <span></span>
                </label>
              </td>
              <td class="col-tog">
                <label class="hs-switch is-green">
                  <input type="checkbox" name="is_active[<?= $id ?>]" <?= !empty($c['is_active']) ? 'checked' : '' ?>>
                  <span></span>
                </label>
              </td>
              <td class="col-prod"><?= (int) $c['product_count'] ?></td>
              <td class="col-actions">
                <button
                  class="hs-del-btn"
                  type="submit"
                  form="hsDeleteForm<?= $id ?>"
                  onclick="return confirm(<?= json_encode('Delete "' . $c['name'] . '"? Products stay, category is removed.', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>);"
                >Delete</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="hs-foot">Drag rows to reorder · Add new categories above · Delete removes the category only.</p>
  </form>

  <?php foreach ($categories as $c): $id = (int) $c['id']; ?>
  <form id="hsDeleteForm<?= $id ?>" method="post" hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_category">
    <input type="hidden" name="id" value="<?= $id ?>">
  </form>
  <?php endforeach; ?>

<?php elseif ($tab === 'deals'):
  $selectedDeal = null;
  foreach ($products as $p) {
      if (!empty($p['is_deal'])) {
          $selectedDeal = $p;
          break;
      }
  }
  $dealBgPreview = (string) ($deal['image'] ?? 'assets/images/banners/deals-panel-bg.jpg');
?>
  <form method="post" enctype="multipart/form-data" class="hs-card hs-deal-card" id="hsDealForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_deals">

    <div class="hs-card-head">
      <div>
        <div class="hs-card-title-row">
          <h3>Deals of the Week</h3>
          <span class="hs-pill <?= (!isset($deal['is_active']) || !empty($deal['is_active'])) ? 'is-on' : 'is-off' ?>">
            <?= (!isset($deal['is_active']) || !empty($deal['is_active'])) ? 'Live' : 'Hidden' ?>
          </span>
        </div>
        <p>Prime deal panel, countdown timer, and featured homepage product.</p>
      </div>
      <div class="hs-head-actions">
        <a class="hs-preview" href="<?= e(base_url('#deals')) ?>" target="_blank" rel="noopener">Preview section</a>
        <button class="btn btn-primary hs-save" type="submit">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
          Save changes
        </button>
      </div>
    </div>

    <div class="hs-deal-layout">
      <div class="hs-deal-main">
        <div class="hs-deal-panel">
          <div class="hs-deal-panel-head">
            <h4>Deal panel</h4>
            <label class="hs-switch-inline compact">
              <span class="hs-switch">
                <input type="checkbox" name="deal_is_active" <?= !isset($deal['is_active']) || !empty($deal['is_active']) ? 'checked' : '' ?>>
                <span></span>
              </span>
              Show on homepage
            </label>
          </div>

          <div class="hs-deal-fields">
            <div class="form-group">
              <label>Title</label>
              <input name="deal_title" value="<?= e($deal['title'] ?? 'Deals of the Week') ?>" required>
            </div>
            <div class="form-group">
              <label>Subtitle</label>
              <input name="deal_subtitle" value="<?= e($deal['subtitle'] ?? 'Limited-time savings on selected performance essentials.') ?>">
            </div>
            <div class="hs-deal-2col">
              <div class="form-group">
                <label>Ends at</label>
                <input type="datetime-local" name="deal_ends_at" required value="<?= e($deal ? date('Y-m-d\TH:i', strtotime((string) $deal['ends_at'])) : '') ?>">
              </div>
              <div class="form-group">
                <label>Button text</label>
                <input name="deal_button_text" value="<?= e($deal['button_text'] ?? 'Shop Deals') ?>">
              </div>
            </div>
            <div class="form-group">
              <label>Button link</label>
              <input name="deal_link_url" value="<?= e($deal['link_url'] ?? 'shop.php?deal=1') ?>" placeholder="shop.php?deal=1">
            </div>
          </div>

          <div class="hs-deal-bg-box">
            <div class="hs-deal-bg-copy">
              <strong>Background image</strong>
              <span>Shown on the left deals panel (tall crop). Prefer a portrait gym / lifestyle photo so the subject stays clear.</span>
            </div>
            <label class="hs-deal-bg-drop" for="dealBgInput">
              <img id="dealBgPreview" src="<?= e(product_image_url($dealBgPreview)) ?>" alt="">
              <span class="hs-deal-bg-overlay">
                <em>Change image</em>
              </span>
              <input id="dealBgInput" type="file" name="deal_image" accept="image/*" data-premium-skip="1">
            </label>
          </div>
        </div>
      </div>

      <aside class="hs-deal-side">
        <div class="hs-deal-selected" id="hsDealSelected">
          <?php if ($selectedDeal): ?>
            <div class="hs-deal-selected-badge"><i>🔥</i> Prime deal</div>
            <img src="<?= e(product_image_url($selectedDeal['image'] ?? null)) ?>" alt="">
            <div class="hs-deal-selected-copy">
              <strong><?= e($selectedDeal['name']) ?></strong>
              <span><?= e(money(active_price($selectedDeal))) ?></span>
            </div>
          <?php else: ?>
            <div class="hs-deal-selected-empty">Select a prime product below</div>
          <?php endif; ?>
        </div>

        <div class="hs-deal-picker">
          <div class="hs-deal-picker-head">
            <div>
              <h4>Prime deal product</h4>
              <p>Only one product is featured on the homepage.</p>
            </div>
            <input type="search" class="hs-deal-search" id="hsDealSearch" placeholder="Search products…" autocomplete="off">
          </div>
          <div class="hs-deal-list" id="hsDealList">
            <?php foreach ($products as $p):
              $pid = (int) $p['id'];
              $isSel = !empty($p['is_deal']);
              $pPrice = active_price($p);
              $pRegular = (float) ($p['regular_price'] ?? 0);
              $pDisc = discount_percent($pRegular, $pPrice);
            ?>
              <label class="hs-deal-item <?= $isSel ? 'is-selected' : '' ?>" data-name="<?= e(strtolower((string) $p['name'])) ?>">
                <input type="radio" name="deal_product_id" value="<?= $pid ?>" <?= $isSel ? 'checked' : '' ?>
                  data-name="<?= e($p['name']) ?>"
                  data-price="<?= e(money($pPrice)) ?>"
                  data-image="<?= e(product_image_url($p['image'] ?? null)) ?>"
                >
                <span class="hs-deal-radio" aria-hidden="true"></span>
                <img src="<?= e(product_image_url($p['image'] ?? null)) ?>" alt="">
                <span class="hs-deal-item-copy">
                  <strong><?= e($p['name']) ?></strong>
                  <em>
                    <?= e(money($pPrice)) ?>
                    <?php if ($pDisc > 0): ?><b><?= $pDisc ?>% OFF</b><?php endif; ?>
                  </em>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </aside>
    </div>
  </form>
  <script>
  (function () {
    var list = document.getElementById('hsDealList');
    var search = document.getElementById('hsDealSearch');
    var selected = document.getElementById('hsDealSelected');
    var bgInput = document.getElementById('dealBgInput');
    var bgPreview = document.getElementById('dealBgPreview');
    if (!list) return;

    function paintSelected(input) {
      if (!selected || !input) return;
      selected.innerHTML =
        '<div class="hs-deal-selected-badge"><i>🔥</i> Prime deal</div>' +
        '<img src="' + input.getAttribute('data-image') + '" alt="">' +
        '<div class="hs-deal-selected-copy"><strong></strong><span></span></div>';
      selected.querySelector('strong').textContent = input.getAttribute('data-name') || '';
      selected.querySelector('span').textContent = input.getAttribute('data-price') || '';
    }

    list.querySelectorAll('.hs-deal-item input').forEach(function (input) {
      input.addEventListener('change', function () {
        list.querySelectorAll('.hs-deal-item').forEach(function (row) { row.classList.remove('is-selected'); });
        var row = input.closest('.hs-deal-item');
        if (row) row.classList.add('is-selected');
        paintSelected(input);
      });
    });

    if (search) {
      search.addEventListener('input', function () {
        var q = (search.value || '').toLowerCase().trim();
        list.querySelectorAll('.hs-deal-item').forEach(function (row) {
          var name = row.getAttribute('data-name') || '';
          row.hidden = q !== '' && name.indexOf(q) === -1;
        });
      });
    }

    if (bgInput && bgPreview) {
      bgInput.addEventListener('change', function () {
        var file = bgInput.files && bgInput.files[0];
        if (!file) return;
        bgPreview.src = URL.createObjectURL(file);
      });
    }
  })();
  </script>

<?php else: ?>
  <form method="post" class="hs-card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_products">
    <div class="hs-card-head">
      <div>
        <div class="hs-card-title-row">
          <h3>Bestsellers</h3>
          <span class="hs-count"><?= (int) $bestCount ?></span>
        </div>
        <p>Products shown in the Best Sellers homepage section.</p>
      </div>
      <button class="btn btn-primary hs-save" type="submit">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
        Save changes
      </button>
    </div>
    <div class="hs-radio-list hs-check-list">
      <?php foreach ($products as $p): ?>
        <label class="hs-radio-row">
          <input type="checkbox" name="bestseller_products[]" value="<?= (int) $p['id'] ?>" <?= !empty($p['is_bestseller']) ? 'checked' : '' ?>>
          <img src="<?= e(product_image_url($p['image'] ?? null)) ?>" alt="">
          <span class="hs-radio-copy">
            <strong><?= e($p['name']) ?></strong>
            <em><?= e(money(active_price($p))) ?></em>
          </span>
        </label>
      <?php endforeach; ?>
    </div>
  </form>
<?php endif; ?>
</section>

<script>
(function () {
  var addForm = document.getElementById('hsAddForm');
  var toggleAdd = document.getElementById('hsToggleAdd');
  var cancelAdd = document.getElementById('hsCancelAdd');
  if (toggleAdd && addForm) {
    toggleAdd.addEventListener('click', function () {
      addForm.hidden = !addForm.hidden;
      toggleAdd.textContent = addForm.hidden ? '+ Add category' : 'Hide form';
    });
  }
  if (cancelAdd && addForm && toggleAdd) {
    cancelAdd.addEventListener('click', function () {
      addForm.hidden = true;
      toggleAdd.textContent = '+ Add category';
    });
  }

  var body = document.getElementById('hsCatBody');
  if (!body) return;
  var dragRow = null;

  function refreshOrder() {
    Array.prototype.forEach.call(body.querySelectorAll('tr'), function (row, i) {
      var num = row.querySelector('.hs-order-num');
      var sort = row.querySelector('.hs-sort-input');
      if (num) num.textContent = String(i + 1);
      if (sort) sort.value = String(i + 1);
    });
  }

  body.querySelectorAll('tr').forEach(function (row) {
    row.addEventListener('dragstart', function (e) {
      dragRow = row;
      row.classList.add('is-dragging');
      if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', row.getAttribute('data-id') || '');
      }
    });
    row.addEventListener('dragend', function () {
      row.classList.remove('is-dragging');
      body.querySelectorAll('tr').forEach(function (r) { r.classList.remove('drag-over'); });
      dragRow = null;
      refreshOrder();
    });
    row.addEventListener('dragover', function (e) {
      e.preventDefault();
      if (!dragRow || dragRow === row) return;
      row.classList.add('drag-over');
      var rect = row.getBoundingClientRect();
      var before = (e.clientY - rect.top) < rect.height / 2;
      body.insertBefore(dragRow, before ? row : row.nextSibling);
    });
    row.addEventListener('dragleave', function () {
      row.classList.remove('drag-over');
    });
  });

  body.querySelectorAll('.hs-file').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file || !file.type || file.type.indexOf('image/') !== 0) return;
      var thumb = input.closest('.hs-thumb');
      if (!thumb) return;
      var img = thumb.querySelector('img');
      var empty = thumb.querySelector('.hs-thumb-empty');
      var url = URL.createObjectURL(file);
      if (!img) {
        img = document.createElement('img');
        img.alt = '';
        thumb.insertBefore(img, thumb.firstChild);
      }
      img.src = url;
      if (empty) empty.remove();
    });
  });
})();
</script>
<?php
$content = ob_get_clean();
$pageTitle = 'Homepage Sections';
include __DIR__ . '/../includes/layout.php';
