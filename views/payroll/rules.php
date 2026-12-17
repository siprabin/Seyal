<?php
$manage = payroll_can_manage();
$current = statutory_version_on(today());
$sel = null;
foreach ($versions as $v) {
    if ((int)$v['id'] === $show) {
        $sel = $v;
    }
}
$view = $sel ? statutory_apply(salary_default_rules(), $sel['rules']) : $rules;
$pairs = fn(array $list) => implode("\n", array_map(fn($p) => rtrim(rtrim(number_format((float)$p[0], 2, '.', ''), '0'), '.') . ' ' . rtrim(rtrim(number_format((float)$p[1], 2, '.', ''), '0'), '.'), $list));
$o = fn(string $k, $default) => old($k, (string)$default);
$num = fn($v) => rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');
$slabText = function (array $slabs, string $unit): string {
    $out = [];
    foreach ($slabs as $i => [$from, $v]) {
        $to = $slabs[$i + 1][0] ?? null;
        $out[] = fmt_money((float)$from, false) . ($to !== null ? ' – ' . fmt_money((float)$to, false) : '+') . ': ' . ($unit === '%' ? rtrim(rtrim(number_format((float)$v, 2), '0'), '.') . '%' : fmt_money((float)$v));
    }
    return implode(' · ', $out);
};
$ptStates = array_filter(pt_states(), fn($k) => $k !== 'NONE', ARRAY_FILTER_USE_KEY);
?>
<div class="mb-2 small"><a href="<?= e(url('payroll')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Payroll')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Statutory rules')) ?></h1>
  <?php if ($manage && !$adding): ?><div class="actions"><a class="btn btn-primary" href="<?= e(url('payroll', ['a' => 'rules', 'new' => 1])) ?>"><i class="bi bi-plus-lg"></i> <?= e(t('New version')) ?></a></div><?php endif; ?>
</div>
<p class="text-muted small"><?= e(t('PF, ESI, professional tax and income tax rules, by the date they start. A payroll uses the version in force on the last day of its month; salary estimates use today\'s. Check them with your accountant each financial year.')) ?></p>

