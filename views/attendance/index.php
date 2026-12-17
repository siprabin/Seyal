<?php
$codes = attendance_codes();
$cellClass = [
    'P' => 'att-p', 'HD' => 'att-hd', 'A' => 'att-a', 'L' => 'att-l', 'LOP' => 'att-lop', 'H' => 'att-off', 'WO' => 'att-off',
];
$prev = date('Y-m', strtotime($month . '-01 -1 month'));
$next = date('Y-m', strtotime($month . '-01 +1 month'));
$canManage = attendance_can_manage();
$monthName = t(date('F', strtotime($month . '-01'))) . ' ' . substr($month, 0, 4);
$qs = array_filter(['department' => $deptId, 'q' => $q]);
?>
<div class="page-head">
  <h1><?= e(t('Attendance')) ?></h1>
  <div class="actions">
    <a href="<?= e(url('attendance', ['a' => 'corrections'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-wrench-adjustable"></i> <?= e(t('Day corrections')) ?><?php if ($waiting): ?> <span class="badge rounded-pill bg-danger"><?= (int)$waiting ?></span><?php endif; ?></a>
    <a href="<?= e(url('leave', ['a' => 'requests'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-airplane"></i> <?= e(t('Leave requests')) ?></a>
    <?php if ($canManage): ?>
      <a href="<?= e(url('attendance', ['a' => 'holidays'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-calendar-heart"></i> <?= e(t('Holidays')) ?></a>
      <a href="<?= e(url('attendance', ['a' => 'settings'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-sliders"></i> <?= e(t('Settings')) ?></a>
    <?php endif; ?>
  </div>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
  <div class="btn-group" role="group" aria-label="<?= e(t('Month')) ?>">
    <a class="btn btn-outline-secondary" href="<?= e(url('attendance', ['month' => $prev] + $qs)) ?>" title="<?= e(t('Previous month')) ?>"><i class="bi bi-chevron-left flip-rtl"></i></a>
    <span class="btn btn-outline-secondary disabled fw-semibold text-body" style="min-width:10rem"><?= e($monthName) ?></span>
    <a class="btn btn-outline-secondary<?= $month >= date('Y-m') ? ' disabled' : '' ?>" href="<?= e(url('attendance', ['month' => $next] + $qs)) ?>" title="<?= e(t('Next month')) ?>"><i class="bi bi-chevron-right flip-rtl"></i></a>
  </div>
  <form class="d-flex flex-wrap gap-2 js-autosubmit" method="get">
    <input type="hidden" name="p" value="attendance"><input type="hidden" name="month" value="<?= e($month) ?>">
    <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Search name or employee ID')) ?>" style="max-width:16rem">
    <?php if (count($departments) > 1): ?>
      <select name="department" class="form-select" style="max-width:14rem">
        <option value=""><?= e(t('All departments')) ?></option>
        <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"<?= selected($deptId, $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
      </select>
    <?php endif; ?>
  </form>
  <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
    <?php if ($locked): ?>
      <span class="badge bg-secondary fs-6 fw-normal" title="<?= e($lock ? t('Locked by :name on :date', ['name' => $lock['name'] ?? '—', 'date' => fmt_datetime($lock['locked_at'])]) : '') ?>"><i class="bi bi-lock-fill"></i> <?= e(t('Locked for payroll')) ?></span>
      <?php if ($canManage): ?>
        <form method="post" action="<?= e(url('attendance', ['a' => 'unlock', 'month' => $month])) ?>" data-confirm="<?= e(t('Unlock :month? Days, leave and corrections in it can be changed again until you lock it.', ['month' => $monthName])) ?>">
          <?= csrf_field() ?><button class="btn btn-outline-secondary btn-sm"><i class="bi bi-unlock"></i> <?= e(t('Unlock')) ?></button>
        </form>
      <?php endif; ?>
    <?php elseif ($canManage && $month < date('Y-m')): ?>
      <form method="post" action="<?= e(url('attendance', ['a' => 'lock', 'month' => $month])) ?>" class="d-flex align-items-center gap-2" data-confirm="<?= e(t('Lock :month for payroll? After this, nobody can change its days, leave or corrections.', ['month' => $monthName])) ?>">
        <?= csrf_field() ?>
        <div class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="confirm_pending" value="1" id="confirm_pending"><label class="form-check-label" for="confirm_pending"><?= e(t('Lock anyway')) ?></label></div>
        <button class="btn btn-warning btn-sm"><i class="bi bi-lock"></i> <?= e(t('Lock month')) ?></button>
      </form>
    <?php endif; ?>
    <a class="btn btn-outline-success btn-sm" href="<?= e(url('attendance', ['a' => 'export', 'month' => $month] + $qs)) ?>"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Excel')) ?></a>
  </div>
</div>

