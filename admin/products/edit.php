<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();
$id = (int) ($_GET['id'] ?? 0);
$product = $id ? Product::find($id) : null;
$brands = Brand::all(false);
$categories = $pdo->query('SELECT id, name, parent_id FROM categories ORDER BY parent_id IS NOT NULL, sort_order, name')->fetchAll();
$gallery = $id ? Product::images($id) : [];

if (is_post()) {
    require_csrf();

    if (isset($_POST['delete_gallery_id']) && $id) {
        $gid = (int) $_POST['delete_gallery_id'];
        $pdo->prepare('DELETE FROM product_images WHERE id = ? AND product_id = ?')->execute([$gid, $id]);
        flash('success', 'Gallery image removed.');
        redirect('admin/products/edit.php?id=' . $id);
    }

    $name = trim((string) $_POST['name']);
    $slug = trim((string) ($_POST['slug'] ?: slugify($name)));
    $data = [
        'brand_id' => (int) ($_POST['brand_id'] ?: 0) ?: null,
        'category_id' => (int) ($_POST['category_id'] ?: 0) ?: null,
        'name' => $name,
        'slug' => $slug,
        'sku' => trim((string) $_POST['sku']),
        'short_description' => trim((string) $_POST['short_description']),
        'description' => trim((string) $_POST['description']),
        'ingredients' => trim((string) $_POST['ingredients']),
        'nutrition_info' => trim((string) $_POST['nutrition_info']),
        'usage_info' => trim((string) $_POST['usage_info']),
        'specifications' => trim((string) $_POST['specifications']),
        'regular_price' => (float) $_POST['regular_price'],
        'sale_price' => $_POST['sale_price'] !== '' ? (float) $_POST['sale_price'] : null,
        'cost_price' => $_POST['cost_price'] !== '' ? (float) $_POST['cost_price'] : null,
        'stock' => (int) $_POST['stock'],
        'low_stock_threshold' => max(0, (int) ($_POST['low_stock_threshold'] ?? 5)),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_bestseller' => isset($_POST['is_bestseller']) ? 1 : 0,
        'is_new' => isset($_POST['is_new']) ? 1 : 0,
        'is_deal' => isset($_POST['is_deal']) ? 1 : 0,
        'is_visible' => isset($_POST['is_visible']) ? 1 : 0,
        'meta_title' => trim((string) $_POST['meta_title']),
        'meta_description' => trim((string) $_POST['meta_description']),
    ];

    $imagePath = $product['image'] ?? null;
    if (!empty($_FILES['image']['name'])) {
        $uploaded = safe_upload($_FILES['image'], 'products');
        if ($uploaded) {
            $imagePath = $uploaded;
        }
    }

    if ($id) {
        $pdo->prepare('UPDATE products SET brand_id=?, category_id=?, name=?, slug=?, sku=?, short_description=?, description=?, ingredients=?, nutrition_info=?, usage_info=?, specifications=?, regular_price=?, sale_price=?, cost_price=?, stock=?, low_stock_threshold=?, image=?, is_featured=?, is_bestseller=?, is_new=?, is_deal=?, is_visible=?, meta_title=?, meta_description=? WHERE id=?')
            ->execute([
                $data['brand_id'], $data['category_id'], $data['name'], $data['slug'], $data['sku'],
                $data['short_description'], $data['description'], $data['ingredients'], $data['nutrition_info'],
                $data['usage_info'], $data['specifications'], $data['regular_price'], $data['sale_price'],
                $data['cost_price'], $data['stock'], $data['low_stock_threshold'], $imagePath,
                $data['is_featured'], $data['is_bestseller'], $data['is_new'], $data['is_deal'], $data['is_visible'],
                $data['meta_title'], $data['meta_description'], $id,
            ]);
    } else {
        $pdo->prepare('INSERT INTO products (brand_id, category_id, name, slug, sku, short_description, description, ingredients, nutrition_info, usage_info, specifications, regular_price, sale_price, cost_price, stock, low_stock_threshold, image, is_featured, is_bestseller, is_new, is_deal, is_visible, meta_title, meta_description) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $data['brand_id'], $data['category_id'], $data['name'], $data['slug'], $data['sku'],
                $data['short_description'], $data['description'], $data['ingredients'], $data['nutrition_info'],
                $data['usage_info'], $data['specifications'], $data['regular_price'], $data['sale_price'],
                $data['cost_price'], $data['stock'], $data['low_stock_threshold'], $imagePath,
                $data['is_featured'], $data['is_bestseller'], $data['is_new'], $data['is_deal'], $data['is_visible'],
                $data['meta_title'], $data['meta_description'],
            ]);
        $id = (int) $pdo->lastInsertId();
    }

    if (!empty($_FILES['gallery']['name'][0])) {
        foreach ($_FILES['gallery']['name'] as $i => $nameFile) {
            if (!$nameFile) {
                continue;
            }
            $file = [
                'name' => $_FILES['gallery']['name'][$i],
                'type' => $_FILES['gallery']['type'][$i],
                'tmp_name' => $_FILES['gallery']['tmp_name'][$i],
                'error' => $_FILES['gallery']['error'][$i],
                'size' => $_FILES['gallery']['size'][$i],
            ];
            $path = safe_upload($file, 'products');
            if ($path) {
                $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text) VALUES (?,?,?)')
                    ->execute([$id, $path, $name]);
            }
        }
    }

    $pdo->prepare('DELETE FROM product_variants WHERE product_id = ?')->execute([$id]);
    $labels = $_POST['variant_label'] ?? [];
    foreach ($labels as $i => $label) {
        $label = trim((string) $label);
        if ($label === '') {
            continue;
        }
        $pdo->prepare('INSERT INTO product_variants (product_id, sku, label, flavor, size, regular_price, sale_price, stock, is_default, is_active) VALUES (?,?,?,?,?,?,?,?,?,1)')
            ->execute([
                $id,
                trim((string) ($_POST['variant_sku'][$i] ?? '')),
                $label,
                trim((string) ($_POST['variant_flavor'][$i] ?? '')),
                trim((string) ($_POST['variant_size'][$i] ?? '')),
                (float) ($_POST['variant_regular'][$i] ?? 0),
                ($_POST['variant_sale'][$i] ?? '') !== '' ? (float) $_POST['variant_sale'][$i] : null,
                (int) ($_POST['variant_stock'][$i] ?? 0),
                $i === 0 ? 1 : 0,
            ]);
    }

    flash('success', 'Product saved.');
    redirect('admin/products/edit.php?id=' . $id);
}

