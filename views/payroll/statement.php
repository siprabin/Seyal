<?php
/**
 * A yearly salary statement (printable). Needs $st (salary_statement()), $years, $yearUrl (fn(year) → link) and $back.
 */
$p = $st['person'];
$logo = offer_logo_data();
$company = (string)(setting('org_legal_name', '') ?: setting('company_name', APP_NAME));
$m = fn(float $v) => e(fmt_money($v));
$cols = ['gross' => t('Gross pay')];
foreach ($st['labels'] as $code => $label) {
    $cols['line:' . $code] = $label;
}
if ($st['total']['other_deductions'] > 0) {
    $cols['other_deductions'] = t('Other deductions');
}
$cols['net'] = t('Net pay');
$cell = fn(array $r, string $k) => str_starts_with($k, 'line:') ? (float)($r['lines'][substr($k, 5)] ?? 0) : (float)$r[$k];
$idText = implode(' · ', array_map(fn($x) => $x[0] . ' ' . $x[1], $st['ids']));
$tax = $st['tax'];
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>" dir="<?= text_dir() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(t('Salary statement') . ' — ' . ($p['name'] ?? '') . ' — ' . fy_label($st['fy'])) ?></title>
<link rel="stylesheet" href="<?= asset(is_rtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<style>
  body { background: #eef1f5; color: #1d2733; font-size: 14px; }
  .sheet { max-width: 960px; margin: 16px auto 32px; background: #fff; padding: 36px 40px; box-shadow: 0 2px 16px rgba(0,0,0,.08); border-radius: 6px; }
  .bar { max-width: 960px; margin: 0 auto; }
  .logo { max-height: 52px; max-width: 200px; }
  @media (max-width: 576px) { .sheet { padding: 20px 14px; margin: 0; border-radius: 0; } }
  @media print {
    body { background: #fff; font-size: 11px; }
    .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
    .no-print { display: none !important; }
    @page { margin: 12mm; size: landscape; }
  }
</style>
</head>
<body>
<div class="bar no-print pt-3 px-2 d-flex flex-wrap gap-2 align-items-center">
  <a class="btn btn-outline-secondary btn-sm" href="<?= e($back) ?>"><i class="bi bi-arrow-left"></i> <?= e(t('Back')) ?></a>
  <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> <?= e(t('Print / Save as PDF')) ?></button>
  <?php if (count($years) > 1): ?>
    <div class="btn-group btn-group-sm ms-auto">
      <?php foreach ($years as $y): ?><a class="btn btn-<?= $y === $st['fy'] ? 'secondary' : 'outline-secondary' ?>" href="<?= e($yearUrl($y)) ?>"><?= e(fy_label($y)) ?></a><?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<div class="sheet">
  <div class="d-flex align-items-start gap-3 border-bottom pb-3 mb-3">
    <div>
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" class="logo mb-2 d-block"><?php endif; ?>
      <div class="fw-bold fs-5"><?= e($company) ?></div>
    </div>
    <div class="ms-auto text-end">
      <div class="fw-semibold fs-5"><?= e(t('Salary statement')) ?></div>
      <div><?= e(t('Financial year :fy', ['fy' => fy_label($st['fy'])])) ?></div>
    </div>
  </div>
  <div class="mb-3">
    <div class="fw-semibold fs-6"><?= e($p['name'] ?? '') ?></div>
    <div class="small text-muted"><?= e(implode(' · ', array_filter([(string)($p['employee_code'] ?? ''), (string)($p['designation'] ?? ''), (string)($p['department'] ?? ''), $idText]))) ?></div>
  </div>

  <?php if (!$st['has_items']): ?>
    <p class="text-muted"><?= e(t('No payslips in this financial year yet.')) ?></p>
  <?php else: ?>
  <div class="table-responsive">
  <table class="table table-sm table-bordered small mb-3">
    <thead class="table-light"><tr>
      <th><?= e(t('Month')) ?></th><th class="text-end"><?= e(t('Paid days')) ?></th>
      <?php foreach ($cols as $label): ?><th class="text-end"><?= e($label) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
      <?php foreach ($st['months'] as $month => $r): ?>
        <tr<?= $r ? '' : ' class="text-muted"' ?>>
          <td class="text-nowrap"><?= e(payroll_month_label($month)) ?></td>
          <td class="text-end"><?= $r ? e(fmt_days($r['paid_days'])) : '—' ?></td>
          <?php foreach (array_keys($cols) as $k): ?><td class="text-end"><?= $r ? $m($cell($r, $k)) : '' ?></td><?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      <tr class="fw-semibold table-light">
        <td><?= e(t('Total')) ?></td><td></td>
        <?php foreach (array_keys($cols) as $k): ?><td class="text-end"><?= $m($cell($st['total'], $k)) ?></td><?php endforeach; ?>
      </tr>
    </tbody>
  </table>
  </div>

  <?php if ($tax): ?>
  <div class="row">
    <div class="col-md-7">
      <div class="small fw-semibold text-uppercase text-muted mb-1"><?= e($tax['regime'] === '' ? ($tax['name'] ?? t('Income tax')) : t('Income tax (:regime)', ['regime' => tax_regimes()[$tax['regime']] ?? $tax['regime']])) ?></div>
      <table class="table table-sm small mb-0"><tbody>
        <tr><td><?= e(t('Gross salary')) ?></td><td class="text-end"><?= $m($tax['gross']) ?></td></tr>
        <?php if ($tax['exempt'] > 0): ?><tr><td><?= e(t('Not taxable')) ?></td><td class="text-end">− <?= $m($tax['exempt']) ?></td></tr><?php endif; ?>
        <?php if ($tax['regime'] !== '' || $tax['std'] > 0): ?><tr><td><?= e($tax['regime'] === '' ? t('Tax-free allowance') : t('Standard deduction')) ?></td><td class="text-end">− <?= $m($tax['std']) ?></td></tr><?php endif; ?>
        <?php if ($tax['regime'] === 'old' && $tax['pt'] > 0): ?><tr><td><?= e(t('Professional tax')) ?></td><td class="text-end">− <?= $m($tax['pt']) ?></td></tr><?php endif; ?>
        <?php if ($tax['deductions'] > 0): ?><tr><td><?= e($tax['regime'] === '' ? t('Tax-free contributions') : t('Declared deductions')) ?></td><td class="text-end">− <?= $m($tax['deductions']) ?></td></tr><?php endif; ?>
        <?php if ($tax['other_income'] > 0): ?><tr><td><?= e(t('Other income')) ?></td><td class="text-end">+ <?= $m($tax['other_income']) ?></td></tr><?php endif; ?>
        <tr class="fw-semibold"><td><?= e(t('Taxable income')) ?></td><td class="text-end"><?= $m($tax['taxable_income']) ?></td></tr>
        <tr><td><?= e(t('Tax on income')) ?></td><td class="text-end"><?= $m($tax['tax']) ?></td></tr>
        <tr><td><?= e(t('Income tax deducted')) ?></td><td class="text-end"><?= $m($tax['tds']) ?></td></tr>
      </tbody></table>
      <p class="small text-muted mt-2 mb-0"><?= e($tax['regime'] === '' ? t('Tax on income is for the months paid so far, on this year\'s slabs. Your tax return or your employer\'s year-end statement is the final record.') : t('Tax on income is for the months paid so far. Form 16 from your employer is the final record.')) ?></p>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
