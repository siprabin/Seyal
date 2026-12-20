<?php
/** Statutory rules for a country without its own pack: contributions and deductions HR defines, and an optional income tax. */
$manage = payroll_can_manage();
$current = statutory_version_on(today());
$sel = null;
foreach ($versions as $v) {
    if ((int)$v['id'] === $show) {
        $sel = $v;
    }
}
$view = $sel ? generic_rules($sel['effective_from']) : $rules;
$num = fn($v) => rtrim(rtrim(number_format((float)$v, 3, '.', ''), '0'), '.');
$earnings = array_filter(salary_components(), fn($c) => $c['kind'] === 'earning');
$compNames = array_column($earnings, 'name', 'code');
$template = gulf_rule_template();   // ready-made rules for the country (UAE, Saudi Arabia), or null
$useTemplate = $template && input('template');
$form = generic_rules_form($useTemplate ? $template[1] : $rules);
$oldItems = old('items', null);
$items = is_array($oldItems) ? array_values(array_filter($oldItems, 'is_array')) : $form['items'];
$tax = is_array(old('tax', null)) ? old('tax') + ['enabled' => '', 'name' => '', 'method' => 'year', 'allowance' => '', 'slabs' => ''] : $form['tax'];
if (!$items && !is_array($oldItems)) {
    $items = [['code' => '', 'name' => '', 'base' => 'gross', 'components' => [], 'mode' => 'percent', 'employee' => '', 'employer' => '', 'ceiling' => '', 'table' => '', 'min_wage' => '', 'max_wage' => '', 'tax_relief' => '', 'applies' => 'all']];
}
$sym = currency_symbol();

