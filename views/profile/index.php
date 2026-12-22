<div class="page-head"><h1><?= e(t('My Profile')) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-body text-center">
        <?= avatar($me['name'], 'avatar-lg') ?>
        <h2 class="h5 mt-2 mb-0"><?= e($me['name']) ?></h2>
        <div class="text-muted small"><?= e($me['designation']) ?></div>
        <span class="badge bg-primary-subtle text-primary-emphasis mt-2"><?= e(role_label($me['role'])) ?></span>
      </div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item"><i class="bi bi-envelope me-2 text-muted"></i><?= e($me['email']) ?></li>
        <li class="list-group-item"><i class="bi bi-collection me-2 text-muted"></i><?= e($me['department_name'] ?: '—') ?></li>
        <li class="list-group-item"><i class="bi bi-person-up me-2 text-muted"></i><?= e(t('Reports to')) ?>: <?= e($manager['name'] ?? '—') ?></li>
      </ul>
      <div class="card-footer bg-white small text-muted"><?= e(t('To change your name, email, role or manager, ask an administrator.')) ?></div>
    </div>
  </div>
  <div class="col-lg-8">
    <form method="post" action="<?= e(url('profile')) ?>" class="card mb-3">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('Preferences')) ?></div>
      <div class="card-body row g-3">
        <div class="col-md-6">
          <label class="form-label" for="phone"><?= e(t('Phone')) ?></label>
          <input class="form-control" id="phone" name="phone" value="<?= e($me['phone']) ?>" maxlength="40">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="lang"><?= e(t('Language')) ?></label>
          <select class="form-select" id="lang" name="lang">
            <?php foreach (SUPPORTED_LANGS as $code => $label): ?><option value="<?= e($code) ?>"<?= selected(current_lang(), $code) ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Save')) ?></button></div>
    </form>
    <form method="post" action="<?= e(url('profile', ['a' => 'password'])) ?>" class="card">
      <?= csrf_field() ?>
      <div class="card-header"><?= e(t('Change password')) ?></div>
      <div class="card-body row g-3">
        <div class="col-md-4">
          <label class="form-label" for="current_password"><?= e(t('Current password')) ?></label>
          <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="password"><?= e(t('New password')) ?></label>
          <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="password_confirm"><?= e(t('Confirm new password')) ?></label>
          <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
        </div>
      </div>
      <div class="card-footer bg-white"><button class="btn btn-primary"><?= e(t('Change password')) ?></button></div>
    </form>
    <?php if ($askKey): $sk = $mySavedKey; ?>
    <div class="card mt-3" id="ask-key">
      <div class="card-header"><i class="bi bi-stars text-primary"></i> <?= e(t('Ask Seyal: my own AI key')) ?>
        <?php if ($sk && $sk['is_active']): ?><span class="badge bg-success ms-2"><?= e(t('In use')) ?></span><?php elseif ($sk): ?><span class="badge bg-secondary ms-2"><?= e(t('Off')) ?></span><?php endif; ?></div>
      <form method="post" action="<?= e(url('profile', ['a' => 'ask_key'])) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="card-body row g-3">
          <p class="small text-muted mb-0"><?= e(t('Use your own Claude, ChatGPT or Gemini account for your Ask Seyal questions. The key is stored encrypted, is never shown again, and is used only for your questions.')) ?>
            <?php if (ai_configured()): ?><?= e(t('Without your own key, the company AI is used.')) ?><?php endif; ?></p>
          <div class="col-md-6">
            <label class="form-label" for="ask_provider"><?= e(t('AI provider')) ?></label>
            <select class="form-select" id="ask_provider" name="ask_provider">
              <?php foreach (ai_personal_providers() as $k => $pv): ?><option value="<?= e($k) ?>"<?= selected($sk['provider'] ?? 'claude', $k) ?>><?= e(t($pv['label'])) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="ask_model"><?= e(t('Model')) ?></label>
            <input class="form-control" id="ask_model" name="ask_model" value="<?= e($sk['model'] ?? ai_providers()['claude']['model']) ?>" list="ask_models" maxlength="80" required>
            <datalist id="ask_models"><?php foreach (ai_personal_providers() as $pv): foreach ($pv['models'] as $m): ?><option value="<?= e($m) ?>"><?php endforeach; endforeach; ?></datalist>
            <div class="form-text"><?= e(t('The model name exactly as your provider lists it.')) ?></div>
          </div>
          <div class="col-12">
            <label class="form-label" for="ask_api_key"><?= e(t('API key')) ?></label>
            <input type="password" class="form-control" id="ask_api_key" name="ask_api_key" autocomplete="new-password"<?= $sk ? '' : ' required' ?>
                   placeholder="<?= $sk ? e(t('Saved (:hint). Leave blank to keep it.', ['hint' => ai_key_hint($sk['key'])])) : '' ?>">
            <div class="form-text"><?= e(t('Changing the provider needs a new key.')) ?></div>
          </div>
          <div class="col-12">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="ask_active" name="ask_active" value="1"<?= checked(!$sk || $sk['is_active']) ?>>
              <label class="form-check-label" for="ask_active"><?= e(t('Use my own key for my questions')) ?></label></div>
          </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2 flex-wrap">
          <button class="btn btn-primary"><?= e(t('Save')) ?></button>
          <?php if ($sk): ?>
            <button class="btn btn-outline-primary" formaction="<?= e(url('profile', ['a' => 'ask_key_test'])) ?>" formnovalidate><i class="bi bi-plug"></i> <?= e(t('Test')) ?></button>
            <button class="btn btn-outline-danger ms-auto" formaction="<?= e(url('profile', ['a' => 'ask_key_remove'])) ?>" formnovalidate data-confirm="<?= e(t('Remove your AI key?')) ?>"><i class="bi bi-trash3"></i> <?= e(t('Remove')) ?></button>
          <?php endif; ?>
        </div>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