<?php if ($adding && $manage): ?>
<form method="post" action="<?= e(url('payroll', ['a' => 'rules'])) ?>" class="card mb-3">
  <?= csrf_field() ?>
  <div class="card-header fw-semibold"><?= e(t('New version')) ?> <span class="small text-muted fw-normal"><?= e(t('Filled in from the rules in force today: change what is new.')) ?></span></div>
  <div class="card-body">
    <div class="row g-3 mb-4">
      <div class="col-sm-4">
        <label class="form-label" for="effective_from"><?= e(t('Starts on')) ?> <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="effective_from" name="effective_from" value="<?= e(old('effective_from', '')) ?>" required<?= $lastLocked ? ' min="' . e(date('Y-m-d', strtotime($lastLocked . '-01 +1 month'))) . '"' : '' ?>>
      </div>
      <div class="col-sm-8">
        <label class="form-label" for="note"><?= e(t('What changed')) ?></label>
        <input class="form-control" id="note" name="note" value="<?= e(old('note', '')) ?>" maxlength="255" placeholder="<?= e(t('e.g. Budget 2027: new income tax slabs')) ?>">
      </div>
    </div>

    <h2 class="h6"><?= e(t('PF')) ?></h2>
    <div class="row g-2 mb-4">
      <?php foreach ([['pf_employee', t('Employee %'), $rules['pf']['employee']], ['pf_employer', t('Employer %'), $rules['pf']['employer']], ['pf_ceiling', t('Wage ceiling (₹ a month)'), $rules['pf']['ceiling']],
          ['pf_eps', t('Pension (EPS) %'), $rules['pf']['eps']], ['pf_eps_ceiling', t('Pension wage ceiling'), $rules['pf']['eps_ceiling']],
          ['pf_edli', t('EDLI %'), $rules['pf']['edli']], ['pf_edli_ceiling', t('EDLI wage ceiling'), $rules['pf']['edli_ceiling']], ['pf_admin', t('Admin charges %'), $rules['pf']['admin']]] as [$k, $l, $v]): ?>
        <div class="col-6 col-md-3"><label class="form-label small mb-1" for="<?= $k ?>"><?= e($l) ?></label><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="<?= $k ?>" name="<?= $k ?>" value="<?= e($o($k, $num($v))) ?>" required></div>
      <?php endforeach; ?>
    </div>

    <h2 class="h6"><?= e(t('ESI')) ?></h2>
    <div class="row g-2 mb-4">
      <?php foreach ([['esi_employee', t('Employee %'), $rules['esi']['employee']], ['esi_employer', t('Employer %'), $rules['esi']['employer']], ['esi_limit', t('Due up to a wage of (₹ a month)'), $rules['esi']['limit']]] as [$k, $l, $v]): ?>
        <div class="col-6 col-md-3"><label class="form-label small mb-1" for="<?= $k ?>"><?= e($l) ?></label><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="<?= $k ?>" name="<?= $k ?>" value="<?= e($o($k, $num($v))) ?>" required></div>
      <?php endforeach; ?>
    </div>

    <h2 class="h6"><?= e(t('Professional tax')) ?></h2>
    <p class="small text-muted"><?= e(t('One slab per line: the monthly gross it starts from, then the tax. Half-yearly states use 6 months\' gross and spread the tax over 6 months. Leave a state empty when it has no professional tax.')) ?></p>
    <div class="row g-2 mb-4">
      <?php foreach ($ptStates as $st => $name): $cfg = $rules['pt'][$st] ?? null; $oldPt = old('pt', null); $cur = is_array($oldPt) ? ($oldPt[$st] ?? []) : null; ?>
        <div class="col-md-6 col-xl-4"<?= $cfg || ($cur['slabs'] ?? '') !== '' ? '' : ' data-pt-empty' ?>>
          <div class="border rounded p-2 h-100">
            <div class="fw-semibold small mb-1"><?= e($name) ?></div>
            <div class="row g-1">
              <div class="col-6"><select class="form-select form-select-sm" name="pt[<?= $st ?>][basis]" aria-label="<?= e(t('Basis')) ?>">
                <option value="month"<?= selected($cur['basis'] ?? $cfg['basis'] ?? 'month', 'month') ?>><?= e(t('Monthly')) ?></option>
                <option value="half_year"<?= selected($cur['basis'] ?? $cfg['basis'] ?? 'month', 'half_year') ?>><?= e(t('Half-yearly')) ?></option></select></div>
              <div class="col-6"><input type="number" step="1" min="0" class="form-control form-control-sm" name="pt[<?= $st ?>][feb]" value="<?= e((string)($cur['feb'] ?? (isset($cfg['feb']) ? $num($cfg['feb']) : ''))) ?>" placeholder="<?= e(t('February (if different)')) ?>" aria-label="<?= e(t('February (if different)')) ?>"></div>
              <div class="col-12"><textarea class="form-control form-control-sm font-monospace" rows="3" name="pt[<?= $st ?>][slabs]" aria-label="<?= e($name) ?>" placeholder="25000 200"><?= e($cur['slabs'] ?? ($cfg ? $pairs($cfg['slabs']) : '')) ?></textarea></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <h2 class="h6"><?= e(t('Income tax')) ?></h2>
    <div class="row g-3 mb-2">
      <?php foreach (['new', 'old'] as $reg): $tr = $rules['tax'][$reg]; ?>
        <div class="col-lg-6"><div class="border rounded p-2 h-100">
          <div class="fw-semibold small mb-2"><?= e(tax_regimes()[$reg]) ?></div>
          <div class="row g-2">
            <?php foreach ([['std', t('Standard deduction')], ['rebate_limit', t('Rebate up to income of')], ['rebate_max', t('Rebate up to')]] as [$k, $l]): ?>
              <div class="col-4"><label class="form-label small mb-1" for="tax_<?= $reg ?>_<?= $k ?>"><?= e($l) ?></label><input type="number" min="0" step="1" class="form-control form-control-sm" id="tax_<?= $reg ?>_<?= $k ?>" name="tax_<?= $reg ?>_<?= $k ?>" value="<?= e($o("tax_{$reg}_$k", $num($tr[$k]))) ?>" required></div>
            <?php endforeach; ?>
            <div class="col-6"><label class="form-label small mb-1" for="tax_<?= $reg ?>_slabs"><?= e(t('Slabs: income from, rate %')) ?></label><textarea class="form-control form-control-sm font-monospace" rows="7" id="tax_<?= $reg ?>_slabs" name="tax_<?= $reg ?>_slabs" required><?= e($o("tax_{$reg}_slabs", $pairs($tr['slabs']))) ?></textarea></div>
            <div class="col-6"><label class="form-label small mb-1" for="tax_<?= $reg ?>_surcharge"><?= e(t('Surcharge: income above, rate %')) ?></label><textarea class="form-control form-control-sm font-monospace" rows="7" id="tax_<?= $reg ?>_surcharge" name="tax_<?= $reg ?>_surcharge"><?= e($o("tax_{$reg}_surcharge", $pairs($tr['surcharge']))) ?></textarea></div>
            <div class="col-12"><div class="form-check small"><input class="form-check-input" type="checkbox" id="tax_<?= $reg ?>_marginal" name="tax_<?= $reg ?>_marginal" value="1"<?= checked(old("tax_{$reg}_marginal", !empty($tr['marginal_relief']) ? '1' : '') === '1') ?>><label class="form-check-label" for="tax_<?= $reg ?>_marginal"><?= e(t('Marginal relief just above the rebate limit')) ?></label></div></div>
          </div>
        </div></div>
      <?php endforeach; ?>
      <div class="col-sm-3"><label class="form-label small mb-1" for="tax_cess"><?= e(t('Health and education cess %')) ?></label><input type="number" step="0.01" min="0" class="form-control form-control-sm" id="tax_cess" name="tax_cess" value="<?= e($o('tax_cess', $num($rules['tax']['cess']))) ?>" required></div>
    </div>
  </div>
  <div class="card-footer bg-white d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(t('Save version')) ?></button>
    <a class="btn btn-outline-secondary" href="<?= e(url('payroll', ['a' => 'rules'])) ?>"><?= e(t('Cancel')) ?></a>
  </div>
