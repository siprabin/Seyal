<?php $selfView = true; ?>
<div class="page-head">
  <h1><?= e(t('My salary')) ?></h1>
</div>

<?php if (!$current): ?>
  <div class="card"><div class="card-body text-muted"><i class="bi bi-info-circle"></i> <?= e(t('Your salary has not been added yet. HR adds it when you join.')) ?></div></div>
<?php else: ?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card table-card">
      <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold"><?= e($current['effective_from'] > today() ? t('Your salary') : t('Current salary')) ?></span>
        <span class="badge bg-light text-dark border"><?= e(t('CTC :amount a year', ['amount' => fmt_money($current['ctc_annual'])])) ?></span>
        <span class="small text-muted ms-auto"><?= e($current['effective_from'] > today() ? t('From :date', ['date' => fmt_date($current['effective_from'])]) : t('Since :date', ['date' => fmt_date($current['effective_from'])])) ?></span>
      </div>
      <?php $target = $current; require APP_ROOT . '/views/salary/_breakdown.php'; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header fw-semibold"><i class="bi bi-file-earmark-text"></i> <?= e(t('Payslips')) ?></div>
      <div class="card-body small text-muted"><?= e(t('Your payslips will appear here to view and download once payroll is run each month.')) ?></div>
    </div>
    <?php if ($offer): ?>
      <div class="card mb-3">
        <div class="card-body d-flex align-items-center gap-2">
          <i class="bi bi-envelope-paper fs-4 text-muted"></i>
          <div><div class="fw-semibold"><?= e(t('Offer letter')) ?></div><div class="small text-muted"><?= e(fmt_date(substr($offer['created_at'], 0, 10))) ?> · <?= offer_badge($offer) ?></div></div>
          <a class="btn btn-sm btn-outline-primary ms-auto" href="<?= e(url('salary', ['a' => 'my_offer', 'id' => $offer['id']])) ?>" target="_blank" rel="noopener"><?= e(t('View')) ?></a>
        </div>
      </div>
    <?php endif; ?>
    <div class="card table-card mb-3">
      <div class="card-header fw-semibold"><?= e(t('Salary history')) ?></div>
      <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('From')) ?></th><th class="text-end"><?= e(t('Annual CTC')) ?></th><th class="text-end pe-3"><?= e(t('Change')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($revs as $i => $r): $prev = $revs[$i + 1] ?? null;
          $pct = $prev && $prev['ctc_annual'] > 0 ? ($r['ctc_annual'] - $prev['ctc_annual']) / $prev['ctc_annual'] * 100 : null; ?>
          <tr>
            <td class="ps-3 text-nowrap"><?= e(fmt_date($r['effective_from'])) ?><?php if ((int)$r['id'] === (int)$current['id']): ?> <span class="badge bg-success-subtle text-success-emphasis"><?= e(t('Current')) ?></span><?php endif; ?></td>
            <td class="text-end"><?= e(fmt_money($r['ctc_annual'])) ?></td>
            <td class="text-end pe-3 small <?= $pct === null ? '' : ($pct >= 0 ? 'text-success' : 'text-danger') ?>"><?= $pct === null ? '—' : e(($pct >= 0 ? '+' : '') . number_format($pct, 1) . '%') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
    <div class="card">
      <div class="card-header fw-semibold"><?= e(t('Income tax')) ?></div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Tax regime')) ?></span><span><?= e(tax_regimes()[$current['tax_regime']]) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Taxable income (yearly)')) ?></span><span><?= e(fmt_money($breakdown['calc']['taxable_year'])) ?></span></li>
        <li class="list-group-item d-flex justify-content-between fw-semibold"><span><?= e(t('Income tax for the year (estimate)')) ?></span><span><?= e(fmt_money($breakdown['calc']['tax_year'])) ?></span></li>
      </ul>
      <div class="card-body small text-muted pt-2"><?= e(t('To change your tax regime or declare other income, please contact HR.')) ?></div>
    </div>
  </div>
</div>
<?php endif; ?>
