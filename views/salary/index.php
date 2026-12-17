<?php $qs = array_filter(['q' => $q, 'department' => $deptId, 'missing' => $missing ? 1 : null]); ?>
<div class="page-head">
  <h1><?= e(t('Salaries')) ?></h1>
  <div class="actions">
    <a class="btn btn-outline-secondary" href="<?= e(url('salary', ['a' => 'components'])) ?>"><i class="bi bi-sliders"></i> <?= e(t('Salary components')) ?></a>
    <a class="btn btn-outline-success" href="<?= e(url('salary', ['a' => 'export'] + $qs)) ?>"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Excel')) ?></a>
  </div>
</div>
<form class="d-flex flex-wrap gap-2 mb-3 js-autosubmit" method="get">
  <input type="hidden" name="p" value="salary">
  <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Search name or employee ID')) ?>" style="max-width:18rem">
  <?php if (count($departments) > 1): ?>
    <select name="department" class="form-select" style="max-width:14rem">
      <option value=""><?= e(t('All departments')) ?></option>
      <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"<?= selected($deptId, $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
    </select>
  <?php endif; ?>
  <div class="form-check align-self-center ms-1">
    <input class="form-check-input" type="checkbox" name="missing" value="1" id="missing"<?= checked($missing) ?>>
    <label class="form-check-label" for="missing"><?= e(t('Only people without a salary')) ?></label>
  </div>
</form>
<?php $tot = ['ctc' => 0.0, 'gross' => 0.0, 'net' => 0.0, 'cost' => 0.0]; ?>
<div class="card table-card">
  <div class="table-responsive">
  <table class="table table-hover table-sm align-middle mb-0">
    <thead class="table-light"><tr>
      <th class="ps-3"><?= e(t('Name')) ?></th>
      <th class="d-none d-md-table-cell"><?= e(t('Department')) ?></th>
      <th class="text-end"><?= e(t('Annual CTC')) ?></th>
      <th class="text-end"><?= e(t('Monthly gross')) ?></th>
      <th class="text-end d-none d-lg-table-cell"><?= e(t('Take-home (estimate)')) ?></th>
      <th class="text-end d-none d-lg-table-cell"><?= e(t('Monthly cost to company')) ?></th>
      <th class="pe-3"><?= e(t('Since')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($list as $r): $p = $r['person']; $c = $r['calc'];
      if ($c && !$r['upcoming']) { $tot['ctc'] += $r['rev']['ctc_annual']; $tot['gross'] += $c['gross']; $tot['net'] += $c['net']; $tot['cost'] += $c['employer_cost']; } ?>
      <tr>
        <td class="ps-3"><div class="d-flex align-items-center gap-2"><?= avatar($p['name'], 'avatar-sm') ?>
          <div class="min-w-0"><a class="fw-semibold text-decoration-none" href="<?= e(url('salary', ['a' => 'person', 'id' => $p['id']])) ?>"><?= e($p['name']) ?></a>
          <div class="small text-muted"><?= e($p['employee_code'] ?: $p['designation']) ?></div></div></div></td>
        <td class="d-none d-md-table-cell small"><?= e($p['department']) ?></td>
        <?php if ($c): ?>
          <td class="text-end"><?= e(fmt_money($r['rev']['ctc_annual'])) ?></td>
          <td class="text-end"><?= e(fmt_money($c['gross'])) ?></td>
          <td class="text-end d-none d-lg-table-cell"><?= e(fmt_money($c['net'])) ?></td>
          <td class="text-end d-none d-lg-table-cell"><?= e(fmt_money($c['employer_cost'])) ?></td>
          <td class="pe-3 small text-nowrap"><?= e(fmt_date($r['rev']['effective_from'])) ?><?php if ($r['upcoming']): ?> <span class="badge bg-info-subtle text-info-emphasis"><?= e(t('Upcoming')) ?></span><?php endif; ?></td>
        <?php else: ?>
          <td colspan="4" class="text-end"><span class="badge bg-warning-subtle text-warning-emphasis"><?= e(t('No salary yet')) ?></span></td>
          <td class="pe-3"><?php if (salary_can_manage()): ?><a class="btn btn-sm btn-outline-primary py-0" href="<?= e(url('salary', ['a' => 'edit', 'id' => $p['id']])) ?>"><?= e(t('Add salary')) ?></a><?php endif; ?></td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= e(t('No one to show.')) ?></td></tr><?php endif; ?>
    </tbody>
    <?php if ($list): ?>
    <tfoot class="table-light fw-semibold"><tr>
      <td class="ps-3"><?= e(t('Total')) ?></td><td class="d-none d-md-table-cell"></td>
      <td class="text-end"><?= e(fmt_money($tot['ctc'])) ?></td><td class="text-end"><?= e(fmt_money($tot['gross'])) ?></td>
      <td class="text-end d-none d-lg-table-cell"><?= e(fmt_money($tot['net'])) ?></td><td class="text-end d-none d-lg-table-cell"><?= e(fmt_money($tot['cost'])) ?></td><td></td>
    </tr></tfoot>
    <?php endif; ?>
  </table>
  </div>
</div>
<p class="small text-muted mt-2"><?= e(t('Totals count salaries in force today. Opening a salary is recorded in the audit log.')) ?></p>
