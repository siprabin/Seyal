<?php $statuses = letter_statuses(); ?>
<div class="page-head">
  <h1><?= e(t('Letters')) ?></h1>
  <div class="actions">
    <a href="<?= e(url('letters', ['a' => 'mine'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-person"></i> <?= e(t('My letters')) ?></a>
    <a href="<?= e(current_url_with(['export' => 1])) ?>" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Excel')) ?></a>
    <?php if (letter_can_manage()): ?>
      <a href="<?= e(url('letters', ['a' => 'templates'])) ?>" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-text"></i> <?= e(t('Templates')) ?></a>
      <a href="<?= e(url('letters', ['a' => 'new'])) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> <?= e(t('Issue a letter')) ?></a>
    <?php endif; ?>
  </div>
</div>
<form class="row g-2 mb-3 filters js-autosubmit" method="get">
  <input type="hidden" name="p" value="letters">
  <div class="col-12 col-md-3"><input type="search" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('Search name, employee ID or reference')) ?>"></div>
  <div class="col-6 col-md-auto">
    <select name="type" class="form-select" aria-label="<?= e(t('Letter')) ?>">
      <option value=""><?= e(t('All letters')) ?></option>
      <?php if (salary_can_view()): ?><option value="offer"<?= selected($f['type'], 'offer') ?>><?= e(t('Offer letter')) ?></option><?php endif; ?>
      <?php foreach ($types as $code => $tp): ?><option value="<?= e($code) ?>"<?= selected($f['type'], $code) ?>><?= e($tp['name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="status" class="form-select" aria-label="<?= e(t('Status')) ?>">
      <?php foreach ($statuses as $k => $s): ?><option value="<?= e($k) ?>"<?= selected($f['status'], $k) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
      <option value="all"<?= selected($f['status'], 'all') ?>><?= e(t('All statuses')) ?></option>
    </select>
  </div>
  <div class="col-6 col-md-auto">
    <select name="year" class="form-select" aria-label="<?= e(t('Year')) ?>">
      <option value=""><?= e(t('All years')) ?></option>
      <?php for ($y = (int)date('Y'); $y >= (int)date('Y') - 6; $y--): ?><option value="<?= $y ?>"<?= selected($f['year'], (string)$y) ?>><?= $y ?></option><?php endfor; ?>
    </select>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr><th class="ps-3"><?= e(t('Name')) ?></th><th><?= e(t('Letter')) ?></th><th><?= e(t('Reference')) ?></th><th><?= e(t('Issued on')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($list as $l): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('hr', ['a' => 'view', 'id' => $l['user_id']])) ?>#letters"><?= e($l['name']) ?></a><?php if ($l['employee_code']): ?><div class="small text-muted"><?= e($l['employee_code']) ?></div><?php endif; ?></td>
        <td><a href="<?= e(url('letters', ['a' => 'view', 'id' => $l['id']])) ?>" class="text-decoration-none" target="_blank" rel="noopener"><?= e($l['title']) ?></a>
          <?php if (!$l['shared']): ?><div class="small text-muted"><i class="bi bi-eye-slash"></i> <?= e(t('Kept internal')) ?></div><?php endif; ?></td>
        <td class="small text-nowrap"><?= e($l['ref_no']) ?></td>
        <td class="text-nowrap"><?= e(fmt_date($l['issued_on'])) ?><?php if ($l['effective_date']): ?><div class="small text-muted"><?= e(t('Effective :date', ['date' => fmt_date($l['effective_date'])])) ?></div><?php endif; ?></td>
        <td><?= badge($statuses, $l['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php foreach ($offers as $o): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('hr', ['a' => 'view', 'id' => $o['user_id']])) ?>#letters"><?= e($o['name']) ?></a><?php if ($o['employee_code']): ?><div class="small text-muted"><?= e($o['employee_code']) ?></div><?php endif; ?></td>
        <td><a href="<?= e(url('salary', ['a' => 'offer', 'id' => $o['id']])) ?>" class="text-decoration-none" target="_blank" rel="noopener"><?= e(t('Offer letter')) ?></a></td>
        <td class="small text-muted">—</td>
        <td class="text-nowrap"><?= e(fmt_date(substr($o['created_at'], 0, 10))) ?></td>
        <td><?= offer_badge($o) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list && !$offers): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(t('No letters yet.')) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
