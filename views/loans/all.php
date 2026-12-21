<?php $statuses = loan_statuses(); $kinds = loan_kinds(); ?>
<div class="mb-2 small"><a href="<?= e(url('loans')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My loans')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Loans and advances')) ?></h1>
  <div class="actions">
    <a href="<?= e(current_url_with(['export' => 1])) ?>" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Excel')) ?></a>
    <?php if (loan_can_manage()): ?>
      <a href="<?= e(url('loans', ['a' => 'settings'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> <?= e(t('Settings')) ?></a>
      <a href="<?= e(url('loans', ['a' => 'new', 'for' => 'other'])) ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> <?= e(t('Add for someone')) ?></a>
    <?php endif; ?>
  </div>
</div>
<form class="row g-2 mb-3 filters js-autosubmit" method="get">
  <input type="hidden" name="p" value="loans"><input type="hidden" name="a" value="all">
  <div class="col-12 col-md-3"><input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('Search name, email or employee ID')) ?>"></div>
  <div class="col-6 col-md-auto">
    <select name="status" class="form-select">
      <option value="open"<?= selected($f['status'], 'open') ?>><?= e(t('Open')) ?></option>
      <option value="all"<?= selected($f['status'], 'all') ?>><?= e(t('All statuses')) ?></option>
      <?php foreach ($statuses as $k => $s): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="kind" class="form-select">
      <option value=""><?= e(t('Loans and advances')) ?></option>
      <?php foreach ($kinds as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($f['kind'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr><th class="ps-3"><?= e(t('Name')) ?></th><th><?= e(t('Type')) ?></th><th class="text-end"><?= e(t('Amount')) ?></th><th class="text-end"><?= e(t('Monthly instalment')) ?></th><th class="text-end"><?= e(t('Still owed')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($list as $l): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('loans', ['a' => 'view', 'id' => $l['id']])) ?>"><?= e($l['name']) ?></a><div class="small text-muted"><?= e(fmt_date(substr($l['created_at'], 0, 10))) ?></div></td>
        <td><?= e($kinds[$l['kind']]) ?></td>
        <td class="text-end text-nowrap"><?= e(fmt_money((float)$l['amount'])) ?></td>
        <td class="text-end text-nowrap"><?= in_array($l['status'], ['approved', 'active'], true) ? e(fmt_money((float)$l['installment'])) : '' ?></td>
        <td class="text-end text-nowrap"><?= $l['balance'] !== null ? e(fmt_money((float)$l['balance'])) : '' ?></td>
        <td><?= badge($statuses, $l['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('No loans or advances.')) ?></td></tr><?php endif; ?>
    </tbody>
    <?php if ($owed > 0): ?><tfoot><tr><td colspan="4" class="ps-3 small text-muted"><?= e(t('Still owed on the loans listed')) ?></td><td class="text-end fw-semibold text-nowrap"><?= e(fmt_money($owed)) ?></td><td></td></tr></tfoot><?php endif; ?>
  </table>
</div>
