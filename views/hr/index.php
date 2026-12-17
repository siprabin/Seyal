<div class="page-head">
  <h1><?= e(t('Employee records')) ?></h1>
  <div class="actions">
    <?php if (payroll_can_manage()): ?>
      <a href="<?= e(url('settings', ['tab' => 'payroll'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-cash-coin"></i> <?= e(t('HR & Payroll settings')) ?></a>
    <?php endif; ?>
    <?php if (hr_can_manage()): ?>
      <a href="<?= e(url('onboarding', ['a' => 'new'])) ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> <?= e(t('New joiner')) ?></a>
      <a href="<?= e(url('hr', ['a' => 'export', 'show' => $f['show'] === 'all' ? 'all' : null])) ?>" class="btn btn-outline-secondary"
         data-confirm="<?= e(t('This file contains Aadhaar, PAN and bank details. Keep it safe and delete it when you are done.')) ?>"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Export to Excel')) ?></a>
    <?php endif; ?>
  </div>
</div>
<form class="row g-2 mb-3 filters js-autosubmit" method="get">
  <input type="hidden" name="p" value="hr">
  <div class="col-12 col-md-4 col-lg-3"><input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('Search name, email, designation')) ?>"></div>
  <div class="col-6 col-md-auto">
    <select name="status" class="form-select">
      <option value=""><?= e(t('All statuses')) ?></option>
      <?php foreach (hr_statuses() as $k => [$label]): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="department" class="form-select">
      <option value=""><?= e(t('All departments')) ?></option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"<?= selected($f['department'], $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="show" class="form-select">
      <option value="active"<?= selected($f['show'], 'active') ?>><?= e(t('Active')) ?></option>
      <option value="inactive"<?= selected($f['show'], 'inactive') ?>><?= e(t('Inactive')) ?></option>
      <option value="all"<?= selected($f['show'], 'all') ?>><?= e(t('All')) ?></option>
    </select>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr>
      <th><?= e(t('Name')) ?></th>
      <th class="d-none d-md-table-cell"><?= e(t('Department')) ?></th>
      <th><?= e(t('Status')) ?></th>
      <th class="d-none d-md-table-cell" style="min-width:9rem"><?= e(t('Required details')) ?></th>
      <th class="d-none d-lg-table-cell text-center"><?= e(t('Documents')) ?></th>
      <th class="d-none d-lg-table-cell"><?= e(t('Last updated')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($people as $p): $pct = $requiredCount ? (int)round($p['filled'] * 100 / $requiredCount) : 100; ?>
      <tr>
        <td>
          <div class="d-flex align-items-center gap-2">
            <?= avatar($p['name']) ?>
            <div class="min-w-0">
              <a href="<?= e(url('hr', ['a' => 'view', 'id' => $p['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($p['name']) ?></a>
              <?php if (!$p['is_active']): ?><span class="badge bg-secondary ms-1"><?= e(t('Inactive')) ?></span><?php endif; ?>
              <div class="small text-muted text-truncate"><?= e($p['designation'] ?: $p['email']) ?></div>
            </div>
          </div>
        </td>
        <td class="d-none d-md-table-cell small"><?= e($p['department_name']) ?></td>
        <td><?= hr_status_badge($p['hr_status']) ?><?php if ($p['locked']): ?> <i class="bi bi-lock-fill text-muted" title="<?= e(t('Locked')) ?>"></i><?php endif; ?></td>
        <td class="d-none d-md-table-cell"><?= progress_bar($pct) ?></td>
        <td class="d-none d-lg-table-cell text-center small"><?= (int)$p['docs'] ?: '—' ?></td>
        <td class="d-none d-lg-table-cell small text-muted"><?= e($p['hr_updated'] ? time_ago($p['hr_updated']) : '—') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$people): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('No users found.')) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