$product = $id ? Product::find($id) : [
    'name' => '', 'slug' => '', 'sku' => '', 'short_description' => '', 'description' => '',
    'ingredients' => '', 'nutrition_info' => '', 'usage_info' => '', 'specifications' => '',
    'regular_price' => 0, 'sale_price' => '', 'cost_price' => '', 'stock' => 0, 'low_stock_threshold' => 5,
    'brand_id' => null, 'category_id' => null,
    'is_featured' => 0, 'is_bestseller' => 0, 'is_new' => 0, 'is_deal' => 0, 'is_visible' => 1,
    'meta_title' => '', 'meta_description' => '', 'image' => null,
];
$variants = $id ? Product::variants($id) : [];
if (!$variants) {
    $variants = [['label' => '', 'sku' => '', 'flavor' => '', 'size' => '', 'regular_price' => '', 'sale_price' => '', 'stock' => '']];
}
$gallery = $id ? Product::images($id) : [];

$parentNames = [];
foreach ($categories as $c) {
    $parentNames[(int) $c['id']] = $c['name'];
}

ob_start();
?>
<div class="toolbar">
  <a class="btn btn-ghost" href="<?= e(admin_url('products/index.php')) ?>">← Back to products</a>
  <?php if ($id): ?>
    <a class="btn btn-ghost" href="<?= e(base_url('product.php?slug=' . urlencode((string) $product['slug']))) ?>" target="_blank" rel="noopener">View on store</a>
  <?php endif; ?>
