<?php
$d = $item['d'];
$c = $d['calc'];
$editable = payroll_can_manage() && $run['status'] === 'draft';
$money = fn(float $v) => e(fmt_money($v));
$earn = array_filter($d['lines'], fn($l) => $l['kind'] === 'earning');
$ded = array_filter($d['lines'], fn($l) => $l['kind'] === 'deduction');
$benefits = array_filter($d['lines'], fn($l) => $l['kind'] === 'benefit');
$adj = $d['adjustments'] ?? [];
$presets = payroll_adjustment_presets();
$pl = pack_call('pay_lines', $c, $rules, $d['who'] ?? []);
$hasTax = pack_has('tax');
$amountValue = fn($v) => money_input_value($v);
?>
<div class="mb-2 small d-flex gap-3">
  <a href="<?= e(url('payroll', ['a' => 'run', 'id' => $run['id']])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(payroll_month_label($run['month'])) ?></a>
  <span class="ms-auto">
    <?php if ($prevId): ?><a class="text-decoration-none" href="<?= e(url('payroll', ['a' => 'item', 'id' => $prevId])) ?>"><i class="bi bi-chevron-left"></i> <?= e(t('Previous')) ?></a><?php endif; ?>
    <?php if ($nextId): ?><a class="text-decoration-none ms-3" href="<?= e(url('payroll', ['a' => 'item', 'id' => $nextId])) ?>"><?= e(t('Next')) ?> <i class="bi bi-chevron-right"></i></a><?php endif; ?>
  </span>
</div>
<div class="page-head">
  <h1 class="d-flex align-items-center gap-2 flex-wrap"><?= avatar($item['name']) ?> <?= e($item['name']) ?>
    <span class="text-muted fs-6 fw-normal"><?= e(trim(($item['employee_code'] ?? '') . ' · ' . ($item['designation'] ?? ''), ' ·')) ?></span></h1>
  <div class="actions"><?= payroll_status_badge($run['status']) ?></div>
</div>

<?php if (!empty($d['provider'])): $pv = $d['provider']; ?>
  <div class="alert alert-info py-2 small mb-2"><i class="bi bi-building-check"></i> <?= e(t('Figures from the payroll provider (:file, imported :date). Seyal worked out the days and salary sent to them.', ['file' => (string)($pv['file'] ?? ''), 'date' => fmt_datetime((string)($pv['imported_at'] ?? ''))])) ?></div>
<?php endif; ?>
<?php foreach ($d['warnings'] ?? [] as $w): ?>
  <div class="alert alert-warning py-2 small mb-2"><i class="bi bi-exclamation-triangle"></i> <?= e($w) ?></div>