/** One contribution's fields; $i is the row number (or __N__ in the template). */
$box = function (string $i, array $r) use ($earnings) {
    $r += ['code' => '', 'name' => '', 'base' => 'gross', 'components' => [], 'mode' => 'percent', 'employee' => '', 'employer' => '', 'ceiling' => '', 'table' => '', 'min_wage' => '', 'max_wage' => '', 'tax_relief' => '', 'applies' => 'all'];
    $n = fn(string $k) => 'items[' . $i . '][' . $k . ']';
    $id = fn(string $k) => 'item_' . $i . '_' . $k;
    $table = $r['mode'] === 'table';
    ob_start(); ?>
    <div class="border rounded p-2 mb-2" data-rule-item>
      <div class="row g-2 align-items-end">
        <div class="col-4 col-md-2"><label class="form-label small mb-1" for="<?= $id('code') ?>"><?= e(t('Code')) ?></label><input class="form-control form-control-sm text-uppercase" id="<?= $id('code') ?>" name="<?= $n('code') ?>" value="<?= e((string)$r['code']) ?>" maxlength="12" placeholder="SS"></div>
        <div class="col-8 col-md-4"><label class="form-label small mb-1" for="<?= $id('name') ?>"><?= e(t('Name')) ?></label><input class="form-control form-control-sm" id="<?= $id('name') ?>" name="<?= $n('name') ?>" value="<?= e((string)$r['name']) ?>" maxlength="60" placeholder="<?= e(t('e.g. Social security')) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1" for="<?= $id('base') ?>"><?= e(t('Worked out on')) ?></label>
          <select class="form-select form-select-sm" id="<?= $id('base') ?>" name="<?= $n('base') ?>" data-rule-base>
            <?php foreach (generic_bases() as $k => $l): ?><option value="<?= $k ?>"<?= selected((string)$r['base'], $k) ?>><?= e($l) ?></option><?php endforeach; ?>
          </select></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="<?= $id('mode') ?>"><?= e(t('Amount')) ?></label>
          <select class="form-select form-select-sm" id="<?= $id('mode') ?>" name="<?= $n('mode') ?>" data-rule-mode>
            <option value="percent"<?= selected((string)$r['mode'], 'percent') ?>><?= e(t('Percentage')) ?></option>
            <option value="table"<?= selected((string)$r['mode'], 'table') ?>><?= e(t('Table by wage')) ?></option>
          </select></div>
        <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-rule-remove title="<?= e(t('Remove')) ?>" aria-label="<?= e(t('Remove')) ?>"><i class="bi bi-x-lg"></i></button></div>

        <div class="col-12" data-rule-components<?= $r['base'] === 'components' ? '' : ' hidden' ?>>
          <?php foreach ($earnings as $c): ?>
            <div class="form-check form-check-inline small"><input class="form-check-input" type="checkbox" id="<?= $id('c_' . $c['code']) ?>" name="<?= $n('components') ?>[]" value="<?= e($c['code']) ?>"<?= checked(in_array($c['code'], (array)$r['components'], true)) ?>><label class="form-check-label" for="<?= $id('c_' . $c['code']) ?>"><?= e($c['name']) ?></label></div>
          <?php endforeach; ?>
        </div>

        <div class="col-4 col-md-2" data-rule-percent<?= $table ? ' hidden' : '' ?>><label class="form-label small mb-1" for="<?= $id('employee') ?>"><?= e(t('Employee %')) ?></label><input type="number" step="0.001" min="0" max="100" class="form-control form-control-sm" id="<?= $id('employee') ?>" name="<?= $n('employee') ?>" value="<?= e((string)$r['employee']) ?>"></div>
        <div class="col-4 col-md-2" data-rule-percent<?= $table ? ' hidden' : '' ?>><label class="form-label small mb-1" for="<?= $id('employer') ?>"><?= e(t('Employer %')) ?></label><input type="number" step="0.001" min="0" max="100" class="form-control form-control-sm" id="<?= $id('employer') ?>" name="<?= $n('employer') ?>" value="<?= e((string)$r['employer']) ?>"></div>
        <div class="col-4 col-md-2" data-rule-percent<?= $table ? ' hidden' : '' ?>><label class="form-label small mb-1" for="<?= $id('ceiling') ?>"><?= e(t('Wage cap a month')) ?></label><input type="number" step="any" min="0" class="form-control form-control-sm" id="<?= $id('ceiling') ?>" name="<?= $n('ceiling') ?>" value="<?= e((string)$r['ceiling']) ?>" placeholder="<?= e(t('No cap')) ?>"></div>
        <div class="col-md-6" data-rule-table<?= $table ? '' : ' hidden' ?>><label class="form-label small mb-1" for="<?= $id('table') ?>"><?= e(t('Bands: monthly wage from, employee amount, employer amount')) ?></label><textarea class="form-control form-control-sm font-monospace" rows="3" id="<?= $id('table') ?>" name="<?= $n('table') ?>" placeholder="0 100 150&#10;20000 500 750"><?= e((string)$r['table']) ?></textarea></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="<?= $id('min_wage') ?>"><?= e(t('Due from a wage of')) ?></label><input type="number" step="any" min="0" class="form-control form-control-sm" id="<?= $id('min_wage') ?>" name="<?= $n('min_wage') ?>" value="<?= e((string)$r['min_wage']) ?>" placeholder="<?= e(t('Any')) ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="<?= $id('max_wage') ?>"><?= e(t('Due up to a wage of')) ?></label><input type="number" step="any" min="0" class="form-control form-control-sm" id="<?= $id('max_wage') ?>" name="<?= $n('max_wage') ?>" value="<?= e((string)$r['max_wage']) ?>" placeholder="<?= e(t('Any')) ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="<?= $id('applies') ?>"><?= e(t('Applies to')) ?></label>
          <select class="form-select form-select-sm" id="<?= $id('applies') ?>" name="<?= $n('applies') ?>">
            <?php foreach (generic_applies() as $k => $l): ?><option value="<?= $k ?>"<?= selected((string)$r['applies'], $k) ?>><?= e($l) ?></option><?php endforeach; ?>
          </select></div>
        <div class="col-md-2"><div class="form-check small mb-1"><input class="form-check-input" type="checkbox" id="<?= $id('tax_relief') ?>" name="<?= $n('tax_relief') ?>" value="1"<?= checked((string)$r['tax_relief'] === '1') ?>><label class="form-check-label" for="<?= $id('tax_relief') ?>"><?= e(t('Employee part is free of income tax')) ?></label></div></div>
      </div>
    </div>
    <?php return ob_get_clean();
};
?>
<div class="mb-2 small"><a href="<?= e(url('payroll')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Payroll')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Statutory rules')) ?></h1>
  <?php if ($manage && !$adding): ?><div class="actions">
    <?php if ($template && !$versions): ?><a class="btn btn-outline-primary" href="<?= e(url('payroll', ['a' => 'rules', 'new' => 1, 'template' => 1])) ?>"><i class="bi bi-magic"></i> <?= e(t('Start from :name', ['name' => $template[0]])) ?></a><?php endif; ?>
    <a class="btn btn-primary" href="<?= e(url('payroll', ['a' => 'rules', 'new' => 1])) ?>"><i class="bi bi-plus-lg"></i> <?= e(t('New version')) ?></a></div><?php endif; ?>
