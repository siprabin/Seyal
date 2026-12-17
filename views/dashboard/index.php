<?php
$u = user();
$hour = (int)date('G');
$first = explode(' ', trim($u['name']))[0];
$greet = $hour < 12 ? t('Good morning, :name', ['name' => $first]) : ($hour < 17 ? t('Good afternoon, :name', ['name' => $first]) : t('Good evening, :name', ['name' => $first]));
?>
<div class="page-head greeting">
  <div>
    <h1><?= e($greet) ?></h1>
    <div class="date small mt-1"><i class="bi bi-calendar3 me-1"></i><?= e(fmt_date(today())) ?></div>
  </div>
</div>
<?php $hrMine = hr_ready() && !$myOnboarding ? hr_profile((int)$u['id']) : null; ?>
<?php if ($myOnboarding): $ob = $myOnboarding; ?>
  <div class="card mb-3 border-primary">
    <div class="card-body">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <i class="bi bi-emoji-smile fs-4 text-primary"></i>
        <div class="flex-grow-1">
          <div class="fw-semibold"><?= e(t('Welcome aboard! Here is what to do in your first days.')) ?></div>
          <div class="small text-muted"><?= e(t('Joining date')) ?>: <?= e(fmt_date($ob['case']['start_date'])) ?></div>
        </div>
        <a href="<?= e(url('onboarding', ['a' => 'view', 'id' => $ob['case']['id']])) ?>" class="btn btn-sm btn-primary"><?= e(t('Open my onboarding')) ?></a>
      </div>
      <div class="d-flex justify-content-between small mb-1"><span><?= e(t('Onboarding')) ?></span><strong><?= (int)$ob['pct'] ?>%</strong></div>
      <?= progress_bar((int)$ob['pct']) ?>
      <?php if ($ob['todo']): ?>
        <ul class="list-unstyled small mt-3 mb-0 d-grid gap-1">
          <?php foreach (array_slice($ob['todo'], 0, 5) as $tk): $late = $tk['due_date'] && $tk['due_date'] < today(); ?>
            <li><i class="bi bi-circle me-1 text-muted"></i><?= e($tk['title']) ?>
              <?php if ($tk['due_date']): ?><span class="<?= $late ? 'text-danger' : 'text-muted' ?>"> · <?= e(t('by :date', ['date' => fmt_date($tk['due_date'])])) ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="small text-success mt-3 mb-0"><i class="bi bi-check2-circle"></i> <?= e(t('You have done all your steps. The rest are for your manager, HR and IT.')) ?></p>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php if ($hrMine && !$hrMine['locked'] && in_array($hrMine['status'], ['none', 'draft', 'changes'], true)): ?>
  <div class="alert alert-<?= $hrMine['status'] === 'changes' ? 'warning' : 'info' ?> d-flex flex-wrap align-items-center gap-2">
    <i class="bi bi-person-vcard fs-5"></i>
    <span class="flex-grow-1"><?= e($hrMine['status'] === 'changes' ? t('HR asked you to update your employee details.') : t('Please complete your employee details for HR.')) ?></span>
    <a href="<?= e(url('hr', ['a' => 'edit', 'id' => $u['id']])) ?>" class="btn btn-sm btn-primary"><?= e(t('Fill in now')) ?></a>
  </div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-lg-<?= $teamToday ? '7' : '12' ?>">
    <div class="card day-card h-100">
      <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <span class="day-icon"><i class="bi bi-sunrise"></i></span>
        <div class="flex-grow-1">
          <div class="day-title"><?= e(t('My Day')) ?></div>
          <div class="day-sub">
            <?php if (!$myDay || $myDay['status'] === 'missed'): ?><?= e(t('You have not started your day yet.')) ?>
            <?php elseif ($myDay['status'] === 'open'): ?><?= e(t('Working since :time', ['time' => fmt_time($myDay['started_at'])])) ?> · <?= e(t(':t logged', ['t' => fmt_hours($myDayTotals['hours'])])) ?>
            <?php elseif ($myDay['status'] === 'leave'): ?><?= e(t('On leave')) ?>
            <?php else: ?><?= e(t('Day closed')) ?> · <?= e(t(':t logged', ['t' => fmt_hours($myDayTotals['hours'])])) ?><?php endif; ?>
          </div>
        </div>
        <?php if (!$myDay || $myDay['status'] === 'missed'): ?>
          <form method="post" action="<?= e(url('myday', ['a' => 'start'])) ?>"<?= location_form_attr() ?>><?= csrf_field() ?><button class="btn btn-light"><i class="bi bi-play-fill"></i> <?= e(t('Start Day')) ?></button></form>
        <?php elseif ($myDay['status'] === 'open'): ?>
          <a href="<?= e(url('myday')) ?>#entry-form" class="btn btn-light"><i class="bi bi-plus-lg"></i> <?= e(t('Log work')) ?></a>
          <a href="<?= e(url('myday', ['a' => 'close'])) ?>" class="btn btn-ghost"><i class="bi bi-stop-circle"></i> <?= e(t('Close Day')) ?></a>
        <?php else: ?>
          <a href="<?= e(url('myday')) ?>" class="btn btn-ghost"><?= e(t('View')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php if ($teamToday): ?>
  <div class="col-lg-5">
    <a href="<?= e(url('team')) ?>" class="card team-today h-100 text-decoration-none text-body">
      <div class="card-body">
        <div class="d-flex align-items-center mb-3"><span class="fw-semibold" style="color:var(--sy-text)"><?= e(t('My team today')) ?></span><i class="bi bi-arrow-right ms-auto text-muted"></i></div>
        <div class="d-flex">
          <div class="seg"><div class="num text-primary"><?= $teamToday['working'] ?></div><div class="lbl"><?= e(t('working')) ?></div></div>
          <div class="seg"><div class="num text-success"><?= $teamToday['closed'] ?></div><div class="lbl"><?= e(t('closed')) ?></div></div>
          <div class="seg"><div class="num text-danger"><?= $teamToday['none'] ?></div><div class="lbl"><?= e(t('not started')) ?></div></div>
          <?php if ($teamToday['leave']): ?><div class="seg"><div class="num text-muted"><?= $teamToday['leave'] ?></div><div class="lbl"><?= e(t('on leave')) ?></div></div><?php endif; ?>
        </div>
      </div>
    </a>
  </div>
  <?php endif; ?>
</div>

<?php if ($myPay): ?>
  <div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center gap-4 py-2">
      <?php if ($myPay['payday']): $days = (int)((strtotime($myPay['payday']) - strtotime(today())) / 86400); ?>
        <div><div class="small text-muted"><i class="bi bi-cash-coin"></i> <?= e(t('Next payday')) ?></div>
          <div class="fw-semibold"><?= e(fmt_date($myPay['payday'])) ?> <span class="small text-muted fw-normal"><?= e($days === 0 ? t('today') : t('in :n days', ['n' => $days])) ?></span></div></div>
      <?php endif; ?>
      <?php if ($myPay['latest']): ?>
        <div><div class="small text-muted"><i class="bi bi-file-earmark-text"></i> <?= e(t('Latest payslip')) ?></div>
          <a class="fw-semibold text-decoration-none" href="<?= e(url('salary', ['a' => 'payslip', 'id' => $myPay['latest']['id']])) ?>"><?= e(payroll_month_label($myPay['latest']['month'])) ?></a>
          · <a class="small text-decoration-none" href="<?= e(url('salary', ['a' => 'mine'])) ?>"><?= e(t('All payslips')) ?></a></div>
      <?php endif; ?>
      <?php if ($myPay['leave']): ?>
        <div><div class="small text-muted"><i class="bi bi-airplane"></i> <?= e(t('Leave balance')) ?></div>
          <a class="text-decoration-none text-body" href="<?= e(url('leave')) ?>">
            <?php foreach ($myPay['leave'] as $i => $b): ?><?= $i ? ' · ' : '' ?><span title="<?= e($b['type']['name']) ?>"><span class="text-muted"><?= e($b['type']['code']) ?></span> <span class="fw-semibold"><?= e(fmt_days($b['available'])) ?></span></span><?php endforeach; ?>
          </a></div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <?php foreach ([
      [t('My open tasks'), (int)$mine['open_n'], 'bi-list-check', url('mytasks'), '', ''],
      [t('My overdue tasks'), (int)$mine['overdue_n'], 'bi-exclamation-octagon', url('mytasks', ['tab' => 'overdue']), (int)$mine['overdue_n'] ? 'text-danger' : '', 'tone-danger'],
      [t('Due in 7 days'), (int)$mine['week_n'], 'bi-calendar-week', url('mytasks', ['tab' => 'week']), '', 'tone-warning'],
      [t('Active projects'), $activeCount, 'bi-kanban', url('projects'), '', 'tone-violet'],
  ] as [$label, $n, $icon, $link, $cls, $tone]): ?>
    <div class="col-6 col-lg-3">
      <a href="<?= e($link) ?>" class="card stat-card text-decoration-none text-body h-100">
        <div class="card-body d-flex align-items-center">
          <span class="stat-icon <?= $tone ?>"><i class="bi <?= $icon ?>"></i></span>
          <div class="min-w-0"><div class="stat-value <?= $cls ?>"><?= $n ?></div><div class="stat-label text-truncate"><?= e($label) ?></div></div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex"><?= e(t('My next tasks')) ?><a class="ms-auto small" href="<?= e(url('mytasks')) ?>"><?= e(t('View all')) ?></a></div>
      <?php if (!$myTasks): ?>
        <div class="card-body empty-state"><i class="bi bi-check2-circle"></i><?= e(t('You have no open tasks.')) ?></div>
      <?php else: ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($myTasks as $t): $over = $t['due_date'] && $t['due_date'] < today(); ?>
          <li class="list-group-item d-flex align-items-center gap-2">
            <div class="min-w-0 flex-grow-1">
              <a href="<?= e(url('tasks', ['a' => 'view', 'id' => $t['id']])) ?>" class="text-decoration-none d-block text-truncate"><?= e($t['title']) ?></a>
              <div class="small text-muted text-truncate"><?= e($t['project_name']) ?></div>
            </div>
            <?= badge(task_statuses(), $t['status']) ?>
            <span class="small text-nowrap<?= $over ? ' text-overdue' : ' text-muted' ?>"><?= e(fmt_date($t['due_date'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header d-flex"><?= e(t('Projects')) ?><a class="ms-auto small" href="<?= e(url('projects')) ?>"><?= e(t('View all')) ?></a></div>
      <?php if (!$projects): ?>
        <div class="card-body empty-state"><i class="bi bi-kanban"></i><?= e(t('No active projects.')) ?></div>
      <?php else: ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($projects as $p): $pr = $progress[(int)$p['id']]; $late = $p['target_date'] && $p['target_date'] < today(); ?>
          <li class="list-group-item">
            <div class="d-flex align-items-center gap-2 mb-1">
              <a href="<?= e(url('projects', ['a' => 'view', 'id' => $p['id']])) ?>" class="text-decoration-none fw-semibold text-truncate"><?= e($p['name']) ?></a>
              <?= badge(project_statuses(), $p['status']) ?>
              <span class="ms-auto small text-nowrap<?= $late ? ' text-overdue' : ' text-muted' ?>"><?= e(fmt_date($p['target_date'])) ?></span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <div class="flex-grow-1"><?= progress_bar($pr['pct']) ?></div>
              <span class="small text-muted" style="width:3rem;text-align:right"><?= $pr['pct'] ?>%</span>
            </div>
            <?php if ($pr['overdue']): ?><div class="small text-overdue"><?= e(t(':n overdue', ['n' => $pr['overdue']])) ?></div><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($teamOverdue): ?>
  <div class="col-12">
    <div class="card">
      <div class="card-header"><i class="bi bi-exclamation-triangle-fill me-1 text-danger"></i><?= e(t('Overdue tasks in projects you manage')) ?></div>
      <div class="table-card">
        <table class="table table-sm mb-0">
          <thead class="table-light"><tr><th class="ps-3"><?= e(t('Task')) ?></th><th><?= e(t('Project')) ?></th><th><?= e(t('Assignee')) ?></th><th><?= e(t('Due')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($teamOverdue as $t): ?>
            <tr>
              <td class="ps-3"><a href="<?= e(url('tasks', ['a' => 'view', 'id' => $t['id']])) ?>" class="text-decoration-none"><?= e($t['title']) ?></a></td>
              <td><?= e($t['project_name']) ?></td>
              <td><?= avatar($t['assignee_name'], 'avatar-sm') ?> <?= e($t['assignee_name'] ?? t('Unassigned')) ?></td>
              <td class="text-overdue text-nowrap"><?= e(fmt_date($t['due_date'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