<?php endforeach; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card table-card mb-3">
      <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold"><?= e(t('Pay for :month', ['month' => payroll_month_label($run['month'])])) ?></span>
        <span class="small text-muted ms-auto"><?= e(t(':paid of :days days paid', ['paid' => fmt_days((float)$d['paid_days']), 'days' => $d['days_in_month']])) ?><?php if ($d['unpaid_days'] > 0): ?> · <span class="text-danger"><?= e(t(':n unpaid', ['n' => fmt_days((float)$d['unpaid_days'])])) ?></span><?php endif; ?></span>
      </div>
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3"></th><th class="text-end"><?= e(t('Full month')) ?></th><th class="text-end pe-3"><?= e(t('This month')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($earn as $l): ?>
            <tr><td class="ps-3"><?= e($l['name']) ?><?php if (!empty($l['expense'])): ?> <a href="<?= e(url('expenses', ['a' => 'view', 'id' => $l['expense']])) ?>" class="badge bg-info-subtle text-info-emphasis text-decoration-none"><i class="bi bi-receipt-cutoff"></i> <?= e(t('Claim')) ?></a><?php elseif (!empty($l['provider'])): ?> <span class="badge bg-info-subtle text-info-emphasis"><?= e(t('Provider')) ?></span><?php elseif (!empty($l['adjustment'])): ?> <span class="badge bg-primary-subtle text-primary-emphasis"><?= e(t('Adjustment')) ?></span><?php endif; ?></td>
              <td class="text-end text-muted"><?= empty($l['adjustment']) ? $money((float)($l['full'] ?? 0)) : '' ?></td><td class="text-end pe-3"><?= $money((float)$l['amount']) ?></td></tr>
          <?php endforeach; ?>
          <tr class="fw-semibold table-group-divider"><td class="ps-3"><?= e(t('Gross pay')) ?></td><td></td><td class="text-end pe-3"><?= $money($c['gross']) ?></td></tr>
          <?php foreach ($pl['employee'] as $code => [$label, $amt, $hint]): if (!$amt && $code !== 'TDS') continue; ?>
            <tr><td class="ps-3"><?= e($label) ?><?php if ($hint !== ''): ?> <span class="small text-muted"><?= e($hint) ?></span><?php endif; ?><?php if ($code === 'TDS' && $d['tds_override'] !== null): ?> <span class="badge bg-secondary-subtle text-secondary-emphasis"><?= e(t('Set by hand')) ?></span><?php endif; ?></td><td></td><td class="text-end pe-3">−<?= $money($amt) ?></td></tr>
          <?php endforeach; ?>
          <?php foreach ($ded as $l): ?>
            <tr><td class="ps-3"><?= e($l['name']) ?><?php if (!empty($l['loan'])): ?> <a href="<?= e(url('loans', ['a' => 'view', 'id' => $l['loan']])) ?>" class="badge bg-warning-subtle text-warning-emphasis text-decoration-none"><i class="bi bi-bank"></i> <?= e(t('Loan')) ?></a><?php elseif (!empty($l['adjustment'])): ?> <span class="badge bg-primary-subtle text-primary-emphasis"><?= e(t('Adjustment')) ?></span><?php endif; ?></td><td></td><td class="text-end pe-3">−<?= $money((float)$l['amount']) ?></td></tr>
          <?php endforeach; ?>
          <tr class="fw-bold table-success"><td class="ps-3"><?= e(t('Net pay')) ?></td><td></td><td class="text-end pe-3"><?= $money($c['net']) ?></td></tr>
          <tr class="table-light"><td colspan="3" class="ps-3 small fw-semibold text-uppercase text-muted"><?= e(t('Paid by the employer')) ?></td></tr>
          <?php foreach ($pl['employer'] as [$label, $amt, $hint]): if (!$amt) continue; ?>
            <tr class="text-muted"><td class="ps-3"><?= e($label) ?><?php if ($hint !== ''): ?> <span class="small"><?= e($hint) ?></span><?php endif; ?></td><td></td><td class="text-end pe-3"><?= $money($amt) ?></td></tr>
          <?php endforeach; ?>
          <?php foreach ($benefits as $l): ?><tr class="text-muted"><td class="ps-3"><?= e($l['name']) ?></td><td></td><td class="text-end pe-3"><?= $money((float)$l['amount']) ?></td></tr><?php endforeach; ?>
          <tr class="fw-semibold"><td class="ps-3"><?= e(t('Cost to company')) ?></td><td></td><td class="text-end pe-3"><?= $money($c['employer_cost']) ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-5">
    <form method="post" class="card mb-3">
      <?= csrf_field() ?>
      <div class="card-header fw-semibold"><?= e(t('Adjustments this month')) ?></div>
      <div class="card-body">
        <?php if (!$editable && !$adj): ?><p class="text-muted small mb-0"><?= e(t('None.')) ?></p><?php endif; ?>
        <datalist id="adj-earning"><?php foreach ($presets['earning'] as $p): ?><option value="<?= e($p) ?>"><?php endforeach; ?></datalist>
        <datalist id="adj-deduction"><?php foreach ($presets['deduction'] as $p): ?><option value="<?= e($p) ?>"><?php endforeach; ?></datalist>
        <?php $rowsShown = $editable ? array_merge($adj, array_fill(0, max(2, 4 - count($adj)), ['kind' => 'earning', 'label' => '', 'amount' => '', 'taxable' => true, 'note' => ''])) : $adj; ?>
        <?php foreach ($rowsShown as $n => $a): ?>
          <div class="border rounded p-2 mb-2" data-adj-row>
            <div class="row g-2">
              <div class="col-4">
                <select class="form-select form-select-sm" name="adj[<?= $n ?>][kind]" aria-label="<?= e(t('Type')) ?>"<?= $editable ? '' : ' disabled' ?> data-adj-kind>
                  <option value="earning"<?= selected($a['kind'], 'earning') ?>><?= e(t('Add')) ?></option>
                  <option value="deduction"<?= selected($a['kind'], 'deduction') ?>><?= e(t('Deduct')) ?></option>
                </select>
              </div>
              <div class="col-8"><input class="form-control form-control-sm" name="adj[<?= $n ?>][label]" value="<?= e($a['label']) ?>" maxlength="60" list="adj-<?= $a['kind'] === 'deduction' ? 'deduction' : 'earning' ?>" placeholder="<?= e(t('e.g. Bonus')) ?>" aria-label="<?= e(t('Name')) ?>"<?= $editable ? '' : ' disabled' ?>></div>
              <div class="col-5"><div class="input-group input-group-sm"><span class="input-group-text"><?= e(currency_symbol()) ?></span><input type="number" class="form-control" name="adj[<?= $n ?>][amount]" value="<?= e($amountValue($a['amount'])) ?>" min="0" step="<?= money_step() ?>" aria-label="<?= e(t('Amount')) ?>"<?= $editable ? '' : ' disabled' ?>></div></div>
              <div class="col-7 d-flex align-items-center">
                <div class="form-check small mb-0" data-adj-taxable<?= $a['kind'] === 'deduction' || !$hasTax ? ' hidden' : '' ?>>
                  <input class="form-check-input" type="checkbox" id="tx<?= $n ?>" name="adj[<?= $n ?>][taxable]" value="1"<?= checked(!empty($a['taxable'])) ?><?= $editable ? '' : ' disabled' ?>>
                  <label class="form-check-label" for="tx<?= $n ?>"><?= e(t('Taxable')) ?></label>
                </div>
              </div>
              <div class="col-12"><input class="form-control form-control-sm" name="adj[<?= $n ?>][note]" value="<?= e($a['note'] ?? '') ?>" maxlength="200" placeholder="<?= e(t('Note (optional)')) ?>" aria-label="<?= e(t('Note')) ?>"<?= $editable ? '' : ' disabled' ?>></div>
            </div>
          </div>
        <?php endforeach; ?>
        <p class="small text-muted mb-<?= $hasTax ? '3' : '0' ?>"><?= e(pack_has('pf_esi') ? t('Adjustments are paid or recovered this month only. They do not count for PF or ESI.') : (!payroll_by_provider() && (!empty($c['custom']['employee']) || !empty($c['custom']['employer'])) ? t('Adjustments are paid or recovered this month only. They do not count for contributions.') : t('Adjustments are paid or recovered this month only.'))) ?></p>

        <?php if ($hasTax): ?>
        <label class="form-label" for="tds_override"><?= e(t('Income tax this month')) ?></label>
        <div class="input-group">
          <span class="input-group-text"><?= e(currency_symbol()) ?></span>
          <input type="number" class="form-control" id="tds_override" name="tds_override" min="0" step="<?= money_step() ?>" value="<?= $d['tds_override'] !== null ? e($amountValue($d['tds_override'])) : '' ?>" placeholder="<?= e(t('Worked out: :amount', ['amount' => fmt_money((float)$d['tds_auto'])])) ?>"<?= $editable ? '' : ' disabled' ?>>
        </div>
        <div class="form-text"><?= e(t('Leave empty to use the worked-out amount.')) ?></div>
        <?php endif; ?>
      </div>
      <?php if ($editable): ?><div class="card-footer bg-white"><button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(t('Save and work out again')) ?></button></div><?php endif; ?>
    </form>

    <?php if (!empty($gratuity)): $g = $gratuity; $added = in_array(gratuity_label(), array_column($adj, 'label'), true); ?>
    <div class="card mb-3">
      <div class="card-header fw-semibold"><?= e(gratuity_label()) ?></div>
      <div class="card-body small">
        <dl class="row mb-2">
          <dt class="col-6 fw-normal text-muted"><?= e(t('Service')) ?></dt>
          <dd class="col-6 text-end mb-1"><?= e(fmt_date($g['joining_date'])) ?> – <?= e(fmt_date($g['as_of'])) ?><br><?= e(gratuity_service_text($g['days'])) ?></dd>
          <dt class="col-6 fw-normal text-muted"><?= e(t('Gratuity wage (monthly)')) ?></dt>
          <dd class="col-6 text-end mb-1"><?= $money($g['wage']) ?></dd>
          <?php if (company_country() === 'SA'): ?>
          <dt class="col-6 fw-normal text-muted"><?= e(t('Reason for leaving')) ?></dt>
          <dd class="col-6 text-end mb-1"><?= e(hr_exit_reasons()[$g['reason']] ?? t('Not set')) ?></dd>
          <?php if ($g['share'] < 1): ?>
          <dt class="col-6 fw-normal text-muted"><?= e(t('Gratuity in full')) ?></dt>
          <dd class="col-6 text-end mb-1"><?= $money($g['full']) ?></dd>
          <dt class="col-6 fw-normal text-muted"><?= e(t('Share due on resignation')) ?></dt>
          <dd class="col-6 text-end mb-1"><?= e(rtrim(rtrim(number_format($g['share'] * 100, 1), '0'), '.')) ?>%</dd>
          <?php endif; ?>
          <?php endif; ?>
          <dt class="col-6"><?= e(t('Gratuity due')) ?></dt>
          <dd class="col-6 text-end mb-1 fw-semibold"><?= $money($g['amount']) ?></dd>
        </dl>
        <?php if ($g['capped']): ?><p class="text-muted mb-2"><?= e(t('Limited to two years\' wage.')) ?></p><?php endif; ?>
        <?php if (company_country() === 'SA' && $g['reason'] === ''): ?><p class="text-muted mb-2"><?= e(t('No reason for leaving in their employee record: worked out in full, as when the company ends the contract.')) ?></p><?php endif; ?>
        <p class="text-muted mb-0"><?= e(company_country() === 'AE'
            ? t('21 days\' wage for each of the first five years and 30 days\' for each year after; nothing under a year. Check it before paying.')
            : t('Half a month\'s wage for each of the first five years and a month\'s for each year after; less on resignation. Check it before paying.')) ?></p>
      </div>
      <?php if ($editable && $g['amount'] > 0): ?>
      <div class="card-footer bg-white">
        <?php if ($added): ?>
          <span class="small text-success"><i class="bi bi-check-circle"></i> <?= e(t('Added to this month\'s pay as an adjustment.')) ?></span>
        <?php else: ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="add_gratuity" value="1">
            <button class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-lg"></i> <?= e(t('Add to this month\'s pay')) ?></button></form>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($hasTax): ?>
    <div class="card">
      <div class="card-header fw-semibold"><?= e(t('How income tax is worked out')) ?></div>
      <ul class="list-group list-group-flush small">
        <?php $byMonth = ($c['tax_method'] ?? '') === 'month'; ?>
        <?php if ($c['regime'] !== ''): ?><li class="list-group-item d-flex justify-content-between"><span><?= e(t('Tax regime')) ?></span><span><?= e(tax_regimes()[$c['regime']] ?? $c['regime']) ?></span></li><?php endif; ?>
        <?php if (!$byMonth): ?>
        <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Taxable pay already paid this year')) ?></span><span><?= $money((float)($d['ytd']['taxable'] ?? 0)) ?></span></li>
        <?php endif; ?>
        <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Taxable pay this month')) ?></span><span><?= $money((float)$d['taxable_month']) ?></span></li>
        <?php if ((float)($c['tax_relief'] ?? 0) > 0): ?><li class="list-group-item d-flex justify-content-between"><span><?= e(t('Tax-free contributions this month')) ?></span><span>−<?= $money((float)$c['tax_relief']) ?></span></li><?php endif; ?>
        <li class="list-group-item d-flex justify-content-between"><span><?= e($byMonth ? t('Taxable income for the year (this month × 12)') : t('Taxable income for the year (projected)')) ?></span><span><?= $money((float)$c['taxable_year']) ?></span></li>
        <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Income tax for the year')) ?></span><span><?= $money((float)$c['tax_year']) ?></span></li>
        <?php if (!$byMonth): ?>
        <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Already deducted this year')) ?></span><span><?= $money((float)($d['ytd']['tds'] ?? 0)) ?></span></li>
        <li class="list-group-item d-flex justify-content-between fw-semibold"><span><?= e(t('Spread over :n months, this month', ['n' => (int)($d['months_left'] ?? 0) + 1])) ?></span><span><?= $money((float)$d['tds_auto']) ?></span></li>
        <?php else: ?>
        <li class="list-group-item d-flex justify-content-between fw-semibold"><span><?= e(t('A twelfth, this month')) ?></span><span><?= $money((float)$d['tds_auto']) ?></span></li>
        <?php endif; ?>
      </ul>
      <div class="card-body small text-muted pt-2"><?= e($byMonth ? t('Worked out from this month\'s pay only.') : t('Only locked payrolls count as already paid. The rest of the year is projected from the current salary.')) ?></div>
    </div>
    <?php endif; ?>
  </div>
</div>
