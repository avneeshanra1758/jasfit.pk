<?php
declare(strict_types=1);
require __DIR__ . '/../includes/auth.php';
$pdo = Database::connection();

$keys = [
    'store_name', 'store_tagline', 'store_email', 'store_phone', 'store_whatsapp', 'store_address', 'store_country',
    'currency', 'currency_symbol', 'tax_percent', 'shipping_fee', 'free_shipping_threshold',
    'announcement_text', 'hero_heading', 'hero_text', 'hero_btn1_text', 'hero_btn1_link', 'hero_btn2_text', 'hero_btn2_link', 'hero_image',
    'footer_about', 'facebook_url', 'instagram_url', 'youtube_url', 'twitter_url',
    'payment_cod', 'payment_upi', 'payment_razorpay', 'payment_bank', 'bank_details', 'upi_id',
    'razorpay_key_id', 'razorpay_key_secret',
    'seo_default_title', 'seo_default_description', 'logo_path', 'favicon_path',
];

$paymentToggles = ['payment_cod', 'payment_upi', 'payment_razorpay', 'payment_bank'];

if (is_post()) {
    require_csrf();

    $existingSecret = (string) (setting('razorpay_key_secret', '') ?: '');
    foreach ($keys as $key) {
        if (in_array($key, $paymentToggles, true)) {
            $value = isset($_POST[$key]) ? '1' : '0';
        } elseif ($key === 'razorpay_key_secret') {
            $posted = trim((string) ($_POST[$key] ?? ''));
            if ($posted === '' || $posted === '********') {
                $value = $existingSecret;
            } else {
                $value = $posted;
            }
        } else {
            if (!array_key_exists($key, $_POST)) {
                continue;
            }
            $value = (string) ($_POST[$key] ?? '');
        }
        $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')
            ->execute([$key, $value]);
    }

    if (!empty($_FILES['logo']['name'])) {
        $logo = safe_upload($_FILES['logo'], 'banners');
        if ($logo) {
            $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES ("logo_path",?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')
                ->execute([$logo]);
        }
    }
    if (!empty($_FILES['favicon']['name'])) {
        $fav = safe_upload($_FILES['favicon'], 'banners');
        if ($fav) {
            $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES ("favicon_path",?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')
                ->execute([$fav]);
        }
    }
    if (!empty($_FILES['hero_upload']['name'])) {
        $hero = safe_upload($_FILES['hero_upload'], 'banners');
        if ($hero) {
            $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES ("hero_image",?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')
                ->execute([$hero]);
        }
    }

    flash('success', 'Settings saved.');
    $tab = preg_replace('/[^a-z]/', '', (string) ($_POST['active_tab'] ?? 'store')) ?: 'store';
    redirect('admin/settings/index.php?tab=' . $tab);
}

$settings = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM website_settings') as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$get = static fn(string $k, string $d = '') => e($settings[$k] ?? $d);
$checked = static fn(string $k, string $d = '0') => (($settings[$k] ?? $d) === '1') ? 'checked' : '';

$tab = preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? 'store')) ?: 'store';
$keyId = trim((string) ($settings['razorpay_key_id'] ?? '')) ?: trim((string) app_config('razorpay_key_id', ''));
$secretSet = trim((string) ($settings['razorpay_key_secret'] ?? '')) !== '' || trim((string) app_config('razorpay_key_secret', '')) !== '';
$rzEnabled = ($settings['payment_razorpay'] ?? '0') === '1';
$rzStatus = !$rzEnabled ? ['warn', 'Disabled'] : ($keyId && $secretSet ? ['ok', 'Ready on checkout'] : ['bad', 'Missing keys']);

ob_start();
?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="active_tab" id="activeTab" value="<?= e($tab) ?>">

  <div class="settings-tabs" role="tablist">
    <?php
    $tabs = [
        'store' => 'Store',
        'shipping' => 'Shipping & Tax',
        'homepage' => 'Homepage',
        'payments' => 'Payments',
        'seo' => 'SEO & Branding',
    ];
    foreach ($tabs as $id => $label):
    ?>
      <button type="button" class="tab-btn <?= $tab === $id ? 'active' : '' ?>" data-tab="<?= e($id) ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="tab-panel <?= $tab === 'store' ? 'active' : '' ?>" data-panel="store">
    <div class="panel">
      <h3>Store details</h3>
      <div class="form-grid">
        <div class="form-group"><label>Store Name</label><input name="store_name" value="<?= $get('store_name', 'JASFIT') ?>"></div>
        <div class="form-group"><label>Tagline</label><input name="store_tagline" value="<?= $get('store_tagline') ?>"></div>
        <div class="form-group"><label>Email</label><input name="store_email" value="<?= $get('store_email') ?>"></div>
        <div class="form-group"><label>Phone</label><input name="store_phone" value="<?= $get('store_phone', '+92 300 1234567') ?>"></div>
        <div class="form-group"><label>WhatsApp</label><input name="store_whatsapp" value="<?= $get('store_whatsapp', '+923001234567') ?>"></div>
        <div class="form-group"><label>Address</label><input name="store_address" value="<?= $get('store_address', 'Shop 12, MM Alam Road, Gulberg III, Lahore, Pakistan') ?>"></div>
        <div class="form-group"><label>Country</label><input name="store_country" value="<?= $get('store_country', 'Pakistan') ?>"></div>
        <div class="form-group"><label>Currency</label><input name="currency" value="<?= $get('currency', 'PKR') ?>"></div>
        <div class="form-group"><label>Currency Symbol</label><input name="currency_symbol" value="<?= $get('currency_symbol', 'PKR') ?>"></div>
        <div class="form-group full"><label>Footer About</label><textarea name="footer_about" class="js-editor" rows="4"><?= $get('footer_about') ?></textarea></div>
        <div class="form-group"><label>Instagram</label><input name="instagram_url" value="<?= $get('instagram_url') ?>"></div>
        <div class="form-group"><label>Facebook</label><input name="facebook_url" value="<?= $get('facebook_url') ?>"></div>
        <div class="form-group"><label>YouTube</label><input name="youtube_url" value="<?= $get('youtube_url') ?>"></div>
        <div class="form-group"><label>Twitter/X</label><input name="twitter_url" value="<?= $get('twitter_url') ?>"></div>
      </div>
    </div>
  </div>

  <div class="tab-panel <?= $tab === 'shipping' ? 'active' : '' ?>" data-panel="shipping">
    <div class="panel">
      <h3>Shipping &amp; tax</h3>
      <div class="form-grid">
        <div class="form-group"><label>Tax %</label><input name="tax_percent" value="<?= $get('tax_percent', '0') ?>"></div>
        <div class="form-group"><label>Shipping Fee (PKR)</label><input name="shipping_fee" value="<?= $get('shipping_fee', '250') ?>"></div>
        <div class="form-group"><label>Free Shipping Threshold (PKR)</label><input name="free_shipping_threshold" value="<?= $get('free_shipping_threshold', '4999') ?>"></div>
      </div>
    </div>
  </div>

  <div class="tab-panel <?= $tab === 'homepage' ? 'active' : '' ?>" data-panel="homepage">
    <div class="panel">
      <h3>Homepage content</h3>
      <div class="form-grid">
        <div class="form-group full"><label>Announcement Bar</label><input name="announcement_text" value="<?= $get('announcement_text') ?>"></div>
        <div class="form-group full"><label>Hero Heading</label><input name="hero_heading" value="<?= $get('hero_heading') ?>"></div>
        <div class="form-group full"><label>Hero Text</label><textarea name="hero_text" class="js-editor" rows="3"><?= $get('hero_text') ?></textarea></div>
        <div class="form-group"><label>Hero Button 1 Text</label><input name="hero_btn1_text" value="<?= $get('hero_btn1_text') ?>"></div>
        <div class="form-group"><label>Hero Button 1 Link</label><input name="hero_btn1_link" value="<?= $get('hero_btn1_link') ?>"></div>
        <div class="form-group"><label>Hero Button 2 Text</label><input name="hero_btn2_text" value="<?= $get('hero_btn2_text') ?>"></div>
        <div class="form-group"><label>Hero Button 2 Link</label><input name="hero_btn2_link" value="<?= $get('hero_btn2_link') ?>"></div>
        <div class="form-group"><label>Hero Image Path</label><input name="hero_image" value="<?= $get('hero_image') ?>"></div>
        <div class="form-group"><label>Upload Hero Image</label><input type="file" name="hero_upload" accept="image/*"></div>
      </div>
    </div>
  </div>

  <div class="tab-panel <?= $tab === 'payments' ? 'active' : '' ?>" data-panel="payments">
    <div class="panel">
      <div class="panel-head">
        <h3>Payment methods</h3>
        <span class="status-pill <?= e($rzStatus[0]) ?>">Razorpay: <?= e($rzStatus[1]) ?></span>
      </div>
      <p class="muted" style="margin-bottom:1rem">Checkout pe jo methods ON honge wahi customers ko dikhenge. COD turant order place karta hai; Razorpay online payment leta hai.</p>
      <div class="pay-grid">
        <label class="pay-card <?= ($settings['payment_cod'] ?? '1') === '1' ? 'on' : '' ?>">
          <div class="pay-top">
            <strong>Cash on Delivery</strong>
            <span class="switch"><input type="checkbox" name="payment_cod" <?= $checked('payment_cod', '1') ?>><span class="slider"></span></span>
          </div>
          <span class="muted">Delivery pe cash collect. No API needed.</span>
        </label>
        <label class="pay-card <?= ($settings['payment_upi'] ?? '1') === '1' ? 'on' : '' ?>">
          <div class="pay-top">
            <strong>JazzCash / EasyPaisa</strong>
            <span class="switch"><input type="checkbox" name="payment_upi" <?= $checked('payment_upi', '1') ?>><span class="slider"></span></span>
          </div>
          <span class="muted">Customer JazzCash/EasyPaisa se pay karke reference share kare.</span>
        </label>
        <label class="pay-card <?= ($settings['payment_bank'] ?? '1') === '1' ? 'on' : '' ?>">
          <div class="pay-top">
            <strong>Bank Transfer</strong>
            <span class="switch"><input type="checkbox" name="payment_bank" <?= $checked('payment_bank', '1') ?>><span class="slider"></span></span>
          </div>
          <span class="muted">HBL / bank details checkout pe dikhao.</span>
        </label>
        <label class="pay-card <?= $rzEnabled ? 'on' : '' ?>">
          <div class="pay-top">
            <strong>Online gateway</strong>
            <span class="switch"><input type="checkbox" name="payment_razorpay" <?= $checked('payment_razorpay', '0') ?>><span class="slider"></span></span>
          </div>
          <span class="muted">Cards · JazzCash · Netbanking · Wallets</span>
        </label>
      </div>

      <div class="form-grid" style="margin-top:1rem">
        <div class="form-group"><label>JazzCash / EasyPaisa ID (checkout)</label><input name="upi_id" value="<?= $get('upi_id') ?>" placeholder="jsfit@jazzcash"></div>
        <div class="form-group full"><label>Bank Details</label><textarea name="bank_details" rows="4"><?= $get('bank_details') ?></textarea></div>
      </div>
    </div>

    <div class="panel" style="margin-top:1rem">
      <h3>Razorpay API setup</h3>
      <div class="setup-steps">
        <div class="setup-step"><span>1</span><div><strong>Razorpay account</strong><p class="muted">dashboard.razorpay.com pe login / signup karo (Test mode se start karo).</p></div></div>
        <div class="setup-step"><span>2</span><div><strong>API Keys copy</strong><p class="muted">Settings → API Keys → Generate / reveal Key ID + Key Secret.</p></div></div>
        <div class="setup-step"><span>3</span><div><strong>Yahan paste + Save</strong><p class="muted">Neeche fields mein paste karo, Razorpay toggle ON rakho, Save Settings dabao.</p></div></div>
        <div class="setup-step"><span>4</span><div><strong>Checkout test</strong><p class="muted">Store pe product cart → Checkout → Pay Online. Test cards Razorpay docs mein milengi.</p></div></div>
      </div>

      <div class="form-grid" style="margin-top:1.1rem">
        <div class="form-group">
          <label>Key ID</label>
          <input name="razorpay_key_id" value="<?= e($settings['razorpay_key_id'] ?? '') ?>" placeholder="rzp_test_xxxxxxxx" autocomplete="off">
        </div>
        <div class="form-group">
          <label>Key Secret</label>
          <input name="razorpay_key_secret" type="password" value="<?= !empty($settings['razorpay_key_secret']) ? '********' : '' ?>" placeholder="<?= $secretSet ? 'Saved — leave blank to keep' : 'Enter Key Secret' ?>" autocomplete="new-password">
        </div>
        <div class="form-group full">
          <label>Webhook URL (optional, Razorpay Dashboard → Webhooks)</label>
          <input type="text" readonly value="<?= e(base_url('api/razorpay-webhook.php')) ?>" onclick="this.select()">
          <div class="form-hint">Events: payment.captured, payment.failed. Webhook secret optional — `.env` mein `RAZORPAY_WEBHOOK_SECRET` set kar sakte ho.</div>
        </div>
      </div>

      <div class="alert alert-info" style="margin-top:1rem">
        Status:
        <?php if ($rzEnabled && $keyId && $secretSet): ?>
          Online payments ready — checkout pe “Pay Online (Razorpay)” dikhega.
        <?php elseif ($rzEnabled): ?>
          Razorpay ON hai lekin keys missing hain — Key ID + Secret save karo.
        <?php else: ?>
          Razorpay currently disabled. Toggle ON karke keys add karo.
        <?php endif; ?>
        <?php if ($keyId && empty($settings['razorpay_key_id'])): ?>
          <br>Note: abhi `.env` fallback keys use ho rahi hain.
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="tab-panel <?= $tab === 'seo' ? 'active' : '' ?>" data-panel="seo">
    <div class="panel">
      <h3>SEO &amp; branding</h3>
      <div class="form-grid">
        <div class="form-group full"><label>SEO Title</label><input name="seo_default_title" value="<?= $get('seo_default_title') ?>"></div>
        <div class="form-group full"><label>SEO Description</label><textarea name="seo_default_description" rows="2"><?= $get('seo_default_description') ?></textarea></div>
        <div class="form-group"><label>Logo Path</label><input name="logo_path" value="<?= $get('logo_path', 'logo.png') ?>"></div>
        <div class="form-group"><label>Upload New Logo</label><input type="file" name="logo" accept="image/*"></div>
        <div class="form-group"><label>Favicon Path</label><input name="favicon_path" value="<?= $get('favicon_path', 'logo.png') ?>"></div>
        <div class="form-group"><label>Upload Favicon</label><input type="file" name="favicon" accept="image/*"></div>
      </div>
    </div>
  </div>

  <div style="margin-top:1rem">
    <button class="btn btn-primary" type="submit">Save Settings</button>
  </div>
</form>
<script>
(function () {
  var buttons = document.querySelectorAll('.tab-btn');
  var panels = document.querySelectorAll('.tab-panel');
  var active = document.getElementById('activeTab');
  function show(id) {
    buttons.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-tab') === id); });
    panels.forEach(function (p) { p.classList.toggle('active', p.getAttribute('data-panel') === id); });
    if (active) active.value = id;
    if (history.replaceState) {
      var url = new URL(window.location.href);
      url.searchParams.set('tab', id);
      history.replaceState({}, '', url.toString());
    }
    if (window.JSFIT_initEditors) window.JSFIT_initEditors();
  }
  buttons.forEach(function (b) {
    b.addEventListener('click', function () { show(b.getAttribute('data-tab')); });
  });
  document.querySelectorAll('.pay-card input[type=checkbox]').forEach(function (cb) {
    cb.addEventListener('change', function () {
      cb.closest('.pay-card').classList.toggle('on', cb.checked);
    });
  });
})();
</script>
<?php
$content = ob_get_clean();
$pageTitle = 'Settings';
include __DIR__ . '/../includes/layout.php';
