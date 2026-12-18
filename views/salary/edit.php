<?php
$pid = (int)$person['id'];
$hint = function (array $c): string {
    return match ($c['calc']) {
        'pct_ctc'   => t(':n% of monthly CTC', ['n' => fmt_days((float)$c['rate'])]),
        'pct_basic' => t(':n% of Basic', ['n' => fmt_days((float)$c['rate'])]),
        'pct_gross' => t(':n% of gross pay', ['n' => fmt_days((float)$c['rate'])]),
        'balance'   => t('What is left of the gross pay'),
        default     => (float)$c['rate'] ? t('Usually :amount', ['amount' => fmt_money((float)$c['rate'])]) : t('Fixed amount'),
    };
};
$amountVal = fn(int $id) => isset($data['amounts'][$id]) && $data['amounts'][$id] !== '' ? (string)money_round((float)$data['amounts'][$id]) : '';
$emp = salary_person($pid);
$india = pack_has('pf_esi');
$sym = currency_symbol();
$step = money_step();
?>
<div class="mb-2 small"><a href="<?= e(url('salary', ['a' => 'person', 'id' => $pid])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e($person['name']) ?></a></div>
<div class="page-head">
  <h1><?= e($rev ? t('Change salary') : ($isRevision ? t('Revise salary') : t('Add salary'))) ?> <span class="text-muted fs-6 fw-normal"><?= e($person['name']) ?></span></h1>
</div>
<?php if ($isRevision): ?>
  <p class="text-muted small"><?= e(t('This adds a new salary from the date you choose; the current one stays in the history. The amounts below start from the current salary.')) ?></p>
<?php endif; ?>

