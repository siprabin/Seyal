<?php $statuses = leave_statuses(); ?>
<div class="page-head">
  <h1><?= e(t('My leave')) ?> <span class="text-muted fs-6 fw-normal"><?= e(t('Leave year :year', ['year' => leave_year_label($year)])) ?></span></h1>
  <div class="actions">
    <?php if ($waiting): ?><a href="<?= e(url('leave', ['a' => 'approvals'])) ?>" class="btn btn-outline-warning"><i class="bi bi-inbox"></i> <?= e(t('To approve')) ?> <span class="badge rounded-pill bg-danger"><?= (int)$waiting ?></span></a><?php endif; ?>
    <?php if (team_member_ids() || hr_can_view()): ?><a href="<?= e(url('leave', ['a' => 'requests'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> <?= e(hr_can_view() ? t('All requests') : t('Team requests')) ?></a><?php endif; ?>
    <?php if (hr_can_view()): ?><a href="<?= e(url('leave', ['a' => 'balances'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-table"></i> <?= e(t('Balances')) ?></a><?php endif; ?>
    <?php if (hr_can_manage()): ?><a href="<?= e(url('leave', ['a' => 'types'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> <?= e(t('Leave types')) ?></a><?php endif; ?>
    <a href="<?= e(url('leave', ['a' => 'apply'])) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> <?= e(t('Apply for leave')) ?></a>
  </div>
</div>

<div class="d-flex flex-wrap gap-3 mb-4">
  <?php foreach ($balances as $b):
    $limit = (float)$b['type']['monthly_limit'];
    if (!$b['has_balance'] && !$b['taken'] && !($limit > 0 && $b['type']['is_active'])) continue; ?>
    <div class="card leave-bal">
      <div class="card-body py-3">
        <div class="small text-muted"><span class="badge bg-light text-dark border me-1"><?= e($b['type']['code']) ?></span><?= e($b['type']['name']) ?></div>
        <?php if ($b['has_balance']): ?>
          <div class="num mt-1"><?= e(fmt_days($b['available'])) ?></div>
          <div class="small text-muted"><?= e(t('available')) ?> · <?= e(t(':n taken', ['n' => fmt_days($b['taken'])])) ?><?= $b['pending'] ? ' · ' . e(t(':n waiting', ['n' => fmt_days($b['pending'])])) : '' ?></div>
        <?php elseif ($limit > 0): ?>
          <div class="num mt-1"><?= e(fmt_days(max(0, $limit - $b['month_used']))) ?></div>
          <div class="small text-muted"><?= e(t('left this month')) ?> · <?= e(t(':n taken', ['n' => fmt_days($b['taken'])])) ?></div>
        <?php else: ?>
          <div class="num mt-1"><?= e(fmt_days($b['taken'])) ?></div>
          <div class="small text-muted"><?= e(t('taken')) ?></div>
        <?php endif; ?>
        <?php if ($limit > 0): ?><div class="small text-muted"><?= e(t('Up to :n a month · :used used in :month', ['n' => fmt_days($limit), 'used' => fmt_days($b['month_used']), 'month' => leave_month_label(substr(today(), 0, 7))])) ?></div><?php endif; ?>
        <?php if ($b['type']['is_work']): ?><div class="small text-success"><i class="bi bi-house"></i> <?= e(t('Counts as a working day')) ?></div><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="d-flex align-items-center mb-2">
      <h2 class="h6 mb-0"><?= e(t('My requests')) ?></h2>
      <div class="btn-group btn-group-sm ms-auto">
        <a class="btn btn-outline-secondary" href="<?= e(url('leave', ['year' => $year - 1])) ?>"><i class="bi bi-chevron-left flip-rtl"></i></a>
        <span class="btn btn-outline-secondary disabled text-body"><?= e(leave_year_label($year)) ?></span>
        <a class="btn btn-outline-secondary<?= $year >= leave_year(today()) + 1 ? ' disabled' : '' ?>" href="<?= e(url('leave', ['year' => $year + 1])) ?>"><i class="bi bi-chevron-right flip-rtl"></i></a>
      </div>
    </div>
    <div class="card table-card">
      <table class="table table-hover align-middle">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Dates')) ?></th><th><?= e(t('Type')) ?></th><th class="text-end"><?= e(t('Days')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($requests as $r): ?>
          <tr>
            <td class="ps-3"><a class="text-decoration-none" href="<?= e(url('leave', ['a' => 'view', 'id' => $r['id']])) ?>"><?= e(leave_dates_label($r)) ?></a></td>
            <td><span class="badge bg-light text-dark border"><?= e($r['type_code']) ?></span> <span class="d-none d-md-inline small"><?= e($r['type_name']) ?></span></td>
            <td class="text-end"><?= e(fmt_days((float)$r['days'])) ?></td>
            <td><?= badge($statuses, $r['status']) ?><?php if ($r['decision_note']): ?> <i class="bi bi-chat-left-text text-muted" title="<?= e($r['decision_note']) ?>"></i><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$requests): ?><tr><td colspan="4" class="text-center text-muted py-4"><?= e(t('No leave requests in this leave year.')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-body small">
        <div class="text-muted mb-1"><?= e(t('Your requests go to')) ?></div>
        <div class="fw-semibold"><?= e($approver['name'] ?? t('HR')) ?></div>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><?= e(t('Coming holidays')) ?></div>
      <ul class="list-group list-group-flush small">
        <?php foreach ($upcomingHolidays as $d => $name): ?>
          <li class="list-group-item d-flex justify-content-between gap-2"><span><?= e($name) ?></span><span class="text-muted text-nowrap"><?= e(fmt_date($d)) ?> · <?= e(t(date('D', strtotime($d)))) ?></span></li>
        <?php endforeach; ?>
        <?php if (!$upcomingHolidays): ?><li class="list-group-item text-muted"><?= e(t('No holidays added yet.')) ?></li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
