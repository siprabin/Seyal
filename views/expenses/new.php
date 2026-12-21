<?php $cat = (string)old('category', ''); ?>
<div class="mb-2 small"><a href="<?= e(url('expenses')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My expenses')) ?></a></div>
<div class="page-head"><h1><?= e(t('New expense claim')) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('expenses', ['a' => 'new'])) ?>" enctype="multipart/form-data" class="card">
      <div class="card-body">
        <?= csrf_field() ?>
        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label class="form-label" for="expense_date"><?= e(t('Date of the expense')) ?></label>
            <input type="date" class="form-control" id="expense_date" name="expense_date" required max="<?= e(today()) ?>" value="<?= e(old('expense_date', today())) ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label" for="amount"><?= e(t('Amount')) ?> <span class="text-muted small">(<?= e(currency_code()) ?>)</span></label>
            <input type="text" inputmode="decimal" class="form-control" id="amount" name="amount" required value="<?= e(old('amount')) ?>">
          </div>
          <div class="col-12">
            <label class="form-label" for="category"><?= e(t('Category')) ?></label>
            <select class="form-select" id="category" name="category" required>
              <option value=""><?= e(t('Choose…')) ?></option>
              <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"<?= selected($cat, $c) ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="description"><?= e(t('What was it for?')) ?></label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="500" required><?= e(old('description')) ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="receipt"><?= e(t('Receipt')) ?>
              <span class="text-muted small">(<?= e($receiptOver > 0 ? t('needed for claims over :amount', ['amount' => fmt_money($receiptOver)]) : t('needed')) ?>)</span></label>
            <input type="file" class="form-control" id="receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
            <div class="form-text"><?= e(t('PDF, JPG, PNG or WEBP, up to :n MB.', ['n' => EXPENSE_RECEIPT_MAX_MB])) ?></div>
          </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <button class="btn btn-primary"><?= e(t('Send claim')) ?></button>
          <span class="small text-muted"><?= e(t('Goes to :name for approval.', ['name' => $approver['name'] ?? t('HR')])) ?></span>
        </div>
      </div>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-body small text-muted">
        <p class="mb-2"><i class="bi bi-info-circle"></i> <?= e(t('Claim one expense at a time, with its receipt.')) ?></p>
        <p class="mb-0"><?= e(expense_via_payroll() ? t('Approved claims are paid with your next salary. They are not taxed.') : t('Approved claims are paid by HR.')) ?></p>
      </div>
    </div>
  </div>
</div>
