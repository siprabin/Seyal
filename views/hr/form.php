<?php
$pid = (int)$person['id'];
$fields = hr_fields();
$numeric = array_merge(['aadhaar', 'uan', 'esic_number'], company_country() === 'IN' ? ['bank_account'] : []);
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>

<?php if ($profile['status'] === 'changes' && $profile['hr_note']): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> <strong><?= e(t('HR asked for changes:')) ?></strong> <?= nl2br(e($profile['hr_note'])) ?></div>
<?php endif; ?>
<p class="small text-muted"><i class="bi bi-shield-lock"></i>
  <?= e($isSelf ? t('Your details are stored encrypted. Only HR can see them. Your manager sees only your blood group and emergency contacts.') : t('All details are stored encrypted. Changes are recorded in the audit log (without the values).')) ?>
  <span class="text-danger">*</span> <?= e(t('needed before sending to HR')) ?></p>

<form method="post" autocomplete="off" novalidate>
  <?= csrf_field() ?>
  <?php foreach (hr_groups() as $g => [$title, $icon]):
      $groupFields = array_filter($fields, fn($f) => $f['group'] === $g && (empty($f['private']) || $hrMode));
      if (!$groupFields) { continue; } ?>
    <div class="card mb-3">
      <div class="card-header"><i class="bi <?= e($icon) ?> me-1"></i> <?= e($title) ?></div>
      <div class="card-body row g-3">
        <?php foreach ($groupFields as $k => $f):
            $type = $f['type'] ?? 'text';
            $saved = $values[$k] ?? '';
            $sensitive = !empty($f['sensitive']);
            $val = $sensitive ? '' : (string)old($k, $saved);
            $col = $f['col'] ?? ($type === 'textarea' ? 6 : 4);
            $id = 'hr_' . $k; ?>
          <div class="col-md-<?= (int)$col ?>">
            <label class="form-label" for="<?= e($id) ?>"><?= e($f['label']) ?><?php if (!empty($f['required'])): ?> <span class="text-danger">*</span><?php endif; ?></label>
            <?php if (!isset($editable[$k])): ?>
              <div class="form-control-plaintext"><?= $saved === '' ? '<span class="text-muted">—</span>' : e(hr_display($f, $saved)) ?></div>
            <?php elseif ($type === 'select'): ?>
              <select class="form-select" id="<?= e($id) ?>" name="<?= e($k) ?>">
                <option value="">—</option>
                <?php foreach ($f['options'] as $ok => $ol): ?><option value="<?= e($ok) ?>"<?= selected($val, $ok) ?>><?= e($ol) ?></option><?php endforeach; ?>
              </select>
            <?php elseif ($type === 'textarea'): ?>
              <textarea class="form-control" id="<?= e($id) ?>" name="<?= e($k) ?>" rows="3" maxlength="<?= (int)($f['max'] ?? 500) ?>"><?= e($val) ?></textarea>
            <?php else: ?>
              <input class="form-control<?= $sensitive ? ' font-monospace ltr' : '' ?>" id="<?= e($id) ?>" name="<?= e($k) ?>"
                     type="<?= e($type === 'number' ? 'number' : ($sensitive ? 'text' : $type)) ?>"
                     value="<?= e($val) ?>" maxlength="<?= (int)($f['max'] ?? 255) ?>"
                     <?= $type === 'number' ? ($k === 'passing_year' ? 'min="1950" max="' . ((int)date('Y') + 1) . '"' : 'min="0" max="60" step="0.5"') : '' ?>
                     <?= in_array($k, $numeric, true) ? 'inputmode="numeric"' : '' ?>
                     <?= $sensitive && $saved !== '' ? 'placeholder="' . e(hr_mask($saved)) . '"' : '' ?>
                     <?= $k === 'pan' || $k === 'bank_ifsc' ? 'style="text-transform:uppercase"' : '' ?>
                     autocomplete="off" spellcheck="false">
              <?php if ($sensitive && $saved !== ''): ?>
                <div class="form-text d-flex flex-wrap gap-3">
                  <span><?= e(t('Saved. Leave blank to keep it.')) ?></span>
                  <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="clear_<?= e($k) ?>" value="1"><?= e(t('Remove')) ?></label>
                </div>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ($k === 'permanent_address' && isset($editable[$k])): ?>
              <div class="form-check mt-1 small"><input class="form-check-input" type="checkbox" id="same_address" data-copy-from="hr_current_address" data-copy-to="hr_permanent_address">
                <label class="form-check-label" for="same_address"><?= e(t('Same as current address')) ?></label></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
      <?php if ($hrMode): ?>
        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(t('Save')) ?></button>
        <button class="btn btn-success" name="verify" value="1"><i class="bi bi-patch-check"></i> <?= e(t('Save and mark as verified')) ?></button>
      <?php else: ?>
        <button class="btn btn-outline-primary"><i class="bi bi-save"></i> <?= e(t('Save draft')) ?></button>
        <button class="btn btn-primary" name="send" value="1"><i class="bi bi-send"></i> <?= e(t('Save and send to HR')) ?></button>
      <?php endif; ?>
      <a href="<?= e(url('hr', ['a' => 'view', 'id' => $pid])) ?>" class="btn btn-link"><?= e(t('Cancel')) ?></a>
      <span class="small text-muted ms-auto"><?= e(company_country() === 'IN' ? t('Documents (Aadhaar, PAN, certificates) can be uploaded on the next page.') : t('Documents (ID card, certificates) can be uploaded on the next page.')) ?></span>
    </div>
  </div>
</form>
<script>
document.querySelectorAll('[data-copy-from]').forEach(function (box) {
  box.addEventListener('change', function () {
    var from = document.getElementById(box.getAttribute('data-copy-from'));
    var to = document.getElementById(box.getAttribute('data-copy-to'));
    if (box.checked && from && to) { to.value = from.value; }
  });
});
</script>
