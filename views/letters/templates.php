<div class="mb-2 small"><a href="<?= e(url('letters')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Letters')) ?></a></div>
<div class="page-head">
  <h1><?= e($pageTitle) ?></h1>
  <div class="actions"><a href="<?= e(url('letters', ['a' => 'template', 'code' => 'new'])) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> <?= e(t('New letter type')) ?></a></div>
</div>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="card table-card">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3"><?= e(t('Letter')) ?></th><th><?= e(t('Text')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($types as $code => $tp): ?>
          <tr>
            <td class="ps-3"><i class="bi <?= e($tp['icon']) ?> me-1 text-muted"></i> <span class="fw-semibold"><?= e($tp['name']) ?></span>
              <?php if (($tp['salary'] ?? '') === 'required'): ?><span class="badge bg-info-subtle text-info-emphasis ms-1"><?= e(t('Salary')) ?></span><?php endif; ?></td>
            <td class="small">
              <?php if ($tp['builtin']): ?><?= e($tp['changed'] ? t('Changed by HR') : t('Default')) ?>
              <?php else: ?><?= e($tp['active'] ? t('Added by HR') : t('Not in use')) ?><?php endif; ?>
            </td>
            <td class="text-end pe-3"><a href="<?= e(url('letters', ['a' => 'template', 'code' => $code])) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> <?= e(t('Edit')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="small text-muted mt-2"><?= e(t('The offer letter text is in Settings → HR & Payroll, with the signatory used on every letter.')) ?></p>
  </div>
  <div class="col-lg-4">
    <form method="post" class="card">
      <div class="card-header"><?= e(t('Reference numbers')) ?></div>
      <div class="card-body">
        <?= csrf_field() ?>
        <label class="form-label" for="letter_ref_prefix"><?= e(t('Prefix')) ?></label>
        <input type="text" class="form-control mb-1" id="letter_ref_prefix" name="letter_ref_prefix" maxlength="20" required value="<?= e($prefix) ?>">
        <div class="form-text mb-3"><?= e(t('Letters are numbered :example, starting again each year.', ['example' => $prefix . '/' . date('Y') . '/001'])) ?></div>
        <button class="btn btn-primary btn-sm"><?= e(t('Save')) ?></button>
      </div>
    </form>
  </div>
</div>
