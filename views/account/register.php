<?php
$redirectTo = $redirectTo ?? 'account.php';
$forCheckout = !empty($forCheckout);
$cartSummary = $cartSummary ?? null;
?>
<section class="auth-hero">
  <div class="auth-hero-bg" aria-hidden="true"></div>
  <div class="container auth-hero-inner">
    <p class="auth-kicker"><?= $forCheckout ? 'Required for checkout' : 'Join JASFIT' ?></p>
    <h1>
      <span><?= $forCheckout ? 'Create Account' : 'Create' ?></span>
      <strong><?= $forCheckout ? 'Then Checkout' : 'Your Account' ?></strong>
    </h1>
    <p class="auth-lead">
      <?= $forCheckout
        ? 'Create a free account first — your cart stays saved, then you’ll continue straight to checkout.'
        : 'Track orders, save your wishlist, and enjoy faster reorders.' ?>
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
        Cart saved · create account first
      </div>
      <ol class="auth-steps" aria-label="Checkout steps">
        <li class="done"><span>1</span> Cart</li>
        <li class="active"><span>2</span> Create account</li>
        <li><span>3</span> Checkout</li>
      </ol>
    <?php endif; ?>

    <h2><?= $forCheckout ? 'Create account & continue' : 'Register' ?></h2>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(base_url('register.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
      <div class="form-group">
        <label for="reg-name">Full Name</label>
        <input class="form-control" id="reg-name" name="name" required autocomplete="name" placeholder="Your full name">
      </div>
      <div class="form-group">
        <label for="reg-email">Email</label>
        <input class="form-control" id="reg-email" type="email" name="email" required autocomplete="email" placeholder="you@email.com">
      </div>
      <div class="form-group">
        <label for="reg-phone">Phone</label>
        <input class="form-control" id="reg-phone" name="phone" autocomplete="tel" placeholder="+92 300 1234567">
      </div>
      <div class="form-group">
        <label for="reg-password">Password</label>
        <input class="form-control" id="reg-password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
      </div>
      <div class="form-group">
        <label for="reg-password2">Confirm Password</label>
        <input class="form-control" id="reg-password2" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
      </div>
      <button class="btn btn-primary btn-block auth-submit" type="submit">
        <?= $forCheckout ? 'Create Account & Go to Checkout' : 'Create Account' ?>
      </button>
    </form>

    <div class="auth-links">
      <a href="<?= e(base_url('login.php?redirect=' . rawurlencode($redirectTo))) ?>">
        <?= $forCheckout ? 'Already have an account? Login' : 'Already have an account?' ?>
      </a>
    </div>

    <?php if ($forCheckout): ?>
      <p class="auth-footnote">
        <a href="<?= e(base_url('cart.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to cart</a>
      </p>
    <?php endif; ?>
  </div>
</section>
