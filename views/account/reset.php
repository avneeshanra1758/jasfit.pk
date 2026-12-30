<section class="auth-wrap"><div class="auth-card">
  <h1>Reset Password</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="email" value="<?= e($email) ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="form-group"><label>New Password</label><input class="form-control" type="password" name="password" minlength="8" required></div>
    <button class="btn btn-primary btn-block" style="margin-top:1rem" type="submit">Update Password</button>
  </form>
</div></section>