</div>
<p class="text-muted small"><?= e(t('Your country\'s contributions, deductions and income tax, by the date they start. A payroll uses the version in force on the last day of its month; salary estimates use today\'s. Check them with your accountant before the first payroll and whenever the law changes.')) ?></p>

<?php if ($adding && $manage): ?>
<form method="post" action="<?= e(url('payroll', ['a' => 'rules'])) ?>" class="card mb-3" data-rules-form>
  <?= csrf_field() ?>
  <div class="card-header fw-semibold d-flex flex-wrap gap-2 align-items-center"><span><?= e(t('New version')) ?> <span class="small text-muted fw-normal"><?= e($useTemplate
      ? t('Filled in from :name. Check every rate with your accountant before saving.', ['name' => $template[0]])
      : t('Filled in from the rules in force today: change what is new.')) ?></span></span>
    <?php if ($template && !$useTemplate && !is_array($oldItems)): ?><a class="btn btn-sm btn-outline-primary ms-auto fw-normal" href="<?= e(url('payroll', ['a' => 'rules', 'new' => 1, 'template' => 1])) ?>"><i class="bi bi-magic"></i> <?= e(t('Start from :name', ['name' => $template[0]])) ?></a><?php endif; ?></div>
  <div class="card-body">
    <div class="row g-3 mb-4">
      <div class="col-sm-4">
        <label class="form-label" for="effective_from"><?= e(t('Starts on')) ?> <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="effective_from" name="effective_from" value="<?= e(old('effective_from', '')) ?>" required<?= $lastLocked ? ' min="' . e(date('Y-m-d', strtotime($lastLocked . '-01 +1 month'))) . '"' : '' ?>>
      </div>
      <div class="col-sm-8">
        <label class="form-label" for="note"><?= e(t('What changed')) ?></label>
        <input class="form-control" id="note" name="note" value="<?= e(old('note', '')) ?>" maxlength="255" placeholder="<?= e(t('e.g. New social security rates')) ?>">
      </div>
    </div>

    <h2 class="h6"><?= e(t('Contributions and deductions')) ?></h2>
    <p class="small text-muted"><?= e(t('Each one has an employee part (taken from pay) and an employer part (paid on top), as a percentage of a wage or as fixed amounts by wage band. Adjustments in payroll do not count. "Due from" and "Due up to" use the full month\'s wage, so a short month does not change who pays.')) ?></p>
    <div data-rule-list>
      <?php foreach ($items as $k => $r): ?><?= $box((string)$k, $r) ?><?php endforeach; ?>
    </div>
    <template data-rule-template><?= $box('__N__', []) ?></template>
    <button type="button" class="btn btn-sm btn-outline-secondary mb-4" data-rule-add><i class="bi bi-plus-lg"></i> <?= e(t('Add a contribution or deduction')) ?></button>

    <h2 class="h6"><?= e(t('Income tax')) ?></h2>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="tax_enabled" name="tax[enabled]" value="1"<?= checked((string)$tax['enabled'] === '1') ?> data-tax-toggle><label class="form-check-label" for="tax_enabled"><?= e(t('Work out income tax and deduct it from pay')) ?></label></div>
    <div class="row g-2" data-tax-fields<?= (string)$tax['enabled'] === '1' ? '' : ' hidden' ?>>
      <div class="col-sm-4"><label class="form-label small mb-1" for="tax_name"><?= e(t('Name on payslips')) ?></label><input class="form-control form-control-sm" id="tax_name" name="tax[name]" value="<?= e((string)$tax['name']) ?>" maxlength="40" placeholder="<?= e(t('Income tax')) ?>"></div>
      <div class="col-sm-4"><label class="form-label small mb-1" for="tax_method"><?= e(t('Worked out')) ?></label>
        <select class="form-select form-select-sm" id="tax_method" name="tax[method]">
          <option value="year"<?= selected((string)$tax['method'], 'year') ?>><?= e(t('Over the year (tax already paid counts)')) ?></option>
          <option value="month"<?= selected((string)$tax['method'], 'month') ?>><?= e(t('Each month on its own')) ?></option>
        </select></div>
      <div class="col-sm-4"><label class="form-label small mb-1" for="tax_allowance"><?= e(t('Tax-free allowance a year (:sym)', ['sym' => $sym])) ?></label><input type="number" step="any" min="0" class="form-control form-control-sm" id="tax_allowance" name="tax[allowance]" value="<?= e((string)$tax['allowance']) ?>" placeholder="0"></div>
      <div class="col-sm-6"><label class="form-label small mb-1" for="tax_slabs"><?= e(t('Yearly slabs: income from, rate %')) ?></label><textarea class="form-control form-control-sm font-monospace" rows="5" id="tax_slabs" name="tax[slabs]" placeholder="0 0&#10;12000 10&#10;50000 20"><?= e((string)$tax['slabs']) ?></textarea></div>
      <div class="col-sm-6 small text-muted pt-sm-4"><?= e(t('Income above each "from" amount is taxed at its rate up to the next slab. Only components marked Taxable count; the tax-free allowance and tax-free contributions come off first.')) ?></div>
    </div>
  </div>
  <div class="card-footer bg-white d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(t('Save version')) ?></button>
    <a class="btn btn-outline-secondary" href="<?= e(url('payroll', ['a' => 'rules'])) ?>"><?= e(t('Cancel')) ?></a>
  </div>
