<?php
$statuses = expense_statuses();
$total = array_sum(array_map(fn($c) => in_array($c['status'], ['pending', 'approved', 'paid'], true) ? (float)$c['amount'] : 0, $list));
?>
<div class="mb-2 small"><a href="<?= e(url('expenses')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My expenses')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Expense claims')) ?></h1>
  <div class="actions">
    <a href="<?= e(current_url_with(['export' => 1])) ?>" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Excel')) ?></a>
    <?php if (expense_can_manage()): ?><a href="<?= e(url('expenses', ['a' => 'settings'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> <?= e(t('Settings')) ?></a><?php endif; ?>
  </div>
</div>
<form class="row g-2 mb-3 filters js-autosubmit" method="get">
  <input type="hidden" name="p" value="expenses"><input type="hidden" name="a" value="all">
  <div class="col-12 col-md-3"><input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('Search name, email or description')) ?>"></div>
  <div class="col-6 col-md-auto"><input type="month" class="form-control" name="month" value="<?= e($f['month']) ?>" aria-label="<?= e(t('Month')) ?>"></div>
  <div class="col-6 col-md-auto">
    <select name="status" class="form-select">
      <option value="all"><?= e(t('All statuses')) ?></option>
      <?php foreach ($statuses as $k => $s): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="category" class="form-select">
      <option value=""><?= e(t('All categories')) ?></option>
      <?php foreach ($categories as $cat): ?><option value="<?= e($cat) ?>"<?= selected($f['category'], $cat) ?>><?= e($cat) ?></option><?php endforeach; ?>
    </select>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr><th class="ps-3"><?= e(t('Name')) ?></th><th><?= e(t('Date')) ?></th><th><?= e(t('Category')) ?></th><th class="text-end"><?= e(t('Amount')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($list as $c): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('expenses', ['a' => 'view', 'id' => $c['id']])) ?>"><?= e($c['name']) ?></a></td>
        <td class="small text-nowrap"><?= e(fmt_date($c['expense_date'])) ?></td>
        <td><?= e($c['category']) ?><div class="small text-muted text-truncate" style="max-width:20rem"><?= e($c['description']) ?></div></td>
        <td class="text-end text-nowrap"><?= e(fmt_money((float)$c['amount'])) ?><?php if ($c['receipt_stored']): ?> <i class="bi bi-paperclip text-muted"></i><?php endif; ?></td>
        <td><?= badge($statuses, $c['status']) ?><?php if ($c['run_month']): ?><div class="small text-muted"><?= e(t('Payroll :month', ['month' => payroll_month_label($c['run_month'])])) ?></div><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(t('No expense claims here.')) ?></td></tr><?php endif; ?>
    </tbody>
    <?php if ($list): ?><tfoot><tr><td colspan="3" class="ps-3 small text-muted"><?= e(t('Total, not counting rejected and cancelled')) ?></td><td class="text-end fw-semibold text-nowrap"><?= e(fmt_money($total)) ?></td><td></td></tr></tfoot><?php endif; ?>
  </table>
</div>
