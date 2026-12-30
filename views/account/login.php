<?php
$redirectTo = $redirectTo ?? 'account.php';
$forCheckout = !empty($forCheckout);
$cartSummary = $cartSummary ?? null;
?>
<section class="auth-hero">
  <div class="auth-hero-bg" aria-hidden="true"></div>
  <div class="container auth-hero-inner">
    <p class="auth-kicker"><?= $forCheckout ? 'Almost there' : 'Welcome back' ?></p>
    <h1>
      <span><?= $forCheckout ? 'Login to' : 'Member' ?></span>
      <strong><?= $forCheckout ? 'Checkout' : 'Login' ?></strong>
    </h1>
    <p class="auth-lead">
      <?= $forCheckout
        ? 'Sign in to continue — your cart stays saved and you’ll return to checkout right away.'
        : 'Manage your orders, wishlist, and account details.' ?>
    </p>
  </div>
</section>

<section class="container auth-layout<?= $forCheckout && !empty($cartSummary['items']) ? ' has-cart' : '' ?>">
  <?php if ($forCheckout) {
      include __DIR__ . '/../partials/auth-cart-hold.php';
  } ?>

  <div class="auth-card auth-card-pro">
    <?php if ($forCheckout): ?>
      <div class="auth-checkout-badge">
        <i class="fa-solid fa-lock" aria-hidden="true"></i>
        Secure checkout — cart saved
      </div>
      <ol class="auth-steps" aria-label="Checkout steps">
        <li class="done"><span>1</span> Cart</li>
        <li class="active"><span>2</span> Login</li>
        <li><span>3</span> Checkout</li>
      </ol>
    <?php endif; ?>

    <h2><?= $forCheckout ? 'Sign in & continue' : 'Login' ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(base_url('login.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
      <div class="form-group">
        <label for="login-email">Email</label>
        <input class="form-control" id="login-email" type="email" name="email" required autocomplete="email" placeholder="you@email.com">
      </div>
      <div class="form-group">
        <label for="login-password">Password</label>
        <input class="form-control" id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="Your password">
      </div>
      <button class="btn btn-primary btn-block auth-submit" type="submit">
        <?= $forCheckout ? 'Login & Go to Checkout' : 'Login' ?>
      </button>
    </form>

    <div class="auth-links">
      <a href="<?= e(base_url('forgot-password.php')) ?>">Forgot password?</a>
      <a href="<?= e(base_url('register.php?redirect=' . rawurlencode($redirectTo))) ?>">
        <?= $forCheckout ? 'New here? Create account' : 'Create account' ?>
      </a>
    </div>

    <?php if ($forCheckout): ?>
      <p class="auth-footnote">
        <a href="<?= e(base_url('cart.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to cart</a>
      </p>
    <?php endif; ?>
  </div>
</section>