<form method="post" action="<?= e(url('salary', array_filter(['a' => 'edit', 'id' => $pid, 'rev' => $rev['id'] ?? null]))) ?>" data-salary-form data-preview-url="<?= e(url('salary', ['a' => 'preview', 'id' => $pid])) ?>">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card mb-3">
        <div class="card-body row g-3">
          <div class="col-sm-6">
            <label class="form-label" for="effective_from"><?= e(t('Effective from')) ?></label>
            <input type="date" class="form-control" id="effective_from" name="effective_from" value="<?= e($effective) ?>" required>
          </div>
          <div class="col-sm-6">
            <label class="form-label" for="reason"><?= e(t('Reason')) ?> <span class="text-muted small">(<?= e(t('optional')) ?>)</span></label>
            <input type="text" class="form-control" id="reason" name="reason" value="<?= e($reason) ?>" maxlength="255" placeholder="<?= e(t('e.g. Joining, annual increment, promotion')) ?>">
          </div>
          <div class="col-12">
            <div class="form-label"><?= e(t('Fill the amounts from')) ?></div>
            <div class="btn-group flex-wrap" role="group" aria-label="<?= e(t('Fill the amounts from')) ?>">
              <?php foreach (salary_fill_modes() as $fm => $fl): ?>
                <input type="radio" class="btn-check" name="fill_mode" id="fm_<?= e($fm) ?>" value="<?= e($fm) ?>"<?= checked($data['fill_mode'] === $fm) ?> data-salary-mode>
                <label class="btn btn-outline-primary" for="fm_<?= e($fm) ?>"><?= e($fl) ?></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="col-sm-6">
            <label class="form-label" for="fill_amount" data-salary-amount-label><?= e(salary_fill_modes()[$data['fill_mode']]) ?></label>
            <div class="input-group">
              <span class="input-group-text"><?= e($sym) ?></span>
              <input type="number" class="form-control" id="fill_amount" name="fill_amount" min="0" step="<?= e($step) ?>" value="<?= $data['fill_amount'] ? e((string)money_round((float)$data['fill_amount'])) : '' ?>" required>
              <button type="button" class="btn btn-outline-primary" data-salary-fill><i class="bi bi-magic"></i> <?= e(t('Fill')) ?></button>
            </div>
          </div>
          <div class="col-sm-6 small text-muted pt-sm-4">
            <span data-salary-help="ctc"<?= $data['fill_mode'] === 'ctc' ? '' : ' hidden' ?>><?= e($india ? t('The CTC covers gross pay and what the employer pays on top: PF, ESI, PF admin and EDLI, gratuity provision and benefits such as medical insurance.')
                : t('The CTC covers gross pay and what the employer pays on top, such as medical insurance and other benefits.')) ?></span>
            <span data-salary-help="take_home_month"<?= $data['fill_mode'] === 'take_home_month' ? '' : ' hidden' ?>><?= e($india ? t('Pay in hand each month after PF, ESI, professional tax, income tax and other deductions. The CTC is worked out from it.')
                : t('Pay in hand each month after deductions. The CTC is worked out from it.')) ?></span>
            <span data-salary-help="take_home_year"<?= $data['fill_mode'] === 'take_home_year' ? '' : ' hidden' ?>><?= e(t('Pay in hand for the year after all deductions. The CTC is worked out from it.')) ?></span>
          </div>
          <div class="col-12 small" data-salary-warnings></div>
        </div>
      </div>

      <div class="card table-card mb-3">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th class="ps-3"><?= e(t('Component')) ?></th><th class="d-none d-sm-table-cell"><?= e(t('How Fill sets it')) ?></th><th class="pe-3" style="width:11rem"><?= e(t('Monthly amount')) ?></th></tr></thead>
          <tbody>
          <?php foreach (['earning', 'deduction', 'benefit'] as $kind):
            $list = array_filter($components, fn($c) => $c['kind'] === $kind && ($c['is_active'] || (float)($data['amounts'][(int)$c['id']] ?? 0) != 0.0));
            if (!$list) continue; ?>
            <tr class="table-light"><td colspan="3" class="ps-3 small fw-semibold text-uppercase text-muted"><?= e(['earning' => t('Earnings'), 'deduction' => t('Other deductions'), 'benefit' => t('Employer benefits (part of the CTC, not paid out)')][$kind]) ?></td></tr>
            <?php foreach ($list as $c): $id = (int)$c['id']; ?>
              <tr>
                <td class="ps-3"><label for="amt<?= $id ?>" class="mb-0"><?= e($c['name']) ?></label> <span class="badge bg-light text-dark border"><?= e($c['code']) ?></span><?= $c['is_active'] ? '' : ' <span class="badge bg-secondary-subtle text-secondary-emphasis">' . e(t('Not active')) . '</span>' ?></td>
                <td class="small text-muted d-none d-sm-table-cell"><?= e($hint($c)) ?></td>
                <td class="pe-3"><div class="input-group input-group-sm"><span class="input-group-text"><?= e($sym) ?></span>
                  <input type="number" class="form-control text-end" id="amt<?= $id ?>" name="amounts[<?= $id ?>]" min="0" step="<?= e($step) ?>" value="<?= e($amountVal($id)) ?>" data-salary-amount="<?= $id ?>"></div></td>
              </tr>
            <?php endforeach; ?>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if (pack_has('tax_regime')): ?>
      <div class="card mb-3">
        <div class="card-header fw-semibold"><?= e(t('Income tax')) ?></div>
        <div class="card-body row g-3">
          <div class="col-sm-4">
            <label class="form-label" for="tax_regime"><?= e(t('Tax regime')) ?></label>
            <select class="form-select" id="tax_regime" name="tax_regime" data-salary-regime>
              <?php foreach (tax_regimes() as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($data['tax_regime'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-4">
            <label class="form-label" for="other_income"><?= e(t('Other income (yearly)')) ?></label>
            <input type="number" class="form-control" id="other_income" name="other_income" min="0" step="1" value="<?= $data['other_income'] ? e((string)(int)$data['other_income']) : '' ?>">
            <div class="form-text"><?= e(t('Declared by the employee, e.g. from a previous employer this year.')) ?></div>
          </div>
          <div class="col-sm-4" data-salary-old-only<?= $data['tax_regime'] === 'old' ? '' : ' hidden' ?>>
            <label class="form-label" for="deductions"><?= e(t('Deductions (yearly)')) ?></label>
            <input type="number" class="form-control" id="deductions" name="deductions" min="0" step="1" value="<?= $data['deductions'] ? e((string)(int)$data['deductions']) : '' ?>">
            <div class="form-text"><?= e(t('Old regime only: 80C (including employee PF), 80D, HRA exemption and others.')) ?></div>
          </div>
        </div>
      </div>
      <?php endif; ?>
      <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(t('Save salary')) ?></button>
      <a class="btn btn-link" href="<?= e(url('salary', ['a' => 'person', 'id' => $pid])) ?>"><?= e(t('Cancel')) ?></a>
    </div>

    <div class="col-lg-5">
      <div class="card table-card salary-preview">
        <div class="card-header fw-semibold d-flex align-items-center"><?= e(t('Take-home estimate')) ?><span class="spinner-border spinner-border-sm ms-auto d-none" data-salary-busy></span></div>
        <div data-salary-preview>
          <?php $target = $data; require APP_ROOT . '/views/salary/_breakdown.php'; ?>
        </div>
      </div>
      <?php if (pack_has('pt')): ?>
      <div class="card mt-3">
        <div class="card-body">
          <label class="form-label" for="pt_state"><?= e(t('Professional tax state')) ?></label>
          <select class="form-select" id="pt_state" name="pt_state">
            <option value=""><?= e(t('Not set')) ?></option>
            <?php foreach (pt_states() as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($data['pt_state'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
          <div class="form-text"><?= e(t('Where they work. Saving the salary also updates their employee record.')) ?></div>
          <p class="small text-muted mt-2 mb-0"><?= e(t('PF and ESI follow the employee record (:pf, :esi).', [
              'pf' => $emp['pf'] ? t('PF applies') : t('no PF'), 'esi' => $emp['esi'] ? t('ESI applies') : t('no ESI')])) ?>
            <?php if (hr_can_manage()): ?><a href="<?= e(url('hr', ['a' => 'edit', 'id' => $pid])) ?>"><?= e(t('Change')) ?></a><?php endif; ?></p>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</form>
