<?php
$fieldLabels = [
    'effective_date' => t('Effective date'), 'new_designation' => t('New designation'), 'new_location' => t('New work location'),
    'new_department' => t('New department'), 'addressed_to' => t('Addressed to'), 'subject' => $type && $type['code'] === 'employment' ? t('Purpose') : t('Subject'),
    'details' => $type && $type['code'] === 'warning' ? t('What happened') : t('Details'),
];
$shared = $in['shared'] ?? true;
$email = $in['email'] ?? true;
$update = $in['update_record'] ?? true;
?>
<div class="mb-2 small"><a href="<?= e(url('letters')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Letters')) ?></a></div>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>

<div class="row g-3">
  <div class="col-lg-8">
    <form method="get" class="card mb-3">
      <input type="hidden" name="p" value="letters"><input type="hidden" name="a" value="new">
      <div class="card-body row g-3 align-items-end">
        <div class="col-md-6">
          <label class="form-label" for="user_id"><?= e(t('Person')) ?></label>
          <select class="form-select" id="user_id" name="user_id" required>
            <option value=""><?= e(t('Choose…')) ?></option>
            <?php foreach ($people as $p): ?>
              <option value="<?= (int)$p['id'] ?>"<?= selected((string)$userId, (string)$p['id']) ?>><?= e($p['name'] . ($p['employee_code'] ? ' · ' . $p['employee_code'] : '') . (!$p['is_active'] || ($p['exit_date'] && $p['exit_date'] < today()) ? ' · ' . t('left') : '')) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="type"><?= e(t('Letter')) ?></label>
          <select class="form-select" id="type" name="type" required>
            <option value=""><?= e(t('Choose…')) ?></option>
            <?php foreach ($types as $code => $tp): ?><option value="<?= e($code) ?>"<?= selected($type['code'] ?? '', $code) ?>><?= e($tp['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-12"><button class="btn btn-outline-primary"><?= e(t('Continue')) ?></button>
          <?php if (salary_can_view()): ?><span class="small text-muted ms-2"><?= e(t('Offer letters are sent from the person\'s salary page.')) ?></span><?php endif; ?></div>
      </div>
    </form>

    <?php if ($type && $person): ?>
    <form method="post" action="<?= e(url('letters', ['a' => 'new', 'user_id' => $userId, 'type' => $type['code']])) ?>" class="card" data-letter-form>
      <div class="card-header"><i class="bi <?= e($type['icon']) ?> me-1"></i> <?= e($type['name']) ?> · <?= e($person['name']) ?></div>
      <div class="card-body">
        <?= csrf_field() ?>
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <?php if (!empty($type['exit'])): ?>
          <p class="small text-muted"><?= e(t('Uses their date of joining and last working day from their employee details.')) ?>
            <?php if (!empty($person['exit_date'])): ?><strong><?= e(fmt_date($person['joining_date'] ?? '') . ' – ' . fmt_date($person['exit_date'])) ?></strong><?php endif; ?></p>
        <?php endif; ?>
        <div class="row g-3 mb-3">
          <?php foreach ($type['fields'] as $fk): $v = (string)($in[$fk] ?? ''); ?>
            <div class="<?= $fk === 'details' ? 'col-12' : 'col-md-6' ?>">
              <label class="form-label" for="f_<?= e($fk) ?>"><?= e($fieldLabels[$fk]) ?><?php if (!$type['builtin'] || in_array($fk, ['addressed_to'], true)): ?> <span class="text-muted small">(<?= e(t('optional')) ?>)</span><?php endif; ?></label>
              <?php if ($fk === 'effective_date'): ?>
                <input type="date" class="form-control" id="f_<?= e($fk) ?>" name="<?= e($fk) ?>" value="<?= e($v) ?>"<?= $type['builtin'] ? ' required' : '' ?>>
              <?php elseif ($fk === 'new_department'): ?>
                <select class="form-select" id="f_<?= e($fk) ?>" name="<?= e($fk) ?>">
                  <option value=""><?= e(t('No change')) ?></option>
                  <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"<?= selected($v, (string)$d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
                </select>
              <?php elseif ($fk === 'details'): ?>
                <textarea class="form-control" id="f_<?= e($fk) ?>" name="<?= e($fk) ?>" rows="4" maxlength="4000"><?= e($v) ?></textarea>
              <?php else: ?>
                <input type="text" class="form-control" id="f_<?= e($fk) ?>" name="<?= e($fk) ?>" maxlength="200" value="<?= e($v) ?>"
                  <?php if ($fk === 'new_location'): ?> placeholder="<?= e((string)($person['work_location'] ?? '')) ?>"<?php elseif ($fk === 'new_designation'): ?> placeholder="<?= e((string)$person['designation']) ?>"<?php endif; ?>>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="d-grid gap-1 mb-3">
          <?php if ($type['salary'] === 'optional' && salary_can_view()): ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" id="include_salary" name="include_salary" value="1"<?= checked(!empty($in['include_salary'])) ?>>
              <label class="form-check-label" for="include_salary"><?= e(!empty($type['annexure']) ? t('Include their salary (with the salary breakdown)') : t('Include their salary')) ?></label></div>
          <?php elseif ($type['salary'] === 'required'): ?>
            <div class="small text-muted"><i class="bi bi-cash-stack"></i> <?= e(t('Shows the salary in force on the effective date and the one before it.')) ?></div>
          <?php endif; ?>
          <?php if (!empty($type['update'])): ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" id="update_record" name="update_record" value="1"<?= checked($update) ?>>
              <label class="form-check-label" for="update_record"><?= e($type['update']) ?></label></div>
          <?php endif; ?>
          <div class="form-check"><input class="form-check-input" type="checkbox" id="shared" name="shared" value="1"<?= checked($shared) ?>>
            <label class="form-check-label" for="shared"><?= e(t('Show it to them under My letters')) ?></label></div>
          <div class="form-check ms-4"><input class="form-check-input" type="checkbox" id="email" name="email" value="1"<?= checked($email) ?>>
            <label class="form-check-label" for="email"><?= e(t('Email them that it is ready')) ?></label></div>
        </div>

        <?php if ($body === null): ?>
          <button class="btn btn-primary" name="step" value="preview"><?= e(t('Prepare the letter')) ?></button>
        <?php else: ?>
          <label class="form-label fw-semibold" for="body"><?= e(t('Letter text')) ?></label>
          <textarea class="form-control font-monospace small mb-2" id="body" name="body" rows="16" maxlength="20000"><?= e($body) ?></textarea>
          <div class="form-text mb-3"><?= e(t('Change the text for this letter if needed. A blank line starts a new paragraph.')) ?>
            <?php if (!empty($in['annexure'])): ?> <?= e(t('The salary breakdown is added below the text.')) ?><?php endif; ?></div>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-success" name="step" value="issue" data-confirm="<?= e(t('Issue this letter?')) ?>"><i class="bi bi-check-lg"></i> <?= e(t('Issue letter')) ?></button>
            <button class="btn btn-outline-secondary" name="step" value="preview" formnovalidate><i class="bi bi-arrow-repeat"></i> <?= e(t('Fill in the text again')) ?></button>
          </div>
        <?php endif; ?>
      </div>
    </form>
    <?php endif; ?>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-body small text-muted">
        <p><?= e(t('Choose the person and the letter, fill in the details, then check the text before issuing it.')) ?></p>
        <p><?= e(t('Each letter gets a reference number and is kept as issued: later changes to the template, salary or employee details do not change it.')) ?></p>
        <p class="mb-0"><?= e(t('The texts can be changed in Letters → Templates.')) ?></p>
      </div>
    </div>
  </div>
</div>
