<?php $statuses = leave_statuses(); ?>
<div class="mb-2 small"><a href="<?= e(url('leave')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My leave')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Leave requests')) ?></h1>
  <div class="actions">
    <?php if (hr_can_view()): ?><a href="<?= e(url('leave', ['a' => 'balances'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-table"></i> <?= e(t('Balances')) ?></a><?php endif; ?>
    <?php if (attendance_can_view()): ?><a href="<?= e(url('attendance', ['month' => $f['month']])) ?>" class="btn btn-outline-secondary"><i class="bi bi-calendar-check"></i> <?= e(t('Attendance')) ?></a><?php endif; ?>
  </div>
</div>
<form class="row g-2 mb-3 filters js-autosubmit" method="get">
  <input type="hidden" name="p" value="leave"><input type="hidden" name="a" value="requests">
  <div class="col-12 col-md-3"><input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('Search name or email')) ?>"></div>
  <div class="col-6 col-md-auto"><input type="month" class="form-control" name="month" value="<?= e($f['month']) ?>" aria-label="<?= e(t('Month')) ?>"></div>
  <div class="col-6 col-md-auto">
    <select name="status" class="form-select">
      <option value="all"><?= e(t('All statuses')) ?></option>
      <?php foreach ($statuses as $k => $s): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="type" class="form-select">
      <option value=""><?= e(t('All leave types')) ?></option>
      <?php foreach ($types as $lt): ?><option value="<?= (int)$lt['id'] ?>"<?= selected($f['type'], $lt['id']) ?>><?= e($lt['code'] . ' · ' . $lt['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr><th class="ps-3"><?= e(t('Name')) ?></th><th><?= e(t('Dates')) ?></th><th><?= e(t('Type')) ?></th><th class="text-end"><?= e(t('Days')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('leave', ['a' => 'view', 'id' => $r['id']])) ?>"><?= e($r['name']) ?></a></td>
        <td class="small"><?= e(leave_dates_label($r)) ?></td>
        <td><span class="badge bg-light text-dark border"><?= e($r['type_code']) ?></span></td>
        <td class="text-end"><?= e(fmt_days((float)$r['days'])) ?></td>
        <td><?= badge($statuses, $r['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(t('No leave requests here.')) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
