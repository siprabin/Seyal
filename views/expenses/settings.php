<div class="mb-2 small"><a href="<?= e(url('expenses')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My expenses')) ?></a></div>
<div class="page-head"><h1><?= e(t('Expense settings')) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('expenses', ['a' => 'settings'])) ?>" class="card">
      <div class="card-body">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="expense_categories"><?= e(t('Categories')) ?></label>
          <textarea class="form-control" id="expense_categories" name="expense_categories" rows="8" required><?= e(implode("\n", $categories)) ?></textarea>
          <div class="form-text"><?= e(t('One per line. Claims already made keep their category.')) ?></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="expense_receipt_over"><?= e(t('Receipt needed for claims over')) ?> <span class="text-muted small">(<?= e(currency_code()) ?>)</span></label>
          <input type="text" inputmode="decimal" class="form-control" style="max-width:12rem" id="expense_receipt_over" name="expense_receipt_over" value="<?= e($receiptOver > 0 ? (string)$receiptOver : '0') ?>">
          <div class="form-text"><?= e(t('0: every claim needs a receipt.')) ?></div>
        </div>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="expense_via_payroll" name="expense_via_payroll" value="1"<?= checked($viaPayroll) ?>>
          <label class="form-check-label" for="expense_via_payroll"><?= e(t('Pay approved claims with the salary')) ?></label>
          <div class="form-text"><?= e(t('Approved claims are added to the next payroll as a reimbursement that is not taxed, and are marked paid when that payroll is locked. Turned off, HR marks each claim paid.')) ?></div>
        </div>
        <button class="btn btn-primary"><?= e(t('Save')) ?></button>
      </div>
    </form>
  </div>
</div>
