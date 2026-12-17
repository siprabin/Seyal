<?php /** My payslips card. Needs $payslips (payslips_for()) and $years (fy_years()). */ ?>
<div class="card table-card mb-3">
  <div class="card-header d-flex align-items-center gap-2">
    <span class="fw-semibold"><i class="bi bi-file-earmark-text"></i> <?= e(t('Payslips')) ?></span>
    <?php if ($years): ?><a class="btn btn-sm btn-outline-secondary ms-auto" href="<?= e(url('salary', ['a' => 'statement'])) ?>"><i class="bi bi-calendar3"></i> <?= e(t('Yearly statement')) ?></a><?php endif; ?>
  </div>
  <?php if (!$payslips): ?>
    <div class="card-body small text-muted"><?= e(t('Your payslips will appear here to view and download once payroll is run each month.')) ?></div>
  <?php else: ?>
    <ul class="list-group list-group-flush">
      <?php foreach (array_slice($payslips, 0, 12) as $ps): ?>
        <li class="list-group-item d-flex align-items-center gap-2">
          <span><?= e(payroll_month_label($ps['month'])) ?></span>
          <?php if ($ps['revised']): ?><span class="badge bg-warning-subtle text-warning-emphasis"><?= e(t('Revised')) ?></span><?php endif; ?>
          <a class="btn btn-sm btn-outline-primary ms-auto" href="<?= e(url('salary', ['a' => 'payslip', 'id' => $ps['id']])) ?>"><i class="bi bi-download"></i> <?= e(t('View / download')) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (count($payslips) > 12): ?><div class="card-body small text-muted py-2"><?= e(t('Older payslips are in the yearly statement.')) ?></div><?php endif; ?>
  <?php endif; ?>
</div>
