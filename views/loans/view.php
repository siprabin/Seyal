<?php
$statuses = loan_statuses();
$isMine = (int)$l['user_id'] === uid();
$amt = fn($v) => money_input_value($v);
$next = date('Y-m', strtotime(date('Y-m-01') . ' +1 month'));
$repaid = (float)$l['amount'] - $balance;
?>
<div class="mb-2 small"><a href="<?= e($isMine ? url('loans') : url('loans', ['a' => 'all'])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e($isMine ? t('My loans') : t('Loans and advances')) ?></a></div>
<div class="page-head">
  <h1><?= e(loan_kinds()[$l['kind']]) ?> <span class="text-muted fs-6 fw-normal"><?= e($l['name']) ?></span></h1>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-body">
        <div class="mb-3"><?= badge($statuses, $l['status']) ?></div>
        <?php if (in_array($l['status'], ['active', 'closed'], true)): ?>
          <div class="d-flex flex-wrap gap-4 mb-3">
            <div><div class="small text-muted"><?= e(t('Amount')) ?></div><div class="fs-5 fw-semibold"><?= e(fmt_money((float)$l['amount'])) ?></div></div>
            <div><div class="small text-muted"><?= e(t('Repaid')) ?></div><div class="fs-5 fw-semibold"><?= e(fmt_money($repaid)) ?></div></div>
            <div><div class="small text-muted"><?= e(t('Still owed')) ?></div><div class="fs-5 fw-semibold"><?= e(fmt_money($balance)) ?></div></div>
          </div>
          <div class="progress mb-3" style="height:.5rem" role="progressbar" aria-label="<?= e(t('Repaid')) ?>"><div class="progress-bar bg-success" style="width:<?= (float)$l['amount'] > 0 ? round($repaid / (float)$l['amount'] * 100) : 0 ?>%"></div></div>
        <?php endif; ?>
        <dl class="row mb-0">
          <?php if (!in_array($l['status'], ['active', 'closed'], true)): ?><dt class="col-sm-4"><?= e(t('Amount')) ?></dt><dd class="col-sm-8 fw-semibold"><?= e(fmt_money((float)$l['amount'])) ?></dd><?php endif; ?>
          <dt class="col-sm-4"><?= e(t('Reason')) ?></dt><dd class="col-sm-8" style="white-space:pre-wrap"><?= e($l['reason']) ?></dd>
          <dt class="col-sm-4"><?= e(t('Asked on')) ?></dt><dd class="col-sm-8"><?= e(fmt_datetime($l['created_at'])) ?><?= (int)$l['created_by'] !== (int)$l['user_id'] && $l['created_by_name'] ? ' · ' . e(t('added by :name', ['name' => $l['created_by_name']])) : '' ?></dd>
          <?php if ($l['start_month']): ?>
            <dt class="col-sm-4"><?= e(t('Repayment')) ?></dt>
            <dd class="col-sm-8"><?= e($l['kind'] === 'advance' && (int)$l['installments'] === 1 && abs((float)$l['installment'] - (float)$l['amount']) < 0.001
                ? t('In one go from the salary of :month', ['month' => payroll_month_label($l['start_month'])])
                : t(':amount a month from :month', ['amount' => fmt_money((float)$l['installment']), 'month' => payroll_month_label($l['start_month'])])) ?></dd>
          <?php elseif ($l['kind'] === 'loan'): ?>
            <dt class="col-sm-4"><?= e(t('Asked to repay in')) ?></dt><dd class="col-sm-8"><?= e(t(':n monthly instalments', ['n' => $l['installments']])) ?></dd>
          <?php endif; ?>
          <?php if ($l['decided_by']): ?><dt class="col-sm-4"><?= e(t('Decided by')) ?></dt><dd class="col-sm-8"><?= e($l['decided_by_name']) ?>, <?= e(fmt_datetime($l['decided_at'])) ?></dd><?php endif; ?>
          <?php if ($l['decision_note']): ?><dt class="col-sm-4"><?= e(t('Note')) ?></dt><dd class="col-sm-8" style="white-space:pre-wrap"><?= e($l['decision_note']) ?></dd><?php endif; ?>
          <?php if ($l['paid_out_on']): ?><dt class="col-sm-4"><?= e(t('Paid out on')) ?></dt><dd class="col-sm-8"><?= e(fmt_date($l['paid_out_on'])) ?><?= $l['paid_out_note'] ? ' · ' . e($l['paid_out_note']) : '' ?></dd><?php endif; ?>
          <?php if ($l['closed_at']): ?><dt class="col-sm-4"><?= e(t('Repaid on')) ?></dt><dd class="col-sm-8"><?= e(fmt_date(substr($l['closed_at'], 0, 10))) ?></dd><?php endif; ?>
        </dl>
      </div>
    </div>

    <?php if ($canAct && $l['status'] === 'pending'): ?>
      <form method="post" action="<?= e(url('loans', ['a' => 'decide'])) ?>" class="card mb-3">
        <div class="card-header fw-semibold"><?= e(t('Approve or reject')) ?></div>
        <div class="card-body">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <div class="row g-2 mb-2">
            <div class="col-sm-4"><label class="form-label small" for="d_amount"><?= e(t('Amount')) ?></label>
              <input type="text" inputmode="decimal" class="form-control" id="d_amount" name="amount" value="<?= e($amt($l['amount'])) ?>"></div>
            <?php if ($l['kind'] === 'loan'): ?>
            <div class="col-sm-4"><label class="form-label small" for="d_n"><?= e(t('Monthly instalments')) ?></label>
              <input type="number" class="form-control" id="d_n" name="installments" min="1" max="<?= (int)$maxN ?>" value="<?= (int)$l['installments'] ?>"></div>
            <?php endif; ?>
            <div class="col-sm-4"><label class="form-label small" for="d_start"><?= e(t('First month of repayment')) ?></label>
              <input type="month" class="form-control" id="d_start" name="start_month" value="<?= e($next) ?>"></div>
          </div>
          <label class="form-label small" for="d_note"><?= e(t('Note')) ?> <span class="text-muted">(<?= e(t('needed to reject')) ?>)</span></label>
          <textarea class="form-control mb-2" id="d_note" name="note" rows="2" maxlength="255"></textarea>
          <button class="btn btn-success" name="decision" value="approve"><i class="bi bi-check-lg"></i> <?= e(t('Approve')) ?></button>
          <button class="btn btn-outline-danger" name="decision" value="reject"><?= e(t('Reject')) ?></button>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($canAct && $l['status'] === 'approved'): ?>
      <form method="post" action="<?= e(url('loans', ['a' => 'payout'])) ?>" class="card mb-3">
        <div class="card-header fw-semibold"><?= e(t('Pay out')) ?></div>
        <div class="card-body">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <div class="row g-2 mb-2">
            <div class="col-sm-5"><label class="form-label small" for="p_date"><?= e(t('Paid out on')) ?></label>
              <input type="date" class="form-control" id="p_date" name="paid_out_on" max="<?= e(today()) ?>" value="<?= e(today()) ?>"></div>
            <div class="col-sm-7"><label class="form-label small" for="p_note"><?= e(t('Note')) ?> <span class="text-muted">(<?= e(t('optional, for example the transfer reference')) ?>)</span></label>
              <input type="text" class="form-control" id="p_note" name="note" maxlength="255"></div>
          </div>
          <button class="btn btn-primary"><i class="bi bi-cash"></i> <?= e(t('Mark as paid out')) ?></button>
          <div class="form-text"><?= e(t('Repayment from the salary starts once it is paid out.')) ?></div>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($canAct && in_array($l['status'], ['approved', 'active'], true)): ?>
      <div class="card mb-3">
        <div class="card-header fw-semibold"><?= e(t('Change the plan or record a repayment')) ?></div>
        <div class="card-body">
          <form method="post" action="<?= e(url('loans', ['a' => 'plan'])) ?>" class="mb-3">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
            <div class="row g-2 align-items-end">
              <div class="col-sm-4"><label class="form-label small" for="pl_inst"><?= e(t('Monthly instalment')) ?></label>
                <input type="text" inputmode="decimal" class="form-control" id="pl_inst" name="installment" value="<?= e($amt($l['installment'])) ?>"></div>
              <div class="col-sm-4"><label class="form-label small" for="pl_start"><?= e(t('First month of repayment')) ?></label>
                <input type="month" class="form-control" id="pl_start" name="start_month" value="<?= e((string)$l['start_month']) ?>"></div>
              <div class="col-sm-4"><button class="btn btn-outline-primary w-100"><?= e(t('Change plan')) ?></button></div>
            </div>
            <div class="form-text"><?= e(t('To pause repayment, choose a later first month.')) ?></div>
          </form>
          <?php if ($l['status'] === 'active'): ?>
          <form method="post" action="<?= e(url('loans', ['a' => 'repay'])) ?>" class="mb-3">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="kind" value="manual">
            <div class="row g-2 align-items-end">
              <div class="col-sm-3"><label class="form-label small" for="r_amount"><?= e(t('Paid back directly')) ?></label>
                <input type="text" inputmode="decimal" class="form-control" id="r_amount" name="amount"></div>
              <div class="col-sm-3"><label class="form-label small" for="r_date"><?= e(t('On')) ?></label>
                <input type="date" class="form-control" id="r_date" name="paid_on" max="<?= e(today()) ?>" value="<?= e(today()) ?>"></div>
              <div class="col-sm-3"><label class="form-label small" for="r_note"><?= e(t('Note')) ?></label>
                <input type="text" class="form-control" id="r_note" name="note" maxlength="255"></div>
              <div class="col-sm-3"><button class="btn btn-outline-primary w-100"><?= e(t('Record')) ?></button></div>
            </div>
          </form>
          <form method="post" action="<?= e(url('loans', ['a' => 'repay'])) ?>" data-confirm="<?= e(t('Write off the :amount still owed?', ['amount' => fmt_money($balance)])) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="kind" value="waiver">
            <div class="input-group">
              <input type="text" class="form-control" name="note" maxlength="255" placeholder="<?= e(t('Why the rest is written off')) ?>" aria-label="<?= e(t('Why the rest is written off')) ?>">
              <button class="btn btn-outline-danger"><?= e(t('Write off the rest')) ?></button>
            </div>
          </form>
          <?php endif; ?>
          <?php if ($inDraft): ?><p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> <?= e(t('A payroll that is not locked yet includes them (:months): work it out again after a change.', ['months' => implode(', ', array_map(fn($r) => payroll_month_label($r['month']), $inDraft))])) ?></p><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if (($isMine && $l['status'] === 'pending') || ($canAct && in_array($l['status'], ['pending', 'approved'], true))): ?>
      <form method="post" action="<?= e(url('loans', ['a' => 'cancel'])) ?>" class="mb-3" data-confirm="<?= e(t('Cancel this?')) ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
        <button class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> <?= e($isMine ? t('Withdraw request') : t('Cancel')) ?></button>
      </form>
    <?php endif; ?>
  </div>

  <div class="col-lg-5">
    <?php if ($repayments): ?>
      <div class="card table-card mb-3">
        <div class="card-header fw-semibold"><?= e(t('Repayments')) ?></div>
        <table class="table table-sm align-middle mb-0">
          <tbody>
          <?php foreach ($repayments as $r): ?>
            <tr><td class="ps-3 text-nowrap"><?= e(fmt_date($r['paid_on'])) ?></td>
              <td><?= e(loan_repayment_kinds()[$r['kind']]) ?><?= $r['note'] ? '<div class="small text-muted">' . e($r['note']) . '</div>' : '' ?></td>
              <td class="text-end pe-3 text-nowrap"><?= e(fmt_money((float)$r['amount'])) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <?php if ($schedule): ?>
      <div class="card table-card mb-3">
        <div class="card-header fw-semibold"><?= e(t('Still to repay')) ?></div>
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th class="ps-3"><?= e(t('Month')) ?></th><th class="text-end"><?= e(t('From salary')) ?></th><th class="text-end pe-3"><?= e(t('Left after')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($schedule as [$m, $a, $left]): ?>
            <tr><td class="ps-3"><?= e(payroll_month_label($m)) ?></td><td class="text-end"><?= e(fmt_money($a)) ?></td><td class="text-end pe-3 text-muted"><?= e(fmt_money($left)) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <div class="card-body small text-muted py-2"><?= e(t('If a month has no payroll for you, the plan moves on by a month.')) ?></div>
      </div>
    <?php endif; ?>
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
