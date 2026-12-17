<?php $kinds = onboarding_kinds(); ?>
<div class="page-head">
  <h1><?= e(t('Onboarding')) ?></h1>
  <?php if (hr_can_manage()): ?>
    <div class="actions">
      <a href="<?= e(url('onboarding', ['a' => 'templates'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-check"></i> <?= e(t('Checklist templates')) ?></a>
      <a href="<?= e(url('onboarding', ['a' => 'new'])) ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> <?= e(t('New joiner')) ?></a>
    </div>
  <?php endif; ?>
</div>
<form class="row g-2 mb-3 filters js-autosubmit" method="get">
  <input type="hidden" name="p" value="onboarding">
  <div class="col-12 col-md-4 col-lg-3"><input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('Search name or email')) ?>"></div>
  <div class="col-6 col-md-auto">
    <select name="kind" class="form-select">
      <option value=""><?= e(t('Joiners and leavers')) ?></option>
      <?php foreach ($kinds as $k => $label): ?><option value="<?= e($k) ?>"<?= selected($f['kind'], $k) ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="status" class="form-select">
      <option value="open"<?= selected($f['status'], 'open') ?>><?= e(t('In progress')) ?></option>
      <option value="done"<?= selected($f['status'], 'done') ?>><?= e(t('Complete')) ?></option>
      <option value="cancelled"<?= selected($f['status'], 'cancelled') ?>><?= e(t('Cancelled')) ?></option>
      <option value="all"<?= selected($f['status'], 'all') ?>><?= e(t('All')) ?></option>
    </select>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr>
      <th><?= e(t('Name')) ?></th>
      <th><?= e(t('Checklist')) ?></th>
      <th class="d-none d-md-table-cell"><?= e(t('Date')) ?></th>
      <th style="min-width:9rem"><?= e(t('Progress')) ?></th>
      <th class="d-none d-lg-table-cell"><?= e(t('Manager')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($cases as $c): $pct = $c['total'] ? (int)floor($c['done'] * 100 / $c['total']) : 100; ?>
      <tr>
        <td>
          <div class="d-flex align-items-center gap-2">
            <?= avatar($c['name']) ?>
            <div class="min-w-0">
              <a href="<?= e(url('onboarding', ['a' => 'view', 'id' => $c['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($c['name']) ?></a>
              <div class="small text-muted text-truncate"><?= e($c['designation'] ?: $c['email']) ?><?= $c['department_name'] ? ' · ' . e($c['department_name']) : '' ?></div>
            </div>
          </div>
        </td>
        <td>
          <span class="badge <?= $c['kind'] === 'offboarding' ? 'bg-warning text-dark' : 'bg-info text-dark' ?>"><?= e($kinds[$c['kind']]) ?></span>
          <?php if ($c['status'] !== 'open'): ?><?= onboarding_status_badge($c['status']) ?><?php endif; ?>
        </td>
        <td class="d-none d-md-table-cell small">
          <?= e(fmt_date($c['start_date'])) ?>
          <div class="text-muted"><?= e($c['kind'] === 'offboarding' ? t('Last working day') : t('Joining date')) ?></div>
        </td>
        <td>
          <div class="d-flex justify-content-between small mb-1"><span><?= (int)$c['done'] ?>/<?= (int)$c['total'] ?></span>
            <?php if ($c['status'] === 'open' && $c['overdue']): ?><span class="text-danger"><?= e(t(':n overdue', ['n' => (int)$c['overdue']])) ?></span><?php endif; ?></div>
          <?= progress_bar($pct) ?>
        </td>
        <td class="d-none d-lg-table-cell small"><?= e($c['manager_name'] ?: '—') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$cases): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(t('No checklists here.')) ?><?php if (hr_can_manage()): ?> <a href="<?= e(url('onboarding', ['a' => 'new'])) ?>"><?= e(t('Add a new joiner')) ?></a><?php endif; ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
