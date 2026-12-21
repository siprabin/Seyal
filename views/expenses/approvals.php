<div class="mb-2 small"><a href="<?= e(url('expenses')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My expenses')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Expenses to approve')) ?></h1>
  <div class="actions">
    <a href="<?= e(url('expenses', ['a' => 'all'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> <?= e(t('All claims')) ?></a>
  </div>
</div>
<?php if (!$waiting): ?>
  <div class="card"><div class="card-body text-muted"><?= e(t('Nothing waiting.')) ?></div></div>
<?php else: ?>
  <div class="card">
    <ul class="list-group list-group-flush">
      <?php foreach ($waiting as $c): ?>
        <li class="list-group-item">
          <div class="d-flex flex-wrap gap-3 align-items-start">
            <div class="flex-grow-1 min-w-0">
              <div><a class="fw-semibold text-decoration-none" href="<?= e(url('expenses', ['a' => 'view', 'id' => $c['id']])) ?>"><?= e($c['name']) ?></a>
                · <?= e($c['category']) ?> · <span class="fw-semibold"><?= e(fmt_money((float)$c['amount'])) ?></span>
                <?php if ($c['receipt_stored']): ?><a href="<?= e(url('expenses', ['a' => 'receipt', 'id' => $c['id']])) ?>" target="_blank" rel="noopener" title="<?= e(t('Receipt')) ?>"><i class="bi bi-paperclip"></i></a><?php endif; ?></div>
              <div class="small"><?= e(fmt_date($c['expense_date'])) ?></div>
              <div class="small text-muted text-truncate"><?= e($c['description']) ?></div>
            </div>
            <form method="post" action="<?= e(url('expenses', ['a' => 'decide'])) ?>" class="d-flex flex-wrap gap-2 align-items-center">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="back" value="approvals">
              <input type="text" name="note" class="form-control form-control-sm" style="max-width:14rem" maxlength="500" placeholder="<?= e(t('Note (needed to reject)')) ?>">
              <button class="btn btn-success btn-sm" name="decision" value="approve"><i class="bi bi-check-lg"></i> <?= e(t('Approve')) ?></button>
              <button class="btn btn-outline-danger btn-sm" name="decision" value="reject"><?= e(t('Reject')) ?></button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
