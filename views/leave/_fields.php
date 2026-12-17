<?php
/** Leave request fields: type, dates, half day, reason. Needs $types. Half-day choice only shows for one date (app.js). */
$selType = (string)old('leave_type_id', '');
$halfOk = [];
foreach ($types as $lt) {
    $halfOk[] = $lt['allow_half_day'] ? (int)$lt['id'] : null;
}
?>
<div class="row g-3 mb-3" data-leave-form data-half-types="<?= e(implode(',', array_filter($halfOk))) ?>">
  <div class="col-12">
    <label class="form-label" for="leave_type_id"><?= e(t('Leave type')) ?></label>
    <select class="form-select" id="leave_type_id" name="leave_type_id" required>
      <option value=""><?= e(t('Choose…')) ?></option>
      <?php foreach ($types as $lt): ?><option value="<?= (int)$lt['id'] ?>"<?= selected($selType, $lt['id']) ?>><?= e($lt['code'] . ' · ' . $lt['name']) ?><?= $lt['is_work'] ? ' (' . e(t('working day')) . ')' : ($lt['is_paid'] ? '' : ' (' . e(t('unpaid')) . ')') ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6">
    <label class="form-label" for="from_date"><?= e(t('From')) ?></label>
    <input type="date" class="form-control" id="from_date" name="from_date" required value="<?= e(old('from_date')) ?>">
  </div>
  <div class="col-6">
    <label class="form-label" for="to_date"><?= e(t('To')) ?></label>
    <input type="date" class="form-control" id="to_date" name="to_date" required value="<?= e(old('to_date')) ?>">
  </div>
  <div class="col-12" data-half-row>
    <span class="form-label d-block"><?= e(t('Day')) ?></span>
    <?php foreach (leave_halves() as $k => $label): ?>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="half_day" id="half_<?= e($k) ?>" value="<?= e($k) ?>"<?= checked(old('half_day', 'none') === $k) ?>>
        <label class="form-check-label" for="half_<?= e($k) ?>"><?= e($label) ?></label></div>
    <?php endforeach; ?>
  </div>
  <div class="col-12">
    <label class="form-label" for="reason"><?= e(t('Reason')) ?> <span class="text-muted small">(<?= e(t('optional')) ?>)</span></label>
    <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="2000"><?= e(old('reason')) ?></textarea>
  </div>
  <div class="col-12 small text-muted"><?= e(t('Holidays and weekly offs inside the dates are not counted.')) ?></div>
</div>
