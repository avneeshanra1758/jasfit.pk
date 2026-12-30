<?php
$initial = strtoupper(substr((string) ($customer['name'] ?? 'J'), 0, 1));
$nav = [
    'profile' => ['Profile', 'fa-user'],
    'orders' => ['Orders', 'fa-box'],
    'addresses' => ['Addresses', 'fa-location-dot'],
];
$statusClass = static function (string $status): string {
    return match ($status) {
        'delivered' => 'ok',
        'shipped', 'processing', 'confirmed' => 'info',
        'cancelled', 'refunded' => 'bad',
        default => 'wait',
    };
};
?>
<section class="account-hero">
  <div class="account-hero-bg" aria-hidden="true"></div>
  <div class="container account-hero-inner">
    <p class="account-kicker">Member area</p>
    <h1>
      <span>Hello,</span>
      <strong><?= e(explode(' ', trim((string) $customer['name']))[0] ?: 'Athlete') ?></strong>
    </h1>
    <p class="account-lead">Manage your profile, track orders, and keep delivery details ready for faster checkout.</p>
    <div class="account-stats">
      <div class="account-stat">
        <strong><?= count($orders) ?></strong>
        <span>Total orders</span>
      </div>
      <div class="account-stat">
        <strong><?= (int) $openOrders ?></strong>
        <span>In progress</span>
      </div>
      <div class="account-stat">
        <strong><?= (int) $deliveredOrders ?></strong>
        <span>Delivered</span>
      </div>
      <div class="account-stat">
        <strong><?= (int) $wishlistCount ?></strong>
        <span>Wishlist</span>
      </div>
    </div>
  </div>
</section>

<section class="container account-layout">
  <aside class="account-side">
    <div class="account-profile-card">
      <div class="account-avatar" aria-hidden="true"><?= e($initial) ?></div>
      <div class="account-profile-meta">
        <strong><?= e($customer['name']) ?></strong>
        <span><?= e($customer['email']) ?></span>
        <?php if (!empty($customer['phone'])): ?>
          <span><?= e($customer['phone']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <nav class="account-nav" aria-label="Account sections">
      <?php foreach ($nav as $key => [$label, $icon]): ?>
        <a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= e(base_url('account.php?tab=' . $key)) ?>">
          <i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i>
          <span><?= e($label) ?></span>
          <?php if ($key === 'orders' && count($orders) > 0): ?>
            <em><?= count($orders) ?></em>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a href="<?= e(base_url('wishlist.php')) ?>">
        <i class="fa-solid fa-heart" aria-hidden="true"></i>
        <span>Wishlist</span>
        <?php if ($wishlistCount > 0): ?><em><?= (int) $wishlistCount ?></em><?php endif; ?>
      </a>
      <a href="<?= e(base_url('shop.php')) ?>">
        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
        <span>Continue shopping</span>
      </a>
      <a class="account-nav-logout" href="<?= e(base_url('logout.php')) ?>">
        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
        <span>Logout</span>
      </a>
    </nav>
  </aside>

  <div class="account-main">
    <?php if ($tab === 'orders'): ?>
      <section class="account-panel">
        <header class="account-panel-head">
          <div>
            <p class="account-step-label">Orders</p>
            <h2>Order history</h2>
          </div>
          <a class="btn btn-dark btn-sm" href="<?= e(base_url('shop.php')) ?>">Shop more</a>
        </header>

        <?php if (!$orders): ?>
          <div class="account-empty">
            <i class="fa-solid fa-box-open" aria-hidden="true"></i>
            <h3>No orders yet</h3>
            <p>When you place an order, tracking and details will show up here.</p>
            <a class="btn btn-primary" href="<?= e(base_url('shop.php')) ?>">Browse products</a>
          </div>
        <?php else: ?>
          <div class="account-order-list">
            <?php foreach ($orders as $order): ?>
              <?php
                $st = (string) ($order['status'] ?? 'pending');
                $pay = (string) ($order['payment_status'] ?? '');
              ?>
              <article class="account-order-card">
                <div class="account-order-top">
                  <div>
                    <strong><?= e($order['order_number']) ?></strong>
                    <span class="account-order-date"><?= e(date('d M Y · h:i A', strtotime((string) $order['created_at']))) ?></span>
                  </div>
                  <div class="account-order-total"><?= e(money((float) $order['total'])) ?></div>
                </div>
                <div class="account-order-meta">
                  <span class="account-pill <?= e($statusClass($st)) ?>"><?= e(ucfirst($st)) ?></span>
                  <span class="account-pill soft"><?= e(strtoupper((string) ($order['payment_method'] ?? '—'))) ?></span>
                  <span class="account-pill soft"><?= e(ucfirst($pay ?: 'pending')) ?></span>
                </div>
                <div class="account-order-actions">
                  <a class="btn btn-dark btn-sm" href="<?= e(base_url('order.php?id=' . (int) $order['id'])) ?>">
                    Track / Details <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'addresses'): ?>
      <section class="account-panel">
        <header class="account-panel-head">
          <div>
            <p class="account-step-label">Delivery</p>
            <h2>Saved addresses</h2>
          </div>
        </header>

        <?php if (!$addresses): ?>
          <div class="account-empty">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            <h3>No saved addresses</h3>
            <p>Addresses are saved automatically after your first successful checkout.</p>
            <a class="btn btn-primary" href="<?= e(base_url('checkout.php')) ?>">Go to checkout</a>
          </div>
        <?php else: ?>
          <div class="account-address-grid">
            <?php foreach ($addresses as $addr): ?>
              <article class="account-address-card<?= !empty($addr['is_default']) ? ' is-default' : '' ?>">
                <?php if (!empty($addr['is_default'])): ?>
                  <span class="account-default-badge">Default</span>
                <?php endif; ?>
                <strong><?= e($addr['full_name']) ?></strong>
                <p>
                  <?= e($addr['address_line1']) ?><br>
                  <?= e($addr['city']) ?>, <?= e($addr['state']) ?> <?= e($addr['pincode']) ?><br>
                  <?= e($addr['country']) ?>
                </p>
                <span class="account-address-phone"><i class="fa-solid fa-phone" aria-hidden="true"></i> <?= e($addr['phone']) ?></span>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    <?php else: ?>
      <section class="account-panel">
        <header class="account-panel-head">
          <div>
            <p class="account-step-label">Profile</p>
            <h2>Account details</h2>
          </div>
        </header>

        <form method="post" class="account-form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="profile">
          <div class="form-grid">
            <div class="form-group">
              <label for="acc-name">Full Name</label>
              <input class="form-control" id="acc-name" name="name" value="<?= e($customer['name']) ?>" required autocomplete="name">
            </div>
            <div class="form-group">
              <label for="acc-email">Email</label>
              <input class="form-control" id="acc-email" type="email" value="<?= e($customer['email']) ?>" disabled>
              <small class="account-field-note">Email can’t be changed here.</small>
            </div>
            <div class="form-group">
              <label for="acc-phone">Phone</label>
              <input class="form-control" id="acc-phone" name="phone" value="<?= e($customer['phone'] ?? '') ?>" autocomplete="tel" placeholder="+92 300 1234567">
            </div>
            <div class="form-group">
              <label>Country</label>
              <input class="form-control" value="<?= e(store_country()) ?>" disabled>
            </div>
          </div>
          <div class="account-form-actions">
            <button class="btn btn-primary" type="submit">Save changes</button>
            <a class="btn btn-dark" href="<?= e(base_url('shop.php')) ?>">Back to shop</a>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </div>
</section>