</form>
<script>
(function () {
  var form = document.querySelector('[data-rules-form]');
  if (!form) return;
  var list = form.querySelector('[data-rule-list]');
  var tpl = form.querySelector('[data-rule-template]');
  var next = list.children.length;
  function sync(box) {
    var base = box.querySelector('[data-rule-base]').value;
    var table = box.querySelector('[data-rule-mode]').value === 'table';
    box.querySelector('[data-rule-components]').hidden = base !== 'components';
    box.querySelectorAll('[data-rule-percent]').forEach(function (el) { el.hidden = table; });
    box.querySelector('[data-rule-table]').hidden = !table;
  }
  form.addEventListener('change', function (e) {
    var box = e.target.closest('[data-rule-item]');
    if (box && e.target.matches('[data-rule-base], [data-rule-mode]')) sync(box);
    if (e.target.matches('[data-tax-toggle]')) form.querySelector('[data-tax-fields]').hidden = !e.target.checked;
  });
  form.addEventListener('click', function (e) {
    var rm = e.target.closest('[data-rule-remove]');
    if (rm) { rm.closest('[data-rule-item]').remove(); return; }
    if (e.target.closest('[data-rule-add]')) {
      var html = tpl.innerHTML.replace(/__N__/g, 'n' + (next++));
      list.insertAdjacentHTML('beforeend', html);
      list.lastElementChild.querySelector('input').focus();
    }
  });
})();
</script>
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
        <?php if (!$versions): ?><div class="list-group-item text-muted small"><?= e(t('No rules yet: pay has no contributions or income tax. Add a version to set them up.')) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex align-items-center">
        <span class="fw-semibold"><?= e($sel ? t('Rules from :date', ['date' => fmt_date($sel['effective_from'])]) : t('No rules yet')) ?></span>
        <?php if ($sel && $manage): ?>
          <form method="post" action="<?= e(url('payroll', ['a' => 'rules_delete'])) ?>" class="ms-auto" data-confirm="<?= e(t('Delete the rules from :date?', ['date' => fmt_date($sel['effective_from'])])) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$sel['id'] ?>">
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> <?= e(t('Delete')) ?></button></form>
        <?php endif; ?>
      </div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($view['items'] as $it):
            $on = ($it['base'] ?? 'gross') === 'components' ? implode(' + ', array_map(fn($c) => $compNames[$c] ?? $c, (array)$it['components'])) : (generic_bases()[$it['base'] ?? 'gross'] ?? ''); ?>
          <li class="list-group-item"><strong><?= e($it['name']) ?></strong> <span class="text-muted">(<?= e($it['code']) ?>)</span>:
            <?php if (($it['mode'] ?? 'percent') === 'table'): ?>
              <?= e(t('fixed amounts by :wage', ['wage' => mb_strtolower($on)])) ?>
              <div class="text-muted"><?= e(implode(' · ', array_map(fn($b) => fmt_money((float)$b[0], false) . '+: ' . fmt_money((float)$b[1]) . ' / ' . fmt_money((float)$b[2]), (array)$it['table']))) ?></div>
            <?php else: ?>
              <?= e(t('employee :ee%, employer :er% of :wage', ['ee' => $num($it['employee'] ?? 0), 'er' => $num($it['employer'] ?? 0), 'wage' => mb_strtolower($on)])) ?><?= (float)($it['ceiling'] ?? 0) > 0 ? e(' ' . t('up to :cap a month', ['cap' => fmt_money((float)$it['ceiling'])])) : '' ?>
            <?php endif; ?>
            <?php if ((float)($it['min_wage'] ?? 0) > 0 || (float)($it['max_wage'] ?? 0) > 0): ?><div class="text-muted"><?= e(t('Due for a monthly wage of :from to :to', ['from' => (float)($it['min_wage'] ?? 0) > 0 ? fmt_money((float)$it['min_wage']) : fmt_money(0), 'to' => (float)($it['max_wage'] ?? 0) > 0 ? fmt_money((float)$it['max_wage']) : t('any amount')])) ?></div><?php endif; ?>
            <?php if (!empty($it['tax_relief'])): ?><div class="text-muted"><?= e(t('Employee part is free of income tax')) ?></div><?php endif; ?>
            <?php if (($it['applies'] ?? 'all') !== 'all'): ?><div class="text-muted"><?= e(generic_applies()[$it['applies']] ?? '') ?></div><?php endif; ?>
          </li>
        <?php endforeach; ?>
        <?php if (!$view['items']): ?><li class="list-group-item text-muted"><?= e(t('No contributions or deductions.')) ?></li><?php endif; ?>
        <li class="list-group-item"><strong><?= e(t('Income tax')) ?>:</strong>
          <?php if (!empty($view['tax']['enabled'])): $tx = $view['tax']; $sl = (array)$tx['slabs']; ?>
            <?= e(generic_tax_name($tx)) ?> · <?= e($tx['method'] === 'month' ? t('Each month on its own') : t('Over the year (tax already paid counts)')) ?><?= (float)$tx['allowance'] > 0 ? ' · ' . e(t('tax-free allowance :amount a year', ['amount' => fmt_money((float)$tx['allowance'])])) : '' ?>
            <div class="text-muted"><?= e(implode(' · ', array_map(fn($k) => fmt_money((float)$sl[$k][0], false) . (isset($sl[$k + 1]) ? ' – ' . fmt_money((float)$sl[$k + 1][0], false) : '+') . ': ' . $num($sl[$k][1]) . '%', array_keys($sl)))) ?></div>
          <?php else: ?><span class="text-muted"><?= e(t('Not worked out.')) ?></span><?php endif; ?>
        </li>
      </ul>
    </div>
  </div>
</div>
