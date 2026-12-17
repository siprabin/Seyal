<?php
$statuses = leave_statuses();
$isMine = (int)$req['user_id'] === uid();
?>
<div class="mb-2 small"><a href="<?= e($isMine ? url('leave') : url('leave', ['a' => $canDecide ? 'approvals' : 'requests'])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e($isMine ? t('My leave') : ($canDecide ? t('Leave to approve') : t('Leave requests'))) ?></a></div>
<div class="page-head">
  <h1><?= e($req['type_name']) ?> <span class="text-muted fs-6 fw-normal"><?= e($req['name']) ?></span></h1>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
          <?= badge($statuses, $req['status']) ?>
          <span class="badge bg-light text-dark border"><?= e($req['type_code']) ?></span>
          <?php if ($req['is_work']): ?><span class="badge bg-success-subtle text-success-emphasis"><?= e(t('Working day')) ?></span><?php elseif (!$req['is_paid']): ?><span class="badge bg-secondary-subtle text-secondary-emphasis"><?= e(t('Unpaid')) ?></span><?php endif; ?>
        </div>
        <dl class="row mb-0">
          <dt class="col-sm-4"><?= e(t('Dates')) ?></dt><dd class="col-sm-8"><?= e(leave_dates_label($req)) ?></dd>
          <dt class="col-sm-4"><?= e(t('Days')) ?></dt><dd class="col-sm-8"><?= e(fmt_days((float)$req['days'])) ?> <span class="small text-muted">(<?= e(t('working days only')) ?>)</span></dd>
          <?php if ($req['reason']): ?><dt class="col-sm-4"><?= e(t('Reason')) ?></dt><dd class="col-sm-8" style="white-space:pre-wrap"><?= e($req['reason']) ?></dd><?php endif; ?>
          <dt class="col-sm-4"><?= e(t('Asked on')) ?></dt><dd class="col-sm-8"><?= e(fmt_datetime($req['created_at'])) ?><?= $req['created_by'] && (int)$req['created_by'] !== (int)$req['user_id'] ? ' · ' . e(t('by :name', ['name' => $req['created_by_name']])) : '' ?></dd>
          <?php if ($req['status'] === 'pending'): ?>
            <dt class="col-sm-4"><?= e(t('Waiting for')) ?></dt><dd class="col-sm-8"><?= e($req['approver_name'] ?? t('HR')) ?></dd>
          <?php elseif ($req['decided_by']): ?>
            <dt class="col-sm-4"><?= e(t('Decided by')) ?></dt><dd class="col-sm-8"><?= e($req['decided_by_name']) ?>, <?= e(fmt_datetime($req['decided_at'])) ?></dd>
          <?php endif; ?>
          <?php if ($req['decision_note']): ?><dt class="col-sm-4"><?= e(t('Note')) ?></dt><dd class="col-sm-8" style="white-space:pre-wrap"><?= e($req['decision_note']) ?></dd><?php endif; ?>
        </dl>
      </div>
    </div>

    <?php if ($canDecide): ?>
      <form method="post" action="<?= e(url('leave', ['a' => 'decide'])) ?>" class="card mb-3">
        <div class="card-body">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$req['id'] ?>">
          <label class="form-label" for="note"><?= e(t('Note')) ?> <span class="small text-muted">(<?= e(t('needed to reject')) ?>)</span></label>
          <textarea class="form-control mb-2" id="note" name="note" rows="2" maxlength="500"></textarea>
          <button class="btn btn-success" name="decision" value="approve"><i class="bi bi-check-lg"></i> <?= e(t('Approve')) ?></button>
          <button class="btn btn-outline-danger" name="decision" value="reject"><?= e(t('Reject')) ?></button>
        </div>
      </form>
    <?php endif; ?>

    <?php if ($canCancel): ?>
      <form method="post" action="<?= e(url('leave', ['a' => 'cancel'])) ?>" class="mb-3" data-confirm="<?= e(t('Cancel this leave?')) ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$req['id'] ?>">
        <button class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i> <?= e($req['status'] === 'approved' ? t('Cancel this leave') : t('Withdraw request')) ?></button>
      </form>
    <?php elseif ($req['status'] === 'approved' && attendance_range_locked($req['from_date'], $req['to_date'])): ?>
      <p class="small text-muted"><i class="bi bi-lock"></i> <?= e(t('Attendance for this month is locked for payroll.')) ?></p>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <?php if ($balance && $balance['has_balance']): ?>
      <div class="card mb-3">
        <div class="card-header"><?= e(t(':type balance', ['type' => $req['type_name']])) ?> · <?= e(leave_year_label(leave_year($req['from_date']))) ?></div>
        <ul class="list-group list-group-flush small">
          <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Credited')) ?></span><span><?= e(fmt_days($balance['credited'])) ?></span></li>
          <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Taken')) ?></span><span><?= e(fmt_days($balance['taken'])) ?></span></li>
          <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Waiting for approval')) ?></span><span><?= e(fmt_days($balance['pending'])) ?></span></li>
          <li class="list-group-item d-flex justify-content-between fw-semibold"><span><?= e(t('Available')) ?></span><span><?= e(fmt_days($balance['available'])) ?></span></li>
        </ul>
      </div>
    <?php endif; ?>
    <?php if ($others): ?>
      <div class="card mb-3">
        <div class="card-header"><?= e(t('Others away at the same time')) ?></div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($others as $o): ?>
            <li class="list-group-item"><?= e($o['name']) ?> · <?= e($o['type_code']) ?> · <?= e(leave_dates_label($o)) ?><?= $o['status'] === 'pending' ? ' · <span class="text-muted">' . e(t('waiting')) . '</span>' : '' ?></li>
          <?php endforeach; ?>
        </ul>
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
