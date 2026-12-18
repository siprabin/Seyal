<?php $calcs = salary_calcs(); $manage = salary_can_manage(); $dis = $manage ? '' : ' disabled';
// Columns a country pack does not use stay as hidden fields, so saving keeps their values.
$india = pack_has('pf_esi');
$flags = array_merge(pack_has('tax') || pack_has('custom_rules') ? ['taxable'] : [], $india ? ['in_pf_wage', 'in_esi_wage'] : [], ['prorate']); ?>
<div class="mb-2 small"><a href="<?= e(url('salary')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Salaries')) ?></a></div>
<div class="page-head"><h1><?= e(t('Salary components')) ?></h1></div>
<form method="post" action="<?= e(url('salary', ['a' => 'components'])) ?>">
  <?= csrf_field() ?>
  <div class="card table-card mb-3">
    <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3" style="width:8rem"><?= e(t('Code')) ?></th>
        <th style="min-width:12rem"><?= e(t('Name')) ?></th>
        <th style="min-width:8.5rem"><?= e(t('Type')) ?></th>
        <th style="min-width:13rem"><?= e(t('How Fill sets it')) ?></th>
        <th style="width:8rem" title="<?= e(t('A percentage, or the usual monthly amount for a fixed component')) ?>"><?= e(t('Rate or amount')) ?></th>
        <?php if (in_array('taxable', $flags, true)): ?><th class="text-center" title="<?= e(t('Counted in taxable income')) ?>"><?= e(t('Taxable')) ?></th><?php endif; ?>
        <?php if ($india): ?>
        <th class="text-center" title="<?= e(t('Counted in the wage PF is worked out on')) ?>"><?= e(t('PF wage')) ?></th>
        <th class="text-center" title="<?= e(t('Counted in the wage ESI is worked out on')) ?>"><?= e(t('ESI wage')) ?></th>
        <?php endif; ?>
        <th class="text-center" title="<?= e(t('Reduced for unpaid days')) ?>"><?= e(t('By attendance')) ?></th>
        <th class="text-center pe-3"><?= e(t('Active')) ?></th>
      </tr></thead>
      <tbody>
      <?php
      $rowsOut = $components;
      if ($manage) {
          $rowsOut[] = ['id' => 'new1', 'code' => '', 'name' => '', 'kind' => 'earning', 'calc' => 'fixed', 'rate' => 0, 'taxable' => 1, 'in_pf_wage' => 0, 'in_esi_wage' => 1, 'prorate' => 1, 'is_active' => 1];
      }
      foreach ($rowsOut as $c): $k = e((string)$c['id']); $new = !ctype_digit((string)$c['id']); $basic = $c['code'] === 'BASIC';
        $n = fn($f) => 'comp[' . $k . '][' . $f . ']'; ?>
        <tr<?= $new ? ' class="table-light"' : '' ?>>
          <td class="ps-3"><input class="form-control form-control-sm text-uppercase" name="<?= $n('code') ?>" value="<?= e($c['code']) ?>" maxlength="12" placeholder="<?= $new ? e(t('New')) : '' ?>" aria-label="<?= e(t('Code')) ?>"<?= $basic ? ' readonly' : $dis ?>></td>
          <td><input class="form-control form-control-sm" name="<?= $n('name') ?>" value="<?= e($c['name']) ?>" maxlength="60" aria-label="<?= e(t('Name')) ?>"<?= $dis ?>></td>
          <td><select class="form-select form-select-sm" name="<?= $n('kind') ?>" aria-label="<?= e(t('Type')) ?>"<?= $basic ? ' disabled' : $dis ?>>
            <?php foreach (salary_kinds() as $kk => $kl): ?><option value="<?= e($kk) ?>"<?= selected($c['kind'], $kk) ?>><?= e($kl) ?></option><?php endforeach; ?>
          </select></td>
          <td><select class="form-select form-select-sm" name="<?= $n('calc') ?>" aria-label="<?= e(t('How Fill sets it')) ?>"<?= $dis ?>>
            <?php foreach ($calcs as $ck => $cl): if ($basic && !in_array($ck, ['pct_gross', 'pct_ctc', 'fixed'], true)) continue; ?><option value="<?= e($ck) ?>"<?= selected($c['calc'], $ck) ?>><?= e($cl) ?></option><?php endforeach; ?>
          </select></td>
          <td><input class="form-control form-control-sm" type="number" step="0.01" min="0" name="<?= $n('rate') ?>" value="<?= e(rtrim(rtrim(number_format((float)$c['rate'], 2, '.', ''), '0'), '.')) ?>" aria-label="<?= e(t('Rate or amount')) ?>"<?= $dis ?>></td>
          <?php foreach ($flags as $f): ?>
            <td class="text-center"><input class="form-check-input" type="checkbox" name="<?= $n($f) ?>" value="1"<?= checked($c[$f]) ?><?= $dis ?>></td>
          <?php endforeach; ?>
          <?php foreach (array_diff(['taxable', 'in_pf_wage', 'in_esi_wage'], $flags) as $f): if ($c[$f]): ?><input type="hidden" name="<?= $n($f) ?>" value="1"><?php endif; endforeach; ?>
          <td class="text-center pe-3"><input class="form-check-input" type="checkbox" name="<?= $n('is_active') ?>" value="1"<?= checked($c['is_active']) ?><?= $basic ? ' disabled checked' : $dis ?>></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

  <?php if ($india): ?>
  <div class="row g-3 mb-3">
  <div class="col-lg-6">
  <div class="card h-100">
    <div class="card-header fw-semibold"><?= e(t('Provident fund')) ?></div>
    <div class="card-body">
      <div class="form-check">
        <input class="form-check-input" type="radio" name="pf_wage_capped" id="pf_cap1" value="1"<?= checked(!empty($rules['pf']['capped'])) ?><?= $dis ?>>
        <label class="form-check-label" for="pf_cap1"><?= e(t('Work out PF on the PF wage up to :ceiling a month (the statutory ceiling)', ['ceiling' => fmt_money($rules['pf']['ceiling'])])) ?></label>
      </div>
      <div class="form-check">
        <input class="form-check-input" type="radio" name="pf_wage_capped" id="pf_cap0" value="0"<?= checked(empty($rules['pf']['capped'])) ?><?= $dis ?>>
        <label class="form-check-label" for="pf_cap0"><?= e(t('Work out PF on the full PF wage')) ?></label>
      </div>
      <p class="small text-muted mt-2 mb-0"><?= e(t('Either way, the employer pension (EPS, 8.33%) and EDLI are on the wage up to :ceiling; the rest of the employer 12% goes to PF.', ['ceiling' => fmt_money($rules['pf']['eps_ceiling'])])) ?></p>
    </div>
  </div>
  </div>
  <div class="col-lg-6">
  <div class="card h-100">
    <div class="card-header fw-semibold"><?= e(t('The CTC includes')) ?></div>
    <div class="card-body">
      <p class="small text-muted"><?= e(t('Always: gross pay, employer PF and employer ESI, and employer benefits such as medical insurance. Also:')) ?></p>
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="ctc_pf_charges" id="ctc_pf_charges" value="1"<?= checked(!empty($rules['ctc']['pf_charges'])) ?><?= $dis ?>>
        <label class="form-check-label" for="ctc_pf_charges"><?= e(t('PF admin charges (0.5%) and EDLI (0.5%)')) ?></label>
      </div>
      <div class="form-check d-flex flex-wrap align-items-center gap-2">
        <input class="form-check-input" type="checkbox" name="ctc_gratuity" id="ctc_gratuity" value="1"<?= checked(!empty($rules['ctc']['gratuity'])) ?><?= $dis ?>>
        <label class="form-check-label" for="ctc_gratuity"><?= e(t('Gratuity provision, % of Basic')) ?></label>
        <input type="number" class="form-control form-control-sm" style="width:6rem" name="gratuity_rate" step="0.01" min="0.01" max="20" value="<?= e(fmt_days((float)$rules['ctc']['gratuity_rate'])) ?>" aria-label="<?= e(t('Gratuity provision, % of Basic')) ?>"<?= $dis ?>>
      </div>
    </div>
  </div>
  </div>
  </div>
  <?php endif; ?>
  <?php if ($manage): ?><button class="btn btn-primary"><?= e(t('Save')) ?></button><?php endif; ?>
