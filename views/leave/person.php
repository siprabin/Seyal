<?php
$kinds = [
    'accrual' => t('Credit'), 'carry' => t('Carried forward'), 'taken' => t('Taken'),
    'cancel' => t('Cancelled leave'), 'adjust' => t('Adjusted by HR'),
];
?>
<div class="mb-2 small"><a href="<?= e(hr_can_view() ? url('leave', ['a' => 'balances', 'year' => $year]) : url('leave')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(hr_can_view() ? t('Leave balances') : t('My leave')) ?></a></div>
<div class="page-head">
  <h1><?= e($person['name']) ?> <span class="text-muted fs-6 fw-normal"><?= e(t('Leave year :year', ['year' => leave_year_label($year)])) ?></span></h1>
  <div class="actions">
    <div class="btn-group">
      <a class="btn btn-outline-secondary" href="<?= e(url('leave', ['a' => 'person', 'id' => $person['id'], 'year' => $year - 1])) ?>"><i class="bi bi-chevron-left flip-rtl"></i></a>
      <span class="btn btn-outline-secondary disabled text-body"><?= e(leave_year_label($year)) ?></span>
      <a class="btn btn-outline-secondary" href="<?= e(url('leave', ['a' => 'person', 'id' => $person['id'], 'year' => $year + 1])) ?>"><i class="bi bi-chevron-right flip-rtl"></i></a>
    </div>
  </div>
</div>
<p class="small text-muted"><?= e($person['designation'] ?: $person['email']) ?><?= $person['employee_code'] ? ' · ' . e($person['employee_code']) : '' ?><?= $person['joining_date'] ? ' · ' . e(t('Joined :date', ['date' => fmt_date($person['joining_date'])])) : '' ?></p>

<div class="card table-card mb-3">
  <table class="table table-sm align-middle">
    <thead class="table-light"><tr><th class="ps-3"><?= e(t('Leave type')) ?></th><th class="text-end"><?= e(t('Credited')) ?></th><th class="text-end"><?= e(t('Taken')) ?></th><th class="text-end"><?= e(t('Waiting')) ?></th><th class="text-end pe-3"><?= e(t('Available')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($balances as $b): ?>
      <tr>
        <td class="ps-3"><span class="badge bg-light text-dark border me-1"><?= e($b['type']['code']) ?></span><?= e($b['type']['name']) ?></td>
        <td class="text-end"><?= $b['has_balance'] ? e(fmt_days($b['credited'])) : '—' ?></td>
        <td class="text-end"><?= e(fmt_days($b['taken'])) ?></td>
        <td class="text-end"><?= $b['pending'] ? e(fmt_days($b['pending'])) : '' ?></td>
        <td class="text-end pe-3 fw-semibold"><?= $b['has_balance'] ? e(fmt_days($b['available'])) : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <h2 class="h6"><?= e(t('Credits and debits')) ?></h2>
    <div class="card table-card">
      <table class="table table-sm align-middle">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Date')) ?></th><th><?= e(t('Type')) ?></th><th><?= e(t('What')) ?></th><th class="text-end pe-3"><?= e(t('Days')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($ledger as $l): ?>
          <tr>
            <td class="ps-3 small text-nowrap"><?= e(fmt_date(substr($l['created_at'], 0, 10))) ?></td>
            <td><span class="badge bg-light text-dark border"><?= e($l['code']) ?></span></td>
            <td class="small"><?= e($kinds[$l['kind']] ?? $l['kind']) ?><?= $l['period'] && $l['kind'] === 'accrual' ? ' · ' . e($l['period']) : '' ?>
              <?php if ($l['request_id']): ?> · <a href="<?= e(url('leave', ['a' => 'view', 'id' => $l['request_id']])) ?>"><?= e(t('Request')) ?></a><?php endif; ?>
              <?php if ($l['kind'] === 'adjust'): ?><div class="text-muted"><?= e($l['note']) ?><?= $l['by_name'] ? ' — ' . e($l['by_name']) : '' ?></div><?php endif; ?></td>
            <td class="text-end pe-3 <?= (float)$l['days'] < 0 ? 'text-danger' : 'text-success' ?>"><?= (float)$l['days'] > 0 ? '+' : '' ?><?= e(fmt_days((float)$l['days'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$ledger): ?><tr><td colspan="4" class="text-center text-muted py-4"><?= e(t('Nothing in this leave year.')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($canManage): ?>
    <div class="col-lg-5">
      <div class="card mb-3">
        <div class="card-header"><?= e(t('Adjust a balance')) ?></div>
        <div class="card-body">
          <form method="post" action="<?= e(url('leave', ['a' => 'adjust', 'year' => $year])) ?>">
            <?= csrf_field() ?><input type="hidden" name="user" value="<?= (int)$person['id'] ?>">
            <div class="row g-2 mb-2">
              <div class="col-7"><select class="form-select" name="leave_type_id" aria-label="<?= e(t('Leave type')) ?>" required>
                <?php foreach ($types as $lt): if (!leave_has_balance($lt)) continue; ?><option value="<?= (int)$lt['id'] ?>"><?= e($lt['code'] . ' · ' . $lt['name']) ?></option><?php endforeach; ?>
              </select></div>
              <div class="col-5"><input type="number" class="form-control" name="days" step="0.01" min="-365" max="365" required placeholder="<?= e(t('e.g. 2 or -1')) ?>" aria-label="<?= e(t('Days')) ?>"></div>
            </div>
            <input type="text" class="form-control mb-2" name="note" maxlength="255" required placeholder="<?= e(t('Reason, e.g. opening balance')) ?>" aria-label="<?= e(t('Reason')) ?>">
            <button class="btn btn-outline-primary btn-sm"><?= e(t('Save')) ?></button>
          </form>
          <p class="small text-muted mt-2 mb-0"><?= e(t('Use this for opening balances, compensatory days off or corrections. It applies to the leave year shown.')) ?></p>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><?= e(t('Add leave for :name', ['name' => $person['name']])) ?></div>
        <div class="card-body">
          <form method="post" action="<?= e(url('leave', ['a' => 'add_for'])) ?>">
            <?= csrf_field() ?><input type="hidden" name="user" value="<?= (int)$person['id'] ?>">
            <?php require APP_ROOT . '/views/leave/_fields.php'; ?>
            <button class="btn btn-primary btn-sm"><?= e(t('Add as approved')) ?></button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
