<?php
$kind = (string)old('kind', 'loan');
$next = date('Y-m', strtotime(date('Y-m-01') . ' +1 month'));
?>
<div class="mb-2 small"><a href="<?= e(url('loans')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My loans')) ?></a></div>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('loans', ['a' => 'new'] + ($forOther ? ['for' => 'other'] : []))) ?>" class="card" data-loan-form>
      <div class="card-body">
        <?= csrf_field() ?>
        <div class="row g-3 mb-3">
          <?php if ($forOther): ?>
          <div class="col-12">
            <label class="form-label" for="user_id"><?= e(t('Person')) ?></label>
            <select class="form-select" id="user_id" name="user_id" required>
              <option value=""><?= e(t('Choose…')) ?></option>
              <?php foreach ($people as $p): ?><option value="<?= (int)$p['id'] ?>"<?= selected((string)old('user_id'), $p['id']) ?>><?= e($p['name'] . ($p['employee_code'] ? ' · ' . $p['employee_code'] : '')) ?></option><?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="col-12">
            <span class="form-label d-block"><?= e(t('Type')) ?></span>
            <?php foreach (loan_kinds() as $k => $label): ?>
              <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="kind" id="kind_<?= e($k) ?>" value="<?= e($k) ?>"<?= checked($kind === $k) ?>>
                <label class="form-check-label" for="kind_<?= e($k) ?>"><?= e($label) ?></label></div>
            <?php endforeach; ?>
            <div class="form-text"><?= e(t('An advance is taken back from the next salary in one go; a loan is repaid in monthly instalments.')) ?></div>
          </div>
          <div class="col-sm-6">
            <label class="form-label" for="amount"><?= e(t('Amount')) ?> <span class="text-muted small">(<?= e(currency_code()) ?>)</span></label>
            <input type="text" inputmode="decimal" class="form-control" id="amount" name="amount" required value="<?= e(old('amount')) ?>">
          </div>
          <div class="col-sm-6" data-loan-only>
            <label class="form-label" for="installments"><?= e(t('Monthly instalments')) ?></label>
            <input type="number" class="form-control" id="installments" name="installments" min="1" max="<?= (int)$maxN ?>" value="<?= e(old('installments', '12')) ?>">
            <div class="form-text"><?= e(t('Up to :n.', ['n' => $maxN])) ?></div>
          </div>
          <?php if ($forOther): ?>
          <div class="col-sm-6">
            <label class="form-label" for="start_month"><?= e(t('First month of repayment')) ?></label>
            <input type="month" class="form-control" id="start_month" name="start_month" required value="<?= e(old('start_month', $next)) ?>">
          </div>
          <?php endif; ?>
          <div class="col-12">
            <label class="form-label" for="reason"><?= e(t('What is it for?')) ?></label>
            <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="500" required><?= e(old('reason')) ?></textarea>
          </div>
          <?php if ($forOther): ?>
          <div class="col-12">
            <div class="form-check"><input class="form-check-input" type="checkbox" id="paid_out" name="paid_out" value="1"<?= checked((bool)old('paid_out')) ?>>
              <label class="form-check-label" for="paid_out"><?= e(t('Already paid out today')) ?></label></div>
          </div>
          <?php endif; ?>
        </div>
        <button class="btn btn-primary"><?= e($forOther ? t('Add') : t('Send request')) ?></button>
        <?php if (!$forOther): ?><span class="small text-muted ms-2"><?= e(t('Goes to HR for approval.')) ?></span><?php endif; ?>
      </div>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card"><div class="card-body small text-muted">
      <?= e($forOther ? t('The loan is approved as entered. Repayment from the salary starts in the first month of repayment, once it is marked paid out.')
          : t('HR may agree a different amount or plan with you. Repayments are taken from your salary each month.')) ?>
    </div></div>
  </div>
</div>
<script>
document.querySelectorAll('[data-loan-form]').forEach(function (f) {
  var sync = function () {
    var adv = (f.querySelector('input[name=kind]:checked') || {}).value === 'advance';
    f.querySelectorAll('[data-loan-only]').forEach(function (el) { el.classList.toggle('d-none', adv); });
  };
  f.querySelectorAll('input[name=kind]').forEach(function (r) { r.addEventListener('change', sync); });
  sync();
});
</script>
