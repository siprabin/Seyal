<?php $pid = (int)$person['id']; $manage = salary_can_manage(); ?>
<div class="mb-2 small"><a href="<?= e(url('salary')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Salaries')) ?></a></div>
<div class="page-head">
  <h1 class="d-flex align-items-center gap-2 flex-wrap"><?= avatar($person['name']) ?> <?= e($person['name']) ?>
    <span class="text-muted fs-6 fw-normal"><?= e(trim(($person['employee_code'] ?? '') . ' · ' . ($person['designation'] ?? ''), ' ·')) ?></span></h1>
  <div class="actions d-flex flex-wrap gap-2">
    <?php if (hr_can_view()): ?><a class="btn btn-outline-secondary" href="<?= e(url('hr', ['a' => 'view', 'id' => $pid])) ?>"><i class="bi bi-person-vcard"></i> <?= e(t('Employee record')) ?></a><?php endif; ?>
    <?php if ($manage): ?><a class="btn btn-primary" href="<?= e(url('salary', ['a' => 'edit', 'id' => $pid])) ?>"><i class="bi bi-plus-lg"></i> <?= e($revs ? t('Revise salary') : t('Add salary')) ?></a><?php endif; ?>
  </div>
</div>

<?php foreach ($upcoming as $u): ?>
  <div class="alert alert-info py-2"><i class="bi bi-calendar-event"></i> <?= e(t('A new salary of :ctc a year starts on :date.', ['ctc' => fmt_money($u['ctc_annual']), 'date' => fmt_date($u['effective_from'])])) ?></div>
<?php endforeach; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card table-card">
      <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <span class="fw-semibold"><?= e(t('Current salary')) ?></span>
        <?php if ($current): ?>
          <span class="badge bg-light text-dark border"><?= e(t('CTC :amount a year', ['amount' => fmt_money($current['ctc_annual'])])) ?></span>
          <?php if ($current['fill_mode'] !== 'ctc' && $current['fill_amount']): ?><span class="badge bg-light text-dark border"><?= e(salary_fill_modes()[$current['fill_mode']] . ' ' . fmt_money($current['fill_amount'])) ?></span><?php endif; ?>
          <span class="small text-muted ms-auto"><?= e(t('Since :date', ['date' => fmt_date($current['effective_from'])])) ?></span>
        <?php endif; ?>
      </div>
      <?php if ($current): ?>
        <?php $target = $current; require APP_ROOT . '/views/salary/_breakdown.php'; ?>
      <?php else: ?>
        <div class="card-body text-muted"><?= e($revs ? t('The first salary starts on a later date.') : t('No salary has been added yet.')) ?></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card table-card mb-3">
      <div class="card-header fw-semibold"><?= e(t('Salary history')) ?></div>
      <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('From')) ?></th><th class="text-end"><?= e(t('Annual CTC')) ?></th><th class="text-end"><?= e(t('Change')) ?></th><th class="pe-3"></th></tr></thead>
        <tbody>
        <?php foreach ($revs as $i => $r): $prev = $revs[$i + 1] ?? null;
          $pct = $prev && $prev['ctc_annual'] > 0 ? ($r['ctc_annual'] - $prev['ctc_annual']) / $prev['ctc_annual'] * 100 : null; ?>
          <tr>
            <td class="ps-3 text-nowrap"><?= e(fmt_date($r['effective_from'])) ?>
              <?php if ($r['effective_from'] > today()): ?><span class="badge bg-info-subtle text-info-emphasis"><?= e(t('Upcoming')) ?></span><?php elseif ($current && (int)$current['id'] === (int)$r['id']): ?><span class="badge bg-success-subtle text-success-emphasis"><?= e(t('Current')) ?></span><?php endif; ?>
              <div class="small text-muted"><?= e($r['reason'] ?? '') ?><?= $r['created_by_name'] ? ($r['reason'] ? ' · ' : '') . e($r['created_by_name']) : '' ?></div></td>
            <td class="text-end"><?= e(fmt_money($r['ctc_annual'])) ?></td>
            <td class="text-end small <?= $pct === null ? '' : ($pct >= 0 ? 'text-success' : 'text-danger') ?>"><?= $pct === null ? '—' : e(($pct >= 0 ? '+' : '') . number_format($pct, 1) . '%') ?></td>
            <td class="pe-3 text-end text-nowrap">
              <?php if ($manage): ?>
                <a class="btn btn-sm btn-outline-secondary py-0" href="<?= e(url('salary', ['a' => 'edit', 'id' => $pid, 'rev' => $r['id']])) ?>" title="<?= e(t('Change')) ?>" aria-label="<?= e(t('Change')) ?>"><i class="bi bi-pencil"></i></a>
                <form method="post" action="<?= e(url('salary', ['a' => 'delete'])) ?>" class="d-inline" data-confirm="<?= e(t('Delete this salary revision?')) ?>">
                  <?= csrf_field() ?><input type="hidden" name="rev" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger py-0" title="<?= e(t('Delete')) ?>" aria-label="<?= e(t('Delete')) ?>"><i class="bi bi-trash"></i></button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$revs): ?><tr><td colspan="4" class="text-center text-muted py-3"><?= e(t('No salary has been added yet.')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>
    <?php require APP_ROOT . '/views/salary/_offer_card.php'; ?>
    <?php if ($current && pack_has('tax_regime')): ?>
      <div class="card">
        <div class="card-header fw-semibold"><?= e(t('Income tax')) ?></div>
        <ul class="list-group list-group-flush small">
          <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Tax regime')) ?></span><span><?= e(tax_regimes()[$current['tax_regime']]) ?></span></li>
          <?php if ($current['other_income']): ?><li class="list-group-item d-flex justify-content-between"><span><?= e(t('Other income declared (yearly)')) ?></span><span><?= e(fmt_money($current['other_income'])) ?></span></li><?php endif; ?>
          <?php if ($current['tax_regime'] === 'old'): ?><li class="list-group-item d-flex justify-content-between"><span><?= e(t('Deductions declared (yearly)')) ?></span><span><?= e(fmt_money($current['deductions'])) ?></span></li><?php endif; ?>
          <li class="list-group-item d-flex justify-content-between"><span><?= e(t('Taxable income (yearly)')) ?></span><span><?= e(fmt_money($breakdown['calc']['taxable_year'])) ?></span></li>
          <li class="list-group-item d-flex justify-content-between fw-semibold"><span><?= e(t('Income tax for the year (estimate)')) ?></span><span><?= e(fmt_money($breakdown['calc']['tax_year'])) ?></span></li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
