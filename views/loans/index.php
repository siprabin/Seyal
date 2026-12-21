<?php
$statuses = loan_statuses();
$kinds = loan_kinds();
$open = array_filter($loans, fn($l) => in_array($l['status'], ['pending', 'approved', 'active'], true));
?>
<div class="page-head">
  <h1><?= e(t('My loans')) ?></h1>
  <div class="actions">
    <?php if (loan_can_manage() || payroll_can_view()): ?><a href="<?= e(url('loans', ['a' => 'all'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> <?= e(t('All loans')) ?><?php if ($waiting): ?> <span class="badge rounded-pill bg-danger"><?= (int)$waiting ?></span><?php endif; ?></a><?php endif; ?>
    <?php if (loan_can_manage()): ?>
      <a href="<?= e(url('loans', ['a' => 'settings'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> <?= e(t('Settings')) ?></a>
      <a href="<?= e(url('loans', ['a' => 'new', 'for' => 'other'])) ?>" class="btn btn-outline-primary"><i class="bi bi-person-plus"></i> <?= e(t('Add for someone')) ?></a>
    <?php endif; ?>
    <?php if (loan_requests_on()): ?><a href="<?= e(url('loans', ['a' => 'new'])) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> <?= e(t('Ask for a loan or advance')) ?></a><?php endif; ?>
  </div>
</div>

<?php if ($open): ?>
<div class="d-flex flex-wrap gap-3 mb-4">
  <?php foreach ($open as $l): ?>
    <a class="card leave-bal text-decoration-none text-body" href="<?= e(url('loans', ['a' => 'view', 'id' => $l['id']])) ?>">
      <div class="card-body py-3">
        <div class="small text-muted"><?= e($kinds[$l['kind']]) ?> · <?= e(fmt_money((float)$l['amount'])) ?></div>
        <?php if ($l['status'] === 'active'): ?>
          <div class="num mt-1"><?= e(fmt_money((float)$l['balance'])) ?></div>
          <div class="small text-muted"><?= e(t('still owed · :amount a month', ['amount' => fmt_money((float)$l['installment'])])) ?></div>
        <?php else: ?>
          <div class="mt-2"><?= badge($statuses, $l['status']) ?></div>
        <?php endif; ?>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card table-card">
      <table class="table table-hover align-middle">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Asked on')) ?></th><th><?= e(t('Type')) ?></th><th class="text-end"><?= e(t('Amount')) ?></th><th class="text-end"><?= e(t('Still owed')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($loans as $l): ?>
          <tr>
            <td class="ps-3 text-nowrap"><a class="text-decoration-none" href="<?= e(url('loans', ['a' => 'view', 'id' => $l['id']])) ?>"><?= e(fmt_date(substr($l['created_at'], 0, 10))) ?></a></td>
            <td><?= e($kinds[$l['kind']]) ?><div class="small text-muted text-truncate" style="max-width:18rem"><?= e($l['reason']) ?></div></td>
            <td class="text-end text-nowrap"><?= e(fmt_money((float)$l['amount'])) ?></td>
            <td class="text-end text-nowrap"><?= $l['balance'] !== null ? e(fmt_money((float)$l['balance'])) : '' ?></td>
            <td><?= badge($statuses, $l['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$loans): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(t('No loans or advances.')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-body small text-muted">
        <i class="bi bi-info-circle"></i>
        <?= e(loan_requests_on() ? t('HR decides on requests and agrees the repayment plan with you. Repayments are taken from your salary each month until the loan is repaid; an advance is taken back in one go.') : t('Loans and advances are arranged with HR.')) ?>
      </div>
    </div>
  </div>
</div>
