<?php
/**
 * Monthly and yearly breakdown of one salary: earnings, deductions, take-home, employer contributions.
 * Needs $breakdown (salary_breakdown()), $target (the revision or form data: fill_mode, fill_amount, ctc_annual), $rules.
 * $selfView: shown to the employee themselves (no notes meant for payroll).
 */
$c = $breakdown['calc'];
$who = $breakdown['who'];
$row = fn(string $label, float $month, string $class = '', string $hint = '') =>
    '<tr class="' . $class . '"><td class="ps-3">' . e($label) . ($hint !== '' ? ' <span class="small text-muted">' . e($hint) . '</span>' : '') . '</td>'
    . '<td class="text-end">' . e(fmt_money($month)) . '</td><td class="text-end pe-3">' . e(fmt_money($month * 12)) . '</td></tr>';
$india = pack_has('pf_esi');
$ptKnown = !$india || salary_pt_known($who['pt_state'], $rules);
$pl = pack_call('pay_lines', $c, $rules, $who, true);
$selfView = !empty($selfView);
$gap = $selfView ? null : salary_target_gap($target, $c);
$benefitLines = array_filter($breakdown['lines'], fn($l) => $l['kind'] === 'benefit' && $l['amount']);
?>
<table class="table table-sm align-middle mb-0 salary-table">
  <thead class="table-light"><tr><th class="ps-3"></th><th class="text-end"><?= e(t('Monthly')) ?></th><th class="text-end pe-3"><?= e(t('Yearly')) ?></th></tr></thead>
  <tbody>
    <?php foreach ($breakdown['lines'] as $l): if ($l['kind'] !== 'earning') continue; ?>
      <?= $row($l['name'], (float)$l['amount']) ?>
    <?php endforeach; ?>
    <?= $row(t('Gross pay'), $c['gross'], 'fw-semibold table-group-divider') ?>
    <?php foreach ($pl['employee'] as $l): if (!$l[1] && empty($l[3])) continue; ?><?= $row($l[0], -$l[1], '', $l[2]) ?><?php endforeach; ?>
    <?php foreach ($breakdown['lines'] as $l): if ($l['kind'] !== 'deduction' || !$l['amount']) continue; ?>
      <?= $row($l['name'], -(float)$l['amount']) ?>
    <?php endforeach; ?>
    <?= $row(t('Take-home (estimate)'), $c['net'], 'fw-bold table-success') ?>
    <tr class="table-light"><td colspan="3" class="ps-3 small fw-semibold text-uppercase text-muted"><?= e(t('Paid by the employer')) ?></td></tr>
    <?php foreach ($pl['employer'] as $l): if (!$l[1]) continue; ?><?= $row($l[0], $l[1], 'text-muted', $l[2]) ?><?php endforeach; ?>
    <?php foreach ($benefitLines as $l): ?><?= $row($l['name'], (float)$l['amount'], 'text-muted') ?><?php endforeach; ?>
    <?= $row(t('Cost to company'), $c['employer_cost'], 'fw-semibold') ?>
  </tbody>
</table>
<div class="small text-muted px-3 py-2">
  <?php if ($gap): ?><div class="text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i> <?= e($gap) ?></div><?php endif; ?>
  <?php if (!$ptKnown && !$selfView): ?><div class="text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i> <?= e(t('Professional tax for :state is not set up yet, so it shows as 0.', ['state' => pt_states()[$who['pt_state']] ?? $who['pt_state']])) ?></div><?php endif; ?>
  <?php if ($india && $who['pt_state'] === '' && !$selfView): ?><div><?= e(t('No professional tax state in the employee record.')) ?></div><?php endif; ?>
  <?php if ($india): ?><div><?= e(t('PF')) ?>: <?= e($who['pf'] ? t('applies') : t('does not apply')) ?> · <?= e(t('ESI')) ?>: <?= e(!$who['esi'] ? t('does not apply') : ($c['esi_employee'] ? t('applies') : t('not due (gross above :limit)', ['limit' => fmt_money($rules['esi']['limit'])]))) ?>
    · <?= e(t('Taxable income :amount a year', ['amount' => fmt_money($c['taxable_year'])])) ?></div><?php endif; ?>
  <div><?= e(pack_has('tax') ? t('Take-home and income tax are estimates for a full month; payroll works them out each month from attendance and tax already paid.')
      : (pack_has('custom_rules') && salary_rules()['items'] ? t('Take-home is for a full month; payroll works it out each month from attendance.')
      : t('Take-home is for a full month; payroll works it out each month from attendance. No statutory deductions or income tax are worked out for :country yet.', ['country' => countries()[company_country()]]))) ?></div>
</div>