</form>

<div class="row g-3 mt-1">
  <div class="col-lg-7 small text-muted">
    <p class="mb-1"><?= e(t('Fill works out the gross pay that gives the CTC or take-home asked for. Basic is a percentage of it, then components that are a percentage of Basic, then fixed amounts; the one earning set to "What is left of the gross pay" takes the rest.')) ?></p>
    <p class="mb-1"><?= e($india ? t('Deductions are fixed monthly amounts taken from pay (for example, the employee share of medical insurance). Employer benefits are paid by the company for the employee (for example, medical insurance): part of the CTC, not paid out. PF, ESI, professional tax and income tax are worked out by the system.') : t('Deductions are fixed monthly amounts taken from pay (for example, the employee share of medical insurance). Employer benefits are paid by the company for the employee (for example, medical insurance): part of the CTC, not paid out.')) ?></p>
    <p class="mb-0"><?= e(t('BASIC is always needed. A component in use cannot be removed; untick Active to stop using it in new salaries.')) ?></p>
  </div>
  <?php if ($india): ?>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header fw-semibold"><?= e(t('Statutory rates used')) ?></div>
      <ul class="list-group list-group-flush small">
        <li class="list-group-item"><?= e(t('PF: employee :ee%, employer :er%', ['ee' => fmt_days($rules['pf']['employee']), 'er' => fmt_days($rules['pf']['employer'])])) ?></li>
        <li class="list-group-item"><?= e(t('ESI: employee :ee%, employer :er%, when the ESI wage is :limit a month or less', ['ee' => fmt_days($rules['esi']['employee']), 'er' => fmt_days($rules['esi']['employer']), 'limit' => fmt_money($rules['esi']['limit'])])) ?></li>
        <li class="list-group-item"><?= e(t('Professional tax: Karnataka and Tamil Nadu; other states show 0 for now')) ?></li>
        <li class="list-group-item"><?= e(t('Income tax: new and old regime slabs, standard deduction, rebate and 4% cess')) ?></li>
      </ul>
      <div class="card-footer small text-muted"><?= e(t('Check these rates with your accountant each financial year.')) ?></div>
    </div>
  </div>
  <?php endif; ?>
</div>
