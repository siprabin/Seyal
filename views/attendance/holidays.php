<?php
$weekdays = [1 => t('Mon'), 2 => t('Tue'), 3 => t('Wed'), 4 => t('Thu'), 5 => t('Fri'), 6 => t('Sat'), 7 => t('Sun')];
$offDays = array_diff(array_keys($weekdays), working_weekdays());
?>
<div class="mb-2 small"><a href="<?= e(url('attendance')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Attendance')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Holidays')) ?></h1>
  <div class="actions">
    <div class="btn-group">
      <a class="btn btn-outline-secondary" href="<?= e(url('attendance', ['a' => 'holidays', 'year' => $year - 1])) ?>"><i class="bi bi-chevron-left flip-rtl"></i></a>
      <span class="btn btn-outline-secondary disabled fw-semibold text-body"><?= (int)$year ?></span>
      <a class="btn btn-outline-secondary" href="<?= e(url('attendance', ['a' => 'holidays', 'year' => $year + 1])) ?>"><i class="bi bi-chevron-right flip-rtl"></i></a>
    </div>
  </div>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card table-card">
      <table class="table table-sm align-middle">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Date')) ?></th><th><?= e(t('Day')) ?></th><th><?= e(t('Holiday')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($list as $h): ?>
          <tr class="<?= $h['holiday_date'] < today() ? 'text-muted' : '' ?>">
            <td class="ps-3 text-nowrap"><?= e(fmt_date($h['holiday_date'])) ?></td>
            <td><?= e(t(date('D', strtotime($h['holiday_date'])))) ?></td>
            <td><?= e($h['name']) ?></td>
            <td class="text-end pe-3">
              <?php if (!attendance_locked($h['holiday_date'])): ?>
                <form method="post" action="<?= e(url('attendance', ['a' => 'holiday_delete'])) ?>" class="d-inline" data-confirm="<?= e(t('Remove this holiday?')) ?>">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
                  <button class="btn btn-sm btn-link text-danger p-0" title="<?= e(t('Remove')) ?>" aria-label="<?= e(t('Remove')) ?>"><i class="bi bi-trash"></i></button>
                </form>
              <?php else: ?><i class="bi bi-lock text-muted" title="<?= e(t('Attendance for this month is locked for payroll.')) ?>"></i><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="4" class="text-center text-muted py-4"><?= e(t('No holidays in :year yet.', ['year' => $year])) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <p class="small text-muted mt-2"><?= e(t('Weekly offs: :days.', ['days' => $offDays ? implode(', ', array_map(fn($d) => $weekdays[$d], $offDays)) : t('none')])) ?>
      <a href="<?= e(url('attendance', ['a' => 'settings'])) ?>"><?= e(t('Change')) ?></a></p>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><?= e(t('Add a holiday')) ?></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('attendance', ['a' => 'holidays', 'year' => $year])) ?>">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label" for="holiday_date"><?= e(t('Date')) ?></label>
            <input type="date" class="form-control" id="holiday_date" name="holiday_date" required value="<?= e(old('holiday_date')) ?>"></div>
          <div class="mb-3"><label class="form-label" for="name"><?= e(t('Name')) ?></label>
            <input type="text" class="form-control" id="name" name="name" maxlength="100" required value="<?= e(old('name')) ?>" placeholder="<?= e(t('e.g. Pongal')) ?>"></div>
          <button class="btn btn-primary"><?= e(t('Add holiday')) ?></button>
        </form>
        <p class="small text-muted mt-3 mb-0"><?= e(t('Holidays are not working days: nobody is marked absent, leave does not count them, and they are paid days.')) ?></p>
      </div>
    </div>
  </div>
</div>
