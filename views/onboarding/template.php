<?php
$owners = onboarding_owners();
$types = onboarding_types();
$docTypes = hr_doc_types();
$isExit = $kind === 'offboarding';
// Saved steps, then three empty rows for new ones.
$rowsOut = $items;
for ($i = 0; $i < 3; $i++) {
    $rowsOut[] = ['title' => '', 'description' => '', 'owner' => $isExit ? 'hr' : 'employee', 'type' => 'manual', 'doc_type' => '', 'due_days' => 0, 'sort_order' => (count($items) + $i + 1) * 10, 'new' => true];
}
?>
<div class="mb-2 small"><a href="<?= e(url('onboarding', ['a' => 'templates'])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Checklist templates')) ?></a></div>
<div class="page-head"><h1><?= e($pageTitle) ?> <span class="badge <?= $isExit ? 'bg-warning text-dark' : 'bg-info text-dark' ?> fs-6 align-middle"><?= e(onboarding_kinds()[$kind]) ?></span></h1></div>
<form method="post" action="<?= e(url('onboarding', array_filter(['a' => 'template', 'id' => $tpl['id'] ?? null]))) ?>" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="kind" value="<?= e($kind) ?>">
  <div class="card mb-3">
    <div class="card-body row g-3 align-items-end">
      <div class="col-md-6">
        <label class="form-label" for="tpl_name"><?= e(t('Template name')) ?></label>
        <input class="form-control" id="tpl_name" name="name" value="<?= e(old('name', $tpl['name'] ?? '')) ?>" maxlength="120" required>
      </div>
      <div class="col-md-6">
        <div class="form-check form-switch mb-2">
          <input class="form-check-input" type="checkbox" role="switch" id="is_default" name="is_default" value="1"<?= checked($tpl['is_default'] ?? 0) ?>>
          <label class="form-check-label" for="is_default"><?= e(t('Default template')) ?></label>
        </div>
      </div>
    </div>
  </div>
  <p class="small text-muted mb-2"><?= e($isExit
      ? t('Days are counted from the last working day: -3 means three days before it.')
      : t('Days are counted from the joining date: -2 means two days before they join.')) ?>
    <?= e(t('Leave the step empty to skip a row; tick Remove to delete a step.')) ?></p>
  <?php foreach ($rowsOut as $i => $it): $p = "items[$i]"; ?>
    <div class="card mb-2<?= !empty($it['new']) ? ' bg-body-tertiary' : '' ?>">
      <div class="card-body row g-2">
        <div class="col-md-5">
          <label class="form-label small mb-1" for="it<?= $i ?>_title"><?= e(!empty($it['new']) ? t('New step') : t('Step')) ?></label>
          <input class="form-control form-control-sm" id="it<?= $i ?>_title" name="<?= $p ?>[title]" value="<?= e($it['title']) ?>" maxlength="190">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small mb-1" for="it<?= $i ?>_owner"><?= e(t('Who does it')) ?></label>
          <select class="form-select form-select-sm" id="it<?= $i ?>_owner" name="<?= $p ?>[owner]">
            <?php foreach ($owners as $k => [$label]): ?><option value="<?= e($k) ?>"<?= selected($it['owner'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small mb-1" for="it<?= $i ?>_type"><?= e(t('How it gets done')) ?></label>
          <select class="form-select form-select-sm" id="it<?= $i ?>_type" name="<?= $p ?>[type]">
            <?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($it['type'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-4 col-md-1">
          <label class="form-label small mb-1" for="it<?= $i ?>_days"><?= e(t('Days')) ?></label>
          <input type="number" class="form-control form-control-sm" id="it<?= $i ?>_days" name="<?= $p ?>[due_days]" value="<?= (int)$it['due_days'] ?>" min="-365" max="365">
        </div>
        <div class="col-4 col-md-1">
          <label class="form-label small mb-1" for="it<?= $i ?>_sort"><?= e(t('Order')) ?></label>
          <input type="number" class="form-control form-control-sm" id="it<?= $i ?>_sort" name="<?= $p ?>[sort]" value="<?= (int)$it['sort_order'] ?>">
        </div>
        <div class="col-md-8">
          <label class="form-label small mb-1" for="it<?= $i ?>_desc"><?= e(t('Details (optional)')) ?></label>
          <textarea class="form-control form-control-sm" id="it<?= $i ?>_desc" name="<?= $p ?>[description]" rows="1" maxlength="2000"><?= e((string)$it['description']) ?></textarea>
        </div>
        <div class="col-8 col-md-3">
          <label class="form-label small mb-1" for="it<?= $i ?>_doc"><?= e(t('Document (for upload steps)')) ?></label>
          <select class="form-select form-select-sm" id="it<?= $i ?>_doc" name="<?= $p ?>[doc_type]">
            <option value="">—</option>
            <?php foreach ($docTypes as $k => $label): ?><option value="<?= e($k) ?>"<?= selected((string)$it['doc_type'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <?php if (empty($it['new'])): ?>
          <div class="col-4 col-md-1 d-flex align-items-end">
            <div class="form-check mb-1">
              <input class="form-check-input" type="checkbox" id="it<?= $i ?>_del" name="<?= $p ?>[delete]" value="1">
              <label class="form-check-label small text-danger" for="it<?= $i ?>_del"><?= e(t('Remove')) ?></label>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <div class="d-flex gap-2 mt-3">
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(t('Save template')) ?></button>
    <a href="<?= e(url('onboarding', ['a' => 'templates'])) ?>" class="btn btn-outline-secondary"><?= e(t('Cancel')) ?></a>
  </div>
  <p class="small text-muted mt-2"><?= e(t('Save to get three more empty rows.')) ?></p>
</form>
