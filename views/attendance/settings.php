<?php
$weekdays = [1 => t('Mon'), 2 => t('Tue'), 3 => t('Wed'), 4 => t('Thu'), 5 => t('Fri'), 6 => t('Sat'), 7 => t('Sun')];
$wdays = working_weekdays();
$scope = attendance_scope();
$months = [];
for ($m = 1; $m <= 12; $m++) {
    $months[$m] = t(date('F', mktime(0, 0, 0, $m, 1)));
}
?>
<div class="mb-2 small"><a href="<?= e(url('attendance')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Attendance')) ?></a></div>
<div class="page-head"><h1><?= e(t('Attendance settings')) ?></h1></div>
<form method="post" action="<?= e(url('attendance', ['a' => 'settings'])) ?>" class="card" style="max-width:46rem">
  <div class="card-body">
    <?= csrf_field() ?>
    <fieldset class="mb-4">
      <legend class="form-label fw-semibold fs-6"><?= e(t('Whose attendance is tracked')) ?></legend>
      <div class="form-check"><input class="form-check-input" type="radio" name="attendance_scope" id="scope_all" value="all"<?= checked($scope === 'all') ?>>
        <label class="form-check-label" for="scope_all"><?= e(t('Everyone (all employees except clients and the Super Admin)')) ?></label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="attendance_scope" id="scope_daylog" value="daylog"<?= checked($scope === 'daylog') ?>>
        <label class="form-check-label" for="scope_daylog"><?= e(t('Only the roles that log their daily work (Settings → Daily work)')) ?></label></div>
      <div class="form-text"><?= e(t('Tracked people get the Start Day reminder and are marked "Not started" on working days they miss. People marked "not on payroll" in their employee record are left out.')) ?></div>
    </fieldset>

    <div class="mb-4">
      <span class="form-label fw-semibold d-block"><?= e(t('Working days')) ?></span>
      <div class="d-flex flex-wrap gap-1">
        <?php foreach ($weekdays as $n => $label): ?>
          <input type="checkbox" class="btn-check" name="working_days[]" value="<?= $n ?>" id="wd<?= $n ?>"<?= checked(in_array($n, $wdays, true)) ?>>
          <label class="btn btn-outline-primary btn-sm" for="wd<?= $n ?>"><?= e($label) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="form-text"><?= e(t('The other days are weekly offs.')) ?> <a href="<?= e(url('attendance', ['a' => 'holidays'])) ?>"><?= e(t('Holidays')) ?></a></div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-sm-4">
        <label class="form-label fw-semibold" for="late_after"><?= e(t('Late start after')) ?></label>
        <input type="time" class="form-control" id="late_after" name="late_after" value="<?= e(late_after_time()) ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label fw-semibold" for="full_day_hours"><?= e(t('Full day needs')) ?></label>
        <input type="text" class="form-control ltr" id="full_day_hours" name="full_day_hours" pattern="\d{2}:\d{2}" value="<?= e(time_setting('full_day_hours', '08:00')) ?>">
        <div class="form-text"><?= e(t('Time between Start and Close, as HH:MM. 00:00 = any started day is a full day.')) ?></div>
      </div>
      <div class="col-sm-4">
        <label class="form-label fw-semibold" for="half_day_hours"><?= e(t('Half day needs')) ?></label>
        <input type="text" class="form-control ltr" id="half_day_hours" name="half_day_hours" pattern="\d{2}:\d{2}" value="<?= e(time_setting('half_day_hours', '04:00')) ?>">
        <div class="form-text"><?= e(t('Less than this counts as absent.')) ?></div>
      </div>
    </div>

    <div class="mb-3" style="max-width:16rem">
      <label class="form-label fw-semibold" for="leave_year_start"><?= e(t('Leave year starts in')) ?></label>
      <select class="form-select" id="leave_year_start" name="leave_year_start">
        <?php foreach ($months as $n => $label): ?><option value="<?= $n ?>"<?= selected(leave_year_start_month(), $n) ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
      <div class="form-text"><?= e(t('Quotas are given and balances carried forward at the start of each leave year. It cannot be changed once leave has been taken.')) ?></div>
    </div>
    <button class="btn btn-primary"><?= e(t('Save')) ?></button>
  </div>
</form>
