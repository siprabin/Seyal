<div class="mb-2 small"><a href="<?= e(url('loans')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My loans')) ?></a></div>
<div class="page-head"><h1><?= e(t('Loan settings')) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('loans', ['a' => 'settings'])) ?>" class="card">
      <div class="card-body">
        <?= csrf_field() ?>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="loan_requests" name="loan_requests" value="1"<?= checked($requestsOn) ?>>
          <label class="form-check-label" for="loan_requests"><?= e(t('Employees can ask for loans and advances')) ?></label>
          <div class="form-text"><?= e(t('Turned off, only HR adds them.')) ?></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="loan_max_installments"><?= e(t('Most monthly instalments for a loan')) ?></label>
          <input type="number" class="form-control" style="max-width:8rem" id="loan_max_installments" name="loan_max_installments" min="1" max="120" value="<?= (int)$maxN ?>">
        </div>
        <button class="btn btn-primary"><?= e(t('Save')) ?></button>
      </div>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card"><div class="card-body small text-muted">
      <?= e(t('Loans are interest-free. Where an interest-free loan counts as a taxable benefit (for example in India above a limit), add that benefit to the pay by hand.')) ?>
    </div></div>
  </div>
</div>
