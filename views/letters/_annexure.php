<?php
/**
 * Salary annexure of a letter (offer letters and HR letters): needs $s, the letter snapshot with calc, lines,
 * ctc_annual and pack. Statutory lines come from the country pack the letter was made under (letters before packs were India).
 */
$c = $s['calc'] ?? [];
$packLines = ($s['pack'] ?? 'in') . '_pay_lines';
$pl = function_exists($packLines) ? $packLines($c, null, [], true) : ['employee' => [], 'employer' => []];
$m = fn(float $v) => e(fmt_money($v));
$row = fn(string $label, float $month, string $class = '') =>
    '<tr class="' . $class . '"><td>' . e($label) . '</td><td class="text-end">' . e(fmt_money($month)) . '</td><td class="text-end">' . e(fmt_money($month * 12)) . '</td></tr>';
$earnings = array_filter($s['lines'] ?? [], fn($l) => $l['kind'] === 'earning');
$benefits = array_filter($s['lines'] ?? [], fn($l) => $l['kind'] === 'benefit');
$deductions = array_filter($s['lines'] ?? [], fn($l) => $l['kind'] === 'deduction');
?>
  <div class="annexure">
    <h2 class="h6 text-uppercase text-muted border-top pt-4 mb-3"><?= e(t('Annexure: salary breakdown')) ?></h2>
    <table class="table table-sm align-middle">
      <thead class="table-light"><tr><th><?= e(t('Component')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Monthly')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Yearly')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($earnings as $l): ?><?= $row($l['name'], (float)$l['amount']) ?><?php endforeach; ?>
        <?= $row(t('Gross pay'), (float)($c['gross'] ?? 0), 'fw-semibold') ?>
        <?php foreach ($pl['employer'] as $l): ?><?php if ((float)$l[1] != 0.0): ?><?= $row($l[0], (float)$l[1]) ?><?php endif; ?><?php endforeach; ?>
        <?php foreach ($benefits as $l): ?><?= $row($l['name'], (float)$l['amount']) ?><?php endforeach; ?>
        <tr class="fw-bold table-light"><td><?= e(t('Cost to company (CTC)')) ?></td><td class="text-end"><?= $m((float)($c['employer_cost'] ?? 0)) ?></td><td class="text-end"><?= $m((float)($s['ctc_annual'] ?? 0)) ?></td></tr>
      </tbody>
    </table>
    <table class="table table-sm align-middle mb-2">
      <thead class="table-light"><tr><th><?= e(t('Deductions from gross pay (estimate)')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Monthly')) ?></th><th class="text-end" style="width:8.5rem"><?= e(t('Yearly')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($pl['employee'] as $l): ?><?php if ((float)$l[1] != 0.0): ?><?= $row($l[0], (float)$l[1]) ?><?php endif; ?><?php endforeach; ?>
        <?php foreach ($deductions as $l): ?><?= $row($l['name'], (float)$l['amount']) ?><?php endforeach; ?>
        <tr class="fw-bold table-success"><td><?= e(t('Take-home (estimate)')) ?></td><td class="text-end"><?= $m((float)($c['net'] ?? 0)) ?></td><td class="text-end"><?= $m((float)($c['net'] ?? 0) * 12) ?></td></tr>
      </tbody>
    </table>
    <p class="small text-muted mb-0"><?= e(($s['pack'] ?? 'in') === 'in'
        ? t('Take-home and income tax are estimates. Actual deductions depend on attendance, your tax declarations and the rules in force when salary is paid.')
        : t('Take-home is an estimate. Actual pay depends on attendance and the rules in force when salary is paid.')) ?></p>
  </div>

