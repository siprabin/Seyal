<?php
$statuses = expense_statuses();
$isMine = (int)$c['user_id'] === uid();
?>
<div class="mb-2 small"><a href="<?= e($isMine ? url('expenses') : url('expenses', ['a' => $canDecide ? 'approvals' : 'all'])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e($isMine ? t('My expenses') : ($canDecide ? t('Expenses to approve') : t('Expense claims'))) ?></a></div>
<div class="page-head">
  <h1><?= e($c['category']) ?> <span class="text-muted fs-6 fw-normal"><?= e($c['name']) ?></span></h1>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
          <?= badge($statuses, $c['status']) ?>
          <span class="fs-5 fw-semibold ms-auto"><?= e(fmt_money((float)$c['amount'])) ?></span>
        </div>
        <dl class="row mb-0">
          <dt class="col-sm-4"><?= e(t('Date')) ?></dt><dd class="col-sm-8"><?= e(fmt_date($c['expense_date'])) ?></dd>
          <dt class="col-sm-4"><?= e(t('Category')) ?></dt><dd class="col-sm-8"><?= e($c['category']) ?></dd>
          <dt class="col-sm-4"><?= e(t('Description')) ?></dt><dd class="col-sm-8" style="white-space:pre-wrap"><?= e($c['description']) ?></dd>
          <dt class="col-sm-4"><?= e(t('Receipt')) ?></dt>
          <dd class="col-sm-8">
            <?php if ($c['receipt_stored']): ?>
              <a href="<?= e(url('expenses', ['a' => 'receipt', 'id' => $c['id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> <?= e($c['receipt_name']) ?></a>
              · <a class="small" href="<?= e(url('expenses', ['a' => 'receipt', 'id' => $c['id'], 'download' => 1])) ?>"><?= e(t('Download')) ?></a>
            <?php else: ?><span class="text-muted"><?= e(t('None')) ?></span><?php endif; ?>
          </dd>
          <dt class="col-sm-4"><?= e(t('Claimed on')) ?></dt><dd class="col-sm-8"><?= e(fmt_datetime($c['created_at'])) ?></dd>
          <?php if ($c['status'] === 'pending'): ?>
            <dt class="col-sm-4"><?= e(t('Waiting for')) ?></dt><dd class="col-sm-8"><?= e($c['approver_name'] ?? t('HR')) ?></dd>
          <?php elseif ($c['decided_by']): ?>
            <dt class="col-sm-4"><?= e(t('Decided by')) ?></dt><dd class="col-sm-8"><?= e($c['decided_by_name']) ?>, <?= e(fmt_datetime($c['decided_at'])) ?></dd>
          <?php endif; ?>
          <?php if ($c['decision_note']): ?><dt class="col-sm-4"><?= e(t('Note')) ?></dt><dd class="col-sm-8" style="white-space:pre-wrap"><?= e($c['decision_note']) ?></dd><?php endif; ?>
          <?php if ($c['run_month']): ?>
            <dt class="col-sm-4"><?= e(t('Payroll')) ?></dt>
            <dd class="col-sm-8"><?= e(payroll_month_label($c['run_month'])) ?><?= $c['status'] === 'approved' ? ' · <span class="text-muted">' . e(t('to be paid with this salary')) . '</span>' : '' ?></dd>
          <?php endif; ?>
          <?php if ($c['status'] === 'paid'): ?>
            <dt class="col-sm-4"><?= e(t('Paid')) ?></dt>
            <dd class="col-sm-8"><?= e(fmt_date(substr((string)$c['paid_at'], 0, 10))) ?><?= $c['paid_by_name'] ? ' · ' . e(t('by :name', ['name' => $c['paid_by_name']])) : '' ?><?= $c['paid_note'] ? '<div class="small text-muted" style="white-space:pre-wrap">' . e($c['paid_note']) . '</div>' : '' ?></dd>
          <?php endif; ?>
        </dl>
      </div>
    </div>

    <?php if ($canDecide): ?>
      <form method="post" action="<?= e(url('expenses', ['a' => 'decide'])) ?>" class="card mb-3">
        <div class="card-body">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <label class="form-label" for="note"><?= e(t('Note')) ?> <span class="small text-muted">(<?= e(t('needed to reject')) ?>)</span></label>
          <textarea class="form-control mb-2" id="note" name="note" rows="2" maxlength="500"></textarea>
          <button class="btn btn-success" name="decision" value="approve"><i class="bi bi-check-lg"></i> <?= e(t('Approve')) ?></button>
          <button class="btn btn-outline-danger" name="decision" value="reject"><?= e(t('Reject')) ?></button>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($canPay): ?>
      <form method="post" action="<?= e(url('expenses', ['a' => 'paid'])) ?>" class="card mb-3">
        <div class="card-body">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <label class="form-label" for="pay_note"><?= e(t('Paid outside payroll')) ?> <span class="small text-muted">(<?= e(t('optional note, for example the transfer reference')) ?>)</span></label>
          <input type="text" class="form-control mb-2" id="pay_note" name="note" maxlength="500">
          <button class="btn btn-outline-success"><i class="bi bi-cash"></i> <?= e(t('Mark as paid')) ?></button>
          <?php if (expense_via_payroll()): ?><div class="form-text"><?= e(t('Otherwise it is paid with the next payroll.')) ?></div><?php endif; ?>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($canCancel): ?>
      <form method="post" action="<?= e(url('expenses', ['a' => 'cancel'])) ?>" class="mb-3" data-confirm="<?= e(t('Cancel this claim?')) ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
        <button class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> <?= e($c['status'] === 'pending' && $isMine ? t('Withdraw claim') : t('Cancel this claim')) ?></button>
      </form>
    <?php elseif ($c['status'] === 'approved' && expense_run_locked($c)): ?>
      <p class="small text-muted"><i class="bi bi-lock"></i> <?= e(t('This claim is in a payroll that is approved.')) ?></p>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <?php if ($history): ?>
      <div class="card">
        <div class="card-header"><?= e(t('History')) ?></div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($history as $h): ?>
            <li class="list-group-item"><?= e(fmt_datetime($h['created_at'])) ?> · <?= e($h['user_name'] ?? '') ?>: <?= e(audit_action_label($h['action'])) ?><?= $h['note'] ? ' · ' . e($h['note']) : '' ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
