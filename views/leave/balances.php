<div class="mb-2 small"><a href="<?= e(url('leave')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('My leave')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Leave balances')) ?> <span class="text-muted fs-6 fw-normal"><?= e(t('Leave year :year', ['year' => leave_year_label($year)])) ?></span></h1>
  <div class="actions">
    <a class="btn btn-outline-success" href="<?= e(url('leave', ['a' => 'balances', 'year' => $year, 'export' => 1, 'q' => $q])) ?>"><i class="bi bi-file-earmark-excel"></i> <?= e(t('Excel')) ?></a>
  </div>
</div>
<form class="d-flex flex-wrap gap-2 mb-3 js-autosubmit" method="get">
  <input type="hidden" name="p" value="leave"><input type="hidden" name="a" value="balances">
  <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('Search name or employee ID')) ?>" style="max-width:18rem">
  <div class="btn-group">
    <a class="btn btn-outline-secondary" href="<?= e(url('leave', ['a' => 'balances', 'year' => $year - 1])) ?>"><i class="bi bi-chevron-left flip-rtl"></i></a>
    <span class="btn btn-outline-secondary disabled text-body"><?= e(leave_year_label($year)) ?></span>
    <a class="btn btn-outline-secondary" href="<?= e(url('leave', ['a' => 'balances', 'year' => $year + 1])) ?>"><i class="bi bi-chevron-right flip-rtl"></i></a>
  </div>
</form>
<div class="card table-card">
  <table class="table table-hover table-sm align-middle">
    <thead class="table-light">
      <tr>
        <th class="ps-3"><?= e(t('Name')) ?></th>
        <?php foreach ($types as $lt): ?><th class="text-end" title="<?= e($lt['name']) ?>"><?= e($lt['code']) ?></th><?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($people as $p): $b = $table[(int)$p['id']]; ?>
      <tr>
        <td class="ps-3"><a class="text-decoration-none fw-semibold" href="<?= e(url('leave', ['a' => 'person', 'id' => $p['id'], 'year' => $year])) ?>"><?= e($p['name']) ?></a>
          <?php if ($p['employee_code']): ?><span class="small text-muted"><?= e($p['employee_code']) ?></span><?php endif; ?></td>
        <?php foreach ($types as $lt): $x = $b[(int)$lt['id']] ?? null; ?>
          <td class="text-end" title="<?= $x ? e(t('Credited') . ' ' . fmt_days($x['credited']) . ' · ' . t('Taken') . ' ' . fmt_days($x['taken'])) : '' ?>">
            <?php if (!$x): ?>—<?php elseif (leave_has_balance($lt)): ?><span class="<?= $x['balance'] < 0 ? 'text-danger' : '' ?>"><?= e(fmt_days($x['balance'])) ?></span><?php else: ?><span class="text-muted"><?= e(fmt_days($x['taken'])) ?></span><?php endif; ?>
          </td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$people): ?><tr><td colspan="<?= count($types) + 1 ?>" class="text-center text-muted py-4"><?= e(t('Nobody to show.')) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p class="small text-muted mt-2"><?= e(t('Paid types show the balance left; unpaid types show the days taken. Open a name to see every credit and debit, or to adjust a balance.')) ?></p>
