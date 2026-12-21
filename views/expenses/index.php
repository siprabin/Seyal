<?php $statuses = expense_statuses(); ?>
<div class="page-head">
  <h1><?= e(t('My expenses')) ?> <span class="text-muted fs-6 fw-normal"><?= (int)$year ?></span></h1>
  <div class="actions">
    <?php if ($waiting): ?><a href="<?= e(url('expenses', ['a' => 'approvals'])) ?>" class="btn btn-outline-warning"><i class="bi bi-inbox"></i> <?= e(t('To approve')) ?> <span class="badge rounded-pill bg-danger"><?= (int)$waiting ?></span></a><?php endif; ?>
    <?php if ($canList): ?><a href="<?= e(url('expenses', ['a' => 'all'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> <?= e(expense_can_manage() || payroll_can_view() ? t('All claims') : t('Team claims')) ?></a><?php endif; ?>
    <?php if (expense_can_manage()): ?><a href="<?= e(url('expenses', ['a' => 'settings'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> <?= e(t('Settings')) ?></a><?php endif; ?>
    <a href="<?= e(url('expenses', ['a' => 'new'])) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> <?= e(t('New claim')) ?></a>
  </div>
</div>

<div class="d-flex flex-wrap gap-3 mb-4">
  <?php foreach (['pending' => t('Waiting for approval'), 'approved' => t('Approved, to be paid'), 'paid' => t('Paid')] as $k => $label): ?>
    <div class="card leave-bal">
      <div class="card-body py-3">
        <div class="small text-muted"><?= e($label) ?></div>
        <div class="num mt-1"><?= e(fmt_money($totals[$k])) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="d-flex align-items-center mb-2">
      <h2 class="h6 mb-0"><?= e(t('My claims')) ?></h2>
      <div class="btn-group btn-group-sm ms-auto">
        <a class="btn btn-outline-secondary" href="<?= e(url('expenses', ['year' => $year - 1])) ?>"><i class="bi bi-chevron-left flip-rtl"></i></a>
        <span class="btn btn-outline-secondary disabled text-body"><?= (int)$year ?></span>
        <a class="btn btn-outline-secondary<?= $year >= (int)date('Y') ? ' disabled' : '' ?>" href="<?= e(url('expenses', ['year' => $year + 1])) ?>"><i class="bi bi-chevron-right flip-rtl"></i></a>
      </div>
    </div>
    <div class="card table-card">
      <table class="table table-hover align-middle">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Date')) ?></th><th><?= e(t('Category')) ?></th><th class="text-end"><?= e(t('Amount')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($claims as $c): ?>
          <tr>
            <td class="ps-3 text-nowrap"><a class="text-decoration-none" href="<?= e(url('expenses', ['a' => 'view', 'id' => $c['id']])) ?>"><?= e(fmt_date($c['expense_date'])) ?></a></td>
            <td><?= e($c['category']) ?><div class="small text-muted text-truncate" style="max-width:22rem"><?= e($c['description']) ?></div></td>
            <td class="text-end text-nowrap"><?= e(fmt_money((float)$c['amount'])) ?><?php if ($c['receipt_stored']): ?> <i class="bi bi-paperclip text-muted" title="<?= e(t('Receipt attached')) ?>"></i><?php endif; ?></td>
            <td><?= badge($statuses, $c['status']) ?><?php if ($c['run_month']): ?><div class="small text-muted"><?= e(t('Payroll :month', ['month' => payroll_month_label($c['run_month'])])) ?></div><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$claims): ?><tr><td colspan="4" class="text-center text-muted py-4"><?= e(t('No expense claims in this year.')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-body small">
        <div class="text-muted mb-1"><?= e(t('Your claims go to')) ?></div>
        <div class="fw-semibold"><?= e($approver['name'] ?? t('HR')) ?></div>
      </div>
    </div>
    <div class="card">
      <div class="card-body small text-muted">
        <i class="bi bi-info-circle"></i>
        <?= e(expense_via_payroll() ? t('Approved claims are paid with your next salary. They are not taxed.') : t('Approved claims are paid by HR.')) ?>
      </div>
    </div>
  </div>
</div>
