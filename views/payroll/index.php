<?php $manage = payroll_can_manage(); ?>
<div class="page-head">
  <h1><?= e(t('Payroll')) ?></h1>
  <div class="actions d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(url('payroll', ['a' => 'rules'])) ?>"><i class="bi bi-journal-text"></i> <?= e(t('Statutory rules')) ?></a>
    <?php if (salary_can_view()): ?><a class="btn btn-outline-secondary" href="<?= e(url('salary')) ?>"><i class="bi bi-cash-stack"></i> <?= e(t('Salaries')) ?></a><?php endif; ?>
  </div>
</div>

<?php if ($manage): ?>
  <form method="post" action="<?= e(url('payroll', ['a' => 'start'])) ?>" class="card mb-3">
    <?= csrf_field() ?>
    <div class="card-body d-flex flex-wrap align-items-end gap-3">
      <div>
        <label class="form-label" for="month"><?= e(t('Run payroll for')) ?></label>
        <input type="month" class="form-control" id="month" name="month" value="<?= e($suggest) ?>" max="<?= e(date('Y-m')) ?>" required>
      </div>
      <button class="btn btn-primary"><i class="bi bi-calculator"></i> <?= e(t('Work out payroll')) ?></button>
      <p class="small text-muted mb-0 flex-grow-1" style="min-width:16rem"><?= e(t('Uses each person\'s salary and the attendance sheet for the month. Lock the month\'s attendance before approving.')) ?></p>
    </div>
  </form>
<?php endif; ?>

<div class="card table-card">
  <div class="table-responsive">
  <table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr>
      <th class="ps-3"><?= e(t('Month')) ?></th><th><?= e(t('Status')) ?></th><th class="text-end"><?= e(t('People')) ?></th>
      <th class="text-end"><?= e(t('Gross pay')) ?></th><th class="text-end"><?= e(t('Net pay')) ?></th><th class="text-end pe-3"><?= e(t('Cost to company')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($runs as $r): $t = $totals[(int)$r['id']]; ?>
      <tr>
        <td class="ps-3"><a href="<?= e(url('payroll', ['a' => 'run', 'id' => $r['id']])) ?>" class="fw-semibold text-decoration-none"><?= e(payroll_month_label($r['month'])) ?></a></td>
        <td><?= payroll_status_badge($r['status']) ?><?php if ($r['flagged'] && $r['status'] !== 'locked'): ?> <span class="badge bg-warning-subtle text-warning-emphasis" title="<?= e(t('People with something to check')) ?>"><i class="bi bi-exclamation-triangle"></i> <?= (int)$r['flagged'] ?></span><?php endif; ?></td>
        <td class="text-end"><?= (int)$r['people'] ?></td>
        <td class="text-end"><?= e(fmt_money($t['gross'])) ?></td>
        <td class="text-end fw-semibold"><?= e(fmt_money($t['net'])) ?></td>
        <td class="text-end pe-3"><?= e(fmt_money($t['employer_cost'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$runs): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('No payroll has been run yet.')) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
