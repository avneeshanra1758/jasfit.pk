<?php
declare(strict_types=1);
$admin = current_admin();
$phpSelf = str_replace('\\', '/', (string) ($_SERVER['PHP_SELF'] ?? ''));

$menuGroups = [
    'Overview' => [
        ['href' => 'index.php', 'label' => 'Dashboard', 'icon' => '▣'],
    ],
    'Catalog' => [
        ['href' => 'products/index.php', 'label' => 'Products', 'icon' => '◈'],
        ['href' => 'categories/index.php', 'label' => 'Categories', 'icon' => '▤'],
        ['href' => 'brands/index.php', 'label' => 'Brands', 'icon' => '◎'],
        ['href' => 'inventory/index.php', 'label' => 'Inventory', 'icon' => '▦'],
    ],
    'Commerce' => [
        ['href' => 'orders/index.php', 'label' => 'Orders', 'icon' => '◉'],
        ['href' => 'customers/index.php', 'label' => 'Customers', 'icon' => '☺'],
        ['href' => 'coupons/index.php', 'label' => 'Coupons', 'icon' => '%'],
        ['href' => 'reviews/index.php', 'label' => 'Reviews', 'icon' => '★'],
    ],
    'Content' => [
        ['href' => 'homepage/index.php', 'label' => 'Homepage', 'icon' => '⌂'],
        ['href' => 'banners/index.php', 'label' => 'Banners', 'icon' => '▭'],
        ['href' => 'content/index.php', 'label' => 'Pages & Content', 'icon' => '¶'],
        ['href' => 'newsletter/index.php', 'label' => 'Newsletter', 'icon' => '✉'],
    ],
    'System' => [
        ['href' => 'settings/index.php', 'label' => 'Settings', 'icon' => '⚙'],
    ],
];

$logoSrc = is_file(__DIR__ . '/../../assets/images/jsfit-logo.png')
    ? 'assets/images/jsfit-logo.png'
    : setting('logo_path', 'logo.png');
$adminInitial = strtoupper(substr((string) ($admin['name'] ?? 'A'), 0, 1));
$pageTitle = $pageTitle ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> · JASFIT Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
  <?php
    $adminCss = __DIR__ . '/../assets/css/admin.css';
    $adminCssVer = is_file($adminCss) ? (string) filemtime($adminCss) : (string) time();
  ?>
  <link rel="stylesheet" href="<?= e(base_url('admin/assets/css/admin.css')) ?>?v=<?= e($adminCssVer) ?>">
</head>
<body>
<div class="sidebar-backdrop" id="adminBackdrop" hidden></div>
<div class="admin-shell">
  <aside class="sidebar" id="adminSidebar">
    <div class="sidebar-brand">
      <img src="<?= e(base_url($logoSrc)) ?>" alt="JASFIT">
      <div class="sidebar-brand-copy">
        <strong>Admin</strong>
        <span>Control Center</span>
      </div>
    </div>
    <nav>
      <?php foreach ($menuGroups as $group => $items): ?>
        <div class="nav-group">
          <span class="nav-group-label"><?= e($group) ?></span>
          <?php foreach ($items as $item):
            $active = admin_nav_active($item['href'], $phpSelf);
          ?>
            <a class="<?= $active ? 'active' : '' ?>" href="<?= e(admin_url($item['href'])) ?>">
              <span class="nav-ico" aria-hidden="true"><?= e($item['icon']) ?></span>
              <?= e($item['label']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <div class="sidebar-foot">
        <a href="<?= e(base_url()) ?>" target="_blank" rel="noopener">
          <span class="nav-ico" aria-hidden="true">↗</span> View Store
        </a>
        <a href="<?= e(admin_url('logout.php')) ?>">
          <span class="nav-ico" aria-hidden="true">⎋</span> Logout
        </a>
      </div>
    </nav>
  </aside>
  <main class="content">
    <div class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-toggle" id="adminMenuToggle" aria-label="Open menu">☰</button>
        <div>
          <h1><?= e($pageTitle) ?></h1>
          <div class="breadcrumb">
            <a href="<?= e(admin_url('index.php')) ?>">Admin</a>
            <span>/</span>
            <span><?= e($pageTitle) ?></span>
          </div>
        </div>
      </div>
      <div class="topbar-right">
        <span class="hide-sm"><?= e(date('d M Y · H:i')) ?></span>
        <div class="admin-chip" title="<?= e($admin['email'] ?? '') ?>">
          <span class="avatar"><?= e($adminInitial) ?></span>
          <span class="hide-sm"><?= e($admin['name'] ?? 'Admin') ?></span>
        </div>
      </div>
    </div>
    <div class="page-body">
      <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($msg = flash('error')): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>
      <?= $content ?? '' ?>
    </div>
  </main>
</div>
<script>
(function () {
  var toggle = document.getElementById('adminMenuToggle');
  var backdrop = document.getElementById('adminBackdrop');
  function closeNav() {
    document.body.classList.remove('admin-nav-open');
    if (backdrop) backdrop.hidden = true;
  }
  function openNav() {
    document.body.classList.add('admin-nav-open');
    if (backdrop) backdrop.hidden = false;
  }
  if (toggle) {
    toggle.addEventListener('click', function () {
      if (document.body.classList.contains('admin-nav-open')) closeNav();
      else openNav();
    });
  }
  if (backdrop) backdrop.addEventListener('click', closeNav);
})();
</script>
<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<?php
  $ckJs = __DIR__ . '/../assets/js/ckeditor-init.js';
  $ckVer = is_file($ckJs) ? (string) filemtime($ckJs) : (string) time();
  $fuJs = __DIR__ . '/../assets/js/file-upload.js';
  $fuVer = is_file($fuJs) ? (string) filemtime($fuJs) : (string) time();
?>
<script src="<?= e(base_url('admin/assets/js/ckeditor-init.js')) ?>?v=<?= e($ckVer) ?>"></script>
<script src="<?= e(base_url('admin/assets/js/file-upload.js')) ?>?v=<?= e($fuVer) ?>"></script>
</body>
</html>