</div>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="form-section">
    <h3>Basic info</h3>
    <div class="form-grid">
      <div class="form-group full"><label>Name</label><input name="name" required value="<?= e($product['name']) ?>"></div>
      <div class="form-group"><label>Slug</label><input name="slug" value="<?= e($product['slug'] ?? '') ?>"><div class="form-hint">Leave blank to auto-generate</div></div>
      <div class="form-group"><label>SKU</label><input name="sku" value="<?= e($product['sku'] ?? '') ?>"></div>
      <div class="form-group"><label>Brand</label>
        <select name="brand_id">
          <option value="">—</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= ((int) ($product['brand_id'] ?? 0) === (int) $b['id']) ? 'selected' : '' ?>><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Category</label>
        <select name="category_id">
          <option value="">—</option>
          <?php foreach ($categories as $c):
            $label = !empty($c['parent_id']) && isset($parentNames[(int) $c['parent_id']])
              ? $parentNames[(int) $c['parent_id']] . ' › ' . $c['name']
              : $c['name'];
          ?>
            <option value="<?= (int) $c['id'] ?>" <?= ((int) ($product['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group full"><label>Short Description</label><textarea name="short_description" class="js-editor" rows="3"><?= e($product['short_description'] ?? '') ?></textarea></div>
      <div class="form-group full"><label>Description</label><textarea name="description" class="js-editor" rows="8"><?= e($product['description'] ?? '') ?></textarea></div>
      <div class="form-group full"><label>Ingredients</label><textarea name="ingredients" class="js-editor" rows="5"><?= e($product['ingredients'] ?? '') ?></textarea></div>
      <div class="form-group full"><label>Nutrition Info</label><textarea name="nutrition_info" class="js-editor" rows="5"><?= e($product['nutrition_info'] ?? '') ?></textarea></div>
      <div class="form-group full"><label>Usage Info</label><textarea name="usage_info" class="js-editor" rows="5"><?= e($product['usage_info'] ?? '') ?></textarea></div>
      <div class="form-group full"><label>Specifications</label><textarea name="specifications" class="js-editor" rows="5"><?= e($product['specifications'] ?? '') ?></textarea></div>
    </div>
  </div>

  <div class="form-section">
    <h3>Pricing &amp; stock</h3>
    <div class="form-grid">
      <div class="form-group"><label>Regular Price (PKR)</label><input type="number" step="0.01" name="regular_price" value="<?= e((string) $product['regular_price']) ?>"></div>
      <div class="form-group"><label>Sale Price (PKR)</label><input type="number" step="0.01" name="sale_price" value="<?= e((string) ($product['sale_price'] ?? '')) ?>"></div>
      <div class="form-group"><label>Cost Price (PKR)</label><input type="number" step="0.01" name="cost_price" value="<?= e((string) ($product['cost_price'] ?? '')) ?>"></div>
      <div class="form-group"><label>Stock</label><input type="number" name="stock" value="<?= e((string) $product['stock']) ?>"></div>
      <div class="form-group"><label>Low stock threshold</label><input type="number" name="low_stock_threshold" min="0" value="<?= e((string) ($product['low_stock_threshold'] ?? 5)) ?>"></div>
    </div>
  </div>

  <div class="form-section">
    <h3>Media</h3>
    <div class="form-grid">
      <div class="form-group">
        <label>Main Image</label>
        <input type="file" name="image" accept="image/*">
        <?php if (!empty($product['image'])): ?>
          <img src="<?= e(product_image_url($product['image'])) ?>" alt="" style="width:96px;margin-top:.6rem;border-radius:10px;border:1px solid rgba(255,255,255,.08)">
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label>Add gallery images</label>
        <input type="file" name="gallery[]" accept="image/*" multiple>
      </div>
      <?php if ($gallery): ?>
        <div class="form-group full">
          <label>Gallery</label>
          <div class="gallery-grid">
            <?php foreach ($gallery as $g): ?>
              <div class="gallery-item">
                <img src="<?= e(product_image_url($g['image_path'])) ?>" alt="">
                <button class="btn btn-danger btn-sm g-del" type="submit" name="delete_gallery_id" value="<?= (int) $g['id'] ?>" onclick="return confirm('Remove this image?')">✕</button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="form-section">
    <h3>Variants</h3>
    <div id="variants">
      <?php foreach ($variants as $v): ?>
        <div class="form-grid" style="margin-bottom:.7rem;border:1px solid rgba(255,255,255,.06);padding:.85rem;border-radius:12px;background:#101010">
          <div class="form-group"><label>Label</label><input name="variant_label[]" value="<?= e($v['label'] ?? '') ?>" placeholder="2 lb / Chocolate"></div>
          <div class="form-group"><label>SKU</label><input name="variant_sku[]" value="<?= e($v['sku'] ?? '') ?>"></div>
          <div class="form-group"><label>Flavor</label><input name="variant_flavor[]" value="<?= e($v['flavor'] ?? '') ?>"></div>
          <div class="form-group"><label>Size</label><input name="variant_size[]" value="<?= e($v['size'] ?? '') ?>"></div>
          <div class="form-group"><label>Regular</label><input type="number" step="0.01" name="variant_regular[]" value="<?= e((string) ($v['regular_price'] ?? '')) ?>"></div>
          <div class="form-group"><label>Sale</label><input type="number" step="0.01" name="variant_sale[]" value="<?= e((string) ($v['sale_price'] ?? '')) ?>"></div>
          <div class="form-group"><label>Stock</label><input type="number" name="variant_stock[]" value="<?= e((string) ($v['stock'] ?? '')) ?>"></div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="btn btn-ghost" type="button" onclick="addVariant()">Add Variant Row</button>
  </div>

  <div class="form-section">
    <h3>SEO &amp; flags</h3>
    <div class="form-grid">
      <div class="form-group full"><label>SEO Title</label><input name="meta_title" value="<?= e($product['meta_title'] ?? '') ?>"></div>
      <div class="form-group full"><label>SEO Description</label><textarea name="meta_description" rows="2"><?= e($product['meta_description'] ?? '') ?></textarea></div>
      <div class="form-group full">
        <div class="checkbox-row">
          <label><input type="checkbox" name="is_featured" <?= !empty($product['is_featured']) ? 'checked' : '' ?>> Featured</label>
          <label><input type="checkbox" name="is_bestseller" <?= !empty($product['is_bestseller']) ? 'checked' : '' ?>> Bestseller</label>
          <label><input type="checkbox" name="is_new" <?= !empty($product['is_new']) ? 'checked' : '' ?>> New</label>
          <label><input type="checkbox" name="is_deal" <?= !empty($product['is_deal']) ? 'checked' : '' ?>> Deal</label>
          <label><input type="checkbox" name="is_visible" <?= !isset($product['is_visible']) || $product['is_visible'] ? 'checked' : '' ?>> Visible</label>
        </div>
      </div>
    </div>
  </div>

  <button class="btn btn-primary" type="submit">Save Product</button>
</form>
<script>
function addVariant(){
  const wrap=document.getElementById('variants');
  const div=document.createElement('div');
  div.className='form-grid';
  div.style.cssText='margin-bottom:.7rem;border:1px solid rgba(255,255,255,.06);padding:.85rem;border-radius:12px;background:#101010';
  div.innerHTML=`<div class="form-group"><label>Label</label><input name="variant_label[]"></div><div class="form-group"><label>SKU</label><input name="variant_sku[]"></div><div class="form-group"><label>Flavor</label><input name="variant_flavor[]"></div><div class="form-group"><label>Size</label><input name="variant_size[]"></div><div class="form-group"><label>Regular</label><input type="number" step="0.01" name="variant_regular[]"></div><div class="form-group"><label>Sale</label><input type="number" step="0.01" name="variant_sale[]"></div><div class="form-group"><label>Stock</label><input type="number" name="variant_stock[]"></div>`;
  wrap.appendChild(div);
}
</script>
<?php
$content = ob_get_clean();
$pageTitle = $id ? 'Edit Product' : 'Add Product';
include __DIR__ . '/../includes/layout.php';
