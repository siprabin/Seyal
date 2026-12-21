<?php
$builtin = $type['builtin'] ?? false;
$body = $type['body'] ?? "Dear {first_name},\n\n{details}";
?>
<div class="mb-2 small"><a href="<?= e(url('letters', ['a' => 'templates'])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Letter templates')) ?></a></div>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-8">
    <form method="post" action="<?= e(url('letters', ['a' => 'template', 'code' => $code])) ?>" class="card">
      <div class="card-body">
        <?= csrf_field() ?>
        <?php if (!$builtin): ?>
          <label class="form-label" for="name"><?= e(t('Name')) ?></label>
          <input type="text" class="form-control mb-3" id="name" name="name" maxlength="120" required value="<?= e($type['name'] ?? '') ?>" placeholder="<?= e(t('e.g. Address proof letter')) ?>">
        <?php endif; ?>
        <label class="form-label" for="body"><?= e(t('Letter text')) ?></label>
        <textarea class="form-control font-monospace small" id="body" name="body" rows="18" maxlength="20000" required><?= e($body) ?></textarea>
        <div class="form-text mb-3"><?= e(t('A blank line starts a new paragraph. A paragraph whose {placeholder} has no value for the person is left out.')) ?></div>
        <?php if (!$builtin && !$isNew): ?>
          <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= checked($type['active']) ?>>
            <label class="form-check-label" for="is_active"><?= e(t('In use (can be issued)')) ?></label></div>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2">
          <button class="btn btn-primary"><?= e(t('Save')) ?></button>
          <?php if ($builtin && $type['changed']): ?>
            <button class="btn btn-outline-secondary" name="reset" value="1" formnovalidate data-confirm="<?= e(t('Go back to the default text?')) ?>"><i class="bi bi-arrow-counterclockwise"></i> <?= e(t('Use the default text')) ?></button>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= e(t('Placeholders')) ?></div>
      <ul class="list-group list-group-flush small">
        <?php foreach (letter_placeholders() as $k => $label): ?>
          <li class="list-group-item d-flex gap-2 py-1"><code>{<?= e($k) ?>}</code><span class="text-muted ms-auto text-end"><?= e($label) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if (!$builtin): ?><div class="card-body small text-muted border-top"><?= e(t('When issuing a letter of this type, HR can fill in an effective date, a subject and details, and include the salary.')) ?></div><?php endif; ?>
    </div>
  </div>
</div>
