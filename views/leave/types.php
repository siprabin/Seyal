<?php $accruals = leave_accruals(); ?>
<div class="mb-2 small"><a href="<?= e(url('leave')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My leave')) ?></a></div>
<div class="page-head"><h1><?= e(t('Leave types')) ?></h1></div>
<form method="post" action="<?= e(url('leave', ['a' => 'types'])) ?>">
  <?= csrf_field() ?>
  <div class="card table-card mb-3">
    <table class="table align-middle">
      <thead class="table-light"><tr>
        <th class="ps-3" style="width:7rem"><?= e(t('Code')) ?></th>
        <th><?= e(t('Name')) ?></th>
        <th class="text-center"><?= e(t('Paid')) ?></th>
        <th style="width:7rem"><?= e(t('Days a year')) ?></th>
        <th><?= e(t('How it is given')) ?></th>
        <th style="width:7rem" title="<?= e(t('Most days carried into the next leave year')) ?>"><?= e(t('Carry forward')) ?></th>
        <th style="width:6.5rem" title="<?= e(t('Most days in one calendar month. 0 = no limit.')) ?>"><?= e(t('Monthly limit')) ?></th>
        <th class="text-center"><?= e(t('Half days')) ?></th>
        <th class="text-center" title="<?= e(t('Not leave: the person still starts and closes the day, and it counts as present.')) ?>"><?= e(t('Working day')) ?></th>
        <th class="text-center"><?= e(t('Active')) ?></th>
      </tr></thead>
      <tbody>
      <?php
      $rowsOut = $types;
      $rowsOut[] = ['id' => 'new1', 'code' => '', 'name' => '', 'is_paid' => 1, 'yearly_quota' => 0, 'accrual' => 'yearly', 'carry_forward_max' => 0, 'monthly_limit' => 0, 'allow_half_day' => 1, 'is_work' => 0, 'is_active' => 1];
      foreach ($rowsOut as $lt): $k = e((string)$lt['id']); $new = !ctype_digit((string)$lt['id']); ?>
        <tr<?= $new ? ' class="table-light"' : '' ?>>
          <td class="ps-3"><input class="form-control form-control-sm text-uppercase" name="types[<?= $k ?>][code]" value="<?= e($lt['code']) ?>" maxlength="10" placeholder="<?= $new ? e(t('New')) : '' ?>" aria-label="<?= e(t('Code')) ?>"></td>
          <td><input class="form-control form-control-sm" name="types[<?= $k ?>][name]" value="<?= e($lt['name']) ?>" maxlength="60" aria-label="<?= e(t('Name')) ?>"></td>
          <td class="text-center"><input class="form-check-input" type="checkbox" name="types[<?= $k ?>][is_paid]" value="1"<?= checked($lt['is_paid']) ?> aria-label="<?= e(t('Paid')) ?>"></td>
          <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" max="365" name="types[<?= $k ?>][yearly_quota]" value="<?= e(fmt_days((float)$lt['yearly_quota'])) ?>" aria-label="<?= e(t('Days a year')) ?>"></td>
          <td><select class="form-select form-select-sm" name="types[<?= $k ?>][accrual]" aria-label="<?= e(t('How it is given')) ?>">
            <?php foreach ($accruals as $ak => $alabel): ?><option value="<?= e($ak) ?>"<?= selected($lt['accrual'], $ak) ?>><?= e($alabel) ?></option><?php endforeach; ?>
          </select></td>
          <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" max="365" name="types[<?= $k ?>][carry_forward_max]" value="<?= e(fmt_days((float)$lt['carry_forward_max'])) ?>" aria-label="<?= e(t('Carry forward')) ?>"></td>
          <td><input class="form-control form-control-sm" type="number" step="0.5" min="0" max="31" name="types[<?= $k ?>][monthly_limit]" value="<?= e(fmt_days((float)$lt['monthly_limit'])) ?>" aria-label="<?= e(t('Monthly limit')) ?>"></td>
          <td class="text-center"><input class="form-check-input" type="checkbox" name="types[<?= $k ?>][allow_half_day]" value="1"<?= checked($lt['allow_half_day']) ?> aria-label="<?= e(t('Half days')) ?>"></td>
          <td class="text-center"><input class="form-check-input" type="checkbox" name="types[<?= $k ?>][is_work]" value="1"<?= checked($lt['is_work']) ?> aria-label="<?= e(t('Working day')) ?>"></td>
          <td class="text-center"><input class="form-check-input" type="checkbox" name="types[<?= $k ?>][is_active]" value="1"<?= checked($lt['is_active']) ?> aria-label="<?= e(t('Active')) ?>"></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <button class="btn btn-primary"><?= e(t('Save')) ?></button>
</form>
<div class="small text-muted mt-3">
  <p class="mb-1"><?= e(t('Paid leave needs enough balance. Unpaid leave (loss of pay) has no balance and reduces the payable days.')) ?></p>
  <p class="mb-1"><?= e(t('Someone who joins during the leave year gets a share of the yearly quota for the months left.')) ?></p>
  <p class="mb-1"><?= e(t('Monthly limit: the most days anyone can take or ask for in one calendar month. Days not used in a month are not added to the next month.')) ?></p>
  <p class="mb-1"><?= e(t('Working day (for example, work from home): it is approved like leave but is not leave. The person still starts and closes the day, and it counts as present on the attendance sheet. Choose "Only what HR adds" to have no balance and use only the monthly limit.')) ?></p>
  <p class="mb-0"><?= e(t('A type in use cannot be removed; untick Active to stop new requests for it.')) ?></p>
</div>
