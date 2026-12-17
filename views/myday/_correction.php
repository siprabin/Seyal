<?php
/** My Day: ask the manager to correct a past day (forgot to start or close). Needs $day, $date, $correction, $canCorrect. */
$pendingFix = $correction && $correction['status'] === 'pending';
if (!$correction && !$canCorrect) {
    return;
}
?>
<div class="card mb-3">
  <div class="card-body">
    <?php if ($correction): ?>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <i class="bi bi-wrench-adjustable"></i>
        <span class="fw-semibold"><?= e(t('Correction asked for')) ?>:</span>
        <span class="ltr"><?= e(date('h:i A', strtotime($correction['start_time']))) ?> – <?= e(date('h:i A', strtotime($correction['close_time']))) ?></span>
        <?= badge(attendance_request_statuses(), $correction['status']) ?>
      </div>
      <?php if ($correction['decision_note']): ?><div class="small text-muted"><?= e($correction['decision_note']) ?></div><?php endif; ?>
      <?php if ($pendingFix): ?>
        <form method="post" action="<?= e(url('attendance', ['a' => 'correction_cancel'])) ?>" class="mt-2">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$correction['id'] ?>">
          <button class="btn btn-sm btn-outline-secondary"><?= e(t('Cancel request')) ?></button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($canCorrect && !$pendingFix): ?>
      <a class="btn btn-sm btn-outline-primary<?= $correction ? ' mt-2' : '' ?>" data-bs-toggle="collapse" href="#fix-day" role="button" aria-expanded="false" aria-controls="fix-day"><i class="bi bi-wrench-adjustable"></i> <?= e(t('Ask to correct this day')) ?></a>
      <form method="post" action="<?= e(url('attendance', ['a' => 'correction'])) ?>" class="collapse mt-3" id="fix-day">
        <?= csrf_field() ?><input type="hidden" name="date" value="<?= e($date) ?>">
        <p class="small text-muted"><?= e(t('Forgot to start or close your day? Give the times you really worked. Your manager approves the change.')) ?></p>
        <div class="row g-2">
          <div class="col-6 col-md-3"><label class="form-label small" for="fix_start"><?= e(t('Start time')) ?></label>
            <input type="time" class="form-control" id="fix_start" name="start_time" required value="<?= e(old('start_time', $day && $day['started_at'] ? date('H:i', strtotime($day['started_at'])) : '')) ?>"></div>
          <div class="col-6 col-md-3"><label class="form-label small" for="fix_close"><?= e(t('Close time')) ?></label>
            <input type="time" class="form-control" id="fix_close" name="close_time" required value="<?= e(old('close_time', $day && $day['status'] === 'closed' && $day['closed_at'] ? date('H:i', strtotime($day['closed_at'])) : '')) ?>"></div>
          <div class="col-12"><label class="form-label small" for="fix_reason"><?= e(t('Reason')) ?></label>
            <textarea class="form-control" id="fix_reason" name="reason" rows="2" maxlength="1000" required><?= e(old('reason')) ?></textarea></div>
        </div>
        <button class="btn btn-primary btn-sm mt-2"><?= e(t('Send request')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>