<div class="d-flex flex-wrap gap-2 small mb-2 att-legend">
  <?php foreach ($codes as $k => [$label]): if ($k === 'WO') continue; ?>
    <span><span class="att-key <?= $cellClass[$k] ?>"><?= e($k === 'L' ? 'CL' : ($k === 'H' ? 'H/WO' : $k)) ?></span> <?= e($k === 'H' ? t('Holiday or weekly off') : ($k === 'L' ? t('Paid leave (by type)') : $label)) ?></span>
  <?php endforeach; ?>
  <span><span class="att-key">½CL</span> <?= e(t('Half-day leave')) ?></span>
  <span><span class="att-dot"></span> <?= e(t('Late start')) ?></span>
  <span><span class="att-wdot"></span> <?= e(t('Working day away (e.g. work from home)')) ?></span>
  <span><span class="att-key att-ov">P</span> <?= e(t('Changed by HR')) ?></span>
</div>

<div class="card table-card att-sheet-wrap">
  <div class="table-responsive">
    <table class="table table-sm table-bordered align-middle mb-0 att-sheet">
      <thead class="table-light">
        <tr>
          <th class="att-name"><?= e(t('Name')) ?></th>
          <th class="text-end att-tot" title="<?= e(t('Payable days')) ?>"><?= e(t('Payable')) ?></th>
          <th class="text-end att-tot" title="<?= e(t('Unpaid (LOP)')) ?>"><?= e(t('LOP')) ?></th>
          <th class="text-end att-tot" title="<?= e(t('Present')) ?>"><?= e(t('Present')) ?></th>
          <th class="text-end att-tot" title="<?= e(t('Paid leave')) ?>"><?= e(t('Leave')) ?></th>
          <th class="text-end att-tot att-tot-last" title="<?= e(t('Late starts')) ?>"><i class="bi bi-alarm"></i></th>
          <?php foreach ($dates as $d): $off = !is_working_day($d); ?>
            <th class="text-center att-day<?= $off ? ' att-head-off' : '' ?><?= $d === today() ? ' att-today' : '' ?>" title="<?= e(fmt_date($d) . (isset(holidays()[$d]) ? ' · ' . holidays()[$d] : '')) ?>">
              <div class="small text-muted fw-normal"><?= e(mb_substr(t(date('D', strtotime($d))), 0, 2)) ?></div><?= (int)substr($d, 8, 2) ?>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($people as $p): $s = $sheet[(int)$p['id']]; $tot = $s['totals']; ?>
        <tr>
          <td class="att-name">
            <a class="fw-semibold text-decoration-none" href="<?= e(url('leave', ['a' => 'person', 'id' => $p['id']])) ?>"><?= e($p['name']) ?></a>
            <div class="small text-muted text-truncate"><?= e($p['employee_code'] ?: ($p['department_name'] ?: '')) ?></div>
          </td>
          <td class="text-end fw-semibold att-tot"><?= e(fmt_days($tot['pay'])) ?><span class="text-muted fw-normal small">/<?= (int)$tot['days'] ?></span></td>
          <td class="text-end att-tot<?= $tot['lop'] ? ' text-danger fw-semibold' : '' ?>"><?= e(fmt_days($tot['lop'])) ?></td>
          <td class="text-end att-tot"><?= e(fmt_days($tot['present'])) ?></td>
          <td class="text-end att-tot"><?= e(fmt_days($tot['leave'])) ?></td>
          <td class="text-end att-tot att-tot-last"><?= (int)$tot['late'] ?: '' ?></td>
          <?php foreach ($dates as $d): $c = $s['days'][$d]; ?>
            <td class="text-center att-cell <?= $cellClass[$c['kind']] ?? ($c['code'] !== '' ? ($c['away'] && $c['code'] === $c['away'] ? 'att-p att-future' : 'att-l att-future') : '') ?><?= $c['override'] ? ' att-ov' : '' ?>" title="<?= e(fmt_date($d) . ($c['note'] !== '' ? ' · ' . $c['note'] : '')) ?>">
              <?php if ($c['kind'] !== '' && $c['kind'] !== '-'): ?>
                <a href="<?= e(url('attendance', ['a' => 'cell', 'user' => $p['id'], 'date' => $d])) ?>"><?= e($c['code']) ?></a><?php if ($c['late']): ?><span class="att-dot"></span><?php endif; ?><?php if ($c['away']): ?><span class="att-wdot"></span><?php endif; ?>
              <?php elseif ($c['kind'] === '-'): ?><span class="text-muted">·</span>
              <?php elseif ($c['code'] !== ''): ?><?= e($c['code']) ?><?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$people): ?><tr><td colspan="<?= count($dates) + 6 ?>" class="text-center text-muted py-4"><?= e(t('Nobody to show.')) ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="small text-muted mt-2">
  <?= e(t('Payable days = present + paid leave + holidays and weekly offs. A day counts as present after :full between Start and Close, and as a half day after :half.', [
      'full' => fmt_minutes(attendance_minutes('full_day_hours')), 'half' => fmt_minutes(attendance_minutes('half_day_hours'))])) ?>
  <?= e(t('Late start = started after :time.', ['time' => date('h:i A', strtotime(late_after_time()))])) ?>
</p>
