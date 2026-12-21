<div class="page-head">
  <h1><?= e(t('My letters')) ?></h1>
  <?php if (hr_can_view()): ?><div class="actions"><a href="<?= e(url('letters')) ?>" class="btn btn-outline-secondary"><i class="bi bi-list-ul"></i> <?= e(t('All letters')) ?></a></div><?php endif; ?>
</div>
<p class="text-muted"><?= e(t('Letters HR has issued to you. Open one to print it or save it as a PDF.')) ?></p>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr><th class="ps-3"><?= e(t('Letter')) ?></th><th><?= e(t('Reference')) ?></th><th><?= e(t('Issued on')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($list as $l): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('letters', ['a' => 'view', 'id' => $l['id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-file-earmark-text me-1"></i><?= e($l['title']) ?></a></td>
        <td class="small text-nowrap"><?= e($l['ref_no']) ?></td>
        <td class="text-nowrap"><?= e(fmt_date($l['issued_on'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php foreach ($offers as $o): ?>
      <tr>
        <td class="ps-3"><a class="fw-semibold text-decoration-none" href="<?= e(url('salary', ['a' => 'my_offer', 'id' => $o['id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-envelope-paper me-1"></i><?= e(t('Offer letter')) ?></a> <?= offer_badge($o) ?></td>
        <td class="small text-muted">—</td>
        <td class="text-nowrap"><?= e(fmt_date(substr($o['created_at'], 0, 10))) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$list && !$offers): ?><tr><td colspan="3" class="text-center text-muted py-4"><?= e(t('No letters yet.')) ?></td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
