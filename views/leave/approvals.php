<div class="mb-2 small"><a href="<?= e(url('leave')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My leave')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Leave to approve')) ?></h1>
  <div class="actions">
    <a href="<?= e(url('attendance', ['a' => 'corrections'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-wrench-adjustable"></i> <?= e(t('Day corrections')) ?><?php if ($corrections): ?> <span class="badge rounded-pill bg-danger"><?= (int)$corrections ?></span><?php endif; ?></a>
    <a href="<?= e(url('leave', ['a' => 'requests'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> <?= e(t('All requests')) ?></a>
  </div>
</div>
<?php if (!$waiting): ?>
  <div class="card"><div class="card-body text-muted"><?= e(t('Nothing waiting.')) ?></div></div>
<?php else: ?>
  <div class="card">
    <ul class="list-group list-group-flush">
      <?php foreach ($waiting as $r): ?>
        <li class="list-group-item">
          <div class="d-flex flex-wrap gap-3 align-items-start">
            <div class="flex-grow-1 min-w-0">
              <div><a class="fw-semibold text-decoration-none" href="<?= e(url('leave', ['a' => 'view', 'id' => $r['id']])) ?>"><?= e($r['name']) ?></a>
                · <span class="badge bg-light text-dark border"><?= e($r['type_code']) ?></span> <?= e($r['type_name']) ?></div>
              <div class="small"><?= e(leave_dates_label($r)) ?> · <?= e(t(':n day(s)', ['n' => fmt_days((float)$r['days'])])) ?></div>
              <?php if ($r['reason']): ?><div class="small text-muted text-truncate"><?= e($r['reason']) ?></div><?php endif; ?>
            </div>
            <form method="post" action="<?= e(url('leave', ['a' => 'decide'])) ?>" class="d-flex flex-wrap gap-2 align-items-center">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="approvals">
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
