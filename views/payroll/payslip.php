<?php
/**
 * One payslip as a printable page (Print / Save as PDF). Needs $ps (payslip_data()) and $back (link or null).
 */
$d = $ps['d'];
$c = $d['calc'];
$run = $ps['run'];
$item = $ps['item'];
$logo = offer_logo_data();
$company = (string)(setting('org_legal_name', '') ?: setting('company_name', APP_NAME));
$address = (string)setting('org_address', '');
$m = fn(float $v) => e(fmt_money($v));
$earn = array_values(array_filter($d['lines'], fn($l) => $l['kind'] === 'earning'));
$ded = [];
if ($c['pf_employee']) { $ded[] = [t('Employee PF'), $c['pf_employee']]; }
if ($c['esi_employee']) { $ded[] = [t('Employee ESI'), $c['esi_employee']]; }
if ($c['pt']) { $ded[] = [t('Professional tax'), $c['pt']]; }
if ($c['tds']) { $ded[] = [t('Income tax (TDS)'), $c['tds']]; }
foreach ($d['lines'] as $l) {
    if ($l['kind'] === 'deduction') {
        $ded[] = [$l['name'], (float)$l['amount']];
    }
}
$rows = max(count($earn), count($ded));
$locked = $run['status'] === 'locked';
$info = array_filter([
    [t('Employee ID'), (string)($item['employee_code'] ?? '')],
    [t('Designation'), (string)($item['designation'] ?? '')],
    [t('Department'), (string)($item['department'] ?? '')],
    [t('Date of joining'), $ps['joining_date'] ? fmt_date($ps['joining_date']) : ''],
    [t('PAN'), $ps['pan']],
    [t('UAN'), $ps['uan']],
    [t('ESI number'), $c['esi_employee'] ? $ps['esic'] : ''],
    [t('Bank'), trim($ps['bank'] . ($ps['account'] !== '' ? ' · ' . $ps['account'] : ''), ' ·')],
    [t('Paid days'), fmt_days((float)$d['paid_days']) . ' / ' . $d['days_in_month']],
    [t('Unpaid days'), fmt_days((float)$d['unpaid_days'])],
], fn($r) => $r[1] !== '');
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>" dir="<?= text_dir() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(t('Payslip') . ' — ' . $item['name'] . ' — ' . payroll_month_label($run['month'])) ?></title>
<link rel="stylesheet" href="<?= asset(is_rtl() ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<style>
  body { background: #eef1f5; color: #1d2733; font-size: 14px; }
  .sheet { max-width: 860px; margin: 16px auto 32px; background: #fff; padding: 36px 40px; box-shadow: 0 2px 16px rgba(0,0,0,.08); border-radius: 6px; position: relative; }
  .bar { max-width: 860px; margin: 0 auto; }
  .logo { max-height: 52px; max-width: 200px; }
  .info td { padding: .2rem .5rem .2rem 0; vertical-align: top; }
  .pay th, .pay td { padding: .35rem .5rem; }
  .watermark { position: absolute; inset: 40% 0 auto; text-align: center; font-size: 5rem; font-weight: 700; color: rgba(220, 53, 69, .12); transform: rotate(-20deg); pointer-events: none; }
  @media (max-width: 576px) { .sheet { padding: 20px 14px; margin: 0; border-radius: 0; } }
  @media print {
    body { background: #fff; font-size: 12px; }
    .sheet { box-shadow: none; margin: 0; padding: 0; max-width: none; }
    .no-print { display: none !important; }
    @page { margin: 14mm; }
  }
</style>
</head>
<body>
<div class="bar no-print pt-3 px-2 d-flex flex-wrap gap-2 align-items-center">
  <?php if ($back): ?><a class="btn btn-outline-secondary btn-sm" href="<?= e($back) ?>"><i class="bi bi-arrow-left"></i> <?= e(t('Back')) ?></a><?php endif; ?>
  <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> <?= e(t('Print / Save as PDF')) ?></button>
</div>
<div class="sheet">
  <?php if (!$locked): ?><div class="watermark"><?= e(t('DRAFT')) ?></div><?php endif; ?>
  <div class="d-flex align-items-start gap-3 border-bottom pb-3 mb-3">
    <div>
      <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" class="logo mb-2 d-block"><?php endif; ?>
      <div class="fw-bold fs-5"><?= e($company) ?></div>
      <?php if ($address !== ''): ?><div class="small text-muted" style="white-space:pre-line"><?= e($address) ?></div><?php endif; ?>
    </div>
    <div class="ms-auto text-end">
      <div class="fw-semibold fs-5"><?= e(t('Payslip')) ?></div>
      <div><?= e(payroll_month_label($run['month'])) ?></div>
      <?php if ($ps['revised']): ?><div class="small text-danger"><?= e(t('Revised')) ?> · <?= e(fmt_date(substr((string)($run['locked_at'] ?: now()), 0, 10))) ?></div><?php endif; ?>
    </div>
  </div>

  <div class="fw-semibold fs-6 mb-2"><?= e($item['name']) ?></div>
  <table class="info small mb-3 w-100"><tbody>
    <?php foreach (array_chunk(array_values($info), 2) as $pair): ?>
      <tr><?php foreach ($pair as [$k, $v]): ?><td class="text-muted" style="width:18%"><?= e($k) ?></td><td style="width:32%"><?= e($v) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
  </tbody></table>

  <table class="table table-bordered pay mb-3">
    <thead class="table-light"><tr>
      <th><?= e(t('Earnings')) ?></th><th class="text-end"><?= e(t('Full month')) ?></th><th class="text-end"><?= e(t('This month')) ?></th>
      <th><?= e(t('Deductions')) ?></th><th class="text-end"><?= e(t('Amount')) ?></th>
    </tr></thead>
    <tbody>
      <?php for ($i = 0; $i < $rows; $i++): $e1 = $earn[$i] ?? null; $d1 = $ded[$i] ?? null; ?>
        <tr>
          <td><?= $e1 ? e($e1['name']) : '' ?></td>
          <td class="text-end text-muted"><?= $e1 && empty($e1['adjustment']) ? $m((float)($e1['full'] ?? 0)) : '' ?></td>
          <td class="text-end"><?= $e1 ? $m((float)$e1['amount']) : '' ?></td>
          <td><?= $d1 ? e($d1[0]) : '' ?></td>
          <td class="text-end"><?= $d1 ? $m((float)$d1[1]) : '' ?></td>
        </tr>
      <?php endfor; ?>
      <tr class="fw-semibold table-light">
        <td><?= e(t('Gross pay')) ?></td><td></td><td class="text-end"><?= $m($c['gross']) ?></td>
        <td><?= e(t('Total deductions')) ?></td><td class="text-end"><?= $m($c['total_deductions']) ?></td>
      </tr>
    </tbody>
  </table>

  <div class="d-flex flex-wrap align-items-center gap-2 border rounded p-3 mb-3 bg-light">
    <div class="fw-semibold fs-5"><?= e(t('Net pay')) ?>: <?= $m($c['net']) ?></div>
    <div class="small text-muted w-100"><?= e(rupees_in_words($c['net'])) ?></div>
  </div>

  <div class="row g-3">
    <div class="col-sm-<?= $ps['show_employer'] ? '6' : '12' ?>">
      <div class="small fw-semibold text-uppercase text-muted mb-1"><?= e(t('This financial year (:fy) so far', ['fy' => fy_label(fy_of($run['month'] . '-01'))])) ?></div>
      <table class="table table-sm small mb-0"><tbody>
        <tr><td><?= e(t('Gross pay')) ?></td><td class="text-end"><?= $m($ps['ytd']['gross']) ?></td></tr>
        <?php if ($ps['ytd']['pf_employee']): ?><tr><td><?= e(t('Employee PF')) ?></td><td class="text-end"><?= $m($ps['ytd']['pf_employee']) ?></td></tr><?php endif; ?>
        <?php if ($ps['ytd']['esi_employee']): ?><tr><td><?= e(t('Employee ESI')) ?></td><td class="text-end"><?= $m($ps['ytd']['esi_employee']) ?></td></tr><?php endif; ?>
        <?php if ($ps['ytd']['pt']): ?><tr><td><?= e(t('Professional tax')) ?></td><td class="text-end"><?= $m($ps['ytd']['pt']) ?></td></tr><?php endif; ?>
        <tr><td><?= e(t('Income tax (TDS)')) ?></td><td class="text-end"><?= $m($ps['ytd']['tds']) ?></td></tr>
        <tr class="fw-semibold"><td><?= e(t('Net pay')) ?></td><td class="text-end"><?= $m($ps['ytd']['net']) ?></td></tr>
      </tbody></table>
    </div>
    <?php if ($ps['show_employer']): ?>
      <div class="col-sm-6">
        <div class="small fw-semibold text-uppercase text-muted mb-1"><?= e(t('Paid by the employer')) ?></div>
        <table class="table table-sm small mb-0"><tbody>
          <?php if ($c['pf_employer']): ?><tr><td><?= e(t('Employer PF')) ?></td><td class="text-end"><?= $m($c['pf_employer']) ?></td></tr><?php endif; ?>
          <?php if ($c['esi_employer']): ?><tr><td><?= e(t('Employer ESI')) ?></td><td class="text-end"><?= $m($c['esi_employer']) ?></td></tr><?php endif; ?>
          <?php if ($c['gratuity']): ?><tr><td><?= e(t('Gratuity provision')) ?></td><td class="text-end"><?= $m($c['gratuity']) ?></td></tr><?php endif; ?>
          <?php foreach ($d['lines'] as $l): if ($l['kind'] !== 'benefit') continue; ?><tr><td><?= e($l['name']) ?></td><td class="text-end"><?= $m((float)$l['amount']) ?></td></tr><?php endforeach; ?>
          <tr class="fw-semibold"><td><?= e(t('Cost to company')) ?></td><td class="text-end"><?= $m($c['employer_cost']) ?></td></tr>
        </tbody></table>
      </div>
    <?php endif; ?>
  </div>
  <p class="small text-muted mt-4 mb-0 text-center"><?= e(t('This is a computer-generated payslip and does not need a signature.')) ?></p>
</div>
</body>
</html>
