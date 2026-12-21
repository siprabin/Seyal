<?php
$manage = payroll_can_manage();
$id = (int)$run['id'];
$label = payroll_month_label($run['month']);
$status = $run['status'];
$exp = fn(string $type) => url('payroll', ['a' => 'export', 'id' => $id, 'type' => $type]);
$diff = function (float $now, ?float $before): string {
    if ($before === null) {
        return '<span class="text-muted">—</span>';
    }
    $d = $now - $before;
    if (abs($d) < 1) {
        return '<span class="text-muted">' . e(t('same')) . '</span>';
    }
    return '<span class="' . ($d > 0 ? 'text-success' : 'text-danger') . '">' . ($d > 0 ? '+' : '') . e(fmt_money($d)) . '</span>';
};
$flagged = count(array_filter($items, fn($i) => !empty($i['d']['warnings'])));
$revision = (int)$run['revision'];
?>
<div class="mb-2 small"><a href="<?= e(url('payroll')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Payroll')) ?></a></div>
<div class="page-head">
  <h1 class="d-flex align-items-center gap-2 flex-wrap"><?= e($label) ?> <?= payroll_status_badge($status) ?></h1>
  <div class="actions d-flex flex-wrap gap-2">
    <div class="dropdown">
      <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="bi bi-download"></i> <?= e(t('Export')) ?></button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= e($exp('register')) ?>"><i class="bi bi-table me-2"></i><?= e(t('Payroll register (Excel)')) ?></a></li>
        <?php if ($manage): ?><li><a class="dropdown-item" href="<?= e($exp('bank')) ?>" data-confirm="<?= e(t('This file has everyone\'s bank account numbers. Keep it safe.')) ?>"><i class="bi bi-bank me-2"></i><?= e(t('Bank transfer (Excel)')) ?></a></li><?php endif; ?>
        <?php if ($statExports = pack_call('exports')): ?>
          <li><hr class="dropdown-divider"></li>
          <?php foreach ($statExports as $type => $label): if (in_array($type, ['wps', 'inputs'], true) && !$manage) { continue; } ?>
            <li><a class="dropdown-item" href="<?= e($exp($type)) ?>"<?= in_array($type, ['wps', 'inputs'], true) ? ' data-confirm="' . e(t('This file has everyone\'s bank account numbers. Keep it safe.')) . '"' : '' ?>><i class="bi bi-<?= in_array($type, ['ecr', 'wps'], true) ? 'file-text' : 'file-earmark-spreadsheet' ?> me-2"></i><?= e($label) ?></a></li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ul>
    </div>
    <?php if ($manage && $status === 'draft'): ?>
      <form method="post" action="<?= e(url('payroll', ['a' => 'recalculate', 'id' => $id])) ?>"><?= csrf_field() ?>
        <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> <?= e(t('Work out again')) ?></button></form>
      <form method="post" action="<?= e(url('payroll', ['a' => 'approve', 'id' => $id])) ?>" data-confirm="<?= e(t('Approve the payroll for :month?', ['month' => $label])) ?>"><?= csrf_field() ?>
        <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> <?= e(t('Approve')) ?></button></form>
    <?php elseif ($manage && $status === 'approved'): ?>
      <form method="post" action="<?= e(url('payroll', ['a' => 'reopen', 'id' => $id])) ?>"><?= csrf_field() ?>
        <button class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i> <?= e(t('Back to draft')) ?></button></form>
      <form method="post" action="<?= e(url('payroll', ['a' => 'lock', 'id' => $id])) ?>" data-confirm="<?= e(t('Lock the payroll for :month? Payslips are then published to everyone in it.', ['month' => $label])) ?>"><?= csrf_field() ?>
        <button class="btn btn-success"><i class="bi bi-lock"></i> <?= e(t('Lock')) ?></button></form>
    <?php elseif ($manage && $status === 'locked'): ?>
      <?php if (payroll_can_unlock($run)): ?>
        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#unlockBox"><i class="bi bi-unlock"></i> <?= e(t('Unlock to correct')) ?></button>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="small text-muted mb-3">
  <?= e(t('Worked out by :name on :date.', ['name' => $run['calculated_by_name'] ?? '—', 'date' => fmt_datetime((string)$run['calculated_at'])])) ?>
  <?php if ($run['approved_at']): ?> · <?= e(t('Approved by :name on :date.', ['name' => $run['approved_by_name'] ?? '—', 'date' => fmt_datetime($run['approved_at'])])) ?><?php endif; ?>
  <?php if ($run['locked_at']): ?> · <?= e(t('Locked by :name on :date.', ['name' => $run['locked_by_name'] ?? '—', 'date' => fmt_datetime($run['locked_at'])])) ?><?php endif; ?>
</div>

<?php if ($revision > 0): ?>
  <div class="alert alert-light border py-2 small"><i class="bi bi-arrow-repeat"></i> <?= e(t('Corrected payroll (version :n). Reason: :reason', ['n' => $revision + 1, 'reason' => (string)$run['reopen_reason']])) ?>
    <?php if ($status !== 'locked'): ?><?= e(t('When it is locked again, people whose pay changed get a revised payslip.')) ?><?php endif; ?></div>
