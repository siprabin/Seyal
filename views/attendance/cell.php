<?php
$codes = attendance_codes();
$label = fn(array $c) => $c['kind'] === '' ? t('Not counted yet') : ($c['kind'] === '-' ? t('Not employed on this date') : ($codes[$c['kind']][0] ?? $c['code']));
?>
<div class="mb-2 small"><a href="<?= e(url('attendance', ['month' => substr($date, 0, 7)])) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Attendance')) ?></a></div>
<div class="page-head">
  <h1><?= e($person['name']) ?> <span class="text-muted fs-6 fw-normal"><?= e(fmt_date($date)) ?> · <?= e(t(date('D', strtotime($date)))) ?></span></h1>
</div>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
          <span class="fs-5 fw-semibold"><?= e(t('Counts as')) ?>:</span>
          <span class="badge fs-6 bg-<?= e($codes[$result['kind']][1] ?? 'light') ?><?= in_array($codes[$result['kind']][1] ?? 'light', ['warning', 'light', 'info'], true) ? ' text-dark' : '' ?>"><?= e($result['code'] !== '' ? $result['code'] . ' · ' : '') ?><?= e($label($result)) ?></span>
          <?php if ($override): ?><span class="badge bg-primary-subtle text-primary-emphasis"><?= e(t('Changed by HR')) ?></span><?php endif; ?>
        </div>
        <dl class="row mb-0 small">
          <dt class="col-sm-4"><?= e(t('Recorded')) ?></dt>
          <dd class="col-sm-8"><?= e($label($recorded)) ?><?= $recorded['note'] !== '' ? ' · ' . e($recorded['note']) : '' ?></dd>
          <?php if ($day): ?>
            <dt class="col-sm-4"><?= e(t('Status')) ?></dt><dd class="col-sm-8"><?= badge(work_day_statuses(), $day['status']) ?></dd>
            <?php if ($day['started_at']): ?>
              <dt class="col-sm-4"><?= e(t('Start')) ?> / <?= e(t('Close')) ?></dt>
              <dd class="col-sm-8"><?= e(fmt_time($day['started_at'])) ?> – <?= e(fmt_time($day['closed_at'])) ?><?php $m = worked_minutes($day); if ($m !== null): ?> · <?= e(fmt_minutes($m)) ?><?php endif; ?></dd>
            <?php endif; ?>
          <?php endif; ?>
          <?php if ($leave): ?>
            <dt class="col-sm-4"><?= e($leave['is_work'] ? t('Working day') : t('Leave')) ?></dt>
            <dd class="col-sm-8"><a href="<?= e(url('leave', ['a' => 'view', 'id' => $leave['id']])) ?>"><?= e($leave['type_name']) ?> · <?= e(leave_dates_label($leave)) ?></a></dd>
          <?php endif; ?>
          <?php if ($override): ?>
            <dt class="col-sm-4"><?= e(t('Changed by HR')) ?></dt>
            <dd class="col-sm-8"><?= e($override['set_by_name'] ?? '—') ?>, <?= e(fmt_datetime($override['set_at'])) ?><?= $override['note'] ? ': ' . e($override['note']) : '' ?></dd>
          <?php endif; ?>
        </dl>
        <?php if ($day && can_view_person_day((int)$person['id'])): ?>
          <a class="btn btn-sm btn-outline-primary mt-3" href="<?= e(url('team', ['a' => 'day', 'id' => $day['id']])) ?>"><?= e(t('Open the day')) ?></a>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($corrections): ?>
      <div class="card mb-3">
        <div class="card-header"><?= e(t('Day corrections')) ?></div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($corrections as $r): ?>
            <li class="list-group-item">
              <span class="ltr"><?= e(substr($r['start_time'], 0, 5)) ?>–<?= e(substr($r['close_time'], 0, 5)) ?></span> · <?= badge(attendance_request_statuses(), $r['status']) ?>
              <div class="text-muted"><?= e($r['reason']) ?></div>
              <?php if ($r['decided_by_name']): ?><div class="text-muted"><?= e($r['decided_by_name']) ?><?= $r['decision_note'] ? ': ' . e($r['decision_note']) : '' ?></div><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-5">
    <?php if ($canEdit && $recorded['kind'] !== '-'): ?>
      <div class="card mb-3">
        <div class="card-header"><?= e(t('Change how this day counts')) ?></div>
        <div class="card-body">
          <form method="post" action="<?= e(url('attendance', ['a' => 'override'])) ?>">
            <?= csrf_field() ?><input type="hidden" name="user" value="<?= (int)$person['id'] ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
            <div class="mb-2">
              <?php foreach (['' => t('As recorded'), 'P' => $codes['P'][0], 'HD' => $codes['HD'][0], 'A' => $codes['A'][0]] as $k => $lbl): ?>
                <div class="form-check"><input class="form-check-input" type="radio" name="code" id="code_<?= e($k ?: 'none') ?>" value="<?= e($k) ?>"<?= checked(($override['code'] ?? '') === $k) ?>>
                  <label class="form-check-label" for="code_<?= e($k ?: 'none') ?>"><?= e($lbl) ?></label></div>
              <?php endforeach; ?>
            </div>
            <label class="form-label small" for="note"><?= e(t('Reason')) ?></label>
            <input type="text" class="form-control mb-2" id="note" name="note" maxlength="255" value="<?= e($override['note'] ?? '') ?>">
            <button class="btn btn-primary btn-sm"><?= e(t('Save')) ?></button>
          </form>
          <p class="small text-muted mt-2 mb-0"><?= e(t('For leave, use a leave request instead, so the balance is updated.')) ?></p>
        </div>
      </div>
    <?php elseif (attendance_locked($date)): ?>
      <div class="alert alert-secondary"><i class="bi bi-lock-fill"></i> <?= e(t('Attendance for this month is locked for payroll.')) ?></div>
    <?php endif; ?>
    <?php if ($history): ?>
      <div class="card">
        <div class="card-header"><?= e(t('History')) ?></div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($history as $h): ?>
            <li class="list-group-item"><?= e(fmt_datetime($h['created_at'])) ?> · <?= e($h['user_name'] ?? '') ?>: <?= e(($h['old_value'] ?: t('As recorded')) . ' → ' . ($h['new_value'] ?: t('As recorded'))) ?><?= $h['note'] ? ' · ' . e($h['note']) : '' ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
