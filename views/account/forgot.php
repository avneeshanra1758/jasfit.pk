<section class="auth-wrap"><div class="auth-card">
  <h1>Forgot Password</h1>
  <?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
  <?php if ($resetUrl): ?><p style="word-break:break-all"><strong>Local reset link:</strong> <a href="<?= e($resetUrl) ?>"><?= e($resetUrl) ?></a></p><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
    <button class="btn btn-primary btn-block" style="margin-top:1rem" type="submit">Send Reset Link</button>
  </form>
</div></section>