<?php endif; ?>
<?php if ($manage && $status === 'locked' && payroll_can_unlock($run)): ?>
  <div class="collapse" id="unlockBox">
    <form method="post" action="<?= e(url('payroll', ['a' => 'unlock', 'id' => $id])) ?>" class="card card-body mb-3 border-danger-subtle">
      <?= csrf_field() ?>
      <p class="small mb-2"><?= e(t('Unlocking makes this payroll a draft again so you can correct it. The figures as they are now are kept as history. Employees cannot see this month\'s payslip until it is locked again.')) ?></p>
      <div class="d-flex flex-wrap gap-2">
        <input class="form-control" name="reason" maxlength="255" required placeholder="<?= e(t('Why is it being corrected?')) ?>" style="max-width:480px">
        <button class="btn btn-danger"><i class="bi bi-unlock"></i> <?= e(t('Unlock')) ?></button>
      </div>
    </form>
  </div>
<?php endif; ?>

<?php if ($status !== 'locked' && !$attendanceLocked): ?>
  <div class="alert alert-warning py-2"><i class="bi bi-calendar-x"></i> <?= e(t('The attendance for :month is not locked yet. Lock it on the attendance month sheet, then work out the payroll again before approving.', ['month' => $label])) ?>
    <?php if (attendance_can_view()): ?><a href="<?= e(url('attendance', ['month' => $run['month']])) ?>"><?= e(t('Open the month sheet')) ?></a><?php endif; ?></div>
<?php endif; ?>
<?php if ($status === 'draft' && payroll_two_person()): ?>
  <div class="alert alert-info py-2 small"><i class="bi bi-people"></i> <?= e(t('A second person must approve: someone who did not work out or change this payroll.')) ?></div>
<?php endif; ?>
<?php if ($expensesWaiting): ?>
  <div class="alert alert-warning py-2 small"><i class="bi bi-receipt-cutoff"></i> <?= e(t(':n approved expense claim(s) are not in this payroll yet. Work it out again to add them.', ['n' => $expensesWaiting])) ?></div>
<?php endif; ?>
<?php if ($missing): ?>
  <div class="alert alert-light border py-2 small"><i class="bi bi-person-dash"></i> <?= e(t('Not in this payroll (no salary for the month): :names.', ['names' => implode(', ', array_column($missing, 'name'))])) ?>
    <?php if (salary_can_manage()): ?><a href="<?= e(url('salary', ['missing' => 1])) ?>"><?= e(t('Add salaries')) ?></a><?php endif; ?></div>