</form>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card table-card">
      <div class="card-header fw-semibold"><?= e(t('Versions')) ?></div>
      <div class="list-group list-group-flush">
        <?php foreach ($versions as $v): ?>
          <a href="<?= e(url('payroll', ['a' => 'rules', 'v' => $v['id']])) ?>" class="list-group-item list-group-item-action<?= (int)$v['id'] === $show ? ' active' : '' ?>">
            <div class="d-flex align-items-center gap-2"><span class="fw-semibold"><?= e(t('From :date', ['date' => fmt_date($v['effective_from'])])) ?></span>
              <?php if ($current && (int)$current['id'] === (int)$v['id']): ?><span class="badge bg-success ms-auto"><?= e(t('In force')) ?></span><?php elseif ($v['effective_from'] > today()): ?><span class="badge bg-info ms-auto"><?= e(t('Upcoming')) ?></span><?php endif; ?></div>
            <?php if ($v['note']): ?><div class="small<?= (int)$v['id'] === $show ? '' : ' text-muted' ?>"><?= e($v['note']) ?></div><?php endif; ?>
          </a>
        <?php endforeach; ?>
        <?php if (!$versions): ?><div class="list-group-item text-muted small"><?= e(t('No versions yet: the built-in rules are used.')) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex align-items-center">
        <span class="fw-semibold"><?= e($sel ? t('Rules from :date', ['date' => fmt_date($sel['effective_from'])]) : t('Built-in rules')) ?></span>
        <?php if ($sel && $manage): ?>
          <form method="post" action="<?= e(url('payroll', ['a' => 'rules_delete'])) ?>" class="ms-auto" data-confirm="<?= e(t('Delete the rules from :date?', ['date' => fmt_date($sel['effective_from'])])) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$sel['id'] ?>">
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> <?= e(t('Delete')) ?></button></form>
        <?php endif; ?>
      </div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item"><strong><?= e(t('PF')) ?>:</strong> <?= e(t('employee :ee%, employer :er% on the wage up to :ceiling; pension :eps_rate% up to :eps_cap; EDLI :edli_rate% up to :edli_cap; admin :admin%', [
            'ee' => $num($view['pf']['employee']), 'er' => $num($view['pf']['employer']), 'ceiling' => fmt_money($view['pf']['ceiling']),
            'eps_rate' => $num($view['pf']['eps']), 'eps_cap' => fmt_money($view['pf']['eps_ceiling']), 'edli_rate' => $num($view['pf']['edli']),
            'edli_cap' => fmt_money($view['pf']['edli_ceiling']), 'admin' => $num($view['pf']['admin'])])) ?></li>
        <li class="list-group-item"><strong><?= e(t('ESI')) ?>:</strong> <?= e(t('employee :ee%, employer :er%, due when the ESI wage is :limit or less', ['ee' => $num($view['esi']['employee']), 'er' => $num($view['esi']['employer']), 'limit' => fmt_money($view['esi']['limit'])])) ?></li>
        <?php foreach ($view['pt'] as $st => $cfg): ?>
          <li class="list-group-item"><strong><?= e(t('Professional tax')) ?> · <?= e(pt_states()[$st] ?? $st) ?>:</strong> <?= e(($cfg['basis'] === 'half_year' ? t('Half-yearly') : t('Monthly')) . ' — ' . $slabText($cfg['slabs'], '₹')) ?><?= isset($cfg['feb']) ? ' · ' . e(t('February :amount', ['amount' => fmt_money((float)$cfg['feb'])])) : '' ?></li>
        <?php endforeach; ?>
        <?php foreach (['new', 'old'] as $reg): $tr = $view['tax'][$reg]; ?>
          <li class="list-group-item"><strong><?= e(tax_regimes()[$reg]) ?>:</strong> <?= e(t('standard deduction :std; no tax up to :limit (rebate up to :max)', ['std' => fmt_money($tr['std']), 'limit' => fmt_money($tr['rebate_limit']), 'max' => fmt_money($tr['rebate_max'])])) ?><br>
            <span class="text-muted"><?= e($slabText($tr['slabs'], '%')) ?></span></li>
        <?php endforeach; ?>
        <li class="list-group-item"><strong><?= e(t('Cess')) ?>:</strong> <?= e($num($view['tax']['cess'])) ?>%</li>
      </ul>
    </div>
  </div>
</div>
