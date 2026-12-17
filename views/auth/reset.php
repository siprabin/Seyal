<h2 class="h6 mb-3"><?= e($invite ? t('Set your password') : t('Reset password')) ?></h2>
<?php if (!$reset && $invite): ?>
  <div class="alert alert-warning"><?= e(t('This invite link has expired or has already been used. Ask HR to send you a new one, or reset your password if you have already set one.')) ?></div>
  <a href="<?= e(url('forgot')) ?>" class="btn btn-outline-primary w-100"><?= e(t('Forgot password')) ?></a>
<?php elseif (!$reset): ?>
  <div class="alert alert-warning"><?= e(t('This reset link is invalid or has expired. Please request a new one.')) ?></div>
  <a href="<?= e(url('forgot')) ?>" class="btn btn-primary w-100"><?= e(t('Request a new link')) ?></a>
<?php else: ?>
  <?php if ($invite): ?><p class="small"><?= e(t('Welcome, :name! Choose a password to finish setting up your account.', ['name' => $reset['name']])) ?></p><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <p class="small text-muted"><?= e($reset['email']) ?></p>
  <form method="post" action="<?= e(url('reset', ['token' => $token])) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="password"><?= e(t('New password')) ?></label>
      <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password">
      <div class="form-text"><?= e(t('At least 8 characters.')) ?></div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="password_confirm"><?= e(t('Confirm new password')) ?></label>
      <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100"><?= e($invite ? t('Set password') : t('Save new password')) ?></button>
  </form>
<?php endif; ?>
<div class="text-center mt-3"><a href="<?= e(url('login')) ?>" class="small"><i class="bi bi-arrow-left"></i> <?= e(t('Back to login')) ?></a></div>
