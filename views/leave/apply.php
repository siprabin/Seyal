<div class="mb-2 small"><a href="<?= e(url('leave')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My leave')) ?></a></div>
<div class="page-head"><h1><?= e(t('Apply for leave')) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('leave', ['a' => 'apply'])) ?>" class="card">
      <div class="card-body">
        <?= csrf_field() ?>
        <?php require APP_ROOT . '/views/leave/_fields.php'; ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <button class="btn btn-primary"><?= e(t('Send request')) ?></button>
          <span class="small text-muted"><?= e(t('Goes to :name for approval.', ['name' => $approver['name'] ?? t('HR')])) ?></span>
        </div>
      </div>
    </form>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><?= e(t('Your balance this leave year')) ?></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($balances as $b): if (!$b['type']['is_active']) continue; ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><span class="badge bg-light text-dark border me-1"><?= e($b['type']['code']) ?></span><?= e($b['type']['name']) ?></span>
            <span class="fw-semibold text-end"><?php if ($b['has_balance']): ?><?= e(fmt_days($b['available'])) ?><?php elseif ($b['type']['is_work']): ?><span class="text-muted fw-normal"><?= e(t('working day')) ?></span><?php else: ?><span class="text-muted fw-normal"><?= e(t('unpaid')) ?></span><?php endif; ?>
              <?php if ((float)$b['type']['monthly_limit'] > 0): ?><span class="d-block small text-muted fw-normal"><?= e(t(':used of :n this month', ['used' => fmt_days($b['month_used']), 'n' => fmt_days((float)$b['type']['monthly_limit'])])) ?></span><?php endif; ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
