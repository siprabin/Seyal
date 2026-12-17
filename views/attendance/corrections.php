<?php if (attendance_can_view()): ?><div class="mb-2 small"><a href="<?= e(url('attendance')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Attendance')) ?></a></div><?php endif; ?>
<div class="page-head"><h1><?= e(t('Day corrections')) ?></h1></div>
<p class="text-muted small"><?= e(t('People who forgot to start or close their day ask for the times they really worked. Approving changes the day to those times.')) ?></p>

<h2 class="h6 mt-3"><?= e(t('Waiting for you')) ?></h2>
<?php if (!$waiting): ?>
  <div class="card mb-4"><div class="card-body text-muted"><?= e(t('Nothing waiting.')) ?></div></div>
<?php else: ?>
  <div class="card mb-4">
    <ul class="list-group list-group-flush">
      <?php foreach ($waiting as $r): $day = get_work_day((int)$r['user_id'], $r['work_date']); ?>
        <li class="list-group-item">
          <div class="d-flex flex-wrap gap-3 align-items-start">
            <div class="flex-grow-1 min-w-0">
              <div class="fw-semibold"><?= e($r['name']) ?> · <?= e(fmt_date($r['work_date'])) ?></div>
              <div class="small">
                <?= e(t('Asked for')) ?>: <strong class="ltr"><?= e(date('h:i A', strtotime($r['start_time']))) ?> – <?= e(date('h:i A', strtotime($r['close_time']))) ?></strong>
                <?php if ($day): ?> · <?= e(t('Recorded')) ?>: <?= badge(work_day_statuses(), $day['status']) ?> <?= e(fmt_time($day['started_at'])) ?> – <?= e(fmt_time($day['closed_at'])) ?><?php else: ?> · <?= e(t('Nothing recorded')) ?><?php endif; ?>
              </div>
              <div class="small text-muted" style="white-space:pre-wrap"><?= e($r['reason']) ?></div>
            </div>
            <?php if (can_decide_for((int)$r['user_id'])): ?>
              <form method="post" action="<?= e(url('attendance', ['a' => 'correction_decide'])) ?>" class="d-flex flex-wrap gap-2 align-items-center">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="text" name="note" class="form-control form-control-sm" style="max-width:14rem" maxlength="500" placeholder="<?= e(t('Note (needed to reject)')) ?>">
                <button class="btn btn-success btn-sm" name="decision" value="approve"><i class="bi bi-check-lg"></i> <?= e(t('Approve')) ?></button>
                <button class="btn btn-outline-danger btn-sm" name="decision" value="reject"><?= e(t('Reject')) ?></button>
              </form>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($recent): ?>
  <h2 class="h6"><?= e(t('Recently decided')) ?></h2>
  <div class="card table-card">
    <table class="table table-sm align-middle">
      <thead class="table-light"><tr><th class="ps-3"><?= e(t('Name')) ?></th><th><?= e(t('Date')) ?></th><th><?= e(t('Times')) ?></th><th><?= e(t('Status')) ?></th><th class="d-none d-md-table-cell"><?= e(t('Decided by')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td class="ps-3"><?= e($r['name']) ?></td>
          <td><?= e(fmt_date($r['work_date'])) ?></td>
          <td class="ltr small"><?= e(substr($r['start_time'], 0, 5)) ?>–<?= e(substr($r['close_time'], 0, 5)) ?></td>
          <td><?= badge(attendance_request_statuses(), $r['status']) ?></td>
          <td class="d-none d-md-table-cell small"><?= e($r['decided_by_name'] ?? '—') ?><?= $r['decision_note'] ? '<div class="text-muted">' . e($r['decision_note']) . '</div>' : '' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