<?php endif; ?>
<?php if (payroll_by_provider() && $items): $withResults = count(array_filter($items, fn($i) => !empty($i['d']['provider']))); ?>
  <div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
      <div class="me-auto">
        <div class="fw-semibold"><i class="bi bi-building-check"></i> <?= e(t('Payroll provider')) ?></div>
        <div class="small <?= $withResults === count($items) ? 'text-success' : 'text-muted' ?>"><?= e(t('Results imported for :n of :total people.', ['n' => $withResults, 'total' => count($items)])) ?>
          <?php if ($withResults < count($items) && $status === 'draft'): ?><?= e(t('Send them the inputs, then import their results before approving.')) ?><?php endif; ?></div>
      </div>
      <?php if ($manage): ?>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e($exp('inputs')) ?>" data-confirm="<?= e(t('This file has everyone\'s bank account numbers. Keep it safe.')) ?>"><i class="bi bi-box-arrow-up"></i> <?= e(t('Inputs')) ?></a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e($exp('results_template')) ?>"><i class="bi bi-file-earmark-spreadsheet"></i> <?= e(t('Results template')) ?></a>
        <?php if ($status === 'draft'): ?>
        <form method="post" action="<?= e(url('payroll', ['a' => 'import', 'id' => $id])) ?>" enctype="multipart/form-data" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="file" class="form-control form-control-sm" name="results" accept=".csv,.xlsx,.txt" required aria-label="<?= e(t('Results file')) ?>">
          <button class="btn btn-primary btn-sm text-nowrap"><i class="bi bi-box-arrow-in-down"></i> <?= e(t('Import results')) ?></button>
        </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <?php foreach ([
      [t('People'), (string)$totals['people'], $flagged ? t(':n to check', ['n' => $flagged]) : ''],
      [t('Gross pay'), fmt_money($totals['gross']), $prevTotals ? t('Last month :amount', ['amount' => fmt_money($prevTotals['gross'])]) : ''],
      [t('Deductions'), fmt_money($totals['total_deductions']), implode(' · ', array_map(fn($code, $l) => ($code === 'TDS' && !pack_has('pf_esi') ? $l[0] : $code) . ' ' . fmt_money($l[1]), array_keys($totals['employee']), $totals['employee']))],
      [t('Net pay'), fmt_money($totals['net']), $prevTotals ? t('Last month :amount', ['amount' => fmt_money($prevTotals['net'])]) : ''],
      [t('Cost to company'), fmt_money($totals['employer_cost']), pack_has('pf_esi')
          ? t('Employer PF :pf · ESI :esi', ['pf' => fmt_money(($totals['employer']['PF_ER'][1] ?? 0) + ($totals['employer']['PF_ADMIN'][1] ?? 0)), 'esi' => fmt_money($totals['employer']['ESI_ER'][1] ?? 0)])
          : (array_sum(array_column($totals['employer'], 1)) > 0 ? t('Employer contributions :amount', ['amount' => fmt_money(array_sum(array_column($totals['employer'], 1)))])
              : ($totals['benefits'] ? t('Employer benefits :amount', ['amount' => fmt_money($totals['benefits'])]) : ''))],
    ] as [$k, $v, $sub]): ?>
    <div class="col-6 col-lg">
      <div class="card h-100"><div class="card-body py-2">
        <div class="small text-muted"><?= e($k) ?></div>
        <div class="fs-5 fw-semibold"><?= e($v) ?></div>
        <?php if ($sub !== ''): ?><div class="small text-muted"><?= e($sub) ?></div><?php endif; ?>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card table-card">
  <div class="table-responsive">
  <table class="table table-hover table-sm align-middle mb-0">
    <thead class="table-light"><tr>
      <th class="ps-3"><?= e(t('Name')) ?></th>
      <th class="text-end"><?= e(t('Paid days')) ?></th><th class="text-end"><?= e(t('Unpaid days')) ?></th>
      <th class="text-end"><?= e(t('Gross pay')) ?></th><th class="text-end"><?= e(t('Deductions')) ?></th>
      <th class="text-end"><?= e(t('Net pay')) ?></th><th class="text-end"><?= e(t('Change')) ?></th><th class="pe-3"></th>
    </tr></thead>
    <tbody>
    <?php foreach ($items as $i): $d = $i['d']; $c = $d['calc']; $w = $d['warnings'] ?? []; ?>
      <tr>
        <td class="ps-3"><a class="text-decoration-none fw-semibold" href="<?= e(url('payroll', ['a' => 'item', 'id' => $i['id']])) ?>"><?= e($i['name']) ?></a>
          <div class="small text-muted"><?= e(trim(($i['employee_code'] ?? '') . ' · ' . ($i['department'] ?? ''), ' ·')) ?></div></td>
        <td class="text-end"><?= e(fmt_days((float)$d['paid_days'])) ?><span class="text-muted small">/<?= (int)$d['days_in_month'] ?></span></td>
        <td class="text-end<?= $d['unpaid_days'] > 0 ? ' text-danger' : ' text-muted' ?>"><?= e(fmt_days((float)$d['unpaid_days'])) ?></td>
        <td class="text-end"><?= e(fmt_money($c['gross'])) ?></td>
        <td class="text-end text-muted"><?= e(fmt_money($c['total_deductions'])) ?></td>
        <td class="text-end fw-semibold<?= $c['net'] < 0 ? ' text-danger' : '' ?>"><?= e(fmt_money($c['net'])) ?></td>
        <td class="text-end small"><?= $diff((float)$c['net'], $prevNet[(int)$i['user_id']] ?? null) ?></td>
        <td class="pe-3 text-nowrap">
          <?php if (!empty($d['adjustments'])): ?><i class="bi bi-plus-slash-minus text-primary" title="<?= e(t('Has adjustments')) ?>"></i><?php endif; ?>
          <?php if ($w): ?><i class="bi bi-exclamation-triangle-fill text-warning" title="<?= e(implode("\n", $w)) ?>"></i><?php endif; ?>
          <a class="ms-1 text-decoration-none" href="<?= e(url('payroll', ['a' => 'payslip', 'id' => $i['id']])) ?>" title="<?= e(t('Payslip')) ?>"><i class="bi bi-file-earmark-text"></i></a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="8" class="text-center text-muted py-4"><?= e(t('Nobody has a salary for this month yet.')) ?></td></tr><?php endif; ?>
    </tbody>
    <?php if ($items): ?>
    <tfoot class="table-light fw-semibold"><tr>
      <td class="ps-3"><?= e(t('Total')) ?></td><td class="text-end"><?= e(fmt_days($totals['paid_days'])) ?></td><td class="text-end"><?= e(fmt_days($totals['unpaid_days'])) ?></td>
      <td class="text-end"><?= e(fmt_money($totals['gross'])) ?></td><td class="text-end"><?= e(fmt_money($totals['total_deductions'])) ?></td>
      <td class="text-end"><?= e(fmt_money($totals['net'])) ?></td><td class="text-end small"><?= $prevTotals ? $diff($totals['net'], $prevTotals['net']) : '' ?></td><td></td>
    </tr></tfoot>
    <?php endif; ?>
  </table>
  </div>
</div>
<?php if ($manage && $status === 'draft' && $revision === 0): ?>
  <form method="post" action="<?= e(url('payroll', ['a' => 'delete', 'id' => $id])) ?>" class="mt-3" data-confirm="<?= e(t('Delete this draft payroll? Adjustments entered in it are lost.')) ?>">
    <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> <?= e(t('Delete draft')) ?></button></form>
<?php endif; ?>
